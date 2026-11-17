<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class EventSession extends Model {
 protected $fillable=['event_id','title','starts_at','ends_at'];
 protected function casts():array{return ['starts_at'=>'datetime','ends_at'=>'datetime'];}
 public function event(){return $this->belongsTo(Event::class);}
 public function attendances(){return $this->hasMany(Attendance::class);}
}
