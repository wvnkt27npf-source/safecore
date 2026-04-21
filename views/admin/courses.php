<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('admin.manage_courses');

global $wingAcademicLabel, $wingVocationalLabel;

$courses = $db->getAll('courses');
$profiles = $db->getAll('profiles');
$instructorMap = [];
foreach ($profiles as $p) {
    $instructorMap[$p['user_id'] ?? ''] = $p['name'] ?? '';
}

$enrollments = $db->getAll('enrollments');
$enrollCountMap = [];
$enrollDetailsMap = [];
foreach ($enrollments as $e) {
    $cid = $e['course_id'] ?? '';
    if (!isset($enrollCountMap[$cid])) $enrollCountMap[$cid] = 0;
    $enrollCountMap[$cid]++;
    $studentName = $instructorMap[$e['user_id'] ?? ''] ?? ($e['user_id'] ?? 'Unknown');
    $enrollDetailsMap[$cid][] = [
        'name' => $studentName,
        'status' => $e['status'] ?? '',
        'payment' => $e['payment_status'] ?? '',
        'enrolled_at' => $e['enrolled_at'] ?? ''
    ];
}

$modules = $db->getAll('modules');
$moduleCountMap = [];
$moduleDetailsMap = [];
foreach ($modules as $m) {
    $cid = $m['course_id'] ?? '';
    if (!isset($moduleCountMap[$cid])) $moduleCountMap[$cid] = 0;
    $moduleCountMap[$cid]++;
    $moduleDetailsMap[$cid][] = [
        'title' => $m['title'] ?? 'Untitled',
        'order' => $m['order_index'] ?? '0'
    ];
}

$payments = $db->getAll('payments');
$totalRevenue = 0;
foreach ($payments as $p) {
    if (($p['status'] ?? '') === 'completed') {
        $totalRevenue += (float)($p['amount'] ?? 0);
    }
}

$totalCourses = count($courses);
$activeCourses = count(array_filter($courses, fn($c) => ($c['is_active'] ?? '') === 'true'));
$totalEnrollments = count($enrollments);
$academicCount = count(array_filter($courses, fn($c) => ($c['wing'] ?? '') === 'academic'));
$vocationalCount = count(array_filter($courses, fn($c) => ($c['wing'] ?? '') === 'vocational'));
$tradeValidationCount = count(array_filter($courses, fn($c) => ($c['wing'] ?? '') === 'trade_validation'));
$onlineCount = count(array_filter($courses, fn($c) => ($c['mode'] ?? '') === 'online'));
$offlineCount = count(array_filter($courses, fn($c) => ($c['mode'] ?? '') === 'offline'));
$hybridCount = count(array_filter($courses, fn($c) => ($c['mode'] ?? '') === 'hybrid'));
$featuredCount = count(array_filter($courses, fn($c) => ($c['is_featured'] ?? '') === 'true'));

ob_start();
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <h4 class="mb-0"><i class="fas fa-book me-2"></i><?php echo sanitize($lang->get('admin.manage_courses')); ?></h4>
  <button class="btn btn-sc-primary btn-sm btn-md-normal" data-bs-toggle="modal" data-bs-target="#courseModal" onclick="resetCourseForm()">
    <i class="fas fa-plus me-1"></i><?php echo sanitize($lang->get('admin.add_course')); ?>
  </button>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-3 col-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body p-3 d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;background:rgba(var(--sc-primary-rgb),0.1);">
          <i class="fas fa-book-open fs-5" style="color:var(--sc-primary);"></i>
        </div>
        <div>
          <div class="fs-3 fw-bold" style="color:var(--sc-primary);"><?php echo $totalCourses; ?></div>
          <div class="text-muted small">Total Courses</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body p-3 d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;background:rgba(40,167,69,0.1);">
          <i class="fas fa-check-circle fs-5 text-success"></i>
        </div>
        <div>
          <div class="fs-3 fw-bold text-success"><?php echo $activeCourses; ?></div>
          <div class="text-muted small">Active Courses</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body p-3 d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;background:rgba(255,165,0,0.1);">
          <i class="fas fa-user-graduate fs-5 text-warning"></i>
        </div>
        <div>
          <div class="fs-3 fw-bold text-warning"><?php echo $totalEnrollments; ?></div>
          <div class="text-muted small">Enrollments</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body p-3 d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;background:rgba(0,123,255,0.1);">
          <i class="fas fa-indian-rupee-sign fs-5 text-info"></i>
        </div>
        <div>
          <div class="fs-3 fw-bold text-info"><?php echo formatCurrency($totalRevenue); ?></div>
          <div class="text-muted small">Revenue</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-4 align-items-center">
  <span class="text-muted small fw-semibold me-1"><i class="fas fa-layer-group me-1"></i>Wing:</span>
  <span class="badge rounded-pill" style="background:var(--sc-primary);"><i class="fas fa-university me-1"></i><?php echo sanitize($wingAcademicLabel); ?>: <?php echo $academicCount; ?></span>
  <span class="badge rounded-pill bg-warning text-dark"><i class="fas fa-hard-hat me-1"></i><?php echo sanitize($wingVocationalLabel); ?>: <?php echo $vocationalCount; ?></span>
  <?php if ($tradeValidationCount > 0): ?>
  <span class="badge rounded-pill" style="background:#1565c0;"><i class="fas fa-tools me-1"></i>Trade Validation: <?php echo $tradeValidationCount; ?></span>
  <?php endif; ?>
  <button class="btn btn-sm btn-outline-secondary rounded-pill ms-1" style="font-size:0.7rem;padding:2px 8px;" onclick="openWingRenameModal()" title="Rename Wings"><i class="fas fa-pen me-1"></i>Rename</button>
  <span class="text-muted mx-2">|</span>
  <span class="text-muted small fw-semibold me-1"><i class="fas fa-signal me-1"></i>Mode:</span>
  <span class="badge rounded-pill bg-success"><i class="fas fa-wifi me-1"></i>Online: <?php echo $onlineCount; ?></span>
  <span class="badge rounded-pill bg-primary"><i class="fas fa-building me-1"></i>Offline: <?php echo $offlineCount; ?></span>
  <span class="badge rounded-pill bg-info text-dark"><i class="fas fa-arrows-alt-h me-1"></i>Hybrid: <?php echo $hybridCount; ?></span>
  <?php if ($featuredCount > 0): ?>
  <span class="text-muted mx-2">|</span>
  <span class="badge rounded-pill bg-warning text-dark"><i class="fas fa-star me-1"></i>Featured: <?php echo $featuredCount; ?></span>
  <?php endif; ?>
</div>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3 px-3 px-md-4">
    <div class="d-flex flex-wrap gap-2 align-items-center">
      <span class="fw-semibold small text-muted me-2">Filter Wing:</span>
      <button class="btn btn-sm btn-outline-primary active sc-filter-btn" data-filter-col="3" data-filter-val="" onclick="filterTable(this, 3, '')">All</button>
      <button class="btn btn-sm btn-outline-primary sc-filter-btn" data-filter-col="3" data-filter-val="<?php echo sanitize($wingAcademicLabel); ?>" onclick="filterTable(this, 3, '<?php echo sanitize($wingAcademicLabel); ?>')"><i class="fas fa-university me-1 d-none d-sm-inline"></i><?php echo sanitize($wingAcademicLabel); ?></button>
      <button class="btn btn-sm btn-outline-primary sc-filter-btn" data-filter-col="3" data-filter-val="<?php echo sanitize($wingVocationalLabel); ?>" onclick="filterTable(this, 3, '<?php echo sanitize($wingVocationalLabel); ?>')"><i class="fas fa-hard-hat me-1 d-none d-sm-inline"></i><?php echo sanitize($wingVocationalLabel); ?></button>
      <button class="btn btn-sm sc-filter-btn" style="color:#1565c0;border:1px solid #1565c0;" data-filter-col="3" data-filter-val="Trade Validation" onclick="filterTable(this, 3, 'Trade Validation')"><i class="fas fa-tools me-1 d-none d-sm-inline"></i>Trade Validation</button>

      <span class="text-muted mx-2 d-none d-md-inline">|</span>
      <span class="fw-semibold small text-muted me-2">Mode:</span>
      <button class="btn btn-sm btn-outline-success active sc-mode-btn" data-filter-col="4" data-filter-val="" onclick="filterTable(this, 4, '')">All</button>
      <button class="btn btn-sm btn-outline-success sc-mode-btn" data-filter-col="4" data-filter-val="Online" onclick="filterTable(this, 4, 'Online')">Online</button>
      <button class="btn btn-sm btn-outline-success sc-mode-btn" data-filter-col="4" data-filter-val="Offline" onclick="filterTable(this, 4, 'Offline')">Offline</button>
      <button class="btn btn-sm btn-outline-success sc-mode-btn" data-filter-col="4" data-filter-val="Hybrid" onclick="filterTable(this, 4, 'Hybrid')">Hybrid</button>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
    <table class="table table-hover w-100" id="coursesTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Image</th>
          <th><?php echo sanitize($lang->get('courses.course_detail')); ?></th>
          <th><?php echo sanitize($lang->get('courses.wing')); ?></th>
          <th><?php echo sanitize($lang->get('courses.mode')); ?></th>
          <th><?php echo sanitize($lang->get('courses.duration')); ?></th>
          <th><?php echo sanitize($lang->get('courses.fees')); ?></th>
          <th><i class="fas fa-users me-1"></i>Students</th>
          <th><i class="fas fa-cubes me-1"></i>Modules</th>
          <th><?php echo sanitize($lang->get('courses.instructor')); ?></th>
          <th><?php echo sanitize($lang->get('common.status')); ?></th>
          <th><?php echo sanitize($lang->get('common.actions')); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php $idx = 1; foreach ($courses as $c):
          $cId = $c['id'] ?? '';
          $studentCount = $enrollCountMap[$cId] ?? 0;
          $modCount = $moduleCountMap[$cId] ?? 0;
          $wingBadge = match($c['wing'] ?? '') {
            'academic'         => '<span class="badge" style="background:var(--sc-primary);"><i class="fas fa-university me-1"></i>' . sanitize($wingAcademicLabel) . '</span>',
            'trade_validation' => '<span class="badge" style="background:#1565c0;"><i class="fas fa-tools me-1"></i>Trade Validation</span>',
            default            => '<span class="badge bg-warning text-dark"><i class="fas fa-hard-hat me-1"></i>' . sanitize($wingVocationalLabel) . '</span>',
          };
          $modeBadges = ['online' => 'bg-success', 'offline' => 'bg-primary', 'hybrid' => 'bg-info text-dark'];
          $modeClass = $modeBadges[$c['mode'] ?? ''] ?? 'bg-secondary';
          $modeLabel = ucfirst($c['mode'] ?? '');
        ?>
          <tr>
            <td><?php echo $idx++; ?></td>
            <td>
              <?php if (!empty($c['thumbnail_url'])): ?>
                <img src="<?php echo sanitize($c['thumbnail_url']); ?>" class="rounded" style="width:48px;height:48px;object-fit:cover;" alt="">
              <?php else: ?>
                <div class="rounded d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:var(--sc-gradient-primary);">
                  <i class="fas fa-book-open text-white"></i>
                </div>
              <?php endif; ?>
            </td>
            <td>
              <div class="fw-semibold"><?php echo sanitize($c['title'] ?? ''); ?></div>
              <?php if (($c['is_featured'] ?? '') === 'true'): ?>
                <span class="badge bg-warning text-dark" style="font-size:0.65rem;"><i class="fas fa-star me-1"></i>Featured</span>
              <?php endif; ?>
            </td>
            <td><?php echo $wingBadge; ?></td>
            <td>
              <span class="badge <?php echo $modeClass; ?>"><?php echo sanitize($modeLabel); ?></span>
              <?php if (!empty($c['venue']) && in_array($c['mode'] ?? '', ['offline', 'hybrid'])): ?>
                <div class="text-muted small mt-1" style="font-size:0.7rem;"><i class="fas fa-map-marker-alt me-1"></i><?php echo sanitize($c['venue']); ?></div>
              <?php endif; ?>
            </td>
            <td><?php echo sanitize($c['duration'] ?? ''); ?></td>
            <td class="fw-semibold"><?php echo formatCurrency((float)($c['fees'] ?? 0)); ?></td>
            <td>
              <button type="button" class="btn btn-sm btn-outline-primary border rounded-pill px-2 py-1" style="font-size:0.78rem;" onclick='showStudents(<?php echo json_encode(sanitize($c["title"] ?? "")); ?>, <?php echo json_encode($enrollDetailsMap[$c["id"]] ?? [], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                <i class="fas fa-users me-1"></i><?php echo $studentCount; ?>
              </button>
            </td>
            <td>
              <button type="button" class="btn btn-sm btn-outline-info border rounded-pill px-2 py-1" style="font-size:0.78rem;" onclick='showModules(<?php echo json_encode(sanitize($c["title"] ?? "")); ?>, <?php echo json_encode($moduleDetailsMap[$c["id"]] ?? [], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                <i class="fas fa-cubes me-1"></i><?php echo $modCount; ?>
              </button>
            </td>
            <td><?php echo sanitize($instructorMap[$c['instructor_id'] ?? ''] ?? '-'); ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="form-check form-switch mb-0">
                  <input class="form-check-input" type="checkbox" <?php echo ($c['is_active'] ?? 'true') === 'true' ? 'checked' : ''; ?> onchange="toggleCourseStatus('<?php echo sanitize($c['id']); ?>', this.checked)">
                </div>
                <span class="badge <?php echo ($c['is_active'] ?? 'true') === 'true' ? 'bg-success' : 'bg-secondary'; ?>" style="font-size:0.65rem;"><?php echo ($c['is_active'] ?? 'true') === 'true' ? 'Active' : 'Inactive'; ?></span>
              </div>
            </td>
            <td>
              <div class="btn-group btn-group-sm">
                <button class="btn btn-outline-primary" onclick="editCourse('<?php echo sanitize($c['id']); ?>')" title="Edit"><i class="fas fa-edit"></i></button>
                <button class="btn btn-outline-success" onclick="duplicateCourse('<?php echo sanitize($c['id']); ?>')" title="Duplicate"><i class="fas fa-copy"></i></button>
                <button class="btn btn-outline-danger" onclick="deleteCourse('<?php echo sanitize($c['id']); ?>')" title="Delete"><i class="fas fa-trash"></i></button>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div class="modal fade" id="courseModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-fullscreen-sm-down">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="courseModalTitle"><?php echo sanitize($lang->get('admin.add_course')); ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="courseForm" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="create" id="courseAction">
        <input type="hidden" name="id" id="courseId">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-12">
              <label class="form-label"><?php echo sanitize($lang->get('courses.course_detail')); ?></label>
              <input type="text" class="form-control" name="title" id="courseTitle" required>
            </div>
            <div class="col-md-12">
              <label class="form-label"><?php echo sanitize($lang->get('courses.description')); ?></label>
              <textarea class="form-control" name="description" id="courseDesc" rows="3"></textarea>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?php echo sanitize($lang->get('courses.wing')); ?></label>
              <select class="form-select" name="wing" id="courseWing">
                <option value="academic"><?php echo sanitize($wingAcademicLabel); ?></option>
                <option value="vocational"><?php echo sanitize($wingVocationalLabel); ?></option>
                <option value="trade_validation">Trade Validation</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?php echo sanitize($lang->get('courses.mode')); ?></label>
              <select class="form-select" name="mode" id="courseMode">
                <option value="online"><?php echo sanitize($lang->get('courses.online')); ?></option>
                <option value="offline"><?php echo sanitize($lang->get('courses.offline')); ?></option>
                <option value="hybrid"><?php echo sanitize($lang->get('courses.hybrid')); ?></option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?php echo sanitize($lang->get('courses.duration')); ?></label>
              <input type="text" class="form-control" name="duration" id="courseDuration">
            </div>
            <div class="col-md-4">
              <label class="form-label"><?php echo sanitize($lang->get('courses.fees')); ?></label>
              <input type="number" class="form-control" name="fees" id="courseFees" step="0.01">
            </div>
            <div class="col-md-4">
              <label class="form-label"><?php echo sanitize($lang->get('courses.eligibility')); ?></label>
              <input type="text" class="form-control" name="eligibility" id="courseEligibility">
            </div>
            <div class="col-md-4">
              <label class="form-label"><?php echo sanitize($lang->get('common.status')); ?></label>
              <select class="form-select" name="is_active" id="courseActive">
                <option value="true">Active</option>
                <option value="false">Inactive</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?php echo sanitize($lang->get('courses.featured')); ?></label>
              <select class="form-select" name="is_featured" id="courseFeatured">
                <option value="false"><?php echo sanitize($lang->get('common.no')); ?></option>
                <option value="true"><?php echo sanitize($lang->get('common.yes')); ?></option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?php echo sanitize($lang->get('courses.instructor')); ?></label>
              <select class="form-select" name="instructor_id" id="courseInstructor">
                <option value=""><?php echo sanitize($lang->get('common.select')); ?></option>
                <?php
                  $instructors = $db->where('user_roles', 'role', 'instructor');
                  foreach ($instructors as $inst):
                    $instProfile = $db->where('profiles', 'user_id', $inst['user_id']);
                    $instName = !empty($instProfile) ? $instProfile[0]['name'] : $inst['user_id'];
                ?>
                  <option value="<?php echo sanitize($inst['user_id']); ?>"><?php echo sanitize($instName); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-12" id="courseVenueWrap" style="display:none;">
              <label class="form-label"><i class="fas fa-map-marker-alt me-1"></i>Venue / Location</label>
              <input type="text" class="form-control" name="venue" id="courseVenue" placeholder="e.g. Safety Council Training Center, Mumbai">
              <div class="form-text">Required for offline/hybrid courses. Enter the training venue address.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?php echo sanitize($lang->get('courses.thumbnail')); ?></label>
              <input type="file" class="form-control" name="thumbnail" id="courseThumbnail" accept="image/*">
            </div>
            <div class="col-12" id="currentThumbWrap" style="display:none;">
              <label class="form-label small text-muted">Current Thumbnail:</label>
              <div>
                <img id="currentThumbImg" src="" class="rounded border" style="max-height:100px;max-width:200px;">
              </div>
            </div>
            <div class="col-12"><hr class="my-2"><label class="form-label fw-semibold"><i class="fas fa-search me-1"></i>SEO Settings <span class="text-muted fw-normal">(Optional)</span></label></div>
            <div class="col-md-12">
              <label class="form-label">SEO Title</label>
              <input type="text" class="form-control" name="seo_title" id="courseSeoTitle" placeholder="Custom title for search engines (leave blank to use course title)">
            </div>
            <div class="col-md-12">
              <label class="form-label">SEO Description</label>
              <textarea class="form-control" name="seo_description" id="courseSeoDesc" rows="2" placeholder="Custom description for search engines (leave blank to use course description)"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo sanitize($lang->get('common.cancel')); ?></button>
          <button type="submit" class="btn btn-sc-primary"><?php echo sanitize($lang->get('common.save')); ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="detailListModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title" id="detailListTitle"></h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-0" id="detailListBody"></div>
    </div>
  </div>
</div>

<div class="modal fade" id="wingRenameModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title"><i class="fas fa-pen me-2"></i>Rename Wings</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label fw-semibold"><i class="fas fa-university me-1 text-primary"></i>Wing 1 (Academic)</label>
          <input type="text" class="form-control" id="wingAcademicInput" value="<?php echo sanitize($wingAcademicLabel); ?>" placeholder="e.g. Academic">
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold"><i class="fas fa-hard-hat me-1 text-warning"></i>Wing 2 (Vocational)</label>
          <input type="text" class="form-control" id="wingVocationalInput" value="<?php echo sanitize($wingVocationalLabel); ?>" placeholder="e.g. Vocational">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-sc-primary btn-sm" onclick="saveWingNames()"><i class="fas fa-save me-1"></i>Save</button>
      </div>
    </div>
  </div>
</div>

<script>
var coursesDataTable;

document.addEventListener('DOMContentLoaded', function() {
  coursesDataTable = $('#coursesTable').DataTable({
    responsive: true,
    dom: 'Bfrtip',
    buttons: ['csv', 'excel', 'print'],
    order: [[0, 'asc']],
    pageLength: 25,
    columnDefs: [
      { orderable: false, targets: [1, 11] }
    ]
  });
});

var csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function filterTable(btn, colIdx, val) {
  var groupClass = colIdx === 3 ? 'sc-filter-btn' : 'sc-mode-btn';
  document.querySelectorAll('.' + groupClass).forEach(function(b) { b.classList.remove('active'); });
  btn.classList.add('active');
  coursesDataTable.column(colIdx).search(val).draw();
}

function toggleVenueField() {
  var mode = document.getElementById('courseMode').value;
  var wrap = document.getElementById('courseVenueWrap');
  wrap.style.display = (mode === 'offline' || mode === 'hybrid') ? 'block' : 'none';
}
document.getElementById('courseMode').addEventListener('change', toggleVenueField);

function resetCourseForm() {
  document.getElementById('courseForm').reset();
  document.getElementById('courseAction').value = 'create';
  document.getElementById('courseId').value = '';
  document.getElementById('courseModalTitle').textContent = '<?php echo sanitize($lang->get('admin.add_course')); ?>';
  document.getElementById('currentThumbWrap').style.display = 'none';
  document.getElementById('courseActive').value = 'true';
  document.getElementById('courseVenue').value = '';
  document.getElementById('courseSeoTitle').value = '';
  document.getElementById('courseSeoDesc').value = '';
  toggleVenueField();
}

function editCourse(id) {
  fetch('/api/courses?action=get&id=' + id, {headers:{'X-CSRF-TOKEN':csrfToken}})
    .then(function(r) { return r.json(); }).then(function(d) {
      if (d.success && d.data) {
        var c = d.data;
        document.getElementById('courseAction').value = 'update';
        document.getElementById('courseId').value = c.id;
        document.getElementById('courseTitle').value = c.title || '';
        document.getElementById('courseDesc').value = c.description || '';
        document.getElementById('courseWing').value = c.wing || 'academic';
        document.getElementById('courseMode').value = c.mode || 'online';
        document.getElementById('courseDuration').value = c.duration || '';
        document.getElementById('courseFees').value = c.fees || '';
        document.getElementById('courseEligibility').value = c.eligibility || '';
        document.getElementById('courseFeatured').value = c.is_featured || 'false';
        document.getElementById('courseInstructor').value = c.instructor_id || '';
        document.getElementById('courseActive').value = c.is_active || 'true';
        document.getElementById('courseVenue').value = c.venue || '';
        document.getElementById('courseSeoTitle').value = c.seo_title || '';
        document.getElementById('courseSeoDesc').value = c.seo_description || '';
        toggleVenueField();
        if (c.thumbnail_url) {
          document.getElementById('currentThumbWrap').style.display = 'block';
          document.getElementById('currentThumbImg').src = c.thumbnail_url;
        } else {
          document.getElementById('currentThumbWrap').style.display = 'none';
        }
        document.getElementById('courseModalTitle').textContent = '<?php echo sanitize($lang->get('admin.edit_course')); ?>';
        new bootstrap.Modal(document.getElementById('courseModal')).show();
      }
    });
}

document.getElementById('courseForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var formData = new FormData(this);
  formData.append('csrf_token', csrfToken);
  fetch('/api/courses', {
    method: 'POST',
    headers: {'X-CSRF-TOKEN': csrfToken},
    body: formData
  }).then(function(r) { return r.json(); }).then(function(d) {
    if (d.success) { toastr.success(d.message || 'Saved'); location.reload(); }
    else toastr.error(d.message || d.error || 'Error');
  });
});

function deleteCourse(id) {
  Swal.fire({
    title: '<?php echo sanitize($lang->get('common.confirm_delete')); ?>',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc3545',
    confirmButtonText: '<?php echo sanitize($lang->get('common.delete')); ?>'
  }).then(function(r) {
    if (r.isConfirmed) {
      fetch('/api/courses', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
        body: JSON.stringify({action: 'delete', id: id, csrf_token: csrfToken})
      }).then(function(r) { return r.json(); }).then(function(d) {
        if (d.success) { toastr.success(d.message || 'Deleted'); location.reload(); }
        else toastr.error(d.message || d.error || 'Error');
      });
    }
  });
}

function duplicateCourse(id) {
  Swal.fire({
    title: 'Duplicate Course?',
    text: 'This will create a copy of the course with all modules, lessons, and generated content (audio, slides). The copy will be set to Inactive.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: 'var(--sc-primary)',
    confirmButtonText: '<i class="fas fa-copy me-1"></i>Duplicate',
    cancelButtonText: 'Cancel',
    showLoaderOnConfirm: true,
    preConfirm: function() {
      return fetch('/api/courses', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
        body: JSON.stringify({action: 'duplicate', id: id, csrf_token: csrfToken})
      }).then(function(r) { return r.json(); }).then(function(d) {
        if (!d.success) throw new Error(d.message || 'Duplication failed');
        return d;
      }).catch(function(e) {
        Swal.showValidationMessage('Error: ' + e.message);
      });
    },
    allowOutsideClick: function() { return !Swal.isLoading(); }
  }).then(function(result) {
    if (result.isConfirmed && result.value && result.value.success) {
      toastr.success(result.value.message || 'Course duplicated');
      location.reload();
    }
  });
}

function showStudents(courseTitle, students) {
  document.getElementById('detailListTitle').innerHTML = '<i class="fas fa-users me-2 text-primary"></i>Students - ' + courseTitle;
  var body = document.getElementById('detailListBody');
  if (!students || students.length === 0) {
    body.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-user-slash fa-2x mb-2 d-block"></i>No students enrolled</div>';
  } else {
    var html = '<div class="list-group list-group-flush">';
    students.forEach(function(s, i) {
      var statusBadge = s.status === 'active' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">' + (s.status || 'N/A') + '</span>';
      var payBadge = s.payment === 'paid' ? '<span class="badge bg-info">Paid</span>' : '<span class="badge bg-warning text-dark">' + (s.payment || 'Pending') + '</span>';
      html += '<div class="list-group-item d-flex align-items-center gap-3">';
      html += '<span class="badge bg-primary rounded-circle" style="width:28px;height:28px;display:flex;align-items:center;justify-content:center;">' + (i + 1) + '</span>';
      html += '<div class="flex-grow-1"><div class="fw-semibold">' + s.name + '</div>';
      if (s.enrolled_at) html += '<small class="text-muted">' + s.enrolled_at + '</small>';
      html += '</div>';
      html += '<div class="d-flex gap-1">' + statusBadge + payBadge + '</div>';
      html += '</div>';
    });
    html += '</div>';
    body.innerHTML = html;
  }
  new bootstrap.Modal(document.getElementById('detailListModal')).show();
}

function showModules(courseTitle, modules) {
  document.getElementById('detailListTitle').innerHTML = '<i class="fas fa-cubes me-2 text-info"></i>Modules - ' + courseTitle;
  var body = document.getElementById('detailListBody');
  if (!modules || modules.length === 0) {
    body.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-cube fa-2x mb-2 d-block"></i>No modules added</div>';
  } else {
    modules.sort(function(a, b) { return parseInt(a.order || 0) - parseInt(b.order || 0); });
    var html = '<div class="list-group list-group-flush">';
    modules.forEach(function(m, i) {
      html += '<div class="list-group-item d-flex align-items-center gap-3">';
      html += '<span class="badge bg-info rounded-circle" style="width:28px;height:28px;display:flex;align-items:center;justify-content:center;">' + (i + 1) + '</span>';
      html += '<div class="fw-semibold">' + m.title + '</div>';
      html += '</div>';
    });
    html += '</div>';
    body.innerHTML = html;
  }
  new bootstrap.Modal(document.getElementById('detailListModal')).show();
}

function toggleCourseStatus(id, isActive) {
  fetch('/api/courses', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action: 'toggle_status', id: id, is_active: isActive ? 'true' : 'false', csrf_token: csrfToken})
  }).then(function(r) { return r.json(); }).then(function(d) {
    if (d.success) toastr.success(d.message || 'Updated');
    else toastr.error(d.message || d.error || 'Error');
  });
}

function openWingRenameModal() {
  new bootstrap.Modal(document.getElementById('wingRenameModal')).show();
}

function saveWingNames() {
  var academic = document.getElementById('wingAcademicInput').value.trim();
  var vocational = document.getElementById('wingVocationalInput').value.trim();
  if (!academic || !vocational) {
    toastr.error('Both wing names are required');
    return;
  }
  fetch('/api/settings', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action: 'save-wing-labels', wing_academic_label: academic, wing_vocational_label: vocational, csrf_token: csrfToken})
  }).then(function(r) { return r.json(); }).then(function(d) {
    if (d.success) {
      toastr.success('Wing names updated');
      bootstrap.Modal.getInstance(document.getElementById('wingRenameModal')).hide();
      location.reload();
    } else {
      toastr.error(d.message || 'Failed to save');
    }
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
