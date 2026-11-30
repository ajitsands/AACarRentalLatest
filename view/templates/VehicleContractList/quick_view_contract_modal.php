    <!-- Quick View Contract Modal -->
    <div class="modal fade" id="quickViewContractModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header text-white" style="background: linear-gradient(135deg, #1b3d94, #2563eb);">
                    <h5 class="modal-title text-white mb-0">
                        <i class="ri-file-text-line me-1"></i> Contract Details - <span id="qvAgreementNo"></span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Top Contract Meta Strip -->
                    <div class="row g-2 mb-3 p-2 rounded border bg-white align-items-center">
                        <div class="col-6 col-md-2">
                            <div class="text-muted small">Agreement Date</div>
                            <div class="fw-semibold" id="qvAgreementDate">-</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="text-muted small">Booking / Qtn No</div>
                            <div class="fw-semibold" id="qvBookingNo">-</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="text-muted small">Company</div>
                            <div class="fw-semibold" id="qvCompanyName">-</div>
                        </div>
                        <div class="col-6 col-md-2">
                            <div class="text-muted small">Replacements</div>
                            <div id="qvReplacementCountInfo"><span class="badge bg-label-secondary">0</span></div>
                        </div>
                        <div class="col-6 col-md-2">
                            <div class="text-muted small">Status</div>
                            <div id="qvStatus">-</div>
                        </div>
                    </div>

                    <!-- Modal Tabs -->
                    <ul class="nav nav-pills mb-3 p-1 rounded border" id="qvModalTabs" role="tablist" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                        <li class="nav-item flex-fill text-center" role="presentation">
                            <button class="nav-link active fw-semibold w-100 py-1" id="qv-tab-main-btn" data-bs-toggle="tab" data-bs-target="#qvTabMain" type="button" role="tab">
                                <i class="ri-file-text-line me-1"></i> Contract Details
                            </button>
                        </li>
                        <li class="nav-item flex-fill text-center" role="presentation">
                            <button class="nav-link fw-semibold w-100 py-1" id="qv-tab-repl-btn" data-bs-toggle="tab" data-bs-target="#qvTabReplacements" type="button" role="tab">
                                <i class="ri-repeat-line me-1"></i> Replacements <span id="qvReplTabBadge" class="badge bg-secondary ms-1">0</span>
                            </button>
                        </li>
                        <li class="nav-item flex-fill text-center" role="presentation">
                            <button class="nav-link fw-semibold w-100 py-1" id="qv-tab-ext-btn" data-bs-toggle="tab" data-bs-target="#qvTabExtensions" type="button" role="tab">
                                <i class="ri-calendar-event-line me-1"></i> Extensions <span id="qvExtTabBadge" class="badge bg-secondary ms-1">0</span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content p-0">
                    <div class="tab-pane fade show active" id="qvTabMain" role="tabpanel">

                    <div class="row g-3 mb-3">
                        <!-- Customer Information -->
                        <div class="col-md-6">
                            <div class="p-3 rounded border h-100" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                                <div class="fw-semibold mb-2 pb-1 border-bottom border-primary-subtle" style="color: #1b3d94;">
                                    <i class="ri-user-line me-1"></i> Customer Information
                                </div>
                                <div class="row g-2 small">
                                    <div class="col-4 text-muted">Customer Name</div>
                                    <div class="col-8 fw-semibold" id="qvCustomerName">-</div>
                                    <div class="col-4 text-muted">Customer Code</div>
                                    <div class="col-8 fw-semibold" id="qvCustomerCode">-</div>
                                    <div class="col-4 text-muted">CPR / CR No</div>
                                    <div class="col-8 fw-semibold" id="qvCustomerCpr">-</div>
                                    <div class="col-4 text-muted">Phone</div>
                                    <div class="col-8 fw-semibold" id="qvCustomerPhone">-</div>
                                    <div class="col-4 text-muted">Email</div>
                                    <div class="col-8 fw-semibold text-break" id="qvCustomerEmail">-</div>
                                </div>
                            </div>
                        </div>

                        <!-- Vehicle & Rental Period -->
                        <div class="col-md-6">
                            <div class="p-3 rounded border h-100" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                                <div class="fw-semibold mb-2 pb-1 border-bottom border-primary-subtle" style="color: #1b3d94;">
                                    <i class="ri-car-line me-1"></i> Vehicle &amp; Contract Period
                                </div>
                                <div class="row g-2 small">
                                    <div class="col-4 text-muted">Vehicle No</div>
                                    <div class="col-8 fw-semibold" id="qvVehicleNo">-</div>
                                    <div class="col-4 text-muted">Category / Model</div>
                                    <div class="col-8 fw-semibold"><span id="qvVehicleCategory">-</span> / <span id="qvVehicleModel">-</span></div>
                                    <div class="col-4 text-muted">Year / Color</div>
                                    <div class="col-8 fw-semibold"><span id="qvVehicleYear">-</span> / <span id="qvVehicleColor">-</span></div>
                                    <div class="col-4 text-muted">Chassis No</div>
                                    <div class="col-8 fw-semibold" id="qvChassisNo">-</div>
                                    <div class="col-4 text-muted">Rate Type</div>
                                    <div class="col-8 fw-semibold" id="qvRateType">-</div>
                                    <div class="col-4 text-muted">Start Date</div>
                                    <div class="col-8 fw-semibold" id="qvStartDate">-</div>
                                    <div class="col-4 text-muted">Expected Return</div>
                                    <div class="col-8 fw-semibold" id="qvEndDate">-</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Financial Breakdown -->
                    <div class="p-3 rounded border" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                        <div class="fw-semibold mb-2 pb-1 border-bottom border-primary-subtle" style="color: #1b3d94;">
                            <i class="ri-money-dollar-circle-line me-1"></i> Financial Summary
                        </div>
                        <div class="row g-2 text-center">
                            <div class="col-6 col-md-2">
                                <div class="p-2 rounded bg-white border h-100">
                                    <div class="text-muted small">Contract Total</div>
                                    <div class="fw-bold mt-1" id="qvContractTotal">0.000 BHD</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="p-2 rounded bg-white border h-100">
                                    <div class="text-muted small">Received</div>
                                    <div class="fw-bold text-success mt-1" id="qvReceivedAmt">0.000 BHD</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="p-2 rounded bg-white border h-100">
                                    <div class="text-muted small">To Collect (Excl.)</div>
                                    <div class="fw-bold mt-1" style="color: #1b3d94;" id="qvToCollectExcl">0.000 BHD</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="p-2 rounded bg-white border h-100">
                                    <div class="text-muted small">Overdue <span id="qvOverdueDays"></span></div>
                                    <div class="fw-bold text-danger mt-1" id="qvOverdueAmt">0.000 BHD</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="p-2 rounded bg-white border h-100">
                                    <div class="text-muted small">To Collect (Incl.)</div>
                                    <div class="fw-bold text-success mt-1" id="qvToCollectIncl">0.000 BHD</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="p-2 rounded bg-white border h-100">
                                    <div class="text-muted small">Total Value</div>
                                    <div class="fw-bold mt-1" style="color: #1b3d94;" id="qvTotalAmount">0.000 BHD</div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-2 small text-muted" id="qvNotes"></div>
                    </div>

                    <!-- Extended Full Contract Details (loaded via GetContractDetails) -->
                    <div id="qvFullDetailsContainer" class="mt-3">
                        <div class="row g-3 mb-3">
                            <!-- Rentout Checklist & Handover -->
                            <div class="col-md-6">
                                <div class="p-3 rounded border h-100" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                                    <div class="fw-semibold mb-2 pb-1 border-bottom border-primary-subtle" style="color: #1b3d94;">
                                        <i class="ri-checkbox-multiple-line me-1"></i> Rentout Handover &amp; Checklist (OUT)
                                    </div>
                                    <div class="row g-1 small mb-2">
                                        <div class="col-4 text-muted">KM Out</div>
                                        <div class="col-8 fw-semibold" id="qvKmOut">-</div>
                                        <div class="col-4 text-muted">Fuel Out</div>
                                        <div class="col-8 fw-semibold" id="qvFuelOut">-</div>
                                        <div class="col-4 text-muted">Rentout Time</div>
                                        <div class="col-8 fw-semibold" id="qvDtOut">-</div>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1" id="qvChecklistBadges"></div>
                                </div>
                            </div>

                            <!-- Driver Details -->
                            <div class="col-md-6">
                                <div class="p-3 rounded border h-100" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                                    <div class="fw-semibold mb-2 pb-1 border-bottom border-primary-subtle" style="color: #1b3d94;">
                                        <i class="ri-steering-2-line me-1"></i> Driver Details
                                    </div>
                                    <div class="row g-1 small">
                                        <div class="col-5 text-muted">Customer Driver</div>
                                        <div class="col-7 fw-semibold" id="qvCustDriverName">-</div>
                                        <div class="col-5 text-muted">Driver CPR / ID</div>
                                        <div class="col-7 fw-semibold" id="qvCustDriverCpr">-</div>
                                        <div class="col-5 text-muted">Driver Mobile / Phone</div>
                                        <div class="col-7 fw-semibold" id="qvCustDriverContact">-</div>
                                        <div class="col-5 text-muted">Company Driver</div>
                                        <div class="col-7 fw-semibold" id="qvCompanyDriver">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contract Ledger Details -->
                        <div class="p-3 rounded border mb-3" id="qvLedgerSection" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom border-primary-subtle flex-wrap gap-2">
                                <span class="fw-semibold" style="color: #1b3d94;"><i class="ri-book-open-line me-1"></i> Contract Ledger</span>
                                <div class="small">
                                    Debit: <strong id="qvLedDebit">0.000</strong> |
                                    Credit: <strong class="text-success" id="qvLedCredit">0.000</strong> |
                                    Balance: <strong class="text-danger" id="qvLedBalance">0.000</strong>
                                </div>
                            </div>
                            <div class="table-responsive bg-white rounded border" style="max-height: 220px; overflow-y: auto;">
                                <table class="table table-sm table-bordered table-hover align-middle mb-0" style="font-size: 12px;">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th>#</th>
                                            <th>Date</th>
                                            <th>Type</th>
                                            <th>Description</th>
                                            <th class="text-end">Debit</th>
                                            <th class="text-end">Credit</th>
                                            <th class="text-end">Balance</th>
                                        </tr>
                                    </thead>
                                    <tbody id="qvLedgerBody">
                                        <tr><td colspan="7" class="text-center text-muted py-2">Loading ledger...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Car Survey (OUT & IN) -->
                        <div class="row g-3 mb-3">
                            <div class="col-12" id="qvSurveyOutCol">
                                <div class="p-3 rounded border h-100 text-center" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                                    <div class="fw-semibold mb-2 pb-1 border-bottom border-primary-subtle text-start" style="color: #1b3d94;">
                                        <i class="ri-car-washing-line me-1"></i> Car Survey (OUT)
                                    </div>
                                    <canvas id="qvSurveyOutCanvas" width="360" height="220" class="border rounded bg-white" style="max-width: 100%;"></canvas>
                                </div>
                            </div>
                            <div class="col-md-6 d-none" id="qvSurveyInCol">
                                <div class="p-3 rounded border h-100 text-center" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                                    <div class="fw-semibold mb-2 pb-1 border-bottom border-primary-subtle text-start" style="color: #1b3d94;">
                                        <i class="ri-car-washing-line me-1"></i> Car Survey (IN - Return)
                                    </div>
                                    <canvas id="qvSurveyInCanvas" width="360" height="220" class="border rounded bg-white" style="max-width: 100%;"></canvas>
                                    <div class="mt-2 text-start">
                                        <div class="small fw-semibold text-muted mb-1">Return Checklist:</div>
                                        <div class="d-flex flex-wrap gap-1" id="qvReturnChecklistBadges"><span class="text-muted small">-</span></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Car Images (Rentout & Return) & Related Signatures -->
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="p-3 rounded border h-100" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                                    <div class="fw-semibold mb-2 pb-1 border-bottom border-primary-subtle" style="color: #1b3d94;">
                                        <i class="ri-image-line me-1"></i> Car Images
                                    </div>
                                    <div class="small fw-semibold text-muted mb-1">Rentout Car Images</div>
                                    <div id="qvRentoutImages" class="d-flex flex-wrap gap-2"><span class="text-muted small">No rentout images</span></div>
                                    <div id="qvReturnImagesWrap" class="mt-3 d-none">
                                        <div class="small fw-semibold text-muted mb-1">Return Car Images</div>
                                        <div id="qvReturnImages" class="d-flex flex-wrap gap-2"><span class="text-muted small">No return images</span></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded border h-100" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                                    <div class="fw-semibold mb-2 pb-1 border-bottom border-primary-subtle" style="color: #1b3d94;">
                                        <i class="ri-quill-pen-line me-1"></i> Related Signatures
                                    </div>
                                    <div class="row g-2 text-center small">
                                        <div class="col-6" id="qvHirerSignCol">
                                            <div class="text-muted mb-1">Hirer Signature</div>
                                            <div id="qvHirerSignBox" class="border rounded p-1 bg-white" style="min-height: 55px;">-</div>
                                            <div class="fw-semibold mt-1 text-truncate" id="qvHirerSignName">-</div>
                                            <div class="text-muted" style="font-size:10px;" id="qvHirerSignDate">-</div>
                                        </div>
                                        <div class="col-6" id="qvDeliveredSignCol">
                                            <div class="text-muted mb-1">Delivered By</div>
                                            <div id="qvDeliveredSignBox" class="border rounded p-1 bg-white" style="min-height: 55px;">-</div>
                                            <div class="fw-semibold mt-1 text-truncate" id="qvDeliveredSignName">-</div>
                                            <div class="text-muted" style="font-size:10px;" id="qvDeliveredSignDate">-</div>
                                        </div>
                                        <div class="col-4 d-none" id="qvReceiverSignCol">
                                            <div class="text-muted mb-1">Receiver (Return)</div>
                                            <div id="qvReceiverSignBox" class="border rounded p-1 bg-white" style="min-height: 55px;">-</div>
                                            <div class="fw-semibold mt-1 text-truncate" id="qvReceiverSignName">-</div>
                                            <div class="text-muted" style="font-size:10px;" id="qvReceiverSignDate">-</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    </div>
                    <div class="tab-pane fade" id="qvTabReplacements" role="tabpanel">
                        <div id="qvReplacementsContainer">
                            <div class="text-center text-muted py-4">No vehicle replacements occurred on this contract.</div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="qvTabExtensions" role="tabpanel">
                        <div class="p-3 rounded border" style="background-color: #f4f7ff; border-color: #cfe0ff !important;">
                            <div class="fw-semibold mb-2 pb-1 border-bottom border-primary-subtle" style="color: #1b3d94;">
                                <i class="ri-calendar-event-line me-1"></i> Contract Extensions
                            </div>
                            <div class="table-responsive bg-white rounded border">
                                <table class="table table-sm table-bordered table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Period (From â†’ To)</th>
                                            <th>Service &amp; Duration</th>
                                            <th class="text-end">Unit Price</th>
                                            <th class="text-end">VAT %</th>
                                            <th class="text-end">Total (BHD)</th>
                                            <th>Remarks</th>
                                            <th>Extended By</th>
                                        </tr>
                                    </thead>
                                    <tbody id="qvExtensionsBody">
                                        <tr><td colspan="8" class="text-center text-muted py-4">No extensions recorded on this contract.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <div class="d-flex gap-2">
                        <button type="button" id="qvReturnBtn" class="btn btn-outline-success btn-sm btn-return-modal" data-id="">
                            <i class="ri-roadster-line me-1"></i> Return Vehicle
                        </button>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" id="qvPrintBtn" class="btn btn-primary btn-sm">
                            <i class="ri-printer-line me-1"></i> Print Contract
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
