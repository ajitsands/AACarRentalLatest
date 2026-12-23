<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

if (!class_exists('CommonPDOModel')) {
    require_once ROOT_PATH . '/model/common/pdoCommonFunctions.php';
}

$agreementId = intval($_GET['agreement_id'] ?? $_GET['id'] ?? 0);
$exportMode  = trim((string)($_GET['mode'] ?? ''));

if (empty($agreementId) && $exportMode === 'list') {
    if (!extension_loaded('curl')) {
        foreach (['CURLOPT_CONNECTTIMEOUT','CURLOPT_TIMEOUT','CURLOPT_MAXREDIRS','CURLOPT_FOLLOWLOCATION','CURLOPT_URL','CURLOPT_RETURNTRANSFER','CURLOPT_SSL_VERIFYPEER','CURLOPT_SSL_VERIFYHOST','CURLOPT_USERAGENT','CURLINFO_HTTP_CODE','CURLOPT_HTTPGET','CURLOPT_POST','CURLOPT_POSTFIELDS','CURLOPT_PROTOCOLS','CURLPROTO_HTTPS','CURLOPT_HTTP','CURLPROTO_HTTP','CURLOPT_FTP','CURLPROTO_FTP','CURLPROTO_FTPS','CURLOPT_FAILONERROR'] as $c) {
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
    require_once __DIR__ . '/print_settings_helper.php';

    $pdoObj = new CommonPDOModel();
    $pdo    = $pdoObj->varDBPDO;

    $isSuperAdmin = (!empty($_SESSION['is_super_admin'])) || (($_SESSION['user_role_name'] ?? '') === 'Super Admin') || (($_SESSION['user_role_id'] ?? 0) == 3);
    $userCompanyIds = [];
    if (!empty($_SESSION['company_id'])) $userCompanyIds[] = strval($_SESSION['company_id']);
    if (!empty($_SESSION['company_json'])) {
        $cArr = is_string($_SESSION['company_json']) ? json_decode($_SESSION['company_json'], true) : $_SESSION['company_json'];
        if (is_array($cArr)) {
            foreach ($cArr as $c) {
                if (!empty($c['ids'])) $userCompanyIds[] = strval($c['ids']);
            }
        }
    }
    $userCompanyIds = array_values(array_unique($userCompanyIds));
    $companyIdsStr  = !empty($userCompanyIds) ? implode(',', array_map('intval', $userCompanyIds)) : '1';

    $companyId = trim((string)($_GET['company_id'] ?? ''));
    $custCode  = trim((string)($_GET['customer_code'] ?? ''));
    $vehicleId = trim((string)($_GET['vehicle_id'] ?? ''));
    $searchQ   = trim((string)($_GET['search'] ?? ''));

    $whereConds = ["1=1"];
    $params     = [];
    $psCompanyId = 1;

    if ($companyId !== '' && strtolower($companyId) !== 'all') {
        $cId = intval($companyId);
        $psCompanyId = $cId ?: 1;
        if ($isSuperAdmin || in_array(strval($cId), $userCompanyIds)) {
            $whereConds[] = "c.company_id = :comp_id";
            $params[':comp_id'] = $cId;
        } else {
            $whereConds[] = "c.company_id IN ($companyIdsStr)";
        }
    } elseif (!$isSuperAdmin) {
        $whereConds[] = "c.company_id IN ($companyIdsStr)";
        $psCompanyId = intval($userCompanyIds[0] ?? 1);
    }

    if ($custCode !== '') {
        $whereConds[] = "c.customer_code = :cust_code";
        $params[':cust_code'] = $custCode;
    }

    if ($vehicleId !== '') {
        $whereConds[] = "(c.vehicle_id = :veh_id OR c.replaced_vehicle_json LIKE :veh_id_like OR c.vechile_details LIKE :veh_id_like2)";
        $params[':veh_id']       = $vehicleId;
        $params[':veh_id_like']  = '%"vehicle_id":' . intval($vehicleId) . '%';
        $params[':veh_id_like2'] = '%"vehicle_id":"' . $vehicleId . '"%';
    }

    if ($searchQ !== '') {
        $whereConds[] = "(c.agreement_no LIKE :sq OR c.customer_name LIKE :sq OR cust.customer_name LIKE :sq OR c.vehicle_no LIKE :sq OR c.agreement_group_ref_no LIKE :sq OR c.agreement_status LIKE :sq)";
        $params[':sq'] = '%' . $searchQ . '%';
    }

    $whereSql = implode(' AND ', $whereConds);
    $sql = "SELECT c.*,
                   comp.company_name,
                   DATE_FORMAT(c.service_start_date_time, '%d-%b-%Y %H:%i') AS from_date_format,
                   DATE_FORMAT(c.service_end_date_time, '%d-%b-%Y %H:%i') AS to_date_format,
                   cust.customer_name AS cust_full_name,
                   cust.customer_mobile AS mobile_number,
                   cust.customer_cr_cpr AS cpr_no,
                   cat.category_name,
                   mdl.modal_name AS model_name,
                   tb.brand_name
            FROM tbl_vehicle_rentout_contracts c
            LEFT JOIN tbl_company comp ON comp.ids = c.company_id
            LEFT JOIN customer_details cust ON cust.customer_id = c.customer_code
            LEFT JOIN tbl_vehicles tv ON tv.ids = c.vehicle_id
            LEFT JOIN tbl_vehicle_category cat ON cat.ids = COALESCE(tv.category_id, c.vehicle_category_id)
            LEFT JOIN tbl_vehicle_model mdl ON mdl.ids = COALESCE(tv.model_id, c.vehicle_model_id)
            LEFT JOIN tbl_vehicle_brand tb ON tb.ids = tv.brand_id
            WHERE {$whereSql}
            ORDER BY c.ids DESC";

    $stmt = $pdoObj->selectexecuteQuery($sql, $params);
    $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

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

    class AA_Contract_History_List_PDF extends TCPDF {
        public $printSettings = [];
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

            // Center Title
            $this->SetTextColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
            $this->SetFont('helvetica', 'B', 12);
            $this->SetDrawColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
            $this->SetLineWidth(0.45);
            $titleW = 90;
            $this->SetXY(($pageWidth - $titleW) / 2, 9);
            $this->Cell($titleW, 7, 'CONTRACT HISTORY REPORT', 'B', 1, 'C');
            $this->SetFont('helvetica', '', 8);
            $this->SetTextColor(90, 95, 110);
            $this->SetXY(($pageWidth - $titleW) / 2, 17);
            $this->Cell($titleW, 4, 'Generated: ' . date('d-M-Y H:i'), 0, 1, 'C');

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

    $pdf = new AA_Contract_History_List_PDF('L', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->printSettings = $printSettings;
    $pdf->SetCreator('AA Car Rental');
    $pdf->SetTitle('Contract History & Audit Report');
    $pdf->SetMargins(10, 40, 10);
    $pdf->SetAutoPageBreak(true, 18);
    $pdf->AddPage();

    $totContracts = count($rows);
    $totActive    = 0;
    $totExtended  = 0;
    $totRepl      = 0;
    foreach ($rows as $r) {
        $st = trim((string)($r['agreement_status'] ?? ''));
        if ($st === 'Rentout') $totActive++;
        if ($st === 'Extended') $totExtended++;
        $rep = !empty($r['replaced_vehicle_json']) ? (json_decode($r['replaced_vehicle_json'], true) ?: []) : [];
        $totRepl += count($rep);
    }

    $html = '<table cellpadding="5" cellspacing="0" border="0" style="width:100%; background-color:' . $tintHex . '; border:1px solid #d5dbe8; margin-bottom:8px;">
        <tr>
            <td style="width:25%; font-size:9pt;"><strong>Total Contracts:</strong> ' . $totContracts . '</td>
            <td style="width:25%; font-size:9pt;"><strong>Active Rentout:</strong> ' . $totActive . '</td>
            <td style="width:25%; font-size:9pt;"><strong>Extended:</strong> ' . $totExtended . '</td>
            <td style="width:25%; font-size:9pt;"><strong>Replacements:</strong> ' . $totRepl . '</td>
        </tr>
    </table>';

    $html .= '<table cellpadding="4" cellspacing="0" border="1" style="width:100%; border-collapse:collapse; border-color:#d8dee9; font-size:8pt;">
        <thead>
            <tr style="background-color:' . $accentHex . '; color:#ffffff; font-weight:bold;">
                <th style="width:5%; text-align:center;">#</th>
                <th style="width:17%;">Agreement / Status</th>
                <th style="width:18%;">Company / Source</th>
                <th style="width:20%;">Vehicle Details</th>
                <th style="width:20%;">Customer Details</th>
                <th style="width:13%;">Rental Period</th>
                <th style="width:7%; text-align:center;">Repl.</th>
            </tr>
        </thead>
        <tbody>';

    if (empty($rows)) {
        $html .= '<tr><td colspan="7" style="text-align:center; padding:12px; color:#666;">No contract history records found.</td></tr>';
    } else {
        $idx = 1;
        foreach ($rows as $row) {
            $bg = ($idx % 2 === 0) ? '#f9fafc' : '#ffffff';
            $agrNo = htmlspecialchars($row['agreement_no'] ?? '-');
            $status = htmlspecialchars(trim((string)($row['agreement_status'] ?? 'Rentout')));
            $compName = htmlspecialchars($row['company_name'] ?? 'AA Car Rental');
            $source = !empty($row['agreement_group_ref_no']) ? ('Booking: ' . htmlspecialchars($row['agreement_group_ref_no'])) : 'Direct Contract';
            $vehDetails = !empty($row['vechile_details']) ? (json_decode($row['vechile_details'], true) ?: []) : [];
            $vehNo = htmlspecialchars($row['vehicle_no'] ?? ($vehDetails['veh_no'] ?? '-'));
            $brandModel = htmlspecialchars(trim(($row['brand_name'] ?? '') . ' ' . ($row['model_name'] ?? ($vehDetails['model_name'] ?? ''))));
            $custDetails = !empty($row['customer_details']) ? (json_decode($row['customer_details'], true) ?: []) : [];
            $custName = htmlspecialchars($row['cust_full_name'] ?? ($row['customer_name'] ?? ($custDetails['customer_name'] ?? 'N/A')));
            $custCode = htmlspecialchars($row['customer_code'] ?? '');
            $custMob = htmlspecialchars($row['mobile_number'] ?? ($custDetails['customer_mobile'] ?? ''));
            $fromDt = htmlspecialchars($row['from_date_format'] ?? '-');
            $toDt = htmlspecialchars($row['to_date_format'] ?? '-');
            $repList = !empty($row['replaced_vehicle_json']) ? (json_decode($row['replaced_vehicle_json'], true) ?: []) : [];
            $repCnt = count($repList);

            $html .= '<tr nobr="true" style="background-color:' . $bg . ';">
                <td style="width:5%; text-align:center;">' . $idx . '</td>
                <td style="width:17%;"><strong>' . $agrNo . '</strong><br/><span style="color:#475569;">' . $status . '</span></td>
                <td style="width:18%;">' . $compName . '<br/><span style="color:#64748b;">' . $source . '</span></td>
                <td style="width:20%;"><strong>' . $vehNo . '</strong>' . ($brandModel !== '' ? '<br/>' . $brandModel : '') . '</td>
                <td style="width:20%;"><strong>' . $custName . '</strong>' . ($custCode !== '' ? ' (' . $custCode . ')' : '') . ($custMob !== '' ? '<br/>' . $custMob : '') . '</td>
                <td style="width:13%;">' . $fromDt . '<br/>to ' . $toDt . '</td>
                <td style="width:7%; text-align:center;">' . $repCnt . '</td>
            </tr>';
            $idx++;
        }
    }
    $html .= '</tbody></table>';

    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output('Contract_History_Report_' . date('Ymd_His') . '.pdf', 'I');
    exit;
}

if (empty($agreementId)) {
    die("Invalid Agreement ID");
}

$pdoObj = new CommonPDOModel();

// 1. Contract
$stmtC = $pdoObj->selectexecuteQuery(
    "SELECT c.*, cat.category_name, modl.modal_name AS model_name
     FROM tbl_vehicle_rentout_contracts c
     LEFT JOIN tbl_vehicle_category cat ON cat.ids = c.vehicle_category_id
     LEFT JOIN tbl_vehicle_model modl ON modl.ids = c.vehicle_model_id
     WHERE c.ids = :id",
    [':id' => $agreementId]
);
$contract = $stmtC ? $stmtC->fetch(PDO::FETCH_ASSOC) : null;
if (!$contract) {
    die("Contract not found");
}

// 2. Customer
$custCode = $contract['customer_code'] ?? '';
$stmtCust = $pdoObj->selectexecuteQuery("SELECT customer_name, customer_mobile AS mobile_number, customer_cr_cpr AS cpr_no, customer_address, customer_email, customer_id AS customer_code FROM customer_details WHERE customer_id = :ccode OR ids = :ccode LIMIT 1", [':ccode' => $custCode]);
$customer = $stmtCust ? $stmtCust->fetch(PDO::FETCH_ASSOC) : [];

// 3. Replaced History
$replacedHistory = !empty($contract['replaced_vehicle_json']) ? (json_decode($contract['replaced_vehicle_json'], true) ?: []) : [];

// 4. Ledger
$agreementNo = $contract['agreement_no'] ?? '';
$stmtL = $pdoObj->selectexecuteQuery("SELECT * FROM tbl_customer_ledger WHERE contract_ids = :cid OR agreement_no = :refno ORDER BY ids ASC", [':cid' => $agreementId, ':refno' => $agreementNo]);
$ledgerEntries = $stmtL ? $stmtL->fetchAll(PDO::FETCH_ASSOC) : [];

$totDebit = 0; $totCredit = 0;
foreach ($ledgerEntries as $le) {
    $totDebit += floatval($le['debit'] ?? 0);
    $totCredit += floatval($le['credit'] ?? 0);
}
$balance = $totDebit - $totCredit;

// Render HTML Print View with auto-print
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contract History & Audit Report - <?= htmlspecialchars($agreementNo) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8f9fa; color: #212529; font-size: 13px; }
        .report-header { border-bottom: 2px solid #1b3d94; padding-bottom: 15px; margin-bottom: 20px; }
        .section-card { background: #fff; border: 1px solid #dee2e6; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .section-title { background: #eef3fc; color: #1b3d94; padding: 10px 15px; font-weight: bold; border-top-left-radius: 7px; border-top-right-radius: 7px; border-bottom: 1px solid #b8c8f5; font-size: 14px; }
        .section-body { padding: 15px; }
        .table-sm td, .table-sm th { padding: 6px 10px; }
        .img-thumb { width: 70px; height: 70px; object-fit: cover; border-radius: 4px; border: 1px solid #ccc; margin-right: 5px; margin-bottom: 5px; }
        .sign-img { max-height: 70px; max-width: 200px; border: 1px solid #ccc; border-radius: 4px; padding: 3px; background: #fff; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; font-size: 12px; }
            .section-card { page-break-inside: avoid; border: 1px solid #ccc; }
        }
    </style>
</head>
<body>

<div class="container my-4">
    <!-- Top Action Bar -->
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <h4 class="mb-0" style="color: #1b3d94;"><i class="ri-file-text-line"></i> Contract Audit & History Report</h4>
        <div>
            <button onclick="window.print()" class="btn btn-sm text-white" style="background-color: #1b3d94; border-color: #1b3d94;"><i class="ri-printer-line me-1"></i> Print / Save PDF</button>
            <button onclick="window.close()" class="btn btn-outline-secondary btn-sm me-2"><i class="ri-close-line me-1"></i> Close</button>
        </div>
    </div>

    <!-- Report Header -->
    <?php
        require_once __DIR__ . '/print_settings_helper.php';
        $printSettings = getPrintSettings($pdoObj->varDBPDO ?? null, $contract['company_id'] ?? 1);
        echo renderPrintHeaderHtml($printSettings, 'Contract Audit & History Report', 'Agreement No: ' . $agreementNo, 'Generated Date: ' . date('d/m/Y H:i'));
    ?>

    <!-- Customer & Contract Overview -->
    <div class="section-card">
        <div class="section-title"><i class="ri-user-line me-1"></i> Customer & Contract Overview</div>
        <div class="section-body">
            <div class="row g-3">
                <div class="col-md-6 border-end">
                    <h6 class="fw-bold text-secondary border-bottom pb-1">Customer Information</h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th width="35%">Customer Name:</th><td><?= htmlspecialchars($customer['customer_name'] ?? $contract['customer_name'] ?? 'N/A') ?></td></tr>
                        <tr><th>Customer Code:</th><td><?= htmlspecialchars($contract['customer_code'] ?? 'N/A') ?></td></tr>
                        <tr><th>Contact / Mobile:</th><td><?= htmlspecialchars($customer['mobile_number'] ?? 'N/A') ?></td></tr>
                        <tr><th>CPR / ID No:</th><td><?= htmlspecialchars($customer['cpr_no'] ?? 'N/A') ?></td></tr>
                        <tr><th>Nationality:</th><td><?= htmlspecialchars($customer['country_name'] ?? 'N/A') ?></td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6 class="fw-bold text-secondary border-bottom pb-1">Contract Summary</h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th width="35%">Agreement Status:</th><td><span class="badge bg-success"><?= htmlspecialchars($contract['agreement_status'] ?? 'Rentout') ?></span></td></tr>
                        <tr><th>Agreement Date:</th><td><?= htmlspecialchars($contract['agreement_date'] ?? 'N/A') ?></td></tr>
                        <tr><th>Service Type:</th><td><?= htmlspecialchars($contract['service_type'] ?? 'N/A') ?></td></tr>
                        <tr><th>Quotation No:</th><td><?= htmlspecialchars($contract['quotation_number'] ?? 'N/A') ?></td></tr>
                        <tr><th>Total Replacements:</th><td><strong><?= count($replacedHistory) ?></strong></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Current Active Contract Vehicle -->
    <div class="section-card">
        <div class="section-title"><i class="ri-car-fill me-1"></i> Current Contract Vehicle Status</div>
        <div class="section-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th width="35%">Vehicle Number:</th><td><strong class="text-primary fs-6"><?= htmlspecialchars($contract['vehicle_no'] ?? 'N/A') ?></strong></td></tr>
                        <tr><th>Category:</th><td><?= htmlspecialchars($contract['category_name'] ?? 'N/A') ?></td></tr>
                        <tr><th>Model:</th><td><?= htmlspecialchars($contract['model_name'] ?? 'N/A') ?></td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th width="35%">KM Out (Current):</th><td><?= htmlspecialchars($contract['km_out'] ?? '0') ?> KM</td></tr>
                        <tr><th>Date Out:</th><td><?= htmlspecialchars($contract['date_out'] ?? 'N/A') ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Vehicle Replacement History Timeline -->
    <div class="section-card">
        <div class="section-title"><i class="ri-history-line me-1"></i> Vehicle Replacement History Timeline</div>
        <div class="section-body">
            <?php if (empty($replacedHistory)): ?>
                <div class="text-muted fst-italic p-2">No vehicle replacements performed for this contract.</div>
            <?php else: ?>
                <?php foreach ($replacedHistory as $idx => $node): ?>
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                            <h6 class="fw-bold text-dark mb-0">Replacement #<?= ($idx + 1) ?> (ID: <?= htmlspecialchars($node['replacement_id'] ?? '') ?>)</h6>
                            <span class="badge bg-secondary">Replaced On: <?= htmlspecialchars($node['replaced_on'] ?? '') ?></span>
                        </div>
                        <div class="row g-3 mb-2">
                            <div class="col-md-6 border-end">
                                <h6 class="fw-bold text-danger"><i class="ri-logout-box-r-line"></i> Replaced Return Vehicle (Old)</h6>
                                <table class="table table-sm table-bordered bg-white mb-2">
                                    <tr><th>Vehicle:</th><td><?= htmlspecialchars($node['old_vehicle']['vehicle_number'] ?? '') ?> - <?= htmlspecialchars($node['old_vehicle']['category_name'] ?? '') ?> <?= htmlspecialchars($node['old_vehicle']['model_name'] ?? '') ?></td></tr>
                                    <tr><th>KM Out / IN / Used:</th><td>Out: <?= $node['old_vehicle']['km_out'] ?? 0 ?> | In: <?= $node['old_vehicle']['km_in'] ?? 0 ?> | Used: <strong><?= $node['old_vehicle']['km_used'] ?? 0 ?> KM</strong></td></tr>
                                    <tr><th>Fuel Level Out / IN:</th><td>Out: <?= htmlspecialchars($node['old_vehicle']['fuel_level_out'] ?? 'N/A') ?> | In: <strong><?= htmlspecialchars($node['old_vehicle']['fuel_level_in'] ?? 'N/A') ?></strong></td></tr>
                                    <tr><th>Date Out / IN:</th><td><?= htmlspecialchars($node['old_vehicle']['dt_out'] ?? 'N/A') ?> to <?= htmlspecialchars($node['old_vehicle']['dt_in'] ?? 'N/A') ?></td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6 class="fw-bold text-success"><i class="ri-login-box-r-line"></i> Replacement Vehicle Assigned (New)</h6>
                                <table class="table table-sm table-bordered bg-white mb-2">
                                    <tr><th>Vehicle:</th><td><?= htmlspecialchars($node['new_vehicle']['vehicle_number'] ?? '') ?> - <?= htmlspecialchars($node['new_vehicle']['category_name'] ?? '') ?> <?= htmlspecialchars($node['new_vehicle']['model_name'] ?? '') ?></td></tr>
                                    <tr><th>KM Out (New):</th><td><strong><?= $node['new_vehicle']['km_out'] ?? 0 ?> KM</strong></td></tr>
                                    <tr><th>Fuel Level Out:</th><td><strong><?= htmlspecialchars($node['new_vehicle']['fuel_level_out'] ?? 'N/A') ?></strong></td></tr>
                                    <tr><th>Date Out (New):</th><td><?= htmlspecialchars($node['new_vehicle']['dt_out'] ?? 'N/A') ?></td></tr>
                                </table>
                            </div>
                        </div>

                        <!-- Staff Info & Signature -->
                        <div class="row g-3 align-items-center bg-white p-2 border rounded">
                            <div class="col-md-6">
                                <strong>Responsible Staff Name:</strong> <?= htmlspecialchars($node['staff_name'] ?? 'N/A') ?>
                            </div>
                            <div class="col-md-6 text-end">
                                <strong>Staff Signature:</strong>
                                <?php if (!empty($node['staff_signature'])): ?>
                                    <img src="<?= htmlspecialchars($node['staff_signature']) ?>" class="sign-img ms-2">
                                <?php else: ?>
                                    <span class="text-muted fst-italic">Not Captured</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Financial Ledger & Balances -->
    <div class="section-card">
        <div class="section-title"><i class="ri-money-dollar-circle-line me-1"></i> Financial Ledger & Balances</div>
        <div class="section-body">
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Transaction Type</th>
                            <th>Description</th>
                            <th class="text-end">Debit (BHD)</th>
                            <th class="text-end">Credit (BHD)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ledgerEntries)): ?>
                            <tr><td colspan="6" class="text-center text-muted fst-italic">No ledger transactions found</td></tr>
                        <?php else: ?>
                            <?php foreach ($ledgerEntries as $i => $le): ?>
                                <tr>
                                    <td><?= ($i + 1) ?></td>
                                    <td><?= htmlspecialchars($le['trans_date'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($le['trans_type'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($le['description'] ?? '') ?></td>
                                    <td class="text-end text-danger"><?= number_format(floatval($le['debit'] ?? 0), 3) ?></td>
                                    <td class="text-end text-success"><?= number_format(floatval($le['credit'] ?? 0), 3) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="4" class="text-end">Totals:</td>
                            <td class="text-end text-danger"><?= number_format($totDebit, 3) ?> BHD</td>
                            <td class="text-end text-success"><?= number_format($totCredit, 3) ?> BHD</td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-end">Outstanding Net Balance:</td>
                            <td colspan="2" class="text-end fs-6 <?= $balance > 0 ? 'text-danger' : 'text-success' ?>"><?= number_format($balance, 3) ?> BHD</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    <?= renderPrintFooterHtml($printSettings) ?>
</div>

</body>
</html>
