<?php
namespace Tests\Feature;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ExampleTest extends TestCase {
    use RefreshDatabase;
    public function test_dashboard_dan_pagar_bisa_dibuka(): void {
        $this->seed(DatabaseSeeder::class);
        $this->sebagaiPenjualDemo();
        $this->get('/')->assertOk();
        $this->followingRedirects()->get('/pagar')->assertOk()->assertSee('Sepatu Runner X');
        $this->get('/kotak-masuk')->assertOk();
    }
}
