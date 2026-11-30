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

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}
include ROOT_PATH . '/view/envinclude.php';

$dbFf = new ClassDatabaseConnection();
$pdoFf = $dbFf->pdo;
$userCompanyJsonFf = isset($_SESSION['company_json']) ? json_decode($_SESSION['company_json'], true) : [];
$userCompanyIdsFf = [];
if (is_array($userCompanyJsonFf)) {
    foreach ($userCompanyJsonFf as $c) {
        if (isset($c['ids'])) {
            $userCompanyIdsFf[] = $c['ids'];
        }
    }
}
$companies = [];
try {
    if (!empty($userCompanyIdsFf)) {
        $placeholdersFf = implode(',', array_fill(0, count($userCompanyIdsFf), '?'));
        $stmtFf = $pdoFf->prepare("SELECT ids, company_name, company_code, badge_bg_color, badge_text_color FROM tbl_company WHERE ids IN ($placeholdersFf) AND status = 'Active' ORDER BY company_name");
        $stmtFf->execute($userCompanyIdsFf);
    } else {
        $stmtFf = $pdoFf->query("SELECT ids, company_name, company_code, badge_bg_color, badge_text_color FROM tbl_company WHERE status = 'Active' ORDER BY company_name");
    }
    $companies = $stmtFf->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
$isSingleCompany = count($companies) <= 1;
?>
<!DOCTYPE html>
<html lang="en" class="layout-navbar-fixed layout-menu-fixed layout-wide" dir="ltr" data-skin="default" data-bs-theme="light" data-assets-path="<?= $_ENV['BASE_URL'] ?>assets/" data-template="horizontal-menu-template-no-customizer">
<head>
    <?php include ROOT_PATH . '/view/templates/head.php'; ?>
    <title>Fund Flow Report | AA CarRental</title>
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/apex-charts/apex-charts.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />
    <style>
        .ff-kpi-card { transition: transform 0.18s ease, box-shadow 0.18s ease; border: 1px solid var(--brand-border-subtle, #e2e8f0); }
        .ff-kpi-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08); }
        .month-detail-card { display: none; }
    </style>
</head>
<body>
    <div class="layout-wrapper layout-navbar-full layout-horizontal layout-without-menu">
        <div class="layout-container">
            <?php include ROOT_PATH . '/view/templates/nav.php'; ?>
            <div class="layout-page">
                <div class="content-wrapper">
                    <?php include ROOT_PATH . '/view/templates/menu.php'; ?>
                    <div class="container-fluid flex-grow-1 container-p-y" style="padding-top: 90px !important;">

                        <!-- Filter & Header Card -->
                        <div class="card mb-4">
                            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <h5 class="card-title mb-0">
                                        <i class="ri-funds-line me-1"></i> Fund Flow Overview
                                    </h5>
                                    <span id="ffCompanyBadgeSlot"></span>
                                    <button type="button"
                                            class="btn btn-xs btn-outline-primary rounded-pill px-2"
                                            id="btnFundFlowRules"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalFundFlowRules"
                                            title="Fund Flow Calculation Rules & Logic">
                                        <i class="ri-information-line me-1"></i> Rules
                                    </button>
                                </div>
                                <div class="d-flex flex-wrap align-items-end gap-2">
                                    <div>
                                        <label for="companyFilter" class="form-label small fw-semibold mb-1">Company</label>
                                        <select id="companyFilter" class="form-select form-select-sm" <?= $isSingleCompany ? 'readonly' : '' ?>>
                                            <?php if (!$isSingleCompany): ?>
                                                <option value="All" selected>All Companies</option>
                                            <?php endif; ?>
                                            <?php foreach ($companies as $c): ?>
                                                <option value="<?php echo htmlspecialchars($c['ids']); ?>"
                                                        data-name="<?php echo htmlspecialchars($c['company_name']); ?>"
                                                        data-badge-bg="<?php echo htmlspecialchars($c['badge_bg_color'] ?? ''); ?>"
                                                        data-badge-text="<?php echo htmlspecialchars($c['badge_text_color'] ?? ''); ?>">
                                                    <?php echo htmlspecialchars($c['company_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="startDate" class="form-label small fw-semibold mb-1">From Date</label>
                                        <input type="date" id="startDate" class="form-control form-control-sm" value="<?= date('Y-01-01') ?>">
                                    </div>
                                    <div>
                                        <label for="endDate" class="form-label small fw-semibold mb-1">To Date</label>
                                        <input type="date" id="endDate" class="form-control form-control-sm" value="<?= date('Y-12-31') ?>">
                                    </div>
                                    <button type="button" class="btn btn-sm btn-primary" id="btnFilter">
                                        <i class="ri-filter-3-line me-1"></i> Apply
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Row 1: Primary Financial Glance -->
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-sm-6 col-xl-3">
                                <div class="card ff-kpi-card h-100 border-start border-info border-3 shadow-sm">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="text-muted small fw-bold text-uppercase">Total Billed / Receivables</span>
                                            <span class="avatar avatar-xs bg-label-info rounded"><i class="ri-file-list-3-line"></i></span>
                                        </div>
                                        <h4 class="mb-1 text-info fw-bold" id="lblTotalBilled">0.000</h4>
                                        <div class="small text-muted">Unpaid Balance: <strong class="text-dark" id="lblNetReceivables">0.000</strong></div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-sm-6 col-xl-3">
                                <div class="card ff-kpi-card h-100 border-start border-success border-3 shadow-sm">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="text-muted small fw-bold text-uppercase">Realized Inflow</span>
                                            <span class="avatar avatar-xs bg-label-success rounded"><i class="ri-arrow-down-circle-line"></i></span>
                                        </div>
                                        <h4 class="mb-1 text-success fw-bold" id="lblTotalReceived">0.000</h4>
                                        <div class="small text-muted">Cash + Bank + Card + Collected Cheques</div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-sm-6 col-xl-3">
                                <div class="card ff-kpi-card h-100 border-start border-warning border-3 shadow-sm" id="cardOverdue" onclick="showOverdueDetails()" style="cursor: pointer;">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="text-muted small fw-bold text-uppercase">Pending &amp; Overdue Cheques</span>
                                            <span class="avatar avatar-xs bg-label-warning rounded"><i class="ri-bank-card-line"></i></span>
                                        </div>
                                        <h4 class="mb-1 text-warning fw-bold" id="lblPendingCheques">0.000</h4>
                                        <div class="small text-muted">
                                            Backdate Overdue: <strong class="text-danger" id="lblOverdue">0.000</strong>
                                            &middot; Bounced: <strong class="text-secondary" id="lblBouncedCheques">0.000</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-sm-6 col-xl-3">
                                <div class="card ff-kpi-card h-100 border-start border-3 shadow-sm" style="border-left-color: var(--brand-primary, #9b1838) !important;">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="text-muted small fw-bold text-uppercase">Net Cash Flow</span>
                                            <span class="avatar avatar-xs bg-label-primary rounded"><i class="ri-scales-3-line"></i></span>
                                        </div>
                                        <h4 class="mb-1 fw-bold" style="color: var(--brand-primary, #9b1838);" id="lblNetCashFlow">0.000</h4>
                                        <div class="small text-muted">
                                            Outflow: <strong class="text-danger" id="lblTotalOutflow">0.000</strong>
                                            &middot; Expected In: <strong class="text-primary" id="lblTotalExpected">0.000</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Row 2: Payment Mode & Outflow Breakdown -->
                        <div class="row g-2 mb-4">
                            <div class="col-6 col-md-4 col-xl-2">
                                <div class="card h-100 border shadow-none" style="background: var(--brand-tint, #fcf1f4);">
                                    <div class="card-body p-2 text-center">
                                        <div class="text-muted small fw-semibold">Cash Received</div>
                                        <h5 class="mb-0 text-dark fw-bold" id="lblCashReceived">0.000</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <div class="card h-100 border shadow-none" style="background: var(--brand-tint, #fcf1f4);">
                                    <div class="card-body p-2 text-center">
                                        <div class="text-muted small fw-semibold">Bank Transfer</div>
                                        <h5 class="mb-0 text-primary fw-bold" id="lblBankReceived">0.000</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <div class="card h-100 border shadow-none" style="background: var(--brand-tint, #fcf1f4);">
                                    <div class="card-body p-2 text-center">
                                        <div class="text-muted small fw-semibold">Card / Benefit</div>
                                        <h5 class="mb-0 text-info fw-bold" id="lblCardReceived">0.000</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <div class="card h-100 border shadow-none" style="background: var(--brand-tint, #fcf1f4);">
                                    <div class="card-body p-2 text-center">
                                        <div class="text-muted small fw-semibold">Cheques Collected</div>
                                        <h5 class="mb-0 text-success fw-bold" id="lblByCheque">0.000</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <div class="card h-100 border shadow-none" style="background: #fff5f5;">
                                    <div class="card-body p-2 text-center">
                                        <div class="text-muted small fw-semibold">Expense Vouchers</div>
                                        <h5 class="mb-0 text-danger fw-bold" id="lblExpenseOutflow">0.000</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <div class="card h-100 border shadow-none" style="background: #fff5f5;">
                                    <div class="card-body p-2 text-center">
                                        <div class="text-muted small fw-semibold">Approved Refunds</div>
                                        <h5 class="mb-0 text-danger fw-bold" id="lblRefundOutflow">0.000</h5>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Charts Section -->
                        <div class="row g-3 mb-4">
                            <!-- Graph 1: Monthly Fund Flow Timeline -->
                            <div class="col-12">
                                <div class="card shadow-sm">
                                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <h5 class="card-title mb-0">
                                            <i class="ri-bar-chart-grouped-line me-1"></i> Monthly Fund Flow Timeline
                                        </h5>
                                        <small class="text-muted">Click any month bar to view customer-level breakdown</small>
                                    </div>
                                    <div class="card-body">
                                        <div id="fundFlowChart" style="min-height: 340px;"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Graph 2: Realized Inflow by Payment Mode (Donut) -->
                            <div class="col-12 col-lg-5">
                                <div class="card shadow-sm h-100">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">
                                            <i class="ri-pie-chart-2-line me-1"></i> Realized Inflow by Payment Mode
                                        </h5>
                                    </div>
                                    <div class="card-body d-flex align-items-center justify-content-center">
                                        <div id="paymentModeChart" class="w-100" style="min-height: 300px;"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Graph 3: Overall Financial Position (Comparison Bar) -->
                            <div class="col-12 col-lg-7">
                                <div class="card shadow-sm h-100">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">
                                            <i class="ri-exchange-funds-line me-1"></i> Overall Financial Position (BHD)
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div id="inflowOutflowChart" style="min-height: 300px;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Monthly Customer Breakdown Section -->
                        <div class="row month-detail-card" id="detailSection">
                            <div class="col-12">
                                <div class="card shadow-sm">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="card-title mb-0">Customer Breakdown for <span id="lblSelectedMonth" style="color: var(--brand-primary, #9b1838);"></span></h5>
                                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="$('#detailSection').slideUp();">Close</button>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table id="tblDetails" class="table table-bordered table-sm table-hover align-middle mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Customer Name</th>
                                                        <th>Mobile</th>
                                                        <th class="text-end">Invoice Bal.</th>
                                                        <th class="text-end">Pending Cheques</th>
                                                        <th class="text-end">Total Due</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php include ROOT_PATH . '/view/templates/footer.php'; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Overdue Details Modal -->
    <div class="modal fade" id="modalOverdueDetails" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header py-3" style="background: var(--brand-nav-gradient, linear-gradient(135deg, #1f1b1b, #381860, #9b1838)); color: #ffffff;">
                    <h5 class="modal-title text-white mb-0">Overdue Pending Cheques (Before From Date)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="max-height: 500px; overflow-y: auto;">
                    <div id="overdueChequeList" class="d-flex flex-column gap-3"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fund Flow Rules & Logic Modal -->
    <div class="modal fade" id="modalFundFlowRules" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header py-3" style="background: var(--brand-nav-gradient, linear-gradient(135deg, #1f1b1b, #381860, #9b1838)); color: #ffffff;">
                    <h5 class="modal-title text-white mb-0">
                        <i class="ri-book-open-line me-2"></i>Fund Flow Rules &amp; Calculation Logic
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="p-3 rounded mb-3" style="background: var(--brand-tint, #fcf1f4); border: 1px solid var(--brand-border-subtle, #e8b8c8);">
                        <h6 class="fw-bold mb-2" style="color: var(--brand-primary, #9b1838);">
                            <i class="ri-calendar-check-line me-1"></i> 1. Date &amp; Company Attribution
                        </h6>
                        <ul class="mb-0 small ps-3">
                            <li><strong>Effective Date:</strong> Cheques use <code>Cheque Date</code> (falling back to <code>Entry Date</code>); all other entries use <code>Entry Date</code>.</li>
                            <li><strong>Company Scope:</strong> Filtered by the selected Company (defaulting to your permitted companies in <code>$_SESSION['company_json']</code>), using the entry's company or its linked contract's company.</li>
                        </ul>
                    </div>

                    <div class="p-3 rounded mb-3 border bg-light-subtle">
                        <h6 class="fw-bold mb-2 text-success">
                            <i class="ri-arrow-down-circle-line me-1"></i> 2. Inflows &amp; Receivables
                        </h6>
                        <ul class="mb-0 small ps-3">
                            <li><strong>Total Billed:</strong> Sum of all <code>Debit</code> entries in the selected date range.</li>
                            <li><strong>Realized Inflow:</strong> <code>Cash</code> + <code>Bank Transfer</code> + <code>Card / Benefit</code> + <code>Collected Cheques</code> + <code>Other</code>.</li>
                            <li><strong>Unpaid Balance (Net Receivables):</strong> <code>Total Billed &minus; Realized Inflow</code>.</li>
                            <li><strong>Expected In:</strong> <code>Unpaid Balance + Pending Cheques</code>.</li>
                        </ul>
                    </div>

                    <div class="p-3 rounded mb-3 border bg-light-subtle">
                        <h6 class="fw-bold mb-2 text-warning">
                            <i class="ri-bank-card-line me-1"></i> 3. Cheque Status Rules
                        </h6>
                        <ul class="mb-0 small ps-3">
                            <li><strong>Pending Cheques:</strong> Cheques with status <code>Pending</code> (or unset) dated within the selected range.</li>
                            <li><strong>Backdate Overdue:</strong> Pending cheques dated <em>before</em> the selected <code>From Date</code>. Click the card to Collect, Bounce, or Revoke them.</li>
                            <li><strong>Collected vs Bounced:</strong> Only <code>Collected</code> cheques count toward Realized Inflow; <code>Bounced</code> cheques are excluded and shown separately.</li>
                        </ul>
                    </div>

                    <div class="p-3 rounded border bg-light-subtle">
                        <h6 class="fw-bold mb-2 text-danger">
                            <i class="ri-scales-3-line me-1"></i> 4. Outflows &amp; Net Cash Flow
                        </h6>
                        <ul class="mb-0 small ps-3">
                            <li><strong>Total Outflow:</strong> Finalized <code>Expense Vouchers</code> (non-draft) + <code>Approved Refunds</code> in the selected range.</li>
                            <li><strong>Net Cash Flow:</strong> <code>Realized Inflow &minus; Total Outflow</code>.</li>
                            <li><strong>Monthly Drill-Down:</strong> Click any bar in the <em>Monthly Fund Flow Timeline</em> to inspect customer-level unpaid balances and pending cheques for that month.</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <?php include ROOT_PATH . '/view/templates/scripts.php'; ?>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/apex-charts/apexcharts.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/moment/moment.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/sweetalert2/sweetalert2.js"></script>

    <script>
    let timelineChart = null;
    let modeChart = null;
    let positionChart = null;

    function syncFundFlowCompanyBadge() {
        const $sel = $('#companyFilter');
        const $opt = $sel.find('option:selected');
        const val = String($sel.val() || '');
        if (val && val !== 'All') {
            const name = $.trim($opt.data('name') || $opt.text() || '');
            const bg = $opt.data('badge-bg') || (val === '2' ? '#ede9fe' : '#fee2e2');
            const txt = $opt.data('badge-text') || (val === '2' ? '#5b21b6' : '#991b1b');
            $('#ffCompanyBadgeSlot').html(`<span class="badge" style="background-color:${bg};color:${txt};">${$('<div>').text(name).html()}</span>`);
        } else {
            $('#ffCompanyBadgeSlot').html('<span class="badge bg-label-primary">All Companies</span>');
        }
    }

    function loadReport() {
        const start = $('#startDate').val();
        const end = $('#endDate').val();
        const companyId = $('#companyFilter').val() || 'All';
        syncFundFlowCompanyBadge();

        $.get('/FundFlowController', { action: 'GetMonthlySummary', start_date: start, end_date: end, company_id: companyId }, function(res) {
            if (!res || !res.status) return;
            const rows = res.data || [];

            let totalDebit = 0, totalCash = 0, totalBank = 0, totalCard = 0, totalOther = 0;
            let totalCollectedCheques = 0, totalPendingCheques = 0, totalBouncedCheques = 0;
            let totalExpense = 0, totalRefund = 0;

            rows.forEach(m => {
                totalDebit            += parseFloat(m.total_debit || 0);
                totalCash             += parseFloat(m.cash_credit || 0);
                totalBank             += parseFloat(m.bank_transfer_credit || 0);
                totalCard             += parseFloat(m.card_credit || 0);
                totalOther            += parseFloat(m.other_payment_credit || 0);
                totalCollectedCheques += parseFloat(m.collected_cheques || 0);
                totalPendingCheques   += parseFloat(m.pending_cheques || 0);
                totalBouncedCheques   += parseFloat(m.bounced_cheques || 0);
                totalExpense          += parseFloat(m.expense_outflow || 0);
                totalRefund           += parseFloat(m.refund_outflow || 0);
            });

            const totalReceived = totalCash + totalBank + totalCard + totalOther + totalCollectedCheques;
            const netReceivables = totalDebit - totalReceived;
            const totalOutflow = totalExpense + totalRefund;
            const netCashFlow = totalReceived - totalOutflow;
            const overdueAmt = parseFloat(res.overdue || 0);

            $('#lblTotalBilled').text(totalDebit.toFixed(3));
            $('#lblNetReceivables').text(netReceivables.toFixed(3));
            $('#lblTotalReceived').text(totalReceived.toFixed(3));
            $('#lblPendingCheques').text(totalPendingCheques.toFixed(3));
            $('#lblOverdue').text(overdueAmt.toFixed(3));
            $('#lblBouncedCheques').text(totalBouncedCheques.toFixed(3));
            $('#lblTotalOutflow').text(totalOutflow.toFixed(3));
            $('#lblNetCashFlow').text(netCashFlow.toFixed(3));
            $('#lblTotalExpected').text((netReceivables + totalPendingCheques).toFixed(3));

            $('#lblCashReceived').text(totalCash.toFixed(3));
            $('#lblBankReceived').text(totalBank.toFixed(3));
            $('#lblCardReceived').text(totalCard.toFixed(3));
            $('#lblByCheque').text(totalCollectedCheques.toFixed(3));
            $('#lblExpenseOutflow').text(totalExpense.toFixed(3));
            $('#lblRefundOutflow').text(totalRefund.toFixed(3));

            $('#cardOverdue').css('cursor', overdueAmt !== 0 ? 'pointer' : 'default');

            renderTimelineChart(rows);
            renderPaymentModeChart(totalCash, totalBank, totalCard, totalCollectedCheques, totalOther);
            renderPositionChart(totalDebit, totalReceived, totalPendingCheques, totalOutflow, netCashFlow);
        }, 'json');
    }

    function renderTimelineChart(data) {
        const categories = data.map(m => m.month_name);
        const realizedSeries = data.map(m => +(parseFloat(m.cash_credit || 0) + parseFloat(m.bank_transfer_credit || 0) + parseFloat(m.card_credit || 0) + parseFloat(m.other_payment_credit || 0) + parseFloat(m.collected_cheques || 0)).toFixed(3));
        const pendingSeries  = data.map(m => +parseFloat(m.pending_cheques || 0).toFixed(3));
        const unpaidSeries   = data.map((m, i) => +Math.max(0, parseFloat(m.total_debit || 0) - realizedSeries[i]).toFixed(3));
        const outflowSeries  = data.map(m => +(parseFloat(m.expense_outflow || 0) + parseFloat(m.refund_outflow || 0)).toFixed(3));

        const options = {
            series: [
                { name: 'Realized Inflow', data: realizedSeries },
                { name: 'Pending Cheques', data: pendingSeries },
                { name: 'Unpaid Receivables', data: unpaidSeries },
                { name: 'Outflow (Exp + Refund)', data: outflowSeries }
            ],
            chart: {
                type: 'bar',
                height: 340,
                toolbar: { show: false },
                events: {
                    dataPointSelection: function(event, chartContext, config) {
                        const month = data[config.dataPointIndex];
                        if (month) loadDetails(month.month_key, month.month_name);
                    }
                }
            },
            colors: ['#28c76f', '#ffab00', '#00cfe8', '#ea5455'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: '52%' } },
            dataLabels: { enabled: false },
            xaxis: { categories: categories },
            yaxis: { title: { text: 'Amount (BHD)' } },
            tooltip: { y: { formatter: val => Number(val || 0).toFixed(3) + ' BHD' } },
            legend: { position: 'top', horizontalAlign: 'left' }
        };

        if (timelineChart) timelineChart.destroy();
        timelineChart = new ApexCharts(document.querySelector("#fundFlowChart"), options);
        timelineChart.render();
    }

    function renderPaymentModeChart(cash, bank, card, cheque, other) {
        const values = [cash, bank, card, cheque, other].map(v => +Number(v || 0).toFixed(3));
        const options = {
            series: values,
            labels: ['Cash', 'Bank Transfer', 'Card / Benefit', 'Collected Cheques', 'Other'],
            chart: { type: 'donut', height: 300 },
            colors: ['#28c76f', '#696cff', '#00cfe8', '#ffab00', '#8592a3'],
            legend: { position: 'bottom' },
            tooltip: { y: { formatter: val => Number(val || 0).toFixed(3) + ' BHD' } },
            plotOptions: {
                pie: {
                    donut: {
                        size: '64%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Realized',
                                formatter: w => w.globals.seriesTotals.reduce((a, b) => a + b, 0).toFixed(3)
                            }
                        }
                    }
                }
            }
        };
        if (modeChart) modeChart.destroy();
        modeChart = new ApexCharts(document.querySelector("#paymentModeChart"), options);
        modeChart.render();
    }

    function renderPositionChart(billed, realized, pendingChq, outflow, netCash) {
        const options = {
            series: [{
                name: 'Amount (BHD)',
                data: [+billed.toFixed(3), +realized.toFixed(3), +pendingChq.toFixed(3), +outflow.toFixed(3), +netCash.toFixed(3)]
            }],
            chart: { type: 'bar', height: 300, toolbar: { show: false } },
            colors: ['#00cfe8', '#28c76f', '#ffab00', '#ea5455', '#9b1838'],
            plotOptions: { bar: { distributed: true, borderRadius: 6, columnWidth: '45%' } },
            dataLabels: { enabled: true, formatter: val => Number(val || 0).toFixed(3) },
            xaxis: { categories: ['Total Billed', 'Realized Inflow', 'Pending Cheques', 'Total Outflow', 'Net Cash Flow'] },
            yaxis: { title: { text: 'Amount (BHD)' } },
            legend: { show: false },
            tooltip: { y: { formatter: val => Number(val || 0).toFixed(3) + ' BHD' } }
        };
        if (positionChart) positionChart.destroy();
        positionChart = new ApexCharts(document.querySelector("#inflowOutflowChart"), options);
        positionChart.render();
    }

    function loadDetails(monthKey, monthName) {
        const companyId = $('#companyFilter').val() || 'All';
        $('#lblSelectedMonth').text(monthName);
        $('#detailSection').fadeIn();

        $.get('/FundFlowController', { action: 'GetMonthlyDetails', month: monthKey, company_id: companyId }, function(res) {
            const tbody = $('#tblDetails tbody').empty();
            if (res.status && res.data && res.data.length > 0) {
                res.data.forEach(item => {
                    const bal = parseFloat(item.balance || 0);
                    const pChq = parseFloat(item.pending_cheque_amount || 0);
                    tbody.append(`<tr>
                        <td class="fw-semibold">${$('<div>').text(item.customer_name || '-').html()}</td>
                        <td>${$('<div>').text(item.customer_mobile || '-').html()}</td>
                        <td class="text-end">${bal.toFixed(3)}</td>
                        <td class="text-end text-warning fw-semibold">${pChq.toFixed(3)}</td>
                        <td class="text-end fw-bold">${(bal + pChq).toFixed(3)}</td>
                    </tr>`);
                });
                $('html, body').animate({ scrollTop: $('#detailSection').offset().top - 70 }, 400);
            } else {
                tbody.append('<tr><td colspan="5" class="text-center text-muted py-3">No customer dues found for this month.</td></tr>');
            }
        }, 'json');
    }

    $(document).ready(function() {
        $('#btnFilter').on('click', loadReport);
        $('#companyFilter').on('change', loadReport);
        loadReport();
    });

    function showOverdueDetails() {
        const overdueVal = parseFloat($('#lblOverdue').text().replace(/,/g, '').trim());
        if (isNaN(overdueVal) || overdueVal === 0) return;

        const start = $('#startDate').val();
        const companyId = $('#companyFilter').val() || 'All';

        $.ajax({
            url: '/FundFlowController',
            type: 'GET',
            data: { action: 'GetOverdueDetails', start_date: start, company_id: companyId },
            success: function(res) {
                const data = (typeof res === 'string') ? JSON.parse(res) : res;
                if (data.status && data.data && data.data.length > 0) {
                    const list = $('#overdueChequeList').empty();
                    data.data.forEach(c => {
                        const statusBadge = c.cheque_status === 'Pending'
                            ? '<span class="badge bg-label-warning">Pending</span>'
                            : `<span class="badge bg-label-${c.cheque_status === 'Collected' ? 'success' : 'danger'}">${c.cheque_status}</span>`;
                        const actionBtns = c.cheque_status === 'Pending'
                            ? `<button type="button" class="btn btn-sm btn-outline-success btn-status-modal" data-id="${c.ids}" data-status="Collected"><i class="ri-check-line me-1"></i> Collect</button>
                               <button type="button" class="btn btn-sm btn-outline-danger btn-status-modal" data-id="${c.ids}" data-status="Bounced"><i class="ri-close-line me-1"></i> Bounce</button>`
                            : `<button type="button" class="btn btn-sm btn-outline-secondary btn-status-modal" data-id="${c.ids}" data-status="Pending"><i class="ri-refresh-line me-1"></i> Revoke</button>`;

                        let compBadge = '';
                        if (c.company_name) {
                            const bg = c.badge_bg_color || '#fee2e2';
                            const txt = c.badge_text_color || '#991b1b';
                            compBadge = `<span class="badge ms-1" style="background-color:${bg};color:${txt};">${$('<div>').text(c.company_name).html()}</span>`;
                        }

                        list.append(`
                            <div class="d-flex justify-content-between align-items-center p-3 border rounded bg-light">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center mb-1">
                                        <h6 class="mb-0 me-2">${$('<div>').text(c.customer_name || '-').html()}</h6>
                                        ${statusBadge}${compBadge}
                                    </div>
                                    <div style="font-size:11px" class="text-muted mb-2">
                                        <i class="ri-bank-line me-1"></i>From: ${c.from_bank || 'N/A'}
                                        <span class="mx-2">|</span>
                                        <i class="ri-bank-fill me-1"></i>To: ${c.to_bank || 'N/A'}
                                    </div>
                                    <div class="small mb-2">
                                        <span class="badge bg-label-info">Ref: ${c.ref_no || '-'}</span>
                                        <span class="badge bg-label-secondary ms-1">Due: ${moment(c.cheque_date).format('DD MMM YYYY')}</span>
                                    </div>
                                    <div class="d-flex gap-2">${actionBtns}</div>
                                </div>
                                <div class="text-end ms-3">
                                    <h5 class="mb-0 text-primary">${parseFloat(c.amount || 0).toFixed(3)}</h5>
                                    <small class="text-uppercase fw-bold text-muted" style="font-size:10px">Cheque Amount</small>
                                </div>
                            </div>
                        `);
                    });
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalOverdueDetails')).show();
                } else {
                    Swal.fire('Info', 'No pending cheques found for the overdue period.', 'info');
                }
            }
        });
    }

    $(document).on('click', '.btn-status-modal', function() {
        const id = $(this).data('id');
        const status = $(this).data('status');
        Swal.fire({
            title: 'Are you sure?',
            text: `Mark this overdue cheque as ${status}?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, proceed!'
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.post('/CustomerLedgerController', { action: 'UpdateChequeStatus', ids: id, status: status }, function(res) {
                if (res && res.status) {
                    Swal.fire('Success', 'Cheque status updated successfully', 'success');
                    loadReport();
                    showOverdueDetails();
                } else {
                    Swal.fire('Error', (res && res.message) || 'Failed to update status', 'error');
                }
            }, 'json');
        });
    });
    </script>
</body>
</html>
