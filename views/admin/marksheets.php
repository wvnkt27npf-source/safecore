<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user      = $auth->getCurrentUser();
$pageTitle = 'Marksheet Management';

$allCourses = $db->getAll('courses');
$academicCourses = array_values(array_filter($allCourses, fn($c) => strtolower($c['wing'] ?? '') === 'academic'));
usort($academicCourses, fn($a, $b) => strcmp($a['title'] ?? '', $b['title'] ?? ''));

$profiles   = $db->getAll('profiles');
$profileMap = array_column($profiles, null, 'user_id');
$courseMap  = array_column($allCourses, null, 'id');

$csrfTok = $_SESSION['csrf_token'] ?? '';

$filterStudentId = trim($_GET['student_id'] ?? '');
$filterCourseId  = trim($_GET['course_id']  ?? '');

$marksheets = $db->getAll('marksheets');
if ($filterStudentId) {
    $marksheets = array_values(array_filter($marksheets, fn($m) => ($m['student_id'] ?? '') === $filterStudentId));
}
if ($filterCourseId) {
    $marksheets = array_values(array_filter($marksheets, fn($m) => ($m['course_id'] ?? '') === $filterCourseId));
}
$marksheets = $db->orderBy($marksheets, 'created_at', 'desc');

foreach ($marksheets as &$ms) {
    $ms['student_name'] = $profileMap[$ms['student_id'] ?? '']['name'] ?? 'Unknown';
    $ms['course_title'] = $courseMap[$ms['course_id'] ?? '']['title'] ?? 'Unknown';
}
unset($ms);

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-scroll me-2"></i>Marksheet Management</h4>
  <button class="btn btn-primary" onclick="openCreateMarksheetModal()">
    <i class="fas fa-plus me-1"></i>New Marksheet
  </button>
</div>

<?php
$allStudents = $db->getAll('profiles');
usort($allStudents, fn($a, $b) => strcmp($a['name'] ?? '', $b['name'] ?? ''));
?>
<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-2">
    <form method="GET" action="/admin/marksheets" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label mb-1 small fw-semibold">Filter by Student</label>
        <select name="student_id" class="form-select form-select-sm">
          <option value="">— All Students —</option>
          <?php foreach ($allStudents as $sp): ?>
            <option value="<?php echo sanitize($sp['user_id'] ?? ''); ?>"
              <?php echo ($filterStudentId === ($sp['user_id'] ?? '')) ? 'selected' : ''; ?>>
              <?php echo sanitize($sp['name'] ?? $sp['user_id']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label mb-1 small fw-semibold">Filter by Course</label>
        <select name="course_id" class="form-select form-select-sm">
          <option value="">— All Academic Courses —</option>
          <?php foreach ($academicCourses as $ac): ?>
            <option value="<?php echo sanitize($ac['id']); ?>"
              <?php echo ($filterCourseId === ($ac['id'] ?? '')) ? 'selected' : ''; ?>>
              <?php echo sanitize($ac['title'] ?? $ac['id']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter me-1"></i>Apply</button>
        <?php if ($filterStudentId || $filterCourseId): ?>
          <a href="/admin/marksheets" class="btn btn-sm btn-outline-secondary"><i class="fas fa-times me-1"></i>Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover datatable w-100" id="marksheetTable">
        <thead>
          <tr>
            <th>#</th>
            <th>Student</th>
            <th>Course</th>
            <th>Cert No.</th>
            <th>Exam Date</th>
            <th>Percentage</th>
            <th>Result</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $idx = 1; foreach ($marksheets as $ms):
            $pct    = (float)($ms['percentage'] ?? 0);
            $res    = $ms['result_class'] ?? '';
            $resCls = match(true) {
                str_contains($res, 'First')  => 'success',
                str_contains($res, 'Second') => 'info',
                str_contains($res, 'Pass')   => 'warning',
                default                      => 'danger',
            };
          ?>
          <tr data-student-id="<?php echo sanitize($ms['student_id'] ?? ''); ?>" data-course-id="<?php echo sanitize($ms['course_id'] ?? ''); ?>">
            <td><?php echo $idx++; ?></td>
            <td><?php echo sanitize($ms['student_name']); ?></td>
            <td><?php echo sanitize($ms['course_title']); ?></td>
            <td><code><?php echo sanitize($ms['certificate_no'] ?? '-'); ?></code></td>
            <td><?php echo sanitize($ms['exam_date'] ?? '-'); ?></td>
            <td><strong><?php echo number_format($pct, 2); ?>%</strong></td>
            <td><span class="badge bg-<?php echo $resCls; ?>"><?php echo sanitize($res); ?></span></td>
            <td>
              <button class="btn btn-sm btn-outline-primary" onclick="viewMarksheet('<?php echo sanitize($ms['id']); ?>')" title="View / Edit">
                <i class="fas fa-eye"></i>
              </button>
              <a href="/admin/marksheets/<?php echo sanitize($ms['id']); ?>/print" target="_blank" class="btn btn-sm btn-outline-success" title="Print">
                <i class="fas fa-print"></i>
              </a>
              <button class="btn btn-sm btn-outline-danger" onclick="deleteMarksheet('<?php echo sanitize($ms['id']); ?>')" title="Delete">
                <i class="fas fa-trash"></i>
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ===== CREATE MODAL ===== -->
<div class="modal fade" id="createMarksheetModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-scroll me-2"></i>Create Marksheet</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label class="form-label fw-semibold">Academic Course <span class="text-danger">*</span></label>
            <select class="form-select" id="createCourseSelect" onchange="loadStudentsForCourse(this.value,'createStudentSelect')">
              <option value="">-- Select Course --</option>
              <?php foreach ($academicCourses as $c): ?>
                <option value="<?php echo sanitize($c['id']); ?>"><?php echo sanitize($c['title'] ?? ''); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Student <span class="text-danger">*</span></label>
            <select class="form-select" id="createStudentSelect" disabled>
              <option value="">-- Select course first --</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Certificate No.</label>
            <input type="text" class="form-control" id="createCertNo" placeholder="e.g. SC-2025-00123">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Exam Type</label>
            <select class="form-select" id="createExamType">
              <option>Final Year</option>
              <option>Semester</option>
              <option>Written</option>
              <option>Practical</option>
              <option>Viva</option>
              <option>Online</option>
              <option>Combined</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Exam Date</label>
            <input type="date" class="form-control" id="createExamDate" value="<?php echo date('Y-m-d'); ?>">
          </div>
        </div>

        <hr>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="mb-0 fw-semibold"><i class="fas fa-list me-1"></i>Subjects &amp; Marks</h6>
          <button type="button" class="btn btn-sm btn-outline-primary" onclick="addSubjectRow('createSubjectBody')">
            <i class="fas fa-plus me-1"></i>Add Subject
          </button>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered table-sm align-middle" id="createSubjectTable">
            <thead class="table-light">
              <tr>
                <th>Subject Head / Section</th>
                <th>Subject Name</th>
                <th style="width:90px">Max Marks</th>
                <th style="width:90px">Min Marks</th>
                <th style="width:90px">Obtained</th>
                <th style="width:40px"></th>
              </tr>
            </thead>
            <tbody id="createSubjectBody"></tbody>
            <tfoot>
              <tr class="table-secondary fw-semibold">
                <td colspan="2">Total</td>
                <td id="createTotalMax">0</td>
                <td></td>
                <td id="createTotalObt">0</td>
                <td></td>
              </tr>
              <tr>
                <td colspan="2">Percentage</td>
                <td colspan="3" id="createPctCell"><strong>0.00%</strong></td>
                <td></td>
              </tr>
              <tr>
                <td colspan="2">Result Class</td>
                <td colspan="3" id="createResultCell"><span class="badge bg-secondary">-</span></td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" onclick="submitCreateMarksheet()">
          <i class="fas fa-save me-1"></i>Create Marksheet
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ===== VIEW / EDIT MODAL ===== -->
<div class="modal fade" id="viewMarksheetModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-scroll me-2"></i>Edit Marksheet</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="viewMarksheetBody">
        <div class="text-center py-5"><i class="fas fa-spinner fa-spin fa-2x"></i></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" onclick="submitUpdateMarksheet()">
          <i class="fas fa-save me-1"></i>Save Changes
        </button>
      </div>
    </div>
  </div>
</div>

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
let currentEditId = null;

const urlParams = new URLSearchParams(window.location.search);
const filterStudentId = urlParams.get('student_id') || '';
const filterCourseId  = urlParams.get('course_id')  || '';

document.addEventListener('DOMContentLoaded', function() {
  var dt = $('.datatable').DataTable({responsive: true, order: [[4, 'desc']]});
  if (filterStudentId || filterCourseId) {
    document.querySelectorAll('#marksheetTable tbody tr').forEach(function(tr) {
      var sid = tr.getAttribute('data-student-id') || '';
      var cid = tr.getAttribute('data-course-id')  || '';
      var matchS = !filterStudentId || sid === filterStudentId;
      var matchC = !filterCourseId  || cid === filterCourseId;
      if (!matchS || !matchC) tr.style.display = 'none';
    });
  }
  addSubjectRow('createSubjectBody');
});

function openCreateMarksheetModal() {
  document.getElementById('createCourseSelect').value = '';
  document.getElementById('createStudentSelect').innerHTML = '<option value="">-- Select course first --</option>';
  document.getElementById('createStudentSelect').disabled = true;
  document.getElementById('createCertNo').value = '';
  document.getElementById('createExamDate').value = new Date().toISOString().slice(0, 10);
  document.getElementById('createSubjectBody').innerHTML = '';
  addSubjectRow('createSubjectBody');
  recalcTotals('createSubjectBody', 'createTotalMax', 'createTotalObt', 'createPctCell', 'createResultCell');
  new bootstrap.Modal(document.getElementById('createMarksheetModal')).show();
}

function loadStudentsForCourse(courseId, selectId) {
  const sel = document.getElementById(selectId);
  if (!courseId) { sel.innerHTML = '<option value="">-- Select course first --</option>'; sel.disabled = true; return; }
  sel.innerHTML = '<option>Loading...</option>';
  sel.disabled = true;
  fetch('/api/marksheets?action=enrolled_students&course_id=' + encodeURIComponent(courseId), {headers: {'X-Requested-With': 'XMLHttpRequest'}})
    .then(r => r.json()).then(res => {
      if (!res.success || !res.data || !res.data.length) {
        sel.innerHTML = '<option value="">No enrolled students</option>'; return;
      }
      sel.innerHTML = '<option value="">-- Select Student --</option>';
      res.data.forEach(s => {
        const opt = document.createElement('option');
        opt.value = s.user_id;
        opt.textContent = s.name + (s.has_marksheet ? ' (marksheet exists)' : '');
        if (s.has_marksheet) opt.style.color = '#888';
        sel.appendChild(opt);
      });
      sel.disabled = false;
    });
}

function addSubjectRow(tbodyId) {
  const tbody = document.getElementById(tbodyId);
  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td><input type="text" class="form-control form-control-sm subj-head" placeholder="e.g. Theory"></td>
    <td><input type="text" class="form-control form-control-sm subj-name" placeholder="Subject name"></td>
    <td><input type="number" class="form-control form-control-sm subj-max" min="0" value="100" onchange="recalcFromRow('${tbodyId}')"></td>
    <td><input type="number" class="form-control form-control-sm subj-min" min="0" value="33" onchange="recalcFromRow('${tbodyId}')"></td>
    <td><input type="number" class="form-control form-control-sm subj-obt" min="0" value="0" onchange="recalcFromRow('${tbodyId}')"></td>
    <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove();recalcFromRow('${tbodyId}')"><i class="fas fa-times"></i></button></td>
  `;
  tbody.appendChild(tr);
}

function recalcFromRow(tbodyId) {
  if (tbodyId === 'createSubjectBody') {
    recalcTotals('createSubjectBody', 'createTotalMax', 'createTotalObt', 'createPctCell', 'createResultCell');
  } else {
    recalcTotals('editSubjectBody', 'editTotalMax', 'editTotalObt', 'editPctCell', 'editResultCell');
  }
}

function recalcTotals(tbodyId, maxId, obtId, pctId, resId) {
  const tbody = document.getElementById(tbodyId);
  if (!tbody) return;
  let totalMax = 0, totalObt = 0;
  tbody.querySelectorAll('tr').forEach(tr => {
    totalMax += parseInt(tr.querySelector('.subj-max')?.value || 0);
    totalObt += parseInt(tr.querySelector('.subj-obt')?.value || 0);
  });
  document.getElementById(maxId).textContent = totalMax;
  document.getElementById(obtId).textContent = totalObt;
  const pct = totalMax > 0 ? (totalObt / totalMax * 100).toFixed(2) : 0;
  document.getElementById(pctId).innerHTML = '<strong>' + pct + '%</strong>';
  let rc = 'Fail', cls = 'danger';
  if (pct >= 60) { rc = 'First Class'; cls = 'success'; }
  else if (pct >= 45) { rc = 'Second Class'; cls = 'info'; }
  else if (pct >= 33) { rc = 'Pass'; cls = 'warning'; }
  document.getElementById(resId).innerHTML = '<span class="badge bg-' + cls + '">' + rc + '</span>';
}

function collectSubjects(tbodyId) {
  const rows = [];
  document.getElementById(tbodyId).querySelectorAll('tr').forEach(tr => {
    rows.push({
      subject_head:   tr.querySelector('.subj-head')?.value?.trim() || '',
      subject_name:   tr.querySelector('.subj-name')?.value?.trim() || '',
      max_marks:      tr.querySelector('.subj-max')?.value  || '0',
      min_marks:      tr.querySelector('.subj-min')?.value  || '0',
      marks_obtained: tr.querySelector('.subj-obt')?.value  || '0',
    });
  });
  return rows.filter(r => r.subject_name);
}

function submitCreateMarksheet() {
  const courseId  = document.getElementById('createCourseSelect').value;
  const studentId = document.getElementById('createStudentSelect').value;
  if (!courseId || !studentId) { toastr.warning('Please select course and student'); return; }
  const subjects = collectSubjects('createSubjectBody');
  if (!subjects.length) { toastr.warning('Add at least one subject'); return; }
  const payload = {
    action:         'create',
    csrf_token:     csrfToken,
    course_id:      courseId,
    student_id:     studentId,
    certificate_no: document.getElementById('createCertNo').value.trim(),
    exam_type:      document.getElementById('createExamType').value,
    exam_date:      document.getElementById('createExamDate').value,
    subjects:       subjects,
  };
  fetch('/api/marksheets', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify(payload)
  }).then(r => r.json()).then(d => {
    if (d.success) { toastr.success(d.message); setTimeout(() => location.reload(), 900); }
    else toastr.error(d.error || d.message || 'Error');
  });
}

function viewMarksheet(id) {
  currentEditId = id;
  document.getElementById('viewMarksheetBody').innerHTML = '<div class="text-center py-5"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';
  new bootstrap.Modal(document.getElementById('viewMarksheetModal')).show();
  fetch('/api/marksheets?action=get&id=' + encodeURIComponent(id), {headers: {'X-Requested-With': 'XMLHttpRequest'}})
    .then(r => r.json()).then(res => {
      if (!res.success) { document.getElementById('viewMarksheetBody').innerHTML = '<div class="alert alert-danger">'+res.error+'</div>'; return; }
      const ms = res.data;
      let html = `
        <div class="row g-3 mb-3">
          <div class="col-md-6"><strong>Student:</strong> ${esc(ms.student_name)}</div>
          <div class="col-md-6"><strong>Course:</strong> ${esc(ms.course_title)}</div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Certificate No.</label>
            <input type="text" class="form-control" id="editCertNo" value="${esc(ms.certificate_no||'')}">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Exam Type</label>
            <select class="form-select" id="editExamType">
              ${['Final Year','Semester','Written','Practical','Viva','Online','Combined'].map(t=>`<option${t===ms.exam_type?' selected':''}>${t}</option>`).join('')}
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Exam Date</label>
            <input type="date" class="form-control" id="editExamDate" value="${esc(ms.exam_date||'')}">
          </div>
        </div>
        <hr>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="mb-0 fw-semibold"><i class="fas fa-list me-1"></i>Subjects &amp; Marks</h6>
          <button type="button" class="btn btn-sm btn-outline-primary" onclick="addSubjectRow('editSubjectBody')"><i class="fas fa-plus me-1"></i>Add Subject</button>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered table-sm align-middle">
            <thead class="table-light">
              <tr>
                <th>Subject Head</th><th>Subject Name</th>
                <th style="width:90px">Max</th><th style="width:90px">Min</th>
                <th style="width:90px">Obtained</th><th style="width:40px"></th>
              </tr>
            </thead>
            <tbody id="editSubjectBody"></tbody>
            <tfoot>
              <tr class="table-secondary fw-semibold">
                <td colspan="2">Total</td>
                <td id="editTotalMax">0</td><td></td><td id="editTotalObt">0</td><td></td>
              </tr>
              <tr>
                <td colspan="2">Percentage</td>
                <td colspan="3" id="editPctCell"><strong>0.00%</strong></td><td></td>
              </tr>
              <tr>
                <td colspan="2">Result Class</td>
                <td colspan="3" id="editResultCell"><span class="badge bg-secondary">-</span></td><td></td>
              </tr>
            </tfoot>
          </table>
        </div>`;
      document.getElementById('viewMarksheetBody').innerHTML = html;
      (ms.subjects || []).forEach(s => {
        const tbody = document.getElementById('editSubjectBody');
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td><input type="text" class="form-control form-control-sm subj-head" value="${esc(s.subject_head||'')}" placeholder="Head"></td>
          <td><input type="text" class="form-control form-control-sm subj-name" value="${esc(s.subject_name||'')}" placeholder="Name"></td>
          <td><input type="number" class="form-control form-control-sm subj-max" min="0" value="${esc(s.max_marks||'0')}" onchange="recalcFromRow('editSubjectBody')"></td>
          <td><input type="number" class="form-control form-control-sm subj-min" min="0" value="${esc(s.min_marks||'0')}" onchange="recalcFromRow('editSubjectBody')"></td>
          <td><input type="number" class="form-control form-control-sm subj-obt" min="0" value="${esc(s.marks_obtained||'0')}" onchange="recalcFromRow('editSubjectBody')"></td>
          <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove();recalcFromRow('editSubjectBody')"><i class="fas fa-times"></i></button></td>
        `;
        tbody.appendChild(tr);
      });
      recalcTotals('editSubjectBody', 'editTotalMax', 'editTotalObt', 'editPctCell', 'editResultCell');
    });
}

function submitUpdateMarksheet() {
  if (!currentEditId) return;
  const subjects = collectSubjects('editSubjectBody');
  if (!subjects.length) { toastr.warning('Add at least one subject'); return; }
  const payload = {
    action:         'update',
    csrf_token:     csrfToken,
    id:             currentEditId,
    certificate_no: document.getElementById('editCertNo')?.value.trim() || '',
    exam_type:      document.getElementById('editExamType')?.value || '',
    exam_date:      document.getElementById('editExamDate')?.value || '',
    subjects:       subjects,
  };
  fetch('/api/marksheets', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify(payload)
  }).then(r => r.json()).then(d => {
    if (d.success) { toastr.success(d.message); setTimeout(() => location.reload(), 900); }
    else toastr.error(d.error || d.message || 'Error');
  });
}

function deleteMarksheet(id) {
  Swal.fire({title: 'Delete Marksheet?', text: 'This cannot be undone.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc3545'})
    .then(r => {
      if (r.isConfirmed) {
        fetch('/api/marksheets', {
          method: 'POST',
          headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
          body: JSON.stringify({action: 'delete', id: id, csrf_token: csrfToken})
        }).then(r => r.json()).then(d => {
          if (d.success) { toastr.success(d.message); setTimeout(() => location.reload(), 900); }
          else toastr.error(d.error || 'Error');
        });
      }
    });
}

function esc(s) {
  const d = document.createElement('div');
  d.textContent = String(s || '');
  return d.innerHTML;
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
