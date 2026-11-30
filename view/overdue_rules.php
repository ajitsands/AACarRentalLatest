<!doctype html>
<html
  lang="en"
  class="layout-navbar-fixed layout-menu-fixed layout-compact"
  dir="ltr"
  data-skin="default"
  data-bs-theme="light"
  data-assets-path="<?= $_ENV['BASE_URL'] ?>assets/"
  data-template="horizontal-menu-template-no-customizer">
<head>
  <title>Overdue Calculation Rules - AA Car Rental</title>
  <?php include ROOT_PATH . '/view/templates/head.php'; ?>
</head>
<body>
  <div class="layout-wrapper layout-navbar-full layout-horizontal layout-without-menu">
    <div class="layout-container">
      <?php include ROOT_PATH . '/view/templates/nav.php'; ?>

      <div class="layout-page">
        <div class="content-wrapper">
          <?php include ROOT_PATH . '/view/templates/menu.php'; ?>

          <div class="container-fluid flex-grow-1" style="padding-top: 12px !important;">
            <div class="row g-4">
              <!-- Summary Banner -->
              <div class="col-12">
                <div class="card border-0 shadow-sm">
                  <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                      <div>
                        <h5 class="mb-1 fw-bold text-primary">
                          <i class="ri ri-calculator-line me-2"></i>How Overdue Charges Are Calculated
                        </h5>
                        <p class="text-muted mb-0">
                          Reference guide for how overdue duration and charges are computed on the <strong>Active Contracts Dashboard</strong> and <strong>Contract Return Overdue Report</strong>.
                        </p>
                      </div>
                      <div class="d-flex gap-2">
                        <a href="/ContractReturnOverdueReport?val=<?= $this->encryption->encrypt('6,6-9') ?>" class="btn btn-outline-primary btn-sm">
                          <i class="ri ri-file-chart-line me-1"></i> Overdue Report
                        </a>
                        <a href="/ActiveContractsDashboard?val=<?= $this->encryption->encrypt('7,7-1') ?>" class="btn btn-primary btn-sm">
                          <i class="ri ri-arrow-left-line me-1"></i> Back to Active Contracts
                        </a>
                      </div>
                    </div>

                    <div class="row g-3">
                      <div class="col-md-4">
                        <div class="border rounded p-3 h-100 bg-lighter">
                          <div class="fw-bold text-dark mb-1"><i class="ri ri-calendar-event-line text-primary me-1"></i> 1. Effective Return Date</div>
                          <small class="text-muted">
                            Uses the <strong>latest extension end date/time</strong> if the contract has been extended; otherwise uses the original contract return date/time (<code>period_to</code> / <code>service_end_date_time</code>).
                          </small>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="border rounded p-3 h-100 bg-lighter">
                          <div class="fw-bold text-dark mb-1"><i class="ri ri-time-line text-warning me-1"></i> 2. Grace Period &amp; Same-Day Rule</div>
                          <small class="text-muted">
                            A uniform <strong>1-hour (3,600 seconds)</strong> grace period applies after the effective return time.<br>
                            <strong>Note:</strong> If the return time is <code>00:00:00</code> (date-only), the contract stays <span class="badge bg-label-warning">Due Today</span> until <code>23:59:59</code>, and overdue starts after <code>01:00 AM</code> the next day.
                          </small>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="border rounded p-3 h-100 bg-lighter">
                          <div class="fw-bold text-dark mb-1"><i class="ri ri-price-tag-3-line text-success me-1"></i> 3. Rate Source Priority</div>
                          <small class="text-muted">
                            <strong>Primary:</strong> Vehicle Model Pricing Configuration (<code>With Driver</code> or <code>Without Driver</code>).<br>
                            <strong>Fallback:</strong> Contract/Extension unit price formula if model pricing is not configured.
                          </small>
                        </div>
                      </div>
                    </div>

                    <div class="alert alert-info d-flex align-items-start gap-2 mt-3 mb-0">
                      <i class="ri ri-information-line fs-5 mt-1"></i>
                      <div class="small">
                        <strong>Note on Midnight (<code>00:00:00</code>) Return Dates:</strong>
                        Contracts saved with a date-only expected return (e.g., <code>26-11-2026 00:00</code>) are not charged overdue during that same calendar day. They are flagged as <strong>Due Today</strong> for the full day (grace anchor at <code>23:59:59</code>) and begin accruing overdue charges only after <code>01:00 AM</code> the next day. Contracts with a specific return time (e.g., <code>26-11-2026 14:00</code>) begin accruing overdue after <code>15:00</code>.
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Rate Type Breakdown Table -->
              <div class="col-12">
                <div class="card border-0 shadow-sm">
                  <div class="card-header border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="ri ri-list-check-2 me-2 text-primary"></i>Overdue Formula by Contract Type</h6>
                  </div>
                  <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                      <thead class="table-light">
                        <tr>
                          <th style="width: 15%;">Contract Type</th>
                          <th style="width: 15%;">Grace Period</th>
                          <th style="width: 35%;">Calculation Rule</th>
                          <th style="width: 35%;">Fallback Formula (When Model Price Not Set)</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr>
                          <td><span class="badge bg-label-info">Hourly</span></td>
                          <td>1 Hour</td>
                          <td>
                            <code>overdue_hours = ceil((now - effective_end) / 3600)</code><br>
                            <strong>Charge =</strong> <code>overdue_hours × Model Hourly Rate</code>
                          </td>
                          <td>
                            Uses contract/extension <code>unit_price</code> (or <code>formulaDaily / 24</code>).
                          </td>
                        </tr>
                        <tr>
                          <td><span class="badge bg-label-primary">Daily</span></td>
                          <td>1 Hour</td>
                          <td>
                            <code>overdue_days = ceil((now - effective_end) / 86400)</code><br>
                            <strong>Charge =</strong> <code>overdue_days × Model Daily Rate</code>
                          </td>
                          <td>
                            Uses contract/extension <code>unit_price</code> (or <code>baseAmount / duration</code>).
                          </td>
                        </tr>
                        <tr>
                          <td><span class="badge bg-label-warning">Weekly</span></td>
                          <td>1 Hour</td>
                          <td>
                            <code>completed_weeks = floor(overdue_days / 7)</code><br>
                            <code>extra_days = overdue_days % 7</code><br>
                            <strong>Charge =</strong> <code>(completed_weeks × Model Weekly Rate) + (extra_days × Model Daily Rate)</code>
                          </td>
                          <td>
                            Weekly rate = <code>unit_price</code> (or <code>formulaDaily × 7</code>);<br>
                            Daily rate = <code>unit_price / 7</code>.
                          </td>
                        </tr>
                        <tr>
                          <td><span class="badge bg-label-success">Monthly</span></td>
                          <td>1 Hour</td>
                          <td>
                            Uses calendar difference between effective return date and current time:<br>
                            <code>completed_months</code> (full calendar months) + <code>extra_days</code> (remaining days, rounded up for partial day).<br>
                            <strong>Charge =</strong> <code>(completed_months × Model Monthly Rate) + (extra_days × Model Daily Rate)</code>
                          </td>
                          <td>
                            Monthly rate = <code>unit_price</code> (or <code>formulaDaily × 30</code>);<br>
                            Daily rate = <code>unit_price / 30</code>.
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>

              <!-- Worked Examples -->
              <div class="col-12">
                <div class="card border-0 shadow-sm">
                  <div class="card-header border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="ri ri-lightbulb-line me-2 text-warning"></i>Worked Examples</h6>
                  </div>
                  <div class="card-body">
                    <div class="row g-3">
                      <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                          <div class="fw-bold mb-1">Monthly Contract (1 Month + 4 Days Late)</div>
                          <p class="small text-muted mb-0">
                            Model Monthly = <code>150.000 BHD</code>, Model Daily = <code>8.000 BHD</code>.<br>
                            Overdue = <code>(1 × 150.000) + (4 × 8.000) = <strong>182.000 BHD</strong></code>.
                          </p>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                          <div class="fw-bold mb-1">Weekly Contract (10 Days Late)</div>
                          <p class="small text-muted mb-0">
                            Model Weekly = <code>45.000 BHD</code>, Model Daily = <code>8.000 BHD</code>.<br>
                            10 days = 1 week + 3 days.<br>
                            Overdue = <code>(1 × 45.000) + (3 × 8.000) = <strong>69.000 BHD</strong></code>.
                          </p>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                          <div class="fw-bold mb-1">Hourly Contract (3 Hours Late)</div>
                          <p class="small text-muted mb-0">
                            Model Hourly = <code>3.000 BHD</code>.<br>
                            Past 1-hour grace period → 3 overdue hours.<br>
                            Overdue = <code>3 × 3.000 = <strong>9.000 BHD</strong></code>.
                          </p>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Unbilled Contracts Logic & Rules -->
              <div class="col-12">
                <div class="card border-0 shadow-sm">
                  <div class="card-header border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="ri-file-warning-line me-2 text-primary"></i>Unbilled Contracts Logic &amp; Rules</h6>
                  </div>
                  <div class="card-body">
                    <div class="row g-3">
                      <div class="col-md-4">
                        <div class="p-3 rounded h-100" style="background: var(--brand-tint, #fcf1f4); border: 1px solid var(--brand-border-subtle, #e8b8c8);">
                          <h6 class="fw-bold mb-2" style="color: var(--brand-primary, #9b1838);">
                            <i class="ri-calendar-check-line me-1"></i> 1. As On Date &amp; Eligible Contracts
                          </h6>
                          <ul class="mb-0 small ps-3">
                            <li><strong>As On Date Presets:</strong> Defaults to <code>As On Today</code> (<code>1st of Current Month &rarr; Today</code>) so only accrued unbilled days up to today are flagged. Also supports <code>Full Current Month</code>, <code>Last Month</code>, <code>Year-to-Date</code>, and <code>Custom Range</code>.</li>
                            <li><strong>Contract Status Filter:</strong> Supports <code>All</code> (excludes <code>Cancelled</code>), <code>Rentout</code> (includes <code>Rentout</code> &amp; <code>Extended</code>), and <code>Closed</code>.</li>
                            <li><strong>Active / Extended Period:</strong> Includes contracts whose base rental period or extension (<code>tbl_vehicle_contract_extensions</code>) overlaps the selected date range.</li>
                            <li><strong>Effective End Date:</strong> For <code>Returned</code> or <code>Closed</code> contracts, uses <code>return_date</code> (when recorded) instead of scheduled end date so earlier-returned contracts are not flagged in later periods.</li>
                          </ul>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="p-3 rounded h-100 border bg-light-subtle">
                          <h6 class="fw-bold mb-2 text-success">
                            <i class="ri-file-check-line me-1"></i> 2. Billed vs Unbilled Check (Monthly Billing Cycle Safe)
                          </h6>
                          <ul class="mb-0 small ps-3">
                            <li><strong>Finalized Invoices Only:</strong> Checks <code>invoices</code> where <code>COALESCE(draft, 'No') = 'No'</code> (draft invoices do <em>not</em> mark a contract as billed).</li>
                            <li><strong>Full Period Day Coverage:</strong> Calculates the contract's active window inside the selected range (<code>GREATEST(Contract Start, From Date)</code> to <code>LEAST(Effective End, As On Date)</code>). A contract is hidden <em>only</em> when finalized invoice line items (<code>period_from</code> &rarr; <code>period_to</code>) cover <strong>100% of those days</strong>.</li>
                            <li><strong>Mid-Month Billing Cycles:</strong> If a contract is billed from 15 Jan &ndash; 14 Feb and you check February, the remaining days (15 Feb &ndash; 28 Feb) are still unbilled, so the contract <strong>remains listed</strong> with its <code>Billed upto</code> date until the next cycle is invoiced.</li>
                          </ul>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="p-3 rounded h-100 border bg-light-subtle">
                          <h6 class="fw-bold mb-2 text-primary">
                            <i class="ri-building-line me-1"></i> 3. Company Privilege &amp; Quick Actions
                          </h6>
                          <ul class="mb-0 small ps-3">
                            <li><strong>Company Scope:</strong> Filtered by the selected <strong>Company</strong> dropdown and always restricted to the companies permitted in your user profile (<code>$_SESSION['company_json']</code>).</li>
                            <li><strong>Row Actions:</strong> <code>View</code> opens the full Contract Details modal (with Extensions, Replacements, Survey, Signatures &amp; Ledger), <code>Ledger</code> opens the Contract Ledger &amp; Receipts modal, <code>Invoices</code> lists all finalized invoices for the agreement (sorted by Invoice Date descending) with direct Print, and <code>Print</code> opens the Agreement PDF.</li>
                          </ul>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Fund Flow Statement Rules & Calculation Logic -->
              <div class="col-12">
                <div class="card border-0 shadow-sm">
                  <div class="card-header border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="ri-funds-line me-2 text-success"></i>Fund Flow Statement Rules &amp; Calculation Logic</h6>
                  </div>
                  <div class="card-body">
                    <div class="row g-3">
                      <div class="col-md-6">
                        <div class="p-3 rounded h-100" style="background: var(--brand-tint, #fcf1f4); border: 1px solid var(--brand-border-subtle, #e8b8c8);">
                          <h6 class="fw-bold mb-2" style="color: var(--brand-primary, #9b1838);">
                            <i class="ri-calendar-check-line me-1"></i> 1. Date &amp; Company Attribution
                          </h6>
                          <ul class="mb-0 small ps-3">
                            <li><strong>Effective Date:</strong> Cheques use <code>Cheque Date</code> (falling back to <code>Entry Date</code>); all other entries use <code>Entry Date</code>.</li>
                            <li><strong>Company Scope:</strong> Filtered by the selected Company (defaulting to your permitted companies in <code>$_SESSION['company_json']</code>), using the entry's company or its linked contract's company.</li>
                          </ul>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="p-3 rounded h-100 border bg-light-subtle">
                          <h6 class="fw-bold mb-2 text-success">
                            <i class="ri-arrow-down-circle-line me-1"></i> 2. Inflows &amp; Receivables
                          </h6>
                          <ul class="mb-0 small ps-3">
                            <li><strong>Total Billed:</strong> Sum of all <code>Debit</code> entries in the selected date range.</li>
                            <li><strong>Realized Inflow:</strong> <code>Cash</code> + <code>Bank Transfer</code> + <code>Card / Benefit</code> + <code>Collected Cheques</code> + <code>Other</code>.</li>
                            <li><strong>Unpaid Balance (Net Receivables):</strong> <code>Total Billed &minus; Realized Inflow</code>.</li>
                            <li><strong>Expected In:</strong> <code>Unpaid Balance + Pending Cheques</code>.</li>
                          </ul>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="p-3 rounded h-100 border bg-light-subtle">
                          <h6 class="fw-bold mb-2 text-warning">
                            <i class="ri-bank-card-line me-1"></i> 3. Cheque Status Rules
                          </h6>
                          <ul class="mb-0 small ps-3">
                            <li><strong>Pending Cheques:</strong> Cheques with status <code>Pending</code> (or unset) dated within the selected range.</li>
                            <li><strong>Backdate Overdue:</strong> Pending cheques dated <em>before</em> the selected <code>From Date</code>. Click the card to Collect, Bounce, or Revoke them.</li>
                            <li><strong>Collected vs Bounced:</strong> Only <code>Collected</code> cheques count toward Realized Inflow; <code>Bounced</code> cheques are excluded and shown separately.</li>
                          </ul>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="p-3 rounded h-100 border bg-light-subtle">
                          <h6 class="fw-bold mb-2 text-danger">
                            <i class="ri-scales-3-line me-1"></i> 4. Outflows &amp; Net Cash Flow
                          </h6>
                          <ul class="mb-0 small ps-3">
                            <li><strong>Total Outflow:</strong> Finalized <code>Expense Vouchers</code> (non-draft) + <code>Approved Refunds</code> in the selected range.</li>
                            <li><strong>Net Cash Flow:</strong> <code>Realized Inflow &minus; Total Outflow</code>.</li>
                            <li><strong>Monthly Drill-Down:</strong> Click any bar in the <em>Monthly Fund Flow Timeline</em> to inspect customer-level unpaid balances and pending cheques for that month.</li>
                          </ul>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <?php include ROOT_PATH . '/view/templates/footer.php'; ?>
          <div class="content-backdrop fade"></div>
        </div>
      </div>
    </div>
  </div>
  <?php include ROOT_PATH . '/view/templates/scripts.php'; ?>
</body>
</html>
