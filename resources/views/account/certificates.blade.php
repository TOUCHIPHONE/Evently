@extends('layouts.app')
@section('title','شهاداتي')
@section('content')
<section class="container section account-page member-certificates">
    <div class="page-header"><div><span class="section-kicker">EVENTLY / MY CERTIFICATES</span><h1>شهاداتي وإنجازاتي.</h1><p>تُصدر الشهادات بعد انتهاء الفعالية وتحقيق نسبة الحضور المحددة.</p></div><a href="{{ route('account.dashboard') }}" class="btn btn-outline">حسابي</a></div>
    <nav class="member-tabs" aria-label="قائمة المشارك"><a href="{{ route('account.dashboard') }}">الرئيسية</a><a href="{{ route('my.registrations') }}">دوراتي</a><a class="active" href="{{ route('account.certificates') }}">الشهادات</a><a href="{{ route('profile') }}">ملفي الشخصي</a></nav>
    @forelse($registrations as $reg)
        @php $earned=$reg->eligible();$revoked=(bool)$reg->certificate?->revoked_at; @endphp
        <div class="member-certificate-row panel"><span class="member-certificate-icon {{ $earned && !$revoked?'ready':'' }}"><svg class="i"><use href="{{ asset('icons.svg') }}#award"></use></svg></span><div class="member-certificate-copy"><small>{{ ['course'=>'دورة','workshop'=>'ورشة','event'=>'فعالية'][$reg->event->type] }} · {{ $reg->event->ends_at->format('Y/m/d') }}</small><h3>{{ $reg->event->title }}</h3><p>{{ $revoked?'شهادة ملغاة بقرار الإدارة':($earned?'أكملت متطلبات الحصول على هذه الشهادة.':'لم تحقق نسبة الحضور المطلوبة بعد انتهاء الفعالية.') }}</p></div>
        @if($earned && !$revoked)
            <a class="btn btn-primary btn-sm" href="{{ route('certificates.download',$reg) }}"><svg class="i"><use href="{{ asset('icons.svg') }}#download"></use></svg> تنزيل PDF</a>
            <form method="post" action="{{ route('certificates.email',$reg) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">إرسال رابط الشهادة للبريد</button></form>
        @else
            <span class="pill pill-gray">{{ $revoked?'ملغاة':'غير مستحقة' }}</span>
        @endif
        </div>
    @empty
        <div class="member-empty panel"><img src="{{ asset('images/default-course.svg') }}" alt=""><div><h3>شهاداتك القادمة هنا</h3><p>بعد حضور ورشتك أو دورتك وانتهائها ستجد شهادتك القابلة للتنزيل في هذه الصفحة.</p><a class="btn btn-primary" href="{{ route('events.index') }}">استكشف الدورات</a></div></div>
    @endforelse
    {{ $registrations->links('partials.pagination') }}
</section>
@endsection
