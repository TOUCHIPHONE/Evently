<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\User;use App\Models\Notice;use Illuminate\Http\Request;
class NotificationController extends Controller {
 public function index(){return view('admin.notifications');}
 public function store(Request $r){$v=$r->validate(['title'=>'required|string|max:140','body'=>'required|string|max:1500','audience'=>'required|in:all,participant,organizer']);
   $users=User::where('is_active',true);if($v['audience']!=='all')$users->whereHas('role',fn($q)=>$q->where('slug',$v['audience']));
   $sent=0;$users->select('id')->chunkById(250,function($users)use($v,&$sent){$rows=[];
    foreach($users as $u)$rows[]=['user_id'=>$u->id,'title'=>$v['title'],'body'=>$v['body'],'created_at'=>now(),'updated_at'=>now()];
    Notice::insert($rows);$sent+=count($rows);
   });
   return back()->with('success','تم إرسال الإشعار إلى '.$sent.' مستخدم.');
 }
}
