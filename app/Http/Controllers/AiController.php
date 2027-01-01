<?php
namespace App\Http\Controllers;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use App\Services\EventlyAi;
class AiController extends Controller {
 private function stats():array {
  return ['published_events'=>Event::where('status','published')->count(),
   'workshops'=>Event::where('status','published')->where('type','workshop')->count(),
   'courses'=>Event::where('status','published')->where('type','course')->count(),
   'confirmed_registrations'=>Registration::where('status','confirmed')->count()];
 }
 public function index(Request $request,EventlyAi $ai){
  return view('ai.index',['enabled'=>$ai->enabled(),'admin'=>$request->user()->isAdmin(),
   'stats'=>$request->user()->isAdmin()?$this->stats():[],'result'=>null,'message'=>null]);
 }
 public function generate(Request $request,EventlyAi $ai){
  $admin=$request->user()->isAdmin();
  $tasks=$admin?'summary,quiz,assistant,analytics':'summary,assistant';
  $data=$request->validate(['task'=>'required|in:'.$tasks,'source'=>'nullable|required_unless:task,analytics|string|max:12000','consent'=>'accepted']);
  $stats=$admin?$this->stats():[];
  if(!$ai->enabled())return response()->view('ai.index',['enabled'=>false,'admin'=>$admin,'stats'=>$stats,'result'=>null,'message'=>'الخدمة غير مفعلة. اطلب من المدير إعدادها.'],503);
  $key='evently-ai-day:'.$request->user()->id;
  $global='evently-ai-global-day';
  if(RateLimiter::tooManyAttempts($key,20)||RateLimiter::tooManyAttempts($global,200)){
   return response()->view('ai.index',['enabled'=>true,'admin'=>$admin,'stats'=>$stats,'result'=>null,'message'=>'بلغت الخدمة الحد اليومي للطلبات.'],429);
  }
  RateLimiter::hit($key,86400);RateLimiter::hit($global,86400);
  $source=$data['task']==='analytics'?json_encode($stats,JSON_THROW_ON_ERROR):$data['source'];
  try{
   $result=$ai->generate($data['task'],$source);
   return response()->view('ai.index',['enabled'=>true,'admin'=>$admin,'stats'=>$stats,'result'=>$result,'message'=>null])->header('Cache-Control','private, no-store');
  }catch(\RuntimeException $e){
   return response()->view('ai.index',['enabled'=>true,'admin'=>$admin,'stats'=>$stats,'result'=>null,'message'=>'تعذّر الحصول على إجابة. تحقق من إعدادات الخدمة أو جرّب لاحقاً.'],503);
  }
 }
}
