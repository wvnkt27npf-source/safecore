<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Terms & Conditions';

$terms = $db->getAll('terms');
usort($terms, function($a, $b) {
    return ((int)($a['display_order'] ?? 0)) - ((int)($b['display_order'] ?? 0));
});

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-file-contract me-2"></i>Terms & Conditions</h4>
  <button class="btn btn-sc-primary" data-bs-toggle="modal" data-bs-target="#addTermModal">
    <i class="fas fa-plus me-1"></i>Add New
  </button>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle" id="termsTable">
        <thead>
          <tr>
            <th>Order</th>
            <th>Title</th>
            <th>Content Preview</th>
            <th>Status</th>
            <th>Updated</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($terms as $term): ?>
          <tr>
            <td><?php echo sanitize($term['display_order'] ?? '0'); ?></td>
            <td><strong><?php echo sanitize($term['title'] ?? ''); ?></strong></td>
            <td class="text-muted small" style="max-width:300px;">
              <?php echo sanitize(mb_substr(strip_tags($term['content'] ?? ''), 0, 100)); ?>
              <?php echo mb_strlen($term['content'] ?? '') > 100 ? '...' : ''; ?>
            </td>
            <td>
              <?php if (($term['is_active'] ?? 'true') === 'true'): ?>
                <span class="badge bg-success">Active</span>
              <?php else: ?>
                <span class="badge bg-secondary">Inactive</span>
              <?php endif; ?>
            </td>
            <td class="small text-muted"><?php echo sanitize($term['updated_at'] ?? $term['created_at'] ?? ''); ?></td>
            <td>
              <button class="btn btn-sm btn-outline-info me-1 toggle-term-btn" data-id="<?php echo sanitize($term['id']); ?>" title="Toggle Status">
                <i class="fas fa-toggle-<?php echo ($term['is_active'] ?? 'true') === 'true' ? 'on' : 'off'; ?>"></i>
              </button>
              <button class="btn btn-sm btn-outline-primary me-1 edit-term-btn"
                data-id="<?php echo sanitize($term['id']); ?>"
                data-title="<?php echo sanitize($term['title'] ?? ''); ?>"
                data-content="<?php echo htmlspecialchars($term['content'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                data-is_active="<?php echo sanitize($term['is_active'] ?? 'true'); ?>"
                data-display_order="<?php echo sanitize($term['display_order'] ?? '0'); ?>"
                data-bs-toggle="modal" data-bs-target="#editTermModal">
                <i class="fas fa-edit"></i>
              </button>
              <button class="btn btn-sm btn-outline-danger delete-term-btn" data-id="<?php echo sanitize($term['id']); ?>">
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

<div class="modal fade" id="addTermModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add Term / Condition</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="addTermForm">
        <?php echo csrf_field(); ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" class="form-control" name="title" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Content</label>
            <textarea class="form-control" name="content" rows="8" required></textarea>
            <small class="text-muted">You can use plain text. Line breaks will be preserved.</small>
          </div>
          <div class="row">
            <div class="col-6 mb-3">
              <label class="form-label">Display Order</label>
              <input type="number" class="form-control" name="display_order" value="<?php echo count($terms) + 1; ?>">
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
          <button type="submit" class="btn btn-sc-primary">Add Term</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="editTermModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Term / Condition</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="editTermForm">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" id="editTermId">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" class="form-control" name="title" id="editTermTitle" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Content</label>
            <textarea class="form-control" name="content" id="editTermContent" rows="8" required></textarea>
          </div>
          <div class="row">
            <div class="col-6 mb-3">
              <label class="form-label">Display Order</label>
              <input type="number" class="form-control" name="display_order" id="editTermOrder">
            </div>
            <div class="col-6 mb-3">
              <label class="form-label">Status</label>
              <select class="form-select" name="is_active" id="editTermActive">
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

document.getElementById('addTermForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var form = this;
  var data = {
    action: 'create',
    title: form.title.value,
    content: form.content.value,
    display_order: form.display_order.value,
    is_active: form.is_active.value,
    csrf_token: csrfToken
  };

  fetch('/api/terms', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
    body: JSON.stringify(data)
  })
  .then(function(r) { return r.json(); })
  .then(function(res) {
    if (res.success) {
      toastr.success('Term added');
      setTimeout(function() { location.reload(); }, 500);
    } else {
      toastr.error(res.message || 'Failed');
    }
  });
});

document.querySelectorAll('.edit-term-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    document.getElementById('editTermId').value = this.dataset.id;
    document.getElementById('editTermTitle').value = this.dataset.title;
    document.getElementById('editTermContent').value = this.dataset.content;
    document.getElementById('editTermOrder').value = this.dataset.display_order;
    document.getElementById('editTermActive').value = this.dataset.is_active;
  });
});

document.getElementById('editTermForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var form = this;
  var data = {
    action: 'update',
    id: form.querySelector('#editTermId').value,
    title: form.title.value,
    content: form.content.value,
    display_order: form.display_order.value,
    is_active: form.is_active.value,
    csrf_token: csrfToken
  };

  fetch('/api/terms', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
    body: JSON.stringify(data)
  })
  .then(function(r) { return r.json(); })
  .then(function(res) {
    if (res.success) {
      toastr.success('Term updated');
      setTimeout(function() { location.reload(); }, 500);
    } else {
      toastr.error(res.message || 'Failed');
    }
  });
});

document.querySelectorAll('.toggle-term-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var id = this.dataset.id;
    fetch('/api/terms', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
      body: JSON.stringify({ action: 'toggle_status', id: id, csrf_token: csrfToken })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
      if (res.success) {
        toastr.success('Status updated');
        setTimeout(function() { location.reload(); }, 500);
      } else {
        toastr.error(res.message || 'Failed');
      }
    });
  });
});

document.querySelectorAll('.delete-term-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var id = this.dataset.id;
    Swal.fire({
      title: 'Delete this term?',
      text: 'This action cannot be undone.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#c62828',
      confirmButtonText: 'Delete'
    }).then(function(result) {
      if (result.isConfirmed) {
        fetch('/api/terms', {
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

$(document).ready(function() {
  $('#termsTable').DataTable({
    responsive: true,
    order: [[0, 'asc']],
    pageLength: 25
  });
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
