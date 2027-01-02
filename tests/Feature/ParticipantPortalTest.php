<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParticipantPortalTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $participant;
    protected Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::create([
            'name' => 'Manager', 'email' => 'manager@example.org',
            'password' => 'secret-pass-123', 'role_id' => Role::where('slug', 'admin')->firstOrFail()->id,
        ]);
        $this->participant = User::create([
            'name' => 'Student', 'email' => 'student@example.org',
            'password' => 'secret-pass-123', 'role_id' => Role::where('slug', 'participant')->firstOrFail()->id,
        ]);
        $starts = now()->addDays(3);
        $this->event = Event::create([
            'category_id' => Category::firstOrFail()->id,
            'created_by' => $this->admin->id,
            'title' => 'Web Development Course', 'slug' => 'web-dev-course', 'type' => 'course',
            'description' => 'A programming course', 'location' => 'University lab',
            'capacity' => 20, 'certificate_threshold' => 100, 'status' => 'published',
            'starts_at' => $starts, 'ends_at' => $starts->copy()->addHours(2),
            'registration_ends_at' => $starts->copy()->subHour(),
            'cancellation_ends_at' => $starts->copy()->subHours(2),
        ]);
        $this->event->sessions()->create([
            'title' => 'Lesson 1', 'starts_at' => $starts, 'ends_at' => $starts->copy()->addHours(2),
        ]);
    }

    public function test_new_account_is_a_participant_and_opens_its_dashboard(): void
    {
        $this->post(route('register'), [
            'name' => 'New Student', 'email' => 'new.student@example.org',
            'password' => 'secure123456', 'password_confirmation' => 'secure123456',
            'role_id' => $this->admin->role_id,
        ])->assertRedirect(route('account.dashboard'));

        $created = User::where('email', 'new.student@example.org')->firstOrFail();
        $this->assertTrue($created->isParticipant());
        $this->assertAuthenticatedAs($created);
        $this->get(route('account.dashboard'))->assertOk()->assertSee('دوراتي وورشاتي');
    }

    public function test_portal_is_private_and_reserved_for_participants(): void
    {
        $this->get(route('account.dashboard'))->assertRedirect(route('login'));
        $this->get(route('account.certificates'))->assertRedirect(route('login'));
        $this->actingAs($this->admin)->get(route('account.dashboard'))->assertForbidden();
        $this->actingAs($this->participant)->get(route('account.certificates'))->assertOk();
    }

    public function test_member_sees_their_own_enrolment_but_not_another_members_details(): void
    {
        $this->actingAs($this->participant)->post(route('events.register', $this->event));
        $registration = Registration::firstOrFail();

        $this->get(route('account.dashboard'))->assertOk()->assertSee('Web Development Course');
        $this->get(route('my.registrations'))->assertOk()->assertSee('Web Development Course');
        $this->get(route('account.registrations.show', $registration))->assertOk()->assertSee('Lesson 1');
        $this->get(route('my.registrations', ['filter' => 'upcoming']))->assertOk()->assertSee('Web Development Course');

        $other = User::create([
            'name' => 'Other student', 'email' => 'other@example.org',
            'password' => 'secret-pass-123', 'role_id' => $this->participant->role_id,
        ]);
        $this->actingAs($other)->get(route('account.registrations.show', $registration))->assertForbidden();
        $this->get(route('account.dashboard'))->assertDontSee('Web Development Course');
        $this->get(route('tickets.show', $registration))->assertForbidden();
        $this->get(route('certificates.download', $registration))->assertForbidden();
    }

    public function test_certificate_becomes_available_only_after_attendance_and_completion(): void
    {
        $this->actingAs($this->participant)->post(route('events.register', $this->event));
        $registration = Registration::firstOrFail();
        $this->get(route('certificates.download', $registration))->assertForbidden();

        $this->event->update(['starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);
        $session = $this->event->sessions()->firstOrFail();
        $session->update(['starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);
        $this->get(route('account.certificates'))->assertOk()->assertSee('غير مستحقة');

        Attendance::create([
            'registration_id' => $registration->id,
            'event_session_id' => $session->id,
            'checked_in_by' => $this->admin->id,
            'checked_in_at' => now()->subDays(2),
        ]);
        $this->get(route('account.certificates'))->assertOk()->assertSee('تنزيل PDF');
        $this->get(route('account.dashboard'))->assertOk()->assertSee('شهادات مستحقة');
    }

    public function test_eligible_participant_receives_a_verifiable_pdf_certificate(): void
    {
        $this->actingAs($this->participant)->post(route('events.register', $this->event));
        $registration = Registration::firstOrFail();

        $this->event->update([
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
        ]);

        $session = $this->event->sessions()->firstOrFail();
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

        $response = $this->get(route('certificates.download', $registration));
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(1, preg_match_all('/\\/Type\\s*\\/Page\\b/', $response->getContent()), 'Certificate must fit on one A4 landscape page.');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        // CI exports a synthetic certificate for a rendered geometry regression check.
        if ($previewPath = getenv('EVENTLY_CERTIFICATE_TEST_PDF')) {
            file_put_contents($previewPath, $response->getContent());
        }

        $certificate = $registration->fresh()->certificate;
        $this->assertNotNull($certificate);
        $this->assertNotEmpty($certificate->verification_code);
        $this->get(route('certificates.verify', $certificate->verification_code))
            ->assertOk()
            ->assertSee($this->participant->name)
            ->assertSee($certificate->number);

        // Downloading twice must not create two certificates.
        $this->get(route('certificates.download', $registration))->assertOk();
        $this->assertSame(1, Certificate::where('registration_id', $registration->id)->count());

        // Revoked certificates remain blocked, even if attendance is sufficient.
        $certificate->update(['revoked_at' => now()]);
        $this->get(route('certificates.download', $registration))->assertForbidden();
    }


    public function test_premium_home_filters_real_events_and_preserves_favorites(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Web Development Course')->assertSee('premium-hero.svg');
        $this->get(route('home',['type'=>'workshop']))->assertOk()->assertDontSee('Web Development Course')->assertSee('لا توجد فعاليات منشورة');
        $this->actingAs($this->participant)->get(route('home',['type'=>'course']))->assertOk()->assertSee('إضافة إلى المفضلة');
        $this->post(route('events.favorite',$this->event))->assertRedirect();
        $this->get(route('home'))->assertOk()->assertSee('إزالة من المفضلة');
    }

    public function test_discovery_uses_the_catalog_and_respects_role_specific_navigation(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('images/campus.webp')->assertSee('images/course.webp')
            ->assertSee('name="q"', false)->assertSee('name="type"', false)
            ->assertDontSee(route('learning.participant'))->assertDontSee(route('admin.dashboard'));

        $this->actingAs($this->participant)->get(route('home'))->assertOk()
            ->assertSee(route('learning.participant'))->assertSee(route('channels.index'))
            ->assertSee(route('quizzes.index'))->assertSee(route('payments.index'))
            ->assertSee(route('support.index'))->assertDontSee(route('admin.dashboard'));

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee(route('admin.learning.index'))->assertSee(route('admin.support.index'))
            ->assertDontSee(route('learning.participant'));
    }

    public function test_result_cards_show_uploaded_covers_and_only_the_viewers_bookmarks(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::disk('public')->put('event-covers/lecture.jpg', 'image');
        $this->event->update(['cover_image' => 'event-covers/lecture.jpg']);
        $results = route('events.index', ['q' => 'Web', 'type' => 'course']);
        $this->actingAs($this->participant)->get($results)->assertOk()
            ->assertSee('/storage/event-covers/lecture.jpg')->assertSee('aria-pressed="false"', false);
        $this->post(route('events.favorite', $this->event))->assertRedirect();
        $this->get($results)->assertOk()->assertSee('aria-pressed="true"', false);
        $this->get(route('account.favorites'))->assertOk()->assertSee('aria-pressed="true"', false);
        $this->get(route('events.index', ['q'=>'Web','type'=>'event']))->assertOk()
            ->assertDontSee($this->event->title);

        $other = User::create([
            'name'=>'Other student', 'email'=>'other@example.org',
            'password'=>'secret-pass-123', 'role_id'=>$this->participant->role_id,
        ]);
        $this->actingAs($other)->get($results)->assertOk()->assertSee('aria-pressed="false"', false);
    }

    public function test_missing_uploaded_cover_uses_default_svg(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->event->update(['cover_image'=>'event-covers/missing.jpg']);
        $this->assertStringEndsWith('/images/default-course.svg',$this->event->poster());
        \Illuminate\Support\Facades\Storage::disk('public')->put('event-covers/existing.jpg','image');
        $this->event->update(['cover_image'=>'event-covers/existing.jpg']);
        $this->assertStringEndsWith('/storage/event-covers/existing.jpg',$this->event->poster());
    }
}
