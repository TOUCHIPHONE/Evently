@extends('layouts.app')
@section('title',__('المفضلة'))
@section('content')
<section class="container section campus-saved">
    <h1>{{ __('المفضلة') }}</h1>
    @if($events->count())
        <div class="card-grid">
            @foreach($events as $favorite)
                @include('partials.event-card',['event'=>$favorite->event,'favoriteIds'=>[$favorite->event->id]])
            @endforeach
        </div>
        {{ $events->links('partials.pagination') }}
    @else
        <div class="empty-state">
            <h3>{{ __('لا توجد فعاليات محفوظة') }}</h3>
            <a href="{{ route('events.index') }}" class="btn btn-primary">{{ __('استكشف الفعاليات') }}</a>
        </div>
    @endif
</section>
@endsection
