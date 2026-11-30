<?php
$loginThemePrimary = '#9b1838';
$loginThemeSecondary = '#381860';
try {
    $loginDbFile = (defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__)) . '/__db.php';
    if (file_exists($loginDbFile)) {
        require_once $loginDbFile;
        if (function_exists('getPDO')) {
            $lPdo = getPDO();
            $stL = $lPdo->query("SELECT theme_primary_color, theme_secondary_color FROM tbl_system_settings ORDER BY company_id ASC LIMIT 1");
            if ($stL && ($lRow = $stL->fetch(PDO::FETCH_ASSOC))) {
                if (!empty($lRow['theme_primary_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $lRow['theme_primary_color'])) {
                    $loginThemePrimary = $lRow['theme_primary_color'];
                }
                if (!empty($lRow['theme_secondary_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $lRow['theme_secondary_color'])) {
                    $loginThemeSecondary = $lRow['theme_secondary_color'];
                }
            }
        }
    }
} catch (Throwable $e) {}
$lpHex = ltrim($loginThemePrimary, '#');
$lpRgb = hexdec(substr($lpHex, 0, 2)) . ', ' . hexdec(substr($lpHex, 2, 2)) . ', ' . hexdec(substr($lpHex, 4, 2));
?>
<!doctype html>

<html
  lang="en"
  class="layout-wide customizer-hide"
  dir="ltr"
  data-skin="default"
  data-bs-theme="light"
  data-assets-path="<?= $_ENV['BASE_URL'] ?>assets/"
  data-template="horizontal-menu-template-no-customizer">
  <head>
    <meta charset="utf-8" />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
      <?php include('templates/title.php'); ?>

    <meta name="description" content="" />

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= $_ENV['BASE_URL'] ?>assets/img/favicon/favicon.ico?v=3" />
    <link rel="icon" type="image/png" href="<?= $_ENV['BASE_URL'] ?>assets/img/favicon/favicon.png?v=3" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&ampdisplay=swap"
      rel="stylesheet" />

    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/fonts/iconify-icons.css" />

    <!-- Core CSS -->
    <!-- build:css assets/vendor/css/theme.css -->

    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/node-waves/node-waves.css" />

    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/@algolia/autocomplete-js.js"></script>

    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/css/core.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/css/demo.css" />

    <!-- Vendors CSS -->

    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />

    <!-- endbuild -->

    <!-- Vendor -->
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/@form-validation/form-validation.css" />

    <!-- Page CSS -->
    <!-- Page -->
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/vendor/css/pages/page-auth.css" />

    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>assets/sands/sands_popup.css" />
    <link rel="stylesheet" href="<?= $_ENV['BASE_URL'] ?>alertmessage/css/sands_alert_style.css">
    
    <!-- Helpers -->
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/js/helpers.js"></script>
    <!--! Template customizer & Theme config files MUST be included after core stylesheets and helpers.js in the <head> section -->

    <!--? Config: Mandatory theme config file contain global vars & default theme options, Set your preferred theme option in this file. -->

    <script src="<?= $_ENV['BASE_URL'] ?>assets/js/config.js"></script>
    
    

    
    
	<style>
		:root {
		  --brand-primary: <?= htmlspecialchars($loginThemePrimary) ?>;
		  --brand-primary-rgb: <?= $lpRgb ?>;
		  --brand-primary-hover: <?= htmlspecialchars($loginThemeSecondary) ?>;
		  --brand-accent: <?= htmlspecialchars($loginThemeSecondary) ?>;
		  --brand-dark: #1f1b1b;
		  --brand-gradient: linear-gradient(135deg, #1f1b1b 0%, <?= htmlspecialchars($loginThemeSecondary) ?> 48%, <?= htmlspecialchars($loginThemePrimary) ?> 100%);
		}
		.app-logo {
		  transition: transform 0.25s ease, opacity 0.3s ease;
		}
		.authentication-wrapper .card {
		  border-top: 4px solid var(--brand-primary) !important;
		  box-shadow: 0 12px 32px rgba(var(--brand-primary-rgb), 0.14) !important;
		}
		.dual-logo-divider {
		  width: 1px;
		  height: 44px;
		  background: linear-gradient(to bottom, transparent, rgba(56, 24, 96, 0.28), transparent);
		}
		.btn-primary {
		  background: var(--brand-gradient) !important;
		  border-color: var(--brand-primary) !important;
		  color: #ffffff !important;
		  box-shadow: 0 3px 10px 0 rgba(var(--brand-primary-rgb), 0.38) !important;
		}
		.btn-primary:hover, .btn-primary:focus {
		  background: linear-gradient(135deg, #381860 0%, #9b1838 100%) !important;
		  border-color: var(--brand-primary-hover) !important;
		  color: #ffffff !important;
		  box-shadow: 0 5px 14px 0 rgba(var(--brand-primary-rgb), 0.48) !important;
		}
		.form-check-input:checked {
		  background-color: var(--brand-primary) !important;
		  border-color: var(--brand-primary) !important;
		}
		.form-control:focus, .form-select:focus {
		  border-color: var(--brand-primary) !important;
		  box-shadow: 0 0 0 0.25rem rgba(var(--brand-primary-rgb), 0.2) !important;
		}
	</style>
  </head>

  <body>
          <!-- Layout wrapper -->
    <div class="layout-wrapper layout-navbar-full layout-horizontal layout-without-menu">
        <div class="layout-container">
    <!-- SaNDS Popup -->
    <div id="dropdownContent" style="text-align:center;"></div>    
    <!-- Content -->

    <div class="position-relative">
      <div class="authentication-wrapper authentication-basic container-p-y p-4 p-sm-0">
        <div class="authentication-inner py-6">
          <!-- Login -->
          <div class="card p-md-7 p-1">
            <!-- Logos -->
            <div class="app-brand justify-content-center align-items-center gap-3 mt-4 mb-2">
              <img src="<?= $_ENV['BASE_URL'] ?>assets/img/logo_new/logo.png" id="companyLogo" class="img-fluid app-logo" alt="AA Car Rental Logo" style="max-height: 58px; width: auto; object-fit: contain;">
              <div class="dual-logo-divider"></div>
              <img src="<?= $_ENV['BASE_URL'] ?>assets/img/logo_new/logo_classic.png" class="img-fluid app-logo" alt="Class Rental Car Logo" style="max-height: 58px; width: auto; object-fit: contain;">
            </div>
            <div class="text-center mb-2">
              <h5 class="mb-0 fw-semibold" style="color: var(--brand-accent);">Car Rental Portal</h5>
              <small class="text-body-secondary">Sign in with your account credentials</small>
            </div>
            <!-- /Logos -->

            <div class="card-body mt-1">
			
              <form id="formAuthentication" class="mb-5" action="/Home?val=<?php echo $this->encryption->encrypt('1,1-1');?>" method="GET">
			  
				<input type="hidden" id="selectCompanyDropDown" name="selectCompanyDropDown" value="1" />
			  
			  
                <div class="form-floating form-floating-outline mb-5 form-control-validation">
                  <input
                    type="text"
                    class="form-control"
                    id="userName"
                    name="userName"
                    placeholder="Enter your username"
                    autofocus />
                  <label for="userName">Username</label>
                </div>
                <div class="mb-5">
                  <div class="form-password-toggle form-control-validation">
                    <div class="input-group input-group-merge">
                      <div class="form-floating form-floating-outline">
                        <input
                          type="password"
                          id="current-password"
                          class="form-control"
                          name="current-password"
                          placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                          aria-describedby="current-password" />
                        <label for="current-password">Password</label>
                      </div>
                      <span class="input-group-text cursor-pointer"
                        ><i class="icon-base ri ri-eye-off-line icon-20px"></i
                      ></span>
                    </div>
                  </div>
                </div>
                <div class="mb-5 d-flex justify-content-between mt-5">
                  <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="remember-me" name="remember-me" />
                    <label class="form-check-label" for="remember-me"> Remember Me </label>
                  </div>
                  <a href="auth-forgot-password-basic.html" class="float-end mb-1 mt-2">
                    <span>Forgot Password?</span>
                  </a>
                </div>
                <div class="mb-5">
                    <button type="button" class="btn btn-primary d-grid w-100" id="btn_login">Sign in</button>
                </div>
              </form>

             

              
            </div>
          </div>
          <!-- /Login -->
          <img
            alt="mask"
            src="<?= $_ENV['BASE_URL'] ?>assets/img/illustrations/auth-basic-login-mask-light.png"
            class="authentication-image d-none d-lg-block"
            data-app-light-img="illustrations/auth-basic-login-mask-light.png"
            data-app-dark-img="illustrations/auth-basic-login-mask-dark.png" />
        </div>
      </div>
    </div>

    <!-- / Content -->

    <!-- Core JS -->

    <!-- build:js assets/vendor/js/theme.js  -->

    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/jquery/jquery.js"></script>

    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/node-waves/node-waves.js"></script>

    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/@algolia/autocomplete-js.js"></script>

    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>

    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/hammer/hammer.js"></script>

    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/i18n/i18n.js"></script>

    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/js/menu.js"></script>

    <!-- endbuild -->

    <!-- Vendors JS -->
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/@form-validation/popular.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/@form-validation/bootstrap5.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/vendor/libs/@form-validation/auto-focus.js"></script>

    <!-- Main JS -->

    <script src="<?= $_ENV['BASE_URL'] ?>assets/js/main.js"></script>
    
    
    <!-- Page JS -->
    <script src="<?= $_ENV['BASE_URL'] ?>assets/sands/settings.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/sands/sands_popup.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>alertmessage/js/sandsalert.js"></script>
    <script src="<?= $_ENV['BASE_URL'] ?>assets/js/sands_auth.js"></script>
    <!--<script src="<?= $_ENV['BASE_URL'] ?>assets/js/pages-auth.js"></script>-->
     <!--<script src="../httpdocs/user_js/login.js"></script>-->
	
	<script>
		$('#btn_login').click(function(e){
		    e.preventDefault();
		       $.ajax({
                url: "/LoginController",
                type: "POST",
                data: { companyId: $('#selectCompanyDropDown').val(),userName : $('#userName').val(),passWord : $('#current-password').val() ,action : 'Authenticate' },
                success: function(response) {
                    console.log("Login Response:", response);
                    let res = JSON.parse(response);
    
                    if (res.status === true) {
                        localStorage.setItem('aacar_jwt_token', res.data);
                        if (typeof setupDropdown === 'function') {
                            setupDropdown('dropdownContent','success','Login Successful','click');
                        }
                        
                        setTimeout(function() {
                            window.location.href = "/ActiveContractsDashboard?val=<?= urlencode($this->encryption->encrypt('7,7-1')) ?>";
                        }, 1000);
                    } else {
                        if (typeof setupDropdown === 'function') {
                            setupDropdown('dropdownContent','error', res.message,'click');
                        } else {
                            alert(res.message);
                        }
                    }
                }
            });
		})
		
		
		
		
	</script>

  </body>
</html>
