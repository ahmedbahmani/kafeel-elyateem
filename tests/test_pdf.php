<?php

require_once __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$service = new App\Services\PdfService();

$html = '
<div style="font-family: dejavusans; direction: rtl; text-align: right; padding: 20px;">
    <div style="text-align: center; border-bottom: 2px solid #047857; padding-bottom: 15px; margin-bottom: 20px;">
        <h2 style="color: #047857; margin: 0;">الجمهورية الجزائرية الديمقراطية الشعبية</h2>
        <h3 style="color: #1f2937; margin: 5px 0;">جمعية كافل اليتيم الخيرية</h3>
        <p style="color: #6b7280; font-size: 12px; margin: 0;">الرعاية الاجتماعية والتربوية للأيتام والأرامل</p>
    </div>
    
    <h3 style="background-color: #f3f4f6; padding: 10px; border-right: 4px solid #047857; margin-bottom: 20px;">
        بطاقة معلومات اليتيم (إثبات عمل النظام في وضع عدم الاتصال)
    </h3>
    
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;" border="1" cellpadding="8">
        <tr>
            <th style="background-color: #f9fafb; width: 30%; text-align: right;">الرقم المرجعي</th>
            <td>ORPH-2026-0001</td>
        </tr>
        <tr>
            <th style="background-color: #f9fafb; text-align: right;">الاسم واللقب</th>
            <td>محمد الأمين بلقاسم</td>
        </tr>
        <tr>
            <th style="background-color: #f9fafb; text-align: right;">تاريخ الميلاد</th>
            <td>2015-06-15 (11 سنة)</td>
        </tr>
        <tr>
            <th style="background-color: #f9fafb; text-align: right;">الحالة الدراسية</th>
            <td>السنة الخامسة ابتدائي</td>
        </tr>
        <tr>
            <th style="background-color: #f9fafb; text-align: right;">الوضعية</th>
            <td style="color: green; font-weight: bold;">نشط ومسجل في الكفالة</td>
        </tr>
    </table>
    
    <div style="margin-top: 40px; text-align: left;">
        <p>حرر بالجزائر في: ' . date('Y-m-d') . '</p>
        <p><strong>ختم وإمضاء رئيس الجمعية</strong></p>
    </div>
</div>
';

$pdf = $service->generateArabicPdf($html, 'بطاقة يتيم');

$destination = storage_path('app/test_arabic.pdf');
file_put_contents($destination, $pdf);

echo "SUCCESS: PDF generated ({$destination}), size: " . strlen($pdf) . " bytes\n";
