<?php
error_reporting(0);
ini_set('display_errors', 0);
session_start();
if (file_exists('vendor/autoload.php')) {
    require_once 'vendor/autoload.php';
}

function loadEnv($path) {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $_ENV[trim($name)] = trim($value, " \t\n\r\0\x0B\"'");
        }
    }
}
loadEnv(__DIR__ . '/../.env');

require_once '../model/db_connection/pdo_db_connection.php';

if (isset($_ENV['APP_TIMEZONE'])) {
    date_default_timezone_set($_ENV['APP_TIMEZONE']);
}

$id = $_GET['id'] ?? 0;
if (!$id) {
    die("Invalid ID");
}

$db = new ClassDatabaseConnection();
$pdo = $db->pdo;

$stmt = $pdo->prepare("
    SELECT r.*, c.customer_name, c.customer_mobile, c.customer_cr_cpr, c.customer_addr,
           comp.company_name, comp.company_logo, comp.ids AS resolved_company_id,
           COALESCE(NULLIF(u_prep.profile_name, ''), u_prep.user_name, '') AS prepared_by_name,
           COALESCE(NULLIF(u_app.profile_name, ''), u_app.user_name, '') AS approved_by_name
    FROM tbl_refund_requests r
    LEFT JOIN customer_details c ON r.customer_code = c.customer_id
    LEFT JOIN tbl_company comp ON SUBSTRING_INDEX(r.refund_no, '/', 1) = comp.company_code
    LEFT JOIN tbl_users u_prep ON r.created_by = u_prep.user_id
    LEFT JOIN tbl_users u_app ON r.approved_by = u_app.user_id
    WHERE r.id = ?
");
$stmt->execute([$id]);
$refund = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$refund) {
    die("Refund not found.");
}

$agreement_no = $refund['agreement_no'];

$stmtContract = $pdo->prepare("SELECT service_start_date_time, return_date, km_used, vechile_details, vehicle_no, company_id FROM tbl_vehicle_rentout_contracts WHERE agreement_no = ?");
$stmtContract->execute([$agreement_no]);
$contract = $stmtContract->fetch(PDO::FETCH_ASSOC);
if ($contract) {
    $contract['vechile_details'] = json_decode($contract['vechile_details'], true);
}

$stmtLedgerSum = $pdo->prepare("SELECT SUM(debit) as total_debit, SUM(credit) as total_credit FROM tbl_customer_ledger WHERE booking_no = ? OR agreement_no = ? OR ref_no = ?");
$stmtLedgerSum->execute([$agreement_no, $agreement_no, $agreement_no]);
$ledger_sum = $stmtLedgerSum->fetch(PDO::FETCH_ASSOC);

$totalPaid = $ledger_sum ? floatval($ledger_sum['total_credit'] ?? 0) : 0;
$totalCharged = $ledger_sum ? floatval($ledger_sum['total_debit'] ?? 0) : 0;
$balance = $totalPaid - $totalCharged;

$make = '';
$model = '';
$vehicleColor = 'N/A';
$chassisNo = 'N/A';
if ($contract && isset($contract['vechile_details'])) {
    $make = $contract['vechile_details']['make'] ?? $contract['vechile_details']['brand'] ?? $contract['vechile_details']['brand_name'] ?? '';
    $model = $contract['vechile_details']['model_name'] ?? $contract['vechile_details']['model'] ?? '';
    $vehicleColor = $contract['vechile_details']['vehicle_color'] ?? $contract['vechile_details']['color'] ?? 'N/A';
    $chassisNo = $contract['vechile_details']['chassis_number'] ?? $contract['vechile_details']['chassis_no'] ?? 'N/A';
}
$vehicleName = trim($make . ' ' . $model) ?: 'N/A';

require_once __DIR__ . '/print_settings_helper.php';
$resolvedCompanyId = $refund['resolved_company_id'] ?? ($contract['company_id'] ?? null);
$printSettings = getPrintSettings(null, $resolvedCompanyId);
$printAccent = $printSettings['accent_color'] ?? '#1b3d94';

class AA_RefundReceipt_PDF extends TCPDF {
    public $printSettings = [];

    public function Header() {
        $ps        = $this->printSettings;
        $accentRgb = $ps['accent_rgb'] ?? [27, 61, 148];

        $logo_file = $ps['logo_abs_path'] ?? '';
        if (!empty($ps['show_logo']) && $logo_file !== '' && file_exists($logo_file) && @getimagesize($logo_file) !== false) {
            $logoMaxW = max(24, min(68, ((int)($ps['logo_width'] ?? 150)) * 0.34));
            $this->Image($logo_file, 10, 5, $logoMaxW, 18, '', '', 'T', true, 300, '', false, false, 0, 'LT', false, false);
        }

        $rightX = 68;
        $rightW = 132;

        $this->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $this->SetFont('dejavusans', 'B', 12.5);
        $this->SetXY($rightX, 4.5);
        $this->MultiCell($rightW, 5, strtoupper($ps['company_name'] ?? 'COMPANY'), 0, 'R', false, 1);

        if (!empty($ps['company_name_ar'])) {
            $this->SetFont('dejavusans', 'B', 9);
            $this->SetX($rightX);
            $this->MultiCell($rightW, 4, $ps['company_name_ar'], 0, 'R', false, 1);
        }

        $this->SetTextColor(75, 80, 90);
        $this->SetFont('helvetica', '', 7.8);

        if (!empty($ps['header_subtitle'])) {
            $this->SetX($rightX);
            $this->MultiCell($rightW, 3.6, $ps['header_subtitle'], 0, 'R', false, 1);
        }
        if (!empty($ps['header_address'])) {
            $this->SetX($rightX);
            $this->MultiCell($rightW, 3.6, $ps['header_address'], 0, 'R', false, 1);
        }
        $contactParts = array_filter([
            !empty($ps['header_phone']) ? 'Tel: ' . $ps['header_phone'] : '',
            $ps['header_email'] ?? '',
            $ps['header_website'] ?? '',
        ]);
        if (!empty($contactParts)) {
            $this->SetX($rightX);
            $this->MultiCell($rightW, 3.5, implode(' | ', $contactParts), 0, 'R', false, 1);
        }

        $lineY = max(27, $this->GetY() + 1);
        $this->SetDrawColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $this->SetLineWidth(0.5);
        $this->Line(10, $lineY, $this->getPageWidth() - 10, $lineY);
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.2);
    }

    public function Footer() {
        $ps        = $this->printSettings;
        $accentRgb = $ps['accent_rgb'] ?? [27, 61, 148];
        $page_w    = $this->getPageWidth();

        if (!isset($ps['show_footer']) || !empty($ps['show_footer'])) {
            $this->SetY(-21);
            $this->SetDrawColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
            $this->SetLineWidth(0.35);
            $this->Line(12, $this->GetY(), $page_w - 12, $this->GetY());
            $this->SetDrawColor(0, 0, 0);
            $this->SetLineWidth(0.2);
            $this->Ln(1.2);

            if (!empty($ps['footer_text'])) {
                $this->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
                $this->SetFont('dejavusans', 'B', 7.5);
                $this->Cell(0, 3.8, $ps['footer_text'], 0, 1, 'C');
            }
            if (!empty($ps['footer_text_ar'])) {
                $this->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
                $this->SetFont('dejavusans', '', 7.5);
                $this->Cell(0, 3.8, $ps['footer_text_ar'], 0, 1, 'C');
            }
            if (!empty($ps['footer_note'])) {
                $this->SetTextColor(115, 120, 130);
                $this->SetFont('helvetica', 'I', 7);
                $this->Cell(0, 3.5, $ps['footer_note'], 0, 1, 'C');
            }
        }
        $this->SetY(-8);
        $this->SetFont('helvetica', '', 7.5);
        $this->SetTextColor(110, 115, 125);
        $this->Cell(0, 4.5, 'Page ' . $this->getAliasNumPage() . ' of ' . $this->getAliasNbPages(), 0, 0, 'C');
    }
}

$pdf = new AA_RefundReceipt_PDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->printSettings = $printSettings;
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetTitle('Refund Receipt ' . $refund['refund_no']);
$pdf->SetMargins(10, 31, 10);
$pdf->SetHeaderMargin(4);
$pdf->SetFooterMargin(20);
$pdf->SetAutoPageBreak(TRUE, 22);
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 8.5);

$fmtRefundDate = !empty($refund['date']) ? date('d-M-Y', strtotime($refund['date'])) : '-';
$fmtStartDate = !empty($contract['service_start_date_time']) ? date('d-M-Y, H:i', strtotime($contract['service_start_date_time'])) : '-';
$fmtReturnDate = (!empty($contract['return_date']) && $contract['return_date'] !== '0000-00-00 00:00:00') ? date('d-M-Y, H:i', strtotime($contract['return_date'])) : '-';

$accentRgb = $printSettings['accent_rgb'] ?? [27, 61, 148];

// Title Banner (matching Invoice & Quotation)
$pdf->setCellPaddings(1, 1, 1, 1);
$pdf->SetFillColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11.5);
$pdf->Cell(0, 8, 'REFUND RECEIPT', 0, 1, 'C', 1);

// 2-Column Customer & Refund Metadata (matching Invoice & Quotation)
$pdf->Ln(2.5);
$startY = $pdf->GetY();

$custName    = trim((string)($refund['customer_name'] ?? ''));
$custCode    = trim((string)($refund['customer_code'] ?? ''));
$custPhone   = trim((string)($refund['customer_mobile'] ?? ''));
$custCpr     = trim((string)($refund['customer_cr_cpr'] ?? ''));
$custAddress = trim((string)($refund['customer_addr'] ?? ''));

$leftRows = [
    ['M/s.', strtoupper($custName ?: '-'), true],
];
if ($custCode !== '')    $leftRows[] = ['Code', $custCode, false];
if ($custPhone !== '')   $leftRows[] = ['Tel', $custPhone, false];
if ($custCpr !== '')     $leftRows[] = ['CPR / CR', $custCpr, false];
if ($custAddress !== '') $leftRows[] = ['Address', $custAddress, false];

$labelW = 18;
$colonW = 4;
$valW   = 90;

$pdf->SetXY(10, $startY);
foreach ($leftRows as $lr) {
    $pdf->SetX(10);
    $pdf->SetTextColor(70, 75, 85);
    $pdf->SetFont('helvetica', 'B', 8.5);
    $pdf->Cell($labelW, 4.4, $lr[0], 0, 0, 'L');
    $pdf->Cell($colonW, 4.4, ':', 0, 0, 'C');
    $pdf->SetTextColor(15, 23, 42);
    $pdf->SetFont('helvetica', $lr[2] ? 'B' : '', $lr[2] ? 9.5 : 8.5);
    $pdf->MultiCell($valW, 4.4, $lr[1], 0, 'L', false, 1);
}
$leftEndY = $pdf->GetY();

$rightX = 131;
$rLblW  = 26;
$rValW  = 39;

$rightRows = [
    ['Refund No',    trim((string)($refund['refund_no'] ?? '-')), true],
    ['Date',         $fmtRefundDate, false],
    ['Status',       trim((string)($refund['status'] ?? 'Pending')), false],
    ['Refund Mode',  trim((string)($refund['refund_mode'] ?? 'Cash')), false],
    ['Agreement No', trim((string)($refund['agreement_no'] ?? '-')), false],
];

$pdf->SetXY($rightX, $startY);
foreach ($rightRows as $rr) {
    $pdf->SetX($rightX);
    $pdf->SetTextColor(70, 75, 85);
    $pdf->SetFont('helvetica', 'B', 8.5);
    $pdf->Cell($rLblW, 4.4, $rr[0], 0, 0, 'L');
    $pdf->Cell($colonW, 4.4, ':', 0, 0, 'C');
    if ($rr[2]) {
        $pdf->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $pdf->SetFont('helvetica', 'B', 9.2);
    } else {
        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetFont('helvetica', '', 8.5);
    }
    $pdf->Cell($rValW, 4.4, $rr[1], 0, 1, 'R');
}
$rightEndY = $pdf->GetY();

$metaEndY = max($leftEndY, $rightEndY) + 1.5;
$pdf->SetDrawColor(215, 220, 228);
$pdf->SetLineWidth(0.25);
$pdf->Line(10, $metaEndY, 200, $metaEndY);
$pdf->SetDrawColor(0, 0, 0);
$pdf->SetY($metaEndY + 3);

$vehPlate = trim((string)($contract['vehicle_no'] ?? 'N/A'));
$vehDisplay = htmlspecialchars($vehicleName) . ($vehPlate !== 'N/A' && $vehPlate !== '' ? ' (' . htmlspecialchars($vehPlate) . ')' : '');
$reasonText = trim((string)($refund['reason'] ?? ''));

$html = '
<style>
    table { width: 100%; border-collapse: collapse; }
    .sum-tbl th { background-color: ' . $printAccent . '; color: #ffffff; font-weight: bold; font-size: 8pt; padding: 5px 6px; border: 1px solid ' . $printAccent . '; }
    .sum-tbl td { font-size: 8pt; padding: 4.5px 6px; border: 1px solid #d2d7e0; color: #1e293b; }
    .zebra { background-color: #f8fafc; }
    .lbl { color: #475569; font-weight: bold; }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .bold { font-weight: bold; }
</style>

<table class="sum-tbl" cellpadding="4.5">
    <tr>
        <th width="52%" align="left">AGREEMENT &amp; VEHICLE DETAILS</th>
        <th width="48%" align="left">FINANCIAL SUMMARY (BHD)</th>
    </tr>
    <tr>
        <td valign="top" style="line-height: 1.55;">
            <span class="lbl">Vehicle:</span> ' . $vehDisplay . '<br>
            <span class="lbl">Chassis No:</span> ' . htmlspecialchars($chassisNo) . '<br>
            <span class="lbl">Rentout Date:</span> ' . htmlspecialchars($fmtStartDate) . '<br>
            <span class="lbl">Return Date:</span> ' . htmlspecialchars($fmtReturnDate) . '<br>
            <span class="lbl">KM Used:</span> ' . htmlspecialchars($contract['km_used'] ?? '0') . '
        </td>
        <td valign="top" style="padding: 0;">
            <table cellpadding="4.5" width="100%" style="border-collapse: collapse;">
                <tr>
                    <td width="60%" class="lbl" style="border: none; border-bottom: 1px solid #e2e8f0;">Total Payable</td>
                    <td width="40%" class="text-right" style="border: none; border-bottom: 1px solid #e2e8f0;">' . number_format($totalCharged, 3) . '</td>
                </tr>
                <tr class="zebra">
                    <td class="lbl" style="border: none; border-bottom: 1px solid #e2e8f0;">Total Paid</td>
                    <td class="text-right" style="border: none; border-bottom: 1px solid #e2e8f0;">' . number_format($totalPaid, 3) . '</td>
                </tr>
                <tr>
                    <td class="lbl" style="border: none; border-bottom: 1px solid #e2e8f0;">Balance</td>
                    <td class="text-right" style="border: none; border-bottom: 1px solid #e2e8f0;">' . number_format($balance, 3) . '</td>
                </tr>
                <tr style="background-color: ' . $printAccent . '; color: #ffffff;">
                    <td class="bold" style="border: none; color: #ffffff; font-size: 8.8pt;">REFUND AMOUNT (BHD)</td>
                    <td class="text-right bold" style="border: none; color: #ffffff; font-size: 9.2pt;">' . number_format((float)$refund['amount'], 3) . '</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
';

if ($reasonText !== '') {
    $html .= '
    <br>
    <table cellpadding="4" width="100%" style="border: 1px solid #d2d7e0; background-color: #f8fafc;">
        <tr>
            <td style="font-size: 8pt; color: #1e293b;">
                <span style="color: ' . $printAccent . '; font-weight: bold;">Reason / Remarks:</span><br>
                ' . nl2br(htmlspecialchars($reasonText)) . '
            </td>
        </tr>
    </table>';
}

$psSigAbs  = $printSettings['signature_abs_path'] ?? '';
$psSealAbs = $printSettings['seal_abs_path'] ?? '';
$hasPsSig  = (!empty($printSettings['show_signature']) && $psSigAbs !== '' && file_exists($psSigAbs) && @getimagesize($psSigAbs) !== false);
$hasPsSeal = (!empty($printSettings['show_seal']) && $psSealAbs !== '' && file_exists($psSealAbs) && @getimagesize($psSealAbs) !== false);

$approvedSigHtml = $hasPsSig
    ? '<img src="' . htmlspecialchars($psSigAbs) . '" height="34"><br>'
    : '<span class="bold">' . ($refund['status'] === 'Approved' ? htmlspecialchars($refund['approved_by_name'] ?? '') : '&nbsp;') . '</span><br>';
$sealCellHtml = $hasPsSeal
    ? '<img src="' . htmlspecialchars($psSealAbs) . '" height="44"><br><span style="font-size: 7.5pt; color: #64748b;">Company Seal</span>'
    : '';

$html .= '<br><br>
<table cellpadding="3" width="100%" style="font-size: 8pt;">
    <tr>
        <td width="35%" class="text-center" valign="bottom">
            <span class="bold">' . htmlspecialchars($refund['prepared_by_name'] ?: '&nbsp;') . '</span><br>
            <span style="color: #94a3b8;">________________________</span><br>
            <span style="color: #475569; font-weight: bold;">Prepared By</span>
        </td>
        <td width="30%" class="text-center" valign="bottom">
            ' . $sealCellHtml . '
        </td>
        <td width="35%" class="text-center" valign="bottom">
            ' . $approvedSigHtml . '
            <span style="color: #94a3b8;">________________________</span><br>
            <span style="color: #475569; font-weight: bold;">Approved By</span>
        </td>
    </tr>
</table>
';

$pdf->writeHTML($html, true, false, true, false, '');

while (ob_get_level() > 0) {
    ob_end_clean();
}

$pdf->Output('Refund_Receipt_' . $refund['refund_no'] . '.pdf', 'I');
?>
