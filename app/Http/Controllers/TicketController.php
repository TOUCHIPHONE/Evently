<?php
namespace App\Http\Controllers;
use App\Models\Registration;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
class TicketController extends Controller {
 private function allowed(Registration $reg):void {abort_unless($reg->user_id===auth()->id() || auth()->user()->isAdmin(),403);abort_unless($reg->status==='confirmed',404);}
 public function show(Registration $registration){$this->allowed($registration);
  return view('account.ticket',['registration'=>$registration->load('event')]);}
 public function qr(Registration $registration){$this->allowed($registration);
  $url=route('checkin.form',['token'=>$registration->token()]);
  $qrCode = new QrCode(data: $url, size: 300, margin: 12);
  $result = (new SvgWriter())->write($qrCode);
  return response($result->getString())->header('Content-Type','image/svg+xml')->header('Cache-Control','private, no-store')->header('X-Content-Type-Options','nosniff');
 }
}
