@extends('layouts.app')
@section('title','شاشة عرض القاعة')
@section('content')
<section class="pro-display pro-live" data-live-url="{{ route('pro.live.data',['event_id'=>$event->id]) }}">
  <div class="pro-display-head"><span>EVENTLY / DISPLAY MODE</span><span>تُحدّث الإحصاءات تلقائيًا كل 10 ثوانٍ</span></div>
  <div class="pro-display-title"><span class="section-kicker">شاشة القاعة</span><h1>{{ $event->title }}</h1><p>{{ $event->location }} · {{ $event->starts_at->format('Y/m/d h:i A') }}</p></div>
  <div class="pro-display-stats">
    <div><small>المسجّلون</small><strong data-stat="registered">{{ $stats['registered'] }}</strong></div>
    <div><small>الحاضرون</small><strong data-stat="checked">{{ $stats['checked'] }}</strong></div>
    <div><small>نسبة الحضور</small><strong><span data-stat="percentage">{{ $stats['percentage'] }}</span>%</strong></div>
  </div>
  <div class="pro-progress"><span data-progress style="width:{{ $stats['percentage'] }}%"></span></div>
  <p>مرحبًا بالمشاركين في {{ $event->title }}. يرجى إبراز تذكرة QR عند الدخول.</p>
  <p class="muted" data-live-status>آخر تحديث: الآن</p>
  <a class="btn btn-outline" href="{{ route('pro.live',['event_id'=>$event->id]) }}">العودة إلى لوحة الحضور</a>
</section>
@endsection
@push('scripts')<script src="{{ asset('js/pro-live.js') }}?v=1" defer></script>@endpush