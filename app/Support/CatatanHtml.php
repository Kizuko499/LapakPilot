<?php
namespace App\Support;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;

/** Sanitasi HTML catatan, render blok grafik dan data toko hidup, konversi teks/Markdown. */
class CatatanHtml {
    public const MAKS_HTML = 300000;
    private const TAG = ['p','br','strong','b','em','i','u','s','h1','h2','h3','ul','ol','li','blockquote','code','pre','a','table','thead','tbody','tr','th','td','hr','div','span','figure','figcaption','img','input'];
    private const WARNA = ['#1D4ED8','#7DD3FC','#1E40AF','#4ADE80','#38BDF8','#2563EB','#0EA5E9','#60A5FA'];

    public static function sanitasi(?string $html): string {
        $html = mb_substr((string) $html, 0, self::MAKS_HTML);
        if (trim($html) === '') return '';
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="akar-catatan">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $akar = $doc->getElementById('akar-catatan');
        if (! $akar) return '';
        self::bersihkan($akar);
        $hasil = '';
        foreach ($akar->childNodes as $anak) $hasil .= $doc->saveHTML($anak);
        return trim($hasil);
    }

    private static function bersihkan(\DOMNode $node): void {
        foreach (iterator_to_array($node->childNodes ?? []) as $anak) {
            if ($anak->nodeType === XML_COMMENT_NODE) { $node->removeChild($anak); continue; }
            if ($anak->nodeType !== XML_ELEMENT_NODE) continue;
            $tag = strtolower($anak->nodeName);
            if (! in_array($tag, self::TAG, true)) {
                // Tag asing dibuang tetapi teks anaknya dipertahankan, kecuali script/style/iframe dibuang total.
                if (in_array($tag, ['script','style','iframe','object','embed','form','button','svg','math','link','meta'], true)) {
                    $node->removeChild($anak); continue;
                }
                self::bersihkan($anak);
                while ($anak->firstChild) $node->insertBefore($anak->firstChild, $anak);
                $node->removeChild($anak); continue;
            }
            $blok = $anak->getAttribute('data-blok');
            $diizinkan = ['class'];
            if ($tag === 'a') $diizinkan[] = 'href';
            if ($tag === 'img') $diizinkan = ['src','alt','data-lampiran','style'];
            if ($tag === 'input') $diizinkan = ['type','checked','disabled'];
            if ($tag === 'td' || $tag === 'th') $diizinkan[] = 'colspan';
            if (in_array($blok, ['grafik','toko'], true)) $diizinkan = ['data-blok','data-jenis','data-judul','data-data','class'];
            foreach (iterator_to_array($anak->attributes ?? []) as $attr) {
                if (! in_array(strtolower($attr->name), $diizinkan, true)) $anak->removeAttribute($attr->name);
            }
            if ($tag === 'a') {
                $href = trim($anak->getAttribute('href'));
                if (! preg_match('#^(https?://|mailto:|/)#i', $href)) $anak->removeAttribute('href');
                else { $anak->setAttribute('rel', 'noopener noreferrer'); $anak->setAttribute('target', '_blank'); }
            }
            if ($tag === 'img') {
                $src = trim($anak->getAttribute('src'));
                // Hanya lampiran catatan sendiri lewat rute berizin, bukan URL luar atau data URI.
                if (! preg_match('#^/catatan/lampiran/\d+/berkas$#', $src)) { $node->removeChild($anak); continue; }
                $style = $anak->getAttribute('style');
                if (preg_match('/width\s*:\s*(\d{1,3})%/', $style, $m)) {
                    $anak->setAttribute('style', 'width:' . max(10, min(100, (int) $m[1])) . '%');
                } else $anak->removeAttribute('style');
            }
            if ($tag === 'input') {
                if (strtolower($anak->getAttribute('type')) !== 'checkbox') { $node->removeChild($anak); continue; }
                $anak->setAttribute('disabled', 'disabled');
            }
            if ($anak->hasAttribute('class')) {
                $kelas = preg_replace('/[^a-zA-Z0-9 _-]/', '', $anak->getAttribute('class'));
                $anak->setAttribute('class', mb_substr($kelas, 0, 80));
            }
            self::bersihkan($anak);
        }
    }

    public static function teks(?string $html): string {
        $t = preg_replace('#<br\s*/?>#i', "\n", (string) $html);
        $t = preg_replace('#</(p|h1|h2|h3|li|tr|blockquote|div)>#i', "\n", $t);
        $t = html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8');
        return trim(preg_replace("/\n{3,}/", "\n\n", preg_replace('/[ \t]+/', ' ', $t)));
    }

    public static function dariTeks(string $teks): string {
        $par = preg_split("/\n{2,}/", trim($teks)) ?: [];
        return collect($par)->map(fn ($p) => '<p>' . nl2br(e(trim($p))) . '</p>')->implode('');
    }

    public static function dariMarkdown(string $md): string {
        $baris = preg_split('/\r?\n/', $md) ?: []; $html = ''; $daftar = null; $tabel = [];
        $tutupDaftar = function () use (&$html, &$daftar) { if ($daftar) { $html .= "</$daftar>"; $daftar = null; } };
        $inline = function (string $s): string {
            $s = e($s);
            $s = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s);
            $s = preg_replace('/(?<!\*)\*([^*]+)\*/', '<em>$1</em>', $s);
            $s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s);
            return preg_replace('/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/', '<a href="$2">$1</a>', $s);
        };
        foreach ($baris as $b) {
            $b = rtrim($b);
            if (preg_match('/^\|.*\|$/', trim($b))) { $tabel[] = trim($b); continue; }
            if ($tabel) { $html .= self::tabelMarkdown($tabel, $inline); $tabel = []; }
            if (trim($b) === '') { $tutupDaftar(); continue; }
            if (preg_match('/^(#{1,3})\s+(.*)$/', $b, $m)) { $tutupDaftar(); $n = strlen($m[1]); $html .= "<h$n>" . $inline($m[2]) . "</h$n>"; continue; }
            if (preg_match('/^[-*]\s+\[( |x|X)\]\s+(.*)$/', $b, $m)) {
                if ($daftar !== 'ul') { $tutupDaftar(); $html .= '<ul class="ceklist">'; $daftar = 'ul'; }
                $html .= '<li><input type="checkbox" disabled' . (strtolower($m[1]) === 'x' ? ' checked' : '') . '> ' . $inline($m[2]) . '</li>'; continue;
            }
            if (preg_match('/^[-*]\s+(.*)$/', $b, $m)) {
                if ($daftar !== 'ul') { $tutupDaftar(); $html .= '<ul>'; $daftar = 'ul'; }
                $html .= '<li>' . $inline($m[1]) . '</li>'; continue;
            }
            if (preg_match('/^\d+[.)]\s+(.*)$/', $b, $m)) {
                if ($daftar !== 'ol') { $tutupDaftar(); $html .= '<ol>'; $daftar = 'ol'; }
                $html .= '<li>' . $inline($m[1]) . '</li>'; continue;
            }
            if (preg_match('/^>\s?(.*)$/', $b, $m)) { $tutupDaftar(); $html .= '<blockquote>' . $inline($m[1]) . '</blockquote>'; continue; }
            if (preg_match('/^(-{3,}|\*{3,})$/', trim($b))) { $tutupDaftar(); $html .= '<hr>'; continue; }
            $tutupDaftar(); $html .= '<p>' . $inline($b) . '</p>';
        }
        if ($tabel) $html .= self::tabelMarkdown($tabel, $inline);
        $tutupDaftar();
        return self::sanitasi($html);
    }

    private static function tabelMarkdown(array $baris, callable $inline): string {
        $sel = fn ($b) => array_map('trim', explode('|', trim($b, '|')));
        $kepala = $sel($baris[0]); $isi = [];
        foreach (array_slice($baris, 1) as $b) { if (! preg_match('/^[\|\s:\-]+$/', $b)) $isi[] = $sel($b); }
        $h = '<table><thead><tr>' . collect($kepala)->map(fn ($c) => '<th>' . $inline($c) . '</th>')->implode('') . '</tr></thead><tbody>';
        foreach ($isi as $r) $h .= '<tr>' . collect($r)->map(fn ($c) => '<td>' . $inline($c) . '</td>')->implode('') . '</tr>';
        return $h . '</tbody></table>';
    }

    public static function keMarkdown(?string $html): string {
        $h = (string) $html;
        $h = preg_replace_callback('#<h([1-3])>(.*?)</h\1>#is', fn ($m) => "\n" . str_repeat('#', (int) $m[1]) . ' ' . strip_tags($m[2]) . "\n", $h);
        $h = preg_replace('#<strong>(.*?)</strong>#is', '**$1**', $h);
        $h = preg_replace('#<em>(.*?)</em>#is', '*$1*', $h);
        $h = preg_replace('#<li>(.*?)</li>#is', "- $1\n", $h);
        $h = preg_replace('#<tr>(.*?)</tr>#is', "| $1 |\n", $h);
        $h = preg_replace('#</t[dh]>\s*<t[dh]>#i', ' | ', $h);
        $h = preg_replace('#<blockquote>(.*?)</blockquote>#is', "> $1\n", $h);
        $h = preg_replace('#<hr\s*/?>#i', "\n---\n", $h);
        $h = preg_replace('#</p>#i', "\n\n", $h);
        $h = preg_replace('#<br\s*/?>#i', "\n", $h);
        return trim(preg_replace("/\n{3,}/", "\n\n", html_entity_decode(strip_tags($h), ENT_QUOTES, 'UTF-8'))) . "\n";
    }

    /** Render blok grafik dan data toko hidup menjadi HTML aman. Angka toko selalu dari server. */
    public static function renderBlok(?string $html, ?Store $toko): string {
        return preg_replace_callback('/<div[^>]*data-blok="(grafik|toko)"[^>]*>(?:.*?<\/div>)?/is', function ($m) use ($toko) {
            $tag = $m[0];
            $ambil = function ($nama) use ($tag) {
                return preg_match('/' . $nama . '="([^"]*)"/', $tag, $x) ? html_entity_decode($x[1], ENT_QUOTES, 'UTF-8') : '';
            };
            if ($m[1] === 'toko') return $toko ? self::blokToko($ambil('data-jenis'), $toko) : '';
            return self::grafik($ambil('data-jenis'), $ambil('data-judul'), $ambil('data-data'));
        }, (string) $html) ?? '';
    }

    public static function dataGrafik(string $data): array {
        $hasil = [];
        foreach (preg_split('/[;\n]+/', $data) ?: [] as $bagian) {
            $bagian = trim($bagian); if ($bagian === '') continue;
            $p = preg_split('/[:=,]/', $bagian, 2);
            if (count($p) === 2 && is_numeric(trim(str_replace(['.', ' '], ['', ''], $p[1])))) {
                $hasil[] = ['label' => mb_substr(trim($p[0]), 0, 40), 'nilai' => (float) trim(str_replace(['.', ' '], ['', ''], $p[1]))];
            } elseif (is_numeric($bagian)) $hasil[] = ['label' => (string) (count($hasil) + 1), 'nilai' => (float) $bagian];
            if (count($hasil) >= 24) break;
        }
        return $hasil;
    }

    public static function grafik(string $jenis, string $judul, string $data): string {
        $jenis = in_array($jenis, ['batang','garis','area','pie','donut','funnel'], true) ? $jenis : 'batang';
        $titik = self::dataGrafik($data);
        $kepala = '<figure class="blok-grafik"><figcaption>' . e($judul !== '' ? $judul : 'Grafik') . '</figcaption>';
        if ($titik === []) return $kepala . '<p class="text-sm">Data grafik kosong. Isi format Label: nilai per baris.</p></figure>';
        $maks = max(array_column($titik, 'nilai')) ?: 1; $total = array_sum(array_column($titik, 'nilai')) ?: 1;
        $svg = '';
        if (in_array($jenis, ['pie','donut'], true)) {
            $sudut = -90; $cx = 110; $cy = 110; $r = 92; $ir = $jenis === 'donut' ? 52 : 0;
            foreach ($titik as $i => $t) {
                $sapu = $t['nilai'] / $total * 360; $akhir = $sudut + $sapu;
                $x1 = $cx + $r * cos(deg2rad($sudut)); $y1 = $cy + $r * sin(deg2rad($sudut));
                $x2 = $cx + $r * cos(deg2rad($akhir)); $y2 = $cy + $r * sin(deg2rad($akhir));
                $besar = $sapu > 180 ? 1 : 0; $warna = self::WARNA[$i % count(self::WARNA)];
                if ($ir > 0) {
                    $ix1 = $cx + $ir * cos(deg2rad($akhir)); $iy1 = $cy + $ir * sin(deg2rad($akhir));
                    $ix2 = $cx + $ir * cos(deg2rad($sudut)); $iy2 = $cy + $ir * sin(deg2rad($sudut));
                    $svg .= sprintf('<path d="M%.1f %.1f A%d %d 0 %d 1 %.1f %.1f L%.1f %.1f A%d %d 0 %d 0 %.1f %.1f Z" fill="%s"/>', $x1,$y1,$r,$r,$besar,$x2,$y2,$ix1,$iy1,$ir,$ir,$besar,$ix2,$iy2,$warna);
                } else {
                    $svg .= sprintf('<path d="M%d %d L%.1f %.1f A%d %d 0 %d 1 %.1f %.1f Z" fill="%s"/>', $cx,$cy,$x1,$y1,$r,$r,$besar,$x2,$y2,$warna);
                }
                $sudut = $akhir;
            }
            $svg = '<svg viewBox="0 0 220 220" role="img" class="grafik-svg grafik-bulat">' . $svg . '</svg>';
        } elseif ($jenis === 'funnel') {
            $urut = $titik; usort($urut, fn ($a, $b) => $b['nilai'] <=> $a['nilai']);
            foreach ($urut as $i => $t) {
                $lebar = max(12, $t['nilai'] / $maks * 100);
                $svg .= '<div class="funnel-baris"><span>' . e($t['label']) . '</span><div class="funnel-jalur"><div class="funnel-isi" style="width:' . round($lebar, 1) . '%;background:' . self::WARNA[$i % count(self::WARNA)] . '"></div></div><strong>' . self::angka($t['nilai']) . '</strong></div>';
            }
            return $kepala . $svg . '</figure>';
        } elseif (in_array($jenis, ['garis','area'], true)) {
            $w = 560; $h = 220; $pad = 28; $n = count($titik);
            $koor = [];
            foreach ($titik as $i => $t) {
                $x = $n === 1 ? $w / 2 : $pad + $i * ($w - 2 * $pad) / ($n - 1);
                $y = $h - $pad - ($t['nilai'] / $maks) * ($h - 2 * $pad);
                $koor[] = [round($x, 1), round($y, 1)];
            }
            $garis = collect($koor)->map(fn ($k) => $k[0] . ',' . $k[1])->implode(' ');
            if ($jenis === 'area') $svg .= '<polygon points="' . $pad . ',' . ($h - $pad) . ' ' . $garis . ' ' . ($w - $pad) . ',' . ($h - $pad) . '" fill="#7DD3FC" opacity="0.45"/>';
            $svg .= '<polyline points="' . $garis . '" fill="none" stroke="#1D4ED8" stroke-width="3" stroke-linejoin="round"/>';
            foreach ($koor as $i => $k) $svg .= '<circle cx="' . $k[0] . '" cy="' . $k[1] . '" r="4" fill="#1E40AF"><title>' . e($titik[$i]['label'] . ': ' . self::angka($titik[$i]['nilai'])) . '</title></circle>';
            $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img" class="grafik-svg">' . $svg . '</svg>';
        } else {
            foreach ($titik as $i => $t) {
                $lebar = max(2, $t['nilai'] / $maks * 100);
                $svg .= '<div class="grafik-baris"><span>' . e($t['label']) . '</span><div class="grafik-jalur"><div class="grafik-isi" style="width:' . round($lebar, 1) . '%;background:' . self::WARNA[$i % count(self::WARNA)] . '"></div></div><strong>' . self::angka($t['nilai']) . '</strong></div>';
            }
            return $kepala . $svg . '</figure>';
        }
        $legenda = collect($titik)->map(fn ($t, $i) => '<span class="grafik-legenda"><i style="background:' . self::WARNA[$i % count(self::WARNA)] . '"></i>' . e($t['label']) . ' <strong>' . self::angka($t['nilai']) . '</strong></span>')->implode('');
        return $kepala . $svg . '<div class="grafik-legenda-baris">' . $legenda . '</div></figure>';
    }

    private static function angka(float $n): string { return number_format($n, $n == (int) $n ? 0 : 1, ',', '.'); }

    public static function blokToko(string $jenis, Store $toko): string {
        $rp = fn ($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
        $pesanan = Order::where('store_id', $toko->id);
        $data = match ($jenis) {
            'omzet_hari' => ['Omzet hari ini', $rp((clone $pesanan)->whereDate('created_at', today())->where('status', '!=', 'cancelled')->sum('final_price'))],
            'omzet_30' => ['Omzet 30 hari', $rp((clone $pesanan)->where('created_at', '>=', now()->subDays(30))->where('status', '!=', 'cancelled')->sum('final_price'))],
            'pesanan_hari' => ['Pesanan hari ini', (string) (clone $pesanan)->whereDate('created_at', today())->count()],
            'pesanan_30' => ['Pesanan 30 hari', (string) (clone $pesanan)->where('created_at', '>=', now()->subDays(30))->count()],
            'stok_kritis' => ['Produk stok kritis', (string) Product::where('store_id', $toko->id)->where('is_active', true)->where('stock', '<=', 3)->count()],
            'produk_aktif' => ['Produk aktif', (string) Product::where('store_id', $toko->id)->where('is_active', true)->count()],
            'terlaris' => self::terlaris($toko),
            default => ['Omzet 30 hari', $rp((clone $pesanan)->where('created_at', '>=', now()->subDays(30))->where('status', '!=', 'cancelled')->sum('final_price'))],
        };
        return '<div class="blok-toko"><span>' . e($data[0]) . ' · data hidup ' . now()->format('d M Y H:i') . '</span><strong>' . e($data[1]) . '</strong></div>';
    }

    private static function terlaris(Store $toko): array {
        $p = Product::where('store_id', $toko->id)
            ->withSum(['orders as terjual' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'qty')
            ->orderByDesc('terjual')->first();
        return ['Produk terlaris', $p ? $p->name . ' (' . (int) $p->terjual . ' terjual)' : 'Belum ada penjualan'];
    }

    public static function templateBawaan(): array {
        return [
            'Catatan rapat' => '<h1>Catatan rapat</h1><p><strong>Tanggal:</strong> </p><h2>Pembahasan</h2><ul><li></li></ul><h2>Keputusan</h2><ul><li></li></ul><h2>Tindak lanjut</h2><ul class="ceklist"><li><input type="checkbox" disabled> </li></ul>',
            'Cek stok mingguan' => '<h1>Cek stok mingguan</h1><div data-blok="toko" data-jenis="stok_kritis"></div><table><thead><tr><th>Produk</th><th>Stok</th><th>Tindakan</th></tr></thead><tbody><tr><td></td><td></td><td></td></tr></tbody></table>',
            'Rencana promo' => '<h1>Rencana promo</h1><p><strong>Tujuan:</strong> </p><p><strong>Periode:</strong> </p><h2>Skema</h2><ul><li></li></ul><h2>Target</h2><div data-blok="toko" data-jenis="omzet_30"></div>',
            'Rekap keuangan' => '<h1>Rekap keuangan</h1><div data-blok="toko" data-jenis="omzet_30"></div><table><thead><tr><th>Pos</th><th>Masuk</th><th>Keluar</th></tr></thead><tbody><tr><td></td><td></td><td></td></tr></tbody></table>',
            'SOP toko' => '<h1>SOP toko</h1><h2>Tujuan</h2><p></p><h2>Langkah</h2><ol><li></li><li></li><li></li></ol><h2>Catatan penting</h2><blockquote></blockquote>',
        ];
    }
}
