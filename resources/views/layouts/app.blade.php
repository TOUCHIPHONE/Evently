<!doctype html>
<html lang="ar" dir="rtl" data-theme="light"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#16474c">
<style>[data-install-evently][hidden]{display:none!important}</style>
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="{{ $siteSettings['site_description'] ?? 'Evently، إدارة الفعاليات والورش والدورات التدريبية' }}">
<title>@yield('title','الصفحة الرئيسية') · {{ $siteSettings['site_name'] ?? 'Evently' }}</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml"><link rel="stylesheet" href="{{ asset('css/evently.css') }}"><link rel="stylesheet" href="{{ asset('css/evently-pro.css') }}?v=1">
<script>try{document.documentElement.dataset.theme=localStorage.getItem('evently-theme')||'light'}catch(e){}</script>
<link rel="stylesheet" href="{{ asset('css/admin-studio.css') }}?v=2">
<link rel="stylesheet" href="{{ asset('css/admin-pages.css') }}?v=2">
<link rel="stylesheet" href="{{ asset('css/admin-reference.css') }}?v=3">
<link rel="stylesheet" href="{{ asset('css/admin-approved.css') }}?v=1">
@stack('styles')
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
<div class="side-label">{{ $adminArea ? 'لوحة الإدارة' : 'لوحة المنظم' }}</div>
<nav class="sidenav" aria-label="القائمة الرئيسية">
@if($adminArea)
<a class="{{ request()->routeIs('admin.learning.*')?'active':'' }}" href="{{ route('admin.learning.index') }}">المواد التعليمية</a>
<a class="{{ request()->routeIs('admin.ai.*')?'active':'' }}" href="{{ route('admin.ai.index') }}">المساعد الذكي AI</a>
<a class="{{ request()->routeIs('admin.payments.*')?'active':'' }}" href="{{ route('admin.payments.index') }}">الأسعار والمدفوعات</a>
<a class="{{ request()->routeIs('admin.support.*')?'active':'' }}" href="{{ route('admin.support.index') }}">مركز الدعم الفني</a>
<a class="{{ request()->routeIs('admin.academic.*')?'active':'' }}" href="{{ route('admin.academic.index') }}">المدربون والنظام الأكاديمي</a>
<a class="{{ request()->routeIs('admin.quizzes.*')?'active':'' }}" href="{{ route('admin.quizzes.index') }}">الاختبارات الإلكترونية</a>
<a class="{{ request()->routeIs('admin.dashboard')?'active':'' }}" href="{{ route('admin.dashboard') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#grid"></use></svg> نظرة عامة</a>
<a class="{{ request()->routeIs('admin.events.*')?'active':'' }}" href="{{ route('admin.events.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#calendar"></use></svg> الفعاليات والورش</a>
<a class="{{ request()->routeIs('admin.categories.*')?'active':'' }}" href="{{ route('admin.categories.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#layers"></use></svg> التصنيفات</a>
<a class="{{ request()->routeIs('admin.users.*')?'active':'' }}" href="{{ route('admin.users.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#users"></use></svg> المستخدمون</a>
<a class="{{ request()->routeIs('admin.reports.*')?'active':'' }}" href="{{ route('admin.reports.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#chart"></use></svg> التقارير</a>
<a class="{{ request()->routeIs('admin.pro.studio')?'active':'' }}" href="{{ route('admin.pro.studio') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#award"></use></svg> استوديو الشهادات</a>
<a class="{{ request()->routeIs('admin.notifications.*')?'active':'' }}" href="{{ route('admin.notifications.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#bell"></use></svg> إرسال الإشعارات</a>
<a class="{{ request()->routeIs('admin.settings.*')?'active':'' }}" href="{{ route('admin.settings.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#settings"></use></svg> إعدادات الموقع</a>
@else
<a class="{{ request()->routeIs('organizer.index')?'active':'' }}" href="{{ route('organizer.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#calendar"></use></svg> فعالياتي</a>
<a class="{{ request()->routeIs('support.*')?'active':'' }}" href="{{ route('support.index') }}">الدعم الفني</a>
@endif
<a class="{{ request()->routeIs('checkin.*','pro.live*','pro.attendance','pro.display')?'active':'' }}" href="{{ route('checkin.form') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#scan"></use></svg> تسجيل الحضور</a>
</nav><div class="sidebar-end"><img class="studio-sidebar-art" src="{{ asset('images/premium-ticket.svg') }}" alt="" aria-hidden="true"><div class="tiny-note">نظام إدارة حديث وعملي<br>مصمم خصيصًا لجامعتك.</div><a href="{{ route('home') }}" class="side-back"><svg class="i"><use href="{{ asset('icons.svg') }}#arrow"></use></svg> عرض الموقع</a><form action="{{ route('logout') }}" method="post" style="margin-top:8px;width:100%">@csrf<button type="submit" class="side-back" style="width:100%;display:flex;align-items:center;justify-content:center;gap:8px;border:1px solid rgba(255,255,255,.25);border-radius:10px;background:rgba(255,255,255,.08);color:#fff;cursor:pointer;font:inherit;padding:10px"><svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/></svg> تسجيل الخروج</button></form></div>
</aside><button type="button" class="studio-backdrop" aria-label="إغلاق القائمة" hidden></button>
<div class="workspace-main"><header class="workspace-top"><button class="icon-button mobile-menu" type="button" aria-label="القائمة" aria-controls="sidebar" aria-expanded="false" data-studio-menu><svg class="i"><use href="{{ asset('icons.svg') }}#menu"></use></svg></button><div><span class="eyebrow">EVENTLY / WORKSPACE</span><div class="top-greeting">أهلًا، {{ auth()->user()->name }} <span class="wave">✦</span></div></div><div class="top-actions"><button type="button" class="icon-button theme-toggle" aria-label="تبديل المظهر" data-theme-toggle><svg class="i"><use href="{{ asset('icons.svg') }}#moon"></use></svg></button><a class="icon-button" title="الإشعارات" href="{{ route('notifications.index') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#bell"></use></svg>@php $unread=auth()->user()->alerts()->whereNull('read_at')->count(); @endphp @if($unread>0)<span class="studio-notification-count">{{ $unread>99?'99+':$unread }}</span>@endif</a><a class="avatar" href="{{ route('profile') }}" title="الملف الشخصي">{{ mb_substr(auth()->user()->name,0,1) }}</a></div></header>
<main class="workspace-content">@include('partials.flash')@yield('content')</main></div></div>
@else
<header class="site-header"><div class="container nav-inner">
<a class="brand" href="{{ route('home') }}">@if(!empty($siteSettings['logo_path']))<img class="brand-logo" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($siteSettings['logo_path']) }}" alt="الشعار">@else<span class="brand-mark"><svg class="i"><use href="{{ asset('icons.svg') }}#spark"></use></svg></span>@endif<span>evently</span><span class="brand-dot">.</span></a>
<nav class="main-nav" id="siteNav"><a href="{{ route('home') }}" class="{{ request()->routeIs('home')?'nav-active':'' }}">الرئيسية</a><a href="{{ route('events.index') }}" class="{{ request()->routeIs('events.*')?'nav-active':'' }}">استكشف الفعاليات</a><a href="{{ route('calendar') }}" class="{{ request()->routeIs('calendar')?'nav-active':'' }}">التقويم</a>
@auth
@if(auth()->user()->isParticipant())<a class="{{ request()->routeIs('account.dashboard')?'nav-active':'' }}" href="{{ route('account.dashboard') }}">حسابي</a><a href="{{ route('my.registrations') }}">دوراتي</a><a href="{{ route('account.favorites') }}">المفضلة</a><a href="{{ route('learning.participant') }}">مكتبتي التعليمية</a><a href="{{ route('quizzes.index') }}">اختباراتي</a><a href="{{ route('payments.index') }}">مدفوعاتي</a><a href="{{ route('ai.index') }}">المساعد الذكي</a><a href="{{ route('account.certificates') }}">شهاداتي</a><a href="{{ route('pro.passport') }}">جواز المشارك</a><a href="{{ route('pro.recommendations') }}">مقترح لك</a>@endif @if(auth()->user()->isParticipant() || auth()->user()->isOrganizer())<a href="{{ route('support.index') }}">الدعم الفني</a>@endif<a href="{{ route('notifications.index') }}">الإشعارات</a>
@if(auth()->user()->isAdmin())<a href="{{ route('admin.dashboard') }}">لوحة الإدارة</a>@elseif(auth()->user()->isOrganizer())<a href="{{ route('organizer.index') }}">لوحة المنظم</a>@endif
@endauth
</nav><div class="nav-cta"><button type="button" class="btn btn-outline btn-sm" data-install-evently hidden>تثبيت التطبيق</button><button type="button" class="icon-button theme-toggle" data-theme-toggle aria-label="تبديل المظهر"><svg class="i"><use href="{{ asset('icons.svg') }}#moon"></use></svg></button>
@guest<a href="{{ route('login') }}" class="text-link">دخول</a><a href="{{ route('register') }}" class="btn btn-dark btn-sm">إنشاء حساب <svg class="i"><use href="{{ asset('icons.svg') }}#arrow"></use></svg></a>
@else
@if(request()->routeIs('events.show'))<a class="icon-button pd-header-bell" href="{{ route('notifications.index') }}" aria-label="الإشعارات"><svg class="i"><use href="{{ asset('icons.svg') }}#bell"/></svg>@php $detailUnread=auth()->user()->alerts()->whereNull('read_at')->count(); @endphp @if($detailUnread>0)<span>{{ min(99,$detailUnread) }}{{ $detailUnread>99?'+':'' }}</span>@endif</a>
@endif
<a href="{{ route('profile') }}" class="avatar avatar-nav" title="حسابي">{{ mb_substr(auth()->user()->name,0,1) }}</a><form action="{{ route('logout') }}" method="post">@csrf<button class="text-link logout-link" type="submit">خروج</button></form>@endguest
<button type="button" aria-label="القائمة" class="icon-button mobile-menu" onclick="document.getElementById('siteNav').classList.toggle('open')"><svg class="i"><use href="{{ asset('icons.svg') }}#menu"></use></svg></button></div>
</div></header><main>@include('partials.flash')@yield('content')</main><footer class="footer"><div class="container footer-inner"><a class="brand" href="{{ route('home') }}"><span class="brand-mark"><svg class="i"><use href="{{ asset('icons.svg') }}#spark"></use></svg></span>evently<span class="brand-dot">.</span></a><span>مكان واحد لتجارب تستحق الحضور.</span><small>© {{ date('Y') }} Evently · مشروع تخرج IT</small></div></footer>
@endif
<script src="{{ asset('js/evently.js') }}" defer></script>
@if($workspace)
<script src="{{ asset('js/admin-studio.js') }}?v=1" defer></script>
<script src="{{ asset('js/admin-pages.js') }}?v=2" defer></script>
@endif
<script src="{{ asset('js/pwa.js') }}" defer></script>
@stack('scripts')
</body></html>
