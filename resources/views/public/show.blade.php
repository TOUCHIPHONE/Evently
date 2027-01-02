@extends('layouts.app')
@section('title',$event->title)
@push('styles')
<link rel="stylesheet" href="{{ asset('css/public-detail.css') }}?v=2">
@endpush
@push('scripts')
<script src="{{ asset('js/public-detail.js') }}?v=1" defer></script>
@endpush
@section('content')
@php
 $kind=in_array($event->type,['course','workshop','event'],true)?$event->type:'event';
 $label=['course'=>'الدورة','workshop'=>'الورشة','event'=>'الفعالية'][$kind];
 $kindLabel=['course'=>'دورة تدريبية','workshop'=>'ورشة عملية','event'=>'فعالية'][$kind];
 $category=$event->category?->name??__('عام');
 $left=$event->seatsLeft();$registered=(int)$event->confirmed_count;$pct=$event->capacity?min(100,round(100*$registered/$event->capacity)):0;
 $open=$event->isBookable();$participant=auth()->user()?->isParticipant();$booked=$myRegistration?->status==='confirmed';
 $status=$event->ends_at->isPast()?'انتهت':(!$open?'التسجيل مغلق':($left?'التسجيل متاح':'المقاعد مكتملة'));
 $date=fn($d)=>$d->format('Y/m/d');
 $time=fn($d)=>app()->getLocale()==='en'?$d->format('h:i A'):$d->format('h:i').' '.($d->format('A')==='AM'?'ص':'م');
 $poster=$event->poster();$custom=$poster!==asset('images/default-'.$kind.'.svg');
 $url=route('events.show',$event->slug);
@endphp
<div class="pd-page pd-{{ $kind }}">
<section class="pd-hero"><div class="pd-shell pd-hero-inner">
<div class="pd-intro"><nav class="pd-crumb" aria-label="{{ __('مسار الصفحة') }}"><a href="{{ route('home') }}">{{ __('الرئيسية') }}</a><span>‹</span><a href="{{ route('events.index') }}">{{ __('الفعاليات') }}</a><span>‹</span><span>{{ $event->title }}</span></nav>
<span class="pd-kind">{{ __($kindLabel) }}</span><div class="pd-title-line"><h1>{{ $event->title }}</h1>@if($participant)<form method="post" action="{{ route('events.favorite',$event) }}">@csrf<button class="pd-hero-save {{ $isFavorite?'saved':'' }}" type="submit" aria-label="{{ $isFavorite?__('إزالة من المفضلة'):__('إضافة إلى المفضلة') }}" aria-pressed="{{ $isFavorite?'true':'false' }}">@include('partials.detail-icon',['icon'=>'bookmark'])</button></form>@endif</div><p>{{ $event->excerpt ?: \Illuminate\Support\Str::limit($event->description,180) }}</p></div>
<div class="pd-art {{ $custom?'pd-custom-art':'' }}"><img src="{{ $custom?$poster:asset('images/detail-'.$kind.'.svg') }}" alt="{{ $custom?$event->title:'' }}" width="640" height="300"></div></div></section>
<div class="pd-shell pd-layout"><div class="pd-main">
<section class="pd-panel pd-meta" aria-label="{{ __('معلومات النشاط') }}">@foreach([['calendar','التاريخ',$date($event->starts_at)],['clock','الوقت',$time($event->starts_at)],['pin','المكان',$event->location],['grid','التصنيف',$category]] as [$icon,$title,$value])<div class="pd-meta-item"><span class="pd-icon">@include('partials.detail-icon',['icon'=>$icon])</span><div><span>{{ __($title) }}</span><strong class="{{ $icon==='grid'?'pd-category':'' }}">{{ $value }}</strong></div></div>@endforeach</section>
<article class="pd-panel pd-description"><h2>@include('partials.detail-icon',['icon'=>'info']) {{ __('عن :type',['type'=>__($label)]) }}</h2><div class="pd-copy">{{ $event->description }}</div></article>
<section class="pd-panel pd-benefits"><h2>@include('partials.detail-icon',['icon'=>'spark']) {{ __('معلومات المشاركة') }}</h2><div class="pd-benefit-grid">@foreach([['layers','التصنيف',$category],['calendar','الجلسات',$event->sessions->count().' '.__('جلسة')],['clock','الفترة',$date($event->starts_at).' – '.$date($event->ends_at)],['award','شهادة المشاركة',__('بعد حضور :percent%',['percent'=>$event->certificate_threshold])]] as [$icon,$title,$value])<div>@include('partials.detail-icon',['icon'=>$icon])<strong>{{ __($title) }}</strong><small>{{ $value }}</small></div>@endforeach</div></section>
<section class="pd-panel pd-sessions"><h2>@include('partials.detail-icon',['icon'=>'calendar']) {{ __('مواعيد الجلسات') }}</h2><div class="pd-session-list">@forelse($event->sessions as $session)<div class="pd-session"><span class="pd-number">{{ sprintf('%02d',$loop->iteration) }}</span><strong>{{ $session->title }}</strong><span class="pd-session-date">@include('partials.detail-icon',['icon'=>'calendar']) <bdi>{{ $date($session->starts_at) }}@if(!$session->starts_at->isSameDay($session->ends_at)) – {{ $date($session->ends_at) }}@endif</bdi></span><span class="pd-session-time">@include('partials.detail-icon',['icon'=>'clock']) <bdi>{{ $time($session->starts_at) }} – {{ $time($session->ends_at) }}</bdi></span></div>@empty<p class="pd-empty">{{ __('لم تُضف مواعيد جلسات بعد.') }}</p>@endforelse</div></section>
@auth @if($participant && $booked && $myRegistration?->attendance?->count())<article class="pd-panel pd-rating"><span class="section-kicker">{{ __('شاركنا رأيك') }}</span><h2>{{ __('كيف كانت التجربة؟') }}</h2><form action="{{ route('events.rate',$event) }}" method="post" class="rating-form">@csrf<div class="rating-stars">@for($i=5;$i>=1;$i--)<input id="star{{ $i }}" type="radio" name="rating" value="{{ $i }}" @checked(($myRating?->rating ?? 0)===$i)><label for="star{{ $i }}">★</label>@endfor</div><div class="form-grid"><label>{{ __('تقييم المدرب') }}<select name="trainer_rating"><option value="">{{ __('اختر تقييمًا') }}</option>@for($i=5;$i>=1;$i--)<option value="{{ $i }}" @selected(($myRating?->trainer_rating??null)===$i)>{{ $i }} / 5</option>@endfor</select></label><label>{{ __('تقييم المحتوى') }}<select name="content_rating"><option value="">{{ __('اختر تقييمًا') }}</option>@for($i=5;$i>=1;$i--)<option value="{{ $i }}" @selected(($myRating?->content_rating??null)===$i)>{{ $i }} / 5</option>@endfor</select></label><label>{{ __('تقييم التنظيم') }}<select name="organization_rating"><option value="">{{ __('اختر تقييمًا') }}</option>@for($i=5;$i>=1;$i--)<option value="{{ $i }}" @selected(($myRating?->organization_rating??null)===$i)>{{ $i }} / 5</option>@endfor</select></label></div><textarea name="comment" rows="3" placeholder="{{ __('اكتب ملاحظة اختيارية...') }}">{{ $myRating?->comment }}</textarea><button class="btn btn-primary" type="submit">{{ __('حفظ التقييم') }}</button></form></article>@endif @endauth
</div><aside class="pd-aside"><section class="pd-panel pd-booking" aria-label="{{ __('حجز المقعد') }}">
<div class="pd-status-row"><span class="pd-status {{ $open&&$left?'available':'closed' }}">@include('partials.detail-icon',['icon'=>$open&&$left?'check':'clock']) {{ __($status) }}</span></div>
<div class="pd-occupancy"><div class="pd-ring"><svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="49" stroke="#f4e7ca" stroke-width="11" fill="none"/><circle cx="60" cy="60" r="49" pathLength="100" stroke="#008f68" stroke-width="11" stroke-linecap="round" fill="none" stroke-dasharray="{{ $pct }} {{ 100-$pct }}" transform="rotate(-90 60 60)" @if($pct===0) opacity="0" @endif/></svg><div><strong>{{ $pct }}%</strong><small>{{ __('نسبة التسجيل') }}</small></div></div><div class="pd-seat"><span class="pd-icon">@include('partials.detail-icon',['icon'=>'users'])</span><div><strong><bdi>{{ $registered }} / {{ $event->capacity }}</bdi></strong><small>{{ __('عدد المسجلين / المقاعد') }}</small><small>{{ $left }} {{ __('مقعد متاح') }}</small></div></div></div>
<div class="pd-book-actions"><p><strong>{{ (int)$event->price_iqd>0?number_format($event->price_iqd).' د.ع':__('مجاني') }}</strong></p>
@if($booked)<div class="pd-notice good">{{ __('أنت مسجّل بالفعل.') }}</div><a class="btn btn-primary btn-block pd-primary" href="{{ route('tickets.show',$myRegistration) }}">@include('partials.detail-icon',['icon'=>'ticket']) {{ __('عرض تذكرتي') }}</a>
@elseif(!$open)<div class="pd-notice">{{ __('التسجيل غير متاح الآن.') }}</div>
@elseif($participant && $left>0 && (int)$event->price_iqd>0)<form action="{{ route('payments.request',$event) }}" method="post">@csrf<button class="btn btn-primary btn-block pd-primary" type="submit">{{ __('طلب الدفع اليدوي') }}</button><p>{{ __('الطلب لا يحجز مقعداً. تواصل مع الإدارة قبل دفع أي مبلغ.') }}</p></form>
@elseif($participant && $left>0)<form action="{{ route('events.register',$event) }}" method="post">@csrf<button class="btn btn-primary btn-block pd-primary" type="submit">@include('partials.detail-icon',['icon'=>'users']) {{ __('التسجيل في :type',['type'=>__($label)]) }}</button></form>
@elseif($participant)<form action="{{ route('events.waitlist',$event) }}" method="post">@csrf<button class="btn btn-primary btn-block pd-primary" type="submit">{{ __('الانضمام إلى قائمة الانتظار') }}</button></form>
@elseif(auth()->guest())<a href="{{ route('login') }}" class="btn btn-primary btn-block pd-primary">{{ __('سجّل الدخول للحجز') }}</a>
@else<div class="pd-notice">{{ __('الحجز متاح لحسابات المشاركين فقط.') }}</div>@endif
@if($participant)<form action="{{ route('events.favorite',$event) }}" method="post">@csrf<button class="btn btn-outline btn-block pd-secondary" type="submit">@include('partials.detail-icon',['icon'=>'bookmark']) {{ $isFavorite?__('إزالة من المفضلة'):__('إضافة إلى المفضلة') }}</button></form>@elseif(auth()->guest())<a class="btn btn-outline btn-block pd-secondary" href="{{ route('login') }}">@include('partials.detail-icon',['icon'=>'bookmark']) {{ __('إضافة إلى المفضلة') }}</a>@endif
@if($participant && $booked && $event->starts_at->gt(now()->addDay()))<form action="{{ route('events.reminder',$event) }}" method="post">@csrf<button class="btn btn-outline btn-block pd-secondary" type="submit">@include('partials.detail-icon',['icon'=>'bell']) {{ __('تذكير قبل 24 ساعة') }}</button></form>@endif
</div><div class="pd-book-facts"><span>{{ __('آخر موعد للتسجيل') }}</span><strong><bdi>{{ $date($event->registration_ends_at) }} {{ $time($event->registration_ends_at) }}</bdi></strong></div>
<div class="pd-share"><span>{{ __('مشاركة :type',['type'=>__($label)]) }}</span><div><a aria-label="{{ __('مشاركة عبر واتساب') }}" title="واتساب" href="https://wa.me/?text={{ rawurlencode($event->title.' '.$url) }}" target="_blank" rel="noopener noreferrer">@include('partials.detail-icon',['icon'=>'whatsapp'])</a><a aria-label="{{ __('مشاركة عبر تيليجرام') }}" title="تيليجرام" href="https://t.me/share/url?url={{ rawurlencode($url) }}&amp;text={{ rawurlencode($event->title) }}" target="_blank" rel="noopener noreferrer">@include('partials.detail-icon',['icon'=>'telegram'])</a><button type="button" data-detail-copy="{{ $url }}" aria-label="{{ __('نسخ رابط الفعالية') }}" title="{{ __('نسخ الرابط') }}">@include('partials.detail-icon',['icon'=>'share'])</button></div></div><p class="pd-copy-result" role="status" aria-live="polite"></p></section>
@include('partials.public-event-people')
</aside></div></div>
@if($directoryTrainer || $academicDepartment)
<section class="container" style="padding-block:24px"><article class="pd-panel">
<h2>{{ __('المدرب والجهة الأكاديمية') }}</h2>
@if($directoryTrainer)<h3>{{ $directoryTrainer->name }}</h3><p>{{ $directoryTrainer->specialty }}</p><p style="white-space:pre-wrap">{{ $directoryTrainer->bio }}</p>@endif
@if($academicDepartment)<p>{{ $academicDepartment->university }} / {{ $academicDepartment->college }} / {{ $academicDepartment->name }}</p>@endif
</article></section>
@endif
@endsection