<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\PublicEventController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\CheckinController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\OrganizerController;
use App\Http\Controllers\EngagementController;
use App\Http\Controllers\Admin;
Route::get('/',[PublicEventController::class,'home'])->name('home');
Route::get('/events',[PublicEventController::class,'index'])->name('events.index');
Route::get('/events/{event:slug}',[PublicEventController::class,'show'])->name('events.show');
Route::get('/calendar',[EngagementController::class,'calendar'])->name('calendar');
Route::get('/certificates/verify/{code}',[CertificateController::class,'verify'])->name('certificates.verify')->where('code','[A-Za-z0-9]{48}');
Route::middleware('guest')->group(function(){
 Route::get('/login',[AuthController::class,'loginForm'])->name('login');Route::post('/login',[AuthController::class,'login'])->middleware('throttle:6,1');
 Route::get('/register',[AuthController::class,'registerForm'])->name('register');Route::post('/register',[AuthController::class,'register'])->middleware('throttle:6,1');
});
Route::middleware(['auth','active'])->group(function(){
 Route::post('/logout',[AuthController::class,'logout'])->name('logout');
 Route::get('/profile',[AuthController::class,'profile'])->name('profile');Route::put('/profile',[AuthController::class,'updateProfile'])->name('profile.update');
 Route::middleware('role:participant')->group(function(){
  Route::get('/my',[AccountController::class,'dashboard'])->name('account.dashboard');
  Route::get('/my/certificates',[AccountController::class,'certificates'])->name('account.certificates');
  Route::get('/my/favorites',[AccountController::class,'favorites'])->name('account.favorites');
  Route::get('/my/registrations/{registration}',[AccountController::class,'registration'])->name('account.registrations.show');
 });
 Route::get('/my/registrations',[RegistrationController::class,'index'])->name('my.registrations');
 Route::post('/events/{event}/register',[RegistrationController::class,'store'])->name('events.register')->middleware('throttle:10,1');
 Route::post('/events/{event}/favorite',[EngagementController::class,'toggleFavorite'])->name('events.favorite');
 Route::post('/events/{event}/waitlist',[EngagementController::class,'joinWaitlist'])->name('events.waitlist');
 Route::post('/events/{event}/rate',[EngagementController::class,'rate'])->name('events.rate');
 Route::post('/events/{event}/reminder',[EngagementController::class,'reminder'])->name('events.reminder');
 Route::delete('/registrations/{registration}',[RegistrationController::class,'cancel'])->name('registrations.cancel');
 Route::get('/tickets/{registration}',[TicketController::class,'show'])->name('tickets.show');
 Route::get('/tickets/{registration}/qr.svg',[TicketController::class,'qr'])->name('tickets.qr');
 Route::get('/certificates/{registration}/download',[CertificateController::class,'download'])->name('certificates.download');
 Route::get('/notifications',[NoticeController::class,'index'])->name('notifications.index');
 Route::post('/notifications/{id}/read',[NoticeController::class,'read'])->name('notifications.read');
 Route::middleware('role:admin,organizer')->group(function(){
  Route::get('/check-in',[CheckinController::class,'form'])->name('checkin.form');
  Route::post('/check-in',[CheckinController::class,'store'])->name('checkin.store')->middleware('throttle:40,1');
 });
 Route::middleware('role:organizer')->prefix('organizer')->name('organizer.')->group(function(){
   Route::get('/',[OrganizerController::class,'index'])->name('index');
   Route::get('/events/{id}',[OrganizerController::class,'show'])->name('events.show');
 });
 Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function(){
  Route::get('/',[Admin\DashboardController::class,'index'])->name('dashboard');
  Route::get('/events',[Admin\EventController::class,'index'])->name('events.index');
  Route::get('/events/create',[Admin\EventController::class,'create'])->name('events.create');
  Route::post('/events',[Admin\EventController::class,'store'])->name('events.store');
  Route::get('/events/{event}/edit',[Admin\EventController::class,'edit'])->name('events.edit');
  Route::put('/events/{event}',[Admin\EventController::class,'update'])->name('events.update');
  Route::delete('/events/{event}',[Admin\EventController::class,'destroy'])->name('events.destroy');
  Route::get('/events/{event}/participants',[Admin\EventController::class,'participants'])->name('events.participants');
  Route::post('/certificates/{certificate}/revoke',[Admin\CertificateController::class,'revoke'])->name('certificates.revoke');
  Route::get('/categories',[Admin\CategoryController::class,'index'])->name('categories.index');
  Route::post('/categories',[Admin\CategoryController::class,'store'])->name('categories.store');
  Route::put('/categories/{category}',[Admin\CategoryController::class,'update'])->name('categories.update');
  Route::delete('/categories/{category}',[Admin\CategoryController::class,'destroy'])->name('categories.destroy');
  Route::get('/users',[Admin\UserController::class,'index'])->name('users.index');
  Route::post('/users',[Admin\UserController::class,'store'])->name('users.store');
  Route::put('/users/{user}',[Admin\UserController::class,'update'])->name('users.update');
  Route::get('/settings',[Admin\SettingsController::class,'index'])->name('settings.index');
  Route::put('/settings',[Admin\SettingsController::class,'update'])->name('settings.update');
  Route::get('/reports',[Admin\ReportController::class,'index'])->name('reports.index');
  Route::get('/reports/export',[Admin\ReportController::class,'export'])->name('reports.export');
  Route::get('/reports/export-excel',[Admin\ReportController::class,'exportExcel'])->name('reports.export.excel');
  Route::get('/notifications',[Admin\NotificationController::class,'index'])->name('notifications.index');
  Route::post('/notifications',[Admin\NotificationController::class,'store'])->name('notifications.store');
 });
});
