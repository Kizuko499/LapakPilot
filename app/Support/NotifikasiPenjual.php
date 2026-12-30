<?php

namespace App\Support;

use App\Models\Approval;
use App\Models\Conversation;
use App\Models\NegoLanjutan;
use App\Models\Order;
use App\Models\PengajuanRefund;
use App\Models\PengumumanPlatform;
use App\Models\Product;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Notifikasi penjual diturunkan dari data asli toko sendiri, bukan tabel
 * karangan. Setiap item punya kunci stabil per peristiwa, jadi status
 * dibaca bisa disimpan di preferensi pemilik tanpa migrasi baru.
 */
class NotifikasiPenjual
{
    public const KUNCI_PREFERENSI = 'notif_penjual_dibaca';

    /**
     * Alasan panel notifikasi kosong karena Batasan Nara, atau null bila
     * panel berjalan normal. Panel tetap tampil dengan alasan ini, bukan
     * hilang atau kosong tanpa penjelasan di luar jam aktif.
     */
    public static function alasanDitahan(?Store $toko): ?string
    {
        if (! $toko) return null;
        $setelan = BatasanNara::dariToko($toko);
        if (! $setelan['aktif']) {
            return 'Notifikasi ditahan karena Nara sedang mati di Pengaturan Nara. Nyalakan Nara untuk menerima kabar lagi, keputusan sensitif tetap bisa kamu kerjakan manual.';
        }
        if (! ($setelan['kemampuan']['notifikasi'] ?? true)) {
            return 'Notifikasi ditahan karena saklar Notifikasi Nara mati di Pengaturan Nara. Nyalakan saklarnya untuk menerima kabar lagi.';
        }
        if (! BatasanNara::dalamJam($setelan)) {
            return 'Notifikasi ditahan di luar jam aktif Nara '
                . str_replace(':', '.', $setelan['jam_mulai']) . ' sampai '
                . str_replace(':', '.', $setelan['jam_selesai'])
                . ' WIB. Panel ini tetap tampil, kabar muncul lagi pada jam aktif.';
        }
        return null;
    }

    /** @return Collection<int, array<string, mixed>> */
    public static function untukToko(?Store $toko, ?User $pengguna = null, int $batas = 30): Collection
    {
        if (! $toko || self::alasanDitahan($toko) !== null) {
            return collect();
        }

        $dibaca = self::daftarDibaca($pengguna);
        $item = collect();

        Approval::where('store_id', $toko->id)->where('status', 'pending')
            ->latest()->limit($batas)->get()
            ->each(function (Approval $a) use ($item) {
                $item->push([
                    'kunci' => 'persetujuan-' . $a->id,
                    'jenis' => 'persetujuan',
                    'label' => 'Persetujuan',
                    'judul' => ($a->type === 'below_floor' ? 'Nego di bawah batas harga' : AntreanPersetujuan::label($a->type)) . ' menunggu keputusan',
                    'isi' => 'Keputusan sensitif tetap oleh pemilik toko.',
                    'waktu' => $a->created_at,
                    'url' => '/persetujuan/' . $a->id,
                ]);
            });

        Order::with('product')->where('store_id', $toko->id)
            ->whereIn('status', ['created', 'waiting_approval'])
            ->latest()->limit($batas)->get()
            ->each(function (Order $o) use ($item) {
                $item->push([
                    'kunci' => 'pesanan-' . $o->id . '-' . $o->status,
                    'jenis' => 'pesanan',
                    'label' => 'Pesanan',
                    'judul' => 'Pesanan #' . $o->id . ' · ' . ($o->product->name ?? 'Produk'),
                    'isi' => StatusPesanan::labelPesanan($o) . ' · Rp' . number_format((int) $o->final_price, 0, ',', '.'),
                    'waktu' => $o->updated_at ?? $o->created_at,
                    'url' => '/pesanan/' . $o->id . '/detail',
                ]);
            });

        NegoLanjutan::with('product')->where('store_id', $toko->id)->where('status', 'pending')
            ->latest()->limit($batas)->get()
            ->each(function (NegoLanjutan $n) use ($item) {
                $item->push([
                    'kunci' => 'nego-' . $n->id,
                    'jenis' => 'nego',
                    'label' => 'Nego lanjutan',
                    'judul' => 'Nego lanjutan ' . ($n->product->name ?? 'produk') . ' menunggu',
                    'isi' => 'Tawaran pembeli Rp' . number_format((int) $n->tawaran_pembeli, 0, ',', '.') . '.',
                    'waktu' => $n->created_at,
                    'url' => '/nego-lanjutan',
                ]);
            });

        if (Schema::hasColumn('conversations', 'seller_last_read_message_id')) {
            Conversation::with(['product', 'messages' => fn ($q) => $q->where('sender', 'buyer')->latest('id')->limit(1)])
                ->where('store_id', $toko->id)->whereNull('archived_at')->whereNull('spam_at')
                ->where('is_simulation', false)
                ->whereExists(fn ($x) => $x->selectRaw('1')->from('messages')
                    ->whereColumn('messages.conversation_id', 'conversations.id')
                    ->where('messages.sender', 'buyer')
                    ->whereRaw('messages.id > COALESCE(conversations.seller_last_read_message_id, 0)'))
                ->latest('updated_at')->limit($batas)->get()
                ->each(function (Conversation $c) use ($item) {
                    $pesan = $c->messages->first();
                    if (! $pesan) {
                        return;
                    }
                    $isi = trim((string) $pesan->body);
                    $item->push([
                        'kunci' => 'chat-' . $c->id . '-' . $pesan->id,
                        'jenis' => 'chat',
                        'label' => 'Kotak Masuk',
                        'judul' => 'Pesan baru dari ' . ($c->buyer_name ?: 'pembeli'),
                        'isi' => mb_strlen($isi) > 96 ? mb_substr($isi, 0, 96) . '…' : ($isi ?: 'Pesan pembeli belum dibaca.'),
                        'waktu' => $pesan->created_at,
                        'url' => '/kotak-masuk/' . $c->id,
                    ]);
                });
        }

        Review::with('product')->whereNull('balasan_toko')->whereNull('disembunyikan_pada')
            ->whereHas('product', fn ($q) => $q->where('store_id', $toko->id))
            ->latest()->limit($batas)->get()
            ->each(function (Review $r) use ($item) {
                $item->push([
                    'kunci' => 'ulasan-' . $r->id,
                    'jenis' => 'ulasan',
                    'label' => 'Ulasan',
                    'judul' => 'Ulasan ' . $r->rating . ' bintang belum dibalas',
                    'isi' => ($r->product->name ?? 'Produk') . ' · ' . ($r->buyer_name ?: 'Pembeli'),
                    'waktu' => $r->created_at,
                    'url' => '/ulasan',
                ]);
            });

        Product::where('store_id', $toko->id)->where('is_active', true)->where('stock', '<=', 3)
            ->orderBy('stock')->latest('updated_at')->limit($batas)->get()
            ->each(function (Product $p) use ($item) {
                $item->push([
                    'kunci' => 'stok-' . $p->id . '-' . $p->stock,
                    'jenis' => 'stok',
                    'label' => 'Stok',
                    'judul' => 'Stok menipis: ' . $p->name,
                    'isi' => 'Sisa ' . $p->stock . ' pcs. Periksa katalog sebelum kehabisan.',
                    'waktu' => $p->updated_at ?? $p->created_at,
                    'url' => '/katalog/' . $p->id . '/ubah',
                ]);
            });

        // Bukti bayar QRIS menunggu verifikasi manusia.
        if (Schema::hasColumn('orders', 'payment_status')) {
            Order::where('store_id', $toko->id)
                ->where('payment_status', 'menunggu_verifikasi')
                ->latest('payment_proof_uploaded_at')->limit($batas)->get()
                ->each(function (Order $o) use ($item) {
                    $item->push([
                        'kunci' => 'bukti-bayar-' . $o->id . '-' . ($o->payment_proof_uploaded_at?->timestamp ?? 0),
                        'jenis' => 'bukti_bayar',
                        'label' => 'Bukti bayar',
                        'judul' => 'Bukti bayar pesanan #' . $o->id . ' menunggu verifikasi',
                        'isi' => 'Periksa bukti dan nominal persisnya sebelum menyetujui.',
                        'waktu' => $o->payment_proof_uploaded_at ?? $o->updated_at,
                        'url' => '/pesanan/' . $o->id . '/detail',
                    ]);
                });
        }

        // Pengajuan refund atau retur menunggu keputusan manusia.
        if (Schema::hasTable('refund_requests')) {
            PengajuanRefund::where('store_id', $toko->id)->where('status', 'diajukan')
                ->latest()->limit($batas)->get()
                ->each(function (PengajuanRefund $r) use ($item) {
                    $item->push([
                        'kunci' => 'refund-' . $r->id,
                        'jenis' => 'refund',
                        'label' => 'Refund',
                        'judul' => 'Pengajuan ' . $r->jenis . ' pesanan #' . $r->order_id . ' menunggu keputusan',
                        'isi' => 'Keputusan refund selalu oleh pemilik toko.',
                        'waktu' => $r->created_at,
                        'url' => '/pesanan/' . $r->order_id . '/detail',
                    ]);
                });
        }

        foreach (PengumumanPlatform::tayang('penjual') as $umum) {
            $item->push([
                'kunci' => 'pengumuman-' . $umum->id,
                'jenis' => 'pengumuman',
                'label' => 'Pengumuman',
                'judul' => $umum->jenisLabel() . ': ' . $umum->judul,
                'isi' => $umum->isi,
                'waktu' => $umum->mulai_pada ?? $umum->created_at,
                'url' => $umum->tautan ?: '/konsol',
            ]);
        }

        // Staf non-Admin hanya menerima notifikasi menu yang diizinkan
        // pemilik. Pemilik dan Admin penuh, pengumuman platform untuk semua.
        $staf = $pengguna && ! $pengguna->penjual() ? $pengguna->keanggotaanStaf() : null;
        if ($staf && ! $staf->admin()) {
            $petaIzin = ['persetujuan' => 'persetujuan', 'pesanan' => 'pesanan',
                'bukti_bayar' => 'pesanan', 'refund' => 'pesanan', 'nego' => 'kotak',
                'chat' => 'kotak', 'ulasan' => 'ulasan', 'stok' => 'katalog'];
            $item = $item->filter(fn (array $x) => $x['jenis'] === 'pengumuman'
                || (isset($petaIzin[$x['jenis']]) && $staf->boleh($petaIzin[$x['jenis']])));
        } elseif ($pengguna && ! $pengguna->penjual() && ! $staf) {
            // Akun tanpa keanggotaan hidup tidak menerima data toko apa pun.
            $item = $item->filter(fn (array $x) => $x['jenis'] === 'pengumuman');
        }

        return $item->unique('kunci')
            ->map(fn (array $x) => $x + ['belum' => ! array_key_exists($x['kunci'], $dibaca)])
            ->sortByDesc(fn (array $x) => $x['waktu']?->timestamp ?? 0)
            ->take($batas)
            ->values();
    }

    public static function belumDibaca(?Store $toko, ?User $pengguna = null): int
    {
        return self::untukToko($toko, $pengguna)->where('belum', true)->count();
    }

    /** Tandai kunci yang benar benar milik toko ini. Mengembalikan item sah. */
    public static function tandai(Store $toko, User $pengguna, array $kunci): Collection
    {
        $sah = self::untukToko($toko, $pengguna, 100)
            ->filter(fn (array $x) => in_array($x['kunci'], $kunci, true))
            ->values();

        if ($sah->isEmpty()) {
            return $sah;
        }

        $pref = is_array($pengguna->preferences) ? $pengguna->preferences : [];
        $dibaca = self::daftarDibaca($pengguna);
        foreach ($sah as $x) {
            $dibaca[$x['kunci']] = now()->toIso8601String();
        }
        // Batasi riwayat baca agar preferensi tidak tumbuh tanpa batas.
        $dibaca = array_slice($dibaca, -300, null, true);
        $pref[self::KUNCI_PREFERENSI] = $dibaca;
        $pengguna->update(['preferences' => $pref]);

        return $sah;
    }

    /** @return array<string, string> */
    private static function daftarDibaca(?User $pengguna): array
    {
        $dibaca = $pengguna?->preferences[self::KUNCI_PREFERENSI] ?? [];
        return is_array($dibaca) ? $dibaca : [];
    }
}
