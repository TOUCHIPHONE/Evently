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
}
