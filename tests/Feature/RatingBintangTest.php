<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingBintangTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }

    public function test_rating_bintang_aksesibel_dan_filter_penjual(): void {
        $html = view('partials.rating-bintang', ['nama' => 'rating', 'awalan' => 'uji-rating', 'terpilih' => 4, 'legenda' => 'Rating produk'])->render();
        $this->assertStringContainsString('lp-rating', $html);
        $this->assertStringContainsString('id="uji-rating-4"', $html);
        $this->assertStringContainsString('aria-label="4 bintang"', $html);
        $this->assertMatchesRegularExpression('/id="uji-rating-4"[^>]*checked/', $html);

        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $this->actingAs($pemilik)->get('/ulasan?rating=2')->assertOk()
            ->assertSee('Filter bintang')->assertSee('filter-rating-2', false)
            ->assertSee('Semua', false);
        $this->actingAs($pemilik)->get('/ulasan?tab=semua&rating=3')->assertOk()
            ->assertSee('filter-rating-semua-3', false);
    }
}
