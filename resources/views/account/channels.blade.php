@extends('layouts.app')
@section('title',__('قنوات الإشعارات'))
@section('content')
<div class="evently-module campus-narrow">
@include('partials.module-header',[
    'icon'=>'bell', 'heading'=>__('قنوات تذكير الدورات'),
    'intro'=>__('فعّل قناة اختيارية لتلقي تذكير قبل موعد الفعالية المحجوزة. يمكنك إيقافها في أي وقت. تُرسل القناة الخارجية عنوان الفعالية وموعدها فقط.')
])

@foreach(['telegram'=>'Telegram','whatsapp'=>'WhatsApp'] as $key=>$label)
<div class="panel" style="padding:20px;margin-block:16px"><h2>{{ $label }}</h2>
@if($channels->get($key)?->enabled_at)<p>القناة مرتبطة ومفعّلة.</p><form method="post" action="{{ route('channels.unlink',$key) }}">@csrf @method('DELETE')<button class="btn btn-outline">إيقاف الربط</button></form>
@elseif(!$available[$key])<p>لم يفعّل المدير هذه الخدمة بعد.</p>
@else
<form method="post" action="{{ route('channels.link',$key) }}">@csrf<label><input type="checkbox" name="consent" value="1" required> أوافق على تلقي التذكيرات عبر {{ $label }}</label><button class="btn btn-primary">إنشاء رمز الربط</button></form>
@if(session('channel_name')===$key && session('channel_code'))
<p>رمز خاص صالح لمدة 10 دقائق؛ لا تشاركه مع الآخرين.</p>
@if($key==='telegram')<p>أرسل إلى البوت الرسمي {{ config('evently_channels.telegram.username') }}:</p><code dir="ltr">/start {{ session('channel_code') }}</code>
@else<p>أرسل إلى رقم WhatsApp الرسمي {{ config('evently_channels.whatsapp.number') }}:</p><code dir="ltr">EVENTLY {{ session('channel_code') }}</code>@endif
<p>بعد الإرسال حدّث الصفحة للتأكد من نجاح الربط.</p>
@endif
@endif
</div>@endforeach
</div>
@endsection
