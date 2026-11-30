<?php
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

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

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/print_settings_helper.php';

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
$remainder = strlen($token) % 4;
if ($remainder) {
    $token .= str_repeat('=', 4 - $remainder);
}

$combined = base64_decode(strtr($token, '-_', '+/'));
$iv_length = openssl_cipher_iv_length('aes-256-cbc');
$iv = substr($combined, 0, $iv_length);
$encrypted = substr($combined, $iv_length);
$invoice_no = openssl_decrypt($encrypted, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);

mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($mysqli->connect_error) {
    die("Database connection error.");
}

$data = null;
if (!empty($invoice_no)) {
    $stmt = $mysqli->prepare("
        SELECT i.*, c.company_logo, c.company_name AS c_company_name
        FROM invoices i
        LEFT JOIN tbl_company c ON i.company_id = c.ids
        WHERE i.invoice_no = ?
        LIMIT 1
    ");
    if ($stmt) {
        $stmt->bind_param("s", $invoice_no);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
    }
}

if (!$data) {
    die("Invoice not found.");
}

$items = is_string($data['items'] ?? '') ? json_decode($data['items'], true) : ($data['items'] ?? []);
if (!is_array($items)) {
    $items = [];
}

$invoiceCompanyId = !empty($data['company_id']) ? (int)$data['company_id'] : null;
$printSettings    = getPrintSettings($mysqli, $invoiceCompanyId);
$accentRgb        = $printSettings['accent_rgb'] ?? [27, 61, 148];

if (!class_exists('AA_TaxInvoice_PDF')) {
    class AA_TaxInvoice_PDF extends TCPDF
    {
        public $printSettings = [];

        public function Header()
        {
            $ps        = $this->printSettings;
            $accentRgb = $ps['accent_rgb'] ?? [27, 61, 148];
            $logo_file = !empty($ps['show_logo']) ? ($ps['logo_abs_path'] ?? '') : '';

            if ($logo_file !== '' && file_exists($logo_file) && @getimagesize($logo_file) !== false) {
                $cfgWidthPx = max(60, min(260, (int)($ps['logo_width'] ?? 150)));
                $logoMaxW   = min(48, round($cfgWidthPx * 0.264583, 1));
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

        public function Footer()
        {
            $ps        = $this->printSettings;
            $accentRgb = $ps['accent_rgb'] ?? [27, 61, 148];
            $page_w    = $this->getPageWidth();

            if (!empty($ps['show_footer'])) {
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
}

$page_break_threshold = 22;
$pdf = new AA_TaxInvoice_PDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->printSettings = $printSettings;
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetTitle('Tax Invoice ' . ($data['invoice_no'] ?? ''));
$pdf->SetMargins(10, 31, 10); // 190mm usable width on A4 Portrait
$pdf->SetHeaderMargin(4);
$pdf->SetFooterMargin(20);
$pdf->SetAutoPageBreak(true, $page_break_threshold);
$pdf->SetFont('helvetica', '', 8.5);
$pdf->AddPage();

// Title Banner
$pdf->setCellPaddings(1, 1, 1, 1);
$pdf->SetFillColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11.5);
$pdf->Cell(0, 8, 'TAX INVOICE', 0, 1, 'C', 1);

// Customer & Invoice Metadata
$pdf->Ln(2.5);
$startY = $pdf->GetY();

$custName    = trim((string)($data['customer_name'] ?? ''));
$custAttn    = trim((string)($data['attention'] ?? ''));
$custPhone   = trim((string)($data['customer_phone'] ?? ''));
$custEmail   = trim((string)($data['customer_email'] ?? ''));
$custCpr     = trim((string)($data['customer_cpr_cr'] ?? ''));
$custTrn     = trim((string)($data['trn_no'] ?? ''));
$custAddress = trim((string)($data['customer_address'] ?? ''));

$leftRows = [
    ['M/s.', strtoupper($custName ?: '-'), true],
];
if ($custAttn !== '')                 $leftRows[] = ['Attn', $custAttn, false];
if ($custPhone !== '')                $leftRows[] = ['Tel', $custPhone, false];
if ($custEmail !== '')                $leftRows[] = ['Email', $custEmail, false];
if ($custCpr !== '')                  $leftRows[] = ['CPR / CR', $custCpr, false];
if ($custTrn !== '' && $custTrn !== '0') $leftRows[] = ['TRN', $custTrn, false];
if ($custAddress !== '')              $leftRows[] = ['Address', $custAddress, false];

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

$invNoDisp  = trim((string)($data['invoice_no'] ?? ''));
$invDateStr = !empty($data['invoice_date']) ? date('d-M-Y', strtotime($data['invoice_date'])) : '-';
$dueDateStr = !empty($data['invoice_due_date']) ? date('d-M-Y', strtotime($data['invoice_due_date'])) : '';
$lpoNoStr   = trim((string)($data['lpo_number'] ?? ''));
$qtnRefStr  = trim((string)($data['quotation_ref_no'] ?? ''));

$rightX = 131;
$metaRows = [
    ['Invoice No', $invNoDisp, true],
    ['Inv Date', $invDateStr, false],
];
if ($dueDateStr !== '') {
    $metaRows[] = ['Due Date', $dueDateStr, false];
}
if ($lpoNoStr !== '' && $lpoNoStr !== '0') {
    $metaRows[] = ['LPO No', $lpoNoStr, false];
}
if ($qtnRefStr !== '' && $qtnRefStr !== '0') {
    $metaRows[] = ['Qtn Ref', $qtnRefStr, false];
}

$pdf->SetXY($rightX, $startY);
foreach ($metaRows as $mr) {
    $pdf->SetX($rightX);
    $pdf->SetFont('helvetica', 'B', 8.5);
    $pdf->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
    $pdf->Cell(24, 4.5, $mr[0], 0, 0, 'R');
    $pdf->SetTextColor(70, 75, 85);
    $pdf->Cell(4, 4.5, ':', 0, 0, 'C');
    $pdf->SetTextColor(15, 23, 42);
    $pdf->SetFont('helvetica', $mr[2] ? 'B' : '', 8.8);
    $pdf->Cell(41, 4.5, $mr[1], 0, 1, 'L');
}
$rightEndY = $pdf->GetY();

$nextY = max($leftEndY, $rightEndY) + 2;
$pdf->SetY($nextY);

// Divider
$pdf->SetDrawColor(220, 224, 232);
$pdf->Line(10, $pdf->GetY(), $pdf->getPageWidth() - 10, $pdf->GetY());
$pdf->SetDrawColor(0, 0, 0);
$pdf->Ln(2);

// Items Table (190mm total width, aligned with Invoice Editor line items)
$availWidth = 190;
$p = [
    'no'    => 4.5,
    'agr'   => 16.5,
    'item'  => 24.5,
    'from'  => 8.5,
    'to'    => 8.5,
    'qty'   => 4.5,
    'unit'  => 9.5,
    'excl'  => 10.5,
    'vat_p' => 5.5,
    'vat_a' => 9,
    'total' => 11.5
];
$total_p = array_sum($p);
$w = [];
foreach ($p as $k => $v) {
    $w[$k] = ($v / $total_p) * $availWidth;
}

$pdf->setCellPaddings(1, 1.4, 1, 1.4);

$drawTableHeader = function () use ($pdf, $w, $accentRgb) {
    $pdf->SetFillColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetDrawColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
    $pdf->SetFont('helvetica', 'B', 7.3);
    $h_h = 10.5;

    $pdf->MultiCell($w['no'],    $h_h, 'No',                1, 'C', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
    $pdf->MultiCell($w['agr'],   $h_h, 'Agreement No',      1, 'C', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
    $pdf->MultiCell($w['item'],  $h_h, 'Item / Description',1, 'L', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
    $pdf->MultiCell($w['from'],  $h_h, 'From',              1, 'C', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
    $pdf->MultiCell($w['to'],    $h_h, 'To',                1, 'C', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
    $pdf->MultiCell($w['qty'],   $h_h, 'Qty',               1, 'C', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
    $pdf->MultiCell($w['unit'],  $h_h, "Unit Price\n(BHD)", 1, 'R', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
    $pdf->MultiCell($w['excl'],  $h_h, "Excl.\nVAT",        1, 'R', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
    $pdf->MultiCell($w['vat_p'], $h_h, "VAT\n%",            1, 'C', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
    $pdf->MultiCell($w['vat_a'], $h_h, "VAT\nAmt",          1, 'R', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
    $pdf->MultiCell($w['total'], $h_h, "Total\n(BHD)",      1, 'R', 1, 1, '', '', true, 0, false, true, $h_h, 'M');

    $pdf->SetTextColor(15, 23, 42);
    $pdf->SetDrawColor(210, 215, 224);
};

$drawTableHeader();

$pdf->SetFont('helvetica', '', 7.2);
$count = 1;
$calc_subtotal = 0;
$calc_vat      = 0;
$calc_total    = 0;

foreach ($items as $item) {
    $rawAgr = trim((string)($item['agreement_no'] ?? ''));
    if ($rawAgr === '' || stripos($rawAgr, 'Select Agreement') !== false || $rawAgr === '0') {
        $rawAgr = '-';
    }
    $itemDesc = trim((string)($item['item_name'] ?? '-'));
    if ($itemDesc === '') {
        $itemDesc = '-';
    }

    $from = !empty($item['period_from']) ? date('d-m-y', strtotime($item['period_from'])) : '-';
    $to   = !empty($item['period_to']) ? date('d-m-y', strtotime($item['period_to'])) : '-';

    $qty         = is_numeric($item['qty'] ?? null) ? (float)$item['qty'] : 0;
    $u_price     = is_numeric($item['price'] ?? null) ? (float)$item['price'] : 0;
    $amt_excl    = $qty * $u_price;
    $vat_percent = is_numeric($item['vat'] ?? null) ? (float)$item['vat'] : 0;
    $vat_amount  = ($amt_excl * $vat_percent) / 100;
    $amount_incl = (isset($item['total']) && is_numeric($item['total']))
        ? (float)$item['total']
        : ($amt_excl + $vat_amount);

    $calc_subtotal += $amt_excl;
    $calc_vat      += $vat_amount;
    $calc_total    += $amount_incl;

    $h_agr  = $pdf->getStringHeight($w['agr'], $rawAgr);
    $h_item = $pdf->getStringHeight($w['item'], $itemDesc);
    $h_r    = max(8.5, $h_agr + 2.5, $h_item + 2.5);

    if (($pdf->GetY() + $h_r) > ($pdf->getPageHeight() - $page_break_threshold)) {
        $pdf->AddPage();
        $drawTableHeader();
        $pdf->SetFont('helvetica', '', 7.2);
    }

    $fillRow = ($count % 2 === 0) ? 1 : 0;
    $pdf->SetFillColor(248, 250, 252);

    $pdf->MultiCell($w['no'],    $h_r, $count++, 1, 'C', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
    $pdf->MultiCell($w['agr'],   $h_r, $rawAgr, 1, 'C', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
    $pdf->MultiCell($w['item'],  $h_r, $itemDesc, 1, 'L', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
    $pdf->MultiCell($w['from'],  $h_r, $from, 1, 'C', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
    $pdf->MultiCell($w['to'],    $h_r, $to, 1, 'C', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
    $pdf->MultiCell($w['qty'],   $h_r, $qty, 1, 'C', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
    $pdf->MultiCell($w['unit'],  $h_r, number_format($u_price, 3), 1, 'R', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
    $pdf->MultiCell($w['excl'],  $h_r, number_format($amt_excl, 3), 1, 'R', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
    $pdf->MultiCell($w['vat_p'], $h_r, $vat_percent . '%', 1, 'C', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
    $pdf->MultiCell($w['vat_a'], $h_r, number_format($vat_amount, 3), 1, 'R', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
    $pdf->MultiCell($w['total'], $h_r, number_format($amount_incl, 3), 1, 'R', $fillRow, 1, '', '', true, 0, false, true, $h_r, 'M');
}

// Totals Summary
$disp_subtotal = (!empty($data['subtotal']) && (float)$data['subtotal'] > 0) ? (float)$data['subtotal'] : $calc_subtotal;
$disp_vat      = (!empty($data['vat_total']) && (float)$data['vat_total'] > 0) ? (float)$data['vat_total'] : $calc_vat;
$disp_grand    = (!empty($data['grand_total']) && (float)$data['grand_total'] > 0) ? (float)$data['grand_total'] : $calc_total;

$summaryValW   = $w['vat_a'] + $w['total'];
$summaryLabelW = $availWidth - $summaryValW;

$pdf->SetFillColor(246, 248, 251);
$pdf->SetDrawColor(210, 215, 224);
$pdf->SetTextColor(50, 55, 65);
$pdf->SetFont('helvetica', 'B', 7.8);
$pdf->Cell($summaryLabelW, 5.5, 'SUBTOTAL (EXCL. VAT)', 1, 0, 'R', 1);
$pdf->Cell($summaryValW, 5.5, number_format($disp_subtotal, 3), 1, 1, 'R', 1);

$pdf->Cell($summaryLabelW, 5.5, 'VAT TOTAL', 1, 0, 'R', 1);
$pdf->Cell($summaryValW, 5.5, number_format($disp_vat, 3), 1, 1, 'R', 1);

$pdf->SetFillColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
$pdf->SetDrawColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 8.5);
$pdf->Cell($summaryLabelW, 7, 'NET TOTAL (BHD)', 1, 0, 'R', 1);
$pdf->Cell($summaryValW, 7, number_format($disp_grand, 3), 1, 1, 'R', 1);
$pdf->SetDrawColor(0, 0, 0);

// Optional Terms & Conditions
$invTerms = trim((string)($data['terms'] ?? ''));
if ($invTerms !== '' && trim(strip_tags($invTerms)) !== '') {
    $invTermsClean = preg_replace('/(<p>\s*(<br\s*\/?>|&nbsp;|\s)*<\/p>\s*)+/i', '', $invTerms);
    $invTermsClean = preg_replace('/^(\s*<br\s*\/?>)+/i', '', $invTermsClean);
    $pdf->Ln(2);
    $pdf->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
    $pdf->SetFont('helvetica', 'B', 8.2);
    $pdf->Cell(0, 4, 'Terms & Conditions :', 0, 1);

    $prevRatio = $pdf->getCellHeightRatio();
    $pdf->setCellHeightRatio(1.22);
    $pdf->setCellPaddings(0, 0, 0, 0);
    $pdf->setHtmlVSpace([
        'p'  => [0 => ['h' => 0, 'n' => 0], 1 => ['h' => 0.8, 'n' => 1]],
        'ol' => [0 => ['h' => 0.5, 'n' => 1], 1 => ['h' => 0.5, 'n' => 1]],
        'ul' => [0 => ['h' => 0.5, 'n' => 1], 1 => ['h' => 0.5, 'n' => 1]],
        'h1' => [0 => ['h' => 0, 'n' => 0], 1 => ['h' => 0.5, 'n' => 1]],
        'h2' => [0 => ['h' => 0, 'n' => 0], 1 => ['h' => 0.5, 'n' => 1]],
        'h3' => [0 => ['h' => 0, 'n' => 0], 1 => ['h' => 0.5, 'n' => 1]],
    ]);
    $pdf->SetTextColor(30, 35, 45);
    $pdf->SetFont('helvetica', '', 7.6);
    $pdf->writeHTML($invTermsClean, true, false, true, false, 'L');
    $pdf->setCellHeightRatio($prevRatio);
    $pdf->setCellPaddings(1, 1.4, 1, 1.4);
}

// Bottom Section: Payment Info (Left) + Company Seal & Signature (Right)
$bottomThreshold = 52;
if ($pdf->GetY() > ($pdf->getPageHeight() - $bottomThreshold)) {
    $pdf->AddPage();
}

$pdf->Ln(3);
$bottomY = $pdf->GetY();

// Left: Payment Information (from Invoice Settings / tbl_print_settings)
$pdf->SetTextColor(15, 23, 42);
$pdf->SetFont('helvetica', '', 7.5);
$accentHex = htmlspecialchars($printSettings['accent_color'] ?? '#1b3d94');

$isClassCompany = ($invoiceCompanyId === 2);
$payDefaults = [
    'payment_account_name' => $isClassCompany ? 'CLASS RENTAL CAR' : 'AA CAR RENTAL',
    'payment_account_no'   => $isClassCompany ? '' : '0010 578804 001',
    'payment_bank_name'    => $isClassCompany ? '' : 'AHLI UNITED BANK',
    'payment_branch'       => $isClassCompany ? '' : 'SEEF DISTRICT',
    'payment_iban'         => $isClassCompany ? '' : 'BH28AUBB00010578804001',
    'payment_swift'        => $isClassCompany ? '' : 'AUBBB HBM',
    'payment_email'        => $isClassCompany ? '' : 'info@aarental.com',
];
$getPayVal = function ($key) use ($printSettings, $payDefaults) {
    $val = trim((string)($printSettings[$key] ?? ''));
    return ($val !== '') ? $val : $payDefaults[$key];
};

$payRows = [
    ['ACCOUNT NAME', $getPayVal('payment_account_name')],
    ['A/C NUMBER',   $getPayVal('payment_account_no')],
    ['BANK NAME',    $getPayVal('payment_bank_name')],
    ['BRANCH',       $getPayVal('payment_branch')],
    ['IBAN',         $getPayVal('payment_iban')],
    ['SWIFT CODE',   $getPayVal('payment_swift')],
    ['EMAIL',        $getPayVal('payment_email')],
];
$payRows = array_values(array_filter($payRows, function ($r) {
    return $r[1] !== '';
}));

if (!empty($payRows)) {
    $payHtml = '<table cellpadding="2.5" cellspacing="0" width="100%" style="font-size: 7.4pt; color: #1e293b;">'
             . '<tr style="background-color: ' . $accentHex . '; color: #ffffff;">'
             . '<td colspan="2" align="center" style="color: #ffffff;"><b>PAYMENT INFORMATION</b></td>'
             . '</tr>';
    foreach ($payRows as $idx => $pr) {
        $bg = ($idx % 2 === 0) ? '#f8fafc' : '#ffffff';
        $valHtml = ($pr[0] === 'ACCOUNT NAME' || $pr[0] === 'IBAN')
            ? '<b>' . htmlspecialchars($pr[1]) . '</b>'
            : htmlspecialchars($pr[1]);
        $payHtml .= '<tr style="background-color: ' . $bg . '; color: #1e293b;">'
                  . '<td width="36%" style="color: #334155;"><b>' . htmlspecialchars($pr[0]) . '</b></td>'
                  . '<td width="64%" style="color: #0f172a;">' . $valHtml . '</td>'
                  . '</tr>';
    }
    $payHtml .= '</table>';
    $pdf->SetDrawColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
    $pdf->SetLineWidth(0.35);
    $pdf->writeHTMLCell(94, 0, 10, $bottomY, $payHtml, 1, 0, false, true, 'L', true);
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->SetLineWidth(0.2);
}

// Right: Seal & Signature
$sealAbs = $printSettings['seal_abs_path'] ?? '';
$sigAbs  = $printSettings['signature_abs_path'] ?? '';
$hasSeal = ($sealAbs !== '' && file_exists($sealAbs) && @getimagesize($sealAbs) !== false);
$hasSig  = ($sigAbs !== '' && file_exists($sigAbs) && @getimagesize($sigAbs) !== false);

$boxH  = 22;
$lineY = $bottomY + $boxH + 1;

if ($hasSeal && $hasSig) {
    $sigX  = 126; $sigW  = 34;
    $sealX = 164; $sealW = 34;
    $pdf->Image($sigAbs,  $sigX,  $bottomY, $sigW,  $boxH, '', '', 'T', true, 300, '', false, false, 0, 'CM', false, false);
    $pdf->Image($sealAbs, $sealX, $bottomY, $sealW, $boxH, '', '', 'T', true, 300, '', false, false, 0, 'CM', false, false);

    $pdf->SetDrawColor(190, 195, 205);
    $pdf->Line($sigX,  $lineY, $sigX + $sigW,   $lineY);
    $pdf->Line($sealX, $lineY, $sealX + $sealW, $lineY);
    $pdf->SetDrawColor(0, 0, 0);

    $pdf->SetFont('helvetica', '', 7.5);
    $pdf->SetTextColor(95, 100, 110);
    $pdf->SetXY($sigX, $lineY + 1);
    $pdf->Cell($sigW, 4, 'Authorized Signature', 0, 0, 'C');
    $pdf->SetXY($sealX, $lineY + 1);
    $pdf->Cell($sealW, 4, 'Company Seal', 0, 1, 'C');
} elseif ($hasSeal) {
    $sealX = 160; $sealW = 38;
    $pdf->Image($sealAbs, $sealX, $bottomY, $sealW, $boxH, '', '', 'T', true, 300, '', false, false, 0, 'CM', false, false);

    $pdf->SetDrawColor(190, 195, 205);
    $pdf->Line($sealX, $lineY, $sealX + $sealW, $lineY);
    $pdf->SetDrawColor(0, 0, 0);

    $pdf->SetFont('helvetica', '', 7.5);
    $pdf->SetTextColor(95, 100, 110);
    $pdf->SetXY($sealX, $lineY + 1);
    $pdf->Cell($sealW, 4, 'Company Seal & Signature', 0, 1, 'C');
} elseif ($hasSig) {
    $sigX = 160; $sigW = 38;
    $pdf->Image($sigAbs, $sigX, $bottomY, $sigW, $boxH, '', '', 'T', true, 300, '', false, false, 0, 'CM', false, false);

    $pdf->SetDrawColor(190, 195, 205);
    $pdf->Line($sigX, $lineY, $sigX + $sigW, $lineY);
    $pdf->SetDrawColor(0, 0, 0);

    $pdf->SetFont('helvetica', '', 7.5);
    $pdf->SetTextColor(95, 100, 110);
    $pdf->SetXY($sigX, $lineY + 1);
    $pdf->Cell($sigW, 4, 'Authorized Signature', 0, 1, 'C');
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

$pdf->Output('TaxInvoice_' . ($data['invoice_no'] ?? $invoice_no) . '.pdf', 'I');
