@extends('layouts.app')
@section('title','ورش مقترحة لك')
@section('content')
<section class="container section"><div class="page-header"><div><span class="section-kicker">EVENTLY / DISCOVER</span><h1>قد تناسبك هذه الورش</h1><p>اقتراحات محلية تعتمد على تصنيفات الأنشطة التي سجلت فيها أو أضفتها للمفضلة، بدون إرسال بياناتك إلى خدمات خارجية.</p></div><a class="btn btn-outline" href="{{ route('account.dashboard') }}">حسابي</a></div>
<div class="pro-suggestion-grid">
@forelse($events as $event)
<article class="panel pro-suggestion"><img src="{{ $event->poster() }}" alt=""><div class="pro-suggestion-copy"><span class="section-kicker">{{ $event->category?->name }} / {{ ['workshop'=>'ورشة','course'=>'دورة','event'=>'فعالية'][$event->type] }}</span><h3>{{ $event->title }}</h3><p>{{ $event->excerpt ?: 'تجربة تدريبية جديدة تنتظرك.' }}</p><small>{{ $event->starts_at->format('Y/m/d h:i A') }} · {{ $event->location }}</small><a class="btn btn-primary btn-sm" href="{{ route('events.show',$event) }}">التفاصيل والحجز</a></div></article>
@empty<div class="panel empty-state"><h3>لا توجد فعاليات قادمة حاليًا</h3><a class="btn btn-outline" href="{{ route('events.index') }}">عرض جميع الفعاليات</a></div>
@endforelse
</div>
</section>
@endsection