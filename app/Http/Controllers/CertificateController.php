<?php
namespace App\Http\Controllers;
use App\Models\Registration;use App\Models\Certificate;
use App\Services\CertificateService;
use Illuminate\Support\Facades\Mail;
class CertificateController extends Controller {
 public function download(Registration $registration,CertificateService $service){
  abort_unless($registration->user_id===auth()->id()||auth()->user()->isAdmin(),403);
  abort_unless($registration->eligible(),403,'لم تتحقق شروط استحقاق الشهادة.');
  $certificate=$service->issue($registration);
  abort_if($certificate->revoked_at,403);
  return $service->download($certificate);
 }
 public function email(Registration $registration,CertificateService $service){
  abort_unless($registration->user_id===auth()->id()||auth()->user()->isAdmin(),403);
  abort_unless($registration->eligible(),403,'لم تتحقق شروط استحقاق الشهادة.');
  $certificate=$service->issue($registration);
  abort_if($certificate->revoked_at,403,'هذه الشهادة ملغاة.');
  $registration->loadMissing('user','event');
  $recipient=$registration->user->email;
  $subject='شهادتك من Evently: '.$registration->event->title;
  $body="مرحباً ".$registration->user->name."\n\n"
      ."شهادتك الإلكترونية أصبحت متاحة عن فعالية: ".$registration->event->title."\n"
      ."رقم الشهادة: ".$certificate->number."\n"
      ."يمكنك تنزيل الشهادة بعد تسجيل الدخول إلى: ".route('account.certificates')."\n"
      ."رابط التحقق العام: ".route('certificates.verify',$certificate->verification_code)."\n\n"
      ."مع تحيات فريق Evently.";
  try {
   Mail::raw($body, function($message) use($recipient,$subject){
    $message->to($recipient)->subject($subject);
   });
  } catch(\Throwable $exception) {
   report($exception);
   return back()->withErrors(['email'=>'تعذّر إرسال البريد. تحقق من إعدادات SMTP في ملف .env أو استخدم تنزيل PDF.']);
  }
  $testMailer=in_array(config('mail.default'),['log','array'],true);
  return back()->with($testMailer?'info':'success',$testMailer
   ? 'تمت معالجة الرسالة في وضع الاختبار (log/array)، ولم تُرسل إلى صندوق بريد حقيقي.'
   : 'تم تسليم الرسالة إلى خادم البريد للإرسال. تحقق من صندوق الوارد.');
 }
 public function verify(string $code){
  $certificate=Certificate::where('verification_code',$code)->with(['registration.user','registration.event'])->first();
  return view('public.verify',['certificate'=>$certificate]);
 }
}
