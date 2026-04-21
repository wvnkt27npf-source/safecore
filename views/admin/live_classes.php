<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('live_classes.upcoming');

$classes = $db->getAll('live_classes');
$classes = $db->orderBy($classes, 'scheduled_at', 'desc');
$courses = $db->getAll('courses');
$profiles = $db->getAll('profiles');

$courseMap = [];
foreach ($courses as $c) $courseMap[$c['id']] = $c['title'] ?? '';
$userMap = [];
foreach ($profiles as $p) $userMap[$p['user_id'] ?? ''] = $p['name'] ?? '';

$instructors = $db->where('user_roles', 'role', 'instructor');

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-video me-2"></i><?php echo sanitize($lang->get('live_classes.upcoming')); ?></h4>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#classModal" onclick="resetClassForm()">
    <i class="fas fa-plus me-1"></i><?php echo sanitize($lang->get('live_classes.schedule_class')); ?>
  </button>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
    <table class="table table-hover datatable w-100">
      <thead>
        <tr>
          <th>#</th>
          <th><?php echo sanitize($lang->get('live_classes.class_title')); ?></th>
          <th><?php echo sanitize($lang->get('courses.course_detail')); ?></th>
          <th><?php echo sanitize($lang->get('courses.instructor')); ?></th>
          <th><?php echo sanitize($lang->get('live_classes.scheduled_at')); ?></th>
          <th><?php echo sanitize($lang->get('live_classes.duration')); ?></th>
          <th><?php echo sanitize($lang->get('common.status')); ?></th>
          <th><?php echo sanitize($lang->get('common.actions')); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php $idx = 1; foreach ($classes as $cl): ?>
          <tr>
            <td><?php echo $idx++; ?></td>
            <td><?php echo sanitize($cl['title'] ?? ''); ?></td>
            <td><?php echo sanitize($courseMap[$cl['course_id'] ?? ''] ?? '-'); ?></td>
            <td><?php echo sanitize($userMap[$cl['instructor_id'] ?? ''] ?? '-'); ?></td>
            <td><?php echo formatDate($cl['scheduled_at'] ?? ''); ?></td>
            <td><?php echo sanitize($cl['duration_minutes'] ?? ''); ?> min</td>
            <td>
              <?php
                $st = $cl['status'] ?? 'scheduled';
                $stClass = $st === 'live' ? 'bg-danger' : ($st === 'completed' ? 'bg-success' : 'bg-warning');
              ?>
              <span class="badge <?php echo $stClass; ?>"><?php echo sanitize(ucfirst($st)); ?></span>
            </td>
            <td>
              <div class="btn-group btn-group-sm">
                <button class="btn btn-outline-success" onclick="changeClassStatus('<?php echo sanitize($cl['id']); ?>','live')" title="Set Live"><i class="fas fa-broadcast-tower"></i></button>
                <button class="btn btn-outline-secondary" onclick="changeClassStatus('<?php echo sanitize($cl['id']); ?>','completed')" title="Complete"><i class="fas fa-check"></i></button>
                <button class="btn btn-outline-primary" onclick="editClass('<?php echo sanitize($cl['id']); ?>')" title="Edit"><i class="fas fa-edit"></i></button>
                <button class="btn btn-outline-danger" onclick="deleteClass('<?php echo sanitize($cl['id']); ?>')" title="Delete"><i class="fas fa-trash"></i></button>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div class="modal fade" id="classModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="classModalTitle"><?php echo sanitize($lang->get('live_classes.schedule_class')); ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="classForm">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="create" id="classAction">
        <input type="hidden" name="id" id="classId">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label"><?php echo sanitize($lang->get('live_classes.class_title')); ?> (EN)</label>
              <input type="text" class="form-control" name="title" id="classTitle" required>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?php echo sanitize($lang->get('live_classes.select_course')); ?></label>
              <select class="form-select" name="course_id" id="classCourseId" required>
                <option value=""><?php echo sanitize($lang->get('common.select')); ?></option>
                <?php foreach ($courses as $c): ?>
                  <option value="<?php echo sanitize($c['id']); ?>"><?php echo sanitize($c['title'] ?? ''); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?php echo sanitize($lang->get('courses.instructor')); ?></label>
              <select class="form-select" name="instructor_id" id="classInstructorId" required>
                <option value=""><?php echo sanitize($lang->get('common.select')); ?></option>
                <?php foreach ($instructors as $inst):
                  $instName = $userMap[$inst['user_id'] ?? ''] ?? $inst['user_id'];
                ?>
                  <option value="<?php echo sanitize($inst['user_id']); ?>"><?php echo sanitize($instName); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?php echo sanitize($lang->get('live_classes.scheduled_at')); ?></label>
              <input type="datetime-local" class="form-control" name="scheduled_at" id="classScheduledAt" required>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?php echo sanitize($lang->get('live_classes.duration')); ?></label>
              <input type="number" class="form-control" name="duration_minutes" id="classDuration" required>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?php echo sanitize($lang->get('common.status')); ?></label>
              <select class="form-select" name="status" id="classStatus">
                <option value="scheduled"><?php echo sanitize($lang->get('live_classes.scheduled')); ?></option>
                <option value="live"><?php echo sanitize($lang->get('live_classes.live')); ?></option>
                <option value="completed"><?php echo sanitize($lang->get('live_classes.completed')); ?></option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?php echo sanitize($lang->get('live_classes.zoom_link')); ?></label>
              <input type="url" class="form-control" name="zoom_link" id="classZoomLink">
            </div>
            <div class="col-md-6">
              <label class="form-label"><?php echo sanitize($lang->get('live_classes.recording_url')); ?></label>
              <input type="url" class="form-control" name="recording_url" id="classRecordingUrl">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo sanitize($lang->get('common.cancel')); ?></button>
          <button type="submit" class="btn btn-primary"><?php echo sanitize($lang->get('common.save')); ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  $('.datatable').DataTable({responsive:true, dom:'Bfrtip', buttons:['csv','excel','print']});
});
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function resetClassForm() {
  document.getElementById('classForm').reset();
  document.getElementById('classAction').value = 'create';
  document.getElementById('classId').value = '';
  document.getElementById('classModalTitle').textContent = '<?php echo sanitize($lang->get('live_classes.schedule_class')); ?>';
}

function editClass(id) {
  fetch('/api/live_classes?action=get&id=' + id, {headers:{'X-CSRF-TOKEN':csrfToken}})
    .then(r=>r.json()).then(d=>{
      if(d.success && d.data) {
        const c = d.data;
        document.getElementById('classAction').value = 'update';
        document.getElementById('classId').value = c.id;
        document.getElementById('classTitle').value = c.title||'';
        document.getElementById('classCourseId').value = c.course_id||'';
        document.getElementById('classInstructorId').value = c.instructor_id||'';
        document.getElementById('classScheduledAt').value = (c.scheduled_at||'').replace(' ','T').substring(0,16);
        document.getElementById('classDuration').value = c.duration_minutes||'';
        document.getElementById('classStatus').value = c.status||'scheduled';
        document.getElementById('classZoomLink').value = c.zoom_link||'';
        document.getElementById('classRecordingUrl').value = c.recording_url||'';
        document.getElementById('classModalTitle').textContent = 'Edit Class';
        new bootstrap.Modal(document.getElementById('classModal')).show();
      }
    });
}

document.getElementById('classForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(this));
  data.csrf_token = csrfToken;
  fetch('/api/live_classes', {
    method:'POST',
    headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
    body:JSON.stringify(data)
  }).then(r=>r.json()).then(d=>{
    if(d.success) { toastr.success(d.message||'Saved'); location.reload(); }
    else toastr.error(d.error||'Error');
  });
});

function deleteClass(id) {
  Swal.fire({title:'<?php echo sanitize($lang->get('common.confirm_delete')); ?>',icon:'warning',showCancelButton:true,confirmButtonColor:'#dc3545'}).then(r=>{
    if(r.isConfirmed){
      fetch('/api/live_classes', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
        body:JSON.stringify({action:'delete',id:id,csrf_token:csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) { toastr.success('Deleted'); location.reload(); }
        else toastr.error(d.error||'Error');
      });
    }
  });
}

function changeClassStatus(id, status) {
  fetch('/api/live_classes', {
    method:'POST',
    headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
    body:JSON.stringify({action:'update-status',id:id,status:status,csrf_token:csrfToken})
  }).then(r=>r.json()).then(d=>{
    if(d.success) { toastr.success('Status updated'); location.reload(); }
    else toastr.error(d.error||'Error');
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
