<?php
namespace App\Http\Controllers;
use App\Models\Event;use App\Models\Registration;use App\Models\Notice;use App\Models\AuditLog;use App\Models\Waitlist;
use Illuminate\Http\Request;use Illuminate\Support\Facades\DB;use Illuminate\Support\Facades\Crypt;use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class RegistrationController extends Controller {
 public function index(Request $r){
  $filter=in_array($r->query('filter'),['upcoming','finished','cancelled'],true)?$r->query('filter'):'all';
  $query=$r->user()->registrations()->with(['event.category','event.sessions','attendance','certificate']);
  if($filter==='cancelled')$query->where('status','cancelled');
  elseif($filter==='upcoming')$query->where('status','confirmed')->whereHas('event',fn($q)=>$q->where('ends_at','>=',now())->where('status','!=','cancelled'));
  elseif($filter==='finished')$query->where('status','confirmed')->whereHas('event',fn($q)=>$q->where('ends_at','<',now()));
  return view('account.registrations',['registrations'=>$query->latest()->paginate(12)->withQueryString(),'filter'=>$filter]);
 }
 public function store(Request $r,Event $event){
  abort_unless($r->user()->isParticipant(),403);
  DB::transaction(function() use ($r,$event){
   $locked=Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
   if((int)$locked->price_iqd>0)throw ValidationException::withMessages(['event'=>'هذه الفعالية مدفوعة. استخدم طلب الدفع.']);
   if(!$locked->isBookable())throw ValidationException::withMessages(['event'=>'الحجز مغلق لهذه الفعالية.']);
   $old=Registration::where('user_id',$r->user()->id)->where('event_id',$locked->id)->first();
   if($old?->status==='confirmed')throw ValidationException::withMessages(['event'=>'أنت مسجل بالفعل في هذه الفعالية.']);
   if($locked->seatsLeft()<=0)throw ValidationException::withMessages(['event'=>'اكتملت المقاعد المتاحة.']);
   $token=Str::random(48);
   $attrs=['status'=>'confirmed','ticket_hash'=>hash('sha256',$token),'ticket_secret_encrypted'=>Crypt::encryptString($token),'cancelled_at'=>null];
   if($old){$old->update($attrs);$reg=$old;} else {$reg=Registration::create($attrs+['user_id'=>$r->user()->id,'event_id'=>$locked->id]);}
   Notice::create(['user_id'=>$r->user()->id,'title'=>'تأكيد التسجيل','body'=>'تم تأكيد حجزك في: '.$locked->title]);
   AuditLog::record('registration.confirmed',$reg);
  },3);
  return redirect()->route('my.registrations')->with('success','تم حجز مقعدك بنجاح. ستجد التذكرة في تسجيلاتي.');
 }
 public function cancel(Request $r,Registration $registration){
  abort_unless($registration->user_id===$r->user()->id,403);
  DB::transaction(function()use($registration){
   $event=Event::whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
   $fresh=Registration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
   if(\App\Models\PaymentOrder::where('registration_id',$fresh->id)->where('status','paid')->exists())throw ValidationException::withMessages(['registration'=>'لإلغاء تسجيل مدفوع، يرجى التواصل مع الدعم الفني.']);
   if($fresh->status!=='confirmed')throw ValidationException::withMessages(['registration'=>'هذا التسجيل ملغى مسبقاً.']);
   if(!$event->cancellation_ends_at || now()->gt($event->cancellation_ends_at) || $fresh->attendance()->exists())
    throw ValidationException::withMessages(['registration'=>'انتهت فترة الإلغاء أو تم تسجيل الحضور.']);
   $fresh->update(['status'=>'cancelled','cancelled_at'=>now()]);
   $next=Waitlist::where('event_id',$event->id)->where('status','waiting')->orderBy('created_at')->first();
   if($next){$next->update(['status'=>'notified','notified_at'=>now()]);Notice::create(['user_id'=>$next->user_id,'title'=>'مقعد متاح الآن','body'=>'توفر مقعد في فعالية: '.$event->title.'، سجّل الآن قبل اكتمال المقاعد.']);}
   AuditLog::record('registration.cancelled',$fresh);
  });
  return back()->with('success','تم إلغاء التسجيل وتحرير المقعد.');
 }
}
