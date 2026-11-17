<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\SiteSetting;use Illuminate\Http\Request;use Illuminate\Support\Facades\Cache;
class SettingsController extends Controller {
 public function index(){return view('admin.settings');}
 public function update(Request $r){$v=$r->validate(['site_name'=>'required|string|max:120','site_description'=>'nullable|string|max:450',
  'site_email'=>'nullable|email|max:255','logo'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:2048']);
  foreach(collect($v)->except('logo') as $key=>$value)SiteSetting::updateOrCreate(['key'=>$key],['value'=>$value]);
  if($r->hasFile('logo'))SiteSetting::updateOrCreate(['key'=>'logo_path'],['value'=>$r->file('logo')->store('site','public')]);
  Cache::forget('evently_settings');return back()->with('success','تم حفظ إعدادات الموقع.');
 }
}
