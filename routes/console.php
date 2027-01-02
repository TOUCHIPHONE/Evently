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


Artisan::command('evently:notify-certificates', function () {
    $count = 0;
    \App\Models\Registration::query()
        ->where('status', 'confirmed')
        ->whereHas('event', fn ($q) => $q->where('ends_at', '<=', now())->where('status', '!=', 'cancelled'))
        ->with(['event.sessions', 'attendance'])
        ->orderBy('id')
        ->chunkById(100, function ($registrations) use (&$count) {
            foreach ($registrations as $registration) {
                if (!$registration->eligible()) {
                    continue;
                }

                $body = 'يمكنك تنزيل شهادة «'.$registration->event->title
                    .'» من صفحة شهاداتي. رقم التسجيل: '.$registration->id;

                $notice = \App\Models\Notice::firstOrCreate([
                    'user_id' => $registration->user_id,
                    'title' => 'شهادة مشاركة متاحة',
                    'body' => $body,
                ]);

                if ($notice->wasRecentlyCreated) {
                    $count++;
                }
            }
        });
    $this->info('عدد إشعارات الشهادات الجديدة: '.$count);
})->purpose('إشعار المشاركين الذين استوفوا شروط الشهادة بعد انتهاء الفعالية');

Artisan::command('evently:external-reminders',function(){
 $accepted=app(\App\Services\ExternalReminderService::class)->dispatch();
 $this->info('عدد التذكيرات المقبولة لدى مزود الخدمة: '.$accepted);
})->purpose('إرسال تذكيرات اختيارية للفعاليات المحجوزة خلال 24 ساعة');

\Illuminate\Support\Facades\Schedule::command('evently:external-reminders')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('evently:backup-db',function(){
 try{
  $name=app(\App\Services\DatabaseBackupService::class)->run();
  $this->info('تم إنشاء النسخة المشفرة: '.$name);
  return Command::SUCCESS;
 }catch(\Throwable $e){
  $this->error('تعذر إنشاء النسخة المشفرة. تحقق من الإعدادات وصلاحيات أداة النسخ.');
  return Command::FAILURE;
 }
})->purpose('نسخ قاعدة البيانات إلى ملف مشفر خارج المجلد العام');

\Illuminate\Support\Facades\Schedule::command('evently:backup-db')->dailyAt('02:00')->timezone(config('app.timezone'))->when(fn()=>config('evently_backup.enabled'))->withoutOverlapping(30);
