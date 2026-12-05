<?php
namespace Tests\Feature;
use Tests\TestCase;use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;use App\Models\Role;use App\Models\Category;use App\Models\Event;use App\Models\Registration;use App\Models\Attendance;
class EventlyFlowTest extends TestCase {
 use RefreshDatabase;
 protected User $admin;protected User $participant;protected Event $event;
 protected function setUp():void {parent::setUp();$this->seed();
  $this->admin=User::create(['name'=>'Admin','email'=>'admin@example.org','password'=>'secure-password','role_id'=>Role::where('slug','admin')->first()->id]);
  $this->participant=User::create(['name'=>'Student','email'=>'student@example.org','password'=>'secure-password','role_id'=>Role::where('slug','participant')->first()->id]);
  $starts=now()->addDays(4);$ends=$starts->copy()->addHours(3);
  $this->event=Event::create(['created_by'=>$this->admin->id,'category_id'=>Category::first()->id,'title'=>'Laravel Workshop','slug'=>'test-workshop','type'=>'workshop',
    'description'=>'A valid workshop description long enough','location'=>'University Hall','capacity'=>1,'status'=>'published','certificate_threshold'=>100,
    'starts_at'=>$starts,'ends_at'=>$ends,'registration_ends_at'=>$starts->copy()->subHour(),'cancellation_ends_at'=>$starts->copy()->subHours(3)]);
  $this->event->sessions()->create(['title'=>'Main','starts_at'=>$starts,'ends_at'=>$ends]);
 }
 public function test_participant_can_book_once_and_capacity_cannot_overflow():void{
  $this->actingAs($this->participant)->post(route('events.register',$this->event))->assertRedirect(route('my.registrations'));
  $this->assertDatabaseCount('registrations',1);
  $this->actingAs($this->participant)->post(route('events.register',$this->event))->assertSessionHasErrors('event');
  $another=User::create(['name'=>'Another','email'=>'another@example.org','password'=>'secure-password','role_id'=>$this->participant->role_id]);
  $this->actingAs($another)->post(route('events.register',$this->event))->assertSessionHasErrors('event');
  $this->assertDatabaseCount('registrations',1);
 }
 public function test_only_admin_can_create_events():void{
  $this->actingAs($this->participant)->get(route('admin.events.create'))->assertForbidden();
  $this->actingAs($this->admin)->get(route('admin.events.create'))->assertOk();
 }
 public function test_ticket_qr_is_private_and_cancellation_revokes_registration():void{
  $this->actingAs($this->participant)->post(route('events.register',$this->event));
  $reg=Registration::firstOrFail();
  $this->actingAs($this->admin)->get(route('tickets.qr',$reg))->assertOk()->assertHeader('Content-Type','image/svg+xml');
  $another=User::create(['name'=>'Another','email'=>'another@example.org','password'=>'secure-password','role_id'=>$this->participant->role_id]);
  $this->actingAs($another)->get(route('tickets.qr',$reg))->assertForbidden();
  $this->actingAs($this->participant)->delete(route('registrations.cancel',$reg))->assertRedirect();
  $this->assertDatabaseHas('registrations',['id'=>$reg->id,'status'=>'cancelled']);
  $this->actingAs($this->participant)->get(route('tickets.qr',$reg))->assertNotFound();
 }
 public function test_double_checkin_is_prevented():void{
  $this->actingAs($this->participant)->post(route('events.register',$this->event));
  $reg=Registration::firstOrFail();$session=$this->event->sessions()->first();
  $session->update(['starts_at'=>now()->subMinutes(10),'ends_at'=>now()->addMinutes(60)]);
  $data=['token'=>$reg->token(),'event_session_id'=>$session->id];
  $this->actingAs($this->admin)->post(route('checkin.store'),$data)->assertSessionHas('success');
  $this->actingAs($this->admin)->post(route('checkin.store'),$data)->assertSessionHas('info');
  $this->assertDatabaseCount('attendances',1);
 }
 public function test_cancellation_then_rebooking_replaces_ticket_secret():void{
  $this->actingAs($this->participant)->post(route('events.register',$this->event));
  $reg=Registration::firstOrFail();$oldToken=$reg->token();
  $this->actingAs($this->participant)->delete(route('registrations.cancel',$reg));
  $this->actingAs($this->participant)->post(route('events.register',$this->event))->assertRedirect(route('my.registrations'));
  $reg->refresh();$this->assertNotSame($oldToken,$reg->token());
  $this->assertDatabaseCount('registrations',1);
  $this->assertDatabaseMissing('registrations',['ticket_hash'=>hash('sha256',$oldToken)]);
 }
 public function test_checkin_requires_assigned_organizer():void{
  $this->actingAs($this->participant)->post(route('events.register',$this->event));
  $reg=Registration::firstOrFail();$session=$this->event->sessions()->first();
  $organizer=User::create(['name'=>'Organizer','email'=>'organizer@example.org','password'=>'secure-password','role_id'=>Role::where('slug','organizer')->first()->id]);
  $this->actingAs($organizer)->get(route('checkin.form',['token'=>$reg->token()]))->assertForbidden();
  $this->event->organizers()->attach($organizer);
  $this->actingAs($organizer)->get(route('checkin.form',['token'=>$reg->token()]))->assertOk();
 }

 public function test_manual_checkin_is_authorized_and_cannot_duplicate_qr():void{
  $this->actingAs($this->participant)->post(route('events.register',$this->event));
  $reg=Registration::firstOrFail();$session=$this->event->sessions()->first();
  $session->update(['starts_at'=>now()->subMinutes(10),'ends_at'=>now()->addHour()]);
  $data=['event_session_id'=>$session->id];
  $this->actingAs($this->participant)->post(route('checkin.manual',$reg),$data)->assertForbidden();
  $organizer=User::create(['name'=>'Other organizer','email'=>'org-manual@example.org','password'=>'secure-password','role_id'=>Role::where('slug','organizer')->first()->id]);
  $this->actingAs($organizer)->get(route('checkin.form',['event_id'=>$this->event->id]))->assertForbidden();
  $this->actingAs($organizer)->post(route('checkin.manual',$reg),$data)->assertForbidden();
  $this->event->organizers()->attach($organizer);
  $this->actingAs($organizer)->get(route('checkin.form',['event_id'=>$this->event->id]))->assertOk()->assertSee('موافقة على الحضور');
  $this->actingAs($organizer)->post(route('checkin.manual',$reg),$data)->assertSessionHas('success');
  $this->actingAs($this->admin)->post(route('checkin.manual',$reg),$data)->assertSessionHas('info');
  $this->actingAs($this->admin)->post(route('checkin.store'),$data+['token'=>$reg->token()])->assertSessionHas('info');
  $this->assertDatabaseCount('attendances',1);
  $this->assertDatabaseHas('attendances',['registration_id'=>$reg->id,'checked_in_by'=>$organizer->id]);
 }
 public function test_manual_checkin_rejects_early_and_cancelled_registrations():void{
  $this->actingAs($this->participant)->post(route('events.register',$this->event));
  $reg=Registration::firstOrFail();$session=$this->event->sessions()->first();
  $data=['event_session_id'=>$session->id];
  $this->actingAs($this->admin)->post(route('checkin.manual',$reg),$data)->assertSessionHasErrors('event_session_id');
  $reg->update(['status'=>'cancelled']);
  $session->update(['starts_at'=>now()->subMinute(),'ends_at'=>now()->addHour()]);
  $this->actingAs($this->admin)->post(route('checkin.manual',$reg),$data)->assertSessionHasErrors('registration');
  $this->assertDatabaseCount('attendances',0);
 }
}
