<?php
session_start();
error_reporting(0);
ini_set('display_errors', 0);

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
if (!class_exists('CommonPDOModel')) {
    require_once ROOT_PATH . '/model/common/pdoCommonFunctions.php';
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

$companyId = trim((string)($_GET['company_id'] ?? 'all'));
$fromDate  = trim((string)($_GET['from_date'] ?? date('Y-m-d')));
$toDate    = trim((string)($_GET['to_date'] ?? date('Y-m-d')));
$status    = trim((string)($_GET['status'] ?? 'All'));

$whereConds  = ["1=1"];
$params      = [];
$psCompanyId = intval($_SESSION['company_id'] ?? 1);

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

if ($status !== '' && strtolower($status) !== 'all') {
    $statusLow = strtolower($status);
    if ($statusLow === 'closed' || $statusLow === 'returned') {
        $whereConds[] = "LOWER(COALESCE(c.agreement_status, '')) IN ('returned', 'closed')";
    } else {
        $whereConds[] = "LOWER(COALESCE(c.agreement_status, '')) = :ag_status";
        $params[':ag_status'] = $statusLow;
    }
}

if ($fromDate !== '' && $toDate !== '') {
    $statusLow = strtolower($status);
    if ($statusLow === 'closed' || $statusLow === 'returned') {
        $whereConds[] = "DATE(COALESCE(c.return_date, c.agreement_date)) BETWEEN :from_dt1 AND :to_dt1";
        $params[':from_dt1'] = $fromDate;
        $params[':to_dt1']   = $toDate;
    } elseif ($statusLow === 'extended') {
        $whereConds[] = "DATE(COALESCE(c.extend_date, c.agreement_date)) BETWEEN :from_dt1 AND :to_dt1";
        $params[':from_dt1'] = $fromDate;
        $params[':to_dt1']   = $toDate;
    } elseif ($statusLow !== '' && $statusLow !== 'all') {
        $whereConds[] = "(DATE(c.agreement_date) BETWEEN :from_dt1 AND :to_dt1 OR DATE(c.service_start_date_time) BETWEEN :from_dt2 AND :to_dt2)";
        $params[':from_dt1'] = $fromDate;
        $params[':to_dt1']   = $toDate;
        $params[':from_dt2'] = $fromDate;
        $params[':to_dt2']   = $toDate;
    } else {
        $whereConds[] = "(
            (LOWER(COALESCE(c.agreement_status, '')) IN ('returned', 'closed') AND DATE(COALESCE(c.return_date, c.agreement_date)) BETWEEN :from_dt1 AND :to_dt1)
            OR (LOWER(COALESCE(c.agreement_status, '')) = 'extended' AND DATE(COALESCE(c.extend_date, c.agreement_date)) BETWEEN :from_dt2 AND :to_dt2)
            OR (LOWER(COALESCE(c.agreement_status, '')) NOT IN ('returned', 'closed', 'extended') AND (DATE(c.agreement_date) BETWEEN :from_dt3 AND :to_dt3 OR DATE(c.service_start_date_time) BETWEEN :from_dt4 AND :to_dt4))
        )";
        $params[':from_dt1'] = $fromDate;
        $params[':to_dt1']   = $toDate;
        $params[':from_dt2'] = $fromDate;
        $params[':to_dt2']   = $toDate;
        $params[':from_dt3'] = $fromDate;
        $params[':to_dt3']   = $toDate;
        $params[':from_dt4'] = $fromDate;
        $params[':to_dt4']   = $toDate;
    }
}

$whereSql = implode(' AND ', $whereConds);
$sql = "SELECT c.ids,
               c.company_id,
               comp.company_name,
               c.agreement_no,
               DATE_FORMAT(c.agreement_date, '%d/%m/%Y') AS agreement_dt_fmt,
               DATE_FORMAT(c.extend_date, '%d/%m/%Y') AS extend_dt_fmt,
               DATE_FORMAT(c.return_date, '%d/%m/%Y') AS return_dt_fmt,
               DATE_FORMAT(c.service_start_date_time, '%d/%m/%Y') AS start_dt_formatted,
               c.agreement_status,
               c.vehicle_no,
               c.customer_name,
               c.customer_details,
               c.vechile_details,
               c.contract_details_json,
               cust.customer_name AS cd_name,
               cust.customer_mobile AS cd_mobile,
               cust.customer_type AS cd_cust_type,
               ca.account_name AS cd_account_name,
               tb.brand_name AS make_name,
               mdl.modal_name AS model_name
        FROM tbl_vehicle_rentout_contracts c
        LEFT JOIN tbl_company comp ON comp.ids = c.company_id
        LEFT JOIN customer_details cust ON cust.customer_id = c.customer_code
        LEFT JOIN tbl_customer_accounts ca ON ca.ids = cust.customer_account_id
        LEFT JOIN tbl_vehicles tv ON tv.ids = c.vehicle_id
        LEFT JOIN tbl_vehicle_brand tb ON tb.ids = tv.brand_id
        LEFT JOIN tbl_vehicle_model mdl ON mdl.ids = COALESCE(tv.model_id, c.vehicle_model_id)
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

class AA_Agreement_Status_Report_PDF extends TCPDF {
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
        $this->SetFont('helvetica', 'B', 12);
        $this->SetDrawColor($accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $this->SetLineWidth(0.45);
        $titleW = 92;
        $this->SetXY(($pageWidth - $titleW) / 2, 9);
        $this->Cell($titleW, 7, 'AGREEMENT STATUS REPORT', 'B', 1, 'C');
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

$pdf = new AA_Agreement_Status_Report_PDF('L', 'mm', 'A4', true, 'UTF-8', false);
$pdf->printSettings = $printSettings;
$pdf->filterSubtitle = "From: {$fromDisp}  To: {$toDisp}  |  Status: " . strtoupper($status ?: 'ALL');
$pdf->SetCreator('AA Car Rental');
$pdf->SetTitle('Agreement Status Report');
$pdf->SetMargins(10, 40, 10);
$pdf->SetAutoPageBreak(true, 18);
$pdf->AddPage();

$html = '<table cellpadding="5" cellspacing="0" border="0" style="width:100%; background-color:' . $tintHex . '; border:1px solid #d5dbe8; margin-bottom:8px;">
    <tr>
        <td style="width:25%; font-size:9pt;"><strong>From:</strong> ' . htmlspecialchars($fromDisp) . '</td>
        <td style="width:25%; font-size:9pt;"><strong>To:</strong> ' . htmlspecialchars($toDisp) . '</td>
        <td style="width:25%; font-size:9pt;"><strong>Status:</strong> ' . htmlspecialchars(strtoupper($status ?: 'ALL')) . '</td>
        <td style="width:25%; font-size:9pt;"><strong>Total Count:</strong> ' . count($rows) . '</td>
    </tr>
</table>';

$html .= '<table cellpadding="4" cellspacing="0" border="1" style="width:100%; border-collapse:collapse; border-color:#d8dee9; font-size:8pt;">
    <thead>
        <tr style="background-color:' . $accentHex . '; color:#ffffff; font-weight:bold;">
            <th style="width:3%; text-align:center;">#</th>
            <th style="width:13%;">RA#</th>
            <th style="width:7%;">Reg.No</th>
            <th style="width:15%;">Customer Name</th>
            <th style="width:8%;">Start Dt.</th>
            <th style="width:8%;">Mobile#</th>
            <th style="width:7%;">Rent Type</th>
            <th style="width:7%;">Status</th>
            <th style="width:10%;">Status Date</th>
            <th style="width:6%;">Make</th>
            <th style="width:7%;">Model</th>
            <th style="width:9%;">Cust.Type</th>
        </tr>
    </thead>
    <tbody>';

if (empty($rows)) {
    $html .= '<tr><td colspan="12" style="text-align:center; padding:12px; color:#666;">No agreements found for the selected criteria.</td></tr>';
} else {
    $i = 1;
    foreach ($rows as $row) {
        $bg = ($i % 2 === 0) ? '#f9fafc' : '#ffffff';
        $custDetails = !empty($row['customer_details']) ? (json_decode($row['customer_details'], true) ?: []) : [];
        $vehDetails  = !empty($row['vechile_details']) ? (json_decode($row['vechile_details'], true) ?: []) : [];
        $conDetails  = !empty($row['contract_details_json']) ? (json_decode($row['contract_details_json'], true) ?: []) : [];

        $raNo      = htmlspecialchars($row['agreement_no'] ?? '-');
        $regNo     = htmlspecialchars($row['vehicle_no'] ?? ($vehDetails['veh_no'] ?? '-'));
        $custName  = trim((string)($row['cd_name'] ?? $row['customer_name'] ?? $custDetails['customer_name'] ?? ''));
        $custName  = htmlspecialchars($custName !== '' ? $custName : 'NOT SPECIFIED');
        $startDt   = htmlspecialchars($row['start_dt_formatted'] ?: '-');
        $mobile    = trim((string)($row['cd_mobile'] ?? $custDetails['customer_mobile'] ?? ''));
        $mobile    = htmlspecialchars($mobile !== '' ? $mobile : '00');
        $rentType  = htmlspecialchars(strtoupper(trim((string)($conDetails['rate_type'] ?? $conDetails['rate_type_id'] ?? '-'))) ?: '-');
        $agStatusRaw = trim((string)($row['agreement_status'] ?? 'Rentout'));
        $agStatusLow = strtolower($agStatusRaw);
        if ($agStatusLow === 'closed' || $agStatusLow === 'returned') {
            $stDt = ($row['return_dt_fmt'] ?: ($row['agreement_dt_fmt'] ?: '-'));
            $stLbl = 'Returned';
        } elseif ($agStatusLow === 'extended') {
            $stDt = ($row['extend_dt_fmt'] ?: ($row['agreement_dt_fmt'] ?: '-'));
            $stLbl = 'Extended';
        } else {
            $stDt = ($row['agreement_dt_fmt'] ?: ($row['start_dt_formatted'] ?: '-'));
            $stLbl = 'Agreement';
        }
        $agStatus  = htmlspecialchars(strtoupper($agStatusRaw));
        $statusDateCell = '<strong>' . htmlspecialchars($stDt) . '</strong><br/><span style="color:#64748b;">' . htmlspecialchars($stLbl) . '</span>';
        $make      = htmlspecialchars(strtoupper(trim((string)($row['make_name'] ?? $vehDetails['brand_name'] ?? '-'))) ?: '-');
        $model     = htmlspecialchars(strtoupper(trim((string)($row['model_name'] ?? $vehDetails['model_name'] ?? '-'))) ?: '-');
        $custType  = trim((string)($row['cd_account_name'] ?? $row['cd_cust_type'] ?? ''));
        $custType  = htmlspecialchars(strtoupper($custType !== '' ? $custType : 'WALK-IN'));

        $html .= '<tr nobr="true" style="background-color:' . $bg . ';">
            <td style="width:3%; text-align:center;">' . $i . '</td>
            <td style="width:13%; white-space:nowrap;"><strong>' . $raNo . '</strong></td>
            <td style="width:7%;">' . $regNo . '</td>
            <td style="width:15%;">' . $custName . '</td>
            <td style="width:8%;">' . $startDt . '</td>
            <td style="width:8%;">' . $mobile . '</td>
            <td style="width:7%;">' . $rentType . '</td>
            <td style="width:7%;">' . $agStatus . '</td>
            <td style="width:10%; background-color:' . $tintHex . ';">' . $statusDateCell . '</td>
            <td style="width:6%;">' . $make . '</td>
            <td style="width:7%;">' . $model . '</td>
            <td style="width:9%;">' . $custType . '</td>
        </tr>';
        $i++;
    }
}
$html .= '</tbody></table>';

$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('Agreement_Status_Report_' . date('Ymd_His') . '.pdf', 'I');
