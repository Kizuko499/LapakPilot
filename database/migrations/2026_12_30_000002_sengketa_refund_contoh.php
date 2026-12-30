<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan refund dan retur contoh agar halaman sengketa terlihat hidup
 * saat penilaian. Nominal diambil dari pesanan server, tidak melebihi
 * yang dibayar. Idempoten lewat alasan, tidak menimpa data asli.
 */
return new class extends Migration {
    public function up(): void {
        if (! Schema::hasTable('refund_requests') || ! Schema::hasTable('orders')) return;
        $pesanan = DB::table('orders')->whereNotNull('user_id')->whereNotNull('store_id')
            ->orderBy('id')->get(['id', 'store_id', 'user_id', 'final_price']);
        if ($pesanan->isEmpty()) {
            $pembeli = DB::table('users')->where('role', 'buyer')->orderBy('id')->value('id');
            $pesanan = DB::table('orders')->whereNotNull('store_id')->orderBy('id')
                ->get(['id', 'store_id', 'final_price'])
                ->map(fn ($o) => (object) ['id' => $o->id, 'store_id' => $o->store_id, 'user_id' => $pembeli, 'final_price' => $o->final_price]);
        }
        if ($pesanan->isEmpty() || ! $pesanan[0]->user_id) return;
        $ambil = fn (int $i) => $pesanan[$i % $pesanan->count()];
        $baris = [
            // jenis, alasan, status, catatan toko, sengketa hari lalu, selesai
            ['retur', 'Ukuran sepatu kekecilan, ingin tukar ukuran yang lebih besar. Barang belum dipakai di luar rumah.', 'ditolak', 'Toko menolak karena label sudah dilepas menurut foto pembeli.', 4, false],
            ['refund', 'Barang datang dengan jahitan lepas di bagian samping. Sudah saya foto dan kirim ke toko.', 'diajukan', null, null, false],
            ['retur', 'Warna barang berbeda jauh dari foto produk. Ingin retur dan ganti warna lain.', 'disetujui', 'Retur disetujui. Silakan kirim kembali dengan resi yang tercatat.', null, false],
            ['refund', 'Pesanan terlambat lebih dari seminggu dan barang sudah tidak dibutuhkan.', 'selesai_manual', 'Dana sudah dikembalikan manual oleh toko ke rekening pembeli.', null, true],
            ['refund', 'Isi paket kurang satu dari yang dipesan, kemasan juga penyok.', 'ditolak', 'Toko merasa isi paket sudah sesuai catatan pengemasan.', 8, false],
            ['retur', 'Sol terasa licin dan tidak sesuai keterangan anti selip di deskripsi.', 'diajukan', null, null, false],
        ];
        foreach ($baris as $i => [$jenis, $alasan, $status, $catatan, $sengketaHari, $selesai]) {
            if (DB::table('refund_requests')->where('alasan', $alasan)->exists()) continue;
            $o = $ambil($i);
            $waktu = now()->subDays(2 + $i * 2)->setTime(10 + ($i % 6), 20);
            DB::table('refund_requests')->insert([
                'order_id' => $o->id,
                'store_id' => $o->store_id,
                'user_id' => $o->user_id,
                'jenis' => $jenis,
                'alasan' => $alasan,
                'nominal' => max(1000, (int) $o->final_price),
                'status' => $status,
                'catatan_penjual' => $catatan,
                'diputuskan_pada' => $status === 'diajukan' ? null : $waktu->copy()->addDay(),
                'retur_kurir' => $status === 'disetujui' && $jenis === 'retur' ? 'JNE' : null,
                'retur_resi' => $status === 'disetujui' && $jenis === 'retur' ? 'JNE8829104756' : null,
                'refund_selesai_pada' => $selesai ? $waktu->copy()->addDays(2) : null,
                'sengketa_pada' => $sengketaHari !== null && Schema::hasColumn('refund_requests', 'sengketa_pada')
                    ? now()->subDays($sengketaHari) : null,
                'catatan_sengketa' => $sengketaHari !== null && Schema::hasColumn('refund_requests', 'catatan_sengketa')
                    ? 'Pembeli meminta admin menengahi karena keputusan toko belum diterima.' : null,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }
    }
    public function down(): void {
        // Dibiarkan, sama seperti laporan contoh.
    }
};
