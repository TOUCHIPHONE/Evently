<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Event;use App\Models\Category;use App\Models\User;
use Illuminate\Support\Str;
class DemoSeeder extends Seeder {
 public function run():void {
  $admin=User::whereHas('role',fn($q)=>$q->where('slug','admin'))->first();
  if(!$admin){$this->command?->warn('أنشئ حساب المدير أولاً: php artisan evently:admin');return;}
  foreach([
   ['ورشة تصميم واجهات المستخدم الحديثة','workshop','التصميم','تعلّم مبادئ التصميم المريح، بناء الأنظمة البصرية، واستخدام المكوّنات.',2,55,'قاعة الابتكار - الجامعة'],
   ['دورة أساسيات تطوير الويب','course','البرمجة','برنامج عملي لبناء صفحات ويب تفاعلية باستخدام HTML وCSS وJavaScript.',6,80,'مختبر الحاسوب - المركز التقني'],
   ['ملتقى الإبداع والابتكار الطلابي','event','التقنية','لقاء تفاعلي يستعرض مشاريع الشباب والأفكار الجديدة في التكنولوجيا.',10,120,'القاعة الكبرى - الجامعة']
  ] as [$title,$type,$category,$description,$days,$capacity,$location]){
   $c=Category::where('name',$category)->firstOrFail();$slug='demo-'.md5($title);
   $starts=now()->addDays($days)->startOfHour()->addHours(2);$ends=$starts->copy()->addHours(3);
   $event=Event::firstOrCreate(['slug'=>$slug],['created_by'=>$admin->id,'category_id'=>$c->id,'title'=>$title,'type'=>$type,
    'excerpt'=>'تجربة عملية تلهمك وتوسّع آفاقك. سجّل الآن وكن جزءًا منها.','description'=>$description.'\nسيحصل المشاركون المستحقون على شهادة مشاركة.','location'=>$location,
    'capacity'=>$capacity,'certificate_threshold'=>100,'status'=>'published','starts_at'=>$starts,'ends_at'=>$ends,
    'registration_ends_at'=>$starts->copy()->subHour(),'cancellation_ends_at'=>$starts->copy()->subHours(2)]);
   if(!$event->sessions()->exists())$event->sessions()->create(['title'=>'الجلسة الرئيسية','starts_at'=>$starts,'ends_at'=>$ends]);
  }
  $this->command?->info('تمت إضافة 3 فعاليات تجريبية (لا تنشئ مستخدمين وهميين).');
 }
}
