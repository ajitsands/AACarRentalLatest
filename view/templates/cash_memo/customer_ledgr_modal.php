<div class="modal fade" id="customerLedgerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable" style="max-width: 94%;">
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
                 <div class="row g-4">
                            <!-- Customer Agreements Card -->
                            <div class="col-lg-4">
                                <div class="card ledger-card shadow-sm">
                                    <div class="card-header border-bottom py-2 d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0 fw-bold" style="color:#1b3d94;">Customer Agreements</h6>
                                        <span class="badge bg-label-primary" id="lblModalContractCount">0</span>
                                    </div>
                                    <div class="card-body p-2">
                                        <div id="modalCustomerContractsList" class="d-flex flex-column gap-2" style="max-height: 460px; overflow-y: auto;">
                                            <div class="text-muted small text-center py-3">Loading agreements...</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Ledger Table Card -->
                            <div class="col-lg-8">
                                <div class="card ledger-card shadow-sm">
                                    <div class="card-header border-bottom py-2 d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0 fw-bold" style="color:#1b3d94;">Ledger Statement</h5>
                                        <button type="button" class="btn btn-sm btn-primary" id="btnModalPrintSOA">
                                            <i class="ri-printer-line me-1"></i> Print SOA
                                        </button>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table id="tblCustomerLedger" class="table table-hover border-top align-middle" style="font-size: 13px; width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th>Date</th>
                                                        <th>Type / Method</th>
                                                        <th>Reference &amp; Details</th>
                                                        <th class="text-center">Flag</th>
                                                        <th class="text-end">Debit</th>
                                                        <th class="text-end">Credit</th>
                                                        <th class="text-end">Balance</th>
                                                        <th>Agreement / Receipt</th>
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
      <!-- FOOTER -->
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
      
      </div>

    </div>
  </div>
</div>