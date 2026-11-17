<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Console\Command;
use App\Models\Role;
use App\Models\User;
Artisan::command('evently:admin',function(){
 $name=$this->ask('اسم المدير');$email=$this->ask('البريد الإلكتروني');$password=$this->secret('كلمة المرور (12 محرفاً على الأقل)');
 $v=Validator::make(compact('name','email','password'),['name'=>'required|string|max:120','email'=>'required|email|max:255',
 'password'=>'required|string|min:12']);
 if($v->fails()){$this->error($v->errors()->first());return Command::FAILURE;}
 $admin=Role::firstOrCreate(['slug'=>'admin'],['name'=>'مدير النظام']);
 $user=User::updateOrCreate(['email'=>$email],['name'=>$name,'role_id'=>$admin->id,'password'=>Hash::make($password),'is_active'=>true]);
 $this->info('تم إعداد حساب المدير: '.$user->email);
 return Command::SUCCESS;
})->purpose('إنشاء حساب مدير إدارة Evently بأمان');
