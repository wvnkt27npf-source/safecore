<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Language Requests';

ob_start();
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <h4 class="mb-0"><i class="fas fa-language me-2"></i>Language Requests</h4>
  <div class="d-flex gap-2">
    <button class="btn btn-sm btn-outline-primary active sc-lr-filter" data-status="" onclick="filterRequests(this, '')">All</button>
    <button class="btn btn-sm btn-outline-warning sc-lr-filter" data-status="pending" onclick="filterRequests(this, 'pending')">Pending</button>
    <button class="btn btn-sm btn-outline-success sc-lr-filter" data-status="done" onclick="filterRequests(this, 'done')">Done</button>
    <button class="btn btn-sm btn-outline-secondary sc-lr-filter" data-status="dismissed" onclick="filterRequests(this, 'dismissed')">Dismissed</button>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover w-100" id="langRequestsTable">
        <thead>
          <tr>
            <th>#</th>
            <th>Student</th>
            <th>Course</th>
            <th>Lesson</th>
            <th>Requested Language</th>
            <th>Message</th>
            <th>Date</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="langRequestsBody">
          <tr><td colspan="9" class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin me-2"></i>Loading...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
var csrfToken = document.querySelector('meta[name="csrf-token"]').content;
var allRequests = [];
var langRequestsDT = null;

var LANG_LABELS = {
  'en':'English','hi':'Hindi','ta':'Tamil','te':'Telugu','bn':'Bengali','mr':'Marathi',
  'gu':'Gujarati','kn':'Kannada','ml':'Malayalam','pa':'Punjabi','or':'Odia','as':'Assamese',
  'ur':'Urdu','ne':'Nepali','si':'Sinhala','ar':'Arabic','fr':'French','es':'Spanish',
  'de':'German','zh':'Chinese','th':'Thai','vi':'Vietnamese','hu':'Hungarian','sa':'Sanskrit'
};

function getLangLabel(code) {
  return LANG_LABELS[code] || code;
}

function loadRequests() {
  fetch('/api/lang_requests?action=list', {
    headers: {'X-CSRF-TOKEN': csrfToken}
  }).then(function(r) { return r.json(); }).then(function(d) {
    if (!d.success) { toastr.error(d.message || 'Failed to load'); return; }
    allRequests = d.data || [];
    renderTable(allRequests);
  }).catch(function(e) { toastr.error('Error loading requests'); });
}

function renderTable(data) {
  if (langRequestsDT) {
    langRequestsDT.destroy();
    langRequestsDT = null;
  }
  var tbody = document.getElementById('langRequestsBody');
  if (!data || data.length === 0) {
    tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4"><i class="fas fa-inbox fa-2x d-block mb-2"></i>No language requests found</td></tr>';
    return;
  }
  var html = '';
  data.forEach(function(r, i) {
    var statusBadge = '';
    if (r.status === 'pending') statusBadge = '<span class="badge bg-warning text-dark">Pending</span>';
    else if (r.status === 'done') statusBadge = '<span class="badge bg-success">Done</span>';
    else statusBadge = '<span class="badge bg-secondary">Dismissed</span>';

    var actions = '';
    if (r.status === 'pending') {
      actions = '<div class="btn-group btn-group-sm">'
        + '<button class="btn btn-outline-success" onclick="updateStatus(\'' + r.id + '\', \'done\')" title="Mark Done"><i class="fas fa-check"></i></button>'
        + '<button class="btn btn-outline-secondary" onclick="updateStatus(\'' + r.id + '\', \'dismissed\')" title="Dismiss"><i class="fas fa-times"></i></button>'
        + '</div>';
    } else {
      actions = '<span class="text-muted small">—</span>';
    }

    var date = r.created_at ? r.created_at.substring(0, 10) : '';
    var msg = r.message ? '<span class="text-muted small" style="max-width:200px;display:inline-block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="' + (r.message || '').replace(/"/g, '&quot;') + '">' + (r.message || '') + '</span>' : '<span class="text-muted small">—</span>';

    html += '<tr>'
      + '<td>' + (i + 1) + '</td>'
      + '<td><i class="fas fa-user me-1 text-primary"></i>' + escapeHtml(r.student_name || '') + '</td>'
      + '<td>' + escapeHtml(r.course_title || '') + '</td>'
      + '<td>' + escapeHtml(r.lesson_title || '') + '</td>'
      + '<td><span class="badge bg-primary">' + escapeHtml(getLangLabel(r.requested_lang)) + '</span> <small class="text-muted">(' + escapeHtml(r.requested_lang || '') + ')</small></td>'
      + '<td>' + msg + '</td>'
      + '<td>' + date + '</td>'
      + '<td>' + statusBadge + '</td>'
      + '<td>' + actions + '</td>'
      + '</tr>';
  });
  tbody.innerHTML = html;

  langRequestsDT = $('#langRequestsTable').DataTable({
    responsive: true,
    order: [[6, 'desc']],
    pageLength: 25,
    columnDefs: [{ orderable: false, targets: [8] }]
  });
}

function escapeHtml(str) {
  var div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

function filterRequests(btn, status) {
  document.querySelectorAll('.sc-lr-filter').forEach(function(b) { b.classList.remove('active'); });
  btn.classList.add('active');
  if (!status) {
    renderTable(allRequests);
  } else {
    renderTable(allRequests.filter(function(r) { return r.status === status; }));
  }
}

function updateStatus(id, status) {
  fetch('/api/lang_requests', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action: 'update-status', id: id, status: status, csrf_token: csrfToken})
  }).then(function(r) { return r.json(); }).then(function(d) {
    if (d.success) {
      toastr.success(d.message || 'Updated');
      loadRequests();
    } else {
      toastr.error(d.message || 'Failed');
    }
  });
}

document.addEventListener('DOMContentLoaded', function() {
  loadRequests();
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
