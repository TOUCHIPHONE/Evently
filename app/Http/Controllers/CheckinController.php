<?php
namespace App\Http\Controllers;
use App\Models\Registration;use App\Models\EventSession;use App\Models\Attendance;use App\Models\AuditLog;
use Illuminate\Http\Request;use Illuminate\Support\Facades\DB;use Illuminate\Validation\ValidationException;
class CheckinController extends Controller {
 private function findToken(string $token):?Registration {
  if(!preg_match('/^[A-Za-z0-9]{48}$/',$token))return null;
  return Registration::where('ticket_hash',hash('sha256',$token))->with(['event','user'])->first();
 }
 public function form(Request $r){
  $token=(string)$r->query('token','');$reg=$token?$this->findToken($token):null;
  if($reg)abort_unless($reg->event->accessibleBy($r->user()),403);
  return view('checkin.form',['token'=>$token,'registration'=>$reg,'sessions'=>$reg?->event->sessions()->get()??collect()]);
 }
 public function store(Request $r){
  $data=$r->validate(['token'=>'required|string|size:48','event_session_id'=>'required|integer|exists:event_sessions,id']);
  $reg=$this->findToken($data['token']);
  if(!$reg)throw ValidationException::withMessages(['token'=>'الرمز غير صالح أو تم إبطاله.']);
  abort_unless($reg->event->accessibleBy($r->user()),403);
  $session=EventSession::whereKey($data['event_session_id'])->where('event_id',$reg->event_id)->firstOrFail();
  if($reg->status!=='confirmed'||$reg->event->status==='cancelled')throw ValidationException::withMessages(['token'=>'التذكرة ملغاة أو غير مفعّلة.']);
  if(now()->lt($session->starts_at->copy()->subHour())||now()->gt($session->ends_at->copy()->addHours(3)))
   throw ValidationException::withMessages(['event_session_id'=>'تسجيل الحضور متاح قبل الجلسة بساعة وحتى 3 ساعات بعد انتهائها.']);
  $created=DB::transaction(function()use($r,$reg,$session){
   if(Attendance::where('registration_id',$reg->id)->where('event_session_id',$session->id)->exists())return false;
   try { $att=Attendance::create(['registration_id'=>$reg->id,'event_session_id'=>$session->id,'checked_in_by'=>$r->user()->id,'checked_in_at'=>now()]);
    AuditLog::record('attendance.checked_in',$att);return true;
   } catch(\Illuminate\Database\UniqueConstraintViolationException $e){return false;}
  });
  return redirect()->route('checkin.form',['token'=>$data['token']])->with($created?'success':'info', $created?'تم تسجيل الحضور بنجاح.':'تم تسجيل الحضور مسبقاً لهذه الجلسة.');
 }
}
