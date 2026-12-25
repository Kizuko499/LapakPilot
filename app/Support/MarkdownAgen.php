<?php
namespace App\Support;

/** Renderer Markdown aman untuk jawaban Nara. HTML mentah selalu di-escape. */
class MarkdownAgen {
    public static function render(string $teks): string {
        $baris = preg_split('/\r\n|\r|\n/', trim($teks)) ?: [];
        $html = ''; $daftar = null; $tabel = []; $kode = null; $kutip = [];
        $tutupDaftar = function () use (&$html, &$daftar) {
            if ($daftar) { $html .= '</' . $daftar . '>'; $daftar = null; }
        };
        $flushTabel = function () use (&$html, &$tabel) {
            if (count($tabel) >= 2) {
                $kepala = $tabel[0]; $isi = array_slice($tabel, 2);
                $html .= '<div class="nara-tabel-wrap"><table class="nara-tabel"><thead><tr>'
                    . collect($kepala)->map(fn ($c) => '<th>' . self::inline($c) . '</th>')->implode('')
                    . '</tr></thead><tbody>';
                foreach ($isi as $r) {
                    $html .= '<tr>' . collect($r)->map(fn ($c) => '<td>' . self::inline($c) . '</td>')->implode('') . '</tr>';
                }
                $html .= '</tbody></table></div>';
            } elseif ($tabel) {
                foreach ($tabel as $r) $html .= '<p>' . self::inline(implode(' | ', $r)) . '</p>';
            }
            $tabel = [];
        };
        $flushKutip = function () use (&$html, &$kutip) {
            if ($kutip) { $html .= '<blockquote>' . self::inline(implode(' ', $kutip)) . '</blockquote>'; $kutip = []; }
        };
        foreach ($baris as $b) {
            $t = trim($b);
            if ($kode !== null) {
                if (str_starts_with($t, '```')) { $html .= '<pre class="nara-kode"><code>' . e($kode) . '</code></pre>'; $kode = null; }
                else $kode .= ($kode === '' ? '' : "\n") . $b;
                continue;
            }
            if (str_starts_with($t, '```')) { $tutupDaftar(); $flushTabel(); $flushKutip(); $kode = ''; continue; }
            if ($t === '') { $tutupDaftar(); $flushTabel(); $flushKutip(); continue; }
            if (preg_match('/^\|.*\|$/', $t)) {
                $tutupDaftar(); $flushKutip();
                $tabel[] = array_map('trim', explode('|', trim($t, '|')));
                continue;
            }
            $flushTabel();
            if (preg_match('/^(#{1,4})\s+(.+)$/', $t, $m)) {
                $tutupDaftar(); $flushKutip();
                $lvl = min(strlen($m[1]) + 2, 5);
                $html .= '<h' . $lvl . ' class="nara-judul">' . self::inline($m[2]) . '</h' . $lvl . '>';
                continue;
            }
            if (preg_match('/^(-{3,}|\*{3,}|_{3,})$/', $t)) { $tutupDaftar(); $flushKutip(); $html .= '<hr>'; continue; }
            if (preg_match('/^>\s?(.*)$/', $t, $m)) { $tutupDaftar(); $kutip[] = $m[1]; continue; }
            $flushKutip();
            if (preg_match('/^[-*•]\s+(.+)$/u', $t, $m)) {
                if ($daftar !== 'ul') { $tutupDaftar(); $html .= '<ul class="nara-daftar">'; $daftar = 'ul'; }
                $html .= '<li>' . self::inline($m[1]) . '</li>';
                continue;
            }
            if (preg_match('/^\d+[.)]\s+(.+)$/', $t, $m)) {
                if ($daftar !== 'ol') { $tutupDaftar(); $html .= '<ol class="nara-daftar">'; $daftar = 'ol'; }
                $html .= '<li>' . self::inline($m[1]) . '</li>';
                continue;
            }
            $tutupDaftar();
            $html .= '<p>' . self::inline($t) . '</p>';
        }
        if ($kode !== null) $html .= '<pre class="nara-kode"><code>' . e($kode) . '</code></pre>';
        $tutupDaftar(); $flushTabel(); $flushKutip();
        return $html;
    }

    public static function inline(string $s): string {
        $s = e($s);
        // Kode inline dulu, lindungi isinya dari format lain.
        $simpan = [];
        $s = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$simpan) {
            $simpan[] = '<code>' . $m[1] . '</code>';
            return "\x00" . (count($simpan) - 1) . "\x00";
        }, $s);
        // Tautan hanya http, https, dan path lokal. Protocol-relative
        // //host, javascript:, data:, dan vbscript: tidak pernah jadi href.
        $s = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/(?!\/)[^\s)]*)\)/',
            fn ($m) => UrlAman::boleh(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'))
                ? '<a href="' . $m[2] . '" target="_blank" rel="noopener noreferrer">' . $m[1] . '</a>'
                : $m[1], $s);
        // Tautan skema lain tinggal labelnya, URL mentah tidak ditampilkan.
        $s = preg_replace('/\[([^\]]+)\]\([^\s)]*\)/', '$1', $s);
        $s = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $s);
        $s = preg_replace('/__([^_]+)__/', '<strong>$1</strong>', $s);
        $s = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $s);
        $s = preg_replace('/~~([^~]+)~~/', '<del>$1</del>', $s);
        foreach ($simpan as $i => $v) $s = str_replace("\x00" . $i . "\x00", $v, $s);
        return $s;
    }
}
