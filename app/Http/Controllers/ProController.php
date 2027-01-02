<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class ProController extends Controller
{
    private function managedEvents(Request $request)
    {
        $query = Event::query();

        if (!$request->user()->isAdmin()) {
            $query->whereHas('organizers', fn ($q) => $q->where('users.id', $request->user()->id));
        }

        return $query;
    }

    private function selectedEvent(Request $request): ?Event
    {
        $selected = $request->query('event_id');

        if ($selected !== null && !ctype_digit((string) $selected)) {
            abort(404);
        }

        $query = $this->managedEvents($request);

        return $selected
            ? $query->whereKey((int) $selected)->firstOrFail()
            : $query->orderByDesc('starts_at')->first();
    }

    private function stats(?Event $event): array
    {
        if (!$event) {
            return ['registered' => 0, 'checked' => 0, 'attendance_scans' => 0,
                'pending' => 0, 'percentage' => 0, 'sessions' => []];
        }

        $registered = $event->registrations()->where('status', 'confirmed')->count();
        $scans = Attendance::query()->whereHas('registration', fn ($q) => $q
            ->where('event_id', $event->id)->where('status', 'confirmed'));

        $checked = (clone $scans)->distinct()->count('registration_id');
        $scansCount = (clone $scans)->count();

        return [
            'registered' => $registered,
            'checked' => $checked,
            'attendance_scans' => $scansCount,
            'pending' => max(0, $registered - $checked),
            'percentage' => $registered > 0 ? round($checked * 100 / $registered) : 0,
            'sessions' => $event->sessions()->withCount('attendances')->get()
                ->map(fn ($s) => [
                    'title' => $s->title,
                    'attended' => $s->attendances_count,
                    'starts_at' => $s->starts_at->format('Y/m/d h:i A'),
                ])->values()->all(),
        ];
    }

    public function live(Request $request)
    {
        $events = $this->managedEvents($request)->orderByDesc('starts_at')->limit(150)->get();
        $event = $this->selectedEvent($request);

        return view('pro.live', ['events' => $events, 'event' => $event, 'stats' => $this->stats($event)]);
    }

    public function liveData(Request $request)
    {
        $event = $this->selectedEvent($request);

        return response()->json(['event_id' => $event?->id, 'stats' => $this->stats($event)])
            ->header('Cache-Control', 'no-store, private');
    }

    public function display(Request $request, Event $event)
    {
        abort_unless($event->accessibleBy($request->user()), 403);

        return view('pro.display', ['event' => $event, 'stats' => $this->stats($event)]);
    }

    public function attendance(Request $request)
    {
        $events = $this->managedEvents($request)->orderByDesc('starts_at')->limit(150)->get();
        $event = $this->selectedEvent($request);
        $query = $event
            ? $event->registrations()->where('status', 'confirmed')->with(['user', 'attendance.session'])
            : null;

        $search = trim((string) $request->query('q', ''));
        if ($query && $search !== '') {
            $search = mb_substr($search, 0, 80);
            $query->whereHas('user', fn ($q) => $q->where('name', 'like', '%'.$search.'%'));
        }

        $status = $request->query('status', 'all');
        if ($query && $status === 'present') {
            $query->whereHas('attendance');
        } elseif ($query && $status === 'absent') {
            $query->whereDoesntHave('attendance');
        }

        $registrations = $query?->orderByDesc('id')->paginate(20)->withQueryString();

        return view('pro.attendance', compact('events', 'event', 'registrations'));
    }

    public function passport(Request $request)
    {
        $registrations = $request->user()->registrations()
            ->where('status', 'confirmed')
            ->with(['event.category', 'event.sessions', 'attendance.session', 'certificate'])
            ->orderByDesc('id')->get();

        $attendedEvents = $registrations->filter(fn ($r) => $r->attendance->isNotEmpty());
        $minutes = $registrations->sum(fn ($r) => $r->attendance->sum(function ($attendance) {
            $session = $attendance->session;
            return $session ? max(0, $session->starts_at->diffInMinutes($session->ends_at, false)) : 0;
        }));
        $hours = round($minutes / 60, 1);
        $certificates = $registrations->filter(fn ($r) => $r->eligible() && !$r->certificate?->revoked_at);
        $badges = [
            ['title' => 'البداية المميزة', 'earned' => $attendedEvents->count() >= 1, 'hint' => 'حضور أول فعالية'],
            ['title' => 'مشارك نشيط', 'earned' => $attendedEvents->count() >= 5, 'hint' => 'حضور 5 فعاليات'],
            ['title' => 'متعلم مستمر', 'earned' => $hours >= 10, 'hint' => 'إكمال 10 ساعات تدريب'],
            ['title' => 'إنجاز موثق', 'earned' => $certificates->count() >= 1, 'hint' => 'استحقاق أول شهادة'],
        ];

        $completed = $certificates->filter(fn ($r) => in_array($r->event->type, ['course','workshop'], true))->count();
        $rewards = \App\Services\ParticipantRewards::forCompleted($completed);
        return view('pro.passport', compact('registrations', 'attendedEvents', 'hours', 'certificates', 'badges', 'rewards'));
    }

    public function recommendations(Request $request)
    {
        $user = $request->user();
        $categoryIds = $user->registrations()->with('event:id,category_id')->get()
            ->pluck('event.category_id')->merge($user->favorites()->with('event:id,category_id')->get()
                ->pluck('event.category_id'))->filter()->unique()->values()->all();
        $registeredEventIds = $user->registrations()->pluck('event_id')->all();

        $query = Event::visible()->with('category')
            ->where('starts_at', '>', now())->where('registration_ends_at', '>=', now())
            ->whereNotIn('id', $registeredEventIds)
            ->orderBy('starts_at');

        $events = $categoryIds
            ? (clone $query)->whereIn('category_id', $categoryIds)->limit(9)->get()
            : collect();

        if ($events->isEmpty()) {
            $events = $query->limit(9)->get();
        }

        return view('pro.recommendations', compact('events', 'categoryIds'));
    }

    public function studio()
    {
        $settings = SiteSetting::whereIn('key', ['certificate_theme', 'certificate_signature', 'certificate_subtitle'])
            ->pluck('value', 'key')->all();

        return view('pro.studio', compact('settings'));
    }

    public function saveStudio(Request $request)
    {
        $data = $request->validate([
            'certificate_theme' => 'required|in:forest,royal,plum',
            'certificate_signature' => 'nullable|string|max:100',
            'certificate_subtitle' => 'nullable|string|max:160',
        ]);

        foreach ($data as $key => $value) {
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $value ?? '']);
        }

        return back()->with('success', 'تم حفظ تصميم الشهادات. يُطبّق على التنزيلات الجديدة.');
    }

}
