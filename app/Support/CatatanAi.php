<?php
namespace App\Support;
use App\Models\Catatan;
use App\Models\Store;
use Illuminate\Support\Facades\Http;

/**
 * AI catatan penjual. Gemini dipakai bila kunci tersedia, selain itu mesin lokal
 * ekstraktif yang jujur dilabeli. Hasil selalu USULAN, diterapkan hanya sesudah
 * pemilik menyetujui. Hanya membaca catatan toko sendiri yang diberikan pemanggil.
 */
class CatatanAi {
    public bool $pakaiGemini = false;

    public function usulan(string $aksi, Catatan $catatan, Store $toko): array {
        $teks = (string) $catatan->isi_teks;
        $gemini = $this->gemini($aksi, $catatan, $toko);
        if ($gemini !== null) return $gemini + ['mesin' => 'Gemini'];
        return $this->lokal($aksi, $catatan, $teks) + ['mesin' => 'Mesin lokal (kunci Gemini belum aktif di server ini)'];
    }

    private function lokal(string $aksi, Catatan $catatan, string $teks): array {
        $kalimat = array_values(array_filter(array_map('trim', preg_split('/(?<=[.!?])\s+/', preg_replace('/\s+/', ' ', $teks)) ?: []), fn ($k) => mb_strlen($k) > 12));
        return match ($aksi) {
            'ringkas' => ['judul' => $catatan->judul, 'html' => '<h2>Ringkasan</h2>' . CatatanHtml::dariTeks(implode(' ', array_slice($kalimat, 0, 4)) ?: 'Catatan masih kosong.')
                . '<h2>Isi asli</h2>' . $catatan->isi_html, 'ringkasan' => 'Ringkasan ekstraktif dari kalimat awal catatan.'],
            'rapikan' => ['judul' => $catatan->judul, 'html' => collect(preg_split('/\n+/', $teks) ?: [])
                ->map(fn ($b) => trim($b))->filter()
                ->map(fn ($b) => preg_match('/^[-*•]\s*(.*)$/', $b, $m) ? '<ul><li>' . e($m[1]) . '</li></ul>' : '<p>' . e(ucfirst($b)) . (preg_match('/[.!?:]$/', $b) ? '' : '.') . '</p>')
                ->implode(''), 'ringkasan' => 'Paragraf dan daftar dirapikan tanpa mengubah isi.'],
            'judul' => ['judul' => $this->judulLokal($teks), 'html' => $catatan->isi_html, 'ringkasan' => 'Usulan judul dari isi catatan.'],
            'label' => ['judul' => $catatan->judul, 'html' => $catatan->isi_html, 'label' => $this->labelLokal($teks), 'ringkasan' => 'Usulan label dari kata kunci isi.'],
            'tabel' => ['judul' => $catatan->judul, 'html' => $catatan->isi_html . $this->tabelLokal($teks), 'ringkasan' => 'Baris berformat kunci: nilai diubah menjadi tabel.'],
            'grafik' => ['judul' => $catatan->judul, 'html' => $catatan->isi_html . $this->grafikLokal($teks), 'ringkasan' => 'Angka di catatan diubah menjadi blok grafik batang.'],
            default => ['judul' => $catatan->judul, 'html' => $catatan->isi_html, 'ringkasan' => 'Tidak ada perubahan.'],
        };
    }

    private function judulLokal(string $teks): string {
        $baris = array_values(array_filter(array_map('trim', preg_split('/\n+/', $teks) ?: [])));
        $calon = $baris[0] ?? 'Catatan toko';
        $calon = preg_replace('/^(catatan|judul)\s*[:\-]\s*/i', '', $calon);
        return mb_substr(ucfirst(trim($calon)) ?: 'Catatan toko', 0, 80);
    }

    private function labelLokal(string $teks): array {
        $peta = ['stok' => 'Stok', 'promo' => 'Promo', 'diskon' => 'Promo', 'kupon' => 'Promo',
            'keuangan' => 'Keuangan', 'omzet' => 'Keuangan', 'modal' => 'Keuangan', 'rapat' => 'Rapat',
            'pemasok' => 'Pemasok', 'supplier' => 'Pemasok', 'pelanggan' => 'Pelanggan', 'komplain' => 'Pelanggan',
            'pengiriman' => 'Pengiriman', 'kirim' => 'Pengiriman', 'sop' => 'SOP', 'harga' => 'Harga'];
        $hasil = [];
        foreach ($peta as $kata => $label) if (preg_match('/\b' . $kata . '\b/i', $teks)) $hasil[] = $label;
        return array_slice(array_values(array_unique($hasil)), 0, 5) ?: ['Umum'];
    }

    private function pasangan(string $teks): array {
        $hasil = [];
        foreach (preg_split('/\n+/', $teks) ?: [] as $b) {
            if (preg_match('/^\s*([^:\n]{2,40})\s*[:=]\s*(.+)$/', trim($b), $m)) $hasil[] = [trim($m[1]), trim($m[2])];
        }
        return array_slice($hasil, 0, 30);
    }

    private function tabelLokal(string $teks): string {
        $p = $this->pasangan($teks);
        if ($p === []) return '<p>Tidak ditemukan baris berformat kunci: nilai untuk dijadikan tabel.</p>';
        return '<table><thead><tr><th>Item</th><th>Nilai</th></tr></thead><tbody>'
            . collect($p)->map(fn ($r) => '<tr><td>' . e($r[0]) . '</td><td>' . e($r[1]) . '</td></tr>')->implode('')
            . '</tbody></table>';
    }

    private function grafikLokal(string $teks): string {
        $data = [];
        foreach ($this->pasangan($teks) as [$k, $v]) {
            $angka = preg_replace('/[^\d]/', '', $v);
            if ($angka !== '' && (int) $angka > 0) $data[] = $k . ':' . (int) $angka;
        }
        if ($data === []) return '<p>Tidak ditemukan angka berformat kunci: nilai untuk dijadikan grafik.</p>';
        return '<div data-blok="grafik" data-jenis="batang" data-judul="Grafik dari catatan" data-data="' . e(implode(';', array_slice($data, 0, 12))) . '"></div>';
    }

    /** Jawaban chat agen dari konteks catatan toko sendiri dan data toko server. */
    public function jawabChat(string $pertanyaan, ?Catatan $konteks, Store $toko, array $catatanLain): string {
        $gemini = $this->geminiChat($pertanyaan, $konteks, $toko, $catatanLain);
        if ($gemini !== null) return $gemini;
        $p = mb_strtolower($pertanyaan);
        if (preg_match('/ringkas|rangkum|inti/', $p) && $konteks) {
            $kalimat = array_slice(array_filter(array_map('trim', preg_split('/(?<=[.!?])\s+/', preg_replace('/\s+/', ' ', (string) $konteks->isi_teks)) ?: [])), 0, 4);
            return 'Ringkasan "' . $konteks->judul . '": ' . (implode(' ', $kalimat) ?: 'catatan masih kosong.');
        }
        if (preg_match('/omzet|penjualan/', $p)) return strip_tags(CatatanHtml::blokToko('omzet_30', $toko)) . '. Angka ini dihitung server dari pesanan toko kamu.';
        if (preg_match('/stok kritis|stok menipis|habis/', $p)) return strip_tags(CatatanHtml::blokToko('stok_kritis', $toko)) . '. Buka Katalog untuk melihat produknya.';
        if (preg_match('/pesanan/', $p)) return strip_tags(CatatanHtml::blokToko('pesanan_hari', $toko)) . ' dan ' . strip_tags(CatatanHtml::blokToko('pesanan_30', $toko)) . '.';
        // Cari kata kunci di catatan toko sendiri.
        $kata = array_filter(preg_split('/\W+/u', $p) ?: [], fn ($k) => mb_strlen($k) >= 4);
        $sumber = $konteks ? [$konteks] : $catatanLain;
        foreach ($sumber as $c) {
            foreach (preg_split('/\n+/', (string) $c->isi_teks) ?: [] as $baris) {
                $b = trim($baris); if ($b === '') continue;
                foreach ($kata as $k) if (mb_stripos($b, $k) !== false) {
                    return 'Dari catatan "' . $c->judul . '": ' . mb_substr($b, 0, 400);
                }
            }
        }
        return 'Saya belum menemukan jawabannya di catatan toko kamu' . ($konteks ? ' "' . $konteks->judul . '"' : '')
            . '. Coba tanya dengan kata yang ada di catatan, minta ringkasan, atau tanya omzet, pesanan, dan stok kritis. Mesin lokal aktif karena kunci Gemini belum tersedia di server ini.';
    }

    private function gemini(string $aksi, Catatan $catatan, Store $toko): ?array {
        $kunci = (string) config('services.gemini.key', '');
        if ($kunci === '') return null;
        $tugas = ['ringkas' => 'Ringkas catatan ini, pertahankan isi asli sesudah ringkasan',
            'rapikan' => 'Rapikan struktur catatan ini tanpa mengubah fakta',
            'judul' => 'Usulkan judul singkat, isi tidak diubah',
            'label' => 'Usulkan maksimal 5 label, isi tidak diubah',
            'tabel' => 'Ubah data berpasangan di catatan menjadi tabel HTML tambahan di akhir',
            'grafik' => 'Tambahkan blok grafik di akhir memakai format persis <div data-blok="grafik" data-jenis="batang" data-judul="..." data-data="Label:angka;Label:angka"></div> dari angka catatan'][$aksi] ?? null;
        if (! $tugas) return null;
        try {
            $res = Http::withHeaders(['x-goog-api-key' => $kunci])->timeout(15)
                ->post('https://generativelanguage.googleapis.com/v1beta/models/' . config('services.gemini.model', 'gemini-3.5-flash-lite') . ':generateContent', [
                    'contents' => [['parts' => [['text' => $tugas . '. Balas JSON saja: {"judul":"...","html":"HTML aman tanpa script","label":["..."],"ringkasan":"satu kalimat perubahan"}. '
                        . 'Jangan mengarang angka, jangan menyebut harga lantai atau modal. Judul sekarang: ' . $catatan->judul
                        . "\nIsi HTML:\n" . mb_substr((string) $catatan->isi_html, 0, 20000)]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);
            if (! $res->ok()) return null;
            $data = json_decode((string) $res->json('candidates.0.content.parts.0.text'), true);
            if (! is_array($data) || ! isset($data['html'])) return null;
            $this->pakaiGemini = true;
            return ['judul' => mb_substr((string) ($data['judul'] ?? $catatan->judul), 0, 200),
                'html' => CatatanHtml::sanitasi((string) $data['html']),
                'label' => array_slice(array_map(fn ($l) => mb_substr((string) $l, 0, 60), (array) ($data['label'] ?? [])), 0, 5),
                'ringkasan' => mb_substr((string) ($data['ringkasan'] ?? ''), 0, 300)];
        } catch (\Throwable) { return null; }
    }

    private function geminiChat(string $pertanyaan, ?Catatan $konteks, Store $toko, array $catatanLain): ?string {
        $kunci = (string) config('services.gemini.key', '');
        if ($kunci === '') return null;
        $konteksTeks = $konteks ? 'Catatan terpilih "' . $konteks->judul . '": ' . mb_substr((string) $konteks->isi_teks, 0, 8000) : 'Tidak ada catatan terpilih.';
        $lain = collect($catatanLain)->map(fn ($c) => '- ' . $c->judul . ': ' . $c->cuplikan(200))->implode("\n");
        try {
            $res = Http::withHeaders(['x-goog-api-key' => $kunci])->timeout(15)
                ->post('https://generativelanguage.googleapis.com/v1beta/models/' . config('services.gemini.model', 'gemini-3.5-flash-lite') . ':generateContent', [
                    'contents' => [['parts' => [['text' => 'Kamu Chat Agen LapakPilot untuk pemilik toko ' . $toko->name . '. '
                        . 'Jawab hanya dari konteks catatan toko ini dan data server berikut, jangan mengarang angka, jangan menyebut harga lantai atau modal. '
                        . strip_tags(CatatanHtml::blokToko('omzet_30', $toko)) . '. ' . strip_tags(CatatanHtml::blokToko('pesanan_hari', $toko)) . '. '
                        . strip_tags(CatatanHtml::blokToko('stok_kritis', $toko)) . ".\n" . $konteksTeks . "\nCatatan lain:\n" . $lain
                        . "\nPertanyaan: " . $pertanyaan]]]],
                ]);
            if (! $res->ok()) return null;
            $teks = trim((string) $res->json('candidates.0.content.parts.0.text'));
            if ($teks === '') return null;
            $this->pakaiGemini = true;
            return $teks;
        } catch (\Throwable) { return null; }
    }
}
