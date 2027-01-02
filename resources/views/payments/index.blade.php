@extends('layouts.app')
@section('title',__('المدفوعات'))
@section('content')
<div class="evently-module campus-payments">
@include('partials.module-header',[
    'icon'=>'wallet', 'heading'=>$admin?__('إدارة الأسعار والمدفوعات'):__('طلبات الدفع الخاصة بي'),
    'intro'=>__('الدفع اليدوي فقط. لا توجد بوابة إلكترونية مفعلة. طلب الدفع لا يحجز مقعداً؛ يتم التأكيد بعد التحقق من الاستلام والتوافر.')
])

@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
@if($admin)
<div class="panel" style="padding:20px"><h2>إجمالي المبالغ الموثقة يدوياً</h2><strong class="campus-total">{{ number_format($total) }} د.ع</strong><p>ليس كشف تسوية مصرفية، ولا يشمل الاستردادات خارج المنصة.</p></div>
<h2>أسعار الفعاليات</h2>
@foreach($events as $event)<form class="panel" style="padding:16px;margin-block:10px" method="post" action="{{ route('admin.payments.price',$event) }}">@csrf @method('PUT')<h3>{{ $event->title }}</h3><label>السعر بالدينار العراقي (0 = مجاني)<input type="number" name="price_iqd" value="{{ $event->price_iqd }}" min="0" max="100000000" step="1" required></label><button class="btn btn-primary">حفظ السعر</button></form>@endforeach
{{ $events->links('partials.pagination') }}
@endif
<h2>طلبات الدفع</h2>
@forelse($orders as $order)
<article class="panel" style="padding:20px;margin-block:12px"><h3>#{{ $order->id }} · {{ $order->event->title }}</h3>
@if($admin)<p>{{ $order->user->name }}</p>@endif
<p><strong>{{ number_format($order->amount_iqd) }} د.ع</strong> <span class="campus-status" data-state="{{ $order->status }}">{{ ['pending'=>'بانتظار التحقق','paid'=>'موثق ومؤكد','rejected'=>'مرفوض'][$order->status] }}</span></p>
@if($admin && $order->status==='pending')
<form class="stack-form" method="post" action="{{ route('admin.payments.confirm',$order) }}">@csrf
<label>مرجع الإيصال الخارجي الفريد<input name="receipt_reference" required maxlength="120"></label>
<label>المبلغ المستلم فعلياً (د.ع)<input name="received_amount_iqd" type="number" min="1" max="100000000" required></label>
<label><input name="verified" type="checkbox" value="1" required> تحققت من الاستلام الفعلي والمبلغ والمرجع خارج المنصة.</label>
<button class="btn btn-primary">توثيق الدفع وتأكيد المقعد</button></form>
<form method="post" action="{{ route('admin.payments.reject',$order) }}">@csrf<button class="btn btn-outline">رفض الطلب (لا يحول أو يسترد أموالاً)</button></form>
@elseif(!$admin && $order->status==='pending')<p>تواصل مع الإدارة لترتيب الدفع اليدوي قبل تحويل أي مبلغ.</p><a href="{{ route('support.index') }}">الدعم الفني</a>
@elseif($order->status==='paid' && !$admin)<a href="{{ route('my.registrations') }}">عرض تسجيلاتي</a><p>لطلب الإلغاء أو الاسترداد تواصل مع الدعم الفني.</p>@endif
</article>
@empty<p>لا توجد طلبات دفع.</p>@endforelse
{{ $orders->links('partials.pagination') }}
</div>
@endsection
