<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(0);
class InvocieController
{
    var $varPDOModelObj;
    public $json, $actionevents;
    public $params = array();

    public $userId, $name, $role_id, $role_name, $username, $password, $id;
    public $email, $phoneNumber, $companies, $image, $createdDate, $ReturnData, $userStatus, $t_c_name, $terms_condition;
    public $invoice_id, $original_draft, $action_type, $save_type, $draft_flag,$customer_code, $customer_name, $customer_phone, $customer_email, $customer_address, $invoice_date, $invoice_due_date;
    public $items, $subtotal, $vat_total, $grand_total, $total_discount, $total_discount_amount, $after_discount_amount, $storage_company_id, $storage_company_name, $storage_username, $storage_userid;
    public $allItemSubtotal, $reference_number,$attentionValue, $doc_type, $draft, $invoice_number, $startDate, $endDate, $lpo_no, $qtn_ref_no, $transaction_no,$company_code,$customer_cpr_cr;
    public $company_id, $user_id, $company_name;
    function __construct()
    {
        $this->varPDOModelObj = new CommonPDOModel();

        
        // User fields
    
        $this->id = $_POST['id'] ?? null;
        
        $this->company_id = $_POST['company_id'] ?? $_SESSION['company_id'] ?? 1;
        $this->user_id = $_SESSION['user_id'] ?? 1;
        $this->actionevents = $_POST['action'] ?? null;
        date_default_timezone_set('Asia/Bahrain');
        $this->createdDate = date('Y-m-d H:i:s');
        
        $this->invoice_id = $_POST['invoice_id'] ?? null;
        $this->invoice_number = $_POST['invoice_number'] ?? null;
        
        $this->original_draft = $_POST['original_draft'] ?? null;
        $this->action_type = $_POST['action_type'] ?? null;
        $this->save_type = $_POST['save_type'] ?? null;
        if($this->save_type == "draft"){
            $this->doc_type = "QD";
            $this->draft_flag = "Yes";
        } else {
           $this->doc_type = "QT";
            $this->draft_flag = "No";
        }
        $this->customer_code = $_POST['customer_code'] ?? null;
        $this->customer_name = $_POST['customer_name'] ?? null;
        $this->customer_phone = $_POST['customer_phone'] ?? null;
        $this->customer_email = $_POST['customer_email'] ?? null;
         $this->customer_cpr_cr = $_POST['customer_cpr_cr'] ?? null;
        
        $this->customer_address = $_POST['customer_address'] ?? null;
        $this->invoice_date = !empty($_POST['invoice_date']) ? $_POST['invoice_date'] : null;
        $this->invoice_due_date = !empty($_POST['invoice_due_date']) ? $_POST['invoice_due_date'] : null;
        
        $this->items = $_POST['items'] ?? [];
        $this->subtotal = isset($_POST['subtotal']) && $_POST['subtotal'] !== '' ? floatval($_POST['subtotal']) : 0;
        $this->vat_total = isset($_POST['vat_total']) && $_POST['vat_total'] !== '' ? floatval($_POST['vat_total']) : 0;
        $this->grand_total = isset($_POST['grand_total']) && $_POST['grand_total'] !== '' ? floatval($_POST['grand_total']) : 0; 
        
        $this->total_discount = isset($_POST['total_discount']) && $_POST['total_discount'] !== '' ? floatval($_POST['total_discount']) : 0;
        $this->total_discount_amount = isset($_POST['total_discount_amount']) && $_POST['total_discount_amount'] !== '' ? floatval($_POST['total_discount_amount']) : 0;
        $this->after_discount_amount = isset($_POST['after_discount_amount']) && $_POST['after_discount_amount'] !== '' ? floatval($_POST['after_discount_amount']) : 0;
        $this->storage_company_id = $_POST['company_id'] ?? $_SESSION['company_id'] ?? 1;
        $this->storage_company_name = $_POST['company_name'] ?? $_SESSION['company_name'] ?? '';
        $this->storage_username = $_SESSION['user_name'] ?? '';
        $this->storage_userid = $_SESSION['user_id'] ?? 1;
        $this->company_code = $_POST['company_code'] ?? $_SESSION['company_code'] ?? 'AA';
        $this->allItemSubtotal = $_POST['allItemSubtotal'] ?? null;
        
        $this->reference_number  = $_POST['reference_number'] ?? null;
       // $this->itemNamesThroughPost = $_POST['items'];
        
      
        $this->attentionValue = $_POST['attentionValue'] ?? null;
        $this->termsContentValue = $_POST['termsContentValue'] ?? '';
        $this->customer_type = trim((string)($_POST['customer_type'] ?? ''));
        $this->customer_account = trim((string)($_POST['customer_account'] ?? ''));
        
        $this->lpo_no = $_POST['lpo_no'] ?? null;
        $this->qtn_ref_no = $_POST['qtn_ref_no'] ?? null;
        $this->transaction_no = $_POST['transaction_no'] ?? null;
        
        $this->draft = $_POST['draft'] ?? null;
        
        $this->startDate = !empty($_POST['startDate']) 
            ? date('Y-m-d', strtotime($_POST['startDate'])) 
            : date('Y-01-01');
        
        $this->endDate = !empty($_POST['endDate']) 
            ? date('Y-m-d', strtotime($_POST['endDate'])) 
            : date('Y-12-31');
        
        
        
       
    }

    function SQLArray()
    {
        $array = array();

       
        $array[8] = "SELECT * FROM invoices WHERE company_id = :company_ids and draft =:draft AND invoice_date BETWEEN :start_date AND :end_date order by id desc ";
        
        $this->params[8] = [
             ':company_ids' => $this->company_id,
             ':draft' => $this->draft,
             ':start_date'  => $this->startDate,
             ':end_date'    => $this->endDate
             
        ];
        
        $array[9] = "SELECT i.*, COALESCE(NULLIF(i.customer_type, ''), cd.customer_type) AS customer_type, COALESCE(NULLIF(i.customer_account, ''), ca.account_name) AS account_name FROM invoices i LEFT JOIN customer_details cd ON cd.customer_id = i.customer_code LEFT JOIN tbl_customer_accounts ca ON ca.ids = cd.customer_account_id WHERE i.id = :invoiceId ";
        
        $this->params[9] = [
             ':invoiceId' => $this->invoice_id
             
        ];
       
        return $array;
    }

    function DataRequest($action)
    {
        $var = $this->SQLArray();

        switch ($action) {

            
            case 'SaveInvocie':
                    try {
                        
                        $isUpdate = ($this->action_type === 'update' && !empty($this->invoice_id));
                
                        if ($isUpdate) {
                            
                              
                                
                            // Ensure terms, customer_type, customer_account columns exist on invoices table
                            try {
                                foreach ([
                                    'terms' => 'LONGTEXT NULL',
                                    'customer_type' => 'VARCHAR(100) NULL',
                                    'customer_account' => 'VARCHAR(255) NULL',
                                ] as $colName => $colDef) {
                                    $chkCol = $this->varPDOModelObj->selectexecuteQuery("SHOW COLUMNS FROM invoices LIKE '{$colName}'");
                                    if ($chkCol && $chkCol->rowCount() === 0) {
                                        $this->varPDOModelObj->executeQuery("ALTER TABLE invoices ADD COLUMN {$colName} {$colDef}");
                                    }
                                }
                            } catch (\Throwable $e) {}

                            $sqlUpdate = "UPDATE invoices SET
                                        customer_code = :customer_code,
                                        customer_name = :customer_name,
                                        invoice_date = :invoice_date,
                                        invoice_due_date = :invoice_due_date,
                                        customer_phone = :customer_phone,
                                        customer_email = :customer_email,
                                        customer_cpr_cr = :customer_cpr_cr,
                                        customer_address = :customer_address,
                                        items = :items,
                                        subtotal = :subtotal,
                                        vat_total = :vat_total,
                                        grand_total = :grand_total,
                                        draft = :draft,
                                        reference_number = :reference_number,
                                        total_discount = :total_discount,
                                        total_discount_amount = :total_discount_amount,
                                        after_discount_amount = :after_discount_amount,
                                        user_id = :user_id,
                                        user_name = :user_name,
                                        company_id = :company_id,
                                        company_name = :company_name,
                                        allItemSubtotal = :allItemSubtotal,
                                        attention = :attention,
                                        lpo_number = :lpo_number, 
                                        trn_no = :trn_no,
                                        quotation_ref_no = :quotation_ref_no,
                                        terms = :terms,
                                        customer_type = :customer_type,
                                        customer_account = :customer_account
                                    WHERE id = :invoice_id";
                            $updateParams = [
                                ':customer_code' => $this->customer_code,
                                ':customer_name' => $this->customer_name,
                                ':invoice_date' => $this->invoice_date,
                                ':invoice_due_date' => $this->invoice_due_date,
                                ':customer_phone' => $this->customer_phone,
                                ':customer_email' => $this->customer_email,
                                ':customer_cpr_cr' => $this->customer_cpr_cr,
                                ':customer_address' => $this->customer_address,
                                ':items' => json_encode($this->items),
                                ':subtotal' => $this->subtotal,
                                ':vat_total' => $this->vat_total,
                                ':grand_total' => $this->grand_total,
                                ':draft' => $this->draft_flag,
                                ':reference_number' => $this->reference_number,
                                ':total_discount' => $this->total_discount,
                                ':total_discount_amount' => $this->total_discount_amount,
                                ':after_discount_amount' => $this->after_discount_amount,
                                ':user_id' => $this->storage_userid,
                                ':user_name' => $this->storage_username,
                                ':company_id' => $this->storage_company_id,
                                ':company_name' => $this->storage_company_name,
                                ':allItemSubtotal' => $this->allItemSubtotal,
                                ':attention' => $this->attentionValue,
                                ':lpo_number' => $this->lpo_no,
                                ':trn_no' => $this->transaction_no,
                                ':quotation_ref_no' => $this->qtn_ref_no,
                                ':terms' => $this->termsContentValue,
                                ':customer_type' => $this->customer_type,
                                ':customer_account' => $this->customer_account,
                                ':invoice_id' => $this->invoice_id
                             ];
                             
                             $result =$this->varPDOModelObj->UpdateTable($sqlUpdate,$updateParams);
                             
                              echo json_encode([
                                "status"  => 'Success',
                                "msg_text"  => 'Updated successfully',
                                "message" =>  $this->invoice_number
                            ]);
                            
                           // echo "Quotation updated successfully.";
                        } else {
                            
                            $this->varPDOModelObj->Begin();
                           
                         
                            try {
                                foreach ([
                                    'terms' => 'LONGTEXT NULL',
                                    'customer_type' => 'VARCHAR(100) NULL',
                                    'customer_account' => 'VARCHAR(255) NULL',
                                ] as $colName => $colDef) {
                                    $chkCol = $this->varPDOModelObj->selectexecuteQuery("SHOW COLUMNS FROM invoices LIKE '{$colName}'");
                                    if ($chkCol && $chkCol->rowCount() === 0) {
                                        $this->varPDOModelObj->executeQuery("ALTER TABLE invoices ADD COLUMN {$colName} {$colDef}");
                                    }
                                }
                            } catch (\Throwable $e) {}

                            $invoiceNo=$this->generateInvoiceNo($this->varPDOModelObj,$this->invoice_date,$this->company_code);
                            $sqlInsert = "INSERT INTO invoices
                                    (invoice_no, invoice_date,invoice_due_date, customer_code,
                                     customer_name, customer_phone, customer_email,customer_cpr_cr, customer_address,
                                     items, subtotal, vat_total, grand_total, draft, reference_number,
                                     total_discount, total_discount_amount, after_discount_amount,
                                     user_id, user_name, company_id, company_name,
                                     allItemSubtotal, attention, lpo_number, trn_no, quotation_ref_no, terms, customer_type, customer_account)
                                    VALUES
                                    (:invoice_no, :invoice_date, :invoice_due_date, :customer_code,
                                     :customer_name, :customer_phone, :customer_email, :customer_cpr_cr, :customer_address,
                                     :items, :subtotal, :vat_total, :grand_total, :draft, :reference_number,
                                     :total_discount, :total_discount_amount, :after_discount_amount,
                                     :user_id, :user_name, :company_id, :company_name,
                                     :allItemSubtotal, :attention, :lpo_number, :trn_no, :quotation_ref_no, :terms, :customer_type, :customer_account)";
                            $insertParams = [
                                
                                ':invoice_no' => $invoiceNo,
                                ':invoice_date' => $this->invoice_date,
                                ':invoice_due_date' => $this->invoice_due_date,
                                ':customer_code' => $this->customer_code,
                                ':customer_name' => $this->customer_name,
                                ':customer_phone' => $this->customer_phone,
                                ':customer_email' => $this->customer_email,
                                 ':customer_cpr_cr' => $this->customer_cpr_cr,
                                ':customer_address' => $this->customer_address,
                                ':items' => json_encode($this->items),
                                ':subtotal' => $this->subtotal,
                                ':vat_total' => $this->vat_total,
                                ':grand_total' => $this->grand_total,
                                ':draft' => $this->draft_flag,
                                ':reference_number' => $this->reference_number,
                                ':total_discount' => $this->total_discount,
                                ':total_discount_amount' => $this->total_discount_amount,
                                ':after_discount_amount' => $this->after_discount_amount,
                                ':user_id' => $this->storage_userid,
                                ':user_name' => $this->storage_username,
                                ':company_id' => $this->storage_company_id,
                                ':company_name' => $this->storage_company_name,
                                ':allItemSubtotal' => $this->allItemSubtotal,
                                ':attention' => $this->attentionValue,
                                ':lpo_number' => $this->lpo_no,
                                ':trn_no' => $this->transaction_no,
                                ':quotation_ref_no' => $this->qtn_ref_no,
                                ':terms' => $this->termsContentValue,
                                ':customer_type' => $this->customer_type,
                                ':customer_account' => $this->customer_account
                                ];
                                
                            $this->ReturnData =  $this->varPDOModelObj->AddToTable($sqlInsert,$insertParams);
                            
                            $this->varPDOModelObj->Commit();
                            echo json_encode([
                                "status"  => 'Success',
                                "msg_text"  => 'Created successfully',
                                "message" => $invoiceNo
                            ]);
                            //echo "New quotation created: " . $quotation_no;
                        }
                    } catch (Exception $e) {
                        if (!$isUpdate) {
                             $this->varPDOModelObj->RollBack();

                        }
                        die("Error: " . $e->getMessage());
                    }
                break;
           case 'GetApprovedQuotations':
                try {
                    $pdoQtn = $this->varPDOModelObj->varDBPDO;
                    $reqComp = $_POST['company_id'] ?? 'all';
                    $userCompanyJson = isset($_SESSION['company_json']) ? json_decode($_SESSION['company_json'], true) : [];
                    $allowedCompIds = [];
                    if (is_array($userCompanyJson)) {
                        foreach ($userCompanyJson as $uc) {
                            if (isset($uc['ids'])) $allowedCompIds[] = (int)$uc['ids'];
                        }
                    }

                    $whereComp = "";
                    $qParams = [];
                    if (!empty($reqComp) && strtolower((string)$reqComp) !== 'all') {
                        $cid = (int)$reqComp;
                        if (!empty($allowedCompIds) && !in_array($cid, $allowedCompIds, true)) {
                            $whereComp = " AND 1 = 0";
                        } else {
                            $whereComp = " AND q.company_id = ?";
                            $qParams[] = $cid;
                        }
                    } elseif (!empty($allowedCompIds)) {
                        $ph = implode(',', array_fill(0, count($allowedCompIds), '?'));
                        $whereComp = " AND q.company_id IN ($ph)";
                        $qParams = $allowedCompIds;
                    }

                    $sqlQtn = "SELECT q.id, q.quotation_no, q.quotation_date, q.company_id, q.customer_code, q.customer_name,
                                      q.customer_phone, q.customer_cpr_cr, q.grand_total,
                                      c.company_name, c.badge_bg_color, c.badge_text_color
                               FROM quotations q
                               LEFT JOIN tbl_company c ON q.company_id = c.ids
                               WHERE q.quotation_status = 'Approved'
                                 AND COALESCE(q.draft, 'No') = 'No'
                                 $whereComp
                               ORDER BY q.quotation_date DESC, q.id DESC";
                    $stmtQtn = $pdoQtn->prepare($sqlQtn);
                    $stmtQtn->execute($qParams);
                    echo json_encode(['status' => 'Success', 'data' => $stmtQtn->fetchAll(\PDO::FETCH_ASSOC)]);
                } catch (\Exception $e) {
                    echo json_encode(['status' => 'Error', 'message' => $e->getMessage(), 'data' => []]);
                }
                break;

           case 'GetApprovedQuotationDetails':
                try {
                    $pdoQtn = $this->varPDOModelObj->varDBPDO;
                    $qtnId = (int)($_POST['quotation_id'] ?? 0);
                    $sqlQtnDet = "SELECT q.*, c.company_code, c.company_name
                                  FROM quotations q
                                  LEFT JOIN tbl_company c ON q.company_id = c.ids
                                  WHERE q.id = ? AND q.quotation_status = 'Approved'
                                  LIMIT 1";
                    $stmtDet = $pdoQtn->prepare($sqlQtnDet);
                    $stmtDet->execute([$qtnId]);
                    $row = $stmtDet->fetch(\PDO::FETCH_ASSOC);
                    if ($row) {
                        $cdType = '';
                        $cdAcct = '';
                        if (!empty($row['customer_code'])) {
                            try {
                                $stCd = $pdoQtn->prepare("SELECT cd.customer_type, ca.account_name
                                                          FROM customer_details cd
                                                          LEFT JOIN tbl_customer_accounts ca ON ca.ids = cd.customer_account_id
                                                          WHERE cd.customer_id = ?
                                                          LIMIT 1");
                                $stCd->execute([$row['customer_code']]);
                                $cdRow = $stCd->fetch(\PDO::FETCH_ASSOC);
                                if ($cdRow) {
                                    $cdType = $cdRow['customer_type'] ?? '';
                                    $cdAcct = $cdRow['account_name'] ?? '';
                                }
                            } catch (\Throwable $ignored) {}
                        }
                        if (empty($row['customer_type'])) {
                            $row['customer_type'] = $cdType;
                        }
                        if (empty($row['account_name'])) {
                            $row['account_name'] = !empty($row['customer_account']) ? $row['customer_account'] : $cdAcct;
                        }
                    }
                    echo json_encode(['status' => $row ? 'Success' : 'Error', 'message' => $row ? '' : 'Approved quotation not found.', 'data' => $row ?: null], JSON_INVALID_UTF8_SUBSTITUTE);
                } catch (\Throwable $e) {
                    echo json_encode(['status' => 'Error', 'message' => $e->getMessage(), 'data' => null]);
                }
                break;

           case 'GetInvoices':

           $sql = "SELECT i.*, c.company_name AS c_company_name, c.badge_bg_color, c.badge_text_color FROM invoices i LEFT JOIN tbl_company c ON i.company_id = c.ids WHERE i.draft = :draft AND i.invoice_date BETWEEN :start_date AND :end_date";
           $params = [
             ':draft' => $this->draft,
             ':start_date'  => $this->startDate,
             ':end_date'    => $this->endDate
           ];

           if ($this->company_id !== 'all' && !empty($this->company_id)) {
               $sql .= " AND i.company_id = :company_ids";
               $params[':company_ids'] = $this->company_id;
           } else {
               $userCompanyJson = isset($_SESSION['company_json']) ? json_decode($_SESSION['company_json'], true) : [];
               $userCompanyIds = [];
               if (is_array($userCompanyJson)) {
                   foreach ($userCompanyJson as $c) {
                       if (isset($c['ids'])) {
                           $userCompanyIds[] = (int)$c['ids'];
                       }
                   }
               }
               if (!empty($userCompanyIds)) {
                   $placeholders = implode(',', $userCompanyIds);
                   $sql .= " AND i.company_id IN ($placeholders)";
               }
           }
           
            if (!empty($this->customer_code) && $this->customer_code != 'All') {
                    $sql .= " AND i.customer_code = :customer_code";
                    $params[':customer_code'] = trim($this->customer_code);
                }
            
            $sql .= " ORDER BY i.id DESC";
 
            $this->ReturnData = $this->varPDOModelObj->ListFromTable($sql, $params);
           
        
            $result = json_decode($this->ReturnData, true);
        
            $decimals = 3; // adjust if needed
            $data = [];
        
            if (!empty($result['data'])) {
                foreach ($result['data'] as $row) {
        
                    $date = date("d-m-Y", strtotime($row['invoice_date']));
                    $subtotal = number_format((float)$row['subtotal'], $decimals);
                    $vat      = number_format((float)$row['vat_total'], $decimals);
                    $grand    = number_format((float)$row['grand_total'], $decimals);
        
                    $id = (int)$row['id'];
                    $raw_invoice_no = htmlspecialchars($row['invoice_no']);
                    $comp_name = !empty($row['c_company_name']) ? htmlspecialchars($row['c_company_name']) : '';
                    $compIdInt = (int)($row['company_id'] ?? 1);
                    $badgeBg = !empty($row['badge_bg_color']) ? htmlspecialchars($row['badge_bg_color']) : ($compIdInt === 2 ? '#ede9fe' : '#fee2e2');
                    $badgeText = !empty($row['badge_text_color']) ? htmlspecialchars($row['badge_text_color']) : ($compIdInt === 2 ? '#5b21b6' : '#991b1b');
                    $invoice_no = "<div class='fw-semibold'>{$raw_invoice_no}</div>"
                        . ($comp_name !== '' ? "<span class='badge mt-1' style='background-color:{$badgeBg}; color:{$badgeText}; border:1px solid {$badgeText}33; font-size:10px;'>{$comp_name}</span>" : "");
                    $customer_name = htmlspecialchars($row['customer_name']);
                    $customer_phone = htmlspecialchars($row['customer_phone']);
                    $customer_cpr_cr = htmlspecialchars($row['customer_cpr_cr']);
                    $customer_val = "<div class='fw-medium'>{$customer_name}</div><small class='text-muted'>{$customer_phone}" . ($customer_cpr_cr !== '' ? " &middot; {$customer_cpr_cr}" : "") . "</small>";
                    $data[] = [
                        $invoice_no,
                        $date,
                        $customer_val,
                        "<div style='text-align:right'>{$subtotal}</div>",
                        "<div style='text-align:right'>{$vat}</div>",
                        "<div style='text-align:right' class='fw-semibold'>{$grand}</div>",
                        "<div class='d-flex justify-content-center gap-1'>
                            <button type='button' class='btn btn-sm btn-outline-primary viewInvoice' title='Load Invoice' data-id='{$id}'>
                                <span class='ri-eye-line'></span>
                            </button>
                            <button type='button' class='btn btn-sm btn-outline-warning invoiceprint' title='Print Invoice' data-id='{$id}' data-ref=\"{$raw_invoice_no}\">
                                <span class='ri-printer-line'></span>
                            </button>
                        </div>"
                    ];
                }
            }
        
            echo json_encode([
                "data" => $data
            ]);
        
            break;
            case 'GetInvoicesDetails':

                $this->ReturnData = $this->varPDOModelObj->ListFromTable(
                    $var[9],
                    $this->params[9]
                );
            
                $result = json_decode($this->ReturnData, true);
            
                echo json_encode([
                    "data" => $result['data'] ?? []
                ]);
            
            break;

            case 'LoadInvoiceTermsCondition':
                try {
                    $this->ensureInvoiceTermsTable();
                    $stmt = $this->varPDOModelObj->selectexecuteQuery("SELECT ids, t_c_name, terms_condition, is_default FROM tbl_invoice_terms_condition ORDER BY is_default DESC, ids DESC");
                    $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
                    echo json_encode(["data" => $rows]);
                } catch (\Throwable $e) {
                    echo json_encode(["data" => [], "error" => $e->getMessage()]);
                }
            break;

            case 'SaveInvoiceTermsCondition':
                try {
                    $this->ensureInvoiceTermsTable();
                    $tcId   = (int)($_POST['id'] ?? 0);
                    $tcName = trim((string)($_POST['t_c_name'] ?? ''));
                    $tcBody = (string)($_POST['terms_condition'] ?? '');
                    if ($tcName === '') {
                        echo json_encode(['status' => false, 'message' => 'Template title is required.']);
                        break;
                    }
                    if ($tcId > 0) {
                        $this->varPDOModelObj->UpdateTable(
                            "UPDATE tbl_invoice_terms_condition SET t_c_name = :name, terms_condition = :body WHERE ids = :id",
                            [':name' => $tcName, ':body' => $tcBody, ':id' => $tcId]
                        );
                    } else {
                        $this->varPDOModelObj->AddToTable(
                            "INSERT INTO tbl_invoice_terms_condition (t_c_name, terms_condition) VALUES (:name, :body)",
                            [':name' => $tcName, ':body' => $tcBody]
                        );
                    }
                    echo json_encode(['status' => true, 'message' => 'Invoice terms saved successfully.']);
                } catch (\Throwable $e) {
                    echo json_encode(['status' => false, 'message' => $e->getMessage()]);
                }
            break;

            case 'LoadInvoiceTermsConditionToEditor':
                $this->ensureInvoiceTermsTable();
                $tcId = (int)($_POST['id'] ?? 0);
                $stmt = $this->varPDOModelObj->selectexecuteQuery("SELECT ids, t_c_name, terms_condition FROM tbl_invoice_terms_condition WHERE ids = :id LIMIT 1", [':id' => $tcId]);
                $row  = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
                echo json_encode([
                    'id'    => $row['ids'] ?? '',
                    'title' => $row['t_c_name'] ?? '',
                    'html'  => $row['terms_condition'] ?? ''
                ]);
            break;

            case 'deleteInvoiceTermsCondition':
                $this->ensureInvoiceTermsTable();
                $tcId = (int)($_POST['id'] ?? 0);
                $this->varPDOModelObj->executeQuery("DELETE FROM tbl_invoice_terms_condition WHERE ids = :id", [':id' => $tcId]);
                echo json_encode(['status' => true, 'message' => 'Deleted successfully.']);
            break;

            case 'SetDefaultInvoiceTermsCondition':
                $this->ensureInvoiceTermsTable();
                $tcId = (int)($_POST['id'] ?? 0);
                $this->varPDOModelObj->executeQuery("UPDATE tbl_invoice_terms_condition SET is_default = 0");
                $this->varPDOModelObj->executeQuery("UPDATE tbl_invoice_terms_condition SET is_default = 1 WHERE ids = :id", [':id' => $tcId]);
                echo json_encode(['status' => true, 'message' => 'Default invoice terms updated.']);
            break;

            case 'GetDefaultInvoiceTermsCondition':
                $this->ensureInvoiceTermsTable();
                $stmt = $this->varPDOModelObj->selectexecuteQuery("SELECT terms_condition FROM tbl_invoice_terms_condition WHERE is_default = 1 LIMIT 1");
                $row  = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
                echo json_encode(['status' => true, 'terms' => $row['terms_condition'] ?? '']);
            break;

            default:
                $noAction = json_encode([
                    'status' => false,
                    'message' => "No Action Found"
                ]);

                echo $noAction;

                Logger::ActivityLog(
                    'InvoiceController',
                    "default",
                    [json_decode($noAction)]
                );

           break;
        }
    }
    
    private function ensureInvoiceTermsTable()
    {
        try {
            $this->varPDOModelObj->executeQuery("
                CREATE TABLE IF NOT EXISTS tbl_invoice_terms_condition (
                    ids INT AUTO_INCREMENT PRIMARY KEY,
                    t_c_name VARCHAR(255) NOT NULL,
                    terms_condition LONGTEXT NULL,
                    is_default TINYINT(1) NOT NULL DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");
        } catch (\Throwable $e) {}
    }

   function generateInvoiceNo($pdo, $invoice_date, $company_code)
{
    $year = date('Y', strtotime($invoice_date));

    $prefix = $company_code . '/' . $year . '/PO/';

    $sql = "SELECT MAX(CAST(RIGHT(invoice_no, 4) AS UNSIGNED)) AS last_no
            FROM invoices
            WHERE invoice_no LIKE :prefix";

    $stmt = $pdo->selectexecuteQuery(
        $sql,
        [':prefix' => $prefix . '%']
    );

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $nextNo = ((int)($row['last_no'] ?? 0)) + 1;

    return $prefix . str_pad($nextNo, 4, '0', STR_PAD_LEFT);
}
}

$obj = new InvocieController();
$obj->DataRequest($obj->actionevents);
