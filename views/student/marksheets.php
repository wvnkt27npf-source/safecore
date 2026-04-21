<?php
require_once __DIR__ . '/../../config.php';
$auth->requireAuth('student');
$user   = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = 'My Marksheets';

$marksheets = $db->where('marksheets', 'student_id', $userId);
$marksheets = $db->orderBy($marksheets, 'exam_date', 'desc');

$allCourses = $db->getAll('courses');
$courseMap  = array_column($allCourses, null, 'id');

ob_start();
?>

<div class="container-fluid">
  <h3 class="fw-bold mb-4"><i class="fas fa-scroll me-2"></i>My Marksheets</h3>

  <?php if (empty($marksheets)): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center py-5">
        <i class="fas fa-scroll fa-4x text-muted mb-3"></i>
        <h5 class="text-muted">No marksheets yet</h5>
        <p class="text-muted small">Your statement of marks will appear here automatically once you complete all exams in a course.</p>
      </div>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($marksheets as $ms):
        $course  = $courseMap[$ms['course_id'] ?? ''] ?? null;
        $pct     = (float)($ms['percentage'] ?? 0);
        $res     = $ms['result_class'] ?? 'Fail';
        $resCls  = match(true) {
            str_contains($res, 'First')  => 'success',
            str_contains($res, 'Second') => 'info',
            str_contains($res, 'Pass')   => 'warning',
            default                      => 'danger',
        };
      ?>
      <div class="col-md-6 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <div class="d-flex align-items-start gap-3 mb-3">
              <div class="rounded-circle bg-primary bg-opacity-10 p-3 flex-shrink-0">
                <i class="fas fa-scroll fa-lg text-primary"></i>
              </div>
              <div class="flex-grow-1" style="min-width:0;">
                <h6 class="mb-1 fw-semibold"><?php echo sanitize($course['title'] ?? 'Unknown Course'); ?></h6>
                <small class="text-muted">
                  <i class="fas fa-calendar me-1"></i><?php echo sanitize($ms['exam_date'] ?? '-'); ?> &bull;
                  <?php echo sanitize($ms['exam_type'] ?? ''); ?>
                </small>
              </div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <div class="border rounded p-2 text-center">
                  <div class="fs-5 fw-bold text-primary"><?php echo number_format($pct, 1); ?>%</div>
                  <small class="text-muted">Percentage</small>
                </div>
              </div>
              <div class="col-6">
                <div class="border rounded p-2 text-center">
                  <div class="fs-5 fw-bold"><?php echo (int)($ms['total_obtained'] ?? 0); ?>/<?php echo (int)($ms['total_max'] ?? 0); ?></div>
                  <small class="text-muted">Score</small>
                </div>
              </div>
            </div>

            <div class="mb-3">
              <span class="badge bg-<?php echo $resCls; ?> fs-6 px-3 py-1"><?php echo sanitize($res); ?></span>
              <?php if (!empty($ms['certificate_no'])): ?>
                <small class="text-muted ms-2"><code><?php echo sanitize($ms['certificate_no']); ?></code></small>
              <?php endif; ?>
            </div>
          </div>
          <div class="card-footer bg-transparent d-flex gap-2">
            <a href="/student/marksheets/<?php echo sanitize($ms['id']); ?>" class="btn btn-outline-primary btn-sm flex-grow-1" target="_blank">
              <i class="fas fa-eye me-1"></i>View &amp; Print
            </a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
