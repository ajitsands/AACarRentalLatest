<?php
$allowedCompanies = [];
if (!empty($_SESSION['company_json'])) {
    $companyData = json_decode($_SESSION['company_json'], true);
    if (is_array($companyData)) {
        $allowedCompanies = $companyData;
    }
}
if (empty($allowedCompanies) && !empty($_SESSION['company_id'])) {
    $allowedCompanies = [
        ['ids' => $_SESSION['company_id'], 'company_name' => $_SESSION['company_name'] ?? 'Default Company']
    ];
}
$isSingleCompany = count($allowedCompanies) <= 1;
?>
<div class="offcanvas offcanvas-end offcanvas-half" tabindex="-1" id="quotationCanvas">
    <div class="offcanvas-header py-3" style="background: var(--brand-nav-gradient, linear-gradient(135deg, #1f1b1b, #381860, #9b1838)); color: #ffffff;">
        <h5 id="canvasTitle" class="offcanvas-title text-white d-flex align-items-center mb-0">
            <i class="ri-file-list-3-line me-2"></i><span>Quotations</span>
        </h5>
        <input type="hidden" id="txt_qtn_draft">
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body pt-3">
        <div class="rounded p-3 mb-3" style="background: var(--brand-tint, #fcf1f4); border: 1px solid var(--brand-border-subtle, #e8b8c8);">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-sm-6 col-md-2">
                    <label for="company_id_filter" class="form-label small fw-semibold mb-1">Company</label>
                    <select id="company_id_filter" class="form-select form-select-sm bg-white" <?= $isSingleCompany ? 'readonly' : '' ?>>
                        <?php if (!$isSingleCompany): ?>
                            <option value="All">All Companies</option>
                        <?php endif; ?>
                        <?php foreach ($allowedCompanies as $comp): ?>
                            <option value="<?= htmlspecialchars($comp['ids']) ?>"><?= htmlspecialchars($comp['company_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-sm-3 col-md-2">
                    <label for="from_date_filter" class="form-label small fw-semibold mb-1">From Date</label>
                    <input type="date" id="from_date_filter" class="form-control form-control-sm bg-white">
                </div>

                <div class="col-6 col-sm-3 col-md-2">
                    <label for="to_date_filter" class="form-label small fw-semibold mb-1">To Date</label>
                    <input type="date" id="to_date_filter" class="form-control form-control-sm bg-white">
                </div>

                <div class="col-12 col-md-4">
                    <label for="selectCustomerFromSelect2_filter" class="form-label small fw-semibold mb-1">Customer</label>
                    <select id="selectCustomerFromSelect2_filter"
                            name="customer_name_filter"
                            class="select2 form-select form-select-sm"
                            data-allow-clear="true"
                            style="width:100%;">
                    </select>
                    <input type="hidden" id="customer_code_filter" name="customer_code_filter">
                </div>

                <div class="col-12 col-md-2 d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-primary flex-grow-1" id="btn_filter">
                        <i class="ri-search-line me-1"></i> Search
                    </button>
                </div>
            </div>
        </div>
       
        <div class="table-responsive">
            <table class="table table-bordered table-sm table-hover align-middle w-100" id="quotationList">
                <thead>
                    <tr>
                        <th>Quotation No</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">VAT</th>
                        <th class="text-end">Total</th>
                        <th>Approval Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
