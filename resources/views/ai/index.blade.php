@extends('layouts.app')
@section('title',__('المساعد الذكي'))
@section('content')
<div class="evently-module campus-narrow">
@include('partials.module-header',[
    'icon'=>'spark', 'heading'=>__('المساعد الذكي'),
    'intro'=>$admin ? __('لخّص محتوى، أعدّ مسودة اختبار أو راجع مؤشرات المنصة.') : __('اطرح سؤالاً أو لخّص نصاً تعليمياً.')
])

<div class="panel" style="padding:24px;margin-block:16px">

@if(!$enabled)<p role="status">الذكاء الاصطناعي الخارجي غير مفعّل. تعمل وظائف المنصة الأخرى بشكل مستقل.</p>@endif
@if($message)<p role="alert">{{ $message }}</p>@endif
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
@if($admin)
<h2>مؤشرات المنصة</h2>
<div class="pro-passport-metrics"><span><strong>{{ $stats['published_events'] }}</strong> فعالية منشورة</span><span><strong>{{ $stats['workshops'] }}</strong> ورشة</span><span><strong>{{ $stats['courses'] }}</strong> دورة</span><span><strong>{{ $stats['confirmed_registrations'] }}</strong> تسجيل مؤكد</span></div>
@endif
<form method="post" action="{{ route($admin?'admin.ai.generate':'ai.generate') }}" style="display:grid;gap:12px;margin-top:20px">
@csrf
<label>الأداة<select name="task" id="ai-task"><option value="assistant">المساعد التعليمي</option><option value="summary">تلخيص النص</option>@if($admin)<option value="quiz">توليد مسودة اختبار</option><option value="analytics">تحليل الإحصاءات الإجمالية</option>@endif</select></label>
<label>النص أو السؤال (غير مطلوب للتحليل الإحصائي)<textarea name="source" rows="8" maxlength="12000" placeholder="اكتب سؤالاً أو ألصق نصاً تعليمياً مصرحاً بمشاركته"></textarea></label>
<p>يرسل هذا الطلب النص المدخل أو الأرقام الإجمالية إلى خدمة OpenAI الخارجية. لا تضع أسماء الطلبة أو أرقامهم الجامعية أو درجاتهم أو كلمات المرور أو مواد غير مصرح بمشاركتها.</p>
<label><input type="checkbox" name="consent" value="1" required> أوافق على إرسال المحتوى المدخل إلى الخدمة الخارجية.</label>
<button type="submit" class="btn btn-dark" @disabled(!$enabled)>إنشاء الإجابة</button>
</form>
</div>
@if($result!==null)<article class="panel" style="padding:24px"><h2>النتيجة المقترحة</h2><p>قد تتضمن الإجابة أخطاء. راجعها قبل استخدامها أو اعتماد الأسئلة. لا يتم نشرها تلقائياً.</p><pre style="white-space:pre-wrap;overflow-wrap:anywhere;font:inherit">{{ $result }}</pre></article>@endif
</div>
@endsection
