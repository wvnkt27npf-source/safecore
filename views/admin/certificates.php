<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('admin.manage_certificates');

$certificates = $db->getAll('certificates');
$certificates = $db->orderBy($certificates, 'created_at', 'desc');
$courses = $db->getAll('courses');
$profiles = $db->getAll('profiles');

$courseMap = [];
$courseObjMap = [];
foreach ($courses as $c) {
    $courseMap[$c['id']] = $c['title'] ?? '';
    $courseObjMap[$c['id']] = $c;
}
$userMap = [];
foreach ($profiles as $p) $userMap[$p['user_id'] ?? ''] = $p['name'] ?? '';

$certDesigns = $db->getAll('cert_designs');
$designCourseMap = [];
foreach ($certDesigns as $cd) $designCourseMap[$cd['course_id']] = $cd;
$csrfTok = $_SESSION['csrf_token'] ?? '';

/* Load trades for the designs panel */
$trades = $db->getAll('trades');
usort($trades, fn($a,$b) => strcmp($a['title']??'', $b['title']??''));

/* Build unified list: courses + trades — each item has id, title, type, typeLabel, typeBadge */
$wingBadge = [
  'academic'  => ['label'=>'Academic',   'badge'=>'bg-primary'],
  'vocational'=> ['label'=>'Vocational', 'badge'=>'bg-success'],
  'elearning' => ['label'=>'E-Learning', 'badge'=>'bg-info'],
];
usort($courses, fn($a,$b) => strcmp($a['title']??'', $b['title']??''));

$designItems = [];
foreach ($courses as $c) {
    $wing = strtolower($c['wing'] ?? 'vocational');
    $bi = $wingBadge[$wing] ?? ['label'=>'Course','badge'=>'bg-secondary'];
    $designItems[] = [
        'id'        => $c['id'],
        'title'     => $c['title'] ?? 'Untitled',
        'type'      => 'course',
        'typeLabel' => $bi['label'],
        'typeBadge' => $bi['badge'],
    ];
}
foreach ($trades as $t) {
    $designItems[] = [
        'id'        => $t['id'],
        'title'     => $t['title'] ?? 'Untitled',
        'type'      => 'trade',
        'typeLabel' => 'Trade Validation',
        'typeBadge' => 'bg-warning text-dark',
    ];
}
$totalItems   = count($designItems);
$totalDesigns = count(array_filter($designItems, fn($i) => isset($designCourseMap[$i['id']])));

$catLabels = [
    'academic' => 'Academic',
    'competency_building' => 'Competency Building',
    'trade_validation' => 'Trade Validation',
    'elearning' => 'E-Learning',
];
$catBadgeColors = [
    'academic' => 'bg-primary',
    'competency_building' => 'bg-success',
    'trade_validation' => 'bg-warning text-dark',
    'elearning' => 'bg-info',
];

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-certificate me-2"></i><?php echo sanitize($lang->get('admin.manage_certificates')); ?></h4>
  <div class="d-flex gap-2">
    <a href="/admin/cert-builder" class="btn btn-outline-success">
      <i class="fas fa-object-group me-1"></i>Certificate Builder
    </a>
    <button class="btn btn-outline-secondary" onclick="document.getElementById('certDesignsCard').scrollIntoView({behavior:'smooth',block:'start'})">
      <i class="fas fa-palette me-1"></i>Cert Designs
    </button>
    <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#bulkIssueCertModal">
      <i class="fas fa-layer-group me-1"></i>Bulk Issue
    </button>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#issueCertModal">
      <i class="fas fa-plus me-1"></i><?php echo sanitize($lang->get('certificates.issue_certificate')); ?>
    </button>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
    <table class="table table-hover datatable w-100">
      <thead>
        <tr>
          <th>#</th>
          <th><?php echo sanitize($lang->get('certificates.certificate_number')); ?></th>
          <th><?php echo sanitize($lang->get('certificates.issued_to')); ?></th>
          <th><?php echo sanitize($lang->get('certificates.course_name')); ?></th>
          <th>Category</th>
          <th><?php echo sanitize($lang->get('certificates.issued_date')); ?></th>
          <th>Validity</th>
          <th><?php echo sanitize($lang->get('common.status')); ?></th>
          <th><?php echo sanitize($lang->get('common.actions')); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php $idx = 1; foreach ($certificates as $cert):
          $certCat = $cert['cert_category'] ?? '';
          $certHasIdCard = ($cert['has_id_card'] ?? 'false') === 'true';
          $certValidUntil = $cert['valid_until'] ?? '';
          $certValidYears = $cert['validity_years'] ?? '0';
          $courseObj = $courseObjMap[$cert['course_id'] ?? ''] ?? null;
          if ($courseObj) {
              $catI = getCertificateCategory($courseObj, $db);
              if (empty($certCat)) {
                  $certCat = $catI['type'] ?? 'elearning';
              }
              if (!$certHasIdCard && ($catI['has_id_card'] ?? false)) {
                  $certHasIdCard = true;
              }
              if ((empty($certValidYears) || $certValidYears === '0') && ($catI['validity_years'] ?? 0) > 0) {
                  $certValidYears = (string)$catI['validity_years'];
              }
              if (empty($certValidUntil) && (int)$certValidYears > 0 && !empty($cert['issued_at'])) {
                  $certValidUntil = date('Y-m-d', strtotime($cert['issued_at'] . ' + ' . $certValidYears . ' years'));
              }
          }
          $certIsExpired = !empty($certValidUntil) && strtotime($certValidUntil) < time();
        ?>
          <tr>
            <td><?php echo $idx++; ?></td>
            <td><code><?php echo sanitize($cert['certificate_number'] ?? ''); ?></code></td>
            <td><?php echo sanitize($userMap[$cert['user_id'] ?? ''] ?? 'Unknown'); ?></td>
            <td><?php echo sanitize($courseMap[$cert['course_id'] ?? ''] ?? 'Unknown'); ?></td>
            <td>
              <span class="badge <?php echo $catBadgeColors[$certCat] ?? 'bg-secondary'; ?>"><?php echo $catLabels[$certCat] ?? 'Unknown'; ?></span>
            </td>
            <td><?php echo formatDate($cert['issued_at'] ?? $cert['created_at'] ?? ''); ?></td>
            <td>
              <?php if (!empty($certValidUntil)): ?>
                <?php if ($certIsExpired): ?>
                  <span class="text-danger small"><i class="fas fa-exclamation-triangle me-1"></i><?php echo formatDate($certValidUntil, 'd M Y'); ?></span>
                <?php else: ?>
                  <span class="text-success small"><i class="fas fa-check-circle me-1"></i><?php echo formatDate($certValidUntil, 'd M Y'); ?></span>
                <?php endif; ?>
              <?php else: ?>
                <span class="text-muted small">Lifetime</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if (($cert['is_valid'] ?? 'true') === 'true'): ?>
                <span class="badge bg-success"><?php echo sanitize($lang->get('certificates.valid')); ?></span>
              <?php else: ?>
                <span class="badge bg-danger"><?php echo sanitize($lang->get('certificates.invalid')); ?></span>
              <?php endif; ?>
            </td>
            <td>
              <a href="/admin/certificate-view/<?php echo sanitize($cert['id']); ?>" class="btn btn-sm btn-outline-primary" title="View Certificate">
                <i class="fas fa-eye"></i>
              </a>
              <a href="/id-card?cert_id=<?php echo sanitize($cert['id']); ?>" target="_blank" class="btn btn-sm btn-outline-info" title="Print ID Card">
                <i class="fas fa-id-card"></i>
              </a>
              <?php if (($certCat === 'academic') || (strtolower($courseObjMap[$cert['course_id'] ?? '']['wing'] ?? '') === 'academic')): ?>
              <a href="/admin/marksheets?student_id=<?php echo urlencode($cert['user_id'] ?? ''); ?>&course_id=<?php echo urlencode($cert['course_id'] ?? ''); ?>" class="btn btn-sm btn-outline-secondary" title="View Marksheet">
                <i class="fas fa-scroll"></i>
              </a>
              <?php endif; ?>
              <button class="btn btn-sm btn-outline-success" onclick="adminDownloadCert('<?php echo sanitize($cert['id']); ?>','<?php echo sanitize($cert['certificate_number'] ?? ''); ?>')" title="Quick Download PDF">
                <i class="fas fa-download"></i>
              </button>
              <button class="btn btn-sm btn-outline-warning" title="Edit Validity"
                onclick="openEditValidity('<?php echo sanitize($cert['id']); ?>','<?php echo sanitize($cert['certificate_number'] ?? ''); ?>','<?php echo sanitize($certValidUntil); ?>')">
                <i class="fas fa-calendar-alt"></i>
              </button>
              <?php if (($cert['is_valid'] ?? 'true') === 'true'): ?>
                <button class="btn btn-sm btn-outline-danger" onclick="revokeCertificate('<?php echo sanitize($cert['id']); ?>')" title="Revoke">
                  <i class="fas fa-ban"></i>
                </button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div class="modal fade" id="issueCertModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><?php echo sanitize($lang->get('certificates.issue_certificate')); ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="issueCertForm">
        <?php echo csrf_field(); ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label"><?php echo sanitize($lang->get('courses.course_detail')); ?></label>
            <select class="form-select" name="course_id" id="issueCertCourseSelect" required>
              <option value=""><?php echo sanitize($lang->get('common.select')); ?></option>
              <?php foreach ($courses as $c): ?>
                <option value="<?php echo sanitize($c['id']); ?>"><?php echo sanitize($c['title'] ?? ''); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label"><?php echo sanitize($lang->get('auth.name')); ?></label>
            <select class="form-select" name="user_id" id="issueCertStudentSelect" required disabled>
              <option value="">-- Select course first --</option>
            </select>
            <small class="text-muted" id="issueCertStudentHint"></small>
          </div>
          <div class="mb-3">
            <label class="form-label"><?php echo sanitize($lang->get('certificates.certificate_number')); ?></label>
            <input type="text" class="form-control" name="certificate_number" value="SC-<?php echo date('Y'); ?>-<?php echo str_pad(rand(1,99999),5,'0',STR_PAD_LEFT); ?>" readonly>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo sanitize($lang->get('common.cancel')); ?></button>
          <button type="submit" class="btn btn-primary"><?php echo sanitize($lang->get('certificates.issue_certificate')); ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="bulkIssueCertModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-layer-group me-2"></i>Bulk Issue Certificates</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label fw-semibold">Select Course</label>
          <select class="form-select" id="bulkCertCourseSelect" required>
            <option value="">-- Select Course --</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?php echo sanitize($c['id']); ?>"><?php echo sanitize($c['title'] ?? ''); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Enrolled Students</label>
          <div class="mb-2">
            <input type="text" class="form-control form-control-sm" id="bulkCertStudentSearch" placeholder="Search students...">
          </div>
          <div class="border rounded p-2" style="max-height:250px;overflow-y:auto;" id="bulkCertStudentList">
            <div class="text-center text-muted py-3" id="bulkCertPlaceholder">
              <i class="fas fa-info-circle me-1"></i>Select a course to see enrolled students
            </div>
          </div>
          <small class="text-muted"><span id="bulkCertSelectedCount">0</span> student(s) selected</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" onclick="submitBulkCerts()"><i class="fas fa-certificate me-1"></i>Issue Certificates</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  $('.datatable').DataTable({responsive:true, dom:'Bfrtip', buttons:['csv','excel','print']});
});
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function fetchEnrolledStudents(courseId) {
  return fetch('/api/certificates?action=enrolled_students&course_id=' + encodeURIComponent(courseId), {
    headers: {'X-Requested-With':'XMLHttpRequest'}
  }).then(r => r.json());
}

function escHtml(str) {
  var d = document.createElement('div');
  d.textContent = str || '';
  return d.innerHTML;
}

document.getElementById('issueCertCourseSelect').addEventListener('change', function() {
  var sel = document.getElementById('issueCertStudentSelect');
  var hint = document.getElementById('issueCertStudentHint');
  var courseId = this.value;
  if (!courseId) {
    sel.innerHTML = '<option value="">-- Select course first --</option>';
    sel.disabled = true;
    hint.textContent = '';
    return;
  }
  sel.innerHTML = '<option value="">Loading...</option>';
  sel.disabled = true;
  hint.textContent = '';
  fetchEnrolledStudents(courseId).then(function(res) {
    if (!res.success || !res.data || res.data.length === 0) {
      sel.innerHTML = '<option value="">No enrolled students found</option>';
      hint.textContent = 'No students are enrolled in this course';
      hint.className = 'text-danger small';
      return;
    }
    var available = res.data.filter(function(s) { return !s.has_certificate; });
    sel.innerHTML = '';
    var defOpt = document.createElement('option');
    defOpt.value = '';
    defOpt.textContent = '-- Select Student (' + available.length + ' available) --';
    sel.appendChild(defOpt);
    res.data.forEach(function(s) {
      var opt = document.createElement('option');
      opt.value = s.user_id;
      if (s.has_certificate) {
        opt.textContent = s.name + ' (already has certificate)';
        opt.disabled = true;
      } else {
        opt.textContent = s.name;
      }
      sel.appendChild(opt);
    });
    sel.disabled = false;
    hint.textContent = available.length + ' of ' + res.data.length + ' enrolled student(s) eligible';
    hint.className = 'text-muted small';
  });
});

document.getElementById('bulkCertCourseSelect').addEventListener('change', function() {
  var list = document.getElementById('bulkCertStudentList');
  var courseId = this.value;
  document.getElementById('bulkCertSelectedCount').textContent = '0';
  if (!courseId) {
    list.innerHTML = '<div class="text-center text-muted py-3"><i class="fas fa-info-circle me-1"></i>Select a course to see enrolled students</div>';
    return;
  }
  list.innerHTML = '<div class="text-center py-3"><i class="fas fa-spinner fa-spin me-1"></i>Loading enrolled students...</div>';
  fetchEnrolledStudents(courseId).then(function(res) {
    if (!res.success || !res.data || res.data.length === 0) {
      list.innerHTML = '<div class="text-center text-muted py-3"><i class="fas fa-user-slash me-1"></i>No students enrolled in this course</div>';
      return;
    }
    list.innerHTML = '';
    var selAllWrap = document.createElement('div');
    selAllWrap.className = 'form-check mb-1';
    selAllWrap.innerHTML = '<input class="form-check-input" type="checkbox" id="bulkCertSelectAll" onchange="toggleBulkCertSelectAll(this)"><label class="form-check-label fw-semibold" for="bulkCertSelectAll">Select All Eligible</label>';
    list.appendChild(selAllWrap);
    var hr = document.createElement('hr');
    hr.className = 'my-1';
    list.appendChild(hr);
    var eligibleCount = 0;
    res.data.forEach(function(s) {
      var div = document.createElement('div');
      div.className = 'form-check mb-1 bulk-cert-student-item';
      if (s.has_certificate) {
        div.classList.add('opacity-50');
        div.innerHTML = '<input class="form-check-input" type="checkbox" disabled checked>';
        var lbl = document.createElement('label');
        lbl.className = 'form-check-label';
        var strike = document.createElement('s');
        strike.textContent = s.name;
        lbl.appendChild(strike);
        var badge = document.createElement('span');
        badge.className = 'badge bg-success ms-1';
        badge.textContent = 'Already issued';
        lbl.appendChild(badge);
        div.appendChild(lbl);
      } else {
        eligibleCount++;
        var cbId = 'bcs_' + escHtml(s.user_id);
        var cb = document.createElement('input');
        cb.className = 'form-check-input bulk-cert-student-cb';
        cb.type = 'checkbox';
        cb.value = s.user_id;
        cb.id = cbId;
        cb.onchange = updateBulkCertCount;
        div.appendChild(cb);
        var lbl = document.createElement('label');
        lbl.className = 'form-check-label';
        lbl.setAttribute('for', cbId);
        lbl.textContent = s.name;
        div.appendChild(lbl);
      }
      list.appendChild(div);
    });
    if (eligibleCount === 0) {
      var msg = document.createElement('div');
      msg.className = 'text-center text-success py-2';
      msg.innerHTML = '<i class="fas fa-check-circle me-1"></i>';
      msg.appendChild(document.createTextNode('All enrolled students already have certificates'));
      list.appendChild(msg);
    }
  });
});

document.getElementById('issueCertForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var data = Object.fromEntries(new FormData(this));
  data.action = 'issue';
  data.csrf_token = csrfToken;
  fetch('/api/certificates', {
    method:'POST',
    headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
    body:JSON.stringify(data)
  }).then(r=>r.json()).then(d=>{
    if(d.success) { toastr.success(d.message||'Certificate issued'); location.reload(); }
    else toastr.error(d.message||d.error||'Error');
  });
});

function revokeCertificate(id) {
  Swal.fire({title:'<?php echo sanitize($lang->get('common.are_you_sure')); ?>',text:'<?php echo sanitize($lang->get('certificates.revoke_certificate')); ?>',icon:'warning',showCancelButton:true,confirmButtonColor:'#dc3545'}).then(r=>{
    if(r.isConfirmed){
      fetch('/api/certificates', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
        body:JSON.stringify({action:'revoke',id:id,csrf_token:csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) { toastr.success('Certificate revoked'); location.reload(); }
        else toastr.error(d.message||d.error||'Error');
      });
    }
  });
}

function toggleBulkCertSelectAll(el) {
  document.querySelectorAll('.bulk-cert-student-cb').forEach(function(cb) {
    if (cb.closest('.bulk-cert-student-item').style.display !== 'none') cb.checked = el.checked;
  });
  updateBulkCertCount();
}

function updateBulkCertCount() {
  var count = document.querySelectorAll('.bulk-cert-student-cb:checked').length;
  document.getElementById('bulkCertSelectedCount').textContent = count;
}

document.getElementById('bulkCertStudentSearch').addEventListener('input', function() {
  var q = this.value.toLowerCase();
  document.querySelectorAll('.bulk-cert-student-item').forEach(function(item) {
    var name = item.querySelector('label').textContent.toLowerCase();
    item.style.display = name.includes(q) ? '' : 'none';
  });
});

function adminDownloadCert(id, certNumber) {
  window.open('/admin/certificate-view/' + id + '?auto_download=1', '_blank');
}

/* ── Edit Validity ── */
function openEditValidity(id, certNum, currentValidUntil) {
  document.getElementById('evCertId').value     = id;
  document.getElementById('evCertNumLabel').textContent = certNum;

  if (currentValidUntil && currentValidUntil.trim() !== '') {
    // Parse stored date and prefill the date input (YYYY-MM-DD)
    var d = new Date(currentValidUntil);
    var iso = d.getFullYear() + '-' +
              String(d.getMonth()+1).padStart(2,'0') + '-' +
              String(d.getDate()).padStart(2,'0');
    document.getElementById('evRadioDate').checked     = true;
    document.getElementById('evRadioLifetime').checked = false;
    document.getElementById('evDateInput').value       = iso;
    document.getElementById('evDateRow').style.display = '';
  } else {
    document.getElementById('evRadioLifetime').checked = true;
    document.getElementById('evRadioDate').checked     = false;
    document.getElementById('evDateInput').value       = '';
    document.getElementById('evDateRow').style.display = 'none';
  }

  var modal = new bootstrap.Modal(document.getElementById('editValidityModal'));
  modal.show();
}

document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('input[name="evValidType"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
      document.getElementById('evDateRow').style.display =
        (this.value === 'date') ? '' : 'none';
    });
  });

  document.getElementById('evSaveBtn').addEventListener('click', function() {
    var id        = document.getElementById('evCertId').value;
    var validType = document.querySelector('input[name="evValidType"]:checked').value;
    var validUntil = document.getElementById('evDateInput').value;

    if (validType === 'date' && !validUntil) {
      toastr.warning('Please select a date');
      return;
    }

    this.disabled = true;
    fetch('/api/certificates', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
      body: JSON.stringify({ action: 'update_validity', id: id, valid_type: validType,
                             valid_until: validUntil, csrf_token: csrfToken })
    }).then(r => r.json()).then(d => {
      if (d.success) {
        toastr.success(d.message || 'Validity updated');
        bootstrap.Modal.getInstance(document.getElementById('editValidityModal')).hide();
        setTimeout(() => location.reload(), 800);
      } else {
        toastr.error(d.message || 'Error updating validity');
      }
    }).catch(() => toastr.error('Network error')).finally(() => { this.disabled = false; });
  });
});

function submitBulkCerts() {
  var courseId = document.getElementById('bulkCertCourseSelect').value;
  var userIds = Array.from(document.querySelectorAll('.bulk-cert-student-cb:checked')).map(function(cb) { return cb.value; });
  if (!courseId) { toastr.warning('Please select a course'); return; }
  if (userIds.length === 0) { toastr.warning('Please select at least one student'); return; }

  Swal.fire({
    title: 'Issue ' + userIds.length + ' Certificate(s)?',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Yes, issue them'
  }).then(r => {
    if (r.isConfirmed) {
      fetch('/api/certificates', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
        body:JSON.stringify({action:'bulk_issue', user_ids: userIds, course_id: courseId, csrf_token: csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) {
          toastr.success(d.message);
          bootstrap.Modal.getInstance(document.getElementById('bulkIssueCertModal')).hide();
          setTimeout(()=>location.reload(), 1000);
        } else toastr.error(d.message||d.error||'Error');
      });
    }
  });
}
</script>

<!-- ===== EDIT VALIDITY MODAL ===== -->
<div class="modal fade" id="editValidityModal" tabindex="-1" aria-labelledby="editValidityModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editValidityModalLabel"><i class="fas fa-calendar-alt me-2"></i>Edit Validity</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="evCertId">
        <p class="text-muted small mb-3">Certificate: <strong id="evCertNumLabel"></strong></p>

        <div class="mb-3">
          <label class="form-label fw-semibold">Validity Type</label>
          <div class="form-check">
            <input class="form-check-input" type="radio" name="evValidType" id="evRadioLifetime" value="lifetime" checked>
            <label class="form-check-label" for="evRadioLifetime">
              <i class="fas fa-infinity me-1 text-muted"></i>Lifetime (no expiry)
            </label>
          </div>
          <div class="form-check mt-1">
            <input class="form-check-input" type="radio" name="evValidType" id="evRadioDate" value="date">
            <label class="form-check-label" for="evRadioDate">
              <i class="fas fa-calendar-check me-1 text-muted"></i>Valid Until a specific date
            </label>
          </div>
        </div>

        <div id="evDateRow" style="display:none;">
          <label class="form-label fw-semibold" for="evDateInput">Valid Until Date</label>
          <input type="date" class="form-control" id="evDateInput">
          <small class="text-muted">The certificate will expire after this date.</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="evSaveBtn">
          <i class="fas fa-save me-1"></i>Save Validity
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ===== CERTIFICATE DESIGNS ASSIGNMENT PANEL ===== -->
<div class="card border-0 shadow-sm mt-4" id="certDesignsCard">
  <div class="card-header bg-white border-bottom py-3">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div class="d-flex align-items-center gap-3">
        <h6 class="mb-0 fw-bold"><i class="fas fa-palette me-2 text-success"></i>Certificate Designs</h6>
        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fw-semibold fs-6 px-3"
              id="cdProgressBadge">
          <?php echo $totalDesigns; ?> / <?php echo $totalItems; ?> designed
        </span>
      </div>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <!-- Filter Tabs -->
        <div class="btn-group btn-group-sm" role="group" id="cdFilterGroup">
          <button type="button" class="btn btn-outline-secondary active" data-filter="all">All
            <span class="badge bg-secondary ms-1" id="cdCountAll"><?php echo $totalItems; ?></span>
          </button>
          <button type="button" class="btn btn-outline-secondary" data-filter="course">Courses
            <span class="badge bg-secondary ms-1" id="cdCountCourse"><?php echo count(array_filter($designItems, fn($i) => $i['type']==='course')); ?></span>
          </button>
          <button type="button" class="btn btn-outline-secondary" data-filter="trade">Trade Validation
            <span class="badge bg-secondary ms-1" id="cdCountTrade"><?php echo count(array_filter($designItems, fn($i) => $i['type']==='trade')); ?></span>
          </button>
        </div>
        <!-- Search -->
        <div class="input-group input-group-sm" style="width:220px">
          <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
          <input type="text" class="form-control border-start-0" id="cdSearch" placeholder="Search courses or trades…" autocomplete="off">
        </div>
        <a href="/admin/cert-builder" class="btn btn-sm btn-outline-success">
          <i class="fas fa-plus me-1"></i>Open Builder
        </a>
      </div>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
    <table class="table table-hover table-sm align-middle mb-0" id="certDesignsTable">
      <thead class="table-light">
        <tr>
          <th class="ps-3" style="width:40px">#</th>
          <th>Name</th>
          <th style="width:150px">Type</th>
          <th style="width:170px">Design</th>
          <th style="width:120px">Updated</th>
          <th style="width:170px">Actions</th>
        </tr>
      </thead>
      <tbody id="cdTableBody">
        <?php $cdIdx = 1; foreach ($designItems as $item):
          $iid       = $item['id'];
          $hasDesign = isset($designCourseMap[$iid]);
          $updatedAt = $hasDesign ? ($designCourseMap[$iid]['updated_at'] ?? '') : '';
        ?>
        <tr id="cdRow_<?php echo htmlspecialchars($iid); ?>"
            data-type="<?php echo htmlspecialchars($item['type']); ?>"
            data-name="<?php echo htmlspecialchars(strtolower($item['title'])); ?>">
          <td class="ps-3 text-muted small"><?php echo $cdIdx++; ?></td>
          <td class="fw-semibold" style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
            <?php echo htmlspecialchars($item['title']); ?>
          </td>
          <td>
            <span class="badge <?php echo htmlspecialchars($item['typeBadge']); ?> fw-normal">
              <?php echo htmlspecialchars($item['typeLabel']); ?>
            </span>
          </td>
          <td>
            <?php if ($hasDesign): ?>
              <span class="badge bg-success-subtle text-success border border-success-subtle" id="cdBadge_<?php echo htmlspecialchars($iid); ?>">
                <i class="fas fa-check-circle me-1"></i>Design saved
              </span>
            <?php else: ?>
              <span class="badge bg-light text-secondary border" id="cdBadge_<?php echo htmlspecialchars($iid); ?>">
                No design
              </span>
            <?php endif; ?>
          </td>
          <td class="text-muted small" id="cdDate_<?php echo htmlspecialchars($iid); ?>">
            <?php echo $updatedAt ? htmlspecialchars(formatDate($updatedAt, 'd M Y')) : '<span class="text-muted">—</span>'; ?>
          </td>
          <td id="cdActions_<?php echo htmlspecialchars($iid); ?>">
            <a href="/admin/cert-builder?course_id=<?php echo urlencode($iid); ?>"
               class="btn btn-xs btn-sm btn-outline-primary py-0 px-2 me-1">
              <i class="fas fa-<?php echo $hasDesign ? 'edit' : 'plus'; ?>"></i>
              <?php echo $hasDesign ? 'Edit' : 'Create'; ?>
            </a>
            <?php if ($hasDesign): ?>
            <button class="btn btn-xs btn-sm btn-outline-danger py-0 px-2"
                    id="cdUnassignBtn_<?php echo htmlspecialchars($iid); ?>"
                    onclick="unassignDesign('<?php echo htmlspecialchars($iid); ?>', this)"
                    title="Remove saved design">
              <i class="fas fa-unlink"></i> Unassign
            </button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <div id="cdNoResults" class="text-center text-muted py-4" style="display:none">
      <i class="fas fa-search me-2"></i>No matching items found.
    </div>
  </div>
</div>

<script>
const CSRF_CD = <?php echo json_encode($csrfTok); ?>;

/* ── Designs panel: search + filter ── */
let _cdCurrentFilter = 'all';
let _cdSearchVal = '';

function _cdApplyFilters() {
  const rows = document.querySelectorAll('#cdTableBody tr');
  let visible = 0;
  rows.forEach(function(row) {
    const type = row.dataset.type || '';
    const name = row.dataset.name || '';
    const matchFilter = _cdCurrentFilter === 'all' || type === _cdCurrentFilter;
    const matchSearch = _cdSearchVal === '' || name.includes(_cdSearchVal);
    const show = matchFilter && matchSearch;
    row.style.display = show ? '' : 'none';
    if (show) visible++;
  });
  document.getElementById('cdNoResults').style.display = visible === 0 ? '' : 'none';
}

document.getElementById('cdSearch').addEventListener('input', function() {
  _cdSearchVal = this.value.toLowerCase().trim();
  _cdApplyFilters();
});

document.getElementById('cdFilterGroup').addEventListener('click', function(e) {
  const btn = e.target.closest('[data-filter]');
  if (!btn) return;
  document.querySelectorAll('#cdFilterGroup [data-filter]').forEach(function(b) {
    b.classList.remove('active');
  });
  btn.classList.add('active');
  _cdCurrentFilter = btn.dataset.filter;
  _cdApplyFilters();
});

/* ── Unassign design in-place ── */
function unassignDesign(itemId, btn) {
  if (!confirm('Remove the saved certificate design? The course or trade will fall back to the default template.')) return;
  btn.disabled = true;
  fetch('/api/cert-builder', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'unassign', course_id: itemId, csrf_token: CSRF_CD })
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) {
      /* Update badge */
      var badge = document.getElementById('cdBadge_' + itemId);
      if (badge) {
        badge.className = 'badge bg-light text-secondary border';
        badge.innerHTML = 'No design';
      }
      /* Update date cell */
      var dateCell = document.getElementById('cdDate_' + itemId);
      if (dateCell) dateCell.innerHTML = '<span class="text-muted">—</span>';
      /* Update actions cell — remove Unassign btn, switch Edit to Create */
      var actCell = document.getElementById('cdActions_' + itemId);
      if (actCell) {
        var link = actCell.querySelector('a');
        if (link) {
          link.innerHTML = '<i class="fas fa-plus"></i> Create';
          link.className = 'btn btn-xs btn-sm btn-outline-primary py-0 px-2 me-1';
        }
        var unBtn = document.getElementById('cdUnassignBtn_' + itemId);
        if (unBtn) unBtn.remove();
      }
      /* Update progress badge */
      var pb = document.getElementById('cdProgressBadge');
      if (pb) {
        var m = pb.textContent.trim().match(/(\d+)\s*\/\s*(\d+)/);
        if (m) {
          var newDone = Math.max(0, parseInt(m[1]) - 1);
          pb.textContent = newDone + ' / ' + m[2] + ' designed';
        }
      }
      if (typeof toastr !== 'undefined') toastr.success('Design unassigned');
    } else {
      btn.disabled = false;
      if (typeof toastr !== 'undefined') toastr.error(d.message || 'Error');
      else alert(d.message || 'Error');
    }
  })
  .catch(function() {
    btn.disabled = false;
    if (typeof toastr !== 'undefined') toastr.error('Network error');
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
