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
<div class="container-fluid px-2 mt-1 pb-4">
  <form onSubmit="return false" id="singlePageReservationForm">

    <!-- SECTION 1: Company, Customer, Booking Type & Customer Info -->
    <div class="row g-3">
      <div class="col-12 col-lg-5">
        <div class="card shadow-sm border h-100">
          <div class="card-header py-2 fw-semibold">1. Company, Customer &amp; Booking Type</div>
          <div class="card-body py-3">
            <div class="mb-2">
              <label class="form-label small fw-semibold mb-1">Registration Company</label>
              <select id="reservationCompanySelect" class="form-select form-select-sm" <?= !$isMultiCompany ? 'disabled' : '' ?>>
                <?php foreach($allowedCompanies as $comp): ?>
                  <option value="<?= $comp['ids'] ?>" data-code="<?= htmlspecialchars($comp['company_code']) ?>" <?= $comp['ids'] == $defaultCompanyId ? 'selected' : '' ?>>
                    <?= htmlspecialchars($comp['company_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div id="directSection" class="mb-2">
              <label class="form-label small fw-semibold mb-1">Search Customer</label>
              <div class="d-flex align-items-stretch gap-2">
                <div class="flex-grow-1" style="min-width: 0;">
                  <select id="selectCustomerFromSelect2" name="customer_name" class="select2 form-select form-select-sm" data-allow-clear="true" style="width:100%"></select>
                </div>
                <button type="button" id="addCustomerBtn" class="btn btn-sm btn-primary d-flex align-items-center justify-content-center px-2" title="Add New Customer">
                  <i class="ri ri-user-add-line"></i>
                </button>
              </div>
            </div>

            <div class="mb-2">
              <label class="form-label small fw-semibold mb-1">Booking Type</label>
              <select id="bookingTypeMain" class="form-select form-select-sm">
                <option value="direct" selected>Direct Booking</option>
                <option value="quotation">Against Quotation</option>
              </select>
            </div>

            <!-- APPROVED QUOTATION SECTION -->
            <div id="quotationSection" class="d-none border-top pt-2 mt-2">
              <label class="form-label small fw-semibold mb-1">Approved Quotation</label>
              <div class="d-flex align-items-stretch gap-2 mb-2">
                <div class="flex-grow-1" style="min-width: 0;">
                  <select id="approvedQuotationSelect" class="select2 form-select form-select-sm" data-allow-clear="true" style="width: 100%;">
                    <option value="">Select Approved Quotation...</option>
                  </select>
                </div>
                <button type="button" id="btnViewQuotationDetails" class="btn btn-sm btn-primary text-nowrap" disabled title="View Quotation Line Items">
                  <i class="ri-eye-line me-1"></i> View Details
                </button>
              </div>
              <div class="p-2 rounded border bg-light-subtle small" id="quotationPreview">
                <div class="text-muted text-center">Select an approved quotation and click View Details to load a line item</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-lg-7">
        <div class="card shadow-sm border h-100">
          <div class="card-header py-2 fw-semibold">Customer Information</div>
          <div class="card-body py-3">
            <input type="hidden" id="customer_code" name="customer_code">
            <div class="row g-2">
              <div class="col-12 col-md-4">
                <label class="form-label small mb-1">ID - CPR Number <span class="text-danger">*</span></label>
                <input type="text" class="form-control form-control-sm" id="customercprcr" placeholder="ID - CPR Number">
              </div>
              <div class="col-12 col-md-4">
                <label class="form-label small mb-1">Customer Name</label>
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
                <label class="form-label small mb-1">Email</label>
                <input type="email" class="form-control form-control-sm" id="customerEmail" placeholder="Email">
              </div>
              <div class="col-12 col-md-4">
                <label class="form-label small mb-1">Customer Account <span class="text-danger">*</span></label>
                <select class="form-select form-select-sm" id="customerAccountId">
                  <option value="">Select a Customer Account</option>
                </select>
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

    <!-- SECTION 2: Booking Details -->
    <div class="card shadow-sm border mt-3">
      <div class="card-header py-2 fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
          <span>2. Booking Details (Dates, Model &amp; Pricing)</span>
          <span id="res_duration_rule_flag" class="badge bg-label-info" style="font-size: 11px;">Enter From Date + Duration or To Date</span>
        </div>
        <span class="badge bg-primary text-white px-3 py-1 fw-bold" style="font-size: 14px;">Total: <span id="lineTotal">0.000</span> BHD</span>
      </div>
      <div class="card-body py-3">
        <input type="hidden" id="quotationRef">
        <input type="hidden" id="ModelRef" class="watch-field">

        <div class="row g-2 mb-2">
          <div class="col-12 col-md-4">
            <label class="form-label small mb-1 fw-semibold">Vehicle Model</label>
            <div id="dropdownContainer" class="w-100"></div>
          </div>
          <div class="col-6 col-md-4">
            <label class="form-label small mb-1 fw-semibold">Rate Type <span class="text-danger">*</span></label>
            <select class="rate_type form-select form-select-sm watch-field">
              <option value="0">Select</option>
              <option value="hour">Hourly</option>
              <option value="day">Daily</option>
              <option value="week">Weekly</option>
              <option value="month">Monthly</option>
            </select>
          </div>
          <div class="col-6 col-md-4">
            <label class="form-label small mb-1 fw-semibold">Service <span class="text-danger">*</span></label>
            <select class="service form-select form-select-sm watch-field">
              <option value="0">Select Service</option>
              <option value="1" data-id="10">Rental Without Driver</option>
              <option value="2" data-id="0">Rental With Driver</option>
            </select>
          </div>
        </div>

        <div class="row g-2 mb-2 p-2 rounded border" style="background-color: #f8faff; border-color: #dbeafe !important;">
          <div class="col-12 col-md-3">
            <label class="form-label small mb-1 fw-semibold">From Date <span class="text-danger">*</span></label>
            <input type="text" class="from_datetime form-control form-control-sm watch-field datetime_col bg-white" placeholder="DD-MM-YYYY HH:mm" maxlength="16">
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
              <label class="form-label small mb-0 fw-semibold">Unit Price</label>
              <span class="min-price-text badge bg-danger" style="font-size:9px;">Min: 0.000</span>
            </div>
            <input type="number" step="0.001" min="0" class="price nav form-control form-control-sm fw-bold bg-white" value="0">
            <input type="hidden" class="minprice nav form-control">
          </div>
          <div class="col-6 col-md-2">
            <label class="form-label small mb-1 fw-semibold">VAT %</label>
            <input type="number" step="0.01" min="0" class="vat nav form-control form-control-sm bg-white" value="10">
          </div>
        </div>

        <div class="row g-2">
          <div class="col-12">
            <label class="form-label small mb-1 fw-semibold">Booking Notes</label>
            <input type="text" id="booking_notes" class="form-control form-control-sm" placeholder="Booking notes if any...">
          </div>
        </div>
      </div>
    </div>

    <!-- SECTION 3: Vehicle Selection (Available & Parking Cars) -->
    <div class="card shadow-sm border mt-3">
      <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold">3. Vehicle Selection <small class="text-muted fw-normal">(Available &amp; Parking)</small></span>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <div class="input-group input-group-sm" style="width: 280px;">
            <input type="text" id="vehicleSearch" class="form-control" placeholder="Search by vehicle no...">
            <button class="btn btn-primary" type="button" id="btnSearchVehicle" title="Search Vehicle">
              <i class="ri ri-search-line"></i>
            </button>
            <button class="btn btn-success d-none" type="button" id="btnCheckAvailability" data-bs-toggle="tooltip" data-bs-placement="top" title="Check Availability">
              <i class="ri ri-checkbox-circle-line"></i>
            </button>
          </div>
          <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" id="btnShowAllAvailVehicles" title="Show all Available &amp; Parking vehicles across all models">
            <i class="ri-car-line me-1"></i> Show All Models
          </button>
          <button type="button" class="btn btn-sm btn-success btn-submit d-none" id="proceedSelectedVehicles">
            <i class="ri-check-double-line me-1"></i> Submit Reservation
          </button>
        </div>
      </div>
      <div class="card-body p-3">
        <div class="row g-2" id="vehicleContainer"></div>
      </div>
    </div>

  </form>
</div>

<!-- Approved Quotation Details & Line Items Modal -->
<div class="modal fade" id="quotationDetailsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header custom-modal-header py-3">
        <h5 class="modal-title text-white mb-0">
          <i class="ri-file-list-3-line me-2"></i>Approved Quotation Details &amp; Line Items
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="qtnModalHeaderInfo" class="p-3 rounded border bg-light-subtle mb-3"></div>
        <div class="table-responsive">
          <table class="table table-bordered table-hover table-sm align-middle mb-0" id="qtnModalItemsTable">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>Vehicle / Model</th>
                <th>Service &amp; Rate Type</th>
                <th>From Date</th>
                <th>To Date</th>
                <th class="text-end">Duration</th>
                <th class="text-end">Unit Price</th>
                <th class="text-end">VAT %</th>
                <th class="text-center" style="width: 110px;">Action</th>
              </tr>
            </thead>
            <tbody id="qtnModalItemsTbody"></tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
