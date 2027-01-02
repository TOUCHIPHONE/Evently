@extends('layouts.app')
@section('title',__('مكتبتي التعليمية'))
@section('content')
<section class="evently-module">
    @include('partials.module-header',[
        'icon'=>'book', 'heading'=>__('مكتبتي التعليمية'),
        'intro'=>__('محاضرات وملاحظات دوراتك المسجلة.')
    ])
    <div class="campus-lessons">
        @forelse($materials as $material)
            <details class="card campus-lesson">
                <summary>
                    <svg class="i campus-tile-icon" aria-hidden="true"><use href="{{ asset('icons.svg') }}?v=2#book"/></svg>
                    <span><small>{{ $material->event->title }}</small><strong dir="auto">{{ $material->title }}</strong></span>
                    <svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}?v=2#down"/></svg>
                </summary>
                <p class="campus-reading" dir="auto">{{ $material->content }}</p>
            </details>
        @empty
            <div class="evently-module-empty">
                <p>{{ __('لا توجد مواد تعليمية متاحة لدوراتك حالياً.') }}</p>
                <a class="btn btn-outline" href="{{ route('my.registrations') }}">{{ __('دوراتي') }}</a>
            </div>
        @endforelse
    </div>
    {{ $materials->links('partials.pagination') }}
</section>
@endsection
