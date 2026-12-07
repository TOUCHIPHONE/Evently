@extends('layouts.app')
@section('title','استوديو الشهادات')
@push('styles')<link rel="stylesheet" href="{{ asset('css/certificate-premium-preview.css') }}?v=1">@endpush
@section('content')
@include('partials.studio-page-hero',['heading'=>'استوديو الشهادات','description'=>'تصميم الشهادات وإصدارها للفعاليات بسهولة.','art'=>'certificates'])<div class="studio-page-actions"><a class="btn btn-outline" href="{{ route('admin.settings.index') }}">إعدادات شعار المنصة</a></div><div class="studio-form-columns studio-certificate-layout">
<section class="panel form-panel"><h2>تصميم الشهادة</h2><form action="{{ route('admin.pro.studio.save') }}" method="post" class="stack-form">@csrf @method('PUT')
<label>تصميم الشهادة<select name="certificate_theme" id="certTheme"><option value="forest" @selected(($settings['certificate_theme']??'forest')==='forest')>الأخضر والذهبي — Evently Classic</option><option value="royal" @selected(($settings['certificate_theme']??'forest')==='royal')>الكحلي والذهبي — Royal Blue</option><option value="plum" @selected(($settings['certificate_theme']??'forest')==='plum')>البنفسجي والذهبي — Plum Edition</option></select></label>
<label>اسم الموقّع أو المسؤول (اختياري)<input name="certificate_signature" maxlength="100" value="{{ old('certificate_signature',$settings['certificate_signature']??'') }}" placeholder="مثال: مسؤول الأنشطة الطلابية"></label>
<label>وصف الجهة المُصدِرة (اختياري)<input name="certificate_subtitle" maxlength="160" value="{{ old('certificate_subtitle',$settings['certificate_subtitle']??'') }}" placeholder="مثال: مركز التدريب والتطوير"></label>
<button class="btn btn-primary" type="submit">حفظ قالب الشهادات</button></form></section>
<section class="panel pro-surface"><div class="panel-heading"><h2>معاينة تصميم الشهادة</h2></div>@include('partials.certificate-premium-preview')
<small class="muted">هذه معاينة للشكل فقط، ولا تُنشئ شهادة صالحة أو رقم تحقق حقيقيًا.</small></section>
</div>
@endsection
@push('scripts')<script>document.getElementById('certTheme')?.addEventListener('change',function(){const preview=document.getElementById('certificatePreview');preview.dataset.theme=this.value;preview.style.backgroundImage='url('+preview.dataset[this.value]+')';});</script>@endpush