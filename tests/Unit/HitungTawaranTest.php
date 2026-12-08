<?php
namespace Tests\Unit;
use App\Models\Guardrail;
use App\Models\Product;
use App\Services\Agent\Tools\HitungTawaran;
use PHPUnit\Framework\TestCase;
class HitungTawaranTest extends TestCase {
    private function produk(int $price, ?int $floor, bool $nego = true): Product {
        return new Product(['price' => $price, 'floor_price' => $floor, 'negotiable' => $nego, 'name' => 'Uji']);
    }
    private function pagar(int $cap = 20): Guardrail {
        return new Guardrail(['max_discount_percent' => $cap]);
    }
    public function test_skenario_rani_ronde_satu_counter_215(): void {
        $r = (new HitungTawaran())->hitung($this->produk(250000, 200000), $this->pagar(), 180000, 1, null);
        $this->assertSame('counter', $r['decision']);
        $this->assertSame(215000, $r['agent_price']);
    }
    public function test_skenario_rani_ronde_dua_eskalasi_di_lantai(): void {
        $r = (new HitungTawaran())->hitung($this->produk(250000, 200000), $this->pagar(), 190000, 2, 215000);
        $this->assertSame('escalate', $r['decision']);
        $this->assertSame(200000, $r['agent_price']);
        $this->assertStringContainsString('gratis ongkir', $r['proposal']);
    }
    public function test_tawaran_di_dalam_pagar_diterima(): void {
        $r = (new HitungTawaran())->hitung($this->produk(250000, 200000), $this->pagar(), 210000, 1, null);
        $this->assertSame('accept', $r['decision']);
        $this->assertSame(210000, $r['agent_price']);
    }
    public function test_tidak_pernah_di_bawah_lantai(): void {
        $t = new HitungTawaran();
        foreach ([100000, 150000, 199000] as $offer) {
            foreach ([1, 2, 3] as $round) {
                $r = $t->hitung($this->produk(250000, 200000), $this->pagar(), $offer, $round, 215000);
                $this->assertGreaterThanOrEqual(200000, $r['agent_price'], "offer $offer ronde $round menembus lantai");
            }
        }
    }
    public function test_harga_pas_tidak_bisa_dinego(): void {
        $r = (new HitungTawaran())->hitung($this->produk(60000, null, false), $this->pagar(), 40000, 1, null);
        $this->assertSame(60000, $r['agent_price']);
    }
    public function test_diskon_maksimum_mengikat_lebih_ketat_dari_lantai(): void {
        // lantai 100rb dari harga 200rb = diskon 50%, tetapi pagar diskon maks 20% -> lantai efektif 160rb
        $r = (new HitungTawaran())->hitung($this->produk(200000, 100000), $this->pagar(20), 120000, 2, 180000);
        $this->assertSame(160000, $r['effective_min']);
        $this->assertGreaterThanOrEqual(160000, $r['agent_price']);
    }
}
