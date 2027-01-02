<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Role;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventlyProTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $participant;
    protected User $organizer;
    protected Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'pro-admin@example.org',
            'password' => 'secure-password',
            'role_id' => Role::where('slug', 'admin')->firstOrFail()->id,
        ]);
        $this->participant = User::create([
            'name' => 'Participant', 'email' => 'pro-student@example.org',
            'password' => 'secure-password',
            'role_id' => Role::where('slug', 'participant')->firstOrFail()->id,
        ]);
        $this->organizer = User::create([
            'name' => 'Organizer', 'email' => 'pro-organizer@example.org',
            'password' => 'secure-password',
            'role_id' => Role::where('slug', 'organizer')->firstOrFail()->id,
        ]);

        $start = now()->addDay()->startOfHour();
        $this->event = Event::create([
            'created_by' => $this->admin->id,
            'category_id' => Category::firstOrFail()->id,
            'title' => 'Evently Pro workshop', 'slug' => 'evently-pro-test',
            'type' => 'workshop', 'description' => 'A useful university workshop',
            'location' => 'Hall A', 'capacity' => 10,
            'certificate_threshold' => 100, 'status' => 'published',
            'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2),
            'registration_ends_at' => $start->copy()->subHour(),
        ]);
        $this->event->sessions()->create([
            'title' => 'Main session',
            'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2),
        ]);
    }

    public function test_pro_routes_are_role_scoped_and_attendance_is_private(): void
    {
        $this->get(route('pro.live'))->assertRedirect(route('login'));
        $this->actingAs($this->participant)->get(route('pro.live'))->assertForbidden();
        $this->actingAs($this->participant)->get('/admin/analytics')->assertNotFound();

        $this->actingAs($this->organizer)->get(route('pro.live', [
            'event_id' => $this->event->id,
        ]))->assertNotFound();
        $this->event->organizers()->attach($this->organizer);
        $this->actingAs($this->organizer)->get(route('pro.live', [
            'event_id' => $this->event->id,
        ]))->assertOk();
        $this->get(route('pro.display', $this->event))->assertOk();

        $this->actingAs($this->admin)->get('/admin/analytics')->assertNotFound();
        $this->get('/admin/assistant')->assertNotFound();
        $this->post('/admin/assistant')->assertNotFound();
        $this->get(route('admin.pro.studio'))->assertOk();
    }

    public function test_live_data_uses_real_attendance_records(): void
    {
        $this->actingAs($this->participant)->post(route('events.register', $this->event));
        $registration = Registration::firstOrFail();
        $session = $this->event->sessions()->firstOrFail();

        $this->actingAs($this->admin)->get(route('pro.live.data', [
            'event_id' => $this->event->id,
        ]))->assertOk()->assertJsonPath('stats.registered', 1)
            ->assertJsonPath('stats.checked', 0);

        Attendance::create([
            'registration_id' => $registration->id,
            'event_session_id' => $session->id,
            'checked_in_by' => $this->admin->id,
            'checked_in_at' => now(),
        ]);

        $this->get(route('pro.live.data', [
            'event_id' => $this->event->id,
        ]))->assertOk()->assertJsonPath('stats.checked', 1)
            ->assertJsonPath('stats.percentage', 100);
    }

    public function test_passport_and_recommendations_are_participant_only(): void
    {
        $this->actingAs($this->participant)->get(route('pro.passport'))->assertOk()
            ->assertSee('جواز مشاركتي الرقمي');
        $this->get(route('pro.recommendations'))->assertOk();

        $this->actingAs($this->admin)->get(route('pro.passport'))->assertForbidden();
    }

    public function test_certificate_studio_persists_valid_theme(): void
    {
        $this->actingAs($this->admin)->put(route('admin.pro.studio.save'), [
            'certificate_theme' => 'royal',
            'certificate_signature' => 'Academic office',
            'certificate_subtitle' => 'University workshops',
        ])->assertSessionHas('success');

        $this->assertSame('royal', SiteSetting::where('key', 'certificate_theme')->value('value'));
        $this->put(route('admin.pro.studio.save'), [
            'certificate_theme' => 'invalid-theme',
        ])->assertSessionHasErrors('certificate_theme');
    }

    public function test_rating_can_evaluate_trainer_content_and_organization(): void
    {
        $this->actingAs($this->participant)->post(route('events.register', $this->event));
        $registration = Registration::firstOrFail();
        Attendance::create([
            'registration_id' => $registration->id,
            'event_session_id' => $this->event->sessions()->firstOrFail()->id,
            'checked_in_by' => $this->admin->id,
            'checked_in_at' => now(),
        ]);

        $this->post(route('events.rate', $this->event), [
            'rating' => 5, 'trainer_rating' => 4,
            'content_rating' => 5, 'organization_rating' => 3,
            'comment' => 'Excellent',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('event_ratings', [
            'event_id' => $this->event->id,
            'user_id' => $this->participant->id,
            'trainer_rating' => 4, 'content_rating' => 5,
            'organization_rating' => 3,
        ]);
    }

    public function test_publishing_overlapping_workshops_in_same_hall_is_blocked(): void
    {
        $start = $this->event->starts_at->copy();
        $end = $this->event->ends_at->copy();

        $data = [
            'title' => 'Second workshop',
            'type' => 'workshop',
            'category_id' => $this->event->category_id,
            'description' => 'Another valid training workshop description',
            'location' => 'Hall A',
            'capacity' => 20,
            'certificate_threshold' => 100,
            'status' => 'published',
            'starts_at' => $start->format('Y-m-d H:i:s'),
            'ends_at' => $end->format('Y-m-d H:i:s'),
            'registration_ends_at' => $start->copy()->subHour()->format('Y-m-d H:i:s'),
            'sessions' => [[
                'title' => 'New session',
                'starts_at' => $start->format('Y-m-d H:i:s'),
                'ends_at' => $end->format('Y-m-d H:i:s'),
            ]],
        ];

        $this->actingAs($this->admin)->post(route('admin.events.store'), $data)
            ->assertSessionHasErrors('location');
        $this->assertDatabaseCount('events', 1);
    }

    public function test_certificate_notifications_are_not_duplicated(): void
    {
        $this->actingAs($this->participant)->post(route('events.register', $this->event));
        $registration = Registration::firstOrFail();
        $session = $this->event->sessions()->firstOrFail();

        $this->event->update([
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
        ]);
        $session->update([
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
        ]);

        Attendance::create([
            'registration_id' => $registration->id,
            'event_session_id' => $session->id,
            'checked_in_by' => $this->admin->id,
            'checked_in_at' => now()->subDays(2),
        ]);

        $this->artisan('evently:notify-certificates')->assertSuccessful();
        $this->artisan('evently:notify-certificates')->assertSuccessful();

        $this->assertSame(1, \App\Models\Notice::where('user_id', $this->participant->id)
            ->where('title', 'شهادة مشاركة متاحة')->count());
    }


    public function test_dashboard_groups_confirmed_registrations_and_session_visits_separately(): void
    {
        $this->freezeTime();
        $this->actingAs($this->participant)->post(route('events.register', $this->event));
        $registration = $this->event->registrations()->firstOrFail();
        $previousMonth = now()->startOfMonth()->subSecond();
        $registration->forceFill(['created_at' => $previousMonth])->save();
        $this->event->sessions()->create([
            'title' => 'Second session',
            'starts_at' => $this->event->starts_at->copy()->addHour(),
            'ends_at' => $this->event->ends_at,
        ]);
        foreach ($this->event->sessions as $session) {
            Attendance::create([
                'registration_id' => $registration->id,
                'event_session_id' => $session->id,
                'checked_in_by' => $this->admin->id,
                'checked_in_at' => now(),
            ]);
        }
        $this->event->update(['starts_at' => now()->subHours(2), 'ends_at' => now()]);
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $series = $response->viewData('series');
        $this->assertCount(12, $series);
        $this->assertSame($previousMonth->format('Y-m'), $series[10]['key']);
        $this->assertSame(1, $series[10]['registrations']);
        $this->assertSame(0, $series[11]['registrations']);
        $this->assertSame(2, $series[11]['checkins']);
        $this->assertSame(1, $response->viewData('attendance')['present']);
        $this->assertSame(100.0, $response->viewData('attendance')['rate']);
        $this->assertSame(User::count(), $response->viewData('cards')[3]['value']);

        $registration->update(['status' => 'cancelled']);
        $updated = $this->get(route('admin.dashboard'))->assertOk();
        $this->assertSame(0, $updated->viewData('series')[10]['registrations']);
        $this->assertNull($updated->viewData('attendance')['rate']);
    }

    public function test_admin_overview_translates_and_filters_the_grid_and_agenda(): void
    {
        $this->actingAs($this->admin)->withSession(['evently_locale' => 'en']);
        $response = $this->get(route('admin.dashboard', ['view'=>'grid', 'q'=>'Hall A', 'type'=>'workshop']))
            ->assertOk()->assertSee('lang="en" dir="ltr"', false)->assertSee('Evently dashboard')
            ->assertSee('ev-items ev-grid', false)->assertSee('Session check-ins')
            ->assertSee('No confirmed registrations for past activities yet.');
        $this->assertTrue($response->viewData('upcoming')->contains($this->event));
        $this->assertTrue($response->viewData('events')->getCollection()->contains($this->event));
        $filtered = $this->get(route('admin.dashboard', ['q'=>'missing-activity-000']))->assertOk()
            ->assertSee('No matching activities.')->assertSee('No upcoming events match this search.');
        $this->assertSame($response->viewData('cards'), $filtered->viewData('cards'));
    }

    public function test_admin_studio_uses_real_data_and_calendar_filters(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()->assertSee('لوحة إدارة Evently')->assertSee('studio-hero.svg')
            ->assertSee($this->event->title)->assertDontSee('تحليلات Pro')->assertDontSee('مساعد إعداد الورش');
        $this->get(route('admin.dashboard',['type'=>'course']))->assertOk()->assertDontSee($this->event->title);
        $this->get(route('admin.dashboard',['month'=>$this->event->starts_at->format('Y-m'),'day'=>$this->event->starts_at->format('Y-m-d')]))
            ->assertOk()->assertSee($this->event->title);
        $this->get(route('admin.dashboard',['month'=>'invalid']))->assertSessionHasErrors('month');
        $this->actingAs($this->participant)->get(route('admin.dashboard'))->assertForbidden();
    }

 public function test_admin_pages_render_and_filter():void {
  $this->actingAs($this->admin);
  foreach(['admin.events.index','admin.users.index','admin.categories.index','admin.reports.index','admin.notifications.index','admin.settings.index','admin.pro.studio','checkin.form'] as $route){
   $this->get(route($route))->assertOk()->assertSee('studio-page-hero');
  }
  $this->get(route('admin.events.index',['type'=>'course']))->assertOk()->assertDontSee($this->event->title);
  $this->get(route('admin.events.index',['q'=>$this->event->title]))->assertOk()->assertSee($this->event->title);
  $this->get(route('admin.users.index',['role'=>'participant']))->assertOk()->assertSee($this->participant->email)->assertDontSee($this->organizer->email);
  $this->get(route('admin.reports.index'))->assertOk()->assertSee('إجمالي التسجيلات');
 }

 public function test_attendance_has_single_sidebar_entry_and_internal_navigation():void {
  $this->event->organizers()->attach($this->organizer);
  foreach([$this->admin,$this->organizer] as $staff){
   $this->actingAs($staff);
   foreach(['checkin.form','pro.live','pro.attendance'] as $route){
    $response=$this->get(route($route,['event_id'=>$this->event->id]))->assertOk()->assertSee('studio-attendance-nav',false);
    $html=$response->getContent();
    preg_match('/<nav class="sidenav"[^>]*>(.*?)<\/nav>/s',$html,$matches);
    $this->assertNotEmpty($matches);
    $this->assertSame(1,substr_count($matches[1],route('checkin.form')));
    $this->assertStringNotContainsString(route('pro.live'),$matches[1]);
    $this->assertStringNotContainsString(route('pro.attendance'),$matches[1]);
    $this->assertStringContainsString('class="active" href="'.route('checkin.form').'"',$matches[1]);
   }
  }
  $this->actingAs($this->participant)->get(route('checkin.form'))->assertForbidden();
  $this->get(route('pro.attendance'))->assertForbidden();
 }

 public function test_approved_admin_layouts_filter_and_switch_views():void {
  $this->actingAs($this->admin);
  $this->get(route('admin.events.index'))->assertOk()->assertSee('approved-event-grid',false)->assertSee($this->event->title);
  $this->get(route('admin.events.index',['view'=>'list','per_page'=>5]))->assertOk()->assertSee('approved-table-wrap',false);
  $this->get(route('admin.dashboard',['type'=>'course','view'=>'grid']))->assertOk()->assertDontSee($this->event->title);
  $this->get(route('admin.events.index',['from'=>$this->event->starts_at->copy()->addDays(2)->toDateString()]))->assertOk()->assertDontSee($this->event->title);
  $this->get(route('admin.reports.index',['type'=>'course']))->assertOk()->assertDontSee($this->event->title);
  $this->get(route('admin.reports.export.events',['type'=>'workshop']))->assertOk()->assertDownload('evently-events.csv');
  $this->actingAs($this->participant)->get(route('admin.reports.export.events'))->assertForbidden();
 }

 public function test_public_detail_design_supports_all_event_types_and_real_booking_state():void {
  foreach(['course','workshop','event'] as $type){
   $this->event->update(['type'=>$type]);
   $this->get(route('events.show',$this->event->slug))->assertOk()->assertSee('pd-'.$type,false)->assertSee('detail-'.$type.'.svg')->assertSee('Main session')->assertSee('Hall A')->assertSee('0 / 10')->assertDontSee('class="sidebar"',false);
  }
  $this->actingAs($this->participant)->get(route('events.show',$this->event->slug))->assertOk()->assertSee('التسجيل في الفعالية');
  $this->post(route('events.register',$this->event))->assertRedirect(route('my.registrations'));
  $this->get(route('events.show',$this->event->slug))->assertOk()->assertSee('1 / 10')->assertSee('عرض تذكرتي');
  $this->event->update(['status'=>'draft']);
  $this->get(route('events.show',$this->event->slug))->assertNotFound();
 }

 public function test_admin_can_save_public_organization_and_trainer_and_upload_images():void {
  \Illuminate\Support\Facades\Storage::fake('public');
  $s=$this->event->sessions()->firstOrFail();
  $data=$this->event->only(['title','type','category_id','description','location','capacity','certificate_threshold','status']);
  $data+=['starts_at'=>$this->event->starts_at->toDateTimeString(),'ends_at'=>$this->event->ends_at->toDateTimeString(),'registration_ends_at'=>$this->event->registration_ends_at->toDateTimeString(),'sessions'=>[['id'=>$s->id,'title'=>$s->title,'starts_at'=>$s->starts_at->toDateTimeString(),'ends_at'=>$s->ends_at->toDateTimeString()]],'organization_name'=>'Technical University','organization_department'=>'IT Department','organization_email'=>'office@example.org','trainer_name'=>'Trainer Example','trainer_specialty'=>'Web development','organization_logo_upload'=>\Illuminate\Http\UploadedFile::fake()->image('logo.png'),'trainer_photo_upload'=>\Illuminate\Http\UploadedFile::fake()->image('trainer.jpg')];
  $this->actingAs($this->admin)->put(route('admin.events.update',$this->event),$data)->assertSessionHasNoErrors()->assertRedirect(route('admin.events.index'));
  $this->event->refresh();
  $this->assertSame('Technical University',$this->event->organization_name);
  $logo=$this->event->organization_logo;$photo=$this->event->trainer_photo;
  \Illuminate\Support\Facades\Storage::disk('public')->assertExists([$logo,$photo]);
  $this->get(route('admin.events.edit',$this->event))->assertOk()->assertSee('Trainer Example');
  foreach(['course','workshop','event'] as $kind){
   $this->event->update(['type'=>$kind]);
   $this->get(route('events.show',$this->event->slug))->assertOk()->assertSee('Technical University')->assertSee('IT Department')->assertSee('Trainer Example')->assertSee('Web development')->assertSee('عرض جميع فعاليات الجهة')->assertSee('مراسلة الجهة');
  }
  $this->get(route('events.index',['organization'=>'Technical University']))->assertOk()->assertSee($this->event->title);
  $this->get(route('events.index',['organization'=>'Other Organization']))->assertOk()->assertDontSee($this->event->title);
  unset($data['organization_logo_upload'],$data['trainer_photo_upload']);$data['type']='event';$data['remove_trainer_photo']=1;
  $this->put(route('admin.events.update',$this->event),$data)->assertSessionHasNoErrors();
  $this->assertNull($this->event->fresh()->trainer_photo);
  \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($photo);
  \Illuminate\Support\Facades\Storage::disk('public')->assertExists($logo);
  $this->actingAs($this->participant)->put(route('admin.events.update',$this->event),$data)->assertForbidden();
 }

 public function test_invalid_event_dates_show_arabic_inline_errors():void {
  $s=$this->event->sessions()->firstOrFail();
  $start=$this->event->starts_at;
  $data=$this->event->only(['title','type','category_id','description','location','capacity','certificate_threshold','status']);
  $data+=['starts_at'=>$start->format('Y-m-d\\TH:i'),'ends_at'=>$this->event->ends_at->format('Y-m-d\\TH:i'),'registration_ends_at'=>$this->event->registration_ends_at->format('Y-m-d\\TH:i'),'cancellation_ends_at'=>$start->copy()->addHour()->format('Y-m-d\\TH:i'),'sessions'=>[['id'=>$s->id,'title'=>$s->title,'starts_at'=>$s->starts_at->format('Y-m-d\\TH:i'),'ends_at'=>$s->ends_at->format('Y-m-d\\TH:i')]]];
  $edit=route('admin.events.edit',$this->event);
  $this->actingAs($this->admin)->from($edit)->put(route('admin.events.update',$this->event),$data)->assertRedirect($edit)->assertSessionHasErrors('cancellation_ends_at');
  $this->get($edit)->assertOk()->assertSee('يجب أن يكون آخر موعد لإلغاء الحجز قبل بداية الفعالية أو مساوياً لها.')->assertSee('class="schedule-invalid" aria-invalid="true"',false);
  $data['cancellation_ends_at']=null;$data['sessions'][0]['ends_at']=$start->copy()->addDay()->format('Y-m-d\\TH:i');
  $this->from($edit)->put(route('admin.events.update',$this->event),$data)->assertRedirect($edit)->assertSessionHasErrors('sessions.0.ends_at');
  $this->get($edit)->assertOk()->assertSee('يجب ألا يتجاوز انتهاء الجلسة نهاية الفعالية.')->assertSee('schedule-error-session-0-ends_at');
 }

 public function test_event_creation_and_edit_share_the_five_step_schedule_wizard():void {
  $this->actingAs($this->admin);
  foreach(['event','workshop','course'] as $type){
   $this->get(route('admin.events.create',['type'=>$type]))->assertOk()->assertSee('wizard-steps',false)->assertSee('data-wizard-panel="4"',false)->assertSee('ملخص التواريخ')->assertSee('schedule-wizard.svg')->assertSee('name="cancellation_ends_at"',false);
  }
  $this->get(route('admin.events.edit',$this->event))->assertOk()->assertSee('data-wizard-panel="2"',false)->assertSee('data-wizard-panel="3"',false)->assertSee('Main session')->assertSee('name="trainer_name"',false);
 }
}
