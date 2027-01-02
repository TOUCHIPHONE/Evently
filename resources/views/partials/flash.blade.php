@if(session('success')||session('info')||$errors->any())
<div class="flash-container {{ request()->is('admin*')||request()->is('organizer*')?'':'container' }}">
@if(session('success'))<div class="alert success"><svg class="i"><use href="{{ asset('icons.svg') }}#check"></use></svg> {{ session('success') }}</div>@endif
@if(session('info'))<div class="alert info">{{ session('info') }}</div>@endif
@if($errors->any())<div class="alert error"><strong>{{ __('يرجى مراجعة البيانات:') }}</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
</div>
@endif
