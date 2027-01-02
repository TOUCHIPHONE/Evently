<?php
namespace App\Services;
class ParticipantRewards {
 public static function forCompleted(int $completed):array {
  $completed=max(0,$completed);
  $levels=[
   ['title'=>'مبتدئ','minimum'=>0,'color'=>'gray'],
   ['title'=>'برونزي','minimum'=>3,'color'=>'bronze'],
   ['title'=>'فضي','minimum'=>5,'color'=>'silver'],
   ['title'=>'ذهبي','minimum'=>10,'color'=>'gold'],
   ['title'=>'ماسي','minimum'=>20,'color'=>'diamond'],
  ];
  $current=$levels[0];$next=null;
  foreach($levels as $level){
   if($completed >= $level['minimum']){$current=$level;}else{$next=$level;break;}
  }
  return ['completed'=>$completed,'points'=>$completed*100,'current'=>$current,'next'=>$next,
   'remaining'=>$next?max(0,$next['minimum']-$completed):0,
   'progress'=>$next?(int)floor(100*($completed-$current['minimum'])/($next['minimum']-$current['minimum'])):100,
   'levels'=>$levels];
 }
}
