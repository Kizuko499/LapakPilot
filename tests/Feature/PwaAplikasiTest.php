<?php

namespace Tests\Feature;

use Tests\TestCase;

class PwaAplikasiTest extends TestCase
{
    public function test_manifest_installable_remote_shell(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        $this->assertSame('LapakPilot', $manifest['name']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $purposes = collect($manifest['icons'])->pluck('purpose');
        $this->assertContains('any', $purposes);
        $this->assertContains('maskable', $purposes);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_service_worker_network_first_tanpa_cache_html_api(): void
    {
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("url.pathname.startsWith('/api/')", $sw);
        $this->assertStringContainsString("cache: 'no-store'", $sw);
        $this->assertStringContainsString("e.request.mode === 'navigate'", $sw);
        $this->assertStringContainsString("caches.match('/offline')", $sw);
    }

    public function test_assetlinks_android_twa(): void
    {
        $links = json_decode(file_get_contents(public_path('.well-known/assetlinks.json')), true);
        $this->assertSame('id.my.lapakpilot.app', $links[0]['target']['package_name']);
        $this->assertNotEmpty($links[0]['target']['sha256_cert_fingerprints']);
    }

    public function test_layout_memuat_meta_pwa_dan_update_service_worker(): void
    {
        foreach (['layouts/shop.blade.php', 'layouts/console.blade.php'] as $layout) {
            $isi = file_get_contents(resource_path('views/' . $layout));
            $this->assertStringContainsString('apple-touch-icon', $isi);
            $this->assertStringContainsString('updateViaCache: "none"', $isi);
            $this->assertStringContainsString('reg.update()', $isi);
        }
    }
}
