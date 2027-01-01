@extends('layouts.app')
@section('title','جواز المشارك الرقمي')
@section('content')
<section class="container section"><div class="page-header"><div><span class="section-kicker">EVENTLY / DIGITAL PASSPORT</span><h1>جواز مشاركتي الرقمي</h1><p>ملف إنجازات خاص بك، يُحتسب من سجلات حضورك الفعلية وليس من الحجوزات وحدها.</p></div><a class="btn btn-outline" href="{{ route('account.dashboard') }}">العودة لحسابي</a></div>
<div class="pro-passport-hero"><span>EVENTLY / PARTICIPANT PASS</span><h2>{{ auth()->user()->name }}</h2><p>رقم العضوية: {{ str_pad(auth()->id(),6,'0',STR_PAD_LEFT) }}</p><div class="pro-passport-metrics"><span><strong>{{ $attendedEvents->count() }}</strong> فعاليات حضرتها</span><span><strong>{{ $hours }}</strong> ساعة تدريب</span><span><strong>{{ $certificates->count() }}</strong> شهادات مستحقة</span></div></div>
<div class="member-section-heading"><h2>المستوى ونقاط الإنجاز</h2></div>
<div class="panel" style="padding:24px;margin-block:16px">
<div class="pro-passport-metrics"><span><strong>{{ $rewards['points'] }}</strong> نقطة</span><span><strong>{{ $rewards['current']['title'] }}</strong> المستوى الحالي</span><span><strong>{{ $rewards['completed'] }}</strong> دورة وورشة مكتملة</span></div>
<p>100 نقطة لكل دورة أو ورشة استوفيت شروط شهادتها ولم تُلغَ شهادتها. النقاط تحفيزية وليست رصيداً مالياً.</p>
@if($rewards['next'])<p>تبقى {{ $rewards['remaining'] }} دورة أو ورشة للوصول إلى المستوى {{ $rewards['next']['title'] }}.</p>@else<p>أحسنت! وصلت إلى أعلى مستوى.</p>@endif
<progress max="100" value="{{ $rewards['progress'] }}" aria-label="التقدم إلى المستوى التالي" style="width:100%"></progress>
<div class="pro-badges" style="margin-top:16px">
@foreach($rewards['levels'] as $level)
<div class="pro-badge {{ $rewards['completed'] >= $level['minimum']?'earned':'' }}"><span class="pro-badge-icon" aria-hidden="true">{{ $rewards['completed'] >= $level['minimum']?'★':'◇' }}</span><strong>{{ $level['title'] }}</strong><small>{{ $level['minimum'] }} دورة أو ورشة</small></div>
@endforeach
</div></div>
<div class="member-section-heading"><h2>شارات الإنجاز</h2></div>
<div class="pro-badges">@foreach($badges as $badge)<div class="pro-badge {{ $badge['earned']?'earned':'' }}"><span class="pro-badge-icon">{{ $badge['earned']?'✦':'◇' }}</span><strong>{{ $badge['title'] }}</strong><small>{{ $badge['hint'] }}</small><span class="pill {{ $badge['earned']?'pill-green':'pill-gray' }}">{{ $badge['earned']?'مكتسبة':'قيد الإنجاز' }}</span></div>@endforeach</div>
<div class="member-section-heading"><h2>الأنشطة الموثقة</h2></div>
<div class="panel"><div class="table-scroll"><table class="data-table"><thead><tr><th>النشاط</th><th>الجلسات المحضورة</th><th>الشهادة</th><th>التفاصيل</th></tr></thead><tbody>@forelse($registrations as $reg)<tr><td>{{ $reg->event->title }}</td><td>{{ $reg->attendance->count() }} / {{ $reg->event->sessions->count() }}</td><td>{{ $reg->eligible() && !$reg->certificate?->revoked_at?'مستحقة':'بانتظار الاستحقاق' }}</td><td><a href="{{ route('account.registrations.show',$reg) }}">فتح التسجيل</a></td></tr>@empty<tr><td colspan="4">لا توجد أنشطة مسجلة.</td></tr>@endforelse</tbody></table></div></div>
</section>
@endsection