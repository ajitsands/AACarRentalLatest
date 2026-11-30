<div class="modal fade" id="termsAndConditionModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center">
          <i class="ri-file-shield-2-line me-2"></i> Terms &amp; Condition Configurator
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
        </style>
        <div class="row g-4">
            <!-- Left: Saved Terms & Conditions Templates -->
            <div class="col-12 col-lg-6">
                <div class="rounded p-3 h-100" style="border: 1px solid var(--brand-border-subtle, #e8b8c8); background: #ffffff;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-uppercase" style="color: var(--brand-primary, #9b1838);">
                            <i class="ri-list-check-2 me-1"></i> Saved Terms &amp; Conditions
                        </span>
                        <span class="text-muted small">Apply directly, edit, or delete</span>
                    </div>
                    <div class="table-responsive">
                        <table id="termsTable" class="table table-bordered table-hover table-sm align-middle w-100 mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Title</th>
                                    <th>Content</th>
                                    <th>Default</th>
                                    <th>Apply</th>
                                    <th>Edit</th>
                                    <th>Delete</th>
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
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnResetTermsEditor" onclick="$('#t_c_id').val(''); $('#t_c_name').val(''); if (typeof fullEditor !== 'undefined') { fullEditor.setText(''); }">
                                <i class="ri-add-line me-1"></i> New Template
                            </button>
                        </div>

                        <input type="hidden" id="t_c_id" name="t_c_id">
                        <div class="form-floating form-floating-outline mb-3">
                            <input class="form-control bg-white" type="text" placeholder="Enter terms title" id="t_c_name" name="t_c_name">
                            <label for="t_c_name">Template Title <span class="text-danger">*</span></label>
                        </div>

                        <label class="form-label small fw-semibold mb-1">Terms &amp; Conditions Content</label>
                        <div id="full-editor"></div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-3 pt-2 border-top">
                        <button class="btn btn-sm btn-primary waves-effect" id="saveTermsAndConditions" type="button">
                            <i class="ri-save-line me-1"></i> Save Template
                        </button>
                    </div>
                </div>
            </div>
        </div>
      </div>

      <div class="modal-footer border-top d-flex justify-content-between align-items-center">
        <span class="text-muted small">
            <i class="ri-information-line me-1"></i> Click <strong>Apply</strong> on any row, or edit/write content and click <strong>Insert into Quotation</strong>.
        </span>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                <i class="ri-close-line me-1"></i> Close
            </button>
            <button type="button" id="copyTCBtn" class="btn btn-primary btn-sm">
                <i class="ri-file-transfer-line me-1"></i> Insert into Quotation
            </button>
        </div>
      </div>

    </div>
  </div>
</div>