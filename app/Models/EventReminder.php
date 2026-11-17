<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class EventReminder extends Model { protected $fillable=['user_id','event_id','send_at','sent_at']; protected function casts():array{return ['send_at'=>'datetime','sent_at'=>'datetime'];} public function event(){return $this->belongsTo(Event::class);} }
