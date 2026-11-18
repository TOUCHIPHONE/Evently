@extends('layouts.app')
@section('title','التحقق من الشهادة')
@section('content')
<section class="container section narrow">
    <div class="pro-verify-hero">
        <span class="section-kicker">EVENTLY / DIGITAL CERTIFICATE VERIFICATION</span>
        @if($certificate && !$certificate->revoked_at)
            <div class="pro-verify-mark verified">✓</div>
            <h1>الشهادة إلكترونية وصالحة</h1>
            <p>تم العثور على شهادة سارية صادرة من منصة Evently. تستطيع مطابقة بياناتها مع النسخة الإلكترونية.</p>
        @else
            <div class="pro-verify-mark invalid">×</div>
            <h1>تعذّر اعتماد الشهادة</h1>
            <p>قد يكون رمز التحقق غير صحيح، أو أن الشهادة أُلغيت. اطلب النسخة الصحيحة من صاحبها أو الجهة المصدرة.</p>
        @endif
    </div>
    @if($certificate && !$certificate->revoked_at)
    <div class="panel pro-verify-card">
        <div class="pro-verify-ribbon">✓ شهادة موثقة لدى Evently</div>
        <div class="verify-info">
            <div><span>اسم المشارك</span><strong>{{ $certificate->registration->user->name }}</strong></div>
            <div><span>الفعالية أو الورشة</span><strong>{{ $certificate->registration->event->title }}</strong></div>
            <div><span>رقم الشهادة</span><strong dir="ltr">{{ $certificate->number }}</strong></div>
            <div><span>تاريخ الإصدار</span><strong>{{ $certificate->issued_at->format('Y/m/d') }}</strong></div>
            <div><span>تاريخ الفعالية</span><strong>{{ $certificate->registration->event->ends_at->format('Y/m/d') }}</strong></div>
            <div><span>الجهة المُصدرة</span><strong>Evently</strong></div>
        </div>
        <p class="muted">يتم التحقق من قاعدة بيانات النظام مباشرة. الشهادة الملغاة لا تظهر على أنها صالحة.</p>
    </div>
    @endif
    <div class="pro-verify-actions"><a href="{{ route('home') }}" class="btn btn-primary">العودة للرئيسية</a><a href="{{ route('events.index') }}" class="btn btn-outline">استكشف الفعاليات</a></div>
</section>
@endsection
