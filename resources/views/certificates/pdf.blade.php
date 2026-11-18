<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>شهادة مشاركة - {{ $participant->name }}</title>
    <style>
        @page { margin: 0; }
        body {
            margin: 0;
            padding: 0;
            background: #f5f3ee;
            color: {{ $palette['primary'] }};
            font-family: dejavusans;
            direction: rtl;
        }
        .sheet {
            margin: 9mm 10mm;
            border: 1.8mm solid {{ $palette['primary'] }};
            padding: 2mm;
            background: #ffffff;
        }
        .inner {
            border: 0.5mm solid {{ $palette['gold'] }};
            padding: 6mm 11mm 5mm;
            background: #fffdfa;
        }
        .masthead {
            width: 100%;
            border-collapse: collapse;
        }
        .masthead td { vertical-align: middle; padding: 0; }
        .brand-box { width: 50%; text-align: right; }
        .brand-name {
            color: {{ $palette['primary'] }};
            font-family: dejavusans;
            font-weight: bold;
            font-size: 22pt;
            line-height: 1.1;
        }
        .brand-caption {
            color: #7d8988;
            font-size: 8pt;
            padding-top: 2mm;
        }
        .site-logo {
            max-width: 22mm;
            max-height: 15mm;
            vertical-align: middle;
            margin-left: 3mm;
        }
        .top-id {
            width: 50%;
            text-align: left;
            direction: ltr;
            color: #977448;
            font-size: 10pt;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .top-sub {
            color: #8a9392;
            font-size: 8pt;
            font-weight: normal;
            letter-spacing: 0;
            padding-top: 2mm;
        }
        .top-rule {
            height: 1.3mm;
            background: {{ $palette['primary'] }};
            margin-top: 4mm;
        }
        .top-rule-gold {
            height: 0.55mm;
            background: {{ $palette['gold'] }};
            margin-top: 0.8mm;
        }
        .center { text-align: center; }
        .eyebrow {
            direction: ltr;
            color: {{ $palette['gold'] }};
            font-size: 9pt;
            letter-spacing: 1px;
            margin-top: 5mm;
        }
        .heading {
            font-size: 30pt;
            font-weight: bold;
            color: {{ $palette['primary'] }};
            margin: 1.5mm 0 0;
            line-height: 1.3;
        }
        .heading-line {
            height: 0.65mm;
            width: 38mm;
            background: {{ $palette['gold'] }};
            margin: 2.5mm auto 4mm;
        }
        .intro {
            color: #60787a;
            font-size: 13pt;
            margin: 0;
            line-height: 1.8;
        }
        .participant {
            color: {{ $palette['gold'] }};
            font-size: 30pt;
            font-weight: bold;
            margin: 2mm auto 2.5mm;
            line-height: 1.4;
        }
        .participant.long-name { font-size: 23pt; }
        .statement {
            font-size: 12pt;
            line-height: 1.8;
            color: #49696c;
            margin: 0;
        }
        .event-title {
            font-size: 21pt;
            font-weight: bold;
            color: {{ $palette['primary'] }};
            line-height: 1.6;
            margin: 2mm auto 1mm;
        }
        .event-title.long-title { font-size: 16pt; }
        .date-line {
            font-size: 11pt;
            color: #637b7c;
            margin-top: 1.5mm;
        }
        .date-line strong {
            font-weight: bold;
            color: {{ $palette['primary'] }};
            direction: ltr;
        }
        .footer-rule {
            height: 0.35mm;
            background: #e6dbca;
            margin-top: 6mm;
            margin-bottom: 3.5mm;
        }
        .footer {
            width: 100%;
            border-collapse: collapse;
        }
        .footer td { padding: 0; vertical-align: middle; }
        .issuer { width: 33%; text-align: right; }
        .details { width: 41%; text-align: center; }
        .verification { width: 26%; text-align: left; }
        .label {
            color: #9b8f7d;
            font-size: 8pt;
            margin-bottom: 1.5mm;
        }
        .issuer-name {
            font-size: 13pt;
            font-weight: bold;
            color: {{ $palette['primary'] }};
            margin: 0;
        }
        .issuer-note {
            color: #809091;
            font-size: 8pt;
            margin-top: 2mm;
        }
        .detail-value {
            color: {{ $palette['primary'] }};
            font-size: 9pt;
            font-weight: bold;
            direction: ltr;
            margin: 0 0 2mm;
        }
        .qr {
            width: 25mm;
            height: 25mm;
            border: 0.4mm solid #e4d6c2;
            padding: 1mm;
            background: #ffffff;
        }
        .qr-caption {
            color: #637b7c;
            font-size: 7pt;
            text-align: left;
            margin-top: 1.2mm;
        }
        .bottom-note {
            text-align: center;
            color: #a29c90;
            font-size: 7pt;
            margin-top: 3mm;
            direction: ltr;
        }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="inner">
            <table class="masthead">
                <tr>
                    <td class="brand-box">
                        @if($logoImage)
                            <img src="{{ $logoImage }}" class="site-logo" alt="">
                        @endif
                        <span class="brand-name">{{ $brandName }}</span>
                        <div class="brand-caption">{{ $subtitle }}</div>
                    </td>
                    <td class="top-id">
                        EVENTLY | CERTIFICATE
                        <div class="top-sub">DIGITAL PARTICIPATION RECORD</div>
                    </td>
                </tr>
            </table>

            <div class="top-rule"></div>
            <div class="top-rule-gold"></div>

            <div class="center">
                <div class="eyebrow">CERTIFICATE OF PARTICIPATION</div>
                <div class="heading">شهادة مشاركة</div>
                <div class="heading-line"></div>

                <p class="intro">تُمنح هذه الشهادة إلى</p>
                <div class="participant {{ mb_strlen($participant->name) > 35 ? 'long-name' : '' }}">
                    {{ $participant->name }}
                </div>
                <p class="statement">تقديرًا لمشاركته وإتمامه متطلبات الحضور في</p>
                <div class="event-title {{ mb_strlen($event->title) > 55 ? 'long-title' : '' }}">
                    {{ $event->title }}
                </div>
                <p class="statement">وبعد استيفاء نسبة الحضور المطلوبة للفعالية</p>
                <div class="date-line">تاريخ الفعالية: <strong>{{ $event->ends_at->format('Y/m/d') }}</strong></div>
            </div>

            <div class="footer-rule"></div>

            <table class="footer">
                <tr>
                    <td class="issuer">
                        <div class="label">الجهة المصدرة</div>
                        <div class="issuer-name">{{ $brandName }}</div>
                        <div class="issuer-note">شهادة مشاركة إلكترونية</div>
                        @if($signature)
                        <div class="issuer-note">المسؤول: {{ $signature }}</div>
                        @endif
                    </td>
                    <td class="details">
                        <div class="label">رقم الشهادة</div>
                        <div class="detail-value">{{ $certificate->number }}</div>
                        <div class="label">تاريخ الإصدار</div>
                        <div class="detail-value">{{ $certificate->issued_at->format('Y/m/d') }}</div>
                    </td>
                    <td class="verification">
                        <img class="qr" src="{{ $qrImage }}" alt="QR للتحقق من الشهادة">
                        <div class="qr-caption">امسح الرمز للتحقق من الشهادة</div>
                    </td>
                </tr>
            </table>

            <div class="bottom-note">Issued electronically by Evently • Verify authenticity using the QR code</div>
        </div>
    </div>
</body>
</html>
