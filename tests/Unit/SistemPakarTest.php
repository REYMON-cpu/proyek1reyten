<?php
namespace Tests\Unit;
use App\Support\SistemPakar as CF;
use PHPUnit\Framework\TestCase;
class SistemPakarTest extends TestCase {
 public function test_combination(): void { $this->assertEqualsWithDelta(.88, CF::kombinasi(.6,.7), .00001); }
 public function test_zero_evidence(): void { $this->assertSame(.646, CF::hitung('luka-terbuka',[])['utama']['cf']); $this->assertSame('Perawatan Awal',CF::hitung('luka-terbuka',[])['urgensi']); }
 public function test_single_evidence(): void { $r=CF::hitung('luka-terbuka',['G01'=>.8]); $this->assertEqualsWithDelta(.8952,$r['utama']['cf'],.00001); $this->assertSame('luka-terbuka',$r['utama']['id']); }
 public function test_multiple_evidence(): void { $r=CF::hitung('luka-terbuka',['G01'=>.8,'G04'=>.6]); $this->assertEqualsWithDelta(.9204,$r['utama']['cf'],.00001); $this->assertCount(3,$r['utama']['jejak']); }
 public function test_emergency(): void { $this->assertSame('Darurat Klinik',CF::hitung('luka-terbuka',['G01'=>1,'G05'=>.8])['urgensi']); }
 public function test_home_visit(): void { $this->assertSame('Perlu Home Visit Dokter',CF::hitung('jamur-ringworm',['G03'=>1])['urgensi']); }
 public function test_bounds_and_ranking(): void { foreach(array_keys(CF::KATEGORI) as $v){ $r=CF::hitung($v,array_fill_keys(array_keys(CF::GEJALA),1)); $this->assertCount(3,$r['ranking']); $this->assertSame($r['utama'],$r['ranking'][0]); $last=1; foreach($r['ranking'] as $k){$this->assertGreaterThanOrEqual(.05,$k['cf']);$this->assertLessThanOrEqual(.99,$k['cf']);$this->assertLessThanOrEqual($last,$k['cf']);$last=$k['cf'];}} }
 public function test_unknown_and_zero_symptoms_ignored(): void { $this->assertSame(CF::hitung('luka-terbuka',[]),CF::hitung('luka-terbuka',['G01'=>0,'unknown'=>1])); }
 public function test_order_independent(): void { $this->assertSame(CF::hitung('luka-terbuka',['G01'=>.8,'G04'=>.6]),CF::hitung('luka-terbuka',['G04'=>.6,'G01'=>.8])); }
 public function test_js_configuration(): void { $this->assertSame(CF::KATEGORI,CF::untukJs()['kategori']);$this->assertSame(CF::GEJALA,CF::untukJs()['gejala']);$this->assertSame([0,.4,.6,.8,1.0],CF::nilaiKeyakinan()); }
}
