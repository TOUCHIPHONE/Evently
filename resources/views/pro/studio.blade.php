@extends('layouts.app')
@section('title','استوديو الشهادات')
@section('content')
<div class="dashboard-heading"><div><span class="section-kicker">EVENTLY PRO / CERTIFICATE STUDIO</span><h1>استوديو الشهادات</h1><p>اختر الهوية اللونية واسم المسؤول المصدِر. سيظهر التصميم الجديد في ملفات PDF المستقبلية.</p></div><a class="btn btn-outline" href="{{ route('admin.settings.index') }}">إعدادات شعار المنصة</a></div>
<div class="pro-two-column">
<section class="panel form-panel"><form action="{{ route('admin.pro.studio.save') }}" method="post" class="stack-form">@csrf @method('PUT')
<label>تصميم الشهادة<select name="certificate_theme" id="certTheme"><option value="forest" @selected(($settings['certificate_theme']??'forest')==='forest')>الأخضر والذهبي — Evently Classic</option><option value="royal" @selected(($settings['certificate_theme']??'forest')==='royal')>الكحلي والذهبي — Royal Blue</option><option value="plum" @selected(($settings['certificate_theme']??'forest')==='plum')>البنفسجي والذهبي — Plum Edition</option></select></label>
<label>اسم الموقّع أو المسؤول (اختياري)<input name="certificate_signature" maxlength="100" value="{{ old('certificate_signature',$settings['certificate_signature']??'') }}" placeholder="مثال: مسؤول الأنشطة الطلابية"></label>
<label>وصف الجهة المُصدِرة (اختياري)<input name="certificate_subtitle" maxlength="160" value="{{ old('certificate_subtitle',$settings['certificate_subtitle']??'') }}" placeholder="مثال: مركز التدريب والتطوير"></label>
<button class="btn btn-primary" type="submit">حفظ قالب الشهادات</button></form></section>
<section class="panel pro-surface"><div class="panel-heading"><h2>معاينة توضيحية للألوان</h2></div><div class="pro-certificate-preview" id="certificatePreview" data-theme="{{ $settings['certificate_theme']??'forest' }}"><span>✦ EVENTLY</span><small>CERTIFICATE OF PARTICIPATION</small><h2>شهادة مشاركة</h2><p>تُمنح هذه الشهادة إلى</p><h3>اسم المشارك</h3><p>تقديرًا لمشاركته في الورشة التدريبية</p><strong>اسم الورشة أو الدورة</strong><div class="pro-cert-preview-foot">EV-2026-EXAMPLE · رمز التحقق داخل PDF</div></div><small class="muted">هذه معاينة للشكل فقط، ولا تُنشئ شهادة صالحة أو رقم تحقق حقيقيًا.</small></section>
</div>
@endsection
@push('scripts')<script>document.getElementById('certTheme')?.addEventListener('change',function(){document.getElementById('certificatePreview').dataset.theme=this.value;});</script>@endpush