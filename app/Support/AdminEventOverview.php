<?php
namespace App\Support;
use App\Models\{Event,Registration,Attendance,User,Certificate};
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class AdminEventOverview {
 public static function filters(Request $r):array {
  return $r->validate(['q'=>'nullable|string|max:120','type'=>'nullable|in:all,event,workshop,course','status'=>'nullable|in:draft,published,cancelled,completed','category_id'=>'nullable|integer|exists:categories,id','organizer_id'=>'nullable|integer|exists:users,id','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d'.($r->filled('from')?'|after_or_equal:from':''),'view'=>'nullable|in:grid,list','per_page'=>'nullable|integer|in:5,10,15,20,50']);
 }
 public static function query(array $v=[]):Builder {
  $q=Event::query();
  if(!empty($v['q']))$q->where(fn($q)=>$q->where('title','like','%'.$v['q'].'%')->orWhere('location','like','%'.$v['q'].'%'));
  if(!empty($v['type'])&&$v['type']!=='all')$q->where('type',$v['type']);
  foreach(['status','category_id'] as $field)if(!empty($v[$field]))$q->where($field,$v[$field]);
  if(!empty($v['organizer_id']))$q->whereHas('organizers',fn($q)=>$q->where('users.id',$v['organizer_id']));
  if(!empty($v['from']))$q->where('starts_at','>=',Carbon::parse($v['from'])->startOfDay());
  if(!empty($v['to']))$q->where('starts_at','<',Carbon::parse($v['to'])->addDay()->startOfDay());
  return $q;
 }
 public static function rows(Builder $q):Builder {
  return $q->with('category')->withCount(['registrations','registrations as confirmed_count'=>fn($q)=>$q->where('status','confirmed'),'registrations as cancelled_count'=>fn($q)=>$q->where('status','cancelled'),'registrations as attended_count'=>fn($q)=>$q->where('status','confirmed')->whereHas('attendance')]);
 }
 public static function metric(Builder $q,string $label,string $icon,string $tone):array {
  $now=now();$start=$now->copy()->startOfMonth();$prev=$start->copy()->subMonth();
  $current=(clone $q)->where('created_at','>=',$start)->where('created_at','<=',$now)->count();
  $previous=(clone $q)->where('created_at','>=',$prev)->where('created_at','<',$start)->count();
  $change=$previous?round(100*($current-$previous)/$previous):null;
  return ['label'=>$label,'value'=>(clone $q)->count(),'icon'=>$icon,'tone'=>$tone,'change'=>$change,'hint'=>$change===null?'لا أساس للمقارنة':'مقارنة بالشهر الماضي'];
 }
 public static function attendance(Builder $registrations):array {
  $eligible=(clone $registrations)->where('status','confirmed')->whereHas('event',fn($q)=>$q->where('ends_at','<=',now())->whereIn('status',['published','completed']));
  $registered=(clone $eligible)->count();$present=(clone $eligible)->whereHas('attendance')->count();
  return ['registered'=>$registered,'present'=>$present,'absent'=>$registered-$present,'rate'=>$registered?round(100*$present/$registered):null];
 }
 public static function months():array {
  return collect(range(5,0))->map(function($offset){$start=now()->startOfMonth()->subMonths($offset);$end=$start->copy()->addMonth();return ['label'=>$start->locale('ar')->translatedFormat('M'),'count'=>Attendance::where('checked_in_at','>=',$start)->where('checked_in_at','<',$end)->count()];})->all();
 }
}
