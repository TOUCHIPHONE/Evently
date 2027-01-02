<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class AcademicController extends Controller {
 private function departments(){
  return DB::table('academic_departments as d')->join('colleges as c','c.id','=','d.college_id')->join('universities as u','u.id','=','c.university_id')
   ->select('d.id','d.name','c.name as college','u.name as university')->orderBy('u.name')->orderBy('c.name')->orderBy('d.name');
 }
 public function index(Request $request){
  $universities=DB::table('universities')->orderBy('name')->get();
  $colleges=DB::table('colleges as c')->join('universities as u','u.id','=','c.university_id')->select('c.*','u.name as university')->orderBy('c.name')->get();
  $departments=$this->departments()->get();
  $trainers=DB::table('trainers')->orderBy('name')->get();
  $events=Event::orderByDesc('id')->paginate(12,['*'],'events_page')->withQueryString();
  $participants=User::whereHas('role',fn($q)=>$q->where('slug','participant'))->orderBy('name')->paginate(12,['*'],'participants_page')->withQueryString();
  $profiles=DB::table('academic_profiles')->whereIn('user_id',$participants->pluck('id'))->get()->keyBy('user_id');
  $report=$this->departments()->selectSub(DB::table('events')->whereColumn('academic_department_id','d.id')->where('status','!=','cancelled')->selectRaw('count(*)'),'events_count')
   ->selectSub(DB::table('academic_profiles')->whereColumn('academic_department_id','d.id')->selectRaw('count(*)'),'students_count')
   ->selectSub(DB::table('registrations as r')->join('events as e','e.id','=','r.event_id')->whereColumn('e.academic_department_id','d.id')->where('e.status','!=','cancelled')->where('r.status','confirmed')->selectRaw('count(*)'),'registrations_count')->get();
  return view('admin.academic.index',compact('universities','colleges','departments','trainers','events','participants','profiles','report'));
 }
 public function university(Request $r){
  $v=$r->validate(['name'=>'required|string|max:180|unique:universities,name']);
  DB::table('universities')->insert($v+['created_at'=>now(),'updated_at'=>now()]);
  return back()->with('success','تمت إضافة الجامعة');
 }
 public function college(Request $r){
  $v=$r->validate(['university_id'=>'required|exists:universities,id','name'=>['required','string','max:180',Rule::unique('colleges')->where('university_id',$r->input('university_id'))]]);
  DB::table('colleges')->insert($v+['created_at'=>now(),'updated_at'=>now()]);
  return back()->with('success','تمت إضافة الكلية');
 }
 public function department(Request $r){
  $v=$r->validate(['college_id'=>'required|exists:colleges,id','name'=>['required','string','max:180',Rule::unique('academic_departments')->where('college_id',$r->input('college_id'))]]);
  DB::table('academic_departments')->insert($v+['created_at'=>now(),'updated_at'=>now()]);
  return back()->with('success','تمت إضافة القسم');
 }
 public function trainer(Request $r){
  $v=$r->validate(['name'=>'required|string|max:180','specialty'=>'nullable|string|max:300','bio'=>'nullable|string|max:5000']);
  DB::table('trainers')->insert($v+['created_at'=>now(),'updated_at'=>now()]);
  return back()->with('success','تمت إضافة المدرب');
 }
 public function updateTrainer(Request $r,int $trainer){
  abort_unless(DB::table('trainers')->where('id',$trainer)->exists(),404);
  $v=$r->validate(['name'=>'required|string|max:180','specialty'=>'nullable|string|max:300','bio'=>'nullable|string|max:5000','is_active'=>'required|boolean']);
  DB::table('trainers')->where('id',$trainer)->update($v+['updated_at'=>now()]);
  return back()->with('success','تم تحديث المدرب');
 }
 public function assignEvent(Request $r,Event $event){
  $v=$r->validate(['trainer_id'=>'nullable|exists:trainers,id','academic_department_id'=>'nullable|exists:academic_departments,id']);
  $trainerId=$v['trainer_id']??null;
  if($trainerId && (int)$trainerId!==(int)$event->trainer_id && !DB::table('trainers')->where('id',$trainerId)->where('is_active',true)->exists()){
   return back()->withErrors(['trainer_id'=>'اختر مدرباً نشطاً.']);
  }
  DB::transaction(function()use($event,$trainerId,$v){
   $event->trainer_id=$trainerId;$event->academic_department_id=$v['academic_department_id']??null;
   $event->save();AuditLog::record('event.academic_assigned',$event);
  });
  return back()->with('success','تم حفظ ربط الفعالية');
 }
 public function assignParticipant(Request $r,User $user){
  abort_unless($user->isParticipant(),403);
  $existing=DB::table('academic_profiles')->where('user_id',$user->id)->first();
  $rule=Rule::unique('academic_profiles','student_number')->where('academic_department_id',$r->input('academic_department_id'));
  if($existing)$rule->ignore($existing->id);
  $v=$r->validate(['academic_department_id'=>'required|exists:academic_departments,id','student_number'=>['required','string','max:64',$rule],'study_year'=>'required|integer|min:1|max:8']);
  DB::transaction(function()use($existing,$v,$user){
   if($existing)DB::table('academic_profiles')->where('user_id',$user->id)->update($v+['updated_at'=>now()]);
   else DB::table('academic_profiles')->insert($v+['user_id'=>$user->id,'created_at'=>now(),'updated_at'=>now()]);
   AuditLog::record('user.academic_assigned',$user);
  });
  return back()->with('success','تم حفظ البيانات الأكاديمية');
 }
}
