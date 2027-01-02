<?php

namespace App\Support;

use App\Models\{Attendance, Event, Registration, User};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final class DashboardActivity
{
    /** The KPIs and chart describe the platform. The separate event list has its own filters. */
    public static function snapshot(Carbon $now): array
    {
        $first = $now->copy()->startOfMonth()->subMonths(11);
        $counts = self::monthly(Registration::where('status', 'confirmed')->where('created_at', '>=', $first), $first, $now);
        $visits = self::monthly(Attendance::where('checked_in_at', '>=', $first), $first, $now, 'checked_in_at');
        $series = [];
        foreach (range(0, 11) as $i) {
            $date = $first->copy()->addMonths($i)->locale(app()->getLocale());
            $series[] = [
                'key' => $date->format('Y-m'),
                'label' => $date->translatedFormat('M'),
                'month' => $date->translatedFormat('F Y'),
                'registrations' => $counts['points'][$i],
                'checkins' => $visits['points'][$i],
            ];
        }

        $cards = [];
        foreach ([
            [Event::query(), 'إجمالي الأنشطة', 'calendar', 'jade', 'admin.events.index', []],
            [Event::where('type', 'course'), 'الدورات التدريبية', 'cap', 'blue', 'admin.events.index', ['type'=>'course']],
            [Event::where('type', 'workshop'), 'ورش العمل', 'tool', 'amber', 'admin.events.index', ['type'=>'workshop']],
            [User::query(), 'المستخدمون', 'users', 'violet', 'admin.users.index', []],
        ] as [$query, $label, $icon, $tone, $route, $params]) {
            $stats = self::monthly($query, $first, $now);
            $previous = $stats['points'][10];
            $growth = $previous ? round(100 * ($stats['points'][11] - $previous) / $previous) : null;
            $cards[] = [
                'title' => __($label), 'icon' => $icon, 'tone' => $tone,
                'href' => route($route, $params), 'value' => $stats['total'],
                'new' => $stats['points'][11], 'points' => $stats['points'],
                'comparison' => $growth === null
                    ? __('لا توجد إضافات في الشهر الماضي للمقارنة.')
                    : __('التغير عن الشهر الماضي') . ' ' . ($growth > 0 ? '+' : '') . $growth . '%',
            ];
        }

        return compact('cards', 'series');
    }

    /** One aggregate per series, using the same month boundaries on MySQL and SQLite. */
    private static function monthly(Builder $query, Carbon $first, Carbon $now, string $column = 'created_at'): array
    {
        $query->selectRaw('count(*) as total');
        foreach (range(0, 11) as $i) {
            $start = $first->copy()->addMonths($i);
            $query->selectRaw(
                "count(case when {$column} >= ? and {$column} < ? then 1 end) as m{$i}",
                [$start, $start->copy()->addMonth()]
            );
        }
        $row = $query->where(fn (Builder $q) => $q->where($column, '<=', $now)->orWhereNull($column))
            ->toBase()->first();

        return [
            'total' => (int) $row->total,
            'points' => array_map(fn ($i) => (int) $row->{'m'.$i}, range(0, 11)),
        ];
    }
}
