<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NotificationChannel extends Model {
 protected $fillable=['user_id','channel','destination','link_hash','link_expires_at','enabled_at'];
 protected $hidden=['destination','link_hash'];
 protected function casts():array{return ['destination'=>'encrypted','link_expires_at'=>'datetime','enabled_at'=>'datetime'];}
}
