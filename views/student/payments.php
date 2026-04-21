<?php
require_once __DIR__ . '/../../config.php';
$auth->requireAuth('student');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = 'My Payments';

$allPayments = $db->getAll('payments');
$myPayments = array_values(array_filter($allPayments, fn($p) => ($p['user_id'] ?? '') === $userId));
usort($myPayments, function($a, $b) {
    return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
});

$coursesMap = [];
$allCourses = $db->getAll('courses');
foreach ($allCourses as $c) {
    $coursesMap[$c['id']] = $c;
}

$totalPaid = 0;
$pendingCount = 0;
foreach ($myPayments as $p) {
    if (($p['status'] ?? '') === 'paid' || ($p['status'] ?? '') === 'captured') {
        $totalPaid += floatval($p['amount'] ?? 0);
    }
    if (($p['status'] ?? '') === 'pending') {
        $pendingCount++;
    }
}

ob_start();
?>

<div class="container-fluid">
  <h3 class="fw-bold mb-4"><i class="fas fa-credit-card me-2"></i>My Payments</h3>

  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="card border-0 shadow-sm">
        <div class="card-body text-center">
          <i class="fas fa-receipt fa-2x mb-2" style="color: var(--sc-primary);"></i>
          <h6 class="text-muted mb-1">Total Transactions</h6>
          <h4 class="fw-bold mb-0"><?php echo count($myPayments); ?></h4>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card border-0 shadow-sm">
        <div class="card-body text-center">
          <i class="fas fa-rupee-sign fa-2x mb-2 text-success"></i>
          <h6 class="text-muted mb-1">Total Paid</h6>
          <h4 class="fw-bold mb-0 text-success">₹<?php echo number_format($totalPaid, 2); ?></h4>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card border-0 shadow-sm">
        <div class="card-body text-center">
          <i class="fas fa-clock fa-2x mb-2 text-warning"></i>
          <h6 class="text-muted mb-1">Pending</h6>
          <h4 class="fw-bold mb-0 text-warning"><?php echo $pendingCount; ?></h4>
        </div>
      </div>
    </div>
  </div>

  <?php if (empty($myPayments)): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center py-5">
        <i class="fas fa-file-invoice fa-4x text-muted mb-3"></i>
        <h5 class="text-muted">No payments yet</h5>
        <p class="text-muted">Your payment history will appear here after you enroll in a course.</p>
        <a href="/courses" class="btn btn-sc-primary mt-2">
          <i class="fas fa-compass me-1"></i>Browse Courses
        </a>
      </div>
    </div>
  <?php else: ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0" id="paymentsTable">
            <thead class="table-light">
              <tr>
                <th>Date</th>
                <th>Course</th>
                <th>Amount</th>
                <th>Method</th>
                <th>Transaction ID</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($myPayments as $payment):
                $course = $coursesMap[$payment['course_id'] ?? ''] ?? null;
                $courseName = $course ? ($course['title'] ?? 'Unknown') : 'Unknown';
                $status = $payment['status'] ?? 'unknown';
                $method = $payment['payment_method'] ?? 'online';
                $txnId = $payment['razorpay_payment_id'] ?? ($payment['transaction_id'] ?? '-');

                $statusBadge = match($status) {
                    'paid', 'captured' => 'bg-success',
                    'pending' => 'bg-warning text-dark',
                    'rejected' => 'bg-danger',
                    'refunded' => 'bg-info',
                    default => 'bg-secondary',
                };
                $statusLabel = match($status) {
                    'paid', 'captured' => 'Paid',
                    'pending' => 'Pending Approval',
                    'rejected' => 'Rejected',
                    'refunded' => 'Refunded',
                    default => ucfirst($status),
                };
                $methodLabel = match($method) {
                    'manual' => 'Bank Transfer',
                    'razorpay' => 'Online (Razorpay)',
                    'coupon' => 'Coupon/Free',
                    default => ucfirst($method),
                };
                $methodIcon = match($method) {
                    'manual' => 'fa-university',
                    'razorpay' => 'fa-credit-card',
                    'coupon' => 'fa-tags',
                    default => 'fa-money-bill',
                };
              ?>
              <tr>
                <td>
                  <small><?php echo date('d M Y', strtotime($payment['created_at'] ?? 'now')); ?></small>
                  <br><small class="text-muted"><?php echo date('h:i A', strtotime($payment['created_at'] ?? 'now')); ?></small>
                </td>
                <td>
                  <span class="fw-semibold"><?php echo sanitize($courseName); ?></span>
                </td>
                <td class="fw-bold">₹<?php echo number_format(floatval($payment['amount'] ?? 0), 2); ?></td>
                <td>
                  <span class="badge bg-light text-dark border">
                    <i class="fas <?php echo $methodIcon; ?> me-1"></i><?php echo $methodLabel; ?>
                  </span>
                </td>
                <td>
                  <code class="small"><?php echo sanitize($txnId ?: '-'); ?></code>
                </td>
                <td>
                  <span class="badge <?php echo $statusBadge; ?>"><?php echo $statusLabel; ?></span>
                  <?php if ($status === 'rejected' && !empty($payment['rejection_reason'])): ?>
                    <br><small class="text-danger"><i class="fas fa-info-circle me-1"></i><?php echo sanitize($payment['rejection_reason']); ?></small>
                  <?php endif; ?>
                  <?php if ($status === 'pending' && $method === 'manual'): ?>
                    <br><small class="text-muted"><i class="fas fa-hourglass-half me-1"></i>Awaiting admin verification</small>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  if ($.fn.DataTable && document.getElementById('paymentsTable')) {
    $('#paymentsTable').DataTable({
      responsive: true,
      order: [[0, 'desc']],
      pageLength: 10,
      language: { search: '', searchPlaceholder: 'Search payments...' }
    });
  }
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
