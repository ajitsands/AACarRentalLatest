<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: /Logout');
    exit();
}

$appThemePrimary = '#9b1838';
$appThemeSecondary = '#381860';
$appCompanyBadges = [];
$appPrintSettingsByCompany = [];
try {
    $rootDir = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
    $themeDbFile = $rootDir . '/__db.php';
    $printHelperFile = $rootDir . '/pdf/print_settings_helper.php';
    if (file_exists($themeDbFile)) {
        require_once $themeDbFile;
        if (function_exists('getPDO')) {
            $themePdo = getPDO();
            $stTheme = $themePdo->query("SELECT theme_primary_color, theme_secondary_color FROM tbl_system_settings ORDER BY company_id ASC LIMIT 1");
            if ($stTheme) {
                $tRow = $stTheme->fetch(PDO::FETCH_ASSOC);
                if (!empty($tRow['theme_primary_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $tRow['theme_primary_color'])) {
                    $appThemePrimary = $tRow['theme_primary_color'];
                }
                if (!empty($tRow['theme_secondary_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $tRow['theme_secondary_color'])) {
                    $appThemeSecondary = $tRow['theme_secondary_color'];
                }
            }
            $stCompB = $themePdo->query("SELECT ids, company_name, badge_bg_color, badge_text_color FROM tbl_company WHERE status = 'Active' ORDER BY ids ASC");
            if ($stCompB) {
                $appCompanyBadges = $stCompB->fetchAll(PDO::FETCH_ASSOC);
            }
            if (file_exists($printHelperFile)) {
                require_once $printHelperFile;
                if (function_exists('getAllCompanyPrintSettingsMap')) {
                    $appPrintSettingsByCompany = getAllCompanyPrintSettingsMap($themePdo);
                }
            }
        }
    }
} catch (Throwable $e) {}

$pHex = ltrim($appThemePrimary, '#');
$pR = hexdec(substr($pHex, 0, 2));
$pG = hexdec(substr($pHex, 2, 2));
$pB = hexdec(substr($pHex, 4, 2));
$appThemePrimaryRgb = "$pR, $pG, $pB";
$appThemeTintHex = sprintf('#%02x%02x%02x', (int)round(255 * 0.92 + $pR * 0.08), (int)round(255 * 0.92 + $pG * 0.08), (int)round(255 * 0.92 + $pB * 0.08));
$appThemeBorderHex = sprintf('#%02x%02x%02x', (int)round(255 * 0.72 + $pR * 0.28), (int)round(255 * 0.72 + $pG * 0.28), (int)round(255 * 0.72 + $pB * 0.28));
$appThemeHover = sprintf('#%02x%02x%02x', max(0, (int)round($pR * 0.82)), max(0, (int)round($pG * 0.82)), max(0, (int)round($pB * 0.82)));
$appThemeActive = sprintf('#%02x%02x%02x', max(0, (int)round($pR * 0.65)), max(0, (int)round($pG * 0.65)), max(0, (int)round($pB * 0.65)));

$sHex = ltrim($appThemeSecondary, '#');
$sR = hexdec(substr($sHex, 0, 2));
$sG = hexdec(substr($sHex, 2, 2));
$sB = hexdec(substr($sHex, 4, 2));
$appThemeSecondaryRgb = "$sR, $sG, $sB";
?>
<script>
(function() {
    let savedTheme = localStorage.getItem('app_theme_mode') || 'light';
    let activeTheme = savedTheme;
    if (savedTheme === 'system') {
        activeTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    document.documentElement.setAttribute('data-bs-theme', activeTheme);
    if (activeTheme === 'dark') {
        document.documentElement.classList.add('dark-style');
        document.documentElement.classList.remove('light-style');
    } else {
        document.documentElement.classList.add('light-style');
        document.documentElement.classList.remove('dark-style');
    }
})();
</script>
<meta charset="utf-8" />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    <title>Car Rental Portal</title>

    <meta name="description" content="" />

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= $_ENV['BASE_URL'] ?>assets/img/favicon/favicon.ico?v=3" />
    <link rel="icon" type="image/png" href="<?= $_ENV['BASE_URL'] ?>assets/img/favicon/favicon.png?v=3" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&ampdisplay=swap"
      rel="stylesheet" />

    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/fonts/iconify-icons.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.min.css" />

    <!-- Core CSS -->
    <!-- build:css assets/vendor/css/theme.css -->

    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/node-waves/node-waves.css" />

    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/@algolia/autocomplete-js.js"></script>

    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/css/core.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/css/demo.css" />

    <!-- Vendors CSS -->

    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />

    <!-- endbuild -->

    <!-- Page CSS -->

    <!-- Helpers -->
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/js/helpers.js"></script>
    <!--! Template customizer & Theme config files MUST be included after core stylesheets and helpers.js in the <head> section -->

    <!--? Config: Mandatory theme config file contain global vars & default theme options, Set your preferred theme option in this file. -->

    <script src="<?= $_ENV['BASE_URL'] ?>assets/js/config.js"></script>
	
	<style>
        /* Dynamic Application Theme from System Settings (defaults: #9b1838 / #381860) */
        :root,
        [data-bs-theme="light"],
        [data-bs-theme="dark"],
        .light-style,
        .dark-style {
            --brand-primary: <?= htmlspecialchars($appThemePrimary) ?>;
            --brand-primary-rgb: <?= $appThemePrimaryRgb ?>;
            --brand-primary-hover: <?= $appThemeHover ?>;
            --brand-primary-active: <?= $appThemeActive ?>;
            --brand-primary-emphasis: <?= htmlspecialchars($appThemeSecondary) ?>;
            --brand-accent: <?= htmlspecialchars($appThemeSecondary) ?>;
            --brand-accent-rgb: <?= $appThemeSecondaryRgb ?>;
            --brand-dark: #1f1b1b;
            --brand-warm: #f07010;
            --brand-tint: <?= $appThemeTintHex ?>;
            --brand-border-subtle: <?= $appThemeBorderHex ?>;
            --brand-nav-gradient: linear-gradient(135deg, #1f1b1b 0%, <?= htmlspecialchars($appThemeSecondary) ?> 48%, <?= htmlspecialchars($appThemePrimary) ?> 100%);
            --brand-menu-active: linear-gradient(135deg, <?= htmlspecialchars($appThemePrimary) ?>, <?= htmlspecialchars($appThemeSecondary) ?>);
            --brand-footer-gradient: linear-gradient(135deg, rgba(255, 255, 255, 0.90), rgba(<?= $appThemePrimaryRgb ?>, 0.08));
        }

        /* Global Table Header Styling (Matches ContractList) */
        table.dataTable thead th, .table thead th {
            background-color: var(--brand-tint) !important;
            color: var(--brand-primary) !important;
            border-bottom: 2px solid var(--brand-primary) !important;
            font-weight: 600 !important;
            text-transform: uppercase !important;
        }
        
		/* Top Header Navbar with Vibrant Brand Gradient & Glassmorphism */
		#layout-navbar,
		.layout-navbar {
			background: var(--brand-nav-gradient) !important;
			backdrop-filter: blur(12px) saturate(180%) !important;
			-webkit-backdrop-filter: blur(12px) saturate(180%) !important;
			border-bottom: 1px solid rgba(255, 255, 255, 0.25) !important;
			box-shadow: 0 4px 20px rgba(var(--brand-primary-rgb), 0.22) !important;
		}
		#layout-navbar .navbar-brand,
		#layout-navbar .nav-link,
		#layout-navbar .menu-text {
			color: #ffffff !important;
			text-shadow: 0 1px 2px rgba(0, 0, 0, 0.15);
		}

		/* Brand Logo & Title Height Matching & Vertical Alignment */
		.app-brand-link {
			display: inline-flex !important;
			align-items: center !important;
			gap: 10px !important;
		}

		.app-brand-logo {
			height: auto !important;
			max-height: none !important;
			width: auto !important;
			max-width: none !important;
			overflow: visible !important;
		}

		#companyLogo,
		#companyLogoSecondary,
		.app-logo {
			height: 34px !important;
			max-height: 34px !important;
			width: auto !important;
			object-fit: contain !important;
			vertical-align: middle !important;
		}

		.app-brand-text,
		.menu-text {
			font-size: 1.15rem !important;
			font-weight: 600 !important;
			line-height: 1.2 !important;
			color: #ffffff !important;
			margin-bottom: 0 !important;
			letter-spacing: 0.3px !important;
		}

		/* Horizontal Menu Bar with Glassmorphic Effect & Gentle Shadow */
		#layout-menu,
		.layout-menu-horizontal,
		.menu-horizontal {
			background: linear-gradient(135deg, rgba(255, 255, 255, 0.90), rgba(245, 246, 250, 0.82)) !important;
			backdrop-filter: blur(14px) saturate(160%) !important;
			-webkit-backdrop-filter: blur(14px) saturate(160%) !important;
			border-bottom: 1px solid rgba(255, 255, 255, 0.6) !important;
			box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04), 0 1px 4px rgba(0, 0, 0, 0.03) !important;
		}

		/* Horizontal Menu Bar Container Width */
		#layout-menu .container-fluid,
		.layout-menu-horizontal .container-fluid {
			width: 100% !important;
			max-width: 100% !important;
			padding-left: 1.25rem !important;
			padding-right: 1.25rem !important;
		}

		/* Gentle Menu Link Items, Reduced Font Size & Spacing */
		.layout-menu-horizontal .menu-inner > .menu-item > .menu-link {
			color: #43495b !important;
			font-size: 13px !important;
			font-weight: 500 !important;
			border-radius: 8px !important;
			transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
			padding: 0.45rem 0.85rem !important;
			margin: 0 3px !important;
			white-space: nowrap !important;
		}

		/* Fix Dropdown Down Arrow Indicator Overlap & Rotation */
		.layout-menu-horizontal .menu-inner > .menu-item > .menu-link.menu-toggle {
			padding-right: 2.2rem !important;
			position: relative !important;
		}

		.layout-menu-horizontal .menu-inner > .menu-item > .menu-link.menu-toggle::after {
			right: 0.75rem !important;
			position: absolute !important;
			top: 50% !important;
			transform: translateY(-50%) rotate(90deg) !important;
			margin-left: 0 !important;
			transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), filter 0.2s ease, color 0.2s ease !important;
		}

		/* On Mouse Hover, Active, or Open State: Arrow turns pure white and points straight DOWN */
		.layout-menu-horizontal .menu-inner > .menu-item:hover > .menu-link.menu-toggle::after,
		.layout-menu-horizontal .menu-inner > .menu-item.active > .menu-link.menu-toggle::after,
		.layout-menu-horizontal .menu-inner > .menu-item.open > .menu-link.menu-toggle::after {
			color: #ffffff !important;
			border-color: #ffffff !important;
			filter: brightness(0) invert(1) !important;
			transform: translateY(-50%) rotate(90deg) !important;
		}

		.layout-menu-horizontal .menu-inner > .menu-item > .menu-link i.menu-icon {
			font-size: 1.05rem !important;
			margin-right: 0.4rem !important;
		}

		.layout-menu-horizontal .menu-inner > .menu-item:hover > .menu-link,
		.layout-menu-horizontal .menu-inner > .menu-item.active > .menu-link {
			background: var(--brand-menu-active) !important;
			color: #ffffff !important;
			box-shadow: 0 4px 14px rgba(var(--brand-primary-rgb), 0.35) !important;
			transform: translateY(-1px);
		}

		.layout-menu-horizontal .menu-inner > .menu-item:hover > .menu-link i,
		.layout-menu-horizontal .menu-inner > .menu-item.active > .menu-link i {
			color: #ffffff !important;
		}

		/* Glassmorphic Dropdown Submenus */
		.menu-horizontal .menu-sub {
			background: rgba(255, 255, 255, 0.92) !important;
			backdrop-filter: blur(16px) saturate(180%) !important;
			-webkit-backdrop-filter: blur(16px) saturate(180%) !important;
			border: 1px solid rgba(255, 255, 255, 0.6) !important;
			box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08), 0 2px 8px rgba(0, 0, 0, 0.04) !important;
			border-radius: 12px !important;
			padding: 6px !important;
			min-width: 180px !important;
		}

		.menu-horizontal .menu-sub .menu-link {
			font-size: 13px !important;
			border-radius: 6px !important;
			padding: 0.45rem 0.85rem !important;
			transition: all 0.2s ease !important;
		}

		.menu-horizontal .menu-sub .menu-item.active > .menu-link,
		.menu-horizontal .menu-sub .menu-item:hover > .menu-link {
			background: rgba(var(--brand-primary-rgb), 0.12) !important;
			color: var(--brand-primary) !important;
		}
		.menu-horizontal .menu-sub .menu-item:hover > .menu-link {
			background: rgba(var(--brand-primary-rgb), 0.12) !important;
			color: var(--brand-primary) !important;
		}

		/* Glassmorphic Footer with Gentle Shadow */
		.content-footer {
			background: var(--brand-footer-gradient) !important;
			backdrop-filter: blur(10px) !important;
			-webkit-backdrop-filter: blur(10px) !important;
			border-top: 1px solid rgba(255, 255, 255, 0.5) !important;
			box-shadow: 0 -4px 15px rgba(0, 0, 0, 0.03) !important;
		}

		/* Global Compact Body & Component Typography */
		body,
		html {
			font-size: 13px !important;
			font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
			color: #383e4b;
			-webkit-font-smoothing: antialiased;
		}

		/* Compact Form Controls & Floating Labels */
		.form-control,
		.form-select,
		.input-group-text,
		.form-floating > label,
		.form-label,
		.select2-container--default .select2-selection--single,
		.select2-container--default .select2-selection--multiple {
			font-size: 13px !important;
		}

		/* Global DataTables & Tables Typography Override (Matches Body 13px) */
		table.dataTable,
		table.dataTable th,
		table.dataTable td,
		.dataTables_wrapper,
		.table,
		.table th,
		.table td,
		.table tbody td,
		.table thead th,
		table.dataTable tbody td,
		table.dataTable thead th,
		table.dataTable tbody tr td,
		table.dataTable thead tr th {
			font-size: 13px !important;
			padding-top: 6px !important;
			padding-bottom: 6px !important;
		}

		table.dataTable thead th,
		.table thead th {
			font-size: 12.5px !important;
			font-weight: 600 !important;
			text-transform: uppercase !important;
			letter-spacing: 0.3px !important;
		}

		/* DataTables Controls: Search, Length, Info & Pagination */
		.dataTables_wrapper .dataTables_info,
		.dataTables_wrapper .dataTables_length,
		.dataTables_wrapper .dataTables_filter,
		.dataTables_wrapper .dataTables_paginate {
			font-size: 12px !important;
		}

		.dataTables_wrapper .dataTables_filter input,
		.dataTables_wrapper .dataTables_length select {
			font-size: 12px !important;
			padding: 0.3rem 0.6rem !important;
		}

		.dataTables_wrapper .pagination .page-link {
			font-size: 12px !important;
			padding: 0.35rem 0.65rem !important;
		}

		/* Compact Badges, Buttons, & Card Titles */
		.badge {
			font-size: 11.5px !important;
			font-weight: 500 !important;
		}

		.btn {
			font-size: 13px !important;
		}

		.btn-sm {
			font-size: 12px !important;
		}

		.card-title {
			font-size: 15px !important;
			font-weight: 600 !important;
		}

		/* ========================================================= */
		/* DARK MODE STYLES & OVERRIDES                              */
		/* ========================================================= */
		[data-bs-theme="dark"],
		.dark-style {
			color-scheme: dark;
		}

		[data-bs-theme="dark"] body,
		.dark-style body {
			background-color: #171821 !important;
			color: #d0d2e0 !important;
		}

		[data-bs-theme="dark"] .card,
		.dark-style .card {
			background-color: #212330 !important;
			border-color: rgba(255, 255, 255, 0.07) !important;
			box-shadow: 0 4px 18px rgba(0, 0, 0, 0.25) !important;
			color: #d0d2e0 !important;
		}

		[data-bs-theme="dark"] .card-header,
		.dark-style .card-header {
			background-color: transparent !important;
			border-bottom-color: rgba(255, 255, 255, 0.08) !important;
			color: #ffffff !important;
		}

		[data-bs-theme="dark"] .card-title,
		.dark-style .card-title {
			color: #ffffff !important;
		}

		[data-bs-theme="dark"] .form-control,
		[data-bs-theme="dark"] .form-select,
		[data-bs-theme="dark"] .input-group-text,
		.dark-style .form-control,
		.dark-style .form-select,
		.dark-style .input-group-text {
			background-color: #191b26 !important;
			border-color: rgba(255, 255, 255, 0.12) !important;
			color: #e2e4f0 !important;
		}

		[data-bs-theme="dark"] .form-control:focus,
		[data-bs-theme="dark"] .form-select:focus,
		.dark-style .form-control:focus,
		.dark-style .form-select:focus {
			border-color: var(--brand-primary) !important;
			box-shadow: 0 0 0 0.25rem rgba(var(--brand-primary-rgb), 0.25) !important;
		}

		[data-bs-theme="dark"] .form-floating > label,
		[data-bs-theme="dark"] .form-label,
		.dark-style .form-floating > label,
		.dark-style .form-label {
			color: #a3a6c0 !important;
		}

		/* Tables & DataTables in Dark Mode */
		[data-bs-theme="dark"] table.dataTable,
		[data-bs-theme="dark"] .table,
		.dark-style table.dataTable,
		.dark-style .table {
			color: #d0d2e0 !important;
			border-color: rgba(255, 255, 255, 0.08) !important;
		}

		[data-bs-theme="dark"] table.dataTable thead th,
		[data-bs-theme="dark"] .table thead th,
		.dark-style table.dataTable thead th,
		.dark-style .table thead th {
			background-color: #191b26 !important;
			color: #e2e4f0 !important;
			border-bottom-color: rgba(255, 255, 255, 0.12) !important;
		}

		[data-bs-theme="dark"] table.dataTable tbody td,
		[data-bs-theme="dark"] .table tbody td,
		.dark-style table.dataTable tbody td,
		.dark-style .table tbody td {
			background-color: #212330 !important;
			color: #d0d2e0 !important;
			border-color: rgba(255, 255, 255, 0.06) !important;
		}

		/* Horizontal Menu in Dark Mode */
		[data-bs-theme="dark"] #layout-menu,
		[data-bs-theme="dark"] .layout-menu-horizontal,
		.dark-style #layout-menu,
		.dark-style .layout-menu-horizontal {
			background: linear-gradient(135deg, rgba(33, 35, 48, 0.94), rgba(25, 27, 38, 0.90)) !important;
			border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
			box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3) !important;
		}

		[data-bs-theme="dark"] .layout-menu-horizontal .menu-inner > .menu-item > .menu-link,
		.dark-style .layout-menu-horizontal .menu-inner > .menu-item > .menu-link {
			color: #c0c3d6 !important;
		}

		[data-bs-theme="dark"] .menu-horizontal .menu-sub,
		.dark-style .menu-horizontal .menu-sub {
			background: rgba(33, 35, 48, 0.95) !important;
			border-color: rgba(255, 255, 255, 0.1) !important;
			box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4) !important;
		}

		[data-bs-theme="dark"] .menu-horizontal .menu-sub .menu-link,
		.dark-style .menu-horizontal .menu-sub .menu-link {
			color: #c0c3d6 !important;
		}

		/* Dropdown Menus & Modals in Dark Mode */
		[data-bs-theme="dark"] .dropdown-menu,
		[data-bs-theme="dark"] .modal-content,
		.dark-style .dropdown-menu,
		.dark-style .modal-content {
			background-color: #252736 !important;
			border-color: rgba(255, 255, 255, 0.1) !important;
			color: #d0d2e0 !important;
			box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35) !important;
		}

		[data-bs-theme="dark"] .dropdown-item,
		.dark-style .dropdown-item {
			color: #c0c3d6 !important;
		}

		[data-bs-theme="dark"] .dropdown-item:hover,
		.dark-style .dropdown-item:hover {
			background-color: rgba(var(--brand-primary-rgb), 0.15) !important;
			color: var(--brand-primary) !important;
		}

		/* ========================================================= */
		/* AA CAR RENTAL - GLOBAL BRAND THEME STYLES                 */
		/* ========================================================= */
		:root,
		[data-bs-theme="light"],
		[data-bs-theme="dark"],
		.light-style,
		.dark-style {
			--bs-primary: var(--brand-primary) !important;
			--bs-primary-rgb: var(--brand-primary-rgb) !important;
			--bs-primary-hover: var(--brand-primary-hover) !important;
			--bs-primary-active: var(--brand-primary-active) !important;
			--bs-primary-text-emphasis: var(--brand-primary-emphasis) !important;
			--bs-primary-bg-subtle: var(--brand-tint) !important;
			--bs-primary-border-subtle: var(--brand-border-subtle) !important;
			--bs-primary-contrast: #ffffff !important;
			--bs-link-color: var(--brand-primary) !important;
			--bs-link-hover-color: var(--brand-primary-hover) !important;
			--bs-pagination-active-bg: var(--brand-primary) !important;
			--bs-pagination-active-border-color: var(--brand-primary) !important;
			--bs-pagination-active-color: #ffffff !important;
			--bs-form-check-input-checked-bg-color: var(--brand-primary) !important;
			--bs-form-check-input-checked-border-color: var(--brand-primary) !important;
		}

		/* Primary Buttons */
		.btn-primary {
			background-color: var(--brand-primary) !important;
			border-color: var(--brand-primary) !important;
			color: #ffffff !important;
			box-shadow: 0 2px 6px 0 rgba(var(--brand-primary-rgb), 0.4) !important;
		}

		.btn-primary:hover,
		.btn-primary:focus,
		.btn-primary:focus-visible {
			background-color: var(--brand-primary-hover) !important;
			border-color: var(--brand-primary-hover) !important;
			color: #ffffff !important;
			box-shadow: 0 4px 12px 0 rgba(var(--brand-primary-rgb), 0.5) !important;
		}

		.btn-primary:active,
		.btn-primary.active,
		.btn-primary:focus:active,
		.show > .btn-primary.dropdown-toggle {
			background-color: var(--brand-primary-active) !important;
			border-color: var(--brand-primary-active) !important;
			color: #ffffff !important;
			box-shadow: 0 2px 4px 0 rgba(var(--brand-primary-rgb), 0.4) !important;
		}

		.btn-primary:disabled,
		.btn-primary.disabled {
			background-color: var(--brand-primary) !important;
			border-color: var(--brand-primary) !important;
			color: #ffffff !important;
			opacity: 0.65 !important;
		}

		/* Outline Primary Buttons */
		.btn-outline-primary {
			color: var(--brand-primary) !important;
			border-color: var(--brand-primary) !important;
			background-color: transparent !important;
		}

		.btn-outline-primary:hover,
		.btn-outline-primary:focus {
			background-color: var(--brand-primary) !important;
			border-color: var(--brand-primary) !important;
			color: #ffffff !important;
			box-shadow: 0 4px 12px 0 rgba(var(--brand-primary-rgb), 0.4) !important;
		}

		.btn-outline-primary:active,
		.btn-outline-primary.active,
		.show > .btn-outline-primary.dropdown-toggle {
			background-color: var(--brand-primary-hover) !important;
			border-color: var(--brand-primary-hover) !important;
			color: #ffffff !important;
		}

		/* Label Primary Buttons */
		.btn-label-primary {
			background-color: rgba(var(--brand-primary-rgb), 0.12) !important;
			color: var(--brand-primary) !important;
			border-color: transparent !important;
		}

		.btn-label-primary:hover,
		.btn-label-primary:focus {
			background-color: var(--brand-primary) !important;
			color: #ffffff !important;
		}

		/* DataTables Pagination & Page Numbering */
		.dataTables_wrapper .pagination .page-item.active .page-link,
		.dataTables_paginate .pagination .page-item.active .page-link,
		div.dt-container div.dt-paging ul.pagination .page-item.active .page-link,
		.pagination .page-item.active .page-link,
		.page-item.active .page-link,
		.paginate_button.current,
		.dataTables_paginate .paginate_button.current {
			background-color: var(--brand-primary) !important;
			border-color: var(--brand-primary) !important;
			color: #ffffff !important;
			box-shadow: 0 2px 6px 0 rgba(var(--brand-primary-rgb), 0.4) !important;
		}

		.dataTables_wrapper .pagination .page-item .page-link:hover,
		.dataTables_paginate .pagination .page-item .page-link:hover,
		div.dt-container div.dt-paging ul.pagination .page-item:not(.active) .page-link:hover,
		.pagination .page-item:not(.active) .page-link:hover {
			color: var(--brand-primary) !important;
			background-color: rgba(var(--brand-primary-rgb), 0.08) !important;
			border-color: rgba(var(--brand-primary-rgb), 0.2) !important;
		}

		div.dt-container table.dataTable.table tbody > tr.selected,
		table.dataTable tbody tr.selected {
			background-color: rgba(var(--brand-primary-rgb), 0.08) !important;
		}

		/* Step Wizard / bs-stepper */
		.bs-stepper .step.active .bs-stepper-circle,
		.bs-stepper .step-trigger.active .bs-stepper-circle,
		.bs-stepper .step-trigger:focus .bs-stepper-circle,
		.bs-stepper-header .step.active .bs-stepper-circle,
		.active .bs-stepper-circle {
			border: 3px solid var(--brand-primary) !important;
			background-color: var(--brand-primary) !important;
			color: #ffffff !important;
			box-shadow: 0 3px 9px 0 rgba(var(--brand-primary-rgb), 0.4) !important;
		}

		.bs-stepper .step.crossed .bs-stepper-circle,
		.bs-stepper .step.crossed .step-trigger .bs-stepper-circle,
		.bs-stepper-header .step.crossed .bs-stepper-circle {
			border-color: var(--brand-primary) !important;
			background-color: var(--brand-primary) !important;
			color: #ffffff !important;
		}

		.bs-stepper .step.active .bs-stepper-icon svg,
		.bs-stepper .step.crossed .step-trigger .bs-stepper-icon svg {
			fill: var(--brand-primary) !important;
		}

		.bs-stepper .step.active .bs-stepper-icon .icon-base,
		.bs-stepper .step.crossed .step-trigger .bs-stepper-icon .icon-base {
			color: var(--brand-primary) !important;
		}

		.bs-stepper .step.active .bs-stepper-label .bs-stepper-title,
		.bs-stepper .step.active .bs-stepper-label .bs-stepper-number,
		.bs-stepper .bs-stepper-header .step.active .bs-stepper-label .bs-stepper-title,
		.bs-stepper .bs-stepper-header .step.active .bs-stepper-label .bs-stepper-number {
			color: var(--brand-primary) !important;
		}

		.bs-stepper .step.crossed + .line,
		.bs-stepper-header .step.crossed + .line,
		.bs-stepper-header .line.active,
		.bs-stepper .line.active {
			border-color: var(--brand-primary) !important;
			background-color: var(--brand-primary) !important;
		}

		.bs-stepper .step-trigger:focus {
			color: var(--brand-primary) !important;
		}

		/* Form Elements, Checks, Radios, Switches */
		.form-check-input:checked {
			background-color: var(--brand-primary) !important;
			border-color: var(--brand-primary) !important;
			box-shadow: 0 2px 4px 0 rgba(var(--brand-primary-rgb), 0.4) !important;
		}

		.form-check-input:focus {
			border-color: var(--brand-primary) !important;
			box-shadow: 0 0 0 0.25rem rgba(var(--brand-primary-rgb), 0.25) !important;
		}

		.switch-input:checked ~ .switch-toggle-slider {
			background-color: var(--brand-primary) !important;
		}

		.form-control:focus,
		.form-select:focus {
			border-color: var(--brand-primary) !important;
			box-shadow: 0 0 0 0.25rem rgba(var(--brand-primary-rgb), 0.2) !important;
		}

		.form-floating > .form-control:focus ~ label,
		.form-floating > .form-select:focus ~ label {
			color: var(--brand-primary) !important;
		}

		/* Nav-pills & Tabs */
		.nav-pills .nav-link.active,
		.nav-pills .show > .nav-link {
			background: var(--brand-menu-active) !important;
			color: #ffffff !important;
			box-shadow: 0 4px 12px rgba(var(--brand-primary-rgb), 0.3) !important;
		}

		/* General Badges & Text Utilities */
		.badge.bg-primary {
			background-color: var(--brand-primary) !important;
			color: #ffffff !important;
		}

		.badge.bg-label-primary {
			background-color: rgba(var(--brand-primary-rgb), 0.12) !important;
			color: var(--brand-primary) !important;
		}

		.text-primary {
			color: var(--brand-primary) !important;
		}

		.bg-primary {
			background-color: var(--brand-primary) !important;
		}

		.border-primary {
			border-color: var(--brand-primary) !important;
		}

		.dropdown-item.active,
		.dropdown-item:active {
			background-color: var(--brand-primary) !important;
			color: #ffffff !important;
		}

		.select2-container--default .select2-results__option--highlighted[aria-selected] {
			background-color: var(--brand-primary) !important;
			color: #ffffff !important;
		}

		.flatpickr-day.selected,
		.flatpickr-day.startRange,
		.flatpickr-day.endRange {
			background: var(--brand-primary) !important;
			border-color: var(--brand-primary) !important;
		}

		.flatpickr-day.today {
			border-color: var(--brand-primary) !important;
		}

		/* ========================================================= */
		/* MODAL & SWEETALERT2 BRAND THEME                           */
		/* ========================================================= */
		.modal-content {
			border: none !important;
			border-top: 3px solid var(--brand-primary) !important;
			border-radius: 12px !important;
			overflow: hidden;
			box-shadow: 0 16px 40px rgba(0, 0, 0, 0.18) !important;
		}

		.modal-header {
			background: var(--brand-nav-gradient) !important;
			color: #ffffff !important;
			border-bottom: 1px solid rgba(255, 255, 255, 0.15) !important;
			padding: 0.9rem 1.25rem !important;
		}

		.modal-header .modal-title,
		.modal-header h1,
		.modal-header h2,
		.modal-header h3,
		.modal-header h4,
		.modal-header h5,
		.modal-header h6,
		.modal-header i {
			color: #ffffff !important;
		}

		.modal-header .btn-close {
			filter: brightness(0) invert(1) !important;
			opacity: 0.85 !important;
		}

		.modal-header .btn-close:hover {
			opacity: 1 !important;
		}

		.modal-footer {
			border-top-color: rgba(var(--brand-primary-rgb), 0.12) !important;
		}

		.swal2-popup {
			border-top: 4px solid var(--brand-primary) !important;
			border-radius: 12px !important;
		}

		.swal2-confirm.swal2-styled {
			background: var(--brand-menu-active) !important;
			border-color: var(--brand-primary) !important;
			color: #ffffff !important;
		}

		/* Global Alignment: eliminate double horizontal padding from nested containers */
		.content-wrapper > .container-fluid .container-fluid,
		.content-wrapper > .container-xxl .container-fluid,
		.content-wrapper > .container-fluid .container-xxl,
		.content-wrapper > .container-xxl .container-xxl {
			padding-left: 0 !important;
			padding-right: 0 !important;
		}

		/* Consistent Inner Card Header Look & Feel + Remove Sub-details */
		.content-wrapper .card > .card-header {
			border-bottom: 1px solid var(--brand-border-subtle, rgba(var(--brand-primary-rgb), 0.14)) !important;
			padding: 0.85rem 1.25rem !important;
		}

		.content-wrapper .card > .card-header + .card-body {
			padding-top: 1.25rem !important;
		}

		.content-wrapper .card > .card-header:not(.custom-modal-header):not(.bg-primary):not(.text-white) .card-title:not(.text-white),
		.content-wrapper .card > .card-header:not(.custom-modal-header):not(.bg-primary):not(.text-white) h5:not(.text-white) {
			color: var(--brand-primary) !important;
			font-weight: 600 !important;
		}

		.content-wrapper .card > .card-header > div > small.text-muted,
		.content-wrapper .card > .card-header > small.text-muted {
			display: none !important;
		}

		/* Global Template-Matched Table & List Row Selection (Readable Contrast) */
		table.dataTable tbody tr.selected,
		table.dataTable tbody tr.selected > td,
		table.dataTable tbody tr.selected > th,
		table.dataTable tbody tr.selected:hover,
		table.dataTable tbody tr.selected:hover > *,
		table.dataTable.table-striped > tbody > tr:nth-of-type(odd).selected,
		table.dataTable.table-striped > tbody > tr:nth-of-type(odd).selected > *,
		table tbody tr.selected,
		table tbody tr.selected > td,
		table tbody tr.selected > th,
		table tbody tr.table-active,
		table tbody tr.table-active > td,
		table tbody tr.table-active > th {
			--bs-table-bg-state: var(--brand-primary) !important;
			--bs-table-bg-type: var(--brand-primary) !important;
			--bs-table-accent-bg: var(--brand-primary) !important;
			--bs-table-bg: var(--brand-primary) !important;
			--bs-table-color-state: #ffffff !important;
			--bs-table-color: #ffffff !important;
			background-color: var(--brand-primary) !important;
			color: #ffffff !important;
			box-shadow: inset 0 0 0 9999px var(--brand-primary) !important;
			outline: none !important;
		}

		table tbody tr.selected td *:not(.badge):not(.btn):not(.form-check-input):not(i),
		table tbody tr.table-active td *:not(.badge):not(.btn):not(.form-check-input):not(i) {
			color: #ffffff !important;
		}

		table tbody tr.selected td .text-muted,
		table tbody tr.selected td small,
		table tbody tr.table-active td .text-muted,
		table tbody tr.table-active td small {
			color: rgba(255, 255, 255, 0.88) !important;
		}

		table.dataTable tbody tr:not(.selected):not(.table-active):hover,
		table.dataTable tbody tr:not(.selected):not(.table-active):hover > * {
			--bs-table-bg-state: rgba(var(--brand-primary-rgb), 0.10) !important;
			--bs-table-accent-bg: rgba(var(--brand-primary-rgb), 0.10) !important;
			background-color: rgba(var(--brand-primary-rgb), 0.10) !important;
			box-shadow: inset 0 0 0 9999px rgba(var(--brand-primary-rgb), 0.10) !important;
		}

		.list-group-item.active,
		.list-group-item.active-click {
			background-color: var(--brand-primary) !important;
			border-color: var(--brand-primary) !important;
			color: #ffffff !important;
		}

		.list-group-item.active *:not(.badge):not(.btn),
		.list-group-item.active-click *:not(.badge):not(.btn) {
			color: #ffffff !important;
		}

		.list-group-item.active .text-muted,
		.list-group-item.active small,
		.list-group-item.active-click .text-muted,
		.list-group-item.active-click small {
			color: rgba(255, 255, 255, 0.88) !important;
		}
	</style>

	<script>
	window.APP_COMPANY_BADGES = <?= json_encode($appCompanyBadges, JSON_UNESCAPED_UNICODE) ?>;
	window.PRINT_SETTINGS_BY_COMPANY = <?= json_encode($appPrintSettingsByCompany, JSON_UNESCAPED_UNICODE) ?>;
	window.getReportPrintSettings = function(selectedCompanyId, fallbackSettings) {
		const map = window.PRINT_SETTINGS_BY_COMPANY || {};
		const key = String(selectedCompanyId === undefined || selectedCompanyId === null ? '' : selectedCompanyId).trim();
		if (key === '' || key.toLowerCase() === 'all' || key.toLowerCase() === 'all companies') {
			return map._consolidated || fallbackSettings || {};
		}
		if (map[key]) return map[key];
		// Fallback match by company name
		const low = key.toLowerCase();
		for (const k in map) {
			if (k !== '_consolidated' && map[k] && String(map[k].company_name || '').toLowerCase() === low) {
				return map[k];
			}
		}
		return fallbackSettings || map['1'] || {};
	};
	window.drawJsPdfReportHeader = function(doc, ps, marginX, pageWidth, accentRgb) {
		if (!doc || !ps) return;
		const showLogo = Number(ps.show_logo !== undefined ? ps.show_logo : 1) === 1;
		if (showLogo) {
			if (ps.is_consolidated && (ps.logo1_base64 || ps.logo2_base64)) {
				let lx = marginX;
				if (ps.logo1_base64) {
					try { doc.addImage(ps.logo1_base64, 'PNG', lx, 16, 74, 30); lx += 82; } catch (e) {}
				}
				if (ps.logo2_base64) {
					try { doc.addImage(ps.logo2_base64, 'PNG', lx, 16, 74, 30); } catch (e) {}
				}
			} else if (ps.logo_base64) {
				let logoW = Math.min(130, Math.max(70, Number(ps.logo_width || 120) * 0.8));
				let logoH = Math.min(46, logoW / 2.5);
				try { doc.addImage(ps.logo_base64, 'PNG', marginX, 18, logoW, logoH); } catch (e) {}
			}
		}
		doc.setFont('helvetica', 'bold');
		doc.setFontSize(15);
		doc.setTextColor(accentRgb[0], accentRgb[1], accentRgb[2]);
		doc.text(String(ps.company_name || 'CAR RENTAL PORTAL'), pageWidth / 2, 30, { align: 'center' });

		doc.setFont('helvetica', 'normal');
		doc.setFontSize(9);
		doc.setTextColor(80, 90, 105);
		if (ps.header_subtitle) doc.text(String(ps.header_subtitle), pageWidth / 2, 43, { align: 'center' });
		if (ps.header_address) doc.text(String(ps.header_address), pageWidth / 2, 55, { align: 'center' });

		doc.setFontSize(8);
		let rightX = pageWidth - marginX;
		let rightY = 26;
		if (ps.header_phone) { doc.text('Tel: ' + String(ps.header_phone), rightX, rightY, { align: 'right' }); rightY += 11; }
		if (ps.header_email) { doc.text(String(ps.header_email), rightX, rightY, { align: 'right' }); rightY += 11; }
		if (ps.header_website) { doc.text(String(ps.header_website), rightX, rightY, { align: 'right' }); }

		doc.setDrawColor(accentRgb[0], accentRgb[1], accentRgb[2]);
		doc.setLineWidth(1.2);
		doc.line(marginX, 68, pageWidth - marginX, 68);
	};
	window.renderCompanyBadgeHtml = function(companyName, companyId, extraClass) {
		const name = String(companyName || '').trim();
		if (!name || name === 'N/A') return '';
		const list = Array.isArray(window.APP_COMPANY_BADGES) ? window.APP_COMPANY_BADGES : [];
		let matched = null;
		if (companyId) {
			matched = list.find(c => String(c.ids) === String(companyId));
		}
		if (!matched) {
			const low = name.toLowerCase();
			matched = list.find(c => String(c.company_name || '').trim().toLowerCase() === low)
				|| list.find(c => low.includes('class') && String(c.company_name || '').toLowerCase().includes('class'))
				|| list.find(c => !low.includes('class') && !String(c.company_name || '').toLowerCase().includes('class'));
		}
		const isClass = name.toLowerCase().includes('class');
		const bg = (matched && matched.badge_bg_color) ? matched.badge_bg_color : (isClass ? '#f3e8ff' : '#fff4e5');
		const fg = (matched && matched.badge_text_color) ? matched.badge_text_color : (isClass ? '#381860' : '#b43c00');
		const esc = (s) => String(s).replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
		return `<span class="badge ${extraClass || ''}" style="background-color:${esc(bg)};color:${esc(fg)};border:1px solid ${esc(fg)};font-size:11px;"><i class="ri-building-2-line me-1"></i>${esc(name)}</span>`;
	};

	document.addEventListener('DOMContentLoaded', function() {
		function updateThemeUI(theme) {
			let activeTheme = theme;
			if (theme === 'system') {
				activeTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
			}
			document.documentElement.setAttribute('data-bs-theme', activeTheme);
			if (activeTheme === 'dark') {
				document.documentElement.classList.add('dark-style');
				document.documentElement.classList.remove('light-style');
				let icon = document.getElementById('themeToggleIcon');
				if (icon) icon.className = 'icon-base ri ri-moon-clear-line icon-22px';
			} else {
				document.documentElement.classList.add('light-style');
				document.documentElement.classList.remove('dark-style');
				let icon = document.getElementById('themeToggleIcon');
				if (icon) icon.className = 'icon-base ri ri-sun-line icon-22px';
			}
			localStorage.setItem('app_theme_mode', theme);
		}

		let currentTheme = localStorage.getItem('app_theme_mode') || 'light';
		updateThemeUI(currentTheme);

		document.addEventListener('click', function(e) {
			let themeBtn = e.target.closest('.dropdown-styles [data-theme]');
			if (themeBtn) {
				e.preventDefault();
				let selectedTheme = themeBtn.getAttribute('data-theme');
				updateThemeUI(selectedTheme);
			}
		});
	});
	</script>