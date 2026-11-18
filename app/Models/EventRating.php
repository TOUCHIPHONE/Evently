<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class EventRating extends Model { protected $table='event_ratings'; protected $fillable=['user_id','event_id','rating','comment','trainer_rating','content_rating','organization_rating']; public function event(){return $this->belongsTo(Event::class);} public function user(){return $this->belongsTo(User::class);} }
