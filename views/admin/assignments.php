<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = 'Assignments';

$allCourses = $db->orderBy($db->getAll('courses'), 'title', 'asc');
$allInstructors = $db->where('user_roles', 'role', 'instructor');
$instructorMap = [];
foreach ($allInstructors as $ir) {
    $prof = $db->where('profiles', 'user_id', $ir['user_id']);
    if (!empty($prof)) $instructorMap[$ir['user_id']] = $prof[0]['name'] ?? $ir['user_id'];
}

ob_start();
?>

<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0"><i class="fas fa-tasks me-2"></i>Assignments</h3>
    <button class="btn btn-primary" onclick="openAssignmentModal()">
      <i class="fas fa-plus me-1"></i>Create Assignment
    </button>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover" id="assignmentsTable">
          <thead>
            <tr>
              <th>Title</th>
              <th>Course</th>
              <th>Instructor</th>
              <th>Due Date</th>
              <th>Max Marks</th>
              <th>Submissions</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="assignmentsList">
            <tr><td colspan="7" class="text-center py-4"><i class="fas fa-spinner fa-spin me-1"></i>Loading...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="assignmentModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="assignmentModalTitle">Create Assignment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="assignmentForm">
          <?php echo csrf_field(); ?>
          <input type="hidden" id="assignment_id" name="id">
          <div class="mb-3">
            <label class="form-label fw-semibold">Course <span class="text-danger">*</span></label>
            <select class="form-select" id="assignment_course" name="course_id" required>
              <option value="">-- Select Course --</option>
              <?php foreach ($allCourses as $c): ?>
                <option value="<?php echo sanitize($c['id']); ?>"><?php echo sanitize($c['title']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="assignment_title" name="title" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Description</label>
            <textarea class="form-control" id="assignment_description" name="description" rows="4"></textarea>
          </div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Due Date</label>
              <input type="datetime-local" class="form-control" id="assignment_due_date" name="due_date">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Max Marks</label>
              <input type="number" class="form-control" id="assignment_max_marks" name="max_marks" value="100" min="1">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Allow Late Submission</label>
              <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" id="assignment_allow_late" name="allow_late">
                <label class="form-check-label" for="assignment_allow_late">Yes</label>
              </div>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Allowed File Types</label>
            <input type="text" class="form-control" id="assignment_file_types" name="file_types" value="pdf,doc,docx,jpg,png,zip">
            <small class="text-muted">Comma-separated extensions</small>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" onclick="saveAssignment()"><i class="fas fa-save me-1"></i>Save</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="submissionsModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-file-upload me-2"></i>Submissions — <span id="submissionsAssignmentTitle"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="submissionsList">
          <div class="text-center py-4"><i class="fas fa-spinner fa-spin me-1"></i>Loading...</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="gradeModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i>Grade Submission</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="gradeForm">
          <?php echo csrf_field(); ?>
          <input type="hidden" id="grade_submission_id">
          <div class="mb-3">
            <label class="form-label fw-semibold">Student</label>
            <input type="text" class="form-control" id="grade_student_name" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Marks <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="grade_marks" min="0" required>
            <small class="text-muted">Max: <span id="grade_max_marks">100</span></small>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Feedback</label>
            <textarea class="form-control" id="grade_feedback" rows="3" placeholder="Provide feedback to the student..."></textarea>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success" onclick="submitGrade()"><i class="fas fa-check me-1"></i>Submit Grade</button>
      </div>
    </div>
  </div>
</div>

<script>
var assignmentModalInstance = null;
var submissionsModalInstance = null;
var gradeModalInstance = null;
var currentAssignmentId = '';
var currentMaxMarks = 100;

var instructorMap = <?php echo json_encode($instructorMap); ?>;

document.addEventListener('DOMContentLoaded', function() {
  loadAssignments();
});

function loadAssignments() {
  SafeCore.ajaxRequest('/api/assignments?action=list', { method: 'GET' }).then(function(data) {
    var tbody = document.getElementById('assignmentsList');
    if (!data.success || !data.data || !data.data.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted"><i class="fas fa-clipboard me-2"></i>No assignments yet</td></tr>';
      return;
    }
    var html = '';
    data.data.forEach(function(a) {
      var isPast = a.due_date && new Date(a.due_date) < new Date();
      var dueBadge = a.due_date
        ? (isPast
            ? '<span class="badge bg-danger"><i class="fas fa-clock me-1"></i>' + formatDate(a.due_date) + '</span>'
            : '<span class="badge bg-info"><i class="fas fa-clock me-1"></i>' + formatDate(a.due_date) + '</span>')
        : '<span class="badge bg-secondary">No deadline</span>';
      var instrName = instructorMap[a.instructor_id] || a.instructor_id || '—';
      html += '<tr>';
      html += '<td><strong>' + escHtml(a.title) + '</strong></td>';
      html += '<td>' + escHtml(a.course_title) + '</td>';
      html += '<td><small>' + escHtml(instrName) + '</small></td>';
      html += '<td>' + dueBadge + '</td>';
      html += '<td>' + a.max_marks + '</td>';
      html += '<td>'
            + '<span class="badge bg-primary me-1">' + a.submission_count + ' submitted</span>'
            + '<span class="badge bg-success">' + a.graded_count + ' graded</span>'
            + '</td>';
      html += '<td>';
      html += '<button class="btn btn-sm btn-outline-info me-1" onclick="viewSubmissions(\'' + a.id + '\', ' + parseInt(a.max_marks) + ', \'' + escAttr(a.title) + '\')" title="View Submissions"><i class="fas fa-eye"></i></button>';
      html += '<button class="btn btn-sm btn-outline-primary me-1" onclick="editAssignment(\'' + a.id + '\')" title="Edit"><i class="fas fa-edit"></i></button>';
      html += '<button class="btn btn-sm btn-outline-danger" onclick="deleteAssignment(\'' + a.id + '\')" title="Delete"><i class="fas fa-trash"></i></button>';
      html += '</td>';
      html += '</tr>';
    });
    tbody.innerHTML = html;
  }).catch(function() {
    document.getElementById('assignmentsList').innerHTML = '<tr><td colspan="7" class="text-center py-4 text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Failed to load assignments</td></tr>';
  });
}

function escHtml(s) {
  var d = document.createElement('div');
  d.textContent = s || '';
  return d.innerHTML;
}
function escAttr(s) { return (s || '').replace(/'/g, "&#39;").replace(/"/g, '&quot;'); }

function formatDate(d) {
  if (!d) return '';
  var dt = new Date(d);
  return dt.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function openAssignmentModal() {
  document.getElementById('assignmentModalTitle').textContent = 'Create Assignment';
  document.getElementById('assignmentForm').reset();
  document.getElementById('assignment_id').value = '';
  document.getElementById('assignment_file_types').value = 'pdf,doc,docx,jpg,png,zip';
  document.getElementById('assignment_max_marks').value = '100';
  if (assignmentModalInstance) assignmentModalInstance.dispose();
  assignmentModalInstance = new bootstrap.Modal(document.getElementById('assignmentModal'));
  assignmentModalInstance.show();
}

function editAssignment(id) {
  SafeCore.ajaxRequest('/api/assignments?action=get&id=' + id, { method: 'GET' }).then(function(data) {
    if (!data.success) { toastr.error(data.message); return; }
    var a = data.data;
    document.getElementById('assignmentModalTitle').textContent = 'Edit Assignment';
    document.getElementById('assignment_id').value = a.id;
    document.getElementById('assignment_course').value = a.course_id;
    document.getElementById('assignment_title').value = a.title;
    document.getElementById('assignment_description').value = a.description || '';
    document.getElementById('assignment_due_date').value = a.due_date ? a.due_date.replace(' ', 'T').substring(0, 16) : '';
    document.getElementById('assignment_max_marks').value = a.max_marks || '100';
    document.getElementById('assignment_allow_late').checked = a.allow_late === 'true';
    document.getElementById('assignment_file_types').value = a.file_types || 'pdf,doc,docx,jpg,png,zip';
    if (assignmentModalInstance) assignmentModalInstance.dispose();
    assignmentModalInstance = new bootstrap.Modal(document.getElementById('assignmentModal'));
    assignmentModalInstance.show();
  });
}

function saveAssignment() {
  var form = document.getElementById('assignmentForm');
  if (!form.checkValidity()) { form.classList.add('was-validated'); return; }
  var id = document.getElementById('assignment_id').value;
  var csrfToken = document.querySelector('meta[name="csrf-token"]');
  var payload = {
    action: id ? 'update' : 'create',
    id: id,
    csrf_token: csrfToken ? csrfToken.content : '',
    course_id: document.getElementById('assignment_course').value,
    title: document.getElementById('assignment_title').value,
    description: document.getElementById('assignment_description').value,
    due_date: document.getElementById('assignment_due_date').value
      ? document.getElementById('assignment_due_date').value.replace('T', ' ') + ':00'
      : '',
    max_marks: document.getElementById('assignment_max_marks').value,
    allow_late: document.getElementById('assignment_allow_late').checked ? 'true' : 'false',
    file_types: document.getElementById('assignment_file_types').value
  };
  SafeCore.ajaxRequest('/api/assignments', {
    method: 'POST',
    body: JSON.stringify(payload)
  }).then(function(data) {
    if (data.success) {
      toastr.success(data.message);
      if (assignmentModalInstance) assignmentModalInstance.hide();
      loadAssignments();
    } else {
      toastr.error(data.message || 'Failed to save');
    }
  });
}

function deleteAssignment(id) {
  SafeCore.confirmDelete('Are you sure you want to delete this assignment and all its submissions?', function() {
    var csrfToken = document.querySelector('meta[name="csrf-token"]');
    SafeCore.ajaxRequest('/api/assignments', {
      method: 'POST',
      body: JSON.stringify({ action: 'delete', id: id, csrf_token: csrfToken ? csrfToken.content : '' })
    }).then(function(data) {
      if (data.success) { toastr.success(data.message); loadAssignments(); }
      else { toastr.error(data.message); }
    });
  });
}

function viewSubmissions(assignmentId, maxMarks, title) {
  currentAssignmentId = assignmentId;
  currentMaxMarks = maxMarks;
  document.getElementById('submissionsAssignmentTitle').textContent = title || '';
  document.getElementById('submissionsList').innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin me-1"></i>Loading...</div>';
  if (submissionsModalInstance) submissionsModalInstance.dispose();
  submissionsModalInstance = new bootstrap.Modal(document.getElementById('submissionsModal'));
  submissionsModalInstance.show();
  SafeCore.ajaxRequest('/api/assignments?action=get_submissions&assignment_id=' + assignmentId, { method: 'GET' }).then(function(data) {
    var container = document.getElementById('submissionsList');
    if (!data.success || !data.data || !data.data.length) {
      container.innerHTML = '<div class="text-center py-4 text-muted"><i class="fas fa-inbox me-2"></i>No submissions yet</div>';
      return;
    }
    var html = '<div class="table-responsive"><table class="table table-hover">'
      + '<thead><tr><th>Student</th><th>File</th><th>Remarks</th><th>Submitted At</th><th>Status</th><th>Marks</th><th>Actions</th></tr></thead><tbody>';
    data.data.forEach(function(s) {
      var statusBadge = s.status === 'graded'
        ? '<span class="badge bg-success">Graded</span>'
        : '<span class="badge bg-warning text-dark">Pending</span>';
      html += '<tr>';
      html += '<td><strong>' + escHtml(s.student_name) + '</strong></td>';
      html += '<td>';
      if (s.file_url) {
        html += '<a href="' + escAttr(s.file_url) + '" target="_blank" class="btn btn-sm btn-outline-primary">'
              + '<i class="fas fa-download me-1"></i>' + escHtml(s.file_name || 'Download') + '</a>';
      } else {
        html += '<span class="text-muted small">No file</span>';
      }
      html += '</td>';
      html += '<td><small>' + escHtml(s.remarks || '—') + '</small></td>';
      html += '<td><small>' + (s.submitted_at || '—') + '</small></td>';
      html += '<td>' + statusBadge + '</td>';
      html += '<td><strong>' + (s.marks !== '' && s.marks !== null && s.marks !== undefined ? s.marks : '—') + '</strong>/' + maxMarks + '</td>';
      html += '<td><button class="btn btn-sm btn-success" onclick="openGradeModal(\''
            + s.id + '\', \'' + escAttr(s.student_name) + '\', \'' + (s.marks || '') + '\', \'' + escAttr(s.feedback || '') + '\')">'
            + '<i class="fas fa-check me-1"></i>Grade</button></td>';
      html += '</tr>';
    });
    html += '</tbody></table></div>';
    container.innerHTML = html;
  });
}

function openGradeModal(submissionId, studentName, marks, feedback) {
  document.getElementById('grade_submission_id').value = submissionId;
  document.getElementById('grade_student_name').value = studentName;
  document.getElementById('grade_marks').value = marks;
  document.getElementById('grade_marks').max = currentMaxMarks;
  document.getElementById('grade_max_marks').textContent = currentMaxMarks;
  document.getElementById('grade_feedback').value = feedback;
  if (gradeModalInstance) gradeModalInstance.dispose();
  gradeModalInstance = new bootstrap.Modal(document.getElementById('gradeModal'));
  gradeModalInstance.show();
}

function submitGrade() {
  var marks = document.getElementById('grade_marks').value;
  if (marks === '' || parseInt(marks) < 0) { toastr.error('Please enter valid marks'); return; }
  var csrfToken = document.querySelector('meta[name="csrf-token"]');
  SafeCore.ajaxRequest('/api/assignments', {
    method: 'POST',
    body: JSON.stringify({
      action: 'grade',
      submission_id: document.getElementById('grade_submission_id').value,
      marks: marks,
      feedback: document.getElementById('grade_feedback').value,
      csrf_token: csrfToken ? csrfToken.content : ''
    })
  }).then(function(data) {
    if (data.success) {
      toastr.success(data.message);
      if (gradeModalInstance) gradeModalInstance.hide();
      viewSubmissions(currentAssignmentId, currentMaxMarks, document.getElementById('submissionsAssignmentTitle').textContent);
      loadAssignments();
    } else {
      toastr.error(data.message || 'Grading failed');
    }
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
