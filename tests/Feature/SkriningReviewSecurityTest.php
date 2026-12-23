<?php
namespace Tests\Feature;
use App\Models\{User,Hewan,PenyediaJasa,SkriningLuka};
use Illuminate\Support\Facades\{Artisan,DB,Hash,Http,Storage};
use Tests\TestCase;
class SkriningReviewSecurityTest extends TestCase {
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
 private function provider(User $u): PenyediaJasa {return PenyediaJasa::create(['id_user'=>$u->id,'nama'=>$u->nama,'jenis'=>'dokter','status'=>PenyediaJasa::STATUS_DISETUJUI]);}
 private function reviewUrl(): string {return route('mitra.skrining-pasien.review',$this->s);}
 private function detailUrl(): string {return route('skrining.detail',$this->s);}
 private function photoUrl(): string {return route('skrining.foto',$this->s);}
 public function test_model_persistence_relations_and_casts(): void {$s=$this->s->fresh();$this->assertSame($this->owner->id,$s->pemilik->id);$this->assertSame('Test Cat',$s->hewan->nama_hewan);$this->assertSame($this->provider->id,$s->penyediaJasa->id);$this->assertSame(['G01'=>.8],$s->jawaban);$this->assertSame('0.50070',$s->ai_confidence);$this->assertTrue($s->ai_wound_detected);$this->assertSame(1,$s->ai_detection_count);$this->assertSame(['width'=>512,'height'=>512],$s->ai_image);$this->assertIsArray($s->ai_detections);$this->assertNotNull($s->dibagikan_at);$this->assertInstanceOf(\DateTimeInterface::class,$s->ai_analyzed_at);$this->assertSame('Luka Terbuka / Sayatan',$s->label_hasil);$this->assertSame('text-red-700',$s->warnaUrgensi());}
 public function test_owner_detail(): void {$this->actingAs($this->owner)->get($this->detailUrl())->assertOk();}
 public function test_shared_doctor_detail(): void {$this->actingAs($this->doctor)->get($this->detailUrl())->assertOk();}
 public function test_other_owner_denied(): void {$this->actingAs($this->other)->get($this->detailUrl())->assertNotFound();$this->get($this->photoUrl())->assertNotFound();}
 public function test_other_doctor_denied(): void {$this->actingAs($this->otherDoctor)->get($this->detailUrl())->assertNotFound();$this->get($this->photoUrl())->assertNotFound();$this->post($this->reviewUrl(),['catatan'=>'Unauthorized'])->assertNotFound();$this->assertDatabaseCount('skrining_review',0);}
 public function test_guest_denied(): void {$this->get($this->detailUrl())->assertRedirect(route('login'));$this->get($this->photoUrl())->assertRedirect(route('login'));}
 public function test_unshared_doctor_denied(): void {$this->s->update(['dibagikan_at'=>null]);$this->actingAs($this->doctor)->get($this->detailUrl())->assertNotFound();$this->get($this->photoUrl())->assertNotFound();$this->post($this->reviewUrl(),['catatan'=>'Unauthorized'])->assertNotFound();}
 public function test_shared_photo(): void {$this->actingAs($this->doctor)->get($this->photoUrl())->assertOk()->assertHeader('X-Content-Type-Options','nosniff');}
 public function test_review_upsert_preserves_screening(): void {$before=$this->s->fresh()->getAttributes();$this->actingAs($this->doctor)->post($this->reviewUrl(),['catatan'=>'First test note'])->assertRedirect();$this->assertDatabaseHas('skrining_review',['id_skrining'=>$this->s->id,'id_penyedia'=>$this->provider->id,'catatan'=>'First test note']);$this->post($this->reviewUrl(),['catatan'=>'Updated test note','cf_persen'=>1,'ai_confidence'=>.99])->assertRedirect();$this->assertDatabaseCount('skrining_review',1);$this->assertDatabaseHas('skrining_review',['id_skrining'=>$this->s->id,'catatan'=>'Updated test note']);$this->assertSame($before,$this->s->fresh()->getAttributes());$this->actingAs($this->owner)->get($this->detailUrl())->assertOk()->assertSee('Updated test note');}
 public function test_review_validation(): void {$this->actingAs($this->doctor)->postJson($this->reviewUrl(),['catatan'=>''])->assertUnprocessable()->assertJsonValidationErrors('catatan');$this->postJson($this->reviewUrl(),['catatan'=>str_repeat('x',3001)])->assertUnprocessable()->assertJsonValidationErrors('catatan');$this->assertDatabaseCount('skrining_review',0);}
 public function test_delete_cleans_review_and_photo(): void {$this->actingAs($this->doctor)->post($this->reviewUrl(),['catatan'=>'Test note'])->assertRedirect();$this->assertDatabaseCount('skrining_review',1);$this->actingAs($this->owner)->delete(route('skrining.hapus',$this->s))->assertRedirect();$this->assertDatabaseMissing('skrining_luka',['id_skrining'=>$this->s->id]);$this->assertDatabaseCount('skrining_review',0);Storage::disk('local')->assertMissing('foto-luka/test.png');}
}
