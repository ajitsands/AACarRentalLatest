<?php
session_start();

function checkLogin()
{
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        header("Location: /Logout");
        exit();
    }
}

checkLogin();
?>
<?php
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


    <!-- Helpers -->
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/js/helpers.js"></script>
   
    <script src="<?= $_ENV['BASE_URL'] ?>assets/js/config.js"></script>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css">


    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />

    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/tagify/tagify.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/spinkit/spinkit.css" />
    
    
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/quill/typography.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/quill/katex.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/quill/editor.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/dropzone/dropzone.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/flatpickr/flatpickr.css" />

     <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/sands/sands_popup.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>alertmessage/css/sands_alert_style.css">
    <style>
        .swiper {
            width: 400px;
            height: 300px;
        }

        .swiper-slide {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #fff;
            background-size: cover;
            background-position: center;
        }

        .modal {
            z-index: 10065 !important;
        }

        .modal-backdrop {
            z-index: 10060 !important;
        }

        /* Desktop / Large screens */
        @media (min-width: 992px) {
            #offcanvasCarBooking {
                --bs-offcanvas-width: 50% !important;
            }
        }

        @media (max-width: 991.98px) {
            #offcanvasCarBooking {
                --bs-offcanvas-width: 100% !important;
            }
        }

        #customerAttachmentUploadModal .modal-content,
        #addNewCustomerModal .modal-content,
        #filePreviewModal .modal-content {
            box-shadow:
                0 25px 80px rgba(0, 0, 0, 0.65),
                0 0 0 1px rgba(255, 255, 255, 0.05);
        }
        
        
        .btn-icon.btn-fab {
            block-size: calc(1.2502625rem + calc(1px * 2));
            inline-size: calc(1.2502625rem + calc(1px * 2));
        }
        
        
        /* Make modal bigger without stretching image */
                    
            #cropModal .modal-dialog {
                max-width: 80vw; /* increase from 50vw → 80vw */
                margin: 1rem auto;
            }
            
            #cropModal .modal-body {
                max-height: 90vh; /* increase height */
                overflow: hidden;
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 0.5rem; /* reduce padding for more space */
            }
            
            #cropImage {
                width: 100%;        /* take full width */
                max-height: 85vh;   /* increase height */
                display: block;
            }

       #imagePreview {
          display: flex;
          flex-wrap: wrap;
          gap: 8px;
        }
        
        #imagePreview li {
          width: 50px;
          height: 50px;
          position: relative;
          flex: 0 0 auto;
        }
        
        #imagePreview img {
          width: 100%;
          height: 100%;
          object-fit: cover;
          border-radius: 8px;
        }
        
        /* Remove button */
        #imagePreview .remove-img {
          position: absolute;
          top: -6px;
          right: -6px;
          width: 18px;
          height: 18px;
          font-size: 12px;
          padding: 0;
          border-radius: 50%;
          display: flex;
          align-items: center;
          justify-content: center;
        }
        #imageModal {
          display: none;
          position: fixed;
          top: 0;
          left: 0;
          width: 100%;
          height: 100%;
          background: rgba(0, 0, 0, 0.85);
          justify-content: center;
          align-items: center;
          padding: 15px;
          box-sizing: border-box;
          z-index: 9999;
        }
        #imageModal img {
          max-width: 90vw;
          max-height: 90vh;
        }
        #closeModal {
          position: absolute;
          top: 15px;
          right: 20px;
          color: white;
          font-size: 28px;
          cursor: pointer;
          z-index: 10000;
        }
        #rentalCarImages li {
          width: 60px;
          height: 60px;
          overflow: hidden;
          border-radius: 50%; /* keep avatar circle */
          display: flex;
          align-items: center;
          justify-content: center;
        }
        
        #rentalCarImages img {
          width: 100%;
          height: 100%;
          object-fit: cover;   /* Ã¢Å“â€¦ fills properly */
          border-radius: 50%;
        }
        .customdataTable tbody tr,
        .customdataTable tbody tr td,
        table.dataTable tbody tr,
        table.dataTable tbody tr td,
        #pricingTable tbody tr,
        #pricingTable tbody tr td {
            cursor: pointer;
            outline: none !important;
            box-shadow: none !important;
        }

        .customdataTable tbody tr:focus,
        .customdataTable tbody tr:active,
        .customdataTable tbody tr:focus-visible,
        .customdataTable tbody tr td:focus,
        .customdataTable tbody tr td:active,
        table.dataTable tbody tr:focus,
        table.dataTable tbody tr:active,
        table.dataTable tbody tr:focus-visible,
        table.dataTable tbody tr td:focus,
        table.dataTable tbody tr td:active,
        #pricingTable tbody tr:focus,
        #pricingTable tbody tr:active,
        #pricingTable tbody tr:focus-visible,
        #pricingTable tbody tr td:focus,
        #pricingTable tbody tr td:active {
            outline: none !important;
            box-shadow: none !important;
        }

        /* Selected row and all child cells in ALL states (normal, hover, active, striped) */
        .customdataTable tbody tr.selected,
        .customdataTable tbody tr.selected > td,
        .customdataTable tbody tr.selected > th,
        .customdataTable tbody tr.selected:hover,
        .customdataTable tbody tr.selected:hover > td,
        .customdataTable tbody tr.selected:hover > th,
        table.dataTable tbody tr.selected,
        table.dataTable tbody tr.selected > td,
        table.dataTable tbody tr.selected > th,
        table.dataTable tbody tr.selected:hover,
        table.dataTable tbody tr.selected:hover > td,
        table.dataTable tbody tr.selected:hover > th,
        table.dataTable.table-hover tbody tr.selected:hover,
        table.dataTable.table-hover tbody tr.selected:hover > *,
        table.dataTable.table-striped tbody tr.selected,
        table.dataTable.table-striped tbody tr.selected > *,
        table.dataTable.table-striped tbody tr.selected:hover,
        table.dataTable.table-striped tbody tr.selected:hover > *,
        table.dataTable.table-striped > tbody > tr:nth-of-type(odd).selected,
        table.dataTable.table-striped > tbody > tr:nth-of-type(odd).selected > *,
        #pricingTable tbody tr.selected,
        #pricingTable tbody tr.selected > td,
        #pricingTable tbody tr.selected > th,
        #pricingTable tbody tr.selected:hover,
        #pricingTable tbody tr.selected:hover > td,
        #pricingTable tbody tr.selected:hover > th {
            --bs-table-bg-state: var(--brand-primary) !important;
            --bs-table-bg-type: var(--brand-primary) !important;
            --bs-table-accent-bg: var(--brand-primary) !important;
            --bs-table-bg: var(--brand-primary) !important;
            background-color: var(--brand-primary) !important;
            color: #ffffff !important;
            box-shadow: inset 0 0 0 9999px var(--brand-primary) !important;
            outline: none !important;
        }

        /* Unselected row hover state */
        .customdataTable tbody tr:not(.selected):hover,
        .customdataTable tbody tr:not(.selected):hover > td,
        .customdataTable tbody tr:not(.selected):hover > th,
        table.dataTable tbody tr:not(.selected):hover,
        table.dataTable tbody tr:not(.selected):hover > td,
        table.dataTable tbody tr:not(.selected):hover > th,
        table.dataTable.table-hover tbody tr:not(.selected):hover > *,
        #pricingTable tbody tr:not(.selected):hover,
        #pricingTable tbody tr:not(.selected):hover > td,
        #pricingTable tbody tr:not(.selected):hover > th {
            background-color: rgba(var(--brand-primary-rgb), 0.12) !important;
            color: inherit !important;
        }

        /* Responsive tabs and padding adjustments */
        @media (max-width: 991.98px) {
            .container-p-y {
                padding-top: 15px !important;
            }
            .nav-align-left {
                flex-direction: column !important;
            }
            .nav-align-left > .nav-pills {
                margin-right: 0 !important;
                margin-bottom: 1rem !important;
                flex-direction: row !important;
                flex-wrap: wrap !important;
                justify-content: flex-start !important;
            }
            .nav-align-left > .tab-content {
                width: 100% !important;
            }
        }
        @media (min-width: 992px) {
            .container-p-y {
                padding-top: 55px !important;
            }
        }
       .custom-modal-header {
    background: var(--brand-nav-gradient, linear-gradient(135deg, var(--brand-primary), var(--brand-accent, var(--brand-primary))));
    color: white !important; 
    border-bottom: none;
}

.custom-modal-header .modal-title {
    color: #fff;
}

.custom-modal-header .btn-close {
    filter: invert(1); /* makes the close (X) icon white */
    opacity: 1;
}

/* BULLETPROOF DATATABLES ROW HIGHLIGHT OVERRIDE FOR BOOTSTRAP 5 */
#vehicleCategoryTable tbody tr, #vehicleBrandTable tbody tr, #vehicleModelTable tbody tr, #vehicleModelPricingTable tbody tr, #pricingTable tbody tr {
    cursor: pointer;
}

#vehicleCategoryTable tbody tr.selected, #vehicleCategoryTable tbody tr.selected > *,
#vehicleBrandTable tbody tr.selected, #vehicleBrandTable tbody tr.selected > *,
#vehicleModelTable tbody tr.selected, #vehicleModelTable tbody tr.selected > *,
#vehicleModelPricingTable tbody tr.selected, #vehicleModelPricingTable tbody tr.selected > *,
#pricingTable tbody tr.selected, #pricingTable tbody tr.selected > * {
    --bs-table-bg-state: var(--brand-primary) !important;
    --bs-table-bg-type: var(--brand-primary) !important;
    --bs-table-accent-bg: var(--brand-primary) !important;
    --bs-table-bg: var(--brand-primary) !important;
    --bs-table-color-state: #ffffff !important;
    --bs-table-color: #ffffff !important;
    background-color: var(--brand-primary) !important;
    color: #ffffff !important;
    box-shadow: inset 0 0 0 9999px var(--brand-primary) !important;
    outline: none !important;
}

#vehicleCategoryTable tbody tr:not(.selected):hover, #vehicleCategoryTable tbody tr:not(.selected):hover > *,
#vehicleBrandTable tbody tr:not(.selected):hover, #vehicleBrandTable tbody tr:not(.selected):hover > *,
#vehicleModelTable tbody tr:not(.selected):hover, #vehicleModelTable tbody tr:not(.selected):hover > *,
#vehicleModelPricingTable tbody tr:not(.selected):hover, #vehicleModelPricingTable tbody tr:not(.selected):hover > *,
#pricingTable tbody tr:not(.selected):hover, #pricingTable tbody tr:not(.selected):hover > * {
    --bs-table-bg-state: rgba(var(--brand-primary-rgb), 0.12) !important;
    --bs-table-bg-type: rgba(var(--brand-primary-rgb), 0.12) !important;
    --bs-table-accent-bg: rgba(var(--brand-primary-rgb), 0.12) !important;
    --bs-table-bg: rgba(var(--brand-primary-rgb), 0.12) !important;
    background-color: rgba(var(--brand-primary-rgb), 0.12) !important;
    color: inherit !important;
    box-shadow: inset 0 0 0 9999px rgba(var(--brand-primary-rgb), 0.12) !important;
}

</style>

</head>

<body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-navbar-full layout-horizontal layout-without-menu">
        <div class="layout-container">
            <!-- Navbar -->
            <?php include ROOT_PATH . '/view/templates/nav.php'; ?>
            <!-- / Navbar -->

            <!-- Layout container -->
            <div class="layout-page">
                <!-- Content wrapper -->
                <div class="content-wrapper">
                    <!-- Menu -->
                    <?php include ROOT_PATH . '/view/templates/menu.php'; ?>
                    <!-- / Menu -->

                    <!-- Content -->
                    <div class="container-fluid flex-grow-1 container-p-y" style="padding-top: 55px !important">
                        
                        <?php include ROOT_PATH . '/view/templates/VehicleMasterConfiguration/VehicleMasterConfigurationBody.php'; ?>
                         <?php include ROOT_PATH . '/view/templates/VehicleMasterConfiguration/crop_modal.php'; ?>
                        <?php include ROOT_PATH . '/view/templates/VehicleMasterConfiguration/image_preview_modal.php'; ?>
                         <?php include ROOT_PATH . '/view/templates/VehicleMasterConfiguration/pricingMasterModal.php'; ?>
                         
                        <!--/ Layout Demo -->
                    </div>
                    <!--/ Content -->

                    <!-- Footer -->
                    <?php include ROOT_PATH . '/view/templates/footer.php'; ?>
                    <!-- / Footer -->

                    <div class="content-backdrop fade"></div>
                </div>
                <!--/ Content wrapper -->
            </div>

            <!--/ Layout container -->
        </div>
    </div>
  
 <div id="dropdownContent" style="text-align:center;"></div>    
<!--Cropping image Before Upload Modal-->
<!-- Crop Modal -->
<div class="modal fade" id="cropModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Crop Vehicle Image</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <img id="cropImage" src="" alt="Crop Image" style="max-width: 100%; display: block; margin: auto;">
      </div>
      <div class="modal-footer">
        <button id="cropAndUpload" class="btn btn-primary">Crop & Upload</button>
      </div>
    </div>
  </div>
</div>






    <?php include ROOT_PATH . '/view/templates/scripts.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>

    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/js/forms-selects.js"></script>
    
    <script src="<?= $_ENV['BASE_URL'] ?>assets/sands/settings.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/sands/sands_popup.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>alertmessage/js/sandsalert.js"></script>
    
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/quill/katex.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/quill/quill.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/select2/select2.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/dropzone/dropzone.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/jquery-repeater/jquery-repeater.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/flatpickr/flatpickr.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/tagify/tagify.js"></script>
    
    <!--<script src="<?= $_ENV['BASE_URL'] ?>assets/js/app-ecommerce-product-add.js"></script>-->
    <script src="<?= $_ENV['BASE_URL'] ?>assets/js/vehicles_add.js"></script>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>

    <!-- Page JS -->
    <script>

$(document).ready(function () {
    const baseUrl = window.location.origin;
    let cropper;
    let croppedBlob = null;
    $(document).on('click', '.preview-image', function () {

    let imageUrl = $(this).data('image');

    // Clear previous modal content
    $('#vehicleCarouselIndicators').html('');
    $('#vehicleCarouselInner').html('');

    // Indicator
    $('#vehicleCarouselIndicators').append(`
        <button type="button" data-bs-target="#modalCarouselControls" 
            data-bs-slide-to="0" class="active"></button>
    `);

    // Image
    $('#vehicleCarouselInner').append(`
        <div class="carousel-item active">
            <img src="${imageUrl}" 
                 class="d-block w-100"
                 style="max-height:400px; object-fit:contain;">
        </div>
    `);

    // Show modal
    $('#modalimages').modal('show');
});
$('#cropModal').on('shown.bs.modal', function () {

    cropper = new Cropper(document.getElementById('cropImage'));

}).on('hidden.bs.modal', function () {

    cropper.destroy();
    cropper = null;

});



function openCropperModal(file, previewTargetId) {

    let reader = new FileReader();

    reader.onload = function (event) {

        // set image in crop modal
        $('#cropImage').attr('src', event.target.result);

        // store preview target globally
        $('#cropImage').data('preview-target', previewTargetId);

        $('#cropModal').modal('show');
    };

    reader.readAsDataURL(file);
}

$('#cropBtn').click(function () {

    let canvas = cropper.getCroppedCanvas({
        aspectRatio: 1,
    viewMode: 1,
    autoCropArea: 0.8, // ðŸ‘ˆ increase this (default ~0.5)
    responsive: true
    });

    canvas.toBlob(function (blob) {

        croppedBlob = blob;

        let previewUrl = URL.createObjectURL(blob);
    let previewTarget = $('#cropImage').data('preview-target');
        $(previewTarget).html(`
            <li>
                <img src="${previewUrl}" 
                class="preview-image"
                data-image="${previewUrl}"
                     style="width:80px;height:80px;object-fit:cover;border-radius:6px;">
            </li>
        `);

        $('#cropModal').modal('hide');
    });

});

// Category Master
$('#saveCategoryData').on('click', function (e) {
    e.preventDefault();
    if (!$('#categoryName').val()) {
                setupDropdown('dropdownContent', 'error', svgError + "Please provide category name", 'click');
                return false;
        }
    if (!$('#categoryDescription').val()) {
        setupDropdown('dropdownContent', 'error', svgError + "Please provide category description", 'click');
        return false;
    } 
    if (!$('#categoryStatus').val()) {
        setupDropdown('dropdownContent', 'error', svgError + "Please select status", 'click');
        return false;
    } 
    let cate_id=  $('#categoryId').val();   
    let formData = new FormData();
    formData.append('id', $('#categoryId').val()); // empty = add
    formData.append('categoryName', $('#categoryName').val());
    formData.append('categoryDescription', $('#categoryDescription').val());
    formData.append('status', $('#categoryStatus').val());

     if (croppedBlob) {
        formData.append('categoryImage', croppedBlob, 'default.jpg');
    }

    formData.append('action', 'save_category');

    $.ajax({
        url: '/MasterConfigurationController',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        success: function (res) {
            let data = JSON.parse(res);

            if (data.success) {
                setupDropdown(
                        'dropdownContent',
                        'success',
                        svgSuccess + (cate_id ? "Category updated successfully" : "Category added successfully"),
                        'click'
                    );
                load_category_list(); // reload table
                resetCategoryForm();
            }
        }
    });
});
function resetCategoryForm() {
    $('#categoryId').val('');
    $('#categoryName').val('');
    $('#categoryDescription').val('');
    $('#categoryImages').val('');
    $('#categoryimagePreview').html('');
    $('#categoryStatus').val('Active');
    $('#saveCategoryData').html('<i class="ri-save-line me-1"></i> Save');
    $('#categoryStatusBadge').attr('class', 'badge bg-label-success').text('New Entry');
    $('#toggleCategoryStatusBtn').addClass('d-none');

    if ($.fn.DataTable.isDataTable('#vehicleCategoryTable')) {
        $('#vehicleCategoryTable').DataTable().$('tr.selected').removeClass('selected');
    }
    croppedBlob = null;
}

$('#categoryImages').on('change', function () {
 
    let file = this.files[0];
    if (!file) return;

    croppedBlob = null;

    if (!file.type.startsWith('image/')) {
        setupDropdown('dropdownContent', 'error', svgError + "Only images allowed", 'click');
        $(this).val('');
        return;
    }

    let maxSize = 2 * 1024 * 1024;
    if (file.size > maxSize) {
        setupDropdown('dropdownContent', 'error', svgError + "Image must be less than 2MB", 'click');
        $(this).val('');
        return;
    }

    openCropperModal(file, '#categoryimagePreview');
});

load_category_list();
function load_category_list() {
  if ($.fn.DataTable.isDataTable('#vehicleCategoryTable')) {
    $('#vehicleCategoryTable').DataTable().destroy();
    $('#vehicleCategoryTable tbody').empty();
  }

  let categorytable = $('#vehicleCategoryTable').DataTable({
    processing: true,
    serverSide: false,
    responsive: true,
    autoWidth: false,
    paging: true,
    pageLength: 10,
    lengthChange: false,
    info: true,
    ordering: false,
    searching: true,
    dom: '<"row"<"col-12">><"row"<"col-12"tr>><"row"<"col-6"i><"col-6"p>>',

    ajax: {
        url: '/MasterConfigurationController',
        type: 'POST',
        data: {
            action: 'get_categories'
        },
       dataSrc: function (json) {
        return json.data.data;
    }
    },

    columns: [
        {
            data: null,
            render: function (data, type, row, meta) {
                return meta.row + meta.settings._iDisplayStart + 1;
            }
        },
        { data: 'category_name' },
        {
            data: 'category_status',
            render: function (data, type, row) {
                if (data === 'Active') {
                    return `<span class="badge bg-label-success">Active</span>`;
                } else {
                    return `<span class="badge bg-label-danger">Inactive</span>`;
                }
            }
        }
    ]
});

  $('#vehicleCategorySearch').off('keyup').on('keyup', function() {
    categorytable.search(this.value).draw();
  });
}

$('#vehicleCategoryTable tbody').on('click', 'tr', function () {
    let categorytable = $('#vehicleCategoryTable').DataTable();
    categorytable.$('tr.selected').removeClass('selected');
    $(this).addClass('selected');
    $(this).siblings().css({'background-color': '', 'color': '', '--bs-table-bg': '', '--bs-table-color': '', '--bs-table-accent-bg': '', 'box-shadow': ''});
    $(this).siblings().find('*').css({'background-color': '', 'color': '', '--bs-table-bg': '', '--bs-table-color': '', '--bs-table-accent-bg': '', 'box-shadow': ''});
    $(this).css({'background-color': '#2b54b8', 'color': '#ffffff', '--bs-table-bg': '#2b54b8', '--bs-table-color': '#ffffff', '--bs-table-accent-bg': '#2b54b8', 'box-shadow': 'inset 0 0 0 9999px #2b54b8'});
    $(this).find('*').css({'background-color': '#2b54b8', 'color': '#ffffff', '--bs-table-bg': '#2b54b8', '--bs-table-color': '#ffffff', '--bs-table-accent-bg': '#2b54b8', 'box-shadow': 'inset 0 0 0 9999px #2b54b8'});

    this.blur();
    resetCategoryForm();
    let data = categorytable.row(this).data();
    if (data) {
        loadCategoryForEdit(data);
    }
});

function loadCategoryForEdit(data) {
    $('#saveCategoryData').html('<i class="ri-save-line me-1"></i> Update Category');
    $('#categoryStatus').val(data.category_status || 'Active');
    $('#categoryId').val(data.ids);
    $('#categoryName').val(data.category_name);
    $('#categoryDescription').val(data.category_description);

    let status = data.category_status || 'Active';
    if (status === 'Active') {
        $('#categoryStatusBadge').attr('class', 'badge bg-label-success').text('Active');
        $('#toggleCategoryStatusBtn')
            .removeClass('d-none btn-success')
            .addClass('btn-warning')
            .html('<i class="ri-close-circle-line me-1"></i> Deactivate');
    } else {
        $('#categoryStatusBadge').attr('class', 'badge bg-label-danger').text('Inactive');
        $('#toggleCategoryStatusBtn')
            .removeClass('d-none btn-warning')
            .addClass('btn-success')
            .html('<i class="ri-checkbox-circle-line me-1"></i> Activate');
    }

    if (data.category_image) {
        let imageUrl = 'httpdocs/images/vehicle_category_images/' + data.category_image;
        $('#categoryimagePreview').html(`
            <li>
                <img src="${imageUrl}" 
                class="preview-image"
                data-image="${imageUrl}"
                     style="width:80px;height:80px;object-fit:cover;border-radius:6px;">
            </li>
        `);
    }
}

$('#btn_category_cancel').click(function () {
    resetCategoryForm();
});


// Brand Master
$('#saveBrandData').on('click', function (e) {
    e.preventDefault();
    if (!$('#brandName').val()) {
                setupDropdown('dropdownContent', 'error', svgError + "Please provide brand name", 'click');
                return false;
        }
   
    if (!$('#brandStatus').val()) {
        setupDropdown('dropdownContent', 'error', svgError + "Please select status", 'click');
        return false;
    } 
    let brand_id=  $('#brandId').val();   
    let formData = new FormData();
    formData.append('brand_id', $('#brandId').val()); // empty = add
    formData.append('brandName', $('#brandName').val());
    formData.append('brandDescription', $('#brandDescription').val());
    formData.append('brand_status', $('#brandStatus').val());

     if (croppedBlob) {
        formData.append('brandImage', croppedBlob, 'default.jpg');
    }

    formData.append('action', 'save_brand');

    $.ajax({
        url: '/MasterConfigurationController',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        success: function (res) {
            let data = JSON.parse(res);

            if (data.success) {
                setupDropdown(
                        'dropdownContent',
                        'success',
                        svgSuccess + (brand_id ? "Brand updated successfully" : "Brand added successfully"),
                        'click'
                    );
                load_brand_list(); // reload table
                resetBrandForm();
            }
        }
    });
});
function resetBrandForm() {
    $('#brandId').val('');
    $('#brandName').val('');
    $('#brandDescription').val('');
    $('#brandImages').val('');
    $('#brandimagePreview').html('');
    $('#brandStatus').val('Active');
    $('#saveBrandData').html('<i class="ri-save-line me-1"></i> Save');
    $('#brandStatusBadge').attr('class', 'badge bg-label-success').text('New Entry');
    $('#toggleBrandStatusBtn').addClass('d-none');

    if ($.fn.DataTable.isDataTable('#vehicleBrandTable')) {
        $('#vehicleBrandTable').DataTable().$('tr.selected').removeClass('selected');
    }
    croppedBlob = null;
}

$('#brandImages').on('change', function () {
 
    let file = this.files[0];
    if (!file) return;

    croppedBlob = null;

    if (!file.type.startsWith('image/')) {
        setupDropdown('dropdownContent', 'error', svgError + "Only images allowed", 'click');
        $(this).val('');
        return;
    }

    let maxSize = 2 * 1024 * 1024;
    if (file.size > maxSize) {
        setupDropdown('dropdownContent', 'error', svgError + "Image must be less than 2MB", 'click');
        $(this).val('');
        return;
    }

    openCropperModal(file, '#brandimagePreview');
});

load_brand_list();
function load_brand_list() {
  if ($.fn.DataTable.isDataTable('#vehicleBrandTable')) {
    $('#vehicleBrandTable').DataTable().destroy();
    $('#vehicleBrandTable tbody').empty();
  }

  let brandtable = $('#vehicleBrandTable').DataTable({
    processing: true,
    serverSide: false,
    responsive: true,
    autoWidth: false,
    paging: true,
    pageLength: 10,
    lengthChange: false,
    info: true,
    ordering: false,
    searching: true,
    dom: '<"row"<"col-12">><"row"<"col-12"tr>><"row"<"col-6"i><"col-6"p>>',

    ajax: {
        url: '/MasterConfigurationController',
        type: 'POST',
        data: {
            action: 'get_brand'
        },
       dataSrc: function (json) {
        return json.data.data;
    }
    },

    columns: [
        {
            data: null,
            render: function (data, type, row, meta) {
                return meta.row + meta.settings._iDisplayStart + 1;
            }
        },
        { data: 'brand_name' },
        {
            data: 'brand_status',
            render: function (data, type, row) {
                if (data === 'Active') {
                    return `<span class="badge bg-label-success">Active</span>`;
                } else {
                    return `<span class="badge bg-label-danger">Inactive</span>`;
                }
            }
        }
    ]
});

  $('#vehicleBrandSearch').off('keyup').on('keyup', function() {
    brandtable.search(this.value).draw();
  });
}

$('#vehicleBrandTable tbody').on('click', 'tr', function () {
    let brandtable = $('#vehicleBrandTable').DataTable();
    brandtable.$('tr.selected').removeClass('selected');
    $(this).addClass('selected');
    $(this).siblings().css({'background-color': '', 'color': '', '--bs-table-bg': '', '--bs-table-color': '', '--bs-table-accent-bg': '', 'box-shadow': ''});
    $(this).siblings().find('*').css({'background-color': '', 'color': '', '--bs-table-bg': '', '--bs-table-color': '', '--bs-table-accent-bg': '', 'box-shadow': ''});
    $(this).css({'background-color': '#2b54b8', 'color': '#ffffff', '--bs-table-bg': '#2b54b8', '--bs-table-color': '#ffffff', '--bs-table-accent-bg': '#2b54b8', 'box-shadow': 'inset 0 0 0 9999px #2b54b8'});
    $(this).find('*').css({'background-color': '#2b54b8', 'color': '#ffffff', '--bs-table-bg': '#2b54b8', '--bs-table-color': '#ffffff', '--bs-table-accent-bg': '#2b54b8', 'box-shadow': 'inset 0 0 0 9999px #2b54b8'});

    this.blur();
    resetBrandForm();
    let data = brandtable.row(this).data();
    if (data) {
        loadBrandForEdit(data);
    }
});

function loadBrandForEdit(data) {
    $('#saveBrandData').html('<i class="ri-save-line me-1"></i> Update Brand');
    $('#brandStatus').val(data.brand_status || 'Active');
    $('#brandId').val(data.ids);
    $('#brandName').val(data.brand_name);
    $('#brandDescription').val(data.brand_description);

    let status = data.brand_status || 'Active';
    if (status === 'Active') {
        $('#brandStatusBadge').attr('class', 'badge bg-label-success').text('Active');
        $('#toggleBrandStatusBtn')
            .removeClass('d-none btn-success')
            .addClass('btn-warning')
            .html('<i class="ri-close-circle-line me-1"></i> Deactivate');
    } else {
        $('#brandStatusBadge').attr('class', 'badge bg-label-danger').text('Inactive');
        $('#toggleBrandStatusBtn')
            .removeClass('d-none btn-warning')
            .addClass('btn-success')
            .html('<i class="ri-checkbox-circle-line me-1"></i> Activate');
    }

    if (data.brand_image) {
        let imageUrl = 'httpdocs/images/vehicle_brand_images/' + data.brand_image;
        $('#brandimagePreview').html(`
            <li>
                <img src="${imageUrl}" 
                class="preview-image"
                data-image="${imageUrl}"
                     style="width:80px;height:80px;object-fit:cover;border-radius:6px;">
            </li>
        `);
    }
}

$('#btn_brand_cancel').click(function () {
    resetBrandForm();
});

// Vehicle Model
    $('#vehicleCategory').select2({
        placeholder: "Select Model",
        allowClear: true,
        width: '100%'
    });
    
    categoryloadDropdown();

    function categoryloadDropdown() {
       $('#dropdownContainerCategory').html(`
            <div class="text-center p-3">
                <div class="spinner-border text-primary" role="status"></div>
                <div class="mt-2">Loading category...</div>
            </div>
        `);
        $.ajax({
            url: '/LoadCategorySelect',
            type: 'GET',
            success: function (response) {
                $('#dropdownContainerCategory').html(response);

                $('#vehicleCategory').select2({
                    placeholder: "Select Category",
                    allowClear: true,
                    width: '100%'
                });
            },
        error: function (xhr, status, error) {
            $('#dropdownContainerCategory').html(`
            <div class="text-center p-3">
                <div class="mt-2">Error loading data</div>
            </div>`);
            
            console.error(error);
        }
        });
    }
    
    $('#vehicleBrand').select2({
        placeholder: "Select Brand",
        allowClear: true,
        width: '100%'
    });
    
    brandloadDropdown();

    function brandloadDropdown() {
       $('#dropdownContainerBrand').html(`
            <div class="text-center p-3">
                <div class="spinner-border text-primary" role="status"></div>
                <div class="mt-2">Loading brand...</div>
            </div>
        `);
        $.ajax({
            url: '/LoadBrandSelect',
            type: 'GET',
            success: function (response) {
                $('#dropdownContainerBrand').html(response);

                $('#vehicleBrand').select2({
                    placeholder: "Select Brand",
                    allowClear: true,
                    width: '100%'
                });
            },
        error: function (xhr, status, error) {
            $('#dropdownContainerBrand').html(`
            <div class="text-center p-3">
                <div class="mt-2">Error loading data</div>
            </div>`);
            
            console.error(error);
        }
        });
    }
$('#saveModelData').on('click', function (e) {
    e.preventDefault();
    if (!$('#vehicleCategory').val()) {
                setupDropdown('dropdownContent', 'error', svgError + "Please select category", 'click');
                return false;
        }
   
   if (!$('#vehicleBrand').val()) {
                setupDropdown('dropdownContent', 'error', svgError + "Please select brand", 'click');
                return false;
        }
   
    if (!$('#modelName').val()) {
                setupDropdown('dropdownContent', 'error', svgError + "Please provide model name", 'click');
                return false;
        }
   
    if (!$('#modelStatus').val()) {
        setupDropdown('dropdownContent', 'error', svgError + "Please select status", 'click');
        return false;
    } 
    let model_id=  $('#modelId').val();   
    let formData = new FormData();
    formData.append('model_id', $('#modelId').val()); // empty = add
    formData.append('modelName', $('#modelName').val());
    formData.append('modelDescription', $('#modelDescription').val());
    formData.append('model_status', $('#modelStatus').val());
    formData.append('category_id', $('#vehicleCategory').val());
    formData.append('brand_id', $('#vehicleBrand').val());

     if (croppedBlob) {
        formData.append('modelImage', croppedBlob, 'default.jpg');
    }

    formData.append('action', 'save_model');

    $.ajax({
        url: '/MasterConfigurationController',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        success: function (res) {
            let data = JSON.parse(res);

            if (data.success) {
                setupDropdown(
                        'dropdownContent',
                        'success',
                        svgSuccess + (model_id ? "Model updated successfully" : "Model added successfully"),
                        'click'
                    );
                load_model_list(); // reload table
                resetModelForm();
            }
        }
    });
});
function resetModelForm() {
    $('#modelId').val('');
    $('#modelName').val('');
    $('#modelDescription').val('');
    $('#modelImages').val('');
    $('#modelimagePreview').html('');
    $('#vehicleCategory').val('0').trigger('change');
    $('#vehicleBrand').val('0').trigger('change');
    $('#modelStatus').val('Active');
    $('#saveModelData').html('<i class="ri-save-line me-1"></i> Save');
    $('#modelStatusBadge').attr('class', 'badge bg-label-success').text('New Entry');
    $('#toggleModelStatusBtn').addClass('d-none');

    if ($.fn.DataTable.isDataTable('#vehicleModelTable')) {
        $('#vehicleModelTable').DataTable().$('tr.selected').removeClass('selected');
    }
    croppedBlob = null;
}

$('#modelImages').on('change', function () {
 
    let file = this.files[0];
    if (!file) return;

    croppedBlob = null;

    if (!file.type.startsWith('image/')) {
        setupDropdown('dropdownContent', 'error', svgError + "Only images allowed", 'click');
        $(this).val('');
        return;
    }

    let maxSize = 2 * 1024 * 1024;
    if (file.size > maxSize) {
        setupDropdown('dropdownContent', 'error', svgError + "Image must be less than 2MB", 'click');
        $(this).val('');
        return;
    }

    openCropperModal(file, '#modelimagePreview');
});

load_model_list();
function load_model_list() {
  if ($.fn.DataTable.isDataTable('#vehicleModelTable')) {
    $('#vehicleModelTable').DataTable().destroy();
    $('#vehicleModelTable tbody').empty();
  }

  let modeltable = $('#vehicleModelTable').DataTable({
    processing: true,
    serverSide: false,
    responsive: true,
    autoWidth: false,
    paging: true,
    pageLength: 10,
    lengthChange: false,
    info: true,
    ordering: false,
    searching: true,
    dom: '<"row"<"col-12">><"row"<"col-12"tr>><"row"<"col-6"i><"col-6"p>>',

    ajax: {
        url: '/MasterConfigurationController',
        type: 'POST',
        data: {
            action: 'get_model'
        },
       dataSrc: function (json) {
        return json.data.data;
    }
    },

    columns: [
        {
            data: null,
            render: function (data, type, row, meta) {
                return meta.row + meta.settings._iDisplayStart + 1;
            }
        },
        { data: 'modal_name' },
        {
            data: 'model_status',
            render: function (data, type, row) {
                if (data === 'Active') {
                    return `<span class="badge bg-label-success">Active</span>`;
                } else {
                    return `<span class="badge bg-label-danger">Inactive</span>`;
                }
            }
        }
    ]
});

  $('#vehicleModelSearch').off('keyup').on('keyup', function() {
    modeltable.search(this.value).draw();
  });
}

$('#vehicleModelTable tbody').on('click', 'tr', function () {
    let modeltable = $('#vehicleModelTable').DataTable();
    modeltable.$('tr.selected').removeClass('selected');
    $(this).addClass('selected');
    $(this).siblings().css({'background-color': '', 'color': '', '--bs-table-bg': '', '--bs-table-color': '', '--bs-table-accent-bg': '', 'box-shadow': ''});
    $(this).siblings().find('*').css({'background-color': '', 'color': '', '--bs-table-bg': '', '--bs-table-color': '', '--bs-table-accent-bg': '', 'box-shadow': ''});
    $(this).css({'background-color': '#2b54b8', 'color': '#ffffff', '--bs-table-bg': '#2b54b8', '--bs-table-color': '#ffffff', '--bs-table-accent-bg': '#2b54b8', 'box-shadow': 'inset 0 0 0 9999px #2b54b8'});
    $(this).find('*').css({'background-color': '#2b54b8', 'color': '#ffffff', '--bs-table-bg': '#2b54b8', '--bs-table-color': '#ffffff', '--bs-table-accent-bg': '#2b54b8', 'box-shadow': 'inset 0 0 0 9999px #2b54b8'});

    this.blur();
    resetModelForm();
    let data = modeltable.row(this).data();
    if (data) {
        loadModelForEdit(data);
    }
});

function loadModelForEdit(data) {
    $('#saveModelData').html('<i class="ri-save-line me-1"></i> Update Model');
    $('#modelStatus').val(data.model_status || 'Active');
    $('#vehicleCategory').val(data.category_id).trigger('change');
    $('#vehicleBrand').val(data.brand_id).trigger('change');
    $('#modelId').val(data.ids);
    $('#modelName').val(data.modal_name);
    $('#modelDescription').val(data.model_description);

    let status = data.model_status || 'Active';
    if (status === 'Active') {
        $('#modelStatusBadge').attr('class', 'badge bg-label-success').text('Active');
        $('#toggleModelStatusBtn')
            .removeClass('d-none btn-success')
            .addClass('btn-warning')
            .html('<i class="ri-close-circle-line me-1"></i> Deactivate');
    } else {
        $('#modelStatusBadge').attr('class', 'badge bg-label-danger').text('Inactive');
        $('#toggleModelStatusBtn')
            .removeClass('d-none btn-warning')
            .addClass('btn-success')
            .html('<i class="ri-checkbox-circle-line me-1"></i> Activate');
    }

    if (data.vehicle_modal_pic) {
        let imageUrl = 'httpdocs/images/vehicle_model_images/' + data.vehicle_modal_pic;
        $('#modelimagePreview').html(`
            <li>
                <img src="${imageUrl}" 
                class="preview-image"
                data-image="${imageUrl}"
                     style="width:80px;height:80px;object-fit:cover;border-radius:6px;">
            </li>
        `);
    }
}

$('#btn_model_cancel').click(function () {
    resetModelForm();
});

// Master Status Change via SaNDSAlert popup
let pendingMasterType = null;
let pendingMasterId = null;
let pendingMasterStatus = null;

$(document).on('click', '#toggleCategoryStatusBtn', function(e) {
    e.preventDefault();
    pendingMasterType = 'category';
    pendingMasterId = $('#categoryId').val();
    pendingMasterStatus = $('#categoryStatus').val() || 'Active';
    triggerMasterStatusAlert();
});

$(document).on('click', '#toggleBrandStatusBtn', function(e) {
    e.preventDefault();
    pendingMasterType = 'brand';
    pendingMasterId = $('#brandId').val();
    pendingMasterStatus = $('#brandStatus').val() || 'Active';
    triggerMasterStatusAlert();
});

$(document).on('click', '#toggleModelStatusBtn', function(e) {
    e.preventDefault();
    pendingMasterType = 'model';
    pendingMasterId = $('#modelId').val();
    pendingMasterStatus = $('#modelStatus').val() || 'Active';
    triggerMasterStatusAlert();
});

function triggerMasterStatusAlert() {
    if (!pendingMasterId) {
        setupDropdown('dropdownContent', 'error', svgError + 'No item selected to change status', 'click');
        return;
    }
    SaNDSAlert(
        'Are you sure you want to change the status?',
        'ChangeMasterStatus',
        'warning',
        '#f39c12',
        'Yes Change',
        'Cancel',
        'Change Status'
    );
}

$(document).on('click', '#msg_popup_confirmed', function() {
    let action = $('#message_matter').attr('data-switch-values');
    if (action === 'ChangeMasterStatus' && pendingMasterType && pendingMasterId) {
        let newStatus = (pendingMasterStatus === 'Active') ? 'Inactive' : 'Active';
        executeMasterStatusUpdate(pendingMasterType, pendingMasterId, newStatus);
    }
    closePopup();
});

$(document).on('click', '#msg_popup_canceled', function() {
    closePopup();
});

function closePopup() {
    $('#popupOverlay').hide();
    $('#popupContainer').hide();
}

function executeMasterStatusUpdate(type, id, newStatus) {
    let formData = new FormData();
    if (type === 'category') {
        formData.append('id', id);
        formData.append('categoryName', $('#categoryName').val());
        formData.append('categoryDescription', $('#categoryDescription').val());
        formData.append('status', newStatus);
        formData.append('action', 'save_category');
    } else if (type === 'brand') {
        formData.append('brand_id', id);
        formData.append('brandName', $('#brandName').val());
        formData.append('brandDescription', $('#brandDescription').val());
        formData.append('brand_status', newStatus);
        formData.append('action', 'save_brand');
    } else if (type === 'model') {
        formData.append('model_id', id);
        formData.append('modelName', $('#modelName').val());
        formData.append('modelDescription', $('#modelDescription').val());
        formData.append('category_id', $('#vehicleCategory').val());
        formData.append('brand_id', $('#vehicleBrand').val());
        formData.append('model_status', newStatus);
        formData.append('action', 'save_model');
    }

    $.ajax({
        url: '/MasterConfigurationController',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        success: function(res) {
            let data = JSON.parse(res);
            if (data.success) {
                setupDropdown('dropdownContent', 'success', svgSuccess + 'Status Changed Successfully', 'click');
                if (type === 'category') { load_category_list(); resetCategoryForm(); }
                else if (type === 'brand') { load_brand_list(); resetBrandForm(); }
                else if (type === 'model') { load_model_list(); resetModelForm(); }
            } else {
                setupDropdown('dropdownContent', 'error', svgError + 'Failed to change status', 'click');
            }
        },
        error: function() {
            setupDropdown('dropdownContent', 'warning', svgError + 'Error updating status', 'click');
        }
    });
}

$('#btn_model_cancel').click(function () {
    resetModelForm();
});


//Pricing

$('#addpriceMasterBtn').click(function () {
   
    $('#pricemasterModal').modal('show');
});

$('#addToTablePrice').on('click', function (e) {
    e.preventDefault();
    
   
    if (!$('#newPriceMasterItem').val()) {
                setupDropdown('dropdownContent', 'error', svgError + "Please provide price item", 'click');
                return false;
        }
   
     
    let formData = new FormData();
    formData.append('priceItem', $('#newPriceMasterItem').val()); 

   
    formData.append('action', 'add_price_master');

    $.ajax({
        url: '/MasterConfigurationController',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        success: function (res) {
            let data = JSON.parse(res);

            if (data.success) {
                $('#newPriceMasterItem').val('');
                 $('#pricemasterModal').modal('hide');
                setupDropdown(
                        'dropdownContent',
                        'success',
                        svgSuccess +  "Item added successfully" ,
                        'click'
                    );
                
            }
        }
    });
});
 load_model_price_list();
 function load_model_price_list() {
  // Destroy existing table
  if ($.fn.DataTable.isDataTable('#vehicleModelPricingTable')) {
    $('#vehicleModelPricingTable').DataTable().destroy();
    $('#vehicleModelPricingTable tbody').empty();
  }

  // Initialize DataTable
  let modelpricetable = $('#vehicleModelPricingTable').DataTable({
    processing: true,
    serverSide: false,
    responsive: true,
    autoWidth: false,
    paging: true,
    pageLength: 10,
    lengthChange: false,
    info: true,
    ordering: false,
    searching: true,
    dom: '<"row"<"col-12">><"row"<"col-12"tr>><"row"<"col-6"i><"col-6"p>>',

    ajax: {
        url: '/MasterConfigurationController',
        type: 'POST',
        data: {
            action: 'get_model_price'
        },
       dataSrc: function (json) {
        return json.data.data; // IMPORTANT FIX
    }
    },

    columns: [
        {
            data: null,
            render: function (data, type, row, meta) {
                return meta.row + meta.settings._iDisplayStart + 1;
            }
        },
        { data: 'modal_name' },
        {
            data: 'model_status',
            render: function (data, type, row) {
        
                if (data === 'Active') {
                    return `<span class="badge bg-success">Active</span>`;
                } else {
                    return `<span class="badge bg-default">Inactive</span>`;
                }
            }
        }
    ]
});

  $('#vehiclePricingSearch').off('keyup').on('keyup', function() {
    modelpricetable.search(this.value).draw();
  });
}
$('#pricingmodelId').val('');
$('#vehicleModelPricingTable tbody').on('click', 'tr', function () {

    let modelpricetable = $('#vehicleModelPricingTable').DataTable();

   modelpricetable.$('tr.selected').removeClass('selected');
    $(this).addClass('selected');
    $(this).siblings().css({'background-color': '', 'color': '', '--bs-table-bg': '', '--bs-table-color': '', '--bs-table-accent-bg': '', 'box-shadow': ''});
    $(this).siblings().find('*').css({'background-color': '', 'color': '', '--bs-table-bg': '', '--bs-table-color': '', '--bs-table-accent-bg': '', 'box-shadow': ''});
    $(this).css({'background-color': '#2b54b8', 'color': '#ffffff', '--bs-table-bg': '#2b54b8', '--bs-table-color': '#ffffff', '--bs-table-accent-bg': '#2b54b8', 'box-shadow': 'inset 0 0 0 9999px #2b54b8'});
    $(this).find('*').css({'background-color': '#2b54b8', 'color': '#ffffff', '--bs-table-bg': '#2b54b8', '--bs-table-color': '#ffffff', '--bs-table-accent-bg': '#2b54b8', 'box-shadow': 'inset 0 0 0 9999px #2b54b8'});

    this.blur();
   
    let data = modelpricetable.row(this).data();
    $('#pricingmodelId').val(data.ids);
    loadPricing(data.ids); 
});
<?php
$sysCurrency = defined('SYS_CURRENCY_CODE') ? SYS_CURRENCY_CODE : 'BHD';
?>
const systemCurrency = '<?= $sysCurrency ?>';
const priceDecimals = (systemCurrency === 'BHD' || systemCurrency === 'KWD' || systemCurrency === 'OMR') ? 3 : 2;
const defaultPriceVal = (priceDecimals === 3) ? '0.000' : '0.00';

function formatPriceAmount(val) {
    let num = parseFloat(val);
    if (isNaN(num) || val === '' || val === null || val === undefined) {
        return defaultPriceVal;
    }
    return num.toFixed(priceDecimals);
}

function loadPricing(modelId) {

    $.post('/LoadPriceModelTable', { modelId: modelId }, function (res) {

        let data = JSON.parse(res);
        let stepVal = (priceDecimals === 3) ? '0.001' : '0.01';

        const findRate = (keywords, withDriver) => {
            for (const kw of keywords) {
                const match = data.find(r => {
                    const low = (r.item || '').toLowerCase();
                    if (!low.includes(kw)) return false;
                    const isWith = low.includes('with driver') && !low.includes('without driver');
                    return withDriver ? isWith : !isWith;
                });
                if (match && match.amount !== '' && match.amount !== null) return match.amount;
            }
            return '';
        };

        const rateGroups = [
            {
                key: 'hourly',
                label: 'Hourly',
                icon: 'ri-time-line',
                withoutDriver: findRate(['hour'], false),
                withDriver: findRate(['hour'], true)
            },
            {
                key: 'daily',
                label: 'Daily',
                icon: 'ri-calendar-event-line',
                withoutDriver: findRate(['day'], false),
                withDriver: findRate(['day'], true)
            },
            {
                key: 'weekly',
                label: 'Weekly',
                icon: 'ri-calendar-2-line',
                withoutDriver: findRate(['week'], false),
                withDriver: findRate(['week'], true)
            },
            {
                key: 'monthly',
                label: 'Monthly',
                icon: 'ri-calendar-check-line',
                withoutDriver: findRate(['month'], false),
                withDriver: findRate(['month'], true)
            }
        ];

        window.__pricingMasterRows = data;
        let html = '';

        rateGroups.forEach(grp => {
            let valWithout = formatPriceAmount(grp.withoutDriver);
            let valWith = formatPriceAmount(grp.withDriver);
            html += `
                <tr data-rate-key="${grp.key}">
                    <td style="width:40%; vertical-align: middle;">
                        <span class="fw-semibold"><i class="${grp.icon} me-1 text-primary"></i> ${grp.label}</span>
                    </td>
                    <td style="width:30%; text-align: right; vertical-align: middle;">
                        <input type="number"
                               step="${stepVal}"
                               min="0"
                               class="form-control form-control-sm priceamount text-end"
                               data-rate-key="${grp.key}"
                               data-driver="without"
                               style="width:100%; height:36px; text-align: right !important; padding-left: 8px !important; padding-right: 8px !important; font-size: 13px; font-weight: 600;"
                               value="${valWithout}">
                    </td>
                    <td style="width:30%; text-align: right; vertical-align: middle;">
                        <input type="number"
                               step="${stepVal}"
                               min="0"
                               class="form-control form-control-sm priceamount text-end"
                               data-rate-key="${grp.key}"
                               data-driver="with"
                               style="width:100%; height:36px; text-align: right !important; padding-left: 8px !important; padding-right: 8px !important; font-size: 13px; font-weight: 600;"
                               value="${valWith}">
                    </td>
                </tr>
            `;
        });

        $('#pricingTable tbody').html(html);
    });
}

$(document).on('blur', '.priceamount', function() {
    let val = $(this).val();
    $(this).val(formatPriceAmount(val));
});

$('#saveBtnPricing').click(function () {
    const modelId = $('#pricingmodelId').val();
    if (!modelId) {
        setupDropdown('dropdownContent', 'warning', svgError + "Please select a vehicle model first", 'click');
        return;
    }

    const rateValues = {
        hourWithout:  formatPriceAmount($('#pricingTable .priceamount[data-rate-key="hourly"][data-driver="without"]').val()),
        hourWith:     formatPriceAmount($('#pricingTable .priceamount[data-rate-key="hourly"][data-driver="with"]').val()),
        dayWithout:   formatPriceAmount($('#pricingTable .priceamount[data-rate-key="daily"][data-driver="without"]').val()),
        dayWith:      formatPriceAmount($('#pricingTable .priceamount[data-rate-key="daily"][data-driver="with"]').val()),
        weekWithout:  formatPriceAmount($('#pricingTable .priceamount[data-rate-key="weekly"][data-driver="without"]').val()),
        weekWith:     formatPriceAmount($('#pricingTable .priceamount[data-rate-key="weekly"][data-driver="with"]').val()),
        monthWithout: formatPriceAmount($('#pricingTable .priceamount[data-rate-key="monthly"][data-driver="without"]').val()),
        monthWith:    formatPriceAmount($('#pricingTable .priceamount[data-rate-key="monthly"][data-driver="with"]').val())
    };

    const masterRows = Array.isArray(window.__pricingMasterRows) && window.__pricingMasterRows.length
        ? window.__pricingMasterRows
        : [
            { id: 1, item: 'Price per hour rental without driver' },
            { id: 2, item: 'Price per hour rental with driver' },
            { id: 3, item: 'Price per day rental without driver' },
            { id: 4, item: 'Price per day rental with driver' },
            { id: 5, item: 'Price per week rental without driver' },
            { id: 6, item: 'Price per week rental with driver' },
            { id: 7, item: 'Price per month rental without driver' },
            { id: 8, item: 'Price per month rental with driver' }
        ];

    let data = masterRows.map(r => {
        const lower = (r.item || '').toLowerCase();
        const isWith = lower.includes('with driver') && !lower.includes('without driver');
        let amount = defaultPriceVal;
        if (lower.includes('hour')) amount = isWith ? rateValues.hourWith : rateValues.hourWithout;
        else if (lower.includes('day')) amount = isWith ? rateValues.dayWith : rateValues.dayWithout;
        else if (lower.includes('week')) amount = isWith ? rateValues.weekWith : rateValues.weekWithout;
        else if (lower.includes('month')) amount = isWith ? rateValues.monthWith : rateValues.monthWithout;
        return {
            id: r.id,
            item: r.item,
            amount: amount
        };
    });

    $.post('/MasterConfigurationController', {
        action:'UpdateModelPricing',
        model_id: modelId,
        items: JSON.stringify(data)
    }, function () {
        setupDropdown(
                        'dropdownContent',
                        'success',
                        svgSuccess +  "Price details updated successfully" ,
                        'click'
                    );
    });
});
});// Jquery Close

function getContrastTextColorHex(hex) {
    hex = (hex || '#1b3d94').replace('#', '');
    if (hex.length !== 6) return '#ffffff';
    const r = parseInt(hex.substring(0, 2), 16);
    const g = parseInt(hex.substring(2, 4), 16);
    const b = parseInt(hex.substring(4, 6), 16);
    return (0.299 * r + 0.587 * g + 0.114 * b) / 255 > 0.78 ? '#1e293b' : '#ffffff';
}

function loadStatusColorsTable() {
    $.getJSON('/VehicleStatusColorController?action=list', function (res) {
        const $tbody = $('#statusColorsTableBody');
        $tbody.empty();
        if (!res || res.status !== 'success' || !Array.isArray(res.data) || res.data.length === 0) {
            $tbody.html('<tr><td colspan="5" class="text-center text-muted">No statuses found</td></tr>');
            return;
        }
        res.data.forEach(function (row, idx) {
            const bg = row.badge_color || '#6c757d';
            const fg = row.text_color || getContrastTextColorHex(bg);
            $tbody.append(`
                <tr data-status-key="${row.status_key}">
                    <td>${idx + 1}</td>
                    <td class="fw-semibold">${$('<div>').text(row.status_name).html()}</td>
                    <td>
                        <input type="color" class="form-control form-control-color status-color-picker" value="${bg}" title="Pick badge color" style="width: 64px; height: 36px; cursor: pointer;">
                    </td>
                    <td>
                        <code class="status-hex-label">${bg.toUpperCase()}</code>
                    </td>
                    <td>
                        <span class="badge rounded-pill status-preview-badge" style="background-color: ${bg}; color: ${fg}; font-size: 0.85rem; padding: 6px 14px;">
                            ${$('<div>').text(row.status_name).html()}
                        </span>
                    </td>
                </tr>
            `);
        });
    });
}

$(document).on('input change', '.status-color-picker', function () {
    const $tr = $(this).closest('tr');
    const hex = $(this).val();
    const fg = getContrastTextColorHex(hex);
    $tr.find('.status-hex-label').text(hex.toUpperCase());
    $tr.find('.status-preview-badge').css({ 'background-color': hex, 'color': fg });
});

$(document).on('click', '#btnSaveStatusColors', function () {
    const items = [];
    $('#statusColorsTableBody tr[data-status-key]').each(function () {
        items.push({
            status_key: $(this).data('status-key'),
            badge_color: $(this).find('.status-color-picker').val()
        });
    });
    $.ajax({
        url: '/VehicleStatusColorController?action=save',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ items: items }),
        dataType: 'json',
        success: function (res) {
            if (res && res.status === 'success') {
                if (res.map) window.VEHICLE_STATUS_COLORS = res.map;
                setupDropdown('dropdownContent', 'success', svgSuccess + (res.message || 'Status colors saved'), 'click');
            } else {
                setupDropdown('dropdownContent', 'error', svgError + (res.message || 'Failed to save colors'), 'click');
            }
        }
    });
});

$(document).on('click', '#btnResetStatusColors', function () {
    $.post('/VehicleStatusColorController?action=reset', function (res) {
        if (res && res.status === 'success') {
            if (res.map) window.VEHICLE_STATUS_COLORS = res.map;
            loadStatusColorsTable();
            setupDropdown('dropdownContent', 'success', svgSuccess + (res.message || 'Reset to defaults'), 'click');
        }
    }, 'json');
});

function loadContractStatusColorsTable() {
    $.getJSON('/VehicleStatusColorController?action=list&type=contract', function (res) {
        const $tbody = $('#contractStatusColorsTableBody');
        $tbody.empty();
        if (!res || res.status !== 'success' || !Array.isArray(res.data) || res.data.length === 0) {
            $tbody.html('<tr><td colspan="5" class="text-center text-muted">No contract statuses found</td></tr>');
            return;
        }
        res.data.forEach(function (row, idx) {
            const bg = row.badge_color || '#6c757d';
            const fg = row.text_color || getContrastTextColorHex(bg);
            $tbody.append(`
                <tr data-status-key="${row.status_key}">
                    <td>${idx + 1}</td>
                    <td class="fw-semibold">${$('<div>').text(row.status_name).html()}</td>
                    <td>
                        <input type="color" class="form-control form-control-color status-color-picker" value="${bg}" title="Pick badge color" style="width: 64px; height: 36px; cursor: pointer;">
                    </td>
                    <td>
                        <code class="status-hex-label">${bg.toUpperCase()}</code>
                    </td>
                    <td>
                        <span class="badge rounded-pill status-preview-badge" style="background-color: ${bg}; color: ${fg}; font-size: 0.85rem; padding: 6px 14px;">
                            ${$('<div>').text(row.status_name).html()}
                        </span>
                    </td>
                </tr>
            `);
        });
    });
}

$(document).on('click', '#btnSaveContractStatusColors', function () {
    const items = [];
    $('#contractStatusColorsTableBody tr[data-status-key]').each(function () {
        items.push({
            status_key: $(this).data('status-key'),
            badge_color: $(this).find('.status-color-picker').val()
        });
    });
    $.ajax({
        url: '/VehicleStatusColorController?action=save&type=contract',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ items: items }),
        dataType: 'json',
        success: function (res) {
            if (res && res.status === 'success') {
                if (res.map) window.CONTRACT_STATUS_COLORS = res.map;
                setupDropdown('dropdownContent', 'success', svgSuccess + (res.message || 'Contract status colors saved'), 'click');
            } else {
                setupDropdown('dropdownContent', 'error', svgError + (res.message || 'Failed to save colors'), 'click');
            }
        }
    });
});

$(document).on('click', '#btnResetContractStatusColors', function () {
    $.post('/VehicleStatusColorController?action=reset&type=contract', function (res) {
        if (res && res.status === 'success') {
            if (res.map) window.CONTRACT_STATUS_COLORS = res.map;
            loadContractStatusColorsTable();
            setupDropdown('dropdownContent', 'success', svgSuccess + (res.message || 'Reset to defaults'), 'click');
        }
    }, 'json');
});

$(document).ready(function () {
    loadStatusColorsTable();
    loadContractStatusColorsTable();
});

        
        
    </script>

</body>

</html>