<?php
namespace App\Services;
use RuntimeException;
class EncryptedBackupWriter {
 private $state;
 private bool $finished=false;
 public function __construct(private $stream,string $key){
  if(!function_exists('sodium_crypto_secretstream_xchacha20poly1305_init_push')||strlen($key)!==32)throw new RuntimeException('Backup encryption unavailable');
  [$this->state,$header]=sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
  $this->write("EVBK1".$header);
 }
 private function write(string $data):void {
  while($data!==''){
   $n=fwrite($this->stream,$data);
   if($n===false||$n===0)throw new RuntimeException('Backup write failed');
   $data=substr($data,$n);
  }
 }
 public function append(string $data):void {
  if($this->finished)throw new RuntimeException('Backup already finished');
  foreach(str_split($data,65536) as $chunk){
   $cipher=sodium_crypto_secretstream_xchacha20poly1305_push($this->state,$chunk);
   $this->write(pack('N',strlen($cipher)).$cipher);
  }
 }
 public function finish():void {
  if($this->finished)throw new RuntimeException('Backup already finished');
  $cipher=sodium_crypto_secretstream_xchacha20poly1305_push($this->state,'','',SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
  $this->write(pack('N',strlen($cipher)).$cipher);
  if(!fflush($this->stream))throw new RuntimeException('Backup flush failed');
  $this->finished=true;
 }
}
