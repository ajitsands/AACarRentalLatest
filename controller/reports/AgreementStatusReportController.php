<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!class_exists('ClassDatabaseConnection')) {
    require_once ROOT_PATH . '/model/db_connection/pdo_db_connection.php';
}
if (!class_exists('CommonPDOModel')) {
    require_once ROOT_PATH . '/model/common/pdoCommonFunctions.php';
}

class AgreementStatusReportController {
    private $varPDOModelObj;
    private $data = [];

    public function __construct() {
        $this->varPDOModelObj = new CommonPDOModel();
        $raw = file_get_contents("php://input");
        if ($raw) {
            $this->data = json_decode($raw, true) ?: [];
        } else {
            $this->data = $_REQUEST;
        }
        $this->handleRequest();
    }

    private function getUserAllowedCompanyIds() {
        $isSuperAdmin = (!empty($_SESSION['is_super_admin'])) || (($_SESSION['user_role_name'] ?? '') === 'Super Admin') || (($_SESSION['user_role_id'] ?? 0) == 3);
        $userCompanyIds = [];
        if (!empty($_SESSION['company_id'])) {
            $userCompanyIds[] = strval($_SESSION['company_id']);
        }
        if (!empty($_SESSION['company_json'])) {
            $cArr = is_string($_SESSION['company_json']) ? json_decode($_SESSION['company_json'], true) : $_SESSION['company_json'];
            if (is_array($cArr)) {
                foreach ($cArr as $c) {
                    if (!empty($c['ids'])) {
                        $userCompanyIds[] = strval($c['ids']);
                    }
                }
            }
        }
        $userCompanyIds = array_values(array_unique($userCompanyIds));
        return [
            'isSuperAdmin'  => $isSuperAdmin,
            'companyIds'    => $userCompanyIds,
            'companyIdsStr' => !empty($userCompanyIds) ? implode(',', array_map('intval', $userCompanyIds)) : '1'
        ];
    }

    private function handleRequest() {
        $action = $this->data['action'] ?? 'list';
        switch ($action) {
            case 'list':
                $this->listAgreements();
                break;
            default:
                echo json_encode(['status' => false, 'message' => 'Invalid action']);
                break;
        }
    }

    private function listAgreements() {
        try {
            $companyId = trim((string)($this->data['company_id'] ?? 'all'));
            $fromDate  = trim((string)($this->data['from_date'] ?? date('Y-m-d')));
            $toDate    = trim((string)($this->data['to_date'] ?? date('Y-m-d')));
            $status    = trim((string)($this->data['status'] ?? 'All'));

            $whereConds = ["1=1"];
            $params     = [];

            $accessInfo    = $this->getUserAllowedCompanyIds();
            $isSuperAdmin  = $accessInfo['isSuperAdmin'];
            $companyIdsStr = $accessInfo['companyIdsStr'];

            if ($companyId !== '' && strtolower($companyId) !== 'all') {
                $cId = intval($companyId);
                if ($isSuperAdmin || in_array(strval($cId), $accessInfo['companyIds'])) {
                    $whereConds[] = "c.company_id = :comp_id";
                    $params[':comp_id'] = $cId;
                } else {
                    $whereConds[] = "c.company_id IN ($companyIdsStr)";
                }
            } elseif (!$isSuperAdmin) {
                $whereConds[] = "c.company_id IN ($companyIdsStr)";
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
                           c.agreement_date,
                           DATE_FORMAT(c.agreement_date, '%d/%m/%Y') AS agreement_dt_fmt,
                           DATE_FORMAT(c.extend_date, '%d/%m/%Y') AS extend_dt_fmt,
                           DATE_FORMAT(c.return_date, '%d/%m/%Y') AS return_dt_fmt,
                           c.service_start_date_time,
                           DATE_FORMAT(c.service_start_date_time, '%d/%m/%Y') AS start_dt_formatted,
                           c.service_end_date_time,
                           c.return_date,
                           c.agreement_status,
                           c.vehicle_id,
                           c.vehicle_no,
                           c.vehicle_model_id,
                           c.customer_code,
                           c.customer_name,
                           c.customer_details,
                           c.vechile_details,
                           c.contract_details_json,
                           cust.customer_name AS cd_name,
                           cust.customer_mobile AS cd_mobile,
                           cust.customer_cr_cpr AS cd_cpr,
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

            $stmt = $this->varPDOModelObj->selectexecuteQuery($sql, $params);
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

            $result = [];
            foreach ($rows as $row) {
                $custDetails = !empty($row['customer_details']) ? (json_decode($row['customer_details'], true) ?: []) : [];
                $vehDetails  = !empty($row['vechile_details']) ? (json_decode($row['vechile_details'], true) ?: []) : [];
                $conDetails  = !empty($row['contract_details_json']) ? (json_decode($row['contract_details_json'], true) ?: []) : [];

                $custName = trim((string)($row['cd_name'] ?? $row['customer_name'] ?? $custDetails['customer_name'] ?? ''));
                if ($custName === '') $custName = 'NOT SPECIFIED';

                $mobile = trim((string)($row['cd_mobile'] ?? $custDetails['customer_mobile'] ?? ''));
                if ($mobile === '') $mobile = '00';

                $rentType = strtoupper(trim((string)($conDetails['rate_type'] ?? $conDetails['rate_type_id'] ?? '-')));
                $makeName = strtoupper(trim((string)($row['make_name'] ?? $vehDetails['brand_name'] ?? '-')));
                $modelName = strtoupper(trim((string)($row['model_name'] ?? $vehDetails['model_name'] ?? '-')));

                $custType = trim((string)($row['cd_account_name'] ?? $row['cd_cust_type'] ?? ''));
                if ($custType === '') $custType = 'WALK-IN';
                $custType = strtoupper($custType);

                $agStatusRaw = trim((string)($row['agreement_status'] ?? 'Rentout'));
                $agStatusLow = strtolower($agStatusRaw);
                if ($agStatusLow === 'closed' || $agStatusLow === 'returned') {
                    $statusDate      = $row['return_dt_fmt'] ?: ($row['agreement_dt_fmt'] ?: '-');
                    $statusDateLabel = 'Returned';
                } elseif ($agStatusLow === 'extended') {
                    $statusDate      = $row['extend_dt_fmt'] ?: ($row['agreement_dt_fmt'] ?: '-');
                    $statusDateLabel = 'Extended';
                } else {
                    $statusDate      = $row['agreement_dt_fmt'] ?: ($row['start_dt_formatted'] ?: '-');
                    $statusDateLabel = 'Agreement';
                }

                $result[] = [
                    'ids'               => $row['ids'],
                    'company_id'        => $row['company_id'],
                    'company_name'      => $row['company_name'] ?? 'AA Car Rental',
                    'ra_no'             => $row['agreement_no'] ?? '',
                    'reg_no'            => $row['vehicle_no'] ?? ($vehDetails['veh_no'] ?? ''),
                    'customer_name'     => $custName,
                    'customer_code'     => $row['customer_code'] ?? '',
                    'customer_cpr'      => $row['cd_cpr'] ?? '',
                    'vehicle_id'        => $row['vehicle_id'] ?? '',
                    'model_id'          => $row['vehicle_model_id'] ?? '',
                    'start_dt'          => $row['start_dt_formatted'] ?: '-',
                    'mobile'            => $mobile,
                    'rent_type'         => $rentType ?: '-',
                    'status'            => $agStatusRaw,
                    'status_date'       => $statusDate,
                    'status_date_label' => $statusDateLabel,
                    'agreement_dt'      => $row['agreement_dt_fmt'] ?: '-',
                    'extend_dt'         => $row['extend_dt_fmt'] ?: '',
                    'return_dt'         => $row['return_dt_fmt'] ?: '',
                    'make'              => $makeName ?: '-',
                    'model'             => $modelName ?: '-',
                    'cust_type'         => $custType
                ];
            }

            echo json_encode(['status' => true, 'data' => $result]);
        } catch (Exception $e) {
            echo json_encode(['status' => false, 'message' => $e->getMessage(), 'data' => []]);
        }
    }
}

new AgreementStatusReportController();
