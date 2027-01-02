<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class SetLocale {
 public function handle(Request $request,Closure $next){
  $locale=$request->session()->get('evently_locale',config('app.locale','ar'));
  app()->setLocale(in_array($locale,['ar','en'],true)?$locale:'ar');
  return $next($request);
 }
}
