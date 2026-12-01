<?php
// ini_set('display_errors', 1);
// error_reporting(E_ALL);
header('Content-Type: application/json');
$db = new ClassDatabaseConnection();
$pdo = $db->pdo;

$term = trim((string)($_GET['term'] ?? ''));
$companyId = trim((string)($_GET['company_id'] ?? ''));
$customerCode = trim((string)($_GET['customer_code'] ?? ''));

$where = ["q.quotation_status = 'Approved'", "COALESCE(q.draft, 'No') = 'No'"];
$params = [];

if ($companyId !== '' && strtolower($companyId) !== 'all' && is_numeric($companyId)) {
    $where[] = "q.company_id = :company_id";
    $params[':company_id'] = (int)$companyId;
}
if ($customerCode !== '') {
    $where[] = "q.customer_code = :customer_code";
    $params[':customer_code'] = $customerCode;
}
if ($term !== '') {
    $where[] = "(q.quotation_no LIKE :term1 OR q.customer_name LIKE :term2 OR q.customer_cpr_cr LIKE :term3)";
    $params[':term1'] = "%$term%";
    $params[':term2'] = "%$term%";
    $params[':term3'] = "%$term%";
}

$sql = "SELECT q.id, q.quotation_no, q.customer_code, q.customer_name, q.attention,
               DATE_FORMAT(q.quotation_date, '%d %b %Y') AS quotation_date_fmt,
               q.grand_total, q.company_id
        FROM quotations q
        WHERE " . implode(' AND ', $where) . "
        ORDER BY q.quotation_date DESC, q.id DESC
        LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);