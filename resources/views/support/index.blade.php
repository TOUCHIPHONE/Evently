@extends('layouts.app')
@section('title',__('مركز الدعم الفني'))
@section('content')
<div class="evently-module">
@include('partials.module-header',[
    'icon'=>'help', 'heading'=>__('مركز الدعم الفني'),
    'intro'=>$admin?__('إدارة طلبات المساعدة ومتابعة الردود.'):__('أرسل استفسارك وتابع الردود من الإدارة.')
])

@php $categories=['account'=>'الحساب','booking'=>'الحجز','certificate'=>'الشهادات','learning'=>'التعليم والاختبارات','technical'=>'مشكلة تقنية','other'=>'أخرى']; $statuses=['open'=>'مفتوحة','waiting'=>'بانتظار المشارك','closed'=>'مغلقة']; $priorities=['low'=>'منخفضة','normal'=>'عادية','high'=>'عالية']; @endphp
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
@if(!$admin)
<details class="panel campus-new-ticket" @if($errors->any()) open @endif>
<summary><svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#plus"/></svg> {{ __('تذكرة جديدة') }}</summary>
<form class="stack-form" method="post" action="{{ route('support.store') }}">@csrf
<label>الموضوع<input name="subject" required maxlength="180" value="{{ old('subject') }}"></label>
<label>القسم<select name="category">@foreach($categories as $k=>$v)<option value="{{ $k }}" @selected(old('category')===$k)>{{ $v }}</option>@endforeach</select></label>
<label>التفاصيل<textarea name="body" required maxlength="5000" rows="5">{{ old('body') }}</textarea></label><p>لا ترسل كلمات المرور أو مفاتيح الوصول أو بيانات الدفع.</p>
<button class="btn btn-primary" type="submit">فتح التذكرة</button></form></details>
@endif
<form method="get" class="panel" style="padding:16px;margin-block:16px;display:flex;flex-wrap:wrap;gap:12px;align-items:end"><label>الحالة<select name="status"><option value="">الكل</option>@foreach($statuses as $k=>$v)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $v }}</option>@endforeach</select></label><label>القسم<select name="category"><option value="">الكل</option>@foreach($categories as $k=>$v)<option value="{{ $k }}" @selected(request('category')===$k)>{{ $v }}</option>@endforeach</select></label><button class="btn btn-outline">تصفية</button></form>
<div class="panel table-scroll"><table class="data-table"><thead><tr><th>الرقم والموضوع</th>@if($admin)<th>المستخدم</th>@endif<th>القسم</th><th>الحالة</th><th>الأولوية</th><th>آخر تحديث</th></tr></thead><tbody>
@forelse($tickets as $ticket)<tr><td><a href="{{ route($admin?'admin.support.show':'support.show',$ticket) }}">#{{ $ticket->id }} — {{ $ticket->subject }}</a></td>@if($admin)<td>{{ $ticket->user->name }}</td>@endif<td>{{ $categories[$ticket->category] }}</td><td><span class="campus-status" data-state="{{ $ticket->status }}">{{ $statuses[$ticket->status] }}</span></td><td>{{ $priorities[$ticket->priority] }}</td><td>{{ $ticket->updated_at->format('Y-m-d H:i') }}</td></tr>@empty<tr><td colspan="{{ $admin?6:5 }}">لا توجد تذاكر.</td></tr>@endforelse
</tbody></table></div>{{ $tickets->links('partials.pagination') }}
</div>
@endsection
