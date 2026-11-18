@extends('layouts.app')
@section('title','مساعد كتابة الفعاليات')
@section('content')
<div class="dashboard-heading"><div><span class="section-kicker">EVENTLY PRO / WRITING ASSISTANT</span><h1>مساعد إعداد الورش</h1><p>أداة محلية لإنشاء مسودة وصف وأهداف ومحاور النشاط؛ لا تستخدم الذكاء الاصطناعي الخارجي ولا تتصل بالإنترنت.</p></div><a class="btn btn-outline" href="{{ route('admin.events.create') }}">إنشاء فعالية</a></div>
<div class="pro-two-column">
<section class="panel form-panel"><form method="post" action="{{ route('admin.pro.assistant') }}" class="stack-form">@csrf
<label>اسم الورشة<input name="title" required minlength="4" maxlength="160" value="{{ old('title') }}" placeholder="ورشة صيانة الحاسوب"></label>
<label>الموضوع الرئيسي<input name="topic" required minlength="4" maxlength="200" value="{{ old('topic') }}" placeholder="تشخيص الأعطال الشائعة"></label>
<label>الجمهور المستهدف<input name="audience" required minlength="3" maxlength="120" value="{{ old('audience') }}" placeholder="طلبة الجامعة"></label>
<label>نوع النشاط<select name="type"><option value="workshop">ورشة</option><option value="course">دورة</option><option value="event">فعالية</option></select></label>
<button class="btn btn-primary">توليد مسودة النص</button></form></section>
@if($result)<section class="panel pro-surface"><h2>النص المقترح</h2><h3>الوصف المختصر</h3><p id="generatedExcerpt">{{ $result['excerpt'] }}</p><button type="button" class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('generatedExcerpt').textContent)">نسخ الوصف المختصر</button><h3>الوصف التفصيلي</h3><div class="body-copy" id="generatedDescription">{!! nl2br(e($result['description'])) !!}</div><button type="button" class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('generatedDescription').innerText)">نسخ الوصف التفصيلي</button><h3>الجلسات المقترحة</h3><ul>@foreach($result['sessions'] as $s)<li>{{ $s }}</li>@endforeach</ul><p class="muted">راجع الصياغة قبل نشرها في فعالية حقيقية.</p></section>@else<section class="panel pro-surface"><h2>كيف يعمل؟</h2><p>أدخل موضوع النشاط والجمهور المستهدف للحصول على وصف منظم يمكن تعديله ونسخه إلى نموذج إنشاء الورشة.</p></section>@endif
</div>
@endsection