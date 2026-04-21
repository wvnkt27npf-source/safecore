<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Manage Accreditations';

$accreditations = $db->getAll('accreditations');
usort($accreditations, function($a, $b) {
    return ($a['sort_order'] ?? 0) - ($b['sort_order'] ?? 0);
});

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-award me-2"></i>Certifications & Accreditations</h4>
  <button class="btn btn-sc-primary" data-bs-toggle="modal" data-bs-target="#addAccModal">
    <i class="fas fa-plus me-1"></i>Add New
  </button>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle" id="accTable">
        <thead>
          <tr>
            <th>Order</th>
            <th>Icon</th>
            <th>Title</th>
            <th>Description</th>
            <th>Document</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($accreditations as $acc): ?>
          <tr>
            <td><?php echo sanitize($acc['sort_order'] ?? ''); ?></td>
            <td><i class="fas <?php echo sanitize($acc['icon'] ?? 'fa-award'); ?> fa-lg" style="color: <?php echo sanitize($acc['color'] ?? '#1a237e'); ?>;"></i></td>
            <td><strong><?php echo sanitize($acc['title'] ?? ''); ?></strong></td>
            <td class="text-muted small" style="max-width:250px;"><?php echo sanitize($acc['description'] ?? ''); ?></td>
            <td>
              <?php if (!empty($acc['document_url'])): ?>
                <a href="<?php echo sanitize($acc['document_url']); ?>" target="_blank" class="btn btn-sm btn-outline-success">
                  <i class="fas fa-file me-1"></i>View
                </a>
              <?php else: ?>
                <span class="text-muted small">No file</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if (($acc['is_active'] ?? 'true') === 'true'): ?>
                <span class="badge bg-success">Active</span>
              <?php else: ?>
                <span class="badge bg-secondary">Inactive</span>
              <?php endif; ?>
            </td>
            <td>
              <button class="btn btn-sm btn-outline-primary me-1 edit-acc-btn"
                data-id="<?php echo sanitize($acc['id']); ?>"
                data-title="<?php echo sanitize($acc['title'] ?? ''); ?>"
                data-description="<?php echo sanitize($acc['description'] ?? ''); ?>"
                data-icon="<?php echo sanitize($acc['icon'] ?? ''); ?>"
                data-color="<?php echo sanitize($acc['color'] ?? '#1a237e'); ?>"
                data-is_active="<?php echo sanitize($acc['is_active'] ?? 'true'); ?>"
                data-sort_order="<?php echo sanitize($acc['sort_order'] ?? '0'); ?>"
                data-document_url="<?php echo sanitize($acc['document_url'] ?? ''); ?>"
                data-bs-toggle="modal" data-bs-target="#editAccModal">
                <i class="fas fa-edit"></i>
              </button>
              <button class="btn btn-sm btn-outline-danger delete-acc-btn" data-id="<?php echo sanitize($acc['id']); ?>">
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

<div class="modal fade" id="addAccModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add Accreditation</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="addAccForm" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" class="form-control" name="title" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea class="form-control" name="description" rows="2" required></textarea>
          </div>
          <div class="row">
            <div class="col-6 mb-3">
              <label class="form-label">Icon (FontAwesome)</label>
              <input type="text" class="form-control" name="icon" value="fa-award" placeholder="fa-award">
              <small class="text-muted">e.g. fa-award, fa-globe, fa-shield-alt</small>
            </div>
            <div class="col-6 mb-3">
              <label class="form-label">Color</label>
              <input type="color" class="form-control form-control-color w-100" name="color" value="#1a237e">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Certificate / Document</label>
            <input type="file" class="form-control" name="document" accept=".pdf,.jpg,.jpeg,.png,.webp">
            <small class="text-muted">Upload PDF or image (visible to all visitors)</small>
          </div>
          <div class="row">
            <div class="col-6 mb-3">
              <label class="form-label">Sort Order</label>
              <input type="number" class="form-control" name="sort_order" value="<?php echo count($accreditations) + 1; ?>">
            </div>
            <div class="col-6 mb-3">
              <label class="form-label">Status</label>
              <select class="form-select" name="is_active">
                <option value="true">Active</option>
                <option value="false">Inactive</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sc-primary">Add</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="editAccModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Accreditation</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="editAccForm" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="editAccId">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" class="form-control" name="title" id="editTitle" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea class="form-control" name="description" id="editDescription" rows="2" required></textarea>
          </div>
          <div class="row">
            <div class="col-6 mb-3">
              <label class="form-label">Icon (FontAwesome)</label>
              <input type="text" class="form-control" name="icon" id="editIcon">
            </div>
            <div class="col-6 mb-3">
              <label class="form-label">Color</label>
              <input type="color" class="form-control form-control-color w-100" name="color" id="editColor">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Certificate / Document</label>
            <div id="currentDocPreview" class="mb-2" style="display:none;">
              <span class="badge bg-success"><i class="fas fa-file me-1"></i>File uploaded</span>
              <a href="#" id="currentDocLink" target="_blank" class="ms-2 small">View current</a>
              <button type="button" class="btn btn-sm btn-outline-danger ms-2" id="removeDocBtn">
                <i class="fas fa-times me-1"></i>Remove
              </button>
              <input type="hidden" name="remove_document" id="removeDocInput" value="">
            </div>
            <input type="file" class="form-control" name="document" accept=".pdf,.jpg,.jpeg,.png,.webp">
            <small class="text-muted">Upload new file to replace, or leave empty to keep current</small>
          </div>
          <div class="row">
            <div class="col-6 mb-3">
              <label class="form-label">Sort Order</label>
              <input type="number" class="form-control" name="sort_order" id="editSortOrder">
            </div>
            <div class="col-6 mb-3">
              <label class="form-label">Status</label>
              <select class="form-select" name="is_active" id="editIsActive">
                <option value="true">Active</option>
                <option value="false">Inactive</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sc-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
var csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

document.querySelectorAll('.edit-acc-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    document.getElementById('editAccId').value = this.dataset.id;
    document.getElementById('editTitle').value = this.dataset.title;
    document.getElementById('editDescription').value = this.dataset.description;
    document.getElementById('editIcon').value = this.dataset.icon;
    document.getElementById('editColor').value = this.dataset.color;
    document.getElementById('editSortOrder').value = this.dataset.sort_order;
    document.getElementById('editIsActive').value = this.dataset.is_active;
    document.getElementById('removeDocInput').value = '';

    var docUrl = this.dataset.document_url;
    var preview = document.getElementById('currentDocPreview');
    if (docUrl) {
      preview.style.display = 'block';
      document.getElementById('currentDocLink').href = docUrl;
    } else {
      preview.style.display = 'none';
    }
  });
});

document.getElementById('removeDocBtn').addEventListener('click', function() {
  document.getElementById('removeDocInput').value = '1';
  document.getElementById('currentDocPreview').style.display = 'none';
  toastr.info('Document will be removed on save');
});

document.getElementById('addAccForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var formData = new FormData(this);
  fetch('/api/accreditations', {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': csrfToken },
    body: formData
  })
  .then(function(r) { return r.json(); })
  .then(function(res) {
    if (res.success) {
      toastr.success('Accreditation added');
      setTimeout(function() { location.reload(); }, 500);
    } else {
      toastr.error(res.message || 'Failed');
    }
  });
});

document.getElementById('editAccForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var formData = new FormData(this);
  fetch('/api/accreditations', {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': csrfToken },
    body: formData
  })
  .then(function(r) { return r.json(); })
  .then(function(res) {
    if (res.success) {
      toastr.success('Accreditation updated');
      setTimeout(function() { location.reload(); }, 500);
    } else {
      toastr.error(res.message || 'Failed');
    }
  });
});

document.querySelectorAll('.delete-acc-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var id = this.dataset.id;
    Swal.fire({
      title: 'Delete Accreditation?',
      text: 'This action cannot be undone.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#c62828',
      confirmButtonText: 'Delete'
    }).then(function(result) {
      if (result.isConfirmed) {
        fetch('/api/accreditations', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
          body: JSON.stringify({ action: 'delete', id: id, csrf_token: csrfToken })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
          if (res.success) {
            toastr.success('Deleted');
            setTimeout(function() { location.reload(); }, 500);
          } else {
            toastr.error(res.message || 'Failed');
          }
        });
      }
    });
  });
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
