<?php
require_once __DIR__ . '/../../config.php';
$auth->requireAuth('student');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = $lang->get('nav.dashboard');

$enrollments = $db->where('enrollments', 'user_id', $userId);
$enrolledCount = count($enrollments);

$enrolledCourseIds = array_column($enrollments, 'course_id');

$allProgress = $db->where('student_progress', 'user_id', $userId);
$completedProgress = array_filter($allProgress, fn($p) => ($p['is_completed'] ?? '') === 'true');

$totalLessonsAll = 0;
$completedLessonsAll = 0;
$completedCourseIds = [];
$inProgressCount = 0;
foreach ($enrolledCourseIds as $cid) {
    $modules = $db->where('modules', 'course_id', $cid);
    $moduleIds = array_column($modules, 'id');
    $totalLessons = 0;
    $completedLessons = 0;
    foreach ($moduleIds as $mid) {
        $lessons = $db->where('lessons', 'module_id', $mid);
        $totalLessons += count($lessons);
        foreach ($lessons as $lesson) {
            foreach ($completedProgress as $cp) {
                if ($cp['lesson_id'] === $lesson['id']) {
                    $completedLessons++;
                    break;
                }
            }
        }
    }
    $totalLessonsAll += $totalLessons;
    $completedLessonsAll += $completedLessons;
    if ($totalLessons > 0 && $completedLessons >= $totalLessons) {
        $completedCourseIds[] = $cid;
    } elseif ($totalLessons > 0 && $completedLessons > 0) {
        $inProgressCount++;
    }
}
$completedCount = count($completedCourseIds);
$overallCompletionRate = $totalLessonsAll > 0 ? round(($completedLessonsAll / $totalLessonsAll) * 100) : 0;

$certificates = $db->where('certificates', 'user_id', $userId);
$certificateCount = count($certificates);

$now = date('Y-m-d H:i:s');
$allLiveClasses = [];
foreach ($enrolledCourseIds as $cid) {
    $classes = $db->where('live_classes', 'course_id', $cid);
    $allLiveClasses = array_merge($allLiveClasses, $classes);
}
$upcomingClasses = array_filter($allLiveClasses, fn($c) => ($c['scheduled_at'] ?? '') > $now);
$upcomingClasses = $db->orderBy(array_values($upcomingClasses), 'scheduled_at', 'asc');
$upcomingCount = count($upcomingClasses);

$hour = (int)date('H');
if ($hour < 12) {
    $greeting = $lang->get('dashboard.good_morning');
} elseif ($hour < 17) {
    $greeting = $lang->get('dashboard.good_afternoon');
} else {
    $greeting = $lang->get('dashboard.good_evening');
}

$lastAccessedLesson = null;
$lastAccessedCourse = null;
$lastAccessedProgress = 0;
if (!empty($allProgress)) {
    $sortedProgress = $db->orderBy(array_values($allProgress), 'created_at', 'desc');
    foreach ($sortedProgress as $prog) {
        $lesson = $db->getById('lessons', $prog['lesson_id'] ?? '');
        if ($lesson) {
            $courseId = $prog['course_id'] ?? '';
            $course = $db->getById('courses', $courseId);
            if ($course && !in_array($courseId, $completedCourseIds)) {
                $lastAccessedLesson = $lesson;
                $lastAccessedCourse = $course;
                $cModules = $db->where('modules', 'course_id', $courseId);
                $cModuleIds = array_column($cModules, 'id');
                $cTotal = 0;
                $cDone = 0;
                foreach ($cModuleIds as $mid) {
                    $cLessons = $db->where('lessons', 'module_id', $mid);
                    $cTotal += count($cLessons);
                    foreach ($cLessons as $l) {
                        foreach ($completedProgress as $cp) {
                            if ($cp['lesson_id'] === $l['id']) {
                                $cDone++;
                                break;
                            }
                        }
                    }
                }
                $lastAccessedProgress = $cTotal > 0 ? round(($cDone / $cTotal) * 100) : 0;
                break;
            }
        }
    }
}

$upcomingExams = [];
foreach ($enrolledCourseIds as $cid) {
    $modules = $db->where('modules', 'course_id', $cid);
    $course = $db->getById('courses', $cid);
    foreach ($modules as $module) {
        $exams = $db->where('exams', 'module_id', $module['id']);
        foreach ($exams as $exam) {
            if (($exam['is_active'] ?? '') !== 'true') continue;
            $results = $db->where('exam_results', 'user_id', $userId);
            $taken = false;
            $passed = false;
            foreach ($results as $r) {
                if ($r['exam_id'] === $exam['id']) {
                    $taken = true;
                    if ($r['status'] === 'passed') {
                        $passed = true;
                    }
                }
            }
            if (!$passed) {
                $exam['_course_title'] = $course['title'] ?? '';
                $exam['_taken'] = $taken;
                $upcomingExams[] = $exam;
            }
        }
    }
}
$upcomingExams = array_slice($upcomingExams, 0, 5);

$recentEnrollments = $db->orderBy($enrollments, 'enrolled_at', 'desc');
$recentEnrollments = array_slice($recentEnrollments, 0, 5);

$hasPaidEnrollment = false;
foreach ($enrollments as $enr) {
    if (($enr['payment_status'] ?? '') === 'paid') {
        $hasPaidEnrollment = true;
        break;
    }
}

$allExamResults = $db->where('exam_results', 'user_id', $userId);
$hasPassedExam = false;
$hasTakenExam = count($allExamResults) > 0;
foreach ($allExamResults as $er) {
    if (($er['status'] ?? '') === 'passed') {
        $hasPassedExam = true;
        break;
    }
}

$myMarksheets = $db->where('marksheets', 'student_id', $userId);
$hasMarksheets = !empty($myMarksheets);

$journeySteps = [
    [
        'icon' => 'fa-user-plus',
        'label' => 'Register',
        'done' => true,
    ],
    [
        'icon' => 'fa-credit-card',
        'label' => 'Payment',
        'done' => $hasPaidEnrollment,
    ],
    [
        'icon' => 'fa-key',
        'label' => 'Get Credentials',
        'done' => $enrolledCount > 0,
    ],
    [
        'icon' => 'fa-play-circle',
        'label' => 'Watch Videos',
        'done' => count($allProgress) > 0,
    ],
    [
        'icon' => 'fa-book-reader',
        'label' => 'Read Notes',
        'done' => $completedLessonsAll >= 3,
    ],
    [
        'icon' => 'fa-file-alt',
        'label' => 'Take Exam',
        'done' => $hasTakenExam,
    ],
    [
        'icon' => 'fa-certificate',
        'label' => 'Get Certificate',
        'done' => $certificateCount > 0,
    ],
];

$currentStepIndex = 0;
foreach ($journeySteps as $i => $step) {
    if ($step['done']) {
        $currentStepIndex = $i + 1;
    } else {
        break;
    }
}

$recentCourses = [];
foreach ($recentEnrollments as $enrollment) {
    $course = $db->getById('courses', $enrollment['course_id']);
    if ($course) {
        $modules = $db->where('modules', 'course_id', $course['id']);
        $moduleIds = array_column($modules, 'id');
        $totalLessons = 0;
        $completedLessons = 0;
        foreach ($moduleIds as $mid) {
            $lessons = $db->where('lessons', 'module_id', $mid);
            $totalLessons += count($lessons);
            foreach ($lessons as $lesson) {
                foreach ($completedProgress as $cp) {
                    if ($cp['lesson_id'] === $lesson['id']) {
                        $completedLessons++;
                        break;
                    }
                }
            }
        }
        $progress = $totalLessons > 0 ? round(($completedLessons / $totalLessons) * 100) : 0;
        $course['progress'] = $progress;
        $recentCourses[] = $course;
    }
}

ob_start();
?>

<style>
@media (max-width: 575.98px) {
  .w-100.w-sm-auto { width: 100% !important; }
}
@media (min-width: 576px) {
  .w-sm-auto { width: auto !important; }
}
.journey-stepper {
  overflow-x: auto;
  padding: 0 10px;
}
.journey-stepper .d-flex {
  min-width: 600px;
}
.journey-line {
  position: absolute;
  top: 20px;
  left: 7%;
  right: 7%;
  height: 3px;
  background: #e9ecef;
  z-index: 0;
}
.journey-step {
  position: relative;
  z-index: 1;
  flex: 1;
  max-width: 110px;
}
.journey-icon {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  transition: all 0.3s ease;
}
.journey-label {
  display: block;
  font-size: 11px;
  line-height: 1.3;
  white-space: nowrap;
}
.journey-pulse {
  animation: journeyPulse 2s infinite;
  box-shadow: 0 0 0 0 rgba(var(--bs-primary-rgb, 26, 35, 126), 0.4);
}
@keyframes journeyPulse {
  0% { box-shadow: 0 0 0 0 rgba(var(--bs-primary-rgb, 26, 35, 126), 0.4); }
  70% { box-shadow: 0 0 0 10px rgba(var(--bs-primary-rgb, 26, 35, 126), 0); }
  100% { box-shadow: 0 0 0 0 rgba(var(--bs-primary-rgb, 26, 35, 126), 0); }
}
@media (max-width: 767.98px) {
  .journey-label { font-size: 10px; }
  .journey-icon { width: 34px; height: 34px; font-size: 12px; }
  .journey-line { top: 17px; }
}
</style>
<div class="container-fluid">
  <div class="mb-4 p-4 rounded-3" style="background: var(--sc-gradient-primary); color: #fff;">
    <div class="row align-items-center">
      <div class="col-md-8">
        <h3 class="fw-bold mb-1"><?php echo sanitize($greeting); ?>, <?php echo sanitize($user['name'] ?? ''); ?>! 👋</h3>
        <p class="mb-0 opacity-75"><?php echo sanitize($lang->get('dashboard.greeting_subtitle')); ?></p>
      </div>
      <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <div class="d-inline-flex align-items-center gap-2 bg-white bg-opacity-10 rounded-pill px-3 py-2">
          <i class="fas fa-calendar-day"></i>
          <span class="small"><?php echo date('l, M j, Y'); ?></span>
        </div>
      </div>
    </div>
  </div>

  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-4">
      <div class="d-flex align-items-center gap-2 mb-3">
        <i class="fas fa-route text-primary"></i>
        <h5 class="mb-0 fw-semibold">Your Learning Journey</h5>
      </div>
      <div class="journey-stepper">
        <div class="d-flex align-items-start justify-content-between position-relative">
          <div class="journey-line"></div>
          <?php foreach ($journeySteps as $i => $step):
            if ($i < $currentStepIndex) {
              $state = 'completed';
            } elseif ($i === $currentStepIndex) {
              $state = 'current';
            } else {
              $state = 'pending';
            }
          ?>
          <div class="journey-step text-center <?php echo $state; ?>">
            <div class="journey-icon-wrap mx-auto mb-2">
              <?php if ($state === 'completed'): ?>
                <div class="journey-icon bg-success text-white">
                  <i class="fas fa-check"></i>
                </div>
              <?php elseif ($state === 'current'): ?>
                <div class="journey-icon bg-primary text-white journey-pulse">
                  <i class="fas <?php echo $step['icon']; ?>"></i>
                </div>
              <?php else: ?>
                <div class="journey-icon bg-light text-muted border">
                  <i class="fas <?php echo $step['icon']; ?>"></i>
                </div>
              <?php endif; ?>
            </div>
            <span class="journey-label small <?php echo $state === 'pending' ? 'text-muted' : ($state === 'current' ? 'text-primary fw-semibold' : 'text-success fw-semibold'); ?>"><?php echo $step['label']; ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="rounded-circle bg-primary bg-opacity-10 p-3">
            <i class="fas fa-book-open fa-lg text-primary"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?php echo $enrolledCount; ?></div>
            <div class="text-muted small"><?php echo sanitize($lang->get('dashboard.enrolled_courses')); ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="rounded-circle bg-warning bg-opacity-10 p-3">
            <i class="fas fa-spinner fa-lg text-warning"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?php echo $inProgressCount; ?></div>
            <div class="text-muted small"><?php echo sanitize($lang->get('dashboard.in_progress')); ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="rounded-circle bg-success bg-opacity-10 p-3">
            <i class="fas fa-check-circle fa-lg text-success"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?php echo $completedCount; ?></div>
            <div class="text-muted small"><?php echo sanitize($lang->get('dashboard.completed_courses')); ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="rounded-circle bg-info bg-opacity-10 p-3">
            <i class="fas fa-certificate fa-lg text-info"></i>
          </div>
          <div>
            <div class="fs-4 fw-bold"><?php echo $certificateCount; ?></div>
            <div class="text-muted small"><?php echo sanitize($lang->get('dashboard.certificates')); ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php if ($lastAccessedCourse): ?>
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <div class="d-flex align-items-center gap-2 mb-3">
        <i class="fas fa-play-circle text-primary"></i>
        <h5 class="mb-0 fw-semibold"><?php echo sanitize($lang->get('dashboard.continue_learning')); ?></h5>
      </div>
      <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-3 p-3 rounded border bg-light">
        <div class="flex-shrink-0">
          <?php if (!empty($lastAccessedCourse['thumbnail_url'])): ?>
            <img src="<?php echo sanitize($lastAccessedCourse['thumbnail_url']); ?>" alt="" class="rounded" style="width:70px;height:70px;object-fit:cover;">
          <?php else: ?>
            <div class="rounded bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width:70px;height:70px;">
              <i class="fas fa-book text-primary fa-lg"></i>
            </div>
          <?php endif; ?>
        </div>
        <div class="flex-grow-1 w-100">
          <h6 class="mb-1 fw-semibold"><?php echo sanitize($lastAccessedCourse['title']); ?></h6>
          <p class="mb-2 text-muted small"><i class="fas fa-bookmark me-1"></i><?php echo sanitize($lastAccessedLesson['title']); ?></p>
          <div class="progress" style="height:8px;">
            <div class="progress-bar bg-primary" style="width:<?php echo $lastAccessedProgress; ?>%"></div>
          </div>
          <small class="text-muted"><?php echo $lastAccessedProgress; ?>% <?php echo sanitize($lang->get('courses.completed')); ?></small>
        </div>
        <a href="/student/courses/<?php echo sanitize($lastAccessedCourse['id']); ?>" class="btn btn-primary btn-sm w-100 w-sm-auto">
          <i class="fas fa-play me-1"></i><?php echo sanitize($lang->get('courses.continue_learning')); ?>
        </a>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body text-center py-4">
          <div class="position-relative d-inline-block mb-3">
            <svg width="100" height="100" viewBox="0 0 100 100">
              <circle cx="50" cy="50" r="42" fill="none" stroke="#e9ecef" stroke-width="8"/>
              <circle cx="50" cy="50" r="42" fill="none" stroke="var(--sc-primary, #1a237e)" stroke-width="8"
                      stroke-dasharray="<?php echo round(2 * 3.14159 * 42 * $overallCompletionRate / 100); ?> <?php echo round(2 * 3.14159 * 42); ?>"
                      stroke-linecap="round" transform="rotate(-90 50 50)"/>
              <text x="50" y="50" text-anchor="middle" dominant-baseline="central" class="fw-bold" font-size="20" fill="var(--sc-text, #212529)"><?php echo $overallCompletionRate; ?>%</text>
            </svg>
          </div>
          <h6 class="fw-semibold"><?php echo sanitize($lang->get('dashboard.completion_rate')); ?></h6>
          <p class="text-muted small mb-0"><?php echo $completedLessonsAll; ?>/<?php echo $totalLessonsAll; ?> <?php echo sanitize($lang->get('dashboard.lessons_completed')); ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-8">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center">
          <h5 class="mb-0 fw-semibold"><i class="fas fa-file-alt me-2 text-danger"></i><?php echo sanitize($lang->get('dashboard.upcoming_exams')); ?></h5>
          <a href="/student/exams" class="btn btn-sm btn-outline-primary"><?php echo sanitize($lang->get('common.view')); ?> <?php echo sanitize($lang->get('common.all')); ?></a>
        </div>
        <div class="card-body">
          <?php if (empty($upcomingExams)): ?>
            <div class="text-center py-4">
              <i class="fas fa-clipboard-check fa-3x text-muted mb-3"></i>
              <p class="text-muted"><?php echo sanitize($lang->get('dashboard.no_upcoming_exams')); ?></p>
            </div>
          <?php else: ?>
            <?php foreach ($upcomingExams as $exam): ?>
              <div class="d-flex flex-wrap align-items-center gap-2 gap-sm-3 mb-2 p-2 rounded border">
                <div class="rounded-circle bg-danger bg-opacity-10 p-2 flex-shrink-0">
                  <i class="fas fa-file-alt text-danger"></i>
                </div>
                <div class="flex-grow-1" style="min-width:0;">
                  <h6 class="mb-0 small fw-semibold text-truncate"><?php echo sanitize($exam['title']); ?></h6>
                  <small class="text-muted text-truncate d-block"><?php echo sanitize($lang->get('dashboard.exam_for_course')); ?> <?php echo sanitize($exam['_course_title']); ?></small>
                </div>
                <div class="text-end flex-shrink-0">
                  <span class="badge bg-<?php echo $exam['_taken'] ? 'warning' : 'primary'; ?> small">
                    <?php echo $exam['_taken'] ? 'Retry' : 'Take'; ?>
                  </span>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center">
          <h5 class="mb-0 fw-semibold"><?php echo sanitize($lang->get('courses.my_courses')); ?></h5>
          <a href="/student/courses" class="btn btn-sm btn-outline-primary"><?php echo sanitize($lang->get('common.view')); ?> <?php echo sanitize($lang->get('common.all')); ?></a>
        </div>
        <div class="card-body">
          <?php if (empty($recentCourses)): ?>
            <div class="text-center py-4">
              <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
              <p class="text-muted"><?php echo sanitize($lang->get('courses.no_courses')); ?></p>
              <a href="/courses" class="btn btn-primary"><?php echo sanitize($lang->get('courses.all_courses')); ?></a>
            </div>
          <?php else: ?>
            <?php foreach ($recentCourses as $course): ?>
              <?php
                $title = $course['title'];
              ?>
              <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-3 mb-3 p-3 rounded border">
                <div class="flex-shrink-0">
                  <?php if (!empty($course['thumbnail_url'])): ?>
                    <img src="<?php echo sanitize($course['thumbnail_url']); ?>" alt="" class="rounded" style="width:60px;height:60px;object-fit:cover;">
                  <?php else: ?>
                    <div class="rounded bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width:60px;height:60px;">
                      <i class="fas fa-book text-primary"></i>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="flex-grow-1 w-100" style="min-width:0;">
                  <h6 class="mb-1"><?php echo sanitize($title); ?></h6>
                  <div class="progress" style="height:6px;">
                    <div class="progress-bar bg-success" style="width:<?php echo $course['progress']; ?>%"></div>
                  </div>
                  <small class="text-muted"><?php echo $course['progress']; ?>% <?php echo sanitize($lang->get('courses.completed')); ?></small>
                </div>
                <a href="/student/courses/<?php echo sanitize($course['id']); ?>" class="btn btn-sm btn-outline-primary w-100 w-sm-auto">
                  <?php echo $course['progress'] > 0 ? sanitize($lang->get('courses.continue_learning')) : sanitize($lang->get('courses.start_learning')); ?>
                </a>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-0">
          <h5 class="mb-0 fw-semibold"><?php echo sanitize($lang->get('dashboard.quick_actions')); ?></h5>
        </div>
        <div class="card-body">
          <div class="d-grid gap-2">
            <a href="/student/courses" class="btn btn-outline-primary text-start">
              <i class="fas fa-book-open me-2"></i><?php echo sanitize($lang->get('courses.my_courses')); ?>
            </a>
            <a href="/student/exams" class="btn btn-outline-success text-start">
              <i class="fas fa-file-alt me-2"></i><?php echo sanitize($lang->get('exams.available_exams')); ?>
            </a>
            <a href="/student/live-classes" class="btn btn-outline-info text-start">
              <i class="fas fa-video me-2"></i><?php echo sanitize($lang->get('live_classes.upcoming')); ?>
            </a>
            <a href="/student/certificates" class="btn btn-outline-warning text-start">
              <i class="fas fa-certificate me-2"></i><?php echo sanitize($lang->get('certificates.my_certificates')); ?>
            </a>
            <?php
            $nowDay = date('Y-m-d');
            $validCerts = array_filter($certificates, function($c) use ($nowDay) {
                if (($c['is_valid'] ?? 'true') !== 'true') return false;
                $vu = $c['valid_until'] ?? '';
                return empty($vu) || $vu >= $nowDay;
            });
            $validCerts = $db->orderBy(array_values($validCerts), 'issued_at', 'desc');
            $latestValidCert = $validCerts[0] ?? null;
            if ($latestValidCert): ?>
            <a href="/id-card?cert_id=<?php echo sanitize($latestValidCert['id']); ?>" target="_blank" class="btn btn-outline-info text-start">
              <i class="fas fa-id-card me-2"></i>Print ID Card
            </a>
            <?php endif; ?>
            <?php if ($hasMarksheets): ?>
            <a href="/student/marksheets" class="btn btn-outline-dark text-start position-relative">
              <i class="fas fa-scroll me-2"></i>My Marksheets
              <span class="badge bg-primary rounded-pill ms-1" style="font-size:0.65rem;"><?php echo count($myMarksheets); ?></span>
            </a>
            <?php endif; ?>
            <a href="/student/profile" class="btn btn-outline-secondary text-start">
              <i class="fas fa-user me-2"></i><?php echo sanitize($lang->get('profile.edit_profile')); ?>
            </a>
          </div>
        </div>
      </div>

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
              ?>
              <div class="mb-3 p-3 rounded border">
                <h6 class="mb-1"><?php echo sanitize($classTitle); ?></h6>
                <div class="text-muted small mb-2">
                  <i class="fas fa-calendar me-1"></i><?php echo formatDate($class['scheduled_at']); ?>
                  <span class="ms-2"><i class="fas fa-clock me-1"></i><?php echo sanitize($class['duration_minutes']); ?> <?php echo sanitize($lang->get('exams.duration')); ?></span>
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

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
