<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LearningMaterial extends Model {
 protected $fillable = ['event_id','title','content'];
 public function event() { return $this->belongsTo(Event::class); }
}
