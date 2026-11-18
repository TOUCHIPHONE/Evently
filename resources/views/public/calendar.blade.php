@extends('layouts.app')
@section('title','تقويم الفعاليات')
@section('content')
<section class="container section">
  <div class="page-hero"><span class="section-kicker">EVENTLY / CALENDAR</span><h1>تقويم <em>Evently.</em></h1><p>تصفّح جدول الورش حسب الشهر، واختر يومًا للتعرف على الفعاليات القادمة.</p></div>
  <div class="panel pro-calendar-panel">
    <div class="pro-calendar-head">
      <a class="btn btn-outline btn-sm" href="{{ route('calendar',['month'=>$month->copy()->subMonth()->format('Y-m')]) }}">الشهر السابق</a>
      <h2>{{ $month->translatedFormat('F Y') }}</h2>
      <a class="btn btn-outline btn-sm" href="{{ route('calendar',['month'=>$month->copy()->addMonth()->format('Y-m')]) }}">الشهر التالي</a>
    </div>
    <div class="pro-calendar-grid">
      @foreach(['الأحد','الإثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'] as $day)
        <div class="pro-calendar-weekday">{{ $day }}</div>
      @endforeach
      @for($blank=0;$blank<$month->dayOfWeek;$blank++)
        <div class="pro-calendar-empty"></div>
      @endfor
      @for($day=1;$day<=$month->daysInMonth;$day++)
        @php $items=$monthEvents->filter(fn($e)=>(int)$e->starts_at->day===$day); @endphp
        <div class="pro-calendar-day {{ $items->isNotEmpty()?'with-event':'' }}">
          <strong>{{ $day }}</strong>
          @foreach($items as $item)
            <a href="{{ route('events.show',$item) }}" title="{{ $item->title }}">{{ $item->starts_at->format('h:i A') }} · {{ \Illuminate\Support\Str::limit($item->title,38) }}</a>
          @endforeach
        </div>
      @endfor
    </div>
    <p class="muted">التقويم يعرض الأنشطة المنشورة. لا تظهر فيه مسودات الإدارة.</p>
  </div>
  <div class="panel calendar-list">
    <div class="panel-heading"><h2>الفعاليات القادمة</h2></div>
    @forelse($events as $event)
      <a class="calendar-row" href="{{ route('events.show',$event) }}">
        <time datetime="{{ $event->starts_at->toIso8601String() }}"><strong>{{ $event->starts_at->format('d') }}</strong><span>{{ $event->starts_at->translatedFormat('M Y') }}</span></time>
        <div><span class="cover-type">{{ ['event'=>'فعالية','workshop'=>'ورشة','course'=>'دورة'][$event->type] }}</span><h3>{{ $event->title }}</h3><p>{{ $event->starts_at->format('h:i A') }} · {{ $event->location }}</p></div>
        <span class="circle-link">←</span>
      </a>
    @empty<div class="empty-state"><h3>لا توجد مواعيد منشورة</h3></div>
    @endforelse
  </div>
</section>
@endsection
