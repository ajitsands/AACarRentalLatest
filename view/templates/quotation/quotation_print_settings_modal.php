<?php
$qtAllowedCompanies = [];
if (!empty($_SESSION['company_json'])) {
    $decoded = json_decode($_SESSION['company_json'], true);
    if (is_array($decoded)) {
        $qtAllowedCompanies = $decoded;
    }
}
if (empty($qtAllowedCompanies) && !empty($_SESSION['company_id'])) {
    $qtAllowedCompanies = [
        ['ids' => $_SESSION['company_id'], 'company_name' => $_SESSION['company_name'] ?? 'Default Company']
    ];
}
?>
<div class="modal fade" id="quotationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--brand-tint, #fcf1f4); border-bottom: 1px solid var(--brand-border-subtle, #e8b8c8);">
                <div class="d-flex align-items-center gap-2">
                    <i class="ri-settings-3-line fs-5" style="color: var(--brand-primary, #9b1838);"></i>
                    <h5 class="modal-title fw-bold mb-0" style="color: var(--brand-primary, #9b1838);">Quotation Settings — Seal &amp; Signature</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div id="qtSettingsAlert" class="alert d-none" role="alert"></div>

                <form id="qtSealSignatureForm" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="save_seal_signature">
                    <input type="hidden" name="seal_image_choice" id="qt_seal_image_choice" value="">
                    <input type="hidden" name="signature_image_choice" id="qt_signature_image_choice" value="">
                    <input type="hidden" name="remove_seal" id="qt_remove_seal" value="0">
                    <input type="hidden" name="remove_signature" id="qt_remove_signature" value="0">

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="qt_settings_company_id">Company</label>
                        <select class="form-select" id="qt_settings_company_id" name="company_id">
                            <?php foreach ($qtAllowedCompanies as $comp): ?>
                                <option value="<?= htmlspecialchars((string)$comp['ids']) ?>">
                                    <?= htmlspecialchars((string)$comp['company_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Upload the Company Seal and Authorized Signature for the selected company. These appear on printed quotations.</div>
                    </div>

                    <div class="row g-3">
                        <!-- Company Seal -->
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100 bg-light-subtle">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-semibold"><i class="ri-stamp-line me-1"></i> Company Seal</span>
                                    <button type="button" class="btn btn-xs btn-outline-danger" id="qtBtnClearSeal" title="Remove Seal">
                                        <i class="ri-delete-bin-line me-1"></i> Remove
                                    </button>
                                </div>
                                <div class="border rounded bg-white d-flex align-items-center justify-content-center p-2 mb-2" style="height: 120px;">
                                    <img id="qtSealPreview" src="" alt="Company Seal" style="max-height: 105px; max-width: 100%; object-fit: contain; display: none;">
                                    <span id="qtSealEmpty" class="text-muted small">No seal uploaded</span>
                                </div>
                                <input type="file" class="form-control form-control-sm" id="qt_seal_file" name="seal_file" accept="image/png,image/jpeg,image/webp">
                                <small class="text-muted d-block mt-1">Recommended: transparent PNG</small>
                            </div>
                        </div>

                        <!-- Authorized Signature -->
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100 bg-light-subtle">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-semibold"><i class="ri-pen-nib-line me-1"></i> Authorized Signature</span>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-xs btn-outline-primary" id="qtBtnDummySignature" title="Apply Dummy Signature">
                                            <i class="ri-magic-line me-1"></i> Use Dummy
                                        </button>
                                        <button type="button" class="btn btn-xs btn-outline-danger" id="qtBtnClearSignature" title="Remove Signature">
                                            <i class="ri-delete-bin-line me-1"></i> Remove
                                        </button>
                                    </div>
                                </div>
                                <div class="border rounded bg-white d-flex align-items-center justify-content-center p-2 mb-2" style="height: 120px;">
                                    <img id="qtSignaturePreview" src="" alt="Authorized Signature" style="max-height: 105px; max-width: 100%; object-fit: contain; display: none;">
                                    <span id="qtSignatureEmpty" class="text-muted small">No signature uploaded</span>
                                </div>
                                <input type="file" class="form-control form-control-sm" id="qt_signature_file" name="signature_file" accept="image/png,image/jpeg,image/webp">
                                <small class="text-muted d-block mt-1">Recommended: transparent PNG</small>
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
                    <button type="button" class="btn btn-sm btn-primary" id="qtBtnSaveSealSignature">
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

    function showQtSettingsAlert(type, msg) {
        const el = document.getElementById('qtSettingsAlert');
        if (!el) return;
        el.className = 'alert alert-' + type;
        el.textContent = msg;
        el.classList.remove('d-none');
    }

    function hideQtSettingsAlert() {
        const el = document.getElementById('qtSettingsAlert');
        if (el) el.classList.add('d-none');
    }

    function loadCompanySealSignature(compId) {
        hideQtSettingsAlert();
        document.getElementById('qt_seal_file').value = '';
        document.getElementById('qt_signature_file').value = '';
        document.getElementById('qt_remove_seal').value = '0';
        document.getElementById('qt_remove_signature').value = '0';

        fetch('/PrintFormatMasterController?action=get_settings&company_id=' + encodeURIComponent(compId))
            .then(r => r.json())
            .then(res => {
                if (res.status === 'success' && res.data) {
                    const d = res.data;
                    document.getElementById('qt_seal_image_choice').value = d.seal_image || '';
                    document.getElementById('qt_signature_image_choice').value = d.signature_image || '';

                    const sealImg = document.getElementById('qtSealPreview');
                    const sealEmpty = document.getElementById('qtSealEmpty');
                    if (d.seal_rel_path) {
                        sealImg.src = baseUrl + d.seal_rel_path;
                        sealImg.style.display = '';
                        sealEmpty.style.display = 'none';
                    } else {
                        sealImg.src = '';
                        sealImg.style.display = 'none';
                        sealEmpty.style.display = '';
                    }

                    const sigImg = document.getElementById('qtSignaturePreview');
                    const sigEmpty = document.getElementById('qtSignatureEmpty');
                    if (d.signature_rel_path) {
                        sigImg.src = baseUrl + d.signature_rel_path;
                        sigImg.style.display = '';
                        sigEmpty.style.display = 'none';
                    } else {
                        sigImg.src = '';
                        sigImg.style.display = 'none';
                        sigEmpty.style.display = '';
                    }
                }
            })
            .catch(err => showQtSettingsAlert('danger', 'Failed to load settings: ' + err.message));
    }

    const openBtn = document.getElementById('btnOpenQuotationSettings');
    if (openBtn) {
        openBtn.addEventListener('click', function () {
            const activeComp = document.getElementById('selCompany')?.value;
            const compSelect = document.getElementById('qt_settings_company_id');
            if (activeComp && compSelect) {
                compSelect.value = activeComp;
            }
            const compId = compSelect ? compSelect.value : '1';
            loadCompanySealSignature(compId);
            const modalEl = document.getElementById('quotationModal');
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        });
    }

    document.getElementById('qt_settings_company_id')?.addEventListener('change', function () {
        loadCompanySealSignature(this.value);
    });

    document.getElementById('qt_seal_file')?.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            document.getElementById('qt_remove_seal').value = '0';
            const reader = new FileReader();
            reader.onload = function (e) {
                const img = document.getElementById('qtSealPreview');
                img.src = e.target.result;
                img.style.display = '';
                document.getElementById('qtSealEmpty').style.display = 'none';
            };
            reader.readAsDataURL(this.files[0]);
        }
    });

    document.getElementById('qt_signature_file')?.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            document.getElementById('qt_remove_signature').value = '0';
            const reader = new FileReader();
            reader.onload = function (e) {
                const img = document.getElementById('qtSignaturePreview');
                img.src = e.target.result;
                img.style.display = '';
                document.getElementById('qtSignatureEmpty').style.display = 'none';
            };
            reader.readAsDataURL(this.files[0]);
        }
    });

    document.getElementById('qtBtnClearSeal')?.addEventListener('click', function () {
        document.getElementById('qt_seal_file').value = '';
        document.getElementById('qt_seal_image_choice').value = '';
        document.getElementById('qt_remove_seal').value = '1';
        const img = document.getElementById('qtSealPreview');
        img.src = '';
        img.style.display = 'none';
        document.getElementById('qtSealEmpty').style.display = '';
    });

    document.getElementById('qtBtnDummySignature')?.addEventListener('click', function () {
        const dummyPath = 'assets/img/logo/dummy_signature.png';
        document.getElementById('qt_signature_file').value = '';
        document.getElementById('qt_signature_image_choice').value = dummyPath;
        document.getElementById('qt_remove_signature').value = '0';
        const img = document.getElementById('qtSignaturePreview');
        img.src = baseUrl + dummyPath;
        img.style.display = '';
        document.getElementById('qtSignatureEmpty').style.display = 'none';
    });

    document.getElementById('qtBtnClearSignature')?.addEventListener('click', function () {
        document.getElementById('qt_signature_file').value = '';
        document.getElementById('qt_signature_image_choice').value = '';
        document.getElementById('qt_remove_signature').value = '1';
        const img = document.getElementById('qtSignaturePreview');
        img.src = '';
        img.style.display = 'none';
        document.getElementById('qtSignatureEmpty').style.display = '';
    });

    document.getElementById('qtBtnSaveSealSignature')?.addEventListener('click', function () {
        const btn = this;
        btn.disabled = true;
        const formData = new FormData(document.getElementById('qtSealSignatureForm'));

        fetch('/PrintFormatMasterController', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(res => {
            btn.disabled = false;
            if (res.status === 'success') {
                if (res.data) {
                    document.getElementById('qt_seal_image_choice').value = res.data.seal_image || '';
                    document.getElementById('qt_signature_image_choice').value = res.data.signature_image || '';
                    document.getElementById('qt_remove_seal').value = '0';
                    document.getElementById('qt_remove_signature').value = '0';
                }
                showQtSettingsAlert('success', res.message || 'Seal & Signature saved successfully.');
            } else {
                showQtSettingsAlert('danger', res.message || 'Failed to save Seal & Signature.');
            }
        })
        .catch(err => {
            btn.disabled = false;
            showQtSettingsAlert('danger', 'Error saving settings: ' + err.message);
        });
    });
});
</script>
