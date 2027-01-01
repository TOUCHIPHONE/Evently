@extends('layouts.app')
@section('title','مكتبتي التعليمية')
@section('content')
<section class="container" style="padding-block:40px">
<h1>مكتبتي التعليمية</h1><p>محاضرات وملاحظات دوراتك المسجلة.</p>
@forelse($materials as $material)
<article class="card" style="padding:24px;margin-block:16px">
<small>{{ $material->event->title }}</small><h2>{{ $material->title }}</h2>
<p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $material->content }}</p>
</article>
@empty<p>لا توجد مواد تعليمية متاحة لدوراتك حالياً.</p>@endforelse
{{ $materials->links() }}
</section>
@endsection
