<?php
namespace App\Services;
use App\Models\Registration;use App\Models\Certificate;use App\Models\AuditLog;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Response;
use Mpdf\Mpdf;
class CertificateService {
 public function issue(Registration $registration):Certificate {
  abort_unless($registration->eligible(),403);
  if($old=$registration->certificate)return $old;
  try{$c=Certificate::create(['registration_id'=>$registration->id,'number'=>'EV-'.now()->format('Y').'-'.strtoupper(Str::random(9)),
   'verification_code'=>Str::random(48),'issued_at'=>now()]);AuditLog::record('certificate.issued',$c);return $c;}
  catch(\Illuminate\Database\UniqueConstraintViolationException $e){return $registration->certificate()->firstOrFail();}
 }
 public function download(Certificate $certificate){
  $certificate->loadMissing('registration.user','registration.event');$u=$certificate->registration->user;$e=$certificate->registration->event;
  $safe=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
  $verify=$safe(route('certificates.verify',$certificate->verification_code));
  $html='<html dir="rtl"><head><meta charset="UTF-8"><style>body{font-family:dejavusans;text-align:center;color:#153c41}h1{font-size:38px;margin-top:70px}p{font-size:18px;line-height:2}.name{font-size:31px;color:#b27b49}.paper{border:9px solid #e2eae7;padding:55px;margin:18px}.small{font-size:11px;color:#667c7e;direction:ltr}</style></head><body><div class="paper"><h1>شهادة مشاركة</h1><p>تُمنح هذه الشهادة إلى</p><div class="name">'.$safe($u->name).'</div><p>لمشاركته/ها في <b>'.$safe($e->title).'</b><br>وذلك بتاريخ '.$safe($e->ends_at->format('Y-m-d')).'</p><p>Evently · إدارة الفعاليات والورش</p><p class="small">Certificate: '.$safe($certificate->number).'<br>Verify: '.$verify.'</p></div></body></html>';
  $pdf=new Mpdf(['mode'=>'utf-8','format'=>'A4-L','default_font'=>'dejavusans','tempDir'=>storage_path('framework/cache')]);
  $pdf->WriteHTML($html);
  return Response::make($pdf->Output('',\Mpdf\Output\Destination::STRING_RETURN),200,[
    'Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="'.$certificate->number.'.pdf"',
    'Cache-Control'=>'private, no-store']);
 }
}
