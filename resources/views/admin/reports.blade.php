@extends('layouts.app')
@section('title','التقارير')
@section('content')
<div class="dashboard-heading"><div><span class="section-kicker">إدارة / الإحصائيات</span><h1>التقارير والأرقام.</h1><p>بيانات حقيقية من سجلات النظام، جاهزة للتحليل والتصدير.</p></div><div class="hero-buttons"><a class="btn btn-outline" href="{{ route('admin.reports.export') }}">تصدير CSV</a><a class="btn btn-primary" href="{{ route('admin.reports.export.excel') }}">تصدير Excel</a><a class="btn btn-outline" href="{{ route('admin.reports.export.pdf') }}">تصدير PDF</a></div></div>
<div class="panel"><div class="table-scroll"><table class="data-table"><thead><tr><th>الفعالية</th><th>التصنيف</th><th>المؤكد</th><th>الملغى</th><th>عدد الجلسات</th></tr></thead><tbody>@forelse($events as $e)<tr><td>{{ $e->title }}</td><td>{{ ['event'=>'فعالية','workshop'=>'ورشة','course'=>'دورة'][$e->type] }}</td><td>{{ $e->confirmed_count }}</td><td>{{ $e->cancelled_count }}</td><td>{{ $e->sessions->count() }}</td></tr>@empty<tr><td colspan="5">لا توجد بيانات.</td></tr>@endforelse</tbody></table></div></div>
@endsection
