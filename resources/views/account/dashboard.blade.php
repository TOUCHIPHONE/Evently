@extends('layouts.app')
@section('title','لوحة المستخدم')
@section('content')
<section class="container member-portal">
    <div class="member-hero">
        <div class="member-hero-copy">
            <span class="member-eyebrow"><svg class="i"><use href="{{ asset('icons.svg') }}#spark"></use></svg> مساحتي / EVENTLY</span>
            <h1>أهلًا {{ auth()->user()->name }} <span class="hero-star">✦</span></h1>
            <p>كل ورشة سجّلت بها، وتذاكرك، وشهادات إنجازك في مكان واحد. ابدأ تجربتك التالية بثقة.</p>
            <div class="member-hero-actions">
                <a class="btn btn-white" href="{{ route('events.index') }}">استكشف الدورات <svg class="i"><use href="{{ asset('icons.svg') }}#arrow"></use></svg></a>
                <a class="member-light-link" href="{{ route('my.registrations') }}">عرض تسجيلاتي <svg class="i"><use href="{{ asset('icons.svg') }}#ticket"></use></svg></a>
            </div>
        </div>
        <div class="member-hero-art" aria-hidden="true"><img src="{{ asset('images/member-journey.svg') }}" alt=""></div>
    </div>

    @include('partials.learning-links')

    <nav class="member-tabs" aria-label="قائمة حساب المشارك">
        <a class="active" href="{{ route('account.dashboard') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#grid"></use></svg> نظرة عامة</a>
        <a href="{{ route('my.registrations') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#calendar"></use></svg> دوراتي وورشاتي</a>
        <a href="{{ route('account.certificates') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#award"></use></svg> شهاداتي</a>
        <a href="{{ route('pro.passport') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#award"></use></svg> جواز المشارك</a>
        <a href="{{ route('pro.recommendations') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#spark"></use></svg> مقترحات لك</a>
        <a href="{{ route('notifications.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#bell"></use></svg> الإشعارات @if($unreadCount)<span class="tab-number">{{ $unreadCount }}</span>@endif</a>
        <a href="{{ route('profile') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#user"></use></svg> معلوماتي</a>
    </nav>

    <div class="member-section-heading"><div><span class="section-kicker">رحلتك بالأرقام</span><h2>نظرة على تقدمك</h2></div><span class="muted">يتم تحديث الأرقام حسب تسجيلاتك وحضورك</span></div>
    <div class="member-stats">
        <div class="member-stat panel"><span class="member-stat-icon teal"><svg class="i"><use href="{{ asset('icons.svg') }}#ticket"></use></svg></span><strong>{{ $enrolledCount }}</strong><span>تسجيلات مؤكدة</span></div>
        <div class="member-stat panel"><span class="member-stat-icon amber"><svg class="i"><use href="{{ asset('icons.svg') }}#calendar-clock"></use></svg></span><strong>{{ $upcomingCount }}</strong><span>تجارب قادمة</span></div>
        <div class="member-stat panel"><span class="member-stat-icon blue"><svg class="i"><use href="{{ asset('icons.svg') }}#check"></use></svg></span><strong>{{ $attendedCount }}</strong><span>فعاليات حضرتها</span></div>
        <div class="member-stat panel"><span class="member-stat-icon lilac"><svg class="i"><use href="{{ asset('icons.svg') }}#award"></use></svg></span><strong>{{ $availableCertificateCount }}</strong><span>شهادات مستحقة</span></div>
    </div>

    <div class="member-section-heading member-list-heading"><div><span class="section-kicker">نشاطك الأخير</span><h2>دوراتي وورشاتي</h2></div><a class="subtle-link" href="{{ route('my.registrations') }}">عرض جميع التسجيلات ←</a></div>
    @if($recent->isEmpty())
        <div class="member-empty panel"><img src="{{ asset('images/default-workshop.svg') }}" alt=""><div><h3>تبدأ رحلتك من هنا</h3><p>لم تسجّل في دورة أو ورشة بعد. تصفّح التجارب التي أعدّتها الإدارة واختر ما يناسبك.</p><a class="btn btn-primary" href="{{ route('events.index') }}">تصفّح الفعاليات</a></div></div>
    @else
        <div class="member-course-grid">
            @foreach($recent as $reg)
                @php
                    [$attended,$total]=$reg->attendanceTotals();
                @endphp
                <article class="member-course-card panel">
                    <a href="{{ route('account.registrations.show',$reg) }}" class="member-course-cover"><img src="{{ $reg->event->poster() }}" alt="{{ $reg->event->title }}"><span class="cover-type">{{ ['course'=>'دورة','workshop'=>'ورشة','event'=>'فعالية'][$reg->event->type] }}</span></a>
                    <div class="member-course-content">
                        <span class="member-course-category">{{ $reg->event->category?->name }}</span>
                        <h3><a href="{{ route('account.registrations.show',$reg) }}">{{ $reg->event->title }}</a></h3>
                        <p><svg class="i"><use href="{{ asset('icons.svg') }}#calendar"></use></svg>{{ $reg->event->starts_at->format('Y/m/d') }} <span>·</span> {{ $reg->event->location }}</p>
                        <div class="member-progress-head"><span>الحضور</span><strong>{{ $attended }} / {{ $total }} جلسات</strong></div>
                        <div class="member-progress"><span style="width:{{ $total ? min(100,round($attended/$total*100)) : 0 }}%"></span></div>
                        <div class="member-course-actions">
                            <a href="{{ route('account.registrations.show',$reg) }}" class="btn btn-outline btn-sm">عرض التفاصيل</a>
                            @if($reg->eligible() && !$reg->certificate?->revoked_at)
                                <a href="{{ route('certificates.download',$reg) }}" class="btn btn-primary btn-sm">تنزيل الشهادة</a>
                            @else
                                <a href="{{ route('tickets.show',$reg) }}" class="btn btn-primary btn-sm">تذكرة QR</a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
    <div class="member-next panel"><div class="member-next-icon"><svg class="i"><use href="{{ asset('icons.svg') }}#award"></use></svg></div><div><h3>كيف أحصل على شهادتي؟</h3><p>احجز فعالية، احضر جلساتها مع المنظم باستخدام QR، وبعد انتهاء الموعد واستيفاء نسبة الحضور ستظهر الشهادة في «شهاداتي» لتنزيلها بصيغة PDF.</p></div><a href="{{ route('account.certificates') }}" class="btn btn-outline">شهاداتي</a></div>
</section>
@endsection
