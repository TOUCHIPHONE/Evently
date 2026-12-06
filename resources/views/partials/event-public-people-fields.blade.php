<section class="panel form-section ep-people"><div class="panel-heading"><span class="small-counter">04</span><div><h2>الجهة المنظمة والمدرب</h2><p>بيانات اختيارية تظهر للزوار في صفحة تفاصيل الدورة أو الورشة أو الفعالية.</p></div></div>
<div class="ep-group"><h3><svg class="i"><use href="{{ asset('icons.svg') }}#institution"/></svg> الجهة المنظمة</h3><div class="form-grid">
<label>اسم الجهة<input name="organization_name" maxlength="180" value="{{ old('organization_name',$event->organization_name) }}" placeholder="مثال: الجامعة التقنية"></label>
<label>القسم أو المؤسسة التابعة<input name="organization_department" maxlength="180" value="{{ old('organization_department',$event->organization_department) }}" placeholder="مثال: قسم تقنيات المعلومات"></label>
<label class="full">البريد الرسمي للتواصل (علني)<input name="organization_email" type="email" maxlength="190" value="{{ old('organization_email',$event->organization_email) }}" placeholder="contact@example.org"><small class="note-small">سيظهر للزوار عند الضغط على مراسلة الجهة. لا تستخدم بريداً شخصياً دون إذن.</small></label>
@include('partials.event-people-upload',['field'=>'organization_logo_upload','remove'=>'remove_organization_logo','current'=>$event->publicImage($event->organization_logo),'heading'=>'شعار الجهة المنظمة','symbol'=>'institution'])
</div></div>
<div class="ep-group"><h3><svg class="i"><use href="{{ asset('icons.svg') }}#user"/></svg> بيانات المدرب / المحاضر</h3><div class="form-grid">
<label>الاسم الكامل<input name="trainer_name" maxlength="180" value="{{ old('trainer_name',$event->trainer_name) }}" placeholder="اسم المدرب أو المحاضر"></label>
<label>الاختصاص أو المسمى الوظيفي<input name="trainer_specialty" maxlength="300" value="{{ old('trainer_specialty',$event->trainer_specialty) }}" placeholder="مثال: مختص في تطوير الويب"></label>
@include('partials.event-people-upload',['field'=>'trainer_photo_upload','remove'=>'remove_trainer_photo','current'=>$event->publicImage($event->trainer_photo),'heading'=>'الصورة الشخصية للمدرب','symbol'=>'user'])
</div></div><p class="note-small">هذه البيانات للعرض العام فقط، ولا تمنح أي صلاحيات إدارية. أضف بيانات وصوراً مصرحاً بنشرها.</p></section>