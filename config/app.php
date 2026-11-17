<?php
return [
 'name'=>env('APP_NAME','Evently'), 'env'=>env('APP_ENV','production'),
 'debug'=>(bool)env('APP_DEBUG',false), 'url'=>env('APP_URL','http://localhost'),
 'timezone'=>env('APP_TIMEZONE','Asia/Baghdad'), 'locale'=>env('APP_LOCALE','ar'),
 'fallback_locale'=>env('APP_FALLBACK_LOCALE','en'), 'faker_locale'=>'en_US',
 'key'=>env('APP_KEY'), 'cipher'=>'AES-256-CBC',
 'maintenance'=>['driver'=>'file','store'=>'database'],
];
