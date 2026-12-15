<div class="modal fade" id="termsAndConditionModal" tabindex="-1" aria-hidden="true" style="z-index: 10075 !important;">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">

      <div class="modal-header" style="background: var(--brand-tint, #fcf1f4); border-bottom: 1px solid var(--brand-border-subtle, #e8b8c8);">
        <h5 class="modal-title d-flex align-items-center fw-bold mb-0" style="color: var(--brand-primary, #9b1838);">
          <i class="ri-file-shield-2-line me-2"></i> Contract Terms &amp; Conditions Configurator
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        <style>
            #termsAndConditionModal .ql-editor.ql-blank::before {
                font-style: normal !important;
                color: #a1acb8 !important;
                font-family: var(--bs-font-sans-serif) !important;
                font-size: 0.8125rem !important;
                padding-top: 5px;
            }
            #termsAndConditionModal .ql-editor {
                font-family: var(--bs-font-sans-serif) !important;
                min-height: 180px;
            }
            #termsAndConditionModal .ql-container {
                background: #ffffff;
                border-bottom-left-radius: 6px;
                border-bottom-right-radius: 6px;
            }
            #termsAndConditionModal .ql-toolbar {
                background: #ffffff;
                border-top-left-radius: 6px;
                border-top-right-radius: 6px;
            }
            #termsAndConditionModal #termsTable {
                table-layout: fixed;
                width: 100% !important;
                font-size: 0.8125rem;
            }
            #termsAndConditionModal #termsTable th {
                vertical-align: middle;
                white-space: nowrap;
                word-break: normal;
                padding: 0.45rem 0.4rem;
            }
            #termsAndConditionModal #termsTable td {
                vertical-align: middle;
                word-wrap: break-word;
                overflow-wrap: break-word;
            }
            #termsAndConditionModal #termsTable td.description .terms-preview-text {
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
                text-overflow: ellipsis;
                line-height: 1.35;
                max-height: 2.7em;
                color: #4b5563;
            }
        </style>
        <div class="row g-4">
            <!-- Left: Saved Terms & Conditions Templates -->
            <div class="col-12 col-lg-6">
                <div class="rounded p-3 h-100" style="border: 1px solid var(--brand-border-subtle, #e8b8c8); background: #ffffff;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-uppercase" style="color: var(--brand-primary, #9b1838);">
                            <i class="ri-list-check-2 me-1"></i> Saved Terms &amp; Conditions
                        </span>
                        <span class="text-muted small">Set default, edit, or delete</span>
                    </div>
                    <div class="table-responsive">
                        <table id="termsTable" class="table table-bordered table-hover table-sm align-middle w-100 mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 36px;" class="text-center">#</th>
                                    <th style="width: 24%;">Title</th>
                                    <th>Content</th>
                                    <th style="width: 78px;" class="text-center">Default</th>
                                    <th style="width: 68px;" class="text-center">Delete</th>
                                    <th style="width: 56px;" class="text-center">Edit</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right: Editor & Save -->
            <div class="col-12 col-lg-6">
                <div class="rounded p-3 h-100 d-flex flex-column justify-content-between" style="background: var(--brand-tint, #fcf1f4); border: 1px solid var(--brand-border-subtle, #e8b8c8);">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="small fw-bold text-uppercase" style="color: var(--brand-primary, #9b1838);">
                                <i class="ri-edit-box-line me-1"></i> Template Editor
                            </span>
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnResetTermsEditor" onclick="$('#edit_term_id').val(''); $('#t_c_name').val(''); if (typeof fullEditor !== 'undefined') { fullEditor.setText(''); }">
                                <i class="ri-add-line me-1"></i> New Template
                            </button>
                        </div>

                        <input type="hidden" id="edit_term_id" value="">
                        <div class="form-floating form-floating-outline mb-3">
                            <input class="form-control bg-white" type="text" placeholder="Enter title for the custom term..." id="t_c_name" name="t_c_name">
                            <label for="t_c_name">Template Title <span class="text-danger">*</span></label>
                        </div>

                        <label class="form-label small fw-semibold mb-1">Terms &amp; Conditions Content</label>
                        <div id="full-editor"></div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-3 pt-2 border-top">
                        <button class="btn btn-sm btn-primary waves-effect ladda-button" data-style="expand-right" id="saveTermsAndConditions" type="button">
                            <i class="ri-save-line me-1"></i> <span>Save Term</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
      </div>

      <div class="modal-footer border-top d-flex justify-content-between align-items-center">
        <span class="text-muted small">
            <i class="ri-information-line me-1"></i> Edit/write content and click <strong>Apply Selected Term</strong> to insert into the contract.
        </span>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                <i class="ri-close-line me-1"></i> Close
            </button>
            <button type="button" id="copyTCBtn" class="btn btn-primary btn-sm">
                <i class="ri-check-line me-1"></i> Apply Selected Term
            </button>
        </div>
      </div>

    </div>
  </div>
</div>