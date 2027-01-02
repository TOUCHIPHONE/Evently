@php
 $orgLogo=$event->publicImage($event->organization_logo);
 $trainerPhoto=$event->publicImage($event->trainer_photo);
 $orgName=$event->organization_name ?: ($event->organizers->pluck('name')->filter()->join('، ') ?: 'إدارة منصة '.($siteSettings['site_name']??'Evently'));
 $orgRoute=$event->organization_name?route('events.index',['organization'=>$event->organization_name]):route('events.index',['type'=>$kind]);
@endphp
<section class="pd-panel pd-organizer pd-people-card">
 <h2>@include('partials.detail-icon',['icon'=>'institution']) الجهة المنظمة</h2>
 <div class="pd-people-row pd-org-row"><div class="pd-person-copy"><strong>{{ $orgName }}</strong>@if($event->organization_department)<small>{{ $event->organization_department }}</small>@endif</div><span class="pd-people-avatar pd-org-logo">@if($orgLogo)<img src="{{ $orgLogo }}" alt="{{ __('شعار الجهة المنظمة') }}" width="76" height="64">@else @include('partials.detail-icon',['icon'=>'cap']) @endif</span></div>
 <div class="pd-org-actions"><a href="{{ $orgRoute }}" class="btn btn-outline pd-secondary">@include('partials.detail-icon',['icon'=>'users']) {{ $event->organization_name?__('عرض جميع فعاليات الجهة'):__('استكشف الفعاليات') }}</a>
 @if($event->organization_email)<a href="mailto:{{ rawurlencode($event->organization_email) }}" class="btn btn-outline pd-secondary">@include('partials.detail-icon',['icon'=>'mail']) مراسلة الجهة</a>@endif</div>
</section>
@if($event->trainer_name)
<section class="pd-panel pd-trainer pd-people-card"><h2>@include('partials.detail-icon',['icon'=>'user']) {{ __(['course'=>'مدرب الدورة','workshop'=>'مدرب الورشة','event'=>'محاضر الفعالية'][$kind]) }}</h2>
<div class="pd-people-row pd-trainer-row"><span class="pd-people-avatar pd-trainer-photo">@if($trainerPhoto)<img src="{{ $trainerPhoto }}" alt="صورة {{ $event->trainer_name }}" width="82" height="76">@else @include('partials.detail-icon',['icon'=>'user']) @endif</span><div class="pd-person-copy"><strong>{{ $event->trainer_name }}</strong>@if($event->trainer_specialty)<small>{{ $event->trainer_specialty }}</small>@endif</div></div></section>
@endif