<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('admin.admissions');

$applications = $db->getAll('admission_applications');
$applications = $db->orderBy($applications, 'created_at', 'desc');
$courses = $db->getAll('courses');
$courseMap = [];
foreach ($courses as $c) $courseMap[$c['id']] = $c['title'] ?? '';

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-user-plus me-2"></i><?php echo sanitize($lang->get('admin.admissions')); ?></h4>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
    <table class="table table-hover datatable w-100">
      <thead>
        <tr>
          <th>#</th>
          <th><?php echo sanitize($lang->get('auth.name')); ?></th>
          <th><?php echo sanitize($lang->get('auth.email')); ?></th>
          <th><?php echo sanitize($lang->get('courses.course_detail')); ?></th>
          <th>Qualification</th>
          <th><?php echo sanitize($lang->get('common.status')); ?></th>
          <th>Date</th>
          <th><?php echo sanitize($lang->get('common.actions')); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php $idx = 1; foreach ($applications as $app): ?>
          <tr>
            <td><?php echo $idx++; ?></td>
            <td><?php echo sanitize($app['name'] ?? ''); ?></td>
            <td><?php echo sanitize($app['email'] ?? ''); ?></td>
            <td><?php echo sanitize($courseMap[$app['course_id'] ?? ''] ?? '-'); ?></td>
            <td><?php echo sanitize($app['qualification'] ?? ''); ?></td>
            <td>
              <?php
                $as = $app['status'] ?? 'pending';
                $asBg = $as === 'approved' ? 'bg-success' : ($as === 'rejected' ? 'bg-danger' : 'bg-warning');
              ?>
              <span class="badge <?php echo $asBg; ?>"><?php echo sanitize(ucfirst($as)); ?></span>
            </td>
            <td><?php echo formatDate($app['created_at'] ?? ''); ?></td>
            <td>
              <button class="btn btn-sm btn-outline-info" onclick="reviewApplication('<?php echo sanitize($app['id']); ?>')"><i class="fas fa-eye"></i></button>
              <?php if ($as === 'pending'): ?>
                <button class="btn btn-sm btn-outline-success" onclick="updateApplicationStatus('<?php echo sanitize($app['id']); ?>','approved')"><i class="fas fa-check"></i></button>
                <button class="btn btn-sm btn-outline-danger" onclick="updateApplicationStatus('<?php echo sanitize($app['id']); ?>','rejected')"><i class="fas fa-times"></i></button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div class="modal fade" id="reviewModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Application Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="reviewBody"></div>
      <div class="modal-footer" id="reviewFooter"></div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  $('.datatable').DataTable({responsive:true, dom:'Bfrtip', buttons:['csv','excel','print']});
});

const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
const applications = <?php echo json_encode($applications); ?>;
const courseMap = <?php echo json_encode($courseMap); ?>;

function reviewApplication(id) {
  const app = applications.find(x => x.id === id);
  if (!app) return;
  let docs = '';
  try {
    const docList = JSON.parse(app.documents || '[]');
    if (Array.isArray(docList) && docList.length) {
      docs = docList.map(d => `<a href="${d}" class="btn btn-sm btn-outline-primary me-1" target="_blank"><i class="fas fa-download"></i> Document</a>`).join('');
    }
  } catch(e) {
    if (app.documents && app.documents !== '[]') docs = `<a href="${app.documents}" class="btn btn-sm btn-outline-primary" target="_blank"><i class="fas fa-download"></i> Document</a>`;
  }

  document.getElementById('reviewBody').innerHTML = `
    <table class="table table-borderless">
      <tr><th width="30%"><?php echo sanitize($lang->get('auth.name')); ?></th><td>${app.name||''}</td></tr>
      <tr><th><?php echo sanitize($lang->get('auth.email')); ?></th><td>${app.email||''}</td></tr>
      <tr><th><?php echo sanitize($lang->get('auth.mobile')); ?></th><td>${app.mobile||''}</td></tr>
      <tr><th><?php echo sanitize($lang->get('courses.course_detail')); ?></th><td>${courseMap[app.course_id]||'-'}</td></tr>
      <tr><th>Qualification</th><td>${app.qualification||''}</td></tr>
      <tr><th>Aadhar</th><td>${app.aadhar_number||''}</td></tr>
      <tr><th>Status</th><td>${app.status||'pending'}</td></tr>
      <tr><th>Remarks</th><td>${app.remarks||'-'}</td></tr>
      <tr><th>Documents</th><td>${docs||'None'}</td></tr>
      <tr><th>Date</th><td>${app.created_at||''}</td></tr>
    </table>`;

  let footer = '';
  if (app.status === 'pending') {
    footer = `
      <div class="w-100 mb-2"><textarea id="reviewRemarks" class="form-control" placeholder="Remarks (optional)"></textarea></div>
      <button class="btn btn-success" onclick="updateApplicationStatus('${id}','approved')"><i class="fas fa-check me-1"></i><?php echo sanitize($lang->get('admin.approve')); ?></button>
      <button class="btn btn-danger" onclick="updateApplicationStatus('${id}','rejected')"><i class="fas fa-times me-1"></i>Reject</button>`;
  }
  document.getElementById('reviewFooter').innerHTML = footer;
  new bootstrap.Modal(document.getElementById('reviewModal')).show();
}

function updateApplicationStatus(id, status) {
  const remarks = document.getElementById('reviewRemarks')?.value || '';
  Swal.fire({title:'<?php echo sanitize($lang->get('common.are_you_sure')); ?>',icon:'question',showCancelButton:true,confirmButtonText:status === 'approved' ? '<?php echo sanitize($lang->get('admin.approve')); ?>' : 'Reject'}).then(r=>{
    if(r.isConfirmed){
      fetch('/api/auth', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
        body:JSON.stringify({action:'update_admission',id:id,status:status,remarks:remarks,csrf_token:csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) { toastr.success(d.message||'Updated'); location.reload(); }
        else toastr.error(d.error||'Error');
      });
    }
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
