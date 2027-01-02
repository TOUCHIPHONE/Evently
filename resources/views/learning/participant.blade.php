@extends('layouts.app')
@section('title',__('مكتبتي التعليمية'))
@section('content')
<section class="evently-module">
<h1>{{ __('مكتبتي التعليمية') }}</h1><p>{{ __('محاضرات وملاحظات دوراتك المسجلة.') }}</p>
<div class="evently-module-grid">@forelse($materials as $material)
<article class="card" style="padding:24px;margin-block:16px">
<small>{{ $material->event->title }}</small><h2>{{ $material->title }}</h2>
<p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $material->content }}</p>
</article>
@empty<p class="evently-module-empty">{{ __('لا توجد مواد تعليمية متاحة لدوراتك حالياً.') }}</p>@endforelse</div>
{{ $materials->links() }}
</section>
@endsection
