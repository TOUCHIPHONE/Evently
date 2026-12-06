<nav class="studio-attendance-nav" aria-label="أقسام تسجيل الحضور">
 @foreach([['checkin.form','checkin.*','scan','تسجيل الحضور'],['pro.live','pro.live*','chart','المتابعة المباشرة'],['pro.attendance','pro.attendance','users','سجل الحضور والغياب']] as [$route,$pattern,$icon,$label])
 @php $active=request()->routeIs($pattern); @endphp
 <a href="{{ route($route,request()->filled('event_id')?['event_id'=>request('event_id')]:[]) }}" class="{{ $active?'active':'' }}" @if($active) aria-current="page" @endif><svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}#{{ $icon }}"/></svg>{{ $label }}</a>
 @endforeach
</nav>