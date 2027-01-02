@php
    $advanced = request()->anyFilled(['category_id','status','from','to','organizer_id']);
    $params = request()->only(['q','category_id','status','type','from','to','per_page','organizer_id']);
@endphp
<section class="ev-tile ev-activities">
    <div class="ev-heading">
        <h2>{{ __('أحدث الأنشطة') }}</h2>
        <a href="{{ route('admin.events.index', $params) }}">{{ __('عرض الكل') }}</a>
    </div>
    <form action="{{ route('admin.dashboard') }}#activities" class="ev-filters" method="get">
        <input type="hidden" name="view" value="{{ $view }}">
        <input type="hidden" name="per_page" value="{{ $events->perPage() }}">
        @if(request()->filled('organizer_id'))
            <input type="hidden" name="organizer_id" value="{{ request('organizer_id') }}">
        @endif
        <div class="ev-query">
            <input type="search" name="q" maxlength="120" value="{{ request('q') }}"
                   placeholder="{{ __('ابحث بالعنوان أو المكان') }}" aria-label="{{ __('البحث في الأنشطة') }}">
            <button type="submit" class="ev-icon" aria-label="{{ __('بحث') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#search"/></svg></button>
        </div>
        <select name="type" aria-label="{{ __('النوع') }}">
            @foreach(['all'=>'كل الأنواع','course'=>'الدورات','workshop'=>'الورش','event'=>'الفعاليات'] as $key=>$option)
                <option value="{{ $key }}" @selected(request('type','all')===$key)>{{ __($option) }}</option>
            @endforeach
        </select>
        <details class="ev-more" @if($advanced) open @endif>
            <summary class="ev-icon" aria-label="{{ __('خيارات التصفية') }}" title="{{ __('خيارات التصفية') }}">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                    <path d="M3 7h5m4 0h9M3 17h9m4 0h5"/><circle cx="10" cy="7" r="2.3"/><circle cx="14" cy="17" r="2.3"/>
                </svg>
            </summary>
            <div class="ev-fields">
                <label>{{ __('التصنيف') }}
                    <select name="category_id">
                        <option value="">{{ __('كل التصنيفات') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((string)request('category_id')===(string)$category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ __('الحالة') }}
                    <select name="status">
                        <option value="">{{ __('كل الحالات') }}</option>
                        @foreach(['published'=>'منشورة','draft'=>'مسودة','cancelled'=>'ملغاة','completed'=>'مكتملة'] as $key=>$label)
                            <option value="{{ $key }}" @selected(request('status')===$key)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ __('من تاريخ') }}<input type="date" name="from" value="{{ request('from') }}"></label>
                <label>{{ __('إلى تاريخ') }}<input type="date" name="to" value="{{ request('to') }}"></label>
                <button class="ev-button">{{ __('تطبيق') }}</button>
                <a class="ev-button ev-outline" href="{{ route('admin.dashboard', ['view'=>$view]) }}#activities">{{ __('مسح الفلاتر') }}</a>
            </div>
        </details>
        <nav class="ev-switch" aria-label="{{ __('طريقة العرض') }}">
            @foreach(['list'=>'عرض القائمة','grid'=>'عرض البطاقات'] as $mode=>$title)
                <a class="ev-icon" href="{{ route('admin.dashboard', $params+['view'=>$mode]) }}#activities"
                   aria-label="{{ __($title) }}" title="{{ __($title) }}" @if($view===$mode) aria-current="true" @endif>
                    <svg class="i"><use href="{{ asset('icons.svg') }}#{{ $mode }}"/></svg>
                </a>
            @endforeach
        </nav>
    </form>
    <div class="ev-items ev-{{ $view }}">
        @forelse($events as $event)
            @php
                $cover = $event->publicImage($event->cover_image) ?? asset('images/'.$event->type.'.webp');
                $percent = $event->capacity ? min(100, round(100*$event->confirmed_count/$event->capacity)) : 0;
                $kind = ['event'=>'فعالية','course'=>'دورة','workshop'=>'ورشة'][$event->type];
            @endphp
            <article class="ev-item">
                <a class="ev-item-name" href="{{ route('admin.events.participants',$event) }}">
                    <img src="{{ $cover }}" width="58" height="46" alt="" loading="lazy">
                    <div>
                        <h3>{{ $event->title }}</h3>
                        <small>{{ __($kind) }} · {{ $event->category?->name }} · <bdi>{{ $event->starts_at->format('Y/m/d H:i') }}</bdi></small>
                    </div>
                </a>
                <div class="ev-fill" title="{{ __('التسجيلات المؤكدة') }}">
                    <bdi dir="ltr">{{ $event->confirmed_count }} / {{ $event->capacity }}</bdi>
                    <progress value="{{ $percent }}" max="100" aria-label="{{ __('نسبة التسجيل') }}">{{ $percent }}%</progress>
                </div>
                @include('partials.approved-event-status')
                <details class="ev-actions" data-disclosure>
                    <summary class="ev-icon" aria-label="{{ __('إجراءات النشاط') }} · {{ $event->title }}">
                        <svg class="i"><use href="{{ asset('icons.svg') }}#more"/></svg>
                    </summary>
                    <div class="ev-popup">
                        <a href="{{ route('admin.events.participants',$event) }}"><svg class="i"><use href="{{ asset('icons.svg') }}#users"/></svg>{{ __('المشاركون') }}</a>
                        @if($event->status==='published')
                            <a href="{{ route('events.show',$event->slug) }}"><svg class="i"><use href="{{ asset('icons.svg') }}#eye"/></svg>{{ __('عرض الفعالية') }}</a>
                        @endif
                        <a href="{{ route('admin.events.edit',$event) }}"><svg class="i"><use href="{{ asset('icons.svg') }}#edit"/></svg>{{ __('تعديل الفعالية') }}</a>
                        @if(!$event->registrations_count)
                            <form action="{{ route('admin.events.destroy',$event) }}" method="post" data-confirm="{{ __('هل تريد حذف الفعالية نهائيًا؟') }}">
                                @csrf @method('DELETE')
                                <button type="submit"><svg class="i"><use href="{{ asset('icons.svg') }}#trash"/></svg>{{ __('حذف') }}</button>
                            </form>
                        @endif
                    </div>
                </details>
            </article>
        @empty
            <div class="ev-empty">
                <p>{{ __('لا توجد أنشطة مطابقة.') }}</p>
                <a href="{{ route('admin.dashboard') }}#activities">{{ __('مسح الفلاتر') }}</a>
            </div>
        @endforelse
    </div>
    <div class="ev-pagination">
        <form action="{{ route('admin.dashboard') }}#activities" method="get">
            @foreach($params+['view'=>$view] as $name=>$value)
                @if($name!=='per_page' && is_scalar($value))
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endif
            @endforeach
            <select name="per_page" aria-label="{{ __('عدد العناصر في الصفحة') }}">
                @foreach([5,10,15,20,50] as $size)
                    <option value="{{ $size }}" @selected($events->perPage()===$size)>{{ $size }}</option>
                @endforeach
            </select>
            <button class="ev-button ev-outline">{{ __('عرض') }}</button>
        </form>
        @include('partials.pagination', ['paginator'=>$events])
    </div>
</section>
