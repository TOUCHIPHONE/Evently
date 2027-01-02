@php
 $state=$event->status==='published'?($event->ends_at->isPast()?'ended':($event->starts_at->isFuture()?'upcoming':'active')):$event->status;
 $stateLabels=['active'=>'نشط','upcoming'=>'قريبًا','ended'=>'انتهى','completed'=>'مكتملة','draft'=>'مسودة','cancelled'=>'ملغاة'];
@endphp
<span class="approved-status {{ $state }}"><svg class="i"><use href="{{ asset('icons.svg') }}#{{ $state==='upcoming'?'clock':'check' }}"/></svg>{{ __($stateLabels[$state]??$state) }}</span>