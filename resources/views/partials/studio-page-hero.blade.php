<section class="studio-page-hero {{ in_array($art,['events','users','categories'],true)?'studio-hero-with-action':'' }}">
<div class="studio-page-copy"><span class="section-kicker">إدارة / {{ ['events'=>'الفعاليات','users'=>'المستخدمون','categories'=>'التصنيفات','reports'=>'التقارير','settings'=>'الإعدادات','notifications'=>'التواصل','certificates'=>'الشهادات','checkin'=>'الحضور'][$art] ?? 'المنصة' }}</span><h1>{{ $heading }}.</h1><p>{{ $description }}</p></div>
<img src="{{ asset('images/studio-'.$art.'.svg') }}" alt="" width="580" height="250">
@if($art==='events')
<a class="btn btn-primary studio-hero-action" href="{{ route('admin.events.create') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#plus"/></svg> إضافة فعالية جديدة</a>
@elseif($art==='users')
<button type="button" class="btn btn-primary studio-hero-action" data-studio-open="new-user"><svg class="i"><use href="{{ asset('icons.svg') }}#plus"/></svg> إضافة مستخدم جديد</button>
@elseif($art==='categories')
<button type="button" class="btn btn-primary studio-hero-action" data-studio-open="new-category"><svg class="i"><use href="{{ asset('icons.svg') }}#plus"/></svg> إضافة تصنيف</button>
@endif
</section>