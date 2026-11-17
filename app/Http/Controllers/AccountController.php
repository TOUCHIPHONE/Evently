<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $confirmed = $user->registrations()->where('status', 'confirmed');

        $recent = (clone $confirmed)
            ->with(['event.category', 'event.sessions', 'attendance', 'certificate'])
            ->latest()->limit(4)->get();

        $finished = (clone $confirmed)
            ->whereHas('event', fn ($q) => $q->where('ends_at', '<=', now())->where('status', '!=', 'cancelled'))
            ->with(['event.sessions', 'attendance', 'certificate'])->get();

        return view('account.dashboard', [
            'enrolledCount' => (clone $confirmed)->count(),
            'upcomingCount' => (clone $confirmed)->whereHas('event', fn ($q) => $q->where('starts_at', '>', now())->where('status', 'published'))->count(),
            'attendedCount' => (clone $confirmed)->whereHas('attendance')->count(),
            'availableCertificateCount' => $finished->filter(fn (Registration $registration) => $registration->eligible() && !$registration->certificate?->revoked_at)->count(),
            'unreadCount' => $user->alerts()->whereNull('read_at')->count(),
            'recent' => $recent,
        ]);
    }

    public function registration(Request $request, Registration $registration)
    {
        abort_unless($registration->user_id === $request->user()->id, 403);
        $registration->load(['event.category', 'event.sessions', 'attendance', 'certificate']);

        return view('account.registration', compact('registration'));
    }

    public function certificates(Request $request)
    {
        $registrations = $request->user()->registrations()
            ->where('status', 'confirmed')
            ->whereHas('event', fn ($q) => $q->where('ends_at', '<=', now()))
            ->with(['event.sessions', 'attendance', 'certificate'])
            ->latest()->paginate(10);

        return view('account.certificates', compact('registrations'));
    }

    public function favorites(Request $request)
    {
        $events = $request->user()->favorites()->with('event.category')->latest()->paginate(12);
        return view('account.favorites', compact('events'));
    }
}
