@extends('layouts.app')
@section('title','الحضور المباشر')
@section('content')
<div class="dashboard-heading"><div><span class="section-kicker">EVENTLY PRO / LIVE</span><h1>الحضور المباشر</h1><p>مراقبة حضور الورش مباشرة وتحديث الأرقام كل 10 ثوانٍ دون كشف بيانات خاصة.</p></div><a href="{{ route('checkin.form') }}" class="btn btn-primary">مسح رمز QR</a></div>
<section class="panel form-panel" style="margin-bottom:22px"><form method="get" action="{{ route('pro.live') }}" class="stack-form"><label>اختر الفعالية<select name="event_id" onchange="this.form.submit()">@forelse($events as $row)<option value="{{ $row->id }}" @selected($event?->id===$row->id)>{{ $row->title }} — {{ $row->starts_at->format('Y/m/d') }}</option>@empty<option value="">لا توجد فعاليات</option>@endforelse</select></label></form></section>
@if($event)
<div class="pro-live" data-live-url="{{ route('pro.live.data',['event_id'=>$event->id]) }}">
  <div class="pro-metrics">
    <div class="pro-metric"><small>التسجيلات المؤكدة</small><strong data-stat="registered">{{ $stats['registered'] }}</strong></div>
    <div class="pro-metric"><small>مشاركون حضروا</small><strong data-stat="checked">{{ $stats['checked'] }}</strong></div>
    <div class="pro-metric"><small>بانتظار الحضور</small><strong data-stat="pending">{{ $stats['pending'] }}</strong></div>
    <div class="pro-metric"><small>نسبة الحضور</small><strong><span data-stat="percentage">{{ $stats['percentage'] }}</span>%</strong></div>
  </div>
  <section class="panel pro-surface"><div class="panel-heading"><div><span class="section-kicker">مباشر</span><h2>{{ $event->title }}</h2></div><span class="pill pill-green">يُحدّث تلقائيًا</span></div>
    <div class="pro-progress"><span data-progress style="width:{{ $stats['percentage'] }}%"></span></div>
    <div class="pro-stats-foot"><span>عدد مرات تسجيل حضور الجلسات: <strong data-stat="attendance_scans">{{ $stats['attendance_scans'] }}</strong></span><span data-live-status>آخر تحديث: الآن</span></div>
    <h3>تفاصيل الجلسات</h3>
    <div class="pro-session-grid">@foreach($stats['sessions'] as $session)<div class="pro-session"><strong>{{ $session['title'] }}</strong><span>{{ $session['starts_at'] }}</span><b><span data-session="{{ $loop->index }}">{{ $session['attended'] }}</span> حضور</b></div>@endforeach</div>
    <div class="pro-quick-actions"><a class="btn btn-primary" href="{{ route('pro.attendance',['event_id'=>$event->id]) }}">سجل المشاركين</a><a class="btn btn-outline" href="{{ route('pro.display',$event) }}" target="_blank" rel="noopener">فتح شاشة القاعة</a><a class="btn btn-outline" href="{{ route('checkin.form') }}">تسجيل حضور جديد</a></div>
  </section>
</div>
@else<div class="panel empty-state"><h3>أنشئ فعالية لتبدأ متابعة الحضور</h3></div>@endif
@endsection
@push('scripts')<script src="{{ asset('js/pro-live.js') }}?v=1" defer></script>@endpush