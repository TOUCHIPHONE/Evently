<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Event,User,Registration,Category};
use App\Support\AdminEventOverview as Overview;
use Illuminate\Http\Request;
class DashboardController extends Controller {
 public function index(Request $request){
  $request->validate(['month'=>'nullable|date_format:Y-m','day'=>'nullable|date_format:Y-m-d']);
  $filters=Overview::filters($request);$view=$filters['view']??'list';
  $q=Overview::query($filters);
  $latest=Overview::rows(clone $q)->latest('id')->paginate($filters['per_page']??5)->withQueryString();
  $cards=[Overview::metric(Event::query(),'إجمالي الفعاليات','calendar','mint'),Overview::metric(Event::where('type','course'),'إجمالي الدورات','cap','gold'),Overview::metric(Event::where('type','workshop'),'إجمالي الورش','layers','blue'),Overview::metric(User::query(),'إجمالي المستخدمين','users','mint')];
  $attendance=Overview::attendance(Registration::query());$months=Overview::months();
  $upcoming=(clone $q)->where('status','published')->where('starts_at','>',now())->orderBy('starts_at')->take(3)->get();
  return view('admin.dashboard',['events'=>$latest,'cards'=>$cards,'attendance'=>$attendance,'months'=>$months,'upcoming'=>$upcoming,'categories'=>Category::orderBy('name')->get(),'view'=>$view,'listRoute'=>'admin.dashboard']);
 }
}
