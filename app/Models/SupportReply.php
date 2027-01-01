<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SupportReply extends Model {
 protected $fillable=['user_id','from_admin','body'];
 protected function casts():array{return ['from_admin'=>'boolean'];}
}
