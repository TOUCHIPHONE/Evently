@extends('layouts.app')
@section('title',__('المدربون والنظام الأكاديمي'))
@section('content')
<div class="evently-module">
@include('partials.module-header',[
    'icon'=>'institution', 'heading'=>__('الإدارة الأكاديمية والمدربون'),
    'intro'=>__('دليل الجامعات والكليات والأقسام، وربط الفعاليات والمشاركين. التصنيف الأكاديمي لا يمنع التسجيل العام.')
])
<nav class="campus-anchors" aria-label="الإدارة الأكاديمية">
    <a href="#trainers">دليل المدربين</a>
    <a href="#events">ربط الفعاليات والمدربين</a>
    <a href="#profiles">ملفات الطلبة</a>
    <a href="#report">تقارير الأقسام</a>
</nav>

@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:16px;margin-block:20px">
<section class="panel" style="padding:20px"><h2>الجامعات</h2><form method="post" action="{{ route('admin.academic.university') }}">@csrf<label>اسم الجامعة<input name="name" maxlength="180" required></label><button class="btn btn-dark">إضافة</button></form>@foreach($universities as $u)<p>{{ $u->name }}</p>@endforeach</section>
<section class="panel" style="padding:20px"><h2>الكليات</h2><form method="post" action="{{ route('admin.academic.college') }}">@csrf<label>الجامعة<select name="university_id" required><option value="">اختر</option>@foreach($universities as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></label><label>اسم الكلية<input name="name" required maxlength="180"></label><button class="btn btn-dark">إضافة</button></form>@foreach($colleges as $c)<p>{{ $c->university }} / {{ $c->name }}</p>@endforeach</section>
<section class="panel" style="padding:20px"><h2>الأقسام العلمية</h2><form method="post" action="{{ route('admin.academic.department') }}">@csrf<label>الكلية<select name="college_id" required><option value="">اختر</option>@foreach($colleges as $c)<option value="{{ $c->id }}">{{ $c->university }} / {{ $c->name }}</option>@endforeach</select></label><label>اسم القسم<input name="name" required maxlength="180"></label><button class="btn btn-dark">إضافة</button></form>@foreach($departments as $d)<p>{{ $d->college }} / {{ $d->name }}</p>@endforeach</section>
<section class="panel" style="padding:20px"><h2>إضافة مدرب</h2><form method="post" action="{{ route('admin.academic.trainer') }}">@csrf<label>الاسم<input name="name" required maxlength="180"></label><label>التخصص<input name="specialty" maxlength="300"></label><label>نبذة<textarea name="bio" maxlength="5000"></textarea></label><button class="btn btn-dark">إضافة</button></form></section>
</div>
<h2 id="trainers">دليل المدربين</h2>
@forelse($trainers as $t)<details class="panel" style="padding:16px;margin-block:8px"><summary>{{ $t->name }} · {{ $t->is_active?'نشط':'غير نشط' }}</summary><form method="post" action="{{ route('admin.academic.trainer.update',$t->id) }}">@csrf @method('PUT')<label>الاسم<input name="name" required maxlength="180" value="{{ $t->name }}"></label><label>التخصص<input name="specialty" maxlength="300" value="{{ $t->specialty }}"></label><label>النبذة<textarea name="bio" maxlength="5000">{{ $t->bio }}</textarea></label><label>الحالة<select name="is_active"><option value="1" @selected($t->is_active)>نشط</option><option value="0" @selected(!$t->is_active)>غير نشط</option></select></label><button class="btn btn-dark">حفظ</button></form></details>@empty<p>لا يوجد مدربون.</p>@endforelse
<h2 id="events">ربط الفعاليات والمدربين</h2><p>بيانات المدرب القديمة تبقى محفوظة. الربط هنا يحدد المدرب في الدليل والتصنيف الأكاديمي.</p>
@foreach($events as $event)<form class="panel" style="padding:16px;margin-block:10px" method="post" action="{{ route('admin.academic.event',$event) }}">@csrf @method('PUT')<h3>{{ $event->title }}</h3><label>المدرب<select name="trainer_id"><option value="">غير محدد</option>@foreach($trainers as $t)@if($t->is_active || $event->trainer_id==$t->id)<option value="{{ $t->id }}" @selected($event->trainer_id==$t->id)>{{ $t->name }} {{ !$t->is_active?'(غير نشط)':'' }}</option>@endif @endforeach</select></label><label>القسم<select name="academic_department_id"><option value="">غير محدد</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected($event->academic_department_id==$d->id)>{{ $d->university }} / {{ $d->college }} / {{ $d->name }}</option>@endforeach</select></label><button class="btn btn-dark">حفظ الربط</button></form>@endforeach
{{ $events->links('partials.pagination') }}
<h2 id="profiles">ملفات الطلبة</h2><p>الأرقام الجامعية متاحة للمدير فقط.</p>
@foreach($participants as $user)@php $profile=$profiles->get($user->id); @endphp
<form class="panel" style="padding:16px;margin-block:10px" method="post" action="{{ route('admin.academic.participant',$user) }}">@csrf @method('PUT')<h3>{{ $user->name }}</h3><label>القسم<select name="academic_department_id" required><option value="">اختر القسم</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected($profile?->academic_department_id==$d->id)>{{ $d->university }} / {{ $d->college }} / {{ $d->name }}</option>@endforeach</select></label><label>الرقم الجامعي<input name="student_number" maxlength="64" value="{{ $profile?->student_number }}" required></label><label>المرحلة<input type="number" name="study_year" min="1" max="8" value="{{ $profile?->study_year ?? 1 }}" required></label><button class="btn btn-dark">حفظ الملف</button></form>@endforeach
{{ $participants->links('partials.pagination') }}
<h2 id="report">تقارير الأقسام</h2><div class="panel table-scroll"><table class="data-table"><thead><tr><th>الجامعة</th><th>الكلية</th><th>القسم</th><th>الفعاليات غير الملغاة</th><th>الملفات الطلابية</th><th>التسجيلات المؤكدة في فعاليات القسم</th></tr></thead><tbody>@forelse($report as $d)<tr><td>{{ $d->university }}</td><td>{{ $d->college }}</td><td>{{ $d->name }}</td><td>{{ $d->events_count }}</td><td>{{ $d->students_count }}</td><td>{{ $d->registrations_count }}</td></tr>@empty<tr><td colspan="6">لا توجد أقسام بعد.</td></tr>@endforelse</tbody></table></div>
</div>
@endsection
