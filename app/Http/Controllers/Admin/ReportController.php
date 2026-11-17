<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\Event;use App\Models\Registration;
class ReportController extends Controller {
 public function index(){return view('admin.reports',['events'=>Event::withCount([
  'registrations as confirmed_count'=>fn($q)=>$q->where('status','confirmed'),
  'registrations as cancelled_count'=>fn($q)=>$q->where('status','cancelled')])->with('sessions')->latest()->get()]);}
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
}
