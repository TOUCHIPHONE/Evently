<?php
namespace Tests\Feature;
use App\Services\EncryptedBackupWriter;
use Tests\TestCase;
class BackupPwaTest extends TestCase {
 use \Illuminate\Foundation\Testing\RefreshDatabase;
 public function test_disabled_backup_command_fails_safely():void {
  config(['evently_backup.enabled'=>false]);
  $this->artisan('evently:backup-db')->assertExitCode(1);
 }
 public function test_backup_ciphertext_round_trip_and_final_tag():void {
  if(!extension_loaded('sodium'))$this->markTestSkipped('Sodium is required for backup encryption');
  $key=random_bytes(32);$stream=fopen('php://memory','w+b');
  $writer=new EncryptedBackupWriter($stream,$key);
  $sql=str_repeat('INSERT INTO sample VALUES (123);'."\n",5000);
  $writer->append($sql);$writer->finish();rewind($stream);
  $this->assertSame('EVBK1',fread($stream,5));
  $header=fread($stream,SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
  $state=sodium_crypto_secretstream_xchacha20poly1305_init_pull($header,$key);
  $plain='';$final=false;
  while(!feof($stream)){
   $length=fread($stream,4);if($length==='')break;
   $cipher=fread($stream,unpack('N',$length)[1]);
   $result=sodium_crypto_secretstream_xchacha20poly1305_pull($state,$cipher);
   $this->assertIsArray($result);[$message,$tag]=$result;
   $this->assertFalse($final);$plain.=$message;
   $final=$tag===SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
  }
  fclose($stream);$this->assertTrue($final);$this->assertSame($sql,$plain);
 }
 public function test_pwa_manifest_points_to_static_offline_assets():void {
  $manifest=json_decode(file_get_contents(public_path('manifest.webmanifest')),true,512,JSON_THROW_ON_ERROR);
  $this->assertSame('standalone',$manifest['display']);
  foreach($manifest['icons'] as $icon)$this->assertFileExists(public_path($icon['src']));
  $this->assertFileExists(public_path('offline.html'));
  $this->assertFileExists(public_path('service-worker.js'));
  $this->get('/')->assertOk()->assertSee('manifest.webmanifest');
 }
}
