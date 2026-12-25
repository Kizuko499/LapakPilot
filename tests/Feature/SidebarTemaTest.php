<?php

namespace Tests\Feature;

use Tests\TestCase;

class SidebarTemaTest extends TestCase
{
    public function test_semua_permukaan_sidebar_mengikuti_tema_terpilih_bukan_mode_halaman(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        // Token warna untuk empat tema sidebar.
        foreach (['navy', 'langit', 'putih', 'gelap'] as $tema) {
            $this->assertStringContainsString('.konsol-sidebar[data-theme="'.$tema.'"]', $css);
        }
        foreach (['--sb-teks', '--sb-redup', '--sb-aksen', '--sb-hover', '--sb-aktif', '--sb-garis', '--sb-kartu', '--sb-sub', '--sb-lencana-bg', '--sb-popup-bg'] as $token) {
            $this->assertStringContainsString($token, $css);
        }

        // Kepala, kartu toko, menu, submenu, lencana, kaki, pemilih tema
        // semuanya membaca token tema, bukan kelas mode terang/gelap halaman.
        foreach ([
            '.konsol-kartu-toko{border-color:var(--sb-garis);background:var(--sb-kartu)}',
            '.konsol-menu{color:var(--sb-teks2)}',
            '.konsol-menu:hover{background:var(--sb-hover);color:var(--sb-teks)}',
            '.konsol-menu.aktif{background:var(--sb-aktif);color:var(--sb-teks)}',
            '.konsol-submenu a{color:var(--sb-sub)}',
            '.konsol-lencana{background:var(--sb-lencana-bg);color:var(--sb-lencana-teks)}',
            '.konsol-keluar{color:var(--sb-teks2)}',
            '.konsol-menu-profil{background:var(--sb-popup-bg);color:var(--sb-popup-teks)',
            '.konsol-tema-label{color:var(--sb-redup)',
            '.konsol-lihat-toko{color:var(--sb-aksen-teks)}',
        ] as $aturan) {
            $this->assertStringContainsString($aturan, $css);
        }

        // Chevron dan ikon Gemini berganti mengikuti tema sidebar.
        $this->assertStringContainsString('[data-theme="langit"] .ikon-chevron-konsol', $css);
        $this->assertStringContainsString('[data-theme="putih"] .ikon-sidebar-terang{display:block!important}', $css);
        $this->assertStringContainsString('[data-theme="navy"] .ikon-sidebar-gelap', $css);

        // Mini rail: titik tema vertikal, ring aktif menempel pada titik tanpa elemen absolut.
        $this->assertStringContainsString('html:not(.sidebar-konsol-terbuka) .konsol-tema-pilih{flex-direction:column}', $css);
        $poles = file_get_contents(resource_path('views/partials/poles-animasi.blade.php'));
        $this->assertStringNotContainsString('konsol-tema-indikator', $poles);
        $this->assertStringContainsString('.konsol-tema-titik.aktif{box-shadow:', $css);
        // Mini rail: navigasi bergeser, tema dan kaki tidak menyusut atau bertabrakan.
        foreach ([
            '.konsol-sidebar>.konsol-kepala,.konsol-sidebar>.konsol-kartu-toko,.konsol-sidebar>.konsol-tema,.konsol-sidebar>.konsol-kaki{flex:none}',
            '.konsol-sidebar>.konsol-nav{flex:1 1 auto;min-height:0;overflow-y:auto',
            'html:not(.sidebar-konsol-terbuka) .konsol-tema{justify-content:center;margin-top:10px;padding:12px 0 16px}',
            'html:not(.sidebar-konsol-terbuka) .konsol-tema-pilih{flex-direction:column;gap:7px;padding:6px}',
            'html:not(.sidebar-konsol-terbuka) .konsol-kaki{padding:16px 8px 14px;border-top:1px solid var(--sb-garis',
        ] as $aturanMini) {
            $this->assertStringContainsString($aturanMini, $css);
        }

        // Layout konsol memasang data-theme dan pemilih empat tema.
        $layout = file_get_contents(resource_path('views/layouts/console.blade.php'));
        $this->assertStringContainsString('data-theme="{{ auth()->user()?->preferences[\'tema_sidebar\']', $layout);
        $this->assertStringContainsString("'langit' => 'Biru langit'", $layout);
    }
}
