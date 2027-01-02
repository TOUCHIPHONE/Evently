<?php
return [
 'telegram'=>['enabled'=>env('EVENTLY_TELEGRAM_ENABLED',false),'token'=>env('TELEGRAM_BOT_TOKEN'),'secret'=>env('TELEGRAM_WEBHOOK_SECRET'),'username'=>env('TELEGRAM_BOT_USERNAME')],
 'whatsapp'=>['enabled'=>env('EVENTLY_WHATSAPP_ENABLED',false),'token'=>env('WHATSAPP_ACCESS_TOKEN'),'app_secret'=>env('WHATSAPP_APP_SECRET'),'verify_token'=>env('WHATSAPP_VERIFY_TOKEN'),'phone_id'=>env('WHATSAPP_PHONE_NUMBER_ID'),'number'=>env('WHATSAPP_BUSINESS_NUMBER'),'version'=>env('WHATSAPP_GRAPH_VERSION'),'template'=>env('WHATSAPP_REMINDER_TEMPLATE'),'language'=>env('WHATSAPP_TEMPLATE_LANGUAGE','ar')],
];
