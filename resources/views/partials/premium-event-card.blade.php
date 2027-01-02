@php
    [$kind,$symbol] = ['event'=>['فعالية','calendar'],'course'=>['دورة','cap'],'workshop'=>['ورشة','tool']][$event->type];
    $saved = in_array($event->id,$favoriteIds ?? [],true);
    $seats = $event->seatsLeft();
    $bookable = $event->isBookable();
    $available = $bookable && $seats>0;
    $cover = $event->publicImage($event->cover_image) ?? asset('images/'.$event->type.'.webp');
    $detail = route('events.show',$event->slug);
@endphp
<article class="ph-card" data-kind="{{ $event->type }}">
    <div class="ph-cover">
        <a href="{{ $detail }}" aria-label="{{ $event->title }}">
            <img src="{{ $cover }}" alt="" width="820" height="461" loading="lazy">
        </a>
        <span class="ph-kind"><svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#{{ $symbol }}"/></svg>{{ __($kind) }}</span>
        @if(auth()->user()?->isParticipant())
            <form method="post" action="{{ route('events.favorite',$event) }}" class="ph-favorite">
                @csrf
                <button type="submit" aria-label="{{ $saved?__('إزالة من المفضلة'):__('إضافة إلى المفضلة') }} · {{ $event->title }}" aria-pressed="{{ $saved?'true':'false' }}">
                    <svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#bookmark"/></svg>
                </button>
            </form>
        @elseif(auth()->guest())
            <a class="ph-favorite" href="{{ route('login') }}" aria-label="{{ __('سجل الدخول لإضافة الفعالية إلى المفضلة') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#bookmark"/></svg></a>
        @endif
    </div>
    <div class="ph-card-body">
        <div class="ph-meta"><svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#calendar"/></svg>
            <time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</time>
            <span>·</span><bdi>{{ $event->starts_at->format('H:i') }}</bdi>
        </div>
        <h3><a href="{{ $detail }}">{{ $event->title }}</a></h3>
        @if($showExcerpt ?? false)
            <p class="ph-excerpt">{{ $event->category?->name }} · {{ $event->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($event->description),100) }}</p>
        @endif
        <div class="ph-meta"><svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#pin"/></svg>{{ $event->location }}</div>
        <div class="ph-card-foot">
            <span @if($available) class="ph-open" @endif><svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#users"/></svg>
                {{ $available?$seats.' '.__('مقعد متاح'):($bookable?__('اكتملت المقاعد'):__('انتهى التسجيل')) }}
            </span>
            <strong>{{ $event->price_iqd ? number_format($event->price_iqd).' '.__('د.ع') : __('مجاني') }}</strong>
        </div>
    </div>
</article>
