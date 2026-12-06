@extends('layouts.app')
@section('title','مركز إدارة الحضور')
@section('content')
@include('partials.attendance-navigation')
<div class="dashboard-heading"><div><span class="section-kicker">EVENTLY PRO / ATTENDANCE</span><h1>مركز الحضور والغياب</h1><p>سجلات الحضور الموثقة، مع صلاحيات المدير والمنظم حسب الفعاليات المسندة.</p></div><a class="btn btn-primary" href="{{ route('checkin.form') }}">تسجيل الحضور</a></div>
<section class="panel form-panel" style="margin-bottom:20px"><form method="get" action="{{ route('pro.attendance') }}" class="stack-form"><label>اختر فعالية<select name="event_id">@forelse($events as $item)<option value="{{ $item->id }}" @selected($event?->id===$item->id)>{{ $item->title }}</option>@empty<option value="">لا توجد فعاليات</option>@endforelse</select></label><label>ابحث باسم المشارك<input name="q" maxlength="80" value="{{ request('q') }}" placeholder="الاسم الكامل"></label><label>حالة الحضور<select name="status"><option value="all">الكل</option><option value="present" @selected(request('status')==='present')>حضر</option><option value="absent" @selected(request('status')==='absent')>لم يحضر بعد</option></select></label><button class="btn btn-primary" type="submit">عرض النتائج</button></form></section>
@if($event && $registrations)
<div class="panel"><div class="panel-heading"><h2>{{ $event->title }} — قائمة المشاركين</h2><span class="pill pill-green">{{ $registrations->total() }} تسجيل</span></div>
<div class="table-scroll"><table class="data-table"><thead><tr><th>رقم التسجيل</th><th>المشارك</th><th>الحضور</th><th>الجلسات</th><th>وقت آخر تسجيل</th></tr></thead><tbody>
@forelse($registrations as $reg)
<tr><td>{{ str_pad($reg->id,6,'0',STR_PAD_LEFT) }}</td><td><strong>{{ $reg->user->name }}</strong></td><td><span class="pill {{ $reg->attendance->isNotEmpty()?'pill-green':'pill-gray' }}">{{ $reg->attendance->isNotEmpty()?'حاضر':'لم يسجل بعد' }}</span></td><td>{{ $reg->attendance->count() }} / {{ $event->sessions()->count() }}</td><td>{{ $reg->attendance->sortByDesc('checked_in_at')->first()?->checked_in_at?->format('Y/m/d h:i A') ?? '—' }}</td></tr>
@empty<tr><td colspan="5">لا توجد تسجيلات مؤكدة.</td></tr>@endforelse
</tbody></table></div></div>
{{ $registrations->links('partials.pagination') }}
@else<div class="panel empty-state">لا توجد بيانات حضور بعد.</div>@endif
@endsection