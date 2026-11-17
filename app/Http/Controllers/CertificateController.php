<?php
namespace App\Http\Controllers;
use App\Models\Registration;use App\Models\Certificate;
use App\Services\CertificateService;
class CertificateController extends Controller {
 public function download(Registration $registration,CertificateService $service){
  abort_unless($registration->user_id===auth()->id()||auth()->user()->isAdmin(),403);
  abort_unless($registration->eligible(),403,'لم تتحقق شروط استحقاق الشهادة.');
  $certificate=$service->issue($registration);
  abort_if($certificate->revoked_at,403);
  return $service->download($certificate);
 }
 public function verify(string $code){
  $certificate=Certificate::where('verification_code',$code)->with(['registration.user','registration.event'])->first();
  return view('public.verify',['certificate'=>$certificate]);
 }
}
