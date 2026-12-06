<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\Event;use App\Models\Registration;
class ReportController extends Controller {
 public function index(\Illuminate\Http\Request $r){
  $filters=\App\Support\AdminEventOverview::filters($r);
  $q=\App\Support\AdminEventOverview::query($filters);
  $regs=Registration::whereIn('event_id',(clone $q)->select('id'));
  $attendance=\App\Support\AdminEventOverview::attendance(clone $regs);
  $types=(clone $q)->selectRaw('type,count(*) as total')->groupBy('type')->pluck('total','type');
  $total=$types->sum();$confirmed=(clone $regs)->where('status','confirmed')->count();
  $certificates=\App\Models\Certificate::whereNull('revoked_at')->whereHas('registration',fn($s)=>$s->whereIn('event_id',(clone $q)->select('id')))->count();
  $cards=[['label'=>'إجمالي الورش','value'=>$types['workshop']??0,'icon'=>'calendar','tone'=>'mint','hint'=>'ضمن نتائج التصفية'],['label'=>'نسبة الحضور','value'=>$attendance['rate']===null?'—':$attendance['rate'].'%','icon'=>'users','tone'=>'mint','hint'=>'من الفعاليات المنتهية'],['label'=>'عدد الفعاليات','value'=>$total,'icon'=>'ticket','tone'=>'gold','hint'=>'ضمن نتائج التصفية'],['label'=>'التسجيلات','value'=>$confirmed,'icon'=>'users','tone'=>'blue','hint'=>'التسجيلات المؤكدة'],['label'=>'الشهادات','value'=>$certificates,'icon'=>'award','tone'=>'gold','hint'=>'الشهادات السارية']];
  $reportSeries=collect(range(5,0))->map(function($offset)use($regs){$start=now()->startOfMonth()->subMonths($offset);$end=$start->copy()->addMonth();return ['label'=>$start->locale('ar')->translatedFormat('M'),'count'=>(clone $regs)->where('status','confirmed')->where('created_at','>=',$start)->where('created_at','<',$end)->count()];})->all();
  return view('admin.reports',['events'=>\App\Support\AdminEventOverview::rows(clone $q)->latest('id')->paginate($filters['per_page']??10)->withQueryString(),'cards'=>$cards,'types'=>$types,'total'=>$total,'reportSeries'=>$reportSeries,'categories'=>\App\Models\Category::orderBy('name')->get(),'organizers'=>\App\Models\User::whereHas('role',fn($q)=>$q->where('slug','organizer'))->orderBy('name')->get(),'view'=>'list','listRoute'=>'admin.reports.index']);
 }
 public function exportEvents(\Illuminate\Http\Request $r){
  $filters=\App\Support\AdminEventOverview::filters($r);
  $events=\App\Support\AdminEventOverview::rows(\App\Support\AdminEventOverview::query($filters))->orderBy('id');
  return response()->streamDownload(function()use($events){
   $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");fputcsv($out,['الفعالية','النوع','التصنيف','التاريخ','المقاعد','التسجيلات المؤكدة','حضر جلسة واحدة على الأقل','الحالة']);
   foreach($events->lazy(200) as $e){$row=[$e->title,$e->type,$e->category?->name,$e->starts_at->format('Y-m-d H:i'),$e->capacity,$e->confirmed_count,$e->attended_count,$e->status];fputcsv($out,array_map(fn($v)=>is_string($v)&&preg_match('/^[\s]*[=+@\-]/u',$v)?"'".$v:$v,$row));}fclose($out);
  },'evently-events.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
 }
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
