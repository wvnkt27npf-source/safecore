<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('admin.reports');

$reportFrom = $_GET['from'] ?? '';
$reportTo = $_GET['to'] ?? '';
$reportRange = $_GET['range'] ?? '';

if ($reportRange === '7d') { $reportFrom = date('Y-m-d', strtotime('-7 days')); $reportTo = date('Y-m-d'); }
elseif ($reportRange === '30d') { $reportFrom = date('Y-m-d', strtotime('-30 days')); $reportTo = date('Y-m-d'); }
elseif ($reportRange === '90d') { $reportFrom = date('Y-m-d', strtotime('-90 days')); $reportTo = date('Y-m-d'); }
elseif ($reportRange === '1y') { $reportFrom = date('Y-m-d', strtotime('-1 year')); $reportTo = date('Y-m-d'); }

$allEnrollments = $db->getAll('enrollments');
$allPayments = $db->getAll('payments');
$allProgress = $db->getAll('student_progress');

if (!empty($reportFrom) && !empty($reportTo)) {
    $fromTs = strtotime($reportFrom . ' 00:00:00');
    $toTs = strtotime($reportTo . ' 23:59:59');
    $enrollments = array_filter($allEnrollments, function($e) use ($fromTs, $toTs) {
        $ts = strtotime($e['enrolled_at'] ?? $e['created_at'] ?? '');
        return $ts >= $fromTs && $ts <= $toTs;
    });
    $payments = array_filter($allPayments, function($p) use ($fromTs, $toTs) {
        $ts = strtotime($p['created_at'] ?? '');
        return $ts >= $fromTs && $ts <= $toTs;
    });
    $progress = array_filter($allProgress, function($p) use ($fromTs, $toTs) {
        $ts = strtotime($p['completed_at'] ?? $p['created_at'] ?? '');
        return $ts >= $fromTs && $ts <= $toTs;
    });
    $enrollments = array_values($enrollments);
    $payments = array_values($payments);
    $progress = array_values($progress);
} else {
    $enrollments = $allEnrollments;
    $payments = $allPayments;
    $progress = $allProgress;
}

if (isset($_GET['export_csv'])) {
    $exportType = $_GET['export_csv'];
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="report_' . $exportType . '_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    if ($exportType === 'enrollments') {
        fputcsv($out, ['User', 'Course', 'Enrolled At', 'Payment Status']);
        $profileMap = []; foreach ($db->getAll('profiles') as $p) $profileMap[$p['user_id'] ?? ''] = $p['name'] ?? '';
        $cMap = []; foreach ($db->getAll('courses') as $c) $cMap[$c['id']] = $c['title'] ?? '';
        foreach ($enrollments as $e) fputcsv($out, [$profileMap[$e['user_id'] ?? ''] ?? '', $cMap[$e['course_id'] ?? ''] ?? '', $e['enrolled_at'] ?? '', $e['payment_status'] ?? '']);
    } elseif ($exportType === 'payments') {
        fputcsv($out, ['User', 'Amount', 'Method', 'Status', 'Date']);
        $profileMap = []; foreach ($db->getAll('profiles') as $p) $profileMap[$p['user_id'] ?? ''] = $p['name'] ?? '';
        foreach ($payments as $p) fputcsv($out, [$profileMap[$p['user_id'] ?? ''] ?? '', $p['amount'] ?? '', $p['payment_method'] ?? '', $p['status'] ?? '', $p['created_at'] ?? '']);
    } elseif ($exportType === 'progress') {
        fputcsv($out, ['User', 'Course', 'Lesson', 'Completed At']);
        $profileMap = []; foreach ($db->getAll('profiles') as $p) $profileMap[$p['user_id'] ?? ''] = $p['name'] ?? '';
        $cMap = []; foreach ($db->getAll('courses') as $c) $cMap[$c['id']] = $c['title'] ?? '';
        foreach ($progress as $sp) fputcsv($out, [$profileMap[$sp['user_id'] ?? ''] ?? '', $cMap[$sp['course_id'] ?? ''] ?? '', $sp['lesson_id'] ?? '', $sp['completed_at'] ?? '']);
    } elseif ($exportType === 'exams') {
        fputcsv($out, ['User', 'Exam', 'Score', 'Total', 'Status', 'Date']);
        $profileMap = []; foreach ($db->getAll('profiles') as $p) $profileMap[$p['user_id'] ?? ''] = $p['name'] ?? '';
        $examResults = $db->getAll('exam_results');
        $exams = $db->getAll('exams');
        $examMap = []; foreach ($exams as $ex) $examMap[$ex['id']] = $ex['title'] ?? '';
        foreach ($examResults as $r) fputcsv($out, [$profileMap[$r['user_id'] ?? ''] ?? '', $examMap[$r['exam_id'] ?? ''] ?? '', $r['score'] ?? '', $r['total_marks'] ?? '', $r['status'] ?? '', $r['created_at'] ?? '']);
    }
    fclose($out);
    exit;
}
$courses = $db->getAll('courses');
$profiles = $db->getAll('profiles');
$certificates = $db->getAll('certificates');
$examResults = $db->getAll('exam_results');
$trades = $db->getAll('trades');
$lessons = $db->getAll('lessons');
$modules = $db->getAll('modules');

$courseMap = [];
foreach ($courses as $c) $courseMap[$c['id']] = $c['title'] ?? '';
$userMap = [];
foreach ($profiles as $p) $userMap[$p['user_id'] ?? ''] = $p['name'] ?? '';

$monthlyEnroll = [];
$monthlyPayments = [];
for ($i = 11; $i >= 0; $i--) {
    $ml = date('M Y', strtotime("-$i months"));
    $monthlyEnroll[$ml] = 0;
    $monthlyPayments[$ml] = 0;
}
foreach ($enrollments as $e) {
    $ml = date('M Y', strtotime($e['enrolled_at'] ?? $e['created_at'] ?? 'now'));
    if (isset($monthlyEnroll[$ml])) $monthlyEnroll[$ml]++;
}
foreach ($payments as $p) {
    if (($p['status'] ?? '') === 'completed') {
        $ml = date('M Y', strtotime($p['created_at'] ?? 'now'));
        if (isset($monthlyPayments[$ml])) $monthlyPayments[$ml] += (float)($p['amount'] ?? 0);
    }
}

$courseProgress = [];
foreach ($progress as $pr) {
    $cid = $pr['course_id'] ?? '';
    if (!isset($courseProgress[$cid])) $courseProgress[$cid] = ['total' => 0, 'completed' => 0];
    $courseProgress[$cid]['total']++;
    if (($pr['is_completed'] ?? '') === 'true') $courseProgress[$cid]['completed']++;
}

$totalEnrolled = count($enrollments);
$usersWithProgress = [];
foreach ($progress as $sp) {
    $uid = $sp['user_id'] ?? '';
    $usersWithProgress[$uid] = true;
}
$totalStarted = count($usersWithProgress);

$courseLessonCounts = [];
foreach ($lessons as $l) {
    $mid = $l['module_id'] ?? '';
    if (!isset($courseLessonCounts[$mid])) $courseLessonCounts[$mid] = 0;
    $courseLessonCounts[$mid]++;
}
$courseTotalLessons = [];
foreach ($modules as $m) {
    $cid = $m['course_id'] ?? '';
    $mid = $m['id'] ?? '';
    if (!isset($courseTotalLessons[$cid])) $courseTotalLessons[$cid] = 0;
    $courseTotalLessons[$cid] += ($courseLessonCounts[$mid] ?? 0);
}

$userCourseCompletedLessons = [];
foreach ($progress as $sp) {
    if (($sp['is_completed'] ?? '') === 'true') {
        $key = ($sp['user_id'] ?? '') . '|' . ($sp['course_id'] ?? '');
        if (!isset($userCourseCompletedLessons[$key])) $userCourseCompletedLessons[$key] = 0;
        $userCourseCompletedLessons[$key]++;
    }
}

$completedUsers = [];
foreach ($enrollments as $e) {
    $uid = $e['user_id'] ?? '';
    $cid = $e['course_id'] ?? '';
    $totalLessons = $courseTotalLessons[$cid] ?? 0;
    if ($totalLessons === 0) continue;
    $key = $uid . '|' . $cid;
    $doneLessons = $userCourseCompletedLessons[$key] ?? 0;
    if ($doneLessons >= $totalLessons) {
        $completedUsers[$uid] = true;
    }
}
$totalCompleted = count($completedUsers);

$certifiedUsers = [];
foreach ($certificates as $cert) {
    $certifiedUsers[$cert['user_id'] ?? ''] = true;
}
$totalCertified = count($certifiedUsers);

$tradeStats = [];
foreach ($trades as $t) {
    $tid = $t['id'] ?? '';
    $tradeStats[$tid] = [
        'title' => $t['title'] ?? '',
        'category' => $t['category'] ?? '',
        'fees' => (float)($t['fees'] ?? 0),
        'is_active' => ($t['is_active'] ?? '') === 'true',
    ];
}
$totalTrades = count($trades);
$activeTrades = count(array_filter($trades, fn($t) => ($t['is_active'] ?? '') === 'true'));
$tradeCategories = [];
foreach ($trades as $t) {
    $cat = $t['category'] ?? 'Other';
    if (!isset($tradeCategories[$cat])) $tradeCategories[$cat] = 0;
    $tradeCategories[$cat]++;
}

$paymentMethods = [];
$completedPayments = array_filter($payments, fn($p) => ($p['status'] ?? '') === 'completed');
foreach ($completedPayments as $p) {
    $method = $p['payment_method'] ?? 'unknown';
    if (stripos($method, 'razorpay') !== false) $method = 'Razorpay';
    elseif (stripos($method, 'manual') !== false) $method = 'Manual';
    elseif (stripos($method, 'upi') !== false) $method = 'UPI';
    elseif (stripos($method, 'card') !== false) $method = 'Card';
    elseif (stripos($method, 'netbanking') !== false) $method = 'Net Banking';
    else $method = ucfirst($method);
    if (!isset($paymentMethods[$method])) $paymentMethods[$method] = ['count' => 0, 'amount' => 0];
    $paymentMethods[$method]['count']++;
    $paymentMethods[$method]['amount'] += (float)($p['amount'] ?? 0);
}
arsort($paymentMethods);

$studentLessonsMap = [];
foreach ($progress as $sp) {
    if (($sp['is_completed'] ?? '') === 'true') {
        $uid = $sp['user_id'] ?? '';
        if (!isset($studentLessonsMap[$uid])) $studentLessonsMap[$uid] = 0;
        $studentLessonsMap[$uid]++;
    }
}
arsort($studentLessonsMap);
$leaderboard = [];
$rank = 0;
foreach ($studentLessonsMap as $uid => $lessonsDone) {
    if ($rank >= 10) break;
    $rank++;
    $prof = $db->where('profiles', 'user_id', $uid);
    $name = !empty($prof) ? ($prof[0]['name'] ?? 'Unknown') : 'Unknown';
    $avatar = !empty($prof) ? ($prof[0]['avatar_url'] ?? '') : '';
    $enrolledCourses = count(array_filter($enrollments, fn($e) => ($e['user_id'] ?? '') === $uid));
    $certCount = count(array_filter($certificates, fn($c) => ($c['user_id'] ?? '') === $uid));
    $examsPassed = count(array_filter($examResults, fn($r) => ($r['user_id'] ?? '') === $uid && ($r['status'] ?? '') === 'passed'));
    $leaderboard[] = [
        'rank' => $rank,
        'name' => $name,
        'avatar' => $avatar,
        'lessons_completed' => $lessonsDone,
        'courses_enrolled' => $enrolledCourses,
        'certificates' => $certCount,
        'exams_passed' => $examsPassed,
    ];
}

$revenueByCourse = [];
foreach ($completedPayments as $p) {
    $cid = $p['course_id'] ?? '';
    if (empty($cid)) {
        $eid = $p['enrollment_id'] ?? '';
        foreach ($enrollments as $e) {
            if (($e['id'] ?? '') === $eid) { $cid = $e['course_id'] ?? ''; break; }
        }
    }
    if (empty($cid)) continue;
    if (!isset($revenueByCourse[$cid])) $revenueByCourse[$cid] = 0;
    $revenueByCourse[$cid] += (float)($p['amount'] ?? 0);
}
arsort($revenueByCourse);
$revCourseLabels = [];
$revCourseData = [];
foreach ($revenueByCourse as $cid => $amt) {
    $revCourseLabels[] = $courseMap[$cid] ?? 'Unknown';
    $revCourseData[] = $amt;
}

ob_start();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <h4 class="mb-0"><i class="fas fa-chart-bar me-2"></i><?php echo sanitize($lang->get('admin.reports')); ?></h4>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <div class="btn-group btn-group-sm">
      <a href="/admin/reports?range=7d" class="btn btn-outline-primary <?php echo $reportRange === '7d' ? 'active' : ''; ?>">7D</a>
      <a href="/admin/reports?range=30d" class="btn btn-outline-primary <?php echo $reportRange === '30d' ? 'active' : ''; ?>">30D</a>
      <a href="/admin/reports?range=90d" class="btn btn-outline-primary <?php echo $reportRange === '90d' ? 'active' : ''; ?>">90D</a>
      <a href="/admin/reports?range=1y" class="btn btn-outline-primary <?php echo $reportRange === '1y' ? 'active' : ''; ?>">1Y</a>
      <a href="/admin/reports" class="btn btn-outline-primary <?php echo empty($reportRange) && empty($reportFrom) ? 'active' : ''; ?>">All</a>
    </div>
    <form class="d-flex gap-1 align-items-center" method="GET" action="/admin/reports">
      <input type="date" name="from" class="form-control form-control-sm" value="<?php echo sanitize($reportFrom); ?>" style="width:130px;">
      <span class="text-muted">to</span>
      <input type="date" name="to" class="form-control form-control-sm" value="<?php echo sanitize($reportTo); ?>" style="width:130px;">
      <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i></button>
    </form>
    <div class="dropdown">
      <button class="btn btn-outline-success btn-sm dropdown-toggle" data-bs-toggle="dropdown"><i class="fas fa-file-csv me-1"></i>CSV Export</button>
      <ul class="dropdown-menu">
        <li><a class="dropdown-item" href="/admin/reports?export_csv=enrollments<?php echo !empty($reportFrom) ? '&from=' . urlencode($reportFrom) . '&to=' . urlencode($reportTo) : ''; ?><?php echo !empty($reportRange) ? '&range=' . urlencode($reportRange) : ''; ?>"><i class="fas fa-users me-2"></i>Enrollments</a></li>
        <li><a class="dropdown-item" href="/admin/reports?export_csv=payments<?php echo !empty($reportFrom) ? '&from=' . urlencode($reportFrom) . '&to=' . urlencode($reportTo) : ''; ?><?php echo !empty($reportRange) ? '&range=' . urlencode($reportRange) : ''; ?>"><i class="fas fa-credit-card me-2"></i>Payments</a></li>
        <li><a class="dropdown-item" href="/admin/reports?export_csv=progress<?php echo !empty($reportFrom) ? '&from=' . urlencode($reportFrom) . '&to=' . urlencode($reportTo) : ''; ?><?php echo !empty($reportRange) ? '&range=' . urlencode($reportRange) : ''; ?>"><i class="fas fa-tasks me-2"></i>Progress</a></li>
        <li><a class="dropdown-item" href="/admin/reports?export_csv=exams<?php echo !empty($reportFrom) ? '&from=' . urlencode($reportFrom) . '&to=' . urlencode($reportTo) : ''; ?><?php echo !empty($reportRange) ? '&range=' . urlencode($reportRange) : ''; ?>"><i class="fas fa-clipboard-check me-2"></i>Exam Results</a></li>
      </ul>
    </div>
    <button class="btn btn-outline-danger btn-sm" onclick="exportReportPDF()">
      <i class="fas fa-file-pdf me-1"></i>PDF
    </button>
  </div>
</div>
<?php if (!empty($reportFrom) && !empty($reportTo)): ?>
<div class="alert alert-info py-2 mb-3 small"><i class="fas fa-info-circle me-1"></i>Showing data from <strong><?php echo sanitize($reportFrom); ?></strong> to <strong><?php echo sanitize($reportTo); ?></strong> <a href="/admin/reports" class="ms-2">Clear filter</a></div>
<?php endif; ?>

<div id="reportContent">

<div class="row g-4 mb-4">
  <div class="col-xl-3 col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body text-center">
        <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width:50px;height:50px;">
          <i class="fas fa-user-graduate fa-lg text-primary"></i>
        </div>
        <h3 class="mb-0"><?php echo $totalEnrolled; ?></h3>
        <small class="text-muted">Enrolled</small>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body text-center">
        <div class="rounded-circle bg-info bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width:50px;height:50px;">
          <i class="fas fa-play-circle fa-lg text-info"></i>
        </div>
        <h3 class="mb-0"><?php echo $totalStarted; ?></h3>
        <small class="text-muted">Started Learning</small>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body text-center">
        <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width:50px;height:50px;">
          <i class="fas fa-check-circle fa-lg text-success"></i>
        </div>
        <h3 class="mb-0"><?php echo $totalCompleted; ?></h3>
        <small class="text-muted">Completed Course</small>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body text-center">
        <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width:50px;height:50px;">
          <i class="fas fa-certificate fa-lg text-warning"></i>
        </div>
        <h3 class="mb-0"><?php echo $totalCertified; ?></h3>
        <small class="text-muted">Certified</small>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-header bg-transparent">
    <h5 class="mb-0"><i class="fas fa-filter me-2 text-primary"></i>Student Completion Funnel</h5>
  </div>
  <div class="card-body">
    <canvas id="funnelChart" height="120"></canvas>
  </div>
</div>

<ul class="nav nav-tabs mb-4" id="reportTabs" role="tablist">
  <li class="nav-item">
    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#enrollmentReport"><i class="fas fa-users me-1"></i><?php echo sanitize($lang->get('admin.enrollment_report')); ?></button>
  </li>
  <li class="nav-item">
    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#paymentReport"><i class="fas fa-rupee-sign me-1"></i><?php echo sanitize($lang->get('admin.payment_report')); ?></button>
  </li>
  <li class="nav-item">
    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#progressReport"><i class="fas fa-tasks me-1"></i><?php echo sanitize($lang->get('admin.progress_report')); ?></button>
  </li>
  <li class="nav-item">
    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tradeReport"><i class="fas fa-hard-hat me-1"></i>Trade Validation</button>
  </li>
  <li class="nav-item">
    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#leaderboardReport"><i class="fas fa-trophy me-1"></i>Leaderboard</button>
  </li>
  <li class="nav-item">
    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#revenueBreakdown"><i class="fas fa-coins me-1"></i>Revenue</button>
  </li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade show active" id="enrollmentReport">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body">
        <canvas id="enrollReportChart" height="250"></canvas>
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
        <table class="table table-hover datatable w-100">
          <thead>
            <tr>
              <th>#</th>
              <th><?php echo sanitize($lang->get('auth.name')); ?></th>
              <th><?php echo sanitize($lang->get('courses.course_detail')); ?></th>
              <th><?php echo sanitize($lang->get('common.status')); ?></th>
              <th>Payment</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php $idx = 1; foreach ($enrollments as $e): ?>
              <tr>
                <td><?php echo $idx++; ?></td>
                <td><?php echo sanitize($userMap[$e['user_id'] ?? ''] ?? 'Unknown'); ?></td>
                <td><?php echo sanitize($courseMap[$e['course_id'] ?? ''] ?? 'Unknown'); ?></td>
                <td><span class="badge bg-<?php echo ($e['status'] ?? '') === 'active' ? 'success' : 'secondary'; ?>"><?php echo sanitize(ucfirst($e['status'] ?? '')); ?></span></td>
                <td><span class="badge bg-<?php echo ($e['payment_status'] ?? '') === 'paid' ? 'success' : 'warning'; ?>"><?php echo sanitize(ucfirst($e['payment_status'] ?? '')); ?></span></td>
                <td><?php echo formatDate($e['enrolled_at'] ?? $e['created_at'] ?? ''); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="paymentReport">
    <div class="row g-4 mb-4">
      <div class="col-md-6">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent">
            <h6 class="mb-0"><i class="fas fa-chart-line me-2"></i>Monthly Revenue</h6>
          </div>
          <div class="card-body">
            <canvas id="paymentReportChart" height="250"></canvas>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent">
            <h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Payment Method Breakdown</h6>
          </div>
          <div class="card-body">
            <canvas id="paymentMethodChart" height="250"></canvas>
          </div>
        </div>
      </div>
    </div>
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-transparent">
        <h6 class="mb-0">Payment Method Summary</h6>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>Method</th>
                <th>Transactions</th>
                <th>Total Amount</th>
                <th>Share</th>
              </tr>
            </thead>
            <tbody>
              <?php
                $totalPaymentAmt = array_sum(array_column($paymentMethods, 'amount'));
                foreach ($paymentMethods as $method => $data):
                  $share = $totalPaymentAmt > 0 ? round(($data['amount'] / $totalPaymentAmt) * 100) : 0;
              ?>
                <tr>
                  <td><i class="fas fa-<?php echo $method === 'UPI' ? 'mobile-alt' : ($method === 'Card' ? 'credit-card' : ($method === 'Net Banking' ? 'university' : ($method === 'Razorpay' ? 'bolt' : 'hand-holding-usd'))); ?> me-2 text-primary"></i><?php echo sanitize($method); ?></td>
                  <td><?php echo $data['count']; ?></td>
                  <td><?php echo formatCurrency($data['amount']); ?></td>
                  <td>
                    <div class="d-flex align-items-center">
                      <div class="progress flex-grow-1 me-2" style="height:8px;">
                        <div class="progress-bar bg-primary" style="width:<?php echo $share; ?>%"></div>
                      </div>
                      <span class="small"><?php echo $share; ?>%</span>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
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
              <th><?php echo sanitize($lang->get('auth.name')); ?></th>
              <th>Amount</th>
              <th>Method</th>
              <th>Transaction ID</th>
              <th><?php echo sanitize($lang->get('common.status')); ?></th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php $idx = 1; foreach ($payments as $p): ?>
              <tr>
                <td><?php echo $idx++; ?></td>
                <td><?php echo sanitize($userMap[$p['user_id'] ?? ''] ?? 'Unknown'); ?></td>
                <td><?php echo formatCurrency((float)($p['amount'] ?? 0)); ?></td>
                <td><?php echo sanitize($p['payment_method'] ?? ''); ?></td>
                <td><code><?php echo sanitize($p['transaction_id'] ?? ''); ?></code></td>
                <td>
                  <?php
                    $ps = $p['status'] ?? '';
                    $psBg = $ps === 'completed' ? 'bg-success' : ($ps === 'failed' ? 'bg-danger' : ($ps === 'refunded' ? 'bg-info' : 'bg-warning'));
                  ?>
                  <span class="badge <?php echo $psBg; ?>"><?php echo sanitize(ucfirst($ps)); ?></span>
                </td>
                <td><?php echo formatDate($p['created_at'] ?? ''); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="progressReport">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body">
        <canvas id="progressReportChart" height="250"></canvas>
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
        <table class="table table-hover datatable w-100">
          <thead>
            <tr>
              <th>#</th>
              <th><?php echo sanitize($lang->get('courses.course_detail')); ?></th>
              <th>Total Lessons</th>
              <th><?php echo sanitize($lang->get('courses.completed')); ?></th>
              <th>Completion Rate</th>
            </tr>
          </thead>
          <tbody>
            <?php $idx = 1; foreach ($courseProgress as $cid => $cp): ?>
              <?php $rate = $cp['total'] > 0 ? round(($cp['completed'] / $cp['total']) * 100) : 0; ?>
              <tr>
                <td><?php echo $idx++; ?></td>
                <td><?php echo sanitize($courseMap[$cid] ?? 'Unknown'); ?></td>
                <td><?php echo $cp['total']; ?></td>
                <td><?php echo $cp['completed']; ?></td>
                <td>
                  <div class="progress" style="height:20px;">
                    <div class="progress-bar bg-success" style="width:<?php echo $rate; ?>%"><?php echo $rate; ?>%</div>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="tradeReport">
    <div class="row g-4 mb-4">
      <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body text-center">
            <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width:50px;height:50px;">
              <i class="fas fa-hard-hat fa-lg text-primary"></i>
            </div>
            <h3 class="mb-0"><?php echo $totalTrades; ?></h3>
            <small class="text-muted">Total Trades</small>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body text-center">
            <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width:50px;height:50px;">
              <i class="fas fa-check fa-lg text-success"></i>
            </div>
            <h3 class="mb-0"><?php echo $activeTrades; ?></h3>
            <small class="text-muted">Active Trades</small>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body text-center">
            <div class="rounded-circle bg-info bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-2" style="width:50px;height:50px;">
              <i class="fas fa-layer-group fa-lg text-info"></i>
            </div>
            <h3 class="mb-0"><?php echo count($tradeCategories); ?></h3>
            <small class="text-muted">Categories</small>
          </div>
        </div>
      </div>
    </div>
    <div class="row g-4 mb-4">
      <div class="col-md-6">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent">
            <h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Trades by Category</h6>
          </div>
          <div class="card-body">
            <canvas id="tradeCategoryChart" height="250"></canvas>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent">
            <h6 class="mb-0"><i class="fas fa-rupee-sign me-2"></i>Trade Fee Comparison</h6>
          </div>
          <div class="card-body">
            <canvas id="tradeFeeChart" height="250"></canvas>
          </div>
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
              <th>Trade</th>
              <th>Category</th>
              <th>Fees</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php $idx = 1; foreach ($trades as $t): ?>
              <tr>
                <td><?php echo $idx++; ?></td>
                <td><?php echo sanitize($t['title'] ?? ''); ?></td>
                <td><span class="badge bg-primary bg-opacity-75"><?php echo sanitize($t['category'] ?? ''); ?></span></td>
                <td><?php echo formatCurrency((float)($t['fees'] ?? 0)); ?></td>
                <td><span class="badge bg-<?php echo ($t['is_active'] ?? '') === 'true' ? 'success' : 'secondary'; ?>"><?php echo ($t['is_active'] ?? '') === 'true' ? 'Active' : 'Inactive'; ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="leaderboardReport">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-transparent">
        <h5 class="mb-0"><i class="fas fa-trophy me-2 text-warning"></i>Top Performing Students</h5>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th class="text-center" style="width:60px;">Rank</th>
                <th>Student</th>
                <th class="text-center">Courses</th>
                <th class="text-center">Lessons Done</th>
                <th class="text-center">Exams Passed</th>
                <th class="text-center">Certificates</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($leaderboard as $ts): ?>
                <tr>
                  <td class="text-center">
                    <?php if ($ts['rank'] <= 3): ?>
                      <span class="badge rounded-pill bg-warning text-dark" style="width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;">
                        <?php echo $ts['rank'] === 1 ? '<i class="fas fa-crown"></i>' : $ts['rank']; ?>
                      </span>
                    <?php else: ?>
                      <span class="badge rounded-pill bg-light text-dark" style="width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;">
                        <?php echo $ts['rank']; ?>
                      </span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="d-flex align-items-center">
                      <?php if ($ts['avatar']): ?>
                        <img src="<?php echo sanitize($ts['avatar']); ?>" alt="" class="rounded-circle me-2" style="width:36px;height:36px;object-fit:cover;">
                      <?php else: ?>
                        <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center me-2" style="width:36px;height:36px;">
                          <i class="fas fa-user text-primary small"></i>
                        </div>
                      <?php endif; ?>
                      <strong><?php echo sanitize($ts['name']); ?></strong>
                    </div>
                  </td>
                  <td class="text-center"><?php echo $ts['courses_enrolled']; ?></td>
                  <td class="text-center"><span class="badge bg-info"><?php echo $ts['lessons_completed']; ?></span></td>
                  <td class="text-center"><span class="badge bg-success"><?php echo $ts['exams_passed']; ?></span></td>
                  <td class="text-center"><span class="badge bg-warning text-dark"><?php echo $ts['certificates']; ?></span></td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($leaderboard)): ?>
                <tr><td colspan="6" class="text-center py-4 text-muted">No student data available</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent">
        <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Lessons Completed by Top Students</h6>
      </div>
      <div class="card-body">
        <canvas id="leaderboardChart" height="250"></canvas>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="revenueBreakdown">
    <div class="row g-4 mb-4">
      <div class="col-md-6">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent">
            <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Course-wise Revenue</h6>
          </div>
          <div class="card-body">
            <canvas id="revenueByCourseChart" height="300"></canvas>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent">
            <h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Revenue Distribution</h6>
          </div>
          <div class="card-body">
            <canvas id="revenueDistChart" height="300"></canvas>
          </div>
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
                <th>Course</th>
                <th>Revenue</th>
                <th>Share</th>
              </tr>
            </thead>
            <tbody>
              <?php
                $totalRev = array_sum($revenueByCourse);
                $idx = 1;
                foreach ($revenueByCourse as $cid => $amt):
                  $share = $totalRev > 0 ? round(($amt / $totalRev) * 100) : 0;
              ?>
                <tr>
                  <td><?php echo $idx++; ?></td>
                  <td><?php echo sanitize($courseMap[$cid] ?? 'Unknown'); ?></td>
                  <td><?php echo formatCurrency($amt); ?></td>
                  <td>
                    <div class="d-flex align-items-center">
                      <div class="progress flex-grow-1 me-2" style="height:8px;">
                        <div class="progress-bar bg-success" style="width:<?php echo $share; ?>%"></div>
                      </div>
                      <span class="small"><?php echo $share; ?>%</span>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  $('.datatable').DataTable({responsive:true, dom:'Bfrtip', buttons:['csv','excel','print']});

  const cpColors = ['#0d6efd','#198754','#ffc107','#dc3545','#6f42c1','#0dcaf0','#fd7e14','#20c997','#e91e63','#795548'];

  var funnelCtx = document.getElementById('funnelChart');
  new Chart(funnelCtx, {
    type: 'bar',
    data: {
      labels: ['Enrolled', 'Started Learning', 'Completed Course', 'Certified'],
      datasets: [{
        data: [<?php echo $totalEnrolled; ?>, <?php echo $totalStarted; ?>, <?php echo $totalCompleted; ?>, <?php echo $totalCertified; ?>],
        backgroundColor: ['#0d6efd', '#0dcaf0', '#198754', '#ffc107'],
        borderRadius: 8,
        maxBarThickness: 80
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      indexAxis: 'y',
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: function(ctx) { return ctx.parsed.x + ' students'; }
          }
        }
      },
      scales: {
        x: { beginAtZero: true, ticks: { stepSize: 1 } }
      }
    }
  });

  new Chart(document.getElementById('enrollReportChart'), {
    type: 'line',
    data: {
      labels: <?php echo json_encode(array_keys($monthlyEnroll)); ?>,
      datasets: [{
        label: '<?php echo sanitize($lang->get('dashboard.enrollments')); ?>',
        data: <?php echo json_encode(array_values($monthlyEnroll)); ?>,
        borderColor: '#0d6efd',
        backgroundColor: 'rgba(13,110,253,0.1)',
        tension: 0.4, fill: true
      }]
    },
    options: { responsive: true, maintainAspectRatio: false }
  });

  new Chart(document.getElementById('paymentReportChart'), {
    type: 'bar',
    data: {
      labels: <?php echo json_encode(array_keys($monthlyPayments)); ?>,
      datasets: [{
        label: '<?php echo sanitize($lang->get('dashboard.revenue')); ?>',
        data: <?php echo json_encode(array_values($monthlyPayments)); ?>,
        backgroundColor: '#198754'
      }]
    },
    options: { responsive: true, maintainAspectRatio: false }
  });

  new Chart(document.getElementById('paymentMethodChart'), {
    type: 'doughnut',
    data: {
      labels: <?php echo json_encode(array_keys($paymentMethods)); ?>,
      datasets: [{
        data: <?php echo json_encode(array_map(fn($d) => $d['count'], array_values($paymentMethods))); ?>,
        backgroundColor: cpColors.slice(0, <?php echo count($paymentMethods); ?>)
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom' },
        tooltip: {
          callbacks: {
            label: function(ctx) {
              var amounts = <?php echo json_encode(array_map(fn($d) => $d['amount'], array_values($paymentMethods))); ?>;
              return ctx.label + ': ' + ctx.parsed + ' txns (\u20B9' + amounts[ctx.dataIndex].toLocaleString() + ')';
            }
          }
        }
      }
    }
  });

  const progLabels = <?php echo json_encode(array_map(fn($cid) => $courseMap[$cid] ?? 'Unknown', array_keys($courseProgress))); ?>;
  const progData = <?php echo json_encode(array_map(fn($cp) => $cp['total'] > 0 ? round(($cp['completed'] / $cp['total']) * 100) : 0, array_values($courseProgress))); ?>;
  new Chart(document.getElementById('progressReportChart'), {
    type: 'bar',
    data: {
      labels: progLabels,
      datasets: [{
        label: 'Completion %',
        data: progData,
        backgroundColor: '#6f42c1'
      }]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { max: 100 } } }
  });

  new Chart(document.getElementById('tradeCategoryChart'), {
    type: 'doughnut',
    data: {
      labels: <?php echo json_encode(array_keys($tradeCategories)); ?>,
      datasets: [{
        data: <?php echo json_encode(array_values($tradeCategories)); ?>,
        backgroundColor: cpColors.slice(0, <?php echo count($tradeCategories); ?>)
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom' } }
    }
  });

  var tradeNames = <?php echo json_encode(array_column($trades, 'title')); ?>;
  var tradeFees = <?php echo json_encode(array_map(fn($t) => (float)($t['fees'] ?? 0), $trades)); ?>;
  new Chart(document.getElementById('tradeFeeChart'), {
    type: 'bar',
    data: {
      labels: tradeNames,
      datasets: [{
        label: 'Fee (\u20B9)',
        data: tradeFees,
        backgroundColor: cpColors.slice(0, tradeNames.length).concat(cpColors),
        borderRadius: 6,
        maxBarThickness: 40
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      indexAxis: 'y',
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: function(ctx) { return '\u20B9' + ctx.parsed.x.toLocaleString(); }
          }
        }
      },
      scales: {
        x: {
          beginAtZero: true,
          ticks: { callback: function(v) { return '\u20B9' + v.toLocaleString(); } }
        }
      }
    }
  });

  var lbNames = <?php echo json_encode(array_column($leaderboard, 'name')); ?>;
  var lbLessons = <?php echo json_encode(array_column($leaderboard, 'lessons_completed')); ?>;
  new Chart(document.getElementById('leaderboardChart'), {
    type: 'bar',
    data: {
      labels: lbNames,
      datasets: [{
        label: 'Lessons Completed',
        data: lbLessons,
        backgroundColor: lbNames.map(function(_, i) { return cpColors[i % cpColors.length]; }),
        borderRadius: 6,
        maxBarThickness: 50
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
  });

  new Chart(document.getElementById('revenueByCourseChart'), {
    type: 'bar',
    data: {
      labels: <?php echo json_encode($revCourseLabels); ?>,
      datasets: [{
        label: 'Revenue',
        data: <?php echo json_encode($revCourseData); ?>,
        backgroundColor: cpColors.slice(0, <?php echo count($revCourseLabels); ?>),
        borderRadius: 6,
        maxBarThickness: 50
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      indexAxis: 'y',
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: function(ctx) { return '\u20B9' + ctx.parsed.x.toLocaleString(); }
          }
        }
      },
      scales: {
        x: {
          beginAtZero: true,
          ticks: { callback: function(v) { return '\u20B9' + v.toLocaleString(); } }
        }
      }
    }
  });

  new Chart(document.getElementById('revenueDistChart'), {
    type: 'doughnut',
    data: {
      labels: <?php echo json_encode($revCourseLabels); ?>,
      datasets: [{
        data: <?php echo json_encode($revCourseData); ?>,
        backgroundColor: cpColors.slice(0, <?php echo count($revCourseLabels); ?>)
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom' },
        tooltip: {
          callbacks: {
            label: function(ctx) { return ctx.label + ': \u20B9' + ctx.parsed.toLocaleString(); }
          }
        }
      }
    }
  });
});

function exportReportPDF() {
  var content = document.getElementById('reportContent');
  var printWin = window.open('', '_blank');
  printWin.document.write('<!DOCTYPE html><html><head><title>Reports - SafeCore Academy</title>');
  printWin.document.write('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">');
  printWin.document.write('<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">');
  printWin.document.write('<style>body{padding:20px;font-size:12px;}@media print{.no-print{display:none!important;}.tab-pane{display:block!important;opacity:1!important;}.nav-tabs{display:none!important;}canvas{max-height:200px!important;}}</style>');
  printWin.document.write('</head><body>');
  printWin.document.write('<h3 class="mb-3"><i class="fas fa-chart-bar me-2"></i>SafeCore Academy - Analytics Report</h3>');
  printWin.document.write('<p class="text-muted mb-4">Generated on: ' + new Date().toLocaleDateString('en-IN', {day:'numeric',month:'long',year:'numeric'}) + '</p>');
  printWin.document.write('<hr>');

  printWin.document.write('<h5>Student Completion Funnel</h5>');
  printWin.document.write('<table class="table table-bordered table-sm"><tr><th>Enrolled</th><th>Started</th><th>Completed</th><th>Certified</th></tr>');
  printWin.document.write('<tr><td><?php echo $totalEnrolled; ?></td><td><?php echo $totalStarted; ?></td><td><?php echo $totalCompleted; ?></td><td><?php echo $totalCertified; ?></td></tr></table>');

  printWin.document.write('<h5 class="mt-4">Payment Method Summary</h5>');
  printWin.document.write('<table class="table table-bordered table-sm"><tr><th>Method</th><th>Count</th><th>Amount</th></tr>');
  <?php foreach ($paymentMethods as $method => $data): ?>
  printWin.document.write('<tr><td><?php echo $method; ?></td><td><?php echo $data['count']; ?></td><td><?php echo formatCurrency($data['amount']); ?></td></tr>');
  <?php endforeach; ?>
  printWin.document.write('</table>');

  printWin.document.write('<h5 class="mt-4">Course Revenue Breakdown</h5>');
  printWin.document.write('<table class="table table-bordered table-sm"><tr><th>Course</th><th>Revenue</th></tr>');
  <?php foreach ($revenueByCourse as $cid => $amt): ?>
  printWin.document.write('<tr><td><?php echo addslashes($courseMap[$cid] ?? "Unknown"); ?></td><td><?php echo formatCurrency($amt); ?></td></tr>');
  <?php endforeach; ?>
  printWin.document.write('</table>');

  printWin.document.write('<h5 class="mt-4">Top Students Leaderboard</h5>');
  printWin.document.write('<table class="table table-bordered table-sm"><tr><th>Rank</th><th>Name</th><th>Courses</th><th>Lessons</th><th>Exams Passed</th><th>Certificates</th></tr>');
  <?php foreach ($leaderboard as $ts): ?>
  printWin.document.write('<tr><td><?php echo $ts['rank']; ?></td><td><?php echo addslashes($ts['name']); ?></td><td><?php echo $ts['courses_enrolled']; ?></td><td><?php echo $ts['lessons_completed']; ?></td><td><?php echo $ts['exams_passed']; ?></td><td><?php echo $ts['certificates']; ?></td></tr>');
  <?php endforeach; ?>
  printWin.document.write('</table>');

  printWin.document.write('<h5 class="mt-4">Trade Validation Statistics</h5>');
  printWin.document.write('<p>Total Trades: <?php echo $totalTrades; ?> | Active: <?php echo $activeTrades; ?> | Categories: <?php echo count($tradeCategories); ?></p>');

  printWin.document.write('</body></html>');
  printWin.document.close();
  setTimeout(function() { printWin.print(); }, 500);
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
