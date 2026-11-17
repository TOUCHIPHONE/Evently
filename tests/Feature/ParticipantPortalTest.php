<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Category;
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
}
