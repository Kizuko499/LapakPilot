<?php
namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormProdukHargaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function pemilik(): User
    {
        return User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
    }

    public function test_form_produk_bergrup_format_rupiah_dan_pratinjau_margin(): void
    {
        $produk = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $produk->update(['price' => 140000, 'cost_price' => 92000, 'floor_price' => 125000,
            'stock' => 6, 'weight_gram' => 1000, 'negotiable' => true]);

        $this->actingAs($this->pemilik())->get('/katalog/' . $produk->id . '/ubah')
            ->assertOk()
            ->assertSee('Harga dan margin')->assertSee('Stok dan pengiriman')->assertSee('Status produk')
            ->assertSee('data-rupiah', false)->assertSee('value="140.000"', false)
            ->assertSee('value="92.000"', false)->assertSee('value="125.000"', false)
            ->assertSee('Margin kotor')->assertSee('Rp48.000')->assertSee('34,3% dari harga jual')
            ->assertSee('Ruang nego')->assertSee('Rp15.000')
            ->assertSee('Margin di lantai')->assertSee('Rp33.000')
            ->assertSee('Berat per pcs (gram)')->assertSee('perkiraan jujur')
            ->assertSee('Bisa dinego')->assertSee('Produk aktif di etalase');

        $css = file_get_contents(resource_path('css/app.css'));
        foreach (['.lp-produk-grup', '.lp-margin-pratinjau', 'html.gelap .lp-produk-grup',
            '@media(max-width:639px)', '@media(min-width:900px)'] as $penanda) {
            $this->assertStringContainsString($penanda, $css);
        }
    }

    public function test_server_menerima_format_rupiah_dan_menolak_lantai_di_bawah_modal(): void
    {
        $produk = Product::where('name', 'Sepatu Runner X')->firstOrFail();
        $isian = [
            'name' => $produk->name, 'description' => $produk->description,
            'category' => $produk->category, 'price' => '140.000',
            'cost_price' => '92.000', 'floor_price' => '125.000',
            'stock' => '6', 'weight_gram' => '1.000',
            'negotiable' => 1, 'is_active' => 1,
        ];
        $this->actingAs($this->pemilik())->put('/katalog/' . $produk->id, $isian)
            ->assertSessionHasNoErrors();
        $this->assertSame(140000, (int) $produk->fresh()->price);
        $this->assertSame(125000, (int) $produk->fresh()->floor_price);

        $isian['floor_price'] = '90.000';
        $this->actingAs($this->pemilik())->put('/katalog/' . $produk->id, $isian)
            ->assertSessionHasErrors('floor_price');
        $this->assertSame(125000, (int) $produk->fresh()->floor_price);

        $isian['floor_price'] = '';
        $this->actingAs($this->pemilik())->put('/katalog/' . $produk->id, $isian)
            ->assertSessionHasErrors('floor_price');

        $this->actingAs($this->pemilik())->postJson('/katalog/' . $produk->id . '/inline', [
            'field' => 'floor_price', 'value' => 90000,
        ])->assertStatus(422)->assertJsonPath('ok', false);
    }
}
