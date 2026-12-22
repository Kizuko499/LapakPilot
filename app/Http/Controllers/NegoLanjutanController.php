<?php
namespace App\Http\Controllers;

use App\Models\AgentLog;
use App\Models\JurnalSambungan;
use App\Models\Message;
use App\Models\NegoLanjutan;
use App\Models\NegoLanjutanAutoRule;
use App\Support\NegoLanjutanPenjual;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Menu penjual Nego Lanjutan. Persetujuan penjual wajib, kecuali aturan
 * otomatis pemilik yang lolos pagar server. Hal sensitif selalu manusia.
 * Harga lantai hanya tampil di konsol penjual.
 */
class NegoLanjutanController extends Controller {
    public function index(Request $request) {
        $store = $this->tokoAktif();
        $semua = NegoLanjutan::with(['conversation', 'user', 'product', 'store.guardrail', 'counterKupon', 'pesananDiselamatkan'])
            ->where('store_id', $store->id)->latest()->get();
        foreach ($semua as $n) {
            NegoLanjutanPenjual::segarkanKedaluwarsa($n);
            NegoLanjutanPenjual::sinkronOmzet($n);
        }
        $semua = $semua->map(fn ($n) => $n->fresh(['conversation', 'user', 'product', 'store.guardrail', 'counterKupon', 'pesananDiselamatkan']));
        $this->cekPengingat($store, $semua->where('status', 'pending'));

        $status = $request->query('status', 'pending');
        if (! in_array($status, ['pending', 'approved', 'counter', 'rejected', 'expired', 'semua'], true)) $status = 'pending';
        $cari = trim((string) $request->query('cari', ''));
        $urut = $request->query('urut', 'batas');
        $daftar = $semua->filter(function ($n) use ($status, $cari) {
            if ($status !== 'semua' && $n->status !== $status) return false;
            if ($cari !== '') {
                $teks = mb_strtolower(($n->product?->name ?? '') . ' ' . ($n->user?->name ?? '')
                    . ' ' . ($n->conversation?->buyer_name ?? ''));
                if (! str_contains($teks, mb_strtolower($cari))) return false;
            }
            return true;
        });
        $daftar = match ($urut) {
            'terbaru' => $daftar->sortByDesc('created_at'),
            'terlama' => $daftar->sortBy('created_at'),
            'nilai' => $daftar->sortByDesc(fn ($n) => NegoLanjutanPenjual::nilai($n)),
            default => $daftar->sortBy(fn ($n) => $n->status === 'pending'
                ? NegoLanjutanPenjual::batasKeputusan($n)->timestamp : PHP_INT_MAX),
        };
        $dibuka = $semua->whereIn('status', ['approved', 'counter'])->count()
            + $semua->where('status', 'expired')->whereNotNull('pesanan_diselamatkan_id')->count();
        $terselamatkan = $semua->whereNotNull('pesanan_diselamatkan_id')->count();

        return view('nego-lanjutan.index', [
            'title' => 'Nego Lanjutan', 'store' => $store, 'daftar' => $daftar->values(),
            'semua' => $semua, 'status' => $status, 'cari' => $cari, 'urut' => $urut,
            'aturan' => NegoLanjutanAutoRule::where('store_id', $store->id)->latest()->get(),
            'guardrail' => $store->guardrail,
            'statistik' => [
                'menunggu' => $semua->where('status', 'pending')->count(),
                'dibuka' => $dibuka,
                'ditolak' => $semua->where('status', 'rejected')->count(),
                'kedaluwarsa' => $semua->where('status', 'expired')->count(),
                'omzet_diselamatkan' => (int) $semua->sum('omzet_diselamatkan'),
                'pesanan_diselamatkan' => $terselamatkan,
                'konversi' => $dibuka > 0 ? (int) round($terselamatkan / $dibuka * 100) : 0,
                'nilai_menunggu' => (int) $semua->where('status', 'pending')
                    ->sum(fn ($n) => NegoLanjutanPenjual::nilai($n)),
            ],
        ]);
    }

    public function putuskan(NegoLanjutan $nego, Request $request) {
        $store = $this->tokoAktif();
        abort_unless($nego->store_id === $store->id, 404);
        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['setuju', 'tolak', 'counter_tengah', 'counter_lantai', 'counter_margin', 'counter_kupon'])],
            'alasan' => ['nullable', 'string', 'max:300'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'maks_ronde' => ['nullable', 'integer', 'min:1', 'max:10'],
            'berlaku_jam' => ['nullable', 'integer', 'min:1', 'max:168'],
        ]);
        $nego->load(['product', 'store.guardrail', 'conversation', 'user']);
        NegoLanjutanPenjual::segarkanKedaluwarsa($nego);
        if ($nego->fresh()->status !== 'pending') {
            return back()->with('gagal', 'Pengajuan ini sudah diputuskan atau kedaluwarsa.');
        }
        $alasan = trim((string) ($data['alasan'] ?? ''));
        if ($alasan !== '' && NegoLanjutanPenjual::memuatHargaLantai($nego, $alasan)) {
            return back()->withErrors(['alasan' => 'Alasan ini memuat harga lantai toko. Harga lantai hanya untuk penjual.'])->withInput();
        }
        $hasil = $this->jalankanKeputusan($nego, $data['keputusan'], [
            'via' => 'manual', 'alasan' => $alasan ?: null,
            'catatan' => $data['catatan'] ?? null,
            'maks_ronde' => $data['maks_ronde'] ?? null,
            'berlaku_jam' => $data['berlaku_jam'] ?? null,
        ]);
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }

    /** Satu jalan keputusan manual dan otomatis, selalu di dalam transaksi. */
    public function jalankanKeputusan(NegoLanjutan $nego, string $keputusan, array $opsi = []): array {
        return DB::transaction(function () use ($nego, $keputusan, $opsi) {
            $n = NegoLanjutan::with(['product', 'store.guardrail', 'conversation', 'user'])
                ->whereKey($nego->id)->lockForUpdate()->first();
            if (! $n || $n->status !== 'pending') {
                return ['ok' => false, 'pesan' => 'Pengajuan ini sudah diputuskan sebelumnya.'];
            }
            if (now()->gte(NegoLanjutanPenjual::batasKeputusan($n))) {
                return ['ok' => false, 'pesan' => 'Pengajuan lewat batas keputusan, tidak bisa diputuskan lagi.'];
            }
            $g = $n->store?->guardrail;
            $maksRonde = max(1, min(10, (int) ($opsi['maks_ronde'] ?? $g?->nego_maks_ronde ?? 3)));
            $berlakuJam = max(1, min(168, (int) ($opsi['berlaku_jam'] ?? $g?->nego_berlaku_jam ?? 24)));
            $rekomendasi = NegoLanjutanPenjual::rekomendasi($n);
            $dasar = [
                'decided_at' => now(), 'maks_ronde' => $maksRonde,
                'keputusan_via' => $opsi['via'] ?? 'manual',
                'auto_rule_id' => $opsi['auto_rule_id'] ?? null,
                'alasan_keputusan' => $opsi['alasan'] ?? null,
                'catatan_internal' => $opsi['catatan'] ?? null,
                'rekomendasi' => $rekomendasi['aksi'],
                'rekomendasi_alasan' => implode(' ', $rekomendasi['alasan']),
            ];

            if ($keputusan === 'tolak') {
                $n->update($dasar + ['status' => 'rejected']);
                $pesan = 'Penjual belum menyetujui lanjut nego untuk saat ini.'
                    . (! empty($opsi['alasan']) ? ' ' . $opsi['alasan'] : '')
                    . ' Kamu tetap bisa membeli di harga katalog atau menawar produk lain.';
                Message::create(['conversation_id' => $n->conversation_id, 'sender' => 'system', 'body' => $pesan]);
                return ['ok' => true, 'pesan' => 'Lanjut nego ditolak, pembeli dikabari di chat dan Notifikasi.'];
            }

            if (str_starts_with($keputusan, 'counter_')) {
                $jenis = substr($keputusan, strlen('counter_'));
                $pilihan = NegoLanjutanPenjual::opsiCounter($n)[$jenis] ?? null;
                if (! $pilihan) {
                    return ['ok' => false, 'pesan' => 'Counter itu tidak tersedia untuk pengajuan ini. Kupon mungkin sudah tidak berlaku atau menembus pagar.'];
                }
                $berlaku = now()->addHours($berlakuJam);
                $n->update($dasar + [
                    'status' => 'counter', 'berlaku_sampai_at' => $berlaku,
                    'counter_harga' => $pilihan['harga'], 'counter_jenis' => $jenis,
                    'counter_kupon_id' => $pilihan['kupon']?->id,
                    'counter_diskon_kupon' => $pilihan['diskon_kupon'] ?? 0,
                ]);
                $n->conversation?->update(['status' => 'agent']);
                $isi = 'Penjual membuka lagi nego dengan tawaran spesial '
                    . NegoLanjutanPenjual::rp((int) $pilihan['harga']) . ' untuk ' . ($n->product?->name ?? 'produk ini') . '.';
                if ($jenis === 'kupon' && $pilihan['kupon']) {
                    $isi .= ' Kupon ' . $pilihan['kupon']->kode . ' hemat '
                        . NegoLanjutanPenjual::rp((int) $pilihan['diskon_kupon'])
                        . ' diterapkan server saat deal terbentuk, syarat: ' . $pilihan['kupon']->syaratTeks() . '.';
                }
                $isi .= ' Silakan balas deal bila setuju, atau tawar lagi. Kesempatan ini berlaku sampai '
                    . $berlaku->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y H.i')
                    . ' WIB, maks ' . $maksRonde . ' ronde.';
                if (! empty($opsi['alasan'])) $isi .= ' ' . $opsi['alasan'];
                $msg = Message::create(['conversation_id' => $n->conversation_id, 'sender' => 'agent',
                    'body' => $isi, 'meta' => ['decision' => 'counter', 'agent_price' => (int) $pilihan['harga'],
                        'nego_lanjutan_id' => $n->id, 'counter_jenis' => $jenis]]);
                $n->update(['keputusan_message_id' => $msg->id]);
                return ['ok' => true, 'pesan' => 'Counter ' . NegoLanjutanPenjual::rp((int) $pilihan['harga'])
                    . ' terkirim sekali klik, nego dibuka maks ' . $maksRonde . ' ronde sampai '
                    . $berlaku->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y H.i') . ' WIB.'];
            }

            // Setujui: buka nego dari harga terakhir.
            $berlaku = now()->addHours($berlakuJam);
            $n->update($dasar + ['status' => 'approved', 'berlaku_sampai_at' => $berlaku]);
            $n->conversation?->update(['status' => 'agent']);
            $msg = Message::create(['conversation_id' => $n->conversation_id, 'sender' => 'system',
                'body' => 'Penjual menyetujui lanjut nego. Chat nego dibuka lagi dari harga terakhir '
                    . NegoLanjutanPenjual::rp((int) $n->harga_terakhir)
                    . ', silakan tawar lagi ya, Kak. Kesempatan ini berlaku sampai '
                    . $berlaku->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y H.i')
                    . ' WIB, maks ' . $maksRonde . ' ronde.']);
            $n->update(['keputusan_message_id' => $msg->id]);
            return ['ok' => true, 'pesan' => 'Lanjut nego disetujui, chat nego pembeli dibuka lagi maks '
                . $maksRonde . ' ronde.'];
        });
    }

    /** Jalankan aturan otomatis pemilik sekarang, tetap di dalam pagar. */
    public function jalankanAturan() {
        $store = $this->tokoAktif();
        $aturan = NegoLanjutanAutoRule::where('store_id', $store->id)->where('active', true)->get();
        $pending = NegoLanjutan::with(['product', 'store.guardrail', 'conversation', 'user'])
            ->where('store_id', $store->id)->where('status', 'pending')->get();
        $dijalankan = 0; $ditahan = 0;
        foreach ($pending as $n) {
            NegoLanjutanPenjual::segarkanKedaluwarsa($n);
            if ($n->fresh()->status !== 'pending') continue;
            $jalan = false;
            foreach ($aturan as $rule) {
                if (NegoLanjutanPenjual::alasanOtomatisDitolak($n, $rule) !== null) continue;
                $hasil = $this->jalankanKeputusan($n, $rule->action === 'counter_tengah' ? 'counter_tengah' : 'setuju', [
                    'via' => 'otomatis', 'auto_rule_id' => $rule->id,
                    'alasan' => 'Dibuka aturan otomatis pemilik: ' . $rule->name . '.',
                ]);
                if ($hasil['ok']) {
                    $dijalankan++; $jalan = true;
                    $rule->increment('run_count');
                    $rule->update(['last_run_at' => now()]);
                }
                break;
            }
            if (! $jalan) $ditahan++;
        }
        return back()->with('sukses', $dijalankan . ' pengajuan dibuka aturan otomatis di dalam pagar, '
            . $ditahan . ' tetap menunggu manusia.');
    }

    public function simpanAturan(Request $request) {
        $store = $this->tokoAktif();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'action' => ['required', Rule::in(['setujui', 'counter_tengah'])],
            'max_amount' => ['required', 'integer', 'min:0', 'max:' . NegoLanjutanPenjual::BATAS_MANUSIA],
            'min_margin_percent' => ['nullable', 'integer', 'min:0', 'max:90'],
        ]);
        NegoLanjutanAutoRule::create($data + ['store_id' => $store->id, 'active' => true,
            'min_margin_percent' => (int) ($data['min_margin_percent'] ?? 15)]);
        return back()->with('sukses', 'Aturan otomatis nego disimpan. Bawah lantai, nilai di atas Rp500.000, stok kurang, refund, dan komplain tetap wajib manusia.');
    }

    public function saklarAturan(NegoLanjutanAutoRule $aturan) {
        abort_unless($aturan->store_id === $this->tokoAktif()->id, 404);
        $aturan->update(['active' => ! $aturan->active]);
        return back()->with('sukses', 'Aturan ' . $aturan->name . ' sekarang ' . ($aturan->active ? 'aktif.' : 'nonaktif.'));
    }

    public function hapusAturan(NegoLanjutanAutoRule $aturan) {
        abort_unless($aturan->store_id === $this->tokoAktif()->id, 404);
        $aturan->delete();
        return back()->with('sukses', 'Aturan otomatis nego dihapus.');
    }

    /** Batas ronde, waktu, dan pengingat toko. */
    public function simpanPengaturan(Request $request) {
        $store = $this->tokoAktif();
        $data = $request->validate([
            'nego_maks_ronde' => ['required', 'integer', 'min:1', 'max:10'],
            'nego_batas_keputusan_jam' => ['required', 'integer', 'min:1', 'max:168'],
            'nego_berlaku_jam' => ['required', 'integer', 'min:1', 'max:168'],
            'nego_reminder_hours' => ['required', 'integer', 'min:1', 'max:72'],
            'nego_escalation_hours' => ['required', 'integer', 'min:2', 'max:168'],
            'nego_reminders_active' => ['nullable', 'boolean'],
        ]);
        if ((int) $data['nego_escalation_hours'] <= (int) $data['nego_reminder_hours']) {
            return back()->withErrors(['nego_escalation_hours' => 'Eskalasi harus lebih lama dari pengingat.'])->withInput();
        }
        $store->guardrail?->update($data + ['nego_reminders_active' => $request->boolean('nego_reminders_active')]);
        return back()->with('sukses', 'Batas ronde, waktu, dan pengingat nego disimpan. Pemberitahuan luar mengikuti Pusat Sambungan, fondasi yang belum aktif tidak diklaim terkirim.');
    }

    /**
     * Pengingat dan eskalasi dicek saat menu dibuka. Dicatat di jurnal agen
     * dan jurnal sambungan apa adanya, kanal luar tidak diklaim terkirim.
     */
    private function cekPengingat($store, $pending): void {
        $g = $store->guardrail;
        if (! $g || empty($g->nego_reminders_active)) return;
        $ingatJam = max(1, (int) ($g->nego_reminder_hours ?? 4));
        $eskalasiJam = max($ingatJam + 1, (int) ($g->nego_escalation_hours ?? 12));
        foreach ($pending as $n) {
            $umurJam = $n->created_at->diffInMinutes(now()) / 60;
            if ($umurJam >= $eskalasiJam && ! $n->escalated_at) {
                $n->update(['escalated_at' => now(), 'reminded_at' => now(),
                    'reminder_count' => $n->reminder_count + 1]);
                $this->catatPengingat($store, $n, 'eskalasi',
                    'Nego lanjutan #' . $n->id . ' menunggu ' . NegoLanjutanPenjual::umurLabel($n) . ', dieskalasi ke pemilik.');
            } elseif ($umurJam >= $ingatJam && (! $n->reminded_at || $n->reminded_at->diffInHours(now()) >= $ingatJam)) {
                $n->update(['reminded_at' => now(), 'reminder_count' => $n->reminder_count + 1]);
                $this->catatPengingat($store, $n, 'pengingat',
                    'Pengingat nego lanjutan #' . $n->id . ' menunggu ' . NegoLanjutanPenjual::umurLabel($n) . '.');
            }
        }
    }

    private function catatPengingat($store, NegoLanjutan $n, string $jenis, string $pesan): void {
        AgentLog::create(['store_id' => $store->id, 'conversation_id' => $n->conversation_id,
            'action' => 'nego_lanjutan:' . $jenis,
            'context' => json_encode(['nego_lanjutan_id' => $n->id]),
            'reason' => 'Umur pengajuan melewati ambang pengingat toko.', 'result' => $pesan]);
        JurnalSambungan::create(['store_id' => $store->id, 'channel' => 'nego-lanjutan',
            'aksi' => $jenis . '_nego_lanjutan', 'status' => 'tercatat',
            'pesan' => $pesan . ' Kanal luar mengikuti Pusat Sambungan, yang belum aktif tidak diklaim terkirim.',
            'context' => ['nego_lanjutan_id' => $n->id]]);
    }
}
