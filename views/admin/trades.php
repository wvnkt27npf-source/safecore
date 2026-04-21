<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Manage Trades';

$trades = $db->getAll('trades');
usort($trades, function($a, $b) {
    return ((int)($a['display_order'] ?? 999)) - ((int)($b['display_order'] ?? 999));
});

$tradeCategories = $db->getAll('trade_categories');
usort($tradeCategories, function($a, $b) {
    return ((int)($a['display_order'] ?? 999)) - ((int)($b['display_order'] ?? 999));
});

$categoryNames = array_map(function($c) { return $c['name'] ?? ''; }, $tradeCategories);

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-certificate me-2"></i>Manage Trades</h4>
  <div class="d-flex gap-2">
    <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#categoryModal">
      <i class="fas fa-folder-plus me-1"></i>Manage Categories
    </button>
    <button class="btn btn-sc-primary" data-bs-toggle="modal" data-bs-target="#tradeModal" onclick="resetTradeForm()">
      <i class="fas fa-plus me-1"></i>Add Trade
    </button>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="card border-0 shadow-sm text-center p-3">
      <div class="fs-2 fw-bold" style="color:var(--sc-primary);"><?php echo count($trades); ?></div>
      <div class="text-muted small">Total Trades</div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm text-center p-3">
      <div class="fs-2 fw-bold text-success"><?php echo count(array_filter($trades, fn($t) => ($t['is_active'] ?? '') === 'true')); ?></div>
      <div class="text-muted small">Active</div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm text-center p-3">
      <div class="fs-2 fw-bold text-warning"><?php echo count(array_filter($trades, fn($t) => ($t['is_featured'] ?? '') === 'true')); ?></div>
      <div class="text-muted small">Featured</div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm text-center p-3">
      <div class="fs-2 fw-bold text-info"><?php echo count($tradeCategories); ?></div>
      <div class="text-muted small">Categories</div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
    <table class="table table-hover datatable w-100">
      <thead>
        <tr>
          <th>#</th>
          <th>Image</th>
          <th>Trade Name</th>
          <th>Category</th>
          <th>Duration</th>
          <th>Fees</th>
          <th>Featured</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php $idx = 1; foreach ($trades as $t): ?>
          <?php
            $catColor = '#6c757d';
            foreach ($tradeCategories as $tc) {
                if (($tc['name'] ?? '') === ($t['category'] ?? '')) {
                    $catColor = $tc['color'] ?? '#6c757d';
                    break;
                }
            }
          ?>
          <tr>
            <td><?php echo $idx++; ?></td>
            <td>
              <?php if (!empty($t['thumbnail_url'])): ?>
                <img src="<?php echo sanitize($t['thumbnail_url']); ?>" class="rounded" style="width:48px;height:48px;object-fit:cover;">
              <?php else: ?>
                <div class="rounded d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:var(--sc-gradient-primary);">
                  <i class="fas <?php echo sanitize($t['icon'] ?? 'fa-tools'); ?> text-white"></i>
                </div>
              <?php endif; ?>
            </td>
            <td>
              <strong><?php echo sanitize($t['title'] ?? ''); ?></strong>
            </td>
            <td><span class="badge" style="background:<?php echo $catColor; ?>;"><?php echo sanitize($t['category'] ?? ''); ?></span></td>
            <td><?php echo sanitize($t['duration'] ?? ''); ?></td>
            <td><?php echo formatCurrency((float)($t['fees'] ?? 0)); ?></td>
            <td>
              <?php if (($t['is_featured'] ?? '') === 'true'): ?>
                <span class="badge bg-warning text-dark"><i class="fas fa-star"></i></span>
              <?php else: ?>
                <span class="text-muted">-</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" <?php echo ($t['is_active'] ?? 'true') === 'true' ? 'checked' : ''; ?> onchange="toggleTradeStatus('<?php echo sanitize($t['id']); ?>', this.checked)">
              </div>
            </td>
            <td>
              <button class="btn btn-sm btn-outline-primary" onclick="editTrade('<?php echo sanitize($t['id']); ?>')"><i class="fas fa-edit"></i></button>
              <button class="btn btn-sm btn-outline-danger" onclick="deleteTrade('<?php echo sanitize($t['id']); ?>')"><i class="fas fa-trash"></i></button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div class="modal fade" id="tradeModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="tradeModalTitle">Add Trade</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="tradeForm" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="create" id="tradeAction">
        <input type="hidden" name="id" id="tradeId">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Trade Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" name="title" id="tradeTitle" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Description</label>
              <textarea class="form-control" name="description" id="tradeDesc" rows="3"></textarea>
            </div>
            <div class="col-md-4">
              <label class="form-label">Category <span class="text-danger">*</span></label>
              <select class="form-select" name="category" id="tradeCategory" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($tradeCategories as $tc): ?>
                  <?php if (($tc['is_active'] ?? 'true') === 'true'): ?>
                  <option value="<?php echo sanitize($tc['name']); ?>"><?php echo sanitize($tc['name']); ?></option>
                  <?php endif; ?>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Icon (FontAwesome)</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-tools" id="iconPreview"></i></span>
                <input type="text" class="form-control" name="icon" id="tradeIcon" value="fa-tools" placeholder="fa-tools" onchange="document.getElementById('iconPreview').className='fas '+this.value">
              </div>
              <small class="text-muted">e.g. fa-link, fa-bolt, fa-fire</small>
            </div>
            <div class="col-md-4">
              <label class="form-label">Duration</label>
              <input type="text" class="form-control" name="duration" id="tradeDuration" placeholder="e.g. 3 Months">
            </div>
            <div class="col-md-4">
              <label class="form-label">Fees (₹)</label>
              <input type="number" class="form-control" name="fees" id="tradeFees" step="0.01" min="0">
            </div>
            <div class="col-md-4">
              <label class="form-label">Eligibility</label>
              <input type="text" class="form-control" name="eligibility" id="tradeEligibility" placeholder="e.g. ITI / 10th Pass">
            </div>
            <div class="col-md-4">
              <label class="form-label">Display Order</label>
              <input type="number" class="form-control" name="display_order" id="tradeOrder" min="0">
            </div>
            <div class="col-md-4">
              <label class="form-label">Featured</label>
              <select class="form-select" name="is_featured" id="tradeFeatured">
                <option value="false">No</option>
                <option value="true">Yes</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Status</label>
              <select class="form-select" name="is_active" id="tradeActive">
                <option value="true">Active</option>
                <option value="false">Inactive</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Thumbnail Image</label>
              <input type="file" class="form-control" name="thumbnail" id="tradeThumbnail" accept="image/*">
            </div>
            <div class="col-12" id="currentThumbWrap" style="display:none;">
              <label class="form-label small text-muted">Current Image:</label>
              <img id="currentThumbImg" src="" class="rounded" style="max-height:80px;">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sc-primary">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="categoryModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title"><i class="fas fa-folder-open me-2"></i>Manage Trade Categories</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <form id="catForm" class="row g-2 align-items-end">
            <input type="hidden" id="catAction" value="create">
            <input type="hidden" id="catId" value="">
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control form-control-sm" id="catName" required placeholder="Category name">
            </div>
            <div class="col-md-2">
              <label class="form-label small fw-semibold">Hindi Name</label>
              <input type="text" class="form-control form-control-sm" id="catNameHi" placeholder="हिंदी नाम">
            </div>
            <div class="col-md-2">
              <label class="form-label small fw-semibold">Icon</label>
              <div class="input-group input-group-sm">
                <span class="input-group-text"><i class="fas fa-tools" id="catIconPreview"></i></span>
                <input type="text" class="form-control" id="catIcon" value="fa-tools" placeholder="fa-tools" oninput="document.getElementById('catIconPreview').className='fas '+this.value">
              </div>
            </div>
            <div class="col-md-2">
              <label class="form-label small fw-semibold">Color</label>
              <input type="color" class="form-control form-control-sm form-control-color w-100" id="catColor" value="#6c757d">
            </div>
            <div class="col-md-1">
              <label class="form-label small fw-semibold">Order</label>
              <input type="number" class="form-control form-control-sm" id="catOrder" value="0" min="0">
            </div>
            <div class="col-md-2">
              <button type="submit" class="btn btn-sm btn-sc-primary w-100" id="catSaveBtn">
                <i class="fas fa-plus me-1"></i>Add
              </button>
            </div>
          </form>
        </div>
        <hr>
        <div id="catListWrap">
          <table class="table table-sm table-hover mb-0">
            <thead>
              <tr>
                <th>Color</th>
                <th>Icon</th>
                <th>Name</th>
                <th>Hindi</th>
                <th>Order</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="catListBody">
              <?php foreach ($tradeCategories as $tc): ?>
              <tr data-id="<?php echo sanitize($tc['id']); ?>">
                <td><span class="d-inline-block rounded-circle" style="width:20px;height:20px;background:<?php echo sanitize($tc['color'] ?? '#6c757d'); ?>;"></span></td>
                <td><i class="fas <?php echo sanitize($tc['icon'] ?? 'fa-tools'); ?>"></i></td>
                <td><strong><?php echo sanitize($tc['name'] ?? ''); ?></strong></td>
                <td class="text-muted small"><?php echo sanitize($tc['name_hi'] ?? ''); ?></td>
                <td><?php echo (int)($tc['display_order'] ?? 0); ?></td>
                <td>
                  <?php if (($tc['is_active'] ?? 'true') === 'true'): ?>
                    <span class="badge bg-success">Active</span>
                  <?php else: ?>
                    <span class="badge bg-secondary">Inactive</span>
                  <?php endif; ?>
                </td>
                <td>
                  <button class="btn btn-sm btn-outline-primary py-0 px-1" onclick="editCategory('<?php echo sanitize($tc['id']); ?>')"><i class="fas fa-edit"></i></button>
                  <button class="btn btn-sm btn-outline-danger py-0 px-1" onclick="deleteCategory('<?php echo sanitize($tc['id']); ?>')"><i class="fas fa-trash"></i></button>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  if ($.fn.DataTable) {
    $('.datatable').DataTable({responsive:true, dom:'Bfrtip', buttons:['csv','excel','print']});
  }
});

var csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function resetTradeForm() {
  document.getElementById('tradeForm').reset();
  document.getElementById('tradeAction').value = 'create';
  document.getElementById('tradeId').value = '';
  document.getElementById('tradeModalTitle').textContent = 'Add Trade';
  document.getElementById('currentThumbWrap').style.display = 'none';
  document.getElementById('iconPreview').className = 'fas fa-tools';
}

function editTrade(id) {
  fetch('/api/trades?action=get&id=' + id)
    .then(function(r) { return r.json(); })
    .then(function(d) {
      if (d.success && d.data) {
        var t = d.data;
        document.getElementById('tradeAction').value = 'update';
        document.getElementById('tradeId').value = t.id;
        document.getElementById('tradeTitle').value = t.title || '';
        document.getElementById('tradeDesc').value = t.description || '';
        document.getElementById('tradeCategory').value = t.category || '';
        document.getElementById('tradeIcon').value = t.icon || 'fa-tools';
        document.getElementById('tradeDuration').value = t.duration || '';
        document.getElementById('tradeFees').value = t.fees || '';
        document.getElementById('tradeEligibility').value = t.eligibility || '';
        document.getElementById('tradeOrder').value = t.display_order || '';
        document.getElementById('tradeFeatured').value = t.is_featured || 'false';
        document.getElementById('tradeActive').value = t.is_active || 'true';
        document.getElementById('iconPreview').className = 'fas ' + (t.icon || 'fa-tools');
        if (t.thumbnail_url) {
          document.getElementById('currentThumbWrap').style.display = 'block';
          document.getElementById('currentThumbImg').src = t.thumbnail_url;
        } else {
          document.getElementById('currentThumbWrap').style.display = 'none';
        }
        document.getElementById('tradeModalTitle').textContent = 'Edit Trade';
        new bootstrap.Modal(document.getElementById('tradeModal')).show();
      }
    });
}

document.getElementById('tradeForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var formData = new FormData(this);
  formData.append('csrf_token', csrfToken);
  fetch('/api/trades', {
    method: 'POST',
    headers: {'X-CSRF-TOKEN': csrfToken},
    body: formData
  }).then(function(r) { return r.json(); }).then(function(d) {
    if (d.success) { toastr.success(d.message || 'Saved'); location.reload(); }
    else toastr.error(d.message || 'Error');
  });
});

function deleteTrade(id) {
  Swal.fire({
    title: 'Delete this trade?',
    text: 'This action cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc3545',
    confirmButtonText: 'Delete'
  }).then(function(r) {
    if (r.isConfirmed) {
      fetch('/api/trades', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
        body: JSON.stringify({action: 'delete', id: id, csrf_token: csrfToken})
      }).then(function(r) { return r.json(); }).then(function(d) {
        if (d.success) { toastr.success(d.message || 'Deleted'); location.reload(); }
        else toastr.error(d.message || 'Error');
      });
    }
  });
}

function toggleTradeStatus(id, isActive) {
  fetch('/api/trades', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action: 'toggle_status', id: id, is_active: isActive ? 'true' : 'false', csrf_token: csrfToken})
  }).then(function(r) { return r.json(); }).then(function(d) {
    if (d.success) toastr.success(d.message || 'Updated');
    else toastr.error(d.message || 'Error');
  });
}

function resetCatForm() {
  document.getElementById('catAction').value = 'create';
  document.getElementById('catId').value = '';
  document.getElementById('catName').value = '';
  document.getElementById('catNameHi').value = '';
  document.getElementById('catIcon').value = 'fa-tools';
  document.getElementById('catColor').value = '#6c757d';
  document.getElementById('catOrder').value = '0';
  document.getElementById('catIconPreview').className = 'fas fa-tools';
  document.getElementById('catSaveBtn').innerHTML = '<i class="fas fa-plus me-1"></i>Add';
}

function editCategory(id) {
  fetch('/api/trade_categories?action=get&id=' + id)
    .then(function(r) { return r.json(); })
    .then(function(d) {
      if (d.success && d.data) {
        var c = d.data;
        document.getElementById('catAction').value = 'update';
        document.getElementById('catId').value = c.id;
        document.getElementById('catName').value = c.name || '';
        document.getElementById('catNameHi').value = c.name_hi || '';
        document.getElementById('catIcon').value = c.icon || 'fa-tools';
        document.getElementById('catColor').value = c.color || '#6c757d';
        document.getElementById('catOrder').value = c.display_order || '0';
        document.getElementById('catIconPreview').className = 'fas ' + (c.icon || 'fa-tools');
        document.getElementById('catSaveBtn').innerHTML = '<i class="fas fa-save me-1"></i>Update';
      }
    });
}

function deleteCategory(id) {
  Swal.fire({
    title: 'Delete this category?',
    text: 'Categories in use by trades cannot be deleted.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc3545',
    confirmButtonText: 'Delete'
  }).then(function(r) {
    if (r.isConfirmed) {
      fetch('/api/trade_categories', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
        body: JSON.stringify({action: 'delete', id: id, csrf_token: csrfToken})
      }).then(function(r) { return r.json(); }).then(function(d) {
        if (d.success) { toastr.success(d.message || 'Deleted'); location.reload(); }
        else toastr.error(d.message || 'Error');
      });
    }
  });
}

document.getElementById('catForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var action = document.getElementById('catAction').value;
  var payload = {
    action: action,
    csrf_token: csrfToken,
    name: document.getElementById('catName').value,
    name_hi: document.getElementById('catNameHi').value,
    icon: document.getElementById('catIcon').value,
    color: document.getElementById('catColor').value,
    display_order: document.getElementById('catOrder').value
  };
  if (action === 'update') {
    payload.id = document.getElementById('catId').value;
  }
  fetch('/api/trade_categories', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify(payload)
  }).then(function(r) { return r.json(); }).then(function(d) {
    if (d.success) { toastr.success(d.message || 'Saved'); location.reload(); }
    else toastr.error(d.message || 'Error');
  });
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
