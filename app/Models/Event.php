<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
class Event extends Model {
 protected $fillable=['category_id','created_by','title','slug','type','excerpt','description','location','cover_image','capacity','certificate_threshold','status','starts_at','ends_at','registration_ends_at','cancellation_ends_at','organization_name','organization_department','organization_email','organization_logo','trainer_name','trainer_specialty','trainer_photo'];
 protected function casts():array {return ['starts_at'=>'datetime','ends_at'=>'datetime','registration_ends_at'=>'datetime','cancellation_ends_at'=>'datetime','capacity'=>'integer','certificate_threshold'=>'integer'];}
 public function category(){return $this->belongsTo(Category::class);}
 public function sessions(){return $this->hasMany(EventSession::class)->orderBy('starts_at');}
 public function organizers(){return $this->belongsToMany(User::class,'event_organizers');}
 public function registrations(){return $this->hasMany(Registration::class);}
 public function favorites(){return $this->hasMany(Favorite::class);}
 public function waitlists(){return $this->hasMany(Waitlist::class);}
 public function ratings(){return $this->hasMany(EventRating::class);}
 public function scopeVisible(Builder $q):Builder{return $q->where('status','published');}
 public function isBookable():bool {return $this->status==='published' && now()->lte($this->registration_ends_at) && now()->lt($this->starts_at);}
 public function seatsLeft():int {return max(0,$this->capacity - ($this->confirmed_count ?? $this->registrations()->where('status','confirmed')->count()));}
 public function accessibleBy(User $user):bool{return $user->isAdmin() || ($user->isOrganizer() && $this->organizers()->where('users.id',$user->id)->exists());}
 public function publicImage(?string $path):?string {
  $disk=\Illuminate\Support\Facades\Storage::disk('public');
  return $path && $disk->exists($path)?$disk->url($path):null;
 }
 public function poster():string {$disk=\Illuminate\Support\Facades\Storage::disk('public');return $this->cover_image && $disk->exists($this->cover_image) ? $disk->url($this->cover_image) : asset('images/default-'.(in_array($this->type,['event','workshop','course'],true)?$this->type:'event').'.svg');}
}
