<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('admin.email_settings');

$emailSettings = $db->getAll('email_settings');
$es = !empty($emailSettings) ? $emailSettings[0] : [];

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-envelope me-2"></i><?php echo sanitize($lang->get('admin.email_settings')); ?></h4>
</div>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-transparent">
        <div class="d-flex justify-content-between align-items-center">
          <h5 class="mb-0">SMTP Configuration</h5>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="emailActive" <?php echo ($es['is_active'] ?? 'false') === 'true' ? 'checked' : ''; ?>>
            <label class="form-check-label"><?php echo sanitize($lang->get('common.active')); ?></label>
          </div>
        </div>
      </div>
      <div class="card-body">
        <form id="emailForm">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="save_email_settings">
          <input type="hidden" name="id" value="<?php echo sanitize($es['id'] ?? ''); ?>">
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label"><?php echo sanitize($lang->get('admin.smtp_host')); ?></label>
              <input type="text" class="form-control" name="smtp_host" value="<?php echo sanitize($es['smtp_host'] ?? ''); ?>" placeholder="smtp.gmail.com">
            </div>
            <div class="col-md-4">
              <label class="form-label"><?php echo sanitize($lang->get('admin.smtp_port')); ?></label>
              <input type="number" class="form-control" name="smtp_port" value="<?php echo sanitize($es['smtp_port'] ?? '587'); ?>" placeholder="587">
            </div>
            <div class="col-md-6">
              <label class="form-label"><?php echo sanitize($lang->get('admin.smtp_user')); ?></label>
              <input type="text" class="form-control" name="smtp_user" value="<?php echo sanitize($es['smtp_user'] ?? ''); ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label"><?php echo sanitize($lang->get('admin.smtp_password')); ?></label>
              <input type="password" class="form-control" name="smtp_password" value="<?php echo sanitize($es['smtp_password'] ?? ''); ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label"><?php echo sanitize($lang->get('admin.from_email')); ?></label>
              <input type="email" class="form-control" name="from_email" value="<?php echo sanitize($es['from_email'] ?? ''); ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label"><?php echo sanitize($lang->get('admin.from_name')); ?></label>
              <input type="text" class="form-control" name="from_name" value="<?php echo sanitize($es['from_name'] ?? ''); ?>">
            </div>
          </div>
          <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i><?php echo sanitize($lang->get('common.save')); ?></button>
            <button type="button" class="btn btn-outline-info" onclick="testEmail()"><i class="fas fa-paper-plane me-1"></i>Test Email</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent">
        <h5 class="mb-0"><i class="fas fa-toggle-on me-2"></i>Email Notifications</h5>
      </div>
      <div class="card-body">
        <p class="text-muted small mb-3">Enable or disable specific email notification types. SMTP must be active for emails to be sent.</p>
        <div class="row g-3">
          <div class="col-md-6">
            <div class="border rounded p-3">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <i class="fas fa-user-plus text-primary me-2"></i>
                  <strong>Welcome Email</strong>
                  <div class="text-muted small">Sent when a new student registers</div>
                </div>
                <div class="form-check form-switch">
                  <input class="form-check-input email-toggle" type="checkbox" id="enableWelcome" data-field="enable_welcome" <?php echo ($es['enable_welcome'] ?? 'true') === 'true' ? 'checked' : ''; ?>>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="border rounded p-3">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <i class="fas fa-book text-success me-2"></i>
                  <strong>Enrollment Confirmation</strong>
                  <div class="text-muted small">Sent when enrolled in a course</div>
                </div>
                <div class="form-check form-switch">
                  <input class="form-check-input email-toggle" type="checkbox" id="enableEnrollment" data-field="enable_enrollment" <?php echo ($es['enable_enrollment'] ?? 'true') === 'true' ? 'checked' : ''; ?>>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="border rounded p-3">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <i class="fas fa-clipboard-check text-warning me-2"></i>
                  <strong>Exam Results</strong>
                  <div class="text-muted small">Sent after completing an exam</div>
                </div>
                <div class="form-check form-switch">
                  <input class="form-check-input email-toggle" type="checkbox" id="enableExamResult" data-field="enable_exam_result" <?php echo ($es['enable_exam_result'] ?? 'true') === 'true' ? 'checked' : ''; ?>>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="border rounded p-3">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <i class="fas fa-certificate text-info me-2"></i>
                  <strong>Certificate Issued</strong>
                  <div class="text-muted small">Sent when a certificate is generated</div>
                </div>
                <div class="form-check form-switch">
                  <input class="form-check-input email-toggle" type="checkbox" id="enableCertificate" data-field="enable_certificate" <?php echo ($es['enable_certificate'] ?? 'true') === 'true' ? 'checked' : ''; ?>>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

document.getElementById('emailForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(this));
  data.csrf_token = csrfToken;
  data.is_active = document.getElementById('emailActive').checked ? 'true' : 'false';
  document.querySelectorAll('.email-toggle').forEach(t => {
    data[t.dataset.field] = t.checked ? 'true' : 'false';
  });
  fetch('/api/auth', {
    method:'POST',
    headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
    body:JSON.stringify(data)
  }).then(r=>r.json()).then(d=>{
    if(d.success) toastr.success(d.message||'Settings saved');
    else toastr.error(d.error||'Error');
  });
});

function testEmail() {
  Swal.fire({
    title: 'Send Test Email',
    input: 'email',
    inputPlaceholder: 'Enter recipient email',
    showCancelButton: true,
    confirmButtonText: 'Send'
  }).then(result => {
    if(result.isConfirmed && result.value) {
      fetch('/api/auth', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
        body:JSON.stringify({action:'test_email',email:result.value,csrf_token:csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) toastr.success(d.message||'Test email sent');
        else toastr.error(d.error||'Failed to send test email');
      });
    }
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
