<?php

namespace App\Services;

/**
 * RX-19: HTML -> PDF with correct Bangla shaping.
 * Uses mPDF (composer require mpdf/mpdf). mPDF ships the FreeSerif font,
 * which covers Bangla, and its OTL engine joins Bangla conjuncts correctly.
 */
class PdfRenderer
{
    public static function available(): bool
    {
        return class_exists(\Mpdf\Mpdf::class);
    }

    public function render(string $html, string $paper = 'A4'): string
    {
        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode'             => 'utf-8',
            'format'           => $paper === 'A5' ? 'A5' : 'A4',
            'margin_left'      => 10,
            'margin_right'     => 10,
            'margin_top'       => 8,
            'margin_bottom'    => 10,
            'default_font'     => 'freeserif',
            'autoScriptToLang' => true,
            'autoLangToFont'   => true,
            'tempDir'          => $tempDir,
        ]);
        $mpdf->SetTitle('Prescription');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }
}
