<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class OrganizerController extends Controller {
 public function index(Request $r){$events=$r->user()->organizedEvents()->withCount(['registrations as confirmed_count'=>fn($q)=>$q->where('status','confirmed')])->latest()->get();
   return view('organizer.index',compact('events'));}
 public function show(Request $r,int $id){$event=$r->user()->organizedEvents()->where('events.id',$id)->firstOrFail();
   return view('organizer.show',['event'=>$event,'registrations'=>$event->registrations()->where('status','confirmed')->with('user','attendance')->paginate(30)]);}
}
