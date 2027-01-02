<?php
namespace App\Http\Controllers;
use App\Models\NotificationChannel;
use App\Services\ExternalReminderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class NotificationChannelController extends Controller {
 public function index(Request $r,ExternalReminderService $service){
  $channels=NotificationChannel::where('user_id',$r->user()->id)->get()->keyBy('channel');
  $available=['telegram'=>$service->enabled('telegram'),'whatsapp'=>$service->enabled('whatsapp')];
  return response()->view('account.channels',compact('channels','available'))->header('Cache-Control','private, no-store');
 }
 public function link(Request $r,string $channel,ExternalReminderService $service){
  abort_unless(in_array($channel,['telegram','whatsapp'],true),404);
  abort_unless($service->enabled($channel),503);
  $r->validate(['consent'=>'accepted']);
  $code=Str::random(40);
  NotificationChannel::updateOrCreate(['user_id'=>$r->user()->id,'channel'=>$channel],['link_hash'=>hash('sha256',$code),'link_expires_at'=>now()->addMinutes(10),'destination'=>null,'enabled_at'=>null]);
  return back()->with('channel_code',$code)->with('channel_name',$channel);
 }
 public function unlink(Request $r,string $channel){
  NotificationChannel::where('user_id',$r->user()->id)->where('channel',$channel)->delete();
  return back()->with('success','تم إيقاف قناة الإشعارات.');
 }
 private function bind(string $channel,string $destination,string $text):void {
  if(!preg_match('/^(?:\/start |EVENTLY )([A-Za-z0-9]{40})$/D',trim($text),$m))return;
  DB::transaction(function()use($channel,$destination,$m){
   $row=NotificationChannel::where('channel',$channel)->where('link_hash',hash('sha256',$m[1]))->where('link_expires_at','>',now())->lockForUpdate()->first();
   if(!$row||!\App\Models\User::whereKey($row->user_id)->where('is_active',true)->exists())return;
   $row->update(['destination'=>$destination,'enabled_at'=>now(),'link_hash'=>null,'link_expires_at'=>null]);
  });
 }
 public function telegram(Request $r,ExternalReminderService $service){
  abort_unless($service->enabled('telegram') && hash_equals((string)config('evently_channels.telegram.secret'),(string)$r->header('X-Telegram-Bot-Api-Secret-Token')),403);
  $chat=$r->input('message.chat.id');$text=$r->input('message.text');
  if($r->input('message.chat.type')==='private' && is_int($chat) && $chat>0 && is_string($text))$this->bind('telegram',(string)$chat,$text);
  return response()->json(['ok'=>true]);
 }
 public function whatsappVerify(Request $r,ExternalReminderService $service){
  abort_unless($service->enabled('whatsapp') && $r->query('hub_mode')==='subscribe' && is_string($r->query('hub_verify_token')) && hash_equals((string)config('evently_channels.whatsapp.verify_token'),$r->query('hub_verify_token')),403);
  $challenge=$r->query('hub_challenge');abort_unless(is_string($challenge)&&ctype_digit($challenge),400);
  return response($challenge,200)->header('Content-Type','text/plain');
 }
 public function whatsapp(Request $r,ExternalReminderService $service){
  abort_unless($service->enabled('whatsapp') && hash_equals('sha256='.hash_hmac('sha256',$r->getContent(),(string)config('evently_channels.whatsapp.app_secret')),(string)$r->header('X-Hub-Signature-256')),403);
  foreach((array)$r->input('entry',[]) as $entry)foreach((array)data_get($entry,'changes',[]) as $change){
   if(data_get($change,'field')!=='messages'||(string)data_get($change,'value.metadata.phone_number_id')!==(string)config('evently_channels.whatsapp.phone_id'))continue;
   foreach((array)data_get($change,'value.messages',[]) as $message){
    $from=data_get($message,'from');$text=data_get($message,'text.body');
    if(is_string($from)&&preg_match('/^\d{7,15}$/D',$from)&&is_string($text))$this->bind('whatsapp',$from,$text);
   }
  }
  return response()->json(['ok'=>true]);
 }
}
