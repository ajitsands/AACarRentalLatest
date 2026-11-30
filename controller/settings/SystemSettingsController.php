<?php
header('Content-Type: application/json');

if (!class_exists('CommonPDOModel')) {
    require_once ROOT_PATH . '/model/common/pdoCommonFunctions.php';
}

class SystemSettingsController
{
    private $pdoModelObj;
    public $company_id;

    public function __construct()
    {
        $this->pdoModelObj = new CommonPDOModel();
        $this->company_id = $_SESSION['company_id'] ?? 1;

        $rawInput = file_get_contents("php://input");
        $data = json_decode($rawInput, true);

        if (!is_array($data)) {
            $data = array_merge($_GET, $_POST);
        }

        $action = $data['action'] ?? null;

        if ($action === 'get_settings') {
            $this->getSettings();
        } elseif ($action === 'save_settings') {
            $this->saveSettings($data);
        } elseif ($action === 'get_company_badges') {
            $this->getCompanyBadges();
        } elseif ($action === 'save_company_badges') {
            $this->saveCompanyBadges($data);
        }
    }

    public function getSettings()
    {
        try {
            $this->ensureThemeColumns();
            $sql = "SELECT * FROM tbl_system_settings WHERE company_id = '{$this->company_id}' LIMIT 1";
            $stmt = $this->pdoModelObj->selectexecuteQuery($sql);
            $rows = ($stmt && $stmt instanceof PDOStatement) ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            $data = !empty($rows) ? $rows[0] : [
                'company_id' => $this->company_id,
                'vat_percentage' => '10.00',
                'timezone' => 'Asia/Bahrain',
                'date_format' => 'Y-m-d',
                'currency_code' => 'BHD',
                'currency_symbol' => 'BD',
                'theme_primary_color' => '#9b1838',
                'theme_secondary_color' => '#381860'
            ];

            echo json_encode([
                'status' => true,
                'success' => true,
                'data' => $data
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'status' => false,
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        exit;
    }

    public function saveSettings($requestData = [])
    {
        try {
            $this->ensureThemeColumns();
            $data = !empty($requestData) ? $requestData : $_POST;

            $vat_percentage = floatval($data['vat_percentage'] ?? 10.00);
            $timezone = trim($data['timezone'] ?? 'Asia/Bahrain');
            $date_format = trim($data['date_format'] ?? 'Y-m-d');
            $currency_code = trim($data['currency_code'] ?? 'BHD');
            $currency_symbol = trim($data['currency_symbol'] ?? 'BD');
            $theme_primary = trim((string)($data['theme_primary_color'] ?? '#9b1838'));
            $theme_secondary = trim((string)($data['theme_secondary_color'] ?? '#381860'));
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $theme_primary)) $theme_primary = '#9b1838';
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $theme_secondary)) $theme_secondary = '#381860';
            $user_id = $_SESSION['user_id'] ?? 1;

            // Check if settings record exists
            $checkSql = "SELECT COUNT(*) as count FROM tbl_system_settings WHERE company_id = '{$this->company_id}'";
            $checkStmt = $this->pdoModelObj->selectexecuteQuery($checkSql);
            $checkRows = ($checkStmt && $checkStmt instanceof PDOStatement) ? $checkStmt->fetchAll(PDO::FETCH_ASSOC) : [];
            $exists = (!empty($checkRows) && intval($checkRows[0]['count']) > 0);

            if ($exists) {
                $updateSql = "UPDATE tbl_system_settings SET 
                    vat_percentage = '{$vat_percentage}',
                    timezone = '{$timezone}',
                    date_format = '{$date_format}',
                    currency_code = '{$currency_code}',
                    currency_symbol = '{$currency_symbol}',
                    theme_primary_color = '{$theme_primary}',
                    theme_secondary_color = '{$theme_secondary}',
                    updated_by = '{$user_id}'
                    WHERE company_id = '{$this->company_id}'";
                $this->pdoModelObj->UpdateTable($updateSql);
            } else {
                $insertSql = "INSERT INTO tbl_system_settings 
                    (company_id, vat_percentage, timezone, date_format, currency_code, currency_symbol, theme_primary_color, theme_secondary_color, updated_by)
                    VALUES ('{$this->company_id}', '{$vat_percentage}', '{$timezone}', '{$date_format}', '{$currency_code}', '{$currency_symbol}', '{$theme_primary}', '{$theme_secondary}', '{$user_id}')";
                $this->pdoModelObj->AddToTable($insertSql);
            }

            echo json_encode([
                'status' => true,
                'success' => true,
                'message' => 'System settings updated successfully'
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'status' => false,
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        exit;
    }

    private function ensureThemeColumns()
    {
        try {
            $chk = $this->pdoModelObj->selectexecuteQuery("SHOW COLUMNS FROM tbl_system_settings LIKE 'theme_primary_color'");
            $cols = ($chk && $chk instanceof PDOStatement) ? $chk->fetchAll(PDO::FETCH_ASSOC) : [];
            if (empty($cols)) {
                $this->pdoModelObj->selectexecuteQuery("ALTER TABLE tbl_system_settings ADD COLUMN theme_primary_color VARCHAR(20) NOT NULL DEFAULT '#9b1838', ADD COLUMN theme_secondary_color VARCHAR(20) NOT NULL DEFAULT '#381860'");
            }
        } catch (Exception $e) {
            // Ignore if already exists
        }
    }

    private function ensureCompanyBadgeColumns()
    {
        try {
            $chk = $this->pdoModelObj->selectexecuteQuery("SHOW COLUMNS FROM tbl_company LIKE 'badge_bg_color'");
            $cols = ($chk && $chk instanceof PDOStatement) ? $chk->fetchAll(PDO::FETCH_ASSOC) : [];
            if (empty($cols)) {
                $this->pdoModelObj->selectexecuteQuery("ALTER TABLE tbl_company ADD COLUMN badge_bg_color VARCHAR(20) NOT NULL DEFAULT '#fff4e5', ADD COLUMN badge_text_color VARCHAR(20) NOT NULL DEFAULT '#b43c00'");
                $this->pdoModelObj->UpdateTable("UPDATE tbl_company SET badge_bg_color = '#f3e8ff', badge_text_color = '#381860' WHERE ids = 2");
            }
        } catch (Exception $e) {
            // Ignore if already exists
        }
    }

    public function getCompanyBadges()
    {
        try {
            $this->ensureCompanyBadgeColumns();
            $stmt = $this->pdoModelObj->selectexecuteQuery("SELECT ids, company_code, company_name, badge_bg_color, badge_text_color FROM tbl_company WHERE status = 'Active' ORDER BY ids ASC");
            $rows = ($stmt && $stmt instanceof PDOStatement) ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            echo json_encode([
                'status' => true,
                'success' => true,
                'data' => $rows
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'status' => false,
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        exit;
    }

    public function saveCompanyBadges($requestData = [])
    {
        try {
            $this->ensureCompanyBadgeColumns();
            $data = !empty($requestData) ? $requestData : $_POST;
            $items = $data['items'] ?? [];
            if (is_string($items)) {
                $items = json_decode($items, true);
            }
            if (!is_array($items) || empty($items)) {
                echo json_encode(['status' => false, 'success' => false, 'message' => 'No company badge colors provided']);
                exit;
            }

            foreach ($items as $item) {
                $id = intval($item['ids'] ?? 0);
                $bg = trim((string)($item['badge_bg_color'] ?? '#fff4e5'));
                $fg = trim((string)($item['badge_text_color'] ?? '#b43c00'));
                if ($id <= 0) continue;
                if (!preg_match('/^#[0-9a-fA-F]{6}$/', $bg)) $bg = '#fff4e5';
                if (!preg_match('/^#[0-9a-fA-F]{6}$/', $fg)) $fg = '#b43c00';

                $upd = "UPDATE tbl_company SET badge_bg_color = '{$bg}', badge_text_color = '{$fg}' WHERE ids = {$id}";
                $this->pdoModelObj->UpdateTable($upd);
            }

            echo json_encode([
                'status' => true,
                'success' => true,
                'message' => 'Company badge colors updated successfully'
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'status' => false,
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        exit;
    }
}

$controller = new SystemSettingsController();
