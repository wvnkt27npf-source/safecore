<?php
global $db, $auth, $lang;
$auth->requireAuth('instructor');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = $lang->get('nav.dashboard');

$myCourses = $db->where('courses', 'instructor_id', $userId);
$myCourseIds = array_column($myCourses, 'id');
$myCourseCount = count($myCourses);

$allEnrollments = $db->getAll('enrollments');
$myEnrollments = array_filter($allEnrollments, fn($e) => in_array($e['course_id'], $myCourseIds));
$myEnrollments = array_values($myEnrollments);
$studentUserIds = array_unique(array_column($myEnrollments, 'user_id'));
$totalStudents = count($studentUserIds);

$now = date('Y-m-d H:i:s');
$myLiveClasses = $db->where('live_classes', 'instructor_id', $userId);
$upcomingClasses = array_filter($myLiveClasses, fn($c) => ($c['scheduled_at'] ?? '') > $now);
$upcomingClasses = $db->orderBy(array_values($upcomingClasses), 'scheduled_at', 'asc');
$upcomingCount = count($upcomingClasses);

$contentItems = 0;
$allModuleIds = [];
$allLessonIds = [];
foreach ($myCourseIds as $cid) {
    $modules = $db->where('modules', 'course_id', $cid);
    $contentItems += count($modules);
    foreach ($modules as $mod) {
        $allModuleIds[] = $mod['id'];
        $lessons = $db->where('lessons', 'module_id', $mod['id']);
        $contentItems += count($lessons);
        foreach ($lessons as $les) {
            $allLessonIds[] = $les['id'];
        }
    }
}

$recentEnrollments = $db->orderBy($myEnrollments, 'enrolled_at', 'desc');
$recentEnrollments = array_slice($recentEnrollments, 0, 8);
$recentActivity = [];
foreach ($recentEnrollments as $enrollment) {
    $course = $db->getById('courses', $enrollment['course_id']);
    $profiles = $db->where('profiles', 'user_id', $enrollment['user_id']);
    $student = !empty($profiles) ? $profiles[0] : null;
    if ($course && $student) {
        $recentActivity[] = [
            'student_name' => $student['name'] ?? '',
            'course_title' => $course['title'],
            'enrolled_at' => $enrollment['enrolled_at'] ?? '',
        ];
    }
}

$allProgress = $db->getAll('student_progress');
$myProgress = array_filter($allProgress, fn($p) => in_array($p['course_id'], $myCourseIds));
$myProgress = array_values($myProgress);
$completedProgress = array_filter($myProgress, fn($p) => ($p['is_completed'] ?? '') === 'true');

$engagementByStudent = [];
foreach ($myProgress as $p) {
    $sid = $p['user_id'] ?? '';
    if (!$sid) continue;
    if (!isset($engagementByStudent[$sid])) {
        $engagementByStudent[$sid] = ['total' => 0, 'completed' => 0];
    }
    $engagementByStudent[$sid]['total']++;
    if (($p['is_completed'] ?? '') === 'true') {
        $engagementByStudent[$sid]['completed']++;
    }
}

$activeStudents = 0;
$totalLessonCount = count($allLessonIds);
foreach ($engagementByStudent as $sid => $stats) {
    if ($stats['completed'] > 0) {
        $activeStudents++;
    }
}
$engagementRate = $totalStudents > 0 ? round(($activeStudents / $totalStudents) * 100) : 0;

$avgCompletion = 0;
if (!empty($engagementByStudent) && $totalLessonCount > 0) {
    $totalPct = 0;
    foreach ($engagementByStudent as $stats) {
        $totalPct += ($stats['completed'] / $totalLessonCount) * 100;
    }
    $avgCompletion = round($totalPct / count($engagementByStudent));
}

$funnelData = [];
foreach ($myCourses as $course) {
    $cid = $course['id'];
    $enrolled = count(array_filter($myEnrollments, fn($e) => $e['course_id'] === $cid));
    $courseModules = $db->where('modules', 'course_id', $cid);
    $courseLessonIds = [];
    foreach ($courseModules as $mod) {
        $lessons = $db->where('lessons', 'module_id', $mod['id']);
        foreach ($lessons as $l) {
            $courseLessonIds[] = $l['id'];
        }
    }
    $courseLessonCount = count($courseLessonIds);

    $started = 0;
    $halfDone = 0;
    $completed = 0;

    if ($courseLessonCount > 0) {
        $courseEnrollments = array_filter($myEnrollments, fn($e) => $e['course_id'] === $cid);
        foreach ($courseEnrollments as $e) {
            $studentProgress = array_filter($myProgress, fn($p) => $p['user_id'] === $e['user_id'] && $p['course_id'] === $cid && ($p['is_completed'] ?? '') === 'true');
            $completedLessons = count($studentProgress);
            if ($completedLessons > 0) {
                $started++;
            }
            if ($completedLessons >= $courseLessonCount * 0.5) {
                $halfDone++;
            }
            if ($completedLessons >= $courseLessonCount) {
                $completed++;
            }
        }
    }

    $funnelData[] = [
        'title' => $course['title'],
        'enrolled' => $enrolled,
        'started' => $started,
        'half_done' => $halfDone,
        'completed' => $completed,
    ];
}

$allExams = $db->getAll('exams');
$myExamIds = [];
foreach ($allExams as $exam) {
    $examModuleId = $exam['module_id'] ?? '';
    if (in_array($examModuleId, $allModuleIds)) {
        $myExamIds[] = $exam['id'];
    }
}

$allExamResults = $db->getAll('exam_results');
$myExamResults = array_filter($allExamResults, fn($r) => in_array($r['exam_id'] ?? '', $myExamIds));
$myExamResults = array_values($myExamResults);
$myExamResults = $db->orderBy($myExamResults, 'completed_at', 'desc');
$recentExamResults = array_slice($myExamResults, 0, 10);

$totalExamsTaken = count($myExamResults);
$passedExams = count(array_filter($myExamResults, fn($r) => ($r['status'] ?? '') === 'passed'));
$failedExams = count(array_filter($myExamResults, fn($r) => ($r['status'] ?? '') === 'failed'));
$passRate = $totalExamsTaken > 0 ? round(($passedExams / $totalExamsTaken) * 100) : 0;

$avgScore = 0;
if ($totalExamsTaken > 0) {
    $totalScore = 0;
    foreach ($myExamResults as $r) {
        $score = (float)($r['score'] ?? 0);
        $totalMarks = (float)($r['total_marks'] ?? 1);
        $totalScore += ($totalMarks > 0) ? ($score / $totalMarks) * 100 : 0;
    }
    $avgScore = round($totalScore / $totalExamsTaken);
}

$funnelLabels = [];
$funnelEnrolled = [];
$funnelStarted = [];
$funnelCompleted = [];
foreach ($funnelData as $f) {
    $funnelLabels[] = mb_strlen($f['title']) > 20 ? mb_substr($f['title'], 0, 20) . '...' : $f['title'];
    $funnelEnrolled[] = $f['enrolled'];
    $funnelStarted[] = $f['started'];
    $funnelCompleted[] = $f['completed'];
}

ob_start();
?>

<div class="container-fluid">
  <div class="mb-4">
    <h3 class="fw-bold"><?php echo sanitize($lang->get('dashboard.welcome')); ?>, <?php echo sanitize($user['name'] ?? ''); ?>! 👋</h3>
    <p class="text-muted"><?php echo sanitize($lang->get('dashboard.overview')); ?></p>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="rounded-circle bg-primary bg-opacity-10 p-3">
            <i class="fas fa-users fa-lg text-primary"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?php echo $totalStudents; ?></div>
            <div class="text-muted small"><?php echo sanitize($lang->get('dashboard.total_students')); ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="rounded-circle bg-success bg-opacity-10 p-3">
            <i class="fas fa-book fa-lg text-success"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?php echo $myCourseCount; ?></div>
            <div class="text-muted small"><?php echo sanitize($lang->get('courses.my_courses')); ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="rounded-circle bg-warning bg-opacity-10 p-3">
            <i class="fas fa-video fa-lg text-warning"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?php echo $upcomingCount; ?></div>
            <div class="text-muted small"><?php echo sanitize($lang->get('dashboard.upcoming_classes')); ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="rounded-circle bg-info bg-opacity-10 p-3">
            <i class="fas fa-file-alt fa-lg text-info"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?php echo $contentItems; ?></div>
            <div class="text-muted small"><?php echo sanitize($lang->get('courses.course_content')); ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="rounded-circle bg-success bg-opacity-10 p-3">
            <i class="fas fa-chart-line fa-lg text-success"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?php echo $engagementRate; ?>%</div>
            <div class="text-muted small">Student Engagement</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="rounded-circle bg-primary bg-opacity-10 p-3">
            <i class="fas fa-tasks fa-lg text-primary"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?php echo $avgCompletion; ?>%</div>
            <div class="text-muted small">Avg Completion</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="rounded-circle bg-warning bg-opacity-10 p-3">
            <i class="fas fa-trophy fa-lg text-warning"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?php echo $passRate; ?>%</div>
            <div class="text-muted small">Exam Pass Rate</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="rounded-circle bg-danger bg-opacity-10 p-3">
            <i class="fas fa-percentage fa-lg text-danger"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?php echo $avgScore; ?>%</div>
            <div class="text-muted small">Avg Exam Score</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-auto">
      <a href="/instructor/content" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i><?php echo sanitize($lang->get('admin.add_lesson')); ?>
      </a>
    </div>
    <div class="col-auto">
      <a href="/instructor/live-classes" class="btn btn-success">
        <i class="fas fa-calendar-plus me-1"></i><?php echo sanitize($lang->get('live_classes.schedule_class')); ?>
      </a>
    </div>
  </div>

  <?php if (!empty($funnelData)): ?>
  <div class="row g-4 mb-4">
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0">
          <h5 class="mb-0 fw-semibold"><i class="fas fa-filter me-2 text-primary"></i>Course Completion Funnel</h5>
        </div>
        <div class="card-body">
          <div style="height: 300px;">
            <canvas id="completionFunnelChart"></canvas>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0">
          <h5 class="mb-0 fw-semibold"><i class="fas fa-chart-pie me-2 text-success"></i>Exam Results</h5>
        </div>
        <div class="card-body">
          <?php if ($totalExamsTaken > 0): ?>
          <div style="height: 220px;">
            <canvas id="examResultsPieChart"></canvas>
          </div>
          <div class="text-center mt-3">
            <span class="badge bg-success me-1"><?php echo $passedExams; ?> Passed</span>
            <span class="badge bg-danger"><?php echo $failedExams; ?> Failed</span>
          </div>
          <?php else: ?>
          <div class="text-center py-4">
            <i class="fas fa-clipboard-check fa-3x text-muted mb-3"></i>
            <p class="text-muted">No exam results yet</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="row g-4 mb-4">
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0">
          <h5 class="mb-0 fw-semibold"><i class="fas fa-clipboard-list me-2 text-warning"></i>Recent Exam Results</h5>
        </div>
        <div class="card-body">
          <?php if (empty($recentExamResults)): ?>
            <div class="text-center py-4">
              <i class="fas fa-clipboard-check fa-3x text-muted mb-3"></i>
              <p class="text-muted">No exam results yet</p>
            </div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <thead>
                  <tr>
                    <th>Student</th>
                    <th>Exam</th>
                    <th>Score</th>
                    <th>Status</th>
                    <th>Date</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recentExamResults as $result):
                    $profiles = $db->where('profiles', 'user_id', $result['user_id'] ?? '');
                    $studentName = !empty($profiles) ? ($profiles[0]['name'] ?? 'Unknown') : 'Unknown';
                    $exam = $db->getById('exams', $result['exam_id'] ?? '');
                    $examTitle = $exam ? ($exam['title'] ?? '') : 'Unknown';
                    $score = $result['score'] ?? 0;
                    $totalMarks = $result['total_marks'] ?? 0;
                    $pct = $totalMarks > 0 ? round(($score / $totalMarks) * 100) : 0;
                    $statusClass = ($result['status'] ?? '') === 'passed' ? 'success' : 'danger';
                  ?>
                  <tr>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width:30px;height:30px;">
                          <i class="fas fa-user text-primary" style="font-size:0.7rem;"></i>
                        </div>
                        <span class="small fw-semibold"><?php echo sanitize($studentName); ?></span>
                      </div>
                    </td>
                    <td><span class="small"><?php echo sanitize($examTitle); ?></span></td>
                    <td>
                      <span class="small fw-semibold"><?php echo $score; ?>/<?php echo $totalMarks; ?></span>
                      <span class="text-muted small">(<?php echo $pct; ?>%)</span>
                    </td>
                    <td><span class="badge bg-<?php echo $statusClass; ?>"><?php echo ucfirst($result['status'] ?? ''); ?></span></td>
                    <td><span class="small text-muted"><?php echo !empty($result['completed_at']) ? formatDate($result['completed_at'], 'd M Y') : ''; ?></span></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-0">
          <h5 class="mb-0 fw-semibold"><i class="fas fa-user-check me-2 text-info"></i>Student Engagement</h5>
        </div>
        <div class="card-body">
          <?php if (empty($funnelData)): ?>
            <div class="text-center py-4">
              <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
              <p class="text-muted">No course data available</p>
            </div>
          <?php else: ?>
            <?php foreach ($funnelData as $f): ?>
              <?php
                $completionPct = $f['enrolled'] > 0 ? round(($f['completed'] / $f['enrolled']) * 100) : 0;
                $startedPct = $f['enrolled'] > 0 ? round(($f['started'] / $f['enrolled']) * 100) : 0;
                $progressColor = $completionPct >= 50 ? 'success' : ($completionPct >= 25 ? 'warning' : 'danger');
              ?>
              <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="small fw-semibold"><?php echo sanitize($f['title']); ?></span>
                  <span class="badge bg-<?php echo $progressColor; ?>"><?php echo $completionPct; ?>%</span>
                </div>
                <div class="progress" style="height: 8px;">
                  <div class="progress-bar bg-<?php echo $progressColor; ?>" style="width: <?php echo $startedPct; ?>%; opacity: 0.5;"></div>
                  <div class="progress-bar bg-<?php echo $progressColor; ?>" style="width: <?php echo $completionPct; ?>%;"></div>
                </div>
                <div class="d-flex justify-content-between mt-1">
                  <span class="text-muted" style="font-size:0.7rem;"><?php echo $f['enrolled']; ?> enrolled</span>
                  <span class="text-muted" style="font-size:0.7rem;"><?php echo $f['started']; ?> active &middot; <?php echo $f['completed']; ?> completed</span>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0">
          <h5 class="mb-0 fw-semibold"><?php echo sanitize($lang->get('dashboard.recent_activity')); ?></h5>
        </div>
        <div class="card-body">
          <?php if (empty($recentActivity)): ?>
            <div class="text-center py-4">
              <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
              <p class="text-muted"><?php echo sanitize($lang->get('common.no_data')); ?></p>
            </div>
          <?php else: ?>
            <div class="list-group list-group-flush">
              <?php foreach ($recentActivity as $activity): ?>
                <div class="list-group-item px-0">
                  <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-primary bg-opacity-10 p-2">
                      <i class="fas fa-user-plus text-primary"></i>
                    </div>
                    <div class="flex-grow-1">
                      <div class="fw-semibold"><?php echo sanitize($activity['student_name']); ?></div>
                      <small class="text-muted"><?php echo sanitize($activity['course_title']); ?></small>
                    </div>
                    <small class="text-muted"><?php echo !empty($activity['enrolled_at']) ? formatDate($activity['enrolled_at']) : ''; ?></small>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0">
          <h5 class="mb-0 fw-semibold"><?php echo sanitize($lang->get('live_classes.upcoming')); ?></h5>
        </div>
        <div class="card-body">
          <?php if (empty($upcomingClasses)): ?>
            <div class="text-center py-4">
              <i class="fas fa-video fa-3x text-muted mb-3"></i>
              <p class="text-muted"><?php echo sanitize($lang->get('live_classes.no_classes')); ?></p>
            </div>
          <?php else: ?>
            <?php foreach (array_slice($upcomingClasses, 0, 5) as $class): ?>
              <?php
                $classTitle = $class['title'];
                $course = $db->getById('courses', $class['course_id'] ?? '');
                $courseTitle = '';
                if ($course) {
                    $courseTitle = $course['title'];
                }
              ?>
              <div class="mb-3 p-3 rounded border">
                <h6 class="mb-1"><?php echo sanitize($classTitle); ?></h6>
                <small class="text-muted d-block mb-1"><?php echo sanitize($courseTitle); ?></small>
                <div class="text-muted small mb-2">
                  <i class="fas fa-calendar me-1"></i><?php echo formatDate($class['scheduled_at']); ?>
                  <span class="ms-2"><i class="fas fa-clock me-1"></i><?php echo sanitize($class['duration_minutes'] ?? ''); ?> min</span>
                </div>
                <?php if (!empty($class['zoom_link'])): ?>
                  <a href="<?php echo sanitize($class['zoom_link']); ?>" target="_blank" class="btn btn-sm btn-success">
                    <i class="fas fa-video me-1"></i><?php echo sanitize($lang->get('live_classes.join')); ?>
                  </a>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var funnelLabels = <?php echo json_encode($funnelLabels); ?>;
  var funnelEnrolled = <?php echo json_encode($funnelEnrolled); ?>;
  var funnelStarted = <?php echo json_encode($funnelStarted); ?>;
  var funnelCompleted = <?php echo json_encode($funnelCompleted); ?>;

  var funnelCanvas = document.getElementById('completionFunnelChart');
  if (funnelCanvas && funnelLabels.length > 0) {
    new Chart(funnelCanvas, {
      type: 'bar',
      data: {
        labels: funnelLabels,
        datasets: [
          {
            label: 'Enrolled',
            data: funnelEnrolled,
            backgroundColor: 'rgba(13, 110, 253, 0.7)',
            borderColor: 'rgba(13, 110, 253, 1)',
            borderWidth: 1,
            borderRadius: 4
          },
          {
            label: 'Active',
            data: funnelStarted,
            backgroundColor: 'rgba(255, 193, 7, 0.7)',
            borderColor: 'rgba(255, 193, 7, 1)',
            borderWidth: 1,
            borderRadius: 4
          },
          {
            label: 'Completed',
            data: funnelCompleted,
            backgroundColor: 'rgba(25, 135, 84, 0.7)',
            borderColor: 'rgba(25, 135, 84, 1)',
            borderWidth: 1,
            borderRadius: 4
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'top' }
        },
        scales: {
          y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
      }
    });
  }

  var pieCanvas = document.getElementById('examResultsPieChart');
  if (pieCanvas) {
    new Chart(pieCanvas, {
      type: 'doughnut',
      data: {
        labels: ['Passed', 'Failed'],
        datasets: [{
          data: [<?php echo $passedExams; ?>, <?php echo $failedExams; ?>],
          backgroundColor: ['rgba(25, 135, 84, 0.8)', 'rgba(220, 53, 69, 0.8)'],
          borderColor: ['rgba(25, 135, 84, 1)', 'rgba(220, 53, 69, 1)'],
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom' }
        },
        cutout: '60%'
      }
    });
  }
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/instructor.php';
