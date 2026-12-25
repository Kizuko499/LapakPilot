<?php
namespace Tests\Feature;
use Tests\TestCase;
class IkonXTengahTest extends TestCase {
 public function test_semua_tombol_x_svg_tengah_tanpa_glyph(): void {
  $css=file_get_contents(resource_path('css/app.css'));
  $this->assertStringContainsString('.lp-ikon-x{display:block;width:16px;height:16px;flex:none;margin:0}',$css);
  $this->assertStringContainsString('button:has(>.lp-ikon-x),a:has(>.lp-ikon-x){display:inline-flex;align-items:center;justify-content:center;padding:0;line-height:0',$css);
  $jumlah=0;
  $it=new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
  foreach($it as $f){ if($f->isFile() && str_ends_with($f->getFilename(),'.blade.php')){
   $isi=file_get_contents($f->getPathname());
   $this->assertStringNotContainsString('>×<',$isi,$f->getPathname());
   $jumlah+=substr_count($isi,'lp-ikon-x');
  }}
  $this->assertGreaterThanOrEqual(20,$jumlah);
 }
}
