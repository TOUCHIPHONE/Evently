<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\Event;use App\Models\Category;use App\Models\User;use App\Models\AuditLog;
use Illuminate\Http\Request;use Illuminate\Support\Facades\DB;use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;use Illuminate\Validation\ValidationException;
class EventController extends Controller {
 public function index(Request $r){
 $v=$r->validate(['q'=>'nullable|string|max:120','type'=>'nullable|in:event,workshop,course','status'=>'nullable|in:draft,published,cancelled,completed','category_id'=>'nullable|integer|exists:categories,id']);
 $query=Event::with('category')->withCount(['registrations as confirmed_count'=>fn($q)=>$q->where('status','confirmed'),'registrations']);
 if(!empty($v['q']))$query->where(fn($q)=>$q->where('title','like','%'.$v['q'].'%')->orWhere('location','like','%'.$v['q'].'%'));
 foreach(['type','status','category_id'] as $field)if(!empty($v[$field]))$query->where($field,$v[$field]);
 $now=now();$published=Event::where('status','published');
 $cards=[['إجمالي الفعاليات',Event::count(),'calendar','mint','جميع الأنشطة'],['الفعاليات القادمة',(clone $published)->where('starts_at','>',$now)->count(),'clock','gold','منشورة ولم تبدأ'],['الفعاليات الجارية',(clone $published)->where('starts_at','<=',$now)->where('ends_at','>=',$now)->count(),'calendar-clock','blue','تجري الآن'],['الفعاليات المكتملة',Event::where('status','completed')->count(),'check','mint','مكتملة في النظام']];
 return view('admin.events.index',['events'=>$query->latest()->paginate(15)->withQueryString(),'categories'=>Category::orderBy('name')->get(),'cards'=>$cards]);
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
   'organizers'=>'nullable|array','organizers.*'=>'integer|exists:users,id',
   'sessions'=>'required|array|min:1','sessions.*.id'=>'nullable|integer',
   'sessions.*.title'=>'required|string|max:160','sessions.*.starts_at'=>'required|date','sessions.*.ends_at'=>'required|date',
  ]);
  $start=\Carbon\Carbon::parse($data['starts_at']);$end=\Carbon\Carbon::parse($data['ends_at']);
  foreach($data['sessions'] as $i=>$session){
   $s=\Carbon\Carbon::parse($session['starts_at']);$e=\Carbon\Carbon::parse($session['ends_at']);
   if($s->gte($e)||$s->lt($start)||$e->gt($end))throw ValidationException::withMessages(['sessions'=>'يجب أن تقع كل جلسة ضمن فترة الفعالية، ويكون انتهاؤها بعد بدايتها (الجلسة '.($i+1).').']);
  }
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
  $data=$this->valid($r,$event);$oldCover=$event?->cover_image;$cover=$r->file('cover')?->store('event-covers','public');
  $result=DB::transaction(function()use($data,$event,$r,$cover){
   $model=$event ?: new Event();
   $attrs=collect($data)->except(['sessions','organizers','cover'])->toArray();
   if(!$event){$attrs['slug']='ev-'.Str::lower(Str::random(10));$attrs['created_by']=$r->user()->id;}
   if($cover)$attrs['cover_image']=$cover;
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
  if($cover && $oldCover && $oldCover!==$cover)Storage::disk('public')->delete($oldCover);
  return redirect()->route('admin.events.index')->with('success','تم حفظ الفعالية والجلسات بنجاح.');
 }
 public function store(Request $r){return $this->save($r);}
 public function update(Request $r,Event $event){return $this->save($r,$event);}
 public function destroy(Event $event){
  if($event->registrations()->exists())return back()->withErrors(['event'=>'للفعالية تسجيلات؛ غيّر حالتها إلى ملغاة بدلاً من الحذف.']);
  $event->delete();AuditLog::record('event.deleted',$event);return back()->with('success','تم حذف الفعالية.');
 }
 public function participants(Event $event){return view('admin.events.participants',['event'=>$event,'registrations'=>$event->registrations()->with(['user','attendance','certificate'])->latest()->paginate(30)]);}
}
