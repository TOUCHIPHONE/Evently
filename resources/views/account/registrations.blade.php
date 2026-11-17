@extends('layouts.app')
@section('title','دوراتي وورشاتي')
@section('content')
<section class="container section account-page">
    <div class="page-header"><div><span class="section-kicker">EVENTLY / MY ACTIVITIES</span><h1>دوراتي وورشاتي.</h1><p>تابع جلساتك، تذاكرك، حضورك، وشهاداتك من هنا.</p></div><a class="btn btn-primary" href="{{ route('events.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#plus"></use></svg> احجز دورة أخرى</a></div>
    @if(auth()->user()->isParticipant())
    <nav class="member-tabs" aria-label="روابط حسابي"><a href="{{ route('account.dashboard') }}">لوحة المستخدم</a><a class="active" href="{{ route('my.registrations') }}">دوراتي</a><a href="{{ route('account.certificates') }}">شهاداتي</a><a href="{{ route('notifications.index') }}">إشعاراتي</a></nav>
    @endif
    <nav class="member-filters" aria-label="تصفية تسجيلاتي">
        @foreach(['all'=>'جميع التسجيلات','upcoming'=>'القادمة والمستمرة','finished'=>'المنتهية','cancelled'=>'الملغاة'] as $key=>$label)
            <a class="{{ $filter===$key?'active':'' }}" href="{{ route('my.registrations',$key==='all'?[]:['filter'=>$key]) }}">{{ $label }}</a>
        @endforeach
    </nav>
    @forelse($registrations as $reg)
        @php
            [$present,$total]=$reg->attendanceTotals();
            $certAvailable=$reg->status==='confirmed' && $reg->eligible() && !$reg->certificate?->revoked_at;
        @endphp
        <article class="member-registration-row panel">
            <a class="member-registration-image" href="{{ route('events.show',$reg->event->slug) }}"><img src="{{ $reg->event->poster() }}" alt="{{ $reg->event->title }}"></a>
            <div class="member-registration-main">
                <div class="member-registration-tags"><span class="pill {{ $reg->status==='confirmed'?'pill-green':'pill-gray' }}">{{ $reg->status==='confirmed'?'حجز مؤكد':'ملغى' }}</span><span class="member-muted-tag">{{ ['event'=>'فعالية','workshop'=>'ورشة','course'=>'دورة'][$reg->event->type] }}</span></div>
                <h2><a href="{{ route('events.show',$reg->event->slug) }}">{{ $reg->event->title }}</a></h2>
                <p><svg class="i"><use href="{{ asset('icons.svg') }}#calendar"></use></svg> {{ $reg->event->starts_at->format('Y/m/d') }} <span class="member-middle-dot">·</span><svg class="i"><use href="{{ asset('icons.svg') }}#pin"></use></svg> {{ $reg->event->location }}</p>
                <div class="member-progress-head"><span>الجلسات التي حضرتها</span><strong>{{ $present }} / {{ $total }}</strong></div>
                <div class="member-progress"><span style="width:{{ $total?min(100,round($present/$total*100)):0 }}%"></span></div>
                <div class="record-actions member-registration-actions">
                    @if($reg->status==='confirmed')
                        @if(auth()->user()->isParticipant())<a class="btn btn-outline btn-sm" href="{{ route('account.registrations.show',$reg) }}">تفاصيل الدورة</a>@endif
                        <a class="btn btn-outline btn-sm" href="{{ route('tickets.show',$reg) }}">تذكرة QR</a>
                        @if($certAvailable)<a class="btn btn-primary btn-sm" href="{{ route('certificates.download',$reg) }}"><svg class="i"><use href="{{ asset('icons.svg') }}#download"></use></svg> تنزيل الشهادة</a>
                        @else<span class="member-cert-hint">{{ $reg->certificate?->revoked_at?'الشهادة ملغاة':'الشهادة بعد استيفاء الحضور' }}</span>@endif
                        @if($reg->event->cancellation_ends_at && now()->lte($reg->event->cancellation_ends_at) && !$reg->attendance->count())
                        <form action="{{ route('registrations.cancel',$reg) }}" method="post" data-confirm="تأكيد إلغاء الحجز؟">@csrf @method('DELETE')<button class="btn btn-text-danger btn-sm" type="submit">إلغاء الحجز</button></form>
                        @endif
                    @else <span class="muted">الحجز الملغى لا يحتوي على تذكرة صالحة.</span> @endif
                </div>
            </div>
        </article>
    @empty
        <div class="member-empty panel"><img src="{{ asset('images/default-workshop.svg') }}" alt=""><div><h3>لا توجد تسجيلات في هذا القسم</h3><p>يمكنك استكشاف الورش والدورات الجديدة وحجز مقعدك من الموقع.</p><a class="btn btn-primary" href="{{ route('events.index') }}">استكشف التجارب</a></div></div>
    @endforelse
    {{ $registrations->links('partials.pagination') }}
</section>
@endsection
