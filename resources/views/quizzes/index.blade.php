@extends('layouts.app')
@section('title',__('اختباراتي'))
@section('content')
<section class="evently-module">
    @include('partials.module-header',[
        'icon'=>'list','heading'=>__('اختباراتي'),
        'intro'=>__('اختبارات الفعاليات والدورات المسجل بها.')
    ])
    <div class="evently-module-grid">
        @forelse($quizzes as $quiz)
            <article class="card campus-quiz">
                <small>{{ $quiz->event->title }}</small>
                <h2>{{ $quiz->title }}</h2>
                <dl>
                    <div><dt>{{ __('المدة') }}</dt><dd>{{ $quiz->duration_minutes }} {{ __('دقيقة') }}</dd></div>
                    <div><dt>{{ __('درجة النجاح') }}</dt><dd>{{ $quiz->pass_percent }}%</dd></div>
                </dl>
                <span>{{ $quiz->required_for_certificate?__('إلزامي للشهادة'):__('اختياري') }}</span>
                <a class="btn btn-dark" href="{{ route('quizzes.show',$quiz) }}">{{ __('عرض الاختبار') }}</a>
            </article>
        @empty
            <p class="evently-module-empty">{{ __('لا توجد اختبارات متاحة.') }}</p>
        @endforelse
    </div>
    {{ $quizzes->links('partials.pagination') }}
</section>
@endsection
