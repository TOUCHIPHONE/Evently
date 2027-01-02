<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale()==='ar'?'rtl':'ltr' }}" data-theme="light"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="preload" href="{{ asset('fonts/cairo.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#16474c">
<style>[data-install-evently][hidden]{display:none!important}</style>
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="{{ $siteSettings['site_description'] ?? 'Evently، إدارة الفعاليات والورش والدورات التدريبية' }}">
<title>@yield('title',__('الصفحة الرئيسية')) · {{ $siteSettings['site_name'] ?? 'Evently' }}</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml"><link rel="stylesheet" href="{{ asset('css/evently.css') }}"><link rel="stylesheet" href="{{ asset('css/evently-pro.css') }}?v=1">
<script>try{document.documentElement.dataset.theme=localStorage.getItem('evently-theme')||'light'}catch(e){}</script>
<link rel="stylesheet" href="{{ asset('css/admin-studio.css') }}?v=2">
<link rel="stylesheet" href="{{ asset('css/admin-pages.css') }}?v=2">
<link rel="stylesheet" href="{{ asset('css/admin-reference.css') }}?v=3">
<link rel="stylesheet" href="{{ asset('css/admin-approved.css') }}?v=1">
@stack('styles')
<link rel="stylesheet" href="{{ asset('css/evently-interface.css') }}?v=2">
</head><body class="{{ request()->routeIs('home') ? 'premium-home' : (request()->routeIs('events.show')?'premium-detail':'') }}">
@php
  // Check-in is part of the authorized user's dashboard, not the public site layout.
  $checkinArea = request()->routeIs('checkin.*');
  $proArea = request()->is('pro*');
  $adminArea = request()->is('admin*') || (($checkinArea || $proArea) && auth()->user()?->isAdmin());
  $organizerArea = request()->is('organizer*') || (($checkinArea || $proArea) && auth()->user()?->isOrganizer());
  $workspace = $adminArea || $organizerArea;
@endphp
@if($workspace)
<div class="workspace admin-studio {{ request()->routeIs('admin.dashboard') ? 'studio-dashboard' : '' }} {{ request()->routeIs('admin.dashboard','admin.events.index','admin.reports.index') ? 'approved-studio' : '' }}">
<aside class="sidebar" id="sidebar">
<a class="brand brand-sidebar" href="{{ route('home') }}"><span class="brand-mark"><svg class="i"><use href="{{ asset('icons.svg') }}#spark"></use></svg></span><span>evently <small>{{ $adminArea ? 'ADMIN STUDIO' : 'ORGANIZER STUDIO' }}</small></span></a>
<div class="side-label">{{ $adminArea ? __('لوحة الإدارة') : __('لوحة المنظم') }}</div>
<nav class="sidenav" aria-label="{{ __('القائمة الرئيسية') }}">
@if($adminArea)
<a class="{{ request()->routeIs('admin.dashboard')?'active':'' }}" href="{{ route('admin.dashboard') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#grid"></use></svg> {{ __('نظرة عامة') }}</a>
<a class="{{ request()->routeIs('admin.events.*')?'active':'' }}" href="{{ route('admin.events.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#calendar"></use></svg> {{ __('الفعاليات والورش') }}</a>
<a class="{{ request()->routeIs('admin.categories.*')?'active':'' }}" href="{{ route('admin.categories.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#layers"></use></svg> {{ __('التصنيفات') }}</a>
<a class="{{ request()->routeIs('admin.users.*')?'active':'' }}" href="{{ route('admin.users.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#users"></use></svg> {{ __('المستخدمون') }}</a>
<a class="{{ request()->routeIs('admin.reports.*')?'active':'' }}" href="{{ route('admin.reports.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#chart"></use></svg> {{ __('التقارير') }}</a>
<span class="campus-group">{{ __('التعلّم والخدمات') }}</span>
@foreach([
  ['admin.learning','book','المواد التعليمية'], ['admin.quizzes','list','الاختبارات الإلكترونية'],
  ['admin.academic','institution','المدربون والنظام الأكاديمي'], ['admin.ai','spark','المساعد الذكي AI'],
  ['admin.payments','wallet','الأسعار والمدفوعات'], ['admin.support','help','مركز الدعم الفني']
] as [$prefix,$symbol,$caption])
<a class="{{ request()->routeIs($prefix.'.*')?'active':'' }}" href="{{ route($prefix.'.index') }}"><svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}?v=2#{{ $symbol }}"/></svg>{{ __($caption) }}</a>
@endforeach
<span class="campus-group">{{ __('الشهادات والإعدادات') }}</span>
<a class="{{ request()->routeIs('admin.pro.studio')?'active':'' }}" href="{{ route('admin.pro.studio') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#award"></use></svg> {{ __('استوديو الشهادات') }}</a>
<a href="{{ route('certificates.ocr') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#scan"/></svg>{{ __('قراءة الشهادة') }}</a>
<a class="{{ request()->routeIs('admin.notifications.*')?'active':'' }}" href="{{ route('admin.notifications.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#bell"></use></svg> {{ __('إرسال الإشعارات') }}</a>
<a class="{{ request()->routeIs('admin.settings.*')?'active':'' }}" href="{{ route('admin.settings.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#settings"></use></svg> {{ __('إعدادات الموقع') }}</a>
@else
<a class="{{ request()->routeIs('organizer.index')?'active':'' }}" href="{{ route('organizer.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#calendar"></use></svg> {{ __('فعالياتي') }}</a>
<a class="{{ request()->routeIs('support.*')?'active':'' }}" href="{{ route('support.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}?v=2#help"/></svg>{{ __('الدعم الفني') }}</a>
@endif
<a class="{{ request()->routeIs('checkin.*','pro.live*','pro.attendance','pro.display')?'active':'' }}" href="{{ route('checkin.form') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#scan"></use></svg> {{ __('تسجيل الحضور') }}</a>
</nav><div class="sidebar-end"><img class="studio-sidebar-art" src="{{ asset('images/premium-ticket.svg') }}" alt="" aria-hidden="true"><div class="tiny-note">{{ __('نظام إدارة حديث وعملي') }}<br>{{ __('مصمم خصيصًا لجامعتك.') }}</div><a href="{{ route('home') }}" class="side-back"><svg class="i"><use href="{{ asset('icons.svg') }}#arrow"></use></svg> {{ __('عرض الموقع') }}</a><form action="{{ route('logout') }}" method="post" style="margin-top:8px;width:100%">@csrf<button type="submit" class="side-back" style="width:100%;display:flex;align-items:center;justify-content:center;gap:8px;border:1px solid rgba(255,255,255,.25);border-radius:10px;background:rgba(255,255,255,.08);color:#fff;cursor:pointer;font:inherit;padding:10px"><svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/></svg> {{ __('تسجيل الخروج') }}</button></form></div>
</aside><button type="button" class="studio-backdrop" aria-label="{{ __('إغلاق القائمة') }}" hidden></button>
<div class="workspace-main"><header class="workspace-top"><button class="icon-button mobile-menu" type="button" aria-label="{{ __('القائمة') }}" aria-controls="sidebar" aria-expanded="false" data-studio-menu><svg class="i"><use href="{{ asset('icons.svg') }}#menu"></use></svg></button><div><span class="eyebrow">EVENTLY / WORKSPACE</span><div class="top-greeting">{{ __('أهلًا،') }} {{ auth()->user()->name }} <span class="wave">✦</span></div></div><div class="top-actions">@include('partials.language-switch')<button type="button" class="icon-button theme-toggle" aria-label="{{ __('تبديل المظهر') }}" data-theme-toggle><svg class="i"><use href="{{ asset('icons.svg') }}#moon"></use></svg></button><a class="icon-button" title="{{ __('الإشعارات') }}" href="{{ route('notifications.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#bell"></use></svg>@php $unread=auth()->user()->alerts()->whereNull('read_at')->count(); @endphp @if($unread>0)<span class="studio-notification-count">{{ $unread>99?'99+':$unread }}</span>@endif</a><a class="avatar" href="{{ route('profile') }}" title="{{ __('الملف الشخصي') }}">{{ mb_substr(auth()->user()->name,0,1) }}</a></div></header>
<main class="workspace-content">@include('partials.flash')@yield('content')</main></div></div>
@else
@include('partials.site-nav')
<main>@include('partials.flash')@yield('content')</main><footer class="footer"><div class="container footer-inner"><a class="brand" href="{{ route('home') }}"><span class="brand-mark"><svg class="i"><use href="{{ asset('icons.svg') }}#spark"></use></svg></span>evently<span class="brand-dot">.</span></a><span>{{ __('مكان واحد لتجارب تستحق الحضور.') }}</span><small>© {{ date('Y') }} Evently · {{ __('مشروع تخرج IT') }}</small></div></footer>
@endif
<script src="{{ asset('js/evently.js') }}?v=2" defer></script>
@if($workspace)
<script src="{{ asset('js/admin-studio.js') }}?v=1" defer></script>
<script src="{{ asset('js/admin-pages.js') }}?v=2" defer></script>
@endif
<script src="{{ asset('js/pwa.js') }}" defer></script>
@stack('scripts')
</body></html>
