<?php
namespace Tests\Feature;
use App\Models\{User,Hewan,PenyediaJasa,SkriningLuka};
use Illuminate\Support\Facades\{Artisan,DB,Hash,Http,Storage};
use Tests\TestCase;
class SkriningWorkflowTest extends TestCase {
 private User $owner,$other,$doctor,$otherDoctor;
 private PenyediaJasa $provider;
 private SkriningLuka $s;
 protected function setUp(): void {
  parent::setUp();
  $this->assertSame('testing',app()->environment());
  $this->assertSame('sqlite',config('database.default'));
  $this->assertSame(':memory:',config('database.connections.sqlite.database'));
  $db=DB::connection();
  $this->assertSame('sqlite',$db->getDriverName());
  $this->assertSame(':memory:',$db->getDatabaseName());
  $this->assertSame('sqlite',$db->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME));
  $main=collect($db->select('PRAGMA database_list'))->firstWhere('name','main');
  $this->assertNotNull($main);$this->assertSame('',$main->file);
  $this->assertSame(0,Artisan::call('migrate',['--database'=>'sqlite','--force'=>true]),Artisan::output());
  Storage::fake('local');Storage::fake('public');Http::preventStrayRequests();$this->withoutVite();
  $this->owner=$this->account('owner','pemilik');$this->other=$this->account('other','pemilik');
  $this->doctor=$this->account('doctor','dokter');$this->otherDoctor=$this->account('otherdoctor','dokter');
  $this->provider=$this->provider($this->doctor);$this->provider($this->otherDoctor);
  $pet=Hewan::create(['id_user'=>$this->owner->id,'nama_hewan'=>'Test Cat','jenis'=>'kucing','umur'=>'2']);
  Storage::disk('local')->put('foto-luka/test.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR1sAAAAASUVORK5CYII='));
  $this->s=SkriningLuka::create(['id_user'=>$this->owner->id,'id_hewan'=>$pet->id,'nama_hewan'=>'Test Cat','jenis_hewan'=>'Kucing','lokasi_idx'=>0,'pola_visual'=>'luka-terbuka','jawaban'=>['G01'=>.8],'hasil_kategori'=>'luka-terbuka','cf_persen'=>90,'urgensi'=>'Darurat Klinik','ranking'=>[],'foto'=>'foto-luka/test.png','foto_nama'=>'test.png','id_penyedia'=>$this->provider->id,'dibagikan_at'=>now(),'ai_status'=>'success','ai_wound_detected'=>true,'ai_confidence'=>.5007,'ai_detection_count'=>1,'ai_detections'=>[['class_name'=>'wound','confidence'=>.5007]],'ai_image'=>['width'=>512,'height'=>512],'ai_model_version'=>'test-model','ai_analyzed_at'=>now()]);
 }
 private function account(string $name,string $role): User {return User::create(['nama'=>$name,'email'=>$name.'@example.test','password'=>Hash::make('test-only'),'peran'=>$role]);}
 private function provider(User $u): PenyediaJasa {return PenyediaJasa::create(['id_user'=>$u->id,'nama'=>$u->nama,'jenis'=>'dokter','status'=>PenyediaJasa::STATUS_DISETUJUI,'tampil'=>true,'tarif'=>150000,'status_ketersediaan'=>'Tersedia']);}

 private function forward(string $action, ?int $provider=null): array {
  return ['aksi'=>$action,'skrining_tersimpan_id'=>$this->s->id,'penyedia_jasa_id'=>$provider ?? $this->provider->id];
 }
 private function newScreening(string $action, array $answers=[]): array {
  return ['aksi'=>$action,'anabul'=>'manual-kucing','lokasi'=>0,'pola_visual'=>'luka-terbuka','jawaban'=>$answers,'penyedia_jasa_id'=>$this->provider->id];
 }
 public function test_saved_chat_reuses_screening(): void {
  $this->s->update(['dibagikan_at'=>null,'id_penyedia'=>null]);
  $this->actingAs($this->owner)->post(route('skrining.simpan'),$this->forward('chat_tersimpan'))->assertRedirect(route('skrining',['muat'=>$this->s->id]));
  $this->assertDatabaseCount('skrining_luka',1);
  $this->assertNotNull($this->s->fresh()->dibagikan_at);
  $this->assertDatabaseHas('chat_pesan',['id_pemilik'=>$this->owner->id,'id_penyedia'=>$this->provider->id,'pengirim'=>'pemilik']);
  $this->assertSame('0.50070',$this->s->fresh()->ai_confidence);
 }
 public function test_cannot_forward_other_owners_screening(): void {
  $this->actingAs($this->other)->post(route('skrining.simpan'),$this->forward('chat_tersimpan'))->assertNotFound();
  $this->assertDatabaseCount('chat_pesan',0);
 }
 public function test_cannot_replace_existing_recipient(): void {
  $id=$this->otherDoctor->penyediaJasa->id;
  $this->actingAs($this->owner)->post(route('skrining.simpan'),$this->forward('chat_tersimpan',$id))->assertSessionHasErrors('aksi');
  $this->assertSame($this->provider->id,$this->s->fresh()->id_penyedia);
  $this->assertDatabaseCount('chat_pesan',0);
 }
 public function test_saved_emergency_cannot_start_booking(): void {
  $this->actingAs($this->owner)->post(route('skrining.simpan'),$this->forward('pesan_tersimpan'))->assertSessionHasErrors('aksi');
  $this->assertDatabaseCount('pemesanan',0);
 }
 public function test_saved_nonemergency_can_start_booking(): void {
  $this->s->update(['urgensi'=>'Perlu Home Visit Dokter']);
  $this->actingAs($this->owner)->post(route('skrining.simpan'),$this->forward('pesan_tersimpan'))->assertRedirect(route('pesan.create',['mitra'=>$this->provider->id,'lokasi'=>0,'hewan'=>$this->s->id_hewan,'skrining'=>$this->s->id]));
  $this->assertDatabaseCount('skrining_luka',1);
 }
 public function test_new_chat_creates_screening_and_message(): void {
  $this->actingAs($this->owner)->post(route('skrining.simpan'),$this->newScreening('chat',['G01'=>.8]))->assertRedirect(route('skrining'));
  $this->assertDatabaseCount('skrining_luka',2);
  $this->assertDatabaseCount('chat_pesan',1);
  $this->assertNotNull(SkriningLuka::latest('id_skrining')->first()->dibagikan_at);
 }
 public function test_new_emergency_cannot_start_booking(): void {
  $this->actingAs($this->owner)->post(route('skrining.simpan'),$this->newScreening('pesan',['G01'=>1,'G05'=>.8]))->assertSessionHasErrors('aksi');
  $this->assertDatabaseCount('skrining_luka',1);
 }
 public function test_unavailable_doctor_cannot_be_booked(): void {
  $this->provider->update(['status_ketersediaan'=>'Tidak Tersedia']);
  $this->actingAs($this->owner)->post(route('skrining.simpan'),$this->newScreening('pesan'))->assertSessionHasErrors('penyedia_jasa_id');
  $this->assertDatabaseCount('skrining_luka',1);
 }
 public function test_doctor_dashboard_only_lists_shared_records(): void {
  $this->actingAs($this->doctor)->get(route('mitra.skrining-pasien'))->assertOk()->assertViewHas('daftar',fn($list)=>$list->pluck('id_skrining')->contains($this->s->id));
  $this->actingAs($this->otherDoctor)->get(route('mitra.skrining-pasien'))->assertOk()->assertViewHas('daftar',fn($list)=>$list->isEmpty());
 }
 public function test_summary_and_urgency_labels(): void {
  $summary=$this->s->ringkasan('Sarijadi');
  $this->assertStringContainsString('Lokasi: Sarijadi',$summary);
  $this->assertStringContainsString('G01 (80%)',$summary);
  $this->assertStringContainsString(route('skrining.foto',$this->s),$summary);
  $this->s->urgensi='Perlu Home Visit Dokter';
  $this->assertSame('text-amber-700',$this->s->warnaUrgensi());
  $this->s->urgensi='Perawatan Awal';
  $this->assertSame('text-emerald-700',$this->s->warnaUrgensi());
 }
 public function test_booking_endpoint_rejects_emergency_attachment(): void {
  $service=\App\Models\Layanan::create(['nama_layanan'=>'Test Visit','kategori'=>'Dokter Hewan','durasi_menit'=>30,'harga'=>150000,'tampil'=>true]);
  $this->actingAs($this->owner)->postJson(route('pesan.store'),['lokasi'=>0,'penyedia_jasa_id'=>$this->provider->id,'layanan_id'=>$service->id,'hewan_mode'=>'pilih','hewan_id'=>$this->s->id_hewan,'tanggal'=>today()->addDay()->toDateString(),'jam'=>'09:00 WIB','alamat'=>'Alamat sintetis','skrining_luka_id'=>$this->s->id,'metode_pembayaran'=>'Tunai (Cash)'])->assertUnprocessable()->assertJsonValidationErrors('skrining_luka_id');
  $this->assertDatabaseCount('pemesanan',0);
 }
}
