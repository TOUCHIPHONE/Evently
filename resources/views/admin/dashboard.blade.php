@extends('layouts.app')
@section('title', __('لوحة إدارة Evently'))
@section('content')
<div class="ev-board">
    <section class="ev-welcome">
        <picture>
            <source srcset="{{ asset('images/admin-campus.webp') }}" type="image/webp">
            <img src="{{ asset('images/studio-hero.svg') }}" width="1440" height="480" alt="" fetchpriority="high">
        </picture>
        <div class="ev-welcome-copy">
            <h1>{{ __('مرحبًا،') }} <bdi>{{ auth()->user()->name }}</bdi></h1>
            <p><svg class="i"><use href="{{ asset('icons.svg') }}#calendar"/></svg>{{ $today }}</p>
            <div class="ev-shortcuts">
                <details class="ev-create" data-disclosure>
                    <summary class="ev-button">
                        <svg class="i"><use href="{{ asset('icons.svg') }}#plus"/></svg>{{ __('إنشاء نشاط') }}
                        <svg class="i"><use href="{{ asset('icons.svg') }}?v=2#down"/></svg>
                    </summary>
                    <div class="ev-popup">
                        @foreach(['event'=>['calendar','إضافة فعالية'],'course'=>['cap','إضافة دورة'],'workshop'=>['tool','إضافة ورشة']] as $type=>[$icon,$label])
                            <a href="{{ route('admin.events.create',['type'=>$type]) }}">
                                <svg class="i"><use href="{{ asset('icons.svg') }}#{{ $icon }}"/></svg>{{ __($label) }}
                            </a>
                        @endforeach
                    </div>
                </details>
                <a class="ev-button ev-outline" href="{{ route('checkin.form') }}">
                    <svg class="i"><use href="{{ asset('icons.svg') }}#scan"/></svg>{{ __('تسجيل الحضور') }}
                </a>
            </div>
        </div>
    </section>

    <section class="ev-kpis" aria-label="{{ __('إحصاءات المنصة') }}">
        @foreach($cards as $card)
            <a class="ev-tile ev-kpi" data-tone="{{ $card['tone'] }}" href="{{ $card['href'] }}" title="{{ $card['comparison'] }}">
                <div>
                    <span class="ev-symbol"><svg class="i"><use href="{{ asset('icons.svg') }}#{{ $card['icon'] }}"/></svg></span>
                    <h2>{{ $card['title'] }}</h2>
                </div>
                <strong dir="ltr">{{ number_format($card['value']) }}</strong>
                <small><bdi dir="ltr">+{{ number_format($card['new']) }}</bdi>{{ __('هذا الشهر') }}</small>
                <svg class="ev-spark" viewBox="0 0 100 38" data-points="{{ implode(',', $card['points']) }}"
                     role="img" aria-label="{{ $card['comparison'] }} · {{ __('الإضافات الشهرية خلال سنة') }} ({{ implode('، ', $card['points']) }})"></svg>
            </a>
        @endforeach
    </section>

    <div class="ev-columns">
        <section class="ev-tile ev-trends" data-trends>
            <div class="ev-heading">
                <h2>{{ __('التسجيل والحضور') }}</h2>
                <select data-period aria-label="{{ __('الفترة الزمنية') }}" hidden>
                    <option value="3">{{ __('آخر 3 أشهر') }}</option>
                    <option value="6" selected>{{ __('آخر 6 أشهر') }}</option>
                    <option value="12">{{ __('آخر 12 شهرًا') }}</option>
                </select>
            </div>
            <div class="ev-legend">
                <span><i></i>{{ __('التسجيلات المؤكدة') }}</span>
                <span><i></i>{{ __('حضور الجلسات') }}</span>
                <button type="button" data-data-toggle hidden aria-controls="activity-data" aria-expanded="false"
                        data-chart-label="{{ __('عرض الرسم') }}">{{ __('عرض الأرقام') }}</button>
            </div>
            <div class="ev-plot" hidden></div>
            <div id="activity-data">
                <table>
                    <thead><tr><th>{{ __('الشهر') }}</th><th>{{ __('التسجيلات المؤكدة') }}</th><th>{{ __('حضور الجلسات') }}</th></tr></thead>
                    <tbody>
                        @foreach($series as $row)
                            <tr data-month="{{ $row['key'] }}" data-label="{{ $row['label'] }}">
                                <th scope="row">{{ $row['month'] }}</th>
                                <td>{{ $row['registrations'] }}</td>
                                <td>{{ $row['checkins'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="ev-tile ev-summary">
            <div class="ev-heading">
                <h2>{{ __('نسبة الحضور') }}</h2>
                <a href="{{ route('admin.reports.index') }}">{{ __('التقارير') }}</a>
            </div>
            <div class="ev-summary-body">
                <div class="ev-donut">
                    <svg viewBox="0 0 120 120" aria-hidden="true">
                        <circle cx="60" cy="60" r="51" class="{{ $attendance['registered'] ? 'ev-absent' : '' }}"/>
                        <circle cx="60" cy="60" r="51" pathLength="100" stroke-dasharray="{{ $attendance['rate'] ?? 0 }} 100"
                                transform="rotate(-90 60 60)" class="ev-present"/>
                    </svg>
                    <div>
                        <strong dir="ltr">{{ $attendance['rate'] === null ? '—' : $attendance['rate'].'%' }}</strong>
                        <small>{{ __('حضور') }}</small>
                    </div>
                </div>
                <dl>
                    @foreach(['present'=>'حضر','absent'=>'غاب','registered'=>'المسجلون'] as $key=>$label)
                        <div><dt>{{ __($label) }}</dt><dd>{{ number_format($attendance[$key]) }}</dd></div>
                    @endforeach
                </dl>
            </div>
            <p>{{ $attendance['registered'] ? __('يُحتسب الحضور عند حضور جلسة واحدة على الأقل في نشاط منتهٍ.') : __('لا توجد تسجيلات مؤكدة لأنشطة منتهية بعد.') }}</p>
        </section>
    </div>

    <div class="ev-columns ev-lower" id="activities">
        @include('admin.dashboard-activities')
        <section class="ev-tile ev-next">
            <div class="ev-heading">
                <h2>{{ __('الفعاليات القادمة') }}</h2>
                <a href="{{ route('calendar') }}"><svg class="i"><use href="{{ asset('icons.svg') }}#calendar"/></svg>{{ __('التقويم') }}</a>
            </div>
            @forelse($upcoming as $event)
                <a class="ev-next-row" href="{{ route('admin.events.edit',$event) }}">
                    <time datetime="{{ $event->starts_at->toIso8601String() }}">
                        <b>{{ $event->starts_at->format('d') }}</b>{{ $event->starts_at->locale(app()->getLocale())->translatedFormat('M') }}
                    </time>
                    <div>
                        <strong>{{ $event->title }}</strong>
                        <small><bdi>{{ $event->starts_at->format('H:i') }}</bdi> · {{ $event->location }}</small>
                    </div>
                </a>
            @empty
                <p class="ev-empty">{{ __('لا توجد فعاليات قادمة تطابق البحث.') }}</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
