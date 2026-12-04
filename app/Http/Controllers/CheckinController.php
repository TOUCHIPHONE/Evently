<?php
namespace App\Http\Controllers;

use App\Models\Registration;
use App\Models\Event;
use App\Models\EventSession;
use App\Models\Attendance;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckinController extends Controller {
 private function findToken(string $token): ?Registration {
  if(!preg_match('/^[A-Za-z0-9]{48}$/',$token))return null;
  return Registration::where('ticket_hash',hash('sha256',$token))->with(['event','user'])->first();
 }

 public function form(Request $r){
  $token=(string)$r->query('token','');
  $reg=$token?$this->findToken($token):null;
  if($reg)abort_unless($reg->event->accessibleBy($r->user()),403);
  $data=$r->validate(['event_id'=>'nullable|integer|min:1','session_id'=>'nullable|integer|min:1','search'=>'nullable|string|max:120']);
  $events=Event::query()->when(!$r->user()->isAdmin(),fn($q)=>$q->whereHas('organizers',fn($q)=>$q->where('users.id',$r->user()->id)))
   ->whereIn('status',['published','completed'])->orderByDesc('starts_at')->get();
  $selectedEvent=null;$selectedSession=null;$manualSessions=collect();$participants=null;
  $search=trim($data['search']??'');
  if(!empty($data['event_id'])){
   $selectedEvent=Event::findOrFail($data['event_id']);
   abort_unless($selectedEvent->accessibleBy($r->user()),403);
   abort_unless(in_array($selectedEvent->status,['published','completed'],true),404);
   $manualSessions=$selectedEvent->sessions()->get();
   $selectedSession=!empty($data['session_id'])?$manualSessions->firstWhere('id',(int)$data['session_id']):($manualSessions->first(fn($s)=>now()->betweenIncluded($s->starts_at->copy()->subHour(),$s->ends_at->copy()->addHours(3)))??$manualSessions->first());
   if(!empty($data['session_id'])&&!$selectedSession)abort(404);
   if($selectedSession){
    $participants=$selectedEvent->registrations()->where('status','confirmed')->with(['user','attendance'=>fn($q)=>$q->where('event_session_id',$selectedSession->id)])
     ->when($search!=='',fn($q)=>$q->whereHas('user',fn($u)=>$u->where(fn($u)=>$u->where('name','like','%'.$search.'%')->orWhere('email','like','%'.$search.'%'))))
     ->orderBy('id')->paginate(20)->withQueryString();
   }
  }
  return view('checkin.form',['token'=>$token,'registration'=>$reg,'sessions'=>$reg?->event->sessions()->get()??collect(),
   'events'=>$events,'selectedEvent'=>$selectedEvent,'selectedSession'=>$selectedSession,'manualSessions'=>$manualSessions,'participants'=>$participants,'search'=>$search]);
 }

 public function store(Request $r){
  $data=$r->validate(['token'=>'required|string|size:48','event_session_id'=>'required|integer|exists:event_sessions,id']);
  $reg=$this->findToken($data['token']);
  if(!$reg)throw ValidationException::withMessages(['token'=>'الرمز غير صالح أو تم إبطاله.']);
  $created=$this->recordAttendance($r,$reg,(int)$data['event_session_id'],'qr',hash('sha256',$data['token']));
  return $this->result(redirect()->route('checkin.form',['token'=>$data['token']]),$created);
 }

 public function manual(Request $r,Registration $registration){
  $data=$r->validate(['event_session_id'=>'required|integer|exists:event_sessions,id','search'=>'nullable|string|max:120','page'=>'nullable|integer|min:1']);
  $created=$this->recordAttendance($r,$registration,(int)$data['event_session_id'],'manual');
  return $this->result(redirect()->route('checkin.form',['event_id'=>$registration->event_id,'session_id'=>$data['event_session_id'],'search'=>$data['search']??'','page'=>$data['page']??1]),$created);
 }

 private function recordAttendance(Request $r,Registration $registration,int $sessionId,string $method,?string $ticketHash=null):bool {
  return DB::transaction(function()use($r,$registration,$sessionId,$method,$ticketHash){
   // Match the cancellation/booking lock order.
   $event=Event::whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
   abort_unless($event->accessibleBy($r->user()),403);
   $reg=Registration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
   $session=EventSession::whereKey($sessionId)->where('event_id',$event->id)->lockForUpdate()->firstOrFail();
   if($reg->status!=='confirmed'||$event->status==='cancelled'||($method==='manual'&&!in_array($event->status,['published','completed'],true))||($ticketHash!==null&&!hash_equals($reg->ticket_hash,$ticketHash)))
    throw ValidationException::withMessages(['registration'=>'التسجيل ملغى أو غير مفعّل.']);
   if(now()->lt($session->starts_at->copy()->subHour())||now()->gt($session->ends_at->copy()->addHours(3)))
    throw ValidationException::withMessages(['event_session_id'=>'تسجيل الحضور متاح قبل الجلسة بساعة وحتى 3 ساعات بعد انتهائها.']);
   if(Attendance::where('registration_id',$reg->id)->where('event_session_id',$session->id)->exists())return false;
   $att=Attendance::create(['registration_id'=>$reg->id,'event_session_id'=>$session->id,'checked_in_by'=>$r->user()->id,'checked_in_at'=>now()]);
   AuditLog::record('attendance.checked_in',$att,['method'=>$method]);
   return true;
  },3);
 }
 private function result($redirect,bool $created){
  return $redirect->with($created?'success':'info',$created?'تم تسجيل الحضور بنجاح.':'تم تسجيل الحضور مسبقاً لهذه الجلسة.');
 }
}
