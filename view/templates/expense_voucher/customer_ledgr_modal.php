<div class="modal fade" id="customerLedgerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable" style="max-width: 92%;">
    <div class="modal-content">

      <!-- Compact Brand Header -->
      <div class="modal-header py-2 px-3" style="background: var(--brand-nav-gradient, linear-gradient(135deg, #1f1b1b, #381860, #9b1838)); color: #ffffff;">
        <div class="d-flex flex-wrap align-items-center gap-2">
          <h6 class="mb-0 text-white fw-bold d-flex align-items-center">
            <i class="ri-book-2-line me-2"></i> Customer Ledger
          </h6>
          <span class="badge bg-white text-dark fw-semibold" id="customer_ledger_customer_name"></span>
        </div>
        <input type="hidden" value="" id="txt_customer_ledger_modal_customer_code">
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-3">
        <!-- Compact Customer Info Strip -->
        <div class="rounded p-2 px-3 mb-2" id="customer_customer_info_div" style="background: var(--brand-tint, #fcf1f4); border: 1px solid var(--brand-border-subtle, #e8b8c8); font-size: 0.8125rem;">
          <div class="row g-2 align-items-center">
            <div class="col-6 col-md-4">
              <span class="text-muted"><i class="ri-user-3-line me-1"></i>Customer:</span>
              <strong id="customer_display_customer_name" class="ms-1"></strong>
            </div>
            <div class="col-6 col-md-2">
              <span class="text-muted"><i class="ri-phone-line me-1"></i>Mobile:</span>
              <strong id="customer_display_mobile" class="ms-1"></strong>
            </div>
            <div class="col-6 col-md-3">
              <span class="text-muted"><i class="ri-id-card-line me-1"></i>CPR/CR:</span>
              <strong id="customer_display_cprcr" class="ms-1"></strong>
            </div>
            <div class="col-6 col-md-3">
              <span class="text-muted"><i class="ri-mail-line me-1"></i>Email:</span>
              <strong id="customer_display_email" class="ms-1"></strong>
            </div>
          </div>
        </div>

        <!-- Compact Summary KPI Strip -->
        <div class="row g-2 mb-2">
          <div class="col-4">
            <div class="card summary-card card-total-debit shadow-none border mb-0">
              <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="small text-muted fw-medium">Total Debit (Owed)</span>
                <span class="fw-bold text-danger fs-6" id="customer_lblTotalDebit">0.000</span>
              </div>
            </div>
          </div>
          <div class="col-4">
            <div class="card summary-card card-total-credit shadow-none border mb-0">
              <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="small text-muted fw-medium">Total Credit (Paid)</span>
                <span class="fw-bold text-success fs-6" id="customer_lblTotalCredit">0.000</span>
              </div>
            </div>
          </div>
          <div class="col-4">
            <div class="card summary-card card-balance shadow-none border mb-0">
              <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="small text-muted fw-medium">Current Balance</span>
                <span class="fw-bold text-primary fs-6" id="customer_lblBalance">0.000</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Compact Ledger Statement Table -->
        <div class="card ledger-card shadow-none border mb-0">
          <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
            <span class="fw-bold small text-uppercase" style="color: var(--brand-primary, #9b1838);">
              <i class="ri-list-check-2 me-1"></i> Ledger Statement
            </span>
          </div>
          <div class="card-body p-2">
            <div class="table-responsive">
              <table id="tblCustomerLedger" class="table table-sm table-bordered table-hover align-middle mb-0" style="font-size: 0.8rem; width: 100%;">
                <thead style="background: var(--brand-tint, #fcf1f4); color: var(--brand-primary, #9b1838);">
                  <tr>
                    <th class="text-nowrap">Date</th>
                    <th class="text-nowrap">Agreement No.</th>
                    <th class="text-nowrap">Type / Method</th>
                    <th>Description / Ref</th>
                    <th class="text-end text-nowrap">Debit</th>
                    <th class="text-end text-nowrap">Credit</th>
                    <th class="text-end text-nowrap">Balance</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Compact Footer -->
      <div class="modal-footer py-2 px-3">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
      </div>

    </div>
  </div>
</div>
