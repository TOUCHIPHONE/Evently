<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\User;use App\Models\Role;use App\Models\AuditLog;use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;use Illuminate\Validation\ValidationException;
class UserController extends Controller {
 public function index(){return view('admin.users',['users'=>User::with('role')->latest()->paginate(20),'roles'=>Role::all()]);}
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
