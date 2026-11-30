<?php
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

// Fix for TCPDF missing cURL constants on some local setups without the cURL extension
if (!extension_loaded('curl')) {
    $curl_constants = [
        'CURLOPT_CONNECTTIMEOUT', 'CURLOPT_TIMEOUT', 'CURLOPT_MAXREDIRS', 
        'CURLOPT_FOLLOWLOCATION', 'CURLOPT_URL', 'CURLOPT_RETURNTRANSFER',
        'CURLOPT_SSL_VERIFYPEER', 'CURLOPT_SSL_VERIFYHOST', 'CURLOPT_USERAGENT',
        'CURLINFO_HTTP_CODE', 'CURLOPT_HTTPGET', 'CURLOPT_POST', 'CURLOPT_POSTFIELDS',
        'CURLOPT_PROTOCOLS', 'CURLPROTO_HTTPS', 'CURLPROTO_HTTP', 'CURLPROTO_FTP', 
        'CURLPROTO_FTPS', 'CURLOPT_FAILONERROR'
    ];
    foreach ($curl_constants as $c) {
        if (!defined($c)) define($c, 1);
    }
}

// define('ROOT_PATH', __DIR__);
// require_once ROOT_PATH . '/../envfiles/vendor/autoload.php';
// $dotenv = Dotenv\Dotenv::createImmutable(ROOT_PATH . '/../envfiles');
// $dotenv->load();

require_once __DIR__ . '/vendor/autoload.php';

// Database configurations
if (!defined('DB_HOST')) define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
if (!defined('DB_USER')) define('DB_USER', $_ENV['DB_USER'] ?? 'root');
if (!defined('DB_PASS')) define('DB_PASS', $_ENV['DB_PASS'] ?? '');
if (!defined('DB_NAME')) define('DB_NAME', $_ENV['DB_NAME'] ?? 'sandsl23_aa_car_rental');

if (isset($_ENV['APP_TIMEZONE'])) {
    date_default_timezone_set($_ENV['APP_TIMEZONE']);
}
$key = "AA_CAR_RENTAL_SECRET_KEY_2026";
if (!isset($_GET['token'])) {
    die("Invalid token");
}

$token = $_GET['token'];
// Restore Base64 padding
$remainder = strlen($token) % 4;

if ($remainder) {
    $token .= str_repeat('=', 4 - $remainder);
}

// Convert URL-safe Base64 back
$combined = base64_decode(strtr($token, '-_', '+/'));

// Extract IV length
$iv_length = openssl_cipher_iv_length('aes-256-cbc');

// Extract IV
$iv = substr($combined, 0, $iv_length);

// Extract encrypted data
$encrypted = substr($combined, $iv_length);

// Decrypt
$memo_no = openssl_decrypt(
    $encrypted,
    'aes-256-cbc',
    $key,
    OPENSSL_RAW_DATA,
    $iv
);
// Support for POST or GET parameters
$params = !empty($_POST) ? $_POST : $_GET;

// Support for POST or GET parameters
$params = !empty($_POST) ? $_POST : $_GET;
//$memo_no = $params['memo_no'] ?? '';

// Database Connection
mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$mysqli->connect_error) {
    $mysqli->set_charset("utf8mb4");
}

$sample_mode = false;
if ($mysqli->connect_error) {
    $sample_mode = true;
}

$data = null;
$memo_no = trim((string)$memo_no);
if (!$sample_mode && !empty($memo_no)) {
    $stmt = $mysqli->prepare("SELECT ev.*, c.company_name AS c_company_name, c.company_logo FROM expensevoucher ev LEFT JOIN tbl_company c ON ev.company_id = c.ids WHERE ev.expensevoucher_no = ?");
    if ($stmt) {
        $stmt->bind_param("s", $memo_no);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
    }
}

if (!$data) {
    die("Expense Voucher not found or invalid token.");
}

$contract_id = $data['contract_ids'] ?? '';

$stmt_ledger = $mysqli->prepare("
    SELECT l.*
    FROM tbl_customer_ledger l
    WHERE l.contract_ids = ?
    ORDER BY l.trans_date ASC, l.ids ASC
");

if ($stmt_ledger) {

    $stmt_ledger->bind_param("s", $contract_id);
    $stmt_ledger->execute();

    $result_ledger = $stmt_ledger->get_result();
    $rows = $result_ledger->fetch_all(MYSQLI_ASSOC);

    $balance = 0;

    foreach ($rows as &$row) {

        $debit = (float)$row['debit'];
        $credit = (float)$row['credit'];

        $balance += ($debit - $credit);

        $row['running_balance'] = $balance;
    }

    // final balance
    $final_balance = $balance;
}
                
$items = is_string($data['items']) ? json_decode($data['items'], true) : $data['items'];
if (!is_array($items)) {
    $items = [];
}

require_once __DIR__ . '/print_settings_helper.php';
$printSettings = getPrintSettings($mysqli ?? null, $data['company_id'] ?? null);
$accentRgb     = $printSettings['accent_rgb'] ?? [27, 61, 148];
$printAccent   = $printSettings['accent_color'] ?? '#1b3d94';

class AA_ExpenseVoucher_PDF extends TCPDF {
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

$pdf = new AA_ExpenseVoucher_PDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->printSettings = $printSettings;
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetTitle('Expense Voucher ' . $data['expensevoucher_no']);
$pdf->SetMargins(10, 31, 10);
$pdf->SetHeaderMargin(4);
$pdf->SetFooterMargin(20);
$pdf->SetAutoPageBreak(TRUE, 22);
$pdf->SetFont('helvetica', '', 8.5);
$pdf->AddPage();

// Title Banner (matching Invoice & Quotation)
$pdf->setCellPaddings(1, 1, 1, 1);
$pdf->SetFillColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11.5);
$pdf->Cell(0, 8, 'EXPENSE VOUCHER', 0, 1, 'C', 1);

// 2-Column Metadata
$pdf->Ln(2.5);
$startY = $pdf->GetY();

$custName    = trim((string)($data['customer_name'] ?? ''));
$custPhone   = trim((string)($data['customer_phone'] ?? ''));
$custCpr     = trim((string)($data['customer_cpr_cr'] ?? ''));
$custAddress = trim((string)($data['customer_address'] ?? ''));
$vehDetails  = trim(implode(' | ', array_filter([
    trim((string)($data['model_names'] ?? '')),
    !empty($data['vehicle_no']) ? 'Plate: ' . trim((string)$data['vehicle_no']) : '',
    trim((string)($data['vehicle_color'] ?? '')),
])));

$leftRows = [
    ['M/s.', strtoupper($custName ?: '-'), true],
];
if ($custPhone !== '')   $leftRows[] = ['Tel', $custPhone, false];
if ($custCpr !== '')     $leftRows[] = ['CPR / CR', $custCpr, false];
if ($custAddress !== '') $leftRows[] = ['Address', $custAddress, false];
if ($vehDetails !== '')  $leftRows[] = ['Vehicle', $vehDetails, false];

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

$evDateStr  = !empty($data['expensevoucher_date']) ? date('d-M-Y', strtotime($data['expensevoucher_date'])) : '-';
$agreeStr   = trim((string)($data['agreement_no'] ?? ''));
if ($agreeStr === 'Select Agreement') $agreeStr = '';
$payModeStr = trim((string)($data['expensevoucher_payment_type'] ?? 'Cash'));
$chqRefStr  = trim((string)($data['expensevoucher_cheque_ref_no'] ?? ''));

$rightX = 131;
$rLblW  = 26;
$rValW  = 39;

$rightRows = [
    ['Voucher No', trim((string)($data['expensevoucher_no'] ?? '-')), true],
    ['Date',       $evDateStr, false],
    ['Pay Mode',   $payModeStr, false],
];
if ($agreeStr !== '')  $rightRows[] = ['Agreement', $agreeStr, false];
if ($chqRefStr !== '') $rightRows[] = ['Cheque/Ref', $chqRefStr, false];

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
$pdf->SetY($metaEndY + 2.5);

// Items Table
$html = '
<style>
    table { width: 100%; border-collapse: collapse; }
    .ev-tbl th { background-color: ' . $printAccent . '; color: #ffffff; font-weight: bold; font-size: 7.8pt; padding: 5px 4px; border: 1px solid ' . $printAccent . '; }
    .ev-tbl td { font-size: 7.8pt; padding: 4.5px 4px; border: 1px solid #d2d7e0; color: #1e293b; }
    .zebra { background-color: #f8fafc; }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .bold { font-weight: bold; }
</style>

<table class="ev-tbl" cellpadding="4">
    <thead>
        <tr>
            <th width="6%" class="text-center">No</th>
            <th width="44%" align="left">Item / Description</th>
            <th width="8%" class="text-center">Qty</th>
            <th width="12%" class="text-right">Unit Price</th>
            <th width="8%" class="text-right">VAT %</th>
            <th width="10%" class="text-right">VAT</th>
            <th width="12%" class="text-right">Total</th>
        </tr>
    </thead>
    <tbody>';

foreach ($items as $index => $item) {
    $sno = $index + 1;
    $desc = isset($item['item_name']) && $item['item_name'] !== '' ? htmlspecialchars((string)$item['item_name']) : '';
    $qty = isset($item['qty']) && $item['qty'] !== '' ? (float)$item['qty'] : 0;
    $price = isset($item['price']) && is_numeric($item['price']) ? (float)$item['price'] : 0;
    $vat = isset($item['vat']) && is_numeric($item['vat']) ? (float)$item['vat'] : 0;
    $amount = $qty * $price;
    $vat_amount = $amount * $vat / 100;
    $total = isset($item['total']) && is_numeric($item['total']) ? (float)$item['total'] : ($amount + $vat_amount);
    $rowCls = ($index % 2 === 1) ? ' class="zebra"' : '';

    $html .= '
        <tr' . $rowCls . '>
            <td width="6%" class="text-center">' . $sno . '</td>
            <td width="44%" class="bold">' . $desc . '</td>
            <td width="8%" class="text-center">' . $qty . '</td>
            <td width="12%" class="text-right">' . number_format($price, 3) . '</td>
            <td width="8%" class="text-right">' . number_format($vat, 2) . '</td>
            <td width="10%" class="text-right">' . number_format($vat_amount, 3) . '</td>
            <td width="12%" class="text-right bold">' . number_format($total, 3) . '</td>
        </tr>';
}

$html .= '
    </tbody>
</table>
';

$pdf->writeHTML($html, true, false, false, false, '');

// Summary Totals (matching Invoice & Quotation)
$availWidth = 190;
$summaryValW = 30;
$summaryLabelW = $availWidth - $summaryValW;

$pdf->SetFillColor(246, 248, 251);
$pdf->SetDrawColor(210, 215, 224);
$pdf->SetTextColor(50, 55, 65);
$pdf->SetFont('helvetica', 'B', 7.8);
$pdf->Cell($summaryLabelW, 5.5, 'SUBTOTAL (EXCL. VAT)', 1, 0, 'R', 1);
$pdf->Cell($summaryValW, 5.5, number_format((float)($data['subtotal'] ?? 0), 3), 1, 1, 'R', 1);

if ((float)($data['total_discount_amount'] ?? 0) > 0) {
    $pdf->Cell($summaryLabelW, 5.5, 'DISCOUNT (' . number_format((float)($data['total_discount'] ?? 0), 2) . '%)', 1, 0, 'R', 1);
    $pdf->Cell($summaryValW, 5.5, number_format((float)$data['total_discount_amount'], 3), 1, 1, 'R', 1);
}

$pdf->Cell($summaryLabelW, 5.5, 'VAT TOTAL', 1, 0, 'R', 1);
$pdf->Cell($summaryValW, 5.5, number_format((float)($data['vat_total'] ?? 0), 3), 1, 1, 'R', 1);

$pdf->SetFillColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
$pdf->SetDrawColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 8.5);
$pdf->Cell($summaryLabelW, 7, 'NET TOTAL (BHD)', 1, 0, 'R', 1);
$pdf->Cell($summaryValW, 7, number_format((float)($data['grand_total'] ?? 0), 3), 1, 1, 'R', 1);
$pdf->SetDrawColor(0, 0, 0);

$notesStr = trim((string)($data['expensevoucher_notes'] ?? ''));
if ($notesStr !== '') {
    $pdf->Ln(2.5);
    $pdf->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->Cell(0, 4, 'Notes :', 0, 1);
    $pdf->SetTextColor(30, 35, 45);
    $pdf->SetFont('helvetica', '', 7.8);
    $pdf->MultiCell(0, 4, $notesStr, 0, 'L');
}

// Bottom Signatures & Seal
if ($pdf->GetY() > ($pdf->getPageHeight() - 48)) {
    $pdf->AddPage();
}
$compSigPath = !empty($data['company_signature']) ? dirname(__DIR__) . '/' . ltrim($data['company_signature'], '/') : '';
$custSigPath = !empty($data['customer_signature']) ? dirname(__DIR__) . '/' . ltrim($data['customer_signature'], '/') : '';
$psSigAbs  = $printSettings['signature_abs_path'] ?? '';
$psSealAbs = $printSettings['seal_abs_path'] ?? '';
$hasPsSig  = (!empty($printSettings['show_signature']) && $psSigAbs !== '' && file_exists($psSigAbs) && @getimagesize($psSigAbs) !== false);
$hasPsSeal = (!empty($printSettings['show_seal']) && $psSealAbs !== '' && file_exists($psSealAbs) && @getimagesize($psSealAbs) !== false);

if ($compSigPath !== '' && file_exists($compSigPath)) {
    $compSigHtml = '<img src="' . htmlspecialchars($compSigPath) . '" height="34">';
} elseif ($hasPsSig) {
    $compSigHtml = '<img src="' . htmlspecialchars($psSigAbs) . '" height="34">';
} else {
    $compSigHtml = '<span class="bold">' . htmlspecialchars($data['company_sign_name'] ?: ($data['user_name'] ?? '')) . '</span>';
}

$sealHtml = $hasPsSeal ? '<img src="' . htmlspecialchars($psSealAbs) . '" height="42">' : '';

if ($custSigPath !== '' && file_exists($custSigPath)) {
    $custSigHtml = '<img src="' . htmlspecialchars($custSigPath) . '" height="34">';
} else {
    $custSigHtml = '<span class="bold">' . htmlspecialchars($data['customer_sign_name'] ?: ($data['customer_name'] ?? '')) . '</span>';
}

$sigHtml = '<br><br>
<table cellpadding="3" width="100%" style="font-size: 8pt;">
    <tr>
        <td width="35%" align="center" valign="bottom">
            ' . $compSigHtml . '<br>
            <span style="color: #94a3b8;">________________________</span><br>
            <span style="color: #475569; font-weight: bold;">Authorized Signature</span>
        </td>
        <td width="30%" align="center" valign="bottom">
            ' . $sealHtml . ($hasPsSeal ? '<br><span style="font-size: 7.2pt; color: #64748b;">Company Seal</span>' : '') . '
        </td>
        <td width="35%" align="center" valign="bottom">
            ' . $custSigHtml . '<br>
            <span style="color: #94a3b8;">________________________</span><br>
            <span style="color: #475569; font-weight: bold;">Customer Acceptance</span>
        </td>
    </tr>
</table>';

$pdf->writeHTML($sigHtml, true, false, true, false, '');

while (ob_get_level() > 0) {
    ob_end_clean();
}

$pdf->Output('ExpenseVoucher' . $data['expensevoucher_no'] . '.pdf', 'I');
