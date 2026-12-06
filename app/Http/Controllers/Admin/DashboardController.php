<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Event,Registration,User,Attendance};
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller {
 public function index(Request $request){
  $data=$request->validate(['month'=>'nullable|date_format:Y-m','day'=>'nullable|date_format:Y-m-d','type'=>'nullable|in:all,event,workshop,course']);
  $now=now();
  $month=isset($data['month'])?Carbon::createFromFormat('!Y-m',$data['month'])->startOfMonth():$now->copy()->startOfMonth();
  $day=isset($data['day'])?Carbon::createFromFormat('!Y-m-d',$data['day']):($month->isSameMonth($now)?$now->copy()->startOfDay():$month->copy());
  if(!$day->isSameMonth($month))$day=$month->copy();
  $type=$data['type']??'all';
  $queries=[Event::query(),Registration::where('status','confirmed'),User::query(),Attendance::query()];
  $metrics=[];
  foreach($queries as $index=>$query){
   $column=$index===3?'checked_in_at':'created_at';
   $current=(clone $query)->where($column,'>=',$now->copy()->startOfMonth())->where($column,'<=',$now)->count();
   $previous=(clone $query)->where($column,'>=',$now->copy()->startOfMonth()->subMonth())->where($column,'<',$now->copy()->startOfMonth())->count();
   $metrics[]=['total'=>(clone $query)->count(),'current'=>$current,'previous'=>$previous,'change'=>$previous?round(($current-$previous)*100/$previous):null];
  }
  $latest=Event::with('category')->withCount(['registrations as confirmed_count'=>fn($q)=>$q->where('status','confirmed')])->when($type!=='all',fn($q)=>$q->where('type',$type))->latest('id')->take(5)->get();
  $types=Event::selectRaw('type, count(*) as count')->groupBy('type')->pluck('count','type');
  $calendarEvents=Event::whereIn('status',['published','completed'])->where('starts_at','<',$month->copy()->addMonth())->where('ends_at','>=',$month)->orderBy('starts_at')->get(['id','title','type','starts_at','ends_at']);
  $calendarDays=[];
  for($i=1;$i<=$month->daysInMonth;$i++){
   $date=$month->copy()->day($i);
   $calendarDays[$i]=$calendarEvents->contains(fn($event)=>$event->starts_at->lt($date->copy()->addDay())&&$event->ends_at->gte($date));
  }
  $dayEvents=$calendarEvents->filter(fn($event)=>$event->starts_at->lt($day->copy()->addDay())&&$event->ends_at->gte($day))->values();
  $activeTickets=Registration::where('status','confirmed')->whereHas('event',fn($q)=>$q->where('status','published')->where('ends_at','>=',$now))->count();
  return view('admin.dashboard',compact('metrics','latest','types','month','day','type','calendarDays','dayEvents','activeTickets'));
 }
}
