<?php
// ini_set('display_errors', 1);
// error_reporting(E_ALL);
header('Content-Type: application/json');
$db = new ClassDatabaseConnection();
$pdo = $db->pdo;

$ids = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT id, quotation_no, company_id, customer_code, customer_name,
                              DATE_FORMAT(quotation_date, '%d %b %Y') AS qtnformatted_date,
                              customer_phone, customer_email, customer_address, attention,
                              items, customer_cpr_cr AS customer_cr_cpr, grand_total
                       FROM quotations
                       WHERE quotation_status = 'Approved'
                         AND COALESCE(draft, 'No') = 'No'
                         AND id = :ids
                       LIMIT 1");

$stmt->execute([':ids' => $ids]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);