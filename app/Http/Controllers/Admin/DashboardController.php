<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\Event;use App\Models\Registration;use App\Models\User;use App\Models\Attendance;
class DashboardController extends Controller {
 public function index(){return view('admin.dashboard',[
  'totalEvents'=>Event::count(),'totalUsers'=>User::count(),'totalRegistrations'=>Registration::where('status','confirmed')->count(),
  'totalAttendance'=>Attendance::count(),
  'latest'=>Event::with('category')->withCount(['registrations as confirmed_count'=>fn($q)=>$q->where('status','confirmed')])->latest()->take(7)->get(),
  'types'=>Event::selectRaw('type, count(*) as count')->groupBy('type')->pluck('count','type'),
 ]);}
}
