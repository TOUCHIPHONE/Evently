@extends('layouts.app')
@section('title',__('قراءة الشهادة'))
@section('content')
<section class="evently-module campus-narrow">
@include('partials.module-header',[
    'icon'=>'scan', 'heading'=>__('قراءة الشهادة'),
    'intro'=>__('رفع صورة JPG أو PNG لاستخراج الرقم ومطابقته مع سجلات الشهادات المتاحة لحسابك.')
])

<div class="panel" style="padding:24px">
@if(!$enabled)<p>{{ __('خدمة قراءة الصور غير مفعلة على الخادم.') }}</p>@endif
@if($message)<p role="status">{{ $message }}</p>@endif
<form class="stack-form" method="post" enctype="multipart/form-data" action="{{ route('certificates.ocr.scan') }}">@csrf
<label>{{ __('صورة الشهادة') }}<input type="file" name="image" accept="image/jpeg,image/png" required></label>
<p>{{ __('الحد الأقصى 4 ميغابايت. لا يتم حفظ الصورة في مكتبة المنصة أو إرسالها لخدمة خارجية.') }}</p>
<button class="btn btn-primary" @disabled(!$enabled)>{{ __('قراءة ومطابقة الرقم') }}</button></form></div>
@foreach($matches as $certificate)
<article class="panel" style="padding:20px;margin-block:16px"><h2 dir="ltr">{{ $certificate->number }}</h2><p>{{ $certificate->registration->event->title }}</p>
<p>{{ $certificate->revoked_at?__('الشهادة ملغاة'):__('يوجد سجل مطابق غير ملغى') }}</p>
@if(!$certificate->revoked_at)<a class="btn btn-outline" href="{{ route('certificates.verify',$certificate->verification_code) }}">{{ __('فتح سجل التحقق الرسمي') }}</a>@endif</article>
@endforeach
<p>{{ __('مطابقة الرقم لا تثبت أصالة الصورة. قارن البيانات مع سجل التحقق الرسمي ورمز QR.') }}</p></section>
@endsection
