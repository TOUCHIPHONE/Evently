<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head><meta charset="UTF-8"><title>شهادة مشاركة - {{ $participant->name }}</title>
<style>
@page { margin: 0; }
body { margin: 0; padding: 0; color: {{ $palette['primary'] }}; font-family: dejavusans; direction: rtl; }
.cert-page { margin: 0; }
table { border-collapse: collapse; width: 100%; }
td { vertical-align: middle; padding: 0; }
.masthead { width: 100%; }
.brand { width: 50%; text-align: right; }
.brand-name { font-size: {{ mb_strlen($brandName)>25 ? 17 : 25 }}pt; font-weight: bold; }
.brand-caption { font-size: 9pt; color: #485a58; }
.site-logo { max-width: 18mm; max-height: 12mm; margin-left: 2mm; vertical-align: middle; }
.top-id { width: 50%; text-align: left; direction: ltr; font-size: 13pt; font-weight: bold; color: {{ $palette['gold'] }}; }
.top-sub { font-size: 9pt; font-weight: normal; color: #485a58; }
.center { text-align: center; }
.eyebrow { direction: ltr; color: {{ $palette['gold'] }}; font-size: 11pt; font-weight: bold; letter-spacing: 1.7px; }
.heading { font-size: 34pt; font-weight: bold; line-height: 1.18; margin: 1mm 0 1mm; }
.heading-line { width: 52mm; height: 0.45mm; background: {{ $palette['gold'] }}; margin: 2mm auto 3mm; }
.intro,.statement { font-size: 13pt; color: #3f4746; line-height: 1.4; margin: 0; }
.participant { color: {{ $palette['gold'] }}; font-weight: bold; font-size: {{ mb_strlen($participant->name)>75 ? 19 : (mb_strlen($participant->name)>35 ? 25 : 35) }}pt; line-height: 1.2; margin: 3mm 0 3mm; }
.event-title { font-weight: bold; font-size: {{ mb_strlen($event->title)>90 ? 16 : (mb_strlen($event->title)>55 ? 20 : 26) }}pt; line-height: 1.25; margin: 3mm 0; }
.date-line { font-size: 13pt; color: #3f4746; margin-top: 2mm; }
.date-line strong { color: {{ $palette['primary'] }}; }
.footer { margin-top: 0; }
.footer td { padding: 0 4mm; vertical-align: middle; }
.issuer { width: 32%; text-align: center; }
.details { width: 40%; text-align: center; }
.verification { width: 28%; text-align: center; }
.label { font-size: 9pt; color: #4d5452; margin: 1mm 0; }
.issuer-name { font-size: 18pt; font-weight: bold; }
.issuer-note { font-size: 9pt; color: #4d5452; margin-top: 1mm; }
.detail-value { font-size: 12pt; font-weight: bold; direction: ltr; margin: 0 0 1.5mm; }
.qr { width: 26mm; height: 26mm; border: 0.35mm solid {{ $palette['gold'] }}; background: white; padding: 1mm; }
.qr-caption { color: #4d5452; font-size: 8pt; margin-top: 1mm; }
.bottom-note { text-align: center; color: #4d5452; font-size: 8pt; direction: ltr; }
</style></head>
<body>
<div style="position:fixed; top:11mm; left:17mm; width:263mm; height:17mm; overflow:auto;" dir="rtl">
<table class="masthead"><tr><td class="brand">
@if($logoImage)<img src="{{ $logoImage }}" class="site-logo" alt="">@endif
<span class="brand-name">{{ $brandName }}</span><div class="brand-caption">{{ $subtitle }}</div>
</td><td class="top-id">EVENTLY | CERTIFICATE<div class="top-sub">DIGITAL PARTICIPATION RECORD</div></td></tr></table>
</div>
<div style="position:fixed; top:43mm; left:50mm; width:197mm; height:100mm; overflow:auto;" dir="rtl">
<div class="center">
<div class="eyebrow">CERTIFICATE OF PARTICIPATION</div>
<div class="heading">شهادة مشاركة</div><div class="heading-line"></div>
<p class="intro">تُمنح هذه الشهادة إلى</p>
<div class="participant">{{ $participant->name }}</div>
<p class="statement">تقديرًا لمشاركته وإتمامه متطلبات الحضور في</p>
<div class="event-title">{{ $event->title }}</div>
<p class="statement">وبعد استيفاء نسبة الحضور المطلوبة للفعالية</p>
<div class="date-line">تاريخ الفعالية: <strong dir="ltr">{{ $event->ends_at->format('Y/m/d') }}</strong></div>
</div>
</div>
<!-- Footer is positioned in a dedicated area, below the ornamental rule. -->
<div style="position:fixed; top:153mm; left:20mm; width:257mm; height:44mm; overflow:auto;">
<table class="footer"><tr><td class="issuer"><div class="label">الجهة المصدرة</div><div class="issuer-name">{{ $brandName }}</div><div class="issuer-note">شهادة مشاركة إلكترونية</div>@if($signature)<div class="issuer-note">المسؤول: {{ $signature }}</div>@endif</td>
<td class="details"><div class="label">رقم الشهادة</div><div class="detail-value">{{ $certificate->number }}</div><div class="label">تاريخ الإصدار</div><div class="detail-value">{{ $certificate->issued_at->format('Y/m/d') }}</div></td>
<td class="verification"><img class="qr" src="{{ $qrImage }}" alt="QR للتحقق من الشهادة"><div class="qr-caption">امسح الرمز للتحقق من الشهادة</div></td></tr></table>
<div class="bottom-note" style="margin-top:4mm;">Issued electronically by Evently • Verify authenticity using the QR code</div>
</div>
</body></html>