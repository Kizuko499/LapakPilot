<?php
namespace Tests\Feature;
use App\Models\Approval;
use App\Models\Conversation;
use App\Models\Kupon;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\Agent\AgentService;
use App\Support\PengaturanPersetujuanAgen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class PengaturanPersetujuanAgenTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function pemilik(): User { return User::where('email','pemilik@berkahsneakers.id')->firstOrFail(); }
    private function setelan(array $modes, array $limits = []): Store {
        $store = Store::findOrFail($this->pemilik()->store_id);
        $s = PengaturanPersetujuanAgen::normalisasi($modes + PengaturanPersetujuanAgen::PRESET['aman']['modes'],
            $limits + array_fill_keys(array_keys(PengaturanPersetujuanAgen::JENIS), 500000));
        $store->guardrail->update(['approval_modes'=>$s['modes'],'approval_limits'=>$s['limits']]);
        return $store->fresh(['guardrail']);
    }
    public function test_halaman_dan_simpan_preset_dengan_pagar_keras(): void {
        $html = $this->actingAs($this->pemilik())->get('/pengaturan-nara?tab=lanjutan')->assertOk()->getContent();
        foreach (['Siapa yang memutuskan persetujuan?','Aman','Seimbang','Cepat','Pratinjau dampak sebelum simpan','Terkunci manusia','Kupon penyelamat'] as $t) $this->assertStringContainsString($t,$html);
        $modes = PengaturanPersetujuanAgen::PRESET['cepat']['modes']; $modes['refund']='auto'; $modes['complaint']='reject';
        $this->actingAs($this->pemilik())->post('/pagar/persetujuan-agen',[
            'modes'=>$modes,'limits'=>array_fill_keys(array_keys(PengaturanPersetujuanAgen::JENIS),900000),'paham_dampak'=>1,
        ])->assertSessionHasErrors();
        $this->actingAs($this->pemilik())->post('/pagar/persetujuan-agen',[
            'modes'=>$modes,'limits'=>array_fill_keys(array_keys(PengaturanPersetujuanAgen::JENIS),500000),'paham_dampak'=>1,
        ])->assertSessionHas('sukses');
        $g = Store::findOrFail($this->pemilik()->store_id)->guardrail;
        $this->assertSame('ask',$g->approval_modes['refund']);
        $this->assertSame('nara',$g->approval_modes['complaint']);
        $this->assertDatabaseHas('agent_logs',['action'=>'persetujuan:pengaturan_disimpan']);
    }
    public function test_nara_counter_bawah_lantai_tidak_membocorkan_lantai(): void {
        $store = $this->setelan(['below_floor'=>'nara']);
        $produk = Product::where('store_id',$store->id)->where('name','Sepatu Runner X')->firstOrFail();
        $conv = Conversation::create(['store_id'=>$store->id,'product_id'=>$produk->id,'buyer_name'=>'Uji','status'=>'agent']);
        $svc=app(AgentService::class); $svc->handle($conv,'180rb bisa?'); $svc->handle($conv->fresh(),'190rb ya'); $svc->handle($conv->fresh(),'195rb deh'); $pesan=$svc->handle($conv->fresh(),'198rb ya, terakhir nih');
        // Counter tidak lagi membuka lantai persis, jadi nego tetap di atas
        // lantai tanpa perlu persetujuan below_floor.
        $this->assertStringNotContainsString('Rp'.number_format((int)$produk->floor_price,0,',','.'),$pesan->body);
        $this->assertStringNotContainsString('lantai',strtolower($pesan->body));
        $this->assertDatabaseMissing('orders',['conversation_id'=>$conv->id]);
    }
    public function test_auto_pesanan_besar_dan_batas_kembali_ke_pemilik(): void {
        $store = $this->setelan(['over_limit'=>'auto'],['over_limit'=>100000]);
        $produk = Product::where('store_id',$store->id)->firstOrFail();
        $conv = Conversation::create(['store_id'=>$store->id,'product_id'=>$produk->id,'buyer_name'=>'Uji','status'=>'agent']);
        $a = Approval::create(['store_id'=>$store->id,'conversation_id'=>$conv->id,'type'=>'over_limit','proposal'=>'Pesanan','reason'=>'Uji','payload'=>['product_id'=>$produk->id,'price'=>200000,'qty'=>1]]);
        $hasil = PengaturanPersetujuanAgen::terapkan($a);
        $this->assertSame('pending',$hasil['status']); $this->assertSame('pending',$a->fresh()->status);
        $store->guardrail->update(['approval_limits'=>array_merge($store->guardrail->approval_limits,['over_limit'=>500000])]);
        $hasil = PengaturanPersetujuanAgen::terapkan($a->fresh());
        $this->assertSame('approved',$hasil['status']);
        $this->assertDatabaseHas('orders',['conversation_id'=>$conv->id,'final_price'=>200000]);
    }
    public function test_refund_dan_komplain_tetap_manusia(): void {
        $store = $this->setelan(['refund'=>'auto','complaint'=>'reject']);
        foreach (['refund','complaint'] as $jenis) {
            $a = Approval::create(['store_id'=>$store->id,'type'=>$jenis,'proposal'=>'Uji','reason'=>'Uji','payload'=>[]]);
            $hasil = PengaturanPersetujuanAgen::terapkan($a);
            $this->assertSame('pending',$hasil['status']); $this->assertSame('pending',$a->fresh()->status);
        }
        $this->assertStringContainsString('Rekomendasi Nara',Approval::where('type','complaint')->firstOrFail()->reason);
    }
    public function test_kupon_penyelamat_dan_katalog_mengikuti_mode(): void {
        $store = $this->setelan(['coupon_rescue'=>'auto','catalog'=>'auto']);
        // Aktif sendiri hanya bila saklar kupon otomatis menyala dan semua
        // pagar lolos, 5 persen bersih dari peringatan margin katalog demo.
        $store->guardrail->update(['kupon_otomatis'=>true,'kupon_otomatis_maks_persen'=>10,
            'kupon_otomatis_min_belanja'=>0,'kupon_otomatis_kuota'=>20,'kupon_otomatis_hari'=>7,
            'max_discount_percent'=>20]);
        $token = \App\Support\UsulanAksiNara::terbitkan($store, $this->pemilik()->id,
            ['jenis'=>'kupon','kode'=>'SELAMAT5','persen'=>5]);
        $this->actingAs($this->pemilik())->postJson('/nara/aksi',['token_usulan'=>$token])->assertOk();
        $this->assertTrue((bool)Kupon::where('kode','SELAMAT5')->firstOrFail()->aktif);
        $produk = Product::where('store_id',$store->id)->firstOrFail();
        $produk->update(['description'=>'Deskripsi lama']);
        $hasil = app(\App\Services\Agent\Tools\RapikanKatalog::class)->usul($store,$produk->fresh());
        $this->assertSame('approved',$hasil['approval']->status);
        $this->assertStringContainsString('Stok tersedia',$produk->fresh()->description);
    }
}
