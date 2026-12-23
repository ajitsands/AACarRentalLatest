<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: /");
    exit;
}

if (!class_exists('CommonPDOModel')) {
    require_once ROOT_PATH . '/model/common/pdoCommonFunctions.php';
}
$pdoObj = new CommonPDOModel();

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
$companyIdsStr  = !empty($userCompanyIds) ? implode(',', array_map('intval', $userCompanyIds)) : '1';

if ($isSuperAdmin) {
    $compSql = "SELECT ids, company_name FROM tbl_company WHERE status='Active' ORDER BY ids ASC";
} else {
    $compSql = "SELECT ids, company_name FROM tbl_company WHERE status='Active' AND ids IN ($companyIdsStr) ORDER BY ids ASC";
}
$compRes = $pdoObj->selectexecuteQuery($compSql);
$allowedCompanies = $compRes ? $compRes->fetchAll(PDO::FETCH_ASSOC) : [];
$defaultCompanyId = ($isSuperAdmin || count($allowedCompanies) > 1)
    ? 'all'
    : strval($allowedCompanies[0]['ids'] ?? ($_SESSION['company_id'] ?? '1'));

$statusRes = $pdoObj->selectexecuteQuery("SELECT status_name FROM tbl_contract_status_colors ORDER BY ids ASC");
$statusList = $statusRes ? $statusRes->fetchAll(PDO::FETCH_COLUMN) : [];
if (empty($statusList)) {
    $statusList = ['Rentout', 'Returned', 'Extended', 'Generated'];
}
?>
<!doctype html>
<html lang="en" class="layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr" data-skin="default" data-bs-theme="light" data-assets-path="../assets/" data-template="horizontal-menu-template">
<head>
    <?php include ROOT_PATH . '/view/templates/title.php'; ?>
    <?php include ROOT_PATH . '/view/templates/head.php'; ?>
    <link rel="stylesheet" href="../assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="../assets/vendor/libs/select2/select2.css" />
    <style>
        .kpi-card {
            border: 0;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            overflow: hidden;
            position: relative;
        }
        .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.08);
        }
        .kpi-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 4px; height: 100%;
        }
        .kpi-blue::before { background: #1b3d94; }
        .kpi-green::before { background: #28c76f; }
        .kpi-amber::before { background: #ff9f43; }
        .kpi-indigo::before { background: #696cff; }
        .kpi-icon-box {
            width: 40px; height: 40px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.25rem; color: #fff;
        }
        #tbl_agreement_status thead th {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            font-weight: 700;
            background-color: var(--brand-tint, #f4f6fa) !important;
            color: var(--brand-primary, #1b3d94) !important;
            border-bottom: 2px solid var(--brand-primary, #d5dbe8) !important;
            white-space: nowrap;
        }
        #tbl_agreement_status tbody td {
            vertical-align: middle;
            font-size: 0.82rem;
        }
    </style>
</head>
<body>
<div class="layout-wrapper layout-navbar-full layout-horizontal layout-without-menu">
    <div class="layout-container">
        <?php include ROOT_PATH . '/view/templates/nav.php'; ?>
        <div class="layout-page">
            <div class="content-wrapper">
                <?php include ROOT_PATH . '/view/templates/menu.php'; ?>

                <div class="container-fluid flex-grow-1 container-p-y">
                    <!-- Action Bar -->
                    <div class="d-flex justify-content-end align-items-center mb-3 gap-2 no-print">
                        <span class="badge bg-label-primary fs-6 px-3 py-1 me-auto">
                            <i class="ri-file-list-3-line me-1"></i> Records Found: <strong id="agr_count_badge">0</strong>
                        </span>
                        <button type="button" id="btn_export_pdf" class="btn btn-outline-danger btn-sm">
                            <i class="ri ri-file-pdf-2-line me-1"></i> Export to PDF
                        </button>
                        <button type="button" id="btn_export_excel" class="btn btn-outline-success btn-sm">
                            <i class="ri ri-file-excel-2-line me-1"></i> Export to Excel
                        </button>
                    </div>

                    <!-- Filter Card -->
                    <div class="card mb-4 border-0 shadow-sm">
                        <div class="card-body p-3">
                            <div class="row g-3 align-items-end">
                                <div class="col-12 col-md-3">
                                    <label class="form-label small fw-semibold mb-1" for="filter_company">Company</label>
                                    <select id="filter_company" class="form-select form-select-sm select2">
                                        <?php if ($isSuperAdmin || count($allowedCompanies) > 1): ?>
                                            <option value="all">All Companies</option>
                                        <?php endif; ?>
                                        <?php foreach ($allowedCompanies as $comp): ?>
                                            <option value="<?= htmlspecialchars($comp['ids']) ?>" <?= strval($comp['ids']) === $defaultCompanyId ? 'selected' : '' ?>><?= htmlspecialchars($comp['company_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold mb-1" for="filter_from_date">From</label>
                                    <input type="date" id="filter_from_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold mb-1" for="filter_to_date">To</label>
                                    <input type="date" id="filter_to_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="col-12 col-md-2">
                                    <label class="form-label small fw-semibold mb-1" for="filter_status">Status</label>
                                    <select id="filter_status" class="form-select form-select-sm">
                                        <option value="All">All</option>
                                        <?php foreach ($statusList as $st): ?>
                                            <option value="<?= htmlspecialchars($st) ?>"><?= htmlspecialchars($st) ?></option>
                                        <?php endforeach; ?>
                                        <?php if (!in_array('Closed', $statusList)): ?>
                                            <option value="Closed">Closed</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-auto d-flex gap-2">
                                    <button type="button" id="btn_show_report" class="btn btn-primary btn-sm px-3">
                                        <i class="ri-search-line me-1"></i> Show
                                    </button>
                                    <button type="button" id="btn_reset_report" class="btn btn-outline-secondary btn-sm" title="Reset">
                                        <i class="ri-refresh-line"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Results Table -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-3">
                            <div class="table-responsive">
                                <table id="tbl_agreement_status" class="table table-bordered table-hover table-sm w-100">
                                    <thead>
                                        <tr>
                                            <th class="text-center">#</th>
                                            <th>RA#</th>
                                            <th>Reg.No</th>
                                            <th>Customer Name</th>
                                            <th>Start Dt.</th>
                                            <th>Mobile#</th>
                                            <th>Rent Type</th>
                                            <th>Status</th>
                                            <th>Status Date</th>
                                            <th>Make</th>
                                            <th>Model</th>
                                            <th>Cust.Type</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <?php include ROOT_PATH . '/view/templates/footer.php'; ?>
            </div>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/view/templates/VehicleContractList/quick_view_contract_modal.php'; ?>

<?php include ROOT_PATH . '/view/templates/scripts.php'; ?>
<script src="../assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
<script src="../assets/vendor/libs/select2/select2.js"></script>
<script src="../httpdocs/user_js/car_survey_widget.js?v=<?= time() ?>"></script>
<script>
$(document).ready(function () {
    let reportDataCache = [];
    const defaultCompanyVal = <?= json_encode($defaultCompanyId) ?>;

    $('#filter_company').select2({ width: '100%' });

    const agrTable = $('#tbl_agreement_status').DataTable({
        data: [],
        pageLength: 25,
        ordering: false,
        columns: [
            { data: null, className: 'text-center', render: (d, t, r, m) => m.row + 1 },
            {
                data: 'ra_no',
                render: (d, t, r) => {
                    if (t === 'filter' || t === 'sort') return `${d || ''} ${r.company_name || ''}`;
                    const esc = s => $('<div>').text(s || '').html();
                    const compBadge = (typeof window.renderCompanyBadgeHtml === 'function')
                        ? window.renderCompanyBadgeHtml(r.company_name, r.company_id)
                        : `<span class="badge bg-label-secondary">${esc(r.company_name)}</span>`;
                    return `<div><a href="javascript:void(0)" class="fw-bold text-primary btn-view-contract-modal" data-id="${r.ids}" data-vehicle="${r.vehicle_id || ''}" data-customer="${esc(r.customer_code)}" data-model="${r.model_id || ''}" title="View Contract Details">${esc(d || '-')} <i class="ri-external-link-line small"></i></a></div><div class="mt-1">${compBadge}</div>`;
                }
            },
            { data: 'reg_no', render: d => `<span class="fw-semibold">${$('<div>').text(d || '-').html()}</span>` },
            {
                data: 'customer_name',
                render: (d, t, r) => {
                    if (t === 'filter' || t === 'sort') return `${d || 'NOT SPECIFIED'} ${r.customer_code || ''} ${r.customer_cpr || ''} ${r.mobile || ''}`;
                    const esc = s => $('<div>').text(s || '').html();
                    const codeBadge = r.customer_code ? `<span class="badge bg-label-secondary ms-1" style="font-size:10px;">${esc(r.customer_code)}</span>` : '';
                    const mobText = (r.mobile && r.mobile !== '00') ? `<span class="me-2"><i class="ri-phone-line me-1"></i>${esc(r.mobile)}</span>` : '';
                    const cprText = r.customer_cpr ? `<span><i class="ri-id-card-line me-1"></i>CPR: ${esc(r.customer_cpr)}</span>` : '';
                    const subLine = (mobText || cprText) ? `<div class="small text-muted mt-1">${mobText}${cprText}</div>` : '';
                    return `<div><strong class="text-dark">${esc(d || 'NOT SPECIFIED')}</strong>${codeBadge}</div>${subLine}`;
                }
            },
            { data: 'start_dt', className: 'text-nowrap' },
            { data: 'mobile', className: 'text-nowrap' },
            { data: 'rent_type', render: d => `<span class="badge bg-label-info">${$('<div>').text(d || '-').html()}</span>` },
            {
                data: 'status',
                render: d => (typeof window.getContractStatusBadgeHtml === 'function')
                    ? window.getContractStatusBadgeHtml(d)
                    : `<span class="badge bg-secondary">${$('<div>').text(d || '-').html()}</span>`
            },
            {
                data: 'status_date',
                className: 'text-nowrap',
                render: (d, t, r) => {
                    if (t === 'filter' || t === 'sort') return `${r.status_date_label || ''} ${d || ''} ${r.agreement_dt || ''} ${r.extend_dt || ''} ${r.return_dt || ''}`;
                    const esc = s => $('<div>').text(s || '').html();
                    const lbl = (r.status_date_label || 'Agreement').toLowerCase();
                    let theme = { bg: '#fffbeb', border: '#fcd34d', color: '#b45309', icon: 'ri-file-check-fill' };
                    if (lbl === 'returned' || lbl === 'closed') {
                        theme = { bg: '#ecfdf5', border: '#6ee7b7', color: '#047857', icon: 'ri-checkbox-circle-fill' };
                    } else if (lbl === 'extended') {
                        theme = { bg: '#eff6ff', border: '#93c5fd', color: '#1d4ed8', icon: 'ri-calendar-event-fill' };
                    }
                    let sub = [];
                    if (r.agreement_dt && r.agreement_dt !== '-' && lbl !== 'agreement') sub.push(`<span class="me-2"><i class="ri-file-text-line"></i> Agr: ${esc(r.agreement_dt)}</span>`);
                    if (r.extend_dt && lbl !== 'extended') sub.push(`<span class="me-2"><i class="ri-time-line"></i> Ext: ${esc(r.extend_dt)}</span>`);
                    if (r.return_dt && lbl !== 'returned') sub.push(`<span><i class="ri-arrow-go-back-line"></i> Ret: ${esc(r.return_dt)}</span>`);
                    return `
                        <div class="d-inline-flex align-items-center gap-2 px-2 py-1 rounded-2" style="background:${theme.bg}; border:1px solid ${theme.border}; box-shadow:0 1px 2px rgba(0,0,0,0.04);">
                            <i class="${theme.icon} fs-6" style="color:${theme.color};"></i>
                            <div class="lh-sm">
                                <div class="text-uppercase fw-bold" style="font-size:0.62rem; letter-spacing:0.5px; color:${theme.color};">${esc(r.status_date_label || 'Date')}</div>
                                <div class="fw-bold text-dark" style="font-size:0.82rem;">${esc(d || '-')}</div>
                            </div>
                        </div>` +
                        (sub.length ? `<div class="text-muted mt-1" style="font-size:0.7rem;">${sub.join('')}</div>` : '');
                }
            },
            { data: 'make' },
            { data: 'model' },
            { data: 'cust_type', render: d => `<span class="badge bg-label-dark">${$('<div>').text(d || 'WALK-IN').html()}</span>` }
        ],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search RA#, name, mobile, CPR, vehicle #...",
            emptyTable: "No agreements found for the selected criteria."
        }
    });

    function loadAgreementStatusReport() {
        const payload = {
            action: 'list',
            company_id: $('#filter_company').val() || 'all',
            from_date: $('#filter_from_date').val() || '',
            to_date: $('#filter_to_date').val() || '',
            status: $('#filter_status').val() || 'All'
        };

        $.ajax({
            url: '/AgreementStatusReportController',
            type: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify(payload),
            success: function (res) {
                const rows = (res && res.status && Array.isArray(res.data)) ? res.data : [];
                reportDataCache = rows;
                agrTable.clear().rows.add(rows).draw();

                $('#agr_count_badge').text(rows.length);
                $('#kpi_total').text(rows.length);
                $('#kpi_rentout').text(rows.filter(r => (r.status || '').toLowerCase() === 'rentout').length);
                $('#kpi_closed').text(rows.filter(r => ['returned', 'closed'].includes((r.status || '').toLowerCase())).length);
                $('#kpi_extended').text(rows.filter(r => (r.status || '').toLowerCase() === 'extended').length);
            },
            error: function () {
                agrTable.clear().draw();
            }
        });
    }

    $('#btn_show_report').on('click', loadAgreementStatusReport);
    $('#filter_company, #filter_status').on('change', loadAgreementStatusReport);

    $('#btn_reset_report').on('click', function () {
        $('#filter_company').val(defaultCompanyVal).trigger('change.select2');
        $('#filter_from_date').val('<?= date('Y-m-d') ?>');
        $('#filter_to_date').val('<?= date('Y-m-d') ?>');
        $('#filter_status').val('All');
        loadAgreementStatusReport();
    });

    $('#btn_export_pdf').on('click', function () {
        const params = new URLSearchParams({
            company_id: $('#filter_company').val() || 'all',
            from_date: $('#filter_from_date').val() || '',
            to_date: $('#filter_to_date').val() || '',
            status: $('#filter_status').val() || 'All'
        });
        window.open('/AgreementStatusReportExport?' + params.toString(), '_blank');
    });

    $('#btn_export_excel').on('click', function () {
        if (!reportDataCache.length) {
            alert('No agreement records to export.');
            return;
        }
        const headers = ['#', 'Company', 'RA#', 'Reg.No', 'Customer Name', 'Start Dt.', 'Mobile#', 'Rent Type', 'Status', 'Status Date', 'Make', 'Model', 'Cust.Type'];
        const csvRows = [headers.join(',')];
        reportDataCache.forEach((r, i) => {
            const vals = [i + 1, r.company_name, r.ra_no, r.reg_no, r.customer_name, r.start_dt, r.mobile, r.rent_type, r.status, `${r.status_date_label || ''}: ${r.status_date || ''}`, r.make, r.model, r.cust_type];
            csvRows.push(vals.map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(','));
        });
        const blob = new Blob([csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'Agreement_Status_Report.csv';
        link.click();
    });

    $(document).on('click', '.btn-view-contract-modal', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        const row = reportDataCache.find(r => String(r.ids) === String(id));
        if (row) {
            openQuickViewContractModal(row);
        }
    });

    $(document).on('click', '#qvPrintBtn', function () {
        const agr = $.trim($(this).data('agreement') || '');
        if (!agr) return;
        fetch('/controller/ajax_encrypt_contract.php?contract_no=' + encodeURIComponent(agr))
            .then(r => r.text())
            .then(token => {
                if (token && token.trim()) window.open('/PrintAgreement?token=' + encodeURIComponent(token.trim()), '_blank');
            });
    });

    $(document).on('click', '.qv-print-receipt', function () {
        const recNo = $.trim($(this).data('receipt') || '');
        if (!recNo) return;
        fetch('/controller/ajax_encrypt_contract.php?contract_no=' + encodeURIComponent(recNo))
            .then(r => r.text())
            .then(token => {
                if (token && token.trim()) window.open('/CashMemoPrint?token=' + encodeURIComponent(token.trim()), '_blank');
            });
    });

    loadAgreementStatusReport();
});

function qvFormatDateTime(dtStr) {
    if (!dtStr || dtStr === '-' || String(dtStr).startsWith('0000')) return '-';
    const s = String(dtStr).replace('T', ' ').trim();
    const m = s.match(/^(\d{4})-(\d{2})-(\d{2})(?:\s+(\d{2}):(\d{2}))?/);
    if (!m) return s;
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const mon = months[parseInt(m[2], 10) - 1] || m[2];
    const time = (m[4] !== undefined && m[5] !== undefined) ? `, ${m[4]}:${m[5]}` : '';
    return `${m[3]} ${mon} ${m[1]}${time}`;
}

function openQuickViewContractModal(row) {
    const esc = s => $('<div>').text(s || '').html();
    $('#qvAgreementTitle').text(row.ra_no || '-');
    $('#qvPrintBtn').data('agreement', row.ra_no || '');
    $('#qvAgreementDate').text(row.agreement_dt || '-');
    $('#qvBookingNo').text('-');
    $('#qvCompany').text(row.company_name || '-');
    const stHtml = (typeof window.getContractStatusBadgeHtml === 'function')
        ? window.getContractStatusBadgeHtml(row.status)
        : `<span class="badge bg-label-primary">${esc(row.status || '-')}</span>`;
    $('#qvStatusBadge').html(stHtml);

    $('#qvCustomerName').text(row.customer_name || '-');
    $('#qvCustomerCode').text(row.customer_code || '-');
    $('#qvCustomerCpr').text('-');
    $('#qvCustomerPhone').text(row.mobile || '-');
    $('#qvCustomerEmail').text('-');

    $('#qvVehicleNo').text(row.reg_no || '-');
    $('#qvVehicleModel').text([row.make, row.model].filter(x => x && x !== '-').join(' / ') || '-');
    $('#qvVehicleYearColor').text('-');
    $('#qvChassisNo').text('-');
    $('#qvRateType').text(row.rent_type || '-');
    $('#qvStartDate').text(row.start_dt || '-');
    $('#qvEndDate').text('-');

    $('#qvContractTotal, #qvReceivedAmt, #qvToCollectExcl, #qvOverdueAmt, #qvToCollectIncl, #qvTotalAmount').text('0.000 BHD');
    $('#qvOverdueDays').text('');
    $('#qvNotes').text('');

    $('#qvKmOut, #qvFuelOut, #qvDtOut, #qvCustDriverName, #qvCustDriverCpr, #qvCustDriverContact, #qvCompanyDriver').text('Loading...');
    $('#qvChecklistBadges, #qvExtensionsBody').empty();
    $('#qvReturnChecklistBadges').html('<span class="text-muted small">-</span>');
    $('#qvRentoutImages').html('<span class="text-muted small">No rentout images</span>');
    $('#qvReturnImages').html('<span class="text-muted small">No return images</span>');
    $('#qvExtensionsSection, #qvSurveyInCol, #qvReturnImagesWrap, #qvReceiverSignCol').addClass('d-none');
    $('#qvSurveyOutCol').attr('class', 'col-12');
    $('#qvHirerSignCol, #qvDeliveredSignCol').attr('class', 'col-6');
    $('#qvHirerSignBox, #qvDeliveredSignBox, #qvReceiverSignBox').html('-');
    $('#qvHirerSignName, #qvHirerSignDate, #qvDeliveredSignName, #qvDeliveredSignDate, #qvReceiverSignName, #qvReceiverSignDate').text('-');
    $('#qvReplacementCountInfo').html('<span class="badge bg-label-secondary">0 (None)</span>');
    $('#qvReplTabBadge').text('0').attr('class', 'badge bg-secondary ms-1');
    $('#qvReplacementsContainer').html('<div class="text-center text-muted py-4">Loading...</div>');
    $('#qv-tab-main-btn').tab('show');

    if (window.CarSurveyWidget) {
        CarSurveyWidget.init('qvSurveyOutCanvas', [], { readOnly: true });
        CarSurveyWidget.init('qvSurveyInCanvas', [], { readOnly: true });
    }

    bootstrap.Modal.getOrCreateInstance(document.getElementById('quickViewContractModal')).show();

    $.ajax({
        url: '/ContractListController',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            action: 'GetContractDetails',
            agreementid: row.ids,
            vehicleid: row.vehicle_id || '',
            customer_code: row.customer_code || '',
            model_ids: row.model_id || ''
        }),
        success: function (res) {
            const d = (typeof res === 'string') ? JSON.parse(res) : res;
            if (!d || !d.contract) return;
            const c = d.contract;
            const cust = d.customer || {};
            const veh = d.vehicle || {};

            if (cust.customer_cr_cpr) $('#qvCustomerCpr').text(cust.customer_cr_cpr);
            if (cust.customer_email) $('#qvCustomerEmail').text(cust.customer_email);
            if (cust.customer_mobile) $('#qvCustomerPhone').text(cust.customer_mobile);

            if (veh.category_name || veh.model_names) {
                $('#qvVehicleModel').text([veh.category_name, veh.model_names].filter(Boolean).join(' / '));
            }
            if (veh.vehicle_year || veh.vehicle_color) {
                $('#qvVehicleYearColor').text([veh.vehicle_year, veh.vehicle_color].filter(Boolean).join(' / '));
            }
            if (veh.chassis_number) $('#qvChassisNo').text(veh.chassis_number);

            if (c.agreement_date || c.created_at) {
                $('#qvAgreementDate').text(qvFormatDateTime(c.agreement_date || c.created_at));
            }
            if (c.agreement_group_ref_no) $('#qvBookingNo').text(c.agreement_group_ref_no);
            if (c.service_start_date_time) $('#qvStartDate').text(qvFormatDateTime(c.service_start_date_time));
            if (c.service_end_date_time) $('#qvEndDate').text(qvFormatDateTime(c.service_end_date_time));

            let cdJson = {};
            try { cdJson = JSON.parse(c.contract_details_json || '{}') || {}; } catch (e) {}
            if (cdJson.rate_type || c.rate_type) $('#qvRateType').text(cdJson.rate_type || c.rate_type);

            const cTotal = Number(cdJson.total_amt || c.contract_total_amount || c.grand_total || 0);
            $('#qvContractTotal').text(cTotal.toFixed(3) + ' BHD');
            $('#qvTotalAmount').text(cTotal.toFixed(3) + ' BHD');
            if (c.notes || cdJson.booking_notes) $('#qvNotes').text('Notes: ' + (c.notes || cdJson.booking_notes));

            let acc = {}, drv = {};
            try { acc = JSON.parse(c.vehicle_accessories_details || '{}') || {}; } catch (e) {}
            try { drv = JSON.parse(c.driver_details || '{}') || {}; } catch (e) {}

            $('#qvKmOut').text(acc.vehicle_km_out || c.km_out || '-');
            $('#qvFuelOut').text(acc.fuel_level || '-');
            $('#qvDtOut').text(acc.date_out ? qvFormatDateTime(acc.date_out) : (c.service_start_date_time ? qvFormatDateTime(c.service_start_date_time) : '-'));

            const chkList = [
                ['Tools Kit', acc.chk_tools],
                ['S. Wheel', acc.chk_spare],
                ['W. Cup', acc.chk_wcup],
                ['Radio', acc.chk_radio],
                ['Scratches Mark X', acc.chk_scratches],
                ['Seats Cleanness', acc.chk_seats]
            ];
            $('#qvChecklistBadges').html(chkList.map(([lbl, val]) => {
                const yes = String(val || '').toLowerCase() === 'yes';
                return `<span class="badge ${yes ? 'bg-label-success' : 'bg-label-secondary'}">${yes ? '✓' : '✗'} ${lbl}</span>`;
            }).join(''));

            $('#qvCustDriverName').text(c.customer_driver_name || acc.cust_driver_name || '-');
            $('#qvCustDriverCpr').text(acc.cust_driver_cpr || '-');
            const drvPhones = [c.customer_driver_contact_number || acc.cust_driver_contact_no, acc.cust_driver_phone].filter(Boolean).join(' / ');
            $('#qvCustDriverContact').text(drvPhones || '-');
            $('#qvCompanyDriver').text(drv.driver_name && drv.driver_name !== 'Select Driver' ? `${drv.driver_name}${drv.driver_mobile ? ' (' + drv.driver_mobile + ')' : ''}` : '-');

            const extsArr = Array.isArray(d.extensions) ? d.extensions : [];
            $('#qvExtTabBadge').text(extsArr.length).toggleClass('bg-primary', extsArr.length > 0).toggleClass('bg-secondary', extsArr.length === 0);
            if (extsArr.length > 0) {
                $('#qvExtensionsBody').html(extsArr.map((ext, i) => {
                    let ed = {};
                    try { ed = JSON.parse(ext.extend_details || '{}') || {}; } catch (e) {}
                    return `<tr>
                        <td>${i + 1}</td>
                        <td class="text-nowrap fw-semibold">${qvFormatDateTime(ext.extend_start_date)} → ${qvFormatDateTime(ext.extend_end_date)}</td>
                        <td><div>${esc(ed.service_name || 'Rental')}</div><small class="text-muted">${esc((ed.duration || '') + ' ' + (ed.rate_type || ''))}</small></td>
                        <td class="text-end">${Number(ed.unit_price || 0).toFixed(3)}</td>
                        <td class="text-end">${Number(ed.vat || 0).toFixed(1)}%</td>
                        <td class="text-end fw-semibold text-primary">${Number(ed.total_amt || 0).toFixed(3)}</td>
                        <td>${esc(ed.booking_notes || '-')}</td>
                        <td><div class="fw-semibold">${esc(ext.made_by || '-')}</div>${ext.made_at ? `<small class="text-muted">${qvFormatDateTime(ext.made_at)}</small>` : ''}</td>
                    </tr>`;
                }).join(''));
            } else {
                $('#qvExtensionsBody').html('<tr><td colspan="8" class="text-center text-muted py-4">No extensions recorded on this contract.</td></tr>');
            }

            const agStatus = String(c.agreement_status || '').toLowerCase();
            const isReturned = agStatus === 'returned' || agStatus === 'closed' || !!(c.return_date && c.return_date !== '0000-00-00 00:00:00') || !!c.receiver_signature;
            if (isReturned) {
                $('#qvSurveyOutCol').attr('class', 'col-md-6');
                $('#qvSurveyInCol, #qvReturnImagesWrap, #qvReceiverSignCol').removeClass('d-none');
                $('#qvHirerSignCol, #qvDeliveredSignCol').attr('class', 'col-4');
            }
            if (window.CarSurveyWidget) {
                CarSurveyWidget.init('qvSurveyOutCanvas', Array.isArray(acc.car_survey_out) ? acc.car_survey_out : [], { readOnly: true });
                if (isReturned) {
                    CarSurveyWidget.init('qvSurveyInCanvas', Array.isArray(acc.car_survey_in) ? acc.car_survey_in : [], { readOnly: true });
                }
            }

            const renderSignImg = raw => {
                if (!raw) return '-';
                const src = (raw.startsWith('data:') || raw.startsWith('http') || raw.startsWith('/')) ? raw : '/' + raw;
                return `<img src="${src}" style="max-height:50px; max-width:100%;" onerror="this.parentNode.innerText='-'">`;
            };
            if (c.hirer_signature) $('#qvHirerSignBox').html(renderSignImg(c.hirer_signature));
            $('#qvHirerSignName').text(c.hirer_name || '-');
            $('#qvHirerSignDate').text(c.hirer_signature_date ? qvFormatDateTime(c.hirer_signature_date) : '-');
            if (c.delivered_signature) $('#qvDeliveredSignBox').html(renderSignImg(c.delivered_signature));
            $('#qvDeliveredSignName').text(c.delivered_signatory || c.delivered_by || '-');
            $('#qvDeliveredSignDate').text(c.delivered_signature_date ? qvFormatDateTime(c.delivered_signature_date) : '-');
            if (c.receiver_signature) $('#qvReceiverSignBox').html(renderSignImg(c.receiver_signature));
            $('#qvReceiverSignName').text(c.receiver_name || '-');
            $('#qvReceiverSignDate').text(c.receiver_signature_datetime ? qvFormatDateTime(c.receiver_signature_datetime) : '-');

            const renderImgThumbs = (jsonStr, defaultFolder, emptyMsg) => {
                let arr = [];
                try { arr = JSON.parse(jsonStr || '[]') || []; } catch (e) {}
                if (!Array.isArray(arr) || !arr.length) return `<span class="text-muted small">${emptyMsg}</span>`;
                return arr.map(im => {
                    const file = (typeof im === 'string') ? im : (im.image || im.file || '');
                    if (!file) return '';
                    const src = file.includes('/') ? (file.startsWith('/') ? file : '/' + file) : defaultFolder + file;
                    return `<a href="${src}" target="_blank"><img src="${src}" class="rounded border" style="width:64px; height:48px; object-fit:cover;"></a>`;
                }).join('') || `<span class="text-muted small">${emptyMsg}</span>`;
            };
            $('#qvRentoutImages').html(renderImgThumbs(c.vehicle_rentout_images, '/uploads/rentvehicleImages/', 'No rentout images'));
            $('#qvReturnImages').html(renderImgThumbs(c.vehicle_return_images, '/uploads/returnvehicleImages/', 'No return images'));

            let replList = [];
            try { replList = JSON.parse(c.replaced_vehicle_json || '[]') || []; } catch (e) {}
            if (!Array.isArray(replList)) replList = [];
            const rCount = replList.length;
            $('#qvReplTabBadge').text(rCount).attr('class', rCount > 0 ? 'badge bg-warning text-dark ms-1' : 'badge bg-secondary ms-1');
            if (rCount > 0) {
                $('#qvReplacementCountInfo').html(`<button type="button" class="btn btn-xs btn-warning text-dark fw-bold" onclick="document.getElementById('qv-tab-repl-btn').click();">${rCount} Replacement${rCount > 1 ? 's' : ''}</button>`);
                $('#qvReplacementsContainer').html(replList.map((r, idx) => {
                    const ov = r.old_vehicle || {}, nv = r.new_vehicle || {};
                    return `<div class="p-3 rounded border mb-3" style="background-color:#f4f7ff; border-color:#cfe0ff !important;">
                        <div class="d-flex flex-wrap justify-content-between align-items-center pb-2 mb-2 border-bottom border-primary-subtle">
                            <span class="fw-bold" style="color:#1b3d94;"><i class="ri-repeat-line me-1"></i> Replacement #${idx + 1}</span>
                            <span class="small fw-semibold">${r.replaced_on ? qvFormatDateTime(r.replaced_on) : '-'} · By: ${esc(r.staff_name || 'Staff')}</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6"><div class="p-2 rounded border bg-white h-100"><div class="fw-bold text-danger mb-1">Old Vehicle: ${esc(ov.vehicle_number || '-')}</div><div class="small">KM Out: <strong>${ov.km_out || 0}</strong> → KM In: <strong>${ov.km_in || 0}</strong></div></div></div>
                            <div class="col-md-6"><div class="p-2 rounded border bg-white h-100"><div class="fw-bold text-success mb-1">New Vehicle: ${esc(nv.vehicle_number || '-')}</div><div class="small">KM Out: <strong>${nv.km_out || 0}</strong></div></div></div>
                        </div>
                    </div>`;
                }).join(''));
            } else {
                $('#qvReplacementCountInfo').html('<span class="badge bg-label-secondary">0 (None)</span>');
                $('#qvReplacementsContainer').html('<div class="text-center text-muted py-4">No vehicle replacements occurred on this contract.</div>');
            }
        }
    });

    $('#qvLedgerBody').html('<tr><td colspan="7" class="text-center text-muted py-2">Loading ledger...</td></tr>');
    $('#qvLedDebit, #qvLedCredit, #qvLedBalance').text('0.000');
    $.getJSON('/CustomerLedgerController', { action: 'GetContractLedgerData', contract_id: row.ids }, function (lRes) {
        const ld = (typeof lRes === 'string') ? JSON.parse(lRes) : lRes;
        const rows = (ld && Array.isArray(ld.data)) ? ld.data : (Array.isArray(ld) ? ld : []);
        if (!rows.length) {
            $('#qvLedgerBody').html('<tr><td colspan="7" class="text-center text-muted py-2">No ledger entries found</td></tr>');
            return;
        }
        let totD = 0, totC = 0, run = 0;
        const html = rows.map((r, i) => {
            const deb = parseFloat(r.debit || 0);
            const cred = ((r.cheque_status || '') === 'Bounced') ? 0 : parseFloat(r.credit || 0);
            totD += deb; totC += cred; run += (deb - cred);
            const dtDisp = qvFormatDateTime(r.trans_date || r.created_at || '-').split(',')[0];
            const desc = r.description || r.remarks || r.notes || '-';
            const mBadge = (r.payment_method && r.payment_method !== 'N/A') ? ` <span class="badge bg-label-info">${esc(r.payment_method)}</span>` : '';
            let recNo = '';
            const cmMatch = String(r.trans_type || '').match(/[A-Z0-9]+\/\d{4}\/CM\/\d+/i) || String(r.ref_no || '').match(/[A-Z0-9]+\/\d{4}\/CM\/\d+/i) || String(desc || '').match(/[A-Z0-9]+\/\d{4}\/CM\/\d+/i);
            if (cmMatch) recNo = cmMatch[0];
            else if (cred > 0 && r.ref_no && String(r.ref_no).trim() !== '' && String(r.ref_no).trim() !== '-') recNo = String(r.ref_no).trim();
            const printIconHtml = recNo ? ` <button type="button" class="btn btn-xs btn-outline-success py-0 px-1 qv-print-receipt" data-receipt="${esc(recNo)}" title="Print Receipt"><i class="ri-printer-line"></i></button>` : '';
            return `<tr><td>${i + 1}</td><td class="text-nowrap">${esc(dtDisp)}</td><td class="text-nowrap"><span class="badge bg-label-primary">${esc(r.trans_type || '-')}</span>${mBadge}${printIconHtml}</td><td>${esc(desc)}</td><td class="text-end">${deb > 0 ? deb.toFixed(3) : '-'}</td><td class="text-end text-success">${cred > 0 ? cred.toFixed(3) : '-'}</td><td class="text-end fw-semibold">${run.toFixed(3)}</td></tr>`;
        }).join('');
        $('#qvLedgerBody').html(html);
        $('#qvLedDebit').text(totD.toFixed(3));
        $('#qvLedCredit').text(totC.toFixed(3));
        $('#qvLedBalance').text(Math.max(0, totD - totC).toFixed(3));
        $('#qvReceivedAmt').text(totC.toFixed(3) + ' BHD');
        const cTotNum = parseFloat($('#qvContractTotal').text()) || 0;
        $('#qvToCollectExcl').text(Math.max(0, cTotNum - totC).toFixed(3) + ' BHD');
        $('#qvToCollectIncl').text(Math.max(0, totD - totC).toFixed(3) + ' BHD');
    });
}
</script>
</body>
</html>
