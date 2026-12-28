<?php

namespace App\Services\Push;

use App\Models\Approval;
use App\Models\Order;
use App\Models\PengajuanRefund;
use App\Models\Store;
use App\Models\User;
use App\Models\WebPushLangganan;
use App\Support\NotifikasiPenjual;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengirim Web Push dari peristiwa notifikasi yang sudah ada, tanpa dobel.
 *
 * Sumber penjual adalah turunan NotifikasiPenjual yang sama dengan panel
 * lonceng. Sumber pembeli adalah perubahan status pesanan, keputusan
 * refund, dan keputusan nego miliknya. Setiap kunci peristiwa dicatat di
 * web_push_terkirim sebelum dianggap selesai, jadi pemindaian terjadwal
 * tiap menit tidak pernah mengirim peristiwa yang sama dua kali.
 *
 * Payload sengaja ringkas dan generik: tanpa nama pembeli, isi chat,
 * harga, harga lantai, modal, atau token. Rincian hanya sesudah masuk.
 */
class PushNotifikasi
{
    /** Jenis saklar: kunci => [label, keterangan, isi push generik]. */
    public const JENIS = [
        'persetujuan' => ['Persetujuan mendesak', 'Nego di bawah batas dan keputusan sensitif menunggu pemilik.', 'Ada persetujuan mendesak menunggu keputusanmu di LapakPilot.'],
        'pesanan' => ['Pesanan', 'Pesanan baru dan perubahan status pesanan.', 'Ada kabar pesanan baru di LapakPilot.'],
        'nego' => ['Nego', 'Nego lanjutan dan keputusan tawaran.', 'Ada kabar nego di LapakPilot.'],
        'stok' => ['Stok menipis', 'Produk aktif yang stoknya hampir habis.', 'Ada produk yang stoknya menipis di tokomu.'],
        'ulasan' => ['Ulasan', 'Ulasan pembeli yang belum dibalas.', 'Ada ulasan baru yang belum dibalas.'],
        'refund' => ['Refund dan retur', 'Pengajuan refund dan keputusan refund.', 'Ada kabar refund yang perlu diperiksa.'],
        'bukti_bayar' => ['Bukti bayar', 'Bukti bayar QRIS menunggu verifikasi manusia.', 'Ada bukti bayar menunggu verifikasi.'],
        'chat' => ['Pesan pembeli', 'Pesan chat pembeli yang belum dibaca.', 'Ada pesan pembeli yang belum dibaca.'],
        'harga' => ['Pantau Harga', 'Produk yang kamu pantau mencapai target harga.', 'Ada harga produk pantauanmu yang mencapai target.'],
    ];

    /** Peristiwa lebih tua dari ini tidak di-push, hanya ditandai dilewati. */
    private const JENDELA_JAM = 48;

    /** Batas push per pengguna per pemindaian agar tidak membanjiri HP. */
    private const MAKS_PER_PINDAI = 5;

    public function __construct(private WebPushService $push) {}

    /** Saklar jenis milik pengguna, semua menyala secara bawaan. */
    public static function saklar(User $pengguna): array
    {
        $tersimpan = $pengguna->preferences['push_jenis'] ?? [];
        $hasil = [];
        foreach (array_keys(self::JENIS) as $jenis) {
            $hasil[$jenis] = is_array($tersimpan) && array_key_exists($jenis, $tersimpan)
                ? (bool) $tersimpan[$jenis]
                : true;
        }

        return $hasil;
    }

    public static function simpanSaklar(User $pengguna, array $jenis): array
    {
        $pref = is_array($pengguna->preferences) ? $pengguna->preferences : [];
        $saklar = self::saklar($pengguna);
        foreach ($jenis as $kunci => $nilai) {
            if (array_key_exists($kunci, self::JENIS)) {
                $saklar[$kunci] = (bool) $nilai;
            }
        }
        $pref['push_jenis'] = $saklar;
        $pengguna->update(['preferences' => $pref]);

        return $saklar;
    }

    /**
     * Saat perangkat pertama aktif, peristiwa yang sudah ada ditandai
     * dilewati supaya pengguna tidak dibanjiri notifikasi lama.
     */
    public function tandaiDasar(User $pengguna): void
    {
        foreach ($this->peristiwa($pengguna) as $item) {
            $this->catat($pengguna->id, $item, 'dilewati');
        }
    }

    /** Uji kirim ke semua perangkat milik sendiri. Mengembalikan hitungan jujur. */
    public function ujiKirim(User $pengguna): array
    {
        $hasil = ['terkirim' => 0, 'gagal' => 0, 'kedaluwarsa' => 0, 'perangkat' => 0];
        $langganan = WebPushLangganan::where('user_id', $pengguna->id)->get();
        $hasil['perangkat'] = $langganan->count();
        foreach ($langganan as $satu) {
            $status = $this->push->kirim($satu, [
                'judul' => 'LapakPilot',
                'isi' => 'Notifikasi uji berhasil. Perangkat ini siap menerima kabar LapakPilot.',
                'url' => $pengguna->store_id ? '/sambungan' : '/toko/pengaturan/notifikasi',
                'tag' => 'uji-push',
                'jenis' => 'uji',
            ], 'high', 3600);
            if ($status >= 200 && $status < 300) {
                $hasil['terkirim']++;
            } elseif ($status === 404 || $status === 410) {
                $hasil['kedaluwarsa']++;
            } else {
                $hasil['gagal']++;
            }
        }

        return $hasil;
    }

    /**
     * Pindai semua pengguna berlangganan dan kirim peristiwa baru.
     *
     * @return array{pengguna: int, terkirim: int, dilewati: int, gagal: int}
     */
    public function pindai(): array
    {
        $ringkas = ['pengguna' => 0, 'terkirim' => 0, 'dilewati' => 0, 'gagal' => 0];
        if (! Schema::hasTable('web_push_langganan')) {
            return $ringkas;
        }
        $penggunaIds = WebPushLangganan::query()->distinct()->pluck('user_id');
        foreach (User::whereIn('id', $penggunaIds)->get() as $pengguna) {
            $ringkas['pengguna']++;
            $hasil = $this->pindaiPengguna($pengguna);
            foreach (['terkirim', 'dilewati', 'gagal'] as $kunci) {
                $ringkas[$kunci] += $hasil[$kunci];
            }
        }
        // Catatan anti dobel cukup disimpan 90 hari.
        DB::table('web_push_terkirim')
            ->where('created_at', '<', now()->subDays(90))
            ->delete();

        return $ringkas;
    }

    /** @return array{terkirim: int, dilewati: int, gagal: int} */
    public function pindaiPengguna(User $pengguna): array
    {
        $hasil = ['terkirim' => 0, 'dilewati' => 0, 'gagal' => 0];
        $langganan = WebPushLangganan::where('user_id', $pengguna->id)->get();
        if ($langganan->isEmpty()) {
            return $hasil;
        }
        $saklar = self::saklar($pengguna);
        $sudah = DB::table('web_push_terkirim')
            ->where('user_id', $pengguna->id)
            ->pluck('kunci')
            ->flip();
        $batasWaktu = now()->subHours(self::JENDELA_JAM);
        $dikirim = 0;

        foreach ($this->peristiwa($pengguna) as $item) {
            if (isset($sudah[$item['kunci']])) {
                continue;
            }
            $jenis = $item['jenis'];
            $lama = ! $item['waktu'] || $item['waktu']->lt($batasWaktu);
            if ($lama || ! ($saklar[$jenis] ?? true) || $dikirim >= self::MAKS_PER_PINDAI) {
                $this->catat($pengguna->id, $item, 'dilewati');
                $hasil['dilewati']++;
                continue;
            }
            $berhasil = false;
            $semuaKedaluwarsa = true;
            foreach ($langganan as $satu) {
                $status = $this->push->kirim($satu, [
                    'judul' => 'LapakPilot',
                    'isi' => self::JENIS[$jenis][2] ?? 'Ada kabar baru di LapakPilot.',
                    'url' => $item['url'],
                    'tag' => $item['kunci'],
                    'jenis' => $jenis,
                ], $jenis === 'persetujuan' ? 'high' : 'normal');
                if ($status >= 200 && $status < 300) {
                    $berhasil = true;
                    $semuaKedaluwarsa = false;
                } elseif ($status !== 404 && $status !== 410) {
                    $semuaKedaluwarsa = false;
                }
            }
            if ($berhasil || $semuaKedaluwarsa) {
                // Sukses di satu perangkat cukup. Semua kedaluwarsa berarti
                // tidak ada perangkat tersisa, peristiwa ditutup jujur.
                $this->catat($pengguna->id, $item, $berhasil ? 'terkirim' : 'dilewati');
                $hasil[$berhasil ? 'terkirim' : 'dilewati']++;
                $dikirim++;
            } else {
                // Gagal sementara tidak dicatat, pemindaian berikut mencoba lagi
                // selama peristiwa masih dalam jendela 48 jam.
                $hasil['gagal']++;
            }
        }

        return $hasil;
    }

    /**
     * Peristiwa pengguna dari sumber notifikasi yang sudah ada.
     *
     * @return array<int, array{kunci: string, jenis: string, url: string, waktu: mixed}>
     */
    public function peristiwa(User $pengguna): array
    {
        $item = [];

        if ($pengguna->store_id) {
            $toko = Store::find($pengguna->store_id);
            if ($toko) {
                foreach (NotifikasiPenjual::untukToko($toko, $pengguna, 100) as $x) {
                    // Yang sudah dibaca di panel tidak di-push lagi.
                    if (! $x['belum']) {
                        continue;
                    }
                    $item[] = [
                        'kunci' => $x['kunci'],
                        'jenis' => $x['jenis'],
                        'url' => $x['url'],
                        'waktu' => $x['waktu'],
                    ];
                }
            }
        }

        // Pembeli: perubahan status pesanan miliknya sendiri.
        Order::where('user_id', $pengguna->id)
            ->whereIn('status', ['paid', 'packed', 'shipped', 'done', 'cancelled'])
            ->latest('status_diubah_pada')->limit(30)->get()
            ->each(function (Order $o) use (&$item) {
                $item[] = [
                    'kunci' => 'pembeli-pesanan-' . $o->id . '-' . $o->status,
                    'jenis' => 'pesanan',
                    'url' => '/toko/pesanan/' . $o->id,
                    'waktu' => $o->status_diubah_pada ?? $o->updated_at,
                ];
            });

        // Pembeli: bukti bayar ditolak perlu unggah ulang, terverifikasi kabar baik.
        if (Schema::hasColumn('orders', 'payment_status')) {
            Order::where('user_id', $pengguna->id)
                ->whereIn('payment_status', ['ditolak', 'terverifikasi'])
                ->latest('updated_at')->limit(30)->get()
                ->each(function (Order $o) use (&$item) {
                    $item[] = [
                        'kunci' => 'pembeli-bukti-' . $o->id . '-' . $o->payment_status
                            . '-' . ($o->payment_verified_at?->timestamp ?? $o->updated_at?->timestamp ?? 0),
                        'jenis' => 'bukti_bayar',
                        'url' => '/toko/pesanan/' . $o->id,
                        'waktu' => $o->payment_verified_at ?? $o->updated_at,
                    ];
                });
        }

        // Pembeli: keputusan refund miliknya.
        if (Schema::hasTable('refund_requests')) {
            PengajuanRefund::where('user_id', $pengguna->id)
                ->whereIn('status', ['disetujui', 'ditolak', 'selesai_manual'])
                ->latest('updated_at')->limit(30)->get()
                ->each(function (PengajuanRefund $r) use (&$item) {
                    $item[] = [
                        'kunci' => 'pembeli-refund-' . $r->id . '-' . $r->status,
                        'jenis' => 'refund',
                        'url' => '/toko/pesanan/' . $r->order_id,
                        'waktu' => $r->diputuskan_pada ?? $r->updated_at,
                    ];
                });
        }

        // Pembeli: keputusan nego pada percakapannya sendiri.
        Approval::whereIn('status', ['approved', 'rejected'])
            ->whereHas('conversation', fn ($q) => $q->where('user_id', $pengguna->id))
            ->latest('decided_at')->limit(30)->get()
            ->each(function (Approval $a) use (&$item) {
                $item[] = [
                    'kunci' => 'pembeli-nego-' . $a->id . '-' . $a->status,
                    'jenis' => 'nego',
                    'url' => '/toko/chat/' . $a->conversation_id,
                    'waktu' => $a->decided_at ?? $a->updated_at,
                ];
            });

        // Pembeli: Pantau Harga tercapai, sekali per catatan notifikasi.
        if (Schema::hasTable('peringatan_produk') && Schema::hasColumn('peringatan_produk', 'notifikasi_pada')) {
            \App\Models\PeringatanProduk::where('user_id', $pengguna->id)
                ->where('jenis', 'harga')->where('kabari_aplikasi', true)
                ->whereNotNull('notifikasi_pada')->latest('notifikasi_pada')->limit(20)->get()
                ->each(function ($x) use (&$item) {
                    $item[] = [
                        'kunci' => 'pembeli-pantau-harga-' . $x->id . '-' . $x->notifikasi_pada->timestamp,
                        'jenis' => 'harga',
                        'url' => $x->deal_order_id ? '/toko/pesanan/' . $x->deal_order_id . '/checkout' : '/toko/notifikasi?jenis=harga',
                        'waktu' => $x->notifikasi_pada,
                    ];
                });
        }

        // Urut terbaru dulu agar batas per pindai memprioritaskan yang segar.
        usort($item, fn ($a, $b) => ($b['waktu']?->timestamp ?? 0) <=> ($a['waktu']?->timestamp ?? 0));

        return $item;
    }

    private function catat(int $userId, array $item, string $status): void
    {
        DB::table('web_push_terkirim')->insertOrIgnore([
            'user_id' => $userId,
            'kunci' => $item['kunci'],
            'jenis' => $item['jenis'],
            'status' => $status,
            'created_at' => now(),
        ]);
    }
}
