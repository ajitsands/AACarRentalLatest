<?php
session_start();
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header("Location: /Logout");
    exit();
}
include ROOT_PATH . '/view/envinclude.php';

$db = new ClassDatabaseConnection();
$pdo = $db->pdo;
$loggedInCompanyId = strval($_SESSION['company_id'] ?? '1');
$userCompanyIds = [$loggedInCompanyId];
if (!empty($_SESSION['company_json'])) {
    $cArr = json_decode($_SESSION['company_json'], true);
    if (is_array($cArr)) {
        foreach ($cArr as $c) {
            if (!empty($c['ids'])) $userCompanyIds[] = strval($c['ids']);
        }
    }
}
$userCompanyIds = array_unique($userCompanyIds);
$isAdminRole = in_array($_SESSION['role_name'] ?? '', ['Super Admin', 'Administrator'], true) || in_array((int)($_SESSION['role_id'] ?? 0), [1, 3], true);
if ($isAdminRole) {
    $companies = $pdo->query("SELECT ids, company_name FROM tbl_company WHERE status = 'Active' ORDER BY ids ASC")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $inList = implode(',', array_map('intval', $userCompanyIds));
    $companies = $pdo->query("SELECT ids, company_name FROM tbl_company WHERE status = 'Active' AND ids IN ({$inList}) ORDER BY ids ASC")->fetchAll(PDO::FETCH_ASSOC);
}
$isMultiCompany = count($companies) > 1;
$defaultCompany = $isMultiCompany ? 'all' : ($companies[0]['ids'] ?? $loggedInCompanyId);
?>
<!doctype html>
<html lang="en" class="layout-navbar-fixed layout-menu-fixed layout-wide" dir="ltr" data-skin="default" data-bs-theme="light" data-assets-path="<?= $_ENV['BASE_URL'] ?>assets/" data-template="horizontal-menu-template-no-customizer">
<head>
    <?php include ROOT_PATH . '/view/templates/head.php'; ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/bs-stepper/bs-stepper.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/quill/typography.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/quill/katex.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/quill/editor.css" />
    <style>
        #tblDraftContracts { font-size: 12.5px; }
        #tblDraftContracts > thead > tr > th {
            background-color: var(--brand-tint, #eef3fc) !important;
            color: var(--brand-primary, #1b3d94) !important;
            border-bottom: 2px solid var(--brand-primary, #1b3d94) !important;
            font-weight: 600 !important;
            text-transform: uppercase !important;
            font-size: 0.76rem !important;
            white-space: nowrap;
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
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
              <h4 class="mb-0 fw-bold text-dark"><i class="ri-draft-line me-1 text-warning"></i> Draft Contracts</h4>
              <small class="text-muted">Open any draft to complete checklists &amp; generate the contract, or delete unwanted drafts</small>
            </div>
            <div class="d-flex align-items-center gap-2">
              <select id="draft_filter_company" class="form-select form-select-sm" style="min-width: 190px;" <?= !$isMultiCompany ? 'disabled' : '' ?>>
                <?php if ($isMultiCompany): ?>
                  <option value="all" selected>All Companies</option>
                <?php endif; ?>
                <?php foreach ($companies as $comp): ?>
                  <option value="<?= $comp['ids'] ?>" <?= (!$isMultiCompany && $comp['ids'] == $defaultCompany) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($comp['company_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <button type="button" id="btnRefreshDrafts" class="btn btn-sm btn-outline-primary">
                <i class="ri-refresh-line me-1"></i> Refresh
              </button>
            </div>
          </div>

          <div class="card shadow-sm border">
            <div class="card-body">
              <div class="table-responsive">
                <table id="tblDraftContracts" class="table table-sm table-hover align-middle w-100">
                  <thead>
                    <tr>
                      <th style="width: 40px;">#</th>
                      <th>Draft Details</th>
                      <th>Customer</th>
                      <th>Vehicle &amp; Rate</th>
                      <th>Period</th>
                      <th class="text-end">Total</th>
                      <th class="text-center" style="width: 190px;">Actions</th>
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

<?php include ROOT_PATH . '/view/templates/DirectContract/direct_contract_wizard_modal.php'; ?>
<?php include ROOT_PATH . '/view/templates/VehicleContractList/return_receipt_modal.php'; ?>

<?php include ROOT_PATH . '/view/templates/scripts.php'; ?>
<script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
<script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/select2/select2.js"></script>
<script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/bs-stepper/bs-stepper.js"></script>
<script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/quill/katex.js"></script>
<script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/quill/quill.js"></script>
<script src="https://cdn.jsdelivr.net/npm/dayjs@1/dayjs.min.js"></script>
<script src="../httpdocs/user_js/car_survey_widget.js?v=<?= time() ?>"></script>
<script src="../httpdocs/user_js/return_receipt_modal.js?v=<?= time() ?>"></script>
<script src="../httpdocs/user_js/direct_contract_wizard.js?v=<?= time() ?>"></script>

<script>
const SYSTEM_LOGGED_IN_USER = <?= json_encode($_SESSION['full_name'] ?? ($_SESSION['username'] ?? 'Admin')) ?>;
let draftContractsDt = null;

function escDraft(s) {
    return $('<div>').text(s || '').html();
}

function fmtDraftDate(sqlDt, withTime) {
    if (!sqlDt) return '-';
    const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    const parts = String(sqlDt).trim().split(' ');
    const d = parts[0].split('-');
    if (d.length !== 3) return sqlDt;
    const mIdx = parseInt(d[1], 10) - 1;
    const mStr = (mIdx >= 0 && mIdx < 12) ? months[mIdx] : d[1];
    const datePart = `${d[2]}-${mStr}-${d[0]}`;
    if (!withTime) return datePart;
    const t = (parts[1] || '00:00').substring(0, 5);
    return `${datePart} ${t}`;
}

function loadDraftContractsTable() {
    const companyId = $('#draft_filter_company').val() || 'all';
    $.ajax({
        url: '/VehicleContractGeneration',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            action: 'ListDirectContractDrafts',
            company_id: companyId
        }),
        success: function(res) {
            const rows = (res && res.status && Array.isArray(res.data)) ? res.data : [];
            if (draftContractsDt) {
                draftContractsDt.clear().rows.add(rows).draw();
            }
        }
    });
}

$(document).ready(function() {
    draftContractsDt = $('#tblDraftContracts').DataTable({
        data: [],
        pageLength: 25,
        ordering: false,
        columns: [
            { data: null, className: 'text-center text-muted fw-semibold', render: (d, t, r, m) => m.row + 1 },
            {
                data: 'agreement_no',
                render: (d, t, r) => {
                    if (t === 'filter' || t === 'sort') return `${d || ''} ${r.company_name || ''} ${r.agreement_date || ''}`;
                    const compBadge = (typeof window.renderCompanyBadgeHtml === 'function')
                        ? window.renderCompanyBadgeHtml(r.company_name, r.company_id)
                        : `<span class="badge bg-label-secondary">${escDraft(r.company_name || '-')}</span>`;
                    return `
                        <div class="fw-bold text-warning-emphasis">${escDraft(d || ('DRAFT-' + r.ids))}</div>
                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                            ${compBadge}
                            <span class="badge bg-label-warning" style="font-size:10px;">Draft</span>
                            <small class="text-muted">${escDraft(fmtDraftDate(r.agreement_date, false))}</small>
                        </div>
                    `;
                }
            },
            {
                data: 'customer_name',
                render: (d, t, r) => {
                    let cdCust = {};
                    try { cdCust = JSON.parse(r.customer_details || '{}') || {}; } catch (e) {}
                    const mob = r.customer_mobile || cdCust.customer_mobile || '';
                    const cpr = r.customer_cpr || '';
                    if (t === 'filter' || t === 'sort') {
                        return `${d || ''} ${r.customer_code || ''} ${mob} ${cpr}`;
                    }
                    const mobHtml = mob ? `<span class="me-2"><i class="ri-phone-line me-1"></i>${escDraft(mob)}</span>` : '';
                    const cprHtml = cpr ? `<span><i class="ri-id-card-line me-1"></i>CPR: ${escDraft(cpr)}</span>` : '';
                    return `
                        <div><strong class="text-dark">${escDraft(d || '-')}</strong>
                        ${r.customer_code ? `<span class="badge bg-label-secondary ms-1" style="font-size:10px;">${escDraft(r.customer_code)}</span>` : ''}</div>
                        ${(mobHtml || cprHtml) ? `<div class="small text-muted mt-1">${mobHtml}${cprHtml}</div>` : ''}
                    `;
                }
            },
            {
                data: 'vehicle_no',
                render: (d, t, r) => {
                    let cd = {}, vd = {};
                    try { cd = JSON.parse(r.contract_details_json || '{}') || {}; } catch (e) {}
                    try { vd = JSON.parse(r.vechile_details || '{}') || {}; } catch (e) {}
                    const vehNo = d || vd.veh_no || '-';
                    const model = vd.model_name || '';
                    const rateInfo = (cd.duration && cd.rate_type) ? `${cd.duration} ${cd.rate_type}` : '';
                    if (t === 'filter' || t === 'sort') {
                        return `${vehNo} ${model} ${rateInfo} ${cd.service_name || ''}`;
                    }
                    return `
                        <div><strong>${escDraft(vehNo)}</strong>${model ? ` <span class="text-muted">${escDraft(model)}</span>` : ''}</div>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            ${rateInfo ? `<span class="badge bg-label-info" style="font-size:10px;">${escDraft(rateInfo)}</span>` : ''}
                            ${cd.service_name ? `<span class="badge bg-label-primary" style="font-size:10px;">${escDraft(cd.service_name)}</span>` : ''}
                        </div>
                    `;
                }
            },
            {
                data: 'service_start_date_time',
                className: 'text-nowrap',
                render: (d, t, r) => `
                    <div class="small"><span class="text-muted">From:</span> <strong>${escDraft(fmtDraftDate(d, true))}</strong></div>
                    <div class="small"><span class="text-muted">To:</span> <strong>${escDraft(fmtDraftDate(r.service_end_date_time, true))}</strong></div>
                `
            },
            {
                data: 'contract_details_json',
                className: 'text-end text-nowrap',
                render: (d) => {
                    let cd = {};
                    try { cd = JSON.parse(d || '{}') || {}; } catch (e) {}
                    const tot = parseFloat(cd.total_amt || 0).toFixed(3);
                    const dep = cd.deposit_info ? (parseFloat(cd.deposit_info.dep_amount || 0) || 0) : 0;
                    return `<div class="fw-bold text-dark">${tot} BHD</div>${dep > 0 ? `<small class="text-success fw-semibold">Dep: ${dep.toFixed(3)}</small>` : ''}`;
                }
            },
            {
                data: 'ids',
                className: 'text-center text-nowrap',
                render: (id) => `
                    <button type="button" class="btn btn-sm btn-primary btn-open-dc-draft" data-id="${id}" title="Open &amp; Generate Contract">
                        <i class="ri-file-check-line me-1"></i> Generate
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-delete-draft-page" data-id="${id}" title="Delete Draft">
                        <i class="ri-delete-bin-line"></i>
                    </button>
                `
            }
        ],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search draft, name, mobile, CPR, vehicle #...",
            emptyTable: "No draft contracts found."
        }
    });

    loadDraftContractsTable();

    $('#draft_filter_company').on('change', loadDraftContractsTable);
    $('#btnRefreshDrafts').on('click', loadDraftContractsTable);

    $(document).on('click', '.btn-delete-draft-page', function() {
        const id = $(this).data('id');
        if (!id) return;
        const doDelete = () => {
            $.ajax({
                url: '/VehicleContractGeneration',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ action: 'DeleteDirectContractDraft', draft_id: id }),
                success: function(res) {
                    if (res && res.status) {
                        loadDraftContractsTable();
                    } else {
                        alert((res && res.message) || 'Failed to delete draft.');
                    }
                }
            });
        };
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Delete Draft Contract?',
                text: 'This draft will be permanently removed.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Delete',
                confirmButtonColor: '#dc3545'
            }).then(r => { if (r.isConfirmed) doDelete(); });
        } else if (confirm('Delete this draft contract?')) {
            doDelete();
        }
    });
});
</script>
</body>
</html>
