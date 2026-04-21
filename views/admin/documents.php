<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Document Management';

$courses = $db->getAll('courses');
$courseMap = [];
foreach ($courses as $c) {
    $courseMap[$c['id']] = $c;
}

$documentTypes = $db->getAll('document_types');
usort($documentTypes, function($a, $b) {
    return strtotime($b['created_at'] ?? '0') - strtotime($a['created_at'] ?? '0');
});

$studentDocs = $db->getAll('student_documents');
usort($studentDocs, function($a, $b) {
    return strtotime($b['uploaded_at'] ?? $b['created_at'] ?? '0') - strtotime($a['uploaded_at'] ?? $a['created_at'] ?? '0');
});

$profiles = $db->getAll('profiles');
$profileMap = [];
foreach ($profiles as $p) {
    $profileMap[$p['user_id'] ?? ''] = $p;
}

$typeMap = [];
foreach ($documentTypes as $dt) {
    $typeMap[$dt['id']] = $dt['name'] ?? '';
}

$pendingCount = 0;
$verifiedCount = 0;
$rejectedCount = 0;
foreach ($studentDocs as $sd) {
    $s = $sd['status'] ?? 'pending';
    if ($s === 'pending') $pendingCount++;
    elseif ($s === 'verified') $verifiedCount++;
    elseif ($s === 'rejected') $rejectedCount++;
}

$courseDocs = [];
foreach ($documentTypes as $dt) {
    $linked = json_decode($dt['course_ids'] ?? '[]', true) ?: [];
    foreach ($linked as $cid) {
        $courseDocs[$cid][] = $dt;
    }
}

ob_start();
?>

<div class="container-fluid">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0"><i class="fas fa-folder-open me-2"></i>Document Management</h3>
  </div>

  <ul class="nav nav-tabs mb-4" id="docTabs" role="tablist">
    <li class="nav-item" role="presentation">
      <button class="nav-link active" id="types-tab" data-bs-toggle="tab" data-bs-target="#typesPane" type="button">
        <i class="fas fa-list me-1"></i>Document List <span class="badge bg-primary ms-1"><?php echo count($documentTypes); ?></span>
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="courselink-tab" data-bs-toggle="tab" data-bs-target="#courselinkPane" type="button">
        <i class="fas fa-link me-1"></i>Course Documents
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="submissions-tab" data-bs-toggle="tab" data-bs-target="#submissionsPane" type="button">
        <i class="fas fa-file-upload me-1"></i>Student Submissions
        <?php if ($pendingCount > 0): ?>
          <span class="badge bg-warning text-dark ms-1"><?php echo $pendingCount; ?> Pending</span>
        <?php endif; ?>
      </button>
    </li>
  </ul>

  <div class="tab-content" id="docTabContent">

    <div class="tab-pane fade show active" id="typesPane" role="tabpanel">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
          <h5 class="mb-0 fw-semibold">Document List</h5>
          <button class="btn btn-primary btn-sm" onclick="openTypeModal()">
            <i class="fas fa-plus me-1"></i>Add Document
          </button>
        </div>
        <div class="card-body">
          <p class="text-muted small mb-3"><i class="fas fa-info-circle me-1"></i>Step 1: Create your document list here. Then go to "Course Documents" tab to link them to courses.</p>
          <div class="table-responsive">
            <table class="table table-hover align-middle" id="typesTable">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Document Name</th>
                  <th>Description</th>
                  <th>Required</th>
                  <th>Status</th>
                  <th>Linked Courses</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($documentTypes as $i => $dt):
                  $linkedCourses = json_decode($dt['course_ids'] ?? '[]', true) ?: [];
                  $courseCount = 0;
                  foreach ($linkedCourses as $cid) {
                      if (isset($courseMap[$cid])) $courseCount++;
                  }
                ?>
                <tr>
                  <td><?php echo $i + 1; ?></td>
                  <td><strong><?php echo sanitize($dt['name'] ?? ''); ?></strong></td>
                  <td class="text-muted small"><?php echo sanitize(mb_strimwidth($dt['description'] ?? '-', 0, 60, '...')); ?></td>
                  <td>
                    <?php if (($dt['is_required'] ?? 'false') === 'true'): ?>
                      <span class="badge bg-danger">Required</span>
                    <?php else: ?>
                      <span class="badge bg-secondary">Optional</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if (($dt['status'] ?? 'active') === 'active'): ?>
                      <span class="badge bg-success">Active</span>
                    <?php else: ?>
                      <span class="badge bg-secondary">Inactive</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($courseCount > 0): ?>
                      <span class="badge bg-info"><?php echo $courseCount; ?> Course<?php echo $courseCount > 1 ? 's' : ''; ?></span>
                    <?php elseif (empty($linkedCourses)): ?>
                      <span class="text-muted small">Not linked</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editType('<?php echo $dt['id']; ?>')" title="Edit">
                      <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteType('<?php echo $dt['id']; ?>', '<?php echo addslashes($dt['name'] ?? ''); ?>')" title="Delete">
                      <i class="fas fa-trash"></i>
                    </button>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($documentTypes)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No documents created yet. Click "Add Document" to get started.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="tab-pane fade" id="courselinkPane" role="tabpanel">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
          <h5 class="mb-0 fw-semibold">Link Documents to Courses</h5>
          <?php if (!empty($documentTypes)): ?>
          <button class="btn btn-primary btn-sm" onclick="openLinkModal()">
            <i class="fas fa-link me-1"></i>Link Document to Course
          </button>
          <?php endif; ?>
        </div>
        <div class="card-body">
          <p class="text-muted small mb-3"><i class="fas fa-info-circle me-1"></i>Step 2: Select a course and assign which documents are required for that course. Students enrolled in the course will see those documents.</p>

          <?php if (empty($documentTypes)): ?>
            <div class="text-center text-muted py-4">
              <i class="fas fa-exclamation-circle fa-2x mb-2 opacity-25"></i>
              <p class="mb-0">First create documents in the "Document List" tab, then come here to link them to courses.</p>
            </div>
          <?php else: ?>
            <?php
            $coursesWithDocs = [];
            $coursesWithoutDocs = [];
            foreach ($courses as $c) {
                $cid = $c['id'];
                if (!empty($courseDocs[$cid])) {
                    $coursesWithDocs[$cid] = $c;
                } else {
                    $coursesWithoutDocs[$cid] = $c;
                }
            }
            ?>

            <?php if (!empty($coursesWithDocs)): ?>
              <?php foreach ($coursesWithDocs as $cid => $course):
                $linked = $courseDocs[$cid] ?? [];
              ?>
              <div class="card border mb-3">
                <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                  <div>
                    <i class="fas fa-book-open text-primary me-2"></i>
                    <strong><?php echo sanitize($course['title'] ?? 'Untitled'); ?></strong>
                    <span class="badge bg-primary ms-2"><?php echo count($linked); ?> Document<?php echo count($linked) > 1 ? 's' : ''; ?></span>
                  </div>
                  <button class="btn btn-sm btn-outline-primary" onclick="editCourseLink('<?php echo $cid; ?>')">
                    <i class="fas fa-edit me-1"></i>Edit
                  </button>
                </div>
                <div class="card-body py-2">
                  <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($linked as $dt): ?>
                      <span class="badge bg-white border text-dark px-3 py-2">
                        <i class="fas fa-file-alt text-primary me-1"></i><?php echo sanitize($dt['name'] ?? ''); ?>
                        <?php if (($dt['is_required'] ?? 'false') === 'true'): ?>
                          <span class="text-danger ms-1">*</span>
                        <?php endif; ?>
                      </span>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
            <?php endif; ?>

            <?php if (!empty($coursesWithoutDocs)): ?>
              <div class="mt-3">
                <h6 class="text-muted fw-semibold mb-2"><i class="fas fa-unlink me-1"></i>Courses Without Documents</h6>
                <div class="d-flex flex-wrap gap-2">
                  <?php foreach ($coursesWithoutDocs as $cid => $course): ?>
                    <button class="btn btn-sm btn-outline-secondary" onclick="editCourseLink('<?php echo $cid; ?>')">
                      <i class="fas fa-plus me-1"></i><?php echo sanitize($course['title'] ?? 'Untitled'); ?>
                    </button>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="tab-pane fade" id="submissionsPane" role="tabpanel">
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="card border-0 shadow-sm bg-warning bg-opacity-10">
            <div class="card-body text-center">
              <h3 class="fw-bold text-warning mb-0"><?php echo $pendingCount; ?></h3>
              <small class="text-muted">Pending Review</small>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 shadow-sm bg-success bg-opacity-10">
            <div class="card-body text-center">
              <h3 class="fw-bold text-success mb-0"><?php echo $verifiedCount; ?></h3>
              <small class="text-muted">Verified</small>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 shadow-sm bg-danger bg-opacity-10">
            <div class="card-body text-center">
              <h3 class="fw-bold text-danger mb-0"><?php echo $rejectedCount; ?></h3>
              <small class="text-muted">Rejected</small>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white">
          <div class="d-flex flex-wrap gap-2 align-items-center">
            <h5 class="mb-0 fw-semibold me-auto">Student Submissions</h5>
            <button class="btn btn-sm btn-outline-warning statusFilter active" data-filter="pending">Pending</button>
            <button class="btn btn-sm btn-outline-success statusFilter" data-filter="verified">Verified</button>
            <button class="btn btn-sm btn-outline-danger statusFilter" data-filter="rejected">Rejected</button>
            <button class="btn btn-sm btn-outline-secondary statusFilter" data-filter="all">All</button>
          </div>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle" id="submissionsTable">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Student</th>
                  <th>Document Type</th>
                  <th>File</th>
                  <th>Uploaded</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($studentDocs as $i => $sd):
                  $student = $profileMap[$sd['student_id'] ?? ''] ?? [];
                  $studentName = $student['name'] ?? ($sd['student_id'] ?? 'Unknown');
                  $typeName = $typeMap[$sd['document_type_id'] ?? ''] ?? 'Unknown';
                  $status = $sd['status'] ?? 'pending';
                ?>
                <tr class="doc-row" data-status="<?php echo $status; ?>">
                  <td><?php echo $i + 1; ?></td>
                  <td>
                    <div class="fw-semibold"><?php echo sanitize($studentName); ?></div>
                    <small class="text-muted"><?php echo sanitize($student['email'] ?? ''); ?></small>
                  </td>
                  <td><?php echo sanitize($typeName); ?></td>
                  <td>
                    <a href="<?php echo sanitize($sd['file_path'] ?? '#'); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                      <i class="fas fa-eye me-1"></i><?php echo sanitize(mb_strimwidth($sd['file_name'] ?? 'View', 0, 20, '...')); ?>
                    </a>
                  </td>
                  <td>
                    <small><?php echo date('d M Y', strtotime($sd['uploaded_at'] ?? $sd['created_at'] ?? 'now')); ?></small>
                  </td>
                  <td>
                    <?php if ($status === 'pending'): ?>
                      <span class="badge bg-warning text-dark">Pending</span>
                    <?php elseif ($status === 'verified'): ?>
                      <span class="badge bg-success">Verified</span>
                    <?php else: ?>
                      <span class="badge bg-danger">Rejected</span>
                    <?php endif; ?>
                    <?php if (!empty($sd['admin_remarks'])): ?>
                      <i class="fas fa-comment-alt text-muted ms-1" title="<?php echo sanitize($sd['admin_remarks']); ?>"></i>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($status === 'pending'): ?>
                      <button class="btn btn-sm btn-success me-1" onclick="reviewDoc('<?php echo $sd['id']; ?>', 'verified')">
                        <i class="fas fa-check"></i>
                      </button>
                      <button class="btn btn-sm btn-danger" onclick="reviewDoc('<?php echo $sd['id']; ?>', 'rejected')">
                        <i class="fas fa-times"></i>
                      </button>
                    <?php else: ?>
                      <button class="btn btn-sm btn-outline-secondary" onclick="reviewDoc('<?php echo $sd['id']; ?>', '<?php echo $status === 'verified' ? 'rejected' : 'verified'; ?>')">
                        <i class="fas fa-redo me-1"></i><?php echo $status === 'verified' ? 'Reject' : 'Verify'; ?>
                      </button>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($studentDocs)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No documents submitted yet</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

<div class="modal fade" id="typeModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="typeModalTitle">Add Document</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="typeForm">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" id="typeAction" value="create-type">
        <input type="hidden" name="id" id="typeId" value="">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Document Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="name" id="typeName" required placeholder="e.g., Aadhar Card, PAN Card, Safety Certificate">
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea class="form-control" name="description" id="typeDescription" rows="2" placeholder="Brief description of this document"></textarea>
          </div>
          <div class="mb-3">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="typeRequired" name="is_required" value="true">
              <label class="form-check-label" for="typeRequired">Required Document</label>
            </div>
          </div>
          <div class="mb-3 d-none" id="statusField">
            <label class="form-label">Status</label>
            <select class="form-select" name="status" id="typeStatus">
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="linkModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="linkModalTitle">Link Documents to Course</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="linkForm">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="link-course">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Select Course <span class="text-danger">*</span></label>
            <select class="form-select" name="course_id" id="linkCourseId" required>
              <option value="">Choose a course...</option>
              <?php foreach ($courses as $c): ?>
                <option value="<?php echo $c['id']; ?>"><?php echo sanitize($c['title'] ?? 'Untitled'); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Select Documents for this Course</label>
            <div class="border rounded p-3" style="max-height:300px;overflow-y:auto;" id="docCheckboxes">
              <?php foreach ($documentTypes as $dt): ?>
                <div class="form-check mb-2">
                  <input class="form-check-input doc-check" type="checkbox" value="<?php echo $dt['id']; ?>" id="doc_<?php echo $dt['id']; ?>">
                  <label class="form-check-label" for="doc_<?php echo $dt['id']; ?>">
                    <strong><?php echo sanitize($dt['name'] ?? ''); ?></strong>
                    <?php if (($dt['is_required'] ?? 'false') === 'true'): ?>
                      <span class="badge bg-danger ms-1">Required</span>
                    <?php endif; ?>
                    <?php if (!empty($dt['description'])): ?>
                      <br><small class="text-muted"><?php echo sanitize($dt['description']); ?></small>
                    <?php endif; ?>
                  </label>
                </div>
              <?php endforeach; ?>
              <?php if (empty($documentTypes)): ?>
                <p class="text-muted mb-0">No documents created yet. Go to "Document List" tab first.</p>
              <?php endif; ?>
            </div>
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAllDocs()">Select All</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deselectAllDocs()">Deselect All</button>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-link me-1"></i>Save Links</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="reviewModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="reviewModalTitle">Review Document</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="reviewForm">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="review">
        <input type="hidden" name="id" id="reviewDocId" value="">
        <input type="hidden" name="status" id="reviewStatus" value="">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Remarks (Optional)</label>
            <textarea class="form-control" name="admin_remarks" id="reviewRemarks" rows="3" placeholder="Add a note for the student..."></textarea>
          </div>
          <div id="reviewStatusPreview" class="alert mb-0"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="reviewSubmitBtn">Confirm</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

const courseDocsData = <?php echo json_encode($courseDocs); ?>;
const allDocTypes = <?php echo json_encode(array_column($documentTypes, 'id')); ?>;

function openTypeModal() {
  document.getElementById('typeModalTitle').textContent = 'Add Document';
  document.getElementById('typeAction').value = 'create-type';
  document.getElementById('typeId').value = '';
  document.getElementById('typeName').value = '';
  document.getElementById('typeDescription').value = '';
  document.getElementById('typeRequired').checked = false;
  document.getElementById('typeStatus').value = 'active';
  document.getElementById('statusField').classList.add('d-none');
  new bootstrap.Modal(document.getElementById('typeModal')).show();
}

function editType(id) {
  fetch('/api/documents?action=get-type&id=' + id)
    .then(r => r.json())
    .then(data => {
      if (!data.success) { toastr.error(data.message); return; }
      const t = data.data;
      document.getElementById('typeModalTitle').textContent = 'Edit Document';
      document.getElementById('typeAction').value = 'update-type';
      document.getElementById('typeId').value = t.id;
      document.getElementById('typeName').value = t.name || '';
      document.getElementById('typeDescription').value = t.description || '';
      document.getElementById('typeRequired').checked = t.is_required === 'true';
      document.getElementById('typeStatus').value = t.status || 'active';
      document.getElementById('statusField').classList.remove('d-none');
      new bootstrap.Modal(document.getElementById('typeModal')).show();
    });
}

function deleteType(id, name) {
  Swal.fire({
    title: 'Delete Document?',
    text: 'Are you sure you want to delete "' + name + '"?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    confirmButtonText: 'Delete'
  }).then(result => {
    if (result.isConfirmed) {
      SafeCore.ajaxRequest('/api/documents', {
        method: 'POST',
        body: JSON.stringify({ action: 'delete-type', id: id, csrf_token: csrfToken })
      }).then(r => {
        if (r.success) {
          toastr.success(r.message);
          setTimeout(() => location.reload(), 500);
        } else if (r.has_submissions) {
          Swal.fire({
            title: 'Has Student Submissions!',
            html: 'This document has <strong>' + r.count + '</strong> student submission(s). Deleting will also remove all submissions and files.<br><br>Are you sure?',
            icon: 'error',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, Delete All'
          }).then(r2 => {
            if (r2.isConfirmed) {
              SafeCore.ajaxRequest('/api/documents', {
                method: 'POST',
                body: JSON.stringify({ action: 'delete-type', id: id, force: 'true', csrf_token: csrfToken })
              }).then(r3 => {
                if (r3.success) { toastr.success(r3.message); setTimeout(() => location.reload(), 500); }
                else toastr.error(r3.message);
              });
            }
          });
        } else {
          toastr.error(r.message);
        }
      });
    }
  });
}

document.getElementById('typeForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  const data = {};
  formData.forEach((v, k) => data[k] = v);
  if (!document.getElementById('typeRequired').checked) data.is_required = 'false';
  SafeCore.ajaxRequest('/api/documents', {
    method: 'POST',
    body: JSON.stringify(data)
  }).then(r => {
    if (r.success) {
      toastr.success(r.message);
      setTimeout(() => location.reload(), 500);
    } else {
      toastr.error(r.message);
    }
  });
});

function openLinkModal() {
  document.getElementById('linkModalTitle').textContent = 'Link Documents to Course';
  document.getElementById('linkCourseId').value = '';
  document.querySelectorAll('.doc-check').forEach(cb => cb.checked = false);
  new bootstrap.Modal(document.getElementById('linkModal')).show();
}

function editCourseLink(courseId) {
  document.getElementById('linkModalTitle').textContent = 'Edit Course Documents';
  document.getElementById('linkCourseId').value = courseId;

  const linkedDocIds = [];
  const docs = courseDocsData[courseId] || [];
  docs.forEach(d => linkedDocIds.push(d.id));

  document.querySelectorAll('.doc-check').forEach(cb => {
    cb.checked = linkedDocIds.includes(cb.value);
  });

  new bootstrap.Modal(document.getElementById('linkModal')).show();
}

function selectAllDocs() {
  document.querySelectorAll('.doc-check').forEach(cb => cb.checked = true);
}
function deselectAllDocs() {
  document.querySelectorAll('.doc-check').forEach(cb => cb.checked = false);
}

document.getElementById('linkForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const courseId = document.getElementById('linkCourseId').value;
  if (!courseId) { toastr.error('Please select a course'); return; }

  const selectedDocIds = [];
  document.querySelectorAll('.doc-check:checked').forEach(cb => selectedDocIds.push(cb.value));

  SafeCore.ajaxRequest('/api/documents', {
    method: 'POST',
    body: JSON.stringify({
      action: 'link-course',
      course_id: courseId,
      document_type_ids: JSON.stringify(selectedDocIds),
      csrf_token: csrfToken
    })
  }).then(r => {
    if (r.success) {
      toastr.success(r.message);
      setTimeout(() => location.reload(), 500);
    } else {
      toastr.error(r.message);
    }
  });
});

function reviewDoc(id, status) {
  document.getElementById('reviewDocId').value = id;
  document.getElementById('reviewStatus').value = status;
  document.getElementById('reviewRemarks').value = '';
  const preview = document.getElementById('reviewStatusPreview');
  const btn = document.getElementById('reviewSubmitBtn');
  if (status === 'verified') {
    preview.className = 'alert alert-success mb-0';
    preview.innerHTML = '<i class="fas fa-check-circle me-1"></i>This document will be marked as <strong>Verified</strong>';
    btn.className = 'btn btn-success';
    btn.innerHTML = '<i class="fas fa-check me-1"></i>Verify';
    document.getElementById('reviewModalTitle').textContent = 'Verify Document';
  } else {
    preview.className = 'alert alert-danger mb-0';
    preview.innerHTML = '<i class="fas fa-times-circle me-1"></i>This document will be marked as <strong>Rejected</strong>';
    btn.className = 'btn btn-danger';
    btn.innerHTML = '<i class="fas fa-times me-1"></i>Reject';
    document.getElementById('reviewModalTitle').textContent = 'Reject Document';
  }
  new bootstrap.Modal(document.getElementById('reviewModal')).show();
}

document.getElementById('reviewForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  const data = {};
  formData.forEach((v, k) => data[k] = v);
  SafeCore.ajaxRequest('/api/documents', {
    method: 'POST',
    body: JSON.stringify(data)
  }).then(r => {
    if (r.success) {
      toastr.success(r.message);
      setTimeout(() => location.reload(), 500);
    } else {
      toastr.error(r.message);
    }
  });
});

document.querySelectorAll('.statusFilter').forEach(btn => {
  btn.addEventListener('click', function() {
    document.querySelectorAll('.statusFilter').forEach(b => b.classList.remove('active'));
    this.classList.add('active');
    const filter = this.dataset.filter;
    document.querySelectorAll('.doc-row').forEach(row => {
      if (filter === 'all' || row.dataset.status === filter) {
        row.style.display = '';
      } else {
        row.style.display = 'none';
      }
    });
  });
});

document.addEventListener('DOMContentLoaded', function() {
  const pendingBtn = document.querySelector('.statusFilter[data-filter="pending"]');
  if (pendingBtn) pendingBtn.click();
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
?>
