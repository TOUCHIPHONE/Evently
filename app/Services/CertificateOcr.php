<?php
namespace App\Services;
use Symfony\Component\Process\Process;
use RuntimeException;
class CertificateOcr {
 public function enabled():bool{return (bool)config('evently_ocr.enabled');}
 public function read(string $image):array {
  if(!$this->enabled())throw new RuntimeException('OCR disabled');
  if(strlen($image)>4*1024*1024)throw new RuntimeException('Image too large');
  // Fixed arguments, local executable, no shell, no external service.
  $process=new Process([(string)config('evently_ocr.binary'),'stdin','stdout','-l','eng','--psm','11'],null,['OMP_THREAD_LIMIT'=>'1'],$image,15);
  try{$process->run();}catch(\Throwable $e){throw new RuntimeException('OCR unavailable');}
  if(!$process->isSuccessful())throw new RuntimeException('OCR unavailable');
  return $this->extractNumbers($process->getOutput());
 }
 public function extractNumbers(string $text):array {
  preg_match_all('/(?<![A-Z0-9])EV\s*[-–]\s*(\d{4})\s*[-–]\s*([A-Z0-9]{9})(?![A-Z0-9])/iu',substr($text,0,65536),$matches,PREG_SET_ORDER);
  return array_slice(array_values(array_unique(array_map(fn($m)=>'EV-'.$m[1].'-'.strtoupper($m[2]),$matches))),0,10);
 }
}
