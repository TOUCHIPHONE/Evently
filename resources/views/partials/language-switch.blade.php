<form class="evently-language" action="{{ route('locale.update') }}" method="post" aria-label="{{ __('اللغة') }}">
    @csrf
    <button name="locale" value="{{ app()->getLocale()==='ar'?'en':'ar' }}" type="submit">
        <svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}?v=2#globe"/></svg>
        @if(app()->getLocale()==='ar')<span lang="en" aria-label="English">EN</span>@else<span lang="ar">عربي</span>@endif
    </button>
</form>
