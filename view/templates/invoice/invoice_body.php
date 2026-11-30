<?php
$isSingleCompany = isset($companies) && count($companies) === 1;
?>

<form id="invocieForm">
    <input type="hidden" id="invoice_id" name="invoice_id">
    <input type="hidden" id="invoice_number" name="invoice_number">
    <input type="hidden" id="original_draft" name="original_draft">
    <input type="hidden" id="save_type_hidden" name="save_type_hidden">

    <!-- Card 1: Company, Customer & Invoice References -->
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <h5 class="card-title mb-0">
                    <i class="ri-bill-line me-1"></i> Invoice Information
                </h5>
                <span id="invCompanyBadgeSlot"></span>
                <span id="invoiceNumber" class="badge bg-label-primary"></span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-success" id="btnOpenApprovedQtnModal" title="Generate Invoice from Approved Quotation">
                    <i class="ri-file-check-line me-1"></i> From Approved Quotation
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary" id="openInvoice">
                    <i class="ri-file-list-3-line me-1"></i> Invoice List
                </button>
                <button type="button" class="btn btn-sm btn-outline-dark" id="btnOpenInvoiceSettings" title="Invoice Print &amp; Seal/Signature Settings">
                    <i class="ri-settings-3-line me-1"></i> Invoice Settings
                </button>
            </div>
        </div>
        <div class="card-body">
            <!-- Top Row: Company, Customer, Invoice Date, Due Date -->
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="form-floating form-floating-outline">
                        <select class="form-select" id="company_id" name="company_id" <?= $isSingleCompany ? 'readonly' : '' ?> required>
                            <?php if (!$isSingleCompany): ?>
                                <option value="" selected>Select Company...</option>
                            <?php endif; ?>
                            <?php foreach ($companies as $c): ?>
                                <option value="<?php echo htmlspecialchars($c['ids']); ?>"
                                        data-code="<?php echo htmlspecialchars($c['company_code']); ?>"
                                        data-name="<?php echo htmlspecialchars($c['company_name']); ?>">
                                    <?php echo htmlspecialchars($c['company_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label for="company_id">Company <span class="text-danger">*</span></label>
                        <input type="hidden" id="company_code" name="company_code">
                        <input type="hidden" id="company_name" name="company_name">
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
                        <a href="javascript:void(0)"
                           class="btn btn-outline-primary d-flex align-items-center justify-content-center viewCustomerLedgerBtn"
                           title="View Customer Ledger">
                            <i class="ri-book-2-line fs-5"></i>
                        </a>
                    </div>
                    <input type="hidden" id="customer_code" name="customer_code">
                </div>

                <div class="col-6 col-md-6 col-xl-2">
                    <div class="form-floating form-floating-outline">
                        <input class="form-control" id="invoice_date" name="invoice_date" type="date" placeholder="dd-mm-yyyy" required>
                        <label for="invoice_date">Invoice Date <span class="text-danger">*</span></label>
                    </div>
                </div>

                <div class="col-6 col-md-6 col-xl-2">
                    <div class="form-floating form-floating-outline">
                        <input class="form-control" id="invoice_due_date" name="invoice_due_date" type="date" placeholder="dd-mm-yyyy">
                        <label for="invoice_due_date">Due Date</label>
                    </div>
                </div>
            </div>

            <!-- Customer Details & Invoice References Split -->
            <div class="row g-3">
                <div class="col-12 col-lg-7">
                    <div class="p-3 rounded h-100" style="background: var(--brand-tint, #fcf1f4); border: 1px solid var(--brand-border-subtle, #e8b8c8);">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2">
                            <span class="small fw-bold text-uppercase" style="color: var(--brand-primary, #9b1838);">
                                <i class="ri-contacts-book-line me-1"></i> Customer Contact Details
                            </span>
                            <div id="invCustomerMetaBadges" class="d-flex flex-wrap gap-1"></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-6 col-md-4">
                                <div class="form-floating form-floating-outline">
                                    <input class="form-control form-control-sm bg-white" id="customer_type_display" type="text" placeholder="Customer Type" readonly>
                                    <label for="customer_type_display">Customer Type</label>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="form-floating form-floating-outline">
                                    <input class="form-control form-control-sm bg-white" id="customer_account_display" type="text" placeholder="Account Name" readonly>
                                    <label for="customer_account_display">Customer Account</label>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="form-floating form-floating-outline">
                                    <input class="form-control form-control-sm bg-white" id="customer_phone" name="customer_phone" type="text" placeholder="Telephone">
                                    <label for="customer_phone">Telephone</label>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="form-floating form-floating-outline">
                                    <input class="form-control form-control-sm bg-white" id="customer_cpr_cr" name="customer_cpr_cr" type="text" placeholder="CPR/CR">
                                    <label for="customer_cpr_cr">CPR / CR</label>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="form-floating form-floating-outline">
                                    <input class="form-control form-control-sm bg-white" id="customer_email" name="customer_email" type="email" placeholder="Email">
                                    <label for="customer_email">Email</label>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="form-floating form-floating-outline">
                                    <input class="form-control form-control-sm bg-white" id="invoice_attention" name="invoice_attention" type="text" placeholder="Attention">
                                    <label for="invoice_attention">Attention</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-floating form-floating-outline">
                                    <textarea class="form-control form-control-sm bg-white" id="customer_address" name="customer_address" placeholder="Address" style="height: 58px;"></textarea>
                                    <label for="customer_address">Address</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="p-3 rounded h-100 d-flex flex-column justify-content-between" style="border: 1px solid var(--brand-border-subtle, #e8b8c8); background: #ffffff;">
                        <div>
                            <div class="small fw-bold text-uppercase mb-2" style="color: var(--brand-primary, #9b1838);">
                                <i class="ri-file-text-line me-1"></i> Invoice References
                            </div>
                            <div class="row g-2">
                                <div class="col-12">
                                    <div class="form-floating form-floating-outline">
                                        <input class="form-control form-control-sm" id="transaction_no" name="transaction_no" type="text" placeholder="TRN">
                                        <label for="transaction_no">TRN</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-floating form-floating-outline">
                                        <input class="form-control form-control-sm" id="lpo_no" name="lpo_no" type="text" placeholder="LPO No">
                                        <label for="lpo_no">LPO No</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-floating form-floating-outline">
                                        <input class="form-control form-control-sm" id="qtn_ref_no" name="qtn_ref_no" type="text" placeholder="Quotation Ref No">
                                        <label for="qtn_ref_no">Quotation Ref No</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="small text-muted mt-2 pt-2 border-top">
                            <i class="ri-information-line me-1"></i> Select a company &amp; customer, then add agreement items below.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 2: Invoice Item Details & Pricing Summary -->
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="card-title mb-0">
                <i class="ri-briefcase-line me-1"></i> Invoice Items &amp; Pricing
            </h5>
            <button type="button"
                    class="btn btn-sm btn-primary waves-effect waves-light"
                    id="addRow">
                <i class="ri-add-box-line me-1"></i> Add Item (Alt+N)
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive mb-4">
                <table id="itemTable" class="table table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="col-sl">Sl No</th>
                            <th class="col-service">Agreement No</th>
                            <th class="col-item">Item</th>
                            <th class="col-from">From</th>
                            <th class="col-to">To</th>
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

            <!-- Terms & Conditions + Financial Summary Split -->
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
                        <div class="flex-grow-1">
                            <div id="full-editor-onbody"></div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="inv-summary-card h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="small fw-bold text-uppercase mb-2" style="color: var(--brand-primary, #9b1838);">
                                <i class="ri-calculator-line me-1"></i> Invoice Summary
                            </div>
                            <div class="inv-summary-row">
                                <span class="text-muted">Items Subtotal</span>
                                <span class="fw-semibold" id="allItemSubtotal">0.00</span>
                            </div>
                            <div class="inv-summary-row">
                                <span class="text-muted">Subtotal Before VAT</span>
                                <span class="fw-semibold" id="subtotal">0.00</span>
                            </div>
                            <div class="inv-summary-row">
                                <span class="text-muted">VAT Total</span>
                                <span class="fw-semibold" id="vat_total">0.00</span>
                            </div>
                        </div>
                        <div class="inv-summary-row inv-grand-total mt-2 pt-2" style="border-top: 2px solid var(--brand-primary, #9b1838); border-bottom: none;">
                            <span>Grand Total</span>
                            <span id="grand_total">0.00</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Bar -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
                <div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnPrintInvoice" title="Print Invoice">
                        <i class="ri-printer-line me-1"></i> Print Invoice
                    </button>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit"
                            name="save_type" value="final"
                            id="btn_save_invoice"
                            class="btn btn-sm btn-primary waves-effect waves-light">
                        <i class="ri-save-line me-1"></i> Generate Invoice
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function syncInvoiceCompanyBadge() {
        const sel = document.getElementById('company_id');
        const slot = document.getElementById('invCompanyBadgeSlot');
        if (!sel || !slot) return;
        const val = sel.value;
        const txt = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text.trim() : '';
        if (!val || !txt || txt.toLowerCase().includes('select company')) {
            slot.innerHTML = '';
            return;
        }
        if (typeof window.getCompanyBadgeHtml === 'function') {
            slot.innerHTML = window.getCompanyBadgeHtml(val, txt);
        } else {
            slot.innerHTML = `<span class="badge bg-label-primary">${txt}</span>`;
        }
    }
    const selComp = document.getElementById('company_id');
    if (selComp) {
        selComp.addEventListener('change', syncInvoiceCompanyBadge);
        if (window.jQuery) {
            window.jQuery('#company_id').on('change', syncInvoiceCompanyBadge);
        }
        setTimeout(syncInvoiceCompanyBadge, 200);
    }
});
</script>

<!-- Approved Quotations Modal -->
<div class="modal fade" id="approvedQuotationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-3" style="background: var(--brand-nav-gradient, linear-gradient(135deg, #1f1b1b, #381860, #9b1838)); color: #ffffff;">
                <h5 class="modal-title text-white mb-0">
                    <i class="ri-file-check-line me-2"></i>Generate Invoice from Approved Quotation
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="mb-3">
                    <input type="text" id="approvedQtnSearch" class="form-control form-control-sm" placeholder="Search by Quotation No, Customer Name, Mobile, or Company...">
                </div>
                <table class="table table-bordered table-sm table-hover align-middle w-100 mb-0" id="approvedQtnTable" style="font-size: 13px;">
                    <thead>
                        <tr>
                            <th>Quotation No</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th class="text-end">Total (BHD)</th>
                            <th class="text-center" style="width: 140px;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="approvedQtnTbody">
                        <tr><td colspan="5" class="text-center text-muted py-3">Loading approved quotations...</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
