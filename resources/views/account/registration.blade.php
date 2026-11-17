@extends('layouts.app')
@section('title','تفاصيل تسجيلي')
@section('content')
@php
    $event=$registration->event;
    [$present,$total]=$registration->attendanceTotals();
    $attendedIds=$registration->attendance->pluck('event_session_id')->all();
    $eligible=$registration->eligible() && !$registration->certificate?->revoked_at;
@endphp
<section class="container section member-detail">
    <div class="breadcrumbs"><a href="{{ route('account.dashboard') }}">حسابي</a><span>›</span><a href="{{ route('my.registrations') }}">دوراتي</a><span>›</span><span>تفاصيل التسجيل</span></div>
    <div class="member-detail-header"><div><span class="section-kicker">{{ ['course'=>'دورة تدريبية','workshop'=>'ورشة عمل','event'=>'فعالية'][$event->type] }} • {{ $event->category?->name }}</span><h1>{{ $event->title }}</h1><p>سجلّ مشاركتك والجدول الزمني والتذكرة والشهادة.</p></div><span class="pill {{ $registration->status==='confirmed'?'pill-green':'pill-gray' }}">{{ $registration->status==='confirmed'?'مسجّل':'تم إلغاء التسجيل' }}</span></div>
    <div class="member-detail-layout">
        <div>
            <div class="panel member-detail-card"><img src="{{ $event->poster() }}" alt="{{ $event->title }}"><div class="member-facts"><div><svg class="i"><use href="{{ asset('icons.svg') }}#calendar"></use></svg><span>الموعد</span><strong>{{ $event->starts_at->format('Y/m/d - h:i A') }}</strong></div><div><svg class="i"><use href="{{ asset('icons.svg') }}#pin"></use></svg><span>المكان</span><strong>{{ $event->location }}</strong></div><div><svg class="i"><use href="{{ asset('icons.svg') }}#check"></use></svg><span>الحضور</span><strong>{{ $present }} من {{ $total }} جلسات</strong></div></div></div>
            <div class="panel member-sessions"><div class="panel-heading"><h2>مواعيد الجلسات وحضورك</h2></div><div class="member-sessions-body">
                @forelse($event->sessions as $session)
                    <div class="member-session-row"><span class="member-session-check {{ in_array($session->id,$attendedIds)?'checked':'' }}"><svg class="i"><use href="{{ asset('icons.svg') }}#check"></use></svg></span><div><strong>{{ $session->title }}</strong><small>{{ $session->starts_at->format('Y/m/d • h:i A') }} – {{ $session->ends_at->format('h:i A') }}</small></div><span class="pill {{ in_array($session->id,$attendedIds)?'pill-green':'pill-gray' }}">{{ in_array($session->id,$attendedIds)?'تم الحضور':($session->ends_at->isPast()?'لم يُسجّل حضور':'بانتظار الموعد') }}</span></div>
                @empty <p class="muted">لم تحدد جلسات لهذه الفعالية بعد.</p> @endforelse
            </div></div>
        </div>
        <aside class="panel member-detail-aside"><h2>بيانات مشاركتي</h2><p class="muted">رقم التسجيل: #{{ str_pad($registration->id,6,'0',STR_PAD_LEFT) }}</p><div class="member-progress-head"><span>نسبة حضورك</span><strong>{{ $total ? round($present*100/$total) : 0 }}%</strong></div><div class="member-progress"><span style="width:{{ $total ? min(100,round($present/$total*100)) : 0 }}%"></span></div><p class="member-threshold">الشهادة تتطلب حضور {{ $event->certificate_threshold }}% من الجلسات وانتهاء الفعالية.</p>
        @if($registration->status==='confirmed')
            <a href="{{ route('tickets.show',$registration) }}" class="btn btn-primary btn-block"><svg class="i"><use href="{{ asset('icons.svg') }}#ticket"></use></svg> عرض تذكرة QR</a>
            @if($eligible)
                <a href="{{ route('certificates.download',$registration) }}" class="btn btn-outline btn-block"><svg class="i"><use href="{{ asset('icons.svg') }}#download"></use></svg> تنزيل شهادة PDF</a>
            @elseif($registration->certificate?->revoked_at)
                <div class="notice-inline">هذه الشهادة ملغاة من الإدارة.</div>
            @else
                <div class="notice-inline">شهادتك غير متاحة بعد. ستصبح متاحة بعد انتهاء الفعالية وتحقيق نسبة الحضور المطلوبة.</div>
            @endif
            @if($event->cancellation_ends_at && now()->lte($event->cancellation_ends_at) && !$registration->attendance->count())
                <form method="post" action="{{ route('registrations.cancel',$registration) }}" data-confirm="هل تريد إلغاء تسجيلك؟">@csrf @method('DELETE')<button type="submit" class="btn btn-text-danger btn-block">إلغاء التسجيل</button></form>
            @endif
        @else <div class="notice-inline">هذا الحجز ملغى ولا توجد له تذكرة صالحة.</div>@endif
        <a class="member-back-link" href="{{ route('events.show',$event->slug) }}">صفحة الفعالية العامة ←</a>
        </aside>
    </div>
</section>
@endsection
