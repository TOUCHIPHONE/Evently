<?php
namespace App\Http\Controllers;
use App\Models\Event;use App\Models\Category;
use Illuminate\Http\Request;
class PublicEventController extends Controller {
 public function home(){return view('public.home',[
   'featured'=>Event::visible()->with('category')->orderBy('starts_at')->take(6)->get(),
   'courses'=>Event::visible()->with('category')->where('type','course')->orderBy('starts_at')->take(3)->get(),
   'workshops'=>Event::visible()->with('category')->where('type','workshop')->orderBy('starts_at')->take(3)->get(),
   'publicEvents'=>Event::visible()->with('category')->where('type','event')->orderBy('starts_at')->take(3)->get(),
   'total'=>Event::visible()->count(),'categories'=>Category::withCount('events')->orderBy('name')->get()
 ]);}
 public function index(Request $r){
   $events=Event::visible()->with('category')->withCount(['registrations as confirmed_count'=>fn($q)=>$q->where('status','confirmed')]);
   if($search=trim((string)$r->query('q',''))) $events->where(fn($q)=>$q->where('title','like','%'.$search.'%')->orWhere('description','like','%'.$search.'%'));
   if(in_array($r->query('type'),['event','workshop','course']))$events->where('type',$r->query('type'));
   if($r->filled('category'))$events->where('category_id',$r->query('category'));
   if($r->filled('date')){ $r->validate(['date'=>'date_format:Y-m-d']);$events->whereDate('starts_at',$r->query('date')); }
   return view('public.events',['events'=>$events->orderBy('starts_at')->paginate(9)->withQueryString(),'categories'=>Category::orderBy('name')->get()]);
 }
 public function show(Event $event){abort_unless($event->status==='published',404);
   return view('public.show',['event'=>$event->load(['category','sessions','organizers']),
    'myRegistration'=>auth()->check()?auth()->user()->registrations()->where('event_id',$event->id)->first():null,
    'isFavorite'=>auth()->check() && auth()->user()->favorites()->where('event_id',$event->id)->exists(),
    'myRating'=>auth()->check()?auth()->user()->ratings()->where('event_id',$event->id)->first():null,
    'averageRating'=>$event->ratings()->avg('rating')]);}
}
