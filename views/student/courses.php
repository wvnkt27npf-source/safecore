<?php
require_once __DIR__ . '/../../config.php';
$auth->requireAuth('student');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = $lang->get('courses.my_courses');

$enrollments = $db->where('enrollments', 'user_id', $userId);
$allProgress = $db->where('student_progress', 'user_id', $userId);
$completedProgress = array_filter($allProgress, fn($p) => ($p['is_completed'] ?? '') === 'true');

$enrolledCourseIds = array_column($enrollments, 'course_id');

$courses = [];
$tradeEnrollments = [];
$completedCount = 0;
$inProgressCount = 0;
foreach ($enrollments as $enrollment) {
    if (!empty($enrollment['trade_id'])) {
        $trade = $db->getById('trades', $enrollment['trade_id']);
        $tradeEnrollments[] = [
            'enrollment' => $enrollment,
            'trade' => $trade,
        ];
        continue;
    }
    $course = $db->getById('courses', $enrollment['course_id']);
    if (!$course) continue;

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
    $course['progress'] = $totalLessons > 0 ? round(($completedLessons / $totalLessons) * 100) : 0;
    $course['total_lessons'] = $totalLessons;
    $course['completed_lessons'] = $completedLessons;
    $course['module_count'] = count($modules);
    $course['enrolled_at'] = $enrollment['enrolled_at'] ?? '';
    $course['payment_status'] = $enrollment['payment_status'] ?? 'paid';
    $instructorName = '';
    if (!empty($course['instructor_id'])) {
        $instrProfiles = $db->where('profiles', 'user_id', $course['instructor_id']);
        $instructorName = !empty($instrProfiles) ? $instrProfiles[0]['name'] : '';
    }
    $course['instructor_name'] = $instructorName;
    if ($course['progress'] >= 100) $completedCount++;
    elseif ($course['progress'] > 0) $inProgressCount++;
    $courses[] = $course;
}

ob_start();
?>

<style>
.sc-course-card {
  border: none;
  border-radius: 16px;
  overflow: hidden;
  transition: all 0.3s ease;
  height: 100%;
}
.sc-course-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 32px rgba(0,0,0,0.12) !important;
}
.sc-course-thumb {
  height: 160px;
  object-fit: cover;
  width: 100%;
}
.sc-course-thumb-placeholder {
  height: 160px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--sc-gradient-primary);
}
.sc-progress-ring {
  width: 52px;
  height: 52px;
  position: relative;
  flex-shrink: 0;
}
.sc-progress-ring svg {
  transform: rotate(-90deg);
}
.sc-progress-ring .ring-bg {
  stroke: rgba(0,0,0,0.08);
}
.sc-progress-ring .ring-fill {
  transition: stroke-dashoffset 0.6s ease;
}
.sc-progress-ring .ring-text {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%,-50%);
  font-size: 0.7rem;
  font-weight: 700;
}
.sc-course-meta {
  display: flex;
  gap: 1rem;
  font-size: 0.78rem;
  color: var(--sc-text-muted, #6c757d);
}
.sc-course-meta i {
  margin-right: 0.25rem;
}
.sc-stat-mini {
  background: var(--sc-card-bg, #fff);
  border-radius: 14px;
  padding: 1.25rem;
  text-align: center;
  border: 1px solid rgba(0,0,0,0.05);
}
.sc-stat-mini .stat-num {
  font-size: 1.75rem;
  font-weight: 700;
  line-height: 1.1;
}
.sc-stat-mini .stat-label {
  font-size: 0.78rem;
  color: var(--sc-text-muted, #6c757d);
  margin-top: 0.25rem;
}
.sc-explore-banner {
  background: var(--sc-gradient-primary);
  border-radius: 16px;
  padding: 2rem 2.5rem;
  color: #fff;
  position: relative;
  overflow: hidden;
}
.sc-explore-banner::after {
  content: '';
  position: absolute;
  right: -30px;
  top: -30px;
  width: 140px;
  height: 140px;
  border-radius: 50%;
  background: rgba(255,255,255,0.08);
}
@media (max-width: 767.98px) {
  .sc-course-thumb, .sc-course-thumb-placeholder {
    height: 130px;
  }
  .sc-explore-banner {
    padding: 1.25rem 1.5rem;
  }
}
</style>

<div class="container-fluid">

  <div class="row g-3 mb-4">
    <div class="col-4">
      <div class="sc-stat-mini shadow-sm">
        <div class="stat-num" style="color:var(--sc-primary);"><?php echo count($courses) + count($tradeEnrollments); ?></div>
        <div class="stat-label">Enrolled</div>
      </div>
    </div>
    <div class="col-4">
      <div class="sc-stat-mini shadow-sm">
        <div class="stat-num text-warning"><?php echo $inProgressCount; ?></div>
        <div class="stat-label">In Progress</div>
      </div>
    </div>
    <div class="col-4">
      <div class="sc-stat-mini shadow-sm">
        <div class="stat-num text-success"><?php echo $completedCount; ?></div>
        <div class="stat-label">Completed</div>
      </div>
    </div>
  </div>
  <style>
    @media (max-width: 575.98px) {
      .sc-stat-mini { padding: 0.75rem 0.5rem; }
      .sc-stat-mini .stat-num { font-size: 1.25rem; }
      .sc-stat-mini .stat-label { font-size: 0.68rem; }
    }
  </style>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0"><i class="fas fa-book-open me-2"></i>My Courses</h5>
  </div>

  <?php if (empty($courses) && empty($tradeEnrollments)): ?>
    <div class="card border-0 shadow-sm" style="border-radius:16px;">
      <div class="card-body text-center py-5">
        <div class="mb-3" style="font-size:4rem;opacity:0.3;"><i class="fas fa-graduation-cap"></i></div>
        <h5 class="text-muted mb-2">No courses yet</h5>
        <p class="text-muted small mb-3">Start your learning journey by exploring our courses</p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
          <a href="/courses" class="btn btn-sc-primary px-4">
            <i class="fas fa-compass me-2"></i>Explore Courses
          </a>
          <a href="/trade-validation" class="btn btn-outline-primary px-4">
            <i class="fas fa-hard-hat me-2"></i>Trade Validation
          </a>
        </div>
      </div>
    </div>
  <?php endif; ?>
  <?php if (!empty($courses)): ?>
    <div class="row g-3">
      <?php foreach ($courses as $course): ?>
        <?php
          $pct = $course['progress'];
          $circumference = 2 * 3.14159 * 20;
          $offset = $circumference - ($pct / 100) * $circumference;
          $ringColor = $pct >= 100 ? '#28a745' : ($pct > 0 ? 'var(--sc-primary)' : '#adb5bd');
          $statusText = $pct >= 100 ? 'Completed' : ($pct > 0 ? 'In Progress' : 'Not Started');
          $statusClass = $pct >= 100 ? 'bg-success' : ($pct > 0 ? 'bg-primary' : 'bg-secondary');
        ?>
        <div class="col-sm-6 col-xl-4">
          <div class="card sc-course-card shadow-sm">
            <div class="position-relative">
              <?php if (!empty($course['thumbnail_url'])): ?>
                <img src="<?php echo sanitize($course['thumbnail_url']); ?>" class="sc-course-thumb" alt="<?php echo sanitize($course['title']); ?>">
              <?php else: ?>
                <div class="sc-course-thumb-placeholder">
                  <i class="fas fa-book fa-3x text-white opacity-50"></i>
                </div>
              <?php endif; ?>
              <span class="badge <?php echo $statusClass; ?> position-absolute top-0 end-0 m-2" style="font-size:0.7rem;"><?php echo $statusText; ?></span>
            </div>
            <div class="card-body d-flex flex-column p-3">
              <h6 class="card-title fw-bold mb-1" style="font-size:0.95rem;"><?php echo sanitize($course['title']); ?></h6>
              <?php if (!empty($course['instructor_name'])): ?>
                <p class="text-muted small mb-2"><i class="fas fa-user-tie me-1"></i><?php echo sanitize($course['instructor_name']); ?></p>
              <?php endif; ?>

              <div class="sc-course-meta mb-2">
                <span><i class="fas fa-layer-group"></i><?php echo $course['module_count']; ?> Modules</span>
                <span><i class="fas fa-file-alt"></i><?php echo $course['total_lessons']; ?> Lessons</span>
              </div>

              <div class="mt-auto">
                <div class="d-flex align-items-center gap-3 mb-3">
                  <div class="sc-progress-ring">
                    <svg width="52" height="52" viewBox="0 0 52 52">
                      <circle class="ring-bg" cx="26" cy="26" r="20" fill="none" stroke-width="4.5"/>
                      <circle class="ring-fill" cx="26" cy="26" r="20" fill="none" stroke="<?php echo $ringColor; ?>" stroke-width="4.5" stroke-linecap="round" stroke-dasharray="<?php echo $circumference; ?>" stroke-dashoffset="<?php echo $offset; ?>"/>
                    </svg>
                    <span class="ring-text"><?php echo $pct; ?>%</span>
                  </div>
                  <div class="flex-grow-1">
                    <div class="d-flex justify-content-between small text-muted mb-1">
                      <span>Progress</span>
                      <span><?php echo $course['completed_lessons']; ?>/<?php echo $course['total_lessons']; ?></span>
                    </div>
                    <div class="progress" style="height:6px;border-radius:6px;">
                      <div class="progress-bar" style="width:<?php echo $pct; ?>%;background:<?php echo $ringColor; ?>;border-radius:6px;"></div>
                    </div>
                  </div>
                </div>

                <?php if (($course['payment_status'] ?? 'paid') === 'pending'): ?>
                  <div class="alert alert-warning py-1 px-2 mb-2 small text-center">
                    <i class="fas fa-clock me-1"></i>Payment Pending Approval
                  </div>
                  <a href="/student/payments" class="btn btn-warning w-100 btn-sm" style="border-radius:10px;">
                    <i class="fas fa-credit-card me-1"></i>View Payment Status
                  </a>
                <?php else: ?>
                  <a href="/student/courses/<?php echo sanitize($course['id']); ?>" class="btn btn-sc-primary w-100 btn-sm" style="border-radius:10px;">
                    <i class="fas <?php echo $pct > 0 ? 'fa-play' : 'fa-rocket'; ?> me-1"></i>
                    <?php echo $pct >= 100 ? 'Review Course' : ($pct > 0 ? 'Continue Learning' : 'Start Learning'); ?>
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($tradeEnrollments)): ?>
  <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
    <h5 class="fw-bold mb-0"><i class="fas fa-hard-hat me-2"></i>Trade Validations</h5>
  </div>
  <div class="row g-3">
    <?php
    $tradeCategoryColors = [
        'Rigging' => '#1565c0',
        'Scaffolding' => '#2e7d32',
        'Crane Operations' => '#e65100',
        'Other Trades' => '#6a1b9a',
    ];
    foreach ($tradeEnrollments as $te):
      $tradeData = $te['trade'];
      $tradeEnroll = $te['enrollment'];
      $tradeName = $tradeData ? ($tradeData['title'] ?? ($tradeEnroll['trade_name'] ?? 'Trade')) : ($tradeEnroll['trade_name'] ?? 'Trade');
      $tradeIcon = $tradeData ? ($tradeData['icon'] ?? 'tools') : 'tools';
      $tradeCat = $tradeData ? ($tradeData['category'] ?? 'Other Trades') : 'Other Trades';
      $tradeColor = $tradeCategoryColors[$tradeCat] ?? '#1a237e';
      $tradePayStatus = $tradeEnroll['payment_status'] ?? 'pending';
      $tradeThumbnail = $tradeData ? ($tradeData['thumbnail_url'] ?? '') : '';
      $tradeIdVal = $tradeEnroll['trade_id'] ?? '';
    ?>
    <div class="col-sm-6 col-xl-4">
      <div class="card sc-course-card shadow-sm">
        <div class="position-relative">
          <?php if (!empty($tradeThumbnail)): ?>
            <img src="<?php echo sanitize($tradeThumbnail); ?>" class="sc-course-thumb" alt="<?php echo sanitize($tradeName); ?>">
          <?php else: ?>
            <div class="sc-course-thumb-placeholder" style="background: linear-gradient(135deg, <?php echo $tradeColor; ?>, <?php echo $tradeColor; ?>cc);">
              <i class="fas fa-<?php echo sanitize($tradeIcon); ?> fa-3x text-white opacity-50"></i>
            </div>
          <?php endif; ?>
          <span class="badge bg-info position-absolute top-0 end-0 m-2" style="font-size:0.7rem;">Trade Validation</span>
        </div>
        <div class="card-body d-flex flex-column p-3">
          <h6 class="card-title fw-bold mb-1" style="font-size:0.95rem;"><?php echo sanitize($tradeName); ?></h6>
          <p class="text-muted small mb-2"><i class="fas fa-tag me-1"></i><?php echo sanitize($tradeCat); ?></p>

          <div class="sc-course-meta mb-2">
            <?php if ($tradeData && !empty($tradeData['duration'])): ?>
            <span><i class="fas fa-clock"></i><?php echo sanitize($tradeData['duration']); ?></span>
            <?php endif; ?>
            <?php if ($tradeData && !empty($tradeData['fees'])): ?>
            <span><i class="fas fa-rupee-sign"></i><?php echo formatCurrency((float)$tradeData['fees']); ?></span>
            <?php endif; ?>
          </div>

          <div class="mt-auto">
            <?php if ($tradePayStatus === 'pending'): ?>
              <div class="alert alert-warning py-1 px-2 mb-2 small text-center">
                <i class="fas fa-clock me-1"></i>Payment Pending Approval
              </div>
              <a href="/student/payments" class="btn btn-warning w-100 btn-sm" style="border-radius:10px;">
                <i class="fas fa-credit-card me-1"></i>View Payment Status
              </a>
            <?php else: ?>
              <div class="alert alert-success py-1 px-2 mb-2 small text-center">
                <i class="fas fa-check-circle me-1"></i>Enrolled & Paid
              </div>
              <a href="/trade-validation/<?php echo sanitize($tradeIdVal); ?>" class="btn w-100 btn-sm text-white" style="border-radius:10px;background:<?php echo $tradeColor; ?>;">
                <i class="fas fa-eye me-1"></i>View Details
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="sc-explore-banner shadow mt-5">
    <div class="row align-items-center">
      <div class="col-md-8">
        <h5 class="fw-bold mb-1"><i class="fas fa-compass me-2"></i>Explore More Courses</h5>
        <p class="mb-0 opacity-75 small">Discover new courses in Industrial Safety, Fire Safety, and more to advance your career.</p>
      </div>
      <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="/courses" class="btn btn-light fw-semibold px-4" style="border-radius:10px;">
          <i class="fas fa-arrow-right me-1"></i>Browse All Courses
        </a>
      </div>
    </div>
  </div>

</div>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
