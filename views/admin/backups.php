<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Backup & Restore';

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h4 class="mb-0"><i class="fas fa-database me-2"></i>Backup & Restore</h4>
  <button class="btn btn-sc-primary" id="createBackupBtn" onclick="createBackup()">
    <i class="fas fa-download me-2"></i>Create Backup Now
  </button>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Backup History</h5>
        <button class="btn btn-sm btn-outline-secondary" onclick="loadBackups()"><i class="fas fa-sync-alt me-1"></i>Refresh</button>
      </div>
      <div class="card-body p-0">
        <div id="backupsLoading" class="text-center py-5">
          <div class="spinner-border text-primary" role="status"></div>
          <p class="mt-2 text-muted">Loading backups...</p>
        </div>
        <div id="backupsEmpty" class="text-center py-5 d-none">
          <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
          <p class="text-muted">No backups found. Create your first backup!</p>
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0 d-none" id="backupsTable">
            <thead>
              <tr>
                <th style="width:40px;">#</th>
                <th>Backup File</th>
                <th>Date & Time</th>
                <th>Type</th>
                <th>Size</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody id="backupsList"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <!-- Auto Backup Settings -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-transparent">
        <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Auto Backup</h5>
      </div>
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <div>
            <strong>Auto Backup</strong>
            <p class="text-muted small mb-0">Automatically backup data on schedule</p>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="autoBackupToggle" style="width:3rem;height:1.5rem;cursor:pointer;">
          </div>
        </div>

        <div id="autoBackupSettings">
          <div class="mb-3">
            <label class="form-label fw-semibold"><i class="fas fa-redo me-1"></i>Frequency</label>
            <select class="form-select" id="autoInterval">
              <option value="hourly">Every Hour</option>
              <option value="daily" selected>Daily</option>
              <option value="weekly">Weekly</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold"><i class="fas fa-archive me-1"></i>Max Backups to Keep</label>
            <input type="number" class="form-control" id="maxBackups" min="1" max="50" value="10">
            <div class="form-text">Older backups will be auto-deleted</div>
          </div>
          <div class="mb-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <label class="form-label fw-semibold mb-0"><i class="fas fa-folder-open me-1"></i>Include Uploaded Files</label>
                <div class="form-text">PDFs, images, slides, study content, avatars, etc.</div>
              </div>
              <div class="form-check form-switch ms-2">
                <input class="form-check-input" type="checkbox" id="includeUploads" style="width:2.5rem;height:1.3rem;cursor:pointer;" checked>
              </div>
            </div>
          </div>
          <button class="btn btn-sm btn-sc-primary w-100" onclick="saveAutoSettings()">
            <i class="fas fa-save me-1"></i>Save Settings
          </button>
        </div>

        <hr>
        <div id="autoBackupStatus">
          <div class="d-flex align-items-center gap-2 mb-2">
            <span class="badge rounded-pill" id="autoStatusBadge">--</span>
            <span class="small fw-semibold" id="autoStatusText">Loading...</span>
          </div>
          <div class="small text-muted" id="lastAutoBackupInfo">--</div>
        </div>
      </div>
    </div>

    <!-- Restore from File Upload -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent">
        <h5 class="mb-0"><i class="fas fa-upload me-2"></i>Restore from File</h5>
      </div>
      <div class="card-body">
        <p class="text-muted small">Upload a previously downloaded backup ZIP to restore your data and files.</p>
        <div class="mb-3">
          <input type="file" class="form-control" id="restoreFileInput" accept=".zip">
        </div>
        <button class="btn btn-warning w-100" id="uploadRestoreBtn" onclick="uploadAndRestore()" disabled>
          <i class="fas fa-upload me-1"></i>Upload & Restore
        </button>
        <div class="alert alert-warning mt-3 py-2 small mb-0">
          <i class="fas fa-shield-alt me-1"></i>A pre-restore backup is automatically created before any restore.
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Restore Confirm Modal -->
<div class="modal fade" id="restoreConfirmModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-warning bg-opacity-10 border-0">
        <h5 class="modal-title"><i class="fas fa-exclamation-triangle text-warning me-2"></i>Confirm Restore</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p>Are you sure you want to restore from this backup? Current data will be overwritten.</p>
        <div class="alert alert-info py-2 small">
          <div><i class="fas fa-file-archive me-1"></i><strong>File:</strong> <span id="restoreFileName">--</span></div>
          <div id="restoreManifestInfo" class="mt-1"></div>
        </div>
        <div class="alert alert-success py-2 small mb-0">
          <i class="fas fa-shield-alt me-1"></i>A pre-restore backup will be created automatically so you can always undo this action.
        </div>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-warning" id="confirmRestoreBtn" onclick="confirmRestore()">
          <i class="fas fa-undo me-1"></i>Restore Backup
        </button>
      </div>
    </div>
  </div>
</div>

<script>
var csrfToken = '<?php echo $_SESSION['csrf_token'] ?? ''; ?>';
var pendingRestoreFile = '';
var backupManifests = {};

function loadBackups() {
  document.getElementById('backupsLoading').classList.remove('d-none');
  document.getElementById('backupsTable').classList.add('d-none');
  document.getElementById('backupsEmpty').classList.add('d-none');

  fetch('/api/backup?action=list')
    .then(function(r) { return r.json(); })
    .then(function(data) {
      document.getElementById('backupsLoading').classList.add('d-none');
      if (!data.success) { toastr.error(data.message); return; }

      var backups  = data.backups || [];
      var settings = data.settings || {};

      // Apply settings to UI
      document.getElementById('autoBackupToggle').checked = settings.auto_enabled === true;
      document.getElementById('autoInterval').value = settings.auto_interval || 'daily';
      document.getElementById('maxBackups').value = settings.max_backups || 10;
      document.getElementById('includeUploads').checked = settings.include_uploads !== false;

      if (settings.auto_enabled) {
        document.getElementById('autoStatusBadge').className = 'badge rounded-pill bg-success';
        document.getElementById('autoStatusBadge').textContent = 'ON';
        document.getElementById('autoStatusText').textContent = 'Auto backup is active';
      } else {
        document.getElementById('autoStatusBadge').className = 'badge rounded-pill bg-secondary';
        document.getElementById('autoStatusBadge').textContent = 'OFF';
        document.getElementById('autoStatusText').textContent = 'Auto backup is disabled';
      }

      document.getElementById('lastAutoBackupInfo').innerHTML = settings.last_auto_backup
        ? '<i class="fas fa-clock me-1"></i>Last auto backup: ' + settings.last_auto_backup
        : '<i class="fas fa-clock me-1"></i>No auto backup yet';

      if (backups.length === 0) {
        document.getElementById('backupsEmpty').classList.remove('d-none');
        return;
      }

      document.getElementById('backupsTable').classList.remove('d-none');
      var tbody = document.getElementById('backupsList');
      tbody.innerHTML = '';

      backups.forEach(function(b, idx) {
        var typeBadge;
        if (b.type === 'auto') {
          typeBadge = '<span class="badge bg-info"><i class="fas fa-clock me-1"></i>Auto</span>';
        } else if (b.type === 'pre_restore') {
          typeBadge = '<span class="badge bg-warning text-dark"><i class="fas fa-shield-alt me-1"></i>Pre-Restore</span>';
        } else if (b.type === 'uploaded') {
          typeBadge = '<span class="badge bg-secondary"><i class="fas fa-upload me-1"></i>Uploaded</span>';
        } else {
          typeBadge = '<span class="badge bg-primary"><i class="fas fa-hand-pointer me-1"></i>Manual</span>';
        }

        var tr = document.createElement('tr');
        tr.innerHTML =
          '<td class="text-muted">' + (idx + 1) + '</td>' +
          '<td><code class="small">' + escHtml(b.filename) + '</code></td>' +
          '<td><span class="small">' + escHtml(b.created_date) + ' ' + escHtml(b.created_time) + '</span></td>' +
          '<td>' + typeBadge + '</td>' +
          '<td><span class="small">' + escHtml(b.size_formatted) + '</span></td>' +
          '<td class="text-end">' +
            '<div class="btn-group btn-group-sm">' +
              '<a href="/api/backup?action=download&filename=' + encodeURIComponent(b.filename) + '" class="btn btn-outline-primary" title="Download"><i class="fas fa-download"></i></a>' +
              '<button class="btn btn-outline-warning" onclick="restoreBackup(\'' + escAttr(b.filename) + '\')" title="Restore"><i class="fas fa-undo"></i></button>' +
              '<button class="btn btn-outline-danger" onclick="deleteBackup(\'' + escAttr(b.filename) + '\')" title="Delete"><i class="fas fa-trash"></i></button>' +
            '</div>' +
          '</td>';
        tbody.appendChild(tr);
      });
    })
    .catch(function() {
      document.getElementById('backupsLoading').classList.add('d-none');
      toastr.error('Failed to load backups');
    });
}

function escHtml(s) {
  var d = document.createElement('div');
  d.textContent = String(s || '');
  return d.innerHTML;
}
function escAttr(s) {
  return String(s || '').replace(/'/g, "\\'");
}

function createBackup() {
  var btn = document.getElementById('createBackupBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating...';

  fetch('/api/backup', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'create', csrf_token: csrfToken })
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-download me-2"></i>Create Backup Now';
    if (data.success) {
      var msg = 'Backup created: ' + data.filename + ' (' + data.size + ')';
      if (data.upload_count > 0) {
        msg += ' — includes ' + data.upload_count + ' uploaded files';
      }
      toastr.success(msg);
      loadBackups();
    } else {
      toastr.error(data.message || 'Failed to create backup');
    }
  })
  .catch(function() {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-download me-2"></i>Create Backup Now';
    toastr.error('Network error while creating backup');
  });
}

function restoreBackup(filename) {
  pendingRestoreFile = filename;
  document.getElementById('restoreFileName').textContent = filename;
  document.getElementById('restoreManifestInfo').innerHTML = '';
  new bootstrap.Modal(document.getElementById('restoreConfirmModal')).show();
}

function confirmRestore() {
  var btn = document.getElementById('confirmRestoreBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Restoring...';

  fetch('/api/backup', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'restore', filename: pendingRestoreFile, csrf_token: csrfToken })
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-undo me-1"></i>Restore Backup';
    bootstrap.Modal.getInstance(document.getElementById('restoreConfirmModal')).hide();
    if (data.success) {
      toastr.success(data.message, 'Restore Complete', { timeOut: 6000 });
      loadBackups();
    } else {
      toastr.error(data.message || 'Restore failed');
    }
  })
  .catch(function() {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-undo me-1"></i>Restore Backup';
    toastr.error('Network error during restore');
  });
}

function deleteBackup(filename) {
  if (!confirm('Delete this backup? This cannot be undone.')) return;

  fetch('/api/backup', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'delete', filename: filename, csrf_token: csrfToken })
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (data.success) {
      toastr.success('Backup deleted');
      loadBackups();
    } else {
      toastr.error(data.message || 'Delete failed');
    }
  })
  .catch(function() { toastr.error('Network error'); });
}

function saveAutoSettings() {
  var autoEnabled    = document.getElementById('autoBackupToggle').checked;
  var interval       = document.getElementById('autoInterval').value;
  var maxBackups     = document.getElementById('maxBackups').value;
  var includeUploads = document.getElementById('includeUploads').checked;

  fetch('/api/backup', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: 'save_settings',
      auto_enabled: autoEnabled,
      auto_interval: interval,
      max_backups: maxBackups,
      include_uploads: includeUploads,
      csrf_token: csrfToken
    })
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (data.success) {
      toastr.success('Backup settings saved');
      loadBackups();
    } else {
      toastr.error(data.message || 'Failed to save settings');
    }
  })
  .catch(function() { toastr.error('Network error'); });
}

function uploadAndRestore() {
  var fileInput = document.getElementById('restoreFileInput');
  if (!fileInput.files.length) {
    toastr.warning('Please select a backup file');
    return;
  }

  var file = fileInput.files[0];
  if (!file.name.endsWith('.zip')) {
    toastr.error('Please select a valid ZIP backup file');
    return;
  }

  if (!confirm('This will restore data AND uploaded files from the backup, overwriting current content. A pre-restore backup will be created first. Continue?')) return;

  var btn = document.getElementById('uploadRestoreBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Restoring...';

  var formData = new FormData();
  formData.append('backup_file', file);
  formData.append('action', 'upload_restore');
  formData.append('csrf_token', csrfToken);

  fetch('/api/backup', {
    method: 'POST',
    body: formData
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-upload me-1"></i>Upload & Restore';
    if (data.success) {
      toastr.success(data.message, 'Restore Complete', { timeOut: 6000 });
      fileInput.value = '';
      btn.disabled = true;
      loadBackups();
    } else {
      toastr.error(data.message || 'Restore failed');
    }
  })
  .catch(function() {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-upload me-1"></i>Upload & Restore';
    toastr.error('Network error');
  });
}

document.getElementById('restoreFileInput').addEventListener('change', function() {
  document.getElementById('uploadRestoreBtn').disabled = !this.files.length;
});

document.addEventListener('DOMContentLoaded', function() {
  loadBackups();
  fetch('/api/backup?action=auto_check').catch(function(){});
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
