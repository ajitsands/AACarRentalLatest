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
    $singleCompanyId = count($allowedCompanies) === 1 ? $allowedCompanies[0]['ids'] : '';
    $isSingleCompany = count($allowedCompanies) === 1;

    $userPermissions = isset($_SESSION['permissions']) ? (is_array($_SESSION['permissions']) ? $_SESSION['permissions'] : explode(',', $_SESSION['permissions'])) : [];
    $loggedInRoleIds = array_map('intval', explode(',', $_SESSION['user_role_id'] ?? ''));
    $isSuperAdmin = (!empty($_SESSION['is_super_admin'])) || in_array($_SESSION['user_role_name'] ?? '', ['Super Admin', 'Admin']) || in_array(3, $loggedInRoleIds) || in_array(1, $loggedInRoleIds);
    $canManageQuotation = $isSuperAdmin || in_array('*', $userPermissions) || in_array('quotation_manage', $userPermissions);
?>

<form id="quotationForm">
    <input type="hidden" id="quotation_id" name="quotation_id">
    <input type="hidden" id="quotation_number" name="quotation_number">
    <input type="hidden" id="original_draft" name="original_draft">
    <input type="hidden" id="save_type_hidden" name="save_type_hidden">

    <!-- Card 1: Company, Customer & Introduction -->
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <h5 class="card-title mb-0">
                    <i class="ri-file-paper-2-line me-1"></i> Quotation Information
                </h5>
                <span id="qtCompanyBadgeSlot"></span>
                <span id="quotationNumber" class="badge bg-label-primary"></span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" id="openQuotations">
                    <i class="ri-file-list-3-line me-1"></i> Quotation List
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="openDraftQuotations">
                    <i class="ri-draft-line me-1"></i> Drafts List
                </button>
                <button type="button" class="btn btn-sm btn-outline-dark" id="btnOpenQuotationSettings" title="Quotation Print & Seal/Signature Settings">
                    <i class="ri-settings-3-line me-1"></i> Quotation Settings
                </button>
            </div>
        </div>
        <div class="card-body">
            <!-- Top Row: Company, Customer, Date, Prefix -->
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="form-floating form-floating-outline">
                        <select class="form-select select2" id="selCompany" name="company_id" data-placeholder="Select company" <?= $isSingleCompany ? 'readonly' : '' ?> required>
                            <?php if (!$isSingleCompany): ?>
                                <option value="">Choose Company...</option>
                            <?php endif; ?>
                            <?php foreach ($allowedCompanies as $comp): ?>
                                <option value="<?= htmlspecialchars($comp['ids']) ?>"><?= htmlspecialchars($comp['company_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="selCompany">Company <span class="text-danger">*</span></label>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-5">
                    <div class="d-flex align-items-stretch gap-2">
                        <div class="form-floating form-floating-outline flex-grow-1">
                            <select id="selectCustomerFromSelect2"
                                    name="customer_name"
                                    class="select2 form-select"
                                    data-allow-clear="true"
                                    style="width:100%">
                            </select>
                            <label for="selectCustomerFromSelect2">Select Customer <span class="text-danger">*</span></label>
                        </div>
                        <button type="button"
                                id="addCustomerBtn"
                                data-permission="customers_manage"
                                class="btn btn-primary d-flex align-items-center justify-content-center"
                                title="Add New Customer">
                            <i class="ri-user-add-line fs-5"></i>
                        </button>
                    </div>
                    <input type="hidden" id="customer_code" name="customer_code">
                </div>
                <div class="col-6 col-md-6 col-xl-2">
                    <div class="form-floating form-floating-outline">
                        <input class="form-control" id="quotation_date" name="quotation_date" type="date" placeholder="dd-mm-yyyy" required>
                        <label for="quotation_date">Date <span class="text-danger">*</span></label>
                    </div>
                </div>
                <div class="col-6 col-md-6 col-xl-2">
                    <div class="form-floating form-floating-outline">
                        <input class="form-control" id="quotation_prefix" name="quotation_prefix" type="text" placeholder="Eg: CMN or LS">
                        <label for="quotation_prefix">Quotation Prefix</label>
                    </div>
                </div>
            </div>

            <!-- Customer Details & Introduction Split -->
            <div class="row g-3">
                <div class="col-12 col-lg-5">
                    <div class="p-3 rounded h-100" style="background: var(--brand-tint, #fcf1f4); border: 1px solid var(--brand-border-subtle, #e8b8c8);">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2">
                            <span class="small fw-bold text-uppercase" style="color: var(--brand-primary, #9b1838);">
                                <i class="ri-contacts-book-line me-1"></i> Customer Contact Details
                            </span>
                            <div id="qtCustomerMetaBadges" class="d-flex flex-wrap gap-1"></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="form-floating form-floating-outline">
                                    <input class="form-control form-control-sm bg-white" id="customer_type_display" type="text" placeholder="Customer Type" readonly>
                                    <label for="customer_type_display">Customer Type</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-floating form-floating-outline">
                                    <input class="form-control form-control-sm bg-white" id="customer_account_display" type="text" placeholder="Account Name" readonly>
                                    <label for="customer_account_display">Customer Account</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-floating form-floating-outline">
                                    <input class="form-control form-control-sm bg-white" id="customer_phone" name="customer_phone" type="text" placeholder="Telephone">
                                    <label for="customer_phone">Telephone</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-floating form-floating-outline">
                                    <input class="form-control form-control-sm bg-white" id="customer_cpr_cr" name="customer_cpr_cr" type="text" placeholder="CPR/CR">
                                    <label for="customer_cpr_cr">CPR / CR</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-floating form-floating-outline">
                                    <input class="form-control form-control-sm bg-white" id="customer_email" name="customer_email" type="email" placeholder="Email">
                                    <label for="customer_email">Email</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-floating form-floating-outline">
                                    <input class="form-control form-control-sm bg-white" id="quotation_attention" name="quotation_attention" type="text" placeholder="Attention">
                                    <label for="quotation_attention">Attention</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-floating form-floating-outline">
                                    <textarea class="form-control form-control-sm bg-white" id="customer_address" name="customer_address" placeholder="Address" style="height: 62px;"></textarea>
                                    <label for="customer_address">Address</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-7">
                    <div class="rounded p-2 h-100 d-flex flex-column" style="border: 1px solid var(--brand-border-subtle, #e8b8c8); background: #ffffff;">
                        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                            <span class="small fw-bold text-uppercase" style="color: var(--brand-primary, #9b1838);">
                                <i class="ri-article-line me-1"></i> Introduction / Greeting
                            </span>
                            <button id="btn_open_intn_modal"
                                    type="button"
                                    class="btn btn-xs btn-outline-primary"
                                    title="Select Introduction Template">
                                <i class="ri-search-line me-1"></i> Select Template
                            </button>
                        </div>
                        <style>
                            .ql-editor.ql-blank::before {
                                font-style: normal !important;
                                color: #a1acb8 !important;
                                font-family: var(--bs-font-sans-serif) !important;
                                font-size: 0.8125rem !important;
                                padding-top: 5px;
                            }
                            .ql-editor {
                                font-family: var(--bs-font-sans-serif) !important;
                            }
                        </style>
                        <div class="flex-grow-1">
                            <div id="full-editor-introduction-onbody"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 2: Item Details, Totals & Terms -->
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="card-title mb-0">
                <i class="ri-briefcase-line me-1"></i> Quotation Items &amp; Pricing
            </h5>
            <button type="button"
                    class="btn btn-sm btn-primary waves-effect waves-light"
                    id="addRow"
                    data-permission="quotation_manage">
                <i class="ri-add-box-line me-1"></i> Add Item (Alt+N)
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive mb-4">
                <table id="itemTable" class="table table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="col-sl">Sl No</th>
                            <th class="col-item">Item</th>
                            <th class="col-service">Service</th>
                            <th class="col-unit">Type</th>
                            <th class="col-from">From</th>
                            <th class="col-to">To</th>
                            <th class="col-duration">Duration</th>
                            <th class="col-qty">Qty</th>
                            <th class="col-price">Unit Price</th>
                            <th class="col-vat">VAT %</th>
                            <th class="col-total">Total</th>
                            <th class="col-action">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <!-- Terms & Financial Summary Split -->
            <div class="row g-4 align-items-stretch">
                <div class="col-12 col-lg-7">
                    <div class="rounded p-2 h-100 d-flex flex-column" style="border: 1px solid var(--brand-border-subtle, #e8b8c8); background: #ffffff;">
                        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                            <span class="small fw-bold text-uppercase" style="color: var(--brand-primary, #9b1838);">
                                <i class="ri-file-shield-2-line me-1"></i> Terms &amp; Conditions
                            </span>
                            <button id="btn_terms_condition"
                                    type="button"
                                    class="btn btn-xs btn-outline-primary"
                                    title="Select Terms and Conditions">
                                <i class="ri-search-line me-1"></i> Select Terms
                            </button>
                        </div>
                        <style>
                            #full-editor-onbody.ql-container .ql-editor.ql-blank::before {
                                font-style: normal !important;
                                color: #a1acb8 !important;
                                font-family: var(--bs-font-sans-serif) !important;
                                font-size: 0.8125rem !important;
                                padding-top: 5px;
                            }
                            #full-editor-onbody.ql-container .ql-editor {
                                font-family: var(--bs-font-sans-serif) !important;
                            }
                        </style>
                        <div class="flex-grow-1">
                            <div id="full-editor-onbody"></div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="qt-summary-card h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="small fw-bold text-uppercase mb-2" style="color: var(--brand-primary, #9b1838);">
                                <i class="ri-calculator-line me-1"></i> Pricing Summary
                            </div>
                            <div class="qt-summary-row">
                                <span class="text-muted">Items Subtotal</span>
                                <span class="fw-semibold" id="allItemSubtotal">0.00</span>
                            </div>
                            <div class="qt-summary-row">
                                <span class="text-muted">Subtotal Before VAT</span>
                                <span class="fw-semibold" id="subtotal">0.00</span>
                            </div>
                            <div class="qt-summary-row">
                                <span class="text-muted">Discount %</span>
                                <input class="form-control form-control-sm text-end total_discount" id="total_discount" name="total_discount" type="number" step="0.01" min="0" max="100" placeholder="0.00" style="width: 110px;">
                            </div>
                            <div class="qt-summary-row">
                                <span class="text-muted">Discount Amount</span>
                                <span class="fw-semibold text-danger" id="total_discount_amount">0.00</span>
                            </div>
                            <div class="qt-summary-row">
                                <span class="text-muted">After Discount</span>
                                <span class="fw-semibold" id="after_discount_amount">0.00</span>
                            </div>
                            <div class="qt-summary-row">
                                <span class="text-muted">VAT Total</span>
                                <span class="fw-semibold" id="vat_total">0.00</span>
                            </div>
                        </div>
                        <div class="qt-summary-row qt-grand-total mt-2 pt-2" style="border-top: 2px solid var(--brand-primary, #9b1838); border-bottom: none;">
                            <span>Grand Total</span>
                            <span id="grand_total">0.00</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Bar -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnPrint" title="Print">
                        <i class="ri-printer-line me-1"></i> Print
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-success" id="btnPrintWithImages" title="Print With Images">
                        <i class="ri-image-add-line me-1"></i> Print With Images
                    </button>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit"
                            name="save_type" value="draft"
                            id="btn_save_quotation_draft"
                            class="btn btn-sm btn-secondary waves-effect waves-light ladda-button"
                            data-style="expand-left"
                            title="Save Draft (Alt+D)"
                            data-permission="quotation_manage">
                        <span class="ladda-label d-flex align-items-center">
                            <i class="ri-draft-line me-1"></i> Save Draft
                        </span>
                    </button>
                    <button type="submit"
                            name="save_type" value="final"
                            id="btn_save_quotation"
                            class="btn btn-sm btn-primary waves-effect waves-light ladda-button"
                            data-style="expand-left"
                            title="Save Quotation (Alt+S)"
                            data-permission="quotation_manage">
                        <span class="ladda-label d-flex align-items-center">
                            <i class="ri-save-line me-1"></i> Save Quotation
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function syncQuotationCompanyBadge() {
        const sel = document.getElementById('selCompany');
        const slot = document.getElementById('qtCompanyBadgeSlot');
        if (!sel || !slot || typeof window.renderCompanyBadgeHtml !== 'function') return;
        const val = sel.value;
        const opt = sel.options[sel.selectedIndex];
        const name = opt ? opt.textContent.trim() : '';
        slot.innerHTML = (val && name && !name.toLowerCase().includes('choose'))
            ? window.renderCompanyBadgeHtml(name, val)
            : '';
    }
    if (window.jQuery) {
        $('#selCompany').on('change', syncQuotationCompanyBadge);
    }
    syncQuotationCompanyBadge();
});
</script>

<?php if (!$canManageQuotation): ?>
<script>
document.addEventListener("DOMContentLoaded", function() {
    setTimeout(function() {
        // Disable all inputs, selects, and textareas inside the quotation form
        const form = document.getElementById('quotationForm');
        if (form) {
            const elements = form.querySelectorAll('input, select, textarea');
            elements.forEach(el => {
                el.disabled = true;
                // If it's a select2, force it to be disabled using jQuery
                if (el.classList.contains('select2-hidden-accessible')) {
                    $(el).prop('disabled', true).trigger('change.select2');
                }
            });
            
            // Remove 'Add Item' button explicitly if they can't manage
            $('.add-item-btn').remove();
            
            // Disable Quill editors
            if (typeof fullEditorOnBody !== 'undefined') {
                fullEditorOnBody.disable();
            }
            if (typeof fullEditorIntroductionOnBody !== 'undefined') {
                fullEditorIntroductionOnBody.disable();
            }
        }
    }, 500); // Give select2 and Quill time to initialize
});
</script>
<?php endif; ?>
