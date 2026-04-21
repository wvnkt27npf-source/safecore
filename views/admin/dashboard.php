<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('nav.dashboard');

$students = $db->where('user_roles', 'role', 'student');
$totalStudents = count($students);
$courses = $db->getAll('courses');
$totalCourses = count($courses);
$payments = $db->getAll('payments');
$totalRevenue = 0;
foreach ($payments as $p) {
    if (($p['status'] ?? '') === 'completed') {
        $totalRevenue += (float)($p['amount'] ?? 0);
    }
}
$enrollments = $db->getAll('enrollments');
$totalEnrollments = count($enrollments);

$monthlyEnrollments = [];
$monthlyRevenue = [];
for ($i = 5; $i >= 0; $i--) {
    $monthKey = date('Y-m', strtotime("-$i months"));
    $monthLabel = date('M Y', strtotime("-$i months"));
    $monthlyEnrollments[$monthLabel] = 0;
    $monthlyRevenue[$monthLabel] = 0;
}
foreach ($enrollments as $e) {
    $mLabel = date('M Y', strtotime($e['enrolled_at'] ?? $e['created_at'] ?? 'now'));
    if (isset($monthlyEnrollments[$mLabel])) {
        $monthlyEnrollments[$mLabel]++;
    }
}
foreach ($payments as $p) {
    if (($p['status'] ?? '') === 'completed') {
        $mLabel = date('M Y', strtotime($p['created_at'] ?? 'now'));
        if (isset($monthlyRevenue[$mLabel])) {
            $monthlyRevenue[$mLabel] += (float)($p['amount'] ?? 0);
        }
    }
}

$coursePopularity = [];
foreach ($enrollments as $e) {
    $cid = $e['course_id'] ?? '';
    if (!isset($coursePopularity[$cid])) $coursePopularity[$cid] = 0;
    $coursePopularity[$cid]++;
}
$courseLabels = [];
$courseCounts = [];
foreach ($coursePopularity as $cid => $cnt) {
    $c = $db->getById('courses', $cid);
    $courseLabels[] = $c['title'] ?? 'Unknown';
    $courseCounts[] = $cnt;
}

$recentEnrollments = $db->orderBy($enrollments, 'enrolled_at', 'desc');
$recentEnrollments = array_slice($recentEnrollments, 0, 10);

$profiles = $db->getAll('profiles');
$recentRegistrations = $db->orderBy($profiles, 'created_at', 'desc');
$recentRegistrations = array_slice($recentRegistrations, 0, 5);

$dailyRegistrations = [];
for ($i = 29; $i >= 0; $i--) {
    $dayKey = date('Y-m-d', strtotime("-$i days"));
    $dailyRegistrations[$dayKey] = 0;
}
foreach ($profiles as $p) {
    $dayKey = date('Y-m-d', strtotime($p['created_at'] ?? 'now'));
    if (isset($dailyRegistrations[$dayKey])) {
        $dailyRegistrations[$dayKey]++;
    }
}
$regTrendLabels = [];
$regTrendData = [];
foreach ($dailyRegistrations as $day => $cnt) {
    $regTrendLabels[] = date('M d', strtotime($day));
    $regTrendData[] = $cnt;
}

$lessons = $db->getAll('lessons');
$progress = $db->getAll('student_progress');
$courseLessonCounts = [];
foreach ($lessons as $l) {
    $mid = $l['module_id'] ?? '';
    if (!isset($courseLessonCounts[$mid])) $courseLessonCounts[$mid] = 0;
    $courseLessonCounts[$mid]++;
}
$modules = $db->getAll('modules');
$courseTotalLessons = [];
foreach ($modules as $m) {
    $cid = $m['course_id'] ?? '';
    $mid = $m['id'] ?? '';
    if (!isset($courseTotalLessons[$cid])) $courseTotalLessons[$cid] = 0;
    $courseTotalLessons[$cid] += ($courseLessonCounts[$mid] ?? 0);
}

$userCourseCompleted = [];
foreach ($progress as $sp) {
    if (($sp['is_completed'] ?? '') === 'true') {
        $uid = $sp['user_id'] ?? '';
        $cid = $sp['course_id'] ?? '';
        $key = $uid . '|' . $cid;
        if (!isset($userCourseCompleted[$key])) $userCourseCompleted[$key] = 0;
        $userCourseCompleted[$key]++;
    }
}

$courseCompletionLabels = [];
$courseCompletionRates = [];
foreach ($courses as $c) {
    $cid = $c['id'] ?? '';
    $totalLessons = $courseTotalLessons[$cid] ?? 0;
    if ($totalLessons === 0) continue;
    $enrolledInCourse = array_filter($enrollments, function($e) use ($cid) {
        return ($e['course_id'] ?? '') === $cid;
    });
    $completedCount = 0;
    foreach ($enrolledInCourse as $e) {
        $uid = $e['user_id'] ?? '';
        $key = $uid . '|' . $cid;
        $doneLessons = $userCourseCompleted[$key] ?? 0;
        if ($doneLessons >= $totalLessons) {
            $completedCount++;
        }
    }
    $rate = count($enrolledInCourse) > 0 ? round(($completedCount / count($enrolledInCourse)) * 100) : 0;
    $courseCompletionLabels[] = $c['title'] ?? 'Unknown';
    $courseCompletionRates[] = $rate;
}

$revenueByCourse = [];
foreach ($payments as $p) {
    if (($p['status'] ?? '') !== 'completed') continue;
    $eid = $p['enrollment_id'] ?? '';
    $enrollment = null;
    foreach ($enrollments as $e) {
        if (($e['id'] ?? '') === $eid) { $enrollment = $e; break; }
    }
    if (!$enrollment) continue;
    $cid = $enrollment['course_id'] ?? '';
    if (!isset($revenueByCourse[$cid])) $revenueByCourse[$cid] = 0;
    $revenueByCourse[$cid] += (float)($p['amount'] ?? 0);
}
$revCourseLabels = [];
$revCourseData = [];
arsort($revenueByCourse);
foreach ($revenueByCourse as $cid => $amt) {
    $c = $db->getById('courses', $cid);
    $revCourseLabels[] = $c['title'] ?? 'Unknown';
    $revCourseData[] = $amt;
}

$studentProgressMap = [];
foreach ($progress as $sp) {
    if (($sp['is_completed'] ?? '') === 'true') {
        $uid = $sp['user_id'] ?? '';
        if (!isset($studentProgressMap[$uid])) $studentProgressMap[$uid] = 0;
        $studentProgressMap[$uid]++;
    }
}
arsort($studentProgressMap);
$topStudents = [];
$rank = 0;
foreach ($studentProgressMap as $uid => $lessonsDone) {
    if ($rank >= 5) break;
    $rank++;
    $prof = $db->where('profiles', 'user_id', $uid);
    $name = !empty($prof) ? ($prof[0]['name'] ?? 'Unknown') : 'Unknown';
    $avatar = !empty($prof) ? ($prof[0]['avatar_url'] ?? '') : '';
    $enrolledCourses = count(array_filter($enrollments, function($e) use ($uid) {
        return ($e['user_id'] ?? '') === $uid;
    }));
    $topStudents[] = [
        'rank' => $rank,
        'name' => $name,
        'avatar' => $avatar,
        'lessons_completed' => $lessonsDone,
        'courses_enrolled' => $enrolledCourses,
    ];
}

$activeStudents = count(array_filter($students, function($s) use ($db) {
    $prof = $db->where('profiles', 'user_id', $s['user_id'] ?? '');
    return !empty($prof) && ($prof[0]['is_approved'] ?? '') === 'true';
}));

$examResults = $db->getAll('exam_results');
$passCount = count(array_filter($examResults, function($r) { return ($r['status'] ?? '') === 'passed'; }));
$examPassRate = count($examResults) > 0 ? round(($passCount / count($examResults)) * 100) : 0;

$certificates = $db->getAll('certificates');
$totalCertificates = count($certificates);

ob_start();
?>

<div class="row g-4 mb-4">
  <div class="col-xl-3 col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex align-items-center">
          <div class="flex-shrink-0">
            <div class="rounded-circle bg-primary bg-opacity-10 p-3">
              <i class="fas fa-users fa-2x text-primary"></i>
            </div>
          </div>
          <div class="flex-grow-1 ms-3">
            <h6 class="text-muted mb-1"><?php echo sanitize($lang->get('dashboard.total_students')); ?></h6>
            <h3 class="mb-0"><?php echo $totalStudents; ?></h3>
            <small class="text-success"><i class="fas fa-check-circle me-1"></i><?php echo $activeStudents; ?> active</small>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex align-items-center">
          <div class="flex-shrink-0">
            <div class="rounded-circle bg-success bg-opacity-10 p-3">
              <i class="fas fa-book fa-2x text-success"></i>
            </div>
          </div>
          <div class="flex-grow-1 ms-3">
            <h6 class="text-muted mb-1"><?php echo sanitize($lang->get('dashboard.total_courses')); ?></h6>
            <h3 class="mb-0"><?php echo $totalCourses; ?></h3>
            <small class="text-muted"><i class="fas fa-graduation-cap me-1"></i><?php echo $totalEnrollments; ?> enrollments</small>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex align-items-center">
          <div class="flex-shrink-0">
            <div class="rounded-circle bg-warning bg-opacity-10 p-3">
              <i class="fas fa-rupee-sign fa-2x text-warning"></i>
            </div>
          </div>
          <div class="flex-grow-1 ms-3">
            <h6 class="text-muted mb-1"><?php echo sanitize($lang->get('dashboard.revenue')); ?></h6>
            <h3 class="mb-0"><?php echo formatCurrency($totalRevenue); ?></h3>
            <small class="text-muted"><i class="fas fa-receipt me-1"></i><?php echo count(array_filter($payments, function($p) { return ($p['status'] ?? '') === 'completed'; })); ?> payments</small>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex align-items-center">
          <div class="flex-shrink-0">
            <div class="rounded-circle bg-info bg-opacity-10 p-3">
              <i class="fas fa-certificate fa-2x text-info"></i>
            </div>
          </div>
          <div class="flex-grow-1 ms-3">
            <h6 class="text-muted mb-1"><?php echo sanitize($lang->get('dashboard.certificates')); ?></h6>
            <h3 class="mb-0"><?php echo $totalCertificates; ?></h3>
            <small class="text-muted"><i class="fas fa-chart-line me-1"></i><?php echo $examPassRate; ?>% exam pass rate</small>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-12">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent d-flex align-items-center justify-content-between">
        <h5 class="mb-0"><i class="fas fa-bolt me-2 text-warning"></i><?php echo sanitize($lang->get('dashboard.quick_actions')); ?></h5>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-lg-2 col-md-4 col-6">
            <a href="/admin/students" class="text-decoration-none">
              <div class="text-center p-3 rounded-3 border border-1 h-100" style="transition: all 0.2s ease;" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 4px 12px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
                <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width:45px;height:45px;">
                  <i class="fas fa-user-plus text-primary"></i>
                </div>
                <div class="small fw-semibold"><?php echo sanitize($lang->get('admin.manage_students')); ?></div>
              </div>
            </a>
          </div>
          <div class="col-lg-2 col-md-4 col-6">
            <a href="/admin/courses" class="text-decoration-none">
              <div class="text-center p-3 rounded-3 border border-1 h-100" style="transition: all 0.2s ease;" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 4px 12px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
                <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width:45px;height:45px;">
                  <i class="fas fa-book-open text-success"></i>
                </div>
                <div class="small fw-semibold"><?php echo sanitize($lang->get('admin.manage_courses')); ?></div>
              </div>
            </a>
          </div>
          <div class="col-lg-2 col-md-4 col-6">
            <a href="/admin/exams" class="text-decoration-none">
              <div class="text-center p-3 rounded-3 border border-1 h-100" style="transition: all 0.2s ease;" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 4px 12px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
                <div class="rounded-circle bg-danger bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width:45px;height:45px;">
                  <i class="fas fa-clipboard-list text-danger"></i>
                </div>
                <div class="small fw-semibold"><?php echo sanitize($lang->get('admin.manage_exams')); ?></div>
              </div>
            </a>
          </div>
          <div class="col-lg-2 col-md-4 col-6">
            <a href="/admin/certificates" class="text-decoration-none">
              <div class="text-center p-3 rounded-3 border border-1 h-100" style="transition: all 0.2s ease;" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 4px 12px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
                <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width:45px;height:45px;">
                  <i class="fas fa-award text-warning"></i>
                </div>
                <div class="small fw-semibold"><?php echo sanitize($lang->get('admin.manage_certificates')); ?></div>
              </div>
            </a>
          </div>
          <div class="col-lg-2 col-md-4 col-6">
            <a href="/admin/payments" class="text-decoration-none">
              <div class="text-center p-3 rounded-3 border border-1 h-100" style="transition: all 0.2s ease;" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 4px 12px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
                <div class="rounded-circle bg-info bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width:45px;height:45px;">
                  <i class="fas fa-rupee-sign text-info"></i>
                </div>
                <div class="small fw-semibold"><?php echo sanitize($lang->get('admin.manage_payments')); ?></div>
              </div>
            </a>
          </div>
          <div class="col-lg-2 col-md-4 col-6">
            <a href="/admin/reports" class="text-decoration-none">
              <div class="text-center p-3 rounded-3 border border-1 h-100" style="transition: all 0.2s ease;" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 4px 12px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
                <div class="rounded-circle bg-secondary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width:45px;height:45px;">
                  <i class="fas fa-chart-bar text-secondary"></i>
                </div>
                <div class="small fw-semibold"><?php echo sanitize($lang->get('admin.reports')); ?></div>
              </div>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-xl-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent">
        <h5 class="mb-0"><i class="fas fa-user-clock me-2"></i>Student Registration Trend (Last 30 Days)</h5>
      </div>
      <div class="card-body">
        <canvas id="regTrendChart" height="280"></canvas>
      </div>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent">
        <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i><?php echo sanitize($lang->get('courses.all_courses')); ?></h5>
      </div>
      <div class="card-body">
        <canvas id="coursePopularityChart" height="280"></canvas>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-xl-6">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent">
        <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>Course Completion Rate</h5>
      </div>
      <div class="card-body">
        <canvas id="completionChart" height="260"></canvas>
      </div>
    </div>
  </div>
  <div class="col-xl-6">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent">
        <h5 class="mb-0"><i class="fas fa-coins me-2"></i>Revenue by Course</h5>
      </div>
      <div class="card-body">
        <canvas id="revenueByCourseChart" height="260"></canvas>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-xl-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent">
        <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i><?php echo sanitize($lang->get('admin.revenue_chart')); ?></h5>
      </div>
      <div class="card-body">
        <canvas id="revenueChart" height="250"></canvas>
      </div>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent">
        <h5 class="mb-0"><i class="fas fa-trophy me-2 text-warning"></i>Top Students</h5>
      </div>
      <div class="card-body p-0">
        <div class="list-group list-group-flush">
          <?php foreach ($topStudents as $ts): ?>
            <div class="list-group-item px-3 py-3">
              <div class="d-flex align-items-center">
                <div class="me-3">
                  <span class="badge rounded-pill <?php echo $ts['rank'] <= 3 ? 'bg-warning text-dark' : 'bg-secondary'; ?>" style="width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;font-size:0.8rem;">
                    <?php echo $ts['rank']; ?>
                  </span>
                </div>
                <div class="me-3">
                  <?php if ($ts['avatar']): ?>
                    <img src="<?php echo sanitize($ts['avatar']); ?>" alt="" class="rounded-circle" style="width:38px;height:38px;object-fit:cover;">
                  <?php else: ?>
                    <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width:38px;height:38px;">
                      <i class="fas fa-user text-primary"></i>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="flex-grow-1">
                  <div class="fw-semibold"><?php echo sanitize($ts['name']); ?></div>
                  <small class="text-muted"><?php echo $ts['courses_enrolled']; ?> courses &bull; <?php echo $ts['lessons_completed']; ?> lessons done</small>
                </div>
                <?php if ($ts['rank'] === 1): ?>
                  <i class="fas fa-crown text-warning"></i>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
          <?php if (empty($topStudents)): ?>
            <div class="list-group-item px-3 py-4 text-center">
              <p class="text-muted mb-0"><?php echo sanitize($lang->get('common.no_data')); ?></p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-xl-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent">
        <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i><?php echo sanitize($lang->get('admin.enrollment_chart')); ?></h5>
      </div>
      <div class="card-body">
        <canvas id="enrollmentChart" height="250"></canvas>
      </div>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent">
        <h5 class="mb-0"><i class="fas fa-clock me-2"></i><?php echo sanitize($lang->get('dashboard.recent_activity')); ?></h5>
      </div>
      <div class="card-body" style="max-height:350px;overflow-y:auto;">
        <div class="list-group list-group-flush">
          <?php foreach ($recentEnrollments as $re): ?>
            <?php
              $enrollUser = $db->where('profiles', 'user_id', $re['user_id'] ?? '');
              $enrollCourse = $db->getById('courses', $re['course_id'] ?? '');
              $enrollName = !empty($enrollUser) ? $enrollUser[0]['name'] : 'Unknown';
              $enrollCourseName = $enrollCourse['title'] ?? 'Unknown';
            ?>
            <div class="list-group-item px-0">
              <div class="d-flex align-items-center">
                <div class="rounded-circle bg-primary bg-opacity-10 p-2 me-3">
                  <i class="fas fa-user-plus text-primary"></i>
                </div>
                <div>
                  <strong><?php echo sanitize($enrollName); ?></strong>
                  <small class="text-muted d-block"><?php echo sanitize($enrollCourseName); ?> &bull; <?php echo formatDate($re['enrolled_at'] ?? $re['created_at'] ?? ''); ?></small>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
          <?php if (empty($recentEnrollments)): ?>
            <p class="text-muted"><?php echo sanitize($lang->get('common.no_data')); ?></p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const enrollLabels = <?php echo json_encode(array_keys($monthlyEnrollments)); ?>;
  const enrollData = <?php echo json_encode(array_values($monthlyEnrollments)); ?>;
  const revLabels = <?php echo json_encode(array_keys($monthlyRevenue)); ?>;
  const revData = <?php echo json_encode(array_values($monthlyRevenue)); ?>;
  const cpLabels = <?php echo json_encode($courseLabels); ?>;
  const cpData = <?php echo json_encode($courseCounts); ?>;

  new Chart(document.getElementById('enrollmentChart'), {
    type: 'line',
    data: {
      labels: enrollLabels,
      datasets: [{
        label: '<?php echo sanitize($lang->get('dashboard.enrollments')); ?>',
        data: enrollData,
        borderColor: '#0d6efd',
        backgroundColor: 'rgba(13,110,253,0.1)',
        tension: 0.4,
        fill: true
      }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: true } } }
  });

  new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
      labels: revLabels,
      datasets: [{
        label: '<?php echo sanitize($lang->get('dashboard.revenue')); ?>',
        data: revData,
        backgroundColor: '#198754'
      }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: true } } }
  });

  const cpColors = ['#0d6efd','#198754','#ffc107','#dc3545','#6f42c1','#0dcaf0','#fd7e14','#20c997'];
  new Chart(document.getElementById('coursePopularityChart'), {
    type: 'doughnut',
    data: {
      labels: cpLabels,
      datasets: [{
        data: cpData,
        backgroundColor: cpColors.slice(0, cpLabels.length)
      }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
  });

  const regTrendLabels = <?php echo json_encode($regTrendLabels); ?>;
  const regTrendData = <?php echo json_encode($regTrendData); ?>;
  new Chart(document.getElementById('regTrendChart'), {
    type: 'line',
    data: {
      labels: regTrendLabels,
      datasets: [{
        label: 'New Registrations',
        data: regTrendData,
        borderColor: '#6f42c1',
        backgroundColor: 'rgba(111,66,193,0.1)',
        tension: 0.4,
        fill: true,
        pointRadius: 2,
        pointHoverRadius: 5
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        x: {
          ticks: { maxTicksLimit: 10, font: { size: 10 } }
        },
        y: {
          beginAtZero: true,
          ticks: { stepSize: 1 }
        }
      },
      plugins: { legend: { display: true } }
    }
  });

  const compLabels = <?php echo json_encode($courseCompletionLabels); ?>;
  const compData = <?php echo json_encode($courseCompletionRates); ?>;
  new Chart(document.getElementById('completionChart'), {
    type: 'bar',
    data: {
      labels: compLabels,
      datasets: [{
        label: 'Completion Rate (%)',
        data: compData,
        backgroundColor: compLabels.map((_, i) => cpColors[i % cpColors.length]),
        borderRadius: 6,
        maxBarThickness: 50
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      indexAxis: 'y',
      scales: {
        x: {
          beginAtZero: true,
          max: 100,
          ticks: { callback: function(v) { return v + '%'; } }
        }
      },
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: function(ctx) { return ctx.parsed.x + '% completed'; }
          }
        }
      }
    }
  });

  const rcLabels = <?php echo json_encode($revCourseLabels); ?>;
  const rcData = <?php echo json_encode($revCourseData); ?>;
  new Chart(document.getElementById('revenueByCourseChart'), {
    type: 'bar',
    data: {
      labels: rcLabels,
      datasets: [{
        label: 'Revenue',
        data: rcData,
        backgroundColor: rcLabels.map((_, i) => cpColors[i % cpColors.length]),
        borderRadius: 6,
        maxBarThickness: 50
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      indexAxis: 'y',
      scales: {
        x: {
          beginAtZero: true,
          ticks: { callback: function(v) { return '\u20B9' + v.toLocaleString(); } }
        }
      },
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: function(ctx) { return '\u20B9' + ctx.parsed.x.toLocaleString(); }
          }
        }
      }
    }
  });
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
