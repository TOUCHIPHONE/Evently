<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventQuiz;
use App\Models\Registration;
use App\Models\Role;
use App\Models\User;
use App\Models\LearningMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;
class EventlyLearningQuizTest extends TestCase {
 use RefreshDatabase;
 private function fixture():array {
  $this->seed();
  $admin=User::create(['name'=>'Admin','email'=>'admin@example.test','password'=>'test-password','role_id'=>Role::where('slug','admin')->value('id')]);
  $participant=Role::where('slug','participant')->value('id');
  $member=User::create(['name'=>'Member','email'=>'member@example.test','password'=>'test-password','role_id'=>$participant]);
  $outsider=User::create(['name'=>'Other','email'=>'other@example.test','password'=>'test-password','role_id'=>$participant]);
  $event=Event::create(['created_by'=>$admin->id,'category_id'=>Category::first()->id,'title'=>'Course','slug'=>'course-test','type'=>'course','excerpt'=>'Test course','description'=>'Description','location'=>'Campus','capacity'=>20,'certificate_threshold'=>100,'status'=>'published','starts_at'=>now()->subHour(),'ends_at'=>now()->addHour(),'registration_ends_at'=>now()->subHours(2),'cancellation_ends_at'=>now()->subHours(3)]);
  $registration=Registration::create(['user_id'=>$member->id,'event_id'=>$event->id,'status'=>'confirmed','ticket_hash'=>hash('sha256','sample-ticket'),'ticket_secret_encrypted'=>Crypt::encryptString('sample-ticket')]);
  $quiz=EventQuiz::create(['event_id'=>$event->id,'title'=>'Quiz test','duration_minutes'=>5,'pass_percent'=>60,'questions'=>[['prompt'=>'Question one','options'=>['Yes','No'],'correct'=>0],['prompt'=>'Question two','options'=>['Yes','No'],'correct'=>1]]]);
  return [$admin,$member,$outsider,$event,$quiz,$registration];
 }
 public function test_quiz_requires_registration_and_grades_once():void {
  [$admin,$member,$outsider,$event,$quiz,$registration]=$this->fixture();
  $this->actingAs($outsider)->get(route('quizzes.show',$quiz))->assertNotFound();
  $this->actingAs($outsider)->post(route('quizzes.start',$quiz))->assertNotFound();
  $this->actingAs($member)->get(route('admin.quizzes.index'))->assertForbidden();
  $this->get(route('quizzes.show',$quiz))->assertOk()->assertDontSee('Question one');
  $this->post(route('quizzes.start',$quiz))->assertRedirect(route('quizzes.show',$quiz));
  $this->get(route('quizzes.show',$quiz))->assertOk()->assertSee('Question one');
  $this->post(route('quizzes.submit',$quiz),['answers'=>[0,1]])->assertRedirect(route('quizzes.show',$quiz));
  $this->assertDatabaseHas('quiz_attempts',['registration_id'=>$registration->id,'score'=>100,'passed'=>true]);
  $this->post(route('quizzes.start',$quiz))->assertRedirect();
  $this->post(route('quizzes.submit',$quiz),['answers'=>[1,0]])->assertRedirect();
  $this->assertDatabaseCount('quiz_attempts',1);
  $this->assertDatabaseHas('quiz_attempts',['registration_id'=>$registration->id,'score'=>100]);
 }
 public function test_deadline_is_enforced_on_server():void {
  [$admin,$member,$outsider,$event,$quiz,$registration]=$this->fixture();
  $this->actingAs($member)->post(route('quizzes.start',$quiz))->assertRedirect();
  $this->travel(6)->minutes();
  $this->post(route('quizzes.submit',$quiz),['answers'=>[0,1]])->assertRedirect();
  $this->assertDatabaseHas('quiz_attempts',['registration_id'=>$registration->id,'score'=>0,'passed'=>false]);
 }
 public function test_learning_library_is_scoped_to_confirmed_registration():void {
  [$admin,$member,$outsider,$event]=$this->fixture();
  LearningMaterial::create(['event_id'=>$event->id,'title'=>'Private lecture','content'=>'Only for enrolled students']);
  $this->actingAs($outsider)->get(route('learning.participant'))->assertOk()->assertDontSee('Private lecture');
  $this->actingAs($member)->get(route('learning.participant'))->assertOk()->assertSee('Private lecture');
  $this->post(route('admin.learning.store'),['event_id'=>$event->id,'title'=>'Forbidden','content'=>'Test'])->assertForbidden();
 }

 public function test_required_quizzes_gate_new_certificates_but_preserve_previous_ones():void {
  [$admin,$member,$outsider,$event,$quiz,$registration]=$this->fixture();
  $event->update(['ends_at'=>now()->subMinutes(10)]);
  $session=$event->sessions()->create(['title'=>'Session','starts_at'=>now()->subHour(),'ends_at'=>now()->subMinutes(10)]);
  $registration->attendance()->create(['event_session_id'=>$session->id,'checked_in_by'=>$admin->id,'checked_in_at'=>now()->subMinutes(30)]);
  $this->assertTrue($registration->fresh()->eligible());
  $quiz->update(['required_for_certificate'=>true]);
  $this->assertFalse($registration->fresh()->eligible());
  $attempt=$quiz->attempts()->create(['registration_id'=>$registration->id,'deadline_at'=>now()->addMinutes(5),'submitted_at'=>now(),'score'=>50,'passed'=>false]);
  $this->assertFalse($registration->fresh()->eligible());
  $attempt->update(['score'=>100,'passed'=>true]);
  $this->assertTrue($registration->fresh()->eligible());
  $registration->certificate()->create(['number'=>'EV-TEST-0001','verification_code'=>str_repeat('a',48),'issued_at'=>now()]);
  $second=EventQuiz::create(['event_id'=>$event->id,'title'=>'New required quiz','duration_minutes'=>5,'pass_percent'=>60,'questions'=>[['prompt'=>'New question','options'=>['Yes','No'],'correct'=>0]],'required_for_certificate'=>true]);
  $this->assertFalse($registration->fresh()->passedRequiredQuizzes());
  $this->assertTrue($registration->fresh()->eligible());
 }
 public function test_reward_thresholds_and_progress():void {
  $expected=[0=>'مبتدئ',2=>'مبتدئ',3=>'برونزي',5=>'فضي',10=>'ذهبي',20=>'ماسي',21=>'ماسي'];
  foreach($expected as $count=>$level){
   $rewards=\App\Services\ParticipantRewards::forCompleted($count);
   $this->assertSame($level,$rewards['current']['title']);
   $this->assertSame($count*100,$rewards['points']);
  }
  $rewards=\App\Services\ParticipantRewards::forCompleted(4);
  $this->assertSame(50,$rewards['progress']);
  $this->assertSame(1,$rewards['remaining']);
  $this->assertNull(\App\Services\ParticipantRewards::forCompleted(20)['next']);
 }

 public function test_academic_directory_admin_only_and_assignments():void {
  [$admin,$member,$outsider,$event]=$this->fixture();
  $this->actingAs($member)->get(route('admin.academic.index'))->assertForbidden();
  $this->post(route('admin.academic.university'),['name'=>'University Test'])->assertForbidden();
  $this->actingAs($admin)->post(route('admin.academic.university'),['name'=>'University Test'])->assertRedirect();
  $university=\Illuminate\Support\Facades\DB::table('universities')->where('name','University Test')->value('id');
  $this->post(route('admin.academic.college'),['university_id'=>$university,'name'=>'College Test'])->assertRedirect();
  $college=\Illuminate\Support\Facades\DB::table('colleges')->where('name','College Test')->value('id');
  $this->post(route('admin.academic.department'),['college_id'=>$college,'name'=>'Department Test'])->assertRedirect();
  $department=\Illuminate\Support\Facades\DB::table('academic_departments')->where('name','Department Test')->value('id');
  $this->post(route('admin.academic.trainer'),['name'=>'Trainer Test','specialty'=>'IT'])->assertRedirect();
  $trainer=\Illuminate\Support\Facades\DB::table('trainers')->where('name','Trainer Test')->value('id');
  $this->put(route('admin.academic.event',$event),['trainer_id'=>$trainer,'academic_department_id'=>$department])->assertRedirect();
  $this->assertDatabaseHas('events',['id'=>$event->id,'trainer_id'=>$trainer,'academic_department_id'=>$department]);
  $this->put(route('admin.academic.participant',$member),['academic_department_id'=>$department,'student_number'=>'ST-PRIVATE-001','study_year'=>2])->assertRedirect();
  $this->assertDatabaseHas('academic_profiles',['user_id'=>$member->id,'academic_department_id'=>$department,'student_number'=>'ST-PRIVATE-001']);
  $this->put(route('admin.academic.participant',$admin),['academic_department_id'=>$department,'student_number'=>'ST-002','study_year'=>1])->assertForbidden();
  $this->put(route('admin.academic.participant',$outsider),['academic_department_id'=>$department,'student_number'=>'ST-PRIVATE-001','study_year'=>1])->assertSessionHasErrors('student_number');
  $this->get(route('admin.academic.index'))->assertOk()->assertSee('Department Test')->assertSee('ST-PRIVATE-001');
  $this->actingAs($outsider)->get(route('events.show',$event->slug))->assertOk()->assertSee('Trainer Test')->assertSee('Department Test')->assertDontSee('ST-PRIVATE-001');
 }

 public function test_ai_disabled_by_default_and_consent_required():void {
  [$admin,$member]=$this->fixture();
  config(['evently_ai.enabled'=>false,'evently_ai.key'=>'','evently_ai.model'=>'']);
  \Illuminate\Support\Facades\Http::fake();
  $this->actingAs($member)->get(route('ai.index'))->assertOk();
  $this->post(route('ai.generate'),['task'=>'summary','source'=>'Lecture text','consent'=>'1'])->assertStatus(503);
  $this->post(route('ai.generate'),['task'=>'summary','source'=>'Lecture text'])->assertSessionHasErrors('consent');
  \Illuminate\Support\Facades\Http::assertNothingSent();
 }
 public function test_ai_requires_role_and_sends_only_consented_content():void {
  [$admin,$member]=$this->fixture();
  config(['evently_ai.enabled'=>true,'evently_ai.key'=>'test-placeholder','evently_ai.model'=>'test-model']);
  \Illuminate\Support\Facades\Http::preventStrayRequests();
  \Illuminate\Support\Facades\Http::fake(['https://api.openai.com/v1/chat/completions'=>\Illuminate\Support\Facades\Http::response(['choices'=>[['message'=>['content'=>'<script>alert(1)</script>']]]],200)]);
  $this->actingAs($member)->get(route('admin.ai.index'))->assertForbidden();
  $this->post(route('ai.generate'),['task'=>'quiz','source'=>'Lecture text','consent'=>'1'])->assertSessionHasErrors('task');
  \Illuminate\Support\Facades\Http::assertNothingSent();
  $this->post(route('ai.generate'),['task'=>'summary','source'=>'Lecture text','consent'=>'1'])->assertOk()->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>',false);
  \Illuminate\Support\Facades\Http::assertSent(fn($req)=>$req->url()==='https://api.openai.com/v1/chat/completions' && $req['messages'][1]['content']==='Lecture text' && $req['store']===false);
  $this->actingAs($admin)->post(route('admin.ai.generate'),['task'=>'analytics','source'=>'ignore this','consent'=>'1'])->assertOk();
  \Illuminate\Support\Facades\Http::assertSent(function($req){
   $stats=json_decode($req['messages'][1]['content'],true);
   return is_array($stats) && array_keys($stats)===['published_events','workshops','courses','confirmed_registrations'];
  });
 }

 public function test_external_reminders_require_consent_verified_channel_and_do_not_duplicate():void {
  [$admin,$member,$outsider,$event,$quiz,$registration]=$this->fixture();
  $event->update(['starts_at'=>now()->addHours(12),'ends_at'=>now()->addHours(13)]);
  config(['evently_channels.telegram'=>['enabled'=>true,'token'=>'123456:fake_token','secret'=>'test-secret','username'=>'TestBot']]);
  \Illuminate\Support\Facades\Http::preventStrayRequests();
  \Illuminate\Support\Facades\Http::fake(['https://api.telegram.org/*'=>\Illuminate\Support\Facades\Http::response(['ok'=>true],200)]);
  $this->actingAs($member)->post(route('channels.link','telegram'),[])->assertSessionHasErrors('consent');
  $this->post(route('channels.link','telegram'),['consent'=>'1'])->assertRedirect();
  $code=session('channel_code');
  $this->assertNotEmpty($code);
  $payload=['message'=>['chat'=>['type'=>'private','id'=>12345678],'text'=>'/start '.$code]];
  $this->postJson('/webhooks/telegram',$payload)->assertForbidden();
  $this->postJson('/webhooks/telegram',$payload,['X-Telegram-Bot-Api-Secret-Token'=>'test-secret'])->assertOk();
  $channel=\App\Models\NotificationChannel::where('user_id',$member->id)->firstOrFail();
  $this->assertSame('12345678',$channel->destination);
  $this->assertNull($channel->link_hash);
  $this->assertNotNull($channel->enabled_at);
  $this->assertNotSame('12345678',$channel->getRawOriginal('destination'));
  $service=app(\App\Services\ExternalReminderService::class);
  $this->assertSame(1,$service->dispatch());
  $this->assertSame(0,$service->dispatch());
  \Illuminate\Support\Facades\Http::assertSentCount(1);
  $this->assertDatabaseHas('external_reminder_deliveries',['registration_id'=>$registration->id,'channel'=>'telegram','status'=>'accepted']);
  $this->delete(route('channels.unlink','telegram'))->assertRedirect();
  $this->assertDatabaseMissing('notification_channels',['user_id'=>$member->id,'channel'=>'telegram']);
 }
 public function test_whatsapp_signed_webhook_only_binds_matching_business_number():void {
  [$admin,$member]=$this->fixture();
  config(['evently_channels.whatsapp'=>['enabled'=>true,'token'=>'fake','app_secret'=>'app-test','verify_token'=>'verify-test','phone_id'=>'1234','number'=>'9647000000000','version'=>'v27.0','template'=>'evently_reminder','language'=>'ar']]);
  $this->actingAs($member)->post(route('channels.link','whatsapp'),['consent'=>'1'])->assertRedirect();
  $code=session('channel_code');
  $make=function($phoneId)use($code){return json_encode(['entry'=>[['changes'=>[['field'=>'messages','value'=>['metadata'=>['phone_number_id'=>$phoneId],'messages'=>[['from'=>'9647111111111','text'=>['body'=>'EVENTLY '.$code]]]]]]]]]);};
  $raw=$make('1234');
  $this->call('POST','/webhooks/whatsapp',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_X_HUB_SIGNATURE_256'=>'sha256=invalid'],$raw)->assertForbidden();
  $raw=$make('9999');
  $this->call('POST','/webhooks/whatsapp',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_X_HUB_SIGNATURE_256'=>'sha256='.hash_hmac('sha256',$raw,'app-test')],$raw)->assertOk();
  $this->assertNull(\App\Models\NotificationChannel::firstOrFail()->enabled_at);
  $raw=$make('1234');
  $this->call('POST','/webhooks/whatsapp',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_X_HUB_SIGNATURE_256'=>'sha256='.hash_hmac('sha256',$raw,'app-test')],$raw)->assertOk();
  $this->assertSame('9647111111111',\App\Models\NotificationChannel::firstOrFail()->destination);
 }

 public function test_paid_booking_requires_admin_verified_payment_and_capacity():void {
  [$admin,$member,$outsider,$event,$quiz,$registration]=$this->fixture();
  $event=Event::create(['created_by'=>$admin->id,'category_id'=>$event->category_id,'title'=>'Paid course','slug'=>'paid-course-test','type'=>'course','excerpt'=>'Paid course','description'=>'Paid course description','location'=>'Campus','capacity'=>1,'certificate_threshold'=>100,'status'=>'published','starts_at'=>now()->addDays(3),'ends_at'=>now()->addDays(3)->addHour(),'registration_ends_at'=>now()->addDays(2),'cancellation_ends_at'=>now()->addDay()]);
  $this->actingAs($member)->put(route('admin.payments.price',$event),['price_iqd'=>25000])->assertForbidden();
  $this->actingAs($admin)->put(route('admin.payments.price',$event),['price_iqd'=>25000])->assertRedirect();
  $this->actingAs($member)->post(route('events.register',$event))->assertSessionHasErrors('event');
  $this->post(route('payments.request',$event),['amount_iqd'=>1])->assertRedirect(route('payments.index'));
  $order=\App\Models\PaymentOrder::where('event_id',$event->id)->where('user_id',$member->id)->firstOrFail();
  $this->assertSame(25000,$order->amount_iqd);
  $this->assertDatabaseMissing('registrations',['event_id'=>$event->id,'user_id'=>$member->id]);
  $payload=['receipt_reference'=>'MANUAL-001','received_amount_iqd'=>25000,'verified'=>'1'];
  $this->post(route('admin.payments.confirm',$order),$payload)->assertForbidden();
  $this->actingAs($outsider)->post(route('payments.request',$event))->assertRedirect();
  $other=\App\Models\PaymentOrder::where('event_id',$event->id)->where('user_id',$outsider->id)->firstOrFail();
  $this->actingAs($admin)->put(route('admin.payments.price',$event),['price_iqd'=>1])->assertSessionHasErrors('price_iqd');
  $this->post(route('admin.payments.confirm',$order),array_replace($payload,['received_amount_iqd'=>1]))->assertSessionHasErrors('received_amount_iqd');
  $this->post(route('admin.payments.confirm',$order),$payload)->assertRedirect();
  $this->assertDatabaseHas('payment_orders',['id'=>$order->id,'status'=>'paid','verified_by'=>$admin->id]);
  $this->assertDatabaseHas('registrations',['event_id'=>$event->id,'user_id'=>$member->id,'status'=>'confirmed']);
  $this->post(route('admin.payments.confirm',$order),$payload)->assertSessionHasErrors('payment');
  $this->post(route('admin.payments.confirm',$other),array_replace($payload,['receipt_reference'=>'MANUAL-002']))->assertSessionHasErrors('payment');
  $this->assertDatabaseHas('payment_orders',['id'=>$other->id,'status'=>'pending']);
  $this->assertSame(1,$event->registrations()->count());
  $paidRegistration=Registration::findOrFail($order->fresh()->registration_id);
  $this->actingAs($member)->delete(route('registrations.cancel',$paidRegistration))->assertSessionHasErrors('registration');
  $this->assertSame('confirmed',$paidRegistration->fresh()->status);
 }

 public function test_ocr_serial_parser_and_authorized_certificate_matching():void {
  [$admin,$member,$outsider,$event,$quiz,$registration]=$this->fixture();
  $number='EV-2027-ABC123XYZ';
  $certificate=\App\Models\Certificate::create(['registration_id'=>$registration->id,'number'=>$number,'verification_code'=>str_repeat('x',48),'issued_at'=>now()]);
  $service=new \App\Services\CertificateOcr();
  $this->assertSame([$number],$service->extractNumbers("Certificate EV – 2027 – abc123xyz\n".$number));
  config(['evently_ocr.enabled'=>false]);
  $this->actingAs($member)->get(route('certificates.ocr'))->assertOk();
  $this->post(route('certificates.ocr.scan'))->assertStatus(503);
  config(['evently_ocr.enabled'=>true]);
  $this->mock(\App\Services\CertificateOcr::class,function($mock)use($number){
   $mock->shouldReceive('enabled')->andReturn(true);
   $mock->shouldReceive('read')->andReturn([$number]);
  });
  $image=fn()=>\Illuminate\Http\UploadedFile::fake()->image('certificate.png',200,200);
  $this->post(route('certificates.ocr.scan'),['image'=>$image()])->assertOk()->assertSee($number)->assertSee(route('certificates.verify',$certificate->verification_code));
  $this->actingAs($outsider)->post(route('certificates.ocr.scan'),['image'=>$image()])->assertOk()->assertDontSee($number)->assertDontSee($certificate->verification_code);
  $certificate->update(['revoked_at'=>now()]);
  $this->actingAs($admin)->post(route('certificates.ocr.scan'),['image'=>$image()])->assertOk()->assertSee($number)->assertSee('الشهادة ملغاة')->assertDontSee($certificate->verification_code);
 }
 public function test_english_event_details_preserve_database_content():void {
  [$admin,$member,$outsider,$event]=$this->fixture();
  $this->withSession(['evently_locale'=>'en'])->get(route('events.show',$event->slug))->assertOk()->assertSee('Participation information')->assertSee('Session schedule')->assertSee('Test course');
 }
}
