<aside class="sidebar" id="sidebar" aria-label="{{ __('لوحة الإدارة') }}">
    <div class="ev-identity">
        <a class="brand" href="{{ route('admin.dashboard') }}" aria-label="Evently">
            <span class="brand-mark"><svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#spark"/></svg></span>
            <span dir="ltr">evently<span>.</span></span>
        </a>
        <button type="button" data-close-sidebar aria-label="{{ __('إغلاق القائمة') }}">
            <svg class="i"><use href="{{ asset('icons.svg') }}#close"/></svg>
        </button>
    </div>
    <nav class="sidenav" aria-label="{{ __('القائمة الرئيسية') }}">
        @foreach([
            'إدارة المنصة' => [
                ['admin.dashboard','grid','نظرة عامة','admin.dashboard'],
                ['admin.events.index','calendar','الفعاليات والورش','admin.events.*'],
                ['checkin.form','scan','تسجيل الحضور','checkin.*','pro.live*','pro.attendance','pro.display'],
                ['admin.categories.index','layers','التصنيفات','admin.categories.*'],
                ['admin.users.index','users','المستخدمون','admin.users.*'],
                ['admin.reports.index','chart','التقارير','admin.reports.*'],
            ],
            'التعليم والشهادات' => [
                ['admin.academic.index','institution','الإدارة الأكاديمية','admin.academic.*'],
                ['admin.learning.index','book','المواد التعليمية','admin.learning.*'],
                ['admin.quizzes.index','list','الاختبارات الإلكترونية','admin.quizzes.*'],
                ['admin.pro.studio','award','استوديو الشهادات','admin.pro.studio'],
                ['certificates.ocr','eye','قراءة الشهادة','certificates.ocr*'],
                ['admin.ai.index','spark','المساعد الذكي','admin.ai.*'],
            ],
            'الخدمات والإعدادات' => [
                ['admin.payments.index','wallet','الأسعار والمدفوعات','admin.payments.*'],
                ['admin.support.index','help','مركز الدعم الفني','admin.support.*'],
                ['admin.notifications.index','bell','إرسال الإشعارات','admin.notifications.*'],
                ['admin.settings.index','settings','إعدادات الموقع','admin.settings.*'],
            ],
        ] as $group => $links)
            <span class="ev-group">{{ __($group) }}</span>
            @foreach($links as $link)
                @php $active = request()->routeIs(...array_slice($link, 3)); @endphp
                <a class="{{ $active ? 'active' : '' }}" href="{{ route($link[0]) }}" @if($active) aria-current="page" @endif>
                    <svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}?v=2#{{ $link[1] }}"/></svg>
                    {{ __($link[2]) }}
                </a>
            @endforeach
        @endforeach
    </nav>
    <div class="ev-side-footer">
        <a href="{{ route('home') }}"><svg class="i"><use href="{{ asset('icons.svg') }}?v=2#globe"/></svg>{{ __('عرض الموقع') }}</a>
        <form action="{{ route('logout') }}" method="post">
            @csrf
            <button type="submit" title="{{ __('تسجيل الخروج') }}" aria-label="{{ __('تسجيل الخروج') }}">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8">
                    <path d="M10 17l5-5-5-5m5 5H3M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/>
                </svg>
            </button>
        </form>
    </div>
</aside>
