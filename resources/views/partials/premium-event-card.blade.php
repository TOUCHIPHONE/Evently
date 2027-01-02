@php
 $kind=['event'=>'فعالية','course'=>'دورة','workshop'=>'ورشة'][$event->type];
 $saved=in_array($event->id,$favoriteIds,true);
 $seats=$event->seatsLeft();
 $available=$event->isBookable() && $seats>0;
 $poster=$event->poster();
@endphp
<article class="ph-card">
 <div class="ph-cover"><a href="{{ route('events.show',$event->slug) }}"><img src="{{ $poster }}" alt="صورة {{ $event->title }}" width="480" height="200" loading="lazy" data-fallback="{{ asset('images/default-'.$event->type.'.svg') }}"></a><span class="ph-kind">{{ __($kind) }}</span>
 @if(auth()->user()?->isParticipant())
 <form method="post" action="{{ route('events.favorite',$event) }}" class="ph-favorite">@csrf<button type="submit" aria-label="{{ $saved?__('إزالة من المفضلة'):__('إضافة إلى المفضلة') }}" title="{{ $saved?__('إزالة من المفضلة'):__('إضافة إلى المفضلة') }}" aria-pressed="{{ $saved?'true':'false' }}"><svg class="i" @if($saved) style="fill:currentColor" @endif><use href="{{ asset('icons.svg') }}#bookmark"/></svg></button></form>
 @elseif(auth()->guest())<a class="ph-favorite" href="{{ route('login') }}" aria-label="{{ __('سجل الدخول لإضافة الفعالية إلى المفضلة') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#bookmark"/></svg></a>@endif
 </div>
 <div class="ph-card-body"><a class="ph-card-title" href="{{ route('events.show',$event->slug) }}">{{ $event->title }}</a><p>{{ $event->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($event->description),100) }}</p>
 <div class="ph-meta"><span><svg class="i"><use href="{{ asset('icons.svg') }}#calendar"/></svg><bdi>{{ $event->starts_at->format('Y/m/d') }}</bdi></span><span title="{{ $event->location }}"><svg class="i"><use href="{{ asset('icons.svg') }}#pin"/></svg><span>{{ $event->location }}</span></span></div>
 <div class="ph-card-foot"><span class="ph-availability {{ $available?'open':'' }}"><i></i>{{ $available?$seats.' '.__('مقعد متاح'):($event->isBookable()?__('اكتملت المقاعد'):__('انتهى التسجيل')) }}</span><a class="ph-circle" href="{{ route('events.show',$event->slug) }}" aria-label="تفاصيل {{ $event->title }}"><svg class="i"><use href="{{ asset('icons.svg') }}#arrow"/></svg></a></div></div>
</article>
