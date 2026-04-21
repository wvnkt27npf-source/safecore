<?php
require_once __DIR__ . '/../../config.php';
$auth->requireAuth('student');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];

$examId = $routeParams['id'] ?? '';
$exam = $db->getById('exams', $examId);

if (!$exam) {
    flash('error', 'Exam not found.');
    redirect('/student/exams');
}

$module = $db->getById('modules', $exam['module_id']);
if (!$module) {
    flash('error', 'Module not found.');
    redirect('/student/exams');
}

$course = $db->getById('courses', $module['course_id']);
$enrollments = $db->where('enrollments', 'user_id', $userId);
$paidEnrollments = array_filter($enrollments, fn($e) => ($e['payment_status'] ?? 'paid') === 'paid');
$enrolledCourseIds = array_column($paidEnrollments, 'course_id');
if (!in_array($module['course_id'], $enrolledCourseIds)) {
    flash('error', 'You are not enrolled in this course or your payment is pending.');
    redirect('/student/exams');
}

$allResults = $db->where('exam_results', 'exam_id', $examId);
$myResults = array_values(array_filter($allResults, fn($r) => ($r['user_id'] ?? '') === $userId));
usort($myResults, function($a, $b) {
    return strcmp($b['completed_at'] ?? '', $a['completed_at'] ?? '');
});

$latestResult = !empty($myResults) ? $myResults[0] : null;

if (!$latestResult) {
    flash('error', 'No exam results found.');
    redirect('/student/exams');
}

$examTitle = $exam['title'];
$pageTitle = 'Exam Result - ' . $examTitle;

$allQuestions = $db->where('questions', 'exam_id', $examId);
$questionIds = json_decode($latestResult['question_ids'] ?? '[]', true);
$studentAnswers = json_decode($latestResult['answers'] ?? '{}', true);

$questionsMap = [];
foreach ($allQuestions as $q) {
    $questionsMap[$q['id']] = $q;
}

if (!empty($questionIds)) {
    $examQuestions = [];
    foreach ($questionIds as $qid) {
        if (isset($questionsMap[$qid])) {
            $examQuestions[] = $questionsMap[$qid];
        }
    }
} else {
    $qPerExam = intval($exam['questions_per_exam'] ?? 0);
    if ($qPerExam > 0 && $qPerExam < count($allQuestions) && count($allQuestions) > 0) {
        $seed = crc32($userId . '-' . $examId);
        mt_srand($seed);
        $indices = range(0, count($allQuestions) - 1);
        for ($i = count($indices) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            $tmp = $indices[$i];
            $indices[$i] = $indices[$j];
            $indices[$j] = $tmp;
        }
        $indices = array_slice($indices, 0, $qPerExam);
        mt_srand();
        $examQuestions = [];
        foreach ($indices as $idx) {
            $examQuestions[] = $allQuestions[$idx];
        }
    } else {
        $examQuestions = $allQuestions;
    }
}

$score = intval($latestResult['score']);
$totalMarks = intval($latestResult['total_marks']);
$passMarks = intval($latestResult['pass_marks']);
$status = $latestResult['status'];
$percentage = $totalMarks > 0 ? round(($score / $totalMarks) * 100) : 0;

ob_start();
?>

<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4 class="fw-bold mb-1"><?php echo sanitize($examTitle); ?></h4>
      <p class="text-muted mb-0"><?php echo sanitize($course['title'] ?? ''); ?></p>
    </div>
    <a href="/student/exams" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-1"></i>Back to Exams
    </a>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-md-3">
      <div class="card border-0 shadow-sm text-center">
        <div class="card-body">
          <div class="position-relative d-inline-block mb-2">
            <svg viewBox="0 0 120 120" width="100" height="100">
              <circle cx="60" cy="60" r="54" fill="none" stroke="#e9ecef" stroke-width="8"/>
              <circle cx="60" cy="60" r="54" fill="none" stroke="<?php echo $status === 'passed' ? '#28a745' : '#dc3545'; ?>" stroke-width="8" stroke-dasharray="<?php echo round(339.3 * $percentage / 100); ?> 339.3" stroke-linecap="round" transform="rotate(-90 60 60)"/>
              <text x="60" y="60" text-anchor="middle" dominant-baseline="central" font-size="24" font-weight="bold" fill="<?php echo $status === 'passed' ? '#28a745' : '#dc3545'; ?>"><?php echo $percentage; ?>%</text>
            </svg>
          </div>
          <h6 class="fw-bold mb-0">Score</h6>
          <p class="mb-0 fs-5 fw-bold"><?php echo $score; ?>/<?php echo $totalMarks; ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-0 shadow-sm text-center">
        <div class="card-body">
          <i class="fas fa-<?php echo $status === 'passed' ? 'check-circle text-success' : 'times-circle text-danger'; ?> fa-3x mb-2"></i>
          <h6 class="fw-bold mb-0">Result</h6>
          <span class="badge <?php echo $status === 'passed' ? 'bg-success' : 'bg-danger'; ?> fs-6 mt-1"><?php echo ucfirst($status); ?></span>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-0 shadow-sm text-center">
        <div class="card-body">
          <i class="fas fa-bullseye fa-3x mb-2 text-warning"></i>
          <h6 class="fw-bold mb-0">Pass Marks</h6>
          <p class="mb-0 fs-5 fw-bold"><?php echo $passMarks; ?>/<?php echo $totalMarks; ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-0 shadow-sm text-center">
        <div class="card-body">
          <i class="fas fa-calendar-check fa-3x mb-2 text-info"></i>
          <h6 class="fw-bold mb-0">Completed</h6>
          <p class="mb-0 small"><?php echo date('d M Y, h:i A', strtotime($latestResult['completed_at'])); ?></p>
        </div>
      </div>
    </div>
  </div>

  <?php if (count($myResults) > 1): ?>
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-transparent">
      <h6 class="mb-0 fw-bold"><i class="fas fa-history me-2"></i>All Attempts</h6>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead class="table-light">
            <tr>
              <th>Attempt</th>
              <th>Score</th>
              <th>Status</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (array_reverse($myResults) as $i => $r): ?>
            <tr <?php echo $r['id'] === $latestResult['id'] ? 'class="table-active"' : ''; ?>>
              <td>#<?php echo $i + 1; ?></td>
              <td><?php echo sanitize($r['score']); ?>/<?php echo sanitize($r['total_marks']); ?></td>
              <td><span class="badge <?php echo $r['status'] === 'passed' ? 'bg-success' : 'bg-danger'; ?>"><?php echo ucfirst($r['status']); ?></span></td>
              <td><?php echo date('d M Y, h:i A', strtotime($r['completed_at'])); ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent">
      <h6 class="mb-0 fw-bold"><i class="fas fa-list-ol me-2"></i>Question Review</h6>
    </div>
    <div class="card-body">
      <?php foreach ($examQuestions as $qIdx => $question):
        $qText = $question['question_text'];
        $options = json_decode($question['options'], true);
        if (!is_array($options)) $options = [];
        $correctOption = intval($question['correct_option']);
        $studentAnswer = isset($studentAnswers[$question['id']]) ? intval($studentAnswers[$question['id']]) : -1;
        $isCorrect = $studentAnswer === $correctOption;
      ?>
      <div class="mb-4 p-3 rounded border <?php echo $isCorrect ? 'border-success bg-success bg-opacity-10' : 'border-danger bg-danger bg-opacity-10'; ?>">
        <div class="d-flex gap-2 mb-2">
          <span class="badge <?php echo $isCorrect ? 'bg-success' : 'bg-danger'; ?> rounded-pill"><?php echo $qIdx + 1; ?></span>
          <h6 class="mb-0"><?php echo sanitize($qText); ?></h6>
          <span class="ms-auto badge <?php echo $isCorrect ? 'bg-success' : 'bg-danger'; ?>"><?php echo $isCorrect ? '+' . $question['marks'] : '0'; ?>/<?php echo $question['marks']; ?></span>
        </div>
        <div class="ms-4">
          <?php foreach ($options as $oIdx => $option): ?>
            <?php
              $isStudentPick = $oIdx === $studentAnswer;
              $isCorrectOpt = $oIdx === $correctOption;
              $optClass = '';
              $optIcon = '';
              if ($isCorrectOpt) {
                  $optClass = 'text-success fw-bold';
                  $optIcon = '<i class="fas fa-check-circle text-success me-1"></i>';
              }
              if ($isStudentPick && !$isCorrectOpt) {
                  $optClass = 'text-danger text-decoration-line-through';
                  $optIcon = '<i class="fas fa-times-circle text-danger me-1"></i>';
              }
            ?>
            <div class="mb-1 <?php echo $optClass; ?>">
              <?php echo $optIcon; ?>
              <?php echo sanitize($option); ?>
              <?php if ($isStudentPick && !$isCorrectOpt): ?><small class="text-danger ms-1">(Your answer)</small><?php endif; ?>
              <?php if ($isCorrectOpt): ?><small class="text-success ms-1">(Correct)</small><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
