<?php
namespace App\Services;

class CertificateDesign
{
    public static function artwork(array $palette): string
    {
        // Only allow literal six-digit colors in the local SVG.
        $color = static fn ($value, $fallback) => is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/D', $value) ? $value : $fallback;
        return strtr(file_get_contents(public_path('images/certificate-frame.svg')), [
            '#064b45' => $color($palette['primary'] ?? null, '#064b45'),
            '#b38547' => $color($palette['gold'] ?? null, '#b38547'),
        ]);
    }
}
