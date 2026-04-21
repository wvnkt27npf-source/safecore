<?php
require_once __DIR__ . '/../../config.php';
$auth->requireAuth('student');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = $lang->get('exams.available_exams');

$enrollments = $db->where('enrollments', 'user_id', $userId);
$paidEnrollments = array_filter($enrollments, fn($e) => ($e['payment_status'] ?? 'paid') === 'paid');
$enrolledCourseIds = array_column($paidEnrollments, 'course_id');

$examResults = $db->where('exam_results', 'user_id', $userId);
$resultsByExam = [];
$attemptsByExam = [];
foreach ($examResults as $r) {
    $resultsByExam[$r['exam_id']] = $r;
    $eid = $r['exam_id'] ?? '';
    if (!isset($attemptsByExam[$eid])) $attemptsByExam[$eid] = 0;
    $attemptsByExam[$eid]++;
}

$exams = [];
foreach ($enrolledCourseIds as $cid) {
    $modules = $db->where('modules', 'course_id', $cid);
    foreach ($modules as $mod) {
        $moduleExams = $db->where('exams', 'module_id', $mod['id']);
        foreach ($moduleExams as $exam) {
            if (($exam['is_active'] ?? '') !== 'true') continue;
            $course = $db->getById('courses', $cid);
            $exam['course_title'] = $course ? $course['title'] : '';
            $exam['result'] = $resultsByExam[$exam['id']] ?? null;
            $exams[] = $exam;
        }
    }
}

ob_start();
?>

<div class="container-fluid">
  <h3 class="fw-bold mb-4"><?php echo sanitize($lang->get('exams.available_exams')); ?></h3>

  <?php if (empty($exams)): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center py-5">
        <i class="fas fa-file-alt fa-4x text-muted mb-3"></i>
        <h5 class="text-muted"><?php echo sanitize($lang->get('common.no_data')); ?></h5>
      </div>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($exams as $exam): ?>
        <?php
          $examTitle = $exam['title'];
          $result = $exam['result'];
          $status = 'not_attempted';
          $statusBadge = 'bg-secondary';
          $statusText = $lang->get('exams.not_attempted');
          if ($result) {
              if (($result['status'] ?? '') === 'passed') {
                  $status = 'passed';
                  $statusBadge = 'bg-success';
                  $statusText = $lang->get('exams.pass');
              } else {
                  $status = 'failed';
                  $statusBadge = 'bg-danger';
                  $statusText = $lang->get('exams.fail');
              }
          }
        ?>
        <div class="col-md-6 col-xl-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <h5 class="card-title mb-0"><?php echo sanitize($examTitle); ?></h5>
                <span class="badge <?php echo $statusBadge; ?>"><?php echo sanitize($statusText); ?></span>
              </div>
              <p class="text-muted small mb-3"><?php echo sanitize($exam['course_title']); ?></p>
              <?php
                $allQs = $db->where('questions', 'exam_id', $exam['id']);
                $totalQBank = count($allQs);
                $qPerExam = intval($exam['questions_per_exam'] ?? 0);
                $showQCount = ($qPerExam > 0 && $qPerExam < $totalQBank) ? $qPerExam : $totalQBank;
              ?>
              <div class="row g-2 mb-3">
                <div class="col-3 text-center">
                  <div class="fw-bold"><?php echo sanitize($exam['duration_minutes']); ?></div>
                  <small class="text-muted"><?php echo sanitize($lang->get('exams.duration')); ?></small>
                </div>
                <div class="col-3 text-center">
                  <div class="fw-bold"><?php echo $showQCount; ?></div>
                  <small class="text-muted">Questions</small>
                </div>
                <div class="col-3 text-center">
                  <div class="fw-bold"><?php echo sanitize($exam['total_marks']); ?></div>
                  <small class="text-muted"><?php echo sanitize($lang->get('exams.total_marks')); ?></small>
                </div>
                <div class="col-3 text-center">
                  <div class="fw-bold"><?php echo sanitize($exam['pass_marks']); ?></div>
                  <small class="text-muted"><?php echo sanitize($lang->get('exams.pass_marks')); ?></small>
                </div>
              </div>


              <?php if ($result): ?>
                <div class="mb-3 p-2 rounded bg-light">
                  <div class="d-flex justify-content-between small">
                    <span><?php echo sanitize($lang->get('exams.score')); ?>:</span>
                    <span class="fw-bold"><?php echo sanitize($result['score']); ?>/<?php echo sanitize($result['total_marks']); ?></span>
                  </div>
                </div>
              <?php endif; ?>
              <?php $myAttempts = $attemptsByExam[$exam['id']] ?? 0; ?>
              <div class="d-flex justify-content-between align-items-center mb-2">
                <small class="text-muted">Attempts: <span class="<?php echo $myAttempts >= 3 ? 'text-danger fw-bold' : ''; ?>"><?php echo $myAttempts; ?>/3</span></small>
                <?php if ($result): ?>
                  <small class="text-muted"><?php echo sanitize($lang->get('exams.score')); ?>: <?php echo sanitize($result['score']); ?>/<?php echo sanitize($result['total_marks']); ?></small>
                <?php endif; ?>
              </div>
              <div class="d-flex gap-2">
                <?php if ($myAttempts >= 3): ?>
                  <button class="btn btn-secondary flex-grow-1" disabled>
                    <i class="fas fa-ban me-1"></i>Max Attempts Reached
                  </button>
                <?php elseif ($status === 'not_attempted' || $status === 'failed'): ?>
                  <a href="/student/exams/<?php echo sanitize($exam['id']); ?>/take" class="btn btn-primary flex-grow-1">
                    <i class="fas fa-play me-1"></i><?php echo sanitize($lang->get('exams.take_exam')); ?>
                    <?php if ($myAttempts > 0): ?><small>(Attempt <?php echo $myAttempts + 1; ?>)</small><?php endif; ?>
                  </a>
                <?php endif; ?>
                <?php if ($result): ?>
                  <a href="/student/exams/<?php echo sanitize($exam['id']); ?>/result" class="btn btn-outline-secondary flex-grow-1">
                    <i class="fas fa-chart-bar me-1"></i><?php echo sanitize($lang->get('exams.results')); ?>
                  </a>
                <?php endif; ?>
              </div>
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
