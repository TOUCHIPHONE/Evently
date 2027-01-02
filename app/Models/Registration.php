<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
class Registration extends Model {
 protected $fillable=['user_id','event_id','status','ticket_hash','ticket_secret_encrypted','cancelled_at'];
 protected function casts():array{return ['cancelled_at'=>'datetime'];}
 public function user(){return $this->belongsTo(User::class);}
 public function event(){return $this->belongsTo(Event::class);}
 public function attendance(){return $this->hasMany(Attendance::class,'registration_id');}
 public function certificate(){return $this->hasOne(Certificate::class);}
 public function attendanceTotals():array {
  $total=$this->event->relationLoaded('sessions')?$this->event->sessions->count():$this->event->sessions()->count();
  $attended=$this->relationLoaded('attendance')?$this->attendance->count():$this->attendance()->count();
  return [$attended,$total];
 }
 public function token():string{return Crypt::decryptString($this->ticket_secret_encrypted);}
 public function passedRequiredQuizzes():bool {
  return !EventQuiz::where('event_id',$this->event_id)
   ->where('required_for_certificate',true)
   ->whereDoesntHave('attempts',fn($q)=>$q->where('registration_id',$this->id)->where('passed',true)->whereNotNull('submitted_at'))
   ->exists();
 }
 public function eligible():bool {
  $event=$this->event; if($this->status!=='confirmed' || now()->lt($event->ends_at) || $event->status==='cancelled')return false;
  $total=$event->relationLoaded('sessions') ? $event->sessions->count() : $event->sessions()->count();
  if(!$total)return false;
  $present=$this->relationLoaded('attendance') ? $this->attendance->count() : $this->attendance()->count();
  if (($present*100/$total)<$event->certificate_threshold) return false;
  // Previously issued certificates retain their original eligibility rules.
  return ($this->relationLoaded('certificate')?$this->certificate!==null:$this->certificate()->exists()) || $this->passedRequiredQuizzes();
 }
}
