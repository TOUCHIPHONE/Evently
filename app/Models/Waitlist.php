<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Waitlist extends Model { protected $fillable=['user_id','event_id','status','notified_at']; protected function casts():array{return ['notified_at'=>'datetime'];} public function event(){return $this->belongsTo(Event::class);} public function user(){return $this->belongsTo(User::class);} }
