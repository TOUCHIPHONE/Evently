@extends('layouts.app')
@section('title','إدارة الفعاليات')
@section('content')
@include('partials.studio-page-hero',['heading'=>'الفعاليات والورش','description'=>'إدارة وتنظيم الدورات التدريبية وورش العمل والفعاليات التعليمية بسهولة.','art'=>'events'])
@include('partials.approved-metrics')
<section class="approved-event-list {{ $view==='list'?'panel approved-table-panel':'' }}">
@include('partials.approved-filters')
@if($view==='grid')@include('partials.approved-event-cards')@else @include('partials.approved-event-table')@endif
@include('partials.approved-pagination')
</section>
@endsection