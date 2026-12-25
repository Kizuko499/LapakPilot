<?php
namespace Tests\Feature;
use Tests\TestCase;
class IkonCariTengahTest extends TestCase {
 public function test_ikon_lensa_konsol_svg_tengah(): void {
  $blade=file_get_contents(resource_path('views/layouts/console.blade.php'));
  $css=file_get_contents(resource_path('css/app.css'));
  $this->assertStringContainsString('konsol-cari-ikon',$blade);
  $this->assertStringNotContainsString('⌕',$blade);
  $this->assertStringContainsString('.konsol-cari-ikon{display:block;width:18px;height:18px;flex:none;align-self:center}',$css);
  $this->assertStringContainsString('.konsol-cari{display:none;min-width:0;flex:1;align-items:center',$css);
 }
}
