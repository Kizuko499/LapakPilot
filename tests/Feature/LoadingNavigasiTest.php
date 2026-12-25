<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoadingNavigasiTest extends TestCase
{
    public function test_js_loading_berbasis_tahap_nyata_bukan_animasi_bebas(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        // Kartu hanya muncul bila muat lebih dari 150 ms, bar atas langsung.
        $this->assertStringContainsString('TUNDA_MS = 150', $js);
        // Jaring pengaman agar overlay tidak nyangkut dan bfcache bersih.
        $this->assertStringContainsString('BATAS_MS = 12000', $js);
        $this->assertStringContainsString('pageshow', $js);
        $this->assertStringContainsString('e.persisted', $js);
        // Klik yang dibatalkan handler lain tidak memunculkan progres.
        $this->assertStringContainsString('defaultPrevented', $js);
        // Tautan luar, tab baru, unduhan, dan hash tidak memicu progres.
        $this->assertStringContainsString('data-no-loading', $js);
        $this->assertStringContainsString('url.origin !== location.origin', $js);

        // Empat tahap nyata dari peristiwa browser, bukan trickle acak.
        $this->assertStringContainsString('Permintaan dikirim', $js);
        $this->assertStringContainsString('Respons diterima', $js);
        $this->assertStringContainsString('Halaman siap dibaca', $js);
        $this->assertStringContainsString('Aset selesai', $js);
        $this->assertStringContainsString('beforeunload', $js);
        $this->assertStringContainsString("performance.getEntriesByType('navigation')", $js);
        $this->assertStringContainsString('responseStart', $js);
        $this->assertStringContainsString('DOMContentLoaded', $js);
        $this->assertStringContainsString("window.addEventListener('load'", $js);
        $this->assertStringContainsString('loadEventEnd', $js);
        // Reload langsung juga dilaporkan dari Navigation Timing.
        $this->assertStringContainsString("nav.type === 'reload'", $js);

        // Persen adalah persen tahap selesai, diberi label jujur.
        $this->assertStringContainsString('% tahap selesai', $js);
        $this->assertStringContainsString('aria-valuenow', $js);
        $this->assertStringContainsString("role=\"progressbar\"", $js);
        // Tidak ada persen palsu: tidak ada trickle, interval pengisi,
        // atau video loop yang jalan sendiri.
        $this->assertStringNotContainsString('trickle', $js);
        $this->assertStringNotContainsString('setInterval', $js);
        $this->assertStringNotContainsString('<video', $js);
        $this->assertStringNotContainsString('Math.random', $js);

        // Aset halaman dihitung nyata. Fetch dalam halaman tidak lagi
        // dipantau loader, chat dan AJAX bebas kartu pindah tab.
        $this->assertStringContainsString('hitungAset', $js);
        $this->assertStringContainsString('Aset ', $js);
        $this->assertStringNotContainsString('content-length', $js);
        $this->assertStringNotContainsString('getReader', $js);

        // Loader tiga bola Uiverse, class ter-scope dan kredit MIT utuh.
        $this->assertStringContainsString('lp-loader-circle', $js);
        $this->assertStringContainsString('lp-loader-shadow', $js);
        $this->assertStringContainsString('From Uiverse.io by mobinkakei', $js);
        $this->assertStringContainsString('MIT License, Copyright (c) mobinkakei (Mobeen)', $js);
        $this->assertStringNotContainsString('lp-loading-ikon', $js);

        // Kartu minimalist: tanpa daftar tahap dan teks tahap panjang.
        $this->assertStringNotContainsString('lp-loading-daftar', $js);
        $this->assertStringNotContainsString('lp-loading-tahap', $js);
        $this->assertStringNotContainsString('lp-loading-detail', $js);
        $this->assertStringContainsString('lp-loading-garis', $js);
        // Angka persen visual dihilangkan, persen hanya di aria.
        $this->assertStringNotContainsString('lp-loading-persen', $js);
        $this->assertStringContainsString('lp-loading-tujuan', $js);
        // Loader hanya navigasi link: submit form, chat, fetch, polling
        // tidak memicunya.
        $this->assertStringContainsString('Submit form dan chat AI tidak memicu loader', $js);
        $this->assertStringContainsString('Chat AI, AJAX, dan polling memakai indikator kecil', $js);
        $this->assertStringNotContainsString('gambarFetch', $js);

        // Teks dan API untuk tab dalam halaman.
        $this->assertStringContainsString('Memuat halaman', $js);
        $this->assertStringContainsString('window.LapakLoading', $js);
        $this->assertStringContainsString('fetch: pantauFetch', $js);
        $this->assertStringContainsString('pantau: pantauPromise', $js);
        // Form chat AI ditandai bebas loader dan AJAX tanpa reload.
        foreach (['shop/asisten.blade.php', 'chat-agen/index.blade.php', 'partials/agen-melayang.blade.php'] as $view) {
            $isi = file_get_contents(resource_path('views/'.$view));
            $this->assertStringContainsString('data-no-loading data-chat-ai', $isi, $view);
            $this->assertStringNotContainsString('window.location.reload()', $isi, $view);
        }
    }

    public function test_css_loading_terang_gelap_dan_reduced_motion(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('.lp-loading-aktif', $css);
        $this->assertStringContainsString('.lp-loading-garis', $css);
        $this->assertStringContainsString('.lp-loading-isi', $css);
        $this->assertStringNotContainsString('.lp-loading-persen', $css);
        $this->assertStringNotContainsString('.lp-loading-daftar', $css);
        $this->assertStringNotContainsString('.lp-loading-tahap', $css);
        $this->assertStringContainsString('.lp-loader-circle', $css);
        $this->assertStringContainsString('.lp-loader-shadow', $css);
        $this->assertStringContainsString('html.gelap .lp-loader-circle', $css);
        $this->assertStringContainsString('From Uiverse.io by mobinkakei', $css);
        $this->assertStringContainsString('html.gelap .lp-loading-kartu', $css);
        $this->assertStringContainsString('prefers-reduced-motion:reduce', $css);
        // Overlay tembus klik agar tidak menghalangi pengguna.
        $this->assertStringContainsString('pointer-events:none', $css);
        // Animasi infinite hanya bola dan bayangan loader di bagian ini.
        // Penanda akhir membatasi pemeriksaan agar skeleton sesudahnya
        // tidak ikut terbaca sebagai bagian loading.
        $awal = strpos($css, '/* Progres loading LapakPilot');
        $akhir = strpos($css, '/* Akhir progres loading LapakPilot. */');
        $this->assertNotFalse($awal);
        $this->assertNotFalse($akhir);
        $bagian = substr($css, $awal, $akhir - $awal);
        $this->assertSame(2, substr_count($bagian, 'infinite'));
        $this->assertStringContainsString('@keyframes lp-loader-circle', $bagian);
        $this->assertStringContainsString('@keyframes lp-loader-shadow', $bagian);
        $this->assertStringContainsString('.lp-loader-circle,.lp-loader-shadow{animation:none}', $bagian);
    }

    public function test_layout_konsol_dan_etalase_memuat_aset_loading(): void
    {
        foreach (['layouts/console.blade.php', 'layouts/shop.blade.php'] as $layout) {
            $isi = file_get_contents(resource_path('views/'.$layout));
            $this->assertStringContainsString(
                "@vite(['resources/css/app.css', 'resources/js/app.js'])",
                $isi,
                $layout
            );
        }

        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $this->assertArrayHasKey('resources/js/app.js', $manifest);
        $this->assertArrayHasKey('resources/css/app.css', $manifest);
        $berkasJs = public_path('build/'.$manifest['resources/js/app.js']['file']);
        $this->assertFileExists($berkasJs);
        $isiJs = file_get_contents($berkasJs);
        $this->assertStringContainsString('lp-loading', $isiJs);
        $this->assertStringContainsString('responseStart', $isiJs);
    }
}
