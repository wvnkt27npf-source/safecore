<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Manage Reviews';

$reviews = $db->getAll('reviews');
$profiles = $db->getAll('profiles');
$courses = $db->getAll('courses');

$profileMap = [];
foreach ($profiles as $p) {
    $profileMap[$p['user_id'] ?? ''] = $p['name'] ?? '';
}
$courseMap = [];
foreach ($courses as $c) {
    $courseMap[$c['id'] ?? ''] = $c['title'] ?? '';
}

$totalReviews = count($reviews);
$approvedCount = count(array_filter($reviews, fn($r) => ($r['status'] ?? '') === 'approved'));
$rejectedCount = count(array_filter($reviews, fn($r) => ($r['status'] ?? '') === 'rejected'));
$avgRating = 0;
if ($totalReviews > 0) {
    $avgRating = round(array_sum(array_map(fn($r) => (int)($r['rating'] ?? 0), $reviews)) / $totalReviews, 1);
}

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-star me-2"></i>Manage Reviews</h4>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-3 col-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body p-3 d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;background:rgba(var(--sc-primary-rgb),0.1);">
          <i class="fas fa-comments fs-5" style="color:var(--sc-primary);"></i>
        </div>
        <div>
          <div class="fs-3 fw-bold" style="color:var(--sc-primary);"><?php echo $totalReviews; ?></div>
          <div class="text-muted small">Total Reviews</div>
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
          <div class="fs-3 fw-bold text-success"><?php echo $approvedCount; ?></div>
          <div class="text-muted small">Approved</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body p-3 d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;background:rgba(220,53,69,0.1);">
          <i class="fas fa-times-circle fs-5 text-danger"></i>
        </div>
        <div>
          <div class="fs-3 fw-bold text-danger"><?php echo $rejectedCount; ?></div>
          <div class="text-muted small">Rejected</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body p-3 d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;background:rgba(255,165,0,0.1);">
          <i class="fas fa-star fs-5 text-warning"></i>
        </div>
        <div>
          <div class="fs-3 fw-bold text-warning"><?php echo $avgRating; ?></div>
          <div class="text-muted small">Avg Rating</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover w-100" id="reviewsTable">
        <thead>
          <tr>
            <th>#</th>
            <th>Course</th>
            <th>Student</th>
            <th>Rating</th>
            <th>Review</th>
            <th>Status</th>
            <th>Date</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $idx = 1; foreach ($reviews as $r):
            $statusClass = match($r['status'] ?? 'approved') {
              'approved' => 'bg-success',
              'rejected' => 'bg-danger',
              default => 'bg-secondary'
            };
            $stars = '';
            $rating = (int)($r['rating'] ?? 0);
            for ($i = 1; $i <= 5; $i++) {
              $stars .= $i <= $rating ? '<i class="fas fa-star text-warning"></i>' : '<i class="far fa-star text-muted"></i>';
            }
          ?>
          <tr>
            <td><?php echo $idx++; ?></td>
            <td class="fw-semibold"><?php echo sanitize($courseMap[$r['course_id'] ?? ''] ?? 'Unknown'); ?></td>
            <td><?php echo sanitize($profileMap[$r['user_id'] ?? ''] ?? 'Unknown'); ?></td>
            <td><?php echo $stars; ?> <span class="small text-muted">(<?php echo $rating; ?>)</span></td>
            <td style="max-width:300px;">
              <div class="text-truncate" title="<?php echo sanitize($r['review_text'] ?? ''); ?>"><?php echo sanitize($r['review_text'] ?? ''); ?></div>
            </td>
            <td><span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($r['status'] ?? 'approved'); ?></span></td>
            <td class="small"><?php echo sanitize($r['created_at'] ?? ''); ?></td>
            <td>
              <div class="btn-group btn-group-sm">
                <?php if (($r['status'] ?? '') !== 'approved'): ?>
                  <button class="btn btn-outline-success" onclick="moderateReview('<?php echo sanitize($r['id']); ?>', 'approved')" title="Approve"><i class="fas fa-check"></i></button>
                <?php endif; ?>
                <?php if (($r['status'] ?? '') !== 'rejected'): ?>
                  <button class="btn btn-outline-warning" onclick="moderateReview('<?php echo sanitize($r['id']); ?>', 'rejected')" title="Reject"><i class="fas fa-ban"></i></button>
                <?php endif; ?>
                <button class="btn btn-outline-danger" onclick="deleteReview('<?php echo sanitize($r['id']); ?>')" title="Delete"><i class="fas fa-trash"></i></button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  $('#reviewsTable').DataTable({
    responsive: true,
    order: [[6, 'desc']],
    pageLength: 25,
    columnDefs: [{ orderable: false, targets: [7] }]
  });
});

var csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function moderateReview(id, status) {
  fetch('/api/reviews', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action: 'moderate', id: id, status: status, csrf_token: csrfToken})
  }).then(function(r) { return r.json(); }).then(function(d) {
    if (d.success) { toastr.success(d.message); location.reload(); }
    else toastr.error(d.message || 'Error');
  });
}

function deleteReview(id) {
  Swal.fire({
    title: 'Delete this review?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc3545',
    confirmButtonText: 'Delete'
  }).then(function(r) {
    if (r.isConfirmed) {
      fetch('/api/reviews', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
        body: JSON.stringify({action: 'delete', id: id, csrf_token: csrfToken})
      }).then(function(r) { return r.json(); }).then(function(d) {
        if (d.success) { toastr.success(d.message); location.reload(); }
        else toastr.error(d.message || 'Error');
      });
    }
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
