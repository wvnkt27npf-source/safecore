<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Manage Coupons';

$coupons = $db->getAll('coupons');
$courses = $db->getAll('courses');
$allSettings = $db->getAll('site_settings');
$sSettings = !empty($allSettings) ? $allSettings[0] : [];
$currentTickerEnabled = $sSettings['ticker_enabled'] ?? 'true';
$currentTickerText = $sSettings['ticker_text'] ?? '';

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-tags me-2"></i>Manage Coupons</h4>
  <button class="btn btn-sc-primary" data-bs-toggle="modal" data-bs-target="#addCouponModal">
    <i class="fas fa-plus me-1"></i>Add Coupon
  </button>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
    <h6 class="mb-0"><i class="fas fa-bullhorn me-2 text-warning"></i>Offer Ticker (Top Banner)</h6>
    <div class="form-check form-switch mb-0">
      <input class="form-check-input" type="checkbox" id="tickerToggle" <?php echo $currentTickerEnabled === 'true' ? 'checked' : ''; ?>>
      <label class="form-check-label small" for="tickerToggle">Enabled</label>
    </div>
  </div>
  <div class="card-body">
    <div class="row align-items-end g-3">
      <div class="col-lg-8">
        <label class="form-label small fw-medium">Ticker Text</label>
        <input type="text" class="form-control" id="tickerTextInput" value="<?php echo htmlspecialchars($currentTickerText, ENT_QUOTES); ?>" placeholder="e.g. Enroll Now! Get 20% off on all safety courses">
        <small class="text-muted">This text scrolls at the top of the website. Leave empty for default message.</small>
      </div>
      <div class="col-lg-4">
        <button class="btn btn-warning w-100" id="saveTickerBtn" onclick="saveTicker()">
          <i class="fas fa-save me-1"></i>Save Ticker
        </button>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle" id="couponsTable">
        <thead>
          <tr>
            <th>Code</th>
            <th>Description</th>
            <th>Discount</th>
            <th>Applies To</th>
            <th>Usage</th>
            <th>Status</th>
            <th>Valid Dates</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($coupons as $coupon): ?>
          <?php
            $discountDisplay = $coupon['discount_type'] === 'percentage'
              ? $coupon['discount_value'] . '%'
              : '₹' . $coupon['discount_value'];
            $maxUses = intval($coupon['max_uses']);
            $usageDisplay = $coupon['used_count'] . '/' . ($maxUses > 0 ? $maxUses : '∞');
            $appliesDisplay = $coupon['applies_to'] === 'all' ? 'All Courses' : 'Specific Courses';
          ?>
          <tr>
            <td><span class="badge bg-dark font-monospace"><?php echo sanitize($coupon['code']); ?></span></td>
            <td class="text-muted small" style="max-width:200px;"><?php echo sanitize($coupon['description']); ?></td>
            <td><strong><?php echo $discountDisplay; ?></strong> <span class="text-muted small">(<?php echo $coupon['discount_type'] === 'percentage' ? 'Percentage' : 'Fixed'; ?>)</span></td>
            <td><?php echo $appliesDisplay; ?></td>
            <td><?php echo $usageDisplay; ?></td>
            <td>
              <?php if ($coupon['is_active'] === 'true'): ?>
                <span class="badge bg-success toggle-status-btn" style="cursor:pointer;" data-id="<?php echo sanitize($coupon['id']); ?>" data-code="<?php echo sanitize($coupon['code']); ?>" data-status="true" title="Click to deactivate">Active</span>
              <?php else: ?>
                <span class="badge bg-secondary toggle-status-btn" style="cursor:pointer;" data-id="<?php echo sanitize($coupon['id']); ?>" data-code="<?php echo sanitize($coupon['code']); ?>" data-status="false" title="Click to activate">Inactive</span>
              <?php endif; ?>
            </td>
            <td class="small">
              <?php echo $coupon['valid_from'] ? date('d M Y', strtotime($coupon['valid_from'])) : '-'; ?>
              <br>to<br>
              <?php echo $coupon['valid_until'] ? date('d M Y', strtotime($coupon['valid_until'])) : '-'; ?>
            </td>
            <td>
              <button class="btn btn-sm btn-outline-info me-1 view-usage-btn" data-id="<?php echo sanitize($coupon['id']); ?>" data-code="<?php echo sanitize($coupon['code']); ?>" title="View Usage">
                <i class="fas fa-eye"></i>
              </button>
              <button class="btn btn-sm btn-outline-primary me-1 edit-coupon-btn"
                data-id="<?php echo sanitize($coupon['id']); ?>"
                data-code="<?php echo sanitize($coupon['code']); ?>"
                data-description="<?php echo sanitize($coupon['description']); ?>"
                data-discount_type="<?php echo sanitize($coupon['discount_type']); ?>"
                data-discount_value="<?php echo sanitize($coupon['discount_value']); ?>"
                data-applies_to="<?php echo sanitize($coupon['applies_to']); ?>"
                data-course_ids="<?php echo sanitize($coupon['course_ids'] ?? ''); ?>"
                data-min_amount="<?php echo sanitize($coupon['min_amount'] ?? '0'); ?>"
                data-max_uses="<?php echo sanitize($coupon['max_uses']); ?>"
                data-is_active="<?php echo sanitize($coupon['is_active']); ?>"
                data-valid_from="<?php echo sanitize($coupon['valid_from'] ?? ''); ?>"
                data-valid_until="<?php echo sanitize($coupon['valid_until'] ?? ''); ?>"
                data-bs-toggle="modal" data-bs-target="#editCouponModal">
                <i class="fas fa-edit"></i>
              </button>
              <button class="btn btn-sm btn-outline-danger delete-coupon-btn" data-id="<?php echo sanitize($coupon['id']); ?>">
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

<div class="modal fade" id="addCouponModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add Coupon</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="addCouponForm">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Coupon Code</label>
              <input type="text" class="form-control text-uppercase" name="code" required placeholder="e.g. SAVE20">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Description</label>
              <input type="text" class="form-control" name="description" placeholder="Brief description">
            </div>
          </div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label">Discount Type</label>
              <select class="form-select" name="discount_type">
                <option value="percentage">Percentage (%)</option>
                <option value="fixed">Fixed Amount (₹)</option>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Discount Value</label>
              <input type="number" class="form-control" name="discount_value" min="0" step="0.01" required>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Min Amount</label>
              <input type="number" class="form-control" name="min_amount" min="0" value="0">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Applies To</label>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="applies_to" value="all" id="addAppliesAll" checked>
              <label class="form-check-label" for="addAppliesAll">All Courses</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="applies_to" value="specific" id="addAppliesSpecific">
              <label class="form-check-label" for="addAppliesSpecific">Specific Courses</label>
            </div>
          </div>
          <div class="mb-3" id="addCourseSelector" style="display:none;">
            <label class="form-label">Select Courses</label>
            <div class="border rounded p-2" style="max-height:150px; overflow-y:auto;">
              <?php foreach ($courses as $course): ?>
              <div class="form-check">
                <input class="form-check-input add-course-check" type="checkbox" value="<?php echo sanitize($course['id']); ?>" id="addCourse_<?php echo sanitize($course['id']); ?>">
                <label class="form-check-label" for="addCourse_<?php echo sanitize($course['id']); ?>"><?php echo sanitize($course['title']); ?></label>
              </div>
              <?php endforeach; ?>
            </div>
            <input type="hidden" name="course_ids" id="addCourseIds">
          </div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label">Max Uses (0 = Unlimited)</label>
              <input type="number" class="form-control" name="max_uses" min="0" value="0">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Valid From</label>
              <input type="date" class="form-control" name="valid_from">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Valid Until</label>
              <input type="date" class="form-control" name="valid_until">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sc-primary">Add Coupon</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="editCouponModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Coupon</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="editCouponForm">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="editCouponId">
        <div class="modal-body">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Coupon Code</label>
              <input type="text" class="form-control text-uppercase" name="code" id="editCode" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Description</label>
              <input type="text" class="form-control" name="description" id="editDescription">
            </div>
          </div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label">Discount Type</label>
              <select class="form-select" name="discount_type" id="editDiscountType">
                <option value="percentage">Percentage (%)</option>
                <option value="fixed">Fixed Amount (₹)</option>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Discount Value</label>
              <input type="number" class="form-control" name="discount_value" id="editDiscountValue" min="0" step="0.01" required>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Min Amount</label>
              <input type="number" class="form-control" name="min_amount" id="editMinAmount" min="0" value="0">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Applies To</label>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="applies_to" value="all" id="editAppliesAll">
              <label class="form-check-label" for="editAppliesAll">All Courses</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="applies_to" value="specific" id="editAppliesSpecific">
              <label class="form-check-label" for="editAppliesSpecific">Specific Courses</label>
            </div>
          </div>
          <div class="mb-3" id="editCourseSelector" style="display:none;">
            <label class="form-label">Select Courses</label>
            <div class="border rounded p-2" style="max-height:150px; overflow-y:auto;">
              <?php foreach ($courses as $course): ?>
              <div class="form-check">
                <input class="form-check-input edit-course-check" type="checkbox" value="<?php echo sanitize($course['id']); ?>" id="editCourse_<?php echo sanitize($course['id']); ?>">
                <label class="form-check-label" for="editCourse_<?php echo sanitize($course['id']); ?>"><?php echo sanitize($course['title']); ?></label>
              </div>
              <?php endforeach; ?>
            </div>
            <input type="hidden" name="course_ids" id="editCourseIds">
          </div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label">Max Uses (0 = Unlimited)</label>
              <input type="number" class="form-control" name="max_uses" id="editMaxUses" min="0" value="0">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Valid From</label>
              <input type="date" class="form-control" name="valid_from" id="editValidFrom">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Valid Until</label>
              <input type="date" class="form-control" name="valid_until" id="editValidUntil">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" name="is_active" id="editIsActive">
              <option value="true">Active</option>
              <option value="false">Inactive</option>
            </select>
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

<div class="modal fade" id="usageModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Coupon Usage - <span id="usageCouponCode"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="usageLoading" class="text-center py-3">
          <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
        </div>
        <div id="usageEmpty" class="text-center py-3 text-muted" style="display:none;">
          <i class="fas fa-inbox fa-2x mb-2"></i>
          <p>No usage records found for this coupon.</p>
        </div>
        <div class="table-responsive" id="usageTableWrap" style="display:none;">
          <table class="table table-sm table-hover">
            <thead>
              <tr>
                <th>#</th>
                <th>User ID</th>
                <th>Course ID</th>
                <th>Discount Amount</th>
                <th>Used At</th>
              </tr>
            </thead>
            <tbody id="usageTableBody"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
var csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

document.querySelectorAll('input[name="applies_to"][id^="add"]').forEach(function(radio) {
  radio.addEventListener('change', function() {
    document.getElementById('addCourseSelector').style.display = this.value === 'specific' ? 'block' : 'none';
  });
});

document.querySelectorAll('input[name="applies_to"][id^="edit"]').forEach(function(radio) {
  radio.addEventListener('change', function() {
    document.getElementById('editCourseSelector').style.display = this.value === 'specific' ? 'block' : 'none';
  });
});

function collectCourseIds(prefix) {
  var ids = [];
  document.querySelectorAll('.' + prefix + '-course-check:checked').forEach(function(cb) {
    ids.push(cb.value);
  });
  return ids.join('|');
}

document.querySelectorAll('.edit-coupon-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    document.getElementById('editCouponId').value = this.dataset.id;
    document.getElementById('editCode').value = this.dataset.code;
    document.getElementById('editDescription').value = this.dataset.description;
    document.getElementById('editDiscountType').value = this.dataset.discount_type;
    document.getElementById('editDiscountValue').value = this.dataset.discount_value;
    document.getElementById('editMinAmount').value = this.dataset.min_amount;
    document.getElementById('editMaxUses').value = this.dataset.max_uses;
    document.getElementById('editIsActive').value = this.dataset.is_active;
    document.getElementById('editValidFrom').value = this.dataset.valid_from;
    document.getElementById('editValidUntil').value = this.dataset.valid_until;

    var appliesTo = this.dataset.applies_to;
    if (appliesTo === 'specific') {
      document.getElementById('editAppliesSpecific').checked = true;
      document.getElementById('editCourseSelector').style.display = 'block';
    } else {
      document.getElementById('editAppliesAll').checked = true;
      document.getElementById('editCourseSelector').style.display = 'none';
    }

    document.querySelectorAll('.edit-course-check').forEach(function(cb) { cb.checked = false; });
    var courseIds = (this.dataset.course_ids || '').split('|').map(function(s) { return s.trim(); });
    courseIds.forEach(function(cid) {
      var cb = document.getElementById('editCourse_' + cid);
      if (cb) cb.checked = true;
    });
  });
});

document.getElementById('addCouponForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var formData = new FormData(this);
  formData.set('course_ids', collectCourseIds('add'));
  fetch('/api/coupons', {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': csrfToken },
    body: formData
  })
  .then(function(r) { return r.json(); })
  .then(function(res) {
    if (res.success) {
      toastr.success(res.message || 'Coupon added');
      setTimeout(function() { location.reload(); }, 500);
    } else {
      toastr.error(res.message || 'Failed');
    }
  });
});

document.getElementById('editCouponForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var formData = new FormData(this);
  formData.set('course_ids', collectCourseIds('edit'));
  fetch('/api/coupons', {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': csrfToken },
    body: formData
  })
  .then(function(r) { return r.json(); })
  .then(function(res) {
    if (res.success) {
      toastr.success(res.message || 'Coupon updated');
      setTimeout(function() { location.reload(); }, 500);
    } else {
      toastr.error(res.message || 'Failed');
    }
  });
});

document.querySelectorAll('.delete-coupon-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var id = this.dataset.id;
    Swal.fire({
      title: 'Delete Coupon?',
      text: 'This action cannot be undone.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#c62828',
      confirmButtonText: 'Delete'
    }).then(function(result) {
      if (result.isConfirmed) {
        fetch('/api/coupons', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
          body: JSON.stringify({ action: 'delete', id: id, csrf_token: csrfToken })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
          if (res.success) {
            toastr.success('Coupon deleted');
            setTimeout(function() { location.reload(); }, 500);
          } else {
            toastr.error(res.message || 'Failed');
          }
        });
      }
    });
  });
});

document.querySelectorAll('.toggle-status-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var el = this;
    var id = el.dataset.id;
    var currentStatus = el.dataset.status;
    var newStatus = currentStatus === 'true' ? 'false' : 'true';
    fetch('/api/coupons', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
      body: JSON.stringify({ action: 'edit', id: id, is_active: newStatus, code: el.dataset.code, csrf_token: csrfToken })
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

document.querySelectorAll('.view-usage-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var couponId = this.dataset.id;
    var couponCode = this.dataset.code;
    document.getElementById('usageCouponCode').textContent = couponCode;
    document.getElementById('usageLoading').style.display = 'block';
    document.getElementById('usageEmpty').style.display = 'none';
    document.getElementById('usageTableWrap').style.display = 'none';
    document.getElementById('usageTableBody').innerHTML = '';

    var modal = new bootstrap.Modal(document.getElementById('usageModal'));
    modal.show();

    fetch('/api/coupons?action=usage&coupon_id=' + couponId)
    .then(function(r) { return r.json(); })
    .then(function(res) {
      document.getElementById('usageLoading').style.display = 'none';
      if (res.success && res.data && res.data.length > 0) {
        document.getElementById('usageTableWrap').style.display = 'block';
        var tbody = document.getElementById('usageTableBody');
        res.data.forEach(function(u, i) {
          var tr = document.createElement('tr');
          tr.innerHTML = '<td>' + (i + 1) + '</td>' +
            '<td>' + (u.user_id || '-') + '</td>' +
            '<td>' + (u.course_id || '-') + '</td>' +
            '<td>₹' + (u.discount_amount || '0') + '</td>' +
            '<td>' + (u.used_at || '-') + '</td>';
          tbody.appendChild(tr);
        });
      } else {
        document.getElementById('usageEmpty').style.display = 'block';
      }
    })
    .catch(function() {
      document.getElementById('usageLoading').style.display = 'none';
      document.getElementById('usageEmpty').style.display = 'block';
    });
  });
});

function saveTicker() {
  var btn = document.getElementById('saveTickerBtn');
  var enabled = document.getElementById('tickerToggle').checked ? 'true' : 'false';
  var text = document.getElementById('tickerTextInput').value.trim();

  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';

  var formData = new FormData();
  formData.append('action', 'save_settings');
  formData.append('ticker_enabled', enabled);
  formData.append('ticker_text', text);
  formData.append('csrf_token', csrfToken);

  fetch('/api/auth', { method: 'POST', body: formData })
  .then(function(r) { return r.json(); })
  .then(function(d) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-save me-1"></i>Save Ticker';
    if (d.success) {
      toastr.success('Ticker settings saved! Refresh the page to see changes.');
    } else {
      toastr.error(d.message || 'Failed to save');
    }
  })
  .catch(function() {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-save me-1"></i>Save Ticker';
    toastr.error('Network error');
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
