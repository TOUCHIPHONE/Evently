<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class User extends Authenticatable {
 use Notifiable;
 protected $fillable=['name','email','password','role_id','is_active'];
 protected $attributes=['is_active'=>true];
 protected $hidden=['password','remember_token'];
 protected function casts():array{return ['email_verified_at'=>'datetime','password'=>'hashed','is_active'=>'boolean'];}
 public function role(){return $this->belongsTo(Role::class);}
 public function isAdmin():bool{return $this->role?->slug==='admin';}
 public function isOrganizer():bool{return $this->role?->slug==='organizer';}
 public function isParticipant():bool{return $this->role?->slug==='participant';}
 public function organizedEvents(){return $this->belongsToMany(Event::class,'event_organizers');}
 public function registrations(){return $this->hasMany(Registration::class);}
 public function alerts(){return $this->hasMany(Notice::class);}
 public function favorites(){return $this->hasMany(Favorite::class);}
 public function waitlists(){return $this->hasMany(Waitlist::class);}
 public function ratings(){return $this->hasMany(EventRating::class);}
}
