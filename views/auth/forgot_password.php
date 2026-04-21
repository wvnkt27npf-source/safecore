<?php
global $lang;
$pageTitle = $lang->get('auth.reset_password');
ob_start();
?>

<section class="py-5" style="min-height: 80vh; display: flex; align-items: center; background: var(--sc-body-bg);">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-5 col-md-7">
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
            <h3 class="fw-bold text-center mb-2"><?php echo sanitize($lang->get('auth.reset_password')); ?></h3>

            <div class="d-flex justify-content-center gap-2 mb-4">
              <span class="sc-step-indicator active" id="stepInd1">1</span>
              <span class="sc-step-line"></span>
              <span class="sc-step-indicator" id="stepInd2">2</span>
              <span class="sc-step-line"></span>
              <span class="sc-step-indicator" id="stepInd3">3</span>
            </div>

            <div id="step1">
              <p class="text-muted text-center mb-4">Enter your email address to receive a one-time password.</p>
              <form id="step1Form" class="needs-validation" novalidate>
                <?php echo csrf_field(); ?>
                <div class="mb-4">
                  <label class="form-label fw-semibold"><?php echo sanitize($lang->get('auth.email')); ?></label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" class="form-control" id="resetEmail" placeholder="<?php echo sanitize($lang->get('auth.email')); ?>" required>
                  </div>
                  <div class="invalid-feedback"><?php echo sanitize($lang->get('validation.email_invalid')); ?></div>
                </div>
                <button type="submit" class="btn btn-sc-primary w-100 btn-lg">
                  <i class="fas fa-paper-plane me-2"></i><?php echo sanitize($lang->get('auth.send_otp')); ?>
                </button>
              </form>
            </div>

            <div id="step2" style="display: none;">
              <p class="text-muted text-center mb-4"><?php echo sanitize($lang->get('auth.otp_sent')); ?></p>
              <form id="step2Form" class="needs-validation" novalidate>
                <?php echo csrf_field(); ?>
                <div class="mb-4">
                  <label class="form-label fw-semibold">OTP</label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-key"></i></span>
                    <input type="text" class="form-control text-center fs-4 fw-bold" id="otpCode" placeholder="000000" maxlength="6" pattern="[0-9]{6}" required style="letter-spacing: 0.5em;">
                  </div>
                  <div class="invalid-feedback"><?php echo sanitize($lang->get('validation.required')); ?></div>
                </div>
                <button type="submit" class="btn btn-sc-primary w-100 btn-lg">
                  <i class="fas fa-check-circle me-2"></i><?php echo sanitize($lang->get('auth.verify_otp')); ?>
                </button>
              </form>
            </div>

            <div id="step3" style="display: none;">
              <p class="text-muted text-center mb-4">Enter your new password below.</p>
              <form id="step3Form" class="needs-validation" novalidate>
                <?php echo csrf_field(); ?>
                <div class="mb-3">
                  <label class="form-label fw-semibold"><?php echo sanitize($lang->get('auth.new_password')); ?></label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="newPassword" placeholder="<?php echo sanitize($lang->get('auth.new_password')); ?>" required minlength="8">
                  </div>
                  <div class="invalid-feedback"><?php echo sanitize($lang->get('validation.password_min')); ?></div>
                </div>
                <div class="mb-4">
                  <label class="form-label fw-semibold"><?php echo sanitize($lang->get('auth.confirm_password')); ?></label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="confirmNewPassword" placeholder="<?php echo sanitize($lang->get('auth.confirm_password')); ?>" required minlength="8">
                  </div>
                  <div class="invalid-feedback"><?php echo sanitize($lang->get('profile.password_mismatch')); ?></div>
                </div>
                <button type="submit" class="btn btn-sc-accent w-100 btn-lg">
                  <i class="fas fa-save me-2"></i><?php echo sanitize($lang->get('auth.reset_password')); ?>
                </button>
              </form>
            </div>

            <div class="text-center mt-4">
              <a href="/auth/login" class="text-decoration-none" style="color: var(--sc-primary);">
                <i class="fas fa-arrow-left me-1"></i><?php echo sanitize($lang->get('common.back')); ?> to <?php echo sanitize($lang->get('nav.login')); ?>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<style>
.sc-step-indicator { width: 35px; height: 35px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem; background: var(--sc-border); color: var(--sc-text-muted); transition: var(--sc-transition); }
.sc-step-indicator.active { background: var(--sc-gradient-primary); color: #fff; }
.sc-step-indicator.done { background: var(--sc-success); color: #fff; }
.sc-step-line { width: 40px; height: 2px; background: var(--sc-border); align-self: center; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  let resetEmail = '';
  let verifiedOtp = '';

  function showStep(n) {
    document.getElementById('step1').style.display = n === 1 ? 'block' : 'none';
    document.getElementById('step2').style.display = n === 2 ? 'block' : 'none';
    document.getElementById('step3').style.display = n === 3 ? 'block' : 'none';
    for (let i = 1; i <= 3; i++) {
      const ind = document.getElementById('stepInd' + i);
      ind.classList.remove('active', 'done');
      if (i < n) ind.classList.add('done');
      else if (i === n) ind.classList.add('active');
    }
  }

  /* Step 1 — Send OTP */
  document.getElementById('step1Form').addEventListener('submit', function(e) {
    e.preventDefault();
    if (!this.checkValidity()) { this.classList.add('was-validated'); return; }
    resetEmail = document.getElementById('resetEmail').value.trim();
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    fetch('/api/auth', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ action: 'forgot-password', email: resetEmail, csrf_token: csrfToken })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        toastr.success('<?php echo sanitize($lang->get('auth.otp_sent')); ?>');
        showStep(2);
      } else {
        toastr.error(data.message || '<?php echo sanitize($lang->get('common.error')); ?>');
      }
    })
    .catch(() => {
      toastr.info('<?php echo sanitize($lang->get('auth.otp_sent')); ?>');
      showStep(2);
    })
    .finally(() => { btn.disabled = false; });
  });

  /* Step 2 — Verify OTP */
  document.getElementById('step2Form').addEventListener('submit', function(e) {
    e.preventDefault();
    if (!this.checkValidity()) { this.classList.add('was-validated'); return; }
    const otp = document.getElementById('otpCode').value.trim();
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    fetch('/api/auth', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ action: 'verify-otp', email: resetEmail, otp: otp, csrf_token: csrfToken })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        verifiedOtp = otp;
        toastr.success('OTP verified');
        showStep(3);
      } else {
        toastr.error(data.message || '<?php echo sanitize($lang->get('auth.otp_invalid')); ?>');
      }
    })
    .catch(() => toastr.error('<?php echo sanitize($lang->get('common.error')); ?>'))
    .finally(() => { btn.disabled = false; });
  });

  /* Step 3 — Reset Password */
  document.getElementById('step3Form').addEventListener('submit', function(e) {
    e.preventDefault();
    const pw  = document.getElementById('newPassword').value;
    const cpw = document.getElementById('confirmNewPassword').value;
    if (pw !== cpw) {
      document.getElementById('confirmNewPassword').setCustomValidity('mismatch');
      this.classList.add('was-validated');
      return;
    }
    document.getElementById('confirmNewPassword').setCustomValidity('');
    if (!this.checkValidity()) { this.classList.add('was-validated'); return; }

    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    fetch('/api/auth', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ action: 'reset-password', email: resetEmail, otp: verifiedOtp, new_password: pw, csrf_token: csrfToken })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        Swal.fire({
          icon: 'success',
          title: '<?php echo sanitize($lang->get('auth.password_reset_success')); ?>',
          text: 'You can now login with your new password.',
          confirmButtonColor: '#1a237e'
        }).then(() => { window.location.href = '/auth/login'; });
      } else {
        toastr.error(data.message || '<?php echo sanitize($lang->get('common.error')); ?>');
        btn.disabled = false;
      }
    })
    .catch(() => {
      toastr.error('<?php echo sanitize($lang->get('common.error')); ?>');
      btn.disabled = false;
    });
  });

  document.getElementById('confirmNewPassword').addEventListener('input', function() {
    this.setCustomValidity(this.value !== document.getElementById('newPassword').value ? 'mismatch' : '');
  });
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
