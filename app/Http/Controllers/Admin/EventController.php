<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\Event;use App\Models\Category;use App\Models\User;use App\Models\AuditLog;
use Illuminate\Http\Request;use Illuminate\Support\Facades\DB;use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;use Illuminate\Validation\ValidationException;
class EventController extends Controller {
 public function index(Request $r){
  $filters=\App\Support\AdminEventOverview::filters($r);$q=\App\Support\AdminEventOverview::query($filters);
  $view=$filters['view']??'grid';
  $active=Event::where('status','published')->where('ends_at','>=',now())->count();
  $cards=[['label'=>'الفعاليات النشطة','value'=>$active,'icon'=>'check','tone'=>'purple','change'=>null,'hint'=>'من إجمالي '.Event::count().' فعاليات'],
  \App\Support\AdminEventOverview::metric(Event::query(),'إجمالي الفعاليات','calendar','mint'),
  \App\Support\AdminEventOverview::metric(\App\Models\Registration::where('status','confirmed'),'التسجيلات','ticket','gold'),
  \App\Support\AdminEventOverview::metric(User::whereHas('role',fn($q)=>$q->where('slug','participant')),'المشاركون','users','blue')];
  return view('admin.events.index',['events'=>\App\Support\AdminEventOverview::rows($q)->latest('id')->paginate($filters['per_page']??10)->withQueryString(),'categories'=>Category::orderBy('name')->get(),'cards'=>$cards,'view'=>$view,'listRoute'=>'admin.events.index']);
 }
 public function create(){return view('admin.events.form',['event'=>new Event(),'categories'=>Category::orderBy('name')->get(), 'organizers'=>User::whereHas('role',fn($q)=>$q->where('slug','organizer'))->get()]);}
 public function edit(Event $event){return view('admin.events.form',['event'=>$event->load('sessions','organizers'),'categories'=>Category::orderBy('name')->get(), 'organizers'=>User::whereHas('role',fn($q)=>$q->where('slug','organizer'))->get()]);}
 private function valid(Request $r,?Event $event=null):array {
  $data=$r->validate([
   'title'=>'required|string|min:4|max:180','type'=>'required|in:event,workshop,course','category_id'=>'required|exists:categories,id',
   'excerpt'=>'nullable|string|max:300','description'=>'required|string|min:12','location'=>'required|string|max:190',
   'capacity'=>'required|integer|min:1|max:100000','certificate_threshold'=>'required|integer|min:1|max:100',
   'status'=>'required|in:draft,published,cancelled,completed',
   'starts_at'=>'required|date','ends_at'=>'required|date|after:starts_at',
   'registration_ends_at'=>'required|date|before_or_equal:starts_at',
   'cancellation_ends_at'=>'nullable|date|before_or_equal:starts_at',
   'cover'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
   'organization_name'=>'nullable|string|max:180',
   'organization_department'=>'nullable|string|max:180',
   'organization_email'=>'nullable|email:rfc|max:190',
   'trainer_name'=>'nullable|string|max:180',
   'trainer_specialty'=>'nullable|string|max:300',
   'organization_logo_upload'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=4000,max_height=4000',
   'trainer_photo_upload'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=4000,max_height=4000',
   'remove_organization_logo'=>'nullable|boolean','remove_trainer_photo'=>'nullable|boolean',
   'organizers'=>'nullable|array','organizers.*'=>'integer|exists:users,id',
   'sessions'=>'required|array|min:1','sessions.*.id'=>'nullable|integer',
   'sessions.*.title'=>'required|string|max:160','sessions.*.starts_at'=>'required|date','sessions.*.ends_at'=>'required|date',
  ],[
   'ends_at.after'=>'يجب أن يكون تاريخ ووقت نهاية الفعالية بعد بدايتها.',
   'registration_ends_at.before_or_equal'=>'يجب أن يكون آخر موعد للتسجيل قبل بداية الفعالية أو مساوياً لها.',
   'cancellation_ends_at.before_or_equal'=>'يجب أن يكون آخر موعد لإلغاء الحجز قبل بداية الفعالية أو مساوياً لها.',
   'starts_at.required'=>'حدد تاريخ ووقت بداية الفعالية.',
   'ends_at.required'=>'حدد تاريخ ووقت نهاية الفعالية.',
   'registration_ends_at.required'=>'حدد آخر موعد للتسجيل.',
   'starts_at.date'=>'تاريخ بداية الفعالية غير صالح.',
   'ends_at.date'=>'تاريخ نهاية الفعالية غير صالح.',
   'registration_ends_at.date'=>'تاريخ آخر موعد للتسجيل غير صالح.',
   'cancellation_ends_at.date'=>'تاريخ آخر موعد لإلغاء الحجز غير صالح.',
   'sessions.*.starts_at.required'=>'حدد تاريخ ووقت بداية الجلسة.',
   'sessions.*.ends_at.required'=>'حدد تاريخ ووقت نهاية الجلسة.',
   'sessions.*.starts_at.date'=>'تاريخ بداية الجلسة غير صالح.',
   'sessions.*.ends_at.date'=>'تاريخ نهاية الجلسة غير صالح.',
  ]);
  $start=\Carbon\Carbon::parse($data['starts_at']);$end=\Carbon\Carbon::parse($data['ends_at']);
  $dateErrors=[];
  foreach($data['sessions'] as $i=>$session){
   $s=\Carbon\Carbon::parse($session['starts_at']);$e=\Carbon\Carbon::parse($session['ends_at']);
   if($s->lt($start)||$s->gte($end))$dateErrors["sessions.$i.starts_at"]='يجب أن تكون بداية الجلسة ضمن فترة الفعالية.';
   if($e->lte($s))$dateErrors["sessions.$i.ends_at"]='يجب أن يكون انتهاء الجلسة بعد بدايتها.';
   elseif($e->gt($end))$dateErrors["sessions.$i.ends_at"]='يجب ألا يتجاوز انتهاء الجلسة نهاية الفعالية.';
  }
  if($dateErrors)throw ValidationException::withMessages($dateErrors);
  if(!empty($data['organizers'])){
   $count=User::whereIn('id',$data['organizers'])->whereHas('role',fn($q)=>$q->where('slug','organizer'))->count();
   if($count!==count(array_unique($data['organizers'])))throw ValidationException::withMessages(['organizers'=>'يرجى اختيار حسابات منظّمين فقط.']);
  }
  // Prevent a room from being booked for two published events at overlapping times.
  if($data['status']==='published'){
   $conflict=Event::query()->where('status','published')->where('location',$data['location'])
    ->where('starts_at','<',$data['ends_at'])->where('ends_at','>',$data['starts_at']);
   if($event)$conflict->where('id','!=',$event->id);
   if($conflict->exists())throw ValidationException::withMessages([
    'location'=>'توجد فعالية منشورة أخرى في القاعة نفسها خلال هذه الفترة. غيّر القاعة أو الموعد.',
   ]);
  }
  if($event && $event->registrations()->where('status','confirmed')->count()>$data['capacity'])
   throw ValidationException::withMessages(['capacity'=>'لا يمكن تقليل المقاعد عن عدد التسجيلات المؤكدة.']);
  if($event && $event->registrations()->exists() && \Carbon\Carbon::parse($data['starts_at'])->format('Y-m-d H:i:s')!==$event->starts_at->format('Y-m-d H:i:s')){
   // Dates can be edited only before the first booking to preserve promises to participants.
   throw ValidationException::withMessages(['starts_at'=>'لا يمكن تعديل موعد بداية فعالية لديها تسجيلات.']);
  }
  if($event && $event->registrations()->exists()){
   $sameSessions=$event->sessions()->orderBy('id')->get();
   $incoming=collect($data['sessions']);
   if($incoming->count()!==$sameSessions->count() || (int)$data['certificate_threshold']!==$event->certificate_threshold || $data['type']!==$event->type)
    throw ValidationException::withMessages(['sessions'=>'بعد وجود تسجيلات، لا يمكن تغيير عدد الجلسات أو نوع النشاط أو شرط الشهادة.']);
   foreach($sameSessions as $existing){
    $entry=$incoming->first(fn($s)=>(int)($s['id']??0)===$existing->id);
    if(!$entry || \Carbon\Carbon::parse($entry['starts_at'])->format('Y-m-d H:i:s')!==$existing->starts_at->format('Y-m-d H:i:s') ||
       \Carbon\Carbon::parse($entry['ends_at'])->format('Y-m-d H:i:s')!==$existing->ends_at->format('Y-m-d H:i:s'))
     throw ValidationException::withMessages(['sessions'=>'لا يمكن تعديل مواعيد الجلسات بعد بدء الحجز.']);
   }
  }
  return $data;
 }
 private function save(Request $r,?Event $event=null){
  $data=$this->valid($r,$event);
  $uploads=['cover'=>['cover_image','event-covers',null],'organization_logo_upload'=>['organization_logo','event-organizations','remove_organization_logo'],'trainer_photo_upload'=>['trainer_photo','event-trainers','remove_trainer_photo']];
  $newFiles=[];$oldFiles=[];$imageAttrs=[];
  try {
   foreach($uploads as $field=>[$column,$directory,$remove]){
    if($r->hasFile($field)){
     $path=$r->file($field)->store($directory,'public');
     if(!$path)throw ValidationException::withMessages([$field=>'تعذر حفظ الصورة. حاول مرة أخرى.']);
     $newFiles[]=$path;$imageAttrs[$column]=$path;
    }elseif($remove && $r->boolean($remove)){$imageAttrs[$column]=null;}
    else continue;
    if($event?->{$column})$oldFiles[]=$event->{$column};
   }
   $result=DB::transaction(function()use($data,$event,$r,$imageAttrs){
   $model=$event ?: new Event();
   $attrs=collect($data)->except(['sessions','organizers','cover','organization_logo_upload','trainer_photo_upload','remove_organization_logo','remove_trainer_photo'])->toArray();
   if(!$event){$attrs['slug']='ev-'.Str::lower(Str::random(10));$attrs['created_by']=$r->user()->id;}
   $attrs=array_replace($attrs,$imageAttrs);
   $model->fill($attrs);$model->save();
   $model->organizers()->sync($data['organizers']??[]);
   if($event && !$event->registrations()->exists()){
    $keptIds=collect($data['sessions'])->pluck('id')->filter()->map(fn($v)=>(int)$v)->values()->all();
    $model->sessions()->whereNotIn('id',$keptIds)->delete();
   }
   foreach($data['sessions'] as $s){
    if(!empty($s['id'])){
     $existing=$model->sessions()->whereKey($s['id'])->firstOrFail();
     $changed=$existing->starts_at->format('Y-m-d H:i:s')!==\Carbon\Carbon::parse($s['starts_at'])->format('Y-m-d H:i:s') ||
      $existing->ends_at->format('Y-m-d H:i:s')!==\Carbon\Carbon::parse($s['ends_at'])->format('Y-m-d H:i:s');
     if($changed && $existing->attendances()->exists())throw ValidationException::withMessages(['sessions'=>'لا يمكن تغيير جلسة تم تسجيل الحضور فيها.']);
     $existing->update(collect($s)->only(['title','starts_at','ends_at'])->toArray());
    } else {$model->sessions()->create(collect($s)->only(['title','starts_at','ends_at'])->toArray());}
   }
   AuditLog::record($event?'event.updated':'event.created',$model);return $model;
  });
  }catch(\Throwable $e){
   foreach($newFiles as $path)Storage::disk('public')->delete($path);
   throw $e;
  }
  foreach(array_diff($oldFiles,$newFiles) as $path)Storage::disk('public')->delete($path);
  return redirect()->route('admin.events.index')->with('success','تم حفظ الفعالية والجلسات بنجاح.');
 }
 public function store(Request $r){return $this->save($r);}
 public function update(Request $r,Event $event){return $this->save($r,$event);}
 public function destroy(Event $event){
  if(\App\Models\PaymentOrder::where('event_id',$event->id)->exists())return back()->withErrors(['event'=>'للفعالية طلبات دفع؛ لا يمكن حذفها.']);
  if($event->registrations()->exists())return back()->withErrors(['event'=>'للفعالية تسجيلات؛ غيّر حالتها إلى ملغاة بدلاً من الحذف.']);
  $images=array_filter([$event->cover_image,$event->organization_logo,$event->trainer_photo]);$event->delete();foreach($images as $path)Storage::disk('public')->delete($path);AuditLog::record('event.deleted',$event);return back()->with('success','تم حذف الفعالية.');
 }
 public function participants(Event $event){return view('admin.events.participants',['event'=>$event,'registrations'=>$event->registrations()->with(['user','attendance','certificate'])->latest()->paginate(30)]);}
}
