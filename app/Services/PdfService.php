<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Quote;
use Mpdf\Mpdf;

class PdfService
{
    public function quote(Quote $quote): string
    {
        return $this->render('pdf.quote', [
            'document' => $quote,
            'tenant' => $quote->tenant,
            'type' => 'quote',
        ]);
    }

    public function invoice(Invoice $invoice): string
    {
        return $this->render('pdf.invoice', [
            'document' => $invoice,
            'tenant' => $invoice->tenant,
            'type' => 'invoice',
        ]);
    }

    protected function render(string $view, array $data): string
    {
        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'naskh',
            'fontDir' => array_merge($fontDirs, [resource_path('fonts')]),
            'fontdata' => array_merge($fontData, [
                // Noto Naskh Arabic shapes Arabic well; missing Latin glyphs
                // (letters, hyphens) fall back to DejaVu through substitutions.
                'naskh' => [
                    'R' => 'NotoNaskhArabic-Regular.ttf',
                    'B' => 'NotoNaskhArabic-Bold.ttf',
                ],
            ]),
            'useSubstitutions' => true,
            'backupSubsFont' => ['dejavusans'],
            'tempDir' => $tempDir,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 18,
            'margin_footer' => 8,
        ]);

        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle($data['document']->number ?? 'Document');
        $mpdf->WriteHTML(view($view, $data)->render());

        return $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
    }
}
