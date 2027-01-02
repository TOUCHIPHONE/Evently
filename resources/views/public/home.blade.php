@extends('layouts.app')
@section('title',__('اكتشف الفعاليات والدورات'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/premium-home.css') }}?v=1">@endpush
@section('content')
<section class="ph-hero">
 <svg class="ph-waves" viewBox="0 0 1440 620" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="wave" x2="1" y2="1"><stop stop-color="#72b1a2" stop-opacity=".36"/><stop offset="1" stop-color="#17484a" stop-opacity=".1"/></linearGradient></defs><path d="M0 95Q180 20 335 165T660 235Q790 290 870 470T1440 530V620H0Z" fill="url(#wave)"/><path d="M0 480Q250 300 485 430T830 465T1440 180V620H0Z" fill="#0c484b" opacity=".57"/></svg>
 <div class="container ph-hero-grid">
  <div class="ph-copy"><span class="ph-tag">✦ &nbsp; {{ __('اكتشف · شارك · تطوّر') }}</span><h1>{{ __('مساحة تجمع') }}<br><em>{{ __('الأفكار') }}</em> {{ __('بالناس.') }}</h1><p>{{ __('اكتشف فعاليات ملهمة، وورشًا تطبيقية، ودورات تنمّي مهاراتك وتوسّع شبكة معارفك، كل ذلك في مكان واحد.') }}</p>
  <div class="ph-actions"><a class="ph-btn ph-gold" href="{{ route('events.index') }}">{{ __('اكتشف الفعاليات') }} <svg class="i"><use href="{{ asset('icons.svg') }}#arrow"/></svg></a><a class="ph-btn ph-outline" href="#how"><span class="ph-play">▷</span> {{ __('كيف يعمل؟') }}</a></div></div>
  <img class="ph-hero-art" src="{{ asset('images/premium-hero.svg') }}" alt="بطاقة فعالية رقمية مزينة بتقويم وتذكرة" width="690" height="490" fetchpriority="high">
 </div>
 <div class="container ph-benefit-wrap"><div class="ph-benefits">
 @foreach([['calendar','فعاليات متنوعة','في مجالات مختلفة'],['users','مجتمع نشط','من المتعلمين والخبراء'],['award','تجربة موثوقة','حجز آمن وسهل'],['bolt','تطوير مستمر','تعلم وتطبيق عملي']] as [$icon,$title,$desc])
 <div class="ph-benefit"><svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#{{ $icon }}"/></svg><div><strong>{{ __($title) }}</strong><span>{{ __($desc) }}</span></div></div>
 @endforeach
 </div></div>
</section>
<section class="container ph-discover" id="discover">
 <div class="ph-heading"><span>{{ __('استكشف ما يناسبك') }}</span><h2>{{ __('فعاليات، ورش، ودورات مختارة.') }}</h2><i></i></div>
 <nav class="ph-tabs" aria-label="{{ __('أنواع الفعاليات') }}">
 @foreach([['all','الكل',null],['event','الفعاليات','calendar'],['workshop','الورش','users'],['course','الدورات','cap']] as [$key,$title,$icon])
 <a href="{{ route('home',$key==='all'?[]:['type'=>$key]) }}#discover" class="{{ $type===$key?'selected':'' }}" @if($type===$key) aria-current="true" @endif>@if($icon)<svg class="i"><use href="{{ asset('icons.svg') }}#{{ $icon }}"/></svg>@endif {{ __($title) }}</a>
 @endforeach
 </nav>
 <div class="ph-cards">
 @forelse($featured as $event)
 @include('partials.premium-event-card')
 @empty
 <div class="ph-empty"><svg class="i"><use href="{{ asset('icons.svg') }}#calendar"/></svg><h3>{{ __('لا توجد فعاليات منشورة في هذا القسم حالياً.') }}</h3><a href="{{ route('events.index') }}">{{ __('تصفح جميع الفعاليات') }}</a></div>
 @endforelse
 </div>
</section>
<section class="container ph-how" id="how"><div class="ph-how-panel"><div class="ph-heading"><span>{{ __('من الاكتشاف إلى الحضور') }}</span><h2>{{ __('ثلاث خطوات فقط للمشاركة.') }}</h2></div>
 <div class="ph-steps">
 @foreach([['search','اكتشف ما يهمك','تصفح الفعاليات والورش والدورات.'],['ticket','احجز مقعدك بسهولة','اختر المناسبة واحجز خلال ثوانٍ.'],['calendar-check','احضر واستفد','شارك وتعلّم ووسّع شبكة معارفك.']] as $index=>[$icon,$title,$desc])
 <div class="ph-step"><div class="ph-step-icon"><svg class="i"><use href="{{ asset('icons.svg') }}#{{ $icon }}"/></svg><b>{{ $index+1 }}</b></div><h3>{{ __($title) }}</h3><p>{{ __($desc) }}</p></div>
 @endforeach
 </div></div></section>
<section class="container ph-cta"><div class="ph-cta-panel"><div><span class="ph-tag"><svg class="i"><use href="{{ asset('icons.svg') }}#users"/></svg> {{ __('انضم إلى مجتمع evently') }}</span><h2>{{ __('ابدأ رحلتك المعرفية اليوم.') }}</h2><p>{{ __('فعاليات ملهمة وتجارب تعلم حقيقية في انتظارك.') }}</p><div class="ph-actions"><a href="{{ route('events.index') }}" class="ph-btn ph-gold">{{ __('استكشف الفعاليات الآن') }} <svg class="i"><use href="{{ asset('icons.svg') }}#arrow"/></svg></a>
 @if(auth()->user()?->isAdmin())<a href="{{ route('admin.events.create') }}" class="ph-btn ph-outline"><svg class="i"><use href="{{ asset('icons.svg') }}#plus"/></svg> {{ __('إنشاء فعالية') }}</a>@elseif(auth()->guest())<a href="{{ route('register') }}" class="ph-btn ph-outline"><svg class="i"><use href="{{ asset('icons.svg') }}#plus"/></svg> {{ __('إنشاء حساب') }}</a>@endif
 </div></div><img src="{{ asset('images/premium-ticket.svg') }}" alt="" width="480" height="220" loading="lazy"></div></section>
@endsection
