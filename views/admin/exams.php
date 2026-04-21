<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('admin.manage_exams');

$exams = $db->getAll('exams');
$modules = $db->getAll('modules');
$courses = $db->getAll('courses');
$questions = $db->getAll('questions');
$examResults = $db->getAll('exam_results');

$attemptsByExam = [];
foreach ($examResults as $r) {
    $eid = $r['exam_id'] ?? '';
    if (!isset($attemptsByExam[$eid])) $attemptsByExam[$eid] = [];
    $uid = $r['user_id'] ?? '';
    if (!isset($attemptsByExam[$eid][$uid])) $attemptsByExam[$eid][$uid] = 0;
    $attemptsByExam[$eid][$uid]++;
}

$moduleMap = [];
foreach ($modules as $m) {
    $moduleMap[$m['id']] = $m;
}
$courseMap = [];
foreach ($courses as $c) {
    $courseMap[$c['id']] = $c['title'] ?? '';
}

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-file-alt me-2"></i><?php echo sanitize($lang->get('admin.manage_exams')); ?></h4>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#examModal" onclick="resetExamForm()">
    <i class="fas fa-plus me-1"></i><?php echo sanitize($lang->get('admin.add_exam')); ?>
  </button>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <div class="table-responsive">
    <table class="table table-hover datatable w-100">
      <thead>
        <tr>
          <th>#</th>
          <th><?php echo sanitize($lang->get('exams.available_exams')); ?></th>
          <th>Module</th>
          <th><?php echo sanitize($lang->get('courses.course_detail')); ?></th>
          <th><?php echo sanitize($lang->get('exams.duration')); ?></th>
          <th><?php echo sanitize($lang->get('exams.total_marks')); ?></th>
          <th><?php echo sanitize($lang->get('exams.pass_marks')); ?></th>
          <th>Question Bank</th>
          <th>Per Exam</th>
          <th>In Marksheet</th>
          <th>Attempts</th>
          <th><?php echo sanitize($lang->get('common.actions')); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php $idx = 1; foreach ($exams as $ex): ?>
          <?php
            $mod = $moduleMap[$ex['module_id'] ?? ''] ?? null;
            $courseName = '';
            if ($mod) $courseName = $courseMap[$mod['course_id'] ?? ''] ?? '';
            $qCount = count(array_filter($questions, fn($q) => ($q['exam_id'] ?? '') === $ex['id']));
          ?>
          <tr>
            <td><?php echo $idx++; ?></td>
            <td><?php echo sanitize($ex['title'] ?? ''); ?></td>
            <td><?php echo sanitize($mod['title'] ?? '-'); ?></td>
            <td><?php echo sanitize($courseName); ?></td>
            <td><?php echo sanitize($ex['duration_minutes'] ?? ''); ?> min</td>
            <td><?php echo sanitize($ex['total_marks'] ?? ''); ?></td>
            <td><?php echo sanitize($ex['pass_marks'] ?? ''); ?></td>
            <?php
              $qPerExam = intval($ex['questions_per_exam'] ?? 0);
              $qPerExamLabel = $qPerExam > 0 ? $qPerExam : 'All';
            ?>
            <td>
              <button class="btn btn-sm btn-outline-info" onclick="viewQuestions('<?php echo sanitize($ex['id']); ?>')">
                <i class="fas fa-database"></i> <?php echo $qCount; ?>
              </button>
            </td>
            <td>
              <span class="badge bg-<?php echo ($qPerExam > 0 && $qPerExam < $qCount) ? 'warning' : 'secondary'; ?>">
                <?php echo $qPerExamLabel; ?>
              </span>
            </td>
            <td>
              <?php if (($ex['include_in_marksheet'] ?? 'false') === 'true'): ?>
                <span class="badge bg-success"><i class="fas fa-check me-1"></i>Yes</span>
              <?php else: ?>
                <span class="badge bg-secondary">No</span>
              <?php endif; ?>
            </td>
            <?php
              $examAttempts = $attemptsByExam[$ex['id']] ?? [];
              $studentCount = count($examAttempts);
              $totalAttempts = array_sum($examAttempts);
            ?>
            <td>
              <button class="btn btn-sm btn-outline-<?php echo $studentCount > 0 ? 'success' : 'secondary'; ?>" onclick="viewAttempts('<?php echo sanitize($ex['id']); ?>', '<?php echo sanitize(addslashes($ex['title'] ?? '')); ?>')">
                <i class="fas fa-users"></i> <?php echo $studentCount; ?> <small class="text-muted">(<?php echo $totalAttempts; ?>)</small>
              </button>
            </td>
            <td>
              <button class="btn btn-sm btn-outline-success" onclick="addQuestion('<?php echo sanitize($ex['id']); ?>')"><i class="fas fa-plus"></i></button>
              <button class="btn btn-sm btn-outline-primary" onclick="editExam('<?php echo sanitize($ex['id']); ?>')"><i class="fas fa-edit"></i></button>
              <button class="btn btn-sm btn-outline-danger" onclick="deleteExam('<?php echo sanitize($ex['id']); ?>')"><i class="fas fa-trash"></i></button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div id="questionsPanel" class="card border-0 shadow-sm mb-4" style="display:none;">
  <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
    <h5 class="mb-0"><i class="fas fa-question-circle me-2"></i><?php echo sanitize($lang->get('exams.questions')); ?> - <span id="questionsExamTitle"></span></h5>
    <button class="btn btn-sm btn-primary" onclick="addQuestion(currentExamId)"><i class="fas fa-plus me-1"></i><?php echo sanitize($lang->get('admin.add_question')); ?></button>
  </div>
  <div class="card-body">
    <div id="questionsList"></div>
  </div>
</div>

<div class="modal fade" id="examModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="examModalTitle"><?php echo sanitize($lang->get('admin.add_exam')); ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="examForm">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="create_exam" id="examAction">
        <input type="hidden" name="id" id="examId">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label"><?php echo sanitize($lang->get('exams.available_exams')); ?> (EN)</label>
            <input type="text" class="form-control" name="title" id="examTitle" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Module</label>
            <select class="form-select" name="module_id" id="examModuleId" required>
              <option value=""><?php echo sanitize($lang->get('common.select')); ?></option>
              <?php foreach ($modules as $m): ?>
                <option value="<?php echo sanitize($m['id']); ?>"><?php echo sanitize($m['title'] ?? ''); ?> (<?php echo sanitize($courseMap[$m['course_id'] ?? ''] ?? ''); ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-3">
            <div class="col-md-3">
              <label class="form-label"><?php echo sanitize($lang->get('exams.duration')); ?></label>
              <input type="number" class="form-control" name="duration_minutes" id="examDuration" required>
            </div>
            <div class="col-md-3">
              <label class="form-label"><?php echo sanitize($lang->get('exams.total_marks')); ?></label>
              <input type="number" class="form-control" name="total_marks" id="examTotalMarks" required>
            </div>
            <div class="col-md-3">
              <label class="form-label"><?php echo sanitize($lang->get('exams.pass_marks')); ?></label>
              <input type="number" class="form-control" name="pass_marks" id="examPassMarks" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Questions Per Exam</label>
              <input type="number" class="form-control" name="questions_per_exam" id="examQuestionsPerExam" min="0" placeholder="All">
              <div class="form-text small">0 or blank = all questions</div>
            </div>
          </div>
          <div class="mt-3">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" name="include_in_marksheet" id="examIncludeMarksheet" value="true">
              <label class="form-check-label fw-semibold" for="examIncludeMarksheet">Include in Marksheet</label>
            </div>
            <div class="form-text small">When enabled, this exam will appear as a subject in the student's auto-generated marksheet.</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo sanitize($lang->get('common.cancel')); ?></button>
          <button type="submit" class="btn btn-primary"><?php echo sanitize($lang->get('common.save')); ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="questionModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="questionModalTitle"><?php echo sanitize($lang->get('admin.add_question')); ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="questionForm">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="create_question" id="questionAction">
        <input type="hidden" name="id" id="questionId">
        <input type="hidden" name="exam_id" id="questionExamId">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Question (EN)</label>
            <textarea class="form-control" name="question_text" id="questionText" rows="3" required></textarea>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Option A</label>
              <input type="text" class="form-control" name="option_a" id="optionA" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Option B</label>
              <input type="text" class="form-control" name="option_b" id="optionB" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Option C</label>
              <input type="text" class="form-control" name="option_c" id="optionC" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Option D</label>
              <input type="text" class="form-control" name="option_d" id="optionD" required>
            </div>
          </div>
          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <label class="form-label">Correct Option</label>
              <select class="form-select" name="correct_option" id="correctOption" required>
                <option value="A">A</option>
                <option value="B">B</option>
                <option value="C">C</option>
                <option value="D">D</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Marks</label>
              <input type="number" class="form-control" name="marks" id="questionMarks" required>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo sanitize($lang->get('common.cancel')); ?></button>
          <button type="submit" class="btn btn-primary"><?php echo sanitize($lang->get('common.save')); ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="attemptsModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-users me-2"></i>Student Attempts - <span id="attemptsExamTitle"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-info small py-2">
          <i class="fas fa-info-circle me-1"></i> Max 3 attempts allowed per student. Use Reset to clear all attempts for a student.
        </div>
        <div id="attemptsList">
          <div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="proctorModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title"><i class="fas fa-shield-alt me-2"></i>Proctoring Data - <span id="proctorStudentName"></span></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="proctorSummary" class="row g-3 mb-4"></div>
        <ul class="nav nav-tabs mb-3" id="proctorTabs">
          <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#proctorCaptures"><i class="fas fa-camera me-1"></i>Webcam Captures</a></li>
          <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#proctorViolations"><i class="fas fa-exclamation-triangle me-1"></i>Violations</a></li>
        </ul>
        <div class="tab-content">
          <div class="tab-pane fade show active" id="proctorCaptures">
            <div id="proctorCaptureGrid" class="row g-2"></div>
          </div>
          <div class="tab-pane fade" id="proctorViolations">
            <div id="proctorViolationList"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  $('.datatable').DataTable({responsive:true, dom:'Bfrtip', buttons:['csv','excel','print']});
});

const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
let currentExamId = '';

function resetExamForm() {
  document.getElementById('examForm').reset();
  document.getElementById('examAction').value = 'create-exam';
  document.getElementById('examId').value = '';
  document.getElementById('examQuestionsPerExam').value = '';
  document.getElementById('examIncludeMarksheet').checked = false;
  document.getElementById('examModalTitle').textContent = '<?php echo sanitize($lang->get('admin.add_exam')); ?>';
}

function editExam(id) {
  fetch('/api/exams?action=get-exam&id=' + id, {headers:{'X-CSRF-TOKEN':csrfToken}})
    .then(r=>r.json()).then(d=>{
      if(d.success && d.data) {
        const e = d.data;
        document.getElementById('examAction').value = 'update-exam';
        document.getElementById('examId').value = e.id;
        document.getElementById('examTitle').value = e.title||'';
        document.getElementById('examModuleId').value = e.module_id||'';
        document.getElementById('examDuration').value = e.duration_minutes||'';
        document.getElementById('examTotalMarks').value = e.total_marks||'';
        document.getElementById('examPassMarks').value = e.pass_marks||'';
        document.getElementById('examQuestionsPerExam').value = e.questions_per_exam||'';
        document.getElementById('examIncludeMarksheet').checked = (e.include_in_marksheet === 'true');
        document.getElementById('examModalTitle').textContent = 'Edit Exam';
        new bootstrap.Modal(document.getElementById('examModal')).show();
      }
    });
}

document.getElementById('examForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(this));
  data.csrf_token = csrfToken;
  data.include_in_marksheet = document.getElementById('examIncludeMarksheet').checked ? 'true' : 'false';
  fetch('/api/exams', {
    method:'POST',
    headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
    body:JSON.stringify(data)
  }).then(r=>r.json()).then(d=>{
    if(d.success) { toastr.success(d.message||'Saved'); location.reload(); }
    else toastr.error(d.error||'Error');
  });
});

function deleteExam(id) {
  Swal.fire({title:'<?php echo sanitize($lang->get('common.confirm_delete')); ?>',icon:'warning',showCancelButton:true,confirmButtonColor:'#dc3545'}).then(r=>{
    if(r.isConfirmed){
      fetch('/api/exams', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
        body:JSON.stringify({action:'delete-exam',id:id,csrf_token:csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) { toastr.success('Deleted'); location.reload(); }
        else toastr.error(d.error||'Error');
      });
    }
  });
}

function parseOptions(raw) {
  let opts = raw;
  if (typeof opts === 'string') { try { opts = JSON.parse(opts); } catch(e) { opts = {}; } }
  if (Array.isArray(opts)) {
    return { A: opts[0]||'', B: opts[1]||'', C: opts[2]||'', D: opts[3]||'' };
  }
  return { A: opts.A||opts.a||'', B: opts.B||opts.b||'', C: opts.C||opts.c||'', D: opts.D||opts.d||'' };
}

function getCorrectLabel(val, opts) {
  if (val === '0' || val === 0) return 'A';
  if (val === '1' || val === 1) return 'B';
  if (val === '2' || val === 2) return 'C';
  if (val === '3' || val === 3) return 'D';
  return val || 'A';
}

function viewQuestions(examId) {
  currentExamId = examId;
  fetch('/api/exams?action=get-questions-admin&exam_id=' + examId, {headers:{'X-CSRF-TOKEN':csrfToken}})
    .then(r=>r.json()).then(d=>{
      if(d.success) {
        document.getElementById('questionsExamTitle').textContent = d.exam_title||'';
        let html = '';
        if(d.questions && d.questions.length) {
          d.questions.forEach((q, i) => {
            const opts = parseOptions(q.options);
            const correctLabel = getCorrectLabel(q.correct_option, opts);
            html += `<div class="card mb-2"><div class="card-body">
              <div class="d-flex justify-content-between">
                <strong>Q${i+1}. ${q.question_text||''}</strong>
                <div>
                  <button class="btn btn-sm btn-outline-primary" onclick="editQuestion('${q.id}','${examId}')"><i class="fas fa-edit"></i></button>
                  <button class="btn btn-sm btn-outline-danger" onclick="deleteQuestion('${q.id}')"><i class="fas fa-trash"></i></button>
                </div>
              </div>
              <div class="row mt-2">
                <div class="col-6"><span class="${correctLabel==='A'?'text-success fw-bold':''}">A: ${opts.A}</span></div>
                <div class="col-6"><span class="${correctLabel==='B'?'text-success fw-bold':''}">B: ${opts.B}</span></div>
                <div class="col-6"><span class="${correctLabel==='C'?'text-success fw-bold':''}">C: ${opts.C}</span></div>
                <div class="col-6"><span class="${correctLabel==='D'?'text-success fw-bold':''}">D: ${opts.D}</span></div>
              </div>
              <div class="mt-1"><span class="badge bg-success">Correct: ${correctLabel}</span> <span class="badge bg-secondary">Marks: ${q.marks||''}</span></div>
            </div></div>`;
          });
        } else {
          html = '<p class="text-muted"><?php echo sanitize($lang->get('common.no_data')); ?></p>';
        }
        document.getElementById('questionsList').innerHTML = html;
        document.getElementById('questionsPanel').style.display = 'block';
        document.getElementById('questionsPanel').scrollIntoView({behavior:'smooth'});
      }
    });
}

function addQuestion(examId) {
  document.getElementById('questionForm').reset();
  document.getElementById('questionAction').value = 'add-question';
  document.getElementById('questionId').value = '';
  document.getElementById('questionExamId').value = examId;
  document.getElementById('questionModalTitle').textContent = '<?php echo sanitize($lang->get('admin.add_question')); ?>';
  new bootstrap.Modal(document.getElementById('questionModal')).show();
}

function editQuestion(qId, examId) {
  fetch('/api/exams?action=get-question&id=' + qId, {headers:{'X-CSRF-TOKEN':csrfToken}})
    .then(r=>r.json()).then(d=>{
      if(d.success && d.data) {
        const q = d.data;
        const opts = parseOptions(q.options);
        document.getElementById('questionAction').value = 'update-question';
        document.getElementById('questionId').value = q.id;
        document.getElementById('questionExamId').value = examId;
        document.getElementById('questionText').value = q.question_text||'';
        document.getElementById('optionA').value = opts.A;
        document.getElementById('optionB').value = opts.B;
        document.getElementById('optionC').value = opts.C;
        document.getElementById('optionD').value = opts.D;
        document.getElementById('correctOption').value = getCorrectLabel(q.correct_option, opts);
        document.getElementById('questionMarks').value = q.marks||'';
        document.getElementById('questionModalTitle').textContent = 'Edit Question';
        new bootstrap.Modal(document.getElementById('questionModal')).show();
      }
    });
}

document.getElementById('questionForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(this));
  data.csrf_token = csrfToken;
  data.options = JSON.stringify({A:data.option_a,B:data.option_b,C:data.option_c,D:data.option_d});
  fetch('/api/exams', {
    method:'POST',
    headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
    body:JSON.stringify(data)
  }).then(r=>r.json()).then(d=>{
    if(d.success) { toastr.success(d.message||'Saved'); bootstrap.Modal.getInstance(document.getElementById('questionModal')).hide(); viewQuestions(currentExamId); }
    else toastr.error(d.error||'Error');
  });
});

function deleteQuestion(id) {
  Swal.fire({title:'<?php echo sanitize($lang->get('common.confirm_delete')); ?>',icon:'warning',showCancelButton:true,confirmButtonColor:'#dc3545'}).then(r=>{
    if(r.isConfirmed){
      fetch('/api/exams', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
        body:JSON.stringify({action:'delete-question',id:id,csrf_token:csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) { toastr.success('Deleted'); viewQuestions(currentExamId); }
        else toastr.error(d.error||'Error');
      });
    }
  });
}

let currentAttemptsExamId = '';

function viewAttempts(examId, examTitle) {
  currentAttemptsExamId = examId;
  document.getElementById('attemptsExamTitle').textContent = examTitle;
  document.getElementById('attemptsList').innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';
  new bootstrap.Modal(document.getElementById('attemptsModal')).show();

  fetch('/api/exams?action=get-attempts&exam_id=' + examId, {headers:{'X-CSRF-TOKEN':csrfToken}})
    .then(r=>r.json()).then(d=>{
      if(d.success) {
        let html = '';
        const students = d.data || [];
        if(students.length === 0) {
          html = '<div class="text-center py-4 text-muted"><i class="fas fa-inbox fa-3x mb-2"></i><p>No attempts yet</p></div>';
        } else {
          html = '<div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th>#</th><th>Student</th><th>Email</th><th>Attempts</th><th>Best Score</th><th>Status</th><th>Violations</th><th>Action</th></tr></thead><tbody>';
          students.forEach((s, i) => {
            const statusBadge = s.best_status === 'passed' ? 'bg-success' : 'bg-danger';
            const statusText = s.best_status === 'passed' ? 'Passed' : 'Failed';
            const attemptsColor = s.attempt_count >= 3 ? 'text-danger fw-bold' : '';
            const vTotal = s.total_violations || 0;
            const vBadge = vTotal > 0 ? `<span class="badge bg-danger">${vTotal}</span>` : `<span class="badge bg-secondary">0</span>`;
            const proctorBtn = s.has_proctor_data ? `<button class="btn btn-sm btn-outline-info ms-1" onclick="viewProctorData('${s.user_id}','${(s.name||'Student').replace(/'/g,"\\'")}')"><i class="fas fa-camera"></i></button>` : '';
            html += `<tr>
              <td>${i+1}</td>
              <td>${s.name||'N/A'}</td>
              <td>${s.email||''}</td>
              <td><span class="${attemptsColor}">${s.attempt_count}/3</span></td>
              <td>${s.best_score}/${s.total_marks}</td>
              <td><span class="badge ${statusBadge}">${statusText}</span></td>
              <td>${vBadge}</td>
              <td>
                <button class="btn btn-sm btn-outline-warning" onclick="resetAttempts('${s.user_id}','${s.name||"Student"}')" title="Reset all attempts"><i class="fas fa-redo"></i></button>
                ${proctorBtn}
              </td>
            </tr>`;
          });
          html += '</tbody></table></div>';
        }
        document.getElementById('attemptsList').innerHTML = html;
      } else {
        document.getElementById('attemptsList').innerHTML = '<p class="text-danger">Failed to load attempts</p>';
      }
    });
}

function resetAttempts(userId, studentName) {
  Swal.fire({
    title: 'Reset Attempts?',
    html: `This will delete all exam attempts for <strong>${studentName}</strong>. They can take the exam again (up to 3 times).`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#f0ad4e',
    confirmButtonText: 'Yes, Reset'
  }).then(r=>{
    if(r.isConfirmed){
      fetch('/api/exams', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
        body:JSON.stringify({action:'reset-attempts', exam_id:currentAttemptsExamId, user_id:userId, csrf_token:csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) {
          toastr.success(d.message||'Attempts reset');
          viewAttempts(currentAttemptsExamId, document.getElementById('attemptsExamTitle').textContent);
        } else {
          toastr.error(d.message||'Error');
        }
      });
    }
  });
}

function viewProctorData(userId, studentName) {
  document.getElementById('proctorStudentName').textContent = studentName;
  document.getElementById('proctorSummary').innerHTML = '<div class="col-12 text-center py-3"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';
  document.getElementById('proctorCaptureGrid').innerHTML = '';
  document.getElementById('proctorViolationList').innerHTML = '';
  var proctorTabEl = document.querySelector('#proctorTabs .nav-link.active');
  if (!proctorTabEl || !proctorTabEl.getAttribute('href').includes('Captures')) {
    var firstTab = document.querySelector('#proctorTabs .nav-link');
    if (firstTab) new bootstrap.Tab(firstTab).show();
  }
  new bootstrap.Modal(document.getElementById('proctorModal')).show();

  fetch('/api/exams?action=get-proctor-data&exam_id=' + currentAttemptsExamId + '&user_id=' + userId, {headers:{'X-CSRF-TOKEN':csrfToken}})
    .then(r=>r.json()).then(d=>{
      if (!d.success) {
        document.getElementById('proctorSummary').innerHTML = '<div class="col-12"><div class="alert alert-danger">Failed to load proctoring data</div></div>';
        return;
      }
      const data = d.data;

      document.getElementById('proctorSummary').innerHTML = `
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
      if (data.captures.length === 0) {
        captureHtml = '<div class="col-12 text-center py-4 text-muted"><i class="fas fa-camera-slash fa-3x mb-2" style="opacity:0.3;"></i><p>No webcam captures recorded</p></div>';
      } else {
        data.captures.forEach(function(cap, idx) {
          captureHtml += `
            <div class="col-6 col-md-4 col-lg-3">
              <div class="card border shadow-sm h-100">
                <img src="${cap.image_path}" class="card-img-top" style="height:140px;object-fit:cover;cursor:pointer;" onclick="window.open('${cap.image_path}','_blank')" title="Click to enlarge">
                <div class="card-body p-2 text-center">
                  <small class="text-muted d-block">${cap.captured_at || ''}</small>
                  <small class="text-muted">Attempt ${cap.attempt_number || '?'}</small>
                  ${cap.event_detail === 'violation_capture' ? '<br><span class="badge bg-danger mt-1">Violation</span>' : ''}
                </div>
              </div>
            </div>`;
        });
      }
      document.getElementById('proctorCaptureGrid').innerHTML = captureHtml;

      let violationHtml = '';
      if (data.violations.length === 0) {
        violationHtml = '<div class="text-center py-4 text-muted"><i class="fas fa-check-circle fa-3x mb-2 text-success" style="opacity:0.5;"></i><p>No violations recorded - Student behavior was clean</p></div>';
      } else {
        violationHtml = '<div class="table-responsive"><table class="table table-sm table-striped"><thead><tr><th>#</th><th>Type</th><th>Detail</th><th>Attempt</th><th>Time</th></tr></thead><tbody>';
        data.violations.forEach(function(v, idx) {
          var typeIcon = v.event_type === 'violation' ? '<i class="fas fa-exclamation-triangle text-danger me-1"></i>' : '<i class="fas fa-info-circle text-warning me-1"></i>';
          violationHtml += `<tr>
            <td>${idx+1}</td>
            <td>${typeIcon}${v.event_type || 'N/A'}</td>
            <td>${v.event_detail || ''}</td>
            <td>${v.attempt_number || '?'}</td>
            <td><small>${v.captured_at || ''}</small></td>
          </tr>`;
        });
        violationHtml += '</tbody></table></div>';
      }
      document.getElementById('proctorViolationList').innerHTML = violationHtml;
    }).catch(function(err) {
      document.getElementById('proctorSummary').innerHTML = '<div class="col-12"><div class="alert alert-danger">Error: ' + err.message + '</div></div>';
    });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
