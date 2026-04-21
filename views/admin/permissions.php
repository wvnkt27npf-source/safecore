<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('admin.permissions');

$permissions = $db->getAll('permissions');

$roles = ['admin', 'instructor', 'student'];
$modulesList = ['dashboard', 'courses', 'exams', 'certificates', 'live_classes', 'payments', 'admissions', 'reports', 'settings', 'students', 'permissions'];
$permTypes = ['can_view', 'can_create', 'can_edit', 'can_delete'];

$moduleIcons = [
    'dashboard' => 'fas fa-tachometer-alt',
    'courses' => 'fas fa-book',
    'exams' => 'fas fa-file-alt',
    'certificates' => 'fas fa-certificate',
    'live_classes' => 'fas fa-video',
    'payments' => 'fas fa-credit-card',
    'admissions' => 'fas fa-user-graduate',
    'reports' => 'fas fa-chart-bar',
    'settings' => 'fas fa-cog',
    'students' => 'fas fa-users',
    'permissions' => 'fas fa-key',
];

$moduleDescriptions = [
    'dashboard' => 'Main dashboard and overview',
    'courses' => 'Course management and content',
    'exams' => 'Exam creation and grading',
    'certificates' => 'Certificate generation',
    'live_classes' => 'Live meeting rooms',
    'payments' => 'Payment processing and history',
    'admissions' => 'Student admission management',
    'reports' => 'Analytics and reports',
    'settings' => 'System configuration',
    'students' => 'Student management',
    'permissions' => 'Role permissions setup',
];

$roleIcons = [
    'admin' => 'fas fa-shield-alt',
    'instructor' => 'fas fa-chalkboard-teacher',
    'student' => 'fas fa-user-graduate',
];

$roleColors = [
    'admin' => 'danger',
    'instructor' => 'primary',
    'student' => 'success',
];

$permMap = [];
foreach ($permissions as $p) {
    $permMap[$p['role'] ?? ''][$p['module'] ?? ''] = $p;
}

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="mb-1"><i class="fas fa-key me-2"></i><?php echo sanitize($lang->get('admin.permissions')); ?></h4>
    <p class="text-muted small mb-0">Manage what each role can access across different modules</p>
  </div>
  <div class="d-flex gap-2">
    <button class="btn btn-outline-secondary btn-sm" onclick="resetToDefaults()">
      <i class="fas fa-undo me-1"></i>Reset Defaults
    </button>
    <button class="btn btn-primary" onclick="savePermissions()" id="savePermBtn">
      <i class="fas fa-save me-1"></i><?php echo sanitize($lang->get('common.save')); ?>
    </button>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center py-3">
      <div class="card-body py-2">
        <div class="d-flex align-items-center justify-content-center gap-2">
          <i class="fas fa-users-cog text-primary"></i>
          <span class="fw-bold"><?php echo count($roles); ?> Roles</span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center py-3">
      <div class="card-body py-2">
        <div class="d-flex align-items-center justify-content-center gap-2">
          <i class="fas fa-puzzle-piece text-success"></i>
          <span class="fw-bold"><?php echo count($modulesList); ?> Modules</span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center py-3">
      <div class="card-body py-2">
        <div class="d-flex align-items-center justify-content-center gap-2">
          <i class="fas fa-sliders-h text-warning"></i>
          <span class="fw-bold"><?php echo count($roles) * count($modulesList) * count($permTypes); ?> Controls</span>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-header bg-white border-bottom-0 pt-3 pb-0">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <span class="text-muted small">Quick Setup Presets</span>
    </div>
    <div class="d-flex gap-2 flex-wrap pb-3">
      <button class="btn btn-sm btn-outline-danger" onclick="applyPreset('admin', 'full')">
        <i class="fas fa-shield-alt me-1"></i>Admin: Full Access
      </button>
      <button class="btn btn-sm btn-outline-primary" onclick="applyPreset('instructor', 'teach')">
        <i class="fas fa-chalkboard-teacher me-1"></i>Instructor: Teaching
      </button>
      <button class="btn btn-sm btn-outline-success" onclick="applyPreset('student', 'learn')">
        <i class="fas fa-user-graduate me-1"></i>Student: Learning Only
      </button>
      <button class="btn btn-sm btn-outline-secondary" onclick="applyPreset('all', 'viewonly')">
        <i class="fas fa-eye me-1"></i>All: View Only
      </button>
    </div>
  </div>
</div>

<form id="permissionsForm">
  <?php echo csrf_field(); ?>

  <ul class="nav nav-tabs mb-0" id="roleTabs" role="tablist">
    <?php foreach ($roles as $ri => $role): ?>
    <li class="nav-item" role="presentation">
      <button class="nav-link <?php echo $ri === 0 ? 'active' : ''; ?> d-flex align-items-center gap-2" id="tab-<?php echo $role; ?>" data-bs-toggle="tab" data-bs-target="#pane-<?php echo $role; ?>" type="button" role="tab">
        <i class="<?php echo $roleIcons[$role]; ?> text-<?php echo $roleColors[$role]; ?>"></i>
        <span><?php echo ucfirst($role); ?></span>
        <span class="badge bg-<?php echo $roleColors[$role]; ?> bg-opacity-25 text-<?php echo $roleColors[$role]; ?> perm-count" id="count-<?php echo $role; ?>">0</span>
      </button>
    </li>
    <?php endforeach; ?>
  </ul>

  <div class="tab-content">
    <?php foreach ($roles as $ri => $role): ?>
    <div class="tab-pane fade <?php echo $ri === 0 ? 'show active' : ''; ?>" id="pane-<?php echo $role; ?>" role="tabpanel">
      <div class="card border-0 shadow-sm border-top-0" style="border-top-left-radius:0;border-top-right-radius:0;">
        <div class="card-body p-0">
          <div class="d-flex align-items-center justify-content-between px-3 py-2 bg-<?php echo $roleColors[$role]; ?> bg-opacity-10 border-bottom">
            <div class="d-flex align-items-center gap-2">
              <i class="<?php echo $roleIcons[$role]; ?> text-<?php echo $roleColors[$role]; ?>"></i>
              <strong class="text-<?php echo $roleColors[$role]; ?>"><?php echo ucfirst($role); ?> Role</strong>
            </div>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-sm btn-outline-<?php echo $roleColors[$role]; ?>" onclick="toggleAll('<?php echo $role; ?>', true)">
                <i class="fas fa-check-double me-1"></i>Select All
              </button>
              <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleAll('<?php echo $role; ?>', false)">
                <i class="fas fa-times me-1"></i>Deselect All
              </button>
            </div>
          </div>

          <?php foreach ($modulesList as $mi => $mod): ?>
            <?php $perm = $permMap[$role][$mod] ?? []; ?>
            <div class="px-3 py-3 <?php echo $mi < count($modulesList) - 1 ? 'border-bottom' : ''; ?> perm-module-row" data-role="<?php echo $role; ?>" data-module="<?php echo $mod; ?>">
              <div class="row align-items-center">
                <div class="col-md-4 col-lg-3">
                  <div class="d-flex align-items-center gap-2">
                    <div class="rounded bg-light d-flex align-items-center justify-content-center" style="width:36px;height:36px;min-width:36px;">
                      <i class="<?php echo $moduleIcons[$mod] ?? 'fas fa-cube'; ?> text-muted"></i>
                    </div>
                    <div>
                      <div class="fw-semibold"><?php echo ucfirst(str_replace('_', ' ', $mod)); ?></div>
                      <div class="text-muted" style="font-size:0.75rem;"><?php echo $moduleDescriptions[$mod] ?? ''; ?></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-8 col-lg-9">
                  <div class="d-flex gap-3 flex-wrap justify-content-end justify-content-md-start mt-2 mt-md-0">
                    <?php foreach ($permTypes as $pt):
                      $checked = (($perm[$pt] ?? 'false') === 'true');
                      $ptLabel = ucfirst(str_replace('can_', '', $pt));
                      $ptIcon = $pt === 'can_view' ? 'fa-eye' : ($pt === 'can_create' ? 'fa-plus' : ($pt === 'can_edit' ? 'fa-pen' : 'fa-trash'));
                      $ptColor = $pt === 'can_delete' ? 'danger' : ($pt === 'can_create' ? 'success' : ($pt === 'can_edit' ? 'warning' : 'info'));
                    ?>
                    <div class="perm-toggle-wrap">
                      <label class="perm-toggle <?php echo $checked ? 'active' : ''; ?>" title="<?php echo $ptLabel; ?>">
                        <input type="checkbox" class="perm-checkbox" name="perm[<?php echo $role; ?>][<?php echo $mod; ?>][<?php echo $pt; ?>]" value="true" <?php echo $checked ? 'checked' : ''; ?> onchange="this.parentElement.classList.toggle('active', this.checked); updateCounts();">
                        <i class="fas <?php echo $ptIcon; ?> me-1"></i>
                        <span><?php echo $ptLabel; ?></span>
                      </label>
                    </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</form>

<div class="d-flex justify-content-end mt-3 mb-4">
  <button class="btn btn-primary btn-lg" onclick="savePermissions()" id="savePermBtnBottom">
    <i class="fas fa-save me-1"></i>Save All Permissions
  </button>
</div>

<style>
.perm-toggle-wrap {
  min-width: 100px;
}
.perm-toggle {
  display: inline-flex;
  align-items: center;
  padding: 6px 14px;
  border-radius: 20px;
  border: 1.5px solid #dee2e6;
  background: #f8f9fa;
  cursor: pointer;
  font-size: 0.82rem;
  transition: all 0.2s;
  user-select: none;
  white-space: nowrap;
}
.perm-toggle input[type="checkbox"] {
  display: none;
}
.perm-toggle:hover {
  border-color: #adb5bd;
  background: #e9ecef;
}
.perm-toggle.active {
  background: #e8f4fd;
  border-color: #0d6efd;
  color: #0d6efd;
}
.perm-toggle.active i {
  color: #0d6efd;
}
.perm-module-row:hover {
  background: #fafbfc;
}
#roleTabs .nav-link {
  border-radius: 0.5rem 0.5rem 0 0;
  font-weight: 500;
}
#roleTabs .nav-link.active {
  font-weight: 600;
}
.perm-count {
  font-size: 0.7rem;
  min-width: 20px;
}
</style>

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function updateCounts() {
  ['admin','instructor','student'].forEach(function(role) {
    var count = document.querySelectorAll('#pane-' + role + ' .perm-checkbox:checked').length;
    var total = document.querySelectorAll('#pane-' + role + ' .perm-checkbox').length;
    document.getElementById('count-' + role).textContent = count + '/' + total;
  });
}

function toggleAll(role, checked) {
  document.querySelectorAll('#pane-' + role + ' .perm-checkbox').forEach(function(cb) {
    cb.checked = checked;
    cb.parentElement.classList.toggle('active', checked);
  });
  updateCounts();
}

function applyPreset(target, preset) {
  if (preset === 'full' && target === 'admin') {
    toggleAll('admin', true);
    toastr.info('Admin set to Full Access - click Save to apply');
  } else if (preset === 'teach' && target === 'instructor') {
    toggleAll('instructor', false);
    var teachModules = ['dashboard','courses','exams','certificates','live_classes','students','reports'];
    teachModules.forEach(function(mod) {
      var row = document.querySelector('#pane-instructor .perm-module-row[data-module="' + mod + '"]');
      if (row) {
        row.querySelectorAll('.perm-checkbox').forEach(function(cb) {
          if (mod === 'students' || mod === 'reports') {
            if (cb.name.indexOf('can_view') > -1) {
              cb.checked = true;
              cb.parentElement.classList.add('active');
            }
          } else {
            cb.checked = true;
            cb.parentElement.classList.add('active');
          }
        });
      }
    });
    updateCounts();
    toastr.info('Instructor set to Teaching preset - click Save to apply');
  } else if (preset === 'learn' && target === 'student') {
    toggleAll('student', false);
    var learnModules = ['dashboard','courses','exams','certificates','live_classes'];
    learnModules.forEach(function(mod) {
      var row = document.querySelector('#pane-student .perm-module-row[data-module="' + mod + '"]');
      if (row) {
        row.querySelectorAll('.perm-checkbox').forEach(function(cb) {
          if (cb.name.indexOf('can_view') > -1) {
            cb.checked = true;
            cb.parentElement.classList.add('active');
          }
        });
      }
    });
    updateCounts();
    toastr.info('Student set to Learning Only - click Save to apply');
  } else if (preset === 'viewonly' && target === 'all') {
    ['admin','instructor','student'].forEach(function(role) {
      document.querySelectorAll('#pane-' + role + ' .perm-checkbox').forEach(function(cb) {
        var isView = cb.name.indexOf('can_view') > -1;
        cb.checked = isView;
        cb.parentElement.classList.toggle('active', isView);
      });
    });
    updateCounts();
    toastr.info('All roles set to View Only - click Save to apply');
  }
}

function resetToDefaults() {
  if (!confirm('Reset all permissions to defaults?\n\nAdmin = Full Access (all permissions)\nInstructor = Teaching (courses, exams, certificates, live classes + view students/reports)\nStudent = Learning (view courses, exams, certificates, live classes)')) return;
  applyPreset('admin', 'full');
  applyPreset('instructor', 'teach');
  applyPreset('student', 'learn');
  toastr.info('Defaults applied - click Save to apply');
}

function savePermissions() {
  var form = document.getElementById('permissionsForm');
  var formData = new FormData(form);
  var permissions = {};

  ['admin','instructor','student'].forEach(function(role) {
    permissions[role] = {};
    var modules = <?php echo json_encode($modulesList); ?>;
    modules.forEach(function(mod) {
      permissions[role][mod] = {};
      ['can_view','can_create','can_edit','can_delete'].forEach(function(pt) {
        var cb = form.querySelector('input[name="perm[' + role + '][' + mod + '][' + pt + ']"]');
        permissions[role][mod][pt] = cb && cb.checked ? 'true' : 'false';
      });
    });
  });

  var saveBtn = document.getElementById('savePermBtn');
  var saveBtnBottom = document.getElementById('savePermBtnBottom');
  if (saveBtn) { saveBtn.disabled = true; saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...'; }
  if (saveBtnBottom) { saveBtnBottom.disabled = true; saveBtnBottom.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...'; }

  fetch('/api/auth', {
    method: 'POST',
    headers: {'Content-Type':'application/json','X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action:'save_permissions', permissions: permissions, csrf_token: csrfToken})
  }).then(function(r) { return r.json(); }).then(function(d) {
    if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<i class="fas fa-save me-1"></i>Save'; }
    if (saveBtnBottom) { saveBtnBottom.disabled = false; saveBtnBottom.innerHTML = '<i class="fas fa-save me-1"></i>Save All Permissions'; }
    if(d.success) {
      toastr.success(d.message||'Permissions saved successfully');
    } else {
      toastr.error(d.message||'Error saving permissions');
    }
  }).catch(function(e) {
    if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<i class="fas fa-save me-1"></i>Save'; }
    if (saveBtnBottom) { saveBtnBottom.disabled = false; saveBtnBottom.innerHTML = '<i class="fas fa-save me-1"></i>Save All Permissions'; }
    toastr.error('Network error saving permissions');
  });
}

updateCounts();
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
