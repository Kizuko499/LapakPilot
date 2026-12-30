<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Laporan pembeli contoh agar antrean moderasi dan riwayat laporan
 * terlihat hidup saat penilaian. Idempoten: kunci alasan + keterangan,
 * tidak menimpa laporan asli. Teks tampilan wajar, tanpa label khusus.
 */
return new class extends Migration {
    public function up(): void {
        if (! Schema::hasTable('laporan_moderasi')) return;
        $pelapor = DB::table('users')->where('role', 'buyer')->orderBy('id')->value('id');
        $produk = DB::table('products')->orderBy('id')->pluck('id')->all();
        $toko = DB::table('stores')->orderBy('id')->pluck('id')->all();
        if (! $produk && ! $toko) return;
        $p = fn (int $i) => $produk[$i % max(1, count($produk))] ?? ($toko[0] ?? 1);
        $t = fn (int $i) => $toko[$i % max(1, count($toko))] ?? ($produk[0] ?? 1);
        $baris = [
            ['produk', $p(0), 'Foto produk tidak sesuai barang', 'Foto menampilkan warna putih bersih, barang yang datang kekuningan. Mohon dicek penjualnya.', 'menunggu', null, 1],
            ['produk', $p(1), 'Deskripsi ukuran membingungkan', 'Panduan ukuran di deskripsi berbeda dengan jawaban agen. Saya jadi ragu memilih size.', 'menunggu', null, 2],
            ['toko', $t(0), 'Balasan toko sangat lambat', 'Chat sejak kemarin belum dibalas padahal status agen aktif. Pesanan saya belum ada kabar.', 'menunggu', null, 3],
            ['produk', $p(2), 'Harga berubah saat checkout', 'Harga di halaman produk berbeda dengan total saat checkout, selisihnya cukup besar.', 'selesai', 'Sudah ditinjau. Selisih berasal dari kupon yang kedaluwarsa, penjual sudah memperbarui keterangan harga.', 5],
            ['toko', $t(1), 'Ongkir tidak sesuai keterangan', 'Keterangan toko menyebut ongkir dalam kota sepuluh ribu, tetapi ditagih lebih.', 'selesai', 'Sudah ditinjau. Penjual mengoreksi tarif ongkir dan mengembalikan selisih ke pembeli.', 7],
            ['produk', $p(3), 'Stok tampil tersedia padahal habis', 'Produk bisa masuk keranjang tetapi penjual bilang stok kosong sesudah pembayaran.', 'selesai', 'Sudah ditinjau. Stok diperbarui penjual dan pembeli ditawari pengganti atau pengembalian dana.', 9],
            ['produk', $p(4), 'Ulasan terasa dibuat-buat', 'Beberapa ulasan bintang lima bahasanya mirip semua, mohon diperiksa.', 'diabaikan', 'Sudah ditinjau. Ulasan berasal dari pesanan selesai yang berbeda, tidak ditemukan pelanggaran.', 12],
            ['toko', $t(2), 'Nama toko mirip toko lain', 'Nama dan logo toko ini mirip toko yang sudah lama saya ikuti, takutnya peniruan.', 'diabaikan', 'Sudah ditinjau. Pemilik dan alamat berbeda, tidak ada unsur peniruan yang terbukti.', 15],
            ['produk', $p(5), 'Klaim garansi tidak jelas', 'Deskripsi menyebut garansi tetapi syaratnya tidak ditulis. Mohon penjual melengkapi.', 'menunggu', null, 0],
        ];
        foreach ($baris as [$jenis, $target, $alasan, $keterangan, $status, $hasil, $hariLalu]) {
            $ada = DB::table('laporan_moderasi')
                ->where('alasan', $alasan)->where('keterangan', $keterangan)->exists();
            if ($ada) continue;
            $waktu = now()->subDays($hariLalu)->setTime(9 + ($hariLalu % 8), 15);
            DB::table('laporan_moderasi')->insert([
                'pelapor_id' => $pelapor,
                'jenis' => $jenis,
                'target_id' => $target,
                'alasan' => $alasan,
                'keterangan' => $keterangan,
                'status' => $status,
                'hasil' => $hasil,
                'ditinjau_pada' => $status === 'menunggu' ? null : $waktu->copy()->addHours(5),
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }
    }
    public function down(): void {
        // Data contoh dibiarkan, menghapusnya bisa ikut menghapus laporan asli
        // yang kebetulan sama. Pembersihan manual lewat Kelola Admin bila perlu.
    }
};
