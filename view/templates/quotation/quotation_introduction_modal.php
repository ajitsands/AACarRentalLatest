<div class="modal fade" id="QtnIntroductionModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center">
          <i class="ri-article-line me-2"></i> Introduction Configurator
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        <style>
            #QtnIntroductionModal .ql-editor.ql-blank::before {
                font-style: normal !important;
                color: #a1acb8 !important; 
                font-family: var(--bs-font-sans-serif) !important;
                font-size: 0.8125rem !important; 
                padding-top: 5px; 
            }
            #QtnIntroductionModal .ql-editor {
                font-family: var(--bs-font-sans-serif) !important;
                min-height: 180px;
            }
            #QtnIntroductionModal .ql-container {
                background: #ffffff;
                border-bottom-left-radius: 6px;
                border-bottom-right-radius: 6px;
            }
            #QtnIntroductionModal .ql-toolbar {
                background: #ffffff;
                border-top-left-radius: 6px;
                border-top-right-radius: 6px;
            }
        </style>
        <div class="row g-4">
            <!-- Left: Saved Introduction Templates -->
            <div class="col-12 col-lg-6">
                <div class="rounded p-3 h-100" style="border: 1px solid var(--brand-border-subtle, #e8b8c8); background: #ffffff;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-uppercase" style="color: var(--brand-primary, #9b1838);">
                            <i class="ri-list-check-2 me-1"></i> Saved Introduction Templates
                        </span>
                        <span class="text-muted small">Select &amp; edit or apply</span>
                    </div>
                    <div class="table-responsive">
                        <table id="introTable" class="table table-bordered table-hover table-sm align-middle w-100 mb-0">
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
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnResetIntroEditor" onclick="$('#int_id').val(''); $('#int_name').val(''); if (typeof fullEditorIndroduction !== 'undefined') { fullEditorIndroduction.setText(''); }">
                                <i class="ri-add-line me-1"></i> New Template
                            </button>
                        </div>

                        <input type="hidden" id="int_id" name="int_id">
                        <div class="form-floating form-floating-outline mb-3">
                            <input class="form-control bg-white" type="text" placeholder="Enter introduction title" id="int_name" name="int_name">
                            <label for="int_name">Template Title <span class="text-danger">*</span></label>
                        </div>

                        <label class="form-label small fw-semibold mb-1">Introduction Content</label>
                        <div id="full-editor-introduction"></div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-3 pt-2 border-top">
                        <button class="btn btn-sm btn-primary waves-effect" id="saveintroduction" type="button">
                            <i class="ri-save-line me-1"></i> Save Template
                        </button>
                    </div>
                </div>
            </div>
        </div>
      </div>

      <div class="modal-footer border-top d-flex justify-content-between align-items-center">
        <span class="text-muted small">
            <i class="ri-information-line me-1"></i> Edit a saved template on the left or write new content, then click <strong>Insert into Quotation</strong>.
        </span>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                <i class="ri-close-line me-1"></i> Close
            </button>
            <button type="button" id="intcopyContentBtn" class="btn btn-primary btn-sm">
                <i class="ri-file-transfer-line me-1"></i> Insert into Quotation
            </button>
        </div>
      </div>

    </div>
  </div>
</div>