<?php
global $db, $auth, $lang;
$auth->requireAuth('instructor');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = $lang->get('admin.manage_courses');

global $wingAcademicLabel, $wingVocationalLabel;

$myCourses = $db->where('courses', 'instructor_id', $userId);
$myCourses = $db->orderBy($myCourses, 'created_at', 'desc');

$allEnrollments = $db->getAll('enrollments');
$allQuestions = $db->getAll('questions');

$totalLessons = 0;
$totalModules = 0;
$totalExams = 0;
$totalStudents = 0;
$courseStudentMap = [];

foreach ($allEnrollments as $en) {
    $cid = $en['course_id'] ?? '';
    if (!isset($courseStudentMap[$cid])) $courseStudentMap[$cid] = 0;
    $courseStudentMap[$cid]++;
}

$questionCountMap = [];
foreach ($allQuestions as $q) {
    $eid = $q['exam_id'] ?? '';
    if (!isset($questionCountMap[$eid])) $questionCountMap[$eid] = 0;
    $questionCountMap[$eid]++;
}

$coursesData = [];
foreach ($myCourses as $course) {
    $modules = $db->where('modules', 'course_id', $course['id']);
    $modules = $db->orderBy($modules, 'order_index', 'asc');
    $moduleData = [];
    $courseLessonCount = 0;
    $courseExamCount = 0;
    foreach ($modules as $module) {
        $lessons = $db->where('lessons', 'module_id', $module['id']);
        $lessons = $db->orderBy($lessons, 'order_index', 'asc');
        $exams = $db->where('exams', 'module_id', $module['id']);
        foreach ($exams as &$ex) {
            $ex['question_count'] = $questionCountMap[$ex['id']] ?? 0;
        }
        unset($ex);
        $module['lessons'] = $lessons;
        $module['exams'] = $exams;
        $courseLessonCount += count($lessons);
        $courseExamCount += count($exams);
        $moduleData[] = $module;
    }
    $course['modules'] = $moduleData;
    $course['lesson_count'] = $courseLessonCount;
    $course['exam_count'] = $courseExamCount;
    $course['student_count'] = $courseStudentMap[$course['id']] ?? 0;
    $totalLessons += $courseLessonCount;
    $totalModules += count($modules);
    $totalExams += $courseExamCount;
    $totalStudents += $course['student_count'];
    $coursesData[] = $course;
}

ob_start();
?>

<style>
.cm-stat-card {
  border: none;
  border-radius: 14px;
  padding: 20px;
  background: var(--bs-body-bg);
  box-shadow: 0 2px 12px rgba(0,0,0,0.06);
  transition: transform 0.2s;
}
.cm-stat-card:hover { transform: translateY(-2px); }
.cm-stat-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
}
.cm-stat-value { font-size: 1.8rem; font-weight: 700; line-height: 1; }
.cm-stat-label { font-size: 0.8rem; color: var(--bs-secondary-color); font-weight: 500; }

.cm-course-card {
  border: none;
  border-radius: 14px;
  box-shadow: 0 2px 12px rgba(0,0,0,0.06);
  overflow: hidden;
  transition: box-shadow 0.2s;
  margin-bottom: 16px;
}
.cm-course-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
.cm-course-header {
  padding: 16px 20px;
  cursor: pointer;
  border-bottom: 1px solid var(--bs-border-color);
  display: flex;
  align-items: center;
  gap: 16px;
}
.cm-course-header:hover { background: var(--bs-tertiary-bg); }
.cm-course-thumb {
  width: 60px;
  height: 60px;
  border-radius: 10px;
  object-fit: cover;
  flex-shrink: 0;
  background: var(--bs-tertiary-bg);
}
.cm-course-thumb-placeholder {
  width: 60px;
  height: 60px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  flex-shrink: 0;
}
.cm-course-info { flex: 1; min-width: 0; }
.cm-course-title { font-weight: 600; font-size: 1.05rem; margin-bottom: 4px; }
.cm-course-meta { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
.cm-course-meta .badge { font-size: 0.7rem; font-weight: 500; }
.cm-chevron { transition: transform 0.3s; color: var(--bs-secondary-color); }
.cm-chevron.open { transform: rotate(180deg); }

.cm-module-card {
  border: 1px solid var(--bs-border-color);
  border-radius: 10px;
  margin-bottom: 10px;
  overflow: hidden;
}
.cm-module-header {
  padding: 12px 16px;
  display: flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  background: var(--bs-tertiary-bg);
}
.cm-module-header:hover { background: var(--bs-secondary-bg); }
.cm-module-num {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  background: var(--bs-primary);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.75rem;
  font-weight: 700;
  flex-shrink: 0;
}
.cm-module-title { font-weight: 600; font-size: 0.95rem; flex: 1; }

.cm-lesson-row {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 16px;
  border-bottom: 1px solid var(--bs-border-color);
  transition: background 0.15s;
}
.cm-lesson-row:last-child { border-bottom: none; }
.cm-lesson-row:hover { background: var(--bs-tertiary-bg); }
.cm-lesson-num {
  width: 24px;
  height: 24px;
  border-radius: 6px;
  background: var(--bs-secondary-bg);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.7rem;
  font-weight: 600;
  flex-shrink: 0;
  color: var(--bs-secondary-color);
}
.cm-lesson-title { flex: 1; font-size: 0.9rem; }
.cm-content-badges { display: flex; gap: 4px; flex-wrap: wrap; }
.cm-content-badges .badge { font-size: 0.65rem; padding: 3px 6px; }

.cm-exam-row {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 16px;
  border-bottom: 1px solid var(--bs-border-color);
}
.cm-exam-row:last-child { border-bottom: none; }
.cm-exam-row:hover { background: var(--bs-tertiary-bg); }

.cm-section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px 16px;
  background: var(--bs-tertiary-bg);
  border-bottom: 1px solid var(--bs-border-color);
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--bs-secondary-color);
}

.cm-search-box {
  max-width: 320px;
  border-radius: 10px;
}
.cm-empty-state {
  padding: 40px 20px;
  text-align: center;
}
.cm-empty-state i { font-size: 3rem; color: var(--bs-secondary-color); margin-bottom: 12px; }
.ql-toolbar.ql-snow { border-radius: 0.375rem 0.375rem 0 0 !important; font-size: 0.82rem; padding: 4px 6px; }
.ql-container.ql-snow { border-radius: 0 0 0.375rem 0.375rem !important; font-size: 0.9rem; }
.ql-editor { min-height: 140px; max-height: 280px; overflow-y: auto; font-family: inherit; }
/* Slide builder mini Quill */
.slide-quill-wrapper { flex: 1 1 0; min-width: 0; }
.slide-quill-wrapper .ql-toolbar.ql-snow { border-radius: 4px 4px 0 0 !important; padding: 2px 4px; font-size: 0.75rem; }
.slide-quill-wrapper .ql-toolbar.ql-snow .ql-formats { margin-right: 4px; }
.slide-quill-wrapper .ql-toolbar.ql-snow button { padding: 1px 3px; width: 22px; height: 20px; }
.slide-quill-wrapper .ql-toolbar.ql-snow .ql-picker-label { padding: 0 4px; font-size: 0.75rem; }
.slide-quill-wrapper .ql-container.ql-snow { border-radius: 0 0 4px 4px !important; font-size: 0.82rem; }
.slide-quill-wrapper .ql-editor { min-height: 90px; max-height: 260px; overflow-y: auto; padding: 6px 8px 6px 14px; font-family: inherit; line-height: 1.5; }
.slide-quill-wrapper .ql-editor.ql-blank::before { font-size: 0.8rem; left: 14px; }
.slide-quill-wrapper .ql-editor ol, .slide-quill-wrapper .ql-editor ul { padding-left: 1.4em; margin: 0.2em 0; }
.slide-quill-wrapper .ql-editor li { padding-left: 0.2em; line-height: 1.55; }
</style>
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>

<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
      <h3 class="fw-bold mb-1"><i class="fas fa-folder-open me-2 text-primary"></i><?php echo sanitize($lang->get('admin.manage_courses')); ?></h3>
      <p class="text-muted mb-0 small">Manage your course content, modules, lessons and exams</p>
    </div>
    <div class="d-flex gap-2">
      <input type="text" class="form-control form-control-sm cm-search-box" id="courseSearch" placeholder="Search courses...">
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
      <div class="cm-stat-card">
        <div class="d-flex align-items-center gap-3">
          <div class="cm-stat-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-book"></i></div>
          <div>
            <div class="cm-stat-value"><?php echo count($coursesData); ?></div>
            <div class="cm-stat-label">Courses</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="cm-stat-card">
        <div class="d-flex align-items-center gap-3">
          <div class="cm-stat-icon bg-success bg-opacity-10 text-success"><i class="fas fa-cubes"></i></div>
          <div>
            <div class="cm-stat-value"><?php echo $totalModules; ?></div>
            <div class="cm-stat-label">Modules</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="cm-stat-card">
        <div class="d-flex align-items-center gap-3">
          <div class="cm-stat-icon bg-info bg-opacity-10 text-info"><i class="fas fa-play-circle"></i></div>
          <div>
            <div class="cm-stat-value"><?php echo $totalLessons; ?></div>
            <div class="cm-stat-label">Lessons</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="cm-stat-card">
        <div class="d-flex align-items-center gap-3">
          <div class="cm-stat-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-user-graduate"></i></div>
          <div>
            <div class="cm-stat-value"><?php echo $totalStudents; ?></div>
            <div class="cm-stat-label">Students</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php if (empty($coursesData)): ?>
    <div class="cm-course-card">
      <div class="cm-empty-state">
        <i class="fas fa-graduation-cap d-block"></i>
        <h5 class="text-muted mb-2">No courses assigned yet</h5>
        <p class="text-muted small">Contact your administrator to assign courses to you.</p>
      </div>
    </div>
  <?php else: ?>
    <div id="coursesList">
      <?php foreach ($coursesData as $ci => $course): ?>
        <div class="cm-course-card" data-course-title="<?php echo strtolower(sanitize($course['title'])); ?>">
          <div class="cm-course-header" data-bs-toggle="collapse" data-bs-target="#course_<?php echo sanitize($course['id']); ?>" aria-expanded="false">
            <?php if (!empty($course['thumbnail_url'])): ?>
              <img src="<?php echo sanitize($course['thumbnail_url']); ?>" alt="" class="cm-course-thumb">
            <?php else: ?>
              <div class="cm-course-thumb-placeholder bg-primary bg-opacity-10 text-primary">
                <i class="fas fa-book-open"></i>
              </div>
            <?php endif; ?>
            <div class="cm-course-info">
              <div class="cm-course-title"><?php echo sanitize($course['title']); ?></div>
              <div class="cm-course-meta">
                <span class="badge bg-primary bg-opacity-10 text-primary"><i class="fas fa-cubes me-1"></i><?php echo count($course['modules']); ?> Modules</span>
                <span class="badge bg-info bg-opacity-10 text-info"><i class="fas fa-play-circle me-1"></i><?php echo $course['lesson_count']; ?> Lessons</span>
                <span class="badge bg-danger bg-opacity-10 text-danger"><i class="fas fa-file-alt me-1"></i><?php echo $course['exam_count']; ?> Exams</span>
                <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-users me-1"></i><?php echo $course['student_count']; ?> Students</span>
                <?php if (!empty($course['wing'])): ?>
                  <span class="badge bg-secondary bg-opacity-10 text-secondary"><?php echo sanitize(($course['wing'] === 'academic') ? $wingAcademicLabel : $wingVocationalLabel); ?></span>
                <?php endif; ?>
                <?php if (!empty($course['mode'])): ?>
                  <span class="badge bg-secondary bg-opacity-10 text-secondary"><?php echo sanitize(ucfirst($course['mode'])); ?></span>
                <?php endif; ?>
                <?php if (!empty($course['venue']) && in_array($course['mode'] ?? '', ['offline', 'hybrid'])): ?>
                  <span class="badge bg-danger bg-opacity-10 text-danger"><i class="fas fa-map-marker-alt me-1"></i><?php echo sanitize($course['venue']); ?></span>
                <?php endif; ?>
                <?php if (!empty($course['fees']) && $course['fees'] !== '0'): ?>
                  <span class="badge bg-warning bg-opacity-10 text-warning"><i class="fas fa-rupee-sign me-1"></i><?php echo sanitize($course['fees']); ?></span>
                <?php endif; ?>
              </div>
            </div>
            <i class="fas fa-chevron-down cm-chevron"></i>
          </div>

          <div id="course_<?php echo sanitize($course['id']); ?>" class="collapse">
            <div class="p-3">
              <?php if (!empty($course['description'])): ?>
                <p class="text-muted small mb-3"><?php echo sanitize(mb_substr($course['description'], 0, 200)); ?><?php echo mb_strlen($course['description']) > 200 ? '...' : ''; ?></p>
              <?php endif; ?>

              <div class="d-flex justify-content-end mb-3">
                <button class="btn btn-sm btn-primary" onclick="openModuleModal('<?php echo sanitize($course['id']); ?>')">
                  <i class="fas fa-plus me-1"></i>Add Module
                </button>
              </div>

              <?php if (empty($course['modules'])): ?>
                <div class="cm-empty-state py-4">
                  <i class="fas fa-cubes d-block" style="font-size:2rem;"></i>
                  <p class="text-muted mb-2">No modules yet</p>
                  <button class="btn btn-sm btn-outline-primary" onclick="openModuleModal('<?php echo sanitize($course['id']); ?>')">
                    <i class="fas fa-plus me-1"></i>Add First Module
                  </button>
                </div>
              <?php else: ?>
                <?php foreach ($course['modules'] as $mi => $module): ?>
                  <div class="cm-module-card" id="module_card_<?php echo sanitize($module['id']); ?>">
                    <div class="cm-module-header" data-bs-toggle="collapse" data-bs-target="#module_<?php echo sanitize($module['id']); ?>">
                      <div class="cm-module-num"><?php echo $mi + 1; ?></div>
                      <div class="cm-module-title">
                        <?php echo sanitize($module['title']); ?>
                        <?php if (($module['is_locked_by_default'] ?? '') === 'true'): ?>
                          <i class="fas fa-lock text-warning ms-1" style="font-size:0.75rem;" title="Locked"></i>
                        <?php endif; ?>
                      </div>
                      <span class="badge bg-info bg-opacity-10 text-info" style="font-size:0.7rem;"><?php echo count($module['lessons']); ?> Lessons</span>
                      <span class="badge bg-danger bg-opacity-10 text-danger" style="font-size:0.7rem;"><?php echo count($module['exams']); ?> Exams</span>
                      <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-outline-primary py-0 px-1" onclick="event.stopPropagation();editModule('<?php echo sanitize($module['id']); ?>', '<?php echo sanitize($course['id']); ?>')" title="Edit">
                          <i class="fas fa-edit" style="font-size:0.75rem;"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger py-0 px-1" onclick="event.stopPropagation();deleteModule('<?php echo sanitize($module['id']); ?>')" title="Delete">
                          <i class="fas fa-trash" style="font-size:0.75rem;"></i>
                        </button>
                      </div>
                    </div>

                    <div id="module_<?php echo sanitize($module['id']); ?>" class="collapse">
                      <div class="cm-section-header">
                        <span><i class="fas fa-play-circle me-1"></i>Lessons</span>
                        <button class="btn btn-sm btn-success py-0 px-2" onclick="openLessonModal('<?php echo sanitize($module['id']); ?>', '<?php echo sanitize($course['id']); ?>')" style="font-size:0.75rem;">
                          <i class="fas fa-plus me-1"></i>Add Lesson
                        </button>
                      </div>

                      <?php if (empty($module['lessons'])): ?>
                        <div class="text-center py-3 text-muted small">
                          <i class="fas fa-file-video me-1"></i>No lessons yet. Click "Add Lesson" to get started.
                        </div>
                      <?php else: ?>
                        <?php foreach ($module['lessons'] as $li => $lesson): ?>
                          <div class="cm-lesson-row">
                            <div class="cm-lesson-num"><?php echo ($lesson['order_index'] ?? $li + 1); ?></div>
                            <div class="cm-lesson-title"><?php echo sanitize($lesson['title']); ?></div>
                            <div class="cm-content-badges">
                              <?php if (!empty($lesson['video_url'])): ?>
                                <?php if (str_starts_with($lesson['video_url'], '/uploads/')): ?>
                                  <span class="badge bg-success"><i class="fas fa-video me-1"></i>Video</span>
                                <?php else: ?>
                                  <span class="badge bg-primary"><i class="fas fa-play me-1"></i><?php echo sanitize(ucfirst($lesson['video_type'] ?? 'Video')); ?></span>
                                <?php endif; ?>
                              <?php endif; ?>
                              <?php if (!empty($lesson['pdf_url'])): ?>
                                <span class="badge bg-danger"><i class="fas fa-file-pdf me-1"></i>PDF</span>
                              <?php endif; ?>
                              <?php if (!empty($lesson['ppt_url'])): ?>
                                <span class="badge" style="background:#e67e22;"><i class="fas fa-file-powerpoint me-1"></i>PPT</span>
                              <?php elseif (file_exists(BASE_PATH . '/uploads/ppt_data/' . $lesson['id'] . '_builder.json')): ?>
                                <span class="badge" style="background:#8e44ad;"><i class="fas fa-film me-1"></i>Builder</span>
                              <?php endif; ?>
                              <?php if (!empty($lesson['duration_minutes']) && $lesson['duration_minutes'] !== '0'): ?>
                                <span class="badge bg-secondary"><?php echo sanitize($lesson['duration_minutes']); ?> min</span>
                              <?php endif; ?>
                            </div>
                            <div class="d-flex gap-1">
                              <?php if (!empty($lesson['ppt_url'])): ?>
                                <button class="btn btn-sm py-0 px-1" onclick="openLanguageModal('<?php echo sanitize($lesson['id']); ?>', '<?php echo sanitize($lesson['title']); ?>', 'ppt')" title="PPT Languages" style="font-size:0.7rem;background:#e67e22;color:#fff;border:none;">
                                  <i class="fas fa-file-powerpoint me-1"></i><i class="fas fa-language"></i>
                                </button>
                              <?php endif; ?>
                              <?php if (file_exists(BASE_PATH . '/uploads/ppt_data/' . $lesson['id'] . '_builder.json')): ?>
                                <button class="btn btn-sm py-0 px-1" onclick="openLanguageModal('<?php echo sanitize($lesson['id']); ?>', '<?php echo sanitize($lesson['title']); ?>', 'builder')" title="Slide Builder Languages" style="font-size:0.7rem;background:#8e44ad;color:#fff;border:none;">
                                  <i class="fas fa-film me-1"></i><i class="fas fa-language"></i>
                                </button>
                              <?php endif; ?>
                              <button class="btn btn-sm btn-outline-primary py-0 px-1" onclick="editLesson('<?php echo sanitize($lesson['id']); ?>', '<?php echo sanitize($module['id']); ?>', '<?php echo sanitize($course['id']); ?>')" title="Edit" style="font-size:0.7rem;">
                                <i class="fas fa-edit"></i>
                              </button>
                              <button class="btn btn-sm btn-outline-danger py-0 px-1" onclick="deleteLesson('<?php echo sanitize($lesson['id']); ?>')" title="Delete" style="font-size:0.7rem;">
                                <i class="fas fa-trash"></i>
                              </button>
                            </div>
                          </div>
                        <?php endforeach; ?>
                      <?php endif; ?>

                      <div class="cm-section-header">
                        <span><i class="fas fa-file-alt me-1"></i>Exams</span>
                        <button class="btn btn-sm btn-warning py-0 px-2 text-dark" onclick="openExamModal('<?php echo sanitize($module['id']); ?>', '<?php echo sanitize($course['id']); ?>')" style="font-size:0.75rem;">
                          <i class="fas fa-plus me-1"></i>Add Exam
                        </button>
                      </div>

                      <?php if (empty($module['exams'])): ?>
                        <div class="text-center py-3 text-muted small">
                          <i class="fas fa-clipboard-list me-1"></i>No exams yet. Click "Add Exam" to create one.
                        </div>
                      <?php else: ?>
                        <?php foreach ($module['exams'] as $exam): ?>
                          <div class="cm-exam-row">
                            <div class="cm-lesson-num"><i class="fas fa-file-alt" style="font-size:0.65rem;"></i></div>
                            <div class="cm-lesson-title">
                              <?php echo sanitize($exam['title']); ?>
                              <?php if (($exam['is_active'] ?? 'true') !== 'true'): ?>
                                <span class="badge bg-secondary ms-1" style="font-size:0.6rem;">Inactive</span>
                              <?php endif; ?>
                            </div>
                            <div class="cm-content-badges">
                              <span class="badge bg-info"><?php echo sanitize($exam['total_marks'] ?? '100'); ?> marks</span>
                              <span class="badge bg-success">Pass: <?php echo sanitize($exam['pass_marks'] ?? '40'); ?></span>
                              <span class="badge bg-secondary"><?php echo sanitize($exam['duration_minutes'] ?? '30'); ?> min</span>
                              <span class="badge bg-primary"><?php echo $exam['question_count']; ?> Q</span>
                            </div>
                            <div class="d-flex gap-1">
                              <button class="btn btn-sm btn-outline-info py-0 px-1" onclick="viewQuestionsInstructor('<?php echo sanitize($exam['id']); ?>')" title="Question Bank" style="font-size:0.7rem;">
                                <i class="fas fa-list-ol"></i>
                              </button>
                              <button class="btn btn-sm btn-outline-success py-0 px-1" onclick="viewAttemptsInstructor('<?php echo sanitize($exam['id']); ?>', '<?php echo sanitize($exam['title']); ?>')" title="Student Attempts" style="font-size:0.7rem;">
                                <i class="fas fa-users"></i>
                              </button>
                              <button class="btn btn-sm btn-outline-primary py-0 px-1" onclick="editExam('<?php echo sanitize($exam['id']); ?>', '<?php echo sanitize($module['id']); ?>', '<?php echo sanitize($course['id']); ?>')" title="Edit" style="font-size:0.7rem;">
                                <i class="fas fa-edit"></i>
                              </button>
                              <button class="btn btn-sm btn-outline-danger py-0 px-1" onclick="deleteExam('<?php echo sanitize($exam['id']); ?>')" title="Delete" style="font-size:0.7rem;">
                                <i class="fas fa-trash"></i>
                              </button>
                            </div>
                          </div>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- Module Modal -->
<div class="modal fade" id="moduleModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="moduleModalTitle"><i class="fas fa-cubes me-2"></i>Add Module</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="moduleForm">
          <?php echo csrf_field(); ?>
          <input type="hidden" id="module_id" name="module_id">
          <input type="hidden" id="module_course_id" name="course_id">
          <div class="mb-3">
            <label class="form-label fw-medium">Module Title</label>
            <input type="text" class="form-control" id="module_title" name="title" required placeholder="Enter module title">
          </div>
          <div class="mb-3">
            <label class="form-label fw-medium">Description</label>
            <textarea class="form-control" id="module_description" name="description" rows="3" placeholder="Brief description of this module"></textarea>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label fw-medium">Order</label>
              <input type="number" class="form-control" id="module_order" name="order_index" value="0" min="0">
            </div>
            <div class="col-md-6 mb-3">
              <div class="form-check mt-4">
                <input class="form-check-input" type="checkbox" id="module_locked" name="is_locked_by_default">
                <label class="form-check-label" for="module_locked">
                  <i class="fas fa-lock me-1 text-warning"></i> Locked by default
                </label>
              </div>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="saveModuleBtn" onclick="saveModule()"><i class="fas fa-save me-1"></i>Save Module</button>
      </div>
    </div>
  </div>
</div>

<!-- Lesson Modal -->
<div class="modal fade" id="lessonModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="lessonModalTitle"><i class="fas fa-play-circle me-2"></i>Add Lesson</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="lessonForm" enctype="multipart/form-data">
          <?php echo csrf_field(); ?>
          <input type="hidden" id="lesson_id" name="lesson_id">
          <input type="hidden" id="lesson_module_id" name="module_id">
          <input type="hidden" id="lesson_course_id" name="course_id">

          <div class="row">
            <div class="col-md-8 mb-3">
              <label class="form-label fw-medium">Lesson Title</label>
              <input type="text" class="form-control" id="lesson_title" name="title" required placeholder="Enter lesson title">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-medium">Order</label>
              <input type="number" class="form-control" id="lesson_order" name="order_index" value="0" min="0">
            </div>
          </div>

          <div class="card border mb-3">
            <div class="card-header py-2 bg-transparent">
              <h6 class="mb-0 small fw-semibold"><i class="fas fa-video me-1 text-primary"></i>Video Content</h6>
            </div>
            <div class="card-body">
              <div class="btn-group w-100 mb-2" role="group">
                <input type="radio" class="btn-check" name="video_source_type" id="videoSourceUrl" value="url" checked>
                <label class="btn btn-outline-primary btn-sm" for="videoSourceUrl"><i class="fas fa-link me-1"></i>Video URL</label>
                <input type="radio" class="btn-check" name="video_source_type" id="videoSourceUpload" value="upload">
                <label class="btn btn-outline-primary btn-sm" for="videoSourceUpload"><i class="fas fa-upload me-1"></i>Upload Video</label>
                <input type="radio" class="btn-check" name="video_source_type" id="videoSourceBuilder" value="builder">
                <label class="btn btn-outline-success btn-sm" for="videoSourceBuilder"><i class="fas fa-magic me-1"></i>Video Builder</label>
              </div>
              <div id="videoUrlSection">
                <input type="url" class="form-control" id="lesson_video_url" name="video_url" placeholder="https://youtube.com/watch?v=... or direct MP4 link">
              </div>
              <div id="videoUploadSection" style="display:none;">
                <input type="file" class="form-control" id="lesson_video_file" name="video_file" accept="video/mp4,video/webm,video/ogg">
                <small class="text-muted">Supported: MP4, WebM, OGG</small>
                <div id="videoFilePreview" class="mt-2" style="display:none;">
                  <video id="videoPreviewPlayer" controls style="width:100%;max-height:180px;border-radius:8px;background:#000;" preload="metadata">
                    <source id="videoPreviewSource" src="" type="video/mp4">
                  </video>
                  <small class="text-success d-block mt-1"><i class="fas fa-check-circle me-1"></i><span id="videoPreviewName"></span></small>
                </div>
                <div id="existingVideoFile" class="mt-1" style="display:none;">
                  <video id="existingVideoPreview" controls style="width:100%;max-height:180px;border-radius:8px;background:#000;" preload="metadata">
                    <source id="existingVideoSource" src="" type="video/mp4">
                  </video>
                  <small class="text-success d-block mt-1"><i class="fas fa-check-circle me-1"></i>Uploaded: <span id="existingVideoName"></span></small>
                </div>
              </div>
              <div id="videoBuilderSection" style="display:none;">
                <div class="border rounded p-3 bg-light">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-semibold small"><i class="fas fa-layer-group me-1 text-success"></i>Slide Builder</span>
                    <button type="button" class="btn btn-sm btn-success" onclick="addBuilderSlide()"><i class="fas fa-plus me-1"></i>Add Slide</button>
                  </div>
                  <p class="text-muted small mb-2">Add slides step by step. Title will be displayed on screen, Description will be narrated (spoken via TTS).</p>
                  <div id="builderSlidesContainer"></div>
                  <div id="builderNoSlides" class="text-center py-3 text-muted">
                    <i class="fas fa-film fa-2x mb-2 d-block"></i>
                    <span class="small">No slides yet. Click "Add Slide" to start building your video.</span>
                  </div>
                  <div id="builderActions" style="display:none;" class="mt-2">
                    <small class="text-muted"><i class="fas fa-info-circle me-1"></i>Slides will be saved when you save the lesson. Use the <i class="fas fa-language"></i> button on the lesson card to manage languages and generate videos.</small>
                  </div>
                </div>
              </div>
              <div class="row mt-2" id="videoMetaRow">
                <div class="col-md-6">
                  <label class="form-label small">Video Type</label>
                  <select class="form-select form-select-sm" id="lesson_video_type" name="video_type">
                    <option value="">Auto-detect</option>
                    <option value="youtube">YouTube</option>
                    <option value="vimeo">Vimeo</option>
                    <option value="mp4">MP4</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label small">Duration (min)</label>
                  <input type="number" class="form-control form-control-sm" id="lesson_duration" name="duration_minutes" value="0" min="0">
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-12 mb-3">
              <div class="card border">
                <div class="card-header py-1 bg-transparent">
                  <ul class="nav nav-tabs card-header-tabs" id="studyMaterialTabs">
                    <li class="nav-item">
                      <a class="nav-link active small py-1 px-2" id="tab-pdf" href="#" onclick="switchStudyTab('pdf');return false;"><i class="fas fa-file-pdf me-1 text-danger"></i>Upload PDF</a>
                    </li>
                    <li class="nav-item">
                      <a class="nav-link small py-1 px-2" id="tab-richtext" href="#" onclick="switchStudyTab('richtext');return false;"><i class="fas fa-align-left me-1 text-primary"></i>Rich Text</a>
                    </li>
                  </ul>
                </div>
                <div class="card-body py-2">
                  <div id="studyPdfPanel">
                    <input type="file" class="form-control form-control-sm" id="lesson_pdf_file" name="pdf_file" accept="application/pdf">
                    <small class="text-muted">Max 10MB. Upload a PDF to show in the course viewer.</small>
                    <div id="existingPdfFile" class="mt-1" style="display:none;">
                      <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i><span id="existingPdfName"></span></span>
                      <button type="button" class="btn btn-sm btn-outline-danger ms-1 py-0 px-1" onclick="removePdf()" style="font-size:0.7rem;"><i class="fas fa-times"></i></button>
                    </div>
                    <input type="hidden" id="lesson_pdf_url" name="pdf_url" value="">
                  </div>
                  <div id="studyRichTextPanel" style="display:none;">
                    <div id="studyRichTextStatus" class="small text-muted mb-1" style="display:none;"></div>
                    <div id="quillEditor" style="min-height:160px;max-height:340px;overflow-y:auto;font-size:0.93rem;"></div>
                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle me-1"></i>Paste content from Word or Google Docs — formatting is preserved. Students can translate it to any language in-place.</small>
                    <div id="existingRichText" class="mt-1" style="display:none;">
                      <span class="badge bg-primary"><i class="fas fa-check-circle me-1"></i>Rich text content saved</span>
                      <button type="button" class="btn btn-sm btn-outline-danger ms-1 py-0 px-1" onclick="clearRichText()" style="font-size:0.7rem;"><i class="fas fa-times"></i> Clear</button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-md-12 mb-3">
              <div class="card border h-100">
                <div class="card-header py-2 bg-transparent">
                  <h6 class="mb-0 small fw-semibold"><i class="fas fa-file-powerpoint me-1" style="color:#e67e22;"></i>PPT Presentation</h6>
                </div>
                <div class="card-body">
                  <input type="file" class="form-control form-control-sm" id="lesson_ppt_file" name="ppt_file" accept=".pptx">
                  <small class="text-muted">PPTX only. Slides will be auto-processed.</small>
                  <div id="existingPptFile" class="mt-1" style="display:none;">
                    <span class="badge bg-warning text-dark"><i class="fas fa-check-circle me-1"></i><span id="existingPptName"></span></span>
                    <button type="button" class="btn btn-sm btn-outline-danger ms-1 py-0 px-1" onclick="removePpt()" style="font-size:0.7rem;"><i class="fas fa-times"></i></button>
                  </div>
                  <input type="hidden" id="lesson_ppt_url" name="ppt_url" value="">
                </div>
              </div>
            </div>
          </div>
        </form>
        <div id="lessonUploadProgress" style="display:none;" class="mt-3">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <small class="text-muted fw-semibold" id="lessonUploadProgressLabel"><i class="fas fa-cloud-upload-alt me-1"></i>Uploading...</small>
            <small class="text-primary fw-bold" id="lessonUploadProgressPct">0%</small>
          </div>
          <div class="progress" style="height:10px;border-radius:6px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="lessonUploadProgressBar" role="progressbar" style="width:0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="saveLessonBtn" onclick="saveLesson()"><i class="fas fa-save me-1"></i>Save Lesson</button>
      </div>
    </div>
  </div>
</div>

<!-- Questions Panel -->
<div id="instrQuestionsPanel" class="card border-0 shadow-sm mb-4" style="display:none;">
  <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
    <h5 class="mb-0"><i class="fas fa-question-circle me-2"></i>Question Bank — <span id="instrQuestionsExamTitle"></span></h5>
    <div class="d-flex gap-2">
      <button class="btn btn-sm btn-primary" onclick="addInstructorQuestion(instrCurrentExamId)"><i class="fas fa-plus me-1"></i>Add Question</button>
      <button class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('instrQuestionsPanel').style.display='none'"><i class="fas fa-times me-1"></i>Close</button>
    </div>
  </div>
  <div class="card-body">
    <div id="instrQuestionsList"></div>
  </div>
</div>

<!-- Exam Modal -->
<div class="modal fade" id="examModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="examModalTitle"><i class="fas fa-file-alt me-2"></i>Add Exam</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="examForm">
          <?php echo csrf_field(); ?>
          <input type="hidden" id="exam_id" name="exam_id">
          <input type="hidden" id="exam_module_id" name="module_id">
          <input type="hidden" id="exam_course_id" name="course_id">
          <div class="mb-3">
            <label class="form-label fw-medium">Exam Title</label>
            <input type="text" class="form-control" id="exam_title" name="title" required placeholder="Enter exam title">
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label fw-medium">Total Marks</label>
              <input type="number" class="form-control" id="exam_total_marks" name="total_marks" value="100" min="1">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label fw-medium">Pass Marks</label>
              <input type="number" class="form-control" id="exam_pass_marks" name="pass_marks" value="40" min="0">
            </div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label fw-medium">Duration (minutes)</label>
              <input type="number" class="form-control" id="exam_duration" name="duration_minutes" value="30" min="1">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label fw-medium">Questions Per Exam</label>
              <input type="number" class="form-control" id="exam_questions_per" name="questions_per_exam" value="0" min="0">
              <small class="text-muted">0 = all questions</small>
            </div>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="exam_active" name="is_active" checked>
            <label class="form-check-label" for="exam_active">Active</label>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="saveExamBtn" onclick="saveExam()"><i class="fas fa-save me-1"></i>Save Exam</button>
      </div>
    </div>
  </div>
</div>

<!-- Question Modal -->
<div class="modal fade" id="instrQuestionModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="instrQuestionModalTitle"><i class="fas fa-question-circle me-2"></i>Add Question</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="instrQuestionForm">
          <?php echo csrf_field(); ?>
          <input type="hidden" id="instr_question_action" name="action" value="add-question">
          <input type="hidden" id="instr_question_id" name="id">
          <input type="hidden" id="instr_question_exam_id" name="exam_id">
          <div class="mb-3">
            <label class="form-label fw-medium">Question</label>
            <textarea class="form-control" id="instr_question_text" name="question_text" rows="3" required placeholder="Enter question text"></textarea>
          </div>
          <div class="row g-3">
            <div class="col-md-6 mb-3">
              <label class="form-label fw-medium">Option A</label>
              <input type="text" class="form-control" id="instr_option_a" name="option_a" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label fw-medium">Option B</label>
              <input type="text" class="form-control" id="instr_option_b" name="option_b" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label fw-medium">Option C</label>
              <input type="text" class="form-control" id="instr_option_c" name="option_c" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label fw-medium">Option D</label>
              <input type="text" class="form-control" id="instr_option_d" name="option_d" required>
            </div>
          </div>
          <div class="row g-3">
            <div class="col-md-6 mb-3">
              <label class="form-label fw-medium">Correct Option</label>
              <select class="form-select" id="instr_correct_option" name="correct_option" required>
                <option value="A">A</option>
                <option value="B">B</option>
                <option value="C">C</option>
                <option value="D">D</option>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label fw-medium">Marks</label>
              <input type="number" class="form-control" id="instr_question_marks" name="marks" value="1" min="1" required>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" onclick="saveInstructorQuestion()"><i class="fas fa-save me-1"></i>Save Question</button>
      </div>
    </div>
  </div>
</div>

<!-- Attempts Modal -->
<div class="modal fade" id="instrAttemptsModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-users me-2"></i>Student Attempts — <span id="instrAttemptsExamTitle"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-info small py-2">
          <i class="fas fa-info-circle me-1"></i> Max 3 attempts allowed per student. Use Reset to clear all attempts for a student.
        </div>
        <div id="instrAttemptsList">
          <div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Proctor Modal -->
<div class="modal fade" id="instrProctorModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title"><i class="fas fa-shield-alt me-2"></i>Proctoring Data — <span id="instrProctorStudentName"></span></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="instrProctorSummary" class="row g-3 mb-4"></div>
        <ul class="nav nav-tabs mb-3" id="instrProctorTabs">
          <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#instrProctorCaptures"><i class="fas fa-camera me-1"></i>Webcam Captures</a></li>
          <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#instrProctorViolations"><i class="fas fa-exclamation-triangle me-1"></i>Violations</a></li>
        </ul>
        <div class="tab-content">
          <div class="tab-pane fade show active" id="instrProctorCaptures">
            <div id="instrProctorCaptureGrid" class="row g-2"></div>
          </div>
          <div class="tab-pane fade" id="instrProctorViolations">
            <div id="instrProctorViolationList"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Language Modal -->
<div class="modal fade" id="languageModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="langModalTitle"><i class="fas fa-language me-2"></i>Manage Languages</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted small mb-3" id="langModalDesc">Select languages to pre-generate audio. Students will only see languages marked as "Ready".</p>
        <div id="langGrid"></div>
        <div id="langGenerateProgress" style="display:none;" class="mt-3">
          <div id="langProgressList"></div>
          <small class="text-muted" id="langProgressText">Generating...</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary" id="langGenerateBtn"><i class="fas fa-cogs me-1"></i>Generate Selected</button>
      </div>
    </div>
  </div>
</div>

<script>
var modulesData = <?php echo json_encode(array_reduce($coursesData, function($carry, $course) {
    foreach ($course['modules'] as $m) {
        $carry[$m['id']] = $m;
    }
    return $carry;
}, [])); ?>;

var lessonsData = <?php echo json_encode(array_reduce($coursesData, function($carry, $course) {
    foreach ($course['modules'] as $m) {
        foreach ($m['lessons'] as $l) {
            $carry[$l['id']] = $l;
        }
    }
    return $carry;
}, [])); ?>;

var examsData = <?php echo json_encode(array_reduce($coursesData, function($carry, $course) {
    foreach ($course['modules'] as $m) {
        foreach ($m['exams'] as $e) {
            $carry[$e['id']] = $e;
        }
    }
    return $carry;
}, [])); ?>;

document.getElementById('courseSearch').addEventListener('input', function() {
  var q = this.value.toLowerCase();
  document.querySelectorAll('.cm-course-card').forEach(function(card) {
    var title = card.dataset.courseTitle || '';
    card.style.display = (!q || title.indexOf(q) !== -1) ? '' : 'none';
  });
});

document.querySelectorAll('.cm-course-header').forEach(function(h) {
  h.addEventListener('click', function() {
    var chevron = this.querySelector('.cm-chevron');
    if (chevron) {
      setTimeout(function() {
        var target = h.getAttribute('data-bs-target');
        var el = document.querySelector(target);
        chevron.classList.toggle('open', el && el.classList.contains('show'));
      }, 350);
    }
  });
});

function openModuleModal(courseId) {
  document.getElementById('moduleModalTitle').innerHTML = '<i class="fas fa-cubes me-2"></i>Add Module';
  document.getElementById('moduleForm').reset();
  document.getElementById('module_id').value = '';
  document.getElementById('module_course_id').value = courseId;
  new bootstrap.Modal(document.getElementById('moduleModal')).show();
}

function editModule(moduleId, courseId) {
  var m = modulesData[moduleId];
  if (!m) return;
  document.getElementById('moduleModalTitle').innerHTML = '<i class="fas fa-cubes me-2"></i>Edit Module';
  document.getElementById('module_id').value = moduleId;
  document.getElementById('module_course_id').value = courseId;
  document.getElementById('module_title').value = m.title || '';
  document.getElementById('module_description').value = m.description || '';
  document.getElementById('module_order').value = m.order_index || '0';
  document.getElementById('module_locked').checked = m.is_locked_by_default === 'true';
  new bootstrap.Modal(document.getElementById('moduleModal')).show();
}

function saveModule() {
  var form = document.getElementById('moduleForm');
  if (!form.checkValidity()) { form.classList.add('was-validated'); return; }
  var btn = document.getElementById('saveModuleBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';
  var data = {
    action: document.getElementById('module_id').value ? 'update_module' : 'add_module',
    id: document.getElementById('module_id').value,
    course_id: document.getElementById('module_course_id').value,
    title: document.getElementById('module_title').value,
    description: document.getElementById('module_description').value,
    order_index: document.getElementById('module_order').value,
    is_locked_by_default: document.getElementById('module_locked').checked ? 'true' : 'false'
  };
  SafeCore.ajaxRequest('/api/courses', { method: 'POST', body: JSON.stringify(data) })
    .then(function(res) {
      if (res.success) {
        toastr.success(res.message || 'Saved successfully');
        setTimeout(function() { location.reload(); }, 600);
      } else {
        toastr.error(res.message || 'Failed to save');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save me-1"></i>Save Module';
      }
    }).catch(function() {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-save me-1"></i>Save Module';
    });
}

function deleteModule(moduleId) {
  SafeCore.confirmDelete('Are you sure you want to delete this module and all its lessons?', function() {
    SafeCore.ajaxRequest('/api/courses', {
      method: 'POST',
      body: JSON.stringify({ action: 'delete_module', id: moduleId })
    }).then(function(res) {
      if (res.success) {
        toastr.success(res.message || 'Deleted successfully');
        var card = document.getElementById('module_card_' + moduleId);
        if (card) card.remove();
      } else {
        toastr.error(res.message || 'Failed to delete');
      }
    });
  });
}

function openLessonModal(moduleId, courseId) {
  document.getElementById('lessonModalTitle').innerHTML = '<i class="fas fa-play-circle me-2"></i>Add Lesson';
  document.getElementById('lessonForm').reset();
  document.getElementById('lesson_id').value = '';
  document.getElementById('lesson_module_id').value = moduleId;
  document.getElementById('lesson_course_id').value = courseId;
  document.getElementById('videoSourceUrl').checked = true;
  document.getElementById('videoUrlSection').style.display = 'block';
  document.getElementById('videoUploadSection').style.display = 'none';
  document.getElementById('existingVideoFile').style.display = 'none';
  document.getElementById('videoFilePreview').style.display = 'none';
  document.getElementById('videoPreviewSource').src = '';
  document.getElementById('videoPreviewPlayer').load();
  document.getElementById('existingPdfFile').style.display = 'none';
  document.getElementById('lesson_pdf_url').value = '';
  document.getElementById('lesson_ppt_url').value = '';
  document.getElementById('existingPptFile').style.display = 'none';
  document.getElementById('lesson_ppt_file').value = '';
  document.getElementById('videoBuilderSection').style.display = 'none';
  document.getElementById('videoMetaRow').style.display = '';
  resetBuilderSlides();
  resetStudyMaterial();
  var btn = document.getElementById('saveLessonBtn');
  btn.disabled = false;
  btn.innerHTML = '<i class="fas fa-save me-1"></i>Save Lesson';
  new bootstrap.Modal(document.getElementById('lessonModal')).show();
}

document.querySelectorAll('input[name="video_source_type"]').forEach(function(radio) {
  radio.addEventListener('change', function() {
    document.getElementById('videoUrlSection').style.display = this.value === 'url' ? 'block' : 'none';
    document.getElementById('videoUploadSection').style.display = this.value === 'upload' ? 'block' : 'none';
    document.getElementById('videoBuilderSection').style.display = this.value === 'builder' ? 'block' : 'none';
    document.getElementById('videoMetaRow').style.display = this.value === 'builder' ? 'none' : '';
  });
});

document.getElementById('lesson_video_file').addEventListener('change', function() {
  var file = this.files[0];
  var previewBox = document.getElementById('videoFilePreview');
  var previewPlayer = document.getElementById('videoPreviewPlayer');
  var previewSource = document.getElementById('videoPreviewSource');
  var previewName = document.getElementById('videoPreviewName');
  if (file) {
    var url = URL.createObjectURL(file);
    previewSource.src = url;
    previewSource.type = file.type;
    previewPlayer.load();
    previewName.textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(1) + ' MB)';
    previewBox.style.display = 'block';
    document.getElementById('existingVideoFile').style.display = 'none';
  } else {
    previewBox.style.display = 'none';
  }
});

function removePdf() {
  document.getElementById('lesson_pdf_url').value = '';
  document.getElementById('existingPdfFile').style.display = 'none';
}

function removePpt() {
  document.getElementById('lesson_ppt_url').value = '';
  document.getElementById('existingPptFile').style.display = 'none';
}

var studyQuill = null;
var activeStudyTab = 'pdf';
var studyRichTextReady = false;

function switchStudyTab(tab, fromLoad) {
  activeStudyTab = tab;
  document.getElementById('tab-pdf').classList.toggle('active', tab === 'pdf');
  document.getElementById('tab-richtext').classList.toggle('active', tab === 'richtext');
  document.getElementById('studyPdfPanel').style.display = tab === 'pdf' ? '' : 'none';
  document.getElementById('studyRichTextPanel').style.display = tab === 'richtext' ? '' : 'none';
  if (tab === 'richtext') {
    if (!studyQuill) initStudyEditor();
    studyRichTextReady = true;
  }
}

function initStudyEditor() {
  if (studyQuill) return;
  studyQuill = new Quill('#quillEditor', {
    theme: 'snow',
    modules: {
      toolbar: [
        [{ 'header': [1, 2, 3, 4, false] }],
        ['bold', 'italic', 'underline', 'strike'],
        [{ 'color': [] }, { 'background': [] }],
        [{ 'align': [] }],
        [{ 'list': 'ordered' }, { 'list': 'bullet' }],
        ['blockquote', 'code-block'],
        ['link'],
        ['clean']
      ]
    },
    placeholder: 'Paste your Word/Google Docs content here, or type directly...'
  });
}

function clearRichText() {
  if (studyQuill) studyQuill.root.innerHTML = '';
  document.getElementById('existingRichText').style.display = 'none';
  studyRichTextReady = true;
}

function resetStudyMaterial() {
  activeStudyTab = 'pdf';
  studyRichTextReady = false;
  document.getElementById('tab-pdf').classList.add('active');
  document.getElementById('tab-richtext').classList.remove('active');
  document.getElementById('studyPdfPanel').style.display = '';
  document.getElementById('studyRichTextPanel').style.display = 'none';
  if (studyQuill) studyQuill.root.innerHTML = '';
  document.getElementById('existingRichText').style.display = 'none';
  document.getElementById('studyRichTextStatus').style.display = 'none';
}

function loadStudyRichText(lessonId) {
  fetch('/api/study_content?action=get&lesson_id=' + encodeURIComponent(lessonId))
    .then(function(r) { return r.json(); })
    .then(function(res) {
      if (res.success && res.html && res.html.trim()) {
        if (!studyQuill) initStudyEditor();
        switchStudyTab('richtext');
        studyQuill.root.innerHTML = res.html;
        studyRichTextReady = true;
        document.getElementById('existingRichText').style.display = 'block';
      }
    })
    .catch(function() {});
}

function editLesson(lessonId, moduleId, courseId) {
  var l = lessonsData[lessonId];
  if (!l) return;
  document.getElementById('lessonModalTitle').innerHTML = '<i class="fas fa-play-circle me-2"></i>Edit Lesson';
  document.getElementById('lesson_id').value = lessonId;
  document.getElementById('lesson_module_id').value = moduleId;
  document.getElementById('lesson_course_id').value = courseId;
  document.getElementById('lesson_title').value = l.title || '';
  document.getElementById('lesson_video_url').value = l.video_url || '';
  document.getElementById('lesson_video_type').value = l.video_type || '';
  document.getElementById('lesson_pdf_url').value = l.pdf_url || '';
  document.getElementById('lesson_duration').value = l.duration_minutes || '0';
  document.getElementById('lesson_order').value = l.order_index || '0';
  document.getElementById('lesson_video_file').value = '';
  document.getElementById('lesson_pdf_file').value = '';

  var isUploadedVideo = l.video_url && l.video_url.indexOf('/uploads/') === 0;
  if (isUploadedVideo) {
    document.getElementById('videoSourceUpload').checked = true;
    document.getElementById('videoUrlSection').style.display = 'none';
    document.getElementById('videoUploadSection').style.display = 'block';
    document.getElementById('existingVideoFile').style.display = 'block';
    document.getElementById('existingVideoName').textContent = l.video_url.split('/').pop();
    var evSrc = document.getElementById('existingVideoSource');
    evSrc.src = l.video_url;
    evSrc.type = l.video_url.endsWith('.webm') ? 'video/webm' : l.video_url.endsWith('.ogg') ? 'video/ogg' : 'video/mp4';
    document.getElementById('existingVideoPreview').load();
    document.getElementById('videoFilePreview').style.display = 'none';
  } else {
    document.getElementById('videoSourceUrl').checked = true;
    document.getElementById('videoUrlSection').style.display = 'block';
    document.getElementById('videoUploadSection').style.display = 'none';
    document.getElementById('existingVideoFile').style.display = 'none';
  }

  if (l.pdf_url) {
    document.getElementById('existingPdfFile').style.display = 'block';
    document.getElementById('existingPdfName').textContent = l.pdf_url.split('/').pop();
  } else {
    document.getElementById('existingPdfFile').style.display = 'none';
  }

  document.getElementById('lesson_ppt_url').value = l.ppt_url || '';
  document.getElementById('lesson_ppt_file').value = '';
  if (l.ppt_url) {
    document.getElementById('existingPptFile').style.display = 'block';
    document.getElementById('existingPptName').textContent = l.ppt_url.split('/').pop();
  } else {
    document.getElementById('existingPptFile').style.display = 'none';
  }

  document.getElementById('videoBuilderSection').style.display = 'none';
  document.getElementById('videoMetaRow').style.display = '';
  resetBuilderSlides();
  loadBuilderSlides(lessonId);
  resetStudyMaterial();
  loadStudyRichText(lessonId);

  var btn = document.getElementById('saveLessonBtn');
  btn.disabled = false;
  btn.innerHTML = '<i class="fas fa-save me-1"></i>Save Lesson';
  new bootstrap.Modal(document.getElementById('lessonModal')).show();
}

function saveLesson() {
  var form = document.getElementById('lessonForm');
  if (!form.checkValidity()) { form.classList.add('was-validated'); return; }

  var formData = new FormData();
  var lessonId = document.getElementById('lesson_id').value;
  formData.append('action', lessonId ? 'update_lesson' : 'add_lesson');
  formData.append('id', lessonId);
  formData.append('module_id', document.getElementById('lesson_module_id').value);
  formData.append('course_id', document.getElementById('lesson_course_id').value);
  formData.append('title', document.getElementById('lesson_title').value);
  formData.append('video_type', document.getElementById('lesson_video_type').value);
  formData.append('duration_minutes', document.getElementById('lesson_duration').value);
  formData.append('order_index', document.getElementById('lesson_order').value);
  formData.append('csrf_token', document.querySelector('#lessonForm input[name="csrf_token"]').value);

  var videoSource = document.querySelector('input[name="video_source_type"]:checked').value;
  if (videoSource === 'url') {
    formData.append('video_url', document.getElementById('lesson_video_url').value);
    if (!document.getElementById('lesson_video_url').value) formData.append('clear_video', '1');
  } else {
    var videoFile = document.getElementById('lesson_video_file').files[0];
    if (videoFile) {
      formData.append('video_file', videoFile);
    } else {
      formData.append('video_url', document.getElementById('lesson_video_url').value);
      if (!document.getElementById('lesson_video_url').value) formData.append('clear_video', '1');
    }
  }

  var pdfFile = document.getElementById('lesson_pdf_file').files[0];
  if (pdfFile) {
    formData.append('pdf_file', pdfFile);
  } else {
    formData.append('pdf_url', document.getElementById('lesson_pdf_url').value);
  }
  if (!pdfFile && !document.getElementById('lesson_pdf_url').value) formData.append('clear_pdf', '1');

  var pptFile = document.getElementById('lesson_ppt_file').files[0];
  if (pptFile) {
    formData.append('ppt_file', pptFile);
  } else {
    formData.append('ppt_url', document.getElementById('lesson_ppt_url').value);
  }
  if (!pptFile && !document.getElementById('lesson_ppt_url').value) formData.append('clear_ppt', '1');

  var btn = document.getElementById('saveLessonBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';

  var hasFileUpload = (document.getElementById('lesson_video_file').files.length > 0)
    || (document.getElementById('lesson_pdf_file').files.length > 0)
    || (document.getElementById('lesson_ppt_file').files.length > 0);

  var progressBox = document.getElementById('lessonUploadProgress');
  var progressBar = document.getElementById('lessonUploadProgressBar');
  var progressPct = document.getElementById('lessonUploadProgressPct');
  var progressLabel = document.getElementById('lessonUploadProgressLabel');

  if (hasFileUpload) {
    progressBox.style.display = 'block';
    progressBar.style.width = '0%';
    progressBar.setAttribute('aria-valuenow', 0);
    progressPct.textContent = '0%';
    progressLabel.innerHTML = '<i class="fas fa-cloud-upload-alt me-1"></i>Uploading...';
  }

  function hideProgress() {
    progressBox.style.display = 'none';
    progressBar.style.width = '0%';
    progressPct.textContent = '0%';
  }

  var xhr = new XMLHttpRequest();

  xhr.upload.addEventListener('progress', function(e) {
    if (e.lengthComputable) {
      var pct = Math.round((e.loaded / e.total) * 100);
      progressBar.style.width = pct + '%';
      progressBar.setAttribute('aria-valuenow', pct);
      progressPct.textContent = pct + '%';
      if (pct >= 100) {
        progressLabel.innerHTML = '<i class="fas fa-cog fa-spin me-1"></i>Processing...';
        progressBar.classList.remove('progress-bar-animated');
        progressBar.classList.add('bg-success');
      }
    }
  });

  xhr.onload = function() {
    hideProgress();
    var res;
    try { res = JSON.parse(xhr.responseText); } catch(e) { res = {}; }
    if (xhr.status === 200 && res.success) {
      var savedLessonId = res.lesson_id || lessonId;
      if (savedLessonId) document.getElementById('lesson_id').value = savedLessonId;
      var csrf = document.querySelector('#lessonForm input[name="csrf_token"]').value;

      function finishSave() {
        if (!savedLessonId || !studyRichTextReady) return Promise.resolve();
        var richHtml = studyQuill ? studyQuill.root.innerHTML : '';
        return fetch('/api/study_content?action=save', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ lesson_id: savedLessonId, html: richHtml, csrf_token: csrf })
        }).then(function(r) { return r.json(); })
          .then(function(scRes) {
            if (scRes && !scRes.success) {
              toastr.warning('Lesson saved, but study material could not be saved: ' + (scRes.message || 'Unknown error'));
            }
          })
          .catch(function() {
            toastr.warning('Lesson saved, but study material save request failed.');
          });
      }

      var isBuilder = document.getElementById('videoSourceBuilder') && document.getElementById('videoSourceBuilder').checked;
      var builderSlides = isBuilder ? getBuilderSlidesData() : [];
      if (isBuilder && builderSlides.length > 0 && savedLessonId) {
        fetch('/api/video_builder', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'save-slides', lesson_id: savedLessonId, slides: builderSlides, csrf_token: csrf })
        })
        .then(function(r) { return r.json(); })
        .then(function(bRes) {
          if (bRes.success) {
            return fetch('/api/video_builder', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ action: 'generate-images', lesson_id: savedLessonId, csrf_token: csrf })
            });
          }
        })
        .then(function() { return finishSave(); })
        .then(function() {
          toastr.success(res.message || 'Saved successfully');
          setTimeout(function() { location.reload(); }, 600);
        })
        .catch(function() {
          toastr.success(res.message || 'Saved successfully');
          setTimeout(function() { location.reload(); }, 600);
        });
      } else {
        finishSave().then(function() {
          toastr.success(res.message || 'Saved successfully');
          setTimeout(function() { location.reload(); }, 600);
        });
      }
    } else {
      toastr.error((res && res.message) ? res.message : 'Failed to save');
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-save me-1"></i>Save Lesson';
    }
  };

  xhr.onerror = function() {
    hideProgress();
    toastr.error('Upload failed. Please check your connection and try again.');
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-save me-1"></i>Save Lesson';
  };

  xhr.open('POST', '/api/courses');
  xhr.send(formData);
}

function deleteLesson(lessonId) {
  SafeCore.confirmDelete('Are you sure you want to delete this lesson?', function() {
    SafeCore.ajaxRequest('/api/courses', {
      method: 'POST',
      body: JSON.stringify({ action: 'delete_lesson', id: lessonId })
    }).then(function(res) {
      if (res.success) {
        toastr.success(res.message || 'Deleted successfully');
        setTimeout(function() { location.reload(); }, 600);
      } else {
        toastr.error(res.message || 'Failed to delete');
      }
    });
  });
}

var builderSlides = [];
var builderSlideCounter = 0;
var slideQuillInstances = {};  /* keyed: 'desc_N' */

var SLIDE_QUILL_TOOLBAR_DESC = [
  [{ 'header': [2, 3, false] }],
  ['bold', 'italic', 'underline', 'strike'],
  [{ 'color': [] }, { 'background': [] }],
  [{ 'list': 'ordered' }, { 'list': 'bullet' }],
  [{ 'indent': '-1' }, { 'indent': '+1' }],
  [{ 'align': [] }],
  ['link', 'clean']
];

function initSlideQuill(idx, descHtml) {
  var descEl = document.getElementById('slideDescQuill_' + idx);
  if (!descEl) return;

  var qDesc = new Quill(descEl, {
    theme: 'snow',
    modules: { toolbar: SLIDE_QUILL_TOOLBAR_DESC },
    placeholder: 'Description — type text, add lists (ordered / bullet), formatting…'
  });
  if (descHtml && descHtml !== '<p><br></p>') qDesc.root.innerHTML = descHtml;
  slideQuillInstances['desc_' + idx] = qDesc;
}

function resetBuilderSlides() {
  slideQuillInstances = {};
  builderSlides = [];
  builderSlideCounter = 0;
  document.getElementById('builderSlidesContainer').innerHTML = '';
  document.getElementById('builderNoSlides').style.display = 'block';
  document.getElementById('builderActions').style.display = 'none';
}

function addBuilderSlide(title, description, imageUrl, bgColor, bullets, isVisible, showTitle, showDesc, showBullets, showNarration, showTitleNarration, showBulletsNarration, titleColor, bulletColor) {
  builderSlideCounter++;
  var idx = builderSlideCounter;
  var hasImage = imageUrl && imageUrl.length > 0;
  var slideBg = bgColor || '#1e3a8a';
  var stTitle        = (showTitle    === false) ? false : true;
  var stDesc         = (showDesc     === false) ? false : true;
  var stNarration    = (showNarration=== false) ? false : true;
  var stTitleNarration = (showTitleNarration === false) ? false : true;
  var slideTitleColor = titleColor || '#ffffff';
  var slideBulletColor = bulletColor || '#fbbf24';
  function fieldToggleBtn(show, labelOn, labelOff) {
    return '<button type="button" class="btn ' + (show ? 'btn-outline-secondary' : 'btn-warning') + ' py-0 px-1 field-toggle-btn" onclick="toggleFieldShow(this)" title="' + (show ? labelOn : labelOff) + '" data-label-on="' + labelOn + '" data-label-off="' + labelOff + '" style="font-size:0.65rem;flex-shrink:0;"><i class="fas ' + (show ? 'fa-eye' : 'fa-eye-slash') + '"></i></button>';
  }
  function narrationToggleBtn(enabled) {
    return '<button type="button" class="btn ' + (enabled ? 'btn-outline-secondary' : 'btn-warning') + ' py-0 px-1 narration-toggle-btn" onclick="toggleNarrationShow(this)" title="' + (enabled ? 'Narration on (click to mute)' : 'Narration muted (click to enable)') + '" data-label-on="Narration on (click to mute)" data-label-off="Narration muted (click to enable)" style="font-size:0.65rem;flex-shrink:0;"><i class="fas ' + (enabled ? 'fa-volume-up' : 'fa-volume-mute') + '"></i></button>';
  }
  var slideHtml = '<div class="card border mb-2 builder-slide" id="builderSlide_' + idx + '" data-idx="' + idx + '">'
    + '<div class="card-header py-1 px-2 bg-white d-flex justify-content-between align-items-center">'
    + '<span class="fw-semibold small text-primary"><i class="fas fa-image me-1"></i>Slide <span class="slide-number">' + getSlideCount() + '</span></span>'
    + '<div class="btn-group btn-group-sm">'
    + '<button type="button" class="btn btn-outline-secondary py-0 px-1" onclick="moveBuilderSlide(' + idx + ',-1)" title="Move Up"><i class="fas fa-arrow-up" style="font-size:0.65rem;"></i></button>'
    + '<button type="button" class="btn btn-outline-secondary py-0 px-1" onclick="moveBuilderSlide(' + idx + ',1)" title="Move Down"><i class="fas fa-arrow-down" style="font-size:0.65rem;"></i></button>'
    + '<button type="button" class="btn btn-outline-info py-0 px-1 slide-regen-btn" id="regenBtn_' + idx + '" onclick="regenBuilderSlide(' + idx + ')" title="Regenerate audio for this slide only"><i class="fas fa-sync-alt" style="font-size:0.65rem;"></i></button>'
    + '<button type="button" class="btn btn-outline-danger py-0 px-1" onclick="removeBuilderSlide(' + idx + ')" title="Remove"><i class="fas fa-times" style="font-size:0.65rem;"></i></button>'
    + '</div></div>'
    + '<div class="slide-regen-status px-2" id="regenStatus_' + idx + '" style="display:none;font-size:0.72rem;padding:2px 4px;"></div>'
    + '<div class="card-body py-2 px-2">'
    + '<div class="d-flex align-items-center gap-1 mb-1">'
    + '<input type="text" class="form-control form-control-sm builder-title" placeholder="Slide Title (shown on screen)" value="' + escapeAttr(title || '') + '" data-show="' + (stTitle ? 'true' : 'false') + '" data-narration="' + (stTitleNarration ? 'true' : 'false') + '" style="' + (stTitle ? '' : 'opacity:0.45;') + '">'
    + '<label title="Title text color" style="display:flex;align-items:center;gap:2px;margin:0;cursor:pointer;flex-shrink:0;">'
    + '<span style="font-size:0.6rem;color:#666;font-weight:600;white-space:nowrap;text-decoration:underline;text-decoration-color:#aaa;">T</span>'
    + '<input type="color" class="builder-title-color" value="' + escapeAttr(slideTitleColor) + '" style="width:26px;height:20px;padding:0;border:1px solid #ccc;border-radius:3px;cursor:pointer;">'
    + '</label>'
    + fieldToggleBtn(stTitle, 'Title visible (click to hide)', 'Title hidden (click to show)')
    + narrationToggleBtn(stTitleNarration)
    + '</div>'
    + '<div class="d-flex align-items-start gap-1 mb-1">'
    + '<div class="slide-quill-wrapper builder-desc-wrapper" data-show="' + (stDesc ? 'true' : 'false') + '" data-narration="' + (stNarration ? 'true' : 'false') + '" style="' + (stDesc ? '' : 'opacity:0.45;') + '">'
    + '<div class="builder-desc-quill" id="slideDescQuill_' + idx + '"></div>'
    + '</div>'
    + fieldToggleBtn(stDesc, 'Description visible (click to hide)', 'Description hidden (click to show)')
    + narrationToggleBtn(stNarration)
    + '</div>'
    + '<div class="d-flex align-items-center gap-2 flex-wrap">'
    + '<label class="btn btn-sm btn-outline-secondary py-0 px-2 mb-0" style="font-size:0.75rem;cursor:pointer;" title="Upload slide image">'
    + '<i class="fas fa-camera me-1"></i>Image'
    + '<input type="file" class="builder-image-input" accept="image/*" onchange="handleSlideImageUpload(this,' + idx + ')" style="display:none;">'
    + '</label>'
    + '<label class="d-flex align-items-center gap-1 mb-0" style="font-size:0.75rem;cursor:pointer;" title="Slide background color">'
    + '<i class="fas fa-palette"></i>'
    + '<input type="color" class="builder-bg-color" value="' + escapeAttr(slideBg) + '" style="width:28px;height:22px;padding:0;border:1px solid #ccc;border-radius:3px;cursor:pointer;">'
    + '</label>'
    + '<label class="d-flex align-items-center gap-1 mb-0" style="font-size:0.75rem;cursor:pointer;" title="List / bullet number color">'
    + '<span style="font-size:0.7rem;color:#666;font-weight:700;line-height:1;">1.</span>'
    + '<input type="color" class="builder-bullet-color" value="' + escapeAttr(slideBulletColor) + '" style="width:28px;height:22px;padding:0;border:1px solid #ccc;border-radius:3px;cursor:pointer;">'
    + '</label>'
    + '<div class="builder-image-preview flex-grow-1" id="builderImgPreview_' + idx + '" style="' + (hasImage ? '' : 'display:none;') + '">'
    + '<div class="d-flex align-items-center gap-2 p-1 border rounded" style="background:#f8f9fa;">'
    + '<img src="' + escapeAttr(imageUrl || '') + '" class="builder-image-url" style="height:40px;width:60px;object-fit:cover;border-radius:4px;border:1px solid #dee2e6;" alt="Slide image">'
    + '<span class="small text-success flex-grow-1"><i class="fas fa-check me-1"></i>Image attached</span>'
    + '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" onclick="removeSlideImage(' + idx + ')" style="font-size:0.65rem;" title="Remove image"><i class="fas fa-times"></i></button>'
    + '</div></div>'
    + '<input type="hidden" class="builder-image-url-input" value="' + escapeAttr(imageUrl || '') + '">'
    + '</div>'
    + '</div></div>';

  document.getElementById('builderSlidesContainer').insertAdjacentHTML('beforeend', slideHtml);
  builderSlides.push(idx);
  updateBuilderUI();

  /* --- Initialise mini Quill editor for this slide --- */
  var descHtml = description ? (/<[a-z][\s\S]*>/i.test(description) ? description : description.replace(/\n/g,'<br>')) : '';
  /* Backward compat: if old slide had bullets array, append as ordered list into description */
  if (!descHtml && bullets && (Array.isArray(bullets) ? bullets.length > 0 : bullets.trim())) {
    var bItems = Array.isArray(bullets) ? bullets : bullets.split('\n').filter(function(l){ return l.trim(); });
    if (bItems.length > 0) {
      descHtml = '<ol>' + bItems.map(function(b){ return '<li>' + escapeHtmlText(b) + '</li>'; }).join('') + '</ol>';
    }
  }
  initSlideQuill(idx, descHtml);
}

function handleSlideImageUpload(input, idx) {
  if (!input.files || !input.files[0]) return;
  var file = input.files[0];
  if (file.size > 5 * 1024 * 1024) {
    toastr.error('Image must be less than 5MB');
    input.value = '';
    return;
  }
  var formData = new FormData();
  formData.append('action', 'upload-slide-image');
  formData.append('image', file);
  formData.append('csrf_token', document.querySelector('#lessonForm input[name="csrf_token"]').value);

  var label = input.parentElement;
  var origHtml = label.innerHTML;
  label.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Uploading...';

  fetch('/api/video_builder', { method: 'POST', body: formData })
    .then(function(r) { return r.json(); })
    .then(function(res) {
      label.innerHTML = origHtml;
      if (res.success && res.data && res.data.url) {
        var preview = document.getElementById('builderImgPreview_' + idx);
        preview.style.display = '';
        preview.querySelector('img').src = res.data.url;
        var slideEl = document.getElementById('builderSlide_' + idx);
        slideEl.querySelector('.builder-image-url-input').value = res.data.url;
      } else {
        toastr.error(res.message || 'Image upload failed');
      }
    })
    .catch(function(e) {
      label.innerHTML = origHtml;
      toastr.error('Upload error: ' + e.message);
    });
}

function removeSlideImage(idx) {
  var preview = document.getElementById('builderImgPreview_' + idx);
  if (preview) {
    preview.style.display = 'none';
    preview.querySelector('img').src = '';
  }
  var slideEl = document.getElementById('builderSlide_' + idx);
  if (slideEl) {
    slideEl.querySelector('.builder-image-url-input').value = '';
    var fileInput = slideEl.querySelector('.builder-image-input');
    if (fileInput) fileInput.value = '';
  }
}

function escapeAttr(s) { return s.replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/'/g,'&#39;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
function escapeHtmlText(s) { return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

function getSlideCount() {
  return document.querySelectorAll('#builderSlidesContainer .builder-slide').length + 1;
}

function toggleFieldShow(btn) {
  var wrapper = btn.parentElement;
  var field = wrapper.querySelector('input, textarea') || wrapper.querySelector('[data-show]');
  if (!field) return;
  var nowShowing = field.dataset.show === 'false';
  field.dataset.show = nowShowing ? 'true' : 'false';
  field.style.opacity = nowShowing ? '' : '0.45';
  btn.className = 'btn ' + (nowShowing ? 'btn-outline-secondary' : 'btn-warning') + ' py-0 px-1 field-toggle-btn';
  btn.title = nowShowing ? btn.dataset.labelOn : btn.dataset.labelOff;
  btn.querySelector('i').className = 'fas ' + (nowShowing ? 'fa-eye' : 'fa-eye-slash');
}

function toggleNarrationShow(btn) {
  var wrapper = btn.parentElement;
  var field = wrapper.querySelector('[data-narration]');
  if (!field) return;
  var nowEnabled = field.dataset.narration === 'false';
  field.dataset.narration = nowEnabled ? 'true' : 'false';
  btn.className = 'btn ' + (nowEnabled ? 'btn-outline-secondary' : 'btn-warning') + ' py-0 px-1 narration-toggle-btn';
  btn.title = nowEnabled ? btn.dataset.labelOn : btn.dataset.labelOff;
  btn.querySelector('i').className = 'fas ' + (nowEnabled ? 'fa-volume-up' : 'fa-volume-mute');
}

function regenBuilderSlide(idx) {
  var lessonId = document.getElementById('lesson_id') ? document.getElementById('lesson_id').value : '';
  if (!lessonId) {
    toastr.warning('Save the lesson first, then regenerate individual slides.');
    return;
  }
  var slides = document.querySelectorAll('#builderSlidesContainer .builder-slide');
  var slidePos = -1;
  slides.forEach(function(el, i) { if (parseInt(el.getAttribute('data-idx')) === idx) slidePos = i; });
  if (slidePos < 0) { toastr.error('Slide not found'); return; }
  var btn = document.getElementById('regenBtn_' + idx);
  var statusEl = document.getElementById('regenStatus_' + idx);
  var icon = btn ? btn.querySelector('i') : null;
  if (icon) icon.className = 'fas fa-spinner fa-spin';
  if (btn) btn.disabled = true;
  if (statusEl) { statusEl.style.display = 'block'; statusEl.innerHTML = '<span class="text-info"><i class="fas fa-spinner fa-spin me-1"></i>Regenerating audio...</span>'; }
  var isBuilder = document.getElementById('videoSourceBuilder') && document.getElementById('videoSourceBuilder').checked;
  var csrf = document.querySelector('input[name="csrf_token"]') ? document.querySelector('input[name="csrf_token"]').value : '';
  fetch('/api/ppt', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf},
    body: JSON.stringify({action: 'force-regenerate-slide', lesson_id: lessonId, slide_index: slidePos, type: isBuilder ? 'builder' : 'ppt', csrf_token: csrf})
  }).then(function(r) { return r.json(); }).then(function(d) {
    if (icon) icon.className = 'fas fa-sync-alt';
    if (btn) btn.disabled = false;
    if (d.success) {
      if (statusEl) { statusEl.innerHTML = '<span class="text-success"><i class="fas fa-check me-1"></i>Done — ' + (d.done||0) + ' language(s) updated</span>'; }
      toastr.success('Slide ' + (slidePos+1) + ' audio regenerated');
      setTimeout(function() { if (statusEl) { statusEl.style.display = 'none'; } }, 4000);
    } else {
      var msg = d.message || ((d.failed||0) + ' language(s) failed');
      if (statusEl) { statusEl.innerHTML = '<span class="text-danger"><i class="fas fa-times me-1"></i>' + msg + '</span>'; }
      toastr.error('Regen failed: ' + msg);
      setTimeout(function() { if (statusEl) { statusEl.style.display = 'none'; } }, 6000);
    }
  }).catch(function(e) {
    if (icon) icon.className = 'fas fa-sync-alt';
    if (btn) btn.disabled = false;
    if (statusEl) { statusEl.innerHTML = '<span class="text-danger"><i class="fas fa-times me-1"></i>Network error</span>'; }
    toastr.error('Network error: ' + e.message);
  });
}

function removeBuilderSlide(idx) {
  delete slideQuillInstances['desc_' + idx];
  var el = document.getElementById('builderSlide_' + idx);
  if (el) el.remove();
  builderSlides = builderSlides.filter(function(s) { return s !== idx; });
  renumberSlides();
  updateBuilderUI();
}

function moveBuilderSlide(idx, direction) {
  var container = document.getElementById('builderSlidesContainer');
  var el = document.getElementById('builderSlide_' + idx);
  if (!el) return;
  if (direction === -1 && el.previousElementSibling) {
    container.insertBefore(el, el.previousElementSibling);
  } else if (direction === 1 && el.nextElementSibling) {
    container.insertBefore(el.nextElementSibling, el);
  }
  renumberSlides();
}

function renumberSlides() {
  var slides = document.querySelectorAll('#builderSlidesContainer .builder-slide');
  slides.forEach(function(s, i) {
    s.querySelector('.slide-number').textContent = i + 1;
  });
}

function updateBuilderUI() {
  var count = document.querySelectorAll('#builderSlidesContainer .builder-slide').length;
  document.getElementById('builderNoSlides').style.display = count === 0 ? 'block' : 'none';
  document.getElementById('builderActions').style.display = count > 0 ? 'block' : 'none';
}

function getBuilderSlidesData() {
  var slides = [];
  document.querySelectorAll('#builderSlidesContainer .builder-slide').forEach(function(el) {
    var idx      = el.dataset.idx;
    var titleEl  = el.querySelector('.builder-title');
    var descWrap = el.querySelector('.builder-desc-wrapper');
    var qDesc    = slideQuillInstances['desc_' + idx];

    /* -- Description: save as HTML (ppt.php will strip for TTS) -- */
    var descHtml = '';
    if (qDesc) {
      var di = qDesc.root.innerHTML.trim();
      descHtml = (di === '<p><br></p>' || di === '') ? '' : di;
    }

    var slideData = {
      title:                titleEl  ? titleEl.value.trim()          : '',
      description:          descHtml,
      is_visible:           true,
      show_title:           titleEl  ? titleEl.dataset.show          !== 'false' : true,
      show_desc:            descWrap ? descWrap.dataset.show         !== 'false' : true,
      show_title_narration: titleEl  ? titleEl.dataset.narration     !== 'false' : true,
      show_narration:       descWrap ? descWrap.dataset.narration    !== 'false' : true
    };

    var imgInput = el.querySelector('.builder-image-url-input');
    if (imgInput && imgInput.value.trim()) slideData.image = imgInput.value.trim();

    var bgInput = el.querySelector('.builder-bg-color');
    if (bgInput && bgInput.value) slideData.bg_color = bgInput.value;

    var titleColorInput = el.querySelector('.builder-title-color');
    if (titleColorInput && titleColorInput.value) slideData.title_color = titleColorInput.value;

    var bulletColorInput = el.querySelector('.builder-bullet-color');
    if (bulletColorInput && bulletColorInput.value) slideData.bullet_color = bulletColorInput.value;

    slides.push(slideData);
  });
  return slides;
}

function loadBuilderSlides(lessonId) {
  if (!lessonId) return;
  var csrf = document.querySelector('#lessonForm input[name="csrf_token"]').value;
  fetch('/api/video_builder?action=get-slides&lesson_id=' + encodeURIComponent(lessonId))
    .then(function(r) { return r.json(); })
    .then(function(res) {
      if (res.success && res.data && res.data.is_builder && res.data.slides && res.data.slides.length > 0) {
        resetBuilderSlides();
        res.data.slides.forEach(function(s) {
          addBuilderSlide(
            s.title || '', s.description || '', s.image || '', s.bg_color || '',
            s.bullets || [], true,
            s.show_title !== false, s.show_desc !== false, true,
            s.show_narration !== false, s.show_title_narration !== false, true,
            s.title_color || '', s.bullet_color || ''
          );
        });
        document.getElementById('videoSourceBuilder').checked = true;
        document.getElementById('videoUrlSection').style.display = 'none';
        document.getElementById('videoUploadSection').style.display = 'none';
        document.getElementById('videoBuilderSection').style.display = 'block';
        document.getElementById('videoMetaRow').style.display = 'none';
      }
    })
    .catch(function() {});
}

function openExamModal(moduleId, courseId) {
  document.getElementById('examModalTitle').innerHTML = '<i class="fas fa-file-alt me-2"></i>Add Exam';
  document.getElementById('examForm').reset();
  document.getElementById('exam_id').value = '';
  document.getElementById('exam_module_id').value = moduleId;
  document.getElementById('exam_course_id').value = courseId;
  document.getElementById('exam_active').checked = true;
  document.getElementById('exam_total_marks').value = '100';
  document.getElementById('exam_pass_marks').value = '40';
  document.getElementById('exam_duration').value = '30';
  document.getElementById('exam_questions_per').value = '0';
  var btn = document.getElementById('saveExamBtn');
  btn.disabled = false;
  btn.innerHTML = '<i class="fas fa-save me-1"></i>Save Exam';
  new bootstrap.Modal(document.getElementById('examModal')).show();
}

function editExam(examId, moduleId, courseId) {
  var e = examsData[examId];
  if (!e) return;
  document.getElementById('examModalTitle').innerHTML = '<i class="fas fa-file-alt me-2"></i>Edit Exam';
  document.getElementById('exam_id').value = examId;
  document.getElementById('exam_module_id').value = moduleId;
  document.getElementById('exam_course_id').value = courseId;
  document.getElementById('exam_title').value = e.title || '';
  document.getElementById('exam_total_marks').value = e.total_marks || '100';
  document.getElementById('exam_pass_marks').value = e.pass_marks || '40';
  document.getElementById('exam_duration').value = e.duration_minutes || '30';
  document.getElementById('exam_questions_per').value = e.questions_per_exam || '0';
  document.getElementById('exam_active').checked = (e.is_active || 'true') === 'true';
  var btn = document.getElementById('saveExamBtn');
  btn.disabled = false;
  btn.innerHTML = '<i class="fas fa-save me-1"></i>Save Exam';
  new bootstrap.Modal(document.getElementById('examModal')).show();
}

function saveExam() {
  var form = document.getElementById('examForm');
  if (!form.checkValidity()) { form.classList.add('was-validated'); return; }
  var btn = document.getElementById('saveExamBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';
  var examId = document.getElementById('exam_id').value;
  var data = {
    action: examId ? 'update_exam' : 'add_exam',
    id: examId,
    module_id: document.getElementById('exam_module_id').value,
    title: document.getElementById('exam_title').value,
    total_marks: document.getElementById('exam_total_marks').value,
    pass_marks: document.getElementById('exam_pass_marks').value,
    duration_minutes: document.getElementById('exam_duration').value,
    questions_per_exam: document.getElementById('exam_questions_per').value,
    is_active: document.getElementById('exam_active').checked ? 'true' : 'false'
  };
  SafeCore.ajaxRequest('/api/courses', { method: 'POST', body: JSON.stringify(data) })
    .then(function(res) {
      if (res.success) {
        toastr.success(res.message || 'Saved successfully');
        setTimeout(function() { location.reload(); }, 600);
      } else {
        toastr.error(res.message || 'Failed to save');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save me-1"></i>Save Exam';
      }
    }).catch(function() {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-save me-1"></i>Save Exam';
    });
}

function deleteExam(examId) {
  SafeCore.confirmDelete('Are you sure you want to delete this exam and all its questions?', function() {
    SafeCore.ajaxRequest('/api/courses', {
      method: 'POST',
      body: JSON.stringify({ action: 'delete_exam', id: examId })
    }).then(function(res) {
      if (res.success) {
        toastr.success(res.message || 'Deleted successfully');
        setTimeout(function() { location.reload(); }, 600);
      } else {
        toastr.error(res.message || 'Failed to delete');
      }
    });
  });
}

var langModalLessonId = '';
var langModalIsBuilder = false;
var langModalType = 'ppt';
var langModalCsrfToken = document.querySelector('input[name="csrf_token"]') ? document.querySelector('input[name="csrf_token"]').value : '';
if (!langModalCsrfToken) {
  var meta = document.querySelector('meta[name="csrf-token"]');
  if (meta) langModalCsrfToken = meta.content;
}

function openLanguageModal(lessonId, lessonTitle, type) {
  langModalLessonId = lessonId;
  langModalType = type || 'ppt';
  if (langModalType === 'builder') {
    document.getElementById('langModalTitle').innerHTML = '<i class="fas fa-film me-2" style="color:#8e44ad;"></i>Slide Builder Languages - ' + lessonTitle;
    document.getElementById('langModalDesc').textContent = 'Select languages to generate audio and video for your slides. Students will see languages marked as "Ready".';
  } else {
    document.getElementById('langModalTitle').innerHTML = '<i class="fas fa-file-powerpoint me-2" style="color:#e67e22;"></i>PPT Languages - ' + lessonTitle;
    document.getElementById('langModalDesc').textContent = 'Select languages to pre-generate audio. Students will only see languages marked as "Ready".';
  }
  document.getElementById('langGrid').innerHTML = '<div class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
  document.getElementById('langGenerateProgress').style.display = 'none';
  document.getElementById('langGenerateBtn').disabled = false;
  document.getElementById('langGenerateBtn').innerHTML = '<i class="fas fa-cogs me-1"></i>Generate Selected';
  new bootstrap.Modal(document.getElementById('languageModal')).show();
  loadLanguageStatus(lessonId);
}

function loadLanguageStatus(lessonId) {
  fetch('/api/ppt?action=language-status&lesson_id=' + encodeURIComponent(lessonId) + '&type=' + encodeURIComponent(langModalType))
    .then(function(r){return r.json();})
    .then(function(d) {
      if (!d.success) {
        document.getElementById('langGrid').innerHTML = '<div class="text-danger">Error: ' + (d.message || 'Failed') + '</div>';
        return;
      }
      var langs = d.data.languages;
      var total = d.data.total_slides_with_text;
      var providerName = d.data.tts_provider_name || 'Unknown';
      var langCount = d.data.supported_language_count || langs.length;
      var savedLangs = d.data.ppt_languages || [];
      langModalIsBuilder = (d.data.content_type === 'builder') || d.data.is_builder || false;
      var indianCodes = ['en','hi','ta','te','bn','mr','gu','kn','ml','pa','ur','or','as','ne','si'];
      var primaryLangs = [];
      var additionalLangs = [];
      langs.forEach(function(l) {
        if (indianCodes.indexOf(l.code) !== -1) primaryLangs.push(l);
        else additionalLangs.push(l);
      });
      var header = '<div class="col-12 mb-2"><div class="d-flex align-items-center gap-2 small text-muted">'
        + '<i class="fas fa-volume-up"></i> Active TTS: <span class="badge bg-primary">' + providerName + '</span>'
        + '<span class="text-muted">(' + langCount + ' languages supported)</span>'
        + '</div></div>';
      function buildLangCard(l) {
        var isReady = l.is_ready;
        var hasAudio = l.audio_count > 0;
        var hasSlides = l.has_slides;
        var isInList = savedLangs.indexOf(l.code) !== -1;
        var isChecked = isReady || isInList;
        var statusClass = isReady ? 'border-success bg-success bg-opacity-10' : (hasAudio ? 'border-warning bg-warning bg-opacity-10' : '');
        var slideBadge = hasSlides ? '<span class="badge bg-info me-1" style="font-size:0.65rem;"><i class="fas fa-image me-1"></i>Slides</span>' : '';
        var statusBadge = isReady
          ? '<span class="badge bg-success"><i class="fas fa-check me-1"></i>Ready</span> ' + slideBadge
          : (hasAudio ? '<span class="badge bg-warning text-dark">' + l.audio_count + '/' + total + ' slides</span> ' + slideBadge : '<span class="badge bg-secondary">Not generated</span>');
        var actionBtns = '';
        if (isReady || hasAudio || hasSlides) {
          actionBtns = '<div class="mt-1 d-flex gap-1 flex-wrap">';
          if (isReady) {
            actionBtns += '<button class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:0.7rem;" onclick="watchLanguage(\'' + l.code + '\')"><i class="fas fa-play me-1"></i>Watch</button>';
          }
          actionBtns += '<button class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size:0.7rem;" onclick="deleteLanguage(\'' + l.code + '\', \'' + l.name + '\')"><i class="fas fa-trash me-1"></i>Delete</button>';
          actionBtns += '</div>';
        }
        return '<div class="col-md-6 col-lg-4 mb-2">'
          + '<div class="card h-100 ' + statusClass + '" style="border-width:2px;">'
          + '<div class="card-body p-2 d-flex align-items-center gap-2">'
          + '<input type="checkbox" class="form-check-input lang-checkbox" value="' + l.code + '"' + (isChecked ? ' checked' : '') + ' data-ready="' + (isReady ? '1' : '0') + '">'
          + '<div class="flex-grow-1">'
          + '<div class="fw-medium small">' + l.name + '</div>'
          + '<div>' + statusBadge + '</div>'
          + actionBtns
          + '</div></div></div></div>';
      }
      var primaryHtml = '';
      primaryLangs.forEach(function(l) { primaryHtml += buildLangCard(l); });
      var additionalHtml = '';
      additionalLangs.forEach(function(l) { additionalHtml += buildLangCard(l); });
      var out = '<div class="row">' + header;
      out += '<div class="col-12 mb-1"><div class="fw-semibold small text-muted"><i class="fas fa-flag me-1"></i>Indian Languages + English</div></div>';
      out += primaryHtml;
      if (additionalLangs.length > 0) {
        out += '<div class="col-12 mt-2 mb-1">'
          + '<a class="fw-semibold small text-decoration-none" data-bs-toggle="collapse" href="#additionalLangsCollapse" role="button" aria-expanded="false" style="color:#6c757d;">'
          + '<i class="fas fa-globe me-1"></i>Additional Languages (' + additionalLangs.length + ') <i class="fas fa-chevron-down ms-1" style="font-size:0.6rem;"></i>'
          + '</a></div>'
          + '<div class="collapse" id="additionalLangsCollapse"><div class="row">' + additionalHtml + '</div></div>';
      }
      out += '</div>';
      document.getElementById('langGrid').innerHTML = out;
    });
}

function watchLanguage(langCode) {
  if (!langModalLessonId) return;
  if (langModalType === 'builder') {
    var url = '/instructor/lessons/' + encodeURIComponent(langModalLessonId) + '/ppt-preview?lang=' + encodeURIComponent(langCode) + '&type=builder';
    window.open(url, '_blank');
  } else {
    var url = '/instructor/lessons/' + encodeURIComponent(langModalLessonId) + '/ppt-preview?lang=' + encodeURIComponent(langCode);
    window.open(url, '_blank');
  }
}

function deleteLanguage(langCode, langName) {
  if (!langModalLessonId) return;
  if (!confirm('Remove all generated audio, slides and video for "' + langName + '"?\nThe language will remain in the list so you can regenerate it.\nThis cannot be undone.')) return;

  fetch('/api/ppt', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': langModalCsrfToken},
    body: JSON.stringify({action: 'delete-language', lesson_id: langModalLessonId, lang: langCode, type: langModalType, csrf_token: langModalCsrfToken})
  }).then(function(r){return r.json();}).then(function(d) {
    if (d.success) {
      toastr.success(d.message || 'Generated content removed');
      loadLanguageStatus(langModalLessonId);
    } else {
      toastr.error(d.message || 'Failed to delete');
    }
  }).catch(function(e) {
    toastr.error('Error: ' + e.message);
  });
}

document.getElementById('langGenerateBtn').addEventListener('click', function() {
  var checkboxes = document.querySelectorAll('.lang-checkbox:checked');
  var newLangs = [];
  checkboxes.forEach(function(cb) {
    if (cb.dataset.ready !== '1') newLangs.push(cb.value);
  });
  var allChecked = [];
  checkboxes.forEach(function(cb) { allChecked.push(cb.value); });
  var uncheckedReady = document.querySelectorAll('.lang-checkbox:not(:checked)[data-ready="1"]');
  var removedLangs = [];
  uncheckedReady.forEach(function(cb) { removedLangs.push(cb.value); });

  if (newLangs.length === 0 && removedLangs.length === 0) {
    toastr.info('No changes to make.');
    return;
  }

  if (removedLangs.length > 0 && newLangs.length === 0) {
    var btn = this;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Updating...';
    fetch('/api/ppt', {
      method: 'POST',
      headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': langModalCsrfToken},
      body: JSON.stringify({action: 'update-languages', lesson_id: langModalLessonId, languages: allChecked, type: langModalType, csrf_token: langModalCsrfToken})
    }).then(function(r){return r.json();}).then(function(d) {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-cogs me-1"></i>Generate Selected';
      if (d.success) {
        toastr.success('Languages updated');
        loadLanguageStatus(langModalLessonId);
      } else {
        toastr.error(d.message || 'Failed');
      }
    });
    return;
  }

  var btn = this;
  btn.disabled = true;
  var progressDiv = document.getElementById('langGenerateProgress');
  var progressList = document.getElementById('langProgressList');
  var progressText = document.getElementById('langProgressText');
  progressDiv.style.display = 'block';
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Generating...';

  var langNames = {en:'English',hi:'Hindi',ta:'Tamil',te:'Telugu',bn:'Bengali',mr:'Marathi',gu:'Gujarati',kn:'Kannada',ml:'Malayalam',pa:'Punjabi',or:'Odia',as:'Assamese',ur:'Urdu',ne:'Nepali',si:'Sinhala',ar:'Arabic',fr:'French',es:'Spanish',de:'German',zh:'Chinese'};

  fetch('/api/ppt?action=language-status&lesson_id=' + encodeURIComponent(langModalLessonId) + '&type=' + encodeURIComponent(langModalType))
    .then(function(r){return r.json();})
    .then(function(statusData) {
      var totalSlides = statusData.data ? statusData.data.total_slides_with_text : 0;
      var isBuilderLesson = langModalType === 'builder';
      if (totalSlides === 0) {
        progressText.textContent = 'No slides with text found.';
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-cogs me-1"></i>Generate Selected';
        return;
      }

      var html = '';
      newLangs.forEach(function(lc) {
        html += '<div class="mb-2" id="langProg_' + lc + '">'
          + '<div class="d-flex justify-content-between align-items-center mb-1">'
          + '<small class="fw-medium">' + (langNames[lc] || lc) + '</small>'
          + '<small class="text-muted" id="langPercent_' + lc + '">0%</small>'
          + '</div>'
          + '<div class="progress" style="height:8px;">'
          + '<div class="progress-bar bg-primary" id="langBar_' + lc + '" style="width:0%;transition:width 0.3s;"></div>'
          + '</div>'
          + '<small class="text-muted" id="langStatus_' + lc + '">Waiting...</small>'
          + '</div>';
      });
      progressList.innerHTML = html;
      progressText.textContent = 'Generating ' + newLangs.length + ' language(s), ' + totalSlides + ' slides each...';

      (async function() {
        var succLangs = 0, failLangs = 0;
        for (var li = 0; li < newLangs.length; li++) {
          var lc = newLangs[li];
          var bar = document.getElementById('langBar_' + lc);
          var pct = document.getElementById('langPercent_' + lc);
          var st = document.getElementById('langStatus_' + lc);
          st.textContent = 'Translating slides...';
          bar.classList.remove('bg-success', 'bg-danger');
          bar.classList.add('bg-primary');
          bar.style.width = '0%';
          pct.textContent = '0%';

          if (!isBuilderLesson) {
            try {
              var slideRes = await fetch('/api/ppt', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': langModalCsrfToken},
                body: JSON.stringify({action: 'generate-translated-slides', lesson_id: langModalLessonId, lang: lc, type: langModalType, csrf_token: langModalCsrfToken})
              });
              var slideData = await slideRes.json();
              if (slideData.success) {
                st.textContent = 'Slides translated. Generating audio...';
                bar.style.width = '10%';
                pct.textContent = '10%';
              } else {
                st.textContent = 'Slide translation failed. Generating audio...';
              }
            } catch(e) {
              st.textContent = 'Slide translation error. Generating audio...';
            }
          } else {
            st.textContent = 'Generating audio...';
          }

          var slideDone = 0, slideFail = 0;
          for (var si = 0; si < totalSlides; si++) {
            try {
              var res = await fetch('/api/ppt', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': langModalCsrfToken},
                body: JSON.stringify({action: 'generate-audio', lesson_id: langModalLessonId, slide_index: si, lang: lc, type: langModalType, csrf_token: langModalCsrfToken})
              });
              var d = await res.json();
              if (d.success) { slideDone++; } else { slideFail++; }
            } catch(e) { slideFail++; }
            var percent = 10 + Math.round(((si + 1) / totalSlides) * 90);
            bar.style.width = percent + '%';
            pct.textContent = percent + '%';
            st.textContent = 'Audio: Slide ' + (si + 1) + '/' + totalSlides + (slideFail > 0 ? ' (' + slideFail + ' failed)' : '');
          }

          if (slideFail === 0 && isBuilderLesson) {
            st.textContent = 'Generating video...';
            bar.style.width = '95%';
            pct.textContent = '95%';
            try {
              var vidRes = await fetch('/api/video_builder', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({action: 'generate-video', lesson_id: langModalLessonId, lang: lc, force: true, csrf_token: langModalCsrfToken})
              });
              var vidData = await vidRes.json();
              if (!vidData.success) {
                st.textContent = 'Audio done but video failed: ' + (vidData.message || 'Error');
              }
            } catch(ve) {
              st.textContent = 'Audio done but video generation error';
            }
          }

          if (slideFail === 0) {
            bar.style.width = '100%';
            pct.textContent = '100%';
            bar.classList.remove('bg-primary');
            bar.classList.add('bg-success');
            st.innerHTML = '<span class="text-success"><i class="fas fa-check me-1"></i>Complete</span>';
            succLangs++;
          } else {
            bar.classList.remove('bg-primary');
            bar.classList.add('bg-danger');
            st.innerHTML = '<span class="text-danger"><i class="fas fa-times me-1"></i>' + slideDone + ' done, ' + slideFail + ' failed</span>';
            failLangs++;
          }
        }

        var finalLangs = allChecked.slice();
        if (removedLangs.length > 0) {
          finalLangs = allChecked.filter(function(l) { return removedLangs.indexOf(l) === -1; });
        }
        await fetch('/api/ppt', {
          method: 'POST',
          headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': langModalCsrfToken},
          body: JSON.stringify({action: 'update-languages', lesson_id: langModalLessonId, languages: finalLangs, type: langModalType, csrf_token: langModalCsrfToken})
        });

        if (failLangs > 0) {
          progressText.textContent = succLangs + ' generated, ' + failLangs + ' failed.';
          toastr.warning(failLangs + ' language(s) had failures');
        } else {
          progressText.textContent = 'All ' + succLangs + ' language(s) generated!';
          toastr.success('All languages generated');
        }
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-cogs me-1"></i>Generate Selected';
        loadLanguageStatus(langModalLessonId);
      })();
    }).catch(function(e) {
      progressText.textContent = 'Error: ' + e.message;
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-cogs me-1"></i>Generate Selected';
      toastr.error('Error: ' + e.message);
    });
});

// ===================== QUESTION BANK =====================
const csrfToken = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '';
let instrCurrentExamId = '';

function instrParseOptions(raw) {
  let opts = raw;
  if (typeof opts === 'string') { try { opts = JSON.parse(opts); } catch(e) { opts = {}; } }
  if (Array.isArray(opts)) {
    return { A: opts[0]||'', B: opts[1]||'', C: opts[2]||'', D: opts[3]||'' };
  }
  return { A: opts.A||opts.a||'', B: opts.B||opts.b||'', C: opts.C||opts.c||'', D: opts.D||opts.d||'' };
}

function instrGetCorrectLabel(val) {
  if (val === '0' || val === 0) return 'A';
  if (val === '1' || val === 1) return 'B';
  if (val === '2' || val === 2) return 'C';
  if (val === '3' || val === 3) return 'D';
  return val || 'A';
}

function viewQuestionsInstructor(examId) {
  instrCurrentExamId = examId;
  document.getElementById('instrQuestionsList').innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';
  document.getElementById('instrQuestionsPanel').style.display = 'block';
  document.getElementById('instrQuestionsPanel').scrollIntoView({behavior:'smooth'});

  fetch('/api/exams?action=get-questions-admin&exam_id=' + examId, {headers:{'X-CSRF-TOKEN':csrfToken}})
    .then(r=>r.json()).then(d=>{
      if (d.success) {
        document.getElementById('instrQuestionsExamTitle').textContent = d.exam_title || '';
        let html = '';
        if (d.questions && d.questions.length) {
          d.questions.forEach((q, i) => {
            const opts = instrParseOptions(q.options);
            const correct = instrGetCorrectLabel(q.correct_option);
            html += `<div class="card mb-2 border-0 shadow-sm"><div class="card-body py-2">
              <div class="d-flex justify-content-between align-items-start">
                <strong>Q${i+1}. ${q.question_text||''}</strong>
                <div class="d-flex gap-1 ms-2">
                  <button class="btn btn-sm btn-outline-primary py-0 px-1" onclick="editInstructorQuestion('${q.id}','${examId}')"><i class="fas fa-edit"></i></button>
                  <button class="btn btn-sm btn-outline-danger py-0 px-1" onclick="deleteInstructorQuestion('${q.id}')"><i class="fas fa-trash"></i></button>
                </div>
              </div>
              <div class="row mt-2 g-1">
                <div class="col-6 small"><span class="${correct==='A'?'text-success fw-bold':''}">A: ${opts.A}</span></div>
                <div class="col-6 small"><span class="${correct==='B'?'text-success fw-bold':''}">B: ${opts.B}</span></div>
                <div class="col-6 small"><span class="${correct==='C'?'text-success fw-bold':''}">C: ${opts.C}</span></div>
                <div class="col-6 small"><span class="${correct==='D'?'text-success fw-bold':''}">D: ${opts.D}</span></div>
              </div>
              <div class="mt-1">
                <span class="badge bg-success">Correct: ${correct}</span>
                <span class="badge bg-secondary">Marks: ${q.marks||''}</span>
              </div>
            </div></div>`;
          });
        } else {
          html = '<div class="text-center py-4 text-muted"><i class="fas fa-inbox fa-3x mb-2"></i><p>No questions yet. Click "Add Question" to create one.</p></div>';
        }
        document.getElementById('instrQuestionsList').innerHTML = html;
      } else {
        document.getElementById('instrQuestionsList').innerHTML = '<p class="text-danger">Failed to load questions</p>';
      }
    });
}

function addInstructorQuestion(examId) {
  document.getElementById('instrQuestionForm').reset();
  document.getElementById('instr_question_action').value = 'add-question';
  document.getElementById('instr_question_id').value = '';
  document.getElementById('instr_question_exam_id').value = examId;
  document.getElementById('instr_question_marks').value = '1';
  document.getElementById('instrQuestionModalTitle').innerHTML = '<i class="fas fa-question-circle me-2"></i>Add Question';
  new bootstrap.Modal(document.getElementById('instrQuestionModal')).show();
}

function editInstructorQuestion(qId, examId) {
  fetch('/api/exams?action=get-question&id=' + qId, {headers:{'X-CSRF-TOKEN':csrfToken}})
    .then(r=>r.json()).then(d=>{
      if (d.success && d.data) {
        const q = d.data;
        const opts = instrParseOptions(q.options);
        document.getElementById('instr_question_action').value = 'update-question';
        document.getElementById('instr_question_id').value = q.id;
        document.getElementById('instr_question_exam_id').value = examId;
        document.getElementById('instr_question_text').value = q.question_text||'';
        document.getElementById('instr_option_a').value = opts.A;
        document.getElementById('instr_option_b').value = opts.B;
        document.getElementById('instr_option_c').value = opts.C;
        document.getElementById('instr_option_d').value = opts.D;
        document.getElementById('instr_correct_option').value = instrGetCorrectLabel(q.correct_option);
        document.getElementById('instr_question_marks').value = q.marks||'1';
        document.getElementById('instrQuestionModalTitle').innerHTML = '<i class="fas fa-question-circle me-2"></i>Edit Question';
        new bootstrap.Modal(document.getElementById('instrQuestionModal')).show();
      } else {
        toastr.error('Failed to load question');
      }
    });
}

function saveInstructorQuestion() {
  const form = document.getElementById('instrQuestionForm');
  if (!form.checkValidity()) { form.reportValidity(); return; }
  const data = Object.fromEntries(new FormData(form));
  data.csrf_token = csrfToken;
  data.options = JSON.stringify({A:data.option_a, B:data.option_b, C:data.option_c, D:data.option_d});
  fetch('/api/exams', {
    method:'POST',
    headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
    body:JSON.stringify(data)
  }).then(r=>r.json()).then(d=>{
    if (d.success) {
      toastr.success(d.message||'Saved');
      bootstrap.Modal.getInstance(document.getElementById('instrQuestionModal')).hide();
      viewQuestionsInstructor(instrCurrentExamId);
    } else {
      toastr.error(d.error||d.message||'Error saving question');
    }
  });
}

function deleteInstructorQuestion(id) {
  Swal.fire({title:'Delete Question?', text:'This cannot be undone.', icon:'warning', showCancelButton:true, confirmButtonColor:'#dc3545', confirmButtonText:'Delete'}).then(r=>{
    if (r.isConfirmed) {
      fetch('/api/exams', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
        body:JSON.stringify({action:'delete-question', id:id, csrf_token:csrfToken})
      }).then(r=>r.json()).then(d=>{
        if (d.success) { toastr.success('Question deleted'); viewQuestionsInstructor(instrCurrentExamId); }
        else toastr.error(d.error||d.message||'Error');
      });
    }
  });
}

// ===================== STUDENT ATTEMPTS =====================
let instrCurrentAttemptsExamId = '';

function viewAttemptsInstructor(examId, examTitle) {
  instrCurrentAttemptsExamId = examId;
  document.getElementById('instrAttemptsExamTitle').textContent = examTitle;
  document.getElementById('instrAttemptsList').innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';
  new bootstrap.Modal(document.getElementById('instrAttemptsModal')).show();

  fetch('/api/exams?action=get-attempts&exam_id=' + examId, {headers:{'X-CSRF-TOKEN':csrfToken}})
    .then(r=>r.json()).then(d=>{
      if (d.success) {
        let html = '';
        const students = d.data || [];
        if (students.length === 0) {
          html = '<div class="text-center py-4 text-muted"><i class="fas fa-inbox fa-3x mb-2"></i><p>No attempts yet</p></div>';
        } else {
          html = '<div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th>#</th><th>Student</th><th>Email</th><th>Attempts</th><th>Best Score</th><th>Status</th><th>Violations</th><th>Action</th></tr></thead><tbody>';
          students.forEach((s, i) => {
            const statusBadge = s.best_status === 'passed' ? 'bg-success' : 'bg-danger';
            const statusText = s.best_status === 'passed' ? 'Passed' : 'Failed';
            const attColor = s.attempt_count >= 3 ? 'text-danger fw-bold' : '';
            const vTotal = s.total_violations || 0;
            const vBadge = vTotal > 0 ? `<span class="badge bg-danger">${vTotal}</span>` : `<span class="badge bg-secondary">0</span>`;
            const proctorBtn = s.has_proctor_data ? `<button class="btn btn-sm btn-outline-info ms-1" onclick="viewInstructorProctorData('${s.user_id}','${(s.name||'Student').replace(/'/g,"\\'")}')"><i class="fas fa-camera"></i></button>` : '';
            html += `<tr>
              <td>${i+1}</td>
              <td>${s.name||'N/A'}</td>
              <td>${s.email||''}</td>
              <td><span class="${attColor}">${s.attempt_count}/3</span></td>
              <td>${s.best_score}/${s.total_marks}</td>
              <td><span class="badge ${statusBadge}">${statusText}</span></td>
              <td>${vBadge}</td>
              <td>
                <button class="btn btn-sm btn-outline-warning" onclick="resetInstructorAttempts('${s.user_id}','${(s.name||'Student').replace(/'/g,"\\'")}')"><i class="fas fa-redo"></i></button>
                ${proctorBtn}
              </td>
            </tr>`;
          });
          html += '</tbody></table></div>';
        }
        document.getElementById('instrAttemptsList').innerHTML = html;
      } else {
        document.getElementById('instrAttemptsList').innerHTML = '<p class="text-danger">Failed to load attempts</p>';
      }
    });
}

function resetInstructorAttempts(userId, studentName) {
  Swal.fire({
    title: 'Reset Attempts?',
    html: `This will delete all exam attempts for <strong>${studentName}</strong>. They can take the exam again.`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#f0ad4e',
    confirmButtonText: 'Yes, Reset'
  }).then(r=>{
    if (r.isConfirmed) {
      fetch('/api/exams', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
        body:JSON.stringify({action:'reset-attempts', exam_id:instrCurrentAttemptsExamId, user_id:userId, csrf_token:csrfToken})
      }).then(r=>r.json()).then(d=>{
        if (d.success) {
          toastr.success(d.message||'Attempts reset');
          viewAttemptsInstructor(instrCurrentAttemptsExamId, document.getElementById('instrAttemptsExamTitle').textContent);
        } else {
          toastr.error(d.message||'Error');
        }
      });
    }
  });
}

// ===================== PROCTOR DATA =====================
function viewInstructorProctorData(userId, studentName) {
  document.getElementById('instrProctorStudentName').textContent = studentName;
  document.getElementById('instrProctorSummary').innerHTML = '<div class="col-12 text-center py-3"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';
  document.getElementById('instrProctorCaptureGrid').innerHTML = '';
  document.getElementById('instrProctorViolationList').innerHTML = '';
  var firstTab = document.querySelector('#instrProctorTabs .nav-link');
  if (firstTab) new bootstrap.Tab(firstTab).show();
  new bootstrap.Modal(document.getElementById('instrProctorModal')).show();

  fetch('/api/exams?action=get-proctor-data&exam_id=' + instrCurrentAttemptsExamId + '&user_id=' + userId, {headers:{'X-CSRF-TOKEN':csrfToken}})
    .then(r=>r.json()).then(d=>{
      if (!d.success) {
        document.getElementById('instrProctorSummary').innerHTML = '<div class="col-12"><div class="alert alert-danger">Failed to load proctoring data</div></div>';
        return;
      }
      const data = d.data;
      document.getElementById('instrProctorSummary').innerHTML = `
        <div class="col-md-4">
          <div class="card border-0 bg-primary bg-opacity-10 text-center p-3">
            <div class="fs-2 fw-bold text-primary">${data.total_captures}</div>
            <div class="small text-muted">Webcam Captures</div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 ${data.total_violations > 0 ? 'bg-danger bg-opacity-10' : 'bg-success bg-opacity-10'} text-center p-3">
            <div class="fs-2 fw-bold ${data.total_violations > 0 ? 'text-danger' : 'text-success'}">${data.total_violations}</div>
            <div class="small text-muted">Violations Detected</div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 bg-info bg-opacity-10 text-center p-3">
            <div class="fs-2 fw-bold text-info">${data.total_violations > 0 ? 'Suspicious' : 'Clean'}</div>
            <div class="small text-muted">Integrity Status</div>
          </div>
        </div>`;

      let captureHtml = '';
      if (!data.captures.length) {
        captureHtml = '<div class="col-12 text-center py-4 text-muted"><i class="fas fa-camera-slash fa-3x mb-2" style="opacity:0.3;"></i><p>No webcam captures recorded</p></div>';
      } else {
        data.captures.forEach(function(cap) {
          captureHtml += `
            <div class="col-6 col-md-4 col-lg-3">
              <div class="card border shadow-sm h-100">
                <img src="${cap.image_path}" class="card-img-top" style="height:140px;object-fit:cover;cursor:pointer;" onclick="window.open('${cap.image_path}','_blank')">
                <div class="card-body p-2 text-center">
                  <small class="text-muted d-block">${cap.captured_at||''}</small>
                  <small class="text-muted">Attempt ${cap.attempt_number||'?'}</small>
                  ${cap.event_detail === 'violation_capture' ? '<br><span class="badge bg-danger mt-1">Violation</span>' : ''}
                </div>
              </div>
            </div>`;
        });
      }
      document.getElementById('instrProctorCaptureGrid').innerHTML = captureHtml;

      let violationHtml = '';
      if (!data.violations.length) {
        violationHtml = '<div class="text-center py-4 text-muted"><i class="fas fa-check-circle fa-3x mb-2 text-success" style="opacity:0.5;"></i><p>No violations recorded</p></div>';
      } else {
        violationHtml = '<div class="table-responsive"><table class="table table-sm table-striped"><thead><tr><th>#</th><th>Type</th><th>Detail</th><th>Attempt</th><th>Time</th></tr></thead><tbody>';
        data.violations.forEach(function(v, idx) {
          violationHtml += `<tr>
            <td>${idx+1}</td>
            <td>${v.event_type||'N/A'}</td>
            <td>${v.event_detail||''}</td>
            <td>${v.attempt_number||'?'}</td>
            <td><small>${v.captured_at||''}</small></td>
          </tr>`;
        });
        violationHtml += '</tbody></table></div>';
      }
      document.getElementById('instrProctorViolationList').innerHTML = violationHtml;
    }).catch(function(err) {
      document.getElementById('instrProctorSummary').innerHTML = '<div class="col-12"><div class="alert alert-danger">Error: ' + err.message + '</div></div>';
    });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/instructor.php';
