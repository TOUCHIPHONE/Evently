<?php
namespace App\Http\Controllers;
use App\Models\User;use App\Models\Role;
use Illuminate\Http\Request;use Illuminate\Support\Facades\Auth;use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
class AuthController extends Controller {
 public function loginForm(){return view('auth.login');}
 public function registerForm(){return view('auth.register');}
 public function login(Request $r){
  $v=$r->validate(['email'=>'required|email','password'=>'required|string']);
  if(!Auth::attempt($v))throw ValidationException::withMessages(['email'=>'البريد أو كلمة المرور غير صحيحة.']);
  if(!Auth::user()->is_active){Auth::logout();throw ValidationException::withMessages(['email'=>'هذا الحساب غير نشط.']);}
  $r->session()->regenerate();
  $destination=Auth::user()->isAdmin()?route('admin.dashboard'):(Auth::user()->isOrganizer()?route('organizer.index'):route('account.dashboard'));
  return redirect()->intended($destination);
 }
 public function register(Request $r){
  $data=$r->validate(['name'=>'required|string|min:2|max:120','email'=>'required|email|max:255|unique:users,email',
     'password'=>'required|string|min:8|confirmed']);
  $role=Role::where('slug','participant')->firstOrFail();
  $u=User::create(['name'=>$data['name'],'email'=>$data['email'],'password'=>Hash::make($data['password']),'role_id'=>$role->id]);
  Auth::login($u);$r->session()->regenerate();return redirect()->route('account.dashboard')->with('success','تم إنشاء حسابك بنجاح. مرحبًا بك في مساحتك الخاصة.');
 }
 public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('home');}
 public function profile(){return view('account.profile');}
 public function updateProfile(Request $r){
  $u=$r->user();$v=$r->validate(['name'=>'required|string|min:2|max:120',
   'email'=>'required|email|max:255|unique:users,email,'.$u->id,
   'password'=>'nullable|string|min:8|confirmed']);
  $data=['name'=>$v['name'],'email'=>$v['email']];if(!empty($v['password']))$data['password']=Hash::make($v['password']);
  $u->update($data);return back()->with('success','تم تحديث حسابك.');
 }
}
