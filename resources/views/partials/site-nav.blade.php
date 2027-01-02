<header class="site-header campus-nav">
    <div class="container nav-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="Evently">
            @if(!empty($siteSettings['logo_path']))
                <img class="brand-logo" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($siteSettings['logo_path']) }}" alt="">
            @else
                <span class="brand-mark"><svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#spark"/></svg></span>
            @endif
            <span dir="ltr">evently<span class="brand-dot">.</span></span>
        </a>
        <nav class="main-nav" id="siteNav" aria-label="{{ __('القائمة الرئيسية') }}">
            <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>{{ __('الرئيسية') }}</a>
            <a href="{{ route('events.index') }}" @if(request()->routeIs('events.*')) aria-current="page" @endif>{{ __('استكشف الفعاليات') }}</a>
            <a href="{{ route('calendar') }}" @if(request()->routeIs('calendar')) aria-current="page" @endif>{{ __('التقويم') }}</a>
            @guest
                <a href="{{ route('home') }}#how">{{ __('كيف يعمل؟') }}</a>
                <a class="compact-only" href="{{ route('login') }}">{{ __('تسجيل الدخول') }}</a>
                <a class="compact-only" href="{{ route('register') }}">{{ __('إنشاء حساب') }}</a>
            @else
                @if(auth()->user()->isParticipant())
                    <details class="campus-space">
                        <summary>{{ __('مساحتي') }}<svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}?v=2#down"/></svg></summary>
                        <div class="campus-links">
                            @foreach([
                                ['account.dashboard','grid','نظرة عامة'], ['my.registrations','ticket','دوراتي'],
                                ['learning.participant','book','مكتبتي التعليمية'], ['quizzes.index','list','اختباراتي'],
                                ['account.certificates','award','شهاداتي'], ['certificates.ocr','scan','قراءة الشهادة'],
                                ['account.favorites','bookmark','المفضلة'], ['pro.recommendations','layers','مقترح لك'],
                                ['ai.index','spark','المساعد الذكي'], ['pro.passport','cap','جواز المشارك'],
                                ['payments.index','wallet','مدفوعاتي'], ['channels.index','bell','قنوات التذكير'],
                                ['support.index','help','الدعم الفني'], ['profile','user','الملف الشخصي']
                            ] as [$target,$icon,$label])
                                <a href="{{ route($target) }}" @if(request()->routeIs($target)) aria-current="page" @endif>
                                    <svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}?v=2#{{ $icon }}"/></svg>{{ __($label) }}
                                </a>
                            @endforeach
                        </div>
                    </details>
                @elseif(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}">{{ __('لوحة الإدارة') }}</a>
                @elseif(auth()->user()->isOrganizer())
                    <a href="{{ route('organizer.index') }}">{{ __('لوحة المنظم') }}</a>
                    <a href="{{ route('support.index') }}">{{ __('الدعم الفني') }}</a>
                @endif
                <form class="compact-only" action="{{ route('logout') }}" method="post">@csrf<button class="text-link">{{ __('خروج') }}</button></form>
            @endguest
        </nav>
        <div class="nav-cta">
            @include('partials.language-switch')
            <button type="button" class="icon-button" data-install-evently hidden aria-label="{{ __('تثبيت التطبيق') }}" title="{{ __('تثبيت التطبيق') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#download"/></svg></button>
            <button type="button" class="icon-button theme-toggle" data-theme-toggle aria-label="{{ __('تبديل المظهر') }}">
                <svg class="i"><use href="{{ asset('icons.svg') }}#moon"/></svg><svg class="i"><use href="{{ asset('icons.svg') }}?v=2#sun"/></svg>
            </button>
            @guest
                <a href="{{ route('login') }}" class="text-link">{{ __('تسجيل الدخول') }}</a>
                <a href="{{ route('register') }}" class="btn btn-dark">{{ __('إنشاء حساب') }}</a>
            @else
                @php $unread = auth()->user()->alerts()->whereNull('read_at')->count(); @endphp
                <a class="icon-button campus-alerts" href="{{ route('notifications.index') }}" aria-label="{{ __('الإشعارات') }} ({{ $unread }})">
                    <svg class="i"><use href="{{ asset('icons.svg') }}#bell"/></svg>
                    @if($unread)<span>{{ $unread>99?'99+':$unread }}</span>@endif
                </a>
                <a href="{{ route('profile') }}" class="avatar" aria-label="{{ __('الملف الشخصي') }}">{{ mb_substr(auth()->user()->name,0,1) }}</a>
                <form class="desktop-logout" action="{{ route('logout') }}" method="post">@csrf<button class="text-link">{{ __('خروج') }}</button></form>
            @endguest
            <button type="button" aria-label="{{ __('القائمة') }}" aria-controls="siteNav" aria-expanded="false" class="icon-button mobile-menu"><svg class="i"><use href="{{ asset('icons.svg') }}#menu"/></svg></button>
        </div>
    </div>
</header>
