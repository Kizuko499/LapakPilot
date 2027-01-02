<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\PengajuanRefund;
use App\Models\PeristiwaPengiriman;
use App\Services\Sambungan\SambunganService;
use App\Support\PembayaranQris;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * QRIS manual + bukti bayar, refund/retur manual, resi dan linimasa kurir.
 * Berkas gambar di disk privat dan hanya disajikan ke pembeli pemilik
 * pesanan atau penjual pemilik toko. Keputusan uang selalu manusia.
 */
class PembayaranPengirimanController extends Controller
{
    private const ATURAN_GAMBAR = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072',
        'dimensions:min_width=100,min_height=100'];

    private const PESAN_GAMBAR = [
        'gambar.required' => 'Pilih gambar dulu.',
        'gambar.image' => 'Berkas harus berupa gambar.',
        'gambar.mimes' => 'Gambar harus JPG, PNG, atau WebP.',
        'gambar.max' => 'Ukuran gambar maksimal 3 MB.',
        'gambar.dimensions' => 'Gambar terlalu kecil, minimal 100 x 100 piksel.',
        'bukti.required' => 'Pilih gambar bukti dulu.',
        'bukti.image' => 'Berkas bukti harus berupa gambar.',
        'bukti.mimes' => 'Bukti harus JPG, PNG, atau WebP.',
        'bukti.max' => 'Ukuran bukti maksimal 3 MB.',
        'bukti.dimensions' => 'Gambar bukti terlalu kecil, minimal 100 x 100 piksel.',
    ];

    /** Pembeli pemilik pesanan saja, IDOR ditolak. */
    private function pesananPembeli(Order $order): Order
    {
        abort_unless($order->user_id !== null && (int) $order->user_id === (int) auth()->id(), 403);
        abort_if(auth()->user()?->pemilikToko($order->store_id), 403);
        return $order;
    }

    /** Yang berhak memutuskan bukti bayar dan refund: pemilik, Admin, Kasir toko ini. */
    private function bolehPutuskanUang(int $storeId): bool {
        $user = auth()->user();
        if (! $user) return false;
        if ($user->pemilikToko($storeId) || $user->adminToko()) {
            return (int) $user->store_id === $storeId;
        }
        $staf = $user->keanggotaanStaf();
        return $staf && (int) $user->store_id === $storeId
            && \App\Models\IzinStafToko::peranNormal($staf->peran) === 'kasir';
    }

    private function sajikanPrivat(?string $path)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // ---------- Pengaturan QRIS toko (penjual) ----------

    public function qrisSimpan(Request $request)
    {
        if ($redirect = \App\Support\VerifikasiSegar::wajib($request, 'ganti QRIS toko')) return $redirect;
        $store = $this->tokoAktif();
        $data = $request->validate([
            'qris_receiver_name' => ['nullable', 'string', 'max:120'],
            'qris_enabled' => ['nullable', 'boolean'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072',
                'dimensions:min_width=100,min_height=100'],
        ], self::PESAN_GAMBAR);

        $aktif = (bool) ($data['qris_enabled'] ?? false);
        $nama = trim((string) ($data['qris_receiver_name'] ?? ''));
        $punyaGambar = $request->hasFile('gambar') || ! empty($store->qris_image_path);
        if ($aktif && ($nama === '' || ! $punyaGambar)) {
            return back()->withInput()->with('gagal',
                'QRIS belum bisa diaktifkan. Isi nama penerima dan unggah gambar QRIS toko dulu.');
        }

        if ($request->hasFile('gambar')) {
            $path = $request->file('gambar')->store('qris-toko/' . $store->id, 'local');
            if ($store->qris_image_path) Storage::disk('local')->delete($store->qris_image_path);
            $store->qris_image_path = $path;
        }
        $store->qris_receiver_name = $nama !== '' ? $nama : null;
        $store->qris_enabled = $aktif;
        $store->save();

        return back()->with('sukses', $aktif
            ? 'QRIS manual aktif. Pembeli bisa memilih QRIS manual saat checkout, bukti bayar kamu verifikasi sendiri di detail pesanan.'
            : 'Pengaturan QRIS tersimpan dan QRIS manual sedang nonaktif.');
    }

    /** Pratinjau gambar QRIS untuk pemilik toko di pengaturan. */
    public function qrisGambarToko()
    {
        return $this->sajikanPrivat($this->tokoAktif()->qris_image_path);
    }

    /** Gambar QRIS untuk pembeli pemilik pesanan QRIS ini. */
    public function qrisGambarPesanan(Order $order)
    {
        $this->pesananPembeli($order);
        abort_unless($order->payment_method === 'qris_manual', 404);
        return $this->sajikanPrivat($order->store?->qris_image_path);
    }

    // ---------- Bukti bayar ----------

    public function buktiUnggah(Request $request, Order $order, SambunganService $sambungan)
    {
        $this->pesananPembeli($order);
        abort_unless($order->payment_method === 'qris_manual' && $order->status === 'created'
            && in_array($order->payment_status, ['menunggu_bayar', 'ditolak'], true), 403,
            'Bukti bayar hanya bisa diunggah untuk pesanan QRIS yang belum terverifikasi.');
        $request->validate(['bukti' => self::ATURAN_GAMBAR], self::PESAN_GAMBAR);

        $path = $request->file('bukti')->store('bukti-bayar/' . $order->store_id . '/' . $order->id, 'local');
        $lama = $order->payment_proof_path;
        $order->update([
            'payment_proof_path' => $path,
            'payment_proof_uploaded_at' => now(),
            'payment_status' => 'menunggu_verifikasi',
            'payment_rejection_reason' => null,
        ]);
        if ($lama && $lama !== $path) Storage::disk('local')->delete($lama);
        PembayaranQris::audit($order, 'pembayaran:bukti_diunggah',
            'Pembeli mengunggah bukti bayar QRIS Rp' . number_format(PembayaranQris::totalBayar($order), 0, ',', '.')
            . ', menunggu verifikasi toko.');
        $order->load(['product', 'store']);
        $sambungan->notifikasiPesanan($order->store, $order, 'bukti bayar QRIS masuk dan menunggu verifikasimu');

        return back()->with('sukses', 'Bukti bayar terkirim. Status pesanan sekarang Menunggu verifikasi pembayaran, toko memeriksa nominal persis dan nama penerima.');
    }

    /** Bukti bayar untuk pembeli pemilik pesanan dan yang berhak memutuskannya. */
    public function buktiLihat(Order $order)
    {
        $user = auth()->user();
        $boleh = $user && ((int) $order->user_id === (int) $user->id || $this->bolehPutuskanUang((int) $order->store_id));
        abort_unless($boleh, 403);
        return $this->sajikanPrivat($order->payment_proof_path);
    }

    public function buktiPutuskan(Request $request, Order $order, SambunganService $sambungan)
    {
        $this->pastikanMilikToko($order);
        if ($redirect = \App\Support\VerifikasiSegar::wajib($request, 'keputusan bukti bayar')) return $redirect;
        $data = $request->validate([
            'keputusan' => ['required', 'in:terima,tolak'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);
        if ($data['keputusan'] === 'tolak' && trim((string) ($data['alasan'] ?? '')) === '') {
            return back()->with('gagal', 'Tulis alasan penolakan supaya pembeli tahu yang harus diperbaiki.');
        }

        $hasil = DB::transaction(function () use ($order, $data) {
            $o = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $o || $o->payment_method !== 'qris_manual' || $o->status !== 'created'
                || $o->payment_status !== 'menunggu_verifikasi') return null;
            if ($data['keputusan'] === 'terima') {
                $o->update(['payment_status' => 'terverifikasi', 'payment_verified_at' => now(),
                    'payment_rejection_reason' => null, 'status' => 'paid']);
            } else {
                $o->update(['payment_status' => 'ditolak',
                    'payment_rejection_reason' => trim((string) $data['alasan'])]);
            }
            return $o;
        });
        if (! $hasil) return back()->with('gagal', 'Bukti bayar pesanan ini sudah diputuskan atau tidak lagi menunggu verifikasi.');

        $order->refresh()->load(['product', 'store']);
        if ($data['keputusan'] === 'terima') {
            PembayaranQris::audit($order, 'pembayaran:bukti_diterima',
                'Toko menerima bukti bayar QRIS Rp' . number_format(PembayaranQris::totalBayar($order), 0, ',', '.')
                . ', pesanan menjadi Dibayar.');
            $sambungan->notifikasiPesanan($order->store, $order, 'bukti bayar QRIS kamu terima, pesanan siap dikemas');
            return back()->with('sukses', 'Bukti bayar diterima. Pesanan #' . $order->id . ' sekarang Dibayar dan siap dikemas.');
        }
        PembayaranQris::audit($order, 'pembayaran:bukti_ditolak',
            'Toko menolak bukti bayar QRIS. Alasan: ' . trim((string) $data['alasan']));
        return back()->with('sukses', 'Bukti bayar ditolak dengan alasan tercatat. Pembeli bisa mengunggah bukti baru.');
    }

    // ---------- Refund dan retur ----------

    public function refundAjukan(Request $request, Order $order, SambunganService $sambungan)
    {
        $this->pesananPembeli($order);
        abort_unless(PembayaranQris::bolehRefund($order), 403,
            'Refund atau retur hanya bisa diajukan untuk pesanan yang sudah dibayar atau selesai.');
        $data = $request->validate([
            'jenis' => ['required', 'in:refund,retur'],
            'alasan' => ['required', 'string', 'min:10', 'max:1000'],
            'nominal' => ['nullable', 'integer', 'min:1'],
            'bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072',
                'dimensions:min_width=100,min_height=100'],
        ], self::PESAN_GAMBAR);

        $sisa = PembayaranQris::sisaRefund($order);
        $nominal = (int) ($data['nominal'] ?? $sisa);
        if ($sisa <= 0) return back()->with('gagal', 'Seluruh nominal pesanan ini sudah diajukan atau dikembalikan.');
        if ($nominal > $sisa) {
            return back()->withInput()->with('gagal',
                'Nominal melebihi yang sudah dibayar. Maksimal Rp' . number_format($sisa, 0, ',', '.') . ' dari server.');
        }
        $aktif = PengajuanRefund::where('order_id', $order->id)
            ->whereIn('status', ['diajukan', 'disetujui'])->exists();
        if ($aktif) return back()->with('gagal', 'Masih ada pengajuan refund atau retur yang berjalan untuk pesanan ini.');

        $path = $request->hasFile('bukti')
            ? $request->file('bukti')->store('bukti-refund/' . $order->store_id . '/' . $order->id, 'local')
            : null;
        $pengajuan = DB::transaction(function () use ($order, $data, $nominal, $path) {
            $o = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $o || ! PembayaranQris::bolehRefund($o)) return null;
            if (PengajuanRefund::where('order_id', $o->id)->whereIn('status', ['diajukan', 'disetujui'])->exists()) return null;
            if ($nominal > PembayaranQris::sisaRefund($o)) return null;
            return PengajuanRefund::create([
                'order_id' => $o->id, 'store_id' => $o->store_id, 'user_id' => auth()->id(),
                'jenis' => $data['jenis'], 'alasan' => trim($data['alasan']), 'bukti_path' => $path,
                'nominal' => $nominal, 'status' => 'diajukan',
            ]);
        });
        if (! $pengajuan) return back()->with('gagal', 'Pengajuan refund tidak bisa dibuat: masih ada pengajuan berjalan atau nominal melebihi sisa yang bisa dikembalikan.');
        PembayaranQris::audit($order, 'refund:diajukan',
            'Pembeli mengajukan ' . $data['jenis'] . ' Rp' . number_format($nominal, 0, ',', '.')
            . '. Keputusan wajib manusia pemilik toko.');
        $order->load(['product', 'store']);
        $sambungan->notifikasiPesanan($order->store, $order,
            'pengajuan ' . $data['jenis'] . ' Rp' . number_format($nominal, 0, ',', '.') . ' menunggu keputusanmu');

        return back()->with('sukses', 'Pengajuan ' . $data['jenis'] . ' terkirim ke toko. Keputusan ada di pemilik toko, bukan agen, dan dana tidak bergerak otomatis.');
    }

    public function refundBuktiLihat(PengajuanRefund $pengajuan)
    {
        $user = auth()->user();
        $boleh = $user && ((int) $pengajuan->user_id === (int) $user->id || $this->bolehPutuskanUang((int) $pengajuan->store_id));
        abort_unless($boleh, 403);
        return $this->sajikanPrivat($pengajuan->bukti_path);
    }

    public function refundPutuskan(Request $request, PengajuanRefund $pengajuan)
    {
        $this->pastikanMilikToko($pengajuan);
        if ($redirect = \App\Support\VerifikasiSegar::wajib($request, 'keputusan refund')) return $redirect;
        $data = $request->validate([
            'keputusan' => ['required', 'in:setujui,tolak'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);
        if ($data['keputusan'] === 'tolak' && trim((string) ($data['catatan'] ?? '')) === '') {
            return back()->with('gagal', 'Tulis catatan penolakan untuk pembeli.');
        }
        $hasil = DB::transaction(function () use ($pengajuan, $data) {
            $p = PengajuanRefund::whereKey($pengajuan->id)->lockForUpdate()->first();
            if (! $p || $p->status !== 'diajukan') return null;
            $o = Order::whereKey($p->order_id)->lockForUpdate()->first();
            if ($data['keputusan'] === 'setujui' && $o) {
                $lain = (int) PengajuanRefund::where('order_id', $o->id)->where('id', '!=', $p->id)
                    ->whereIn('status', ['disetujui', 'selesai_manual'])->sum('nominal');
                if ($lain + (int) $p->nominal > PembayaranQris::totalBayar($o)) return null;
            }
            $p->update([
                'status' => $data['keputusan'] === 'setujui' ? 'disetujui' : 'ditolak',
                'catatan_penjual' => trim((string) ($data['catatan'] ?? '')) ?: null,
                'diputuskan_pada' => now(),
            ]);
            return $p;
        });
        if (! $hasil) return back()->with('gagal', 'Pengajuan ini sudah diputuskan.');
        $order = $hasil->order;
        PembayaranQris::audit($order, 'refund:' . $hasil->status,
            'Toko ' . ($hasil->status === 'disetujui' ? 'menyetujui' : 'menolak') . ' pengajuan '
            . $hasil->jenis . ' Rp' . number_format($hasil->nominal, 0, ',', '.') . '.'
            . ($hasil->catatan_penjual ? ' Catatan: ' . $hasil->catatan_penjual : ''));
        return back()->with('sukses', $hasil->status === 'disetujui'
            ? 'Pengajuan disetujui. ' . ($hasil->jenis === 'retur'
                ? 'Pembeli mengisi resi retur, sesudah barang kamu terima tandai diterima lalu catat pengembalian dana manual.'
                : 'Kembalikan dana secara manual ke pembeli, lalu tandai selesai manual di sini.')
            : 'Pengajuan ditolak dengan catatan tercatat untuk pembeli.');
    }

    /** Pembeli mengisi kurir dan resi balik sesudah retur disetujui. */
    public function returResi(Request $request, PengajuanRefund $pengajuan)
    {
        abort_unless((int) $pengajuan->user_id === (int) auth()->id(), 403);
        abort_unless($pengajuan->jenis === 'retur' && $pengajuan->status === 'disetujui'
            && ! $pengajuan->retur_diterima_pada, 403);
        $data = $request->validate([
            'retur_kurir' => ['required', 'string', 'max:40'],
            'retur_resi' => ['required', 'string', 'max:60'],
        ]);
        $pengajuan->update([
            'retur_kurir' => trim($data['retur_kurir']),
            'retur_resi' => trim($data['retur_resi']),
        ]);
        PembayaranQris::audit($pengajuan->order, 'retur:resi_diisi',
            'Pembeli mengirim barang retur lewat ' . $pengajuan->retur_kurir . ' resi ' . $pengajuan->retur_resi . '.');
        return back()->with('sukses', 'Resi retur tersimpan. Toko memeriksa barang yang tiba sebelum dana dikembalikan manual.');
    }

    public function returDiterima(Request $request, PengajuanRefund $pengajuan)
    {
        $this->pastikanMilikToko($pengajuan);
        if ($redirect = \App\Support\VerifikasiSegar::wajib($request, 'keputusan refund')) return $redirect;
        abort_unless($pengajuan->jenis === 'retur' && $pengajuan->status === 'disetujui'
            && $pengajuan->retur_resi && ! $pengajuan->retur_diterima_pada, 403);
        // Barang fisik sudah kembali ke toko, jadi stok dan sold_count
        // dipulihkan seperti pembatalan pesanan. Terkunci dan dicek ulang di
        // dalam transaksi supaya klik ganda tidak mengembalikan stok dua
        // kali, dan pengajuan retur kedua untuk pesanan yang sama tidak
        // mengembalikan barang yang sama untuk kedua kalinya.
        $hasil = DB::transaction(function () use ($pengajuan) {
            $p = PengajuanRefund::whereKey($pengajuan->id)->lockForUpdate()->first();
            if (! $p || $p->jenis !== 'retur' || $p->status !== 'disetujui'
                || ! $p->retur_resi || $p->retur_diterima_pada) return null;
            $order = Order::whereKey($p->order_id)->lockForUpdate()->first();
            $sudahPernah = PengajuanRefund::where('order_id', $p->order_id)
                ->where('id', '!=', $p->id)->where('jenis', 'retur')
                ->whereNotNull('retur_diterima_pada')->exists();
            $stokKembali = false;
            if ($order && $order->product_id && ! $sudahPernah) {
                $produk = Product::whereKey($order->product_id)->lockForUpdate()->first();
                if ($produk) {
                    $produk->increment('stock', $order->qty);
                    $produk->decrement('sold_count', min($order->qty, max(0, $produk->sold_count)));
                    $stokKembali = true;
                }
            }
            $p->update(['retur_diterima_pada' => now()]);
            return ['pengajuan' => $p, 'stok_kembali' => $stokKembali, 'sudah_pernah' => $sudahPernah];
        });
        if (! $hasil) return back()->with('gagal', 'Barang retur ini sudah ditandai diterima sebelumnya.');
        $pengajuan = $hasil['pengajuan'];
        PembayaranQris::audit($pengajuan->order, 'retur:diterima_toko',
            'Toko menerima barang retur resi ' . $pengajuan->retur_resi . '.'
            . ($hasil['stok_kembali'] ? ' Stok produk dikembalikan ke katalog.' : ''));
        return back()->with('sukses', 'Barang retur ditandai diterima.'
            . ($hasil['stok_kembali']
                ? ' Stok produk sudah dikembalikan ke katalog.'
                : ($hasil['sudah_pernah'] ? ' Stok pesanan ini sudah pernah dikembalikan dari retur sebelumnya.' : ''))
            . ' Kembalikan dana secara manual lalu tandai selesai manual.');
    }

    /** Catat dana sudah dikembalikan manual oleh toko, bukan transfer otomatis. */
    public function refundSelesaiManual(Request $request, PengajuanRefund $pengajuan)
    {
        $this->pastikanMilikToko($pengajuan);
        if ($redirect = \App\Support\VerifikasiSegar::wajib($request, 'keputusan refund')) return $redirect;
        abort_unless($pengajuan->status === 'disetujui', 403);
        if ($pengajuan->jenis === 'retur' && ! $pengajuan->retur_diterima_pada) {
            return back()->with('gagal', 'Barang retur belum ditandai diterima toko, dana belum bisa dicatat selesai.');
        }
        // Update bersyarat atomik: klik ganda atau race hanya satu yang
        // mencatat selesai dan menulis audit.
        $berubah = PengajuanRefund::whereKey($pengajuan->id)->where('status', 'disetujui')
            ->update(['status' => 'selesai_manual', 'refund_selesai_pada' => now()]);
        if ($berubah !== 1) return back()->with('gagal', 'Refund ini sudah dicatat selesai sebelumnya.');
        PembayaranQris::audit($pengajuan->order, 'refund:selesai_manual',
            'Toko mencatat dana Rp' . number_format($pengajuan->nominal, 0, ',', '.')
            . ' sudah dikembalikan manual ke pembeli.');
        return back()->with('sukses', 'Refund tercatat selesai manual. Sistem tidak mengirim uang otomatis, catatan ini bukti keputusan toko.');
    }

    // ---------- Resi, linimasa, label ----------

    public function resiSimpan(Request $request, Order $order)
    {
        $this->pastikanMilikToko($order);
        abort_unless(in_array($order->status, ['paid', 'packed', 'shipped'], true), 403,
            'Resi hanya bisa diisi untuk pesanan yang sudah dibayar dan belum selesai.');
        $data = $request->validate([
            'courier' => ['required', 'in:' . implode(',', array_keys(PembayaranQris::KURIR))],
            'tracking_number' => ['required', 'string', 'max:60'],
        ]);
        $resi = trim($data['tracking_number']);
        $baru = $order->tracking_number !== $resi || $order->courier !== $data['courier'];
        $order->courier = $data['courier'];
        $order->tracking_number = $resi;
        if ($order->status === 'packed') {
            $order->status = 'shipped';
            $order->shipped_at = now();
        } elseif ($order->status === 'shipped' && ! $order->shipped_at) {
            $order->shipped_at = now();
        }
        $order->save();
        if ($baru) {
            PeristiwaPengiriman::create([
                'order_id' => $order->id, 'store_id' => $order->store_id, 'created_by' => auth()->id(),
                'judul' => 'Diserahkan ke ' . $data['courier'],
                'keterangan' => 'Nomor resi ' . $resi . '. Linimasa ini diisi manual oleh penjual, bukan data API kurir.',
            ]);
            PembayaranQris::audit($order, 'pengiriman:resi_diisi',
                'Toko mengisi kurir ' . $data['courier'] . ' resi ' . $resi . '.');
        }
        return back()->with('sukses', 'Kurir dan nomor resi tersimpan.'
            . ($order->status === 'shipped' ? ' Pesanan sekarang Dikirim.' : ' Majukan status ke Dikemas lalu Dikirim saat paket berangkat.'));
    }

    public function peristiwaTambah(Request $request, Order $order)
    {
        $this->pastikanMilikToko($order);
        abort_unless(in_array($order->status, ['paid', 'packed', 'shipped', 'done'], true), 403);
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:120'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);
        PeristiwaPengiriman::create([
            'order_id' => $order->id, 'store_id' => $order->store_id, 'created_by' => auth()->id(),
            'judul' => trim($data['judul']),
            'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: null,
        ]);
        return back()->with('sukses', 'Linimasa pengiriman manual ditambah. Pembeli melihatnya di detail pesanan.');
    }

    /** Label kirim satu pesanan, PDF sederhana tanpa data sensitif berlebih. */
    public function labelCetak(Order $order)
    {
        $this->pastikanMilikToko($order);
        $order->load(['product', 'user']);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pesanan.pdf-label', [
            'store' => $this->tokoAktif(), 'orders' => collect([$order]), 'dibuatPada' => now(),
        ])->setPaper('a4', 'portrait');
        return $pdf->download('label-pesanan-' . $order->id . '.pdf');
    }
}
