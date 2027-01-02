<?php
namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountSecurityTest extends TestCase {
 use RefreshDatabase;
 private function account(bool $active=true):User {
  $this->seed();
  return User::create(['name'=>'Participant','email'=>'person@example.test','password'=>'original-pass','role_id'=>Role::where('slug','participant')->value('id'),'is_active'=>$active]);
 }
 public function test_recovery_token_changes_password_once():void {
  $user=$this->account();
  $token=Password::broker()->createToken($user);
  $this->get(route('password.reset',['token'=>$token,'email'=>$user->email]))->assertOk()->assertHeader('Referrer-Policy','no-referrer');
  $payload=['email'=>$user->email,'token'=>$token,'password'=>'replacement-pass','password_confirmation'=>'replacement-pass'];
  $this->post(route('password.update'),$payload)->assertRedirect(route('login'));
  $this->assertTrue(Hash::check('replacement-pass',$user->fresh()->password));
  $this->assertDatabaseMissing('password_reset_tokens',['email'=>$user->email]);
  $this->post(route('password.update'),$payload)->assertSessionHasErrors('email');
 }
 public function test_expired_tokens_and_inactive_accounts_are_rejected():void {
  $user=$this->account();
  $token=Password::broker()->createToken($user);
  $payload=['email'=>$user->email,'token'=>$token,'password'=>'replacement-pass','password_confirmation'=>'replacement-pass'];
  $this->travel(61)->minutes();
  $this->post(route('password.update'),$payload)->assertSessionHasErrors('email');
  $this->travelBack();
  $user->update(['is_active'=>false]);
  $payload['token']=Password::broker()->createToken($user);
  $this->post(route('password.update'),$payload)->assertSessionHasErrors('email');
  $this->assertTrue(Hash::check('original-pass',$user->fresh()->password));
 }
 public function test_recovery_request_uses_generic_success_message():void {
  $user=$this->account();
  config(['mail.default'=>'array']);
  $this->post(route('password.email'),['email'=>$user->email])->assertSessionHas('success');
  $this->assertDatabaseHas('password_reset_tokens',['email'=>$user->email]);
  $this->post(route('password.email'),['email'=>'unknown@example.test'])->assertSessionHas('success','إذا كان البريد مرتبطاً بحساب نشط، فستصلك رسالة استعادة كلمة المرور.');
 }
 public function test_sensitive_profile_changes_require_current_password():void {
  $user=$this->account();
  Password::broker()->createToken($user);
  $payload=['name'=>'Participant','email'=>'changed@example.test','password'=>'replacement-pass','password_confirmation'=>'replacement-pass'];
  $this->actingAs($user)->put(route('profile.update'),$payload)->assertSessionHasErrors('current_password');
  $this->assertSame('person@example.test',$user->fresh()->email);
  $this->put(route('profile.update'),$payload+['current_password'=>'original-pass'])->assertRedirect();
  $this->assertSame('changed@example.test',$user->fresh()->email);
  $this->assertTrue(Hash::check('replacement-pass',$user->fresh()->password));
  $this->assertDatabaseMissing('password_reset_tokens',['email'=>'person@example.test']);
 }
}
