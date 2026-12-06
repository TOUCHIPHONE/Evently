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
  const label=document.createElement('label');label.textContent=caption+' — اليوم';
  const day=document.createElement('input');day.type='date';day.required=required;day.setAttribute('aria-label',caption+' — التاريخ');label.append(day);
  const time=document.createElement('div');time.className='schedule-time';
  const [hLabel,hour]=select(Array.from({length:12},(_,i)=>[String(i+1),pad(i+1)]),'الساعة');
  const [mLabel,minute]=select(Array.from({length:60},(_,i)=>[pad(i),pad(i)]),'الدقيقة');
  const [pLabel,period]=select([['AM','صباحاً'],['PM','مساءً']],'الفترة');
  time.append(hLabel,mLabel,pLabel);
  const summary=document.createElement('div');summary.className='schedule-summary';summary.setAttribute('aria-live','polite');
  box.append(label,time,summary);
  let error=input.nextElementSibling;
  if(!error?.classList.contains('schedule-error')){
   error=document.createElement('span');error.className='schedule-error';error.hidden=true;error.setAttribute('role','alert');
   error.id='schedule-error-'+input.name.replace(/[^a-zA-Z0-9_-]/g,'-')+'-'+editors.size;
  }
  const controls=[day,hour,minute,period];
  function mark(message){
   error.textContent=message;error.hidden=!message;
   box.classList.toggle('schedule-invalid',!!message);
   for(const control of controls){
    if(message)control.setAttribute('aria-invalid','true');else control.removeAttribute('aria-invalid');
    control.setAttribute('aria-describedby',error.id);
   }
  }
  mark(error.textContent.trim());box.append(error);
  if(!required){const clear=document.createElement('button');clear.type='button';clear.className='btn btn-outline btn-sm';clear.textContent='مسح الموعد';clear.addEventListener('click',()=>{day.value='';changed()});box.append(clear)}
  function render(){
   const date=parse(input.value);
   summary.textContent=date&&!isNaN(date)?formatDate.format(date)+' • '+hour.value+':'+minute.value+' '+(period.value==='AM'?'صباحاً':'مساءً'):'لم يتم تحديد موعد';
  }
  function fill(){
   const [d,t]=input.value.split('T');day.value=d||'';
   const [h,m]=(t||'09:00').split(':');hour.value=String(Number(h)%12||12);minute.value=m||'00';period.value=Number(h)>=12?'PM':'AM';render();
  }
  function changed(){
   input.value=day.value?day.value+'T'+pad(Number(hour.value)%12+(period.value==='PM'?12:0))+':'+minute.value:'';
   render();input.dispatchEvent(new Event('change',{bubbles:true}));
  }
  input.insertAdjacentElement('afterend',box);input.type='hidden';input.required=false;
  [day,hour,minute,period].forEach(control=>control.addEventListener('change',changed));
  editors.set(input,{fill,day,mark,box});fill();
 }
 function validateDates(){
  const s=start.value,e=end.value;
  const mark=(input,message)=>{if(input)editors.get(input)?.mark(message)};
  const cancellation=form.elements.cancellation_ends_at;
  mark(start,s?'':'حدد تاريخ ووقت بداية الفعالية.');
  mark(end,!e?'حدد تاريخ ووقت نهاية الفعالية.':s&&e<=s?'يجب أن يكون تاريخ ووقت نهاية الفعالية بعد بدايتها.':'');
  mark(registration,!registration.value?'حدد آخر موعد للتسجيل.':s&&registration.value>s?'يجب أن يكون آخر موعد للتسجيل قبل بداية الفعالية أو مساوياً لها.':'');
  mark(cancellation,s&&cancellation.value>s?'يجب أن يكون آخر موعد لإلغاء الحجز قبل بداية الفعالية أو مساوياً لها.':'');
  for(const row of holder.children){
   const a=row.querySelector('input[name$="[starts_at]"]'),b=row.querySelector('input[name$="[ends_at]"]');
   if(!a||!b)continue;
   mark(a,!a.value?'حدد تاريخ ووقت بداية الجلسة.':(s&&a.value<s)||(e&&a.value>=e)?'يجب أن تكون بداية الجلسة ضمن فترة الفعالية.':'');
   mark(b,!b.value?'حدد تاريخ ووقت نهاية الجلسة.':a.value&&b.value<=a.value?'يجب أن يكون انتهاء الجلسة بعد بدايتها.':e&&b.value>e?'يجب ألا يتجاوز انتهاء الجلسة نهاية الفعالية.':'');
  }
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
  for(const [input,editor] of editors){if(holder.contains(input))editor.day.required=!enabled;}
  // Do not hide the add button: it is the shortcut to a multi-session schedule.
  if(enabled)syncSession();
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
  set(start,value+'T'+(start.value.split('T')[1]||'09:00'));start.dispatchEvent(new Event('change'));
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
  autoState();
 }).observe(holder,{childList:true});
 form.addEventListener('submit',()=>{syncSession();validateDates()});
 const first=[...editors.values()].find(editor=>editor.box.classList.contains('schedule-invalid'));
 if(first){first.box.scrollIntoView({block:'center',behavior:'instant'});first.day.focus({preventScroll:true});}

})();
