<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Email Broadcast';

$csrfToken = csrf_token();

$userRoles    = $db->getAll('user_roles');
$profiles     = $db->getAll('profiles');
$enrollments  = $db->getAll('enrollments');

$profileMap = [];
foreach ($profiles as $p) {
    $profileMap[$p['user_id'] ?? ''] = $p;
}
$enrolledIds = array_unique(array_column($enrollments, 'user_id'));

$counts = ['all_students' => 0, 'enrolled_students' => 0, 'instructors' => 0, 'all_users' => 0];
foreach ($userRoles as $ur) {
    $uid  = $ur['user_id'] ?? '';
    $role = $ur['role'] ?? '';
    if (empty($uid) || empty($profileMap[$uid]['email'] ?? '')) continue;
    if ($role === 'student') {
        $counts['all_students']++;
        $counts['all_users']++;
        if (in_array($uid, $enrolledIds)) $counts['enrolled_students']++;
    } elseif ($role === 'instructor') {
        $counts['instructors']++;
        $counts['all_users']++;
    }
}

$emailSettings = $db->getAll('email_settings');
$es = !empty($emailSettings) ? $emailSettings[0] : [];
$emailActive = ($es['is_active'] ?? 'false') === 'true' && !empty($es['smtp_host']) && !empty($es['smtp_user']);

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-paper-plane me-2"></i>Email Broadcast</h4>
  <a href="/admin/email-settings" class="btn btn-outline-secondary btn-sm">
    <i class="fas fa-cog me-1"></i>SMTP Settings
  </a>
</div>

<?php if (!$emailActive): ?>
<div class="alert alert-warning mb-4">
  <i class="fas fa-exclamation-triangle me-2"></i>
  <strong>Email not configured.</strong> Please configure your SMTP credentials in
  <a href="/admin/email-settings" class="alert-link">Email Settings</a> and enable it before sending broadcasts.
</div>
<?php endif; ?>

<div class="row g-4">

  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent">
        <h6 class="mb-0 fw-semibold"><i class="fas fa-compose me-2"></i>Compose Broadcast Email</h6>
      </div>
      <div class="card-body">
        <form id="broadcastForm">
          <input type="hidden" id="csrfToken" value="<?php echo $csrfToken; ?>">

          <div class="mb-3">
            <label class="form-label fw-semibold">Audience <span class="text-danger">*</span></label>
            <div class="row g-2" id="audienceOptions">
              <?php
              $audiences = [
                  'all_students'      => ['label' => 'All Students',      'icon' => 'fa-user-graduate', 'color' => 'primary'],
                  'enrolled_students' => ['label' => 'Enrolled Students', 'icon' => 'fa-book-open',     'color' => 'success'],
                  'instructors'       => ['label' => 'Instructors',        'icon' => 'fa-chalkboard-teacher', 'color' => 'warning'],
                  'all_users'         => ['label' => 'All Users',          'icon' => 'fa-users',          'color' => 'info'],
              ];
              foreach ($audiences as $val => $aud):
              ?>
              <div class="col-sm-6">
                <label class="audience-card d-block border rounded-3 p-3 cursor-pointer" style="cursor:pointer;" data-value="<?php echo $val; ?>">
                  <input type="radio" name="audience" value="<?php echo $val; ?>" class="d-none" <?php echo $val === 'all_students' ? 'checked' : ''; ?>>
                  <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                      style="width:36px;height:36px;background:rgba(var(--sc-<?php echo $aud['color']; ?>-rgb,79,70,229),0.1);">
                      <i class="fas <?php echo $aud['icon']; ?> text-<?php echo $aud['color']; ?> small"></i>
                    </div>
                    <div>
                      <div class="fw-semibold small"><?php echo $aud['label']; ?></div>
                      <div class="text-muted" style="font-size:0.72rem;"><?php echo $counts[$val]; ?> recipient<?php echo $counts[$val] !== 1 ? 's' : ''; ?></div>
                    </div>
                  </div>
                </label>
              </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Subject <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="subject" placeholder="e.g. Important update from SafeCore Safety Academy" maxlength="200">
            <div class="form-text text-end"><span id="subjectCount">0</span>/200</div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Message <span class="text-danger">*</span></label>
            <div class="form-text mb-1">You can use <code>{name}</code> and <code>{site_name}</code> as placeholders.</div>
            <textarea class="form-control" id="body" rows="9" placeholder="Dear {name},&#10;&#10;We have an important announcement..."></textarea>
          </div>

          <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-outline-secondary" id="previewBtn">
              <i class="fas fa-eye me-1"></i>Preview Email
            </button>
            <button type="submit" class="btn btn-primary" id="sendBtn" <?php echo !$emailActive ? 'disabled' : ''; ?>>
              <i class="fas fa-paper-plane me-1"></i>Send Broadcast
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header bg-transparent">
        <h6 class="mb-0 fw-semibold"><i class="fas fa-info-circle me-2"></i>Tips</h6>
      </div>
      <div class="card-body p-3">
        <ul class="list-unstyled mb-0 small text-muted">
          <li class="mb-2"><i class="fas fa-check-circle text-success me-1"></i>Use <code class="text-dark">{name}</code> to personalise with recipient's name</li>
          <li class="mb-2"><i class="fas fa-check-circle text-success me-1"></i>Use <code class="text-dark">{site_name}</code> for the academy name</li>
          <li class="mb-2"><i class="fas fa-check-circle text-success me-1"></i>Keep the subject concise (under 60 chars recommended)</li>
          <li class="mb-2"><i class="fas fa-exclamation-triangle text-warning me-1"></i>Double-check recipients before sending — this cannot be undone</li>
          <li><i class="fas fa-link text-primary me-1"></i>Configure SMTP via <a href="/admin/email-settings">Email Settings</a></li>
        </ul>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent">
        <h6 class="mb-0 fw-semibold"><i class="fas fa-chart-bar me-2"></i>Recipient Summary</h6>
      </div>
      <div class="card-body p-3">
        <ul class="list-unstyled mb-0 small">
          <?php foreach ($audiences as $val => $aud): ?>
          <li class="d-flex justify-content-between align-items-center py-1 border-bottom">
            <span class="text-muted"><?php echo $aud['label']; ?></span>
            <span class="badge bg-<?php echo $aud['color']; ?>"><?php echo $counts[$val]; ?></span>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </div>

</div>

<div class="modal fade" id="previewModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-eye me-2"></i>Email Preview</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-0">
        <iframe id="previewFrame" style="width:100%;height:500px;border:0;" sandbox="allow-same-origin"></iframe>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  var csrfToken = document.getElementById('csrfToken').value;

  document.getElementById('subject').addEventListener('input', function() {
    document.getElementById('subjectCount').textContent = this.value.length;
  });

  document.querySelectorAll('.audience-card').forEach(function(card) {
    card.addEventListener('click', function() {
      document.querySelectorAll('.audience-card').forEach(function(c) {
        c.classList.remove('border-primary', 'bg-primary', 'text-white');
        c.style.background = '';
      });
      this.classList.add('border-primary');
      this.style.background = 'rgba(var(--sc-primary-rgb,79,70,229),0.05)';
      this.querySelector('input[type="radio"]').checked = true;
    });
    if (card.querySelector('input[type="radio"]').checked) {
      card.classList.add('border-primary');
      card.style.background = 'rgba(var(--sc-primary-rgb,79,70,229),0.05)';
    }
  });

  document.getElementById('previewBtn').addEventListener('click', function() {
    var subject = document.getElementById('subject').value.trim();
    var body    = document.getElementById('body').value.trim();
    if (!subject || !body) {
      if (typeof toastr !== 'undefined') toastr.warning('Please enter a subject and message to preview.');
      return;
    }
    fetch('/api/email_broadcast', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({action: 'preview', subject: subject, body: body, csrf_token: csrfToken})
    }).then(function(r) { return r.json(); }).then(function(d) {
      if (d.success) {
        var frame = document.getElementById('previewFrame');
        frame.srcdoc = d.html;
        new bootstrap.Modal(document.getElementById('previewModal')).show();
      } else {
        if (typeof toastr !== 'undefined') toastr.error(d.message || 'Preview failed.');
      }
    });
  });

  document.getElementById('broadcastForm').addEventListener('submit', function(e) {
    e.preventDefault();
    var subject  = document.getElementById('subject').value.trim();
    var body     = document.getElementById('body').value.trim();
    var audience = document.querySelector('input[name="audience"]:checked')?.value || 'all_students';
    if (!subject || !body) {
      if (typeof toastr !== 'undefined') toastr.warning('Please fill in the subject and message.');
      return;
    }
    if (!confirm('Send this broadcast to all ' + audience.replace(/_/g, ' ') + '? This cannot be undone.')) return;
    var btn = document.getElementById('sendBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Sending...';
    fetch('/api/email_broadcast', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({action: 'send_broadcast', subject: subject, body: body, audience: audience, csrf_token: csrfToken})
    }).then(function(r) { return r.json(); }).then(function(d) {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Send Broadcast';
      if (d.success) {
        if (typeof toastr !== 'undefined') toastr.success(d.message);
        document.getElementById('body').value = '';
        document.getElementById('subject').value = '';
        document.getElementById('subjectCount').textContent = '0';
      } else {
        if (typeof toastr !== 'undefined') toastr.error(d.message || 'Broadcast failed.');
      }
    }).catch(function() {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Send Broadcast';
      if (typeof toastr !== 'undefined') toastr.error('Network error. Please try again.');
    });
  });
})();
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
