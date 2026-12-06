(function(){
 const form=document.getElementById('eventForm');
 if(!form)return;
 const holder=document.getElementById('sessionFields'),add=document.getElementById('addSession'),auto=document.getElementById('autoSession'),autoBox=document.getElementById('autoSessionBox');
 const isNew=form.dataset.newSchedule==='1',start=form.elements.starts_at,end=form.elements.ends_at,registration=form.elements.registration_ends_at;
 const editors=new Map(),pad=n=>String(n).padStart(2,'0');
 const formatDate=new Intl.DateTimeFormat('ar-IQ',{weekday:'long',day:'numeric',month:'long',year:'numeric',calendar:'gregory',timeZone:'UTC'});
 const parse=value=>value?new Date(value+':00Z'):null;
 const shift=(value,minutes)=>{const date=parse(value);return date&&!isNaN(date)?new Date(date.getTime()+minutes*60000).toISOString().slice(0,16):''};
 function select(values,caption){
  const label=document.createElement('label');label.textContent=caption;
  const control=document.createElement('select');control.setAttribute('aria-label',caption);
  values.forEach(([v,t])=>control.add(new Option(t,v)));label.append(control);return [label,control];
 }
 function upgrade(input){
  if(editors.has(input))return;
  const caption=input.getAttribute('aria-label')||(input.name.endsWith('[starts_at]')?'بداية الجلسة':'نهاية الجلسة');
  const required=input.required,box=document.createElement('div');box.className='schedule-editor';
  const fields=document.createElement('div');fields.className='wizard-date-inputs';
  const label=document.createElement('label');label.textContent='التاريخ';
  const day=document.createElement('input');day.type='date';day.required=required;day.setAttribute('aria-label',caption+' — التاريخ');label.append(day);
  const clockLabel=document.createElement('label');clockLabel.textContent='الوقت';
  const clock=document.createElement('input');clock.type='time';clock.step=60;clock.required=required;clock.setAttribute('aria-label',caption+' — الوقت');clockLabel.append(clock);
  fields.append(label,clockLabel);box.append(fields);
  let error=input.nextElementSibling;
  if(!error?.classList.contains('schedule-error')){
   error=document.createElement('span');error.className='schedule-error';error.hidden=true;error.setAttribute('role','alert');
   error.id='schedule-error-'+input.name.replace(/[^a-zA-Z0-9_-]/g,'-')+'-'+editors.size;
  }
  const controls=[day,clock];
  function mark(message){
   error.textContent=message;error.hidden=!message;
   box.classList.toggle('schedule-invalid',!!message);box.closest('.schedule-field')?.classList.toggle('wizard-card-invalid',!!message);
   for(const control of controls){
    if(message)control.setAttribute('aria-invalid','true');else control.removeAttribute('aria-invalid');
    control.setAttribute('aria-describedby',error.id);
   }
  }
  mark(error.textContent.trim());box.append(error);
  if(!required){const clear=document.createElement('button');clear.type='button';clear.className='btn btn-outline btn-sm';clear.textContent='مسح الموعد';clear.addEventListener('click',()=>{day.value='';changed()});box.append(clear)}
  function fill(){
   const [d,t]=input.value.split('T');day.value=d||'';clock.value=t?.slice(0,5)||'';
  }
  function changed(){
   if(day.value&&!clock.value&&!required)clock.value='09:00';
   input.value=day.value&&clock.value?day.value+'T'+clock.value:'';
   input.dispatchEvent(new Event('change',{bubbles:true}));
  }
  input.insertAdjacentElement('afterend',box);input.type='hidden';input.required=false;
  [day,clock].forEach(control=>control.addEventListener('change',changed));
  editors.set(input,{fill,day,clock,mark,box});fill();
 }
 function validateDates(){
  const s=start.value,e=end.value;
  const mark=(input,message)=>{if(input)editors.get(input)?.mark(message)};
  const cancellation=form.elements.cancellation_ends_at;
  mark(start,s?'':'حدد تاريخ ووقت بداية الفعالية.');
  mark(end,!e?'حدد تاريخ ووقت نهاية الفعالية.':s&&e<=s?'يجب أن يكون تاريخ ووقت نهاية الفعالية بعد بدايتها.':'');
  mark(registration,!registration.value?'حدد آخر موعد للتسجيل.':s&&registration.value>s?'يجب أن يكون آخر موعد للتسجيل قبل بداية الفعالية أو مساوياً لها.':'');
  mark(cancellation,editors.get(cancellation)?.day.value&&!editors.get(cancellation)?.clock.value?'حدد وقت إلغاء الحجز.':s&&cancellation.value>s?'يجب أن يكون آخر موعد لإلغاء الحجز قبل بداية الفعالية أو مساوياً لها.':'');
  for(const row of holder.children){
   const a=row.querySelector('input[name$="[starts_at]"]'),b=row.querySelector('input[name$="[ends_at]"]');
   if(!a||!b)continue;
   mark(a,!a.value?'حدد تاريخ ووقت بداية الجلسة.':(s&&a.value<s)||(e&&a.value>=e)?'يجب أن تكون بداية الجلسة ضمن فترة الفعالية.':'');
   mark(b,!b.value?'حدد تاريخ ووقت نهاية الجلسة.':a.value&&b.value<=a.value?'يجب أن يكون انتهاء الجلسة بعد بدايتها.':e&&b.value>e?'يجب ألا يتجاوز انتهاء الجلسة نهاية الفعالية.':'');
  }
  refreshSummary();
 }
 function set(input,value){if(!input)return;input.value=value;editors.get(input)?.fill()}
 function syncSession(){
  if(!auto?.checked||holder.children.length!==1)return;
  const row=holder.firstElementChild;
  set(row.querySelector('input[name$="[starts_at]"]'),start.value);
  set(row.querySelector('input[name$="[ends_at]"]'),end.value);
 }
 function autoState(){
  if(!auto)return;
  const can=holder.children.length===1;autoBox.hidden=!can;auto.disabled=!can;
  if(!can)auto.checked=false;
  const enabled=can&&auto.checked;
  holder.hidden=enabled;
  for(const [input,editor] of editors){if(holder.contains(input)){editor.day.required=!enabled;editor.clock.required=!enabled;}}
  // Do not hide the add button: it is the shortcut to a multi-session schedule.
  if(enabled)syncSession();refreshSummary();
 }
 form.querySelectorAll('input[type="datetime-local"]').forEach(upgrade);
 if(auto&&isNew&&holder.children.length===1)auto.checked=true;
 auto?.addEventListener('change',autoState);autoState();
 let previousStart=start.value,autoEnd=isNew,autoRegistration=isNew;
 start.addEventListener('change',()=>{
  const old=parse(previousStart),oldEnd=parse(end.value);
  if(autoEnd&&start.value){const minutes=old&&oldEnd&&!isNaN(old)&&!isNaN(oldEnd)?Math.max(1,(oldEnd-old)/60000):120;set(end,shift(start.value,minutes))}
  if(autoRegistration&&start.value)set(registration,shift(start.value,-60));
  previousStart=start.value;syncSession();validateDates();
 });
 end.addEventListener('change',()=>{autoEnd=false;syncSession();validateDates()});
 registration.addEventListener('change',()=>{autoRegistration=false;validateDates()});
 form.addEventListener('change',event=>{if(editors.has(event.target))validateDates()});
 document.querySelectorAll('[data-date-quick]').forEach(button=>button.addEventListener('click',()=>{
  const value=button.closest('[data-schedule-quick]').dataset[button.dataset.dateQuick];
  set(start,value+'T'+(start.value.split('T')[1]||'09:00'));start.dispatchEvent(new Event('change',{bubbles:true}));
 }));
 document.querySelectorAll('[data-duration]').forEach(button=>button.addEventListener('click',()=>{
  if(!start.value)return;set(end,shift(start.value,Number(button.dataset.duration)));autoEnd=true;syncSession();validateDates();
 }));
 // The existing add/remove script remains responsible for the actual session rows.
 if(holder)new MutationObserver(records=>{
  if(!records.some(record=>record.target===holder))return;
  holder.querySelectorAll('input[type="datetime-local"]').forEach(input=>{
   if(!input.value)set(input,input.name.endsWith('[starts_at]')?start.value:end.value);
   upgrade(input);
  });
  for(const input of editors.keys())if(!input.isConnected)editors.delete(input);
  autoState();validateDates();
 }).observe(holder,{childList:true});

 function refreshSummary(){
  const values=['registration_ends_at','cancellation_ends_at','starts_at','ends_at'];
  const format=new Intl.DateTimeFormat('ar-IQ',{year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',hour12:true,calendar:'gregory',numberingSystem:'latn',timeZone:'UTC'});
  for(const key of values){
   const input=form.elements[key],d=parse(input.value),node=form.querySelector('[data-summary-value="'+key+'"]');
   if(node)node.textContent=d&&!isNaN(d)?format.format(d):'لم يتم تحديد موعد';
   form.querySelector('[data-summary-row="'+key+'"]')?.classList.toggle('invalid',!!editors.get(input)?.box.classList.contains('schedule-invalid'));
  }
  const minutes=(parse(end.value)-parse(start.value))/60000;
  const duration=start.value&&end.value&&minutes>0?[Math.floor(minutes/1440)?Math.floor(minutes/1440)+' يوم':'',Math.floor(minutes%1440/60)?Math.floor(minutes%1440/60)+' ساعة':'',minutes%60?minutes%60+' دقيقة':''].filter(Boolean).join(' و '):'—';
  form.querySelectorAll('[data-wizard-duration]').forEach(n=>n.textContent=duration);
  const place=form.querySelector('[data-wizard-location]'),capacity=form.querySelector('[data-wizard-capacity]');
  if(place)place.textContent=form.elements.location.value||'الموقع غير محدد';
  if(capacity)capacity.textContent=form.elements.capacity.value||'—';
  const invalid=values.some(key=>editors.get(form.elements[key])?.box.classList.contains('schedule-invalid'))||!start.value||!end.value||!registration.value||end.value<=start.value||registration.value>start.value||form.elements.cancellation_ends_at.value>start.value;
  const feedback=form.querySelector('.wizard-date-feedback');
  if(feedback){feedback.classList.toggle('invalid',invalid);feedback.querySelector('[data-wizard-feedback]').textContent=invalid?'راجع التواريخ المحددة':'جميع التواريخ صحيحة ومتناسقة';}
 }
 const panels=[...form.querySelectorAll('[data-wizard-panel]')].sort((a,b)=>Number(a.dataset.wizardPanel)-Number(b.dataset.wizardPanel));
 const steps=[...form.querySelectorAll('[data-wizard-step]')],prev=form.querySelector('[data-wizard-prev]'),next=form.querySelector('[data-wizard-next]'),save=form.querySelector('[data-wizard-save]');
 const labels=['المعلومات الأساسية','التواريخ والمواعيد','الجلسات','الجهة والمدرب','التسجيل والشهادة'];
 let current=0;
 const types=[...form.querySelectorAll('[data-wizard-kind]')];
 function syncType(){types.forEach(btn=>btn.setAttribute('aria-pressed',String(btn.dataset.wizardKind===form.elements.type.value)))}
 types.forEach(btn=>btn.addEventListener('click',()=>{form.elements.type.value=btn.dataset.wizardKind;form.elements.type.dispatchEvent(new Event('change',{bubbles:true}));}));
 form.elements.type.addEventListener('change',syncType);syncType();
 function show(index,scroll=true){
  current=index;panels.forEach((p,i)=>p.hidden=i!==index);
  steps.forEach((step,i)=>{step.classList.toggle('active',i===index);step.classList.toggle('visited',i<index);if(i===index)step.setAttribute('aria-current','step');else step.removeAttribute('aria-current');});
  form.querySelector('[data-wizard-cover]').hidden=index!==0;
  form.querySelector('[data-wizard-summary]').hidden=index===0;
  form.querySelector('[data-wizard-publish]').hidden=true;
  prev.hidden=index===0;next.hidden=index===4;save.hidden=index!==4;next.textContent='التالي: '+(labels[index+1]||'')+' ←';
  refreshSummary();if(scroll)form.querySelector('.wizard-steps').scrollIntoView({block:'start',behavior:'instant'});
 }
 function checkPanel(i,focus=true){
  const panel=panels[i];
  const invalid=[...panel.querySelectorAll('input,select,textarea')].find(el=>el.willValidate&&!el.validity.valid);
  const dateError=[...panel.querySelectorAll('.schedule-editor.schedule-invalid')].find(el=>!el.closest('#sessionFields[hidden]'));
  if(invalid||dateError){if(focus){show(i);const el=dateError?.querySelector('input')||invalid;el.focus();if(invalid&&!dateError)invalid.reportValidity();}return false;}return true;
 }
 function advance(index){
  if(index>current){syncSession();validateDates();for(let i=0;i<index;i++)if(!checkPanel(i))return;}
  show(index);
 }
 if(panels.length===5&&steps.length===5&&prev&&next&&save){
  form.classList.add('wizard-ready');form.noValidate=true;
  form.querySelectorAll('.wizard-steps,.wizard-controls,.wizard-kind-switch,.wizard-facts,.wizard-date-feedback').forEach(n=>n.hidden=false);
  steps.forEach((step,i)=>step.addEventListener('click',()=>advance(i)));prev.addEventListener('click',()=>show(Math.max(0,current-1)));next.addEventListener('click',()=>advance(Math.min(4,current+1)));
  form.addEventListener('input',refreshSummary);
  form.addEventListener('submit',event=>{
   syncSession();validateDates();
   for(let i=0;i<5;i++)if(!checkPanel(i)){event.preventDefault();return;}
   if(current!==4){event.preventDefault();advance(current+1);}
  });
  const errors=JSON.parse(form.dataset.errors||'[]');
  const map=key=>/^(starts_at|ends_at|registration_ends_at|cancellation_ends_at|location)$/.test(key)?1:key.startsWith('sessions')?2:/^(organization_|trainer_|remove_)/.test(key)?3:/^(capacity|certificate_threshold|status|organizers)/.test(key)?4:0;
  const initial=errors.length?map(errors[0]):0;
  show(initial,false);
  const first=panels[initial].querySelector('.schedule-editor.schedule-invalid');
  if(first){first.scrollIntoView({block:'center',behavior:'instant'});first.querySelector('input')?.focus({preventScroll:true});}
 }else{form.addEventListener('submit',()=>{syncSession();validateDates()});}


})();
