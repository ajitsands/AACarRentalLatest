<?php
$invAllowedCompanies = isset($companies) && is_array($companies) ? $companies : [];
if (empty($invAllowedCompanies) && !empty($_SESSION['company_json'])) {
    $decoded = json_decode($_SESSION['company_json'], true);
    if (is_array($decoded)) {
        $invAllowedCompanies = $decoded;
    }
}
if (empty($invAllowedCompanies) && !empty($_SESSION['company_id'])) {
    $invAllowedCompanies = [
        ['ids' => $_SESSION['company_id'], 'company_name' => $_SESSION['company_name'] ?? 'Default Company']
    ];
}
?>
<div class="modal fade" id="invoiceSettingsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--brand-tint, #fcf1f4); border-bottom: 1px solid var(--brand-border-subtle, #e8b8c8);">
                <div class="d-flex align-items-center gap-2">
                    <i class="ri-settings-3-line fs-5" style="color: var(--brand-primary, #9b1838);"></i>
                    <h5 class="modal-title fw-bold mb-0" style="color: var(--brand-primary, #9b1838);">Invoice Settings — Seal &amp; Signature</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div id="invSettingsAlert" class="alert d-none" role="alert"></div>

                <form id="invSealSignatureForm" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="save_seal_signature">
                    <input type="hidden" name="seal_image_choice" id="inv_seal_image_choice" value="">
                    <input type="hidden" name="signature_image_choice" id="inv_signature_image_choice" value="">
                    <input type="hidden" name="remove_seal" id="inv_remove_seal" value="0">
                    <input type="hidden" name="remove_signature" id="inv_remove_signature" value="0">

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="inv_settings_company_id">Company</label>
                        <select class="form-select" id="inv_settings_company_id" name="company_id">
                            <?php foreach ($invAllowedCompanies as $comp): ?>
                                <option value="<?= htmlspecialchars((string)$comp['ids']) ?>">
                                    <?= htmlspecialchars((string)$comp['company_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Upload the Company Seal and Authorized Signature for the selected company. These appear on printed Invoices &amp; Quotations.</div>
                    </div>

                    <div class="row g-3">
                        <!-- Company Seal -->
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100 bg-light-subtle">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-semibold"><i class="ri-stamp-line me-1"></i> Company Seal</span>
                                    <button type="button" class="btn btn-xs btn-outline-danger" id="invBtnClearSeal" title="Remove Seal">
                                        <i class="ri-delete-bin-line me-1"></i> Remove
                                    </button>
                                </div>
                                <div class="border rounded bg-white d-flex align-items-center justify-content-center p-2 mb-2" style="height: 120px;">
                                    <img id="invSealPreview" src="" alt="Company Seal" style="max-height: 105px; max-width: 100%; object-fit: contain; display: none;">
                                    <span id="invSealEmpty" class="text-muted small">No seal uploaded</span>
                                </div>
                                <input type="file" class="form-control form-control-sm" id="inv_seal_file" name="seal_file" accept="image/png,image/jpeg,image/webp">
                                <small class="text-muted d-block mt-1">Recommended: transparent PNG</small>
                            </div>
                        </div>

                        <!-- Authorized Signature -->
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100 bg-light-subtle">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-semibold"><i class="ri-pen-nib-line me-1"></i> Authorized Signature</span>
                                    <button type="button" class="btn btn-xs btn-outline-danger" id="invBtnClearSignature" title="Remove Signature">
                                        <i class="ri-delete-bin-line me-1"></i> Remove
                                    </button>
                                </div>
                                <div class="border rounded bg-white d-flex align-items-center justify-content-center p-2 mb-2" style="height: 120px;">
                                    <img id="invSignaturePreview" src="" alt="Authorized Signature" style="max-height: 105px; max-width: 100%; object-fit: contain; display: none;">
                                    <span id="invSignatureEmpty" class="text-muted small">No signature uploaded</span>
                                </div>
                                <input type="file" class="form-control form-control-sm" id="inv_signature_file" name="signature_file" accept="image/png,image/jpeg,image/webp">
                                <small class="text-muted d-block mt-1">Recommended: transparent PNG</small>
                            </div>
                        </div>
                    </div>

                    <!-- Editable Payment Information -->
                    <div class="border rounded p-3 mt-3 bg-light-subtle">
                        <div class="fw-semibold mb-2" style="color: var(--brand-primary, #9b1838);">
                            <i class="ri-bank-card-line me-1"></i> Payment Information (Printed on Invoice)
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small mb-1" for="inv_payment_account_name">Account Name</label>
                                <input type="text" class="form-control form-control-sm bg-white" id="inv_payment_account_name" name="payment_account_name" placeholder="Account Name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-1" for="inv_payment_account_no">A/C Number</label>
                                <input type="text" class="form-control form-control-sm bg-white" id="inv_payment_account_no" name="payment_account_no" placeholder="Account Number">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-1" for="inv_payment_bank_name">Bank Name</label>
                                <input type="text" class="form-control form-control-sm bg-white" id="inv_payment_bank_name" name="payment_bank_name" placeholder="Bank Name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-1" for="inv_payment_branch">Branch</label>
                                <input type="text" class="form-control form-control-sm bg-white" id="inv_payment_branch" name="payment_branch" placeholder="Branch">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1" for="inv_payment_iban">IBAN</label>
                                <input type="text" class="form-control form-control-sm bg-white" id="inv_payment_iban" name="payment_iban" placeholder="IBAN">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1" for="inv_payment_swift">SWIFT Code</label>
                                <input type="text" class="form-control form-control-sm bg-white" id="inv_payment_swift" name="payment_swift" placeholder="SWIFT Code">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1" for="inv_payment_email">Accounts Email</label>
                                <input type="email" class="form-control form-control-sm bg-white" id="inv_payment_email" name="payment_email" placeholder="accounts@company.com">
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer d-flex justify-content-between">
                <a href="/PrintFormatMaster" target="_blank" class="btn btn-sm btn-outline-secondary">
                    <i class="ri-printer-line me-1"></i> Full Header/Footer &amp; Theme Settings
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-sm btn-primary" id="invBtnSaveSealSignature">
                        <i class="ri-save-line me-1"></i> Save Seal &amp; Signature
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = <?= json_encode($_ENV['BASE_URL'] ?? '/') ?>;

    function showInvSettingsAlert(type, msg) {
        const el = document.getElementById('invSettingsAlert');
        if (!el) return;
        el.className = 'alert alert-' + type;
        el.textContent = msg;
        el.classList.remove('d-none');
    }

    function hideInvSettingsAlert() {
        const el = document.getElementById('invSettingsAlert');
        if (el) el.classList.add('d-none');
    }

    function applyPaymentDefaults(compId, d) {
        const isClass = String(compId) === '2';
        const data = d || {};
        const pick = (val, def) => (val !== undefined && val !== null && String(val).trim() !== '') ? String(val) : def;

        document.getElementById('inv_payment_account_name').value = pick(data.payment_account_name, isClass ? 'CLASS RENTAL CAR' : 'AA CAR RENTAL');
        document.getElementById('inv_payment_account_no').value   = pick(data.payment_account_no,   isClass ? '' : '0010 578804 001');
        document.getElementById('inv_payment_bank_name').value    = pick(data.payment_bank_name,    isClass ? '' : 'AHLI UNITED BANK');
        document.getElementById('inv_payment_branch').value       = pick(data.payment_branch,       isClass ? '' : 'SEEF DISTRICT');
        document.getElementById('inv_payment_iban').value         = pick(data.payment_iban,         isClass ? '' : 'BH28AUBB00010578804001');
        document.getElementById('inv_payment_swift').value        = pick(data.payment_swift,        isClass ? '' : 'AUBBB HBM');
        document.getElementById('inv_payment_email').value        = pick(data.payment_email,        isClass ? '' : 'info@aarental.com');
    }

    function loadInvCompanySealSignature(compId) {
        hideInvSettingsAlert();
        document.getElementById('inv_seal_file').value = '';
        document.getElementById('inv_signature_file').value = '';
        document.getElementById('inv_remove_seal').value = '0';
        document.getElementById('inv_remove_signature').value = '0';
        applyPaymentDefaults(compId, {});

        fetch('/PrintFormatMasterController?action=get_settings&company_id=' + encodeURIComponent(compId))
            .then(r => r.json())
            .then(res => {
                if (res.status === 'success' && res.data) {
                    const d = res.data;
                    document.getElementById('inv_seal_image_choice').value = d.seal_image || '';
                    document.getElementById('inv_signature_image_choice').value = d.signature_image || '';

                    const sealImg = document.getElementById('invSealPreview');
                    const sealEmpty = document.getElementById('invSealEmpty');
                    if (d.seal_rel_path) {
                        sealImg.src = baseUrl + d.seal_rel_path;
                        sealImg.style.display = '';
                        sealEmpty.style.display = 'none';
                    } else {
                        sealImg.src = '';
                        sealImg.style.display = 'none';
                        sealEmpty.style.display = '';
                    }

                    const sigImg = document.getElementById('invSignaturePreview');
                    const sigEmpty = document.getElementById('invSignatureEmpty');
                    if (d.signature_rel_path) {
                        sigImg.src = baseUrl + d.signature_rel_path;
                        sigImg.style.display = '';
                        sigEmpty.style.display = 'none';
                    } else {
                        sigImg.src = '';
                        sigImg.style.display = 'none';
                        sigEmpty.style.display = '';
                    }

                    applyPaymentDefaults(compId, d);
                }
            })
            .catch(err => showInvSettingsAlert('danger', 'Failed to load settings: ' + err.message));
    }

    const openBtn = document.getElementById('btnOpenInvoiceSettings');
    if (openBtn) {
        openBtn.addEventListener('click', function () {
            const activeComp = document.getElementById('company_id')?.value;
            const compSelect = document.getElementById('inv_settings_company_id');
            if (activeComp && compSelect) {
                compSelect.value = activeComp;
            }
            const compId = compSelect ? compSelect.value : '1';
            loadInvCompanySealSignature(compId);
            const modalEl = document.getElementById('invoiceSettingsModal');
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        });
    }

    document.getElementById('inv_settings_company_id')?.addEventListener('change', function () {
        loadInvCompanySealSignature(this.value);
    });

    document.getElementById('inv_seal_file')?.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            document.getElementById('inv_remove_seal').value = '0';
            const reader = new FileReader();
            reader.onload = function (e) {
                const img = document.getElementById('invSealPreview');
                img.src = e.target.result;
                img.style.display = '';
                document.getElementById('invSealEmpty').style.display = 'none';
            };
            reader.readAsDataURL(this.files[0]);
        }
    });

    document.getElementById('inv_signature_file')?.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            document.getElementById('inv_remove_signature').value = '0';
            const reader = new FileReader();
            reader.onload = function (e) {
                const img = document.getElementById('invSignaturePreview');
                img.src = e.target.result;
                img.style.display = '';
                document.getElementById('invSignatureEmpty').style.display = 'none';
            };
            reader.readAsDataURL(this.files[0]);
        }
    });

    document.getElementById('invBtnClearSeal')?.addEventListener('click', function () {
        document.getElementById('inv_seal_file').value = '';
        document.getElementById('inv_seal_image_choice').value = '';
        document.getElementById('inv_remove_seal').value = '1';
        const img = document.getElementById('invSealPreview');
        img.src = '';
        img.style.display = 'none';
        document.getElementById('invSealEmpty').style.display = '';
    });

    document.getElementById('invBtnClearSignature')?.addEventListener('click', function () {
        document.getElementById('inv_signature_file').value = '';
        document.getElementById('inv_signature_image_choice').value = '';
        document.getElementById('inv_remove_signature').value = '1';
        const img = document.getElementById('invSignaturePreview');
        img.src = '';
        img.style.display = 'none';
        document.getElementById('invSignatureEmpty').style.display = '';
    });

    document.getElementById('invBtnSaveSealSignature')?.addEventListener('click', function () {
        const btn = this;
        btn.disabled = true;
        const formData = new FormData(document.getElementById('invSealSignatureForm'));

        fetch('/PrintFormatMasterController', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(res => {
            btn.disabled = false;
            if (res.status === 'success') {
                if (res.data) {
                    document.getElementById('inv_seal_image_choice').value = res.data.seal_image || '';
                    document.getElementById('inv_signature_image_choice').value = res.data.signature_image || '';
                    document.getElementById('inv_remove_seal').value = '0';
                    document.getElementById('inv_remove_signature').value = '0';
                }
                showInvSettingsAlert('success', res.message || 'Seal & Signature saved successfully.');
            } else {
                showInvSettingsAlert('danger', res.message || 'Failed to save Seal & Signature.');
            }
        })
        .catch(err => {
            btn.disabled = false;
            showInvSettingsAlert('danger', 'Error saving settings: ' + err.message);
        });
    });
});
</script>
