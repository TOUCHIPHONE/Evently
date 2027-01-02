@extends('layouts.app')
@section('title',__('تعيين كلمة مرور جديدة'))
@section('content')
<div class="auth-page container"><div class="auth-card panel"><span class="section-kicker">EVENTLY / SECURITY</span><h1>{{ __('كلمة مرور جديدة') }}</h1><p>{{ __('اختر كلمة مرور قوية لا تستخدمها في حسابات أخرى.') }}</p>
<form class="stack-form" method="post" action="{{ route('password.update') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<label>{{ __('البريد الإلكتروني') }}<input type="email" name="email" value="{{ old('email',is_string($email)?$email:'') }}" autocomplete="email" required maxlength="255"></label>
<label>{{ __('كلمة المرور الجديدة') }}<input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
<label>{{ __('تأكيد كلمة المرور') }}<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
<button class="btn btn-primary btn-block">{{ __('حفظ كلمة المرور') }}</button></form></div></div>
@endsection
