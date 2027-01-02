<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PaymentOrder extends Model {
 protected $fillable=['user_id','event_id','registration_id','amount_iqd','status','receipt_reference','verified_by','verified_at'];
 protected function casts():array{return ['amount_iqd'=>'integer','verified_at'=>'datetime'];}
 public function event(){return $this->belongsTo(Event::class);}
 public function user(){return $this->belongsTo(User::class);}
}
