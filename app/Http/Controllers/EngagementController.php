<?php
namespace App\Http\Controllers;
use App\Models\{Event,Favorite,Waitlist,EventRating,EventReminder,Notice};
use Illuminate\Http\Request;

class EngagementController extends Controller {
 public function toggleFavorite(Request $r, Event $event){
  abort_unless($r->user()->isParticipant(),403); $favorite=Favorite::where(['user_id'=>$r->user()->id,'event_id'=>$event->id])->first();
  if($favorite){$favorite->delete();$message='أزيلت الفعالية من المفضلة.';} else {Favorite::create(['user_id'=>$r->user()->id,'event_id'=>$event->id]);$message='أضيفت الفعالية إلى المفضلة.';}
  return back()->with('success',$message);
 }
 public function joinWaitlist(Request $r, Event $event){
  abort_unless($r->user()->isParticipant(),403); if($event->seatsLeft()>0)return redirect()->route('events.show',$event)->with('success','المقاعد متاحة الآن، يمكنك الحجز مباشرة.');
  Waitlist::firstOrCreate(['user_id'=>$r->user()->id,'event_id'=>$event->id],['status'=>'waiting']); return back()->with('success','تمت إضافتك إلى قائمة الانتظار، سنرسل لك إشعاراً عند توفر مقعد.');
 }
 public function rate(Request $r, Event $event){
  abort_unless($r->user()->isParticipant(),403); $r->validate(['rating'=>'required|integer|min:1|max:5','trainer_rating'=>'nullable|integer|min:1|max:5','content_rating'=>'nullable|integer|min:1|max:5','organization_rating'=>'nullable|integer|min:1|max:5','comment'=>'nullable|string|max:1000']);
  $registered=$r->user()->registrations()->where('event_id',$event->id)->where('status','confirmed')->whereHas('attendance')->exists(); abort_unless($registered,403);
  EventRating::updateOrCreate(['user_id'=>$r->user()->id,'event_id'=>$event->id],$r->only('rating','comment','trainer_rating','content_rating','organization_rating')); return back()->with('success','شكراً لتقييمك للتجربة.');
 }
 public function reminder(Request $r, Event $event){
  abort_unless($r->user()->isParticipant(),403); abort_unless($r->user()->registrations()->where('event_id',$event->id)->where('status','confirmed')->exists(),403);
  EventReminder::updateOrCreate(['user_id'=>$r->user()->id,'event_id'=>$event->id],['send_at'=>$event->starts_at->copy()->subDay()]); return back()->with('success','تم تفعيل تذكير قبل موعد الفعالية.');
 }
 public function calendar(Request $r){
  $data=$r->validate(['month'=>'nullable|date_format:Y-m']);
  $month=isset($data['month'])
    ? \Carbon\Carbon::createFromFormat('!Y-m', $data['month'])->startOfMonth()
    : now()->startOfMonth();
  $events=Event::visible()->where('ends_at','>=',now())->orderBy('starts_at')->get();
  $monthEvents=Event::visible()->where('starts_at','>=',$month->copy()->startOfMonth())
   ->where('starts_at','<',$month->copy()->addMonth())->orderBy('starts_at')->get();
  return view('public.calendar',compact('events','monthEvents','month'));
 }
}
