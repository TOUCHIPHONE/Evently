<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class EventQuiz extends Model {
 protected $fillable=['event_id','title','duration_minutes','pass_percent','questions','required_for_certificate'];
 protected $hidden=['questions'];
 protected function casts(): array { return ['questions'=>'array','duration_minutes'=>'integer','pass_percent'=>'integer','required_for_certificate'=>'boolean']; }
 public function event(){return $this->belongsTo(Event::class);}
 public function attempts(){return $this->hasMany(QuizAttempt::class);}
 public function grade(array $answers): int {
  $correct=0;
  foreach($this->questions as $i=>$q){
   if(isset($answers[$i]) && (string)$answers[$i]===(string)$q['correct']) $correct++;
  }
  return (int)floor(100*$correct/max(1,count($this->questions)));
 }
}
