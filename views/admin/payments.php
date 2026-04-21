<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('admin.manage_payments');

$payments = $db->getAll('payments');
$payments = $db->orderBy($payments, 'created_at', 'desc');
$profiles = $db->getAll('profiles');
$enrollments = $db->getAll('enrollments');
$courses = $db->getAll('courses');

$userMap = [];
foreach ($profiles as $p) $userMap[$p['user_id'] ?? ''] = $p['name'] ?? '';
$userEmailMap = [];
foreach ($profiles as $p) $userEmailMap[$p['user_id'] ?? ''] = $p['email'] ?? '';
$courseMap = [];
foreach ($courses as $c) $courseMap[$c['id']] = $c['title'] ?? '';
$enrollCourseMap = [];
foreach ($enrollments as $e) $enrollCourseMap[$e['id']] = $e['course_id'] ?? '';

$filterStatus = $_GET['status'] ?? 'all';

$totalRevenue = 0;
$completedCount = 0;
$refundedCount = 0;
$pendingCount = 0;
foreach ($payments as $p) {
    $st = $p['status'] ?? '';
    if ($st === 'completed') { $totalRevenue += floatval($p['amount'] ?? 0); $completedCount++; }
    elseif ($st === 'refunded') { $refundedCount++; }
    elseif ($st === 'pending') { $pendingCount++; }
}

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-credit-card me-2"></i><?php echo sanitize($lang->get('admin.manage_payments')); ?></h4>
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-lg-3">
    <div class="sc-stat-card">
      <div class="d-flex align-items-center gap-3">
        <div class="stat-icon" style="background: rgba(var(--sc-primary-rgb), 0.1); color: var(--sc-primary);">
          <i class="fas fa-rupee-sign"></i>
        </div>
        <div>
          <div class="stat-value"><?php echo formatCurrency($totalRevenue); ?></div>
          <div class="stat-label">Total Revenue</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="sc-stat-card">
      <div class="d-flex align-items-center gap-3">
        <div class="stat-icon" style="background: rgba(46,125,50,0.1); color: var(--sc-success);">
          <i class="fas fa-check-circle"></i>
        </div>
        <div>
          <div class="stat-value"><?php echo $completedCount; ?></div>
          <div class="stat-label">Completed</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="sc-stat-card">
      <div class="d-flex align-items-center gap-3">
        <div class="stat-icon" style="background: rgba(255,152,0,0.1); color: var(--sc-warning);">
          <i class="fas fa-clock"></i>
        </div>
        <div>
          <div class="stat-value"><?php echo $pendingCount; ?></div>
          <div class="stat-label">Pending</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="sc-stat-card">
      <div class="d-flex align-items-center gap-3">
        <div class="stat-icon" style="background: rgba(2,136,209,0.1); color: var(--sc-info);">
          <i class="fas fa-undo"></i>
        </div>
        <div>
          <div class="stat-value"><?php echo $refundedCount; ?></div>
          <div class="stat-label">Refunded</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body">
    <div class="d-flex gap-2 flex-wrap">
      <a href="/admin/payments" class="btn btn-sm <?php echo $filterStatus === 'all' ? 'btn-primary' : 'btn-outline-primary'; ?>"><?php echo sanitize($lang->get('common.all')); ?></a>
      <a href="/admin/payments?status=pending" class="btn btn-sm <?php echo $filterStatus === 'pending' ? 'btn-warning' : 'btn-outline-warning'; ?>"><?php echo sanitize($lang->get('common.pending')); ?></a>
      <a href="/admin/payments?status=completed" class="btn btn-sm <?php echo $filterStatus === 'completed' ? 'btn-success' : 'btn-outline-success'; ?>"><?php echo sanitize($lang->get('common.completed')); ?></a>
      <a href="/admin/payments?status=failed" class="btn btn-sm <?php echo $filterStatus === 'failed' ? 'btn-danger' : 'btn-outline-danger'; ?>"><?php echo sanitize($lang->get('common.failed')); ?></a>
      <a href="/admin/payments?status=refunded" class="btn btn-sm <?php echo $filterStatus === 'refunded' ? 'btn-info' : 'btn-outline-info'; ?>"><?php echo sanitize($lang->get('common.refunded')); ?></a>
      <a href="/admin/payments?status=manual_pending" class="btn btn-sm <?php echo $filterStatus === 'manual_pending' ? 'btn-dark' : 'btn-outline-dark'; ?>"><i class="fas fa-university me-1"></i>Manual Pending <?php
        $manualPendingCount = 0;
        foreach ($payments as $mp) {
            if (($mp['payment_method'] ?? '') === 'manual' && ($mp['status'] ?? '') === 'pending') $manualPendingCount++;
        }
        if ($manualPendingCount > 0) echo '<span class="badge bg-danger">' . $manualPendingCount . '</span>';
      ?></a>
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
          <th>Receipt</th>
          <th><?php echo sanitize($lang->get('auth.name')); ?></th>
          <th><?php echo sanitize($lang->get('courses.course_detail')); ?></th>
          <th>Amount</th>
          <th>Method</th>
          <th>Transaction ID</th>
          <th><?php echo sanitize($lang->get('common.status')); ?></th>
          <th>Date</th>
          <th><?php echo sanitize($lang->get('common.actions')); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php $idx = 1; foreach ($payments as $p):
          if ($filterStatus === 'manual_pending') {
              if (!(($p['payment_method'] ?? '') === 'manual' && ($p['status'] ?? '') === 'pending')) continue;
          } elseif ($filterStatus !== 'all' && ($p['status'] ?? '') !== $filterStatus) continue;
          $enrollCourseId = $p['course_id'] ?? ($enrollCourseMap[$p['enrollment_id'] ?? ''] ?? '');
        ?>
          <tr>
            <td><?php echo $idx++; ?></td>
            <td><code class="small"><?php echo sanitize($p['receipt_number'] ?? '-'); ?></code></td>
            <td><?php echo sanitize($userMap[$p['user_id'] ?? ''] ?? 'Unknown'); ?></td>
            <td><?php echo sanitize($courseMap[$enrollCourseId] ?? '-'); ?></td>
            <td><?php echo formatCurrency((float)($p['amount'] ?? 0)); ?></td>
            <td><span class="badge bg-light text-dark"><?php echo sanitize(ucfirst($p['payment_method'] ?? '')); ?></span></td>
            <td><code class="small"><?php echo sanitize($p['transaction_id'] ?? ''); ?></code></td>
            <td>
              <?php
                $ps = $p['status'] ?? '';
                $psBg = match($ps) {
                    'completed' => 'bg-success',
                    'failed' => 'bg-danger',
                    'refunded' => 'bg-info',
                    'partial_refund' => 'bg-warning text-dark',
                    default => 'bg-warning text-dark'
                };
              ?>
              <span class="badge <?php echo $psBg; ?>"><?php echo sanitize(ucfirst(str_replace('_', ' ', $ps))); ?></span>
            </td>
            <td><?php echo formatDate($p['created_at'] ?? ''); ?></td>
            <td>
              <div class="btn-group btn-group-sm">
                <button class="btn btn-outline-info" title="View Receipt" onclick="viewReceipt('<?php echo sanitize($p['id']); ?>')"><i class="fas fa-receipt"></i></button>
                <?php if (($p['payment_method'] ?? '') === 'manual' && ($p['status'] ?? '') === 'pending'): ?>
                <?php if (!empty($p['razorpay_order_id'])): ?>
                <button class="btn btn-outline-secondary" title="View Proof" onclick="viewProof('<?php echo sanitize($p['razorpay_order_id']); ?>')"><i class="fas fa-image"></i></button>
                <?php endif; ?>
                <button class="btn btn-outline-success" title="Approve" onclick="approveManualPayment('<?php echo sanitize($p['id']); ?>')"><i class="fas fa-check"></i></button>
                <button class="btn btn-outline-danger" title="Reject" onclick="showRejectModal('<?php echo sanitize($p['id']); ?>')"><i class="fas fa-times"></i></button>
                <?php elseif (($p['status'] ?? '') === 'completed'): ?>
                <button class="btn btn-outline-warning" title="Refund" onclick="showRefundModal('<?php echo sanitize($p['id']); ?>', <?php echo floatval($p['amount'] ?? 0); ?>)"><i class="fas fa-undo"></i></button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div class="modal fade" id="receiptModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header" style="background: var(--sc-gradient-primary); color: #fff;">
        <h5 class="modal-title"><i class="fas fa-receipt me-2"></i>Payment Receipt</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="receiptBody">
        <div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary" onclick="printReceipt()"><i class="fas fa-print me-1"></i>Print</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="refundModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-undo me-2"></i>Process Refund</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="refundForm">
          <input type="hidden" id="refundPaymentId" value="">
          <div class="mb-3">
            <label class="form-label fw-semibold">Refund Amount (₹)</label>
            <input type="number" class="form-control" id="refundAmount" step="0.01" min="0" required>
            <div class="form-text">Max refund amount: <span id="maxRefundAmount">0</span></div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Reason for Refund</label>
            <textarea class="form-control" id="refundReason" rows="3" placeholder="Enter reason for refund..."></textarea>
          </div>
          <div class="alert alert-warning small">
            <i class="fas fa-exclamation-triangle me-1"></i>
            This action will process a refund. For Razorpay payments, the refund will be initiated via Razorpay API.
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-warning" id="processRefundBtn" onclick="processRefund()">
          <i class="fas fa-undo me-1"></i>Process Refund
        </button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="proofModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-image me-2"></i>Payment Proof</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center" id="proofBody">
        <div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="rejectModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-times-circle me-2 text-danger"></i>Reject Manual Payment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="rejectPaymentId" value="">
        <div class="mb-3">
          <label class="form-label fw-semibold">Reason for Rejection</label>
          <textarea class="form-control" id="rejectReason" rows="3" placeholder="Enter reason for rejection..."></textarea>
        </div>
        <div class="alert alert-warning small">
          <i class="fas fa-exclamation-triangle me-1"></i>
          The student will be notified about the rejection with the reason provided.
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger" id="processRejectBtn" onclick="processReject()">
          <i class="fas fa-times me-1"></i>Reject Payment
        </button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  $('.datatable').DataTable({responsive:true, dom:'Bfrtip', buttons:['csv','excel','print']});
});

const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function viewReceipt(paymentId) {
  const modal = new bootstrap.Modal(document.getElementById('receiptModal'));
  document.getElementById('receiptBody').innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';
  modal.show();

  fetch('/api/payments?action=receipt&payment_id=' + encodeURIComponent(paymentId))
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        const r = data.data;
        const html = `
          <div id="receiptContent">
            <div class="text-center mb-4">
              <h4 class="fw-bold mb-1" style="color: var(--sc-primary);">SafeCore Safety Academy</h4>
              <p class="text-muted small mb-0">Payment Receipt</p>
            </div>
            <div class="border rounded p-3 mb-3" style="background:#f8f9fa;">
              <div class="row">
                <div class="col-6">
                  <small class="text-muted">Receipt No.</small>
                  <div class="fw-bold">${r.receipt_number}</div>
                </div>
                <div class="col-6 text-end">
                  <small class="text-muted">Date</small>
                  <div class="fw-bold">${r.date || '-'}</div>
                </div>
              </div>
            </div>
            <h6 class="fw-bold mb-2"><i class="fas fa-user me-1"></i>Student Details</h6>
            <table class="table table-sm table-borderless mb-3">
              <tr><td class="text-muted" style="width:140px;">Name</td><td class="fw-semibold">${r.student_name}</td></tr>
              <tr><td class="text-muted">Email</td><td>${r.student_email}</td></tr>
              <tr><td class="text-muted">Mobile</td><td>${r.student_mobile || '-'}</td></tr>
            </table>
            <h6 class="fw-bold mb-2"><i class="fas fa-book me-1"></i>Course Details</h6>
            <table class="table table-sm table-borderless mb-3">
              <tr><td class="text-muted" style="width:140px;">Course</td><td class="fw-semibold">${r.course_title}</td></tr>
              <tr><td class="text-muted">Original Price</td><td>₹${parseFloat(r.original_amount||0).toLocaleString('en-IN')}</td></tr>
              ${parseFloat(r.discount_amount||0) > 0 ? '<tr><td class="text-muted">Discount' + (r.coupon_code ? ' (' + r.coupon_code + ')' : '') + '</td><td class="text-success">- ₹' + parseFloat(r.discount_amount).toLocaleString('en-IN') + '</td></tr>' : ''}
              <tr class="border-top"><td class="text-muted fw-bold">Amount Paid</td><td class="fw-bold fs-5" style="color:var(--sc-primary);">₹${parseFloat(r.amount_paid||0).toLocaleString('en-IN')}</td></tr>
            </table>
            <h6 class="fw-bold mb-2"><i class="fas fa-credit-card me-1"></i>Payment Info</h6>
            <table class="table table-sm table-borderless">
              <tr><td class="text-muted" style="width:140px;">Method</td><td>${(r.payment_method||'').charAt(0).toUpperCase() + (r.payment_method||'').slice(1)}</td></tr>
              <tr><td class="text-muted">Transaction ID</td><td><code>${r.transaction_id||'-'}</code></td></tr>
              ${r.razorpay_order_id ? '<tr><td class="text-muted">Order ID</td><td><code>' + r.razorpay_order_id + '</code></td></tr>' : ''}
              <tr><td class="text-muted">Status</td><td><span class="badge ${r.status === 'completed' ? 'bg-success' : (r.status === 'refunded' ? 'bg-info' : 'bg-warning')}">${(r.status||'').charAt(0).toUpperCase() + (r.status||'').slice(1)}</span></td></tr>
            </table>
          </div>`;
        document.getElementById('receiptBody').innerHTML = html;
      } else {
        document.getElementById('receiptBody').innerHTML = '<div class="alert alert-danger">' + data.message + '</div>';
      }
    })
    .catch(() => {
      document.getElementById('receiptBody').innerHTML = '<div class="alert alert-danger">Failed to load receipt.</div>';
    });
}

function printReceipt() {
  const content = document.getElementById('receiptContent');
  if (!content) return;
  const win = window.open('', '_blank');
  win.document.write('<html><head><title>Payment Receipt</title>');
  win.document.write('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">');
  win.document.write('<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">');
  win.document.write('</head><body class="p-4">');
  win.document.write(content.innerHTML);
  win.document.write('</body></html>');
  win.document.close();
  setTimeout(() => { win.print(); }, 500);
}

function showRefundModal(paymentId, amount) {
  document.getElementById('refundPaymentId').value = paymentId;
  document.getElementById('refundAmount').value = amount;
  document.getElementById('refundAmount').max = amount;
  document.getElementById('maxRefundAmount').textContent = '₹' + parseFloat(amount).toLocaleString('en-IN');
  document.getElementById('refundReason').value = '';
  new bootstrap.Modal(document.getElementById('refundModal')).show();
}

function viewProof(proofUrl) {
  const modal = new bootstrap.Modal(document.getElementById('proofModal'));
  const body = document.getElementById('proofBody');
  if (proofUrl.match(/\.(pdf)$/i)) {
    body.innerHTML = '<iframe src="' + proofUrl + '" style="width:100%;height:500px;border:none;"></iframe>';
  } else {
    body.innerHTML = '<img src="' + proofUrl + '" class="img-fluid rounded" style="max-height:500px;" alt="Payment Proof">';
  }
  modal.show();
}

function approveManualPayment(paymentId) {
  Swal.fire({
    title: 'Approve Payment?',
    text: 'This will approve the manual payment and enroll the student.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#28a745',
    confirmButtonText: 'Yes, Approve',
    cancelButtonText: 'Cancel'
  }).then(result => {
    if (!result.isConfirmed) return;
    fetch('/api/payments', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
      body: JSON.stringify({
        action: 'approve-manual-payment',
        payment_id: paymentId,
        csrf_token: csrfToken
      })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        Swal.fire({ icon: 'success', title: 'Approved!', text: data.message }).then(() => location.reload());
      } else {
        toastr.error(data.message);
      }
    })
    .catch(() => toastr.error('Failed to approve payment'));
  });
}

function showRejectModal(paymentId) {
  document.getElementById('rejectPaymentId').value = paymentId;
  document.getElementById('rejectReason').value = '';
  new bootstrap.Modal(document.getElementById('rejectModal')).show();
}

function processReject() {
  const paymentId = document.getElementById('rejectPaymentId').value;
  const reason = document.getElementById('rejectReason').value;
  const btn = document.getElementById('processRejectBtn');

  if (!paymentId) return;

  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Processing...';

  fetch('/api/payments', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
    body: JSON.stringify({
      action: 'reject-manual-payment',
      payment_id: paymentId,
      reason: reason,
      csrf_token: csrfToken
    })
  })
  .then(r => r.json())
  .then(data => {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-times me-1"></i>Reject Payment';
    if (data.success) {
      bootstrap.Modal.getInstance(document.getElementById('rejectModal')).hide();
      Swal.fire({ icon: 'success', title: 'Rejected', text: data.message }).then(() => location.reload());
    } else {
      toastr.error(data.message);
    }
  })
  .catch(() => {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-times me-1"></i>Reject Payment';
    toastr.error('Failed to reject payment');
  });
}

function processRefund() {
  const paymentId = document.getElementById('refundPaymentId').value;
  const amount = parseFloat(document.getElementById('refundAmount').value);
  const reason = document.getElementById('refundReason').value;
  const btn = document.getElementById('processRefundBtn');

  if (!paymentId || !amount || amount <= 0) {
    toastr.error('Please enter a valid refund amount');
    return;
  }

  Swal.fire({
    title: 'Confirm Refund',
    html: 'Process refund of <strong>₹' + amount.toLocaleString('en-IN') + '</strong>?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#f0ad4e',
    confirmButtonText: 'Yes, Refund',
    cancelButtonText: 'Cancel'
  }).then(result => {
    if (!result.isConfirmed) return;

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Processing...';

    fetch('/api/payments', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
      body: JSON.stringify({
        action: 'refund',
        payment_id: paymentId,
        refund_amount: amount,
        reason: reason,
        csrf_token: csrfToken
      })
    })
    .then(r => r.json())
    .then(data => {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-undo me-1"></i>Process Refund';
      if (data.success) {
        bootstrap.Modal.getInstance(document.getElementById('refundModal')).hide();
        Swal.fire({ icon: 'success', title: 'Refund Processed', text: data.message }).then(() => location.reload());
      } else {
        toastr.error(data.message);
      }
    })
    .catch(() => {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-undo me-1"></i>Process Refund';
      toastr.error('Failed to process refund');
    });
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
