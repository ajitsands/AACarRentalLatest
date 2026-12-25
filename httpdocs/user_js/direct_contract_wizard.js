let dcWizardObj = null;
let dcSelectedVehicles = [];
let dcCanvases = {};
let dcUploadedImages = {};
let dcCustomerDriverDocs = {};
let currentCustDriverDocVid = null;
let dcCurrentStep = 0;
let dcWizardInstance = null;

// Setup datepickers and select2 when the modal opens

function initScratchCanvas(canvasId) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return null;
    const ctx = canvas.getContext("2d");
    
    // Set actual internal dimensions to match CSS dimensions to fix mouse offset
    canvas.width = canvas.offsetWidth || canvas.clientWidth || 600;
    canvas.height = canvas.offsetHeight || canvas.clientHeight || 250;
    
    ctx.strokeStyle = "black";
    ctx.lineWidth = 3;
    ctx.lineCap = "round";
    
    let isDrawing = false;
    
    const startDrawing = (e) => {
        isDrawing = true;
        draw(e);
    };
    
    const stopDrawing = () => {
        isDrawing = false;
        ctx.beginPath();
    };
    
    const draw = (e) => {
        if (!isDrawing) return;
        const rect = canvas.getBoundingClientRect();
        let clientX = e.clientX;
        let clientY = e.clientY;
        
        if (e.touches && e.touches.length > 0) {
            clientX = e.touches[0].clientX;
            clientY = e.touches[0].clientY;
            e.preventDefault();
        }
        
        const x = clientX - rect.left;
        const y = clientY - rect.top;
        
        ctx.lineTo(x, y);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(x, y);
    };
    
    canvas.addEventListener("mousedown", startDrawing);
    canvas.addEventListener("mousemove", draw);
    canvas.addEventListener("mouseup", stopDrawing);
    canvas.addEventListener("mouseout", stopDrawing);
    
    canvas.addEventListener("touchstart", startDrawing, {passive: false});
    canvas.addEventListener("touchmove", draw, {passive: false});
    canvas.addEventListener("touchend", stopDrawing);
    
    return { canvas, ctx };
}

function clearCanvas(canvasId) {
    const canvasObj = dcCanvases[canvasId];
    if (canvasObj) {
        canvasObj.ctx.clearRect(0, 0, canvasObj.canvas.width, canvasObj.canvas.height);
    }
}

function buildDirectContractWizard(bookingDetails, vehicles) {
    dcSelectedVehicles = vehicles;
    dcCanvases = {}; // Reset canvases
    dcUploadedImages = {}; // Reset uploaded images
    if (!bookingDetails.isDraftRestore) {
        $('#dc_draft_contract_id').val('');
    }

    const isSinglePage = (bookingDetails.singlePage !== false);
    $('#dcWizard').toggleClass('dc-single-page', isSinglePage);
    if ($('#dcModalTitle').length) {
        $('#dcModalTitle').text(bookingDetails.modalTitle || 'Generate Direct Contract');
    }
    if ($('#dcModalSubtitle').length) {
        $('#dcModalSubtitle').text(bookingDetails.modalSubtitle || 'Multiple Vehicles Supported');
    }
    if ($('#btn_save_rentout_dc_contract .ladda-label').length) {
        $('#btn_save_rentout_dc_contract .ladda-label').text(bookingDetails.submitButtonText || 'Save Contract & Rentout');
    }
    
    const headerContainer = $('#dcWizardHeader');
    const contentContainer = $('#dcWizardContent');
    
    headerContainer.empty();
    contentContainer.empty();
    
    // 1. Customer & Summary Tab
    headerContainer.append(`
        <div class="step" data-target="#tab-dc-customer">
            <button type="button" class="step-trigger">
                <span class="bs-stepper-circle"><i class="ri-user-line"></i></span>
                <span class="bs-stepper-label"><span class="bs-stepper-title">Summary</span></span>
            </button>
        </div>
    `);
    
    const customerTpl = document.getElementById('dc-tpl-customer').innerHTML;
    contentContainer.append(customerTpl);
    
    // Populate customer tab (supports DirectContract DOM or bookingDetails.customerMeta)
    const cm = bookingDetails.customerMeta || {};
    $('#dc_c_name').text(bookingDetails.customerName || '-');
    $('#dc_c_code').text(bookingDetails.customerCode || '-');
    $('#dc_c_cpr').text(cm.cpr || $('#customercprcr').val() || '-');
    const accText = cm.accountName || ($('#customerAccountId').val() ? ($('#customerAccountId option:selected').text() || '-') : '-');
    $('#dc_c_account').text(accText || '-');
    $('#dc_c_nationality').text(cm.nationality || $('#customerNationality').val() || '-');
    $('#dc_c_license_no').text(cm.licenseNo || $('#customerLicenseNo').val() || '-');
    $('#dc_c_license_issue').text(cm.licenseIssue || $('#customerLicenseIssuePlace').val() || '-');
    const rawLicExp = cm.licenseExpiry || $('#customerLicenseExpiry').val() || '';
    $('#dc_c_license_exp').text(rawLicExp ? formatMyDateOnly(rawLicExp) : '-');
    $('#dc_c_mobile').text(cm.mobile || $('#customerPhone').val() || '-');
    $('#dc_c_telephone').text(cm.telephone || $('#customerTelephone').val() || '-');
    $('#dc_c_email').text(cm.email || $('#customerEmail').val() || '-');
    $('#dc_c_attention').text(cm.attention || $('#customerAttention').val() || '-');
    $('#dc_c_address').text(cm.address || $('#customerAddress').val() || '-');
    
    // Force DD-MMM-YYYY format for the modal as requested
    let sysFormat = 'DD-MMM-YYYY';
    
    function formatMyDate(dStr) {
        if(!dStr) return '-';
        // Parse with multiple common formats using dayjs
        let d = dayjs(dStr, ["YYYY-MM-DD HH:mm", "YYYY-MM-DD", "DD-MM-YYYY HH:mm", "DD-MM-YYYY", "DD-MMM-YYYY HH:mm", "DD/MM/YYYY HH:mm"], true);
        if(!d.isValid()) {
            // fallback non-strict
            d = dayjs(dStr);
        }
        if(d.isValid()) {
            console.log("formatMyDate: Parsed successfully. Input:", dStr, "sysFormat:", sysFormat, "Output:", d.format(sysFormat + ' HH:mm'));
            return d.format(sysFormat + ' HH:mm');
        }
        console.log("formatMyDate: Failed to parse.", dStr);
        return dStr;
    }

    let fDate = formatMyDate(bookingDetails.fromDate);
    let tDate = formatMyDate(bookingDetails.toDate);
    
    $('#dc_b_from_date').text(fDate);
    $('#dc_b_to_date').text(tDate);
    
    $('#dc_b_service').text(bookingDetails.service);
    $('#dc_b_duration_type').text(bookingDetails.duration + ' / ' + bookingDetails.rateType);
    $('#dc_b_unit_price').text(bookingDetails.unitPrice);
    $('#dc_b_min_price').text(bookingDetails.minPrice);
    $('#dc_b_vat_perc').text(bookingDetails.vatPerc);
    $('#dc_b_vat_amt').text(bookingDetails.vatAmt);
    $('#dc_b_total').text(bookingDetails.total);
    const grandTotal = (parseFloat(bookingDetails.total) || 0) * Math.max(vehicles.length, 1);
    $('#dc_b_grand_total').text(grandTotal.toFixed(3));
    const compText = bookingDetails.companyName || ($('#reservationCompanySelect').length ? ($('#reservationCompanySelect option:selected').text() || '-') : '-');
    $('#dc_b_company').text(compText);
    $('#dc_b_notes').text(bookingDetails.notes || '-');
    $('#dc_b_vehicles').text(vehicles.length);
    
    // Show all selected vehicles with model and plate number
    const vehicleListText = vehicles.length > 0
        ? vehicles.map(v => `${v.modelName} (${v.vehicleNumber})`).join(', ')
        : '-';
    $('#dc_b_model').text(vehicleListText);
    
    function formatMyDateOnly(dStr) {
        if(!dStr || dStr === '-') return '-';
        let d = dayjs(dStr, ["YYYY-MM-DD", "DD-MM-YYYY", "DD-MMM-YYYY", "DD/MM/YYYY"], true);
        if(!d.isValid()) {
            d = dayjs(dStr);
        }
        if(d.isValid()) {
            return d.format('DD-MMM-YYYY');
        }
        return dStr;
    }

    // 2. Vehicle Tabs
    vehicles.forEach((v, index) => {
        headerContainer.append(`<div class="line"></div>`);
        headerContainer.append(`
            <div class="step" data-target="#tab-dc-vehicle-${v.id}">
                <button type="button" class="step-trigger">
                    <span class="bs-stepper-circle"><i class="ri-car-line"></i></span>
                    <span class="bs-stepper-label"><span class="bs-stepper-title">Car ${index + 1}</span></span>
                </button>
            </div>
        `);
        
        let vehicleTpl = document.getElementById('dc-tpl-vehicle').innerHTML;
        
        let imagesArray = v.vehicleImages;
        if (typeof imagesArray === 'string') {
            try { imagesArray = JSON.parse(imagesArray); } catch(e) { imagesArray = []; }
        }
        if (!Array.isArray(imagesArray)) imagesArray = [];
        imagesArray = imagesArray.filter(img => img && img !== "default.jpg");
        
        let imageContent = '';
        if (imagesArray.length > 1) {
            let innerHtml = '';
            imagesArray.forEach((img, idx) => {
                let active = idx === 0 ? 'active' : '';
                innerHtml += `<div class="carousel-item ${active}"><img src="uploads/vehicleImages/${img}" class="img-fluid rounded mb-1 d-block w-100" style="max-height: 150px; object-fit: contain;" alt="Vehicle"></div>`;
            });
            imageContent = `
                <div id="v_carousel_${v.id}" class="carousel slide" data-bs-ride="carousel" style="width: 100%;">
                    <div class="carousel-inner">${innerHtml}</div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#v_carousel_${v.id}" data-bs-slide="prev" style="background: rgba(0,0,0,0.2); border-radius: 5px; margin: 2px;">
                        <span class="carousel-control-prev-icon" aria-hidden="true" style="width: 1.5rem; height: 1.5rem;"></span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#v_carousel_${v.id}" data-bs-slide="next" style="background: rgba(0,0,0,0.2); border-radius: 5px; margin: 2px;">
                        <span class="carousel-control-next-icon" aria-hidden="true" style="width: 1.5rem; height: 1.5rem;"></span>
                    </button>
                </div>
            `;
        } else {
            let singleImg = (imagesArray.length === 1) ? ('uploads/vehicleImages/' + imagesArray[0]) : ((v.vehicleImage && v.vehicleImage !== '' && v.vehicleImage !== 'default.jpg' && v.vehicleImage !== '[]') ? ('uploads/vehicleImages/' + v.vehicleImage) : 'uploads/vehicleImages/default.jpg');
            imageContent = `<img src="${singleImg}" id="v_image_${v.id}" alt="Vehicle" class="img-fluid rounded mb-1" style="max-height: 150px; object-fit: contain; width: 100%;" onerror="this.onerror=null;this.src='uploads/vehicleImages/default.jpg';">`;
        }

        vehicleTpl = vehicleTpl.replace(/{ID}/g, v.id)
                               .replace(/{IMAGE_CONTENT}/g, imageContent)
                               .replace(/{MODEL}/g, v.modelName || 'Unknown')
                               .replace(/{PLATE}/g, v.vehicleNumber || v.vehicleNo || 'Unknown')
                               .replace(/{CHASSIS}/g, v.chassisNumber || 'Unknown')
                               .replace(/{CATEGORY}/g, v.categoryName || 'Unknown')
                               .replace(/{ODO}/g, '')
                               .replace(/{COLOR}/g, v.vehicleColor || v.color || '-')
                               .replace(/{YEAR}/g, v.vehicleYear || v.year || '-')
                               .replace(/{INSURANCE}/g, formatMyDateOnly(v.insuranceExpiry || v.insurance_expiry_date))
                               .replace(/{PASSING}/g, formatMyDateOnly(v.passingExpiry || v.passing_expiry_date))
                               .replace(/{STATUS}/g, v.currentStatusName || '-')
                               .replace(/{MAINTENANCE}/g, '-');

                               
        contentContainer.append(vehicleTpl);

        if (window.CarSurveyWidget) {
            CarSurveyWidget.init(`dc_survey_out_${v.id}`, []);
        }

        // Fetch full vehicle profile details (Fuel, Gear, Maintenance, etc.)
        $.ajax({
            url: '/AddVehicles',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ action: 'get_vehicle_profile', vehicle_id: v.id }),
            dataType: 'json',
            success: function(res) {
                if (res && res.status && res.data) {
                    const vd = res.data;
                    let od = {};
                    if (vd.other_details_json) {
                        try { od = JSON.parse(vd.other_details_json) || {}; } catch (e) {}
                    }
                    const fuel = od.vehicleFuelType || vd.fuel_type || '-';
                    const gear = od.vehicleGearType || vd.gear_type || '-';
                    $(`#dc_v_fuel_gear_${v.id}`).text(`${fuel} / ${gear}`);
                    const st = vd.vehicle_status || v.currentStatusName || '-';
                    const maint = vd.next_maintenance_date ? formatMyDateOnly(vd.next_maintenance_date) : '-';
                    const stHtml = (typeof window.getVehicleStatusBadgeHtml === 'function' && st !== '-') ? window.getVehicleStatusBadgeHtml(st) : st;
                    $(`#dc_v_status_maint_${v.id}`).html(`${stHtml} / ${maint}`);
                }
            }
        });

        // Check & display overlapping or future bookings for this vehicle
        $.ajax({
            url: '/VehicleStatusController',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'check_vehicle_availability',
                vehicle_id: v.id,
                fromDate: bookingDetails.fromDate,
                toDate: bookingDetails.toDate
            },
            success: function(res) {
                const currentRef = (window.dcBookingContext && window.dcBookingContext.bookingRefNo) ? String(window.dcBookingContext.bookingRefNo).trim() : '';
                const filterSelf = (arr) => currentRef ? arr.filter(b => String(b.booking_no || '').trim() !== currentRef) : arr;
                const overlap = filterSelf((res && Array.isArray(res.overlapping_bookings)) ? res.overlapping_bookings : []);
                const future = filterSelf((res && Array.isArray(res.future_bookings)) ? res.future_bookings : []);
                if (overlap.length > 0 || future.length > 0) {
                    const esc = (s) => $('<div>').text(s || '').html();
                    const renderList = (arr, label, cls) => arr.length === 0 ? '' : (
                        `<div class="${cls} fw-semibold mb-1">${label}</div>` +
                        arr.map(b => `<div class="ms-2">• <strong>${esc(b.booking_no || 'Booking')}</strong>${b.customer_name ? ' — ' + esc(b.customer_name) : ''} (${esc(formatMyDate(b.book_from_date))} to ${esc(formatMyDate(b.book_to_date))}) <span class="badge bg-label-warning">${esc(b.book_status)}</span></div>`).join('')
                    );
                    const html = `<div class="alert alert-warning py-1 px-2 mb-0" style="font-size: 11px;">` +
                        renderList(overlap, '⚠️ Overlapping Booking(s) in Contract Period:', 'text-danger') +
                        renderList(future, '📅 Upcoming Future Booking(s):', 'text-dark') +
                        `</div>`;
                    $(`#dc_v_bookings_${v.id}`).html(html).removeClass('d-none');
                }
            }
        });
        
        // Auto-populate Rentout Time to current date time
        let now = new Date();
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        let currentDateTime = now.toISOString().slice(0, 16);
        $(`#dt_out_${v.id}`).val(currentDateTime);
        
        // Fetch latest odometer reading from tbl_vehicle_log_movement
        $.ajax({
            url: '/controller/VehicleContractGeneration/getLatestOdometer.php',
            type: 'POST',
            data: { vehicle_id: v.id },
            dataType: 'json',
            success: function(res) {
                if (res && res.status === 'success' && res.odometer !== '') {
                    $(`#km_out_${v.id}`).val(res.odometer);
                }
            }
        });
        
        // Show driver section if service is Rental with Driver (not without driver)
        let svc = bookingDetails.service ? bookingDetails.service.toLowerCase() : '';
        if (svc.includes('driver') && !svc.includes('without')) {
            $(`#assign_company_driver_section_${v.id}`).show();
        } else {
            $(`#assign_company_driver_section_${v.id}`).hide();
        }
        
        // Populate company driver dropdown for this vehicle
        let dropdownId = `#dropdownContainer_${v.id}`;
        $(dropdownId).html(`
            <div class="text-center p-3">
                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                <div class="mt-2" style="font-size:10px;">Loading Driver...</div>
            </div>
        `);
        $.ajax({
            url: '/LoadDriverSelect',
            type: 'GET',
            success: function (response) {
                // Because response might contain an element with id="driverSelect", 
                // we should replace it to ensure uniqueness or just find it contextually.
                // The backend returns a select with id="driverSelect".
                // Wrap in a div to safely use .find()
                let tempDiv = $('<div>').html(response);
                let sel = tempDiv.find('select');
                if(sel.length === 0) sel = tempDiv.filter('select'); // fallback
                
                sel.attr('id', 'driverSelect_' + v.id)
                   .addClass('company-driver-select')
                   .attr('data-vid', v.id);
                   
                $(dropdownId).html(sel);

                $('#driverSelect_' + v.id).select2({
                    placeholder: "Select Driver",
                    allowClear: true,
                    width: '100%',
                    dropdownParent: $('#directContractWizardModal')
                });
            },
            error: function () {
                $(dropdownId).html(`<div class="text-center text-danger" style="font-size:11px;">Error loading</div>`);
            }
        });
        
    });
    
    // Bind Company Driver select changes
    $(document).on('change', '.company-driver-select', function() {
        let vid = $(this).data('vid');
        let selected = $(this).find(':selected');
        
        let driver_name = selected.text();
        let val = selected.val();

        if (val && val != '0' && val != '') {
            let contat_number = selected.data('id');
            let licenseNo = selected.data('license_no');
            let licensePlace = selected.data('license_place');
            let licenseIssue = selected.data('license_id');
            let licenseExpiry = selected.data('license_ed');
            let documents = selected.data('documents');

            $(`#company_driver_details_container_${vid}`).show();
            
            $(`#d_name_${vid}`).text(driver_name || '-');
            $(`#d_mobile_${vid}`).text(contat_number || '-');
            $(`#d_license_no_${vid}`).text(licenseNo || '-');
            $(`#d_license_issue_place_${vid}`).text(licensePlace || '-');
            $(`#d_licenseissueDate_${vid}`).text(licenseIssue || '-');
            $(`#d_licenseexpiryDate_${vid}`).text(licenseExpiry || '-');
            
            // populate `#company_driver_docs_preview`
            let docsPreview = $(`#company_driver_docs_preview_${vid}`);
            let docsContainer = $(`#company_driver_docs_container_${vid}`);
            
            docsPreview.empty();
            
            let docsArr = [];
            if (documents) {
                if (typeof documents === "string") {
                    try { 
                        let parsed = JSON.parse(documents); 
                        if (typeof parsed === "string") {
                            parsed = JSON.parse(parsed);
                        }
                        if (parsed && parsed.vehicles && Array.isArray(parsed.vehicles)) {
                            parsed.vehicles.forEach(item => {
                                if (item.files && Array.isArray(item.files)) {
                                    item.files.forEach(file => {
                                        docsArr.push({
                                            title: item.documentName || "Document",
                                            file: file
                                        });
                                    });
                                }
                            });
                        } else if (Array.isArray(parsed)) {
                            parsed.forEach(file => {
                                docsArr.push({
                                    title: "Document",
                                    file: file
                                });
                            });
                        }
                    } catch(e) {}
                }
            }
            
            if (docsArr && docsArr.length > 0) {
                docsContainer.show();
                let html = '';
                let carouselHtml = '';
                docsArr.forEach((doc, idx) => {
                    let docPath = doc.file.includes("http") ? doc.file : ("/" + doc.file);
                    html += `
                        <li data-bs-toggle="tooltip" data-popup="tooltip-custom" data-bs-placement="top" class="avatar avatar-sm pull-up company-driver-doc-img-dc" data-vid="${vid}" data-index="${idx}" title="${doc.title}" style="cursor:pointer;">
                            <img src="${docPath}" alt="${doc.title}" class="rounded-circle" onerror="this.src='/assets/img/icons/misc/doc.png'">
                        </li>
                    `;
                    let activeClass = idx === 0 ? "active" : "";
                    carouselHtml += `
                        <div class="carousel-item ${activeClass}">
                            <div class="bg-light text-center py-2 fw-bold text-dark border-bottom mb-2">${doc.title}</div>
                            <img src="${docPath}" class="d-block w-100" style="max-height:500px;object-fit:contain;" alt="${doc.title}">
                        </div>
                    `;
                });
                docsPreview.html(html);
                docsPreview.data('carousel-html', carouselHtml);
                // Initialize tooltips for dynamically added elements
                if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                    $('[data-bs-toggle="tooltip"]').tooltip();
                }
            } else {
                docsContainer.hide();
            }
        } else {
            $(`#company_driver_details_container_${vid}`).hide();
            $(`#d_name_${vid}`).text('');
            $(`#d_mobile_${vid}`).text('');
            $(`#d_license_no_${vid}`).text('');
            $(`#d_license_issue_place_${vid}`).text('');
            $(`#d_licenseissueDate_${vid}`).text('');
            $(`#d_licenseexpiryDate_${vid}`).text('');
            $(`#d_cpr_${vid}`).text('');
            $(`#company_driver_docs_container_${vid}`).hide();
            $(`#company_driver_docs_preview_${vid}`).html('');
        }
    });
    
    $(document).on('click', '.company-driver-doc-img-dc', function() {
        let vid = $(this).data('vid');
        let index = $(this).data('index');
        let carouselHtml = $(`#company_driver_docs_preview_${vid}`).data('carousel-html');
        
        $('#driverDocCarouselInner').html(carouselHtml);
        
        // Manually set the active slide to avoid Bootstrap initialization bugs
        $('#driverDocCarouselInner .carousel-item').removeClass('active');
        $('#driverDocCarouselInner .carousel-item').eq(index).addClass('active');
        
        $('#companyDriverDocSliderModal').modal('show');
    });
    
    $(document).on('click', '[id^="btn_clear_driver_"]', function() {
        let vid = $(this).attr('id').replace('btn_clear_driver_', '');
        $('#driverSelect_' + vid).val(null).trigger('change');
    });
    // 3. Terms Tab
    headerContainer.append(`<div class="line"></div>`);
    headerContainer.append(`
        <div class="step" data-target="#tab-dc-terms">
            <button type="button" class="step-trigger">
                <span class="bs-stepper-circle"><i class="ri-file-text-line"></i></span>
                <span class="bs-stepper-label"><span class="bs-stepper-title">Terms</span></span>
            </button>
        </div>
    `);
    contentContainer.append(document.getElementById('dc-tpl-terms').innerHTML);
    
    // Load Default Terms
    loadDcDefaultTerms();
    
    // 4. Signatures Tab
    headerContainer.append(`<div class="line"></div>`);
    headerContainer.append(`
        <div class="step" data-target="#tab-dc-signatures">
            <button type="button" class="step-trigger">
                <span class="bs-stepper-circle"><i class="ri-quill-pen-line"></i></span>
                <span class="bs-stepper-label"><span class="bs-stepper-title">Signatures</span></span>
            </button>
        </div>
    `);
    contentContainer.append(document.getElementById('dc-tpl-signatures').innerHTML);
    
    // Bind Clear Canvas events
    
    $('#dc_btnClearHirer_wizard').on('click', () => clearCanvas('dc_hirerCanvas_wizard'));
    $('#dc_btnClearDelivery_wizard').on('click', () => clearCanvas('dc_deliveryCanvas_wizard'));
    
    // Initialize Stepper (multi-step mode) or single-page mode
    const stepperEl = document.getElementById('dcWizard');
    if (dcWizardObj) {
        dcWizardObj.destroy();
        dcWizardObj = null;
    }
    if (!isSinglePage) {
        dcWizardObj = new Stepper(stepperEl, {
            linear: false,
            animation: true
        });
    }

    const initWizardSignatures = () => {
        if (!dcCanvases['dc_hirerCanvas_wizard']) {
            dcCanvases['dc_hirerCanvas_wizard'] = initScratchCanvas('dc_hirerCanvas_wizard');
        }
        if (!dcCanvases['dc_deliveryCanvas_wizard']) {
            dcCanvases['dc_deliveryCanvas_wizard'] = initScratchCanvas('dc_deliveryCanvas_wizard');
        }
        if ($('#dc_hirer_name_wizard').length && !$('#dc_hirer_name_wizard').val()) {
            $('#dc_hirer_name_wizard').val(bookingDetails.customerName || '');
        }
        if ($('#dc_delivery_name_wizard').length && !$('#dc_delivery_name_wizard').val() && typeof SYSTEM_LOGGED_IN_USER !== 'undefined') {
            $('#dc_delivery_name_wizard').val(SYSTEM_LOGGED_IN_USER);
        }
    };

    $('#directContractWizardModal').off('shown.bs.modal.dcSingle').on('shown.bs.modal.dcSingle', initWizardSignatures);
    setTimeout(initWizardSignatures, 500);
}

function loadDcDefaultTerms() {
    if ($('#dc_draft_contract_id').val() && $('#dc_terms_custom').is(':checked')) {
        return;
    }
    $('#dc_selected_term_title_label').html('<div class="spinner-border spinner-border-sm text-secondary" role="status"></div> Loading...');
    $.ajax({
        url: "/VehicleContractGeneration",
        type: "POST",
        contentType: "application/json",
        dataType: "json",
        data: JSON.stringify({
            action: "LoadTermsCondition"
        }),
        success: function(response) {
            if (response && response.data && Array.isArray(response.data)) {
                let defaultTerm = response.data.find(t => t.is_default == '1');
                if (defaultTerm) {
                    $('#dc-full-editor-onbody').html(defaultTerm.terms_condition);
                    $('#dc_selected_term_title_label').text(defaultTerm.t_c_name || 'Default Term');
                } else {
                    $('#dc-full-editor-onbody').html('');
                    $('#dc_selected_term_title_label').text('No Default Term Set');
                }
            } else {
                $('#dc-full-editor-onbody').html('');
                $('#dc_selected_term_title_label').text('No Terms Available');
            }
        },
        error: function() {
            $('#dc_selected_term_title_label').text('Error loading terms');
        }
    });
}

$(document).on('change', 'input[name="dc_terms_option"]', function() {
    let option = $(this).val();
    if (option === 'custom') {
        $('#dc_selected_term_type_label').text('Custom Term');
        $('#dc_selected_term_title_label').text('Custom Configuration');
        
        if($.fn.DataTable.isDataTable('#termsTable')){
            $('#termsTable').DataTable().ajax.reload(null, false);
        } else {
            initTermsTable();
        }
        
        if (typeof fullEditor !== 'undefined' && fullEditor !== null) {
            fullEditor.root.innerHTML = '';
        }
        $('#t_c_name').val('');
        $('#termsAndConditionModal').modal('show');
        
    } else if (option === 'default') {
        $('#dc_selected_term_type_label').text('Default Term');
        loadDcDefaultTerms();
    }
});

$(document).on('click', '#dc_btn_terms_condition', function() {
    $('#dc_terms_custom').prop('checked', true).trigger('change');
});

// Manage Terms Modal Logic
function initTermsTable() {
    $('#termsTable').DataTable({
        ajax: {
            url: "/VehicleContractGeneration",
            type: "POST",
            contentType: "application/json",
            data: function () {
                return JSON.stringify({ action: "LoadTermsCondition" });
            },
            dataSrc: "data"
        },
        processing: true,
        serverSide: false,
        autoWidth: false,
        columns: [
            {
                data: null,
                className: "text-center",
                render: function (data, type, row, meta) {
                    return meta.row + 1;
                },
                orderable: false
            },
            {
                data: "t_c_name",
                render: function (data) {
                    return `<span class="fw-semibold">${$('<div>').text(data || '').html()}</span>`;
                }
            },
            {
                data: "terms_condition",
                className: "description",
                render: function (data) {
                    const plain = $.trim($('<div>').html(data || '').text());
                    const safe = $('<div>').text(plain).html();
                    return `<div class="terms-preview-text" title="${safe}">${safe || '-'}</div>`;
                }
            },
            {
                data: null,
                className: "text-center",
                render: function(data, type, row) {
                    let isChecked = row.is_default == '1' ? 'checked' : '';
                    return `
                        <div class="form-check form-switch d-flex justify-content-center m-0">
                            <input class="form-check-input term-default-switch" type="checkbox" role="switch" data-id="${row.ids}" ${isChecked}>
                        </div>
                    `;
                },
                orderable: false
            },
            {
                data: null,
                className: "text-center",
                render: function(data, type, row){
                    return `
                        <i class="ri ri-delete-bin-line text-danger deleteRowTermsCondition"
                           style="cursor:pointer; font-size:1.15rem;"
                           data-id="${row.ids}">
                        </i>
                    `;
                },
                orderable: false
            },
            {
                data: null,
                className: "text-center",
                render: function(data, type, row){
                    return `
                        <i class="ri ri-pencil-line text-primary editRowTermsCondition"
                           style="cursor:pointer; font-size:1.15rem;"
                           data-id="${row.ids}">
                        </i>
                    `;
                },
                orderable: false
            }
        ]
    });
}

$(document).on('shown.bs.modal', '#termsAndConditionModal', function () {
    if ($.fn.DataTable.isDataTable('#termsTable')) {
        $('#termsTable').DataTable().columns.adjust();
    }
});

$(document).on('click', '#saveTermsAndConditions', function () {
    var laddaBtn = Ladda.create(document.querySelector('#saveTermsAndConditions'));
    laddaBtn.start();
    let htmlContentTC = (typeof fullEditor !== 'undefined' && fullEditor !== null) ? fullEditor.root.innerHTML : '';

    $.ajax({
        url: "/VehicleContractGeneration",
        type: "POST",
        contentType: "application/json",
        dataType: "json",
        data: JSON.stringify({
            action: 'SaveTermsCondition',
            terms_condition: htmlContentTC,
            t_c_name: $('#t_c_name').val()
        }),
        success: function (response) {
            setupDropdown('dropdownContent', 'success', svgSuccess + ' Terms & Condition Saved Successfully', 'click');
            laddaBtn.stop();
            if($.fn.DataTable.isDataTable('#termsTable')) $('#termsTable').DataTable().ajax.reload(null, false);
        },
        error: function () {
            setupDropdown('dropdownContent', 'danger', svgError + ' Error saving data', 'click');
            laddaBtn.stop();
        }
    });
});

let varDeleteTC = null;
$(document).on("click", ".deleteRowTermsCondition", function() {
    varDeleteTC = $(this).data("id");
    SaNDSAlert('Are you sure you want to delete this entry?','DeleteTermsDC','danger','#C70039','Yes, I am sure');
});

// Use event delegation for the popup buttons
$(document).on('click', '.popup-buttons button', function() {
    var popupOverlay = document.getElementById('popupOverlay');
    var popupContainer = document.getElementById('popupContainer');
    
    // Hide popup
    if (popupOverlay) popupOverlay.style.display = 'none';
    if (popupContainer) popupContainer.style.display = 'none';
    
    if ($(this).hasClass('ok')) {
        var switchData = $('#message_matter').attr('data-switch-values');
        if (switchData === 'DeleteTermsDC') {
            $.ajax({
                url: "/VehicleContractGeneration",
                type: "POST",
                contentType: "application/json",
                dataType: "json",
                data: JSON.stringify({ tc_ids: varDeleteTC, action: "deleteTermsCondition" }),
                success: function(res) {
                    if (res.status === true) {
                        setupDropdown('dropdownContent', 'success', svgSuccess + 'Deleted successfully', 'click');
                        if($.fn.DataTable.isDataTable('#termsTable')) $('#termsTable').DataTable().ajax.reload(null, false);
                    } else {
                        setupDropdown('dropdownContent', 'error', svgError + res.message, 'click');
                    }
                },
                error: function() {
                    setupDropdown('dropdownContent', 'error', svgError + 'Server error', 'click');
                }
            });
        }
    } else if ($(this).hasClass('cancel')) {
        var switchData = $('#message_matter').attr('data-switch-values');
        if (switchData === 'DeleteTermsDC') {
            setupDropdown('dropdownContent','error',svgSuccess+'Action canceled!','click');
        }
    }
});

$(document).on("click", ".editRowTermsCondition", function() {
    var editTCId = $(this).data("id");

    $.ajax({
        url: "/VehicleContractGeneration",
        type: "POST",
        contentType: "application/json",
        dataType: "json",
        data: JSON.stringify({ action: "LoadTermsConditionToEditor", tc_ids: editTCId }),
        success: function (response) {
            if (response.status === true) {
                $('#t_c_name').val(response.title || '');
                if (typeof fullEditor !== 'undefined' && fullEditor !== null) {
                    fullEditor.root.innerHTML = response.html;
                }
                setupDropdown('dropdownContent', 'success', svgSuccess + ' Loaded Successfully', 'click');
            }
        },
        error: function(xhr) {
            setupDropdown('dropdownContent', 'danger', svgError + ' Error loading data', 'click');
        }
    });
});

$(document).on('change', '.term-default-switch', function() {
    let tcId = $(this).data('id');
    let isChecked = $(this).is(':checked') ? 1 : 0;
    
    $.ajax({
        url: "/VehicleContractGeneration",
        type: "POST",
        contentType: "application/json",
        dataType: "json",
        data: JSON.stringify({
            action: 'SetDefaultTerm',
            tc_id: tcId,
            is_default: isChecked
        }),
        success: function(response) {
            if (response.status) {
                setupDropdown('dropdownContent', 'success', svgSuccess + ' Default term updated', 'click');
                if($.fn.DataTable.isDataTable('#termsTable')) $('#termsTable').DataTable().ajax.reload(null, false);
            } else {
                setupDropdown('dropdownContent', 'error', svgError + response.message, 'click');
            }
        }
    });
});

$(document).on('click', '#copyTCBtn', function () {
    if (typeof fullEditor !== 'undefined' && fullEditor !== null) {
        var content = fullEditor.root.innerHTML;
        var t_name = $('#t_c_name').val() || 'Custom Term';
        $('#dc-full-editor-onbody').html(content);
        $('#dc_selected_term_title_label').text(t_name);
        $('#termsAndConditionModal').modal('hide');
    }
});

$(document).on('change', '.dc-car-images', function(e) {
    let vid = $(this).data('vid');
    let files = e.target.files;
    if (!files.length) return;
    
    if (!dcUploadedImages[vid]) dcUploadedImages[vid] = [];
    
    // Show loader in preview
    $(`#preview_${vid}`).append('<div class="spinner-border spinner-border-sm text-primary dc-loader" role="status"></div>');
    
    let formData = new FormData();
    Array.from(files).forEach(file => {
        formData.append('car_images[]', file);
    });
    
    $.ajax({
        url: '/CompressUploadImage',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        success: function(rawRes) {
            $(`#preview_${vid} .dc-loader`).remove();
            let res = rawRes;
            if (typeof rawRes === 'string') {
                try { res = JSON.parse(rawRes); } catch (e) { res = {}; }
            }
            if (res && res.files && res.files.length > 0) {
                res.files.forEach(filename => {
                    dcUploadedImages[vid].push(filename);
                    
                    let id = Date.now() + Math.random();
                    $(`#preview_${vid}`).append(`
                        <div class="position-relative dc-preview-item" id="img-${id.toString().replace('.','')}" data-file="${filename}">
                            <img src="/uploads/rentvehicleImages/${filename}" class="rounded border dc-rentout-img-preview" style="width:80px;height:80px;object-fit:cover;cursor:pointer;">
                            <span class="delete-img-vehicle-dc" data-vid="${vid}" data-id="${id.toString().replace('.','')}" data-file="${filename}"
                                style="position:absolute; top:-5px; right:-5px; background:red; color:white; border-radius:50%; padding:2px 6px; cursor:pointer; font-size:12px;">
                                ✕
                            </span>
                        </div>
                    `);
                });
            } else if (typeof Swal !== 'undefined') {
                Swal.fire('Upload Failed', (res && res.msg) || 'Could not process the selected image.', 'warning');
            }
        },
        error: function(xhr) {
            $(`#preview_${vid} .dc-loader`).remove();
            const errMsg = (xhr && xhr.responseText) ? xhr.responseText.substring(0, 200) : 'Error uploading images';
            if (typeof Swal !== 'undefined') Swal.fire('Upload Error', errMsg, 'error');
            else alert('Error uploading images');
        }
    });
    
    $(this).val('');
});

$(document).on('click', '.delete-img-vehicle-dc', function() {
    let vid = $(this).data('vid');
    let filename = $(this).data('file');
    let id = $(this).data('id');
    
    $(`#img-${id}`).remove();
    if (dcUploadedImages[vid]) {
        dcUploadedImages[vid] = dcUploadedImages[vid].filter(f => f !== filename);
    }
});

$(document).on('click', '.dc-rentout-img-preview', function() {
    let src = $(this).attr('src');
    
    // Create the modal if it doesn't exist
    if ($('#rentoutImagePreviewModal').length === 0) {
        $('body').append(`
            <div class="modal fade" id="rentoutImagePreviewModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header custom-modal-header bg-danger">
                            <h5 class="modal-title mb-0 text-white">Image Preview</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body text-center p-3">
                            <img id="rentoutImagePreviewModalImg" src="" class="img-fluid rounded" style="max-height: 80vh;">
                        </div>
                    </div>
                </div>
            </div>
        `);
    }
    
    $('#rentoutImagePreviewModalImg').attr('src', src);
    $('#rentoutImagePreviewModal').modal('show');
});

// --- Customer Driver Documents Upload Logic ---
$(document).on('click', '.openAddCustDriverDocModal', function(e) {
    e.preventDefault();
    e.stopPropagation();
    
    currentCustDriverDocVid = $(this).data('vid');
    
    // Reset modal state
    $('#rentCustDriverImageName').val('');
    $('#rentCustDriverImage_document').val('');
    $('#uploadrentCustDriverImageDocumentProgress').css('width', '0%').text('0%');
    $('#uploadrentCustDriverImageDocumentStatus').html('');
    $('#rentCustDriverImage_upload_status').html('');
    
    $('#addRentalCustDriverImageModal').modal('show');
});

$(document).on('click', '#addrentCarImageButton', function(e) {
    // Unbind any previous clicks to prevent double submission since this is a global modal button
    e.preventDefault();
    
    let docName = $('#rentCustDriverImageName').val().trim();
    let fileInput = $('#rentCustDriverImage_document')[0];
    
    if (!docName) {
        alert('Please enter document name');
        return;
    }
    if (!fileInput.files.length) {
        alert('Please select a file');
        return;
    }
    
    let formData = new FormData();
    formData.append('foldername', 'custDriverDocs');
    formData.append('documentType', docName);
    
    Array.from(fileInput.files).forEach(file => {
        formData.append('files[]', file);
    });
    
    $('#uploadrentCustDriverImageDocumentProgress').css('width', '0%').text('0%');
    $('#rentCustDriverImage_upload_status').html('Uploading...');
    $('#rentCustDriverImage_loader_spinner').show();
    
    $.ajax({
        url: '/UploadDocumentsCompressed',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        xhr: function() {
            let xhr = new window.XMLHttpRequest();
            xhr.upload.addEventListener('progress', function(e) {
                if (e.lengthComputable) {
                    let percent = Math.round((e.loaded / e.total) * 100);
                    $('#uploadrentCustDriverImageDocumentProgress').css('width', percent + '%').text(percent + '%');
                }
            }, false);
            return xhr;
        },
        success: function(res) {
            $('#rentCustDriverImage_loader_spinner').hide();
            if (res && res.status === 'success') {
                $('#rentCustDriverImage_upload_status').html('<span class="text-success">Uploaded Successfully</span>');
                
                if (!dcCustomerDriverDocs[currentCustDriverDocVid]) {
                    dcCustomerDriverDocs[currentCustDriverDocVid] = [];
                }
                
                // Add to our payload state
                if (res.data && res.data.length > 0) {
                    res.data.forEach(item => {
                        let fileUrl = (item.type === 'image') ? item.webp : item.file;
                        
                        dcCustomerDriverDocs[currentCustDriverDocVid].push({
                            name: docName,
                            file: fileUrl
                        });
                        
                        // Render preview in the specific vehicle's container
                        let ext = fileUrl.split('.').pop().toLowerCase();
                        let iconPath = '/assets/icons/file.png';
                        if (['jpg','jpeg','png','gif','webp'].includes(ext)) {
                            iconPath = '/' + fileUrl;
                        } else if (ext === 'pdf') iconPath = '/assets/icons/pdf.png';
                        else if (['doc','docx'].includes(ext)) iconPath = '/assets/icons/word.png';
                        else if (['xls','xlsx'].includes(ext)) iconPath = '/assets/icons/excel.png';
                        
                        let id = Date.now() + Math.random();
                        $(`#contractcustdriverdocpreview_${currentCustDriverDocVid}`).append(`
                            <li class="avatar avatar-xl dc-cust-doc-item pull-up" style="position:relative; margin-right:10px; cursor:pointer;" data-file="${fileUrl}" data-name="${docName}" data-vid="${currentCustDriverDocVid}" id="custdoc-${id.toString().replace('.','')}">
                                <img src="${iconPath}" alt="${docName}" class="rounded-circle dc-cust-doc-preview-img" style="object-fit:cover;" title="${docName}">
                            </li>
                        `);
                    });
                }
                
                setTimeout(() => {
                    $('#addRentalCustDriverImageModal').modal('hide');
                }, 800);
            } else {
                $('#rentCustDriverImage_upload_status').html('<span class="text-danger">Upload failed</span>');
            }
        },
        error: function() {
            $('#rentCustDriverImage_loader_spinner').hide();
            $('#rentCustDriverImage_upload_status').html('<span class="text-danger">Upload error</span>');
        }
    });
});

let currentDCCustDocPreviewLi = null;

$(document).on('click', '.dc-cust-doc-item', function(e) {
    e.stopPropagation();
    currentDCCustDocPreviewLi = $(this);
    let fileUrl = '/' + $(this).data('file');
    let ext = fileUrl.split('.').pop().toLowerCase();
    
    let html = '';
    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
        html = `<img src="${fileUrl}" class="img-fluid rounded" style="max-height:70vh;">`;
    } else if (ext === 'pdf') {
        html = `<iframe src="${fileUrl}" width="100%" height="600px" style="border:none;"></iframe>`;
    } else if (['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'].includes(ext)) {
        html = `<iframe src="https://docs.google.com/gview?url=${encodeURIComponent(fileUrl)}&embedded=true" width="100%" height="600px" style="border:none;"></iframe>`;
    } else {
        html = `<div class="alert alert-warning">Preview not available.<br><a href="${fileUrl}" target="_blank" class="btn btn-primary mt-2">Download File</a></div>`;
    }
    
    $('#filePreviewBody').html(html);
    
    // Setup delete button handler uniquely for this preview
    $('#deletePreviewImageBtn').off('click').on('click', function() {
        if (!currentDCCustDocPreviewLi) return;
        
        let file = currentDCCustDocPreviewLi.data('file');
        let vid = currentDCCustDocPreviewLi.data('vid');
        
        // Remove from our payload state
        if (dcCustomerDriverDocs[vid]) {
            dcCustomerDriverDocs[vid] = dcCustomerDriverDocs[vid].filter(doc => doc.file !== file);
        }
        
        currentDCCustDocPreviewLi.remove();
        $('#filePreviewModal').modal('hide');
        currentDCCustDocPreviewLi = null;
    });
    
    $('#filePreviewModal').modal('show');
});

// --- End Customer Driver Documents Upload Logic ---

function gatherDirectContractData() {
    const ctx = window.dcBookingContext || null;
    const bd = (ctx && ctx.bookingDetails) ? ctx.bookingDetails : null;
    let payload = {
        action: 'GenerateDirectContracts',
        draft_contract_id: $('#dc_draft_contract_id').val() || '',
        customer_code: (ctx && ctx.customerCode !== undefined) ? ctx.customerCode : $('#customer_code').val(),
        customer_name: (ctx && ctx.customerName !== undefined) ? ctx.customerName : $('#customerName').val(),
        company_id: (ctx && ctx.companyId !== undefined) ? ctx.companyId : $('#reservationCompanySelect').val(),
        deposit_info: {
            dep_type: $('#dc_dep_type').val() || 'SECURITY DEPOSIT',
            dep_payment_mode: $('#dc_dep_payment_mode').val() || 'Cash',
            dep_amount: $('#dc_dep_amount').val() || '0.000',
            dep_note: $('#dc_dep_note').val() || ''
        },
        booking_details: bd ? {
            fromDate: bd.fromDate || '',
            toDate: bd.toDate || '',
            rateType: bd.rateType || 'day',
            rateTypeText: bd.rateTypeText || 'Daily',
            service: bd.service || '1',
            serviceText: bd.serviceText || 'Rental Without Driver',
            duration: bd.duration || '0',
            unitPrice: bd.unitPrice || '0',
            minPrice: bd.minPrice || '0',
            vatPerc: bd.vatPerc || '0',
            notes: bd.notes || ''
        } : {
            fromDate: $('.from_datetime').val(),
            toDate: $('.to_datetime').val(),
            rateType: $('.rate_type').val(),
            rateTypeText: $('.rate_type option:selected').text(),
            service: $('.service').val(),
            serviceText: $('.service option:selected').text(),
            duration: $('.duration').val(),
            unitPrice: $('.price').val() || '0',
            minPrice: $('.minprice').val() || '0',
            vatPerc: $('.vat').val() || '0',
            notes: $('#booking_notes').val() || ''
        },
        terms_and_conditions: $('#dc-full-editor-onbody').html(),
        signatures: {
            hirer_name: $('#dc_hirer_name_wizard').val(),
            hirer_base64: document.getElementById('dc_hirerCanvas_wizard').toDataURL(),
            delivery_name: $('#dc_delivery_name_wizard').val(),
            delivery_base64: document.getElementById('dc_deliveryCanvas_wizard').toDataURL()
        },
        vehicles: []
    };
    if (ctx && ctx.bookingId) {
        payload.booking_id = ctx.bookingId;
        payload.booking_ref_no = ctx.bookingRefNo || '';
        payload.quotation_number = ctx.quotationNumber || '';
    }
    
    dcSelectedVehicles.forEach(v => {
        let vData = {
            vehicle_id: v.id,
            price: v.booking?.price || 0,
            vat: v.booking?.vat || 0,
            checklist: {
                tools: $(`#chk_tools_${v.id}`).is(':checked') ? 1 : 0,
                tyre: $(`#chk_spare_${v.id}`).is(':checked') ? 1 : 0,
                w_cup: $(`#chk_wcup_${v.id}`).is(':checked') ? 1 : 0,
                radio: $(`#chk_radio_${v.id}`).is(':checked') ? 1 : 0,
                scratches: $(`#chk_scratches_${v.id}`).is(':checked') ? 1 : 0,
                seats_cleanness: $(`#chk_seats_${v.id}`).is(':checked') ? 1 : 0,
                aid: $(`#chk_aid_${v.id}`).is(':checked') ? 1 : 0,
                mats: $(`#chk_mats_${v.id}`).is(':checked') ? 1 : 0
            },
            handover: {
                dt_contract_date: $(`#dt_contract_date_${v.id}`).val(),
                fuel_level: $(`#fuel_level_${v.id}`).val(),
                fuel_out: $(`#fuel_level_${v.id}`).val(), // legacy fallback
                km_out: $(`#km_out_${v.id}`).val(),
                odo_out: $(`#km_out_${v.id}`).val(), // legacy fallback
                dt_out: $(`#dt_out_${v.id}`).val(),
                salik_out: $(`#salik_out_${v.id}`).val(), // if still present
                
                // Customer Driver
                cust_driver_cpr: $(`#cust_driver_cpr_${v.id}`).val(),
                cust_driver: $(`#cust_driver_${v.id}`).val(),
                cust_driver_contact_no: $(`#cust_driver_contact_no_${v.id}`).val(),
                cust_driver_phone: $(`#cust_driver_phone_${v.id}`).val(),
                cust_driver_documents: dcCustomerDriverDocs[v.id] || [],
                
                // Company Driver
                company_driver_id: $(`#driverSelect_${v.id}`).val(),
                
                // Rentout Images & Car Survey OUT
                rentout_images: dcUploadedImages[v.id] || [],
                car_survey_out: window.CarSurveyWidget ? CarSurveyWidget.getMarks(`dc_survey_out_${v.id}`) : []
            }
        };
        payload.vehicles.push(vData);
    });
    
    return payload;
}

$(document).on('change', '#dc_dep_payment_mode', function() {
    if ($(this).val() === 'Cheque') {
        $('.dc-dep-cheque-field').removeClass('d-none');
    } else {
        $('.dc-dep-cheque-field').addClass('d-none');
    }
});

$(document).on('focus', '#dc_dep_amount', function() {
    const val = parseFloat($(this).val());
    if (!val) {
        $(this).val('');
    } else {
        this.select();
    }
});

$(document).on('blur', '#dc_dep_amount', function() {
    const raw = $.trim($(this).val());
    if (raw === '' || isNaN(parseFloat(raw))) {
        $(this).val('0.000');
    } else {
        $(this).val(parseFloat(raw).toFixed(3));
    }
});

function submitDirectContracts(isRentout, isDraft) {
    const payload = gatherDirectContractData();
    payload.is_rentout = isRentout ? 1 : 0;
    payload.is_draft = isDraft ? 1 : 0;

    const depAmt = parseFloat($('#dc_dep_amount').val()) || 0;
    const depType = $('#dc_dep_type').val() || 'SECURITY DEPOSIT';
    const depPayMode = $('#dc_dep_payment_mode').val() || 'Cash';
    const depNote = $.trim($('#dc_dep_note').val() || '');
    const depChequeNo = $.trim($('#dc_dep_cheque_no').val() || '');
    const depChequeDate = $('#dc_dep_cheque_date').val() || '';
    const depChequeBank = $.trim($('#dc_dep_cheque_bank').val() || '');
    
    let btn = isDraft ? $('#btn_save_draft_dc_contract') : (isRentout ? $('#btn_save_rentout_dc_contract') : $('#btn_save_dc_contract'));
    let laddaBtn = (typeof Ladda !== 'undefined' && btn.length && btn[0])
        ? Ladda.create(btn[0])
        : { start: function() { btn.prop('disabled', true); }, stop: function() { btn.prop('disabled', false); } };
    laddaBtn.start();
    
    $.ajax({
        url: '/VehicleContractGeneration',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(payload),
        success: function(res) {
            if (res.status) {
                if (isDraft || res.is_draft == 1) {
                    laddaBtn.stop();
                    $('#directContractWizardModal').modal('hide');
                    $('#dc_draft_contract_id').val('');
                    if (typeof loadDcDraftsCount === 'function') loadDcDraftsCount();
                    if (typeof loadDraftContractsTable === 'function') loadDraftContractsTable();
                    if (typeof setupDropdown === 'function') {
                        setupDropdown('dropdownContent', 'success', svgSuccess + ' Contract saved as Draft! You can resume it anytime from Draft Contracts.', 'click');
                    }
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Saved as Draft', 'Contract checklist & details saved as draft. Open "Draft Contracts" anytime to complete and generate.', 'success');
                    }
                    return;
                }
                const firstContract = (Array.isArray(res.contracts) && res.contracts.length > 0) ? res.contracts[0] : null;
                const cId = (firstContract && firstContract.contract_id) ? firstContract.contract_id : ((Array.isArray(res.contract_ids) && res.contract_ids[0]) ? res.contract_ids[0] : '');
                const agrNo = (firstContract && firstContract.agreement_no) ? firstContract.agreement_no : '';
                const custCode = (firstContract && firstContract.customer_code) ? firstContract.customer_code : (payload.customer_code || $('#customer_code').val() || '');

                const openPrintAgreement = (agreementNo) => {
                    if (!agreementNo) return;
                    fetch('/controller/ajax_encrypt_contract.php?contract_no=' + encodeURIComponent($.trim(agreementNo)))
                        .then(r => r.text())
                        .then(token => {
                            if (token) {
                                window.open('/PrintAgreement?token=' + encodeURIComponent(token), '_blank');
                            }
                        });
                };

                const finishFlow = (depositRecNo) => {
                    laddaBtn.stop();
                    $('#directContractWizardModal').modal('hide');
                    if (typeof loadDraftContractsTable === 'function') loadDraftContractsTable();
                    if (typeof setupDropdown === 'function') {
                        setupDropdown('dropdownContent', 'success', svgSuccess + ' Contracts Generated Successfully!', 'click');
                    }

                    // Open the generated contract directly for printing (after deposit is saved so print reflects Deposit)
                    if (agrNo) {
                        openPrintAgreement(agrNo);
                    }

                    const depMsg = depositRecNo
                        ? ` Deposit Receipt ${depositRecNo} (BHD ${depAmt.toFixed(3)}) recorded in ledger.`
                        : '';

                    if (cId && window.ReturnReceiptModal) {
                        const recOpts = {
                            contract_id: cId,
                            agreement_no: agrNo,
                            customer_code: custCode,
                            default_payment_type: 'ADVANCE / DEPOSIT',
                            onClose: function () { location.reload(); }
                        };
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Contract Generated Successfully!',
                                text: 'Contract ' + (agrNo || '') + ' is ready for printing.' + depMsg + ' Do you want to collect a Payment?',
                                icon: 'success',
                                showDenyButton: !!agrNo,
                                showCancelButton: true,
                                confirmButtonText: 'Yes, Collect Payment / Deposit',
                                denyButtonText: '<i class="ri-printer-line me-1"></i> Print Contract',
                                cancelButtonText: 'Close',
                                confirmButtonColor: '#1b3d94',
                                denyButtonColor: '#198754'
                            }).then(function (result) {
                                if (result.isConfirmed) {
                                    window.ReturnReceiptModal.open(recOpts);
                                } else if (result.isDenied) {
                                    openPrintAgreement(agrNo);
                                    setTimeout(() => location.reload(), 600);
                                } else {
                                    location.reload();
                                }
                            });
                        } else if (confirm('Contract generated!' + depMsg + ' Do you want to collect a Payment now?')) {
                            window.ReturnReceiptModal.open(recOpts);
                        } else {
                            location.reload();
                        }
                    } else {
                        setTimeout(() => location.reload(), 1200);
                    }
                };

                if (depAmt > 0 && cId && agrNo) {
                    const firstVeh = (typeof dcSelectedVehicles !== 'undefined' && dcSelectedVehicles.length > 0) ? dcSelectedVehicles[0] : {};
                    const noteParts = [depType];
                    if (depNote) noteParts.push(depNote);
                    if (depPayMode === 'Cheque' && depChequeBank) noteParts.push('Bank: ' + depChequeBank);

                    const depPayload = {
                        company_id: payload.company_id || 1,
                        cashmemo_id: '',
                        cashmemo_number: '',
                        original_draft: 'No',
                        action_type: 'new',
                        save_type: 'confirm',
                        customer_name: payload.customer_name || $('#dc_c_name').text() || '',
                        customer_code: custCode,
                        customer_phone: $('#dc_c_mobile').text() || '',
                        customer_email: $('#dc_c_email').text() || '',
                        customer_cpr_cr: $('#dc_c_cpr').text() || '',
                        customer_address: $('#dc_c_address').text() || '',
                        cashmemo_date: new Date().toISOString().slice(0, 10),
                        cashmemo_notes: noteParts.join(' - '),
                        cashmemo_payment_type: depPayMode,
                        cashmemo_cheque_date: depChequeDate,
                        cashmemo_cheque_ref_no: depChequeNo,
                        contract_id: cId,
                        agreement_no: agrNo,
                        vehicle_id: firstVeh.model_id || '',
                        booking_ids: payload.booking_id || 0,
                        vehicle_model_id: firstVeh.id || '',
                        model_name: firstVeh.model_name || '',
                        vehicleno: firstVeh.vehicle_number || '',
                        vehiclecolor: firstVeh.vehicle_color || '',
                        items: [{
                            item_name: depType + ' (' + agrNo + ')',
                            qty: 1,
                            price: depAmt.toFixed(3),
                            vat: 0,
                            total: depAmt.toFixed(3)
                        }],
                        subtotal: depAmt,
                        vat_total: 0,
                        grand_total: depAmt,
                        total_discount: 0,
                        total_discount_amount: 0,
                        after_discount_amount: depAmt,
                        allItemSubtotal: depAmt,
                        is_deposit: 1,
                        action: 'SaveCashMemo'
                    };

                    $.post('/CashMemoController', depPayload)
                        .done(function(depRes) {
                            let recNo = '';
                            try {
                                const dr = (typeof depRes === 'string') ? JSON.parse(depRes) : depRes;
                                if (dr && String(dr.status).toLowerCase() === 'success') {
                                    recNo = dr.message || '';
                                }
                            } catch (e) {}
                            finishFlow(recNo);
                        })
                        .fail(function() {
                            finishFlow('');
                        });
                } else {
                    finishFlow('');
                }
            } else {
                laddaBtn.stop();
                if (typeof setupDropdown === 'function') {
                    setupDropdown('dropdownContent', 'error', svgError + (res.message || 'Error saving contracts'), 'click');
                } else if (typeof Swal !== 'undefined') {
                    Swal.fire('Error', res.message || 'Error saving contracts', 'error');
                } else {
                    alert(res.message || 'Error saving contracts');
                }
            }
        },
        error: function(err) {
            laddaBtn.stop();
            if (typeof setupDropdown === 'function') {
                setupDropdown('dropdownContent', 'error', svgError + ' Server error during generation', 'click');
            } else if (typeof Swal !== 'undefined') {
                Swal.fire('Error', 'Server error during generation', 'error');
            } else {
                alert('Server error during generation');
            }
            console.error(err);
        }
    });
}

$(document).on('click', '#btn_save_draft_dc_contract', function() {
    submitDirectContracts(false, true);
});

$(document).on('click', '#btn_save_dc_contract', function() {
    submitDirectContracts(false, false);
});

function loadDcDraftsCount() {
    if (!$('#dcDraftCountBadge').length) return;
    $.ajax({
        url: '/VehicleContractGeneration',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            action: 'ListDirectContractDrafts',
            company_id: $('#reservationCompanySelect').val() || 'all'
        }),
        success: function(res) {
            const rows = (res && res.status && Array.isArray(res.data)) ? res.data : [];
            $('#dcDraftCountBadge').text(rows.length);
        }
    });
}

function drawSavedSigOnCanvas(canvasId, imgPath) {
    if (!imgPath) return;
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const img = new Image();
    img.onload = function() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
    };
    img.src = (imgPath.startsWith('/') || imgPath.startsWith('http') || imgPath.startsWith('data:')) ? imgPath : ('/' + imgPath);
}

function fmtDcDraftDateTime(sqlDt) {
    if (!sqlDt) return '';
    const parts = String(sqlDt).trim().split(' ');
    const d = parts[0].split('-');
    if (d.length !== 3) return sqlDt;
    const t = (parts[1] || '00:00').substring(0, 5);
    return `${d[2]}-${d[1]}-${d[0]} ${t}`;
}

function drawSavedSigOnCanvas(canvasId, imgPath) {
    if (!imgPath) return;
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const img = new Image();
    img.onload = function() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
    };
    img.src = (imgPath.startsWith('/') || imgPath.startsWith('http') || imgPath.startsWith('data:')) ? imgPath : ('/' + imgPath);
}

function fmtDcDraftDateTime(sqlDt) {
    if (!sqlDt) return '';
    const parts = String(sqlDt).trim().split(' ');
    const d = parts[0].split('-');
    if (d.length !== 3) return sqlDt;
    const t = (parts[1] || '00:00').substring(0, 5);
    return `${d[2]}-${d[1]}-${d[0]} ${t}`;
}

function fmtDcDraftDisplayDate(sqlDt, includeTime) {
    if (!sqlDt) return '-';
    const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    const parts = String(sqlDt).trim().split(' ');
    const d = parts[0].split('-');
    if (d.length !== 3) return sqlDt;
    const mIdx = parseInt(d[1], 10) - 1;
    const mStr = (mIdx >= 0 && mIdx < 12) ? months[mIdx] : d[1];
    const datePart = `${d[2]}-${mStr}-${d[0]}`;
    if (!includeTime) return datePart;
    const t = (parts[1] || '00:00').substring(0, 5);
    return `${datePart} ${t}`;
}

function renderDcDraftsTable() {
    $('#dcDraftsTableBody').html('<tr><td colspan="7" class="text-center text-muted py-3">Loading drafts...</td></tr>');
    $.ajax({
        url: '/VehicleContractGeneration',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            action: 'ListDirectContractDrafts',
            company_id: $('#reservationCompanySelect').val() || 'all'
        }),
        success: function(res) {
            const rows = (res && res.status && Array.isArray(res.data)) ? res.data : [];
            $('#dcDraftCountBadge').text(rows.length);
            if (!rows.length) {
                $('#dcDraftsTableBody').html('<tr><td colspan="7" class="text-center text-muted py-3">No draft contracts found.</td></tr>');
                return;
            }
            const html = rows.map((r, idx) => {
                let cd = {};
                let vd = {};
                try { cd = JSON.parse(r.contract_details_json || '{}') || {}; } catch (e) {}
                try { vd = JSON.parse(r.vechile_details || '{}') || {}; } catch (e) {}
                const draftNo = r.agreement_no || ('DRAFT-' + r.ids);
                const draftDate = fmtDcDraftDisplayDate(r.agreement_date, false);
                const vehNo = r.vehicle_no || vd.veh_no || '-';
                const modelName = vd.model_name || '';
                const rateInfo = (cd.duration && cd.rate_type) ? `${cd.duration} ${cd.rate_type}` : '';
                const fromDisp = fmtDcDraftDisplayDate(r.service_start_date_time, true);
                const toDisp = fmtDcDraftDisplayDate(r.service_end_date_time, true);
                const tot = parseFloat(cd.total_amt || 0).toFixed(3);
                const depAmt = cd.deposit_info ? (parseFloat(cd.deposit_info.dep_amount || 0) || 0) : 0;

                return `
                    <tr>
                        <td class="text-muted fw-semibold">${idx + 1}</td>
                        <td>
                            <div class="fw-bold text-warning-emphasis">${draftNo}</div>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                <span class="badge bg-label-secondary" style="font-size:10px;">${r.company_name || '-'}</span>
                                <span class="badge bg-label-warning" style="font-size:10px;">Draft</span>
                                <small class="text-muted ms-1">${draftDate}</small>
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">${r.customer_name || '-'}</div>
                            ${r.customer_code ? `<span class="badge bg-label-secondary mt-1" style="font-size:10px;">${r.customer_code}</span>` : ''}
                        </td>
                        <td>
                            <div><strong>${vehNo}</strong>${modelName ? ` <span class="text-muted">${modelName}</span>` : ''}</div>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                ${rateInfo ? `<span class="badge bg-label-info" style="font-size:10px;">${rateInfo}</span>` : ''}
                                ${cd.service_name ? `<span class="badge bg-label-primary" style="font-size:10px;">${cd.service_name}</span>` : ''}
                            </div>
                        </td>
                        <td class="text-nowrap" style="font-size:12px;">
                            <div><span class="text-muted">From:</span> <strong>${fromDisp}</strong></div>
                            <div><span class="text-muted">To:</span> <strong>${toDisp}</strong></div>
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="fw-bold text-dark">${tot} BHD</div>
                            ${depAmt > 0 ? `<small class="text-success fw-semibold">Dep: ${depAmt.toFixed(3)}</small>` : ''}
                        </td>
                        <td class="text-center text-nowrap">
                            <button type="button" class="btn btn-sm btn-primary btn-open-dc-draft" data-id="${r.ids}" title="Open &amp; Resume Draft">
                                <i class="ri-folder-open-line me-1"></i> Open
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-delete-dc-draft" data-id="${r.ids}" title="Delete Draft">
                                <i class="ri-delete-bin-line"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
            $('#dcDraftsTableBody').html(html);
        },
        error: function() {
            $('#dcDraftsTableBody').html('<tr><td colspan="7" class="text-center text-danger py-3">Failed to load drafts.</td></tr>');
        }
    });
}

$(document).on('click', '#btnDirectContractDrafts', function() {
    renderDcDraftsTable();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('dcDraftsModal')).show();
});

$(document).on('click', '.btn-delete-dc-draft', function() {
    const id = $(this).data('id');
    if (!id) return;
    const doDelete = () => {
        $.ajax({
            url: '/VehicleContractGeneration',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ action: 'DeleteDirectContractDraft', draft_id: id }),
            success: function(res) {
                if (res && res.status) {
                    renderDcDraftsTable();
                    if (typeof loadDraftContractsTable === 'function') loadDraftContractsTable();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'success', title: 'Deleted', text: 'Draft contract deleted.', timer: 1400, showConfirmButton: false });
                    }
                } else if (typeof Swal !== 'undefined') {
                    Swal.fire('Error', (res && res.message) || 'Failed to delete draft.', 'error');
                }
            }
        });
    };
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Delete Draft Contract?',
            text: 'This draft will be permanently removed.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Delete',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#dc3545'
        }).then(function(result) {
            if (result.isConfirmed) doDelete();
        });
    }
});

$(document).on('click', '.btn-open-dc-draft', function() {
    const draftId = $(this).data('id');
    if (!draftId) return;
    const $btn = $(this);
    $btn.prop('disabled', true);
    $.ajax({
        url: '/VehicleContractGeneration',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ action: 'GetDirectContractDraft', draft_id: draftId }),
        success: function(res) {
            $btn.prop('disabled', false);
            if (!res || !res.status || !res.data) {
                if (typeof Swal !== 'undefined') Swal.fire('Error', (res && res.message) || 'Could not load draft.', 'error');
                return;
            }
            const r = res.data;
            let cd = {}, vd = {}, acc = {}, drv = {}, cust = {}, imgs = [];
            try { cd = JSON.parse(r.contract_details_json || '{}') || {}; } catch (e) {}
            try { vd = JSON.parse(r.vechile_details || '{}') || {}; } catch (e) {}
            try { acc = JSON.parse(r.vehicle_accessories_details || '{}') || {}; } catch (e) {}
            try { drv = JSON.parse(r.driver_details || '{}') || {}; } catch (e) {}
            try { cust = JSON.parse(r.customer_details || '{}') || {}; } catch (e) {}
            try { imgs = JSON.parse(r.vehicle_rentout_images || '[]') || []; } catch (e) {}
            const cf = r.customer_full || {};

            // 1. Restore top-level DirectContract fields
            if (r.company_id && $('#reservationCompanySelect').val() != r.company_id) {
                $('#reservationCompanySelect').val(r.company_id);
            }
            $('#customer_code').val(r.customer_code || '');
            $('#customerName').val(r.customer_name || cf.customer_name || cust.customer_name || '');
            $('#customerMobile').val(cf.customer_mobile || cust.customer_mobile || '');
            $('#customerEmail').val(cf.customer_email || cust.customer_email || '');
            $('#customerAttention').val(cf.customer_attn || cust.customer_attention || '');
            $('#customerAddress').val(cf.customer_addr || cust.customer_address || '');
            if ($('#customerCpr').length) $('#customerCpr').val(cf.customer_cpr_cr || cf.cpr_no || '');
            if ($('#customerTel').length) $('#customerTel').val(cf.customer_tel || cf.customer_telephone || '');

            const fromStr = fmtDcDraftDateTime(r.service_start_date_time || cd.period_from || '');
            const toStr = fmtDcDraftDateTime(r.service_end_date_time || cd.period_to || '');
            $('.from_datetime').val(fromStr);
            $('.to_datetime').val(toStr);
            if (cd.rate_type_id) $('.rate_type').val(cd.rate_type_id);
            if (cd.service_id) $('.service').val(cd.service_id);
            if (cd.duration !== undefined) $('.duration').val(cd.duration);
            if (cd.unit_price !== undefined) $('.price').val(cd.unit_price);
            if (cd.min_price !== undefined) $('.minprice').val(cd.min_price);
            if (cd.vat !== undefined) $('.vat').val(cd.vat);
            $('#booking_notes').val(cd.booking_notes || '');
            if (typeof recalcLineTotalOnly === 'function') recalcLineTotalOnly();

            // 2. Build vehicle object & open wizard modal
            const vehId = r.vehicle_id || vd.vehicle_id;
            let vehImgs = [];
            try { vehImgs = JSON.parse(r.image_json || '[]') || []; } catch (e) {}
            const vehObj = {
                id: vehId,
                vehicleNumber: r.vehicle_no || vd.veh_no || '',
                vehicle_number: r.vehicle_no || vd.veh_no || '',
                model_id: r.vehicle_model_id || vd.model_id || '',
                modelName: r.model_names || vd.model_name || '',
                categoryName: r.category_name || vd.category_name || '',
                chassisNumber: r.chassis_number || '',
                vehicleColor: r.vehicle_color || vd.vehicle_color || '',
                vehicleYear: r.vehicle_year || vd.vehicle_year || '',
                insuranceExpiry: r.next_insurance_date || '-',
                passingExpiry: r.next_passing_date || '-',
                currentStatusName: r.vehicle_status || 'Available',
                odometer: r.km_out || '0',
                vehicleImages: vehImgs,
                booking: {
                    price: parseFloat(cd.unit_price || 0) || 0,
                    vat: parseFloat(cd.vat || 0) || 0
                }
            };

            const subAmt = (parseFloat(cd.unit_price || 0) || 0) * (parseFloat(cd.duration || 0) || 0);
            const vatPctNum = parseFloat(cd.vat || 0) || 0;
            const vatAmtCalc = subAmt * (vatPctNum / 100);
            const totalCalc = parseFloat(cd.total_amt || (subAmt + vatAmtCalc)) || 0;

            const bookingDetails = {
                isDraftRestore: true,
                customerName: r.customer_name || cf.customer_name || cust.customer_name || '',
                customerCode: r.customer_code || '',
                customerMeta: {
                    cpr: cf.customer_cpr_cr || cf.cpr_no || '',
                    accountName: cf.customer_account || cf.account_type || '',
                    nationality: cf.customer_nationality || cf.nationality || '',
                    licenseNo: cf.customer_license_no || cf.license_no || '',
                    licenseIssue: cf.customer_license_issue_place || cf.license_issue_place || '',
                    licenseExpiry: cf.customer_license_exp_date || cf.license_expiry_date || '',
                    mobile: cf.customer_mobile || cust.customer_mobile || '',
                    telephone: cf.customer_tel || cf.customer_telephone || '',
                    email: cf.customer_email || cust.customer_email || '',
                    attention: cf.customer_attn || cust.customer_attention || '',
                    address: cf.customer_addr || cust.customer_address || ''
                },
                fromDate: fromStr,
                toDate: toStr,
                rateType: cd.rate_type || 'Daily',
                rateTypeText: cd.rate_type || 'Daily',
                service: cd.service_name || r.service_type || 'Rental Without Driver',
                serviceText: cd.service_name || r.service_type || 'Rental Without Driver',
                duration: cd.duration || '0',
                unitPrice: cd.unit_price || '0',
                minPrice: cd.min_price || '0',
                vatPerc: cd.vat || '0',
                vatAmt: vatAmtCalc.toFixed(3),
                total: totalCalc.toFixed(3),
                notes: cd.booking_notes || ''
            };

            window.dcBookingContext = {
                customerCode: r.customer_code || '',
                customerName: r.customer_name || cf.customer_name || cust.customer_name || '',
                companyId: r.company_id || 1,
                bookingDetails: {
                    fromDate: fromStr,
                    toDate: toStr,
                    rateType: cd.rate_type_id || 'day',
                    rateTypeText: cd.rate_type || 'Daily',
                    service: cd.service_id || '1',
                    serviceText: cd.service_name || r.service_type || 'Rental Without Driver',
                    duration: cd.duration || '0',
                    unitPrice: cd.unit_price || '0',
                    minPrice: cd.min_price || '0',
                    vatPerc: cd.vat || '0',
                    notes: cd.booking_notes || ''
                }
            };

            $('#dc_draft_contract_id').val(r.ids);
            $('#dcDraftsModal').modal('hide');
            if (typeof buildDirectContractWizard === 'function') {
                buildDirectContractWizard(bookingDetails, [vehObj]);
                $('#directContractWizardModal').modal('show');
                setTimeout(function() {
                    // Populate customer summary display
                    $('#dc_c_name').text(r.customer_name || cf.customer_name || cust.customer_name || '-');
                    $('#dc_c_code').text(r.customer_code || '-');
                    $('#dc_c_cpr').text(cf.customer_cpr_cr || cf.cpr_no || '-');
                    $('#dc_c_account').text(cf.customer_account || cf.account_type || '-');
                    $('#dc_c_nationality').text(cf.customer_nationality || cf.nationality || '-');
                    $('#dc_c_license_no').text(cf.customer_license_no || cf.license_no || '-');
                    $('#dc_c_license_issue').text(cf.customer_license_issue_place || cf.license_issue_place || '-');
                    $('#dc_c_license_exp').text(cf.customer_license_exp_date || cf.license_expiry_date || '-');
                    $('#dc_c_mobile').text(cf.customer_mobile || cust.customer_mobile || '-');
                    $('#dc_c_telephone').text(cf.customer_tel || cf.customer_telephone || '-');
                    $('#dc_c_email').text(cf.customer_email || cust.customer_email || '-');
                    $('#dc_c_attention').text(cf.customer_attn || cust.customer_attention || '');
                    $('#dc_c_address').text(cf.customer_addr || cust.customer_address || '');

                    // Restore checklist & handover
                    $(`#chk_tools_${vehId}`).prop('checked', acc.chk_tools === 'Yes');
                    $(`#chk_spare_${vehId}`).prop('checked', acc.chk_spare === 'Yes' || acc.chk_tyre === 'Yes');
                    $(`#chk_wcup_${vehId}`).prop('checked', acc.chk_wcup === 'Yes' || acc.chk_w_cup === 'Yes');
                    $(`#chk_radio_${vehId}`).prop('checked', acc.chk_radio === 'Yes');
                    $(`#chk_scratches_${vehId}`).prop('checked', acc.chk_scratches === 'Yes');
                    $(`#chk_seats_${vehId}`).prop('checked', acc.chk_seats === 'Yes' || acc.chk_seats_cleanness === 'Yes');
                    if (r.agreement_date) $(`#dt_contract_date_${vehId}`).val(r.agreement_date);
                    const fuelVal = acc.fuel_level || acc.fuel_out || '';
                    if (fuelVal) $(`#fuel_level_${vehId}`).val(fuelVal);
                    if (r.km_out || acc.vehicle_km_out) $(`#km_out_${vehId}`).val(r.km_out || acc.vehicle_km_out);
                    if (acc.date_out || acc.dt_out) $(`#dt_out_${vehId}`).val(acc.date_out || acc.dt_out);
                    $(`#cust_driver_cpr_${vehId}`).val(acc.cust_driver_cpr || '');
                    $(`#cust_driver_${vehId}`).val(r.customer_driver_name || acc.cust_driver_name || '');
                    $(`#cust_driver_contact_no_${vehId}`).val(r.customer_driver_contact_number || acc.cust_driver_contact_no || '');
                    $(`#cust_driver_phone_${vehId}`).val(acc.cust_driver_phone || '');
                    if (r.driver_ids && r.driver_ids != 0) {
                        $(`#driverSelect_${vehId}`).val(r.driver_ids).trigger('change');
                    }

                    // Restore Car Survey OUT marks
                    if (window.CarSurveyWidget && Array.isArray(acc.car_survey_out) && acc.car_survey_out.length > 0) {
                        CarSurveyWidget.init(`dc_survey_out_${vehId}`, acc.car_survey_out);
                    }

                    // Restore uploaded rentout images
                    if (Array.isArray(imgs) && imgs.length > 0) {
                        dcUploadedImages[vehId] = imgs.slice();
                        const prevHtml = imgs.map((filename, i) => {
                            const imgSrc = (String(filename).startsWith('uploads/') || String(filename).startsWith('/'))
                                ? filename
                                : `/uploads/rentvehicleImages/${filename}`;
                            const itemId = 'draft_' + Date.now() + '_' + i;
                            return `
                                <div class="position-relative dc-preview-item" id="img-${itemId}" data-file="${filename}">
                                    <img src="${imgSrc}" class="rounded border dc-rentout-img-preview" style="width:80px;height:80px;object-fit:cover;cursor:pointer;">
                                    <span class="delete-img-vehicle-dc" data-vid="${vehId}" data-id="${itemId}" data-file="${filename}"
                                        style="position:absolute; top:-5px; right:-5px; background:red; color:white; border-radius:50%; padding:2px 6px; cursor:pointer; font-size:12px;">
                                        ✕
                                    </span>
                                </div>
                            `;
                        }).join('');
                        $(`#preview_${vehId}`).html(prevHtml);
                    }

                    // Restore deposit info
                    const dep = cd.deposit_info || {};
                    if (dep.dep_type) $('#dc_dep_type').val(dep.dep_type);
                    if (dep.dep_payment_mode) $('#dc_dep_payment_mode').val(dep.dep_payment_mode).trigger('change');
                    if (dep.dep_amount) $('#dc_dep_amount').val(parseFloat(dep.dep_amount || 0).toFixed(3));
                    if (dep.dep_note) $('#dc_dep_note').val(dep.dep_note);

                    // Restore terms & signatures names (without opening Terms Configurator modal)
                    if (r.terms_condition) {
                        $('#dc_terms_custom').prop('checked', true);
                        $('#dc_selected_term_type_label').text('Custom / Draft Term');
                        $('#dc_selected_term_title_label').text('Saved Draft Terms');
                        $('#dc-full-editor-onbody').html(r.terms_condition);
                    }
                    if (r.hirer_name) $('#dc_hirer_name_wizard').val(r.hirer_name);
                    if (r.delivered_signatory) $('#dc_delivery_name_wizard').val(r.delivered_signatory);

                    // Restore saved signature images onto canvases after initWizardSignatures completes
                    const restoreDraftSigs = () => {
                        if (r.hirer_signature) drawSavedSigOnCanvas('dc_hirerCanvas_wizard', r.hirer_signature);
                        if (r.delivered_signature) drawSavedSigOnCanvas('dc_deliveryCanvas_wizard', r.delivered_signature);
                    };
                    setTimeout(restoreDraftSigs, 650);
                    $('#directContractWizardModal').off('shown.bs.modal.dcDraftSig').on('shown.bs.modal.dcDraftSig', function() {
                        setTimeout(restoreDraftSigs, 150);
                    });
                }, 400);
            }
        },
        error: function() {
            $btn.prop('disabled', false);
            if (typeof Swal !== 'undefined') Swal.fire('Error', 'Network error loading draft.', 'error');
        }
    });
});

$(document).ready(function() {
    loadDcDraftsCount();
});

function showWizardValidationError(msg) {
    if (typeof Swal !== 'undefined') {
        Swal.fire('Required Field', msg, 'warning');
    } else if (typeof setupDropdown === 'function') {
        setupDropdown('dropdownContent', 'error', (typeof svgError !== 'undefined' ? svgError : '') + ' ' + msg, 'click');
    } else {
        alert(msg);
    }
}

$(document).on('click', '#btn_save_rentout_dc_contract', function() {
    let isValid = true;
    let errorMessage = '';

    // Validate Fuel and Odometer for each selected vehicle
    if (typeof dcSelectedVehicles !== 'undefined' && dcSelectedVehicles.length > 0) {
        for (let i = 0; i < dcSelectedVehicles.length; i++) {
            let v = dcSelectedVehicles[i];
            let vName = v.vehicle_number || v.id;
            
            let fuel = $(`#fuel_level_${v.id}`).val();
            let km = $(`#km_out_${v.id}`).val();
            
            if (!fuel || fuel === '') {
                isValid = false;
                errorMessage = 'Please select fuel level for vehicle: ' + vName;
                break;
            }
            
            if (!km || km === '') {
                isValid = false;
                errorMessage = 'Please enter odometer (km out) for vehicle: ' + vName;
                break;
            }
        }
    } else {
        isValid = false;
        errorMessage = 'No vehicles selected.';
    }

    if (!isValid) {
        showWizardValidationError(errorMessage);
        return;
    }

    // Validate Signatures
    function isCanvasBlank(canvasId) {
        let canvas = document.getElementById(canvasId);
        if (!canvas) return true;
        let blank = document.createElement('canvas');
        blank.width = canvas.width;
        blank.height = canvas.height;
        return canvas.toDataURL() === blank.toDataURL();
    }

    if (isCanvasBlank('dc_hirerCanvas_wizard')) {
        showWizardValidationError('Hirer signature is required.');
        return;
    }

    if (isCanvasBlank('dc_deliveryCanvas_wizard')) {
        showWizardValidationError('Delivered by signature is required.');
        return;
    }

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Confirm Contract Generation',
            text: 'Are you sure you want to generate this contract and rent out the selected vehicle(s)?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, Generate & Rentout',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#1b3d94',
            didOpen: function (popup) {
                const c = popup.closest('.swal2-container');
                if (c) c.style.setProperty('z-index', '999999', 'important');
            }
        }).then(function (result) {
            if (result.isConfirmed) {
                submitDirectContracts(true);
            }
        });
    } else if (confirm('Are you sure you want to generate this contract and rent out the selected vehicle(s)?')) {
        submitDirectContracts(true);
    }
});

$(document).on('click', '.btn-lookup-cust-driver', function () {
    const vid = $(this).data('vid');
    const q = ($(`#cust_driver_cpr_${vid}`).val() || '').trim();
    if (!q) {
        if (typeof setupDropdown === 'function') {
            setupDropdown('dropdownContent', 'error', svgError + ' Enter CPR/ID to lookup driver', 'click');
        }
        return;
    }
    $.getJSON('/SearchCustomerDetails', { search: q }, function (res) {
        const list = (res && Array.isArray(res.data)) ? res.data : (Array.isArray(res) ? res : []);
        if (list.length > 0) {
            const c = list[0];
            $(`#cust_driver_cpr_${vid}`).val(c.customer_cr_cpr || q);
            $(`#cust_driver_${vid}`).val(c.customer_name || '');
            $(`#cust_driver_contact_no_${vid}`).val(c.customer_mobile || '');
            $(`#cust_driver_phone_${vid}`).val(c.phone_1 || '');
        } else if (typeof setupDropdown === 'function') {
            setupDropdown('dropdownContent', 'error', svgError + ' No matching customer found for "' + q + '"', 'click');
        }
    });
});

// ================= Contract Conditions Configurator =================
function buildContractConditionRow(item = {}, idx = 1) {
    const esc = v => $('<div>').text(v || '').html();
    return `
        <div class="border rounded p-3 bg-light-subtle cond-config-row">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-semibold" style="color: var(--brand-primary, #9b1838);"><i class="ri-file-list-2-line me-1"></i> Condition #<span class="cond-row-idx">${idx}</span></span>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-xs btn-outline-secondary btn-cond-up" title="Move Up"><i class="ri-arrow-up-s-line"></i></button>
                    <button type="button" class="btn btn-xs btn-outline-secondary btn-cond-down" title="Move Down"><i class="ri-arrow-down-s-line"></i></button>
                    <button type="button" class="btn btn-xs btn-outline-danger btn-cond-del" title="Remove"><i class="ri-delete-bin-line me-1"></i> Remove</button>
                </div>
            </div>
            <div class="row g-2 align-items-start">
                <div class="col-md-5">
                    <label class="form-label small text-muted mb-1">Condition (English)</label>
                    <textarea rows="2" class="form-control form-control-sm bg-white cond-label-en" placeholder="e.g. Limit of KM Per Day">${esc(item.label_en)}</textarea>
                </div>
                <div class="col-md-5">
                    <label class="form-label small text-muted mb-1 d-block text-end">Condition (Arabic / عربي)</label>
                    <textarea rows="2" class="form-control form-control-sm bg-white text-end cond-label-ar" dir="rtl" placeholder="مثال: الحد الأقصى للكيلومترات في اليوم">${esc(item.label_ar)}</textarea>
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Value / Rate</label>
                    <input type="text" class="form-control form-control-sm bg-white cond-value" value="${esc(item.condition_value)}" placeholder="e.g. 100 KM">
                    <button type="button" class="btn btn-link btn-xs p-0 mt-1 text-decoration-none btn-insert-extra-rate" title="Insert {EXTRA_DAY_RATE}">
                        <i class="ri-add-circle-line"></i> {EXTRA_DAY_RATE}
                    </button>
                </div>
            </div>
        </div>
    `;
}

function renumberConditionRows() {
    const $rows = $('#contractConditionsTbody .cond-config-row');
    $rows.each(function (i) {
        $(this).find('.cond-row-idx').text(i + 1);
    });
    if ($('#condCountBadge').length) {
        const count = $rows.length;
        $('#condCountBadge').text(count + (count === 1 ? ' Condition' : ' Conditions'));
    }
}

function loadContractConditionsForCompany(companyId) {
    $('#contractConditionsTbody').html('<div class="card border-0 shadow-xs p-4 text-center text-muted">Loading conditions...</div>');
    $.ajax({
        url: '/VehicleContractGeneration',
        type: 'POST',
        contentType: 'application/json',
        dataType: 'json',
        data: JSON.stringify({
            action: 'LoadContractConditions',
            company_id: companyId
        }),
        success: function (res) {
            const rows = (res && Array.isArray(res.data)) ? res.data : [];
            if (!rows.length) {
                $('#contractConditionsTbody').html(buildContractConditionRow({}, 1));
            } else {
                $('#contractConditionsTbody').html(rows.map((r, i) => buildContractConditionRow(r, i + 1)).join(''));
            }
            renumberConditionRows();
        },
        error: function () {
            $('#contractConditionsTbody').html('<div class="card border-0 shadow-xs p-4 text-center text-danger">Failed to load conditions.</div>');
        }
    });
}

$(document).on('click', '.btn-open-contract-conditions', function () {
    const $src = $('#reservationCompanySelect').length ? $('#reservationCompanySelect') : $('#companySelect');
    const $dst = $('#condCompanySelect');
    if ($src.length && $dst.length) {
        $dst.empty();
        $src.find('option').each(function () {
            const val = $(this).val();
            if (val && val !== 'all') {
                $dst.append($(this).clone());
            }
        });
        const preferred = (window.dcBookingContext && window.dcBookingContext.companyId) ? String(window.dcBookingContext.companyId) : ($src.val() !== 'all' ? $src.val() : '');
        if (preferred && $dst.find(`option[value="${preferred}"]`).length) {
            $dst.val(preferred);
        }
    }
    const compId = $dst.val() || 1;
    $('#contractConditionsModal').modal('show');
    loadContractConditionsForCompany(compId);
});

$(document).on('change', '#condCompanySelect', function () {
    loadContractConditionsForCompany($(this).val() || 1);
});

$(document).on('click', '#btnAddContractConditionRow', function () {
    const nextIdx = $('#contractConditionsTbody .cond-config-row').length + 1;
    if (nextIdx === 1) {
        $('#contractConditionsTbody').empty();
    }
    $('#contractConditionsTbody').append(buildContractConditionRow({}, nextIdx));
    renumberConditionRows();
});

$(document).on('click', '.btn-insert-extra-rate', function () {
    const $inp = $(this).closest('.cond-config-row').find('.cond-value');
    $inp.val('{EXTRA_DAY_RATE}').trigger('focus');
});

$(document).on('click', '.btn-cond-del', function () {
    $(this).closest('.cond-config-row').remove();
    if ($('#contractConditionsTbody .cond-config-row').length === 0) {
        $('#contractConditionsTbody').html(buildContractConditionRow({}, 1));
    }
    renumberConditionRows();
});

$(document).on('click', '.btn-cond-up', function () {
    const $row = $(this).closest('.cond-config-row');
    const $prev = $row.prev('.cond-config-row');
    if ($prev.length) {
        $row.insertBefore($prev);
        renumberConditionRows();
    }
});

$(document).on('click', '.btn-cond-down', function () {
    const $row = $(this).closest('.cond-config-row');
    const $next = $row.next('.cond-config-row');
    if ($next.length) {
        $row.insertAfter($next);
        renumberConditionRows();
    }
});

$(document).on('click', '#btnSaveContractConditions', function () {
    const compId = $('#condCompanySelect').val() || $('#reservationCompanySelect').val() || 1;
    const conditions = [];
    $('#contractConditionsTbody .cond-config-row').each(function () {
        const label_en = $.trim($(this).find('.cond-label-en').val());
        const label_ar = $.trim($(this).find('.cond-label-ar').val());
        const condition_value = $.trim($(this).find('.cond-value').val());
        if (label_en || label_ar || condition_value) {
            conditions.push({ label_en, label_ar, condition_value });
        }
    });

    const $btn = $(this);
    $btn.prop('disabled', true);
    $.ajax({
        url: '/VehicleContractGeneration',
        type: 'POST',
        contentType: 'application/json',
        dataType: 'json',
        data: JSON.stringify({
            action: 'SaveContractConditions',
            company_id: compId,
            conditions: conditions
        }),
        success: function (res) {
            $btn.prop('disabled', false);
            if (res && res.status) {
                $('#contractConditionsModal').modal('hide');
                if (typeof setupDropdown === 'function') {
                    setupDropdown('dropdownContent', 'success', svgSuccess + (res.message || 'Conditions saved!'), 'click');
                }
            } else {
                if (typeof setupDropdown === 'function') {
                    setupDropdown('dropdownContent', 'error', svgError + ((res && res.message) || 'Failed to save conditions'), 'click');
                }
            }
        },
        error: function () {
            $btn.prop('disabled', false);
            if (typeof setupDropdown === 'function') {
                setupDropdown('dropdownContent', 'error', svgError + 'Error saving conditions', 'click');
            }
        }
    });
});
