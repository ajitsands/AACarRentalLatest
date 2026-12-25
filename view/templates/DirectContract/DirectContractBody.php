<?php
// Fetch allowed companies based on user session
$loggedInCompanyId = strval($_SESSION['company_id'] ?? '1');
$userCompanyIds = [$loggedInCompanyId];
if (!empty($_SESSION['company_json'])) {
    $cArr = json_decode($_SESSION['company_json'], true);
    if (is_array($cArr)) {
        foreach ($cArr as $c) {
            if (!empty($c['ids'])) {
                $userCompanyIds[] = strval($c['ids']);
            }
        }
    }
}
$userCompanyIds = array_unique($userCompanyIds);
$allowedCompanies = [];

$pdoObj = new CommonPDOModel();
if (in_array($_SESSION['role_name'] ?? '', ['Super Admin', 'Administrator']) || ($_SESSION['role_id'] ?? 0) == 3 || ($_SESSION['role_id'] ?? 0) == 1) {
    // Super admin/admin sees all
    $sqlComp = "SELECT ids, company_name, company_code FROM tbl_company WHERE status='Active' ORDER BY ids ASC";
    $compRes = $pdoObj->ListFromTable($sqlComp);
    $allowedCompanies = json_decode($compRes, true)['data'] ?? [];
} else {
    $idListStr = implode("','", array_map('addslashes', $userCompanyIds));
    $sqlComp = "SELECT ids, company_name, company_code FROM tbl_company WHERE status='Active' AND ids IN ('{$idListStr}') ORDER BY ids ASC";
    $compRes = $pdoObj->ListFromTable($sqlComp);
    $allowedCompanies = json_decode($compRes, true)['data'] ?? [];
}

// Select the first company by default or logged in company
$defaultCompanyId = !empty($allowedCompanies) ? $allowedCompanies[0]['ids'] : $loggedInCompanyId;
$isMultiCompany = count($allowedCompanies) > 1;
?>
<div class="container-fluid px-2 mt-1">
  <div class="d-flex justify-content-end align-items-center gap-2 mb-2">
    <button type="button" id="btnDirectContractDrafts" class="btn btn-sm btn-outline-warning">
      <i class="ri-draft-line me-1"></i> Draft Contracts <span id="dcDraftCountBadge" class="badge bg-warning text-dark ms-1">0</span>
    </button>
    <button type="button" id="btnDirectContractSettings" class="btn btn-sm btn-outline-primary btn-open-contract-conditions">
      <i class="ri-settings-4-line me-1"></i> Contract Settings (Conditions)
    </button>
  </div>

  <div id="reservationWizard">
    <form onSubmit="return false">

      <!-- Section 1: Company & Customer -->
      <div id="step-booking-type" class="card shadow-xs border mb-3">
        <div class="card-header py-2 px-3 bg-light border-bottom d-flex justify-content-between align-items-center">
          <span class="fw-bold text-primary"><i class="ri-user-line me-1"></i> 1. Company &amp; Customer</span>
          <small class="text-muted">Select company and locate customer</small>
        </div>
        <div class="card-body p-3">
          <div class="row g-3">
            <div class="col-12 col-lg-5">
              <div class="card mb-3 shadow-none border">
                <div class="card-header py-2 px-3 fw-semibold bg-lighter">Registration Company</div>
                <div class="card-body p-3">
                  <select id="reservationCompanySelect" class="form-select form-select-sm" <?= !$isMultiCompany ? 'disabled' : '' ?>>
                    <?php foreach($allowedCompanies as $comp): ?>
                      <option value="<?= $comp['ids'] ?>" data-code="<?= htmlspecialchars($comp['company_code']) ?>" <?= $comp['ids'] == $defaultCompanyId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($comp['company_name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <div class="card mb-3 shadow-none border d-none">
                <div class="card-header py-2 px-3 fw-semibold">Booking Type</div>
                <div class="card-body p-3">
                  <select id="bookingTypeMain" class="form-select form-select-sm">
                    <option value="direct" selected>Direct Contract</option>
                    <option value="quotation">Against Quotation</option>
                  </select>
                </div>
              </div>

              <!-- DIRECT BOOKING SECTION -->
              <div id="directSection">
                <div class="card mb-0 shadow-none border">
                  <div class="card-header py-2 px-3 fw-semibold bg-lighter">Search Customer <span class="text-danger">*</span></div>
                  <div class="card-body p-3">
                    <div class="d-flex align-items-stretch gap-2">
                      <div class="form-floating form-floating-outline flex-grow-1">
                        <select id="selectCustomerFromSelect2" name="customer_name" class="select2 form-select" data-allow-clear="true" style="width:100%"></select>
                      </div>
                      <button type="button" id="addCustomerBtn" class="btn btn-primary d-flex align-items-center justify-content-center" title="Add New Customer">
                        <i class="ri ri-user-add-line" style="font-size:20px;"></i>
                      </button>
                    </div>
                  </div>
                </div>
              </div>

              <!-- QUOTATION SECTION -->
              <div id="quotationSection" class="d-none mt-3">
                <div class="card mb-3 shadow-none border">
                  <div class="card-header py-2 px-3 fw-semibold">Search Quotation</div>
                  <div class="card-body p-3">
                    <input type="text" class="form-control form-control-sm" id="searchQuotation" placeholder="Type quotation no">
                  </div>
                </div>
                <div class="card mb-3 shadow-none border">
                  <div class="card-header py-2 px-3 fw-semibold">Quotation List</div>
                  <div class="card-body p-2 quotation-list-scroll" id="quotationList">
                    <div class="text-muted small text-center">No quotations found</div>
                  </div>
                </div>
                <div class="card shadow-none border">
                  <div class="card-header py-2 px-3 fw-semibold">Quotation Preview</div>
                  <div class="card-body quotation-preview-scroll" id="quotationPreview">
                    <div class="text-muted small text-center">Select a quotation to preview details</div>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-12 col-lg-7">
              <!-- CUSTOMER DETAILS -->
              <div class="card mb-0 shadow-none border h-100">
                <div class="card-header py-2 px-3 fw-semibold bg-lighter">Customer Information</div>
                <div class="card-body p-3">
                  <input type="hidden" id="customer_code" name="customer_code">
                  <div class="row g-2">
                    <div class="col-12 col-md-4">
                      <label class="form-label small mb-1">ID - CPR Number <span class="text-danger">*</span></label>
                      <input type="text" class="form-control form-control-sm" id="customercprcr" placeholder="ID - CPR Number">
                    </div>
                    <div class="col-12 col-md-4">
                      <label class="form-label small mb-1">Customer Name <span class="text-danger">*</span></label>
                      <input type="text" class="form-control form-control-sm" id="customerName" placeholder="Customer Name" readonly>
                    </div>
                    <div class="col-12 col-md-4">
                      <label class="form-label small mb-1">Nationality</label>
                      <input type="text" class="form-control form-control-sm" id="customerNationality" placeholder="Nationality" readonly>
                    </div>
                    <div class="col-12 col-md-4">
                      <label class="form-label small mb-1">Licence No.</label>
                      <input type="text" class="form-control form-control-sm" id="customerLicenseNo" placeholder="Licence No." readonly>
                    </div>
                    <div class="col-12 col-md-4">
                      <label class="form-label small mb-1">Issue Place</label>
                      <input type="text" class="form-control form-control-sm" id="customerLicenseIssuePlace" placeholder="Issue Place" readonly>
                    </div>
                    <div class="col-12 col-md-4">
                      <label class="form-label small mb-1">Expire Date</label>
                      <input type="date" class="form-control form-control-sm" id="customerLicenseExpiry" readonly>
                    </div>
                    <div class="col-12 col-md-4">
                      <label class="form-label small mb-1">Mobile</label>
                      <input type="text" class="form-control form-control-sm" id="customerPhone" placeholder="Mobile">
                    </div>
                    <div class="col-12 col-md-4">
                      <label class="form-label small mb-1">Telephone</label>
                      <input type="text" class="form-control form-control-sm" id="customerTelephone" placeholder="Telephone" readonly>
                    </div>
                    <div class="col-12 col-md-4">
                      <label class="form-label small mb-1">Customer Account <span class="text-danger">*</span></label>
                      <select class="form-select form-select-sm" id="customerAccountId">
                        <option value="">Select a Customer Account</option>
                      </select>
                    </div>
                    <div class="col-12 col-md-4">
                      <label class="form-label small mb-1">Email</label>
                      <input type="email" class="form-control form-control-sm" id="customerEmail" placeholder="Email">
                    </div>
                    <div class="col-12 col-md-4">
                      <label class="form-label small mb-1">Attention</label>
                      <input type="text" class="form-control form-control-sm" id="customerAttention" placeholder="Attention">
                    </div>
                    <div class="col-12 col-md-4">
                      <label class="form-label small mb-1">Address</label>
                      <input type="text" class="form-control form-control-sm" id="customerAddress" placeholder="Address">
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Section 2: Contract Details -->
      <div id="step-booking-details" class="card shadow-xs border mb-3">
        <div class="card-header py-2 px-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="d-flex align-items-center gap-2">
            <span class="fw-bold text-primary"><i class="ri-calendar-event-line me-1"></i> 2. Contract Details</span>
            <span id="dc_duration_rule_flag" class="badge bg-label-info" style="font-size: 11px;">Enter From Date + Duration or To Date</span>
          </div>
          <span class="badge bg-primary text-white px-3 py-1 fw-bold" style="font-size: 14px;">Total: <span id="lineTotal">0.000</span> BHD</span>
        </div>
        <div class="card-body p-3">
          <input type="hidden" id="quotationRef">
          <input type="hidden" id="ModelRef" class="watch-field">

          <!-- Row 1: Vehicle & Rate Setup -->
          <div class="row g-3 mb-2">
            <div class="col-12 col-md-3">
              <label class="form-label small mb-1 fw-semibold text-primary">Car # (Quick Select)</label>
              <div class="input-group input-group-sm">
                <input type="text" id="quickCarSearch" class="form-control" placeholder="Type Car # &amp; press Enter..." autocomplete="off">
                <button class="btn btn-primary" type="button" id="btnQuickCarSearch" title="Find &amp; Select Car #">
                  <i class="ri ri-search-line"></i>
                </button>
              </div>
              <small id="quickCarFeedback" class="d-block mt-1"></small>
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label small mb-1 fw-semibold">Vehicle Model <span class="text-muted fw-normal">(Optional)</span></label>
              <div id="dropdownContainer" class="w-100"></div>
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label small mb-1 fw-semibold">Rate Type <span class="text-danger">*</span></label>
              <select class="rate_type form-control form-control-sm watch-field">
                <option value="0">Select</option>
                <option value="hour">Hourly</option>
                <option value="day">Daily</option>
                <option value="week">Weekly</option>
                <option value="month">Monthly</option>
              </select>
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label small mb-1 fw-semibold">Service <span class="text-danger">*</span></label>
              <select class="service form-control form-control-sm watch-field">
                <option value="0">Select Service</option>
                <option value="1" data-id="10">Rental Without Driver</option>
                <option value="2" data-id="0">Rental With Driver</option>
              </select>
            </div>
          </div>

          <!-- Row 2: Dates, Duration & Pricing -->
          <div class="row g-3 mb-2 p-2 rounded border" style="background-color: #f8faff; border-color: #dbeafe !important;">
            <div class="col-12 col-md-3">
              <label class="form-label small mb-1 fw-semibold">From Date <span class="text-danger">*</span> <small class="text-muted fw-normal">(Bahrain)</small></label>
              <input type="text" class="from_datetime form-control form-control-sm watch-field datetime_col bg-white" value="<?= (new DateTime('now', new DateTimeZone('Asia/Bahrain')))->format('d-m-Y H:i') ?>" placeholder="DD-MM-YYYY HH:mm" maxlength="16">
            </div>
            <div class="col-6 col-md-2">
              <label class="form-label small mb-1 fw-semibold text-primary">Duration <span class="text-danger">*</span></label>
              <input type="number" min="0" class="duration nav form-control form-control-sm fw-bold bg-white" value="0" style="border-color: #60a5fa;">
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label small mb-1 fw-semibold">To Date <span class="text-danger">*</span> <small class="text-muted fw-normal">(Auto / Editable)</small></label>
              <input type="text" class="to_datetime form-control form-control-sm watch-field datetime_col bg-white" placeholder="DD-MM-YYYY HH:mm" maxlength="16">
            </div>
            <div class="col-6 col-md-2">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label small mb-0 fw-semibold">Unit Price <span class="text-danger">*</span></label>
                <span class="min-price-text badge bg-danger" style="font-size:10px;">Min: 0.000</span>
              </div>
              <input type="number" step="0.001" min="0" class="price nav form-control form-control-sm fw-bold bg-white" value="0">
              <input type="hidden" class="minprice nav form-control">
            </div>
            <div class="col-6 col-md-2">
              <label class="form-label small mb-1 fw-semibold">VAT %</label>
              <input type="number" step="0.01" min="0" class="vat nav form-control form-control-sm bg-white" value="10">
            </div>
          </div>

          <!-- Row 3: Notes & Flagged Summary -->
          <div class="row g-3 align-items-end">
            <div class="col-12 col-md-8">
              <label class="form-label small mb-1 fw-semibold">Booking Notes</label>
              <textarea id="booking_notes" class="form-control form-control-sm" rows="1" placeholder="Booking notes if any..."></textarea>
            </div>
            <div class="col-12 col-md-4">
              <div class="d-flex align-items-center justify-content-between px-3 py-2 rounded border border-primary bg-white shadow-xs">
                <div>
                  <div class="text-muted" style="font-size: 11px;">Summary</div>
                  <div id="dc_summary_flag" class="fw-semibold text-dark" style="font-size: 12px;">-</div>
                </div>
                <div class="text-end">
                  <div class="text-uppercase text-muted fw-semibold" style="font-size: 10px;">Contract Total</div>
                  <div class="fw-bolder text-primary" style="font-size: 17px; line-height: 1.1;"><span id="lineTotalSummary">0.000</span> BHD</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Section 3: Vehicle Selection -->
      <div id="step-vehicle-selection" class="card shadow-xs border mb-3">
        <div class="card-header py-2 px-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <span class="fw-bold text-primary"><i class="ri-car-line me-1"></i> 3. Vehicle Selection</span>
            <small class="text-muted ms-2">Type Car # directly or select a model above</small>
          </div>
          <div class="input-group input-group-sm" style="max-width: 420px;">
            <input type="text" id="vehicleSearch" class="form-control" placeholder="Type Car # (e.g. 565656)..." autocomplete="off">
            <button class="btn btn-primary" type="button" id="btnSearchVehicle" title="Search by Car #">
              <i class="ri ri-search-line"></i>
            </button>
            <button class="btn btn-success d-none" type="button" id="btnCheckAvailability" data-bs-toggle="tooltip" data-bs-placement="top" title="Check Availability">
              <i class="ri ri-checkbox-circle-line"></i>
            </button>
          </div>
        </div>
        <div class="card-body p-2 vehicle-scroll">
          <div class="row g-2" id="vehicleContainer"></div>
        </div>
        <div class="card-footer py-2 px-3 bg-white d-flex justify-content-end">
          <button type="button" class="btn btn-success btn-submit d-none" id="proceedSelectedVehicles" data-permission="generate_contract_manage">Submit Reservation</button>
        </div>
      </div>

    </form>
  </div>
</div>
