<?php
global $db, $auth;
$pageTitle = 'Contact Enquiries';
$csrfToken = $_SESSION['csrf_token'] ?? '';

$filterStatus = $_GET['status'] ?? 'all';
$allEnquiries = $db->getAll('contact_submissions');
usort($allEnquiries, fn($a, $b) => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''));

$counts = ['all' => 0, 'new' => 0, 'read' => 0, 'replied' => 0];
foreach ($allEnquiries as $e) {
    $counts['all']++;
    $s = $e['status'] ?? 'new';
    if (isset($counts[$s])) $counts[$s]++;
}

$filtered = ($filterStatus === 'all') ? $allEnquiries : array_values(array_filter($allEnquiries, fn($e) => ($e['status'] ?? 'new') === $filterStatus));
ob_start();
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
  <div>
    <h2 class="fw-bold mb-1"><i class="fas fa-inbox me-2 text-primary"></i>Contact Enquiries</h2>
    <p class="text-muted small mb-0">All messages submitted through the Contact Us form</p>
  </div>
  <div class="d-flex gap-2">
    <a href="?status=all"    class="btn btn-sm <?php echo $filterStatus==='all'    ? 'btn-primary' : 'btn-outline-secondary'; ?>">All <span class="badge bg-secondary ms-1"><?php echo $counts['all']; ?></span></a>
    <a href="?status=new"    class="btn btn-sm <?php echo $filterStatus==='new'    ? 'btn-danger'  : 'btn-outline-danger'; ?>">New <span class="badge bg-danger ms-1"><?php echo $counts['new']; ?></span></a>
    <a href="?status=read"   class="btn btn-sm <?php echo $filterStatus==='read'   ? 'btn-warning' : 'btn-outline-warning'; ?>">Read <span class="badge bg-warning text-dark ms-1"><?php echo $counts['read']; ?></span></a>
    <a href="?status=replied" class="btn btn-sm <?php echo $filterStatus==='replied' ? 'btn-success' : 'btn-outline-success'; ?>">Replied <span class="badge bg-success ms-1"><?php echo $counts['replied']; ?></span></a>
  </div>
</div>

<?php if (empty($filtered)): ?>
  <div class="text-center py-5">
    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
    <h5 class="text-muted">No enquiries found</h5>
    <p class="text-muted small">Submitted contact forms will appear here.</p>
  </div>
<?php else: ?>
<div class="sc-card shadow-sm overflow-hidden">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th style="min-width:180px;">Name / Email</th>
          <th>Subject</th>
          <th style="min-width:120px;">Phone</th>
          <th style="min-width:120px;">Date</th>
          <th style="min-width:90px;">Status</th>
          <th style="min-width:120px;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($filtered as $enq): ?>
          <?php
            $eid    = $enq['id'] ?? '';
            $ename  = $enq['name'] ?? '';
            $eemail = $enq['email'] ?? '';
            $ephone = $enq['phone'] ?? '';
            $esubj  = $enq['subject'] ?? '';
            $emsg   = $enq['message'] ?? '';
            $estat  = $enq['status'] ?? 'new';
            $edate  = $enq['created_at'] ?? '';
            $ebadge = ['new' => 'danger', 'read' => 'warning', 'replied' => 'success'][$estat] ?? 'secondary';
            $rowData = htmlspecialchars(json_encode([
                'id' => $eid, 'name' => $ename, 'email' => $eemail,
                'phone' => $ephone ?: '-', 'subject' => $esubj,
                'message' => $emsg, 'status' => $estat, 'date' => $edate,
            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
          ?>
          <tr id="row-<?php echo htmlspecialchars($eid, ENT_QUOTES); ?>" class="<?php echo $estat === 'new' ? 'fw-semibold' : ''; ?>">
            <td>
              <div><?php echo htmlspecialchars($ename, ENT_QUOTES); ?></div>
              <div class="text-muted small"><?php echo htmlspecialchars($eemail, ENT_QUOTES); ?></div>
            </td>
            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($esubj, ENT_QUOTES); ?></span></td>
            <td class="text-muted small"><?php echo htmlspecialchars($ephone ?: '-', ENT_QUOTES); ?></td>
            <td class="text-muted small"><?php echo $edate ? date('d M Y, g:i a', strtotime($edate)) : '-'; ?></td>
            <td>
              <span class="badge bg-<?php echo $ebadge; ?>" id="badge-<?php echo htmlspecialchars($eid, ENT_QUOTES); ?>">
                <?php echo ucfirst($estat); ?>
              </span>
            </td>
            <td>
              <button class="btn btn-sm btn-outline-primary me-1 btn-view-enq"
                data-enq="<?php echo $rowData; ?>"
                title="View">
                <i class="fas fa-eye"></i>
              </button>
              <button class="btn btn-sm btn-outline-danger btn-del-enq"
                data-id="<?php echo htmlspecialchars($eid, ENT_QUOTES); ?>"
                title="Delete">
                <i class="fas fa-trash"></i>
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="modal fade" id="enquiryModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-envelope-open me-2"></i>Enquiry Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 mb-3">
          <div class="col-sm-6"><label class="form-label small text-muted fw-bold">NAME</label><div id="mName" class="fw-semibold"></div></div>
          <div class="col-sm-6"><label class="form-label small text-muted fw-bold">EMAIL</label><div id="mEmail"></div></div>
          <div class="col-sm-6"><label class="form-label small text-muted fw-bold">PHONE</label><div id="mPhone"></div></div>
          <div class="col-sm-6"><label class="form-label small text-muted fw-bold">DATE</label><div id="mDate" class="text-muted small"></div></div>
          <div class="col-12"><label class="form-label small text-muted fw-bold">SUBJECT</label><div id="mSubject"></div></div>
          <div class="col-12">
            <label class="form-label small text-muted fw-bold">MESSAGE</label>
            <div id="mMessage" class="p-3 bg-light rounded" style="white-space:pre-wrap;min-height:80px;"></div>
          </div>
        </div>
        <div class="d-flex gap-2 align-items-center flex-wrap">
          <span class="text-muted small fw-bold me-2">Update Status:</span>
          <button class="btn btn-sm btn-outline-warning" onclick="updateStatus('read')"><i class="fas fa-envelope-open me-1"></i>Mark as Read</button>
          <button class="btn btn-sm btn-outline-success" onclick="updateStatus('replied')"><i class="fas fa-reply me-1"></i>Mark as Replied</button>
          <button class="btn btn-sm btn-outline-danger ms-auto" onclick="deleteFromModal()"><i class="fas fa-trash me-1"></i>Delete</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
var _csrfToken = '<?php echo $csrfToken; ?>';
var _currentId = null;

function openEnquiryModal(enq) {
  _currentId = enq.id;
  document.getElementById('mName').textContent    = enq.name || '';
  document.getElementById('mEmail').textContent   = enq.email || '';
  document.getElementById('mPhone').textContent   = enq.phone || '-';
  document.getElementById('mSubject').textContent = enq.subject || '';
  document.getElementById('mMessage').textContent = enq.message || '';
  document.getElementById('mDate').textContent    = enq.date || '';
  var modal = new bootstrap.Modal(document.getElementById('enquiryModal'));
  modal.show();
  if (enq.status === 'new') updateStatus('read', false);
}

function updateStatus(status, showFeedback) {
  if (!_currentId) return;
  fetch('/api/contact', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({action:'update-status', id:_currentId, status:status, csrf_token:_csrfToken})
  }).then(r=>r.json()).then(d=>{
    if (d.success) {
      var badge = document.getElementById('badge-' + _currentId);
      if (badge) {
        var wasNew = badge.textContent.trim().toLowerCase() === 'new';
        var colors = {new:'danger', read:'warning', replied:'success'};
        badge.className = 'badge bg-' + (colors[status]||'secondary');
        badge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
        if (wasNew && status !== 'new') {
          var sidebarBadge = document.querySelector('.sidebar-enq-badge');
          if (sidebarBadge) {
            var cnt = parseInt(sidebarBadge.textContent, 10) - 1;
            if (cnt <= 0) { sidebarBadge.remove(); }
            else { sidebarBadge.textContent = cnt; }
          }
        }
      }
      var row = document.getElementById('row-' + _currentId);
      if (row && status !== 'new') row.classList.remove('fw-semibold');
      if (showFeedback !== false) {
        if (typeof toastr !== 'undefined') {
          toastr.success('Status updated to ' + status);
        }
      }
    }
  });
}

function deleteEnquiry(id) {
  if (!confirm('Delete this enquiry?')) return;
  fetch('/api/contact', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({action:'delete', id:id, csrf_token:_csrfToken})
  }).then(r=>r.json()).then(d=>{
    if (d.success) {
      var row = document.getElementById('row-' + id);
      if (row) {
        var wasNew = row.querySelector('#badge-' + id)?.textContent.trim().toLowerCase() === 'new';
        row.remove();
        if (wasNew) {
          var sidebarBadge = document.querySelector('.sidebar-enq-badge');
          if (sidebarBadge) {
            var cnt = parseInt(sidebarBadge.textContent, 10) - 1;
            if (cnt <= 0) { sidebarBadge.remove(); }
            else { sidebarBadge.textContent = cnt; }
          }
        }
      }
    }
  });
}

function deleteFromModal() {
  if (!_currentId) return;
  if (!confirm('Delete this enquiry?')) return;
  var modalEl = document.getElementById('enquiryModal');
  var modal = bootstrap.Modal.getInstance(modalEl);
  if (modal) modal.hide();
  deleteEnquiry(_currentId);
}

document.addEventListener('DOMContentLoaded', function () {
  document.addEventListener('click', function (e) {
    var viewBtn = e.target.closest('.btn-view-enq');
    if (viewBtn) {
      try {
        var enq = JSON.parse(viewBtn.getAttribute('data-enq'));
        openEnquiryModal(enq);
      } catch (err) { console.error('Could not parse enquiry data', err); }
      return;
    }
    var delBtn = e.target.closest('.btn-del-enq');
    if (delBtn) {
      deleteEnquiry(delBtn.getAttribute('data-id'));
    }
  });
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
