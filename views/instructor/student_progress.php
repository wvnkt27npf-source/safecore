<?php
global $db, $auth, $lang;
$auth->requireAuth('instructor');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = $lang->get('admin.progress_report');

$myCourses = $db->where('courses', 'instructor_id', $userId);
$selectedCourseId = $_GET['course_id'] ?? '';

$studentsData = [];
$selectedCourse = null;

if ($selectedCourseId) {
    $selectedCourse = $db->getById('courses', $selectedCourseId);
    if ($selectedCourse && $selectedCourse['instructor_id'] === $userId) {
        $enrollments = $db->where('enrollments', 'course_id', $selectedCourseId);

        $modules = $db->where('modules', 'course_id', $selectedCourseId);
        $moduleIds = array_column($modules, 'id');
        $allLessons = [];
        foreach ($moduleIds as $mid) {
            $lessons = $db->where('lessons', 'module_id', $mid);
            $allLessons = array_merge($allLessons, $lessons);
        }
        $totalLessons = count($allLessons);
        $lessonIds = array_column($allLessons, 'id');

        $exams = [];
        foreach ($moduleIds as $mid) {
            $moduleExams = $db->where('exams', 'module_id', $mid);
            $exams = array_merge($exams, $moduleExams);
        }

        foreach ($enrollments as $enrollment) {
            $profiles = $db->where('profiles', 'user_id', $enrollment['user_id']);
            $student = !empty($profiles) ? $profiles[0] : null;
            if (!$student) continue;

            $progress = $db->where('student_progress', 'user_id', $enrollment['user_id']);
            $courseProgress = array_filter($progress, fn($p) => in_array($p['lesson_id'] ?? '', $lessonIds) && ($p['is_completed'] ?? '') === 'true');
            $completedLessons = count($courseProgress);
            $progressPercent = $totalLessons > 0 ? round(($completedLessons / $totalLessons) * 100) : 0;

            $examStatus = '-';
            if (!empty($exams)) {
                $examIds = array_column($exams, 'id');
                $results = $db->where('exam_results', 'user_id', $enrollment['user_id']);
                $courseResults = array_filter($results, fn($r) => in_array($r['exam_id'] ?? '', $examIds));
                if (!empty($courseResults)) {
                    $passed = array_filter($courseResults, fn($r) => ($r['status'] ?? '') === 'passed');
                    $examStatus = !empty($passed) ? $lang->get('exams.pass') : $lang->get('exams.fail');
                } else {
                    $examStatus = $lang->get('exams.not_attempted');
                }
            }

            $studentsData[] = [
                'name' => $student['name'] ?? '',
                'email' => $student['email'] ?? '',
                'enrolled_at' => $enrollment['enrolled_at'] ?? '',
                'progress' => $progressPercent,
                'completed_lessons' => $completedLessons,
                'total_lessons' => $totalLessons,
                'exam_status' => $examStatus,
            ];
        }
    }
}

ob_start();
?>

<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0"><?php echo sanitize($lang->get('admin.progress_report')); ?></h3>
    <?php if (!empty($studentsData)): ?>
      <button class="btn btn-outline-success" onclick="exportCSV()">
        <i class="fas fa-download me-1"></i><?php echo sanitize($lang->get('common.export_csv')); ?>
      </button>
    <?php endif; ?>
  </div>

  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-6">
          <label class="form-label"><?php echo sanitize($lang->get('live_classes.select_course')); ?></label>
          <select name="course_id" class="form-select" onchange="this.form.submit()">
            <option value="">-- <?php echo sanitize($lang->get('common.select')); ?> --</option>
            <?php foreach ($myCourses as $course): ?>
              <?php $cTitle = $course['title']; ?>
              <option value="<?php echo sanitize($course['id']); ?>" <?php echo $selectedCourseId === $course['id'] ? 'selected' : ''; ?>>
                <?php echo sanitize($cTitle); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
    </div>
  </div>

  <?php if (!$selectedCourseId): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center py-5">
        <i class="fas fa-chart-line fa-4x text-muted mb-3"></i>
        <h5 class="text-muted"><?php echo sanitize($lang->get('live_classes.select_course')); ?></h5>
      </div>
    </div>
  <?php elseif (empty($studentsData)): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center py-5">
        <i class="fas fa-users fa-4x text-muted mb-3"></i>
        <h5 class="text-muted"><?php echo sanitize($lang->get('common.no_data')); ?></h5>
      </div>
    </div>
  <?php else: ?>
    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover mb-0" id="progressTable">
          <thead>
            <tr>
              <th><?php echo sanitize($lang->get('auth.name')); ?></th>
              <th><?php echo sanitize($lang->get('auth.email')); ?></th>
              <th><?php echo sanitize($lang->get('common.created_at')); ?></th>
              <th><?php echo sanitize($lang->get('courses.progress')); ?> %</th>
              <th><?php echo sanitize($lang->get('courses.lessons')); ?></th>
              <th><?php echo sanitize($lang->get('exams.results')); ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($studentsData as $s): ?>
              <tr>
                <td class="fw-medium"><?php echo sanitize($s['name']); ?></td>
                <td><?php echo sanitize($s['email']); ?></td>
                <td><?php echo !empty($s['enrolled_at']) ? formatDate($s['enrolled_at']) : '-'; ?></td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1" style="height:6px;">
                      <div class="progress-bar <?php echo $s['progress'] >= 100 ? 'bg-success' : 'bg-primary'; ?>" style="width:<?php echo $s['progress']; ?>%"></div>
                    </div>
                    <small class="fw-medium"><?php echo $s['progress']; ?>%</small>
                  </div>
                </td>
                <td><?php echo $s['completed_lessons']; ?>/<?php echo $s['total_lessons']; ?></td>
                <td>
                  <?php if ($s['exam_status'] === $lang->get('exams.pass')): ?>
                    <span class="badge bg-success"><?php echo sanitize($s['exam_status']); ?></span>
                  <?php elseif ($s['exam_status'] === $lang->get('exams.fail')): ?>
                    <span class="badge bg-danger"><?php echo sanitize($s['exam_status']); ?></span>
                  <?php else: ?>
                    <span class="badge bg-secondary"><?php echo sanitize($s['exam_status']); ?></span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const table = document.getElementById('progressTable');
  if (table && typeof $.fn.DataTable !== 'undefined') {
    $(table).DataTable({
      pageLength: 25,
      order: [[3, 'desc']],
      language: {
        search: '<?php echo $lang->get('common.search'); ?>:',
        lengthMenu: '<?php echo $lang->get('common.showing'); ?> _MENU_ <?php echo $lang->get('common.entries'); ?>',
        info: '<?php echo $lang->get('common.showing'); ?> _START_ - _END_ <?php echo $lang->get('common.of'); ?> _TOTAL_ <?php echo $lang->get('common.entries'); ?>',
        emptyTable: '<?php echo $lang->get('common.no_data'); ?>'
      }
    });
  }
});

function exportCSV() {
  const table = document.getElementById('progressTable');
  if (!table) return;
  const rows = table.querySelectorAll('tr');
  let csv = [];
  rows.forEach(row => {
    const cols = row.querySelectorAll('th, td');
    const rowData = [];
    cols.forEach(col => {
      let text = col.innerText.replace(/"/g, '""');
      rowData.push('"' + text + '"');
    });
    csv.push(rowData.join(','));
  });
  const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = 'student_progress.csv';
  a.click();
  URL.revokeObjectURL(url);
  toastr.success('<?php echo $lang->get('common.success'); ?>');
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/instructor.php';
