<?php
$isSingleCompany = isset($companies) && count($companies) === 1;
?>

<div class="container-fluid flex-grow-1 container-p-y">
    <form id="cashmemoForm">
        <input type="hidden" id="cashmemo_id" name="cashmemo_id">
        <input type="hidden" id="cashmemo_number" name="cashmemo_number">
        <input type="hidden" id="original_draft" name="original_draft">
        <input type="hidden" id="save_type_hidden" name="save_type_hidden">
        <input type="hidden" id="customer_code" name="customer_code">
        <input type="hidden" id="company_code" name="company_code" value="<?php echo count($companies) === 1 ? htmlspecialchars($companies[0]['company_code']) : ''; ?>">
        <input type="hidden" id="company_name" name="company_name" value="<?php echo count($companies) === 1 ? htmlspecialchars($companies[0]['company_name']) : ''; ?>">
        <input type="hidden" id="cashmemo_hidvehicle_id" name="cashmemo_hidvehicle_id">
        <input type="hidden" id="cashmemo_hidbooking_ids" name="cashmemo_hidbooking_ids">
        <input type="hidden" id="cashmemo_hidvehicle_model_id" name="cashmemo_hidvehicle_model_id">

        <!-- Card 1: Company, Customer & Expense Voucher Information -->
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="card-title mb-0">
                        <i class="ri-wallet-3-line me-1"></i> Expense Voucher Details
                    </h5>
                    <span id="evCompanyBadgeSlot"></span>
                    <span id="cashmemoNumber" class="badge bg-label-primary"></span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="opencashmemo">
                        <i class="ri-file-list-3-line me-1"></i> Expense Voucher List
                    </button>
                </div>
            </div>

            <div class="card-body">
                <!-- Top Row: Company, Date, Customer, Agreement -->
                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6 col-xl-3">
                        <div class="form-floating form-floating-outline">
                            <select class="form-select" id="company_id" name="company_id" <?= $isSingleCompany ? 'readonly' : '' ?> required>
                                <?php if (!$isSingleCompany): ?>
                                    <option value="">Select Company...</option>
                                <?php endif; ?>
                                <?php foreach ($companies as $c): ?>
                                    <option value="<?php echo htmlspecialchars($c['ids']); ?>"
                                            data-code="<?php echo htmlspecialchars($c['company_code']); ?>"
                                            data-name="<?php echo htmlspecialchars($c['company_name']); ?>"
                                            data-badge-bg="<?php echo htmlspecialchars($c['badge_bg_color'] ?? ''); ?>"
                                            data-badge-text="<?php echo htmlspecialchars($c['badge_text_color'] ?? ''); ?>"
                                        <?php echo count($companies) === 1 ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c['company_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label for="company_id">Company <span class="text-danger">*</span></label>
                        </div>
                    </div>

                    <div class="col-6 col-md-6 col-xl-2">
                        <div class="form-floating form-floating-outline">
                            <input class="form-control" id="cashmemo_date" name="cashmemo_date" type="date" placeholder="dd-mm-yyyy">
                            <label for="cashmemo_date">Date <span class="text-danger">*</span></label>
                        </div>
                    </div>

                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="d-flex align-items-stretch gap-2">
                            <div class="form-floating form-floating-outline flex-grow-1">
                                <select id="selectCustomerFromSelect2" name="customer_name" class="select2 form-select" data-allow-clear="true" style="width:100%"></select>
                                <label for="selectCustomerFromSelect2">Select Customer <span class="text-danger">*</span></label>
                            </div>
                            <a href="javascript:void(0)" class="btn btn-outline-primary d-flex align-items-center justify-content-center viewCustomerLedgerBtn" title="View Customer Ledger">
                                <i class="ri-book-2-line fs-5"></i>
                            </a>
                        </div>
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <div class="d-flex align-items-stretch gap-2">
                            <div class="form-floating form-floating-outline flex-grow-1">
                                <select id="cashmemo_selagreement" name="cashmemo_selagreement" class="form-select select2" style="width:100%">
                                    <option value="">Select Agreement</option>
                                </select>
                                <label for="cashmemo_selagreement">Select Agreement</label>
                            </div>
                            <a href="javascript:void(0)" class="btn btn-outline-primary d-flex align-items-center justify-content-center viewContractLedgerBtn" title="View Contract Ledger">
                                <i class="ri-book-2-line fs-5"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Customer & Payment Split -->
                <div class="row g-3">
                    <div class="col-12 col-lg-8">
                        <div class="p-3 rounded h-100" style="background: var(--brand-tint, #fcf1f4); border: 1px solid var(--brand-border-subtle, #e8b8c8);">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2">
                                <span class="small fw-bold text-uppercase" style="color: var(--brand-primary, #9b1838);">
                                    <i class="ri-contacts-book-line me-1"></i> Customer &amp; Vehicle Details
                                </span>
                                <div id="evCustomerMetaBadges" class="d-flex flex-wrap gap-1"></div>
                            </div>
                            <div class="row g-2">
                                <div class="col-6 col-md-3">
                                    <div class="form-floating form-floating-outline">
                                        <input class="form-control form-control-sm bg-white" id="customer_type_display" type="text" placeholder="Customer Type" readonly>
                                        <label for="customer_type_display">Customer Type</label>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="form-floating form-floating-outline">
                                        <input class="form-control form-control-sm bg-white" id="customer_account_display" type="text" placeholder="Customer Account" readonly>
                                        <label for="customer_account_display">Customer Account</label>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="form-floating form-floating-outline">
                                        <input class="form-control form-control-sm bg-white" id="customer_phone" name="customer_phone" type="text" placeholder="Telephone">
                                        <label for="customer_phone">Telephone</label>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="form-floating form-floating-outline">
                                        <input class="form-control form-control-sm bg-white" id="customer_cpr_cr" name="customer_cpr_cr" type="text" placeholder="CPR/CR">
                                        <label for="customer_cpr_cr">CPR / CR</label>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="form-floating form-floating-outline">
                                        <input class="form-control form-control-sm bg-white" id="customer_email" name="customer_email" type="email" placeholder="Email">
                                        <label for="customer_email">Email</label>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="form-floating form-floating-outline">
                                        <input class="form-control form-control-sm bg-white" id="cashmemo_car_type" name="cashmemo_car_type" type="text" placeholder="Type of Car">
                                        <label for="cashmemo_car_type">Type of Car</label>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="form-floating form-floating-outline">
                                        <input class="form-control form-control-sm bg-white" id="cashmemo_car_no" name="cashmemo_car_no" type="text" placeholder="Vehicle No">
                                        <label for="cashmemo_car_no">Vehicle No</label>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="form-floating form-floating-outline">
                                        <input class="form-control form-control-sm bg-white" id="cashmemo_color" name="cashmemo_color" type="text" placeholder="Color">
                                        <label for="cashmemo_color">Color</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-floating form-floating-outline">
                                        <textarea class="form-control form-control-sm bg-white" id="customer_address" name="customer_address" placeholder="Address" style="height: 54px;"></textarea>
                                        <label for="customer_address">Address</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-4">
                        <div class="p-3 rounded h-100 d-flex flex-column justify-content-between" style="border: 1px solid var(--brand-border-subtle, #e8b8c8); background: #ffffff;">
                            <div>
                                <div class="small fw-bold text-uppercase mb-2" style="color: var(--brand-primary, #9b1838);">
                                    <i class="ri-bank-card-line me-1"></i> Payment &amp; Reference Details
                                </div>
                                <div class="row g-2">
                                    <div class="col-12" id="divCashmemoPaymentMethod">
                                        <div class="form-floating form-floating-outline">
                                            <select id="cash_memo_payment_method" class="select2 form-select" data-placeholder="Select Payment Mode">
                                                <option value="Cash" selected>CASH</option>
                                                <option value="Card">CARD</option>
                                                <option value="Bank Transfer">BANK TRANSFER</option>
                                                <option value="Benefit Pay">BENEFIT PAY</option>
                                                <option value="Cheque">CHEQUE</option>
                                            </select>
                                            <label for="cash_memo_payment_method">Payment Mode</label>
                                        </div>
                                    </div>
                                    <div class="col-6 ev-cheque-field d-none">
                                        <div class="form-floating form-floating-outline">
                                            <input type="date" name="cash_memo_cheque_date" id="cash_memo_cheque_date" class="form-control form-control-sm">
                                            <label for="cash_memo_cheque_date">Cheque Date</label>
                                        </div>
                                    </div>
                                    <div class="col-6 ev-cheque-field d-none">
                                        <div class="form-floating form-floating-outline">
                                            <input type="text" name="cash_memo_cheque_ref_no" id="cash_memo_cheque_ref_no" class="form-control form-control-sm" placeholder="Cheque/Ref No">
                                            <label for="cash_memo_cheque_ref_no">Cheque/Ref No</label>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-floating form-floating-outline">
                                            <textarea class="form-control form-control-sm" id="cashmemo_notes" name="cashmemo_notes" placeholder="Notes" style="height: 54px;"></textarea>
                                            <label for="cashmemo_notes">Notes</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Voucher Items & Pricing -->
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="card-title mb-0">
                    <i class="ri-list-check-2 me-1"></i> Voucher Items &amp; Pricing
                </h5>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnOpenExpenseItemMaster" title="Manage Expense Line Item Master">
                        <i class="ri-settings-3-line me-1"></i> Line Item Master
                    </button>
                    <button type="button" class="btn btn-sm btn-primary waves-effect waves-light" id="addRow">
                        <i class="ri-add-line me-1"></i> Add Item (Alt+N)
                    </button>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table id="itemTable" class="table table-bordered table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="col-sl">Sl No</th>
                                <th class="col-item">Item</th>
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

                <!-- Summary Card -->
                <div class="row justify-content-end mt-3">
                    <div class="col-12 col-md-6 col-lg-5 col-xl-4">
                        <div class="p-3 rounded" style="background: var(--brand-tint, #fcf1f4); border: 1px solid var(--brand-border-subtle, #e8b8c8);">
                            <div class="d-flex justify-content-between py-1 small">
                                <span class="text-muted">Subtotal</span>
                                <span id="allItemSubtotal" class="fw-semibold">0.00</span>
                            </div>
                            <div class="d-flex justify-content-between py-1 small">
                                <span class="text-muted">Subtotal before VAT</span>
                                <span id="subtotal" class="fw-semibold">0.00</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-1 small">
                                <span class="text-muted">Discount %</span>
                                <input class="form-control form-control-sm text-end total_discount bg-white" id="total_discount" name="total_discount" type="text" placeholder="0" style="width: 90px;">
                            </div>
                            <div class="d-flex justify-content-between py-1 small">
                                <span class="text-muted">Discount Amount</span>
                                <span id="total_discount_amount" class="fw-semibold">0.00</span>
                            </div>
                            <div class="d-flex justify-content-between py-1 small">
                                <span class="text-muted">After Discount</span>
                                <span id="after_discount_amount" class="fw-semibold">0.00</span>
                            </div>
                            <div class="d-flex justify-content-between py-1 small">
                                <span class="text-muted">VAT Total</span>
                                <span id="vat_total" class="fw-semibold">0.00</span>
                            </div>
                            <div class="d-flex justify-content-between pt-2 mt-1 border-top fw-bold fs-6" style="color: var(--brand-primary, #9b1838);">
                                <span>Grand Total</span>
                                <span id="grand_total">0.00</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Bar -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnPrintExpenseVoucher" title="Print Expense Voucher">
                            <i class="ri-printer-line me-1"></i> Print Expense Voucher
                        </button>
                    </div>
                    <button type="submit" name="save_type" value="final" id="btn_save_cashmemo" class="btn btn-primary px-4 waves-effect waves-light">
                        <i class="ri-check-double-line me-1"></i> Generate Voucher
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Expense Line Item Master Modal -->
<div class="modal fade" id="expenseItemMasterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-3" style="background: var(--brand-nav-gradient, linear-gradient(135deg, #1f1b1b, #381860, #9b1838)); color: #ffffff;">
                <h5 class="modal-title text-white mb-0">
                    <i class="ri-list-settings-line me-2"></i>Expense Line Item Master
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="p-3 rounded mb-3" style="background: var(--brand-tint, #fcf1f4); border: 1px solid var(--brand-border-subtle, #e8b8c8);">
                    <input type="hidden" id="ev_master_item_id" value="0">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-8">
                            <label for="ev_master_item_name" class="form-label small fw-semibold mb-1">Line Item Name <span class="text-danger">*</span></label>
                            <input type="text" id="ev_master_item_name" class="form-control form-control-sm bg-white" placeholder="e.g. Fuel, Tyre Replacement, Service Charge...">
                        </div>
                        <div class="col-12 col-md-4 d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-primary flex-grow-1" id="btnSaveExpenseMasterItem">
                                <i class="ri-save-line me-1"></i> <span id="evMasterSaveLabel">Add Item</span>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="btnCancelEditExpenseMasterItem">
                                Cancel
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mb-2">
                    <input type="text" id="ev_master_item_search" class="form-control form-control-sm" placeholder="Search existing line items...">
                </div>

                <div class="table-responsive" style="max-height: 340px;">
                    <table class="table table-bordered table-sm table-hover align-middle mb-0" id="evMasterItemsTable" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th width="10%" class="text-center">#</th>
                                <th>Item Name</th>
                                <th width="28%" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="evMasterItemsTbody">
                            <tr><td colspan="3" class="text-center text-muted py-3">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
