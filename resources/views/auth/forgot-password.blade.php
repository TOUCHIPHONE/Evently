@extends('layouts.app')
@section('title',__('استعادة كلمة المرور'))
@section('content')
<div class="auth-page container"><div class="auth-card panel"><span class="section-kicker">EVENTLY / SECURITY</span><h1>{{ __('نسيت كلمة المرور؟') }}</h1><p>{{ __('أدخل بريد حسابك لإرسال رابط استعادة آمن صالح لمدة ساعة.') }}</p>
<form class="stack-form" method="post" action="{{ route('password.email') }}">@csrf
<label>{{ __('البريد الإلكتروني') }}<input name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required></label>
<button class="btn btn-primary btn-block" type="submit">{{ __('إرسال رابط الاستعادة') }}</button>
</form><p class="auth-bottom"><a href="{{ route('login') }}">{{ __('العودة إلى تسجيل الدخول') }}</a></p></div></div>
@endsection
