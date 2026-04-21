<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = 'Manage Instructors';

$profiles = $db->getAll('profiles');
$userRoles = $db->getAll('user_roles');
$rolesMap = [];
foreach ($userRoles as $ur) {
    $rolesMap[$ur['user_id']] = $ur['role'];
}

$instructors = [];
foreach ($profiles as $p) {
    $role = $rolesMap[$p['user_id'] ?? ''] ?? 'student';
    if ($role === 'instructor') {
        $p['role'] = $role;
        $courses = $db->where('courses', 'instructor_id', $p['user_id'] ?? '');
        $p['course_count'] = count($courses);
        $classes = $db->where('live_classes', 'instructor_id', $p['user_id'] ?? '');
        $p['class_count'] = count($classes);
        $instructors[] = $p;
    }
}

$allCourses = $db->getAll('courses');

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-chalkboard-teacher me-2"></i>Manage Instructors</h4>
  <div class="d-flex gap-2">
    <span class="badge bg-info fs-6 d-flex align-items-center"><?php echo count($instructors); ?> Instructors</span>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addInstructorModal">
      <i class="fas fa-plus me-1"></i>Add Instructor
    </button>
  </div>
</div>

<div class="row g-4 mb-4">
  <?php foreach ($instructors as $inst): ?>
    <div class="col-md-6 col-xl-4">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-3 mb-3">
            <?php if (!empty($inst['avatar_url'])): ?>
              <img src="<?php echo sanitize($inst['avatar_url']); ?>" alt="" class="rounded-circle" style="width:56px;height:56px;object-fit:cover;">
            <?php else: ?>
              <div class="rounded-circle bg-info bg-opacity-10 d-flex align-items-center justify-content-center" style="width:56px;height:56px;">
                <span class="fs-4 fw-bold text-info"><?php echo mb_strtoupper(mb_substr($inst['name'] ?? '', 0, 1)); ?></span>
              </div>
            <?php endif; ?>
            <div>
              <h5 class="mb-0 fw-semibold"><?php echo sanitize($inst['name'] ?? ''); ?></h5>
              <small class="text-muted"><?php echo sanitize($inst['email'] ?? ''); ?></small>
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <div class="bg-light rounded p-2 text-center">
                <div class="fw-bold text-primary"><?php echo $inst['course_count']; ?></div>
                <small class="text-muted">Courses</small>
              </div>
            </div>
            <div class="col-6">
              <div class="bg-light rounded p-2 text-center">
                <div class="fw-bold text-success"><?php echo $inst['class_count']; ?></div>
                <small class="text-muted">Classes</small>
              </div>
            </div>
          </div>

          <div class="mb-3">
            <?php if (!empty($inst['mobile'])): ?>
              <div class="d-flex align-items-center gap-2 mb-1">
                <i class="fas fa-phone text-muted small"></i>
                <span class="small"><?php echo sanitize($inst['mobile']); ?></span>
              </div>
            <?php endif; ?>
            <div class="d-flex align-items-center gap-2">
              <i class="fas fa-circle text-muted small" style="font-size:0.5rem;"></i>
              <?php if (($inst['is_approved'] ?? 'true') === 'true'): ?>
                <span class="badge bg-success">Active</span>
              <?php else: ?>
                <span class="badge bg-warning">Pending</span>
              <?php endif; ?>
            </div>
          </div>

          <div class="d-flex gap-2">
            <button class="btn btn-sm btn-info flex-fill" onclick="loginAs('<?php echo sanitize($inst['user_id'] ?? ''); ?>', '<?php echo sanitize($inst['name'] ?? ''); ?>')">
              <i class="fas fa-sign-in-alt me-1"></i>Login As
            </button>
            <?php if (($inst['is_approved'] ?? 'true') !== 'true'): ?>
              <button class="btn btn-sm btn-success flex-fill" onclick="approveInstructor('<?php echo sanitize($inst['user_id'] ?? ''); ?>')">
                <i class="fas fa-check me-1"></i>Approve
              </button>
            <?php endif; ?>
            <button class="btn btn-sm btn-outline-warning flex-fill" onclick="blockInstructor('<?php echo sanitize($inst['user_id'] ?? ''); ?>')">
              <i class="fas fa-ban me-1"></i>Block
            </button>
            <button class="btn btn-sm btn-outline-danger" onclick="deleteInstructor('<?php echo sanitize($inst['user_id'] ?? ''); ?>')">
              <i class="fas fa-trash"></i>
            </button>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if (empty($instructors)): ?>
    <div class="col-12">
      <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
          <i class="fas fa-chalkboard-teacher fa-4x text-muted mb-3"></i>
          <h5 class="text-muted">No instructors found</h5>
          <p class="text-muted">Add your first instructor using the button above.</p>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<div class="modal fade" id="addInstructorModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New Instructor</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="addInstructorForm">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="register_instructor">
          <div class="mb-3">
            <label class="form-label"><?php echo sanitize($lang->get('auth.name')); ?> <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="name" required>
          </div>
          <div class="mb-3">
            <label class="form-label"><?php echo sanitize($lang->get('auth.email')); ?> <span class="text-danger">*</span></label>
            <input type="email" class="form-control" name="email" required>
          </div>
          <div class="mb-3">
            <label class="form-label"><?php echo sanitize($lang->get('auth.mobile')); ?></label>
            <input type="text" class="form-control" name="mobile" pattern="[0-9]{10}" title="10-digit mobile number">
          </div>
          <div class="mb-3">
            <label class="form-label"><?php echo sanitize($lang->get('auth.password')); ?> <span class="text-danger">*</span></label>
            <input type="password" class="form-control" name="password" required minlength="8">
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" onclick="addInstructor()">
          <i class="fas fa-plus me-1"></i>Add Instructor
        </button>
      </div>
    </div>
  </div>
</div>

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function addInstructor() {
  const form = document.getElementById('addInstructorForm');
  if (!form.checkValidity()) { form.classList.add('was-validated'); return; }
  const formData = new FormData(form);
  const data = {};
  formData.forEach((v, k) => data[k] = v);
  data.csrf_token = csrfToken;

  fetch('/api/auth', {
    method: 'POST',
    headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify(data)
  }).then(r=>r.json()).then(d=>{
    if(d.success) {
      toastr.success(d.message||'Instructor added successfully');
      setTimeout(() => location.reload(), 1000);
    } else toastr.error(d.message||d.error||'Error');
  });
}

function approveInstructor(userId) {
  fetch('/api/auth', {
    method: 'POST',
    headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action:'approve_student', user_id: userId, csrf_token: csrfToken})
  }).then(r=>r.json()).then(d=>{
    if(d.success) { toastr.success('Instructor approved'); location.reload(); }
    else toastr.error(d.message||d.error||'Error');
  });
}

function blockInstructor(userId) {
  Swal.fire({title:'Are you sure?',text:'This instructor will be blocked.',icon:'warning',showCancelButton:true,confirmButtonText:'Block'}).then(r=>{
    if(r.isConfirmed){
      fetch('/api/auth', {
        method: 'POST',
        headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrfToken},
        body: JSON.stringify({action:'block_student', user_id: userId, csrf_token: csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) { toastr.success('Instructor blocked'); location.reload(); }
        else toastr.error(d.message||d.error||'Error');
      });
    }
  });
}

function loginAs(userId, name) {
  Swal.fire({
    title: 'Login as ' + name + '?',
    text: 'You will be switched to this instructor\'s account. You can return to admin anytime.',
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

function deleteInstructor(userId) {
  Swal.fire({title:'Delete Instructor?',text:'This action cannot be undone.',icon:'warning',showCancelButton:true,confirmButtonColor:'#dc3545',confirmButtonText:'Delete'}).then(r=>{
    if(r.isConfirmed){
      fetch('/api/auth', {
        method: 'POST',
        headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrfToken},
        body: JSON.stringify({action:'delete_student', user_id: userId, csrf_token: csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) { toastr.success('Instructor deleted'); location.reload(); }
        else toastr.error(d.message||d.error||'Error');
      });
    }
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
