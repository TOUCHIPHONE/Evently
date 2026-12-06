<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\Event;use App\Models\Registration;
class ReportController extends Controller {
 public function index(){return view('admin.reports',['events'=>Event::withCount([
  'registrations as confirmed_count'=>fn($q)=>$q->where('status','confirmed'),
  'registrations as cancelled_count'=>fn($q)=>$q->where('status','cancelled')])->with('sessions')->latest()->get(),
 'reportSeries'=>collect(range(5,0))->map(function($offset){$start=now()->startOfMonth()->subMonths($offset);$end=$start->copy()->addMonth();return ['label'=>$start->format('Y/m'),'registrations'=>Registration::where('created_at','>=',$start)->where('created_at','<',$end)->count(),'attendance'=>\App\Models\Attendance::where('checked_in_at','>=',$start)->where('checked_in_at','<',$end)->count()];}),
 'reportUsers'=>\App\Models\User::count(),'reportAttendance'=>\App\Models\Attendance::count()
 ]);}
 public function export(){
  $regs=Registration::with('event','user','attendance','certificate')->orderBy('id')->cursor();
  $safeCsv=fn($value)=>is_string($value) && preg_match('/^[=+@\-]/u',$value) ? '\''.$value : $value;
  return response()->streamDownload(function() use($regs,$safeCsv){$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
   fputcsv($out,['Registration','Event','Participant','Email','Status','Sessions attended','Certificate']);
   foreach($regs as $reg)fputcsv($out,array_map($safeCsv,[$reg->id,$reg->event->title,$reg->user->name,$reg->user->email,$reg->status,$reg->attendance->count(),$reg->certificate?->number]));
   fclose($out);
  },'evently-report.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
 }
 public function exportExcel(){
  $regs=Registration::with('event','user','attendance','certificate')->get();
  $html='<html><meta charset="UTF-8"><table border="1"><tr><th>رقم التسجيل</th><th>الفعالية</th><th>المشارك</th><th>البريد</th><th>الحالة</th><th>الحضور</th><th>الشهادة</th></tr>';
  foreach($regs as $reg){$html.='<tr><td>'.e($reg->id).'</td><td>'.e($reg->event->title).'</td><td>'.e($reg->user->name).'</td><td>'.e($reg->user->email).'</td><td>'.e($reg->status).'</td><td>'.$reg->attendance->count().'</td><td>'.e($reg->certificate?->number ?? '').'</td></tr>';}
  $html.='</table></html>'; return response($html,200,['Content-Type'=>'application/vnd.ms-excel; charset=UTF-8','Content-Disposition'=>'attachment; filename="evently-report.xls"']);
 }
 public function exportPdf(){
  $events=Event::withCount([
   'registrations as confirmed_count'=>fn($q)=>$q->where('status','confirmed'),
   'registrations as cancelled_count'=>fn($q)=>$q->where('status','cancelled'),
  ])->orderByDesc('starts_at')->get();
  $totalRegistered=Registration::where('status','confirmed')->count();
  $totalAttendance=\App\Models\Attendance::count();
  $totalCertificates=\App\Models\Certificate::whereNull('revoked_at')->count();
  $html='<html dir="rtl"><head><meta charset="UTF-8"><style>'
    .'body{font-family:dejavusans;color:#16474c;}'
    .'h1{text-align:center;font-size:26px;color:#16474c}p{text-align:center;color:#7a8b84;}'
    .'table{width:100%;border-collapse:collapse;font-size:11px;}'
    .'th{background:#16474c;color:white;padding:9px;}td{padding:8px;border-bottom:1px solid #dfe5e2;}'
    .'.stats{background:#eaf3ec;padding:15px;margin-bottom:18px;text-align:center;}'
    .'</style></head><body><h1>تقرير Evently الإداري</h1>'
    .'<p>تاريخ الإصدار: '.e(now()->format('Y/m/d')).'</p>'
    .'<div class="stats">التسجيلات المؤكدة: '.e($totalRegistered).' | '
    .'حضور الجلسات: '.e($totalAttendance).' | '
    .'الشهادات السارية: '.e($totalCertificates).'</div>'
    .'<table><thead><tr><th>الفعالية</th><th>النوع</th><th>الحجوزات</th><th>الملغى</th></tr></thead><tbody>';
  foreach($events as $event){
   $html.='<tr><td>'.e($event->title).'</td><td>'.e($event->type).'</td><td>'
      .e($event->confirmed_count).'</td><td>'.e($event->cancelled_count).'</td></tr>';
  }
  $html.='</tbody></table></body></html>';
  $pdf=new \Mpdf\Mpdf([
   'mode'=>'utf-8','format'=>'A4','default_font'=>'dejavusans',
   'autoScriptToLang'=>true,'autoLangToFont'=>true,
   'tempDir'=>storage_path('framework/cache')
  ]);
  $pdf->WriteHTML($html);
  return response($pdf->Output('',\Mpdf\Output\Destination::STRING_RETURN),200,[
   'Content-Type'=>'application/pdf',
   'Content-Disposition'=>'attachment; filename="evently-analytics-'.now()->format('Ymd').'.pdf"',
   'Cache-Control'=>'private, no-store',
  ]);
 }

}
