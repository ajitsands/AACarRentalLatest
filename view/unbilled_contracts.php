<?php
session_start();

function checkLogin()
{
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        header("Location: /Logout");
        exit();
    }
}

checkLogin();
?>
<?php
include ROOT_PATH . '/view/envinclude.php';

$dbUc = new ClassDatabaseConnection();
$pdoUc = $dbUc->pdo;
$userCompanyJsonUc = isset($_SESSION['company_json']) ? json_decode($_SESSION['company_json'], true) : [];
$userCompanyIdsUc = [];
if (is_array($userCompanyJsonUc)) {
    foreach ($userCompanyJsonUc as $c) {
        if (isset($c['ids'])) {
            $userCompanyIdsUc[] = $c['ids'];
        }
    }
}
$companies = [];
try {
    if (!empty($userCompanyIdsUc)) {
        $placeholdersUc = implode(',', array_fill(0, count($userCompanyIdsUc), '?'));
        $stmtUc = $pdoUc->prepare("SELECT ids, company_name, company_code, badge_bg_color, badge_text_color FROM tbl_company WHERE ids IN ($placeholdersUc) AND status = 'Active' ORDER BY company_name");
        $stmtUc->execute($userCompanyIdsUc);
    } else {
        $stmtUc = $pdoUc->query("SELECT ids, company_name, company_code, badge_bg_color, badge_text_color FROM tbl_company WHERE status = 'Active' ORDER BY company_name");
    }
    $companies = $stmtUc->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
$isSingleCompany = count($companies) <= 1;
?>
<!doctype html>

<html
  lang="en"
  class="layout-navbar-fixed layout-menu-fixed layout-compact"
  dir="ltr"
  data-skin="default"
  data-bs-theme="light"
  data-assets-path="<?= $_ENV['BASE_URL'] ?>assets/"
  data-template="horizontal-menu-template-no-customizer">
  <head>
    <meta charset="utf-8" />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    
    <?php include ROOT_PATH . '/view/templates/title.php'; ?>
    <?php include ROOT_PATH . '/view/templates/head.php'; ?>

    <!-- Vendors CSS -->

    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />

    <!-- endbuild -->

    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/select2/select2.css" />
 <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css">

    <link rel="stylesheet" href="../assets/sands/sands_popup.css" />
    <link rel="stylesheet" href="alertmessage/css/sands_alert_style.css">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/vendor/libs/fullcalendar/fullcalendar.css" />
    <link rel="stylesheet" href="../assets/vendor/libs/notyf/notyf.css" />
    <link rel="stylesheet" href="../assets/vendor/libs/quill/typography.css" />
    <link rel="stylesheet" href="../assets/vendor/libs/quill/katex.css" />
    <link rel="stylesheet" href="../assets/vendor/libs/quill/editor.css" />
    <!-- Page CSS -->

    <!-- Helpers -->
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/js/helpers.js"></script>
    <!--! Template customizer & Theme config files MUST be included after core stylesheets and helpers.js in the <head> section -->

    <!--? Config: Mandatory theme config file contain global vars & default theme options, Set your preferred theme option in this file. -->

    <script src="<?= $_ENV['BASE_URL'] ?>assets/js/config.js"></script>
    <style>
        
        .spin {
    animation: spin 1s linear infinite;
}
@keyframes spin {
    100% { transform: rotate(360deg); }
}
.custom-modal-header {
    background: var(--brand-nav-gradient, linear-gradient(135deg, #1f1b1b, #381860, #9b1838));
    color: white !important; 
    border-bottom: none;
}

.custom-modal-header .modal-title {
    color: #fff;
}

.custom-modal-header .btn-close {
    filter: invert(1); /* makes the close (X) icon white */
    opacity: 1;
}
.select2-container {
    width: 100% !important;
}

.select2-container .select2-selection--single {
    height: 38px !important;
    display: flex !important;
    align-items: center !important;
    border: 1px solid #ced4da;
}

.select2-container .select2-selection__rendered {
    line-height: 38px !important;
    padding-left: 12px !important;
}

.select2-container .select2-selection__arrow {
    height: 38px !important;
}

.select2-dropdown {
    z-index: 99999 !important;
}
    </style>
  </head>

  <body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-navbar-full layout-horizontal layout-without-menu">
      <div class="layout-container">
        <!-- Navbar -->
            <?php include ROOT_PATH . '/view/templates/nav.php'; ?>
        <!-- / Navbar -->

        <!-- Layout container -->
        <div class="layout-page">
          <!-- Content wrapper -->
          <div class="content-wrapper">
            <!-- Menu -->
                <?php include ROOT_PATH . '/view/templates/menu.php'; ?>
           <!-- / Menu -->

            <!-- Content -->
            <div class="container-fluid flex-grow-1 container-p-y">
             
              <!-- Product List Table -->
              <div class="card">
                <div class="card-header border-bottom">
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="d-flex align-items-center gap-2">
                      <h5 class="card-title mb-0">
                        <i class="ri-file-warning-line me-1"></i> Unbilled Contracts
                      </h5>
                      <button type="button"
                              class="btn btn-xs btn-outline-primary rounded-pill px-2"
                              id="btnUnbilledRules"
                              data-bs-toggle="modal"
                              data-bs-target="#modalUnbilledRules"
                              title="Unbilled Contracts Logic & Rules">
                        <i class="ri-information-line me-1"></i> Rules
                      </button>
                    </div>
                  </div>
                 <div class="row align-items-end g-2">

    <!-- Company -->
    <div class="col-6 col-md-2">
        <div class="form-floating form-floating-outline">
            <select id="sel_company_id" name="sel_company_id" class="form-select" <?= $isSingleCompany ? 'readonly' : '' ?>>
                <?php if (!$isSingleCompany): ?>
                    <option value="All" selected>All Companies</option>
                <?php endif; ?>
                <?php foreach ($companies as $c): ?>
                    <option value="<?php echo htmlspecialchars($c['ids']); ?>">
                        <?php echo htmlspecialchars($c['company_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="sel_company_id">Company</label>
        </div>
    </div>

    <!-- Period Preset -->
    <div class="col-6 col-md-2">
        <div class="form-floating form-floating-outline">
            <select id="sel_period_preset" class="form-select">
                <option value="as_on_today" selected>As On Today</option>
                <option value="this_month">Full Current Month</option>
                <option value="last_month">Last Month</option>
                <option value="ytd">Year-to-Date</option>
                <option value="custom">Custom Range</option>
            </select>
            <label for="sel_period_preset">Period Preset</label>
        </div>
    </div>

    <!-- From Date -->
    <div class="col-6 col-md-2">
        <div class="form-floating form-floating-outline">
            <input type="date" id="filter_from_date" class="form-control" value="<?= date('Y-m-01'); ?>">
            <label for="filter_from_date">From Date</label>
        </div>
    </div>

    <!-- As On Date (To) -->
    <div class="col-6 col-md-2">
        <div class="form-floating form-floating-outline">
            <input type="date" id="filter_to_date" class="form-control" value="<?= date('Y-m-d'); ?>">
            <label for="filter_to_date">As On Date (To)</label>
        </div>
    </div>

    <!-- Contract Status -->
    <div class="col-6 col-md-2">
        <div class="form-floating form-floating-outline">
            <select class="form-select" id="sel_contract_status">
                <option value="All">All</option>
                <option value="Rentout">Rentout</option>
                <option value="Closed">Closed</option>
            </select>
            <label for="sel_contract_status">Contract Status</label>
        </div>
    </div>

    <!-- Search Button -->
    <div class="col-6 col-md-2">
        <button class="btn btn-primary w-100 rounded-pill" id="btnSearch">
            <i class="ri ri-search-line me-1"></i> Search
        </button>
    </div>

</div>
                </div>
                <div class="card-datatable table-responsive">
                  <table class="datatables-products table table-hover align-middle w-100" id="vehicleTable">
                    <thead>
                      <tr>
                        <th class="text-center">#</th>
                        <th>Agreement No</th>
                        <th>Customer</th>
                        <th>Vehicle</th>
                        <th class="text-center">Actions</th>
                      </tr>
                    </thead>
                  </table>
                </div>
              </div>
              <?php include('templates/VehicleStatus/vehicle_filepreview_modal.php'); ?>
              <?php include('templates/VehicleContractList/view_contract_details_modal.php'); ?>
              <?php include ROOT_PATH . '/view/templates/VehicleContractList/quick_view_contract_modal.php'; ?>
              <?php include ROOT_PATH . '/view/templates/VehicleContractList/contract_ledger_return_style_modal.php'; ?>

              <!-- Unbilled Contracts Rules Modal -->
              <div class="modal fade" id="modalUnbilledRules" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                  <div class="modal-content">
                    <div class="modal-header py-3" style="background: var(--brand-nav-gradient, linear-gradient(135deg, #1f1b1b, #381860, #9b1838)); color: #ffffff;">
                      <h5 class="modal-title text-white mb-0">
                        <i class="ri-book-open-line me-2"></i>Unbilled Contracts Logic &amp; Rules
                      </h5>
                      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                      <div class="p-3 rounded mb-3" style="background: var(--brand-tint, #fcf1f4); border: 1px solid var(--brand-border-subtle, #e8b8c8);">
                        <h6 class="fw-bold mb-2" style="color: var(--brand-primary, #9b1838);">
                          <i class="ri-calendar-check-line me-1"></i> 1. As On Date &amp; Eligible Contracts
                        </h6>
                        <ul class="mb-0 small ps-3">
                          <li><strong>As On Date Presets:</strong> Defaults to <code>As On Today</code> (<code>1st of Current Month &rarr; Today</code>) so only accrued unbilled days up to today are flagged. Also supports <code>Full Current Month</code>, <code>Last Month</code>, <code>Year-to-Date</code>, and <code>Custom Range</code>.</li>
                          <li><strong>Contract Status Filter:</strong> Supports <code>All</code> (excludes <code>Cancelled</code>), <code>Rentout</code> (includes <code>Rentout</code> &amp; <code>Extended</code>), and <code>Closed</code>.</li>
                          <li><strong>Active / Extended Period:</strong> Includes contracts whose base rental period or extension (<code>tbl_vehicle_contract_extensions</code>) overlaps the selected date range.</li>
                          <li><strong>Effective End Date:</strong> For <code>Returned</code> or <code>Closed</code> contracts, uses <code>return_date</code> (when recorded) instead of scheduled end date so earlier-returned contracts are not flagged in later periods.</li>
                        </ul>
                      </div>

                      <div class="p-3 rounded mb-3 border bg-light-subtle">
                        <h6 class="fw-bold mb-2 text-success">
                          <i class="ri-file-check-line me-1"></i> 2. Billed vs Unbilled Check (Monthly Billing Cycle Safe)
                        </h6>
                        <ul class="mb-0 small ps-3">
                          <li><strong>Finalized Invoices Only:</strong> Checks <code>invoices</code> where <code>COALESCE(draft, 'No') = 'No'</code> (draft invoices do <em>not</em> mark a contract as billed).</li>
                          <li><strong>Full Period Day Coverage:</strong> Calculates the contract's active window inside the selected range (<code>GREATEST(Contract Start, From Date)</code> to <code>LEAST(Effective End, As On Date)</code>). A contract is hidden <em>only</em> when finalized invoice line items (<code>period_from</code> &rarr; <code>period_to</code>) cover <strong>100% of those days</strong>.</li>
                          <li><strong>Mid-Month Billing Cycles:</strong> If a contract is billed from 15 Jan &ndash; 14 Feb and you check February, the remaining days (15 Feb &ndash; 28 Feb) are still unbilled, so the contract <strong>remains listed</strong> with its <code>Billed upto</code> date until the next cycle is invoiced.</li>
                        </ul>
                      </div>

                      <div class="p-3 rounded border bg-light-subtle">
                        <h6 class="fw-bold mb-2 text-primary">
                          <i class="ri-building-line me-1"></i> 3. Company Privilege &amp; Quick Actions
                        </h6>
                        <ul class="mb-0 small ps-3">
                          <li><strong>Company Scope:</strong> Filtered by the selected <strong>Company</strong> dropdown and always restricted to the companies permitted in your user profile (<code>$_SESSION['company_json']</code>).</li>
                          <li><strong>Row Actions:</strong> <code>View</code> opens the full Contract Details modal (with Extensions, Replacements, Survey, Signatures &amp; Ledger), <code>Ledger</code> opens the Contract Ledger &amp; Receipts modal, <code>Invoices</code> lists all finalized invoices for the agreement (sorted by Invoice Date descending) with direct Print, and <code>Print</code> opens the Agreement PDF.</li>
                        </ul>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Agreement Generated Invoices Modal -->
              <div class="modal fade" id="modalAgreementInvoices" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered">
                  <div class="modal-content">
                    <div class="modal-header py-3" style="background: var(--brand-nav-gradient, linear-gradient(135deg, #1f1b1b, #381860, #9b1838)); color: #ffffff;">
                      <h5 class="modal-title text-white mb-0">
                        <i class="ri-bill-line me-2"></i>Generated Invoices for <span id="lblAgreeInvoicesNo"></span>
                      </h5>
                      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-3">
                      <table class="table table-bordered table-sm table-hover align-middle w-100 mb-0" id="tblAgreementInvoices" style="font-size: 12.5px;">
                        <thead>
                          <tr>
                            <th>Invoice No</th>
                            <th>Invoice Date</th>
                            <th>Billed Period</th>
                            <th class="text-end">Subtotal</th>
                            <th class="text-end">VAT</th>
                            <th class="text-end">Total</th>
                            <th class="text-center" style="width: 65px;">Print</th>
                          </tr>
                        </thead>
                        <tbody id="tbodyAgreementInvoices"></tbody>
                      </table>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                  </div>
                </div>
              </div>
                   <!-- slider modal -->
 
  <!--/ slider modal -->
             
            </div>
            <!--/ Content -->

           
            <!-- Footer -->
                <?php include ROOT_PATH . '/view/templates/footer.php'; ?>
            <!-- / Footer -->

            <div class="content-backdrop fade"></div>
          </div>
          <!--/ Content wrapper -->
        </div>

        <!--/ Layout container -->
      </div>
    </div>

    <!-- Overlay -->
    <div class="layout-overlay layout-menu-toggle"></div>

    <!-- Drag Target Area To SlideIn Menu On Small Screens -->
    <div class="drag-target"></div>

    <!--/ Layout wrapper -->

    <!-- Core JS -->

    <!-- build:js assets/vendor/js/theme.js  -->
    <?php include ROOT_PATH . '/view/templates/scripts.php'; ?>

    <!-- endbuild -->

    <!-- Vendors JS -->
    
 <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    <script src="../assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
    <script src="../assets/vendor/libs/select2/select2.js"></script>
    <script src="../assets/js/forms-selects.js"></script>
    <script src="../assets/sands/settings.js"></script>
    <script src="../assets/sands/sands_popup.js"></script>
    <script src="../alertmessage/js/sandsalert.js"></script>
     <script src="../httpdocs/user_js/vehicle_info.js"></script>
     <script src="../assets/vendor/libs/fullcalendar/fullcalendar.js"></script>
     <script src="../assets/vendor/libs/notyf/notyf.js"></script>
    <script src="../assets/vendor/libs/quill/katex.js"></script>
    <script src="../assets/vendor/libs/highlight/highlight.js"></script>
    <script src="../assets/vendor/libs/quill/quill.js"></script>
    <script src="../assets/vendor/libs/moment/moment.js"></script>
    <script src="../httpdocs/user_js/car_survey_widget.js?v=<?= time() ?>"></script>
    <script src="../httpdocs/user_js/contract_ledger_return_style.js?v=<?= time() ?>"></script>
    <script>
         const fullToolbar = [
                [
                  {
                    font: []
                  },
                  {
                    size: []
                  }
                ],
                ['bold', 'italic', 'underline', 'strike'],
                [
                  {
                    color: []
                  },
                  {
                    background: []
                  }
                ],
                [
                  {
                    script: 'super'
                  },
                  {
                    script: 'sub'
                  }
                ],
                [
                  {
                    header: '1'
                  },
                  {
                    header: '2'
                  },
                  'blockquote',
                  'code-block'
                ],
                [
                  {
                    list: 'ordered'
                  },
                  {
                    indent: '-1'
                  },
                  {
                    indent: '+1'
                  }
                ],
                [{ direction: 'rtl' }, { align: [] }],
                ['link', 'image', 'video', 'formula'],
                ['clean']
              ];
             const fullEditorOnBody = new Quill('#full-editor-onbody', {
                bounds: '#full-editor-onbody',
                placeholder: 'Terms & Condition',
                modules: {
                  syntax: true,
                  toolbar: fullToolbar
                },
                theme: 'snow'
              });
             
    </script>
<script>
$(document).ready(function() {

  $('#vehicleModelAvail').select2({
    dropdownParent: $('#dropdownContaineravail'),
    width: '100%',
     allowClear: true
}); 


   
    
// ✅ Set default date = today
    let today = new Date().toISOString().split('T')[0];
    $('#filter_date').val(today);
 
    // ✅ Initialize DataTable
    var table = $('#vehicleTable').DataTable({
        pageLength: 100,
        processing: true,
        ajax: {
            url: '/LoadVehicleByUserSellection',
            type: 'POST',
            contentType: 'application/json',
            data: function (d) {
                return JSON.stringify({
                    action: 'unbilled_invocies',
                    filter_start_date: $('#filter_from_date').val(),
                    filter_end_date: $('#filter_to_date').val(),
                    contract_status: $('#sel_contract_status').val() || 'All',
                    company_id: $('#sel_company_id').val() || 'All'
                });
            },
            dataSrc: 'data',
            error: function (xhr) {
                console.log(xhr.responseText);
            }
        },
                     
        columns: [
            // 1. Serial Number
            {
                data: null,
                title: '#',
                orderable: false,
                searchable: false,
                className: 'text-center',
                render: function (data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            },
            // 2. Agreement No + Company Badge + Period + Billed Status
            {
                data: 'agreement_no',
                render: function (data, type, row) {
                    const esc = s => $('<div>').text(s || '').html();
                    let compBadge = '';
                    if (row.company_name) {
                        const cidInt = parseInt(row.company_id || 0, 10);
                        const bg = row.badge_bg_color || (cidInt === 2 ? '#ede9fe' : '#fee2e2');
                        const txt = row.badge_text_color || (cidInt === 2 ? '#5b21b6' : '#991b1b');
                        compBadge = `<span class="badge ms-1" style="background-color:${bg};color:${txt};">${esc(row.company_name)}</span>`;
                    }
                    const stLow = String(row.source_type || '').toLowerCase();
                    const stCls = stLow === 'extended' ? 'bg-label-info' : (stLow === 'returned' ? 'bg-label-secondary' : (stLow === 'closed' ? 'bg-label-dark' : 'bg-label-success'));
                    const statusBadge = (typeof window.getContractStatusBadgeHtml === 'function')
                        ? window.getContractStatusBadgeHtml(row.source_type, '')
                        : `<span class="badge ${stCls}">${esc(row.source_type || '-')}</span>`;
                    const fmtD = d => (d && moment(d).isValid()) ? moment(d).format('DD MMM YYYY') : '-';
                    const periodLine = (row.effective_start || row.effective_end)
                        ? `<div class="text-muted mt-1" style="font-size:11px;"><strong>Contract:</strong> ${fmtD(row.effective_start)} &rarr; ${fmtD(row.effective_end)}</div>`
                        : '';
                    const billedLine = row.last_billed_to
                        ? `<div class="text-success fw-semibold" style="font-size:11px;">Billed upto: ${fmtD(row.last_billed_to)}</div>`
                        : `<div class="text-danger fw-semibold" style="font-size:11px;">Not Billed Yet</div>`;
                    return `
                        <a href="javascript:void(0);" class="fw-bold d-block view_contract" data-contract="${esc(data)}" style="color: var(--brand-primary, #9b1838);">
                            ${esc(data)}
                        </a>
                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1">${statusBadge}${compBadge}</div>
                        ${periodLine}
                        ${billedLine}
                    `;
                }
            },
            // 3. Customer Details (ActiveContractsDashboard style)
            {
                data: 'customer_name',
                render: function (data, type, row) {
                    const esc = s => $('<div>').text(s || '').html();
                    return `
                        <div class="fw-semibold">${esc(data || '-')}</div>
                        <div class="small text-muted">
                            <span class="me-2"><strong>Code:</strong> ${esc(row.customer_code || '-')}</span>
                            <span><strong>CPR:</strong> ${esc(row.customer_cr_cpr || '-')}</span>
                        </div>
                        <div class="small text-muted">
                            <i class="ri-phone-line me-1"></i>${esc(row.customer_mobile || '-')}
                        </div>
                    `;
                }
            },
            // 4. Vehicle Details (ActiveContractsDashboard style)
            {
                data: 'vehicle_no',
                render: function (data, type, row) {
                    const esc = s => $('<div>').text(s || '').html();
                    return `
                        <div class="d-flex align-items-center gap-1 flex-wrap">
                            <span class="badge bg-label-primary">${esc(data || '-')}</span>
                            <span class="fw-medium small">${esc(row.model_name || '')}</span>
                        </div>
                        <div class="small text-muted mt-1">
                            <span><strong>Cat:</strong> ${esc(row.vehicle_category || '-')}</span> |
                            <span><strong>Yr:</strong> ${esc(row.vehicle_year || '-')}</span> |
                            <span><strong>Clr:</strong> ${esc(row.vehicle_color || '-')}</span>
                        </div>
                        <div class="small text-muted">
                            <strong>Chassis:</strong> ${esc(row.chassis_number || '-')}
                        </div>
                    `;
                }
            },
            // 5. Actions (ActiveContractsDashboard btn-group style)
            {
                data: 'ids',
                orderable: false,
                searchable: false,
                className: 'text-center text-nowrap',
                render: function (data, type, row) {
                    const esc = s => $('<div>').text(s || '').html();
                    const invCnt = parseInt(row.invoices_count || 0, 10);
                    const invBadge = invCnt > 0
                        ? `<span class="badge rounded-pill bg-primary ms-1" style="font-size:0.65rem; color:#ffffff !important;">${invCnt}</span>`
                        : '';
                    return `
                        <div class="d-flex flex-column align-items-center gap-1">
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button"
                                        class="btn btn-outline-primary qv-trigger"
                                        data-id="${row.ids}"
                                        title="View Full Contract Details">
                                    <i class="ri-eye-line me-1"></i> View
                                </button>
                                <button type="button"
                                        class="btn btn-outline-warning btn-contract-ledger"
                                        data-id="${row.ids}"
                                        title="Contract Ledger &amp; Receipts">
                                    <i class="ri-book-2-line me-1"></i> Ledger
                                </button>
                            </div>
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button"
                                        class="btn btn-outline-info btn-agreement-invoices"
                                        data-contract="${esc(row.agreement_no)}"
                                        title="View Generated Invoices for Agreement">
                                    <i class="ri-bill-line me-1"></i> Invoices${invBadge}
                                </button>
                                <button type="button"
                                        class="btn btn-outline-dark ac-print-btn"
                                        data-agreement="${esc(row.agreement_no || '')}"
                                        title="Print Agreement">
                                    <i class="ri-printer-line me-1"></i> Print
                                </button>
                            </div>
                        </div>
                    `;
                }
            }
        ]
    });

    $('#sel_period_preset').on('change', function () {
        const preset = $(this).val();
        const now = new Date();
        const fmt = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        if (preset === 'as_on_today') {
            $('#filter_from_date').val(fmt(new Date(now.getFullYear(), now.getMonth(), 1)));
            $('#filter_to_date').val(fmt(now));
        } else if (preset === 'this_month') {
            $('#filter_from_date').val(fmt(new Date(now.getFullYear(), now.getMonth(), 1)));
            $('#filter_to_date').val(fmt(new Date(now.getFullYear(), now.getMonth() + 1, 0)));
        } else if (preset === 'last_month') {
            $('#filter_from_date').val(fmt(new Date(now.getFullYear(), now.getMonth() - 1, 1)));
            $('#filter_to_date').val(fmt(new Date(now.getFullYear(), now.getMonth(), 0)));
        } else if (preset === 'ytd') {
            $('#filter_from_date').val(fmt(new Date(now.getFullYear(), 0, 1)));
            $('#filter_to_date').val(fmt(now));
        }
        if (preset !== 'custom') {
            table.ajax.reload();
        }
    });

    $('#filter_from_date, #filter_to_date').on('change', function () {
        $('#sel_period_preset').val('custom');
    });

    $('#sel_company_id, #sel_contract_status').on('change', function () {
        table.ajax.reload();
    });

    $(document).on('click', '.qv-trigger', function () {
        const $tr = $(this).closest('tr');
        const row = table.row($tr).data();
        if (!row) return;

        const escapeHtml = s => $('<div>').text(s || '').html();
        const formatDateTime = val => {
            if (!val) return '-';
            const s = String(val).replace('T', ' ').trim();
            const m = s.match(/^(\d{4})-(\d{2})-(\d{2})(?:\s+(\d{2}):(\d{2}))?/);
            if (!m) return s;
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const mon = months[parseInt(m[2], 10) - 1] || m[2];
            const time = (m[4] !== undefined && m[5] !== undefined) ? `, ${m[4]}:${m[5]}` : '';
            return `${m[3]} ${mon} ${m[1]}${time}`;
        };

        $('#qvPrintBtn').data('agreement', row.agreement_no || '');
        $('#qvReturnBtn').addClass('d-none');

        $('#qvAgreementNo').text(row.agreement_no || '-');
        $('#qvAgreementDate').text('-');
        $('#qvBookingNo').text(row.booking_ids || '-');
        $('#qvCompanyName').text(row.company_name || '-');
        const stHtml = (typeof window.getContractStatusBadgeHtml === 'function')
            ? window.getContractStatusBadgeHtml(row.source_type || 'Rentout', '')
            : `<span class="badge bg-label-primary">${escapeHtml(row.source_type || 'Active')}</span>`;
        $('#qvStatus').html(stHtml);

        $('#qvCustomerName').text(row.customer_name || 'N/A');
        $('#qvCustomerCode').text(row.customer_code || '-');
        $('#qvCustomerCpr').text(row.customer_cr_cpr || '-');
        $('#qvCustomerPhone').text(row.customer_mobile || '-');
        $('#qvCustomerEmail').text('-');

        $('#qvVehicleNo').text(row.vehicle_no || 'N/A');
        $('#qvVehicleCategory').text(row.vehicle_category || '-');
        $('#qvVehicleModel').text(row.model_name || '-');
        $('#qvVehicleYear').text(row.vehicle_year || '-');
        $('#qvVehicleColor').text(row.vehicle_color || '-');
        $('#qvChassisNo').text(row.chassis_number || '-');
        $('#qvRateType').text('-');
        $('#qvStartDate').text(formatDateTime(row.effective_start));
        $('#qvEndDate').text(formatDateTime(row.effective_end));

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
        $('#qvReplacementCountInfo').html('<span class="badge bg-label-secondary">0</span>');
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
                if (c.agreement_date || c.created_at) {
                    $('#qvAgreementDate').text(formatDateTime(c.agreement_date || c.created_at));
                }
                if (c.agreement_group_ref_no) $('#qvBookingNo').text(c.agreement_group_ref_no);
                if (c.rate_type) $('#qvRateType').text(c.rate_type);
                if (c.customer_email) $('#qvCustomerEmail').text(c.customer_email);
                const cTotal = Number(c.contract_total_amount || c.grand_total || 0);
                $('#qvContractTotal').text(cTotal.toFixed(3) + ' BHD');
                $('#qvTotalAmount').text(cTotal.toFixed(3) + ' BHD');
                if (c.notes) $('#qvNotes').text('Notes: ' + c.notes);

                let acc = {}, drv = {};
                try { acc = JSON.parse(c.vehicle_accessories_details || '{}') || {}; } catch (e) {}
                try { drv = JSON.parse(c.driver_details || '{}') || {}; } catch (e) {}

                $('#qvKmOut').text(acc.vehicle_km_out || c.km_out || '-');
                $('#qvFuelOut').text(acc.fuel_level || '-');
                $('#qvDtOut').text(acc.date_out ? formatDateTime(acc.date_out) : (c.service_start_date_time ? formatDateTime(c.service_start_date_time) : '-'));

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
                            <td class="text-nowrap fw-semibold">${formatDateTime(ext.extend_start_date)} → ${formatDateTime(ext.extend_end_date)}</td>
                            <td><div>${escapeHtml(ed.service_name || 'Rental')}</div><small class="text-muted">${escapeHtml((ed.duration || '') + ' ' + (ed.rate_type || ''))}</small></td>
                            <td class="text-end">${Number(ed.unit_price || 0).toFixed(3)}</td>
                            <td class="text-end">${Number(ed.vat || 0).toFixed(1)}%</td>
                            <td class="text-end fw-semibold text-primary">${Number(ed.total_amt || 0).toFixed(3)}</td>
                            <td>${escapeHtml(ed.booking_notes || '-')}</td>
                            <td><div class="fw-semibold">${escapeHtml(ext.made_by || '-')}</div>${ext.made_at ? `<small class="text-muted">${formatDateTime(ext.made_at)}</small>` : ''}</td>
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
                $('#qvHirerSignDate').text(c.hirer_signature_date ? formatDateTime(c.hirer_signature_date) : '-');
                if (c.delivered_signature) $('#qvDeliveredSignBox').html(renderSignImg(c.delivered_signature));
                $('#qvDeliveredSignName').text(c.delivered_signatory || c.delivered_by || '-');
                $('#qvDeliveredSignDate').text(c.delivered_signature_date ? formatDateTime(c.delivered_signature_date) : '-');
                if (c.receiver_signature) $('#qvReceiverSignBox').html(renderSignImg(c.receiver_signature));
                $('#qvReceiverSignName').text(c.receiver_name || '-');
                $('#qvReceiverSignDate').text(c.receiver_signature_datetime ? formatDateTime(c.receiver_signature_datetime) : '-');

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
                                <span class="small fw-semibold">${r.replaced_on ? formatDateTime(r.replaced_on) : '-'} · By: ${escapeHtml(r.staff_name || 'Staff')}</span>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6"><div class="p-2 rounded border bg-white h-100"><div class="fw-bold text-danger mb-1">Old Vehicle: ${escapeHtml(ov.vehicle_number || '-')}</div><div class="small">KM Out: <strong>${ov.km_out || 0}</strong> → KM In: <strong>${ov.km_in || 0}</strong></div></div></div>
                                <div class="col-md-6"><div class="p-2 rounded border bg-white h-100"><div class="fw-bold text-success mb-1">New Vehicle: ${escapeHtml(nv.vehicle_number || '-')}</div><div class="small">KM Out: <strong>${nv.km_out || 0}</strong></div></div></div>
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
                const dtDisp = formatDateTime(r.trans_date || r.created_at || '-').split(',')[0];
                const desc = r.description || r.remarks || r.notes || '-';
                const mBadge = (r.payment_method && r.payment_method !== 'N/A') ? ` <span class="badge bg-label-info">${escapeHtml(r.payment_method)}</span>` : '';
                let recNo = '';
                const cmMatch = String(r.trans_type || '').match(/[A-Z0-9]+\/\d{4}\/CM\/\d+/i) || String(r.ref_no || '').match(/[A-Z0-9]+\/\d{4}\/CM\/\d+/i) || String(desc || '').match(/[A-Z0-9]+\/\d{4}\/CM\/\d+/i);
                if (cmMatch) recNo = cmMatch[0];
                else if (cred > 0 && r.ref_no && String(r.ref_no).trim() !== '' && String(r.ref_no).trim() !== '-') recNo = String(r.ref_no).trim();
                const printIconHtml = recNo ? ` <button type="button" class="btn btn-xs btn-outline-success py-0 px-1 qv-print-receipt" data-receipt="${escapeHtml(recNo)}" title="Print Receipt"><i class="ri-printer-line"></i></button>` : '';
                return `<tr><td>${i + 1}</td><td class="text-nowrap">${escapeHtml(dtDisp)}</td><td class="text-nowrap"><span class="badge bg-label-primary">${escapeHtml(r.trans_type || '-')}</span>${mBadge}${printIconHtml}</td><td>${escapeHtml(desc)}</td><td class="text-end">${deb > 0 ? deb.toFixed(3) : '-'}</td><td class="text-end text-success">${cred > 0 ? cred.toFixed(3) : '-'}</td><td class="text-end fw-semibold">${run.toFixed(3)}</td></tr>`;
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

    $(document).on('click', '.ac-print-btn', function () {
        const agr = $.trim($(this).data('agreement') || '');
        if (!agr) return;
        fetch('/controller/ajax_encrypt_contract.php?contract_no=' + encodeURIComponent(agr))
            .then(r => r.text())
            .then(token => {
                if (token && token.trim()) {
                    window.open('/PrintAgreement?token=' + encodeURIComponent(token.trim()), '_blank');
                }
            });
    });

    $(document).on('click', '.btn-agreement-invoices', function () {
        const agreeNo = $.trim($(this).data('contract') || '');
        if (!agreeNo) return;
        $('#lblAgreeInvoicesNo').text(agreeNo);
        $('#tbodyAgreementInvoices').html('<tr><td colspan="7" class="text-center text-muted py-3">Loading invoices...</td></tr>');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAgreementInvoices')).show();

        $.ajax({
            url: '/LoadVehicleByUserSellection',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ action: 'get_agreement_invoices', agreement_no: agreeNo }),
            success: function (res) {
                const rows = (res && Array.isArray(res.data)) ? res.data : [];
                if (!rows.length) {
                    $('#tbodyAgreementInvoices').html('<tr><td colspan="7" class="text-center text-muted py-3">No finalized invoices generated for this agreement yet.</td></tr>');
                    return;
                }
                const fmtD = d => (d && moment(d).isValid()) ? moment(d).format('DD MMM YYYY') : '-';
                const html = rows.map(r => {
                    const esc = s => $('<div>').text(s || '').html();
                    const periodStr = (r.period_from || r.period_to) ? `${fmtD(r.period_from)} &rarr; ${fmtD(r.period_to)}` : '-';
                    return `
                        <tr>
                            <td class="fw-bold text-primary">${esc(r.invoice_no)}</td>
                            <td class="text-nowrap">${fmtD(r.invoice_date)}</td>
                            <td class="text-nowrap small">${periodStr}</td>
                            <td class="text-end">${Number(r.subtotal || 0).toFixed(3)}</td>
                            <td class="text-end">${Number(r.vat_total || 0).toFixed(3)}</td>
                            <td class="text-end fw-bold text-success">${Number(r.grand_total || 0).toFixed(3)}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-xs btn-outline-primary btn-print-agree-invoice" data-invoice="${esc(r.invoice_no)}" title="Print Invoice">
                                    <i class="ri-printer-line"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');
                $('#tbodyAgreementInvoices').html(html);
            },
            error: function () {
                $('#tbodyAgreementInvoices').html('<tr><td colspan="7" class="text-center text-danger py-3">Failed to load invoices.</td></tr>');
            }
        });
    });

    $(document).on('click', '.btn-print-agree-invoice', function () {
        const invNo = $.trim($(this).data('invoice') || '');
        if (!invNo) return;
        fetch('/controller/ajax_encrypt_contract.php?contract_no=' + encodeURIComponent(invNo))
            .then(r => r.text())
            .then(token => {
                if (token && token.trim()) {
                    window.open('/InvoicePrint?token=' + encodeURIComponent(token.trim()), '_blank');
                }
            });
    });

    // ✅ Search Button Click
    $('#btnSearch').on('click', function () {

        let btn = $(this);
        btn.prop('disabled', true).html('<i class="ri ri-loader-4-line spin"></i>');

        table.ajax.reload(function () {
            btn.prop('disabled', false).html('<i class="ri-search-line"></i> Search');
        });
    });
        
  $(document).on('click', '#vehicleTable div.view_contract', function (e) {

     let btn = this;

     
     let agreement_no = $(this).data('contract');
     
  fetch('/controller/ajax_encrypt_contract.php?contract_no=' + encodeURIComponent($.trim(agreement_no)))
        .then(res => res.text())
        .then(token => {
            if(!token) { Swal.fire('Error', 'Encryption failed.', 'error'); return; }
            window.open('/PrintAgreement?token=' + encodeURIComponent(token), '_blank');
        });
    

});       


//Contract Ledger
const userRole = '<?= $_SESSION['user_role_name'] ?? '' ?>';
const currentUserId = '<?= $_SESSION['user_id'] ?? 0 ?>';
const todayStr = '<?= date('Y-m-d') ?>';
let ledgerTable = null;
$(document).on('click', '#vehicleTable .contract_ledger', function (e) {

     let btn = this;

     let id = $(this).data('id'); 

     let vehicleid = $(this).data('vehicle');
     let customer_code = $(this).data('customer');
     let agreement_no = $(this).data('contract');
     let model_ids = $(this).data('model');
     let booking_ids = $(this).data('booking_id');
     
    let status = $(this).closest('tr').find('.status-cell span').text().trim();


        $('#ledger_agreement_ref').text(agreement_no);
         $('#txt_ledger_modal_agreement_id').val(id);
         $('#txt_ledger_modal_agreement_no').val(agreement_no);
          $('#txt_ledger_modal_booking_ids').val(booking_ids);
          $('#txt_ledger_modal_vehicle_ids').val(vehicleid);
          $('#txt_ledger_modal_model_ids').val(model_ids);
          $('#txt_ledger_modal_customer_code').val(customer_code);
          $('#display_agreement_no').text(agreement_no);
          
          
         let tooltip = bootstrap.Tooltip.getInstance(btn);
            if (tooltip) {
                tooltip.hide();
            }
       opencontractLedgerModal(id,vehicleid,customer_code,model_ids);
   
});

function opencontractLedgerModal(id,vehicleid,customer_code,model_ids) {

    $.ajax({
        url: '/ContractListController',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            action: 'GetContractDetails',
            agreementid:id,vehicleid:vehicleid,customer_code:customer_code,model_ids:model_ids
        }),
        success: function (res) {
         populatecontractLedgerModal(res);
            new bootstrap.Modal(document.getElementById('contractLedgerModal')).show();
        }
    });
}
function populatecontractLedgerModal(d) {

    let data = (typeof d === "string") ? JSON.parse(d) : d;
 
        $('#display_customer_name').text(data.customer.customer_name +' | '+data.customer.customer_id || '');
        $('#hid_customer_code_ledger').val(data.customer.customer_id || '');
        $('#display_mobile').text(data.customer.customer_mobile || '');
        $('#display_email').text(data.customer.customer_email || '');
       
        let contract = data.contract || {};
        $('#display_booking_ref').text(data.contract.agreement_group_ref_no || '');
        $('#display_quotation_no').text(data.contract.quotation_number || '');
        $('#txt_ledger_modal_quotation_number').val(data.contract.quotation_number);
        $('#txt_ledger_modal_booking_ref').val(data.contract.agreement_group_ref_no);
        $('.min-pricing-text').text('Min: 0.000');
        $('#txtAmounthidden').val('0');
         $('#txtAmount').val('');
        loadHeads();
        refreshLedger(data.contract.ids);
        
       
   
} 
    
        
function loadHeads(selectedName = null) {

    const $select = $('#selTransType');

    // destroy old select2
    if ($select.data('select2')) {
        $select.select2('destroy');
    }

    $.get(
        '/CustomerLedgerController',
        { action: 'GetLedgerHeadsContract' },

        function(data) {

            $select.empty();

            $select.append(
                '<option value="">Select Type</option>'
            );

            if (data.status) {

                data.data.forEach(function(head) {

                    $select.append(`
                        <option 
                            value="${head.id}"
                            data-head-type="${head.head_type}" data-ledger-type="${head.ledger_type}"
                            ${selectedName == head.id ? 'selected' : ''}
                        >
                            ${head.text}
                        </option>
                    `);

                });

                // initialize AFTER append
                $select.select2({
                    placeholder: 'Search Type',
                    width: '100%'
                });

            }

        },
        'json'
    );
}
function refreshLedger(code) {
            if ($.fn.DataTable.isDataTable('#tblLedger')) {
                $('#tblLedger').DataTable().destroy();
            }

            ledgerTable = $('#tblLedger').DataTable({
                ajax: {
                    url: '/CustomerLedgerController',
                    data: { action: 'GetContractLedgerData', contract_id: code },
                    dataSrc: function(json) {
                        let totDebit = 0, totCredit = 0;
                        json.data.forEach(r => {
                            totDebit += parseFloat(r.debit);
                            totCredit += parseFloat(r.credit);
                        });
                        $('#lblTotalDebit').text(totDebit.toFixed(3));
                        $('#lblTotalCredit').text(totCredit.toFixed(3));
                        $('#lblBalance').text((totDebit - totCredit).toFixed(3));
                        return json.data;
                    }
                },
                columns: [
                    { 
                        data: 'trans_date',
                        render: v => moment(v).format('DD-MM-YYYY')
                    },
                    { 
                        data: null, 
                        render: r => `<div class="fw-bold">${r.trans_type}</div><small class="text-muted">${r.payment_method}</small>`
                    },
                    { 
                        data: null, 
                        render: r => {
                            let out = '';
                            
                            // Top Line: Ref / Check No and Cheque Date
                            out += `<div class="fw-bold">
                                ${r.ref_no || '-'}
                                ${r.cheque_date ? `<span class="text-info fw-normal ms-2" style="font-size:11px">(${moment(r.cheque_date).format('DD-MM-YYYY')})</span>` : ''}
                            </div>`;

                            // Bank Details
                            if(r.bank_name) {
                                out += `<div style="font-size:10px" class="text-primary"><i class="ri-bank-line me-1"></i>From: ${r.bank_name} ${r.account_no ? '('+r.account_no+')' : ''}</div>`;
                            }
                            if(r.company_bank_name) {
                                out += `<div style="font-size:10px" class="text-success"><i class="ri-bank-fill me-1"></i>To: ${r.company_bank_name} ${r.company_account_no ? '('+r.company_account_no+')' : ''}</div>`;
                            }
                            
                            // Collection Details
                            if(r.cheque_status === 'Collected' && r.collected_at) {
                                out += `<div style="font-size:10px" class="text-success fw-medium"><i class="ri-checkbox-circle-line me-1"></i>Collected: ${moment(r.collected_at).format('DD-MM-YYYY')}</div>`;
                            }

                            // References (Quotation/Booking)
                            if(r.quotation_no || r.booking_no || r.agreement_no) {
                               
                                out += `<div style="font-size:10px" class="text-muted">`;

                                    if (r.agreement_no) {
                                        out += `<div><i class="ri-links-line me-1"></i>Agreement No.: ${r.agreement_no}</div>`;
                                    }
                                    
                                    if (r.booking_no) {
                                        out += `<div><i class="ri-bookmark-line me-1"></i>Booking Ref: ${r.booking_no}</div>`;
                                    }
                                    
                                    if (r.quotation_no) {
                                        out += `<div><i class="ri-file-list-line me-1"></i>Qtn Ref No: ${r.quotation_no}</div>`;
                                    }
                                    if (r.description) {
                                        out += `<div><i class="ri-file-list-line me-1"></i>Des: ${r.description}</div>`;
                                    }
                                    
                                    out += `</div>`;
                            }
                            
                            return out;
                        }
                    },
                    { data: 'debit', className: 'text-end text-danger', render: v => v > 0 ? parseFloat(v).toFixed(3) : '-' },
                    { data: 'credit', className: 'text-end text-success', render: v => v > 0 ? parseFloat(v).toFixed(3) : '-' },
                    { 
                        data: 'running_balance', 
                        className: 'text-end fw-bold', 
                        render: v => `<span class="${v >= 0 ? 'text-primary' : 'text-danger'}">${v.toFixed(3)}</span>`
                    },
                    {
                        data: 'ids',
                        render: (id, type, row) => {
                            const isAdmin = userRole.toLowerCase().includes('admin');
                            const isToday = moment(row.created_at).format('YYYY-MM-DD') === todayStr;
                            const canModify = true; // Enabled for all users as requested
                            
                            if(!canModify) return '';

                            let btns = `<div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-icon text-primary btn-edit" data-id="${id}" title="Edit"><span class="ri ri-edit-line ri-xl"></span></button>
                                <button type="button" class="btn btn-sm btn-icon text-danger btn-delete" data-id="${id}" title="Delete"><span class="ri ri-delete-bin-line ri-xl"></span></button>`;
                            
                            if (row.payment_method === 'Cheque') {
                                if (row.cheque_status === 'Pending') {
                                    btns += `
                                        <button class="btn btn-sm btn-icon text-success btn-status-main" data-id="${id}" data-status="Collected" title="Collect Cheque"><span class="ri ri-check-line ri-xl"></span></button>
                                        <button class="btn btn-sm btn-icon text-warning btn-status-main" data-id="${id}" data-status="Bounced" title="Bounce Cheque"><span class="ri ri-close-line ri-xl"></span></button>
                                    `;
                                } else {
                                    btns += `<button class="btn btn-sm btn-icon text-secondary btn-status-main" data-id="${id}" data-status="Pending" title="Revoke Status"><span class="ri ri-refresh-line ri-xl"></span></button>`;
                                }
                            }
                            
                            btns += `</div>`;
                            return btns;
                        }
                    }
                ],
                createdRow: function(row, data) {
                    if (data.cheque_status === 'Collected') $(row).addClass('row-collected');
                    else if (data.cheque_status === 'Bounced') $(row).addClass('row-bounced');
                },
                order: [[0, 'asc'], [5, 'asc']], // Sort by date then by id
                dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end"f>>t<"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                pageLength: 25
            });
        }
        
   // Add Head Modal logic
        $('#btnAddHead').on('click', () => $('#modalAddHead').modal('show'));
        $('#frmAddHead').on('submit', function(e) {
            e.preventDefault();
            const name = $('#txtNewHeadName').val();
            const type = $('#selNewHeadType').val();
            $.post('/CustomerLedgerController', { action: 'SaveLedgerHead', head_name: name, head_type: type }, function(res) {
                if(res.status) {
                    setupDropdown(
                        'dropdownContent',
                        'success',
                        svgSuccess + 'Ledger Head added successfully',
                        'click'
                    );
                  
                    $('#modalAddHead').modal('hide');
                    $('#frmAddHead')[0].reset();
                    loadHeads(name);
                }
            }, 'json');
        });

        // Add Bank Modal logic
        $('#btnAddBank').on('click', () => $('#modalAddBank').modal('show'));
        $('#frmAddBank').on('submit', function(e) {
            e.preventDefault();
            const name = $('#txtNewBankName').val();
            const acc = $('#txtNewAccountNo').val();
            $.post('/CustomerLedgerController', { action: 'SaveBank', bank_name: name, account_no: acc }, function(res) {
                if(res.status) {
                     setupDropdown(
                        'dropdownContent',
                        'success',
                        svgSuccess + 'Bank added successfully',
                        'click'
                    );
                   
                    $('#modalAddBank').modal('hide');
                    $('#frmAddBank')[0].reset();
                    loadBanks(res.last_id); 
                }
            }, 'json');
        });
        $(document).on('input', '#txtAmount', function () {
        
            let value = $(this).val();
        
            // Allow only numbers and one decimal point
            value = value.replace(/[^0-9.]/g, '');
        
            // Prevent multiple decimal points
            value = value.replace(/(\..*?)\..*/g, '$1');
        
            $(this).val(value);
        
        });
        // Toggle Payment Method select based on type
        $('#selTransType').on('change', function() {
            const headType = $(this).find(':selected').data('head-type');
             const ledgerType = $(this).find(':selected').data('ledger-type');
             
              let model_ids = $('#txt_ledger_modal_model_ids').val();
              let head_ids = $(this).val();
               $('.min-pricing-text').text('Min: 0.000');
               $('#txtAmounthidden').val('0');
               $('#txtAmount').val('');
            if(headType === 'Debit') {
                $('#divPaymentMethod').addClass('d-none');
                $('#selPaymentMethod').val('N/A').trigger('change');
                 $('#divReference').addClass('d-none');
                 
                if(ledgerType=='Yes')
                {
                    
                     $.post('/CustomerLedgerController', { action: 'getmodel_price', model_ids: model_ids, head_ids: head_ids }, function(res) {
                          let amount = 0.000;

                            if (res.status && res.data.length > 0) {
                                amount = parseFloat(res.data[0].amount || 0).toFixed(3);
                            }
                        
                            $('#txtAmount').val(amount);

                           
                            $('.min-pricing-text').text('Min: '+amount);
                            $('#txtAmounthidden').val(amount);
                        
                       
                    }, 'json');
                }
            } else {
                $('#divPaymentMethod').removeClass('d-none');
                 $('#divReference').removeClass('d-none');
            }
        });
        
         // Handle Payment Method change for Bank visibility
        $('#selPaymentMethod').on('change', function() {
            const method = $(this).val();
            if(method === 'Cheque') {
                $('#divBank').removeClass('d-none');
                $('#divCompanyBank').removeClass('d-none');
                $('#divChequeDate').removeClass('d-none');
                $('#divReference').removeClass('col-12').addClass('col-6');
                $('#txtChequeDate').attr('required', true);
                loadBanks();
                loadCompanyBanks();
            } else if(method === 'BankTransfer') {
                $('#divBank').addClass('d-none');
                $('#divCompanyBank').removeClass('d-none');
                $('#divChequeDate').addClass('d-none');
                $('#divReference').removeClass('col-6').addClass('col-12');
                $('#txtChequeDate').attr('required', false);
                loadCompanyBanks();
            } else {
                $('#divBank').addClass('d-none');
                $('#divCompanyBank').addClass('d-none');
                $('#divChequeDate').addClass('d-none');
                $('#divReference').removeClass('col-6').addClass('col-12');
                $('#txtChequeDate').attr('required', false);
                $('#selBank').val(null).trigger('change');
                $('#selCompanyBank').val(null).trigger('change');
            }
        });

        function loadCompanyBanks(selectedId = null) {
            $.get('/CustomerLedgerController', { action: 'GetBanks' }, function(data) {
                $('#selCompanyBank').empty().append('<option value="">Select Company Bank</option>');
                if(data.status && data.data) {
                    data.data.forEach(bank => {
                        const option = new Option(`${bank.text} (${bank.account_no})`, bank.id, false, bank.id == selectedId);
                        $('#selCompanyBank').append(option);
                    });
                    $('#selCompanyBank').trigger('change');
                }
            }, 'json');
        }

        function loadBanks(selectedId = null) {
            $.get('/CustomerLedgerController', { action: 'GetBanks' }, function(data) {
                $('#selBank').empty().append('<option value="">Select Bank</option>');
                // res is already parsed if dataType is 'json'
                if(data.status && data.data) {
                    data.data.forEach(bank => {
                        const option = new Option(bank.text, bank.id, false, bank.id == selectedId);
                        $('#selBank').append(option);
                    });
                    $('#selBank').trigger('change');
                }
            }, 'json');
        }
        
    // Form Submission
        $('#frmTransaction').on('submit', function(e) {
            e.preventDefault();
            let headType = $('#selTransType option:selected').data('head-type');
            const formData = $(this).serialize() + '&quotation_no=' + $('#txt_ledger_modal_quotation_number').val() + '&booking_no=' + $('#txt_ledger_modal_booking_ref').val()+ '&customer_code=' + $('#txt_ledger_modal_customer_code').val()+ '&agreement_no=' + $('#txt_ledger_modal_agreement_no').val()+ '&agreement_id=' + $('#txt_ledger_modal_agreement_id').val()+ '&booking_id=' + $('#txt_ledger_modal_booking_ids').val()+ '&trans_name=' + $('#selTransType option:selected').text()+ '&head_type=' + headType;
            
            $.post('/CustomerLedgerController', formData, function(res) {
                if(res.status) {
                    $('#frmTransaction')[0].reset();
                    $('#txtTransId').val('');
                    $('#btnCancelEdit').addClass('d-none');
                    $('#btnSave').text('Save Transaction');
                    refreshLedger($('#txt_ledger_modal_agreement_id').val());
                    setupDropdown(
                        'dropdownContent',
                        'success',
                        svgSuccess + res.message,
                        'click'
                    );
                    
                } else {
                     setupDropdown(
                        'dropdownContent',
                        'error',
                        svgError + res.message,
                        'click'
                    );
                   
                }
            }, 'json');
        });

        // Edit Button Click
        $(document).on('click', '.btn-edit', function() {
            const id = $(this).data('id');
            $.get('/CustomerLedgerController', { action: 'GetTransaction', ids: id }, function(res) {
                if(res.status && res.data.length > 0) {
                    const row = res.data[0];
                    $('#txtTransId').val(row.ids);
                    $('#txtDate').val(row.trans_date);
                    //$('#selTransType').val(row.trans_type).trigger('change');
                    $('#selTransType option').filter(function() {

                        return $(this).text().trim().toLowerCase() === 
                               row.trans_type.trim().toLowerCase();
                    
                    }).prop('selected', true);
                    
                    $('#selTransType').trigger('change');
                    $('#selPaymentMethod').val(row.payment_method).trigger('change');
                    $('#txtAmount').val(row.debit > 0 ? row.debit : row.credit);
                    $('#txtReference').val(row.ref_no);
                    $('#txtDescription').val(row.description);
                    if(row.bank_id) {
                        setTimeout(() => loadBanks(row.bank_id), 100);
                    }
                    if(row.company_bank_id) {
                        setTimeout(() => loadCompanyBanks(row.company_bank_id), 100);
                    }
                    $('#txtChequeDate').val(row.cheque_date);
                    $('#selQuotation').val(row.quotation_no);
                    $('#selBooking').val(row.booking_no);
                    
                    $('#btnSave').text('Update Transaction');
                    $('#btnCancelEdit').removeClass('d-none');
                    $('html, body').animate({ scrollTop: $('#frmTransaction').offset().top - 100 }, 500);
                }
            }, 'json');
        });

        $('#btnCancelEdit').on('click', function() {
            $('#frmTransaction')[0].reset();
            $('#txtTransId').val('');
            $('#selPaymentMethod').trigger('change');
            $('#btnCancelEdit').addClass('d-none');
            $('#btnSave').text('Save Transaction');
        });

        // Delete Button Click
        $(document).on('click', '.btn-delete', function() {
            const id = $(this).data('id');
            Swal.fire({
                title: 'Are you sure?',
                text: "You want to delete this transaction? This action cannot be undone.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post('/CustomerLedgerController', { action: 'DeleteTransaction', ids: id }, function(res) {
                        if(res.status) {
                            ledgerTable.ajax.reload(null, false);
                             setupDropdown(
                                    'dropdownContent',
                                    'success',
                                    svgSuccess + 'Transaction deleted successfully',
                                    'click'
                                );
                          
                        } else {
                            setupDropdown(
                                    'dropdownContent',
                                    'error',
                                    svgError + res.message,
                                    'click'
                                );
                           
                        }
                    }, 'json');
                }
            });
        });

        // Cheque Status Update from Main Table
        $(document).on('click', '.btn-status-main', function() {
            const id = $(this).data('id');
            const status = $(this).data('status');
            const msg = status === 'Pending' ? 'Revoke cheque status back to Pending?' : `Mark cheque as ${status}?`;
            
            Swal.fire({
                title: 'Are you sure?',
                text: msg,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, proceed!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post('/CustomerLedgerController', { action: 'UpdateChequeStatus', ids: id, status: status }, function(res) {
                        if(res.status) {
                            ledgerTable.ajax.reload(null, false);
                            if(calendar) calendar.refetchEvents();
                            setupDropdown(
                                    'dropdownContent',
                                    'success',
                                    svgSuccess + 'Status updated successfully',
                                    'click'
                                );
                            
                        } else {
                             setupDropdown(
                                    'dropdownContent',
                                    'error',
                                    svgError + res.message,
                                    'click'
                                );
                            
                        }
                    }, 'json');
                }
            });
        });
        
        // Initialize Notyf
        const notyf = new Notyf({
            duration: 3000,
            position: { x: 'right', y: 'top' },
            types: [
                { type: 'success', background: '#72e128', icon: { className: 'ri-checkbox-circle-fill', tagName: 'i', color: 'white' } },
                { type: 'error', background: '#ff4d49', icon: { className: 'ri-close-circle-fill', tagName: 'i', color: 'white' } }
            ]
        });

        function showToast(msg, type = 'success') {
            notyf.open({ type: type, message: msg });
        }
       // --- Cheque Calendar Logic ---
 let calendar = null;
let detailsTable = null;

$('#btnOpenCalendar').on('click', function() {

    $('#chequecollectioncalenderagrno')
        .text($.trim($('#txt_ledger_modal_agreement_no').val()));

    $('#chequecollectioncalenderagrid')
        .val($('#txt_ledger_modal_agreement_id').val());

    $('#modalChequeCalendar').modal('show');

    setTimeout(() => {

        if (!calendar) {
            initCalendar();
        } else {

            calendar.refetchEvents();
            calendar.render();
        }

    }, 300);

});

function initCalendar() {

    const calendarEl = document.getElementById('chequeCalendar');

    calendar = new Calendar(calendarEl, {

        plugins: [dayGridPlugin],

        initialView: 'dayGridMonth',

        contentHeight: 450,

        aspectRatio: 1.8,

        events: function(info, successCallback, failureCallback) {

            $.get('/CustomerLedgerController', {
        
                action: 'GetChequeCalendarEventsContract',
                contract_id: $('#chequecollectioncalenderagrid').val()
        
            }, function(data) {
        
                console.log(data);
        
                successCallback(data);
        
            }, 'json')
        
            .fail(function(err) {
        
                console.log(err);
        
                failureCallback(err);
        
            });
        
        },

        eventClick: function(info) {

            showChequeDetails(info.event.extendedProps.date);

        }

    });

    calendar.render();
}

// $('#modalChequeCalendar').on('shown.bs.modal', function () {

//     if (calendar) {

//         calendar.updateSize();

//     }

// });
        // $('#selCalendarCustomer').select2({
        //     dropdownParent: $('#modalChequeCalendar'),
        //     placeholder: 'Filter by Customer...',
        //     allowClear: true,
        //     ajax: {
        //         url: '/CustomerLedgerController',
        //         dataType: 'json',
        //         delay: 250,
        //         data: params => ({ q: params.term, action: 'SearchCustomer' }),
        //         processResults: data => ({ results: data.map(i => ({ id: i.customer_code, text: i.customer_name })) })
        //     }
        // }).on('change', function() {
        //     const code = $(this).val();
        //     if(code) {
        //         loadPendingSummary(code);
        //     } else {
        //         $('#divPendingSummary').addClass('d-none');
        //     }
        //     if(calendar) calendar.refetchEvents();
        // });

        function loadPendingSummary(code) {
            $.get('/CustomerLedgerController', { action: 'GetPendingCheques', customer_code: code }, function(res) {
                if(res.status && res.data.length > 0) {
                    $('#divPendingSummary').removeClass('d-none');
                    $('#pendingBadges').empty();
                    res.data.forEach(c => {
                        const dateStr = moment(c.cheque_date).format('DD MMM');
                        const amountStr = parseFloat(c.amount).toFixed(3);
                        const badge = `<span class="badge bg-label-warning border border-warning" title="Ref: ${c.ref_no}">
                            <small class="d-block text-dark" style="font-size:9px">${dateStr}</small>
                            ${amountStr}
                        </span>`;
                        $('#pendingBadges').append(badge);
                    });
                } else {
                    $('#divPendingSummary').addClass('d-none');
                }
            }, 'json');
        }

        function showChequeDetails(date) {
            $('#lblSelectedDate').text(moment(date).format('DD MMM YYYY'));
            if (detailsTable) detailsTable.destroy();

            detailsTable = $('#tblChequeDetails').DataTable({
                ajax: {
                    url: '/CustomerLedgerController',
                    data: { action: 'GetChequesByDateContract', date: date, contract_id: $('#chequecollectioncalenderagrid').val() },
                    dataSrc: 'data'
                },
                columns: [
                    { data: 'customer_name' },
                    { data: 'ref_no' },
                    { 
                        data: 'credit', 
                        className: 'text-end fw-bold',
                        render: v => parseFloat(v).toFixed(3)
                    },
                    { 
                        data: 'cheque_status',
                        render: v => `<span class="badge ${v === 'Collected' ? 'bg-success' : (v === 'Bounced' ? 'bg-danger' : 'bg-warning')}">${v}</span>`
                    },
                    {
                        data: 'ids',
                        render: (id, type, row) => {
                            if (row.cheque_status === 'Pending') {
                                return `
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-sm btn-success btn-status px-2" data-id="${id}" data-status="Collected">Collect</button>
                                        <button class="btn btn-sm btn-danger btn-status px-2" data-id="${id}" data-status="Bounced">Bounce</button>
                                    </div>
                                `;
                            } else {
                                return `<button class="btn btn-sm btn-outline-secondary btn-status" data-id="${id}" data-status="Pending"><span class="ri-refresh-line me-1"></span>Revert</button>`;
                            }
                        }
                    }
                ],
                paging: false,
                info: false,
                searching: false,
                createdRow: function(row, data) {
                    if (data.cheque_status === 'Collected') $(row).addClass('row-collected');
                    else if (data.cheque_status === 'Bounced') $(row).addClass('row-bounced');
                }
            });
            $('#modalChequeDetails').modal('show');
        }

        $(document).on('click', '.btn-status', function() {
            const id = $(this).data('id');
            const status = $(this).data('status');
            $.post('/CustomerLedgerController', { action: 'UpdateChequeStatus', ids: id, status: status }, function(res) {
                if(res.status) {
                    detailsTable.ajax.reload();
                    calendar.refetchEvents();
                    if(ledgerTable) ledgerTable.ajax.reload();
                    showToast('Status updated successfully', 'success');
                } else {
                    showToast(res.message, 'error');
                }
            }, 'json');
        });
       //Get Contract Details

$(document).on('click', '#vehicleTable button.view_contract_details', function (e) {

     let btn = this;

     let id = $(this).data('id'); 

     let vehicleid = $(this).data('vehicle');
     let customer_code = $(this).data('customer');
     let agreement_no = $(this).data('contract');
     let model_ids = $(this).data('model');
     let booking_ids = $(this).data('booking_id');
     
    let status = $(this).closest('tr').find('.status-cell span').text().trim();


        $('#viewcontract_agreement_ref').text(agreement_no);
         $('#txt_viewcontract_modal_agreement_id').val(id);
         $('#txt_viewcontract_modal_agreement_no').val(agreement_no);
          $('#txt_viewcontract_modal_booking_ids').val(booking_ids);
         
        openviewcontractModal(id,vehicleid,customer_code,model_ids);
   
});

function openviewcontractModal(id,vehicleid,customer_code,model_ids) {

    $.ajax({
        url: '/ContractListController',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            action: 'GetContractDetails',
            agreementid:id,vehicleid:vehicleid,customer_code:customer_code,model_ids:model_ids
        }),
        success: function (res) {
          populateviewContractModal(res);
            new bootstrap.Modal(document.getElementById('viewcontractModal')).show();
        }
    });
}
function populateviewContractModal(d) {

    let data = (typeof d === "string") ? JSON.parse(d) : d;
 
        $('#viewcontract_c_name').text(data.customer.customer_name || '');
        $('#viewcontract_c_code').text(data.customer.customer_id || '');
        $('#viewcontract_c_mobile').text(data.customer.customer_mobile || '');
        $('#viewcontract_c_email').text(data.customer.customer_email || '');
        $('#viewcontract_c_attn').text(data.customer.customer_attn || '');
        $('#viewcontract_c_attr').text(data.customer.customer_addr || '');
         
        $('#viewcontract_v_no').text(data.vehicle.vehicle_number || '');
        $('#viewcontract_v_model').text(data.vehicle.model_names || '');
        $('#viewcontract_v_brand').text(data.vehicle.brand_name || '');
        $('#viewcontract_v_category').text(data.vehicle.category_name || '');
        $('#viewcontract_v_color').text(data.vehicle.vehicle_color || '');
        $('#viewcontract_v_year').text(data.vehicle.vehicle_year || '');
        $('#viewcontract_v_passing').text(data.vehicle.formatted_next_passing_date || '');
        $('#viewcontract_hid_nxt_passing').val(data.vehicle.next_passing_date || '');  
        $('#viewcontract_v_maintenance').text(data.vehicle.formatted_next_maintenance_date || '');
        $('#viewcontract_hid_nxt_maintenance').val(data.vehicle.next_maintenance_date || '');  
        $('#viewcontract_v_insurance').text(data.vehicle.formatted_next_insurance_date || ''); 
        $('#viewcontract_hid_nxt_insurance').val(data.vehicle.next_insurance_date || '');  
        
        
        $('#viewcontract_hid_vehicle_id').val(data.vehicle.ids || '');
        $('#viewcontract_hid_category_id').val(data.vehicle.category_id || '');
        $('#viewcontract_hid_model_id').val(data.vehicle.model_id || '');
        $('#viewcontract_hid_vehicle_no').val(data.vehicle.vehicle_number || '');
        
       
        
        
        data.price_list.forEach(function(item) {
        
            switch(item.item) {
                case "Price per hour rental without driver":
                    $('#viewcontract_wod_hourly').text(parseFloat(item.amount).toFixed(3) || '0.000');
                    break;
                case "Price per hour rental with driver":
                    $('#viewcontract_wd_hourly').text(parseFloat(item.amount).toFixed(3) || '0.000');
                    break;
                case "Price per day rental without driver":
                    $('#viewcontract_wod_daily').text(parseFloat(item.amount).toFixed(3) || '0.000');
                    break;
                case "Price per day rental with driver":
                    $('#viewcontract_wd_daily').text(parseFloat(item.amount).toFixed(3) || '0.000');
                    break;
                case "Price per week rental without driver":
                    $('#viewcontract_wod_weekly').text(parseFloat(item.amount).toFixed(3) || '0.000');
                    break;
                case "Price per week rental with driver":
                    $('#viewcontract_wd_weekly').text(parseFloat(item.amount).toFixed(3) || '0.000');
                    break;
                case "Price per month rental without driver":
                    $('#viewcontract_wod_monthly').text(parseFloat(item.amount).toFixed(3) || '0.000');
                    break;
                case "Price per month rental with driver":
                   $('#viewcontract_wd_monthly').text(parseFloat(item.amount).toFixed(3) || '0.000');
                    break;
            }
        });
       
        let contract = data.contract || {};
        let bookDetails = JSON.parse(contract.book_details_json || '{}');
         let driverDetails = JSON.parse(contract.driver_details || '{}');
         let vehicle_accessiories_details = JSON.parse(contract.vehicle_accessories_details || '{}');
         let customer_driver_attachments = JSON.parse(contract.customer_driver_attachments || '[]');
         let vehicerentoutImages = JSON.parse(contract.vehicle_rentout_images || '[]');
        $('#viewcontractchk_tools').prop(
            'checked',
            vehicle_accessiories_details.chk_tools && vehicle_accessiories_details.chk_tools === 'Yes'
        );
         $('#viewcontractchk_spare').prop(
            'checked',
            vehicle_accessiories_details.chk_spare && vehicle_accessiories_details.chk_spare === 'Yes'
        );
         $('#viewcontractchk_radio').prop(
            'checked',
            vehicle_accessiories_details.chk_radio && vehicle_accessiories_details.chk_radio === 'Yes'
        );
        $('#viewcontractkm_out').val(vehicle_accessiories_details.vehicle_km_out || 0);
         $('#viewcontractkm_in').val(contract.km_in || 0);
        $('#viewcontractfuel_level').val(vehicle_accessiories_details.fuel_level || '');
        
        $('#viewcontractdt_out').val(vehicle_accessiories_details.date_out || '');
        $('#viewcontractdt_in').val(contract.return_date || '');
        $('#viewcontractdt_contract_date').val(contract.agreement_date || '');
        
       $('#viewcontractcust_driver').val(contract.customer_driver_name || '');
        $('#viewcontract_agreement_status').html(typeof window.getContractStatusBadgeHtml === 'function' ? window.getContractStatusBadgeHtml(contract.agreement_status) : (contract.agreement_status || ''));
       
       $('#viewcontractcust_driver_contact_no').val(contract.customer_driver_contact_number || '');
        $('.driverclass').show(); 
     
        $('#viewcontractd_name').text(
            driverDetails.driver_name === 'Select Driver'
                ? ''
                : driverDetails.driver_name
        );
        $('#viewcontractd_mobile').text(driverDetails.driver_mobile);
        $('#viewcontractd_license_no').text(driverDetails.driver_license_no);
        $('#viewcontractd_license_issue_place').text(driverDetails.driver_license_issplace);
        $('#viewcontractd_licenseissueDate').text(driverDetails.driver_license_expdate);
        $('#viewcontractd_licenseexpiryDate').text(driverDetails.driver_license_expdate);
        let termsCondition = contract.terms_condition || '';
       fullEditorOnBody.root.innerHTML = termsCondition;
         if (
            contract.hirer_signature &&
            contract.hirer_signature.trim() !== ''
        ) {

            $('#latest_hirer_signature')
                .attr('src', contract.hirer_signature)
                .show();

            $('#no_hirer_signature')
                .hide();

        } else {

            $('#latest_hirer_signature')
                .hide();

            $('#no_hirer_signature')
                .show()
                .text('No Hirer Signature Applied');

        }

        $('#latest_hirer_name')
            .text(contract.hirer_name || '-');

        $('#latest_hirer_date')
            .text(contract.hirer_signature_date || '-');

        if (
            contract.delivered_signature &&
            contract.delivered_signature.trim() !== ''
        ) {

            $('#latest_delivery_signature')
                .attr('src', contract.delivered_signature)
                .show();

            $('#no_delivery_signature')
                .hide();

        }
        else {

            $('#latest_delivery_signature')
                .hide();

            $('#no_delivery_signature')
                .show()
                .text('No Delivered Signature Applied');

        }

        $('#latest_delivery_name')
            .text(contract.delivered_signatory || '-');

        $('#latest_delivery_date')
            .text(contract.delivered_signature_date || '-');
          if (
            contract.receiver_signature &&
            contract.receiver_signature.trim() !== ''
        ) {

            $('#latest_receiver_signature')
                .attr('src', contract.receiver_signature)
                .show();

            $('#no_receiver_signature')
                .hide();

        }else {

            $('#latest_receiver_signature')
                .hide();

            $('#no_receiver_signature')
                .show()
                .text('No Delivered Signature Applied');

        }

        $('#latest_receiver_name')
            .text(contract.receiver_name || '-');

        $('#latest_receiver_date')
            .text(contract.receiver_signature_datetime || '-');

    
$('#viewcontractcontractcustdriverdocpreview').empty();
 existingAttachments = {
    vehicles: []
};
 existingAttachments = JSON.parse(
    contract.customer_driver_attachments || '{"vehicles":[]}'
);

 bookingMaster = {
    vehicles: []
};
 carImageQueue = [];
if (
    existingAttachments.vehicles &&
    Array.isArray(existingAttachments.vehicles)
) {

    existingAttachments.vehicles.forEach(vehicle => {

         vehiclesObj = {
            documentName: vehicle.documentName || '',
            files: []
        };

        if (Array.isArray(vehicle.files)) {

            vehicle.files.forEach(fileUrl => {

                vehiclesObj.files.push(fileUrl);

                let previewSrc = getDocumentPreview(fileUrl);

                let id = 'db_' + Math.random().toString(36).substr(2, 9);

                let liHtml = `
                    <li
                        id="doc-${id}"
                        data-img="${fileUrl}"
                        data-file="${fileUrl}"
                        data-type="db"
                        data-bs-toggle="tooltip"
                        data-bs-placement="top"
                        title="${vehicle.documentName}"
                        class="avatar avatar-lg pull-up position-relative">

                        <img class="rounded-circle vehicle-doc-preview"
                             src="${previewSrc}"
                             style="
                                width:70px;
                                height:70px;
                                object-fit:cover;
                                cursor:pointer;
                             " />
                    </li>
                `;

                $('#viewcontractcontractcustdriverdocpreview').append(liHtml);

            });
        }

        bookingMaster.vehicles.push(vehiclesObj);
    });
}
             $('#viewcontractpreview').empty();  
          existingVehicleImages = [];
          existingFileNames = [];
          uploadedFileNames = [];
         existingVehicleImages = JSON.parse(contract.vehicle_rentout_images || '[]');
        
        
         existingVehicleImages.forEach(img => {
             
        existingFileNames.push(img);
        let id = 'db_' + Math.random().toString(36).substr(2, 9);

        $('#viewcontractpreview').append(`
            <div class="position-relative" id="img-${id}" data-file="${img}">
                
                <img src="../uploads/rentvehicleImages/${img}" 
                     class="rounded border vehicle-preview-img"
                     data-id="${id}"
                      data-file="${img}"
                     style="width:80px;height:80px;object-fit:cover;cursor:pointer;">

                
            </div>
        `);
        
         });
        $('#viewcontractreturnpreview').empty();  
          existingVehicleImagesReturn = [];
          existingFileNamesReturn = [];
          uploadedFileNamesReturn = [];
         existingVehicleImagesReturn = JSON.parse(contract.vehicle_return_images || '[]');
        
        
         existingVehicleImagesReturn.forEach(img => {
             
        existingFileNamesReturn.push(img);
        let id = 'db_' + Math.random().toString(36).substr(2, 9);

        $('#viewcontractreturnpreview').append(`
            <div class="position-relative" id="img-${id}" data-file="${img}">
                
                <img src="../uploads/returntvehicleImages/${img}" 
                     class="rounded border vehicle-preview-img"
                     data-id="${id}"
                      data-file="${img}"
                     style="width:80px;height:80px;object-fit:cover;cursor:pointer;">

                
            </div>
        `);

    });

      listExtendedListviewcontract(data.contract.ids);
} 
  var viewcontractextensiontable;
function listExtendedListviewcontract(agreement_ids) 
{

    if ($.fn.DataTable.isDataTable('#contractviewcontractTable')) {
       $('#contractviewcontractTable').DataTable().destroy();
        $('#contractviewcontractTable tbody').empty();
    }
    
    
   viewcontractextensiontable = $('#contractviewcontractTable').DataTable({
    processing: true,
    serverSide: false,
    ajax: {
        url: '/ContractListController',
        type: 'POST',
        contentType: 'application/json',
        data: function () {

            return JSON.stringify({
                action: 'ListContractExtensionsReturn',
                  agreementid: agreement_ids
            });
        },
        dataSrc: 'data'
    },
     dom: 't',
    columns: [

       {
            data: null,
            orderable: false,
            searchable: false,
           
            render: function (data, type, row, meta) {
        
                return `
                    <div class="d-flex align-items-center gap-2">
        
                        <span>
                            ${meta.row + 1}
                        </span>
        
                        
                    </div>
                `;
            }
        },
 
       
        {
            data: 'extension_date_format'
        },
        {
            data: null,
            render: function (data, type, row) {
                return `
                        <div>
                            <strong><small>${row.from_date_format} - ${row.to_date_format}</small>
                         </strong>
                        </div>
                        `;
               
            }
        },
       
        {
            data: null,
            render: function (data, type, row) {
                return `
                        <div>
                            <strong>${row.service_name}</strong><br>
                            <small>${row.rate_type}</small><small>, Duration: ${row.duration}</small><br>
                         <small>Min Price: ${row.min_price}</small> , Qtn Ref: ${row.qtn_ref_no}</small>
                        </div>
                        `;
                
            }
        },
        {
            data: null,
            render: function (data, type, row) {
                return `
                        <div>
                            <strong>Total: ${row.total_amt}</strong><br>
                            <small>Unit Price: ${row.unit_price}</small><small>, VAT: ${row.duration}</small><br>
                            <small>${row.otp_details}</small>
                            
                        </div>
                        `;
                
            }
        },
       {
            data: 'booking_notes'
        }
    ]
});
    
    
}

   $('#contractviewcontractTable').on('draw.dt', function () {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));

    tooltipTriggerList.forEach(function (el) {
        new bootstrap.Tooltip(el);
    });
});
 $(document).on('click', '#viewcontractcontractcustdriverdocpreview li', function() {

    currentPreviewLi = $(this);

    let fileUrl = $(this).data('img');

    if (!fileUrl) return;

    let ext = fileUrl.split('.').pop().toLowerCase();

    let html = '';

    // IMAGE FILES
    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {

        html = `<img src="${fileUrl}" class="img-fluid rounded" style="max-height:70vh;">`;
    }

    // PDF FILE
    else if (ext === 'pdf') {

        html = `<iframe src="${fileUrl}" width="100%" height="600px" style="border:none;"></iframe>`;
    }

    // DOC / EXCEL / PPT
    else if (['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'].includes(ext)) {

        html = `
        <iframe
            src="https://docs.google.com/gview?url=${encodeURIComponent(fileUrl)}&embedded=true"
            width="100%"
            height="600px"
            style="border:none;">
        </iframe>`;
    }

    // FALLBACK
    else {

        html = `
        <div class="alert alert-warning">
            Preview not available.
            <br>
            <a href="${fileUrl}" target="_blank" class="btn btn-primary mt-2">
                Download File
            </a>
        </div>`;
    }

    $('#filePreviewBody').html(html);

    $('#filePreviewModal').modal('show');
});         
});

</script>

   
  </body>
  
</html>
