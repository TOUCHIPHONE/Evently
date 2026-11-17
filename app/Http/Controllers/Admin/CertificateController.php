<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\AuditLog;
use Illuminate\Http\Request;
class CertificateController extends Controller {
 public function revoke(Request $request,Certificate $certificate){
  if(!$certificate->revoked_at){
   $certificate->update(['revoked_at'=>now()]);
   AuditLog::record('certificate.revoked',$certificate);
  }
  return back()->with('success','تم إبطال الشهادة. لن تظهر معتمدة في صفحة التحقق.');
 }
}
