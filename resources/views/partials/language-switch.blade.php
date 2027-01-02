<form class="evently-language" action="{{ route('locale.update') }}" method="post" aria-label="{{ __('اللغة') }}">@csrf
<button name="locale" value="ar" type="submit" lang="ar" @if(app()->getLocale()==='ar') aria-current="true" @endif>عربي</button>
<button name="locale" value="en" type="submit" lang="en" @if(app()->getLocale()==='en') aria-current="true" @endif>EN</button>
</form>