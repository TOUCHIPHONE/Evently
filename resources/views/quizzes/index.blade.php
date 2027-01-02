@extends('layouts.app')
@section('title',__('اختباراتي'))
@section('content')
<section class="evently-module"><h1>{{ __('اختباراتي') }}</h1><p>{{ __('اختبارات الفعاليات والدورات المسجل بها.') }}</p>
<div class="evently-module-grid">@forelse($quizzes as $quiz)<article class="card" style="padding:20px;margin-block:12px"><h2>{{ $quiz->title }}</h2><p>{{ $quiz->event->title }} · {{ $quiz->duration_minutes }} {{ __('دقيقة') }} · {{ __('النجاح') }} {{ $quiz->pass_percent }}% · {{ $quiz->required_for_certificate?__('إلزامي للشهادة'):__('اختياري') }}</p><a class="btn btn-dark" href="{{ route('quizzes.show',$quiz) }}">{{ __('عرض الاختبار') }}</a></article>@empty<p class="evently-module-empty">{{ __('لا توجد اختبارات متاحة.') }}</p>@endforelse</div>
{{ $quizzes->links() }}</section>
@endsection
