@extends('layouts.app')
@section('title',__('الاختبارات الإلكترونية'))
@section('content')
<div class="evently-module">
@include('partials.module-header',[
    'icon'=>'list', 'heading'=>__('إدارة الاختبارات الإلكترونية'),
    'intro'=>__('إنشاء اختبار للدورة، مع محاولة واحدة لكل تسجيل وتصحيح آلي. يمكن جعل اجتياز الاختبار شرطاً لإصدار الشهادة الجديدة.')
])

<section class="card" style="padding:24px;margin-bottom:20px">

@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<form method="post" action="{{ route('admin.quizzes.store') }}" style="display:grid;gap:12px">
@csrf
<label>الفعالية <select name="event_id" required>@foreach($events as $event)<option value="{{ $event->id }}">{{ $event->title }}</option>@endforeach</select></label>
<label>عنوان الاختبار <input name="title" required maxlength="180" value="{{ old('title') }}"></label>
<label>المدة بالدقائق <input type="number" name="duration_minutes" min="1" max="180" value="20" required></label>
<label>درجة النجاح % <input type="number" name="pass_percent" min="1" max="100" value="60" required></label>
<label><input type="checkbox" name="required_for_certificate" value="1" @checked(old('required_for_certificate'))> اجتياز الاختبار شرط لإصدار الشهادة (لا يؤثر على الشهادات السابقة)</label>
<div id="quiz-questions"></div>
<template id="quiz-question-template"><fieldset style="padding:16px;margin-block:12px;border:1px solid #aaa;border-radius:12px">
<legend>سؤال</legend><label>نص السؤال <input data-field="prompt" required maxlength="500"></label>
@for($i=0;$i<4;$i++)<label>الخيار {{ $i+1 }} <input data-option="{{ $i }}" maxlength="250" @if($i<2) required @endif></label>@endfor
<label>الإجابة الصحيحة <select data-field="correct">@for($i=0;$i<4;$i++)<option value="{{ $i }}">الخيار {{ $i+1 }}</option>@endfor</select></label>
<button type="button" data-remove>حذف السؤال</button></fieldset></template>
<button type="button" id="quiz-add" class="btn">إضافة سؤال</button>
<button class="btn btn-dark" type="submit">حفظ الاختبار</button>
</form></section>
@forelse($quizzes as $quiz)<article class="card" style="padding:16px;margin-block:12px"><h2>{{ $quiz->title }}</h2><p>{{ $quiz->event->title }} · {{ $quiz->duration_minutes }} دقيقة · النجاح {{ $quiz->pass_percent }}% · {{ $quiz->attempts_count }} محاولة · {{ $quiz->required_for_certificate?'إلزامي للشهادة':'اختياري' }}</p></article>@empty<p>لا توجد اختبارات بعد.</p>@endforelse
{{ $quizzes->links('partials.pagination') }}
</div>
@endsection
@push('scripts')
<script>
(()=>{const list=document.getElementById('quiz-questions'),tpl=document.getElementById('quiz-question-template');let next=0;
function add(){if(list.children.length>=30)return;const item=tpl.content.firstElementChild.cloneNode(true),i=next++;item.querySelectorAll('[data-field]').forEach(e=>e.name='questions['+i+']['+e.dataset.field+']');item.querySelectorAll('[data-option]').forEach(e=>e.name='questions['+i+'][options]['+e.dataset.option+']');item.querySelector('[data-remove]').onclick=()=>{if(list.children.length>1)item.remove()};list.append(item);}
document.getElementById('quiz-add').onclick=add;add();})();
</script>
@endpush
