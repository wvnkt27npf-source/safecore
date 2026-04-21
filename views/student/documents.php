<?php
global $db, $auth, $lang;
$auth->requireAuth('student');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = 'My Documents';

$documentTypes = $db->getAll('document_types');
$activeTypes = array_filter($documentTypes, function($dt) {
    return ($dt['status'] ?? 'active') === 'active';
});

$enrollments = $db->where('enrollments', 'user_id', $userId);
$paidEnrollments = array_filter($enrollments, function($e) {
    return ($e['payment_status'] ?? '') === 'paid';
});
$enrolledCourseIds = array_map(function($e) { return $e['course_id'] ?? ''; }, $paidEnrollments);

$relevantTypes = [];
foreach ($activeTypes as $dt) {
    $linkedCourses = json_decode($dt['course_ids'] ?? '[]', true) ?: [];
    if (empty($linkedCourses)) {
        continue;
    }
    foreach ($linkedCourses as $cid) {
        if (in_array($cid, $enrolledCourseIds)) {
            $relevantTypes[] = $dt;
            break;
        }
    }
}

$myDocs = $db->where('student_documents', 'student_id', $userId);
$myDocsMap = [];
foreach ($myDocs as $doc) {
    $myDocsMap[$doc['document_type_id'] ?? ''][] = $doc;
}

$courses = $db->getAll('courses');
$courseMap = [];
foreach ($courses as $c) {
    $courseMap[$c['id']] = $c['title'] ?? 'Untitled';
}

$pendingCount = 0;
$verifiedCount = 0;
$rejectedCount = 0;
foreach ($myDocs as $d) {
    $s = $d['status'] ?? 'pending';
    if ($s === 'pending') $pendingCount++;
    elseif ($s === 'verified') $verifiedCount++;
    elseif ($s === 'rejected') $rejectedCount++;
}

ob_start();
?>

<div class="container-fluid">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0"><i class="fas fa-folder-open me-2"></i>My Documents</h3>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-3">
          <h4 class="fw-bold text-primary mb-0"><?php echo count($myDocs); ?></h4>
          <small class="text-muted">Total Uploaded</small>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-3">
          <h4 class="fw-bold text-warning mb-0"><?php echo $pendingCount; ?></h4>
          <small class="text-muted">Pending</small>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-3">
          <h4 class="fw-bold text-success mb-0"><?php echo $verifiedCount; ?></h4>
          <small class="text-muted">Verified</small>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-3">
          <h4 class="fw-bold text-danger mb-0"><?php echo $rejectedCount; ?></h4>
          <small class="text-muted">Rejected</small>
        </div>
      </div>
    </div>
  </div>

  <?php if (!empty($relevantTypes)): ?>
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white">
      <h5 class="mb-0 fw-semibold"><i class="fas fa-upload me-2"></i>Upload Document</h5>
    </div>
    <div class="card-body">
      <form id="uploadForm" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="upload">
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label">Document Type <span class="text-danger">*</span></label>
            <select class="form-select" name="document_type_id" required>
              <option value="">Select document type...</option>
              <?php foreach ($relevantTypes as $dt): ?>
                <option value="<?php echo $dt['id']; ?>">
                  <?php echo sanitize($dt['name'] ?? ''); ?>
                  <?php if (($dt['is_required'] ?? 'false') === 'true'): ?> (Required)<?php endif; ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-5">
            <label class="form-label">File <span class="text-danger">*</span></label>
            <input type="file" class="form-control" name="document" accept="image/jpeg,image/png,application/pdf" required>
            <div class="form-text">JPEG, PNG or PDF. Max 10MB.</div>
          </div>
          <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100" id="uploadBtn">
              <i class="fas fa-cloud-upload-alt me-1"></i>Upload
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <?php foreach ($relevantTypes as $dt):
    $docs = $myDocsMap[$dt['id']] ?? [];
    $linkedCourses = json_decode($dt['course_ids'] ?? '[]', true) ?: [];
    $courseNames = [];
    foreach ($linkedCourses as $cid) {
        if (isset($courseMap[$cid])) $courseNames[] = $courseMap[$cid];
    }
    $isRequired = ($dt['is_required'] ?? 'false') === 'true';
    $hasVerified = false;
    foreach ($docs as $d) { if (($d['status'] ?? '') === 'verified') { $hasVerified = true; break; } }
  ?>
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
      <div>
        <h6 class="mb-0 fw-semibold">
          <?php echo sanitize($dt['name'] ?? ''); ?>
          <?php if ($isRequired): ?>
            <span class="badge bg-danger ms-1">Required</span>
          <?php endif; ?>
          <?php if ($hasVerified): ?>
            <span class="badge bg-success ms-1"><i class="fas fa-check me-1"></i>Verified</span>
          <?php endif; ?>
        </h6>
        <?php if (!empty($dt['description'])): ?>
          <small class="text-muted"><?php echo sanitize($dt['description']); ?></small>
        <?php endif; ?>
      </div>
      <?php if (!empty($courseNames)): ?>
        <div>
          <?php foreach ($courseNames as $cn): ?>
            <span class="badge bg-info bg-opacity-10 text-info"><?php echo sanitize($cn); ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <?php if (!empty($docs)): ?>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead class="table-light">
            <tr>
              <th>File</th>
              <th>Uploaded</th>
              <th>Status</th>
              <th>Remarks</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($docs as $d): ?>
            <tr>
              <td>
                <a href="<?php echo sanitize($d['file_path'] ?? '#'); ?>" target="_blank" class="text-decoration-none">
                  <i class="fas fa-file me-1"></i><?php echo sanitize(mb_strimwidth($d['file_name'] ?? 'Document', 0, 30, '...')); ?>
                </a>
              </td>
              <td><small><?php echo date('d M Y', strtotime($d['uploaded_at'] ?? $d['created_at'] ?? 'now')); ?></small></td>
              <td>
                <?php
                  $status = $d['status'] ?? 'pending';
                  if ($status === 'pending') echo '<span class="badge bg-warning text-dark">Pending</span>';
                  elseif ($status === 'verified') echo '<span class="badge bg-success">Verified</span>';
                  else echo '<span class="badge bg-danger">Rejected</span>';
                ?>
              </td>
              <td>
                <?php if (!empty($d['admin_remarks'])): ?>
                  <small class="text-muted"><?php echo sanitize($d['admin_remarks']); ?></small>
                <?php else: ?>
                  <small class="text-muted">-</small>
                <?php endif; ?>
              </td>
              <td>
                <a href="<?php echo sanitize($d['file_path'] ?? '#'); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                  <i class="fas fa-eye"></i>
                </a>
                <?php if ($status !== 'verified'): ?>
                <button class="btn btn-sm btn-outline-danger ms-1" onclick="deleteDoc('<?php echo $d['id']; ?>')">
                  <i class="fas fa-trash"></i>
                </button>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php else: ?>
    <div class="card-body text-center text-muted py-3">
      <i class="fas fa-cloud-upload-alt fa-2x mb-2 opacity-25"></i>
      <p class="mb-0">No document uploaded yet</p>
    </div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>

  <?php if (empty($relevantTypes)): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-body text-center text-muted py-5">
      <i class="fas fa-folder-open fa-3x mb-3 opacity-25"></i>
      <h5>No Documents Required</h5>
      <p class="mb-0">There are no document requirements for your courses at this time.</p>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
document.getElementById('uploadForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  const btn = document.getElementById('uploadBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Uploading...';

  const formData = new FormData(this);
  fetch('/api/documents', {
    method: 'POST',
    headers: {
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
    },
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      toastr.success(data.message || 'Document uploaded');
      setTimeout(() => location.reload(), 800);
    } else {
      toastr.error(data.message || 'Upload failed');
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-cloud-upload-alt me-1"></i>Upload';
    }
  })
  .catch(() => {
    toastr.error('Upload failed');
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-cloud-upload-alt me-1"></i>Upload';
  });
});

function deleteDoc(id) {
  Swal.fire({
    title: 'Delete Document?',
    text: 'This will permanently delete this document.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    confirmButtonText: 'Delete'
  }).then(result => {
    if (result.isConfirmed) {
      SafeCore.ajaxRequest('/api/documents', {
        method: 'POST',
        body: JSON.stringify({
          action: 'delete-upload',
          id: id,
          csrf_token: document.querySelector('meta[name="csrf-token"]')?.content || ''
        })
      }).then(r => {
        if (r.success) {
          toastr.success(r.message);
          setTimeout(() => location.reload(), 500);
        } else {
          toastr.error(r.message);
        }
      });
    }
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
?>
