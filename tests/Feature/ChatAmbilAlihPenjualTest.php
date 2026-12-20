<?php
namespace Tests\Feature;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ChatAmbilAlihPenjualTest extends TestCase {
    use RefreshDatabase;
    public function test_penjual_ambil_alih_agen_diam_serahkan_agen_lanjut(): void {
        $this->seed(DatabaseSeeder::class);
        $pemilik = User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail();
        $pembeli = User::where('email', 'pembeli@contoh.id')->firstOrFail();
        $produk = $pemilik->store->products()->where('name', 'Sepatu Runner X')->firstOrFail();
        $conv = Conversation::create(['store_id' => $pemilik->store_id, 'user_id' => $pembeli->id,
            'product_id' => $produk->id, 'buyer_name' => $pembeli->name, 'channel' => 'web', 'status' => 'agent']);

        // Kotak utama penjual, bukan pembeli.
        $this->actingAs($pemilik)->get('/kotak-masuk/' . $conv->id)->assertOk()
            ->assertSee('Balas sebagai penjual')->assertSee('Kirim sebagai penjual')
            ->assertSee('Ambil alih chat')->assertSee('Ditangani agen')
            ->assertSee('Simulasi pesan pembeli');

        // Ambil alih eksplisit tercatat di jejak agen.
        $this->post('/kotak-masuk/' . $conv->id . '/ambil-alih')->assertRedirect();
        $this->assertSame('human', $conv->fresh()->status);
        $this->assertDatabaseHas('agent_logs', ['conversation_id' => $conv->id, 'action' => 'ambil_alih_penjual']);

        // Balasan penjual tampil sebagai owner, pembeli melihatnya sebagai Penjual.
        $this->post('/kotak-masuk/' . $conv->id . '/balasan-pemilik',
            ['body' => 'Halo, saya penjualnya, saya bantu langsung ya.'])->assertRedirect();
        $this->assertDatabaseHas('messages', ['conversation_id' => $conv->id, 'sender' => 'owner',
            'body' => 'Halo, saya penjualnya, saya bantu langsung ya.']);
        $this->actingAs($pembeli)->get('/toko/chat/' . $conv->id)->assertOk()
            ->assertSee('PENJUAL')->assertSee('saya penjualnya');

        // Selama diambil alih, pesan pembeli tidak dibalas agen otomatis.
        $agenSebelum = Message::where('conversation_id', $conv->id)->where('sender', 'agent')->count();
        $this->post('/toko/chat/' . $conv->id . '/pesan', ['body' => 'Baik kak, stoknya masih ada?']);
        $this->assertSame($agenSebelum,
            Message::where('conversation_id', $conv->id)->where('sender', 'agent')->count());

        // Serahkan ke agen tercatat, lalu agen lanjut membalas.
        $this->actingAs($pemilik)->post('/kotak-masuk/' . $conv->id . '/kembalikan')->assertRedirect();
        $this->assertSame('agent', $conv->fresh()->status);
        $this->assertDatabaseHas('agent_logs', ['conversation_id' => $conv->id, 'action' => 'serahkan_ke_agen']);
        $this->actingAs($pembeli)->post('/toko/chat/' . $conv->id . '/pesan',
            ['body' => 'Sepatu Runner X masih ada?']);
        $this->assertGreaterThan($agenSebelum,
            Message::where('conversation_id', $conv->id)->where('sender', 'agent')->count());
    }
}
