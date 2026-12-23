<?php
session_start();
error_reporting(0);
ini_set('display_errors', 0);

if (!extension_loaded('curl')) {
    foreach (['CURLOPT_CONNECTTIMEOUT','CURLOPT_TIMEOUT','CURLOPT_MAXREDIRS','CURLOPT_FOLLOWLOCATION','CURLOPT_URL','CURLOPT_RETURNTRANSFER','CURLOPT_SSL_VERIFYPEER','CURLOPT_SSL_VERIFYHOST','CURLOPT_USERAGENT','CURLINFO_HTTP_CODE','CURLOPT_HTTPGET','CURLOPT_POST','CURLOPT_POSTFIELDS','CURLOPT_PROTOCOLS','CURLPROTO_HTTPS','CURLOPT_HTTP','CURLPROTO_FTP','CURLPROTO_FTPS','CURLOPT_FAILONERROR'] as $c) {
        if (!defined($c)) define($c, 1);
    }
}

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
if (!class_exists('TCPDF') && file_exists(__DIR__ . '/vendor/tecnickcom/tcpdf/tcpdf.php')) {
    require_once __DIR__ . '/vendor/tecnickcom/tcpdf/tcpdf.php';
}
if (!class_exists('CommonPDOModel')) {
    require_once ROOT_PATH . '/model/common/pdoCommonFunctions.php';
}
require_once __DIR__ . '/print_settings_helper.php';

$pdoObj = new CommonPDOModel();
$pdo    = $pdoObj->varDBPDO;

$companyId = trim((string)($_POST['company_id'] ?? $_GET['company_id'] ?? 'all'));
$fromDate  = trim((string)($_POST['from_date'] ?? $_GET['from_date'] ?? ''));
$toDate    = trim((string)($_POST['to_date'] ?? $_GET['to_date'] ?? ''));
$status    = trim((string)($_POST['status'] ?? $_GET['status'] ?? 'all'));
$rowsJson  = $_POST['rows_json'] ?? '[]';
$rows      = json_decode($rowsJson, true);
if (!is_array($rows)) $rows = [];

$psCompanyId = ($companyId !== '' && strtolower($companyId) !== 'all')
    ? intval($companyId)
    : intval($_SESSION['company_id'] ?? 1);
if ($psCompanyId <= 0) $psCompanyId = 1;

$printSettings = getPrintSettings($pdo, $psCompanyId);
$accentRgb = $printSettings['accent_rgb'] ?? [27, 61, 148];
$accentHex = $printSettings['accent_color'] ?? '#1b3d94';
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentHex)) {
    $accentHex = sprintf('#%02x%02x%02x', $accentRgb[0], $accentRgb[1], $accentRgb[2]);
}
$tintHex = sprintf(
    '#%02x%02x%02x',
    (int)round($accentRgb[0] * 0.08 + 255 * 0.92),
    (int)round($accentRgb[1] * 0.08 + 255 * 0.92),
    (int)round($accentRgb[2] * 0.08 + 255 * 0.92)
);

class AA_Contract_Overdue_Report_PDF extends TCPDF {
    public $printSettings = [];
    public $filterSubtitle = '';

    public function Header() {
        $pageWidth = $this->getPageWidth();
        $ps = $this->printSettings;
        $accentRgb = $ps['accent_rgb'] ?? [27, 61, 148];

        $yLeft = 5;
        $logoPath = !empty($ps['show_logo']) ? ($ps['logo_abs_path'] ?? '') : '';
        if (!empty($ps['show_logo']) && ($logoPath === '' || !file_exists($logoPath))) {
            $fallback = dirname(__DIR__) . '/assets/img/logo_new/logo.png';
            if (file_exists($fallback)) $logoPath = $fallback;
        }
        if (!empty($ps['show_logo']) && $logoPath !== '' && file_exists($logoPath)) {
            $this->Image($logoPath, 10, 4, 28, 0, '');
            $yLeft = max(17.5, $this->getImageRBY() + 0.8);
        }

        $this->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetXY(10, $yLeft);
        $this->Cell(95, 3.8, strtoupper($ps['company_name'] ?? 'AA CAR RENTAL'), 0, 1, 'L');
        $yLeft += 3.8;

        if (!empty($ps['header_subtitle'])) {
            $this->SetTextColor(25, 25, 25);
            $this->SetFont('helvetica', 'BI', 7.3);
            $this->SetXY(10, $yLeft);
            $this->Cell(95, 3.5, $ps['header_subtitle'], 0, 1, 'L');
            $yLeft += 3.6;
        }
        if (!empty($ps['header_address'])) {
            $this->SetFont('helvetica', '', 7.2);
            $this->SetTextColor(40, 40, 40);
            $this->SetXY(10, $yLeft);
            $this->MultiCell(95, 3.4, $ps['header_address'], 0, 'L', false, 1);
        }

        $this->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $this->SetFont('helvetica', 'B', 11.5);
        $this->SetDrawColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $this->SetLineWidth(0.45);
        $titleW = 110;
        $this->SetXY(($pageWidth - $titleW) / 2, 9);
        $this->Cell($titleW, 7, 'CONTRACT RETURN & OVERDUE REPORT', 'B', 1, 'C');
        $this->SetFont('helvetica', '', 8);
        $this->SetTextColor(90, 95, 110);
        $this->SetXY(($pageWidth - $titleW) / 2, 17);
        $this->Cell($titleW, 4, $this->filterSubtitle, 0, 1, 'C');

        $this->SetTextColor(25, 25, 25);
        $this->SetFont('helvetica', '', 7.5);
        $yPos = 6;
        if (!empty($ps['header_phone'])) {
            $phones = array_values(array_filter(array_map('trim', explode(',', $ps['header_phone']))));
            $this->SetFont('helvetica', 'B', 7.5);
            $this->SetXY($pageWidth - 48, $yPos);
            $this->Cell(12, 3.6, 'TEL :', 0, 0, 'R');
            $this->SetFont('helvetica', '', 7.5);
            $this->SetXY($pageWidth - 36, $yPos);
            $this->MultiCell(26, 3.6, implode(",\n", $phones), 0, 'R', false, 1);
            $yPos = $this->GetY() + 1.0;
        }
        if (!empty($ps['header_email'])) {
            $this->SetXY($pageWidth - 65, $yPos);
            $this->Cell(55, 3.4, $ps['header_email'], 0, 1, 'R');
            $yPos += 3.6;
        }
        if (!empty($ps['header_website'])) {
            $this->SetXY($pageWidth - 65, $yPos);
            $this->Cell(55, 3.4, $ps['header_website'], 0, 1, 'R');
            $yPos += 3.6;
        }
        $this->SetXY($pageWidth - 45, $yPos);
        $this->Cell(35, 3.6, 'Page ' . $this->getAliasNumPage() . ' of ' . $this->getAliasNbPages(), 0, 1, 'R');

        $this->SetDrawColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $this->SetLineWidth(0.45);
        $this->Line(10, 36.5, $pageWidth - 10, 36.5);
    }

    public function Footer() {
        $ps = $this->printSettings;
        $this->SetY(-13);
        $this->SetFont('helvetica', 'I', 7.5);
        $this->SetTextColor(90, 90, 90);
        $parts = [];
        if (!empty($ps['show_footer']) && !empty($ps['footer_text'])) {
            $parts[] = $ps['footer_text'];
        }
        $parts[] = 'Page ' . $this->getAliasNumPage() . ' of ' . $this->getAliasNbPages();
        $this->Cell(0, 6, implode('   |   ', $parts), 0, 0, 'C');
    }
}

$fromDisp = $fromDate ? date('d/m/Y', strtotime($fromDate)) : '-';
$toDisp   = $toDate ? date('d/m/Y', strtotime($toDate)) : '-';

$pdf = new AA_Contract_Overdue_Report_PDF('L', 'mm', 'A4', true, 'UTF-8', false);
$pdf->printSettings = $printSettings;
$pdf->filterSubtitle = "Period: {$fromDisp} to {$toDisp}  |  Status: " . strtoupper($status ?: 'ALL');
$pdf->SetCreator('AA Car Rental');
$pdf->SetTitle('Contract Return & Overdue Report');
$pdf->SetMargins(10, 40, 10);
$pdf->SetAutoPageBreak(true, 18);
$pdf->AddPage();

$totAgreed  = 0.0;
$totOverdue = 0.0;
$totGrand   = 0.0;
foreach ($rows as $r) {
    $totAgreed  += floatval($r['total_agreed_amount'] ?? 0);
    $totOverdue += floatval($r['extra_overdue_amount'] ?? 0);
    $totGrand   += floatval($r['grand_total_amount'] ?? 0);
}

$html = '<table cellpadding="5" cellspacing="0" border="0" style="width:100%; background-color:' . $tintHex . '; border:1px solid #d5dbe8; margin-bottom:8px;">
    <tr>
        <td style="width:25%; font-size:9pt;"><strong>Total Contracts:</strong> ' . count($rows) . '</td>
        <td style="width:25%; font-size:9pt;"><strong>Total Agreed:</strong> ' . number_format($totAgreed, 3) . ' BHD</td>
        <td style="width:25%; font-size:9pt;"><strong>Overdue Extra:</strong> ' . number_format($totOverdue, 3) . ' BHD</td>
        <td style="width:25%; font-size:9pt;"><strong>Grand Total:</strong> ' . number_format($totGrand, 3) . ' BHD</td>
    </tr>
</table>';

$html .= '<table cellpadding="4" cellspacing="0" border="1" style="width:100%; border-collapse:collapse; border-color:#d8dee9; font-size:7.6pt;">
    <thead>
        <tr style="background-color:' . $accentHex . '; color:#ffffff; font-weight:bold;">
            <th style="width:4%; text-align:center;">#</th>
            <th style="width:14%;">Agreement / Status</th>
            <th style="width:16%;">Customer</th>
            <th style="width:14%;">Vehicle</th>
            <th style="width:15%;">Contract Period</th>
            <th style="width:11%;">Expected Return</th>
            <th style="width:10%;">Overdue</th>
            <th style="width:8%; text-align:right;">Agreed</th>
            <th style="width:8%; text-align:right;">Overdue Amt</th>
        </tr>
    </thead>
    <tbody>';

if (empty($rows)) {
    $html .= '<tr><td colspan="9" style="text-align:center; padding:12px; color:#666;">No contract records found.</td></tr>';
} else {
    $i = 1;
    foreach ($rows as $row) {
        $bg = ($i % 2 === 0) ? '#f9fafc' : '#ffffff';
        $agrNo    = htmlspecialchars($row['agreement_no'] ?? '-');
        $agStatus = htmlspecialchars($row['agreement_status'] ?? '-');
        $compName = htmlspecialchars($row['company_name'] ?? '');
        $custName = htmlspecialchars($row['customer_name'] ?? '-');
        $custMob  = htmlspecialchars($row['customer_mobile'] ?? '');
        $vehNo    = htmlspecialchars($row['vehicle_no'] ?? '-');
        $vehModel = htmlspecialchars($row['vehicle_model'] ?? '');
        $pFrom    = htmlspecialchars($row['contract_period_from'] ?? '-');
        $pTo      = htmlspecialchars($row['contract_period_to'] ?? '-');
        $expRet   = htmlspecialchars($row['expected_return_date'] ?? '-');
        $ovLabel  = htmlspecialchars($row['overdue_status_label'] ?? '-');
        $ovDays   = intval($row['overdue_days'] ?? 0);
        $agreed   = number_format(floatval($row['total_agreed_amount'] ?? 0), 3);
        $ovAmt    = number_format(floatval($row['extra_overdue_amount'] ?? 0), 3);

        $html .= '<tr nobr="true" style="background-color:' . $bg . ';">
            <td style="width:4%; text-align:center;">' . $i . '</td>
            <td style="width:14%;"><strong>' . $agrNo . '</strong><br/>' . $agStatus . ($compName ? '<br/><span style="color:#64748b;">' . $compName . '</span>' : '') . '</td>
            <td style="width:16%;"><strong>' . $custName . '</strong>' . ($custMob ? '<br/>' . $custMob : '') . '</td>
            <td style="width:14%;"><strong>' . $vehNo . '</strong>' . ($vehModel ? '<br/>' . $vehModel : '') . '</td>
            <td style="width:15%;">' . $pFrom . '<br/>to ' . $pTo . '</td>
            <td style="width:11%;">' . $expRet . '</td>
            <td style="width:10%;">' . $ovLabel . ($ovDays > 0 ? '<br/>(' . $ovDays . ' days)' : '') . '</td>
            <td style="width:8%; text-align:right;">' . $agreed . '</td>
            <td style="width:8%; text-align:right;">' . $ovAmt . '</td>
        </tr>';
        $i++;
    }
    $html .= '<tr nobr="true" style="background-color:' . $tintHex . '; font-weight:bold;">
        <td colspan="7" style="text-align:right;">TOTAL (BHD):</td>
        <td style="text-align:right;">' . number_format($totAgreed, 3) . '</td>
        <td style="text-align:right;">' . number_format($totOverdue, 3) . '</td>
    </tr>';
}
$html .= '</tbody></table>';

$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('Contract_Return_Overdue_Report_' . date('Ymd_His') . '.pdf', 'I');
