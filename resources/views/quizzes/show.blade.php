@extends('layouts.app')
@section('title','الاختبار')
@section('content')
<section class="container" style="padding-block:40px"><article class="card" style="padding:24px">
<h1>{{ $quiz->title }}</h1><p>{{ $quiz->duration_minutes }} دقيقة · درجة النجاح {{ $quiz->pass_percent }}% · {{ $quiz->required_for_certificate?'إلزامي للشهادة':'اختياري' }}</p>
@if(!$attempt)
<p>تبدأ المدة عند الضغط على بدء الاختبار. لديك محاولة واحدة.</p><form method="post" action="{{ route('quizzes.start',$quiz) }}">@csrf<button class="btn btn-dark">بدء الاختبار</button></form>
@elseif($attempt->submitted_at)
<h2>النتيجة: {{ $attempt->score }}%</h2><p>{{ $attempt->passed?'ناجح':'لم يجتز الاختبار' }}</p>
@elseif(now()->gte($attempt->deadline_at))
<p>انتهت مدة الاختبار. لا يمكن إعادة المحاولة.</p>
@else
<p id="quiz-timer" role="status" data-seconds="{{ max(0,(int)now()->diffInSeconds($attempt->deadline_at,false)) }}">الوقت المتبقي</p>
<form id="quiz-answer-form" method="post" action="{{ route('quizzes.submit',$quiz) }}">@csrf
@foreach($questions as $i=>$question)<fieldset style="padding:12px;margin-block:16px"><legend>{{ $i+1 }}. {{ $question['prompt'] }}</legend>
@foreach($question['options'] as $j=>$option)@if($option!==null && trim($option)!=='')<label style="display:block"><input type="radio" name="answers[{{ $i }}]" value="{{ $j }}"> {{ $option }}</label>@endif @endforeach
</fieldset>@endforeach
<button class="btn btn-dark" type="submit">تسليم الإجابات</button></form>
@endif
</article><a href="{{ route('quizzes.index') }}">العودة إلى الاختبارات</a></section>
@endsection
@push('scripts')
<script>
(()=>{const el=document.getElementById('quiz-timer');if(!el)return;const end=Date.now()+Number(el.dataset.seconds)*1000;function tick(){const s=Math.max(0,Math.ceil((end-Date.now())/1000));el.textContent='الوقت المتبقي: '+Math.floor(s/60)+':'+String(s%60).padStart(2,'0');if(s===0){document.querySelector('#quiz-answer-form button').disabled=true;clearInterval(timer);}}const timer=setInterval(tick,1000);tick();})();
</script>
@endpush
