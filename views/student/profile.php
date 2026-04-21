<?php
require_once __DIR__ . '/../../config.php';
$auth->requireAuth('student');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = $lang->get('profile.edit_profile');

ob_start();
?>

<div class="container-fluid">
  <h3 class="fw-bold mb-4"><?php echo sanitize($lang->get('profile.edit_profile')); ?></h3>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-0">
          <h5 class="mb-0 fw-semibold"><i class="fas fa-user me-2"></i><?php echo sanitize($lang->get('profile.personal_info')); ?></h5>
        </div>
        <div class="card-body">
          <form id="profileForm" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="update-profile">

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label"><?php echo sanitize($lang->get('auth.name')); ?></label>
                <input type="text" class="form-control" name="name" value="<?php echo sanitize($user['name'] ?? ''); ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label"><?php echo sanitize($lang->get('auth.email')); ?></label>
                <input type="email" class="form-control" name="email" value="<?php echo sanitize($user['email'] ?? ''); ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label"><?php echo sanitize($lang->get('auth.mobile')); ?></label>
                <input type="text" class="form-control" name="mobile" value="<?php echo sanitize($user['mobile'] ?? ''); ?>" pattern="[0-9]{10}" title="10-digit mobile number">
              </div>
              <div class="col-md-6">
                <label class="form-label"><?php echo sanitize($lang->get('auth.aadhar')); ?></label>
                <input type="text" class="form-control" name="aadhar_number" value="<?php echo sanitize($user['aadhar_number'] ?? ''); ?>" pattern="[0-9]{12}" title="12-digit Aadhar number">
              </div>
              <div class="col-md-6">
                <label class="form-label">Father's / Guardian's Name</label>
                <input type="text" class="form-control" name="father_name" value="<?php echo sanitize($user['father_name'] ?? ''); ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Registration Number</label>
                <?php if (!empty($user['registration_number'])): ?>
                  <div class="form-control bg-light text-muted d-flex align-items-center gap-2" style="cursor:not-allowed;">
                    <i class="fas fa-lock text-secondary" style="font-size:0.8rem;"></i>
                    <span><?php echo sanitize($user['registration_number']); ?></span>
                  </div>
                <?php else: ?>
                  <div class="form-control bg-light text-muted fst-italic" style="cursor:not-allowed;">
                    <i class="fas fa-lock text-secondary me-1" style="font-size:0.8rem;"></i>
                    Not yet assigned
                  </div>
                <?php endif; ?>
                <div class="form-text"><i class="fas fa-info-circle me-1"></i>Assigned by the institute — cannot be changed</div>
              </div>
              <div class="col-md-6">
                <label class="form-label"><?php echo sanitize($lang->get('profile.avatar')); ?></label>
                <input type="file" class="form-control" name="avatar" id="avatarInput" accept="image/jpeg,image/png,image/gif,image/webp">
              </div>
            </div>

            <div class="mt-4">
              <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-1"></i><?php echo sanitize($lang->get('common.save')); ?>
              </button>
            </div>
          </form>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0">
          <h5 class="mb-0 fw-semibold"><i class="fas fa-lock me-2"></i><?php echo sanitize($lang->get('profile.change_password')); ?></h5>
        </div>
        <div class="card-body">
          <form id="passwordForm">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="change-password">

            <div class="row g-3">
              <div class="col-md-12">
                <label class="form-label"><?php echo sanitize($lang->get('profile.current_password')); ?></label>
                <input type="password" class="form-control" name="current_password" required>
              </div>
              <div class="col-md-6">
                <label class="form-label"><?php echo sanitize($lang->get('auth.new_password')); ?></label>
                <input type="password" class="form-control" name="new_password" required minlength="8">
              </div>
              <div class="col-md-6">
                <label class="form-label"><?php echo sanitize($lang->get('auth.confirm_password')); ?></label>
                <input type="password" class="form-control" name="confirm_password" required minlength="8">
              </div>
            </div>

            <div class="mt-4">
              <button type="submit" class="btn btn-warning">
                <i class="fas fa-key me-1"></i><?php echo sanitize($lang->get('profile.change_password')); ?>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card border-0 shadow-sm">
        <div class="card-body text-center">
          <?php if (!empty($user['avatar_url'])): ?>
            <img src="<?php echo sanitize($user['avatar_url']); ?>" alt="Avatar" class="rounded-circle mb-3" style="width:120px;height:120px;object-fit:cover;">
          <?php else: ?>
            <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:120px;height:120px;">
              <span class="fs-1 fw-bold text-primary"><?php echo mb_strtoupper(mb_substr($user['name'] ?? '', 0, 1)); ?></span>
            </div>
          <?php endif; ?>
          <h5 class="fw-bold"><?php echo sanitize($user['name'] ?? ''); ?></h5>
          <p class="text-muted"><?php echo sanitize($user['email'] ?? ''); ?></p>
          <hr>
          <div class="text-start">
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted"><?php echo sanitize($lang->get('auth.mobile')); ?></span>
              <span><?php echo sanitize($user['mobile'] ?? '-'); ?></span>
            </div>
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted"><?php echo sanitize($lang->get('auth.aadhar')); ?></span>
              <span><?php echo sanitize($user['aadhar_number'] ?? '-'); ?></span>
            </div>
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">Father's Name</span>
              <span><?php echo sanitize($user['father_name'] ?? '-'); ?></span>
            </div>
            <div class="d-flex justify-content-between">
              <span class="text-muted">Reg. No.</span>
              <span><?php echo sanitize($user['registration_number'] ?? '-'); ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  document.getElementById('profileForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const avatarInput = document.getElementById('avatarInput');

    if (avatarInput.files.length > 0) {
      fetch('/api/auth', {
        method: 'POST',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: formData
      })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          toastr.success(data.message || '<?php echo addslashes($lang->get('profile.profile_updated')); ?>');
          setTimeout(() => location.reload(), 1000);
        } else {
          toastr.error(data.message || '<?php echo addslashes($lang->get('common.error')); ?>');
        }
      })
      .catch(() => toastr.error('<?php echo addslashes($lang->get('common.error')); ?>'));
    } else {
      const data = {};
      formData.forEach((v, k) => { if (k !== 'avatar') data[k] = v; });
      SafeCore.ajaxRequest('/api/auth', {
        method: 'POST',
        body: JSON.stringify(data)
      }).then(response => {
        if (response.success) {
          toastr.success(response.message || '<?php echo addslashes($lang->get('profile.profile_updated')); ?>');
          setTimeout(() => location.reload(), 1000);
        } else {
          toastr.error(response.message || '<?php echo addslashes($lang->get('common.error')); ?>');
        }
      });
    }
  });


  document.getElementById('passwordForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = {};
    formData.forEach((v, k) => data[k] = v);

    if (data.new_password !== data.confirm_password) {
      toastr.error('<?php echo addslashes($lang->get('profile.password_mismatch')); ?>');
      return;
    }

    SafeCore.ajaxRequest('/api/auth', {
      method: 'POST',
      body: JSON.stringify(data)
    }).then(response => {
      if (response.success) {
        toastr.success(response.message || '<?php echo addslashes($lang->get('profile.password_changed')); ?>');
        this.reset();
      } else {
        toastr.error(response.message || '<?php echo addslashes($lang->get('common.error')); ?>');
      }
    });
  });
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
