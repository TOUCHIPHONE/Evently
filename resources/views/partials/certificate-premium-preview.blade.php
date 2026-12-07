@php
 $themes=['forest'=>['primary'=>'#16474c','gold'=>'#b38547'],'royal'=>['primary'=>'#1c365d','gold'=>'#a7884e'],'plum'=>['primary'=>'#58354e','gold'=>'#ad8266']];
 $current=$settings['certificate_theme']??'forest';
 if(!isset($themes[$current]))$current='forest';
 $backgrounds=array_map(fn($p)=>'data:image/svg+xml;base64,'.base64_encode(\App\Services\CertificateDesign::artwork($p)),$themes);
@endphp
<div class="certificate-premium-preview" id="certificatePreview" dir="rtl" data-theme="{{ $current }}" @foreach($backgrounds as $key=>$value) data-{{ $key }}="{{ $value }}" @endforeach style="background-image:url('{{ $backgrounds[$current] }}')">
 <div class="cpp-head"><div><strong>Evently</strong><small>{{ ($settings['certificate_subtitle']??'')?:'منصة إدارة الفعاليات والورش والدورات' }}</small></div><div dir="ltr"><b>EVENTLY | CERTIFICATE</b><small>DIGITAL PARTICIPATION RECORD</small></div></div>
 <div class="cpp-main"><div class="cpp-en">CERTIFICATE OF PARTICIPATION</div><h3>شهادة مشاركة</h3><div class="cpp-line"></div><p>تُمنح هذه الشهادة إلى</p><h4>اسم المشارك</h4><p>تقديرًا لمشاركته وإتمامه متطلبات الحضور في</p><h5>اسم الورشة أو الدورة</h5><p>وبعد استيفاء نسبة الحضور المطلوبة للفعالية</p><p>تاريخ الفعالية: <b>2026/11/18</b></p></div>
 <div class="cpp-foot"><div><small>الجهة المصدرة</small><strong>Evently</strong><small>شهادة مشاركة إلكترونية</small>@if(!empty($settings['certificate_signature']))<small>{{ $settings['certificate_signature'] }}</small>@endif</div><div><small>رقم الشهادة</small><b dir="ltr">EV-2026-EXAMPLE</b><small>تاريخ الإصدار</small><b>2026/11/19</b></div><div><span class="cpp-qr">QR</span><small>رمز التحقق داخل PDF</small></div></div>
 <div class="cpp-note" dir="ltr">Issued electronically by Evently · Verify authenticity using the QR code</div>
</div>