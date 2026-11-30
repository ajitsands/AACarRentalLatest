<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header("Location: /Logout");
    exit();
}
include ROOT_PATH . '/view/envinclude.php';
?>
<!doctype html>
<html
    lang="en"
    class="layout-navbar-fixed layout-menu-fixed layout-wide"
    dir="ltr"
    data-skin="default"
    data-bs-theme="light"
    data-assets-path="<?= $_ENV['BASE_URL'] ?>assets/"
    data-template="horizontal-menu-template-no-customizer">
<head>
    <?php include ROOT_PATH . '/view/templates/head.php'; ?>
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/select2/select2.css" />
</head>
<body>
    <div class="layout-wrapper layout-navbar-full layout-horizontal layout-without-menu">
        <div class="layout-container">
            <?php include ROOT_PATH . '/view/templates/nav.php'; ?>
            <div class="layout-page">
                <div class="content-wrapper">
                    <?php include ROOT_PATH . '/view/templates/menu.php'; ?>

                    <div class="container-fluid flex-grow-1 container-p-y">
                        <div class="row g-4">
                            <!-- Left: Sold Car Information Form -->
                            <div class="col-12 col-lg-5">
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="card-title mb-0">
                                            <i class="ri-price-tag-3-line me-1"></i> Sold Car Information
                                        </h5>
                                        <span class="badge bg-label-danger d-none" id="svEditBadge">Editing Sale</span>
                                    </div>
                                    <div class="card-body">
                                        <form id="soldVehicleForm">
                                            <input type="hidden" id="sv_sale_id" value="0">
                                            <input type="hidden" id="sv_vehicle_id" value="0">

                                            <div class="row g-3">
                                                <div class="col-12 col-md-6">
                                                    <div class="form-floating form-floating-outline">
                                                        <select id="sv_car_select" class="form-select select2" style="width:100%;">
                                                            <option value="">Select Car No.</option>
                                                        </select>
                                                        <input type="text" id="sv_car_no_readonly" class="form-control bg-light d-none" placeholder="Car No." readonly>
                                                        <label for="sv_car_select">Car No. <span class="text-danger">*</span></label>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="form-floating form-floating-outline">
                                                        <input type="date" id="sv_sale_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                                        <label for="sv_sale_date">Sale Date <span class="text-danger">*</span></label>
                                                    </div>
                                                </div>

                                                <div class="col-12 d-none" id="svVehicleBadgeBar">
                                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 rounded border bg-light">
                                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                                            <span id="svVehStatusBadge"></span>
                                                            <span id="svVehCompanyBadge"></span>
                                                        </div>
                                                        <button type="button" class="btn btn-xs btn-outline-primary" id="btnSvViewProfile">
                                                            <i class="ri-eye-line me-1"></i> Vehicle Profile
                                                        </button>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-4">
                                                    <div class="form-floating form-floating-outline">
                                                        <input type="text" id="sv_car_type" class="form-control bg-light" placeholder="Car Type" readonly>
                                                        <label for="sv_car_type">Car Type</label>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-4">
                                                    <div class="form-floating form-floating-outline">
                                                        <input type="text" id="sv_model_year" class="form-control bg-light" placeholder="Model Year" readonly>
                                                        <label for="sv_model_year">Model Year</label>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-4">
                                                    <div class="form-floating form-floating-outline">
                                                        <input type="text" id="sv_car_color" class="form-control bg-light" placeholder="Car Color" readonly>
                                                        <label for="sv_car_color">Car Color</label>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="form-floating form-floating-outline">
                                                        <input type="number" min="0" id="sv_mileage_km" class="form-control" placeholder="e.g. 85000">
                                                        <label for="sv_mileage_km">Current Mileage (km)</label>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="form-floating form-floating-outline">
                                                        <input type="text" id="sv_buyer_name" class="form-control" required placeholder="Enter buyer full name">
                                                        <label for="sv_buyer_name">Buyer Name <span class="text-danger">*</span></label>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="form-floating form-floating-outline">
                                                        <input type="text" id="sv_cpr_id" class="form-control" placeholder="Optional">
                                                        <label for="sv_cpr_id">CPR / ID Number</label>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="form-floating form-floating-outline">
                                                        <input type="text" id="sv_contact_phone" class="form-control" placeholder="Optional">
                                                        <label for="sv_contact_phone">Contact Phone</label>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="form-floating form-floating-outline">
                                                        <input type="text" id="sv_contact_mobile" class="form-control" placeholder="Optional">
                                                        <label for="sv_contact_mobile">Contact Mobile</label>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="form-floating form-floating-outline">
                                                        <input type="email" id="sv_email" class="form-control" placeholder="Optional">
                                                        <label for="sv_email">Email</label>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="input-group input-group-merge">
                                                        <div class="form-floating form-floating-outline">
                                                            <input type="number" step="0.001" min="0" id="sv_sale_amount" class="form-control fw-bold" required placeholder="0.000">
                                                            <label for="sv_sale_amount">Sale Amount <span class="text-danger">*</span></label>
                                                        </div>
                                                        <span class="input-group-text">BD</span>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <div class="form-floating form-floating-outline">
                                                        <textarea id="sv_note" class="form-control" style="height: 82px;" placeholder="Sale remarks..."></textarea>
                                                        <label for="sv_note">Note</label>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="d-flex justify-content-end gap-2 pt-3 mt-3 border-top">
                                                <button type="submit" class="btn btn-primary" id="btnSaveSale">
                                                    <i class="ri-save-line me-1"></i> Save
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary" id="btnCancelSale">
                                                    <i class="ri-close-line me-1"></i> Cancel
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Sold Vehicles List -->
                            <div class="col-12 col-lg-7">
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="card-title mb-0">
                                            <i class="ri-list-check-2 me-1"></i> Sold Vehicles List
                                        </h5>
                                        <span class="badge bg-label-primary" id="svTotalBadge">0 Sold</span>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table id="soldVehiclesTable" class="table table-hover table-sm align-middle w-100">
                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Sale Date</th>
                                                        <th>Car No / Type</th>
                                                        <th>Buyer / Contact</th>
                                                        <th class="text-end">Mileage</th>
                                                        <th class="text-end">Amount (BD)</th>
                                                        <th class="text-center">Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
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
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>

    <?php include ROOT_PATH . '/view/templates/vehicles/vehicle_profile_modal.php'; ?>
    <?php include ROOT_PATH . '/view/templates/scripts.php'; ?>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/select2/select2.js"></script>
    <script>
    (function() {
        let availableVehicles = [];
        let soldRows = [];
        let dt = null;
        let selectedSvVehicle = null;

        function esc(s) {
            return String(s || '').replace(/[&<>"']/g, ch => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[ch]));
        }

        function fmtDate(val) {
            if (!val) return '-';
            const s = String(val).substring(0, 10);
            const p = s.split('-');
            if (p.length === 3 && p[0].length === 4) {
                const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                const mIdx = parseInt(p[1], 10) - 1;
                if (mIdx >= 0 && mIdx < 12) return `${p[2]} ${months[mIdx]} ${p[0]}`;
            }
            return s;
        }

        function notify(msg, type = 'success') {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: type === 'error' ? 'error' : 'success',
                    title: msg,
                    showConfirmButton: false,
                    timer: 2600
                });
            } else {
                alert(msg);
            }
        }

        function resetForm() {
            $('#sv_sale_id').val('0');
            $('#sv_vehicle_id').val('0');
            $('#sv_car_select').removeClass('d-none').val('').trigger('change');
            if ($('#sv_car_select').data('select2')) {
                $('#sv_car_select').next('.select2-container').show();
            }
            $('#sv_car_no_readonly').addClass('d-none').val('');
            $('#sv_car_type, #sv_model_year, #sv_car_color, #sv_mileage_km, #sv_buyer_name, #sv_cpr_id, #sv_contact_phone, #sv_contact_mobile, #sv_email, #sv_sale_amount, #sv_note').val('');
            $('#sv_sale_date').val(new Date().toISOString().slice(0, 10));
            $('#svEditBadge').addClass('d-none');
            $('#svVehicleBadgeBar').addClass('d-none');
            $('#svVehStatusBadge, #svVehCompanyBadge').empty();
            selectedSvVehicle = null;
            $('#btnSaveSale').html('<i class="ri-save-line me-1"></i> Save');
        }

        function loadAvailableVehicles() {
            $.get('/SoldVehicleController', { action: 'list_available_vehicles' }, function(res) {
                if (!res || !res.status) return;
                availableVehicles = res.data || [];
                const $sel = $('#sv_car_select');
                if ($sel.data('select2')) $sel.select2('destroy');
                $sel.empty().append('<option value="">Select Car No.</option>');
                availableVehicles.forEach(v => {
                    const label = `${v.vehicle_number} - ${v.brand_name ? v.brand_name + ' ' : ''}${v.model_names || ''} (${v.vehicle_status || 'Available'})`;
                    $sel.append(`<option value="${v.ids}">${esc(label)}</option>`);
                });
                $sel.select2({ placeholder: 'Select Car No.', width: '100%' });
            }, 'json');
        }

        function loadSoldVehicles() {
            $.get('/SoldVehicleController', { action: 'list_sold_vehicles' }, function(res) {
                if (!res || !res.status) return;
                soldRows = res.data || [];
                $('#svTotalBadge').text(`${soldRows.length} Sold`);
                if (!dt) {
                    dt = $('#soldVehiclesTable').DataTable({
                        data: soldRows,
                        pageLength: 15,
                        order: [],
                        drawCallback: function() {
                            if (typeof window.applyVehicleStatusBadge === 'function') {
                                $('#soldVehiclesTable .sv-status-badge').each(function() {
                                    window.applyVehicleStatusBadge(this, 'Sale Out');
                                });
                            }
                        },
                        columns: [
                            { data: null, className: 'text-center', render: (d, t, r, m) => m.row + 1 },
                            { data: 'sale_date', className: 'text-nowrap', render: v => fmtDate(v) },
                            {
                                data: null,
                                render: r => {
                                    const compB = (typeof window.renderCompanyBadgeHtml === 'function')
                                        ? window.renderCompanyBadgeHtml(r.company_name, r.company_id, 'ms-1')
                                        : '';
                                    return `<div class="fw-bold text-danger">${esc(r.vehicle_number || '')} <span class="badge rounded-pill ms-1 sv-status-badge" style="font-size:10px;">Sale Out</span>${compB}</div><small class="text-muted">${esc(r.car_type || '')} ${r.model_year ? '(' + esc(r.model_year) + ')' : ''}</small>`;
                                }
                            },
                            {
                                data: null,
                                render: r => `<div class="fw-semibold">${esc(r.buyer_name || '')}</div><small class="text-muted">${esc(r.contact_mobile || r.contact_phone || r.cpr_id_number || '')}</small>`
                            },
                            { data: 'mileage_km', className: 'text-end', render: v => v !== null && v !== '' ? Number(v).toLocaleString() + ' km' : '-' },
                            { data: 'sale_amount', className: 'text-end fw-bold text-success', render: v => Number(v || 0).toFixed(3) },
                            {
                                data: 'ids',
                                className: 'text-center text-nowrap',
                                orderable: false,
                                render: id => `
                                    <button type="button" class="btn btn-sm btn-icon text-primary btn-sv-edit" data-id="${id}" title="Edit"><i class="ri-edit-line"></i></button>
                                    <button type="button" class="btn btn-sm btn-icon text-danger btn-sv-revert" data-id="${id}" title="Revert Sale"><i class="ri-arrow-go-back-line"></i></button>
                                `
                            }
                        ]
                    });
                } else {
                    dt.clear().rows.add(soldRows).draw();
                }
            }, 'json');
        }

        $('#sv_car_select').on('change', function() {
            const vid = parseInt($(this).val() || '0', 10);
            $('#sv_vehicle_id').val(vid);
            const v = availableVehicles.find(x => parseInt(x.ids, 10) === vid);
            if (!v) {
                selectedSvVehicle = null;
                $('#svVehicleBadgeBar').addClass('d-none');
                if (parseInt($('#sv_sale_id').val() || '0', 10) === 0) {
                    $('#sv_car_type, #sv_model_year, #sv_car_color, #sv_mileage_km').val('');
                }
                return;
            }
            selectedSvVehicle = v;
            const cType = [v.brand_name, v.model_names].filter(Boolean).join(' - ');
            $('#sv_car_type').val(cType);
            $('#sv_model_year').val(v.vehicle_year || '');
            $('#sv_car_color').val(v.vehicle_color || '');
            $('#sv_mileage_km').val(v.mileage_km || '');

            const statusHtml = (typeof window.getVehicleStatusBadgeHtml === 'function')
                ? window.getVehicleStatusBadgeHtml(v.vehicle_status || 'Available')
                : `<span class="badge bg-label-secondary">${esc(v.vehicle_status || 'Available')}</span>`;
            const compHtml = (typeof window.renderCompanyBadgeHtml === 'function')
                ? window.renderCompanyBadgeHtml(v.company_name, v.company_id)
                : '';
            $('#svVehStatusBadge').html(statusHtml);
            $('#svVehCompanyBadge').html(compHtml);
            $('#svVehicleBadgeBar').removeClass('d-none');
        });

        $(document).on('click', '#btnSvViewProfile', function() {
            const v = selectedSvVehicle;
            if (!v) return;
            let det = {};
            try { det = JSON.parse(v.other_details_json || '{}') || {}; } catch (e) {}

            $('#vpVehicleNumber, #vpVehicleNumBody').text(v.vehicle_number || '-');
            $('#vpCategory').text(v.category_name || '-');
            $('#vpBrand').text(v.brand_name || '-');
            $('#vpModel').text(v.model_names || '-');
            $('#vpChassis').text(v.chassis_number || '-');
            $('#vpYear').text(v.vehicle_year || '-');
            $('#vpColor').text(v.vehicle_color || '-');
            $('#vpFuelType').text(v.engine_type || det.vehicleFuelType || '-');
            $('#vpGearType').text(v.transmission || det.vehicleGearType || '-');
            $('#vpMileageKm').text(v.mileage_km ? (v.mileage_km + ' km') : '-');
            $('#vpBodyType').text(v.body_type || '-');
            $('#vpCapacityCc').text(v.capacity_cc || '-');
            if (typeof window.applyVehicleStatusBadge === 'function') {
                window.applyVehicleStatusBadge('#vpStatusBadge', v.vehicle_status || 'Available');
            } else {
                $('#vpStatusBadge').text(v.vehicle_status || 'Available');
            }
            $('#vpRegCompany').text(v.company_name || '-');
            $('#vpOutsourceCompany').text(v.is_outsourced === 'Yes' ? (v.outsourcing_company_name || 'Yes') : 'Own Fleet');
            const fmtD = (dStr) => (!dStr || dStr === '0000-00-00') ? 'Not Set' : fmtDate(dStr);
            $('#vpInsStart').text(fmtD(v.insurance_start_date));
            $('#vpInsEnd').text(fmtD(v.insurance_end_date));
            $('#vpPassStart').text(fmtD(v.passing_start_date));
            $('#vpPassEnd').text(fmtD(v.passing_end_date));
            $('#vpPricingList').html('<div class="text-muted small">Standard model pricing applies.</div>');
            $('#vehicleProfileModal').appendTo('body');
            new bootstrap.Modal(document.getElementById('vehicleProfileModal')).show();
        });

        $('#btnCancelSale').on('click', function() {
            resetForm();
        });

        $('#soldVehicleForm').on('submit', function(e) {
            e.preventDefault();
            const vid = parseInt($('#sv_vehicle_id').val() || '0', 10);
            if (vid <= 0) {
                notify('Please select a Car No.', 'error');
                return;
            }
            const payload = {
                action: 'save_sale',
                ids: parseInt($('#sv_sale_id').val() || '0', 10),
                vehicle_id: vid,
                sale_date: $('#sv_sale_date').val(),
                mileage_km: $('#sv_mileage_km').val(),
                buyer_name: $.trim($('#sv_buyer_name').val()),
                cpr_id_number: $.trim($('#sv_cpr_id').val()),
                contact_phone: $.trim($('#sv_contact_phone').val()),
                contact_mobile: $.trim($('#sv_contact_mobile').val()),
                email: $.trim($('#sv_email').val()),
                sale_amount: $('#sv_sale_amount').val(),
                note: $.trim($('#sv_note').val())
            };

            $.ajax({
                url: '/SoldVehicleController',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(payload),
                success: function(res) {
                    if (res && res.status) {
                        notify(res.message || 'Saved successfully.', 'success');
                        resetForm();
                        loadAvailableVehicles();
                        loadSoldVehicles();
                    } else {
                        notify((res && res.message) || 'Failed to save.', 'error');
                    }
                },
                error: function() {
                    notify('Network error saving vehicle sale.', 'error');
                }
            });
        });

        $(document).on('click', '.btn-sv-edit', function() {
            const id = parseInt($(this).data('id'), 10);
            const r = soldRows.find(x => parseInt(x.ids, 10) === id);
            if (!r) return;

            $('#sv_sale_id').val(r.ids);
            $('#sv_vehicle_id').val(r.vehicle_id);
            if ($('#sv_car_select').data('select2')) {
                $('#sv_car_select').next('.select2-container').hide();
            }
            $('#sv_car_select').addClass('d-none');
            $('#sv_car_no_readonly').removeClass('d-none').val(r.vehicle_number || '');
            $('#sv_car_type').val(r.car_type || '');
            $('#sv_model_year').val(r.model_year || '');
            $('#sv_car_color').val(r.car_color || '');
            $('#sv_sale_date').val(String(r.sale_date || '').substring(0, 10));
            $('#sv_mileage_km').val(r.mileage_km || '');
            $('#sv_buyer_name').val(r.buyer_name || '');
            $('#sv_cpr_id').val(r.cpr_id_number || '');
            $('#sv_contact_phone').val(r.contact_phone || '');
            $('#sv_contact_mobile').val(r.contact_mobile || '');
            $('#sv_email').val(r.email || '');
            $('#sv_sale_amount').val(Number(r.sale_amount || 0).toFixed(3));
            $('#sv_note').val(r.note || '');
            $('#svEditBadge').removeClass('d-none');
            $('#btnSaveSale').text('Update');
        });

        $(document).on('click', '.btn-sv-revert', function() {
            const id = parseInt($(this).data('id'), 10);
            const doRevert = () => {
                $.ajax({
                    url: '/SoldVehicleController',
                    type: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({ action: 'delete_sale', ids: id }),
                    success: function(res) {
                        if (res && res.status) {
                            notify(res.message || 'Sale reverted.', 'success');
                            loadAvailableVehicles();
                            loadSoldVehicles();
                        } else {
                            notify((res && res.message) || 'Failed to revert sale.', 'error');
                        }
                    }
                });
            };
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Revert Vehicle Sale?',
                    text: 'This will remove the sale entry and restore the vehicle status to Available.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, revert'
                }).then(r => { if (r.isConfirmed) doRevert(); });
            } else if (confirm('Revert this sale and restore vehicle to Available?')) {
                doRevert();
            }
        });

        loadAvailableVehicles();
        loadSoldVehicles();
    })();
    </script>
</body>
</html>
