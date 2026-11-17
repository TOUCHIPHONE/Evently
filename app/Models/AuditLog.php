<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AuditLog extends Model {public $timestamps=false;protected $fillable=['user_id','action','subject_type','subject_id','metadata'];
 protected function casts():array{return ['metadata'=>'array','created_at'=>'datetime'];}
 public static function record(string $action, ?Model $subject=null, array $meta=[]):void{
  static::create(['user_id'=>auth()->id(),'action'=>$action,'subject_type'=>$subject ? class_basename($subject):null,'subject_id'=>$subject?->id,'metadata'=>$meta,'created_at'=>now()]);
 }}
