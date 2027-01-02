<?php
namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase {
 use RefreshDatabase;

 public function test_guest_can_switch_language_and_direction():void {
  $this->get(route('login'))->assertOk()->assertSee('lang="ar" dir="rtl"',false)->assertSee('تسجيل الدخول');
  $this->from(route('login'))->post(route('locale.update'),['locale'=>'en'])->assertRedirect(route('login'))->assertSessionHas('evently_locale','en');
  $this->get(route('login'))->assertOk()->assertSee('lang="en" dir="ltr"',false)->assertSee('Forgot your password?');
  $this->get(route('home'))->assertOk()->assertSee('Discover events');
  $this->from(route('login'))->post(route('locale.update'),['locale'=>'ar'])->assertRedirect(route('login'));
  $this->get(route('login'))->assertOk()->assertSee('lang="ar" dir="rtl"',false)->assertSee('نسيت كلمة المرور؟');
 }
 public function test_unsupported_locale_is_rejected():void {
  $this->withSession(['evently_locale'=>'ar'])->from(route('login'))->post(route('locale.update'),['locale'=>'fr'])->assertSessionHasErrors('locale')->assertSessionHas('evently_locale','ar');
 }
 public function test_translation_catalogues_have_matching_keys():void {
  $ar=json_decode(file_get_contents(lang_path('ar.json')),true,512,JSON_THROW_ON_ERROR);
  $en=json_decode(file_get_contents(lang_path('en.json')),true,512,JSON_THROW_ON_ERROR);
  $this->assertSame(array_keys($ar),array_keys($en));
  $this->assertNotEmpty($en);
 }
}
