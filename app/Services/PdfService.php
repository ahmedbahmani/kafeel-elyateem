<?php

namespace App\Services;

use Mpdf\Mpdf;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;

class PdfService
{
    /**
     * Generate an Arabic RTL PDF document offline.
     *
     * @param string $html HTML content (can include Arabic text and CSS)
     * @param string $title Document title
     * @return string Raw PDF binary string
     */
    public function generateArabicPdf(string $html, string $title = 'وثيقة رسمية'): string
    {
        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'margin_header' => 5,
            'margin_footer' => 5,
            'default_font' => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'tempDir' => storage_path('app/temp'),
        ]);

        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle($title);
        $mpdf->SetAuthor('جمعية كافل اليتيم الخيرية');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }
}
