<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(dirname(__DIR__)));
}

include_once(ROOT_PATH . '/model/db_connection/pdo_db_connection.php');
include_once(ROOT_PATH . '/model/common/pdoCommonFunctions.php');

class FundFlowController {
    private $varPDOModelObj;

    public function __construct() {
        $this->varPDOModelObj = new CommonPDOModel();
    }

    public function handleRequest() {
        $action = $_GET['action'] ?? $_POST['action'] ?? '';
        switch ($action) {
            case 'GetMonthlySummary':
                $this->getMonthlySummary();
                break;
            case 'GetMonthlyDetails':
                $this->getMonthlyDetails();
                break;
            case 'GetOverdueDetails':
                $this->getOverdueDetails();
                break;
            default:
                echo json_encode(['status' => false, 'message' => 'Invalid Action']);
                break;
        }
    }

    private function getAllowedCompanyIds() {
        $userCompanyJson = isset($_SESSION['company_json']) ? json_decode($_SESSION['company_json'], true) : [];
        $allowed = [];
        if (is_array($userCompanyJson)) {
            foreach ($userCompanyJson as $uc) {
                if (isset($uc['ids'])) {
                    $allowed[] = (int)$uc['ids'];
                }
            }
        }
        return $allowed;
    }

    private function buildCompanyFilter($colExpr, $reqCompanyId, &$params) {
        $allowed = $this->getAllowedCompanyIds();
        if (!empty($reqCompanyId) && strtolower((string)$reqCompanyId) !== 'all') {
            $cid = (int)$reqCompanyId;
            if (!empty($allowed) && !in_array($cid, $allowed, true)) {
                return " AND 1 = 0";
            }
            $params[] = $cid;
            return " AND {$colExpr} = ?";
        }
        if (!empty($allowed)) {
            $placeholders = implode(',', array_fill(0, count($allowed), '?'));
            $params = array_merge($params, $allowed);
            return " AND {$colExpr} IN ($placeholders)";
        }
        return "";
    }

    private function getMonthlySummary() {
        $pdo = $this->varPDOModelObj->varDBPDO;
        $reqCompanyId = $_GET['company_id'] ?? 'All';
        $start = $_GET['start_date'] ?? date('Y-01-01');
        $end = $_GET['end_date'] ?? date('Y-12-31');

        $targetDateSql = "CASE WHEN l.payment_method = 'Cheque' THEN COALESCE(l.cheque_date, l.trans_date) ELSE l.trans_date END";
        $compExpr = "COALESCE(NULLIF(l.company_id, 0), vc.company_id)";

        $params1 = [$start, $end];
        $whereComp1 = $this->buildCompanyFilter($compExpr, $reqCompanyId, $params1);

        // 1. Monthly Ledger Summary (normalized payment modes + COALESCE cheque_status)
        $sql = "SELECT 
                    DATE_FORMAT($targetDateSql, '%Y-%m') AS month_key,
                    DATE_FORMAT($targetDateSql, '%b %Y') AS month_name,
                    SUM(COALESCE(l.debit, 0)) AS total_debit,
                    SUM(CASE WHEN LOWER(TRIM(COALESCE(l.payment_method, ''))) = 'cash' THEN COALESCE(l.credit, 0) ELSE 0 END) AS cash_credit,
                    SUM(CASE WHEN REPLACE(LOWER(TRIM(COALESCE(l.payment_method, ''))), ' ', '') = 'banktransfer' THEN COALESCE(l.credit, 0) ELSE 0 END) AS bank_transfer_credit,
                    SUM(CASE WHEN LOWER(TRIM(COALESCE(l.payment_method, ''))) IN ('card', 'credit card', 'benefit', 'benefit pay') THEN COALESCE(l.credit, 0) ELSE 0 END) AS card_credit,
                    SUM(CASE WHEN LOWER(TRIM(COALESCE(l.payment_method, ''))) NOT IN ('cash', 'bank transfer', 'banktransfer', 'card', 'credit card', 'benefit', 'benefit pay', 'cheque', 'n/a', '') THEN COALESCE(l.credit, 0) ELSE 0 END) AS other_payment_credit,
                    SUM(CASE WHEN l.payment_method = 'Cheque' AND COALESCE(NULLIF(l.cheque_status, ''), 'Pending') = 'Collected' THEN COALESCE(l.credit, 0) ELSE 0 END) AS collected_cheques,
                    SUM(CASE WHEN l.payment_method = 'Cheque' AND COALESCE(NULLIF(l.cheque_status, ''), 'Pending') = 'Pending' THEN COALESCE(l.credit, 0) ELSE 0 END) AS pending_cheques,
                    SUM(CASE WHEN l.payment_method = 'Cheque' AND COALESCE(NULLIF(l.cheque_status, ''), 'Pending') = 'Bounced' THEN COALESCE(l.credit, 0) ELSE 0 END) AS bounced_cheques
                FROM tbl_customer_ledger l
                LEFT JOIN tbl_vehicle_rentout_contracts vc ON vc.ids = l.contract_ids
                WHERE $targetDateSql BETWEEN ? AND ? $whereComp1
                GROUP BY month_key, month_name
                ORDER BY month_key ASC";
        $stmt1 = $pdo->prepare($sql);
        $stmt1->execute($params1);
        $monthlyRows = $stmt1->fetchAll(PDO::FETCH_ASSOC);

        // 2. Outflows: Expense Vouchers (draft = 'No') + Approved Refunds
        $expenseByMonth = [];
        try {
            $paramsEv = [$start, $end];
            $whereCompEv = $this->buildCompanyFilter('ev.company_id', $reqCompanyId, $paramsEv);
            $sqlEv = "SELECT DATE_FORMAT(ev.expensevoucher_date, '%Y-%m') AS month_key,
                             DATE_FORMAT(ev.expensevoucher_date, '%b %Y') AS month_name,
                             SUM(COALESCE(ev.grand_total, 0)) AS total_expense
                      FROM expensevoucher ev
                      WHERE ev.draft = 'No' AND ev.expensevoucher_date BETWEEN ? AND ? $whereCompEv
                      GROUP BY month_key, month_name";
            $stmtEv = $pdo->prepare($sqlEv);
            $stmtEv->execute($paramsEv);
            foreach ($stmtEv->fetchAll(PDO::FETCH_ASSOC) as $er) {
                $expenseByMonth[$er['month_key']] = $er;
            }
        } catch (\Exception $e) {}

        $refundByMonth = [];
        try {
            $paramsRf = [$start, $end];
            $whereCompRf = $this->buildCompanyFilter('comp.ids', $reqCompanyId, $paramsRf);
            $sqlRf = "SELECT DATE_FORMAT(r.`date`, '%Y-%m') AS month_key,
                             DATE_FORMAT(r.`date`, '%b %Y') AS month_name,
                             SUM(COALESCE(r.amount, 0)) AS total_refund
                      FROM tbl_refund_requests r
                      LEFT JOIN tbl_company comp ON SUBSTRING_INDEX(r.refund_no, '/', 1) = comp.company_code
                      WHERE r.status = 'Approved' AND r.`date` BETWEEN ? AND ? $whereCompRf
                      GROUP BY month_key, month_name";
            $stmtRf = $pdo->prepare($sqlRf);
            $stmtRf->execute($paramsRf);
            foreach ($stmtRf->fetchAll(PDO::FETCH_ASSOC) as $rr) {
                $refundByMonth[$rr['month_key']] = $rr;
            }
        } catch (\Exception $e) {}

        // Merge outflows into monthly timeline
        $mergedMap = [];
        foreach ($monthlyRows as $m) {
            $mk = $m['month_key'];
            $m['expense_outflow'] = (float)($expenseByMonth[$mk]['total_expense'] ?? 0);
            $m['refund_outflow'] = (float)($refundByMonth[$mk]['total_refund'] ?? 0);
            $mergedMap[$mk] = $m;
        }
        foreach ($expenseByMonth as $mk => $er) {
            if (!isset($mergedMap[$mk])) {
                $mergedMap[$mk] = [
                    'month_key' => $mk,
                    'month_name' => $er['month_name'],
                    'total_debit' => 0, 'cash_credit' => 0, 'bank_transfer_credit' => 0,
                    'card_credit' => 0, 'other_payment_credit' => 0,
                    'collected_cheques' => 0, 'pending_cheques' => 0, 'bounced_cheques' => 0,
                    'expense_outflow' => (float)$er['total_expense'],
                    'refund_outflow' => (float)($refundByMonth[$mk]['total_refund'] ?? 0),
                ];
            }
        }
        foreach ($refundByMonth as $mk => $rr) {
            if (!isset($mergedMap[$mk])) {
                $mergedMap[$mk] = [
                    'month_key' => $mk,
                    'month_name' => $rr['month_name'],
                    'total_debit' => 0, 'cash_credit' => 0, 'bank_transfer_credit' => 0,
                    'card_credit' => 0, 'other_payment_credit' => 0,
                    'collected_cheques' => 0, 'pending_cheques' => 0, 'bounced_cheques' => 0,
                    'expense_outflow' => 0,
                    'refund_outflow' => (float)$rr['total_refund'],
                ];
            }
        }
        ksort($mergedMap);

        // 3. Overdue Pending Cheques before start_date
        $paramsOv = [$start];
        $whereCompOv = $this->buildCompanyFilter($compExpr, $reqCompanyId, $paramsOv);
        $sqlOverdue = "SELECT SUM(COALESCE(l.credit, 0)) AS total_pending
                       FROM tbl_customer_ledger l
                       LEFT JOIN tbl_vehicle_rentout_contracts vc ON vc.ids = l.contract_ids
                       WHERE l.payment_method = 'Cheque'
                         AND COALESCE(NULLIF(l.cheque_status, ''), 'Pending') = 'Pending'
                         AND $targetDateSql < ? $whereCompOv";
        $stmtOv = $pdo->prepare($sqlOverdue);
        $stmtOv->execute($paramsOv);
        $overdueTotal = (float)($stmtOv->fetchColumn() ?: 0);

        echo json_encode([
            'status' => true,
            'data' => array_values($mergedMap),
            'overdue' => $overdueTotal
        ]);
    }

    private function getMonthlyDetails() {
        $pdo = $this->varPDOModelObj->varDBPDO;
        $reqCompanyId = $_GET['company_id'] ?? 'All';
        $month = $_GET['month'] ?? '';
        $targetDateSql = "CASE WHEN l.payment_method = 'Cheque' THEN COALESCE(l.cheque_date, l.trans_date) ELSE l.trans_date END";
        $compExpr = "COALESCE(NULLIF(l.company_id, 0), vc.company_id)";

        $params = [$month];
        $whereComp = $this->buildCompanyFilter($compExpr, $reqCompanyId, $params);

        $sql = "SELECT 
                    c.customer_name,
                    c.customer_mobile,
                    SUM(COALESCE(l.debit, 0) - (CASE WHEN l.payment_method != 'Cheque' OR COALESCE(NULLIF(l.cheque_status, ''), 'Pending') = 'Collected' THEN COALESCE(l.credit, 0) ELSE 0 END)) AS balance,
                    SUM(CASE WHEN l.payment_method = 'Cheque' AND COALESCE(NULLIF(l.cheque_status, ''), 'Pending') = 'Pending' THEN COALESCE(l.credit, 0) ELSE 0 END) AS pending_cheque_amount
                FROM tbl_customer_ledger l
                JOIN customer_details c ON (l.customer_code = c.customer_id OR l.customer_code = c.ids)
                LEFT JOIN tbl_vehicle_rentout_contracts vc ON vc.ids = l.contract_ids
                WHERE DATE_FORMAT($targetDateSql, '%Y-%m') = ? $whereComp
                GROUP BY c.customer_id, c.customer_name, c.customer_mobile
                HAVING balance != 0 OR pending_cheque_amount != 0
                ORDER BY balance DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['status' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    private function getOverdueDetails() {
        $pdo = $this->varPDOModelObj->varDBPDO;
        $reqCompanyId = $_GET['company_id'] ?? 'All';
        $start = $_GET['start_date'] ?? date('Y-m-d');
        $targetDateSql = "CASE WHEN l.payment_method = 'Cheque' THEN COALESCE(l.cheque_date, l.trans_date) ELSE l.trans_date END";
        $compExpr = "COALESCE(NULLIF(l.company_id, 0), vc.company_id)";

        $params = [$start];
        $whereComp = $this->buildCompanyFilter($compExpr, $reqCompanyId, $params);

        $sql = "SELECT 
                    l.ids,
                    COALESCE(NULLIF(l.cheque_status, ''), 'Pending') AS cheque_status,
                    c.customer_name,
                    c.customer_mobile,
                    l.credit AS amount,
                    l.cheque_date,
                    l.ref_no,
                    b1.bank_name AS from_bank,
                    b2.bank_name AS to_bank,
                    comp.company_name,
                    comp.badge_bg_color,
                    comp.badge_text_color
                FROM tbl_customer_ledger l
                JOIN customer_details c ON (l.customer_code = c.customer_id OR l.customer_code = c.ids)
                LEFT JOIN tbl_banks b1 ON l.bank_id = b1.ids
                LEFT JOIN tbl_banks b2 ON l.company_bank_id = b2.ids
                LEFT JOIN tbl_vehicle_rentout_contracts vc ON vc.ids = l.contract_ids
                LEFT JOIN tbl_company comp ON comp.ids = $compExpr
                WHERE l.payment_method = 'Cheque' 
                  AND COALESCE(NULLIF(l.cheque_status, ''), 'Pending') = 'Pending'
                  AND $targetDateSql < ? $whereComp
                ORDER BY l.cheque_date DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['status' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }
}

$controller = new FundFlowController();
$controller->handleRequest();
