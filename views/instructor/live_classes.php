<?php
global $db, $auth, $lang;
$auth->requireAuth('instructor');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = $lang->get('live_classes.upcoming');

$myCourses = $db->where('courses', 'instructor_id', $userId);
$myClasses = $db->where('live_classes', 'instructor_id', $userId);

$nowTs = time();
foreach ($myClasses as &$class) {
    $course = $db->getById('courses', $class['course_id'] ?? '');
    $class['course_title'] = '';
    if ($course) {
        $class['course_title'] = $course['title'];
    }
    $scheduledTs = strtotime($class['scheduled_at'] ?? '');
    $endTs = $scheduledTs + (intval($class['duration_minutes'] ?? 60) * 60);
    $dbStatus = $class['status'] ?? '';
    if ($dbStatus === 'live') {
        $class['live_status'] = 'live';
    } elseif ($dbStatus === 'completed') {
        $class['live_status'] = 'completed';
    } elseif ($dbStatus === 'scheduled') {
        $class['live_status'] = 'scheduled';
    } elseif ($nowTs > $endTs) {
        $class['live_status'] = 'completed';
    } elseif ($scheduledTs > $nowTs) {
        $class['live_status'] = 'scheduled';
    } else {
        $class['live_status'] = 'scheduled';
    }
}
unset($class);

$now = date('Y-m-d H:i:s');
$liveClasses = array_filter($myClasses, fn($c) => ($c['live_status'] ?? '') === 'live');
$upcoming = array_filter($myClasses, fn($c) => ($c['live_status'] ?? '') === 'scheduled');
$completed = array_filter($myClasses, fn($c) => ($c['live_status'] ?? '') === 'completed');
$liveClasses = $db->orderBy(array_values($liveClasses), 'scheduled_at', 'asc');
$upcoming = $db->orderBy(array_values($upcoming), 'scheduled_at', 'asc');
$completed = $db->orderBy(array_values($completed), 'scheduled_at', 'desc');

$activeTab = $_GET['tab'] ?? 'upcoming';

ob_start();
?>

<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0"><i class="fas fa-video me-2"></i><?php echo sanitize($lang->get('live_classes.upcoming')); ?></h3>
    <button class="btn btn-primary" onclick="openClassModal()">
      <i class="fas fa-plus me-1"></i><?php echo sanitize($lang->get('live_classes.schedule_class')); ?>
    </button>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="card border-0 shadow-sm bg-danger bg-opacity-10">
        <div class="card-body d-flex align-items-center gap-3 py-3">
          <div class="rounded-circle bg-danger bg-opacity-25 d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
            <i class="fas fa-broadcast-tower text-danger"></i>
          </div>
          <div>
            <div class="fw-bold fs-4 text-danger"><?php echo count($liveClasses); ?></div>
            <div class="text-muted small">Live Now</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card border-0 shadow-sm bg-primary bg-opacity-10">
        <div class="card-body d-flex align-items-center gap-3 py-3">
          <div class="rounded-circle bg-primary bg-opacity-25 d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
            <i class="fas fa-calendar-alt text-primary"></i>
          </div>
          <div>
            <div class="fw-bold fs-4 text-primary"><?php echo count($upcoming); ?></div>
            <div class="text-muted small">Scheduled</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card border-0 shadow-sm bg-success bg-opacity-10">
        <div class="card-body d-flex align-items-center gap-3 py-3">
          <div class="rounded-circle bg-success bg-opacity-25 d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
            <i class="fas fa-check-circle text-success"></i>
          </div>
          <div>
            <div class="fw-bold fs-4 text-success"><?php echo count($completed); ?></div>
            <div class="text-muted small">Completed</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <ul class="nav nav-pills mb-4 gap-2">
    <li class="nav-item">
      <a class="nav-link <?php echo $activeTab === 'upcoming' ? 'active' : ''; ?>" href="?tab=upcoming">
        <i class="fas fa-calendar me-1"></i>Upcoming & Scheduled
        <span class="badge bg-white text-primary ms-1"><?php echo count($upcoming); ?></span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?php echo $activeTab === 'live' ? 'active' : ''; ?> <?php echo count($liveClasses) > 0 ? 'bg-danger' : ''; ?>" href="?tab=live">
        <i class="fas fa-broadcast-tower me-1"></i>Live Now
        <?php if (count($liveClasses) > 0): ?>
          <span class="badge bg-white text-danger ms-1"><?php echo count($liveClasses); ?></span>
        <?php endif; ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?php echo $activeTab === 'completed' ? 'active' : ''; ?>" href="?tab=completed">
        <i class="fas fa-check-circle me-1"></i><?php echo sanitize($lang->get('live_classes.completed')); ?>
        <span class="badge bg-white text-secondary ms-1"><?php echo count($completed); ?></span>
      </a>
    </li>
  </ul>

  <?php
    if ($activeTab === 'live') {
      $classes = $liveClasses;
    } elseif ($activeTab === 'completed') {
      $classes = $completed;
    } else {
      $classes = $upcoming;
    }
  ?>

  <?php if (empty($classes)): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center py-5">
        <?php if ($activeTab === 'live'): ?>
          <i class="fas fa-broadcast-tower fa-4x text-muted mb-3"></i>
          <h5 class="text-muted">No classes are live right now</h5>
          <p class="text-muted small">Start a scheduled class to go live</p>
        <?php elseif ($activeTab === 'completed'): ?>
          <i class="fas fa-check-circle fa-4x text-muted mb-3"></i>
          <h5 class="text-muted">No completed classes yet</h5>
        <?php else: ?>
          <i class="fas fa-calendar-plus fa-4x text-muted mb-3"></i>
          <h5 class="text-muted"><?php echo sanitize($lang->get('live_classes.no_classes')); ?></h5>
          <button class="btn btn-primary mt-2" onclick="openClassModal()">
            <i class="fas fa-plus me-1"></i>Schedule Your First Class
          </button>
        <?php endif; ?>
      </div>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($classes as $class): ?>
        <?php
          $classTitle = $class['title'];
          $roomId = $class['room_id'] ?? '';
          $liveStatus = $class['live_status'] ?? '';
          $isLive = $liveStatus === 'live';
          $isCompleted = $liveStatus === 'completed';
          $isScheduled = $liveStatus === 'scheduled';
          $scheduledTs = strtotime($class['scheduled_at'] ?? '');
          $isPast = $scheduledTs <= $nowTs;
        ?>
        <div class="col-md-6 col-xl-4" id="class-card-<?php echo sanitize($class['id']); ?>">
          <div class="card border-0 shadow-sm h-100 <?php echo $isLive ? 'border-start border-4 border-danger' : ''; ?> <?php echo $isCompleted ? 'border-start border-4 border-success' : ''; ?>">
            <div class="card-body d-flex flex-column">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <h5 class="card-title mb-0 flex-grow-1"><?php echo sanitize($classTitle); ?></h5>
                <?php if ($isLive): ?>
                  <span class="badge bg-danger ms-2 live-pulse"><i class="fas fa-circle me-1" style="font-size:0.5rem;vertical-align:middle;"></i>LIVE</span>
                <?php elseif ($isCompleted): ?>
                  <span class="badge bg-success ms-2"><i class="fas fa-check me-1"></i>Completed</span>
                <?php else: ?>
                  <span class="badge bg-info ms-2"><i class="fas fa-clock me-1"></i>Scheduled</span>
                <?php endif; ?>
              </div>

              <p class="text-muted small mb-2"><i class="fas fa-book me-1"></i><?php echo sanitize($class['course_title']); ?></p>

              <div class="mb-3">
                <div class="d-flex align-items-center gap-2 mb-1">
                  <i class="fas fa-calendar text-muted" style="width:16px;"></i>
                  <span class="small"><?php echo formatDate($class['scheduled_at'] ?? ''); ?></span>
                </div>
                <div class="d-flex align-items-center gap-2 mb-1">
                  <i class="fas fa-clock text-muted" style="width:16px;"></i>
                  <span class="small"><?php echo sanitize($class['duration_minutes'] ?? ''); ?> minutes</span>
                </div>
                <?php if (!empty($roomId)): ?>
                <div class="d-flex align-items-center gap-2">
                  <i class="fas fa-door-open text-muted" style="width:16px;"></i>
                  <span class="small text-muted">Room: <?php echo sanitize($roomId); ?></span>
                </div>
                <?php endif; ?>
              </div>

              <div class="mt-auto">
                <?php if ($isLive): ?>
                  <div class="d-flex gap-2 mb-2">
                    <button class="btn btn-danger flex-fill" onclick="joinLiveMeeting('<?php echo sanitize($class['id']); ?>', '<?php echo sanitize($roomId); ?>')">
                      <i class="fas fa-video me-1"></i>Join Meeting
                    </button>
                  </div>
                  <div class="d-flex gap-2">
                    <button class="btn btn-outline-success btn-sm flex-fill" onclick="updateClassStatus('<?php echo sanitize($class['id']); ?>', 'completed', this)">
                      <i class="fas fa-check-circle me-1"></i>Mark Complete
                    </button>
                  </div>

                <?php elseif ($isScheduled): ?>
                  <button class="btn btn-success w-100 mb-2" onclick="startClass('<?php echo sanitize($class['id']); ?>', '<?php echo sanitize($roomId); ?>', this)">
                    <i class="fas fa-play-circle me-1"></i>Start Class
                  </button>
                  <button class="btn btn-outline-success btn-sm w-100 mb-2" onclick="notifyStudents('<?php echo sanitize($class['id']); ?>', '<?php echo sanitize(addslashes($classTitle)); ?>', '<?php echo formatDate($class['scheduled_at'] ?? ''); ?>')">
                    <i class="fab fa-whatsapp me-1"></i>Notify Students
                  </button>

                <?php elseif ($isCompleted): ?>
                  <div class="d-flex gap-2 mb-2">
                    <button class="btn btn-outline-primary flex-fill" onclick="restartClass('<?php echo sanitize($class['id']); ?>', '<?php echo sanitize($roomId); ?>', this)">
                      <i class="fas fa-play-circle me-1"></i>Restart (Go Live)
                    </button>
                  </div>
                  <?php if (!empty($class['recording_url'])): ?>
                    <a href="<?php echo sanitize($class['recording_url']); ?>" target="_blank" class="btn btn-sm btn-outline-success w-100 mb-2">
                      <i class="fas fa-play me-1"></i>View Recording
                    </a>
                  <?php else: ?>
                    <button class="btn btn-sm btn-outline-warning w-100 mb-2" onclick="uploadRecordingLater('<?php echo sanitize($class['id']); ?>')">
                      <i class="fas fa-upload me-1"></i>Upload Recording
                    </button>
                  <?php endif; ?>
                <?php endif; ?>

                <div class="d-flex gap-2 mt-2 pt-2 border-top">
                  <button class="btn btn-sm btn-outline-primary flex-fill" onclick="editClass('<?php echo sanitize($class['id']); ?>')" title="Edit">
                    <i class="fas fa-edit me-1"></i>Edit
                  </button>
                  <button class="btn btn-sm btn-outline-danger" onclick="deleteClass('<?php echo sanitize($class['id']); ?>')" title="Delete">
                    <i class="fas fa-trash"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<div class="modal fade" id="classModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="classModalTitle"><?php echo sanitize($lang->get('live_classes.schedule_class')); ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="classForm">
          <?php echo csrf_field(); ?>
          <input type="hidden" id="class_id" name="class_id">
          <div class="mb-3">
            <label class="form-label"><?php echo sanitize($lang->get('live_classes.class_title')); ?> (EN)</label>
            <input type="text" class="form-control" id="class_title" name="title" required>
          </div>
          <div class="mb-3">
            <label class="form-label"><?php echo sanitize($lang->get('live_classes.select_course')); ?></label>
            <select class="form-select" id="class_course_id" name="course_id" required>
              <option value="">-- <?php echo sanitize($lang->get('common.select')); ?> --</option>
              <?php foreach ($myCourses as $course): ?>
                <?php $cTitle = $course['title']; ?>
                <option value="<?php echo sanitize($course['id']); ?>"><?php echo sanitize($cTitle); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label"><?php echo sanitize($lang->get('live_classes.scheduled_at')); ?></label>
              <input type="datetime-local" class="form-control" id="class_scheduled_at" name="scheduled_at" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label"><?php echo sanitize($lang->get('live_classes.duration')); ?></label>
              <input type="number" class="form-control" id="class_duration" name="duration_minutes" value="60" min="1">
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo sanitize($lang->get('common.cancel')); ?></button>
        <button type="button" class="btn btn-primary" onclick="saveClass()"><?php echo sanitize($lang->get('common.save')); ?></button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="notifyModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title"><i class="fab fa-whatsapp me-2"></i>WhatsApp Notification</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="notify_class_id">
        <div class="mb-3">
          <div class="d-flex align-items-center gap-2 mb-1">
            <i class="fas fa-chalkboard-teacher text-primary"></i>
            <strong>Class:</strong> <span id="notify_class_title"></span>
          </div>
          <div class="d-flex align-items-center gap-2">
            <i class="fas fa-calendar text-primary"></i>
            <strong>Scheduled:</strong> <span id="notify_class_time"></span>
          </div>
        </div>
        <div class="alert alert-info small mb-3">
          <i class="fas fa-info-circle me-1"></i>
          This will send a WhatsApp message to all students enrolled in this course who have a mobile number on file.
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Message</label>
          <textarea class="form-control" id="notify_message" rows="7"></textarea>
        </div>
        <div id="notify_status" style="display:none;"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success" onclick="sendWhatsAppNotify()">
          <i class="fab fa-whatsapp me-1"></i>Send Notification
        </button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="statusConfirmModal" tabindex="-1">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-body text-center py-4">
        <div id="statusConfirmIcon" class="mb-3"></div>
        <h5 id="statusConfirmTitle" class="mb-2"></h5>
        <p id="statusConfirmText" class="text-muted small mb-0"></p>
      </div>
      <div class="modal-footer justify-content-center border-0 pt-0">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-sm" id="statusConfirmBtn" onclick="confirmStatusChange()">Confirm</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="markCompleteModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-success text-white py-2">
        <h6 class="modal-title mb-0"><i class="fas fa-check-circle me-2"></i>Mark as Complete</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted small mb-3">This will mark the class as completed. You can optionally upload a recording so students can watch it later.</p>
        <div class="mb-3">
          <label class="form-label fw-semibold"><i class="fas fa-video me-1 text-primary"></i>Upload Recording (Optional)</label>
          <input type="file" class="form-control" id="completeRecordingFile" accept="video/mp4,video/webm,video/mkv,video/avi,.mp4,.webm,.mkv,.avi" onchange="previewRecordingFile(this)">
          <div class="form-text">Accepted: MP4, WebM, MKV, AVI (max 512MB)</div>
        </div>
        <div id="completeRecordingPreview" style="display:none;" class="mb-3">
          <div class="d-flex align-items-center gap-2 p-2 bg-light rounded">
            <i class="fas fa-file-video fa-2x text-primary"></i>
            <div>
              <div class="fw-semibold small" id="previewFileName"></div>
              <div class="text-muted" style="font-size:0.75rem;" id="previewFileSize"></div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger ms-auto" onclick="clearRecordingFile()"><i class="fas fa-times"></i></button>
          </div>
        </div>
        <div id="completeUploadProgress" style="display:none;" class="mb-3">
          <div class="progress" style="height:20px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width:0%">0%</div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success btn-sm" onclick="confirmMarkComplete()">
          <i class="fas fa-check-circle me-1"></i>Mark Complete
        </button>
      </div>
    </div>
  </div>
</div>

<style>
@keyframes blink { 0%,100%{opacity:1;} 50%{opacity:0.3;} }
.live-pulse {
  animation: livePulse 2s infinite;
}
@keyframes livePulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.6; }
}
.nav-pills .nav-link:not(.active) {
  color: #495057;
  background: #f8f9fa;
}
.nav-pills .nav-link .badge {
  font-size: 0.7rem;
}
</style>

<script>
const classesData = <?php echo json_encode(array_reduce($myClasses, function($carry, $c) {
    $carry[$c['id']] = $c;
    return $carry;
}, [])); ?>;

var pendingStatusChange = null;

function openClassModal() {
  document.getElementById('classModalTitle').textContent = '<?php echo $lang->get('live_classes.schedule_class'); ?>';
  document.getElementById('classForm').reset();
  document.getElementById('class_id').value = '';
  new bootstrap.Modal(document.getElementById('classModal')).show();
}

function editClass(classId) {
  const c = classesData[classId];
  if (!c) return;
  document.getElementById('classModalTitle').textContent = '<?php echo $lang->get('common.edit'); ?>';
  document.getElementById('class_id').value = classId;
  document.getElementById('class_title').value = c.title || '';
  document.getElementById('class_course_id').value = c.course_id || '';
  if (c.scheduled_at) {
    const dt = c.scheduled_at.replace(' ', 'T').substring(0, 16);
    document.getElementById('class_scheduled_at').value = dt;
  }
  document.getElementById('class_duration').value = c.duration_minutes || '60';
  new bootstrap.Modal(document.getElementById('classModal')).show();
}

function saveClass() {
  const form = document.getElementById('classForm');
  if (!form.checkValidity()) { form.classList.add('was-validated'); return; }
  const scheduledAt = document.getElementById('class_scheduled_at').value.replace('T', ' ') + ':00';
  const data = {
    action: document.getElementById('class_id').value ? 'update' : 'create',
    id: document.getElementById('class_id').value,
    title: document.getElementById('class_title').value,
    course_id: document.getElementById('class_course_id').value,
    scheduled_at: scheduledAt,
    duration_minutes: document.getElementById('class_duration').value
  };
  SafeCore.ajaxRequest('/api/live_classes', { method: 'POST', body: JSON.stringify(data) })
    .then(res => {
      if (res.success) {
        toastr.success(res.message || '<?php echo $lang->get('common.success'); ?>');
        setTimeout(() => location.reload(), 800);
      } else {
        toastr.error(res.message || '<?php echo $lang->get('common.error'); ?>');
      }
    });
}

function startClass(classId, roomId, btn) {
  showStatusConfirm(classId, 'live', 'Start Class', 'This will set the class status to LIVE and open the meeting room. Students will be able to join.', 'btn-success', '<i class="fas fa-play-circle fa-3x text-success"></i>', roomId, btn);
}

function restartClass(classId, roomId, btn) {
  showStatusConfirm(classId, 'live', 'Restart Class (Go Live)', 'This will restart the class and set it to LIVE immediately. The meeting room will open.', 'btn-success', '<i class="fas fa-play-circle fa-3x text-success"></i>', roomId, btn);
}

function updateClassStatus(classId, status, btn) {
  if (status === 'completed') {
    pendingCompleteClassId = classId;
    pendingCompleteBtn = btn;
    document.getElementById('completeRecordingFile').value = '';
    document.getElementById('completeRecordingPreview').style.display = 'none';
    document.getElementById('completeUploadProgress').style.display = 'none';
    new bootstrap.Modal(document.getElementById('markCompleteModal')).show();
  }
}

var pendingCompleteClassId = null;
var pendingCompleteBtn = null;

function confirmMarkComplete() {
  if (!pendingCompleteClassId) return;
  var classId = pendingCompleteClassId;
  var btn = pendingCompleteBtn;
  var fileInput = document.getElementById('completeRecordingFile');
  var file = fileInput.files[0];

  if (uploadOnlyMode && !file) {
    toastr.warning('Please select a video file to upload');
    return;
  }

  var modal = bootstrap.Modal.getInstance(document.getElementById('markCompleteModal'));

  if (file) {
    var progressDiv = document.getElementById('completeUploadProgress');
    var progressBar = progressDiv.querySelector('.progress-bar');
    progressDiv.style.display = 'block';
    progressBar.style.width = '0%';
    progressBar.textContent = '0%';

    var formData = new FormData();
    formData.append('action', 'upload-recording');
    formData.append('id', classId);
    formData.append('recording_file', file);
    formData.append('csrf_token', document.querySelector('[name="csrf_token"]').value);

    var xhr = new XMLHttpRequest();
    xhr.open('POST', '/api/live_classes');
    xhr.upload.onprogress = function(e) {
      if (e.lengthComputable) {
        var pct = Math.round((e.loaded / e.total) * 100);
        progressBar.style.width = pct + '%';
        progressBar.textContent = pct + '%';
      }
    };
    xhr.onload = function() {
      try {
        var res = JSON.parse(xhr.responseText);
        if (res.success) {
          toastr.success('Class completed & recording uploaded');
          if (modal) modal.hide();
          setTimeout(function() { location.reload(); }, 800);
        } else {
          toastr.error(res.message || 'Upload failed');
          progressDiv.style.display = 'none';
        }
      } catch(e) {
        toastr.error('Upload failed');
        progressDiv.style.display = 'none';
      }
    };
    xhr.onerror = function() {
      toastr.error('Upload failed');
      progressDiv.style.display = 'none';
    };
    xhr.send(formData);
  } else {
    if (modal) modal.hide();
    if (btn) {
      btn.disabled = true;
      var origHtml = btn.innerHTML;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Processing...';
    }
    SafeCore.ajaxRequest('/api/live_classes', {
      method: 'POST',
      body: JSON.stringify({ action: 'update-status', id: classId, status: 'completed' })
    }).then(function(res) {
      if (res.success) {
        toastr.success('Class marked as completed');
        setTimeout(function() { location.reload(); }, 800);
      } else {
        toastr.error(res.message || 'Failed');
        if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
      }
    });
  }
  pendingCompleteClassId = null;
  pendingCompleteBtn = null;
}

function showStatusConfirm(classId, status, title, text, btnClass, iconHtml, roomId, triggerBtn) {
  pendingStatusChange = { classId, status, roomId, triggerBtn };
  document.getElementById('statusConfirmIcon').innerHTML = iconHtml;
  document.getElementById('statusConfirmTitle').textContent = title;
  document.getElementById('statusConfirmText').textContent = text;
  var confirmBtn = document.getElementById('statusConfirmBtn');
  confirmBtn.className = 'btn btn-sm ' + btnClass;
  confirmBtn.textContent = title;
  new bootstrap.Modal(document.getElementById('statusConfirmModal')).show();
}

function confirmStatusChange() {
  if (!pendingStatusChange) return;
  var { classId, status, roomId, triggerBtn } = pendingStatusChange;

  var modal = bootstrap.Modal.getInstance(document.getElementById('statusConfirmModal'));
  if (modal) modal.hide();

  if (triggerBtn) {
    triggerBtn.disabled = true;
    var origHtml = triggerBtn.innerHTML;
    triggerBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Processing...';
  }

  SafeCore.ajaxRequest('/api/live_classes', {
    method: 'POST',
    body: JSON.stringify({ action: 'update-status', id: classId, status: status })
  }).then(res => {
    if (res.success) {
      if (status === 'live' && roomId) {
        toastr.success('Class is now LIVE!');
        var sessionParam = '<?php echo session_name() . '=' . session_id(); ?>';
        window.open('/meeting/' + roomId + '?' + sessionParam, '_blank');
        setTimeout(() => location.reload(), 1000);
      } else if (status === 'completed') {
        toastr.success('Class marked as completed');
        setTimeout(() => location.reload(), 800);
      } else if (status === 'scheduled') {
        toastr.success('Class restarted');
        setTimeout(() => location.reload(), 800);
      }
    } else {
      toastr.error(res.message || 'Failed to update status');
      if (triggerBtn) {
        triggerBtn.disabled = false;
        triggerBtn.innerHTML = origHtml;
      }
    }
  }).catch(() => {
    if (status === 'live' && roomId) {
      var sessionParam = '<?php echo session_name() . '=' . session_id(); ?>';
      window.open('/meeting/' + roomId + '?' + sessionParam, '_blank');
    }
    toastr.error('Network error');
    if (triggerBtn) {
      triggerBtn.disabled = false;
      triggerBtn.innerHTML = origHtml;
    }
  });

  pendingStatusChange = null;
}

function notifyStudents(classId, classTitle, scheduledAt) {
  document.getElementById('notify_class_id').value = classId;
  document.getElementById('notify_class_title').textContent = classTitle;
  document.getElementById('notify_class_time').textContent = scheduledAt;
  var defaultMsg = 'Dear Student,\n\nYou have an upcoming live class:\n\n' +
    'Class: ' + classTitle + '\nScheduled: ' + scheduledAt +
    '\n\nPlease join on time.\n\nRegards,\nSafeCore Safety Academy';
  document.getElementById('notify_message').value = defaultMsg;
  document.getElementById('notify_status').innerHTML = '';
  document.getElementById('notify_status').style.display = 'none';
  new bootstrap.Modal(document.getElementById('notifyModal')).show();
}

function sendWhatsAppNotify() {
  var classId = document.getElementById('notify_class_id').value;
  var message = document.getElementById('notify_message').value.trim();
  if (!message) { toastr.error('Please enter a message'); return; }
  var btn = document.querySelector('#notifyModal .btn-success');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Sending...'; }
  SafeCore.ajaxRequest('/api/live_classes', {
    method: 'POST',
    body: JSON.stringify({ action: 'notify-students', id: classId, message: message })
  }).then(res => {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fab fa-whatsapp me-1"></i>Send Notification'; }
    var statusDiv = document.getElementById('notify_status');
    if (res.success) {
      toastr.success(res.message || 'Notifications sent!');
      statusDiv.style.display = 'block';
      statusDiv.className = 'alert alert-success mt-3';
      var data = res.data || {};
      statusDiv.innerHTML = '<i class="fas fa-check-circle me-1"></i>' +
        (data.total_students || 0) + ' students found, ' +
        (data.sent_count || 0) + ' WhatsApp messages sent' +
        (data.no_mobile_count > 0 ? ', ' + data.no_mobile_count + ' without mobile number' : '');
    } else {
      toastr.error(res.message || 'Failed to send');
      statusDiv.style.display = 'block';
      statusDiv.className = 'alert alert-danger mt-3';
      statusDiv.innerHTML = '<i class="fas fa-times-circle me-1"></i>' + (res.message || 'Failed');
    }
  });
}

function uploadRecordingLater(classId) {
  pendingCompleteClassId = classId;
  pendingCompleteBtn = null;
  document.getElementById('completeRecordingFile').value = '';
  document.getElementById('completeRecordingPreview').style.display = 'none';
  document.getElementById('completeUploadProgress').style.display = 'none';
  var modal = document.getElementById('markCompleteModal');
  modal.querySelector('.modal-title').innerHTML = '<i class="fas fa-upload me-2"></i>Upload Recording';
  modal.querySelector('.modal-body p').textContent = 'Upload a recording video for this completed class. Students will be able to watch it.';
  modal.querySelector('.btn-success').innerHTML = '<i class="fas fa-upload me-1"></i>Upload Recording';
  uploadOnlyMode = true;
  new bootstrap.Modal(modal).show();
}
var uploadOnlyMode = false;

document.getElementById('markCompleteModal').addEventListener('hidden.bs.modal', function() {
  var modal = document.getElementById('markCompleteModal');
  modal.querySelector('.modal-title').innerHTML = '<i class="fas fa-check-circle me-2"></i>Mark as Complete';
  modal.querySelector('.modal-body p').textContent = 'This will mark the class as completed. You can optionally upload a recording so students can watch it later.';
  modal.querySelector('.btn-success').innerHTML = '<i class="fas fa-check-circle me-1"></i>Mark Complete';
  uploadOnlyMode = false;
});

function previewRecordingFile(input) {
  var file = input.files[0];
  if (!file) { document.getElementById('completeRecordingPreview').style.display = 'none'; return; }
  document.getElementById('previewFileName').textContent = file.name;
  var sizeMB = (file.size / 1024 / 1024).toFixed(1);
  document.getElementById('previewFileSize').textContent = sizeMB + ' MB';
  document.getElementById('completeRecordingPreview').style.display = 'block';
}
function clearRecordingFile() {
  document.getElementById('completeRecordingFile').value = '';
  document.getElementById('completeRecordingPreview').style.display = 'none';
}

function joinLiveMeeting(classId, roomId) {
  var sessionParam = '<?php echo session_name() . '=' . session_id(); ?>';
  window.open('/meeting/' + roomId + '?' + sessionParam, '_blank');
}

function deleteClass(classId) {
  SafeCore.confirmDelete('<?php echo $lang->get('common.confirm_delete'); ?>', function() {
    SafeCore.ajaxRequest('/api/live_classes', {
      method: 'POST',
      body: JSON.stringify({ action: 'delete', id: classId })
    }).then(res => {
      if (res.success) {
        toastr.success(res.message || '<?php echo $lang->get('common.success'); ?>');
        setTimeout(() => location.reload(), 800);
      } else {
        toastr.error(res.message || '<?php echo $lang->get('common.error'); ?>');
      }
    });
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/instructor.php';
