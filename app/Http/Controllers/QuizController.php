<?php
namespace App\Http\Controllers;
use App\Models\Event;
use App\Models\EventQuiz;
use App\Models\QuizAttempt;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class QuizController extends Controller {
 public function admin(){
  return view('quizzes.admin',['events'=>Event::orderBy('title')->get(['id','title']),
   'quizzes'=>EventQuiz::with('event')->withCount('attempts')->latest()->paginate(20)]);
 }
 public function store(Request $request){
  $data=$request->validate([
   'event_id'=>'required|exists:events,id','title'=>'required|string|max:180',
   'duration_minutes'=>'required|integer|min:1|max:180','pass_percent'=>'required|integer|min:1|max:100',
   'required_for_certificate'=>'sometimes|boolean',
   'questions'=>'required|array|min:1|max:30','questions.*.prompt'=>'required|string|max:500',
   'questions.*.options'=>'required|array|min:2|max:4','questions.*.options.*'=>'nullable|string|max:250',
   'questions.*.correct'=>'required|integer|min:0|max:3',
  ]);
  $questions=[];
  foreach($data['questions'] as $i=>$q){
   $options=array_values($q['options']);
   $correct=(int)$q['correct'];
   if(!isset($options[0],$options[1]) || trim($options[0])==='' || trim($options[1])==='' ||
    !isset($options[$correct]) || trim($options[$correct])===''){
    throw ValidationException::withMessages(["questions.$i.correct"=>'أدخل خيارين على الأقل وحدد إجابة صحيحة غير فارغة.']);
   }
   $questions[]=['prompt'=>$q['prompt'],'options'=>$options,'correct'=>$correct];
  }
  $data['questions']=$questions;
  $data['required_for_certificate']=$request->boolean('required_for_certificate');
  EventQuiz::create($data);
  return back()->with('success','تم إنشاء الاختبار');
 }
 private function registration(Request $request,EventQuiz $quiz){
  abort_if($quiz->event->status==='cancelled',403);
  return Registration::where('event_id',$quiz->event_id)->where('user_id',$request->user()->id)
   ->where('status','confirmed')->firstOrFail();
 }
 public function index(Request $request){
  $quizzes=EventQuiz::with('event')->whereHas('event',function($q)use($request){
   $q->where('status','!=','cancelled')->whereHas('registrations',function($r)use($request){
    $r->where('user_id',$request->user()->id)->where('status','confirmed');
   });
  })->latest()->paginate(20);
  return view('quizzes.index',compact('quizzes'));
 }
 public function show(Request $request,EventQuiz $quiz){
  $registration=$this->registration($request,$quiz);
  $attempt=$quiz->attempts()->where('registration_id',$registration->id)->first();
  $questions=($attempt && !$attempt->submitted_at && now()->lt($attempt->deadline_at))
   ?array_map(fn($q)=>['prompt'=>$q['prompt'],'options'=>$q['options']],$quiz->questions):[];
  return view('quizzes.show',compact('quiz','attempt','questions'));
 }
 public function start(Request $request,EventQuiz $quiz){
  $registration=$this->registration($request,$quiz);
  DB::transaction(function()use($registration,$quiz){
   $locked=Registration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
   abort_unless($locked->status==='confirmed',403);
   $quiz->attempts()->firstOrCreate(['registration_id'=>$locked->id],
    ['deadline_at'=>now()->addMinutes($quiz->duration_minutes)]);
  });
  return redirect()->route('quizzes.show',$quiz);
 }
 public function submit(Request $request,EventQuiz $quiz){
  $registration=$this->registration($request,$quiz);
  $data=$request->validate(['answers'=>'sometimes|array|max:30','answers.*'=>'required|integer|min:0|max:3']);
  DB::transaction(function()use($registration,$quiz,$data){
   $locked=Registration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
   abort_unless($locked->status==='confirmed',403);
   $attempt=$quiz->attempts()->where('registration_id',$locked->id)->lockForUpdate()->firstOrFail();
   if($attempt->submitted_at)return;
   $expired=now()->gte($attempt->deadline_at);
   $score=$expired?0:$quiz->grade($data['answers']??[]);
   $attempt->update(['score'=>$score,'passed'=>!$expired && $score >= $quiz->pass_percent,'submitted_at'=>now()]);
  });
  return redirect()->route('quizzes.show',$quiz);
 }
}
