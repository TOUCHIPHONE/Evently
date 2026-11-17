<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class NoticeController extends Controller {
 public function index(Request $r){return view('account.notifications',['notices'=>$r->user()->alerts()->latest()->paginate(15)]);}
 public function read(Request $r,int $id){$r->user()->alerts()->whereKey($id)->update(['read_at'=>now()]);return back();}
}
