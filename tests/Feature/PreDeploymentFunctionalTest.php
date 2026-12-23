<?php

namespace Tests\Feature;

use App\Models\{User,Hewan,Layanan,Pemesanan,PenyediaJasa};
use Illuminate\Support\Facades\{Artisan,DB,Hash,Http,Storage};
use Tests\TestCase;

class PreDeploymentFunctionalTest extends TestCase
{
    private User $owner, $other, $doctor, $sitter, $admin;
    private PenyediaJasa $doctorProvider, $sitterProvider;
    private Hewan $pet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $db = DB::connection();
        $this->assertSame('sqlite', $db->getDriverName());
        $this->assertSame(':memory:', $db->getDatabaseName());
        $this->assertSame('', collect($db->select('PRAGMA database_list'))->firstWhere('name','main')->file);
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('array', config('cache.default'));
        $this->assertSame(0, Artisan::call('migrate', ['--database'=>'sqlite','--force'=>true]), Artisan::output());
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
        Http::preventStrayRequests();
        config(['gopet.demo'=>false, 'midtrans.server_key'=>null, 'midtrans.client_key'=>null, 'midtrans.signature_key'=>null]);
        $this->travelTo(now()->startOfDay()->addHours(7));
        $this->owner=$this->account('owner','pemilik');
        $this->other=$this->account('other','pemilik');
        $this->doctor=$this->account('doctor','dokter');
        $this->sitter=$this->account('sitter','sitter');
        $this->admin=$this->account('admin','admin');
        $this->doctorProvider=$this->provider($this->doctor,'dokter');
        $this->sitterProvider=$this->provider($this->sitter,'sitter');
        $this->pet=Hewan::create(['id_user'=>$this->owner->id,'nama_hewan'=>'Audit Cat','jenis'=>'Kucing','umur'=>'2 tahun']);
    }

    private function account(string $name,string $role): User
    {
        return User::create(['nama'=>$name,'email'=>$name.'@example.test','password'=>Hash::make('test-only'),'peran'=>$role]);
    }
    private function provider(User $u,string $kind): PenyediaJasa
    {
        return PenyediaJasa::create(['id_user'=>$u->id,'nama'=>$u->nama,'jenis'=>$kind,'status'=>PenyediaJasa::STATUS_DISETUJUI,'tampil'=>true,'tarif'=>150000,'status_ketersediaan'=>'Tersedia','lat'=>-6.9175,'lng'=>107.6191]);
    }
    private function payload(PenyediaJasa $provider, string $method='Tunai (Cash)'): array
    {
        $service=Layanan::create(['nama_layanan'=>'Audit Visit','kategori'=>$provider->jenis_label,'durasi_menit'=>30,'harga'=>150000,'tampil'=>true]);
        return ['lokasi'=>0,'penyedia_jasa_id'=>$provider->id,'layanan_id'=>$service->id,'hewan_mode'=>'pilih','hewan_id'=>$this->pet->id,'tanggal'=>today()->toDateString(),'jam'=>'09:00 WIB','alamat'=>'Alamat sintetis pengujian','metode_pembayaran'=>$method];
    }
    private function booking(PenyediaJasa $provider, string $method='Tunai (Cash)'): Pemesanan
    {
        $this->actingAs($this->owner)->post(route('pesan.store'),$this->payload($provider,$method))->assertSessionHasNoErrors()->assertRedirect();
        return Pemesanan::latest('id_pemesanan')->firstOrFail();
    }
    private function step(User $u, Pemesanan $p, string $status): void
    {
        $this->actingAs($u)->post(route('mitra.pesanan.status',$p),['status'=>$status])->assertRedirect();
        $this->assertSame($status,$p->fresh()->status);
    }
    private function finish(User $u, Pemesanan $p): void
    {
        $this->actingAs($u)->post(route('mitra.pesanan.selesai',$p),['diagnosis'=>'Synthetic condition','tindakan'=>'Synthetic action','catatan'=>'Testing only'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Selesai',$p->fresh()->status);
    }
    private function fakePaymentConfig(): void
    {
        config(['midtrans.server_key'=>'fake-test-server','midtrans.client_key'=>'fake-test-client','midtrans.signature_key'=>'fake-test-signature','midtrans.is_production'=>false]);
    }
    private function webhook(Pemesanan $p, string $status, ?int $amount=null): array
    {
        $data=['order_id'=>'audit-'.$p->id,'status_code'=>'200','gross_amount'=>number_format($amount ?? $p->total_bayar,2,'.',''),'transaction_status'=>$status,'payment_type'=>'bank_transfer'];
        $data['signature_key']=hash('sha512',$data['order_id'].$data['status_code'].$data['gross_amount'].config('midtrans.signature_key'));
        return $data;
    }

    public function test_public_pages(): void
    {
        foreach(['/','/layanan','/tentang','/lupa-sandi'] as $uri) $this->get($uri)->assertOk();
        $this->get('/login')->assertRedirect(route('beranda'))->assertSessionHas('buka_auth','login');
    }
    public function test_guest_and_role_boundaries(): void
    {
        foreach(['/admin','/mitra','/riwayat','/lacak-gps','/cek-luka'] as $uri) $this->get($uri)->assertRedirect(route('login'));
        $this->actingAs($this->owner)->get('/admin')->assertRedirect($this->owner->halamanAwal());
        $this->actingAs($this->sitter)->get('/mitra/skrining-pasien')->assertRedirect($this->sitter->halamanAwal());
        $this->actingAs($this->doctor)->get('/admin')->assertRedirect($this->doctor->halamanAwal());
        $this->post('/ganti-peran',['role'=>'admin'])->assertNotFound();
    }
    public function test_owner_pages_and_pet_crud(): void
    {
        $this->actingAs($this->owner);
        foreach(['/riwayat','/lacak-gps','/pesan','/cek-luka'] as $uri) $this->get($uri)->assertOk();
        $data=['nama_hewan'=>'Audit New Pet','jenis'=>'Kucing','umur'=>'1 tahun'];
        $this->post('/hewan',$data)->assertSessionHasNoErrors()->assertRedirect();
        $pet=Hewan::where('nama_hewan','Audit New Pet')->firstOrFail();
        $this->put('/hewan/'.$pet->id,array_replace($data,['nama_hewan'=>'Audit Edited Pet']))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Audit Edited Pet',$pet->fresh()->nama_hewan);
        $this->actingAs($this->other)->delete('/hewan/'.$pet->id)->assertNotFound();
        $this->actingAs($this->owner)->delete('/hewan/'.$pet->id)->assertRedirect();
        $this->assertDatabaseMissing('hewan',['id_hewan'=>$pet->id]);
    }
    public function test_doctor_pages(): void
    {
        $this->actingAs($this->doctor);
        foreach(['/mitra','/mitra/jadwal','/mitra/skrining-pasien','/mitra/rekam-medis','/mitra/keuangan','/mitra/tarif','/mitra/profil'] as $uri) $this->get($uri)->assertOk();
    }
    public function test_sitter_pages(): void
    {
        $this->actingAs($this->sitter);
        foreach(['/mitra','/mitra/jadwal','/mitra/rekam-medis','/mitra/keuangan','/mitra/tarif','/mitra/profil'] as $uri) $this->get($uri)->assertOk();
    }
    public function test_admin_pages(): void
    {
        $this->actingAs($this->admin);
        foreach(['/admin','/admin/mitra','/admin/pelanggan','/admin/pemesanan','/admin/pesan','/admin/layanan','/admin/layanan/create'] as $uri) $this->get($uri)->assertOk();
    }
    public function test_online_booking_rejected_without_gateway(): void
    {
        $this->actingAs($this->owner)->postJson('/pesan',$this->payload($this->doctorProvider,'QRIS'))->assertUnprocessable()->assertJsonValidationErrors('metode_pembayaran');
        $this->assertDatabaseCount('pemesanan',0);
    }
    public function test_doctor_cash_workflow_and_gps(): void
    {
        $p=$this->booking($this->doctorProvider);
        $this->assertSame(Pemesanan::BAYAR_TUNAI,$p->status_pembayaran);
        $this->step($this->doctor,$p,'Diterima');
        $this->step($this->doctor,$p,'Dalam Perjalanan');
        $url=route('gps.posisi',$p);
        $this->actingAs($this->owner)->getJson($url)->assertOk()->assertJson(['sumber'=>'gps-belum','eta'=>null,'tiba'=>false]);
        $gps=route('mitra.pesanan.gps',$p);
        $this->actingAs($this->sitter)->postJson($gps,['lat'=>-6.91,'lng'=>107.61])->assertNotFound();
        $this->actingAs($this->doctor)->postJson($gps,['lat'=>99,'lng'=>107.61])->assertUnprocessable();
        $this->postJson($gps,['lat'=>-6.91,'lng'=>107.61])->assertOk()->assertJson(['ok'=>true]);
        $this->actingAs($this->other)->getJson($url)->assertNotFound();
        $this->actingAs($this->owner)->getJson($url)->assertOk()->assertJson(['sumber'=>'gps','lat'=>-6.91,'lng'=>107.61]);
        $p->fresh()->update(['gps_asli_pada'=>now()->subMinutes(3)]);
        $this->getJson($url)->assertOk()->assertJson(['sumber'=>'gps-lama','eta'=>null,'tiba'=>false]);
        $this->step($this->doctor,$p,'Sedang Dilayani');
        $this->finish($this->doctor,$p);
        $this->assertSame(Pemesanan::BAYAR_LUNAS,$p->fresh()->status_pembayaran);
        $this->assertDatabaseHas('rekam_medis',['id_pemesanan'=>$p->id,'tipe'=>'dokter']);
        $this->actingAs($this->owner)->get(route('pesanan.invoice',$p))->assertOk();
        $this->post(route('pesanan.ulasan',$p),['rating'=>5,'pengalaman'=>'Audit review'])->assertRedirect();
        $this->assertTrue($p->fresh()->sudah_diulas);
    }
    public function test_sitter_cash_workflow(): void
    {
        $p=$this->booking($this->sitterProvider);
        $this->step($this->sitter,$p,'Diterima');
        $this->step($this->sitter,$p,'Dalam Perjalanan');
        $this->step($this->sitter,$p,'Sedang Dilayani');
        $this->finish($this->sitter,$p);
        $this->assertDatabaseHas('rekam_medis',['id_pemesanan'=>$p->id,'tipe'=>'sitter']);
    }
    public function test_serving_booking_remains_in_tracking_list(): void
    {
        $p=$this->booking($this->doctorProvider);
        $p->update(['status'=>'Sedang Dilayani']);
        $this->actingAs($this->owner)->get('/lacak-gps')->assertOk()->assertViewHas('aktif',fn($items)=>$items->contains('id_pemesanan',$p->id));
    }
    public function test_cash_booking_is_not_paid_out_again(): void
    {
        $p=$this->booking($this->doctorProvider);
        $p->update(['status'=>'Sedang Dilayani']);
        $this->finish($this->doctor,$p);
        $this->actingAs($this->admin)->post(route('admin.pemesanan.cairkan',$p))->assertRedirect();
        $this->assertSame('Tunai Diterima Mitra',$p->fresh()->status_pencairan);
        // Legacy rows must be blocked even if their old status says ready.
        $p->fresh()->update(['status_pencairan'=>'Siap Dicairkan']);
        $this->post(route('admin.pemesanan.cairkan',$p))->assertRedirect();
        $this->post(route('admin.pemesanan.cairkan-semua'))->assertRedirect();
        $this->assertSame('Siap Dicairkan',$p->fresh()->status_pencairan);
        $this->assertNull($p->fresh()->waktu_pencairan);
        $this->assertSame(0,Pemesanan::siapDicairkanAdmin()->count());
    }
    public function test_online_paid_booking_can_be_recorded_as_disbursed_once(): void
    {
        $this->fakePaymentConfig();
        $p=$this->booking($this->doctorProvider,'QRIS');
        $p->catatPembayaran(['midtrans_order_id'=>'audit-'.$p->id]);
        $this->postJson('/midtrans/notifikasi',$this->webhook($p,'settlement'))->assertOk();
        $p->fresh()->update(['status'=>'Sedang Dilayani']);
        $this->finish($this->doctor,$p);
        $this->assertSame(1,Pemesanan::siapDicairkanAdmin()->count());
        $this->actingAs($this->admin)->post(route('admin.pemesanan.cairkan',$p))->assertRedirect();
        $this->assertSame('Sudah Dicairkan',$p->fresh()->status_pencairan);
        $this->assertSame(0,Pemesanan::siapDicairkanAdmin()->count());
        $this->assertNotNull($p->fresh()->waktu_pencairan);
    }

    public function test_webhook_signature_amount_and_idempotency(): void
    {
        $this->fakePaymentConfig();
        $p=$this->booking($this->doctorProvider,'QRIS');
        $this->assertSame(Pemesanan::BAYAR_MENUNGGU,$p->status_pembayaran);
        $p->catatPembayaran(['midtrans_order_id'=>'audit-'.$p->id]);
        $data=$this->webhook($p,'settlement');
        $this->postJson('/midtrans/notifikasi',array_replace($data,['signature_key'=>'invalid']))->assertForbidden();
        $this->assertSame(Pemesanan::BAYAR_MENUNGGU,$p->fresh()->status_pembayaran);
        $this->postJson('/midtrans/notifikasi',$this->webhook($p,'settlement',$p->total_bayar+1))->assertOk();
        $this->assertSame(Pemesanan::BAYAR_MENUNGGU,$p->fresh()->status_pembayaran);
        $this->postJson('/midtrans/notifikasi',$data)->assertOk();
        $this->assertSame(Pemesanan::BAYAR_LUNAS,$p->fresh()->status_pembayaran);
        $this->postJson('/midtrans/notifikasi',$this->webhook($p,'pending'))->assertOk();
        $this->assertSame(Pemesanan::BAYAR_LUNAS,$p->fresh()->status_pembayaran);
        $this->assertDatabaseCount('pembayaran',1);
    }
}
