<?php
namespace App\Support;

use App\Models\Catatan;
use App\Models\NaraMemori;
use App\Models\Order;
use App\Models\Store;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur Nara, Agen Toko: ringkasan barang server, diagram, kanvas, grafik,
 * memori preferensi, rencana tugas, rapikan, terjemah lokal terbatas,
 * kode dan rumus, serta aksi cepat yang selalu menunggu persetujuan pemilik.
 * Angka toko selalu dari server. Tidak ada klaim browsing atau gambar AI.
 */
class NaraFitur {
    private static function rp(int $n): string { return 'Rp' . number_format($n, 0, ',', '.'); }

    /**
     * Pintu jawab Nara. Setiap usulan ubah data di meta.aksi diterbitkan
     * sebagai token sekali pakai server sebelum sampai ke klien, payload
     * lengkapnya tidak ikut terkirim.
     * @return array{teks:string,meta:array}|null null bila bukan maksud fitur Nara
     */
    public static function jawab(Store $store, string $pesan, ?Catatan $konteks = null): ?array {
        $hasil = self::jawabMentah($store, $pesan, $konteks);
        if ($hasil === null) return null;
        $hasil['meta'] = UsulanAksiNara::terbitkanMeta($store, auth()->id(), $hasil['meta'] ?? []);
        return $hasil;
    }

    private static function jawabMentah(Store $store, string $pesan, ?Catatan $konteks = null): ?array {
        // Kutipan pesan yang dibalas adalah konteks baca saja, tidak boleh
        // memicu maksud aksi apa pun, termasuk link folder Drive, perintah
        // ingat, dan usulan kupon di dalam kutipan.
        $pesan = trim((string) preg_replace('/\nKonteks pesan yang dibalas:.*$/su', '', $pesan));
        // Instruksi perintah kustom adalah preferensi cara kerja, bukan
        // perintah baru. Suffix-nya dibuang agar frasa di dalamnya tidak
        // memicu usulan aksi yang tidak diminta pesan asli pemilik.
        $pesan = trim((string) preg_replace('/\nPerintah kustom pemilik .*$/su', '', $pesan));
        $p = mb_strtolower(trim($pesan));
        $drive = NaraDrive::jawab($store, $pesan);
        if ($drive) return $drive;
        // Perintah berkas yang jelas menang atas fitur lain, kecuali diagram visual.
        if (! NaraDiagram::jenis($pesan) && BerkasAgen::deteksi($pesan) !== null) return null;

        // Memori preferensi toko: perintah ingat jadi usulan dulu, hanya
        // konfirmasi eksplisit pemilik di chat yang menyimpannya.
        if (preg_match('/^setujui,? ingat untuk toko ini:\s*(.{3,300})$/iu', trim($pesan), $m)) {
            $isi = trim($m[1]);
            if (! Schema::hasTable('nara_memori')) {
                return self::hasil('Maaf, memori toko belum bisa disimpan di server ini, jadi saya tidak mengaku mengingatnya. Coba lagi sesudah migrasi memori jalan.');
            }
            NaraMemori::where('store_id', $store->id)->where('isi', $isi)->delete();
            NaraMemori::create(['store_id' => $store->id, 'isi' => $isi]);
            $jumlah = NaraMemori::where('store_id', $store->id)->count();
            if ($jumlah > 30) NaraMemori::where('store_id', $store->id)->orderBy('id')->limit($jumlah - 30)->delete();
            return self::hasil("Siap, saya ingat untuk toko {$store->name}: **{$isi}**\n\nMemori ini hanya untuk toko kamu, bisa dilihat dan dihapus di ruang kerja Nara bagian Memori toko.");
        }
        if (preg_match('/^(ingat|catat preferensi|ingat ya)[,:]?\s+(?:bahwa\s+)?(.{3,300})$/iu', trim($pesan), $m)) {
            $isi = trim($m[2]);
            if (! Schema::hasTable('nara_memori')) {
                return self::hasil('Maaf, memori toko belum bisa disimpan di server ini, jadi saya tidak mengaku mengingatnya. Coba lagi sesudah migrasi memori jalan.');
            }
            return self::hasil("Usulan memori untuk toko {$store->name}: **{$isi}**\n\nBelum saya simpan. Tekan persetujuan di bawah bila memang ingin saya mengingatnya.",
                ['aksi' => [['jenis' => 'pesan', 'label' => 'Setujui, ingat untuk toko ini',
                    'pesan' => 'Setujui, ingat untuk toko ini: ' . $isi]]]);
        }
        if (preg_match('/apa yang (kamu )?ingat|memori (toko|kamu)|preferensi (toko|saya)/', $p)) {
            $daftar = Schema::hasTable('nara_memori')
                ? NaraMemori::where('store_id', $store->id)->latest('id')->pluck('isi')->all() : [];
            if ($daftar === []) return self::hasil('Belum ada memori preferensi toko. Bilang saja misalnya: **Ingat bahwa promo utama toko setiap Jumat**.');
            $baris = collect($daftar)->map(fn ($x) => '- ' . $x)->implode("\n");
            return self::hasil("Yang saya ingat untuk {$store->name}:\n\n{$baris}\n\nHapus lewat bagian Memori toko di ruang kerja Nara bila sudah tidak berlaku.");
        }

        // Diagram visual.
        $diagram = NaraDiagram::buat($pesan);
        if ($diagram) {
            $daftar = collect($diagram['langkah'])->map(fn ($x, $i) => ($i + 1) . '. ' . $x)->implode("\n");
            return self::hasil("Sudah saya buatkan **{$diagram['judul']}** dari teks kamu. Diagramnya tampil di bawah, bisa disalin, diunduh PNG resolusi tinggi, JPG, SVG vektor, atau PDF vektor, dan disisipkan ke Catatan sesudah kamu setujui.\n\n{$daftar}",
                ['diagram' => $diagram, 'aksi' => [
                    ['jenis' => 'catatan', 'label' => 'Simpan diagram ke Catatan', 'judul' => $diagram['judul'],
                        'isi' => $diagram['judul'] . "\n" . $daftar],
                ]]);
        }

        // Ringkasan barang yang ada, wajib daftar produk server.
        if (preg_match('/(ringkasan|ringkas|daftar|list|apa saja|semua).{0,24}(barang|produk|katalog|inventaris)|(barang|produk).{0,16}(yang ada|di toko|tersedia)|stok (semua|barang|produk)/', $p)
            && ! preg_match('/menipis|kritis|habis saja/', $p)) {
            return self::ringkasanBarang($store);
        }

        // Tabel dan grafik data toko.
        if (preg_match('/(grafik|chart|diagram batang).{0,30}(penjualan|omzet|stok|produk|pesanan)|(penjualan|omzet|stok).{0,20}(grafik|chart)/', $p)) {
            return self::grafik($store, $p);
        }
        if (preg_match('/tabel.{0,24}(produk|barang|stok|pesanan|penjualan)/', $p)) {
            return self::ringkasanBarang($store);
        }

        // Kanvas dokumen editor.
        if (preg_match('/(kanvas|canvas|dokumen|sop tertulis|surat|pengumuman|deskripsi promosi|naskah).{0,40}(buat|buatkan|buatin|tulis|tuliskan|susun)|(buat|buatkan|tulis|susun).{0,30}(kanvas|dokumen|sop tertulis|surat|pengumuman)/', $p)
            || preg_match('/^mode kanvas\b/', $p)) {
            $topik = trim(preg_replace('/^(mode kanvas|buatkan|buatin|buat|tolong|tuliskan|tulis|susun|kanvas|dokumen|tentang|untuk)\s+/iu', '', trim($pesan)));
            $judul = 'Dokumen ' . ucfirst(mb_substr($topik ?: 'toko ' . $store->name, 0, 60));
            $isi = "# {$judul}\n\nToko: {$store->name}\n\n## Tujuan\nTulis tujuan dokumen ini di sini.\n\n## Isi\n- Poin pertama\n- Poin kedua\n- Poin ketiga\n\n## Penutup\nTerima kasih sudah berbelanja di {$store->name}.\n";
            if ($konteks) $isi = "# {$konteks->judul}\n\n" . trim((string) $konteks->isi_teks) . "\n";
            return self::hasil("Kanvas **{$judul}** siap di bawah. Edit langsung di kotaknya, lalu simpan ke Catatan atau unduh Markdown, Word, dan PDF. Belum tersimpan sebelum kamu menekan tombol simpan.",
                ['kanvas' => ['judul' => $judul, 'isi' => $isi]]);
        }

        // Rencana tugas, checklist, pengingat terjadwal.
        if (preg_match('/(rencana|checklist|daftar tugas|pengingat|ingatkan|jadwalkan).{0,60}/', $p)
            && preg_match('/tugas|checklist|rencana|pengingat|ingatkan|jadwal/', $p)
            && ! preg_match('/timeline|linimasa/', $p)) {
            $tugas = self::uraiTugas($pesan);
            $kapan = self::uraiWaktu($p);
            $daftar = collect($tugas)->map(fn ($t) => '- [ ] ' . $t)->implode("\n");
            $labelWaktu = $kapan ? ' Pengingat diusulkan ' . $kapan->translatedFormat('d F Y H:i') . ' WIB.' : '';
            return self::hasil("Rencana tugas untuk {$store->name}:{$labelWaktu}\n\n{$daftar}\n\nTekan tombol di bawah untuk menyimpannya sebagai catatan tugas dengan pengingat. Belum tersimpan sebelum kamu setujui.",
                ['aksi' => [['jenis' => 'tugas', 'label' => 'Simpan tugas dan pengingat', 'judul' => 'Rencana tugas Nara',
                    'tugas' => $tugas, 'pengingat_at' => $kapan?->toDateTimeString()]]]);
        }

        // Terjemah, ringkas, rapikan tulisan yang ditempel sesudah titik dua.
        if (preg_match('/^(terjemahkan|translate)\b[^:]*:\s*(.+)$/isu', trim($pesan), $m)) {
            return self::hasil("Terjemahan lokal terbatas, periksa lagi sebelum dikirim ke pembeli:\n\n" . self::terjemahLokal(trim($m[2])));
        }
        if (preg_match('/^(ringkas|rangkum)\b[^:]*:\s*(.+)$/isu', trim($pesan), $m)) {
            $kalimat = array_slice(array_filter(array_map('trim', preg_split('/(?<=[.!?])\s+/', preg_replace('/\s+/', ' ', trim($m[2]))) ?: [])), 0, 4);
            return self::hasil("**Ringkasan**\n\n" . (implode(' ', $kalimat) ?: trim($m[2])));
        }
        if (preg_match('/^(rapikan|perbaiki tulisan|edit tulisan)\b[^:]*:\s*(.+)$/isu', trim($pesan), $m)) {
            $baris = collect(preg_split('/\n+/', trim($m[2])) ?: [])->map(fn ($b) => trim($b))->filter()
                ->map(fn ($b) => preg_match('/^[-*•]\s*(.*)$/u', $b, $x) ? '- ' . ucfirst(trim($x[1]))
                    : ucfirst($b) . (preg_match('/[.!?:]$/', $b) ? '' : '.'))->implode("\n\n");
            return self::hasil("**Hasil rapikan**, isi tidak diubah:\n\n" . $baris,
                ['kanvas' => ['judul' => 'Tulisan rapi', 'isi' => $baris]]);
        }

        // Kode dan rumus spreadsheet.
        if (preg_match('/rumus|formula/', $p)) {
            return self::hasil("Rumus spreadsheet yang sering dipakai toko, sesuaikan kolomnya:\n\n"
                . "- Total omzet: `=SUM(E2:E100)`\n"
                . "- Omzet per kategori: `=SUMIF(B2:B100,\"Olahraga\",E2:E100)`\n"
                . "- Laba per baris: `=E2-(C2*D2)` dengan E harga jual, C modal, D jumlah\n"
                . "- Margin persen: `=IF(E2=0,0,(E2-C2)/E2)` lalu format persen\n"
                . "- Stok menipis: `=IF(D2<=3,\"Menipis\",\"Aman\")`\n"
                . "- Harga sesudah diskon: `=E2*(1-10%)`\n\n"
                . "Sebut kolom dan tujuan hitungnya, nanti saya sesuaikan rumusnya. Angka toko tetap dihitung server bila kamu minta datanya.");
        }
        if (preg_match('/\b(kode|script|fungsi)\b/', $p) && preg_match('/php|javascript|js|python|hitung|format|rupiah/', $p)) {
            return self::hasil("Contoh kode format rupiah, aman dipakai dan tidak menyentuh data toko:\n\n"
                . "```php\nfunction rupiah(int \$n): string {\n    return 'Rp' . number_format(\$n, 0, ',', '.');\n}\n```\n\n"
                . "```javascript\nconst rupiah = n => 'Rp' + n.toLocaleString('id-ID');\n```\n\n"
                . "Sebut bahasa dan tugas kodenya bila mau contoh lain.");
        }

        if (preg_match('/buat(kan|in)?\s+pesanan\s+manual\b/', $p)) {
            $produk = $store->products()->where('is_active', true)->orderBy('name')->get()
                ->first(fn ($x) => str_contains($p, mb_strtolower($x->name)));
            // Qty eksplisit menang atas angka di nama produk, misalnya
            // Kemeja 2024 sebanyak 3 pcs harus qty 3, bukan 2024 atau 2.
            $qty = 1;
            if (preg_match('/\b(\d{1,3})\s*(pcs|buah|qty)\b/', $p, $mq)) {
                $qty = max(1, (int) $mq[1]);
            } elseif ($produk) {
                $sesudahNama = trim((string) preg_replace('/.*' . preg_quote(mb_strtolower($produk->name), '/') . '/u', '', $p, 1));
                if (preg_match('/^(?:x\s*)?(\d{1,3})\b/', $sesudahNama, $mq)) $qty = max(1, (int) $mq[1]);
            }
            if (! $produk) return self::hasil('Sebut nama produk aktif persis dari katalog, contoh: buatkan pesanan manual Sepatu Runner X 2 pcs. Harga dan stok saya ambil dari server, pesanan belum dibuat sebelum kamu setujui.');
            $total = (int) $produk->price * $qty;
            return self::hasil("Usulan pesanan manual **{$produk->name}** x{$qty}, total server " . self::rp($total) . ". Stok sekarang {$produk->stock} pcs. Tekan persetujuan untuk membuat pesanan dan mengurangi stok. Harga katalog tidak diubah Nara.",
                ['aksi' => [['jenis' => 'pesanan', 'label' => 'Setujui, buat pesanan manual', 'product_id' => $produk->id, 'qty' => $qty, 'nama' => 'Pembeli manual']]]);
        }
        // Aksi cepat dari perintah eksplisit, selalu draf dan menunggu klik persetujuan.
        if (preg_match('/buat(kan|in)?\s+(kupon|promo)\b/', $p)) {
            if (preg_match('/(\d{1,3})\s*%/', $p, $m) && (int) $m[1] < 1) {
                return self::hasil('Kupon 0 persen tidak saya buat, karena tidak memberi potongan apa pun. Sebut persen di atas 0, misalnya buatkan kupon 10%.');
            }
            $persen = preg_match('/(\d{1,3})\s*%/', $p, $m) ? min(90, (int) $m[1]) : 10;
            $kode = 'NARA' . $persen;
            return self::hasil("Usulan kupon **{$kode}** diskon {$persen} persen. Kupon lahir **nonaktif sebagai draf** menunggu persetujuanmu, kecuali saklar kupon otomatis pemilik menyala dan semua pagar lolos, yaitu batas diskon, min. belanja, kuota, masa berlaku, maks. potongan, dan margin tidak menembus harga lantai. Tekan tombol persetujuan di bawah bila setuju.",
                ['aksi' => [['jenis' => 'kupon', 'label' => "Setujui, buat kupon {$kode}", 'kode' => $kode, 'persen' => $persen]]]);
        }
        if (preg_match('/buat(kan|in)?\s+(produk|barang)\b/', $p)) {
            $nama = 'Produk baru dari Nara';
            if (preg_match('/produk\s+(?:baru\s+)?(?:bernama\s+)?["\']?([A-Za-z0-9 ]{3,50}?)(?:\s+harga|\s+stok|$)/iu', $pesan, $m)) $nama = ucwords(trim($m[1]));
            $harga = self::uraiRupiah($p) ?? 0;
            return self::hasil("Usulan draf produk **{$nama}**" . ($harga ? ' harga ' . self::rp($harga) : ', harga belum disebut') . ". Produk dibuat **nonaktif** dan belum tampil ke pembeli. Lengkapi foto, stok, dan pagar harga di Katalog sebelum diaktifkan.",
                ['aksi' => [['jenis' => 'produk', 'label' => 'Setujui, buat draf produk', 'nama' => $nama, 'harga' => $harga]]]);
        }
        if (preg_match('/buat(kan|in)?\s+catatan\b/', $p)) {
            $isi = trim(preg_replace('/^.*buat(kan|in)?\s+catatan\s*(tentang|:)?\s*/iu', '', trim($pesan))) ?: 'Catatan dari Nara';
            return self::hasil("Usulan catatan baru:\n\n> " . mb_substr($isi, 0, 400) . "\n\nTekan tombol persetujuan untuk menyimpannya ke Catatan penjual.",
                ['aksi' => [['jenis' => 'catatan', 'label' => 'Setujui, simpan catatan', 'judul' => mb_substr(ucfirst($isi), 0, 60), 'isi' => $isi]]]);
        }
        return null;
    }

    private static function hasil(string $teks, array $meta = []): array {
        return ['teks' => $teks, 'meta' => $meta];
    }

    public static function ringkasanBarang(Store $store): array {
        $produk = $store->products()->orderBy('category')->orderBy('name')->limit(100)->get();
        if ($produk->isEmpty()) {
            return self::hasil("Belum ada barang di katalog {$store->name}. Tambahkan produk dulu di menu Katalog, nanti saya ringkaskan dari data server.");
        }
        // Agregat dari seluruh katalog, daftar tampil tetap dibatasi 100
        // dan diberi label jujur bila terpotong.
        $aktifQuery = $store->products()->where('is_active', true);
        $jumlahAktif = (clone $aktifQuery)->count();
        $totalSemua = $store->products()->count();
        $teks = "**Ringkasan barang {$store->name}** dari data server: {$jumlahAktif} produk aktif, total stok "
            . number_format((int) (clone $aktifQuery)->sum('stock'), 0, ',', '.') . ' pcs, '
            . (clone $aktifQuery)->where('stock', '<=', 3)->count() . " produk stok menipis atau habis.\n";
        if ($totalSemua > $produk->count()) {
            $teks .= "Daftar di bawah menampilkan {$produk->count()} dari {$totalSemua} produk. Unduh Excel stok untuk daftar lengkap.\n";
        }
        foreach ($produk->groupBy(fn ($x) => $x->category ?: 'Tanpa kategori') as $kategori => $grup) {
            $teks .= "\n### {$kategori}\n\n| Barang | Stok | Harga | Status |\n| --- | ---: | ---: | --- |\n";
            foreach ($grup as $x) {
                $status = ! $x->is_active ? 'Nonaktif' : ($x->stock <= 0 ? 'Habis' : ($x->stock <= 3 ? 'Menipis' : 'Aman'));
                $nama = str_replace('|', '/', $x->name);
                $teks .= "| {$nama} | {$x->stock} pcs | " . self::rp((int) $x->price) . " | {$status} |\n";
            }
        }
        $teks .= "\nHarga dan stok di atas angka server toko kamu sendiri. Unduh daftarnya lewat tombol Excel atau PDF di bawah.";
        return self::hasil($teks, ['aksi' => [
            ['jenis' => 'pesan', 'label' => 'Buat Excel stok', 'pesan' => 'Buatkan Excel stok'],
            ['jenis' => 'pesan', 'label' => 'Buat PDF stok', 'pesan' => 'Buatkan PDF stok'],
            ['jenis' => 'tautan', 'label' => 'Buka Katalog', 'url' => '/katalog'],
        ]]);
    }

    private static function grafik(Store $store, string $p): array {
        if (preg_match('/stok|produk/', $p)) {
            $produk = $store->products()->where('is_active', true)->orderByDesc('stock')->limit(10)->get();
            $data = $produk->map(fn ($x) => ['label' => $x->name, 'nilai' => (int) $x->stock])->all();
            $judul = 'Grafik stok produk ' . $store->name;
            $satuan = 'pcs';
        } else {
            $data = [];
            for ($i = 6; $i >= 0; $i--) {
                $hari = now()->subDays($i);
                $nilai = OmzetSah::totalQuery(Order::where('store_id', $store->id)->whereDate('orders.created_at', $hari->toDateString()));
                $data[] = ['label' => $hari->translatedFormat('d M'), 'nilai' => $nilai];
            }
            $judul = 'Grafik omzet 7 hari ' . $store->name;
            $satuan = 'rupiah';
        }
        $tabel = "| Label | Nilai |\n| --- | ---: |\n" . collect($data)
            ->map(fn ($d) => '| ' . str_replace('|', '/', $d['label']) . ' | '
                . ($satuan === 'rupiah' ? self::rp($d['nilai']) : $d['nilai'] . ' pcs') . ' |')->implode("\n");
        return self::hasil("**{$judul}** dari data server toko kamu.\n\n{$tabel}",
            ['grafik' => ['judul' => $judul, 'satuan' => $satuan, 'data' => $data]]);
    }

    private static function uraiTugas(string $pesan): array {
        $teks = $pesan;
        if (preg_match('/[:：]\s*(.+)$/su', $teks, $m)) $teks = $m[1];
        $teks = preg_replace('/\b(buatkan|buatin|buat|tolong|rencana tugas|checklist|daftar tugas|pengingat|ingatkan saya|jadwalkan|besok|lusa|hari ini|jam\s*\d{1,2}([.:]\d{2})?)\b/iu', ' ', $teks);
        $bagian = preg_split('/\r?\n|;|,|\s+lalu\s+|\s+dan\s+/u', $teks) ?: [];
        $hasil = [];
        foreach ($bagian as $b) {
            $b = trim(preg_replace('/^\s*(?:[-*•]|\d+[.)])\s*/u', '', trim($b)), " .");
            if (mb_strlen($b) >= 4 && mb_strlen($b) <= 120) $hasil[] = ucfirst($b);
        }
        return array_slice($hasil ?: ['Periksa pesanan menunggu', 'Cek stok menipis', 'Balas chat pembeli'], 0, 12);
    }

    private static function uraiWaktu(string $p): ?\Illuminate\Support\Carbon {
        $waktu = null;
        if (str_contains($p, 'besok')) $waktu = now()->addDay();
        elseif (str_contains($p, 'lusa')) $waktu = now()->addDays(2);
        elseif (preg_match('/pengingat|ingatkan|jadwalkan/', $p)) $waktu = now()->addDay();
        if (! $waktu) return null;
        $jam = 9; $menit = 0;
        if (preg_match('/jam\s*(\d{1,2})(?:[.:](\d{2}))?/', $p, $m)) { $jam = min(23, (int) $m[1]); $menit = min(59, (int) ($m[2] ?? 0)); }
        return $waktu->setTime($jam, $menit);
    }

    private static function uraiRupiah(string $p): ?int {
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(juta|jt|ribu|rb|k)\b/', $p, $m)) {
            return (int) ((float) str_replace(',', '.', $m[1]) * (in_array($m[2], ['juta', 'jt']) ? 1000000 : 1000));
        }
        if (preg_match('/rp\s*([\d.]+)/', $p, $m)) return (int) str_replace('.', '', $m[1]);
        if (preg_match('/harga\s*([\d.]{4,})/', $p, $m)) return (int) str_replace('.', '', $m[1]);
        return null;
    }

    private static function terjemahLokal(string $teks): string {
        $frasa = [
            'terima kasih sudah berbelanja' => 'thank you for shopping',
            'pesanan kamu sedang dikemas' => 'your order is being packed',
            'pesanan sudah dikirim' => 'your order has been shipped',
            'stok masih tersedia' => 'stock is still available',
            'harga bisa nego' => 'the price is negotiable',
            'selamat pagi' => 'good morning', 'selamat siang' => 'good afternoon',
            'selamat malam' => 'good evening', 'terima kasih' => 'thank you',
            'mohon maaf' => 'we apologize', 'silakan' => 'please',
        ];
        $hasil = $teks;
        foreach ($frasa as $id => $en) $hasil = str_ireplace($id, $en, $hasil);
        $kata = ['pesanan' => 'order', 'barang' => 'item', 'produk' => 'product', 'harga' => 'price',
            'stok' => 'stock', 'toko' => 'store', 'pembeli' => 'buyer', 'pengiriman' => 'shipping',
            'diskon' => 'discount', 'promo' => 'promotion', 'tersedia' => 'available', 'habis' => 'sold out',
            'baru' => 'new', 'murah' => 'affordable', 'berkualitas' => 'high quality'];
        foreach ($kata as $id => $en) $hasil = preg_replace('/\b' . $id . '\b/iu', $en, $hasil);
        return ucfirst(trim($hasil));
    }

    /** Ringkas berkas teks atau CSV yang diunggah, tanpa mengarang isi. */
    public static function ringkasUnggahan(string $nama, string $isi): array {
        $baris = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $isi) ?: [])));
        $judul = 'Ringkasan ' . $nama;
        if (str_ends_with(mb_strtolower($nama), '.csv') && count($baris) >= 2) {
            $pisah = substr_count($baris[0], ';') > substr_count($baris[0], ',') ? ';' : ',';
            $kepala = str_getcsv(ltrim($baris[0], "\xEF\xBB\xBF"), $pisah);
            $tabel = '| ' . implode(' | ', array_map(fn ($c) => str_replace('|', '/', trim($c)), $kepala)) . " |\n"
                . '| ' . implode(' | ', array_fill(0, count($kepala), '---')) . " |\n";
            foreach (array_slice($baris, 1, 10) as $b) {
                $sel = str_getcsv($b, $pisah);
                $tabel .= '| ' . implode(' | ', array_map(fn ($c) => str_replace('|', '/', trim((string) $c)), $sel)) . " |\n";
            }
            $teks = "**{$judul}**: " . (count($baris) - 1) . " baris data, " . count($kepala) . " kolom. Sepuluh baris pertama:\n\n{$tabel}";
            $kanvas = "# {$judul}\n\n" . $tabel;
        } else {
            $kalimat = array_slice(array_filter(array_map('trim', preg_split('/(?<=[.!?])\s+/', preg_replace('/\s+/', ' ', $isi)) ?: [])), 0, 5);
            $teks = "**{$judul}** dari isi berkas yang kamu unggah:\n\n" . (implode(' ', $kalimat) ?: mb_substr($isi, 0, 600));
            $kanvas = "# {$judul}\n\n" . implode(' ', $kalimat) . "\n\n## Isi asli\n" . mb_substr($isi, 0, 8000);
        }
        return self::hasil($teks . "\n\nHasil ini usulan. Simpan ke Catatan hanya bila kamu setujui lewat tombol di bawah.",
            ['kanvas' => ['judul' => $judul, 'isi' => $kanvas],
             'aksi' => [['jenis' => 'catatan', 'label' => 'Setujui, simpan ringkasan ke Catatan', 'judul' => $judul, 'isi' => $kanvas]]]);
    }
}
