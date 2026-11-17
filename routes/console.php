<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Console\Command;
use App\Models\Role;
use App\Models\User;
use App\Models\{EventReminder,Notice};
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

Artisan::command('evently:send-reminders', function () {
 $reminders=EventReminder::with('event')->whereNull('sent_at')->where('send_at','<=',now())->get();
 foreach($reminders as $reminder){ Notice::create(['user_id'=>$reminder->user_id,'title'=>'تذكير بموعد الفعالية','body'=>'تبدأ فعالية «'.$reminder->event->title.'» بتاريخ '.$reminder->event->starts_at->format('Y/m/d h:i A')]); $reminder->update(['sent_at'=>now()]); }
 $this->info('تم إرسال '.$reminders->count().' تذكير.');
})->purpose('إرسال تذكيرات الفعاليات التي اقترب موعدها');
