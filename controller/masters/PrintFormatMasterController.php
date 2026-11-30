<?php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once ROOT_PATH . '/__db.php';
require_once ROOT_PATH . '/pdf/print_settings_helper.php';

class PrintFormatMasterController
{
    private $pdo;
    private $companyId;
    private $userId;

    public function __construct()
    {
        $this->pdo = getPDO();
        $this->userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 1;

        $action = $_POST['action'] ?? $_GET['action'] ?? null;
        $reqCompanyId = $_POST['company_id'] ?? $_GET['company_id'] ?? null;
        if ($action === null || $reqCompanyId === null) {
            $rawInput = file_get_contents('php://input');
            $json = json_decode($rawInput, true);
            if (is_array($json)) {
                if ($action === null) $action = $json['action'] ?? null;
                if ($reqCompanyId === null) $reqCompanyId = $json['company_id'] ?? null;
            }
        }
        $this->companyId = !empty($reqCompanyId) && (int)$reqCompanyId > 0
            ? (int)$reqCompanyId
            : (!empty($_SESSION['company_id']) ? (int)$_SESSION['company_id'] : 1);

        $this->ensureSealSignatureColumns();

        if ($action === 'get_settings') {
            $this->getSettings();
        } elseif ($action === 'save_settings') {
            $this->saveSettings();
        } elseif ($action === 'save_seal_signature') {
            $this->saveSealSignature();
        } elseif ($action === 'reset_logo') {
            $this->resetLogo();
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        }
    }

    private function ensureSealSignatureColumns()
    {
        try {
            $cols = $this->pdo->query("SHOW COLUMNS FROM tbl_print_settings")->fetchAll(PDO::FETCH_COLUMN);
            if (is_array($cols)) {
                if (!in_array('seal_image', $cols, true)) {
                    $this->pdo->exec("ALTER TABLE tbl_print_settings ADD COLUMN seal_image VARCHAR(255) NULL AFTER header_logo");
                }
                if (!in_array('signature_image', $cols, true)) {
                    $this->pdo->exec("ALTER TABLE tbl_print_settings ADD COLUMN signature_image VARCHAR(255) NULL AFTER seal_image");
                }
                $payCols = [
                    'payment_account_name' => 'VARCHAR(255) NULL',
                    'payment_account_no'   => 'VARCHAR(100) NULL',
                    'payment_bank_name'    => 'VARCHAR(255) NULL',
                    'payment_branch'       => 'VARCHAR(255) NULL',
                    'payment_iban'         => 'VARCHAR(100) NULL',
                    'payment_swift'        => 'VARCHAR(100) NULL',
                    'payment_email'        => 'VARCHAR(255) NULL',
                ];
                foreach ($payCols as $pCol => $pDef) {
                    if (!in_array($pCol, $cols, true)) {
                        $this->pdo->exec("ALTER TABLE tbl_print_settings ADD COLUMN {$pCol} {$pDef}");
                    }
                }
            }
        } catch (Throwable $e) {
            // Ignore if table doesn't exist or permissions restrict ALTER
        }
    }

    private function handleImageUpload($fileKey, $prefix)
    {
        if (empty($_FILES[$fileKey]['name']) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => true, 'path' => null];
        }
        $ext = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));
        $allowed = ['png', 'jpg', 'jpeg', 'webp'];
        if (!in_array($ext, $allowed, true)) {
            return ['ok' => false, 'message' => 'Only PNG, JPG, JPEG, or WEBP images are allowed.'];
        }
        $uploadDir = ROOT_PATH . '/uploads/print_seals';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $fileName = $prefix . '_c' . $this->companyId . '_' . time() . '.' . $ext;
        $destPath = $uploadDir . '/' . $fileName;
        if (!move_uploaded_file($_FILES[$fileKey]['tmp_name'], $destPath)) {
            return ['ok' => false, 'message' => 'Failed to save uploaded image.'];
        }
        return ['ok' => true, 'path' => 'uploads/print_seals/' . $fileName];
    }

    private function getSettings()
    {
        try {
            $settings = getPrintSettings($this->pdo, $this->companyId);
            echo json_encode(['status' => 'success', 'data' => $settings]);
        } catch (Throwable $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    private function saveSettings()
    {
        try {
            $current = getPrintSettings($this->pdo, $this->companyId);

            $companyName    = trim($_POST['company_name'] ?? $current['company_name']);
            $companyNameAr  = trim($_POST['company_name_ar'] ?? '');
            $headerSubtitle = trim($_POST['header_subtitle'] ?? '');
            $headerAddress  = trim($_POST['header_address'] ?? '');
            $headerPhone    = trim($_POST['header_phone'] ?? '');
            $headerEmail    = trim($_POST['header_email'] ?? '');
            $headerWebsite  = trim($_POST['header_website'] ?? '');
            $showLogo       = !empty($_POST['show_logo']) ? 1 : 0;
            $logoWidth      = max(60, min(260, (int)($_POST['logo_width'] ?? 150)));
            $footerText     = trim($_POST['footer_text'] ?? '');
            $footerTextAr   = trim($_POST['footer_text_ar'] ?? '');
            $footerNote     = trim($_POST['footer_note'] ?? '');
            $showFooter     = !empty($_POST['show_footer']) ? 1 : 0;
            $defaultAccent = ($this->companyId === 2) ? '#381860' : '#a82828';
            $defaultLogo   = ($this->companyId === 2) ? 'assets/img/logo_new/logo_classic.png' : 'assets/img/logo_new/logo.png';

            $accentColor    = trim($_POST['accent_color'] ?? $defaultAccent);
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
                $accentColor = $defaultAccent;
            }

            $headerLogo = trim($_POST['header_logo_choice'] ?? $current['header_logo']);
            if ($headerLogo === '') {
                $headerLogo = $defaultLogo;
            }

            // Handle optional custom logo upload
            if (!empty($_FILES['logo_file']['name']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['logo_file']['name'], PATHINFO_EXTENSION));
                $allowed = ['png', 'jpg', 'jpeg', 'webp'];
                if (!in_array($ext, $allowed, true)) {
                    echo json_encode(['status' => 'error', 'message' => 'Only PNG, JPG, JPEG, or WEBP logos are allowed.']);
                    return;
                }
                $uploadDir = ROOT_PATH . '/uploads/print_logos';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $fileName = 'print_logo_c' . $this->companyId . '_' . time() . '.' . $ext;
                $destPath = $uploadDir . '/' . $fileName;
                if (!move_uploaded_file($_FILES['logo_file']['tmp_name'], $destPath)) {
                    echo json_encode(['status' => 'error', 'message' => 'Failed to save uploaded logo.']);
                    return;
                }
                $headerLogo = 'uploads/print_logos/' . $fileName;
            }

            $sealImage = trim($_POST['seal_image_choice'] ?? ($current['seal_image'] ?? ''));
            if (!empty($_POST['remove_seal'])) {
                $sealImage = '';
            }
            $sealUp = $this->handleImageUpload('seal_file', 'seal');
            if (!$sealUp['ok']) {
                echo json_encode(['status' => 'error', 'message' => $sealUp['message']]);
                return;
            }
            if ($sealUp['path'] !== null) {
                $sealImage = $sealUp['path'];
            }

            $signatureImage = trim($_POST['signature_image_choice'] ?? ($current['signature_image'] ?? ''));
            if (!empty($_POST['remove_signature'])) {
                $signatureImage = '';
            }
            $sigUp = $this->handleImageUpload('signature_file', 'signature');
            if (!$sigUp['ok']) {
                echo json_encode(['status' => 'error', 'message' => $sigUp['message']]);
                return;
            }
            if ($sigUp['path'] !== null) {
                $signatureImage = $sigUp['path'];
            }

            $sql = "INSERT INTO tbl_print_settings (
                        company_id, company_name, company_name_ar, header_subtitle,
                        header_address, header_phone, header_email, header_website,
                        header_logo, seal_image, signature_image, show_logo, logo_width,
                        footer_text, footer_text_ar, footer_note, show_footer,
                        accent_color, updated_by
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                    )
                    ON DUPLICATE KEY UPDATE
                        company_name    = VALUES(company_name),
                        company_name_ar = VALUES(company_name_ar),
                        header_subtitle = VALUES(header_subtitle),
                        header_address  = VALUES(header_address),
                        header_phone    = VALUES(header_phone),
                        header_email    = VALUES(header_email),
                        header_website  = VALUES(header_website),
                        header_logo     = VALUES(header_logo),
                        seal_image      = VALUES(seal_image),
                        signature_image = VALUES(signature_image),
                        show_logo       = VALUES(show_logo),
                        logo_width      = VALUES(logo_width),
                        footer_text     = VALUES(footer_text),
                        footer_text_ar  = VALUES(footer_text_ar),
                        footer_note     = VALUES(footer_note),
                        show_footer     = VALUES(show_footer),
                        accent_color    = VALUES(accent_color),
                        updated_by      = VALUES(updated_by)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $this->companyId, $companyName, $companyNameAr, $headerSubtitle,
                $headerAddress, $headerPhone, $headerEmail, $headerWebsite,
                $headerLogo, $sealImage, $signatureImage, $showLogo, $logoWidth,
                $footerText, $footerTextAr, $footerNote, $showFooter,
                $accentColor, $this->userId
            ]);

            $updated = getPrintSettings($this->pdo, $this->companyId);
            echo json_encode([
                'status'  => 'success',
                'message' => 'Print header and footer settings saved successfully.',
                'data'    => $updated
            ]);
        } catch (Throwable $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    private function saveSealSignature()
    {
        try {
            $current = getPrintSettings($this->pdo, $this->companyId);

            $sealImage = trim($_POST['seal_image_choice'] ?? ($current['seal_image'] ?? ''));
            if (!empty($_POST['remove_seal'])) {
                $sealImage = '';
            }
            $sealUp = $this->handleImageUpload('seal_file', 'seal');
            if (!$sealUp['ok']) {
                echo json_encode(['status' => 'error', 'message' => $sealUp['message']]);
                return;
            }
            if ($sealUp['path'] !== null) {
                $sealImage = $sealUp['path'];
            }

            $signatureImage = trim($_POST['signature_image_choice'] ?? ($current['signature_image'] ?? ''));
            if (!empty($_POST['remove_signature'])) {
                $signatureImage = '';
            }
            $sigUp = $this->handleImageUpload('signature_file', 'signature');
            if (!$sigUp['ok']) {
                echo json_encode(['status' => 'error', 'message' => $sigUp['message']]);
                return;
            }
            if ($sigUp['path'] !== null) {
                $signatureImage = $sigUp['path'];
            }

            $payAccountName = array_key_exists('payment_account_name', $_POST) ? trim((string)$_POST['payment_account_name']) : ($current['payment_account_name'] ?? '');
            $payAccountNo   = array_key_exists('payment_account_no', $_POST) ? trim((string)$_POST['payment_account_no']) : ($current['payment_account_no'] ?? '');
            $payBankName    = array_key_exists('payment_bank_name', $_POST) ? trim((string)$_POST['payment_bank_name']) : ($current['payment_bank_name'] ?? '');
            $payBranch      = array_key_exists('payment_branch', $_POST) ? trim((string)$_POST['payment_branch']) : ($current['payment_branch'] ?? '');
            $payIban        = array_key_exists('payment_iban', $_POST) ? trim((string)$_POST['payment_iban']) : ($current['payment_iban'] ?? '');
            $paySwift       = array_key_exists('payment_swift', $_POST) ? trim((string)$_POST['payment_swift']) : ($current['payment_swift'] ?? '');
            $payEmail       = array_key_exists('payment_email', $_POST) ? trim((string)$_POST['payment_email']) : ($current['payment_email'] ?? '');

            $sql = "INSERT INTO tbl_print_settings (
                        company_id, company_name, company_name_ar, header_subtitle,
                        header_address, header_phone, header_email, header_website,
                        header_logo, seal_image, signature_image, show_logo, logo_width,
                        footer_text, footer_text_ar, footer_note, show_footer,
                        accent_color,
                        payment_account_name, payment_account_no, payment_bank_name, payment_branch,
                        payment_iban, payment_swift, payment_email,
                        updated_by
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                    )
                    ON DUPLICATE KEY UPDATE
                        seal_image           = VALUES(seal_image),
                        signature_image      = VALUES(signature_image),
                        payment_account_name = VALUES(payment_account_name),
                        payment_account_no   = VALUES(payment_account_no),
                        payment_bank_name    = VALUES(payment_bank_name),
                        payment_branch       = VALUES(payment_branch),
                        payment_iban         = VALUES(payment_iban),
                        payment_swift        = VALUES(payment_swift),
                        payment_email        = VALUES(payment_email),
                        updated_by           = VALUES(updated_by)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $this->companyId,
                $current['company_name'],
                $current['company_name_ar'],
                $current['header_subtitle'],
                $current['header_address'],
                $current['header_phone'],
                $current['header_email'],
                $current['header_website'],
                $current['header_logo'],
                $sealImage,
                $signatureImage,
                (int)$current['show_logo'],
                (int)$current['logo_width'],
                $current['footer_text'],
                $current['footer_text_ar'],
                $current['footer_note'],
                (int)$current['show_footer'],
                $current['accent_color'],
                $payAccountName,
                $payAccountNo,
                $payBankName,
                $payBranch,
                $payIban,
                $paySwift,
                $payEmail,
                $this->userId
            ]);

            $updated = getPrintSettings($this->pdo, $this->companyId);
            echo json_encode([
                'status'  => 'success',
                'message' => 'Company seal & signature saved successfully.',
                'data'    => $updated
            ]);
        } catch (Throwable $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    private function resetLogo()
    {
        try {
            $defaultLogo = ($this->companyId === 2) ? 'assets/img/logo_new/logo_classic.png' : 'assets/img/logo_new/logo.png';
            $stmt = $this->pdo->prepare("UPDATE tbl_print_settings SET header_logo = ?, updated_by = ? WHERE company_id = ?");
            $stmt->execute([$defaultLogo, $this->userId, $this->companyId]);

            $updated = getPrintSettings($this->pdo, $this->companyId);
            echo json_encode([
                'status'  => 'success',
                'message' => 'Logo reset to company default.',
                'data'    => $updated
            ]);
        } catch (Throwable $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}

new PrintFormatMasterController();
