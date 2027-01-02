// Static, in-memory walkthrough. All records here are fictitious.
(() => {
  const $ = s => document.querySelector(s);
  const form = $('.ev-filters'), items = $('.ev-items'), agenda = $('#agenda');
  const dialog = $('#demo'), body = $('#demo-body'), title = $('#demo-title');
  const types = {course:'دورة', workshop:'ورشة', event:'فعالية'};
  const categories = ['', 'التقنية', 'التصميم', 'الأعمال'];
  const labels = {upcoming:'قريبًا', active:'نشط', completed:'مكتملة', draft:'مسودة'};
  const events = [
    ['أساسيات تطوير الويب','course',1,'2027-01-04','10:00','مختبر الحاسوب',42,50,'upcoming'],
    ['تصميم واجهات المستخدم','workshop',2,'2027-01-02','09:30','قاعة الإبداع',28,30,'active'],
    ['ملتقى الابتكار الجامعي','event',3,'2027-01-07','11:00','القاعة الكبرى',86,120,'upcoming'],
    ['مقدمة في الذكاء الاصطناعي','course',1,'2027-01-10','14:00','قاعة المعرفة',56,80,'upcoming'],
    ['مهارات العرض والإلقاء','workshop',3,'2027-01-14','13:00','قاعة الريادة',22,40,'upcoming'],
    ['أساسيات التصوير الرقمي','workshop',2,'2027-01-20','12:00','المختبر البصري',0,30,'draft'],
    ['البرمجة بلغة بايثون','course',1,'2026-12-22','16:00','مختبر الحاسوب',50,50,'completed']
  ].map(([name,type,category,date,time,location,taken,capacity,state],id) =>
    ({name,type,category,date,time,location,taken,capacity,state,id}));
  let all = false, checked = false;
  const icon = name => '<svg class="i" aria-hidden="true"><use href="icons.svg#'+name+'"/></svg>';
  const safe = value => {
    const node = document.createElement('span');
    node.textContent = value;
    return node.innerHTML;
  };
  function render() {
    const f = Object.fromEntries(new FormData(form));
    const records = events.filter(e =>
      (f.type === 'all' || f.type === e.type) && (!f.category_id || +f.category_id === e.category) &&
      (!f.status || f.status === (['active','upcoming'].includes(e.state) ? 'published' : e.state)) &&
      (!f.from || f.from <= e.date) && (!f.to || f.to >= e.date) &&
      (e.name + ' ' + e.location).toLowerCase().includes(f.q.trim().toLowerCase()));
    $('.ev-activities .ev-empty').hidden = records.length !== 0;
    $('[href="#all"]').textContent = all ? 'أحدث خمسة' : 'عرض الكل';
    items.innerHTML = records.slice(0,all ? records.length : 5).map(e => `
      <article class="ev-item">
        <a class="ev-item-name" href="#participants-${e.id}">
          <img src="images/${e.type}.webp" width="58" height="46" alt="">
          <div><h3>${safe(e.name)}</h3><small>${types[e.type]} · ${categories[e.category]} · <bdi>${e.date.replaceAll('-','/')} ${e.time}</bdi></small></div>
        </a>
        <div class="ev-fill"><bdi dir="ltr">${e.taken} / ${e.capacity}</bdi><progress value="${e.taken}" max="${e.capacity}" aria-label="نسبة التسجيل"></progress></div>
        <span class="approved-status ${e.state}">${icon(e.state === 'upcoming' ? 'clock':'check')}${labels[e.state]}</span>
        <details class="ev-actions" data-disclosure>
          <summary class="ev-icon" aria-label="إجراءات النشاط">${icon('more')}</summary>
          <div class="ev-popup"><a href="#participants-${e.id}">${icon('users')}المشاركون</a>
            <a href="#event-${e.id}">${icon('eye')}عرض الفعالية</a><a href="#edit-${e.id}">${icon('edit')}تعديل الفعالية</a>
          </div>
        </details>
      </article>`).join('');
    agenda.innerHTML = records.filter(e => e.state === 'upcoming').slice(0,4).map(e => `
      <a class="ev-next-row" href="#event-${e.id}"><time datetime="${e.date}"><b>${e.date.slice(-2)}</b>يناير</time>
        <div><strong>${safe(e.name)}</strong><small><bdi>${e.time}</bdi> · ${e.location}</small></div></a>`).join('') ||
      '<p class="ev-empty">لا توجد فعاليات قادمة تطابق البحث.</p>';
  }

  function show(heading, text, action, callback) {
    title.textContent = heading;
    body.innerHTML = text;
    const close = $('.demo-close');
    close.classList.toggle('demo-back', !!action);
    close.textContent = action ? 'إلغاء' : 'إغلاق';
    if (action) {
      const button = document.createElement('button');
      button.textContent = action;
      button.type = 'button';
      button.addEventListener('click', callback);
      close.before(button);
      dialog.addEventListener('close', () => button.remove(), {once:true});
    }
    dialog.showModal();
  }

  function editor(type, existing) {
    show(existing ? 'تعديل النشاط' : 'إضافة '+types[type],
      '<label>عنوان النشاط<input id="demo-name" maxlength="100" required></label><label>التصنيف<select id="demo-category"><option value="1">التقنية</option><option value="2">التصميم</option><option value="3">الأعمال</option></select></label>',
      existing ? 'حفظ التعديل' : 'إضافة مسودة', () => {
        const input = $('#demo-name');
        input.value = input.value.trim();
        if (!input.reportValidity()) return;
        const changes = {name:input.value, category:Number($('#demo-category').value)};
        if (existing) Object.assign(existing, changes);
        else events.unshift({...changes,type,id:events.length,date:'2027-01-23',time:'10:00',location:'قاعة المعرفة',taken:0,capacity:30,state:'draft'});
        dialog.close();
        form.reset();
        render();
        $('#activities').scrollIntoView();
      });
    $('#demo-name').value = existing?.name || '';
    $('#demo-category').value = existing?.category || 1;
  }

  const pages = {
    'admin.categories.index':'التقنية • التصميم • الأعمال',
    'admin.users.index':'١٬٨٤٢ مستخدمًا، منهم ١٥٦ مستخدمًا جديدًا هذا الشهر.',
    'admin.reports.index':'من أصل ١٬٢٢٠ تسجيلًا مؤكدًا في أنشطة منتهية، حضر ١٬٠٢٤ مشاركًا وغاب ١٩٦. بلغت نسبة الحضور ٨٤٪.',
    'admin.academic.index':'كلية الحاسوب • قسم علوم الحاسوب • المرحلة الثالثة',
    'admin.learning.index':'مواد دورة أساسيات تطوير الويب • دليل المتدرب وتمارين الأسبوع الأول.',
    'admin.quizzes.index':'اختبار البرمجة بلغة بايثون • ١٠ أسئلة • مدة الاختبار ٢٠ دقيقة.',
    'admin.pro.studio':'شهادة مشاركة في دورة البرمجة بلغة بايثون • ٢٢ ديسمبر ٢٠٢٦.',
    'certificates.ocr':'تتيح هذه الصفحة في لوحة الإدارة قراءة بيانات الشهادات المرفوعة ومراجعتها.',
    'admin.ai.index':'مقترح لورشة التصميم • ابدأ بتحديد احتياجات المستخدم، ثم صمّم نموذجًا أوليًا واختبره مع المشاركين.',
    'admin.payments.index':'أساسيات تطوير الويب • مجاني. تصميم واجهات المستخدم • ١٥٬٠٠٠ د.ع.',
    'admin.support.index':'طلب مفتوح • كيف أحصل على شهادة المشاركة بعد إكمال الدورة؟',
    'admin.notifications.index':'تذكير للمسجلين في أساسيات تطوير الويب • تبدأ الدورة يوم ٤ يناير في العاشرة صباحًا.',
    'admin.settings.index':'اسم المنصة Evently • اللغة العربية • توقيت بغداد',
    'notifications.index':'تسجيل جديد في دورة الويب • طلب دعم جديد • صدرت شهادات دورة بايثون.',
    'profile':'سارة أحمد • مدير المنصة',
    'calendar':'٤ يناير • أساسيات تطوير الويب<br>٧ يناير • ملتقى الابتكار الجامعي<br>١٠ يناير • مقدمة في الذكاء الاصطناعي<br>١٤ يناير • مهارات العرض والإلقاء'
  };

  form.addEventListener('submit', e => { e.preventDefault(); render(); });
  form.elements.q.addEventListener('input', render);
  $('[data-leave]').addEventListener('click', () => $('.ev-side-footer a').click());
  document.addEventListener('click', e => {
    const link = e.target.closest('a[href^="#"]');
    if (!link) return;
    e.preventDefault();
    const key = link.hash.substring(1);
    const [op, id] = key.split('-');
    const event = events.find(item => item.id === +id);
    link.closest('details')?.removeAttribute('open');
    if (key === 'admin.dashboard') window.scrollTo(0,0);
    else if (['courses','workshops','activities','reset'].includes(key)) {
      form.reset();
      form.querySelector('details').open = false;
      form.elements.type.value = key === 'courses' ? 'course' : key === 'workshops' ? 'workshop' : 'all';
      render();
      $('#activities').scrollIntoView();
    } else if (key === 'list' || key === 'grid') {
      items.className = 'ev-items ev-'+key;
      $('.ev-switch [aria-current]').removeAttribute('aria-current');
      link.setAttribute('aria-current','true');
    } else if (key === 'all') {
      all = !all;
      render();
    } else if (key === 'checkin.form') {
      const msg = '<p>تصميم واجهات المستخدم • الجلسة الأولى</p><p>علي حسن • '+(checked ? 'تم تسجيل الحضور' : 'بانتظار تسجيل الحضور')+'</p>';
      show('تسجيل الحضور', msg, checked ? null : 'تأكيد الحضور', () => { checked = true; dialog.close(); });
    } else if (op === 'create') editor(id);
    else if (op === 'edit') editor(event.type, event);
    else if (event) {
      show(event.name, '<p>'+event.location+' • '+event.date+' • '+event.time+'</p><p>'+event.taken+' تسجيلًا مؤكدًا من أصل '+event.capacity+' مقعدًا.</p>');
    } else if (pages[key]) {
      show(link.getAttribute('aria-label') || link.querySelector('h2')?.textContent || link.textContent.trim(), '<p>'+pages[key]+'</p>');
    }
  });
  render();
})();
