(function(){
  document.querySelectorAll('[data-theme-toggle]').forEach(button=>button.addEventListener('click',()=>{
    const next=document.documentElement.dataset.theme==='dark'?'light':'dark';
    document.documentElement.dataset.theme=next;try{localStorage.setItem('evently-theme',next)}catch(e){}
  }));
  document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',e=>{
    if(!confirm(form.getAttribute('data-confirm')))e.preventDefault();
  }));
  const cover=document.getElementById('coverInput');
  if(cover)cover.addEventListener('change',()=>{
    const file=cover.files?.[0];if(!file)return;
    if(file.size>5*1024*1024){alert('حجم الصورة لا يمكن أن يتجاوز 5 ميغابايت.');cover.value='';return;}
    if(!['image/jpeg','image/png','image/webp'].includes(file.type)){alert('صيغة الصورة غير مدعومة.');cover.value='';return;}
    const img=document.getElementById('coverPreview');
    if(img.dataset.objectUrl)URL.revokeObjectURL(img.dataset.objectUrl);
    img.dataset.objectUrl=URL.createObjectURL(file);img.src=img.dataset.objectUrl;
  });
  document.getElementById('sessionFields')?.addEventListener('click',event=>{
    const button=event.target.closest('.remove-session');if(!button)return;
    const holder=document.getElementById('sessionFields');
    if(holder.children.length<=1){alert('يجب إبقاء جلسة واحدة على الأقل.');return;}
    button.closest('.session-form-row').remove();
  });
  const add=document.getElementById('addSession');
  if(add)add.addEventListener('click',()=>{
    const holder=document.getElementById('sessionFields');const used=[...holder.querySelectorAll('input[name^="sessions["]')].map(input=>Number(input.name.match(/^sessions\[(\d+)\]/)?.[1]??-1));const index=Math.max(Number(holder.dataset.nextIndex??0),...used.map(i=>i+1));holder.dataset.nextIndex=String(index+1);
    const div=document.createElement('div');div.className='session-form-row';
    const label=document.createElement('span');label.className='session-label';label.textContent='جلسة '+(index+1);div.appendChild(label);
    [['title','text','عنوان الجلسة'],['starts_at','datetime-local',''],['ends_at','datetime-local','']].forEach(([name,type,placeholder])=>{
      const input=document.createElement('input');input.required=true;input.type=type;input.placeholder=placeholder;
      input.name=`sessions[${index}][${name}]`;div.appendChild(input);
    });const remove=document.createElement('button');remove.type='button';remove.className='icon-button sm red remove-session';remove.title='حذف الجلسة';remove.textContent='×';div.appendChild(remove);holder.appendChild(div);
  });
})();

(() => {
  const header = document.querySelector('.campus-nav');
  if (!header) return;

  const menu = header.querySelector('.mobile-menu');
  const nav = header.querySelector('#siteNav');
  const space = header.querySelector('.campus-space');
  const compact = matchMedia('(max-width: 1050px)');
  function toggle(open) {
    menu.setAttribute('aria-expanded', String(open));
    nav.classList.toggle('open', open);
    if (!open && space) space.open = false;
  }
  menu.addEventListener('click', event => {
    const opening = !nav.classList.contains('open');
    toggle(opening);
    if (opening && event.detail === 0) nav.querySelector('a')?.focus();
  });
  document.addEventListener('click', event => {
    if (menu.contains(event.target)) return;
    if (!header.contains(event.target) || event.target.closest('a')) toggle(false);
    else if (space && !space.contains(event.target)) space.open = false;
  });
  document.addEventListener('focusin', event => {
    if (!header.contains(event.target)) toggle(false);
    if (space?.open && !space.contains(event.target)) space.open = false;
  });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    if (space?.open) {
      space.open = false;
      space.querySelector('summary').focus();
    } else if (nav.classList.contains('open')) {
      toggle(false);
      menu.focus();
    }
  });
  compact.addEventListener('change', () => toggle(false));
})();
