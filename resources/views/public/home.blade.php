@extends('layouts.app')
@section('title',__('اكتشف الفعاليات والدورات'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/premium-home.css') }}?v=2">
@endpush
@section('content')
<section class="ph-hero" aria-labelledby="campus-title">
    <picture class="ph-photo">
        <source srcset="{{ asset('images/campus.webp') }}" type="image/webp">
        <img src="{{ asset('images/premium-hero.svg') }}" alt="" width="1440" height="960" fetchpriority="high">
    </picture>
    <div class="container ph-frame">
        <div class="ph-copy">
            <span class="ph-label"><svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#spark"/></svg>{{ __('منصة الفعاليات الجامعية') }}</span>
            <h1 id="campus-title">{{ __('اكتشف فعاليات') }}<br>{{ __('تُناسب') }} <em>{{ __('شغفك') }}<svg viewBox="0 0 190 15" preserveAspectRatio="none" aria-hidden="true"><path d="M2 13Q77 -7 188 6Q191 7 186 8Q103 3 60 10L71 7Q47 9 3 15Z"/></svg></em></h1>
            <p>{{ __('ورش تطبيقية، دورات تدريبية ولقاءات جامعية في مكان واحد.') }}</p>
            <form class="ph-search" role="search" method="get" action="{{ route('events.index') }}">
                <svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#search"/></svg>
                <input type="search" name="q" aria-label="{{ __('اكتشف الفعاليات') }}" placeholder="{{ __('ابحث عن فعالية أو ورشة أو دورة') }}">
                <div class="ph-select">
                    <select name="type" aria-label="{{ __('النوع') }}">
                        <option value="">{{ __('كل الأنواع') }}</option>
                        <option value="course" @selected($type==='course')>{{ __('الدورات') }}</option>
                        <option value="workshop" @selected($type==='workshop')>{{ __('الورش') }}</option>
                        <option value="event" @selected($type==='event')>{{ __('الفعاليات') }}</option>
                    </select>
                    <svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}?v=2#down"/></svg>
                </div>
                <button type="submit">{{ __('بحث') }}</button>
            </form>
        </div>
    </div>
</section>

<section class="container ph-discover" id="discover" aria-labelledby="discover-title">
    <div class="ph-heading">
        <h2 id="discover-title">{{ __('فعاليات مختارة') }}</h2>
        <nav class="ph-tabs" aria-label="{{ __('أنواع الفعاليات') }}">
            @foreach([['all','الكل','grid'],['course','الدورات','cap'],['workshop','الورش','tool'],['event','الفعاليات','calendar']] as [$key,$title,$icon])
                <a href="{{ route('home',$key==='all'?[]:['type'=>$key]) }}#discover" @if($type===$key) aria-current="true" @endif>
                    <svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#{{ $icon }}"/></svg>{{ __($title) }}
                </a>
            @endforeach
        </nav>
        <a class="ph-all" href="{{ route('events.index',$type==='all'?[]:['type'=>$type]) }}">{{ __('عرض الكل') }}<svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#grid"/></svg></a>
    </div>
    <div class="ph-cards">
        @forelse($featured as $event)
            @include('partials.premium-event-card')
        @empty
            <div class="ph-empty">
                <svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#calendar"/></svg>
                <h3>{{ __('لا توجد فعاليات منشورة في هذا القسم حالياً.') }}</h3>
                <a href="{{ route('events.index') }}">{{ __('تصفح جميع الفعاليات') }}</a>
            </div>
        @endforelse
    </div>
    @if(auth()->user()?->isParticipant())
        @include('partials.learning-links')
    @endif
</section>
<section class="ph-how" id="how">
    <div class="container">
        <h2>{{ __('كيف يعمل؟') }}</h2>
        <div class="ph-steps">
            @foreach([['search','اكتشف ما يهمك','تصفح الفعاليات والورش والدورات.'],['ticket','احجز مقعدك بسهولة','تابع تسجيلك وافتح تذكرة الحضور من حسابك.'],['award','احضر واستفد','نزّل شهادتك بعد استيفاء شروط الحضور والاختبار.']] as [$icon,$title,$desc])
                <div><svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#{{ $icon }}"/></svg><h3>{{ __($title) }}</h3><p>{{ __($desc) }}</p></div>
            @endforeach
        </div>
        @guest
            <a href="{{ route('register') }}" class="btn btn-dark">{{ __('إنشاء حساب') }}</a>
        @else
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.events.create') }}" class="btn btn-dark">{{ __('إنشاء فعالية') }}</a>
            @else
                <a href="{{ route('events.index') }}" class="btn btn-dark">{{ __('اكتشف الفعاليات') }}</a>
            @endif
        @endguest
    </div>
</section>
@endsection
