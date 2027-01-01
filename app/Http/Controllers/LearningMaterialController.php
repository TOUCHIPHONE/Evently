<?php
namespace App\Http\Controllers;
use App\Models\Event;
use App\Models\LearningMaterial;
use Illuminate\Http\Request;
class LearningMaterialController extends Controller {
 public function admin() {
  return view('learning.admin', [
   'events'=>Event::orderBy('title')->get(['id','title']),
   'materials'=>LearningMaterial::with('event')->latest()->paginate(20),
  ]);
 }
 public function store(Request $request) {
  $data=$request->validate(['event_id'=>'required|exists:events,id','title'=>'required|string|max:180','content'=>'required|string|max:30000']);
  LearningMaterial::create($data);
  return back()->with('success','تمت إضافة المادة التعليمية');
 }
 public function destroy(LearningMaterial $material) {
  $material->delete();
  return back()->with('success','تم حذف المادة التعليمية');
 }
 public function participant(Request $request) {
  $materials=LearningMaterial::with('event')->whereHas('event',function($q) use ($request) {
   $q->where('status','!=','cancelled')->whereHas('registrations',function($r) use ($request) {
    $r->where('user_id',$request->user()->id)->where('status','confirmed');
   });
  })->latest()->paginate(12);
  return view('learning.participant',compact('materials'));
 }
}
