<?php
namespace App\Http\Controllers;
use App\Models\Certificate;
use App\Services\CertificateOcr;
use Illuminate\Http\Request;
class CertificateOcrController extends Controller {
 public function index(Request $r,CertificateOcr $ocr){
  return $this->page($ocr,[],null);
 }
 public function scan(Request $r,CertificateOcr $ocr){
  abort_unless($ocr->enabled(),503);
  $r->validate(['image'=>'required|file|mimes:jpeg,jpg,png|max:4096|dimensions:min_width=100,min_height=100,max_width=3000,max_height=3000']);
  $file=$r->file('image');
  $bytes=file_get_contents($file->getRealPath());
  if($bytes===false)return $this->page($ocr,[],__('تعذرت قراءة الصورة.'),422);
  try{$numbers=$ocr->read($bytes);}catch(\RuntimeException $e){return $this->page($ocr,[],__('تعذرت قراءة الصورة.'),503);}
  // Serial numbers are not public verification secrets. Only return records the user is authorized to see.
  $matches=Certificate::whereIn('number',$numbers)
   ->when(!$r->user()->isAdmin(),fn($q)=>$q->whereHas('registration',fn($reg)=>$reg->where('user_id',$r->user()->id)))
   ->with('registration.event')->get();
  return $this->page($ocr,$matches,$matches->isEmpty()?__('لم يتم العثور على شهادة متاحة لك. تحقق من الرقم أو استخدم رمز QR.'):null);
 }
 private function page(CertificateOcr $ocr,$matches,?string $message,int $status=200){
  return response()->view('certificates.ocr',['enabled'=>$ocr->enabled(),'matches'=>$matches,'message'=>$message],$status)->header('Cache-Control','private, no-store')->header('Referrer-Policy','no-referrer');
 }
}
