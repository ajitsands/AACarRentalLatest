<?php
ini_set('display_errors', 0);
error_reporting(0);

if (!extension_loaded('curl')) {
    foreach (['CURLOPT_CONNECTTIMEOUT','CURLOPT_TIMEOUT','CURLOPT_MAXREDIRS','CURLOPT_FOLLOWLOCATION','CURLOPT_URL','CURLOPT_RETURNTRANSFER','CURLOPT_SSL_VERIFYPEER','CURLOPT_SSL_VERIFYHOST','CURLOPT_USERAGENT','CURLINFO_HTTP_CODE','CURLOPT_HTTPGET','CURLOPT_POST','CURLOPT_POSTFIELDS','CURLOPT_PROTOCOLS','CURLPROTO_HTTPS','CURLPROTO_HTTP','CURLPROTO_FTP','CURLPROTO_FTPS','CURLOPT_FAILONERROR'] as $c) {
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

$db = new CommonPDOModel();
$pdo = $db->varDBPDO;

$booking_ref = trim((string)($_GET['booking_ref'] ?? ''));
if ($booking_ref === '') {
    die("Invalid Booking Reference.");
}

// Fetch Master Booking Data + Customer Details
$stmt = $pdo->prepare("
    SELECT b.*, c.company_name, c.company_code,
           cd.customer_name AS cd_name, cd.customer_mobile AS cd_mobile,
           cd.customer_email AS cd_email, cd.customer_cr_cpr AS cd_cpr, cd.customer_addr AS cd_addr
    FROM tbl_vehicle_bookings b
    LEFT JOIN tbl_company c ON b.company_id = c.ids
    LEFT JOIN customer_details cd ON cd.customer_id = b.customer_code
    WHERE b.booking_no = ?
    LIMIT 1
");
$stmt->execute([$booking_ref]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    die("Booking not found.");
}

// Fetch Booking Entries (Vehicles)
$stmtE = $pdo->prepare("
    SELECT b.*, v.chassis_number, v.vehicle_year, v.vehicle_color,
           cat.category_name
    FROM tbl_vehicle_bookings b
    LEFT JOIN tbl_vehicles v ON b.vehicle_id = v.ids
    LEFT JOIN tbl_vehicle_category cat ON v.category_id = cat.ids
    WHERE b.booking_no = ?
    ORDER BY b.ids ASC
");
$stmtE->execute([$booking_ref]);
$entries = $stmtE->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/print_settings_helper.php';
require_once dirname(__DIR__) . '/model/common/VehicleStatusHelper.php';

$printSettings = getPrintSettings($pdo, $booking['company_id'] ?? 1);
$statusColorMap = VehicleStatusHelper::getContractStatusColorMap();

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

class AA_Booking_Report_PDF extends TCPDF {
    public $printSettings = [];

    public function Header()
    {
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
        $this->Cell(85, 3.8, strtoupper($ps['company_name'] ?? 'AA CAR RENTAL'), 0, 1, 'L');
        $yLeft += 3.8;

        if (!empty($ps['header_subtitle'])) {
            $this->SetTextColor(25, 25, 25);
            $this->SetFont('helvetica', 'BI', 7.3);
            $this->SetXY(10, $yLeft);
            $this->Cell(85, 3.5, $ps['header_subtitle'], 0, 1, 'L');
            $yLeft += 3.6;
        }
        if (!empty($ps['header_address'])) {
            $this->SetFont('helvetica', '', 7.2);
            $this->SetTextColor(40, 40, 40);
            $this->SetXY(10, $yLeft);
            $this->MultiCell(85, 3.4, $ps['header_address'], 0, 'L', false, 1);
        }

        // Center Title
        $this->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $this->SetFont('helvetica', 'B', 12);
        $this->SetDrawColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $this->SetLineWidth(0.45);
        $this->SetXY(72, 9);
        $this->Cell(66, 7, 'RESERVATION REPORT', 'B', 1, 'C');

        // Right Contact Block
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

    public function Footer()
    {
        $ps = $this->printSettings;
        $this->SetY(-13);
        $this->SetFont('helvetica', 'I', 7.5);
        $this->SetTextColor(90, 90, 90);
        $parts = [];
        if (!empty($ps['show_footer'])) {
            if (!empty($ps['footer_text'])) $parts[] = $ps['footer_text'];
            if (!empty($ps['footer_note'])) $parts[] = $ps['footer_note'];
        }
        $parts[] = 'Page ' . $this->getAliasNumPage() . ' of ' . $this->getAliasNbPages();
        $this->Cell(0, 8, implode('   |   ', $parts), 0, false, 'C');
    }
}

$pdf = new AA_Booking_Report_PDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->printSettings = $printSettings;
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetTitle('Booking Report - ' . $booking['booking_no']);
$pdf->SetMargins(10, 39, 10);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(10);
$pdf->SetAutoPageBreak(true, 14);
$pdf->AddPage('P', 'A4');
$pdf->SetFont('dejavusans', '', 8.2);

$custName   = trim((string)($booking['customer_name'] ?: ($booking['cd_name'] ?? '-')));
$custCode   = trim((string)($booking['customer_code'] ?? '-'));
$custMobile = trim((string)($booking['cd_mobile'] ?? '-'));
$custCpr    = trim((string)($booking['cd_cpr'] ?? '-'));
$custEmail  = trim((string)($booking['cd_email'] ?? '-'));
$custAddr   = trim((string)($booking['cd_addr'] ?? '-'));
$resDate    = !empty($booking['created_date']) ? date('d M Y', strtotime($booking['created_date'])) : '-';
$bookSrc    = !empty($booking['quotation_ref']) ? ('Against Quotation (' . $booking['quotation_ref'] . ')') : 'Direct Booking';

$rowsHtml = '';
$grandTotal = 0.0;
foreach ($entries as $idx => $entry) {
    $fromDisp = !empty($entry['book_from_date']) ? date('d M Y, H:i', strtotime($entry['book_from_date'])) : '-';
    $toDisp   = !empty($entry['book_to_date']) ? date('d M Y, H:i', strtotime($entry['book_to_date'])) : '-';
    $vehDesc  = trim(($entry['brand_name'] ?? '') . ' ' . ($entry['model_name'] ?? ''));
    if (!empty($entry['vehicle_year'])) $vehDesc .= ' (' . $entry['vehicle_year'] . ')';

    $stRaw = trim((string)($entry['book_status'] ?? '-'));
    $stKey = strtolower(preg_replace('/\s+/', '', $stRaw));
    if ($stKey === 'return') $stKey = 'returned';
    if (($stKey === 'booked' || $stKey === 'pending') && !isset($statusColorMap[$stKey]) && isset($statusColorMap['generated'])) {
        $stKey = 'generated';
    }
    $stBg = $statusColorMap[$stKey]['badge_color'] ?? $accentHex;
    $stFg = $statusColorMap[$stKey]['text_color'] ?? '#ffffff';

    $lineTotal = (float)($entry['total_amount'] ?? ($entry['total_amt'] ?? 0));
    $grandTotal += $lineTotal;
    $rowBg = ($idx % 2 === 1) ? ' background-color: ' . $tintHex . ';' : '';

    $rowsHtml .= '
    <tr nobr="true" style="' . $rowBg . '">
        <td width="5%" align="center" style="border-bottom: 0.4px solid #cbd5e1;">' . ($idx + 1) . '</td>
        <td width="13%" style="border-bottom: 0.4px solid #cbd5e1;"><b>' . htmlspecialchars($entry['vehicle_no'] ?? '-') . '</b><br><span style="font-size:6.8pt;color:#475569;">' . htmlspecialchars($entry['chassis_number'] ?? '-') . '</span></td>
        <td width="24%" style="border-bottom: 0.4px solid #cbd5e1;">' . htmlspecialchars($vehDesc ?: '-') . '<br><span style="font-size:6.8pt;color:#475569;">' . htmlspecialchars($entry['category_name'] ?? '') . '</span></td>
        <td width="19%" style="border-bottom: 0.4px solid #cbd5e1;">' . htmlspecialchars($fromDisp) . '</td>
        <td width="19%" style="border-bottom: 0.4px solid #cbd5e1;">' . htmlspecialchars($toDisp) . '</td>
        <td width="10%" align="right" style="border-bottom: 0.4px solid #cbd5e1;">' . ($lineTotal > 0 ? number_format($lineTotal, 3) : '-') . '</td>
        <td width="10%" align="center" style="border-bottom: 0.4px solid #cbd5e1;"><span style="background-color:' . htmlspecialchars($stBg) . '; color:' . htmlspecialchars($stFg) . '; font-weight:bold; font-size:7pt;">&nbsp;' . htmlspecialchars($stRaw) . '&nbsp;</span></td>
    </tr>';
}

if ($rowsHtml === '') {
    $rowsHtml = '<tr><td colspan="7" align="center" style="padding:10px;color:#64748b;">No vehicles found for this reservation.</td></tr>';
}

$html = '
<style>
    .hdr-bar { background-color: ' . $accentHex . '; color: #ffffff; font-weight: bold; font-size: 8pt; }
    .tint-bg { background-color: ' . $tintHex . '; }
</style>

<table width="100%" cellpadding="3.5" cellspacing="0" style="border: 0.9px solid ' . $accentHex . '; font-size: 7.8pt; margin-bottom: 6px;">
    <tr class="tint-bg">
        <td width="18%" style="border-right: 0.5px solid ' . $accentHex . ';"><b>Booking Ref No:</b></td>
        <td width="32%" style="border-right: 0.9px solid ' . $accentHex . '; color: ' . $accentHex . ';"><b>' . htmlspecialchars($booking['booking_no']) . '</b></td>
        <td width="20%" style="border-right: 0.5px solid ' . $accentHex . ';"><b>Reservation Date:</b></td>
        <td width="30%"><b>' . htmlspecialchars($resDate) . '</b></td>
    </tr>
    <tr>
        <td style="border-top: 0.4px solid #cbd5e1; border-right: 0.5px solid ' . $accentHex . ';"><b>Company:</b></td>
        <td style="border-top: 0.4px solid #cbd5e1; border-right: 0.9px solid ' . $accentHex . ';">' . htmlspecialchars($booking['company_name'] ?? ($printSettings['company_name'] ?? '-')) . '</td>
        <td style="border-top: 0.4px solid #cbd5e1; border-right: 0.5px solid ' . $accentHex . ';"><b>Booking Type:</b></td>
        <td style="border-top: 0.4px solid #cbd5e1;">' . htmlspecialchars($bookSrc) . '</td>
    </tr>
</table>

<table width="100%" cellpadding="3.5" cellspacing="0" style="border: 0.9px solid ' . $accentHex . '; font-size: 7.8pt; margin-bottom: 6px;">
    <tr>
        <td colspan="4" class="hdr-bar">Customer Details</td>
    </tr>
    <tr>
        <td width="18%" class="tint-bg" style="border-bottom: 0.4px solid #cbd5e1;"><b>Customer Name:</b></td>
        <td width="32%" style="border-bottom: 0.4px solid #cbd5e1;"><b>' . htmlspecialchars($custName) . '</b></td>
        <td width="18%" class="tint-bg" style="border-bottom: 0.4px solid #cbd5e1;"><b>Customer Code:</b></td>
        <td width="32%" style="border-bottom: 0.4px solid #cbd5e1;">' . htmlspecialchars($custCode) . '</td>
    </tr>
    <tr>
        <td class="tint-bg" style="border-bottom: 0.4px solid #cbd5e1;"><b>CPR / CR No:</b></td>
        <td style="border-bottom: 0.4px solid #cbd5e1;">' . htmlspecialchars($custCpr) . '</td>
        <td class="tint-bg" style="border-bottom: 0.4px solid #cbd5e1;"><b>Mobile:</b></td>
        <td style="border-bottom: 0.4px solid #cbd5e1;">' . htmlspecialchars($custMobile) . '</td>
    </tr>
    <tr>
        <td class="tint-bg"><b>Email:</b></td>
        <td>' . htmlspecialchars($custEmail) . '</td>
        <td class="tint-bg"><b>Address:</b></td>
        <td>' . htmlspecialchars($custAddr) . '</td>
    </tr>
</table>

<table width="100%" cellpadding="3.5" cellspacing="0" style="border: 0.9px solid ' . $accentHex . '; font-size: 7.5pt;">
    <tr>
        <td colspan="7" class="hdr-bar">Reserved Vehicles (' . count($entries) . ')</td>
    </tr>
    <tr class="tint-bg" style="font-weight: bold; color: ' . $accentHex . ';">
        <td width="5%" align="center" style="border-bottom: 0.8px solid ' . $accentHex . ';">#</td>
        <td width="13%" style="border-bottom: 0.8px solid ' . $accentHex . ';">Vehicle No</td>
        <td width="24%" style="border-bottom: 0.8px solid ' . $accentHex . ';">Make / Model</td>
        <td width="19%" style="border-bottom: 0.8px solid ' . $accentHex . ';">From Date</td>
        <td width="19%" style="border-bottom: 0.8px solid ' . $accentHex . ';">To Date</td>
        <td width="10%" align="right" style="border-bottom: 0.8px solid ' . $accentHex . ';">Total (BHD)</td>
        <td width="10%" align="center" style="border-bottom: 0.8px solid ' . $accentHex . ';">Status</td>
    </tr>
    ' . $rowsHtml . '
    <tr class="tint-bg">
        <td colspan="5" align="right" style="border-top: 0.8px solid ' . $accentHex . '; color: ' . $accentHex . ';"><b>Total Estimated Amount (BHD):</b></td>
        <td align="right" style="border-top: 0.8px solid ' . $accentHex . '; color: ' . $accentHex . ';"><b>' . number_format($grandTotal, 3) . '</b></td>
        <td style="border-top: 0.8px solid ' . $accentHex . ';">&nbsp;</td>
    </tr>
</table>
';

$pdf->writeHTML($html, true, false, true, false, '');

while (ob_get_level() > 0) {
    ob_end_clean();
}

$safe_filename = 'Booking_' . str_replace('/', '-', $booking['booking_no']) . '.pdf';
$pdf->Output($safe_filename, 'I');
