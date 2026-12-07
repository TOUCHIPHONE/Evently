<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Notice;
use App\Models\Registration;
use App\Models\SiteSetting;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class CertificateService
{
    public function issue(Registration $registration): Certificate
    {
        abort_unless($registration->eligible(), 403);

        if ($old = $registration->certificate) {
            return $old;
        }

        try {
            $certificate = Certificate::create([
                'registration_id' => $registration->id,
                'number' => 'EV-'.now()->format('Y').'-'.strtoupper(Str::random(9)),
                'verification_code' => Str::random(48),
                'issued_at' => now(),
            ]);

            AuditLog::record('certificate.issued', $certificate);
            Notice::create([
                'user_id' => $registration->user_id,
                'title' => 'شهادتك الإلكترونية جاهزة',
                'body' => 'تم إصدار شهادتك لفعالية «'.$registration->event->title.'». افتح قسم شهاداتي لتنزيل ملف PDF والتحقق منه.',
            ]);

            return $certificate;
        } catch (\Illuminate\Database\UniqueConstraintViolationException $exception) {
            return $registration->certificate()->firstOrFail();
        }
    }

    public function download(Certificate $certificate)
    {
        $certificate->loadMissing('registration.user', 'registration.event');
        $participant = $certificate->registration->user;
        $event = $certificate->registration->event;

        // The existing public verification endpoint remains the only authority for validity.
        $verificationUrl = route('certificates.verify', $certificate->verification_code);
        $qr = (new PngWriter())->write(new QrCode(
            data: $verificationUrl,
            size: 240,
            margin: 12
        ));

        $brandName = SiteSetting::query()->where('key', 'site_name')->value('value')
            ?: config('app.name', 'Evently');

        // The optional site logo is local only. Unsupported formats fall back to the wordmark.
        $logoImage = null;
        $logoPath = SiteSetting::query()->where('key', 'logo_path')->value('value');
        if (is_string($logoPath) && $logoPath !== '') {
            $disk = Storage::disk('public');

            if ($disk->exists($logoPath)) {
                $path = $disk->path($logoPath);
                $mime = mime_content_type($path);

                if (in_array($mime, ['image/png', 'image/jpeg'], true)) {
                    $logoImage = 'data:'.$mime.';base64,'.base64_encode($disk->get($logoPath));
                }
            }
        }

        $theme = SiteSetting::query()->where('key', 'certificate_theme')->value('value') ?: 'forest';
        $palettes = [
            'forest' => ['primary' => '#16474c', 'gold' => '#b38547'],
            'royal' => ['primary' => '#1c365d', 'gold' => '#a7884e'],
            'plum' => ['primary' => '#58354e', 'gold' => '#ad8266'],
        ];
        $palette = $palettes[$theme] ?? $palettes['forest'];
        $signature = SiteSetting::query()->where('key', 'certificate_signature')->value('value') ?: '';
        $subtitle = SiteSetting::query()->where('key', 'certificate_subtitle')->value('value')
            ?: 'منصة إدارة الفعاليات والورش والدورات';

        $html = view('certificates.pdf', [
            'certificate' => $certificate,
            'participant' => $participant,
            'event' => $event,
            'brandName' => $brandName,
            'palette' => $palette,
            'signature' => $signature,
            'subtitle' => $subtitle,
            'logoImage' => $logoImage,
            'verificationUrl' => $verificationUrl,
            'qrImage' => 'data:image/png;base64,'.base64_encode($qr->getString()),
        ])->render();

        $pdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'default_font' => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 0,
            'tempDir' => storage_path('framework/cache'),
        ]);

        $pdf->SetTitle('شهادة مشاركة - '.$participant->name);
        $pdf->SetAuthor($brandName);
        $pdf->AddPage();
        // The artwork is generated locally from the selected palette; no participant data is embedded.
        $artwork = CertificateDesign::artwork($palette);
        $pdf->Image('data:image/svg+xml;base64,'.base64_encode($artwork), 0, 0, 297, 210, 'SVG');
        $pdf->SetXY(0, 0);
        $pdf->WriteHTML($html);

        return Response::make($pdf->Output('', Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$certificate->number.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
