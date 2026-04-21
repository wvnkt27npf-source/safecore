<?php
global $lang, $auth, $db;
$pageTitle = $lang->get('auth.register_title');
$tradeId = sanitize($_GET['trade_id'] ?? '');
$tradeName = sanitize($_GET['trade_name'] ?? '');

if ($auth->isLoggedIn()) {
    $role = $_SESSION['role'] ?? 'student';
    if ($tradeId && $role === 'student') {
        $_SESSION['flash_info'] = 'You are already logged in. Visit the trade page to enroll.';
        header('Location: /student/payments');
    } else {
        header('Location: /' . $role . '/dashboard');
    }
    exit;
}

ob_start();
?>

<section class="py-5" style="min-height: 80vh; display: flex; align-items: center; background: var(--sc-body-bg);">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-6 col-md-8">
        <div class="text-center mb-4">
          <a href="/" class="text-decoration-none">
            <?php global $siteLogo, $siteName; if ($siteLogo): ?>
              <img src="<?php echo sanitize($siteLogo); ?>" alt="Logo" style="max-height:60px;">
            <?php else: ?>
              <i class="fas fa-shield-alt fa-3x" style="color: var(--sc-accent);"></i>
            <?php endif; ?>
            <h4 class="fw-bold mt-2" style="color: var(--sc-primary);"><?php echo sanitize($siteName); ?></h4>
          </a>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-body p-4 p-md-5">
            <h3 class="fw-bold text-center mb-4"><?php echo sanitize($lang->get('auth.register_title')); ?></h3>

            <?php if ($tradeId): ?>
            <div class="mb-4 p-3 rounded-3" style="background: linear-gradient(135deg, rgba(var(--sc-primary-rgb),0.08), rgba(var(--sc-primary-rgb),0.02)); border: 1px solid rgba(var(--sc-primary-rgb),0.15);">
              <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:40px;height:40px;background:var(--sc-gradient-primary);color:#fff;font-size:1rem;">
                  <i class="fas fa-hard-hat"></i>
                </div>
                <div>
                  <small class="text-muted d-block">Registering for Trade</small>
                  <span class="fw-bold" style="color:var(--sc-primary);"><?php echo $tradeName ?: 'Selected Trade'; ?></span>
                </div>
              </div>
            </div>
            <?php endif; ?>

            <form id="registerForm" class="needs-validation" novalidate>
              <?php if ($tradeId): ?>
              <input type="hidden" name="trade_id" value="<?php echo $tradeId; ?>">
              <input type="hidden" name="trade_name" value="<?php echo $tradeName; ?>">
              <?php endif; ?>

              <div class="mb-3">
                <label class="form-label fw-semibold"><?php echo sanitize($lang->get('auth.name')); ?> <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text"><i class="fas fa-user"></i></span>
                  <input type="text" class="form-control" name="name" placeholder="<?php echo sanitize($lang->get('auth.name')); ?>" required>
                </div>
                <div class="invalid-feedback"><?php echo sanitize($lang->get('validation.required')); ?></div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-semibold"><?php echo sanitize($lang->get('auth.email')); ?> <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                  <input type="email" class="form-control" name="email" placeholder="<?php echo sanitize($lang->get('auth.email')); ?>" required>
                </div>
                <div class="invalid-feedback"><?php echo sanitize($lang->get('validation.email_invalid')); ?></div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-semibold"><?php echo sanitize($lang->get('auth.mobile')); ?> <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text"><i class="fas fa-phone"></i></span>
                  <input type="tel" class="form-control" name="mobile" placeholder="<?php echo sanitize($lang->get('auth.mobile')); ?>" pattern="[0-9]{10}" required>
                </div>
                <div class="invalid-feedback"><?php echo sanitize($lang->get('validation.mobile_invalid')); ?></div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-semibold">Father's / Guardian's Name</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="fas fa-user-friends"></i></span>
                  <input type="text" class="form-control" name="father_name" placeholder="Father's / Guardian's Name">
                </div>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label class="form-label fw-semibold"><?php echo sanitize($lang->get('auth.password')); ?> <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="regPassword" name="password" placeholder="<?php echo sanitize($lang->get('auth.password')); ?>" required minlength="8">
                  </div>
                  <div class="invalid-feedback"><?php echo sanitize($lang->get('validation.password_min')); ?></div>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold"><?php echo sanitize($lang->get('auth.confirm_password')); ?> <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="regConfirmPassword" name="confirm_password" placeholder="<?php echo sanitize($lang->get('auth.confirm_password')); ?>" required minlength="8">
                  </div>
                  <div class="invalid-feedback"><?php echo sanitize($lang->get('profile.password_mismatch')); ?></div>
                </div>
              </div>

              <button type="submit" class="btn btn-sc-accent w-100 btn-lg mb-3">
                <i class="fas fa-user-plus me-2"></i><?php echo sanitize($lang->get('auth.register_btn')); ?>
              </button>
            </form>

            <div class="text-center">
              <span class="text-muted"><?php echo sanitize($lang->get('auth.already_have_account')); ?></span>
              <a href="/auth/login" class="fw-semibold text-decoration-none" style="color: var(--sc-primary);"> <?php echo sanitize($lang->get('nav.login')); ?></a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const form = document.getElementById('registerForm');
  const pw = document.getElementById('regPassword');
  const cpw = document.getElementById('regConfirmPassword');

  form.addEventListener('submit', function(e) {
    e.preventDefault();
    if (pw.value !== cpw.value) {
      cpw.setCustomValidity('<?php echo sanitize($lang->get('profile.password_mismatch')); ?>');
      form.classList.add('was-validated');
      return;
    }
    cpw.setCustomValidity('');
    if (!form.checkValidity()) {
      form.classList.add('was-validated');
      return;
    }

    var submitBtn = form.querySelector('[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Registering...';

    var payload = {
      action: 'register',
      name: form.querySelector('[name="name"]').value,
      email: form.querySelector('[name="email"]').value,
      mobile: form.querySelector('[name="mobile"]').value,
      father_name: form.querySelector('[name="father_name"]') ? form.querySelector('[name="father_name"]').value : '',
      password: pw.value,
      role: 'student',
      csrf_token: document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : ''
    };
    var tradeIdInput = form.querySelector('[name="trade_id"]');
    var tradeNameInput = form.querySelector('[name="trade_name"]');
    if (tradeIdInput) payload.trade_id = tradeIdInput.value;
    if (tradeNameInput) payload.trade_name = tradeNameInput.value;

    var csrfToken = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '';

    fetch('/api/auth', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken
      },
      credentials: 'same-origin',
      body: JSON.stringify(payload)
    })
    .then(function(r) {
      if (!r.ok) throw new Error('Server error: ' + r.status);
      return r.json();
    })
    .then(function(data) {
      if (data.success) {
        Swal.fire({
          icon: 'success',
          title: 'Registration Successful!',
          text: 'Your account has been created. Please login to continue.',
          confirmButtonColor: '#1a237e',
          confirmButtonText: '<i class="fas fa-sign-in-alt me-1"></i> Login'
        }).then(function() {
          window.location.href = '/auth/login';
        });
      } else {
        Swal.fire({
          icon: 'error',
          title: 'Registration Failed',
          text: data.message || 'An error occurred. Please try again.',
          confirmButtonColor: '#1a237e'
        });
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-user-plus me-2"></i><?php echo sanitize($lang->get('auth.register_btn')); ?>';
      }
    })
    .catch(function(err) {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: err.message || 'Network error. Please try again.',
        confirmButtonColor: '#1a237e'
      });
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="fas fa-user-plus me-2"></i><?php echo sanitize($lang->get('auth.register_btn')); ?>';
    });
  });

  cpw.addEventListener('input', function() {
    cpw.setCustomValidity(pw.value !== cpw.value ? '<?php echo sanitize($lang->get('profile.password_mismatch')); ?>' : '');
  });
});

</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
