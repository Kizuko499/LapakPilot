<?php
namespace Tests\Feature;
use Tests\TestCase;

class AdminKartuRaka29DesTest extends TestCase {
    public function test_kartu_raka_masuk_tidak_meluber(): void {
        $this->get('/admin/masuk')->assertOk()
            ->assertSee('Penjaga Platform')
            ->assertSee('.raka .avatar{position:relative;flex:0 0 auto', false)
            ->assertSee('.raka img{width:100%;height:100%;max-width:100%;object-fit:cover', false)
            ->assertSee('.raka .info{flex:1 1 auto;min-width:0', false)
            ->assertSee('@media(max-width:380px)', false)
            ->assertDontSee('width:142%', false);
    }
}
