<?php
namespace App\Http\Controllers;
use App\Models\{Event,PaymentOrder,Registration,Notice,AuditLog,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Crypt};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class PaymentController extends Controller {
 public function index(Request $r){
  $admin=$r->user()->isAdmin();
  $orders=PaymentOrder::with(['event','user'])->when(!$admin,fn($q)=>$q->where('user_id',$r->user()->id))->latest()->paginate(20)->withQueryString();
  $events=$admin?Event::orderByDesc('id')->paginate(12,['*'],'events_page')->withQueryString():null;
  $total=$admin?PaymentOrder::where('status','paid')->sum('amount_iqd'):null;
  return response()->view('payments.index',compact('orders','events','total','admin'))->header('Cache-Control','private, no-store');
 }
 public function price(Request $r,Event $event){
  abort_unless($r->user()->isAdmin(),403);
  $v=$r->validate(['price_iqd'=>'required|integer|min:0|max:100000000']);
  DB::transaction(function()use($event,$v){
   $locked=Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
   if((int)$locked->price_iqd===(int)$v['price_iqd'])return;
   if($locked->registrations()->exists()||PaymentOrder::where('event_id',$locked->id)->exists())
    throw ValidationException::withMessages(['price_iqd'=>'لا يمكن تعديل السعر بعد وجود تسجيلات أو طلبات دفع.']);
   $locked->price_iqd=$v['price_iqd'];$locked->save();
   AuditLog::record('event.price_updated',$locked);
  });
  return back()->with('success','تم حفظ سعر الفعالية.');
 }
 public function requestPayment(Request $r,Event $event){
  abort_unless($r->user()->isParticipant(),403);
  DB::transaction(function()use($r,$event){
   $locked=Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
   if(!$locked->isBookable()||$locked->seatsLeft()<=0||(int)$locked->price_iqd<=0)
    throw ValidationException::withMessages(['event'=>'هذه الفعالية غير متاحة لطلب الدفع.']);
   if($locked->registrations()->where('user_id',$r->user()->id)->where('status','confirmed')->exists())
    throw ValidationException::withMessages(['event'=>'أنت مسجل بالفعل.']);
   PaymentOrder::firstOrCreate(['user_id'=>$r->user()->id,'event_id'=>$locked->id],['amount_iqd'=>$locked->price_iqd,'status'=>'pending']);
  });
  return redirect()->route('payments.index')->with('success','تم تسجيل طلب الدفع. لا ترسل مبلغاً قبل التنسيق مع الإدارة؛ الطلب لا يحجز مقعداً.');
 }
 public function confirm(Request $r,PaymentOrder $order){
  abort_unless($r->user()->isAdmin(),403);
  $v=$r->validate(['receipt_reference'=>'required|string|max:120','received_amount_iqd'=>'required|integer|min:1|max:100000000','verified'=>'accepted']);
  DB::transaction(function()use($r,$order,$v){
   $event=Event::whereKey($order->event_id)->lockForUpdate()->firstOrFail();
   $order=PaymentOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
   if($order->status!=='pending')throw ValidationException::withMessages(['payment'=>'الطلب ليس بانتظار الدفع.']);
   if((int)$v['received_amount_iqd']!==$order->amount_iqd||(int)$event->price_iqd!==$order->amount_iqd)
    throw ValidationException::withMessages(['received_amount_iqd'=>'المبلغ لا يطابق المبلغ المطلوب.']);
   if(PaymentOrder::where('receipt_reference',$v['receipt_reference'])->exists())throw ValidationException::withMessages(['receipt_reference'=>'مرجع الإيصال مستخدم سابقاً.']);
   $user=User::findOrFail($order->user_id);
   if(!$user->is_active||!$user->isParticipant()||!$event->isBookable()||$event->seatsLeft()<=0)
    throw ValidationException::withMessages(['payment'=>'لا يمكن تأكيد المقعد. نسّق استرداد المبلغ خارج المنصة إن تم تحصيله.']);
   $old=Registration::where('user_id',$order->user_id)->where('event_id',$event->id)->lockForUpdate()->first();
   if($old?->status==='confirmed')throw ValidationException::withMessages(['payment'=>'يوجد تسجيل مؤكد بالفعل.']);
   $token=Str::random(48);
   $attrs=['status'=>'confirmed','ticket_hash'=>hash('sha256',$token),'ticket_secret_encrypted'=>Crypt::encryptString($token),'cancelled_at'=>null];
   if($old){$old->update($attrs);$reg=$old;}else{$reg=Registration::create($attrs+['user_id'=>$order->user_id,'event_id'=>$event->id]);}
   $order->update(['status'=>'paid','registration_id'=>$reg->id,'receipt_reference'=>$v['receipt_reference'],'verified_by'=>$r->user()->id,'verified_at'=>now()]);
   Notice::create(['user_id'=>$order->user_id,'title'=>'تأكيد دفع وحجز','body'=>'تم تأكيد الدفع اليدوي وحجز مقعد في: '.$event->title]);
   AuditLog::record('payment.manually_verified',$order);
  },3);
  return back()->with('success','تم توثيق الدفع وتأكيد التسجيل.');
 }
 public function reject(Request $r,PaymentOrder $order){
  abort_unless($r->user()->isAdmin(),403);
  DB::transaction(function()use($order){
   $order=PaymentOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
   if($order->status!=='pending')throw ValidationException::withMessages(['payment'=>'لا يمكن رفض طلب تمت معالجته.']);
   $order->update(['status'=>'rejected']);
   Notice::create(['user_id'=>$order->user_id,'title'=>'تحديث طلب الدفع','body'=>'تم رفض طلب الدفع #'.$order->id.'. تواصل مع الدعم عند الحاجة.']);
   AuditLog::record('payment.rejected',$order);
  });
  return back()->with('success','تم رفض الطلب.');
 }
}
