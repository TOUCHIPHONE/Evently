<?php
namespace App\Http\Controllers;
use App\Models\Event;use App\Models\Category;
use Illuminate\Http\Request;
class PublicEventController extends Controller {
 public function home(Request $r){
   $type=$r->query('type','all');
   if(!in_array($type,['all','event','workshop','course'],true))$type='all';
   $query=Event::visible()->with('category')->withCount(['registrations as confirmed_count'=>fn($q)=>$q->where('status','confirmed')])
     ->orderByRaw('CASE WHEN starts_at >= ? AND registration_ends_at >= ? THEN 0 ELSE 1 END',[now(),now()])->orderByDesc('starts_at');
   if($type==='all'){
     $featured=collect(['course','workshop','event'])->map(fn($kind)=>(clone $query)->where('type',$kind)->first())->filter()->values();
     if($featured->count()<3)$featured=$featured->concat((clone $query)->whereNotIn('id',$featured->pluck('id'))->take(3-$featured->count())->get());
   }else{$featured=(clone $query)->where('type',$type)->take(3)->get();}
   $favoriteIds=$r->user()?->isParticipant()?$r->user()->favorites()->whereIn('event_id',$featured->pluck('id'))->pluck('event_id')->all():[];
   return view('public.home',compact('featured','type','favoriteIds'));
 }
 public function index(Request $r){
   $events=Event::visible()->with('category')->withCount(['registrations as confirmed_count'=>fn($q)=>$q->where('status','confirmed')]);
   if($search=trim((string)$r->query('q',''))) $events->where(fn($q)=>$q->where('title','like','%'.$search.'%')->orWhere('description','like','%'.$search.'%'));
   if(in_array($r->query('type'),['event','workshop','course']))$events->where('type',$r->query('type'));
   if($r->filled('category'))$events->where('category_id',$r->query('category'));
   if($r->filled('organization')){
    $filter=$r->validate(['organization'=>'required|string|max:180']);
    $events->where('organization_name',$filter['organization']);
   }
   if($r->filled('date')){ $r->validate(['date'=>'date_format:Y-m-d']);$events->whereDate('starts_at',$r->query('date')); }
   $page=$events->orderBy('starts_at')->paginate(9)->withQueryString();
   $favoriteIds=$r->user()?->isParticipant()
     ? $r->user()->favorites()->whereIn('event_id',$page->pluck('id'))->pluck('event_id')->all()
     : [];
   return view('public.events',['events'=>$page,'favoriteIds'=>$favoriteIds,'categories'=>Category::orderBy('name')->get()]);
 }
 public function show(Event $event){abort_unless($event->status==='published',404);
   return view('public.show',['event'=>$event->load(['category','sessions','organizers'])->loadCount(['registrations as confirmed_count'=>fn($q)=>$q->where('status','confirmed')]),
    'myRegistration'=>auth()->check()?auth()->user()->registrations()->where('event_id',$event->id)->first():null,
    'isFavorite'=>auth()->check() && auth()->user()->favorites()->where('event_id',$event->id)->exists(),
    'myRating'=>auth()->check()?auth()->user()->ratings()->where('event_id',$event->id)->first():null,
    'directoryTrainer'=>$event->trainer_id?\Illuminate\Support\Facades\DB::table('trainers')->where('id',$event->trainer_id)->first(['name','specialty','bio']):null,
    'academicDepartment'=>$event->academic_department_id?\Illuminate\Support\Facades\DB::table('academic_departments as d')->join('colleges as c','c.id','=','d.college_id')->join('universities as u','u.id','=','c.university_id')->where('d.id',$event->academic_department_id)->first(['d.name','c.name as college','u.name as university']):null,
    'averageRating'=>$event->ratings()->avg('rating')]);}
}
