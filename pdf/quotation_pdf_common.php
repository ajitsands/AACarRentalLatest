<?php
/**
 * Shared Company-Aware Quotation PDF Generator
 * Used by both /QuotationPrint (generate_quotation1.php) and /QuotationPrintImages (generate_quotation_images.php).
 */

function renderQuotationPdf($includeImages = false)
{
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 1);
    error_reporting(0);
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
    $quotation_id = (int) openssl_decrypt($encrypted, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);

    mysqli_report(MYSQLI_REPORT_OFF);
    $mysqli = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($mysqli->connect_error) {
        die("Database connection error.");
    }

    $stmt = $mysqli->prepare("SELECT * FROM quotations WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $quotation_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();

    if (!$data) {
        die("Quotation not found.");
    }

    if (($data['draft'] ?? '') === 'Yes') {
        die("Draft quotations cannot be printed. Please save as a Quotation first.");
    }

    $quotationCompanyId = !empty($data['company_id']) ? (int)$data['company_id'] : null;
    $printSettings = getPrintSettings($mysqli, $quotationCompanyId);

    $quotation_no     = trim((string)($data['quotation_no'] ?? ('QTN-' . $quotation_id)));
    $quotation_date   = !empty($data['quotation_date']) ? date('d-m-Y', strtotime($data['quotation_date'])) : date('d-m-Y');
    $customer_name    = trim((string)($data['customer_name'] ?? ''));
    $customer_email   = trim((string)($data['customer_email'] ?? ''));
    $customer_phone   = trim((string)($data['customer_phone'] ?? ''));
    $customer_cpr_cr  = trim((string)($data['customer_cpr_cr'] ?? ''));
    $customer_address = trim((string)($data['customer_address'] ?? ''));
    $attention        = trim((string)($data['attention'] ?? ''));
    $reference_no     = trim((string)($data['reference_number'] ?? ''));
    if ($reference_no === '0') {
        $reference_no = '';
    }

    $introduction = !empty($data['introduction'])
        ? $data['introduction']
        : "With reference to your inquiry regarding the rental of Vehicles, we are pleased to quote our best prices as mentioned below:";
    $custom_notes = !empty($data['terms']) ? trim((string)$data['terms']) : '';
    $items        = json_decode($data['items'] ?? '[]', true);
    if (!is_array($items)) {
        $items = [];
    }

    $orientation          = 'P';
    $font_size_table      = 7;
    $page_break_threshold = 22;

    if (!class_exists('AA_Quotation_PDF')) {
        class AA_Quotation_PDF extends TCPDF
        {
            public $printSettings = [];

            public function Header()
            {
                $ps        = $this->printSettings;
                $accentRgb = $ps['accent_rgb'] ?? [27, 61, 148];
                $logo_file = !empty($ps['show_logo']) ? ($ps['logo_abs_path'] ?? '') : '';

                // Left: Company Logo from Master Settings (respecting logo_width up to 48mm max)
                if ($logo_file !== '' && file_exists($logo_file) && @getimagesize($logo_file) !== false) {
                    $cfgWidthPx = max(60, min(260, (int)($ps['logo_width'] ?? 150)));
                    $logoMaxW   = min(48, round($cfgWidthPx * 0.264583, 1));
                    $this->Image($logo_file, 10, 5, $logoMaxW, 18, '', '', 'T', true, 300, '', false, false, 0, 'LT', false, false);
                }

                // Right: Company Name, Subtitle, Address & Contact from Master Settings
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
                    $this->Line(10, $this->GetY(), $page_w - 10, $this->GetY());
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

    $pdf = new AA_Quotation_PDF($orientation, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->printSettings = $printSettings;

    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetTitle('Quotation ' . $quotation_no);
    $pdf->SetMargins(10, 31, 10); // 190mm usable width on A4 Portrait
    $pdf->SetHeaderMargin(4);
    $pdf->SetFooterMargin(20);
    $pdf->SetAutoPageBreak(true, $page_break_threshold);
    $pdf->SetFont('helvetica', '', 8.5);
    $pdf->AddPage();

    $accentRgb = $printSettings['accent_rgb'] ?? [27, 61, 148];

    // Title Banner
    $pdf->setCellPaddings(1, 1, 1, 1);
    $pdf->SetFillColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 11.5);
    $pdf->Cell(0, 8, 'QUOTATION', 0, 1, 'C', 1);

    // Customer & Quotation Metadata
    $pdf->Ln(2.5);
    $startY = $pdf->GetY();

    $leftRows = [
        ['M/s.', strtoupper($customer_name ?: '-'), true],
    ];
    if ($attention !== '')        $leftRows[] = ['Attn', $attention, false];
    if ($customer_phone !== '')   $leftRows[] = ['Tel', $customer_phone, false];
    if ($customer_email !== '')   $leftRows[] = ['Email', $customer_email, false];
    if ($customer_cpr_cr !== '')  $leftRows[] = ['CPR / CR', $customer_cpr_cr, false];
    if ($customer_address !== '') $leftRows[] = ['Address', $customer_address, false];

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

    // Right: Quotation Metadata Box
    $rightX = 134;
    $metaRows = [
        ['Quotation No', $quotation_no, true],
        ['Date', $quotation_date, false],
    ];
    if ($reference_no !== '') {
        $metaRows[] = ['Ref. No', $reference_no, false];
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
        $pdf->Cell(38, 4.5, $mr[1], 0, 1, 'L');
    }
    $rightEndY = $pdf->GetY();

    $nextY = max($leftEndY, $rightEndY) + 2;
    $pdf->SetY($nextY);

    // Subtle divider below metadata
    $pdf->SetDrawColor(220, 224, 232);
    $pdf->Line(10, $pdf->GetY(), $pdf->getPageWidth() - 10, $pdf->GetY());
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->Ln(2);

    // Introduction
    $introClean = preg_replace('/(<p>\s*(<br\s*\/?>|&nbsp;|\s)*<\/p>\s*)+/i', '', (string)$introduction);
    $pdf->setCellPaddings(0, 0, 0, 0);
    $pdf->setHtmlVSpace([
        'p'  => [0 => ['h' => 0, 'n' => 0], 1 => ['h' => 0.6, 'n' => 1]],
        'ol' => [0 => ['h' => 0.5, 'n' => 1], 1 => ['h' => 0.5, 'n' => 1]],
        'ul' => [0 => ['h' => 0.5, 'n' => 1], 1 => ['h' => 0.5, 'n' => 1]],
    ]);
    $pdf->SetFont('helvetica', '', 8.3);
    $pdf->SetTextColor(30, 35, 45);
    $pdf->writeHTML($introClean, true, false, true, false, 'L');
    $pdf->Ln(2);

    // Items Table (190mm total width)
    $availWidth = 190;
    $p = [
        'no'      => 4.5,
        'car'     => 18,
        'service' => 13,
        'period'  => 18,
        'months'  => 10.5,
        'qty'     => 4.5,
        'unit'    => 10.5,
        'excl'    => 12.5,
        'vat_p'   => 5.5,
        'vat_a'   => 11.5,
        'incl'    => 14.5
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
        $h_h = 9.5;

        $pdf->MultiCell($w['no'],      $h_h, 'No',                 1, 'C', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
        $pdf->MultiCell($w['car'],     $h_h, 'Type of Car',        1, 'L', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
        $pdf->MultiCell($w['service'], $h_h, 'Service Type',       1, 'L', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
        $pdf->MultiCell($w['period'],  $h_h, 'Period',             1, 'C', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
        $pdf->MultiCell($w['months'],  $h_h, 'Duration',           1, 'C', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
        $pdf->MultiCell($w['qty'],     $h_h, 'Qty',                1, 'C', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
        $pdf->MultiCell($w['unit'],    $h_h, "Unit Price\n(BHD)",  1, 'R', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
        $pdf->MultiCell($w['excl'],    $h_h, "Excl.\nVAT",         1, 'R', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
        $pdf->MultiCell($w['vat_p'],   $h_h, "VAT\n%",             1, 'C', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
        $pdf->MultiCell($w['vat_a'],   $h_h, "VAT\nAmt",           1, 'R', 1, 0, '', '', true, 0, false, true, $h_h, 'M');
        $pdf->MultiCell($w['incl'],    $h_h, "Incl.\nVAT",         1, 'R', 1, 1, '', '', true, 0, false, true, $h_h, 'M');

        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetDrawColor(210, 215, 224);
    };

    $drawTableHeader();

    $pdf->SetFont('helvetica', '', $font_size_table);
    $count = 1;
    $calc_subtotal = 0;
    $calc_vat_total = 0;
    $calc_grand_total = 0;
    $quotation_images = [];

    foreach ($items as $item) {
        $duration    = (float) ($item['duration'] ?? 1);
        $qty         = (float) ($item['qty'] ?? 0);
        $price       = (float) ($item['price'] ?? 0);
        $vat_p       = (float) ($item['vat'] ?? 0);
        $amount_excl = $duration * $qty * $price;
        $vat_amt     = ($amount_excl * $vat_p) / 100;
        $amount_incl = (isset($item['total']) && $item['total'] !== '' && $item['total'] !== null)
            ? (float) $item['total']
            : ($amount_excl + $vat_amt);

        $calc_subtotal    += $amount_excl;
        $calc_vat_total   += $vat_amt;
        $calc_grand_total += $amount_incl;

        $dur = trim((string)($item['duration'] ?? 1)) . ' ' . trim((string)($item['rate_type_id'] ?? '')) . ($duration > 1 ? 's' : '');
        $periodFrom = !empty($item['period_from']) ? date('d-M-y H:i', strtotime($item['period_from'])) : '-';
        $periodTo   = !empty($item['period_to']) ? date('d-M-y H:i', strtotime($item['period_to'])) : '-';
        $period     = $periodFrom . "\nto " . $periodTo;

        if ($includeImages && !empty($item['item_model_pic'])) {
            $img_file = 'httpdocs/images/vehicle_model_images/' . $item['item_model_pic'];
            if (!in_array($img_file, $quotation_images, true)) {
                $quotation_images[] = $img_file;
            }
        }

        $carName     = (string)($item['item_name'] ?? '-');
        $serviceType = (string)($item['service_type'] ?? 'Rental Without Driver');

        $h_car     = $pdf->getStringHeight($w['car'], $carName);
        $h_service = $pdf->getStringHeight($w['service'], $serviceType);
        $h_period  = $pdf->getStringHeight($w['period'], $period);
        $h_r       = max(10, $h_car + 2.5, $h_service + 2.5, $h_period + 2.5);

        if (($pdf->GetY() + $h_r) > ($pdf->getPageHeight() - $page_break_threshold)) {
            $pdf->AddPage();
            $drawTableHeader();
            $pdf->SetFont('helvetica', '', $font_size_table);
        }

        $fillRow = ($count % 2 === 0) ? 1 : 0;
        $pdf->SetFillColor(248, 250, 252);

        $pdf->MultiCell($w['no'],      $h_r, $count++, 1, 'C', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
        $pdf->MultiCell($w['car'],     $h_r, $carName, 1, 'L', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
        $pdf->MultiCell($w['service'], $h_r, $serviceType, 1, 'L', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
        $pdf->MultiCell($w['period'],  $h_r, $period, 1, 'C', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
        $pdf->MultiCell($w['months'],  $h_r, $dur, 1, 'C', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
        $pdf->MultiCell($w['qty'],     $h_r, $item['qty'] ?? 0, 1, 'C', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
        $pdf->MultiCell($w['unit'],    $h_r, number_format($price, 3), 1, 'R', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
        $pdf->MultiCell($w['excl'],    $h_r, number_format($amount_excl, 3), 1, 'R', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
        $pdf->MultiCell($w['vat_p'],   $h_r, $vat_p . '%', 1, 'C', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
        $pdf->MultiCell($w['vat_a'],   $h_r, number_format($vat_amt, 3), 1, 'R', $fillRow, 0, '', '', true, 0, false, true, $h_r, 'M');
        $pdf->MultiCell($w['incl'],    $h_r, number_format($amount_incl, 3), 1, 'R', $fillRow, 1, '', '', true, 0, false, true, $h_r, 'M');
    }

    // Totals Summary (Subtotal, Discount if any, After Discount, VAT Total, NET TOTAL)
    $discount_pct = (float)($data['total_discount'] ?? 0);
    $discount_amt = (float)($data['total_discount_amount'] ?? 0);
    if ($discount_amt <= 0 && $discount_pct > 0) {
        $discount_amt = ($calc_subtotal * $discount_pct) / 100;
    }
    $hasDiscount = ($discount_amt > 0 || $discount_pct > 0);

    $after_discount = $hasDiscount ? max(0, $calc_subtotal - $discount_amt) : $calc_subtotal;
    $vat_display = $hasDiscount
        ? (isset($data['vat_total']) && (float)$data['vat_total'] > 0 ? (float)$data['vat_total'] : ($calc_vat_total - ($calc_vat_total * $discount_pct / 100)))
        : $calc_vat_total;
    $final_total = $hasDiscount
        ? ((isset($data['grand_total']) && (float)$data['grand_total'] > 0) ? (float)$data['grand_total'] : ($after_discount + $vat_display))
        : $calc_grand_total;

    $summaryValW   = $w['vat_a'] + $w['incl'];
    $summaryLabelW = $availWidth - $summaryValW;

    $pdf->SetFillColor(246, 248, 251);
    $pdf->SetDrawColor(210, 215, 224);
    $pdf->SetTextColor(50, 55, 65);
    $pdf->SetFont('helvetica', 'B', 7.8);
    $pdf->Cell($summaryLabelW, 5.5, 'SUBTOTAL (EXCL. VAT)', 1, 0, 'R', 1);
    $pdf->Cell($summaryValW, 5.5, number_format($calc_subtotal, 3), 1, 1, 'R', 1);

    if ($hasDiscount) {
        $discLabel = 'DISCOUNT' . ($discount_pct > 0 ? ' (' . rtrim(rtrim(number_format($discount_pct, 2), '0'), '.') . '%)' : '');
        $pdf->SetTextColor(180, 35, 24);
        $pdf->Cell($summaryLabelW, 5.5, $discLabel, 1, 0, 'R', 1);
        $pdf->Cell($summaryValW, 5.5, '-' . number_format($discount_amt, 3), 1, 1, 'R', 1);

        $pdf->SetTextColor(50, 55, 65);
        $pdf->Cell($summaryLabelW, 5.5, 'AFTER DISCOUNT', 1, 0, 'R', 1);
        $pdf->Cell($summaryValW, 5.5, number_format($after_discount, 3), 1, 1, 'R', 1);
    }

    $pdf->SetTextColor(50, 55, 65);
    $pdf->Cell($summaryLabelW, 5.5, 'VAT TOTAL', 1, 0, 'R', 1);
    $pdf->Cell($summaryValW, 5.5, number_format($vat_display, 3), 1, 1, 'R', 1);

    $pdf->SetFillColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
    $pdf->SetDrawColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 8.5);
    $pdf->Cell($summaryLabelW, 7, 'NET TOTAL (BHD)', 1, 0, 'R', 1);
    $pdf->Cell($summaryValW, 7, number_format($final_total, 3), 1, 1, 'R', 1);
    $pdf->SetDrawColor(0, 0, 0);

    // Notes / Terms & Conditions
    $pdf->Ln(3);
    $pdf->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
    $pdf->SetFont('helvetica', 'B', 8.5);
    $pdf->Cell(0, 4.5, 'Terms & Conditions / Note :', 0, 1);
    $pdf->Ln(0.5);
    $pdf->SetTextColor(30, 35, 45);
    $pdf->SetFont('helvetica', '', 7.8);
    $defaultNote = "We feel certain you will find our quotation meeting with your kind approval.";
    if (!empty($printSettings['header_phone'])) {
        $defaultNote .= " If you require any further information, please feel free to contact us on " . $printSettings['header_phone'] . ".";
    }
    $display_notes = ($custom_notes !== '') ? $custom_notes : $defaultNote;
    $display_notes = preg_replace('/(<p>\s*(<br\s*\/?>|&nbsp;|\s)*<\/p>\s*)+/i', '', $display_notes);
    $display_notes = preg_replace('/^(\s*<br\s*\/?>)+/i', '', $display_notes);
    $prevRatio = $pdf->getCellHeightRatio();
    $pdf->setCellHeightRatio(1.22);
    $pdf->setCellPaddings(0, 0, 0, 0);
    $pdf->writeHTML($display_notes, true, false, true, false, 'L');
    $pdf->setCellHeightRatio($prevRatio);
    $pdf->setCellPaddings(1, 1.4, 1, 1.4);

    // Closing Remarks + Company Seal & Authorized Signature on Last Page
    $total_pages = $pdf->getNumPages();
    $pdf->setPage($total_pages);

    $sig_threshold = 50;
    if ($pdf->GetY() > ($pdf->getPageHeight() - $sig_threshold)) {
        $pdf->AddPage();
    }

    $pdf->Ln(3);
    $closingY = $pdf->GetY();

    // Left: Closing Text & Company Sign-off (x = 10..118)
    $pdf->SetXY(10, $closingY);
    $pdf->SetTextColor(30, 35, 45);
    $pdf->SetFont('helvetica', '', 8.5);
    $pdf->MultiCell(108, 4.2, 'Thank you for your interest in our services. We look forward to serving you.', 0, 'L', false, 1);

    $pdf->Ln(2);
    $pdf->SetX(10);
    $pdf->SetFont('dejavusans', 'B', 9.5);
    $pdf->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
    $pdf->MultiCell(108, 4.8, 'For ' . strtoupper($printSettings['company_name'] ?? 'AUTHORIZED COMPANY'), 0, 'L', false, 1);

    $pdf->SetX(10);
    $pdf->SetTextColor(90, 95, 105);
    $pdf->SetFont('helvetica', '', 7.8);
    $pdf->Cell(108, 4, 'Authorized Signatory', 0, 1, 'L');
    $leftClosingEndY = $pdf->GetY();

    // Right: Uploaded Seal & Signature Images (reusable closure for closing & vehicle images page)
    $sealAbs = $printSettings['seal_abs_path'] ?? '';
    $sigAbs  = $printSettings['signature_abs_path'] ?? '';
    $hasSeal = ($sealAbs !== '' && file_exists($sealAbs) && @getimagesize($sealAbs) !== false);
    $hasSig  = ($sigAbs !== '' && file_exists($sigAbs) && @getimagesize($sigAbs) !== false);

    $drawSealAndSignature = function ($topY) use ($pdf, $hasSeal, $hasSig, $sealAbs, $sigAbs) {
        if (!$hasSeal && !$hasSig) {
            return $topY;
        }
        $boxH  = 22;
        $lineY = $topY + $boxH + 1;

        if ($hasSeal && $hasSig) {
            // Two balanced slots: Signature (128..162) & Seal (166..200)
            $sigX  = 128; $sigW  = 34;
            $sealX = 166; $sealW = 34;
            $pdf->Image($sigAbs,  $sigX,  $topY, $sigW,  $boxH, '', '', 'T', true, 300, '', false, false, 0, 'CM', false, false);
            $pdf->Image($sealAbs, $sealX, $topY, $sealW, $boxH, '', '', 'T', true, 300, '', false, false, 0, 'CM', false, false);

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
            $sealX = 162; $sealW = 38;
            $pdf->Image($sealAbs, $sealX, $topY, $sealW, $boxH, '', '', 'T', true, 300, '', false, false, 0, 'CM', false, false);

            $pdf->SetDrawColor(190, 195, 205);
            $pdf->Line($sealX, $lineY, $sealX + $sealW, $lineY);
            $pdf->SetDrawColor(0, 0, 0);

            $pdf->SetFont('helvetica', '', 7.5);
            $pdf->SetTextColor(95, 100, 110);
            $pdf->SetXY($sealX, $lineY + 1);
            $pdf->Cell($sealW, 4, 'Company Seal & Signature', 0, 1, 'C');
        } elseif ($hasSig) {
            $sigX = 162; $sigW = 38;
            $pdf->Image($sigAbs, $sigX, $topY, $sigW, $boxH, '', '', 'T', true, 300, '', false, false, 0, 'CM', false, false);

            $pdf->SetDrawColor(190, 195, 205);
            $pdf->Line($sigX, $lineY, $sigX + $sigW, $lineY);
            $pdf->SetDrawColor(0, 0, 0);

            $pdf->SetFont('helvetica', '', 7.5);
            $pdf->SetTextColor(95, 100, 110);
            $pdf->SetXY($sigX, $lineY + 1);
            $pdf->Cell($sigW, 4, 'Authorized Signature', 0, 1, 'C');
        }

        return $lineY + 6;
    };

    $rightClosingEndY = $drawSealAndSignature($closingY);
    $pdf->SetY(max($leftClosingEndY, $rightClosingEndY));

    // Optional Vehicle Images Gallery (for /QuotationPrintImages)
    if ($includeImages && !empty($quotation_images)) {
        if ($pdf->GetY() > 70) {
            $pdf->AddPage();
        } else {
            $pdf->Ln(8);
        }

        $pdf->SetFont('dejavusans', 'B', 11);
        $pdf->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $pdf->Cell(0, 8, 'VEHICLE IMAGES', 0, 1, 'C');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('dejavusans', '', 9);

        $html_images = '<table cellpadding="5" border="0" width="100%">';
        $col = 0;
        foreach ($quotation_images as $img_url) {
            if ($col === 0) {
                $html_images .= '<tr>';
            }
            $html_images .= '<td width="50%" align="center">';
            $html_images .= '<img src="' . htmlspecialchars($img_url) . '" width="250" height="180">';
            $html_images .= '</td>';
            $col++;
            if ($col === 2) {
                $html_images .= '</tr>';
                $col = 0;
            }
        }
        if ($col === 1) {
            $html_images .= '<td width="50%"></td></tr>';
        }
        $html_images .= '</table>';
        $pdf->writeHTML($html_images, true, false, true, false, '');

        // Place Seal & Signature at the bottom of the Vehicle Images page
        if ($hasSeal || $hasSig) {
            $imgSigBottomThreshold = $pdf->getPageHeight() - 58;
            if ($pdf->GetY() > $imgSigBottomThreshold) {
                $pdf->AddPage();
            }
            $bottomSigY = $pdf->getPageHeight() - 56;
            $drawSealAndSignature($bottomSigY);
        }
    }

    while (ob_get_level()) {
        ob_end_clean();
    }
    $pdf->Output('Quotation_' . $quotation_no . '.pdf', 'I');
}
