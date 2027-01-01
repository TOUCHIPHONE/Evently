<?php
namespace App\Services;
use App\Models\NotificationChannel;
use App\Models\Registration;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
class ExternalReminderService {
 public function enabled(string $channel):bool {
  $c=config('evently_channels.'.$channel,[]);
  if(!($c['enabled']??false))return false;
  $required=match($channel){'telegram'=>['token','secret','username'],'whatsapp'=>['token','app_secret','verify_token','phone_id','number','version','template','language'],default=>[]};
  if(!$required)return false;
  foreach($required as $key)if(!is_string($c[$key]??null)||trim($c[$key])==='')return false;
  return $channel==='telegram'?preg_match('/^\d+:[A-Za-z0-9_-]+$/D',$c['token'])===1:
   preg_match('/^v\d+\.\d+$/D',$c['version'])===1 && ctype_digit($c['phone_id']);
 }
 public function send(NotificationChannel $channel,Registration $registration):bool {
  if(!$this->enabled($channel->channel))return false;
  $c=config('evently_channels.'.$channel->channel);
  $title=mb_substr(preg_replace('/\s+/u',' ',$registration->event->title),0,180);
  $date=$registration->event->starts_at->format('Y-m-d H:i').' '.config('app.timezone');
  try{
   $http=Http::asJson()->acceptJson()->connectTimeout(5)->timeout(15);
   if($channel->channel==='telegram'){
    $response=$http->post('https://api.telegram.org/bot'.$c['token'].'/sendMessage',['chat_id'=>$channel->destination,'text'=>'تذكير Evently: '.$title."\n".$date]);
    return $response->successful() && $response->json('ok')===true;
   }
   $response=$http->withToken($c['token'])->post('https://graph.facebook.com/'.$c['version'].'/'.$c['phone_id'].'/messages',[
    'messaging_product'=>'whatsapp','to'=>$channel->destination,'type'=>'template','template'=>['name'=>$c['template'],'language'=>['code'=>$c['language']],
    'components'=>[['type'=>'body','parameters'=>[['type'=>'text','text'=>$title],['type'=>'text','text'=>$date]]]]],
   ]);
   return $response->successful() && filled($response->json('messages.0.id'));
  }catch(\Illuminate\Http\Client\ConnectionException $e){return false;}
 }
 public function dispatch():int {
  $count=0;
  Registration::where('status','confirmed')->whereHas('user',fn($q)=>$q->where('is_active',true))
   ->whereHas('event',fn($q)=>$q->where('status','published')->where('starts_at','>',now())->where('starts_at','<=',now()->addDay()))
   ->with('event')->chunkById(100,function($registrations)use(&$count){
    foreach($registrations as $registration){
     foreach(NotificationChannel::where('user_id',$registration->user_id)->whereNotNull('enabled_at')->get() as $channel){
      if(!$this->enabled($channel->channel)||!$channel->destination)continue;
      $key=['registration_id'=>$registration->id,'channel'=>$channel->channel,'event_start'=>$registration->event->starts_at->format('Y-m-d H:i:s')];
      // Claim before network I/O; uncertain sends are not retried automatically.
      if(!DB::table('external_reminder_deliveries')->insertOrIgnore($key+['status'=>'claimed','created_at'=>now(),'updated_at'=>now()]))continue;
      $fresh=$registration->fresh(['event','user']);$channel=$channel->fresh();
      $eligible=$fresh && $fresh->user?->is_active && $fresh->status==='confirmed' && $fresh->event->status==='published' && $fresh->event->starts_at->format('Y-m-d H:i:s')===$key['event_start'] && $fresh->event->starts_at->isFuture() && $channel?->enabled_at && $channel->destination;
      $status=$eligible?($this->send($channel,$fresh)?'accepted':'failed'):'skipped';
      DB::table('external_reminder_deliveries')->where($key)->update(['status'=>$status,'updated_at'=>now()]);
      if($status==='accepted')$count++;
     }
    }
   });
  return $count;
 }
}
