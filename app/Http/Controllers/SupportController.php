<?php
namespace App\Http\Controllers;
use App\Models\SupportTicket;
use App\Models\Notice;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class SupportController extends Controller {
 private function access(Request $r,SupportTicket $ticket):void {
  abort_unless($r->user()->isAdmin() || (int)$ticket->user_id===(int)$r->user()->id,404);
 }
 public function index(Request $r){
  $admin=$r->user()->isAdmin();
  $query=SupportTicket::query()->with('user');
  if(!$admin)$query->where('user_id',$r->user()->id);
  $filter=$r->validate(['status'=>'nullable|in:open,waiting,closed','category'=>'nullable|in:account,booking,certificate,learning,technical,other']);
  foreach(['status','category'] as $field)if(!empty($filter[$field]))$query->where($field,$filter[$field]);
  $tickets=$query->latest('updated_at')->paginate(20)->withQueryString();
  return view('support.index',compact('tickets','admin'));
 }
 public function store(Request $r){
  $data=$r->validate(['subject'=>'required|string|max:180','category'=>'required|in:account,booking,certificate,learning,technical,other','body'=>'required|string|max:5000']);
  $ticket=DB::transaction(function()use($r,$data){
   $ticket=SupportTicket::create(['user_id'=>$r->user()->id,'subject'=>$data['subject'],'category'=>$data['category']]);
   $ticket->replies()->create(['user_id'=>$r->user()->id,'from_admin'=>false,'body'=>$data['body']]);
   AuditLog::record('support.created',$ticket);
   return $ticket;
  });
  return redirect()->route('support.show',$ticket)->with('success','تم فتح تذكرة الدعم.');
 }
 public function show(Request $r,SupportTicket $ticket){
  $this->access($r,$ticket);
  $admin=$r->user()->isAdmin();
  $replies=$ticket->replies()->orderBy('id')->paginate(30);
  return response()->view('support.show',compact('ticket','admin','replies'))->header('Cache-Control','private, no-store');
 }
 public function reply(Request $r,SupportTicket $ticket){
  $this->access($r,$ticket);
  $v=$r->validate(['body'=>'required|string|max:5000']);
  DB::transaction(function()use($r,$ticket,$v){
   $ticket=SupportTicket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
   $this->access($r,$ticket);
   abort_if($ticket->status==='closed',409,'التذكرة مغلقة.');
   $admin=$r->user()->isAdmin();
   $ticket->replies()->create(['user_id'=>$r->user()->id,'from_admin'=>$admin,'body'=>$v['body']]);
   $ticket->status=$admin?'waiting':'open';
   $ticket->touch();
   if($admin)Notice::create(['user_id'=>$ticket->user_id,'title'=>'رد جديد من الدعم الفني','body'=>'يوجد رد جديد على تذكرة الدعم #'.$ticket->id.'. افتح مركز الدعم للاطلاع عليه.']);
   AuditLog::record('support.replied',$ticket);
  });
  return redirect()->route($r->user()->isAdmin()?'admin.support.show':'support.show',$ticket)->with('success','تم إرسال الرد.');
 }
 public function update(Request $r,SupportTicket $ticket){
  abort_unless($r->user()->isAdmin(),403);
  $v=$r->validate(['priority'=>'required|in:low,normal,high','status'=>'required|in:open,waiting,closed']);
  DB::transaction(function()use($ticket,$v){
   $ticket=SupportTicket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
   $changed=$ticket->status!==$v['status'];
   $ticket->update($v);
   if($changed)Notice::create(['user_id'=>$ticket->user_id,'title'=>'تحديث حالة تذكرة الدعم','body'=>'تم تحديث تذكرة الدعم #'.$ticket->id.'. راجع مركز الدعم.']);
   AuditLog::record('support.updated',$ticket);
  });
  return back()->with('success','تم تحديث التذكرة.');
 }
}
