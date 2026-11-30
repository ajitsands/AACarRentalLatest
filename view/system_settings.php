<?php
session_start();
if (!isset($_SESSION['user_name'])) {
    header("Location: /");
    exit();
}
include ROOT_PATH . '/view/envinclude.php';
?>
<!DOCTYPE html>
<html
    lang="en"
    class="layout-navbar-fixed layout-menu-fixed layout-wide"
    dir="ltr"
    data-skin="default"
    data-bs-theme="light"
    data-assets-path="<?= $_ENV['BASE_URL'] ?>assets/"
    data-template="horizontal-menu-template-no-customizer">

<head>
    <?php include ROOT_PATH . '/view/templates/head.php'; ?>
    <title>System Settings - AA Car Rental</title>
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/sands/sands_popup.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>alertmessage/css/sands_alert_style.css">
</head>

<body>
    <div id="dropdownContent"></div>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-navbar-full layout-horizontal layout-without-menu">
        <div class="layout-container">
            <!-- Navbar -->
            <?php include ROOT_PATH . '/view/templates/nav.php'; ?>
            <!-- / Navbar -->

            <!-- Layout page -->
            <div class="layout-page">
                <!-- Content wrapper -->
                <div class="content-wrapper">
                    <!-- Menu -->
                    <?php include ROOT_PATH . '/view/templates/menu.php'; ?>
                    <!-- / Menu -->

                    <!-- Content -->
                    <div class="container-fluid flex-grow-1 container-p-y" style="padding-top: 55px !important">
                        
                        <div class="row g-4">
                            <!-- Left Column: Form Settings -->
                            <div class="col-12 col-lg-7">
                                <div class="card shadow-sm border-0 h-100">
                                    <div class="card-header d-flex align-items-center justify-content-between pb-3 border-bottom">
                                        <div>
                                            <h5 class="card-title mb-0">
                                                <i class="ri-settings-3-line me-2 text-primary"></i>Application Settings
                                            </h5>
                                            <small class="text-muted">Configure VAT %, Default Currency, Timezone & Date Formatting</small>
                                        </div>
                                        <div>
                                            <span class="badge bg-label-success" id="settingsStatusBadge">Configured</span>
                                        </div>
                                    </div>
                                    <div class="card-body pt-4">
                                        <form id="systemSettingsForm">
                                            <div class="row g-3 mb-3">
                                                <!-- Country & Currency Setting -->
                                                <div class="col-12 col-md-6">
                                                    <div class="form-floating form-floating-outline">
                                                        <select id="currencySetting" class="form-select" name="currency_setting">
                                                            <option value="BHD|BD" selected>🇧🇭 Bahrain — BHD (BD)</option>
                                                            <option value="SAR|SR">🇸🇦 Saudi Arabia — SAR (SR)</option>
                                                            <option value="AED|AED">🇦🇪 United Arab Emirates — AED</option>
                                                            <option value="KWD|KD">🇰🇼 Kuwait — KWD (KD)</option>
                                                            <option value="OMR|OMR">🇴🇲 Oman — OMR</option>
                                                            <option value="QAR|QR">🇶🇦 Qatar — QAR (QR)</option>
                                                            <option value="INR|₹">🇮🇳 India — INR (₹)</option>
                                                        </select>
                                                        <label for="currencySetting">Default Currency & Country</label>
                                                    </div>
                                                </div>

                                                <!-- VAT Percentage -->
                                                <div class="col-12 col-md-6">
                                                    <div class="form-floating form-floating-outline">
                                                        <input type="number" step="0.01" min="0" max="100" class="form-control" id="vatPercentage" placeholder="10.00" name="vat_percentage" value="10.00">
                                                        <label for="vatPercentage">VAT / Tax Rate (%)</label>
                                                    </div>
                                                </div>

                                                <!-- Timezone -->
                                                <div class="col-12 col-md-6">
                                                    <div class="form-floating form-floating-outline">
                                                        <select id="timezoneSetting" class="form-select" name="timezone">
                                                            <option value="Asia/Bahrain" selected>Bahrain (GMT+3)</option>
                                                            <option value="Asia/Riyadh">Saudi Arabia — Riyadh (GMT+3)</option>
                                                            <option value="Asia/Dubai">UAE — Dubai (GMT+4)</option>
                                                            <option value="Asia/Kuwait">Kuwait (GMT+3)</option>
                                                            <option value="Asia/Muscat">Oman — Muscat (GMT+4)</option>
                                                            <option value="Asia/Qatar">Qatar — Doha (GMT+3)</option>
                                                            <option value="Asia/Kolkata">India — Kolkata (GMT+5:30)</option>
                                                        </select>
                                                        <label for="timezoneSetting">System Timezone</label>
                                                    </div>
                                                </div>

                                                <!-- Date Formatting -->
                                                <div class="col-12 col-md-6">
                                                    <div class="form-floating form-floating-outline">
                                                        <select id="dateFormatSetting" class="form-select" name="date_format">
                                                            <option value="Y-m-d" selected>YYYY-MM-DD (e.g. <?= date('Y-m-d') ?>)</option>
                                                            <option value="d/m/Y">DD/MM/YYYY (e.g. <?= date('d/m/Y') ?>)</option>
                                                            <option value="d-M-Y">DD-MMM-YYYY (e.g. <?= date('d-M-Y') ?>)</option>
                                                            <option value="m/d/Y">MM/DD/YYYY (e.g. <?= date('m/d/Y') ?>)</option>
                                                        </select>
                                                        <label for="dateFormatSetting">Date Format</label>
                                                    </div>
                                                </div>

                                                <!-- Application Color Theme -->
                                                <div class="col-12 col-md-6">
                                                    <label class="form-label small fw-semibold mb-1" for="themePrimaryColor">Application Primary Color</label>
                                                    <div class="input-group input-group-sm">
                                                        <input type="color" class="form-control form-control-color" id="themePrimaryColor" name="theme_primary_color" value="#9b1838" style="max-width: 48px;">
                                                        <input type="text" class="form-control" id="themePrimaryHex" value="#9b1838" maxlength="7">
                                                    </div>
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <label class="form-label small fw-semibold mb-1" for="themeSecondaryColor">Application Secondary / Accent Color</label>
                                                    <div class="input-group input-group-sm">
                                                        <input type="color" class="form-control form-control-color" id="themeSecondaryColor" name="theme_secondary_color" value="#381860" style="max-width: 48px;">
                                                        <input type="text" class="form-control" id="themeSecondaryHex" value="#381860" maxlength="7">
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                                        <span class="small fw-semibold text-muted">Theme Templates / Presets:</span>
                                                        <button type="button" class="btn btn-xs btn-outline-primary" id="btnDefaultAppTheme">
                                                            <i class="ri-restart-line me-1"></i> Set Theme to Default
                                                        </button>
                                                    </div>
                                                    <?php
                                                    $appThemePresets = [
                                                        ['Dual-Brand Mix', '#9b1838', '#6d4c9c'],
                                                        ['Soft Crimson & Rose', '#b8324f', '#e07a94'],
                                                        ['Class Berry & Lavender', '#a82458', '#7c5cbf'],
                                                        ['Warm Amber & Coral', '#e67e22', '#d94862'],
                                                        ['Sky Blue & Indigo', '#3b82f6', '#6366f1'],
                                                        ['Mint Teal & Seafoam', '#14b8a6', '#38bdf8'],
                                                        ['Ocean Azure & Periwinkle', '#0ea5e9', '#818cf8'],
                                                        ['Soft Violet & Lilac', '#7c3aed', '#a78bfa'],
                                                        ['Sage Green & Mint', '#10b981', '#34d399'],
                                                        ['Coral & Peach', '#f97316', '#fb7185'],
                                                        ['Cobalt & Sky', '#2563eb', '#60a5fa'],
                                                        ['Plum & Orchid', '#9333ea', '#c084fc'],
                                                        ['Rosewood & Blush', '#be185d', '#f472b6'],
                                                        ['Warm Gold & Sand', '#d97706', '#f59e0b'],
                                                        ['Cool Slate & Ice Blue', '#475569', '#64748b'],
                                                    ];
                                                    ?>
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        <?php foreach ($appThemePresets as $preset): ?>
                                                            <button type="button"
                                                                    class="btn btn-xs btn-outline-secondary app-theme-preset d-inline-flex align-items-center gap-1"
                                                                    data-primary="<?= $preset[1] ?>"
                                                                    data-secondary="<?= $preset[2] ?>">
                                                                <span class="d-inline-flex align-items-center" style="gap:2px;">
                                                                    <span style="width:9px;height:9px;border-radius:50%;background:<?= $preset[1] ?>;display:inline-block;"></span>
                                                                    <span style="width:9px;height:9px;border-radius:50%;background:<?= $preset[2] ?>;display:inline-block;"></span>
                                                                </span>
                                                                <span><?= htmlspecialchars($preset[0]) ?></span>
                                                            </button>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                                                <button type="button" class="btn btn-secondary" id="btnResetSettings">
                                                    <i class="ri-refresh-line me-1"></i> Reset / Reload
                                                </button>
                                                <button type="button" class="btn btn-primary" id="btnSaveSettings">
                                                    <i class="ri-save-line me-1"></i> Save Settings
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Column: Live Configuration Preview -->
                            <div class="col-12 col-lg-5">
                                <div class="card shadow-sm border-0 h-100">
                                    <div class="card-header pb-3 border-bottom">
                                        <h5 class="card-title mb-0">
                                            <i class="ri-eye-line me-2 text-primary"></i>Live Setting Preview
                                        </h5>
                                        <small class="text-muted">Real-time preview of system formatting</small>
                                    </div>
                                    <div class="card-body pt-4">
                                        <div class="p-3 bg-body rounded-3 mb-3 border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-muted small">Selected Currency:</span>
                                                <span class="fw-semibold text-primary" id="previewCurrency">BHD (BD)</span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-muted small">VAT Rate:</span>
                                                <span class="fw-semibold text-success" id="previewVat">10.00%</span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-muted small">Selected Timezone:</span>
                                                <span class="badge bg-label-info" id="previewTimezone">Asia/Bahrain</span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-muted small">Sample Date Format:</span>
                                                <span class="fw-semibold text-dark" id="previewDateFormat"><?= date('Y-m-d') ?></span>
                                            </div>
                                        </div>

                                        <!-- Sample Financial Calculation Card -->
                                        <div class="p-3 rounded-3 border" style="background-color: #f8f9fa;" id="sampleInvoiceCard">
                                            <h6 class="mb-2 fw-semibold text-secondary">
                                                <i class="ri-calculator-line me-1"></i>Sample Invoice Calculation
                                            </h6>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="small text-muted">Rental Subtotal:</span>
                                                <span class="fw-semibold" id="sampleSubtotal">100.000 BD</span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="small text-muted">VAT Amount:</span>
                                                <span class="fw-semibold text-danger" id="sampleVatAmount">10.000 BD</span>
                                            </div>
                                            <hr class="my-2">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="fw-bold">Grand Total:</span>
                                                <span class="fw-bold text-success fs-6" id="sampleGrandTotal">110.000 BD</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Company Badge Colors Master -->
                        <div class="row g-4 mt-1">
                            <div class="col-12">
                                <div class="card shadow-sm border-0">
                                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between pb-3 border-bottom gap-2">
                                        <div>
                                            <h5 class="card-title mb-0">
                                                <i class="ri-palette-line me-2 text-primary"></i>Company Badge Colors
                                            </h5>
                                            <small class="text-muted">Configure the badge background and text color for each company (displayed on Active Contracts Dashboard &amp; tables)</small>
                                        </div>
                                        <div class="d-flex flex-wrap gap-2">
                                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnDefaultCompanyBadges">
                                                <i class="ri-restart-line me-1"></i> Set to Default
                                            </button>
                                            <button type="button" class="btn btn-primary btn-sm" id="btnSaveCompanyBadges">
                                                <i class="ri-save-line me-1"></i> Save Badge Colors
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body pt-4">
                                        <div class="table-responsive">
                                            <table class="table table-bordered align-middle mb-0" id="companyBadgesTable">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 100px;">Code</th>
                                                        <th>Company Name</th>
                                                        <th style="width: 170px;">Background Color</th>
                                                        <th style="width: 170px;">Text &amp; Border Color</th>
                                                        <th style="width: 240px;">Live Badge Preview</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="companyBadgesBody">
                                                    <tr><td colspan="5" class="text-center text-muted py-3">Loading companies...</td></tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                    <!-- / Content -->

                    <!-- Footer -->
                    <?php include ROOT_PATH . '/view/templates/footer.php'; ?>
                    <!-- / Footer -->
                </div>
                <!-- / Content wrapper -->
            </div>
            <!-- / Layout page -->
        </div>
    </div>

    <!-- Scripts -->
    <?php include ROOT_PATH . '/view/templates/scripts.php'; ?>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/sands/settings.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/sands/sands_popup.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>alertmessage/js/sandsalert.js"></script>

    <script>
    $(document).ready(function() {
        const svgSuccess = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-check-circle"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg> ';
        const svgError = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-alert-circle"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12" y2="16.01"></line></svg> ';

        loadSystemSettings();

        function loadSystemSettings(showToast = false) {
            $.ajax({
                url: '/SystemSettingsController',
                type: 'POST',
                data: { action: 'get_settings' },
                dataType: 'json',
                success: function(res) {
                    if (res.success && res.data) {
                        let d = res.data;
                        let currVal = (d.currency_code || 'BHD') + '|' + (d.currency_symbol || 'BD');
                        $('#currencySetting').val(currVal).trigger('change');
                        $('#vatPercentage').val(parseFloat(d.vat_percentage || 10.00).toFixed(2));
                        $('#timezoneSetting').val(d.timezone || 'Asia/Bahrain').trigger('change');
                        $('#dateFormatSetting').val(d.date_format || 'Y-m-d').trigger('change');
                        let tp = d.theme_primary_color || '#9b1838';
                        let ts = d.theme_secondary_color || '#381860';
                        $('#themePrimaryColor').val(tp);
                        $('#themePrimaryHex').val(tp);
                        $('#themeSecondaryColor').val(ts);
                        $('#themeSecondaryHex').val(ts);
                        applyLiveAppTheme(tp, ts);
                        updatePreview();

                        if (showToast) {
                            setupDropdown('dropdownContent', 'success', svgSuccess + 'Settings Reset to Saved Configuration', 'click');
                        }
                    }
                }
            });
        }

        function formatSampleDate(formatStr) {
            let now = new Date();
            let year = now.getFullYear();
            let month = String(now.getMonth() + 1).padStart(2, '0');
            let day = String(now.getDate()).padStart(2, '0');
            let monthsArr = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            let monthName = monthsArr[now.getMonth()];

            if (formatStr === 'd/m/Y') {
                return `${day}/${month}/${year}`;
            } else if (formatStr === 'd-M-Y') {
                return `${day}-${monthName}-${year}`;
            } else if (formatStr === 'm/d/Y') {
                return `${month}/${day}/${year}`;
            } else {
                return `${year}-${month}-${day}`;
            }
        }

        function updatePreview() {
            let currVal = $('#currencySetting').val() || 'BHD|BD';
            let curr = currVal.split('|');
            let code = curr[0] || 'BHD';
            let sym = curr[1] || 'BD';
            let vat = parseFloat($('#vatPercentage').val() || 10).toFixed(2);
            let tz = $('#timezoneSetting').val();
            let df = $('#dateFormatSetting').val();

            $('#previewCurrency').text(code + ' (' + sym + ')');
            $('#previewVat').text(vat + '%');
            $('#previewTimezone').text(tz);
            $('#previewDateFormat').text(formatSampleDate(df));

            let sampleSub = 100.00;
            let sampleVat = sampleSub * (parseFloat(vat) / 100);
            let sampleTotal = sampleSub + sampleVat;

            $('#sampleSubtotal').text(sampleSub.toFixed(3) + ' ' + sym);
            $('#sampleVatAmount').text(sampleVat.toFixed(3) + ' ' + sym);
            $('#sampleGrandTotal').text(sampleTotal.toFixed(3) + ' ' + sym);
        }

        $('#currencySetting, #vatPercentage, #timezoneSetting, #dateFormatSetting').on('change input', function() {
            updatePreview();
        });

        $('#btnResetSettings').click(function(e) {
            e.preventDefault();
            loadSystemSettings(true);
        });

        $('#btnSaveSettings').click(function(e) {
            e.preventDefault();
            if (typeof SaNDSAlert === 'function') {
                SaNDSAlert(
                    'Are you sure you want to save system configuration settings?',
                    'SaveSystemSettings',
                    'warning',
                    '#f39c12',
                    'Yes Save',
                    'Cancel',
                    'Save Settings'
                );
            } else {
                executeSaveSettings();
            }
        });

        $(document).on('click', '#msg_popup_confirmed', function() {
            let action = $('#message_matter').attr('data-switch-values');
            if (action === 'SaveSystemSettings') {
                executeSaveSettings();
            }
            closePopup();
        });

        $(document).on('click', '#msg_popup_canceled', function() {
            closePopup();
        });

        function closePopup() {
            if ($('#popupOverlay').length) $('#popupOverlay').hide();
            if ($('#popupContainer').length) $('#popupContainer').hide();
        }

        function applyLiveAppTheme(primary, secondary) {
            if (!/^#[0-9a-fA-F]{6}$/.test(primary)) return;
            if (!/^#[0-9a-fA-F]{6}$/.test(secondary)) secondary = '#381860';
            const root = document.documentElement;
            const r = parseInt(primary.slice(1, 3), 16);
            const g = parseInt(primary.slice(3, 5), 16);
            const b = parseInt(primary.slice(5, 7), 16);
            root.style.setProperty('--brand-primary', primary);
            root.style.setProperty('--brand-primary-rgb', `${r}, ${g}, ${b}`);
            root.style.setProperty('--brand-primary-hover', primary);
            root.style.setProperty('--brand-primary-active', secondary);
            root.style.setProperty('--brand-accent', secondary);
            root.style.setProperty('--brand-nav-gradient', `linear-gradient(135deg, #1f1b1b 0%, ${secondary} 48%, ${primary} 100%)`);
            root.style.setProperty('--brand-menu-active', `linear-gradient(135deg, ${primary}, ${secondary})`);
            root.style.setProperty('--brand-tint', `rgba(${r}, ${g}, ${b}, 0.08)`);
        }

        $('#themePrimaryColor').on('input change', function() {
            $('#themePrimaryHex').val(this.value);
            applyLiveAppTheme(this.value, $('#themeSecondaryColor').val());
        });
        $('#themeSecondaryColor').on('input change', function() {
            $('#themeSecondaryHex').val(this.value);
            applyLiveAppTheme($('#themePrimaryColor').val(), this.value);
        });
        $('#themePrimaryHex').on('input', function() {
            if (/^#[0-9a-fA-F]{6}$/.test(this.value)) {
                $('#themePrimaryColor').val(this.value);
                applyLiveAppTheme(this.value, $('#themeSecondaryColor').val());
            }
        });
        $('#themeSecondaryHex').on('input', function() {
            if (/^#[0-9a-fA-F]{6}$/.test(this.value)) {
                $('#themeSecondaryColor').val(this.value);
                applyLiveAppTheme($('#themePrimaryColor').val(), this.value);
            }
        });
        $(document).on('click', '.app-theme-preset', function() {
            const p = $(this).data('primary');
            const s = $(this).data('secondary');
            $('#themePrimaryColor, #themePrimaryHex').val(p);
            $('#themeSecondaryColor, #themeSecondaryHex').val(s);
            applyLiveAppTheme(p, s);
        });

        $('#btnDefaultAppTheme').on('click', function() {
            const defP = '#9b1838';
            const defS = '#381860';
            $('#themePrimaryColor, #themePrimaryHex').val(defP);
            $('#themeSecondaryColor, #themeSecondaryHex').val(defS);
            applyLiveAppTheme(defP, defS);
            executeSaveSettings();
        });

        function executeSaveSettings() {
            let currVal = $('#currencySetting').val() || 'BHD|BD';
            let curr = currVal.split('|');
            let formData = {
                action: 'save_settings',
                currency_code: curr[0] || 'BHD',
                currency_symbol: curr[1] || 'BD',
                vat_percentage: $('#vatPercentage').val() || 10.00,
                timezone: $('#timezoneSetting').val() || 'Asia/Bahrain',
                date_format: $('#dateFormatSetting').val() || 'Y-m-d',
                theme_primary_color: $('#themePrimaryColor').val() || '#9b1838',
                theme_secondary_color: $('#themeSecondaryColor').val() || '#381860'
            };

            $.ajax({
                url: '/SystemSettingsController',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(res) {
                    if (res && (res.status === true || res.success === true)) {
                        setupDropdown('dropdownContent', 'success', svgSuccess + (res.message || 'Settings saved successfully'), 'click');
                        loadSystemSettings();
                    } else {
                        let errMsg = (res && res.message) ? res.message : 'Error saving settings';
                        setupDropdown('dropdownContent', 'error', svgError + errMsg, 'click');
                    }
                },
                error: function() {
                    setupDropdown('dropdownContent', 'error', svgError + 'Failed to save settings', 'click');
                }
            });
        }

        function loadCompanyBadges() {
            $.ajax({
                url: '/SystemSettingsController',
                type: 'POST',
                data: { action: 'get_company_badges' },
                dataType: 'json',
                success: function(res) {
                    const $tbody = $('#companyBadgesBody');
                    if (!res || !res.success || !Array.isArray(res.data) || !res.data.length) {
                        $tbody.html('<tr><td colspan="5" class="text-center text-muted py-3">No active companies found.</td></tr>');
                        return;
                    }
                    let html = '';
                    res.data.forEach(c => {
                        const bg = c.badge_bg_color || '#fff4e5';
                        const fg = c.badge_text_color || '#b43c00';
                        const nameEsc = $('<div>').text(c.company_name || '').html();
                        const codeEsc = $('<div>').text(c.company_code || '').html();
                        html += `
                            <tr data-company-id="${c.ids}">
                                <td><span class="fw-semibold">${codeEsc}</span></td>
                                <td class="fw-semibold">${nameEsc}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="color" class="form-control form-control-color badge-bg-input" value="${bg}" style="width: 44px; height: 34px; padding: 2px;">
                                        <code class="small badge-bg-hex">${bg}</code>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="color" class="form-control form-control-color badge-fg-input" value="${fg}" style="width: 44px; height: 34px; padding: 2px;">
                                        <code class="small badge-fg-hex">${fg}</code>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-live-preview" style="background-color: ${bg}; color: ${fg}; border: 1px solid ${fg};">
                                        <i class="ri-building-2-line me-1"></i>${nameEsc}
                                    </span>
                                </td>
                            </tr>
                        `;
                    });
                    $tbody.html(html);
                }
            });
        }

        $(document).on('input change', '.badge-bg-input, .badge-fg-input', function() {
            const $tr = $(this).closest('tr');
            const bg = $tr.find('.badge-bg-input').val();
            const fg = $tr.find('.badge-fg-input').val();
            $tr.find('.badge-bg-hex').text(bg);
            $tr.find('.badge-fg-hex').text(fg);
            $tr.find('.badge-live-preview').css({
                'background-color': bg,
                'color': fg,
                'border': '1px solid ' + fg
            });
        });

        $('#btnSaveCompanyBadges').on('click', function() {
            const items = [];
            $('#companyBadgesBody tr[data-company-id]').each(function() {
                items.push({
                    ids: $(this).data('company-id'),
                    badge_bg_color: $(this).find('.badge-bg-input').val(),
                    badge_text_color: $(this).find('.badge-fg-input').val()
                });
            });
            $.ajax({
                url: '/SystemSettingsController',
                type: 'POST',
                data: { action: 'save_company_badges', items: JSON.stringify(items) },
                dataType: 'json',
                success: function(res) {
                    if (res && (res.status === true || res.success === true)) {
                        setupDropdown('dropdownContent', 'success', svgSuccess + (res.message || 'Company badge colors updated'), 'click');
                    } else {
                        setupDropdown('dropdownContent', 'error', svgError + ((res && res.message) || 'Failed to save badge colors'), 'click');
                    }
                },
                error: function() {
                    setupDropdown('dropdownContent', 'error', svgError + 'Failed to save badge colors', 'click');
                }
            });
        });

        $('#btnDefaultCompanyBadges').on('click', function() {
            $('#companyBadgesBody tr[data-company-id]').each(function() {
                const cid = String($(this).data('company-id'));
                const defBg = (cid === '2') ? '#f3e8ff' : '#fff4e5';
                const defFg = (cid === '2') ? '#381860' : '#b43c00';
                $(this).find('.badge-bg-input').val(defBg);
                $(this).find('.badge-fg-input').val(defFg);
                $(this).find('.badge-bg-hex').text(defBg);
                $(this).find('.badge-fg-hex').text(defFg);
                $(this).find('.badge-live-preview').css({
                    'background-color': defBg,
                    'color': defFg,
                    'border': '1px solid ' + defFg
                });
            });
            $('#btnSaveCompanyBadges').trigger('click');
        });

        loadCompanyBadges();
    });
    </script>
</body>
</html>
