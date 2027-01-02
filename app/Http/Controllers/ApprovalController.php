<?php
namespace App\Http\Controllers;
use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\ApprovalAutoRule;
use App\Models\ApprovalRejectPattern;
use App\Models\JurnalSambungan;
use App\Services\Persetujuan\KeputusanPersetujuan;
use App\Support\AntreanPersetujuan;
use App\Support\Durasi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApprovalController extends Controller {
    public function __construct(private KeputusanPersetujuan $keputusan) {}

    public function index(Request $request) {
        $store = $this->tokoAktif();
        $this->cekPengingat($store);
        $jenis = $request->query('jenis');
        $prioritas = $request->query('prioritas');
        $umur = $request->query('umur');
        $cari = trim((string) $request->query('cari', ''));
        $urut = $request->query('urut', 'prioritas');

        $semua = Approval::with('conversation.product')->where('store_id', $store->id)
            ->where('status', 'pending')->get();
        $pending = $semua->filter(function (Approval $a) use ($jenis, $prioritas, $umur, $cari) {
            if ($jenis && $a->type !== $jenis) return false;
            if ($prioritas && AntreanPersetujuan::prioritas($a) !== $prioritas) return false;
            if ($umur === 'baru' && AntreanPersetujuan::umurJam($a) >= 1) return false;
            if ($umur === 'hari' && AntreanPersetujuan::umurJam($a) < 24) return false;
            if ($umur === 'lewat' && now()->gte(AntreanPersetujuan::batasWaktu($a)) === false) return false;
            if ($cari !== '' && ! str_contains(mb_strtolower($a->proposal . ' ' . $a->reason . ' ' . ($a->conversation?->buyer_name ?? '')), mb_strtolower($cari))) return false;
            return true;
        });
        $pending = match ($urut) {
            'terbaru' => $pending->sortByDesc('created_at'),
            'terlama' => $pending->sortBy('created_at'),
            'batas' => $pending->sortBy(fn (Approval $a) => AntreanPersetujuan::batasWaktu($a)->timestamp),
            'nilai' => $pending->sortByDesc(fn (Approval $a) => AntreanPersetujuan::nilai($a)),
            default => $pending->sortByDesc(fn (Approval $a) => AntreanPersetujuan::skor($a)),
        };
        $pending = $pending->values();

        $hasilFilter = $request->query('hasil');
        $riwayat = Approval::with('conversation.product')->where('store_id', $store->id)
            ->where('status', '!=', 'pending')
            ->when($hasilFilter, fn ($q) => $q->where('status', $hasilFilter))
            ->latest('decided_at')->limit(100)->get();
        $riwayatStatistik = [
            'disetujui' => $riwayat->where('status', 'approved')->count(),
            'ditolak' => $riwayat->where('status', 'rejected')->count(),
            'rata_menit' => ($rataDetik = $riwayat->filter(fn ($a) => $a->decided_at)
                ->avg(fn ($a) => max(0, $a->created_at->diffInSeconds($a->decided_at)))) === null
                ? null : round($rataDetik / 60, 2),
            'rata_label' => isset($rataDetik) && $rataDetik !== null ? Durasi::manusia($rataDetik) : 'belum tercatat',
            'omzet_diselamatkan' => $riwayat->where('status', 'approved')
                ->sum(fn ($a) => AntreanPersetujuan::dampak($a)['omzet']),
        ];

        $data = [
            'title' => 'Persetujuan', 'store' => $store,
            'pending' => $pending, 'semuaPending' => $semua, 'riwayat' => $riwayat, 'riwayatStatistik' => $riwayatStatistik,
            'jenis' => $jenis, 'prioritas' => $prioritas, 'umur' => $umur,
            'cari' => $cari, 'urut' => $urut, 'hasilFilter' => $hasilFilter,
            'aturan' => ApprovalAutoRule::where('store_id', $store->id)->latest()->get(),
            'pola' => ApprovalRejectPattern::where('store_id', $store->id)->where('active', true)->orderByDesc('use_count')->get(),
            'alasanCepat' => AntreanPersetujuan::ALASAN_CEPAT,
            'guardrail' => $store->guardrail,
            'statistik' => [
                'menunggu' => $semua->count(),
                'mendesak' => $semua->filter(fn ($a) => AntreanPersetujuan::prioritas($a) === 'Mendesak')->count(),
                'lewat_batas' => $semua->filter(fn ($a) => now()->gte(AntreanPersetujuan::batasWaktu($a)))->count(),
                'sensitif' => $semua->filter(fn ($a) => AntreanPersetujuan::sensitif($a))->count(),
                'nilai' => $semua->sum(fn ($a) => AntreanPersetujuan::nilai($a)),
            ],
        ];
        if ($request->query('mode') === 'fokus') {
            $data['fokus'] = $pending->first();
            $data['sisaFokus'] = $pending->count();
            return view('persetujuan.fokus', $data);
        }
        return view('persetujuan.index', $data);
    }

    public function eksporRiwayat(string $format) {
        $riwayat = Approval::with('conversation.product')->where('store_id', $this->tokoAktif()->id)
            ->where('status', '!=', 'pending')->latest('decided_at')->limit(500)->get();
        $kolom = [
            ['label' => 'Jenis', 'jenis' => 'teks'], ['label' => 'Usul', 'jenis' => 'teks'],
            ['label' => 'Status', 'jenis' => 'teks'], ['label' => 'Pemutus', 'jenis' => 'teks'],
            ['label' => 'Diajukan', 'jenis' => 'tanggal_jam'], ['label' => 'Diputuskan', 'jenis' => 'tanggal_jam'],
            ['label' => 'Dampak Omzet (Rp)', 'jenis' => 'rp'], ['label' => 'Hasil', 'jenis' => 'teks'],
        ];
        $baris = $riwayat->map(fn ($a) => [
            AntreanPersetujuan::label($a->type), $a->proposal,
            $a->status === 'approved' ? 'Disetujui' : 'Ditolak', $a->decided_by ?? '-',
            $a->created_at, $a->decided_at,
            AntreanPersetujuan::dampak($a)['omzet'], $a->outcome ?? $a->reject_reason ?? '-',
        ])->all();
        if ($format === 'xlsx') {
            return \App\Support\EksporSpreadsheet::xlsx('riwayat-keputusan.xlsx', 'Riwayat Keputusan', $kolom, $baris);
        }
        $langkah = $riwayat->take(10)->map(fn ($a) => AntreanPersetujuan::label($a->type) . ' '
            . ($a->status === 'approved' ? 'disetujui' : 'ditolak') . ' '
            . optional($a->decided_at)->translatedFormat('d M Y H.i'))->all();
        return response(\App\Support\NaraDiagram::pdf(['judul' => 'Riwayat Keputusan ' . $this->tokoAktif()->name,
            'langkah' => $langkah ?: ['Belum ada riwayat keputusan']]), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="riwayat-keputusan.pdf"',
        ]);
    }

    public function show(Approval $approval) {
        $this->pastikanMilikToko($approval);
        $approval->load('conversation.product');
        return view('persetujuan.show', [
            'title' => 'Detail Persetujuan', 'a' => $approval,
            'pola' => ApprovalRejectPattern::where('store_id', $approval->store_id)->where('active', true)->orderByDesc('use_count')->get(),
            'alasanCepat' => AntreanPersetujuan::ALASAN_CEPAT,
        ]);
    }

    public function approve(Request $request, Approval $approval) {
        $this->pastikanMilikToko($approval);
        if ($redirect = \App\Support\VerifikasiSegar::wajib($request, 'keputusan antrean persetujuan')) return $redirect;
        $data = $request->validate([
            'edit_harga' => ['nullable', 'integer', 'min:1000'],
            'edit_qty' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'edit_body' => ['nullable', 'string', 'max:2000'],
            'edit_deskripsi' => ['nullable', 'string', 'max:3000'],
            'syarat' => ['nullable', 'string', 'max:300'],
            'counter_harga' => ['nullable', 'integer', 'min:1000'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);
        // Harga lantai tidak boleh bocor lewat edit balasan, syarat, counter.
        foreach (['edit_body', 'syarat'] as $kunci) {
            if (! empty($data[$kunci]) && AntreanPersetujuan::memuatHargaLantai($approval, $data[$kunci])) {
                return back()->withErrors([$kunci => 'Teks ini memuat harga lantai toko. Harga lantai hanya untuk penjual, ubah dulu sebelum dikirim.'])->withInput();
            }
        }
        if ($approval->type === 'margin' && ! empty($data['edit_harga'])) {
            $produk = AntreanPersetujuan::produk($approval);
            if ($produk && (int) $data['edit_harga'] < (int) $produk->floor_price) {
                return back()->withErrors(['edit_harga' => 'Harga edit di bawah harga lantai toko sendiri.'])->withInput();
            }
        }
        // Counter dan approve staf wajib di atau di atas lantai efektif.
        // Pemilik adalah manusia yang berhak memutuskan di bawah lantai.
        if ($this->hargaDiBawahLantaiStaf($approval, $data)) {
            $kunci = ! empty($data['counter_harga']) ? 'counter_harga' : 'edit_harga';
            return back()->withErrors([$kunci => 'Harga itu di bawah lantai efektif toko. Staf tidak bisa menyetujui atau counter di bawah lantai, minta pemilik yang memutuskan.'])->withInput();
        }
        $aktor = $this->aktor();
        $hasil = $this->keputusan->setujui($approval, $data + ['via' => 'manual',
            'diputuskan_oleh' => $aktor['label'], 'aktor_pemilik' => $aktor['pemilik']]);
        return redirect($request->input('kembali') === 'fokus' ? '/persetujuan?mode=fokus' : '/persetujuan')
            ->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }

    public function reject(Request $request, Approval $approval) {
        $this->pastikanMilikToko($approval);
        if ($redirect = \App\Support\VerifikasiSegar::wajib($request, 'keputusan antrean persetujuan')) return $redirect;
        $data = $request->validate([
            'alasan' => ['nullable', 'string', 'max:300'],
            'pola_id' => ['nullable', 'integer'],
            'simpan_pola' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);
        $alasan = trim((string) ($data['alasan'] ?? ''));
        if (! empty($data['pola_id'])) {
            $pola = ApprovalRejectPattern::where('store_id', $approval->store_id)->find($data['pola_id']);
            if ($pola) { $alasan = $pola->template; $pola->increment('use_count'); }
        }
        if ($alasan !== '' && AntreanPersetujuan::memuatHargaLantai($approval, $alasan)) {
            return back()->withErrors(['alasan' => 'Alasan ini memuat harga lantai toko. Harga lantai hanya untuk penjual.'])->withInput();
        }
        if (! empty($data['simpan_pola']) && $alasan !== '') {
            ApprovalRejectPattern::firstOrCreate(
                ['store_id' => $approval->store_id, 'template' => $alasan],
                ['label' => mb_substr($alasan, 0, 60), 'active' => true]);
        }
        $aktor = $this->aktor();
        $hasil = $this->keputusan->tolak($approval, ['alasan' => $alasan, 'catatan' => $data['catatan'] ?? null, 'via' => 'manual',
            'diputuskan_oleh' => $aktor['label'], 'aktor_pemilik' => $aktor['pemilik']]);
        return redirect($request->input('kembali') === 'fokus' ? '/persetujuan?mode=fokus' : '/persetujuan')
            ->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }

    /** Bulk dengan konfirmasi eksplisit. Bulk setujui melewati yang sensitif. */
    public function bulk(Request $request) {
        if ($redirect = \App\Support\VerifikasiSegar::wajib($request, 'keputusan antrean persetujuan')) return $redirect;
        $store = $this->tokoAktif();
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['integer'],
            'aksi' => ['required', Rule::in(['setujui', 'tolak'])],
            'konfirmasi' => ['required', 'accepted'],
            'alasan' => ['nullable', 'string', 'max:300'],
        ]);
        $items = Approval::where('store_id', $store->id)->where('status', 'pending')
            ->whereIn('id', $data['ids'])->get();
        $berhasil = 0; $dilewati = 0; $alasanLewat = [];
        foreach ($items as $a) {
            if ($data['aksi'] === 'setujui' && AntreanPersetujuan::sensitif($a)) {
                $dilewati++; $alasanLewat[] = '#' . $a->id . ' sensitif wajib manusia';
                continue;
            }
            // Alasan bulk diteruskan ke pembeli, jadi pagar harga lantai
            // yang sama dengan tolak manual wajib berlaku per item.
            if ($data['aksi'] === 'tolak' && trim((string) ($data['alasan'] ?? '')) !== ''
                && AntreanPersetujuan::memuatHargaLantai($a, trim((string) $data['alasan']))) {
                $dilewati++; $alasanLewat[] = '#' . $a->id . ' alasan memuat harga lantai';
                continue;
            }
            if ($data['aksi'] === 'setujui' && $this->hargaDiBawahLantaiStaf($a, [])) {
                $dilewati++; $alasanLewat[] = '#' . $a->id . ' di bawah lantai efektif, wajib pemilik';
                continue;
            }
            $aktor = $this->aktor();
            $hasil = $data['aksi'] === 'setujui'
                ? $this->keputusan->setujui($a, ['via' => 'bulk', 'diputuskan_oleh' => $aktor['label'], 'aktor_pemilik' => $aktor['pemilik']])
                : $this->keputusan->tolak($a, ['via' => 'bulk', 'alasan' => trim((string) ($data['alasan'] ?? '')),
                    'diputuskan_oleh' => $aktor['label'], 'aktor_pemilik' => $aktor['pemilik']]);
            $hasil['ok'] ? $berhasil++ : $dilewati++;
        }
        $pesan = $berhasil . ' keputusan bulk dijalankan' . ($dilewati ? ', ' . $dilewati . ' dilewati (' . implode('; ', array_slice($alasanLewat, 0, 3)) . ').' : '.');
        return back()->with('sukses', $pesan);
    }

    public function simpanAturan(Request $request) {
        $store = $this->tokoAktif();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(AntreanPersetujuan::BOLEH_OTOMATIS)],
            'action' => ['required', Rule::in(['approve', 'reject'])],
            'max_amount' => ['required', 'integer', 'min:0', 'max:' . AntreanPersetujuan::BATAS_MANUSIA],
            'min_margin_percent' => ['nullable', 'integer', 'min:0', 'max:90'],
        ]);
        ApprovalAutoRule::create($data + ['store_id' => $store->id, 'active' => true,
            'min_margin_percent' => (int) ($data['min_margin_percent'] ?? 0)]);
        return back()->with('sukses', 'Aturan otomatis disimpan. Jenis sensitif, bawah lantai, dan nilai di atas Rp500.000 tetap wajib manusia.');
    }

    public function saklarAturan(ApprovalAutoRule $aturan) {
        abort_if($aturan->store_id !== $this->tokoAktif()->id, 404);
        $aturan->update(['active' => ! $aturan->active]);
        return back()->with('sukses', 'Aturan ' . $aturan->name . ' sekarang ' . ($aturan->active ? 'aktif.' : 'nonaktif.'));
    }

    public function hapusAturan(ApprovalAutoRule $aturan) {
        abort_if($aturan->store_id !== $this->tokoAktif()->id, 404);
        $aturan->delete();
        return back()->with('sukses', 'Aturan otomatis dihapus.');
    }

    /** Jalankan aturan aktif sekarang, tetap di dalam pagar server. */
    public function jalankanAturan() {
        $store = $this->tokoAktif();
        $aturan = ApprovalAutoRule::where('store_id', $store->id)->where('active', true)->get();
        $pending = Approval::where('store_id', $store->id)->where('status', 'pending')->get();
        $dijalankan = 0; $ditahan = 0;
        foreach ($pending as $a) {
            foreach ($aturan as $rule) {
                if (AntreanPersetujuan::alasanOtomatisDitolak($a, $rule) !== null) continue;
                $hasil = $rule->action === 'approve'
                    ? $this->keputusan->setujui($a, ['via' => 'otomatis', 'diputuskan_oleh' => 'Aturan: ' . $rule->name])
                    : $this->keputusan->tolak($a, ['via' => 'otomatis', 'diputuskan_oleh' => 'Aturan: ' . $rule->name,
                        'alasan' => 'Ditolak aturan otomatis toko.']);
                if ($hasil['ok']) {
                    $dijalankan++;
                    $rule->increment('run_count');
                    $rule->update(['last_run_at' => now()]);
                }
                break;
            }
            if ($a->fresh()->status === 'pending') $ditahan++;
        }
        return back()->with('sukses', $dijalankan . ' keputusan dijalankan aturan otomatis di dalam pagar, ' . $ditahan . ' tetap menunggu manusia.');
    }

    public function simpanPola(Request $request) {
        $store = $this->tokoAktif();
        $data = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'template' => ['required', 'string', 'max:300'],
        ]);
        ApprovalRejectPattern::create($data + ['store_id' => $store->id, 'active' => true]);
        return back()->with('sukses', 'Pola alasan tolak disimpan.');
    }

    public function hapusPola(ApprovalRejectPattern $pola) {
        abort_if($pola->store_id !== $this->tokoAktif()->id, 404);
        $pola->update(['active' => false]);
        return back()->with('sukses', 'Pola alasan tolak dinonaktifkan.');
    }

    /** Pengaturan pengingat dan eskalasi umur antrean. */
    public function simpanPengingat(Request $request) {
        $store = $this->tokoAktif();
        $data = $request->validate([
            'approval_reminder_hours' => ['required', 'integer', 'min:1', 'max:72'],
            'approval_escalation_hours' => ['required', 'integer', 'min:2', 'max:168'],
            'approval_reminders_active' => ['nullable', 'boolean'],
        ]);
        if ((int) $data['approval_escalation_hours'] <= (int) $data['approval_reminder_hours']) {
            return back()->withErrors(['approval_escalation_hours' => 'Eskalasi harus lebih lama dari pengingat.'])->withInput();
        }
        $store->guardrail?->update($data + ['approval_reminders_active' => $request->boolean('approval_reminders_active')]);
        return back()->with('sukses', 'Pengingat antrean disimpan. Pemberitahuan sambungan mengikuti Pusat Sambungan, fondasi yang belum aktif tidak diklaim terkirim.');
    }

    public function takeover(Approval $approval) {
        $this->pastikanMilikToko($approval);
        $conv = $approval->conversation;
        if ($conv) {
            $conv->update(['status' => 'human']);
            return redirect('/kotak-masuk/' . $conv->id)->with('sukses', 'Chat diambil alih. Agen berhenti menjawab sampai kamu mengembalikannya.');
        }
        return back();
    }

    /** Aktor keputusan untuk audit: staf tercatat namanya, bukan Pemilik. */
    private function aktor(): array {
        $user = auth()->user();
        if ($user && $user->penjual()) return ['label' => 'Pemilik', 'pemilik' => true];
        $label = $user ? $user->name . ' (' . $user->peranKonsolLabel() . ')' : 'Pengguna konsol';
        return ['label' => $label, 'pemilik' => false];
    }

    /** Staf tidak boleh menetapkan harga di bawah lantai efektif toko. */
    private function hargaDiBawahLantaiStaf(Approval $approval, array $opsi): bool {
        if ($this->aktor()['pemilik'] || ! AntreanPersetujuan::jenisHarga($approval->type)) return false;
        $produk = AntreanPersetujuan::produk($approval);
        if (! $produk) return false;
        $harga = AntreanPersetujuan::hargaBerlaku($approval, $opsi);
        return $harga > 0 && $harga < AntreanPersetujuan::lantaiEfektif($produk, $approval->store);
    }

    /**
     * Pengingat dan eskalasi dicek saat antrean dibuka. Dicatat di jurnal
     * agen dan jurnal sambungan apa adanya. Kanal sambungan yang masih
     * fondasi tidak diklaim terkirim ke luar.
     */
    private function cekPengingat($store): void {
        $g = $store->guardrail;
        if (! $g || empty($g->approval_reminders_active)) return;
        $ingatJam = max(1, (int) ($g->approval_reminder_hours ?? 4));
        $eskalasiJam = max($ingatJam + 1, (int) ($g->approval_escalation_hours ?? 12));
        $pending = Approval::where('store_id', $store->id)->where('status', 'pending')->get();
        foreach ($pending as $a) {
            $umur = AntreanPersetujuan::umurJam($a);
            if ($umur >= $eskalasiJam && ! $a->escalated_at) {
                $a->update(['escalated_at' => now(), 'reminded_at' => now(), 'reminder_count' => $a->reminder_count + 1]);
                $this->catatPengingat($store, $a, 'eskalasi', 'Antrean #' . $a->id . ' (' . AntreanPersetujuan::label($a->type) . ') menunggu ' . AntreanPersetujuan::umurLabel($a) . ', dieskalasi ke pemilik.');
            } elseif ($umur >= $ingatJam && (! $a->reminded_at || $a->reminded_at->diffInHours(now()) >= $ingatJam)) {
                $a->update(['reminded_at' => now(), 'reminder_count' => $a->reminder_count + 1]);
                $this->catatPengingat($store, $a, 'pengingat', 'Pengingat antrean #' . $a->id . ' (' . AntreanPersetujuan::label($a->type) . ') menunggu ' . AntreanPersetujuan::umurLabel($a) . '.');
            }
        }
    }
    private function catatPengingat($store, Approval $a, string $jenis, string $pesan): void {
        AgentLog::create(['store_id' => $store->id, 'conversation_id' => $a->conversation_id,
            'action' => 'approval:' . $jenis, 'context' => json_encode(['approval_id' => $a->id, 'type' => $a->type]),
            'reason' => 'Umur antrean melewati ambang pengingat toko.', 'result' => $pesan]);
        JurnalSambungan::create(['store_id' => $store->id, 'channel' => 'antrean',
            'aksi' => $jenis . '_persetujuan', 'status' => 'tercatat',
            'pesan' => $pesan . ' Kanal luar mengikuti Pusat Sambungan, yang belum aktif tidak diklaim terkirim.',
            'context' => ['approval_id' => $a->id]]);
    }
}
