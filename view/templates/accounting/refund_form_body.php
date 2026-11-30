<?php
$isSingleCompany = isset($companies) && count($companies) === 1;
?>

<div class="row">
    <!-- Card 1: Create Refund -->
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="card-title mb-0">
                        <i class="ri-refund-2-line me-1"></i> Create Refund
                    </h5>
                    <span id="refundCompanyBadgeSlot"></span>
                </div>
            </div>
            <div class="card-body">
                <form id="refundForm">
                    <!-- Top Row: Company, Date, Customer, Agreement, Amount -->
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6 col-xl-2">
                            <div class="form-floating form-floating-outline">
                                <select class="form-select" id="company_id" name="company_id" <?= $isSingleCompany ? 'readonly' : '' ?>>
                                    <?php if (!$isSingleCompany): ?>
                                        <option value="" selected>Select Company...</option>
                                    <?php endif; ?>
                                    <?php foreach ($companies as $c): ?>
                                        <option value="<?php echo htmlspecialchars($c['company_code']); ?>"
                                                data-id="<?php echo $c['ids']; ?>"
                                                data-name="<?php echo htmlspecialchars($c['company_name']); ?>"
                                                data-badge-bg="<?php echo htmlspecialchars($c['badge_bg_color'] ?? ''); ?>"
                                                data-badge-text="<?php echo htmlspecialchars($c['badge_text_color'] ?? ''); ?>"
                                            <?php echo $isSingleCompany ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($c['company_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <label for="company_id">Company <span class="text-danger">*</span></label>
                            </div>
                        </div>

                        <div class="col-6 col-md-6 col-xl-2">
                            <div class="form-floating form-floating-outline">
                                <input type="date" class="form-control" id="refund_date" name="refund_date" value="<?php echo date('Y-m-d'); ?>">
                                <label for="refund_date">Refund Date <span class="text-danger">*</span></label>
                            </div>
                        </div>

                        <div class="col-12 col-md-6 col-xl-4">
                            <div class="form-floating form-floating-outline">
                                <select id="selectCustomerFromSelect2" name="customer_name" class="select2 form-select" data-allow-clear="true" style="width:100%"></select>
                                <label for="selectCustomerFromSelect2">Search Customer <span class="text-danger">*</span></label>
                            </div>
                            <input type="hidden" id="customer_code" name="customer_code">
                        </div>

                        <div class="col-12 col-md-6 col-xl-2">
                            <div class="form-floating form-floating-outline">
                                <select class="form-select" id="agreement_no" name="agreement_no"></select>
                                <label for="agreement_no">Agreement No <span class="text-danger">*</span></label>
                            </div>
                        </div>

                        <div class="col-6 col-md-6 col-xl-2">
                            <div class="form-floating form-floating-outline">
                                <input type="number" step="0.001" class="form-control fw-bold text-end" id="amount" name="amount" placeholder="0.000">
                                <label for="amount">Amount <span class="text-danger">*</span></label>
                            </div>
                        </div>
                    </div>

                    <!-- Customer & Refund Details Panel -->
                    <div class="p-3 rounded mb-3" style="background: var(--brand-tint, #fcf1f4); border: 1px solid var(--brand-border-subtle, #e8b8c8);">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2">
                            <span class="small fw-bold text-uppercase" style="color: var(--brand-primary, #9b1838);">
                                <i class="ri-contacts-book-line me-1"></i> Customer &amp; Refund Details
                            </span>
                            <div id="refundCustomerMetaBadges" class="d-flex flex-wrap gap-1"></div>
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
                                    <input class="form-control form-control-sm bg-white" id="customer_phone_display" type="text" placeholder="Telephone" readonly>
                                    <label for="customer_phone_display">Telephone</label>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="form-floating form-floating-outline">
                                    <input class="form-control form-control-sm bg-white" id="customer_cpr_display" type="text" placeholder="CPR / CR" readonly>
                                    <label for="customer_cpr_display">CPR / CR</label>
                                </div>
                            </div>

                            <div class="col-12 col-md-5 mt-2">
                                <label class="form-label small fw-semibold d-block mb-1">Refund Mode</label>
                                <div class="d-flex flex-wrap gap-3 bg-white rounded px-3 py-2 border">
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input" type="radio" name="refund_mode" id="modeCash" value="Cash" checked>
                                        <label class="form-check-label" for="modeCash">Cash</label>
                                    </div>
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input" type="radio" name="refund_mode" id="modeBank" value="Bank Transfer">
                                        <label class="form-check-label" for="modeBank">Bank Transfer</label>
                                    </div>
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input" type="radio" name="refund_mode" id="modeCard" value="Credit Card">
                                        <label class="form-check-label" for="modeCard">Credit Card</label>
                                    </div>
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input" type="radio" name="refund_mode" id="modeCheque" value="Cheque">
                                        <label class="form-check-label" for="modeCheque">Cheque</label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-md-7 mt-2">
                                <div class="form-floating form-floating-outline">
                                    <textarea class="form-control bg-white" id="reason" name="reason" placeholder="Reason / Remarks" style="height: 60px;"></textarea>
                                    <label for="reason">Reason / Remarks</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Agreement Summary -->
                    <div class="mb-3" id="agreementSummarySection" style="display: none;">
                        <div class="p-3 rounded" style="background: #ffffff; border: 1px solid var(--brand-border-subtle, #e8b8c8);">
                            <h6 class="fw-bold mb-2 text-uppercase small" style="color: var(--brand-primary, #9b1838);">
                                <i class="ri-file-list-line me-1"></i> Agreement Summary
                            </h6>
                            <div class="row" id="agreementSummaryContent">
                                <!-- Populated via AJAX -->
                            </div>
                        </div>
                    </div>

                    <!-- Additional Charges Toggle & Table (Hidden) -->
                    <div class="mb-3 text-end d-none" id="btnShowChargesContainer">
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btnShowChargesSection">
                            <i class="ri-add-line me-1"></i> Add Additional Charges
                        </button>
                    </div>

                    <div class="mb-3 d-none" id="additionalChargesSection" style="display: none;">
                        <div class="card shadow-none" style="border: 1px solid var(--brand-border-subtle, #e8b8c8);">
                            <div class="card-header border-bottom py-2 d-flex justify-content-between align-items-center" style="background: var(--brand-tint, #fcf1f4);">
                                <h6 class="m-0 fw-bold" style="color: var(--brand-primary, #9b1838);">Additional Charges (Violations, Damage, etc.)</h6>
                                <div>
                                    <button type="button" class="btn btn-sm btn-primary" id="btnAddChargeRow">Add Charge Row</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger ms-2" id="btnHideChargesSection"><i class="ri-close-line"></i></button>
                                </div>
                            </div>
                            <div class="card-body p-0 table-responsive">
                                <table class="table table-bordered table-sm mb-0" id="chargesTable">
                                    <thead>
                                        <tr>
                                            <th width="30%">Charge Type</th>
                                            <th width="40%">Description / Remarks</th>
                                            <th width="20%">Amount</th>
                                            <th width="10%" class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="chargesTableBody">
                                        <tr class="empty-row"><td colspan="4" class="text-center text-muted">No additional charges added</td></tr>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="2" class="text-end">Total Charges:</th>
                                            <th colspan="2"><input type="number" class="form-control form-control-sm" id="totalCharges" readonly value="0.000"></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div class="card-footer border-top bg-white p-2 text-end">
                                <button type="button" class="btn btn-sm btn-success" id="btnSubmitCharges">Submit Charges</button>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <button type="button" class="btn btn-primary px-4" id="saveRefundBtn">
                            <i class="ri-check-double-line me-1"></i> Save Refund
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Card 2: Refund List (Bottom Only) -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="card-title mb-0">
                    <i class="ri-file-list-3-line me-1"></i> Refund List
                </h5>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <label class="form-label small fw-semibold mb-0" for="filter_company_id">Company</label>
                    <select class="form-select form-select-sm" id="filter_company_id" name="filter_company_id" style="width: auto;">
                        <option value="All" selected>All Companies</option>
                        <?php foreach ($companies as $c): ?>
                            <option value="<?php echo htmlspecialchars($c['company_code']); ?>" data-id="<?php echo $c['ids']; ?>">
                                <?php echo htmlspecialchars($c['company_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnExportRefundPDF">
                        <i class="ri-file-pdf-line me-1"></i> Export PDF
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm table-hover align-middle w-100" id="refundTable" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th>Refund No / Status</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Agreement Details</th>
                                <th class="text-end">Amount</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="refundTableBody">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
