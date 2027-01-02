@extends('layouts.app')
@section('title',__('تذكرة الدعم'))
@section('content')
<div class="evently-module campus-narrow">
@php $statuses=['open'=>'مفتوحة','waiting'=>'بانتظار المشارك','closed'=>'مغلقة'];$priorities=['low'=>'منخفضة','normal'=>'عادية','high'=>'عالية']; @endphp
<a href="{{ route($admin?'admin.support.index':'support.index') }}">العودة إلى مركز الدعم</a>
@include('partials.module-header',[
    'icon'=>'help', 'heading'=>'#'.$ticket->id.' · '.$ticket->subject,
    'intro'=>$statuses[$ticket->status].' · الأولوية '.$priorities[$ticket->priority]
])

@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
@if($admin)
<form method="post" action="{{ route('admin.support.update',$ticket) }}" class="panel" style="padding:16px;margin-block:16px;display:flex;flex-wrap:wrap;gap:12px;align-items:end">@csrf @method('PUT')
<label>الحالة<select name="status">@foreach($statuses as $k=>$v)<option value="{{ $k }}" @selected($ticket->status===$k)>{{ $v }}</option>@endforeach</select></label>
<label>الأولوية<select name="priority">@foreach($priorities as $k=>$v)<option value="{{ $k }}" @selected($ticket->priority===$k)>{{ $v }}</option>@endforeach</select></label><button class="btn btn-primary">حفظ</button></form>
@endif
@foreach($replies as $reply)<article class="panel campus-reply {{ $reply->from_admin?'staff':'' }}" style="padding:18px;margin-block:12px"><strong>{{ $reply->from_admin?'فريق الدعم':'صاحب التذكرة' }}</strong><small> · {{ $reply->created_at->format('Y-m-d H:i') }}</small><p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $reply->body }}</p></article>@endforeach
{{ $replies->links('partials.pagination') }}
@if($ticket->status!=='closed')
<form method="post" action="{{ route($admin?'admin.support.reply':'support.reply',$ticket) }}" class="stack-form panel" style="padding:20px">@csrf<label>إضافة رد<textarea name="body" rows="5" maxlength="5000" required></textarea></label><button class="btn btn-primary">إرسال الرد</button></form>
@else<p>هذه التذكرة مغلقة. يمكنك التواصل مع الإدارة لطلب إعادة فتحها.</p>@endif
</div>
@endsection
