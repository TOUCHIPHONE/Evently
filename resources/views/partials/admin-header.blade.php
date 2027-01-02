<header class="ev-top">
    <button type="button" class="ev-icon ev-mobile" data-studio-menu aria-label="{{ __('القائمة') }}" aria-controls="sidebar" aria-expanded="false">
        <svg class="i"><use href="{{ asset('icons.svg') }}#menu"/></svg>
    </button>
    <strong class="ev-page-name">@yield('title',__('لوحة الإدارة'))</strong>
    <div class="ev-account">
        @include('partials.language-switch')
        <button type="button" class="ev-icon" data-theme-toggle aria-label="{{ __('تبديل المظهر') }}">
            <svg class="i"><use href="{{ asset('icons.svg') }}#moon"/></svg>
            <svg class="i"><use href="{{ asset('icons.svg') }}?v=2#sun"/></svg>
        </button>
        @php $unread = auth()->user()->alerts()->whereNull('read_at')->count(); @endphp
        <a class="ev-icon" href="{{ route('notifications.index') }}" aria-label="{{ __('الإشعارات') }} ({{ $unread }})">
            <svg class="i"><use href="{{ asset('icons.svg') }}#bell"/></svg>
            @if($unread)<b>{{ $unread > 99 ? '99+' : $unread }}</b>@endif
        </a>
        <a class="ev-person" href="{{ route('profile') }}" aria-label="{{ __('الملف الشخصي') }}">
            <span>{{ mb_substr(auth()->user()->name,0,1) }}</span>
            <div><strong>{{ auth()->user()->name }}</strong><small>{{ __('مدير المنصة') }}</small></div>
        </a>
    </div>
</header>
