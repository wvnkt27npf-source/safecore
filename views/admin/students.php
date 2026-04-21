<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('admin.manage_students');

$profiles = $db->getAll('profiles');
$userRoles = $db->getAll('user_roles');
$rolesMap = [];
foreach ($userRoles as $ur) {
    $rolesMap[$ur['user_id']] = $ur['role'];
}

$students = [];
foreach ($profiles as $p) {
    $role = $rolesMap[$p['user_id'] ?? ''] ?? 'student';
    if ($role === 'student') {
        $p['role'] = $role;
        $students[] = $p;
    }
}

$courses = $db->getAll('courses');

$allCertificates = $db->getAll('certificates');
$latestCertByUser = [];
$now = date('Y-m-d');
foreach ($allCertificates as $cer) {
    $uid = $cer['user_id'] ?? '';
    if (!$uid) continue;
    if (($cer['is_valid'] ?? 'true') !== 'true') continue;
    $cerValidUntil = $cer['valid_until'] ?? '';
    if (!empty($cerValidUntil) && $cerValidUntil < $now) continue;
    if (!isset($latestCertByUser[$uid]) || ($cer['issued_at'] ?? '') > ($latestCertByUser[$uid]['issued_at'] ?? '')) {
        $latestCertByUser[$uid] = $cer;
    }
}

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-user-graduate me-2"></i><?php echo sanitize($lang->get('admin.manage_students')); ?></h4>
  <div class="d-flex gap-2">
    <span class="badge bg-primary fs-6 d-flex align-items-center"><?php echo count($students); ?> Students</span>
    <button class="btn btn-success" onclick="exportStudents()">
      <i class="fas fa-download me-1"></i><?php echo sanitize($lang->get('common.export_csv')); ?>
    </button>
  </div>
</div>

<div class="card border-0 shadow-sm mb-3" id="bulkActionsBar" style="display:none;">
  <div class="card-body py-2">
    <div class="d-flex align-items-center flex-wrap gap-2">
      <span class="fw-semibold"><i class="fas fa-check-double me-1"></i><span id="selectedCount">0</span> selected</span>
      <div class="vr d-none d-sm-block"></div>
      <button class="btn btn-sm btn-success" onclick="bulkAction('bulk_approve_students')">
        <i class="fas fa-check me-1"></i>Approve
      </button>
      <button class="btn btn-sm btn-warning" onclick="bulkAction('bulk_block_students')">
        <i class="fas fa-ban me-1"></i>Block
      </button>
      <button class="btn btn-sm btn-danger" onclick="bulkAction('bulk_delete_students')">
        <i class="fas fa-trash me-1"></i>Delete
      </button>
      <div class="vr d-none d-sm-block"></div>
      <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#bulkEnrollModal">
        <i class="fas fa-book me-1"></i>Enroll in Course
      </button>
      <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#bulkCertModal">
        <i class="fas fa-certificate me-1"></i>Issue Certificate
      </button>
      <div class="ms-auto">
        <button class="btn btn-sm btn-outline-secondary" onclick="clearSelection()">
          <i class="fas fa-times me-1"></i>Clear
        </button>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
    <table class="table table-hover datatable w-100">
      <thead>
        <tr>
          <th><input type="checkbox" id="selectAll" onclick="toggleSelectAll(this)"></th>
          <th>#</th>
          <th><?php echo sanitize($lang->get('auth.name')); ?></th>
          <th><?php echo sanitize($lang->get('auth.email')); ?></th>
          <th><?php echo sanitize($lang->get('auth.mobile')); ?></th>
          <th>Joined</th>
          <th><?php echo sanitize($lang->get('common.status')); ?></th>
          <th><?php echo sanitize($lang->get('common.actions')); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php $idx = 1; foreach ($students as $p): ?>
          <tr>
            <td><input type="checkbox" class="student-checkbox" value="<?php echo sanitize($p['user_id'] ?? ''); ?>" onchange="updateBulkBar()"></td>
            <td><?php echo $idx++; ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <?php if (!empty($p['avatar_url'])): ?>
                  <img src="<?php echo sanitize($p['avatar_url']); ?>" alt="" class="rounded-circle" style="width:32px;height:32px;object-fit:cover;">
                <?php else: ?>
                  <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width:32px;height:32px;">
                    <span class="fw-bold text-primary small"><?php echo mb_strtoupper(mb_substr($p['name'] ?? '', 0, 1)); ?></span>
                  </div>
                <?php endif; ?>
                <?php echo sanitize($p['name'] ?? ''); ?>
              </div>
            </td>
            <td><?php echo sanitize($p['email'] ?? ''); ?></td>
            <td><?php echo sanitize($p['mobile'] ?? ''); ?></td>
            <td><?php echo !empty($p['created_at']) ? date('d M Y', strtotime($p['created_at'])) : '—'; ?></td>
            <td>
              <?php if (($p['is_approved'] ?? 'true') === 'true'): ?>
                <span class="badge bg-success"><?php echo sanitize($lang->get('common.approved')); ?></span>
              <?php else: ?>
                <span class="badge bg-warning"><?php echo sanitize($lang->get('common.pending')); ?></span>
              <?php endif; ?>
            </td>
            <td>
              <?php if (($p['is_approved'] ?? 'true') !== 'true'): ?>
                <button class="btn btn-sm btn-success" onclick="approveStudent('<?php echo sanitize($p['user_id'] ?? ''); ?>')" title="Approve">
                  <i class="fas fa-check"></i>
                </button>
              <?php endif; ?>
              <button class="btn btn-sm btn-primary" onclick="editStudent('<?php echo sanitize($p['user_id'] ?? ''); ?>', <?php echo htmlspecialchars(json_encode($p['name'] ?? ''), ENT_QUOTES); ?>, <?php echo htmlspecialchars(json_encode($p['father_name'] ?? ''), ENT_QUOTES); ?>, <?php echo htmlspecialchars(json_encode($p['registration_number'] ?? ''), ENT_QUOTES); ?>)" title="Edit">
                <i class="fas fa-edit"></i>
              </button>
              <?php if (isset($latestCertByUser[$p['user_id'] ?? ''])): ?>
              <a href="/id-card?cert_id=<?php echo sanitize($latestCertByUser[$p['user_id']]['id']); ?>" target="_blank" class="btn btn-sm btn-outline-info" title="Print ID Card">
                <i class="fas fa-id-card"></i>
              </a>
              <?php endif; ?>
              <button class="btn btn-sm btn-info" onclick="loginAs('<?php echo sanitize($p['user_id'] ?? ''); ?>', '<?php echo sanitize($p['name'] ?? ''); ?>')" title="Login As This Student">
                <i class="fas fa-sign-in-alt"></i>
              </button>
              <button class="btn btn-sm btn-warning" onclick="blockStudent('<?php echo sanitize($p['user_id'] ?? ''); ?>')" title="Block">
                <i class="fas fa-ban"></i>
              </button>
              <button class="btn btn-sm btn-danger" onclick="deleteStudent('<?php echo sanitize($p['user_id'] ?? ''); ?>')" title="Delete">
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

<div class="modal fade" id="bulkEnrollModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-book me-2"></i>Bulk Enroll in Course</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted mb-3"><span id="enrollSelectedCount">0</span> student(s) selected</p>
        <div class="mb-3">
          <label class="form-label">Select Course</label>
          <select class="form-select" id="bulkEnrollCourse" required>
            <option value="">-- Select Course --</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?php echo sanitize($c['id']); ?>"><?php echo sanitize($c['title'] ?? ''); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" onclick="bulkEnroll()"><i class="fas fa-book me-1"></i>Enroll</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="bulkCertModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-certificate me-2"></i>Bulk Issue Certificates</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted mb-3"><span id="certSelectedCount">0</span> student(s) selected</p>
        <div class="mb-3">
          <label class="form-label">Select Course</label>
          <select class="form-select" id="bulkCertCourse" required>
            <option value="">-- Select Course --</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?php echo sanitize($c['id']); ?>"><?php echo sanitize($c['title'] ?? ''); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" onclick="bulkIssueCerts()"><i class="fas fa-certificate me-1"></i>Issue Certificates</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="editStudentModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Student</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="editStudentId">
        <p class="fw-semibold mb-3">Student: <span id="editStudentName"></span></p>
        <div class="mb-3">
          <label class="form-label">Father's / Guardian's Name</label>
          <input type="text" class="form-control" id="editFatherName" placeholder="Father's / Guardian's Name">
        </div>
        <div class="mb-3">
          <label class="form-label">Registration Number</label>
          <input type="text" class="form-control" id="editRegNo" placeholder="e.g. D0001">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" onclick="saveStudentEdit()"><i class="fas fa-save me-1"></i>Save</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  $('.datatable').DataTable({
    responsive: true,
    dom: 'Bfrtip',
    buttons: ['csv','excel','print'],
    columnDefs: [{ orderable: false, targets: 0 }]
  });
});

const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function getSelectedIds() {
  return Array.from(document.querySelectorAll('.student-checkbox:checked')).map(cb => cb.value);
}

function updateBulkBar() {
  const ids = getSelectedIds();
  const bar = document.getElementById('bulkActionsBar');
  document.getElementById('selectedCount').textContent = ids.length;
  bar.style.display = ids.length > 0 ? 'block' : 'none';
  const selectAll = document.getElementById('selectAll');
  const total = document.querySelectorAll('.student-checkbox').length;
  selectAll.checked = ids.length === total && total > 0;
  selectAll.indeterminate = ids.length > 0 && ids.length < total;
}

function toggleSelectAll(el) {
  document.querySelectorAll('.student-checkbox').forEach(cb => { cb.checked = el.checked; });
  updateBulkBar();
}

function clearSelection() {
  document.querySelectorAll('.student-checkbox').forEach(cb => { cb.checked = false; });
  document.getElementById('selectAll').checked = false;
  updateBulkBar();
}

function bulkAction(action) {
  const ids = getSelectedIds();
  if (ids.length === 0) { toastr.warning('No students selected'); return; }

  const labels = {
    'bulk_approve_students': 'approve',
    'bulk_block_students': 'block',
    'bulk_delete_students': 'delete'
  };

  Swal.fire({
    title: 'Are you sure?',
    text: 'This will ' + labels[action] + ' ' + ids.length + ' student(s).',
    icon: action === 'bulk_delete_students' ? 'warning' : 'question',
    showCancelButton: true,
    confirmButtonColor: action === 'bulk_delete_students' ? '#dc3545' : '#0d6efd',
    confirmButtonText: 'Yes, ' + labels[action] + ' them'
  }).then(r => {
    if (r.isConfirmed) {
      fetch('/api/auth', {
        method: 'POST',
        headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrfToken},
        body: JSON.stringify({action: action, user_ids: ids, csrf_token: csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) { toastr.success(d.message); setTimeout(()=>location.reload(), 1000); }
        else toastr.error(d.message||d.error||'Error');
      });
    }
  });
}

function bulkEnroll() {
  const ids = getSelectedIds();
  const courseId = document.getElementById('bulkEnrollCourse').value;
  if (ids.length === 0) { toastr.warning('No students selected'); return; }
  if (!courseId) { toastr.warning('Please select a course'); return; }

  fetch('/api/auth', {
    method: 'POST',
    headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action: 'bulk_enroll', user_ids: ids, course_id: courseId, csrf_token: csrfToken})
  }).then(r=>r.json()).then(d=>{
    if(d.success) {
      toastr.success(d.message);
      bootstrap.Modal.getInstance(document.getElementById('bulkEnrollModal')).hide();
      setTimeout(()=>location.reload(), 1000);
    } else toastr.error(d.message||d.error||'Error');
  });
}

function bulkIssueCerts() {
  const ids = getSelectedIds();
  const courseId = document.getElementById('bulkCertCourse').value;
  if (ids.length === 0) { toastr.warning('No students selected'); return; }
  if (!courseId) { toastr.warning('Please select a course'); return; }

  fetch('/api/certificates', {
    method: 'POST',
    headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action: 'bulk_issue', user_ids: ids, course_id: courseId, csrf_token: csrfToken})
  }).then(r=>r.json()).then(d=>{
    if(d.success) {
      toastr.success(d.message);
      bootstrap.Modal.getInstance(document.getElementById('bulkCertModal')).hide();
      setTimeout(()=>location.reload(), 1000);
    } else toastr.error(d.message||d.error||'Error');
  });
}

document.getElementById('bulkEnrollModal').addEventListener('show.bs.modal', function() {
  document.getElementById('enrollSelectedCount').textContent = getSelectedIds().length;
});
document.getElementById('bulkCertModal').addEventListener('show.bs.modal', function() {
  document.getElementById('certSelectedCount').textContent = getSelectedIds().length;
});

function approveStudent(userId) {
  fetch('/api/auth', {
    method: 'POST',
    headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action:'approve_student', user_id: userId, csrf_token: csrfToken})
  }).then(r=>r.json()).then(d=>{
    if(d.success) { toastr.success(d.message||'Approved'); location.reload(); }
    else toastr.error(d.message||d.error||'Error');
  });
}

function blockStudent(userId) {
  Swal.fire({title:'<?php echo sanitize($lang->get('common.are_you_sure')); ?>',icon:'warning',showCancelButton:true,confirmButtonText:'<?php echo sanitize($lang->get('admin.block')); ?>'}).then(r=>{
    if(r.isConfirmed){
      fetch('/api/auth', {
        method: 'POST',
        headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrfToken},
        body: JSON.stringify({action:'block_student', user_id: userId, csrf_token: csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) { toastr.success(d.message||'Blocked'); location.reload(); }
        else toastr.error(d.message||d.error||'Error');
      });
    }
  });
}

function deleteStudent(userId) {
  Swal.fire({title:'<?php echo sanitize($lang->get('common.confirm_delete')); ?>',icon:'warning',showCancelButton:true,confirmButtonColor:'#dc3545',confirmButtonText:'<?php echo sanitize($lang->get('common.delete')); ?>'}).then(r=>{
    if(r.isConfirmed){
      fetch('/api/auth', {
        method: 'POST',
        headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrfToken},
        body: JSON.stringify({action:'delete_student', user_id: userId, csrf_token: csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) { toastr.success(d.message||'Deleted'); location.reload(); }
        else toastr.error(d.message||d.error||'Error');
      });
    }
  });
}

function loginAs(userId, name) {
  Swal.fire({
    title: 'Login as ' + name + '?',
    text: 'You will be switched to this student\'s account. You can return to admin anytime.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: '<i class="fas fa-sign-in-alt me-1"></i>Login As',
    confirmButtonColor: '#17a2b8'
  }).then(r => {
    if (r.isConfirmed) {
      var form = document.createElement('form');
      form.method = 'POST';
      var actionUrl = '/admin/impersonate';
      var sid = (new URLSearchParams(window.location.search)).get('PHPSESSID');
      if (sid) actionUrl += '?PHPSESSID=' + encodeURIComponent(sid);
      form.action = actionUrl;
      form.innerHTML = '<input type="hidden" name="user_id" value="'+userId+'">' +
                        '<input type="hidden" name="csrf_token" value="'+csrfToken+'">';
      document.body.appendChild(form);
      form.submit();
    }
  });
}

function editStudent(userId, name, fatherName, regNo) {
  document.getElementById('editStudentId').value = userId;
  document.getElementById('editStudentName').textContent = name;
  document.getElementById('editFatherName').value = fatherName || '';
  document.getElementById('editRegNo').value = regNo || '';
  new bootstrap.Modal(document.getElementById('editStudentModal')).show();
}

function saveStudentEdit() {
  var userId = document.getElementById('editStudentId').value;
  var fatherName = document.getElementById('editFatherName').value;
  var regNo = document.getElementById('editRegNo').value;
  fetch('/api/auth', {
    method: 'POST',
    headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action:'admin_update_student', user_id: userId, father_name: fatherName, registration_number: regNo, csrf_token: csrfToken})
  }).then(r=>r.json()).then(d=>{
    if(d.success) { toastr.success(d.message||'Updated'); location.reload(); }
    else toastr.error(d.message||d.error||'Error');
  });
}

function exportStudents() {
  window.location.href = '/api/auth?action=export_students&csrf_token=' + document.querySelector('meta[name="csrf-token"]').content;
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
