<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\User;use App\Models\Role;use App\Models\AuditLog;use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;use Illuminate\Validation\ValidationException;
class UserController extends Controller {
 public function index(Request $r){
 $v=$r->validate(['q'=>'nullable|string|max:120','role'=>'nullable|in:admin,organizer,participant','active'=>'nullable|in:0,1']);
 $query=User::with('role');
 if(!empty($v['q']))$query->where(fn($q)=>$q->where('name','like','%'.$v['q'].'%')->orWhere('email','like','%'.$v['q'].'%'));
 if(!empty($v['role']))$query->whereHas('role',fn($q)=>$q->where('slug',$v['role']));
 if(isset($v['active']))$query->where('is_active',$v['active']);
 $cards=[['إجمالي المستخدمين',User::count(),'users','mint','جميع الحسابات'],['المشاركون',User::whereHas('role',fn($q)=>$q->where('slug','participant'))->count(),'users','gold','حسابات المشاركين'],['مدراء النظام',User::whereHas('role',fn($q)=>$q->where('slug','admin'))->count(),'shield','blue','صلاحيات الإدارة'],['غير نشطين',User::where('is_active',false)->count(),'user','red','حسابات معطلة']];
 return view('admin.users',['users'=>$query->latest()->paginate(20)->withQueryString(),'roles'=>Role::all(),'cards'=>$cards]);
 }
 public function store(Request $r){$v=$r->validate(['name'=>'required|string|max:120','email'=>'required|email|unique:users,email',
  'role_id'=>'required|exists:roles,id','password'=>'required|string|min:8']);
  $v['password']=Hash::make($v['password']);User::create($v);return back()->with('success','تم إنشاء المستخدم.');}
 public function update(Request $r,User $user){$v=$r->validate(['role_id'=>'required|exists:roles,id','is_active'=>'required|boolean']);
  if($user->id===$r->user()->id && ($v['role_id']!=$user->role_id || !$v['is_active']))
   throw ValidationException::withMessages(['user'=>'لا يمكنك تغيير دورك أو تعطيل حسابك.']);
  if($user->isAdmin() && (int)$v['role_id']!==(int)$user->role_id && User::where('role_id',$user->role_id)->count()===1)
   throw ValidationException::withMessages(['user'=>'لا يمكن إزالة آخر مدير من النظام.']);
  $user->update($v);AuditLog::record('user.updated',$user);return back()->with('success','تم تحديث المستخدم.');
 }
}
