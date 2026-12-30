<?php
namespace Tests\Feature;
use Tests\TestCase;
class NotifikasiBanyak30DesTest extends TestCase {
 public function test_notifikasi_pembeli_dibatasi_dan_panel_penjual_scroll_viewport(): void {
  $view=file_get_contents(resource_path('views/shop/notifications.blade.php'));
  $css=file_get_contents(resource_path('css/app.css'));
  $this->assertStringContainsString('$batasTampil = max(20, min(200', $view);
  $this->assertStringContainsString('Tampilkan lebih banyak', $view);
  $this->assertStringContainsString('$pantauAktif->take(3)', $view);
  $this->assertStringContainsString('.konsol-notif-panel{max-height:calc(100dvh - 96px)', $css);
  $this->assertStringContainsString('overscroll-behavior:contain', $css);
 }
}
