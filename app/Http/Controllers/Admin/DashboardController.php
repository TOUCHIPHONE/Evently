<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Category, Registration};
use App\Support\{AdminEventOverview as Overview, DashboardActivity};
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['month'=>'nullable|date_format:Y-m', 'day'=>'nullable|date_format:Y-m-d']);
        $filters = Overview::filters($request);
        $query = Overview::query($filters);
        $now = now();
        $events = Overview::rows(clone $query)->latest('id')
            ->paginate($filters['per_page'] ?? 5)->withQueryString()->fragment('activities');
        $upcoming = (clone $query)->where('status', 'published')->where('starts_at', '>', $now)
            ->orderBy('starts_at')->take(4)->get();

        return view('admin.dashboard', DashboardActivity::snapshot($now) + [
            'events' => $events,
            'upcoming' => $upcoming,
            'attendance' => Overview::attendance(Registration::query()),
            'categories' => Category::orderBy('name')->get(),
            'today' => $now->locale(app()->getLocale())->translatedFormat(app()->getLocale() === 'ar' ? 'l، j F Y' : 'l, j F Y'),
            'view' => $filters['view'] ?? 'list',
            'listRoute' => 'admin.dashboard',
        ]);
    }
}
