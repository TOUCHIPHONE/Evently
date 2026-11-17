<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Certificate extends Model {
 protected $fillable=['registration_id','number','verification_code','issued_at','revoked_at'];
 protected function casts():array{return ['issued_at'=>'datetime','revoked_at'=>'datetime'];}
 public function registration(){return $this->belongsTo(Registration::class);}
}
