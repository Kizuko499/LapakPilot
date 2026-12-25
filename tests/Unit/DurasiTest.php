<?php

namespace Tests\Unit;

use App\Support\Durasi;
use PHPUnit\Framework\TestCase;

class DurasiTest extends TestCase {
    public function test_format_durasi_manusia_tanpa_desimal_panjang(): void {
        $this->assertSame('belum ada data', Durasi::manusia(null));
        $this->assertSame('1 detik', Durasi::manusia(1));
        $this->assertSame('59 detik', Durasi::manusia(59.4));
        $this->assertSame('1 menit', Durasi::manusia(60));
        $this->assertSame('1 menit 30 detik', Durasi::manusia(90));
        $this->assertSame('10 menit', Durasi::manusia(600));
        $this->assertSame('1 jam', Durasi::manusia(3600));
        $this->assertSame('1 jam 5 menit', Durasi::manusia(3900));
        $this->assertSame('2 jam 30 menit', Durasi::manusia(9000));
    }
}
