@extends('layouts.app')
@section('title',__('المواد التعليمية'))
@section('content')
<div class="evently-module">
@include('partials.module-header',[
    'icon'=>'book', 'heading'=>__('مكتبة المحتوى التعليمي'),
    'intro'=>__('أضف محاضرات وملاحظات للمشاركين المسجلين في كل فعالية.')
])

<div class="card" style="padding:24px;margin-bottom:24px">

<form method="post" action="{{ route('admin.learning.store') }}" style="display:grid;gap:12px">
@csrf
<label>الفعالية <select name="event_id" required>@foreach($events as $event)<option value="{{ $event->id }}" @selected(old('event_id')==$event->id)>{{ $event->title }}</option>@endforeach</select></label>
<label>عنوان المادة <input name="title" maxlength="180" value="{{ old('title') }}" required></label>
<label>المحتوى <textarea name="content" rows="8" maxlength="30000" required>{{ old('content') }}</textarea></label>
<button class="btn btn-dark" type="submit">إضافة المادة</button>
</form>
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
</div>
@forelse($materials as $material)
<article class="card" style="padding:20px;margin-bottom:12px">
<h2>{{ $material->title }}</h2><p>{{ $material->event->title }}</p>
<p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $material->content }}</p>
<form method="post" action="{{ route('admin.learning.destroy',$material) }}">@csrf @method('DELETE')<button class="btn btn-text-danger" type="submit" onclick="return confirm('حذف المادة؟')">حذف</button></form>
</article>
@empty<p>لا توجد مواد تعليمية بعد.</p>@endforelse
{{ $materials->links('partials.pagination') }}
</div>
@endsection
