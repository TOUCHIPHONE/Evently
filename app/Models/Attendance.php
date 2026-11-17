<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Attendance extends Model {
 protected $fillable=['registration_id','event_session_id','checked_in_by','checked_in_at'];
 protected function casts():array{return ['checked_in_at'=>'datetime'];}
 public function registration(){return $this->belongsTo(Registration::class);}
 public function session(){return $this->belongsTo(EventSession::class,'event_session_id');}
}
