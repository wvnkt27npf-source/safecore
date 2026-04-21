<?php
require_once __DIR__ . '/../../config.php';
$auth->requireAuth('student');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = 'Assignments';

ob_start();
?>

<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0"><i class="fas fa-tasks me-2"></i>My Assignments</h3>
  </div>

  <ul class="nav nav-pills mb-4" id="assignmentTabs">
    <li class="nav-item">
      <button class="nav-link active" data-filter="all">All</button>
    </li>
    <li class="nav-item">
      <button class="nav-link" data-filter="pending">Pending</button>
    </li>
    <li class="nav-item">
      <button class="nav-link" data-filter="submitted">Submitted</button>
    </li>
    <li class="nav-item">
      <button class="nav-link" data-filter="graded">Graded</button>
    </li>
  </ul>

  <div id="assignmentsList">
    <div class="text-center py-5">
      <i class="fas fa-spinner fa-spin fa-2x text-muted mb-3"></i>
      <p class="text-muted">Loading assignments...</p>
    </div>
  </div>
</div>

<div class="modal fade" id="submitModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-upload me-2"></i>Submit Assignment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <h6 class="fw-semibold" id="submit_assignment_title"></h6>
          <p class="text-muted small" id="submit_assignment_desc"></p>
        </div>
        <form id="submitForm" enctype="multipart/form-data">
          <input type="hidden" id="submit_assignment_id">
          <div class="mb-3">
            <label class="form-label fw-semibold">Upload File <span class="text-danger">*</span></label>
            <input type="file" class="form-control" id="submit_file" name="submission_file" required>
            <small class="text-muted">Allowed: <span id="submit_allowed_types">pdf, doc, docx, jpg, png, zip</span></small>
          </div>
          <div id="existing_submission_info" style="display:none;" class="mb-3">
            <div class="alert alert-info small mb-0">
              <i class="fas fa-info-circle me-1"></i>
              You have already submitted. Uploading a new file will replace your previous submission.
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Remarks (optional)</label>
            <textarea class="form-control" id="submit_remarks" rows="3" placeholder="Add any notes for the instructor..."></textarea>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="submitBtn" onclick="submitAssignment()">
          <i class="fas fa-paper-plane me-1"></i>Submit
        </button>
      </div>
    </div>
  </div>
</div>

<script>
var allAssignments = [];
var currentFilter = 'all';
var submitModalInstance = null;

document.addEventListener('DOMContentLoaded', function() {
  loadAssignments();

  document.querySelectorAll('#assignmentTabs .nav-link').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.querySelectorAll('#assignmentTabs .nav-link').forEach(function(b) { b.classList.remove('active'); });
      this.classList.add('active');
      currentFilter = this.dataset.filter;
      renderAssignments();
    });
  });
});

function loadAssignments() {
  SafeCore.ajaxRequest('/api/assignments?action=list', { method: 'GET' }).then(function(data) {
    if (data.success) {
      allAssignments = data.data;
      renderAssignments();
    } else {
      document.getElementById('assignmentsList').innerHTML = '<div class="text-center py-5 text-muted"><i class="fas fa-exclamation-circle me-2"></i>' + data.message + '</div>';
    }
  });
}

function renderAssignments() {
  var container = document.getElementById('assignmentsList');
  var filtered = allAssignments;

  if (currentFilter !== 'all') {
    filtered = allAssignments.filter(function(a) {
      var status = getStatus(a);
      return status === currentFilter;
    });
  }

  if (!filtered.length) {
    container.innerHTML = '<div class="card border-0 shadow-sm"><div class="card-body text-center py-5"><i class="fas fa-clipboard fa-3x text-muted mb-3"></i><p class="text-muted">No assignments found</p></div></div>';
    return;
  }

  var html = '<div class="row g-3">';
  filtered.forEach(function(a) {
    var status = getStatus(a);
    var isPast = a.due_date && new Date(a.due_date) < new Date();
    var statusBadge = '';
    if (status === 'graded') {
      statusBadge = '<span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Graded: ' + a.my_submission.marks + '/' + a.max_marks + '</span>';
    } else if (status === 'submitted') {
      statusBadge = '<span class="badge bg-info"><i class="fas fa-clock me-1"></i>Submitted - Awaiting Grade</span>';
    } else if (isPast && a.allow_late !== 'true') {
      statusBadge = '<span class="badge bg-danger"><i class="fas fa-times-circle me-1"></i>Deadline Passed</span>';
    } else {
      statusBadge = '<span class="badge bg-warning text-dark"><i class="fas fa-exclamation-circle me-1"></i>Pending</span>';
    }

    var dueLine = '';
    if (a.due_date) {
      dueLine = '<small class="' + (isPast ? 'text-danger' : 'text-muted') + '"><i class="fas fa-calendar me-1"></i>' + formatDate(a.due_date) + '</small>';
    } else {
      dueLine = '<small class="text-muted"><i class="fas fa-infinity me-1"></i>No deadline</small>';
    }

    html += '<div class="col-md-6 col-lg-4">';
    html += '<div class="card border-0 shadow-sm h-100">';
    html += '<div class="card-body">';
    html += '<div class="d-flex justify-content-between align-items-start mb-2">';
    html += '<h6 class="fw-semibold mb-0">' + a.title + '</h6>';
    html += statusBadge;
    html += '</div>';
    html += '<p class="text-muted small mb-2"><i class="fas fa-book me-1"></i>' + a.course_title + '</p>';
    if (a.description) {
      html += '<p class="small text-muted mb-2">' + a.description.substring(0, 120) + (a.description.length > 120 ? '...' : '') + '</p>';
    }
    html += '<div class="d-flex justify-content-between align-items-center">';
    html += dueLine;
    html += '<span class="badge bg-light text-dark border">Max: ' + a.max_marks + '</span>';
    html += '</div>';

    if (status === 'graded' && a.my_submission && a.my_submission.feedback) {
      html += '<div class="mt-2 p-2 rounded" style="background:rgba(var(--sc-primary-rgb),0.05);">';
      html += '<small class="fw-semibold"><i class="fas fa-comment me-1"></i>Feedback:</small>';
      html += '<p class="small mb-0 text-muted">' + a.my_submission.feedback + '</p>';
      html += '</div>';
    }

    html += '</div>';
    html += '<div class="card-footer bg-transparent">';
    if (status === 'graded') {
      var pct = Math.round((parseInt(a.my_submission.marks) / parseInt(a.max_marks)) * 100);
      html += '<div class="progress" style="height:6px;"><div class="progress-bar bg-success" style="width:' + pct + '%"></div></div>';
      html += '<small class="text-muted">' + pct + '% Score</small>';
    } else if (status === 'submitted') {
      html += '<button class="btn btn-sm btn-outline-primary w-100" onclick="openSubmitModal(\'' + a.id + '\', \'' + a.title.replace(/'/g, "\\'") + '\', \'' + (a.description || '').replace(/'/g, "\\'") + '\', \'' + (a.file_types || '') + '\', true)"><i class="fas fa-redo me-1"></i>Resubmit</button>';
    } else if (!isPast || a.allow_late === 'true') {
      html += '<button class="btn btn-sm btn-primary w-100" onclick="openSubmitModal(\'' + a.id + '\', \'' + a.title.replace(/'/g, "\\'") + '\', \'' + (a.description || '').replace(/'/g, "\\'") + '\', \'' + (a.file_types || '') + '\', false)"><i class="fas fa-upload me-1"></i>Submit</button>';
    } else {
      html += '<button class="btn btn-sm btn-secondary w-100" disabled><i class="fas fa-lock me-1"></i>Closed</button>';
    }
    html += '</div>';
    html += '</div>';
    html += '</div>';
  });
  html += '</div>';
  container.innerHTML = html;
}

function getStatus(a) {
  if (a.my_submission) {
    return a.my_submission.status === 'graded' ? 'graded' : 'submitted';
  }
  return 'pending';
}

function formatDate(d) {
  if (!d) return '';
  var dt = new Date(d);
  return dt.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function openSubmitModal(assignmentId, title, description, fileTypes, isResubmit) {
  document.getElementById('submit_assignment_id').value = assignmentId;
  document.getElementById('submit_assignment_title').textContent = title;
  document.getElementById('submit_assignment_desc').textContent = description;
  document.getElementById('submit_allowed_types').textContent = fileTypes || 'pdf, doc, docx, jpg, png, zip';
  document.getElementById('submit_file').value = '';
  document.getElementById('submit_remarks').value = '';
  document.getElementById('existing_submission_info').style.display = isResubmit ? 'block' : 'none';
  if (isResubmit) {
    document.getElementById('submit_file').removeAttribute('required');
  } else {
    document.getElementById('submit_file').setAttribute('required', 'required');
  }
  submitModalInstance = new bootstrap.Modal(document.getElementById('submitModal'));
  submitModalInstance.show();
}

function submitAssignment() {
  var fileInput = document.getElementById('submit_file');
  var assignmentId = document.getElementById('submit_assignment_id').value;
  var remarks = document.getElementById('submit_remarks').value;

  if (!fileInput.files.length && fileInput.hasAttribute('required')) {
    toastr.error('Please select a file');
    return;
  }

  var formData = new FormData();
  formData.append('action', 'submit');
  formData.append('assignment_id', assignmentId);
  formData.append('remarks', remarks);
  if (fileInput.files.length) {
    formData.append('submission_file', fileInput.files[0]);
  }

  var btn = document.getElementById('submitBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Uploading...';

  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  fetch('/api/assignments', {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': csrfMeta ? csrfMeta.content : '' },
    body: formData
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Submit';
    if (data.success) {
      toastr.success(data.message);
      if (submitModalInstance) submitModalInstance.hide();
      loadAssignments();
    } else {
      toastr.error(data.message || 'Submission failed');
    }
  })
  .catch(function() {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Submit';
    toastr.error('Network error');
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
