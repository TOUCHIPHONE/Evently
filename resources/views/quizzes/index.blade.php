@extends('layouts.app')
@section('title','اختباراتي')
@section('content')
<section class="container" style="padding-block:40px"><h1>اختباراتي</h1><p>اختبارات الفعاليات والدورات المسجل بها.</p>
@forelse($quizzes as $quiz)<article class="card" style="padding:20px;margin-block:12px"><h2>{{ $quiz->title }}</h2><p>{{ $quiz->event->title }} · {{ $quiz->duration_minutes }} دقيقة · النجاح {{ $quiz->pass_percent }}% · {{ $quiz->required_for_certificate?'إلزامي للشهادة':'اختياري' }}</p><a class="btn btn-dark" href="{{ route('quizzes.show',$quiz) }}">عرض الاختبار</a></article>@empty<p>لا توجد اختبارات متاحة.</p>@endforelse
{{ $quizzes->links() }}</section>
@endsection
