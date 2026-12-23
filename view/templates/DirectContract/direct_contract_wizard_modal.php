<style>
  #dcWizard.dc-single-page .bs-stepper-header {
    display: none !important;
  }
  #dcWizard.dc-single-page .bs-stepper-content {
    padding: 1.25rem !important;
    background-color: #f8f9fc;
  }
  #dcWizard.dc-single-page .bs-stepper-content .content {
    display: block !important;
    opacity: 1 !important;
    visibility: visible !important;
    background: #ffffff;
    border: 1px solid #e3e8f2;
    border-radius: 0.65rem;
    padding: 1.15rem 1.25rem;
    margin-bottom: 1rem;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
  }
  #dcWizard.dc-single-page .bs-stepper-content .content:last-child {
    margin-bottom: 0;
  }
  #dcWizard.dc-single-page .btn-prev,
  #dcWizard.dc-single-page .btn-next {
    display: none !important;
  }
</style>
<div class="modal fade" id="directContractWizardModal" data-bs-backdrop="static">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">

      <!-- HEADER -->
      <div class="modal-header custom-modal-header bg-danger">
        <div>
          <h5 class="mb-0 text-white" id="dcModalTitle">Generate Direct Contract</h5>
          <small class="text-white" id="dcModalSubtitle">Multiple Vehicles Supported</small>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      
      <div class="modal-body p-0">
        <input type="hidden" id="dc_draft_contract_id" value="">
        
        <div class="bs-stepper wizard-modern mt-2" id="dcWizard">
          <!-- DYNAMIC HEADER INJECTED BY JS -->
          <div class="bs-stepper-header px-4" id="dcWizardHeader">
          </div>
          
          <!-- DYNAMIC CONTENT INJECTED BY JS -->
          <div class="bs-stepper-content px-4" id="dcWizardContent">
          </div>
        </div>

      </div>
      
      <!-- FOOTER -->
      <div class="modal-footer d-flex justify-content-between align-items-center border-top pt-4 mt-3">
        <div>
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-warning px-4 ladda-button" id="btn_save_draft_dc_contract">
              <i class="ri-draft-line me-1"></i> <span class="ladda-label">Save as Draft</span>
          </button>
          <button type="button" class="btn btn-success px-4 ladda-button d-none" id="btn_save_dc_contract">
              <span class="ladda-label">Save Contract</span>
          </button>
          <button type="button" class="btn btn-primary px-4 ladda-button" id="btn_save_rentout_dc_contract">
              <span class="ladda-label">Save Contract & Rentout</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Template for Customer & Summary Tab -->
<template id="dc-tpl-customer">
    <div id="tab-dc-customer" class="content">
        <div class="row g-3">
            <div class="col-12">
                <fieldset class="border rounded p-3" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                    <legend class="fw-bold text-primary w-auto px-2 mb-0" style="font-size:13px; float:none; line-height:1;">Customer Details</legend>
                    <div class="row g-2">
                        <div class="col-3 mb-2">
                            <small class="text-muted d-block">Customer Name</small>
                            <strong class="text-truncate d-block" id="dc_c_name"></strong>
                        </div>
                        <div class="col-3 mb-2">
                            <small class="text-muted d-block">Customer Code</small>
                            <strong class="text-truncate d-block" id="dc_c_code"></strong>
                        </div>
                        <div class="col-3 mb-2">
                            <small class="text-muted d-block">ID / CPR Number</small>
                            <strong class="text-truncate d-block" id="dc_c_cpr"></strong>
                        </div>
                        <div class="col-3 mb-2">
                            <small class="text-muted d-block">Customer Account</small>
                            <strong class="text-truncate d-block" id="dc_c_account"></strong>
                        </div>
                        <div class="col-3 mb-2">
                            <small class="text-muted d-block">Nationality</small>
                            <strong class="text-truncate d-block" id="dc_c_nationality"></strong>
                        </div>
                        <div class="col-3 mb-2">
                            <small class="text-muted d-block">Licence No.</small>
                            <strong class="text-truncate d-block" id="dc_c_license_no"></strong>
                        </div>
                        <div class="col-3 mb-2">
                            <small class="text-muted d-block">Issue Place</small>
                            <strong class="text-truncate d-block" id="dc_c_license_issue"></strong>
                        </div>
                        <div class="col-3 mb-2">
                            <small class="text-muted d-block">Licence Expire Date</small>
                            <strong class="text-truncate d-block" id="dc_c_license_exp"></strong>
                        </div>
                        <div class="col-3 mb-2">
                            <small class="text-muted d-block">Mobile</small>
                            <strong class="text-truncate d-block" id="dc_c_mobile"></strong>
                        </div>
                        <div class="col-3 mb-2">
                            <small class="text-muted d-block">Telephone</small>
                            <strong class="text-truncate d-block" id="dc_c_telephone"></strong>
                        </div>
                        <div class="col-3 mb-2">
                            <small class="text-muted d-block">Email</small>
                            <strong class="text-truncate d-block" id="dc_c_email"></strong>
                        </div>
                        <div class="col-3 mb-2">
                            <small class="text-muted d-block">Attn & Address</small>
                            <strong class="text-truncate d-block"><span id="dc_c_attention"></span> - <span id="dc_c_address"></span></strong>
                        </div>
                    </div>
                </fieldset>
            </div>
            <div class="col-12">
                <fieldset class="border rounded p-3" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                    <legend class="fw-bold text-primary w-auto px-2 mb-0" style="font-size:13px; float:none; line-height:1;">Contract Details</legend>
                    <!-- Row 1: Dates, Service, Duration -->
                    <div class="row g-2 mb-2 border-bottom pb-2 border-primary-subtle">
                        <div class="col-3">
                            <small class="text-muted d-block">From</small>
                            <strong class="d-block text-truncate" id="dc_b_from_date" style="font-size: 11px;"></strong>
                        </div>
                        <div class="col-3">
                            <small class="text-muted d-block">To</small>
                            <strong class="d-block text-truncate" id="dc_b_to_date" style="font-size: 11px;"></strong>
                        </div>
                        <div class="col-3">
                            <small class="text-muted d-block">Service</small>
                            <strong class="text-truncate d-block" id="dc_b_service"></strong>
                        </div>
                        <div class="col-3">
                            <small class="text-muted d-block">Duration / Type</small>
                            <strong class="text-truncate d-block" id="dc_b_duration_type"></strong>
                        </div>
                    </div>

                    <!-- Row 2: Pricing Info -->
                    <div class="row g-2 mb-2 border-bottom pb-2 border-primary-subtle">
                        <div class="col-3">
                            <small class="text-muted d-block">Unit Price</small>
                            <strong class="text-truncate d-block">
                                <span id="dc_b_unit_price"></span> 
                                <span class="badge bg-primary ms-1" style="font-size:10px;">Min: <span id="dc_b_min_price"></span></span>
                            </strong>
                        </div>
                        <div class="col-2">
                            <small class="text-muted d-block">VAT %</small>
                            <strong class="text-truncate d-block" id="dc_b_vat_perc"></strong>
                        </div>
                        <div class="col-2">
                            <small class="text-muted d-block">VAT Amount</small>
                            <strong class="text-truncate d-block" id="dc_b_vat_amt"></strong>
                        </div>
                        <div class="col-2">
                            <small class="text-muted d-block">Per Vehicle Total</small>
                            <strong class="text-truncate d-block text-primary" id="dc_b_total"></strong>
                        </div>
                        <div class="col-3">
                            <small class="text-muted d-block">Grand Total (All Vehicles)</small>
                            <strong class="text-truncate d-block text-primary" id="dc_b_grand_total"></strong>
                        </div>
                    </div>
                    
                    <!-- Row 3: Vehicles & Remarks -->
                    <div class="row g-2">
                        <div class="col-2 mb-2">
                            <small class="text-muted d-block">Company</small>
                            <strong class="text-truncate d-block" id="dc_b_company"></strong>
                        </div>
                        <div class="col-2 mb-2">
                            <small class="text-muted d-block">Total Vehicles</small>
                            <strong class="text-truncate d-block" id="dc_b_vehicles"></strong>
                        </div>
                        <div class="col-4 mb-2">
                            <small class="text-muted d-block">Selected Vehicles</small>
                            <strong class="d-block" id="dc_b_model" style="font-size:11px;"></strong>
                        </div>
                        <div class="col-4 mb-2">
                            <small class="text-muted d-block">Remarks</small>
                            <strong class="d-block" id="dc_b_notes" style="white-space: pre-wrap; font-size:11px;"></strong>
                        </div>
                    </div>
                </fieldset>
            </div>
            <div class="col-12">
                <fieldset class="border rounded p-3" style="background-color: #f0fdf4; border-color: #bbf7d0 !important;">
                    <legend class="fw-bold text-success w-auto px-2 mb-0" style="font-size:13px; float:none; line-height:1;">
                        <i class="ri-safe-2-line me-1"></i>Deposit Collection (Optional)
                    </legend>
                    <div class="row g-2 mt-1">
                        <div class="col-md-3">
                            <label class="form-label form-label-sm mb-1 fw-semibold" for="dc_dep_type">Deposit Type</label>
                            <select id="dc_dep_type" class="form-select form-select-sm bg-white">
                                <option value="SECURITY DEPOSIT" selected>SECURITY DEPOSIT</option>
                                <option value="ADVANCE DEPOSIT">ADVANCE DEPOSIT</option>
                                <option value="KEY / CARD DEPOSIT">KEY / CARD DEPOSIT</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label form-label-sm mb-1 fw-semibold" for="dc_dep_payment_mode">Payment Mode</label>
                            <select id="dc_dep_payment_mode" class="form-select form-select-sm bg-white">
                                <option value="Cash" selected>CASH</option>
                                <option value="Card">CARD</option>
                                <option value="Bank Transfer">BANK TRANSFER</option>
                                <option value="Benefit Pay">BENEFIT PAY</option>
                                <option value="Cheque">CHEQUE</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label form-label-sm mb-1 fw-semibold" for="dc_dep_amount">Deposit Amount (BHD)</label>
                            <input type="number" step="0.001" min="0" id="dc_dep_amount" class="form-control form-control-sm fw-bold text-end bg-white" value="0.000" style="border-color: #4ade80;">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label form-label-sm mb-1 fw-semibold" for="dc_dep_note">Note / Remarks</label>
                            <input type="text" id="dc_dep_note" class="form-control form-control-sm bg-white" placeholder="Deposit remarks...">
                        </div>
                        <div class="col-md-4 dc-dep-cheque-field d-none">
                            <label class="form-label form-label-sm mb-1 fw-semibold" for="dc_dep_cheque_no">Cheque No.</label>
                            <input type="text" id="dc_dep_cheque_no" class="form-control form-control-sm bg-white" placeholder="Cheque No.">
                        </div>
                        <div class="col-md-4 dc-dep-cheque-field d-none">
                            <label class="form-label form-label-sm mb-1 fw-semibold" for="dc_dep_cheque_date">Cheque Date</label>
                            <input type="date" id="dc_dep_cheque_date" class="form-control form-control-sm bg-white">
                        </div>
                        <div class="col-md-4 dc-dep-cheque-field d-none">
                            <label class="form-label form-label-sm mb-1 fw-semibold" for="dc_dep_cheque_bank">Cheque Bank</label>
                            <input type="text" id="dc_dep_cheque_bank" class="form-control form-control-sm bg-white" placeholder="Bank Name">
                        </div>
                    </div>
                </fieldset>
            </div>
        </div>
        <div class="d-flex justify-content-end mt-4">
            <button class="btn btn-primary btn-next" onclick="dcWizardObj.next()">Next <i class="ri-arrow-right-line ms-1"></i></button>
        </div>
    </div>
</template>

<!-- Template for Vehicle Checklist Tab -->
<template id="dc-tpl-vehicle">
    <div id="tab-dc-vehicle-{ID}" class="content dc-vehicle-tab" data-vid="{ID}">
        <h6 class="fw-bold text-primary mb-1" style="font-size:13px;">Vehicle Details</h6>
        <div class="card mb-3" style="background-color: #f4f7ff; border: 1px solid #cfe0ff !important; font-size: 11px;">
            <div class="card-body p-2">
                <div class="d-flex">
                    <div class="me-3 d-flex flex-column align-items-center justify-content-center" style="width: 250px;">
                        {IMAGE_CONTENT}
                    </div>
                    <div class="flex-grow-1">
                        <div class="row g-1">
                            <div class="col-6 mb-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">Category</div>
                                <div class="fw-semibold text-truncate" style="font-size: 11px; line-height: 1.2;">{CATEGORY}</div>
                            </div>
                            <div class="col-6 mb-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">Model</div>
                                <div class="fw-semibold text-truncate" style="font-size: 11px; line-height: 1.2;">{MODEL}</div>
                            </div>
                            <div class="col-6 mb-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">Vehicle No</div>
                                <div class="fw-semibold text-truncate" style="font-size: 11px; line-height: 1.2;">{PLATE}</div>
                            </div>
                            <div class="col-6 mb-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">Chassis No</div>
                                <div class="fw-semibold text-truncate" style="font-size: 11px; line-height: 1.2;">{CHASSIS}</div>
                            </div>
                            <div class="col-6 mt-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">Color / Year</div>
                                <div class="fw-semibold text-truncate" style="font-size: 11px; line-height: 1.2;">{COLOR} / {YEAR}</div>
                            </div>
                            <div class="col-6 mt-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">Next Ins. / Pass.</div>
                                <div class="fw-semibold text-truncate" style="font-size: 11px; line-height: 1.2;">
                                    <span class="me-1">{INSURANCE}</span> | <span class="ms-1">{PASSING}</span>
                                </div>
                            </div>
                            <div class="col-6 mt-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">Fuel / Gear</div>
                                <div class="fw-semibold text-truncate" style="font-size: 11px; line-height: 1.2;" id="dc_v_fuel_gear_{ID}">-</div>
                            </div>
                            <div class="col-6 mt-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">Status / Maint.</div>
                                <div class="fw-semibold text-truncate" style="font-size: 11px; line-height: 1.2;" id="dc_v_status_maint_{ID}">{STATUS} / {MAINTENANCE}</div>
                            </div>
                        </div>
                        <div id="dc_v_bookings_{ID}" class="mt-2 d-none"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <h6 class="fw-bold text-primary mb-3">Vehicle Checklist & Handover</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="row g-1">
                    <div class="col-6">
                        <div class="form-check mb-2">
                            <input class="form-check-input dc-chk" type="checkbox" id="chk_tools_{ID}">
                            <label class="form-check-label" for="chk_tools_{ID}">Tools Kit</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input dc-chk" type="checkbox" id="chk_spare_{ID}">
                            <label class="form-check-label" for="chk_spare_{ID}">S. Wheel</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input dc-chk" type="checkbox" id="chk_wcup_{ID}">
                            <label class="form-check-label" for="chk_wcup_{ID}">W. Cup</label>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-check mb-2">
                            <input class="form-check-input dc-chk" type="checkbox" id="chk_radio_{ID}">
                            <label class="form-check-label" for="chk_radio_{ID}">Radio</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input dc-chk" type="checkbox" id="chk_scratches_{ID}">
                            <label class="form-check-label" for="chk_scratches_{ID}">Scratches Mark X</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input dc-chk" type="checkbox" id="chk_seats_{ID}">
                            <label class="form-check-label" for="chk_seats_{ID}">Seats Cleanness</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-floating form-floating-outline mb-3">
                    <input type="date" id="dt_contract_date_{ID}" class="form-control dc-inp" value="<?php echo date('Y-m-d') ?>">
                    <label>Contract Date</label>
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-floating form-floating-outline mb-3">
                    <input type="text" id="fuel_level_{ID}" list="dc_fuel_levels_{ID}" class="form-control dc-inp" placeholder="E - F">
                    <datalist id="dc_fuel_levels_{ID}">
                        <option value="Empty (E)">
                        <option value="1/4">
                        <option value="1/2">
                        <option value="3/4">
                        <option value="Full (F)">
                    </datalist>
                    <label>Fuel Level (E–F)</label>
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-floating form-floating-outline mb-3">
                    <input type="text" oninput="this.value=this.value.replace(/[^0-9.]/g,'')" id="km_out_{ID}" class="form-control dc-inp" value="{ODO}">
                    <label>Odometer Reading</label>
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-floating form-floating-outline mb-3">
                    <input type="datetime-local" id="dt_out_{ID}" class="form-control dc-inp" readonly tabindex="-1" style="pointer-events: none; background-color: #f4f5f7;">
                    <label>Rentout Time</label>
                </div>
            </div>
        </div>

        <h6 class="fw-bold text-primary mb-3">Customer Driver (Other Drivers)</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="input-group input-group-sm">
                    <div class="form-floating form-floating-outline">
                        <input type="text" id="cust_driver_cpr_{ID}" class="form-control dc-inp" placeholder="ID / CPR">
                        <label>Other Drivers ID/CPR</label>
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-lookup-cust-driver" data-vid="{ID}" title="Lookup Customer by CPR/Name">
                        <i class="ri-user-search-line"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-floating form-floating-outline">
                    <input type="text" id="cust_driver_{ID}" class="form-control dc-inp" placeholder="Other Driver Name">
                    <label>Other Driver Name</label>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-floating form-floating-outline">
                    <input type="text" id="cust_driver_contact_no_{ID}" class="form-control dc-inp" placeholder="Mobile">
                    <label>Mobile</label>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-floating form-floating-outline">
                    <input type="text" id="cust_driver_phone_{ID}" class="form-control dc-inp" placeholder="Phone No">
                    <label>Phone No</label>
                </div>
            </div>
            <div class="col-12 d-flex align-items-center">
                <a href="javascript:;" class="openAddCustDriverDocModal badge bg-label-primary rounded-pill p-2" data-vid="{ID}">
                    Customer Driver Documents
                </a>
                <button type="button" id="openCameraCapture_{ID}" style="display:none;" class="btn btn-sm btn-outline-info rounded-pill ms-2"><i class="ri-camera-line"></i> Camera</button>
                <input type="file" id="cameraCaptureInput_{ID}" accept="image/*" capture="environment" multiple style="display:none;">
            </div>
            <div class="col-12 mt-2">
                <ul id="contractcustdriverdocpreview_{ID}" class="list-unstyled d-flex align-items-center avatar-group mb-0"></ul>
            </div>
        </div>
        
        <div id="assign_company_driver_section_{ID}" style="display: none;">
            <h6 class="fw-bold text-primary mb-1" style="font-size:13px;">Assign Company Driver</h6>
            <div class="row g-2 mb-3">
                <div class="col-12 col-md-4">
                    <div class="form-floating form-floating-outline mb-1 h-100">
                        <div id="dropdownContainer_{ID}"></div>
                    </div>
                </div>
                <div class="col-12 col-md-8" id="company_driver_details_container_{ID}" style="display:none;">
                    <div class="p-2 rounded h-100 driverclass" style="background-color: #f4f7ff; border: 1px solid #cfe0ff;">
                        <div class="row g-1">
                            <div class="col-4 mb-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">Name</div>
                                <div class="fw-semibold text-truncate driverClasstext" style="font-size: 11px; line-height: 1.2;" id="d_name_{ID}"></div>
                            </div>
                            <div class="col-4 mb-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">Contact Number</div>
                                <div class="fw-semibold text-truncate driverClasstext" style="font-size: 11px; line-height: 1.2;" id="d_mobile_{ID}"></div>
                            </div>
                            <div class="col-4 mb-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">License Number</div>
                                <div class="fw-semibold text-truncate driverClasstext" style="font-size: 11px; line-height: 1.2;" id="d_license_no_{ID}"></div>
                            </div>
                            <div class="col-4 mb-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">Issue Place</div>
                                <div class="fw-semibold text-truncate driverClasstext" style="font-size: 11px; line-height: 1.2;" id="d_license_issue_place_{ID}"></div>
                            </div>
                            <div class="col-4 mb-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">License Issue Date</div>
                                <div class="fw-semibold text-truncate driverClasstext" style="font-size: 11px; line-height: 1.2;" id="d_licenseissueDate_{ID}"></div>
                            </div>
                            <div class="col-4 mb-1">
                                <div class="text-muted" style="font-size: 10px; line-height: 1.2;">License Expiry Date</div>
                                <div class="fw-semibold text-truncate driverClasstext" style="font-size: 11px; line-height: 1.2;" id="d_licenseexpiryDate_{ID}"></div>
                            </div>
                            <div class="col-12 mt-2" id="company_driver_docs_container_{ID}" style="display:none;">
                                <div class="text-muted mb-1" style="font-size: 10px; line-height: 1.2;">Driver Documents</div>
                                <ul id="company_driver_docs_preview_{ID}" class="list-unstyled d-flex align-items-center avatar-group mb-0"></ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-2">
            <div class="col-lg-6">
                <h6 class="fw-bold text-primary mb-2">Car Survey (OUT — تسليم للزبون)</h6>
                <div class="p-2 rounded border bg-white h-100">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <small class="text-muted">Click on the car diagram to mark scratches/damages (✕) or switch to Draw mode.</small>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-primary active" onclick="CarSurveyWidget.setMode('dc_survey_out_{ID}', 'x'); $(this).addClass('active').siblings().removeClass('active');">
                                <i class="ri-close-line me-1"></i>Mark ✕
                            </button>
                            <button type="button" class="btn btn-outline-primary" onclick="CarSurveyWidget.setMode('dc_survey_out_{ID}', 'line'); $(this).addClass('active').siblings().removeClass('active');">
                                <i class="ri-pencil-line me-1"></i>Draw
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="CarSurveyWidget.undo('dc_survey_out_{ID}')">
                                <i class="ri-arrow-go-back-line"></i> Undo
                            </button>
                            <button type="button" class="btn btn-outline-danger" onclick="CarSurveyWidget.clear('dc_survey_out_{ID}')">
                                <i class="ri-delete-bin-line"></i> Clear
                            </button>
                        </div>
                    </div>
                    <div class="text-center">
                        <canvas id="dc_survey_out_{ID}" width="360" height="220" class="border rounded" style="max-width: 100%; cursor: crosshair; touch-action: none;"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <h6 class="fw-bold text-primary mb-2">Rentout Images</h6>
                <div class="p-4 border border-dashed rounded text-center mb-2">
                    <i class="ri-camera-lens-fill text-muted" style="font-size: 2rem;"></i>
                    <p class="mb-2 text-muted">Take photos or select images to auto-upload.</p>
                    <label for="carImages_{ID}" class="btn btn-outline-primary btn-sm rounded-pill" style="cursor: pointer;">
                        <i class="ri-camera-line me-1"></i> Capture / Select Images
                    </label>
                    <input type="file" id="carImages_{ID}" class="d-none dc-car-images" data-vid="{ID}" multiple accept="image/*" capture="environment">
                </div>
                <div id="preview_{ID}" class="d-flex flex-wrap gap-2 mt-2"></div>
            </div>
        </div>
        
        <div class="d-flex justify-content-between mt-4">
            <button class="btn btn-outline-secondary btn-prev" onclick="dcWizardObj.previous()">Previous</button>
            <button class="btn btn-primary btn-next" onclick="dcWizardObj.next()">Next</button>
        </div>
    </div>
</template>

<!-- Template for Driver & Terms Tab -->
<!-- Template for Terms Tab -->
<template id="dc-tpl-terms">
    <div id="tab-dc-terms" class="content">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold text-primary mb-0">Terms & Conditions</h6>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm btn-open-contract-conditions">
                    <span class="ri-list-settings-line me-1"></span> Contract Conditions
                </button>
                <button id="dc_btn_terms_condition" class="btn btn-primary btn-sm">
                    <span class="ri-settings-3-line me-1"></span> Manage Terms
                </button>
            </div>
        </div>
        
        <div class="d-flex gap-4 mb-3 border-bottom pb-2">
            <div class="form-check">
                <input class="form-check-input" type="radio" name="dc_terms_option" id="dc_terms_default" value="default" checked>
                <label class="form-check-label fw-bold" for="dc_terms_default">
                    Default Terms
                </label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="radio" name="dc_terms_option" id="dc_terms_custom" value="custom">
                <label class="form-check-label fw-bold" for="dc_terms_custom">
                    Custom Terms
                </label>
            </div>
        </div>
        
        <!-- Selected Term Title Display -->
        <div id="dc_selected_term_display" class="border rounded p-3 bg-light" style="min-height: 80px; margin-bottom:10px;">
            <div class="d-flex align-items-center h-100">
                <i class="ri-file-text-line fs-3 text-primary me-3"></i>
                <div>
                    <div class="text-muted small fw-bold text-uppercase mb-1" id="dc_selected_term_type_label">Default Term</div>
                    <h6 class="mb-0 fw-bold" id="dc_selected_term_title_label">
                        <div class="spinner-border spinner-border-sm text-secondary" role="status"></div> Loading...
                    </h6>
                </div>
            </div>
        </div>
        
        <!-- Hidden Editor -->
        <div id="dc_custom_terms_container" style="display: none;">
            <div id="dc-full-editor-onbody"></div>
        </div>
        
        <div class="d-flex justify-content-between mt-4">
            <button class="btn btn-outline-secondary btn-prev" onclick="dcWizardObj.previous()">Previous</button>
            <button class="btn btn-primary btn-next" onclick="dcWizardObj.next()">Next</button>
        </div>
    </div>
</template>

<!-- Template for Signatures Tab -->
<template id="dc-tpl-signatures">
    <div id="tab-dc-signatures" class="content">
        <h6 class="fw-bold text-primary mb-3">Global Signatures</h6>
        <p class="text-muted small mb-4">These signatures will be applied to all generated contracts for the selected vehicles.</p>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <label class="fw-bold">Hirer Signature</label>
                <input type="text" class="form-control mb-2" id="dc_hirer_name_wizard" placeholder="Hirer Name">
                <canvas id="dc_hirerCanvas_wizard" style="width:100%; height:250px; border:1px solid #ccc; border-radius:10px; background:#fff; touch-action: none;"></canvas>
                <button class="btn btn-danger btn-sm mt-2" id="dc_btnClearHirer_wizard">Clear</button>
            </div>
            <div class="col-md-6">
                <label class="fw-bold">Delivered By Signature</label>
                <input type="text" class="form-control mb-2" id="dc_delivery_name_wizard" placeholder="Delivered By Name">
                <canvas id="dc_deliveryCanvas_wizard" style="width:100%; height:250px; border:1px solid #ccc; border-radius:10px; background:#fff; touch-action: none;"></canvas>
                <button class="btn btn-danger btn-sm mt-2" id="dc_btnClearDelivery_wizard">Clear</button>
            </div>
        </div>
        
        <div class="d-flex justify-content-between mt-4">
            <button class="btn btn-outline-secondary btn-prev" onclick="dcWizardObj.previous()">Previous</button>
        </div>
    </div>
</template>

<!-- Driver Document Slider Modal -->
<div class="modal fade" id="companyDriverDocSliderModal" tabindex="-1" style="z-index: 10075 !important;">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h5 class="modal-title text-white" id="driverDocModalTitle">Driver Documents</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-0 bg-light">
                <div id="driverDocCarousel" class="carousel slide" data-bs-ride="false">
                    <div class="carousel-inner" id="driverDocCarouselInner" style="min-height: 400px;"></div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#driverDocCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon bg-dark rounded p-2" aria-hidden="true" style="width: 2.5rem; height: 2.5rem;"></span>
                        <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#driverDocCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon bg-dark rounded p-2" aria-hidden="true" style="width: 2.5rem; height: 2.5rem;"></span>
                        <span class="visually-hidden">Next</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Contract Conditions Settings Modal -->
<div class="modal fade" id="contractConditionsModal" tabindex="-1" aria-hidden="true" style="z-index: 10080 !important;">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--brand-tint, #fcf1f4); border-bottom: 1px solid var(--brand-border-subtle, #e8b8c8);">
                <div class="d-flex align-items-center gap-2">
                    <i class="ri-list-settings-line fs-5" style="color: var(--brand-primary, #9b1838);"></i>
                    <h5 class="modal-title fw-bold mb-0" style="color: var(--brand-primary, #9b1838);">Contract Terms &amp; Conditions Configurator</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
                        <div class="flex-grow-1" style="max-width: 380px;">
                            <label class="form-label fw-semibold" for="condCompanySelect">Company</label>
                            <select id="condCompanySelect" class="form-select"></select>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span id="condCountBadge" class="badge bg-label-primary rounded-pill">0 Conditions</span>
                            <button type="button" id="btnAddContractConditionRow" class="btn btn-sm btn-outline-primary">
                                <i class="ri-add-line me-1"></i> Add Condition
                            </button>
                        </div>
                    </div>
                    <div class="form-text">
                        Configure conditions in <strong>English</strong>, <strong>Arabic</strong>, or both (leave either language blank if not needed). Use <code>{EXTRA_DAY_RATE}</code> in Value / Rate to auto-fill the daily extra rate (e.g. <code>BD 5.000/- For Day</code>).
                    </div>
                </div>

                <!-- Conditions List -->
                <div id="contractConditionsTbody" class="d-flex flex-column gap-3">
                    <div class="border rounded p-4 text-center text-muted bg-light-subtle">Loading conditions...</div>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="$('#btnAddContractConditionRow').click();">
                    <i class="ri-add-line me-1"></i> Add Condition
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" id="btnSaveContractConditions" class="btn btn-sm btn-primary">
                        <i class="ri-save-line me-1"></i> Save Conditions
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Saved Direct Contract Drafts Modal -->
<div class="modal fade" id="dcDraftsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-warning bg-opacity-25 border-bottom">
                <h5 class="modal-title fw-bold text-dark"><i class="ri-draft-line me-1"></i> Saved Draft Contracts</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>DRAFT DETAILS</th>
                                <th>CUSTOMER</th>
                                <th>VEHICLE &amp; RATE</th>
                                <th>PERIOD</th>
                                <th class="text-end">TOTAL</th>
                                <th class="text-center" style="width: 130px;">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody id="dcDraftsTableBody">
                            <tr><td colspan="7" class="text-center text-muted py-3">Loading drafts...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
