<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
 public function forgot(){return view('auth.forgot-password');}
 public function send(Request $request){
  $data=$request->validate(['email'=>'required|email|max:255']);
  // Never log or disclose a real recovery token through an unconfigured mail transport.
  $mailer=config('mail.default');
  if(in_array($mailer,['log','array',null],true) && !app()->environment('testing')){
   return back()->withErrors(['email'=>'استعادة كلمة المرور غير متاحة حالياً. يرجى التواصل مع الإدارة.']);
  }
  try{
   Password::sendResetLink(['email'=>$data['email'],'is_active'=>true],function(User $user,string $token){
    $url=rtrim(config('app.url'),'/').'/reset-password/'.rawurlencode($token).'?'.http_build_query(['email'=>$user->email]);
    Mail::raw("مرحباً،\n\nلاستعادة كلمة المرور في Evently افتح الرابط التالي خلال 60 دقيقة:\n".$url."\n\nإذا لم تطلب الاستعادة فتجاهل هذه الرسالة.",function($message)use($user){
     $message->to($user->email)->subject('استعادة كلمة المرور - Evently');
    });
   });
  }catch(\Exception $e){
   // Do not log exception details containing the message or the reset token.
   // Keep responses indistinguishable for known and unknown accounts.
   return back()->with('success','إذا كان البريد مرتبطاً بحساب نشط، فستصلك رسالة استعادة كلمة المرور.');
  }
  return back()->with('success','إذا كان البريد مرتبطاً بحساب نشط، فستصلك رسالة استعادة كلمة المرور.');
 }
 public function form(Request $request,string $token){
  return response()->view('auth.reset-password',['token'=>$token,'email'=>$request->query('email')])->header('Cache-Control','no-store')->header('Referrer-Policy','no-referrer');
 }
 public function reset(Request $request){
  $data=$request->validate(['token'=>'required|string|max:255','email'=>'required|email|max:255','password'=>'required|string|min:8|max:72|confirmed']);
  if(strlen($data['password'])>72)throw ValidationException::withMessages(['password'=>'كلمة المرور طويلة جداً.']);
  $status=Password::reset($data+['is_active'=>true],function(User $user,string $password){
   $user->forceFill(['password'=>Hash::make($password),'remember_token'=>Str::random(60)])->save();
   event(new PasswordReset($user));
  });
  if($status!==Password::PASSWORD_RESET){
   throw ValidationException::withMessages(['email'=>'رابط الاستعادة غير صالح أو انتهت صلاحيته. اطلب رابطاً جديداً.']);
  }
  $request->session()->invalidate();$request->session()->regenerateToken();
  return redirect()->route('login')->with('success','تم تغيير كلمة المرور. سجّل الدخول بكلمة المرور الجديدة.');
 }
}
