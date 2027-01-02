<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class QuizAttempt extends Model {
 protected $fillable=['event_quiz_id','registration_id','deadline_at','submitted_at','score','passed'];
 protected function casts(): array {return ['deadline_at'=>'datetime','submitted_at'=>'datetime','score'=>'integer','passed'=>'boolean'];}
 public function quiz(){return $this->belongsTo(EventQuiz::class,'event_quiz_id');}
 public function registration(){return $this->belongsTo(Registration::class);}
}
