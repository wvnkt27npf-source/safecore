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

$enrollments = $db->where('enrollments', 'user_id', $userId);
$paidEnrollments = array_filter($enrollments, fn($e) => ($e['payment_status'] ?? 'paid') === 'paid');
$enrolledCourseIds = array_column($paidEnrollments, 'course_id');
if (!in_array($module['course_id'], $enrolledCourseIds)) {
    flash('error', 'You are not enrolled in this course or your payment is pending.');
    redirect('/student/exams');
}

$examTitle = $exam['title'];
$pageTitle = $examTitle;

$allQuestions = $db->where('questions', 'exam_id', $examId);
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
    $questions = [];
    foreach ($indices as $idx) {
        $questions[] = $allQuestions[$idx];
    }
} else {
    $questions = $allQuestions;
}

$durationMinutes = intval($exam['duration_minutes']);

ob_start();
?>

<style>
#proctorGate {
  min-height: 80vh;
  display: flex;
  align-items: center;
  justify-content: center;
}
#proctorGate .gate-card {
  max-width: 500px;
  width: 100%;
}
#webcamPip {
  position: fixed;
  bottom: 80px;
  right: 20px;
  width: 160px;
  height: 120px;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 4px 20px rgba(0,0,0,0.3);
  z-index: 9999;
  border: 3px solid #198754;
  background: #000;
}
#webcamPip video {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transform: scaleX(-1);
}
#webcamPip .pip-label {
  position: absolute;
  top: 4px;
  left: 4px;
  background: rgba(220,53,69,0.9);
  color: #fff;
  font-size: 9px;
  padding: 1px 6px;
  border-radius: 4px;
  font-weight: 600;
}
#violationBadge {
  position: fixed;
  top: 80px;
  right: 20px;
  z-index: 9999;
}
#gazeWarning {
  position: fixed;
  bottom: 210px;
  right: 20px;
  z-index: 9999;
  display: none;
  animation: gazeWarnPulse 1s ease-in-out infinite;
}
@keyframes gazeWarnPulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.6; }
}
#webcamPip.gaze-warn {
  border-color: #ffc107 !important;
  box-shadow: 0 0 20px rgba(255,193,7,0.6);
}
#webcamPip.gaze-danger {
  border-color: #dc3545 !important;
  box-shadow: 0 0 20px rgba(220,53,69,0.8);
}
#examContent { display: none; }
.fullscreen-overlay-warning {
  position: fixed;
  top: 0; left: 0; right: 0; bottom: 0;
  background: rgba(0,0,0,0.95);
  z-index: 99999;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  text-align: center;
}
</style>

<div id="proctorGate">
  <div class="gate-card card border-0 shadow-lg">
    <div class="card-body text-center p-5">
      <i class="fas fa-camera fa-3x text-primary mb-3"></i>
      <h4 class="fw-bold mb-3">Proctored Exam</h4>
      <p class="text-muted mb-2">This exam requires camera access for proctoring. Your webcam will capture photos periodically during the exam.</p>
      <ul class="list-unstyled text-start text-muted small mb-4">
        <li class="mb-1"><i class="fas fa-check-circle text-success me-2"></i>Camera must remain on throughout the exam</li>
        <li class="mb-1"><i class="fas fa-check-circle text-success me-2"></i>Keep your face visible and look at the screen</li>
        <li class="mb-1"><i class="fas fa-check-circle text-success me-2"></i>Exam runs in fullscreen mode</li>
        <li class="mb-1"><i class="fas fa-check-circle text-success me-2"></i>Tab switching is monitored</li>
        <li class="mb-1"><i class="fas fa-check-circle text-success me-2"></i>3 violations will auto-submit your exam</li>
      </ul>
      <div id="cameraPreviewContainer" class="mb-3" style="display:none;">
        <video id="cameraPreview" autoplay playsinline muted style="width:200px;height:150px;border-radius:10px;border:2px solid #198754;transform:scaleX(-1);background:#000;"></video>
        <p class="text-success small mt-2"><i class="fas fa-check-circle me-1"></i>Camera access granted</p>
      </div>
      <div id="cameraError" class="alert alert-danger" style="display:none;">
        <i class="fas fa-exclamation-triangle me-2"></i>Camera access denied. You cannot proceed without camera permission.
      </div>
      <button id="startProctorBtn" class="btn btn-primary btn-lg px-5" onclick="initProctoring()">
        <i class="fas fa-video me-2"></i>Enable Camera & Start Exam
      </button>
      <button id="beginExamBtn" class="btn btn-success btn-lg px-5" style="display:none;" onclick="beginExam()">
        <i class="fas fa-play me-2"></i>Begin Exam
      </button>
    </div>
  </div>
</div>

<div id="violationBadge">
  <span class="badge bg-warning text-dark fs-6 p-2" id="violationCount" style="display:none;">
    <i class="fas fa-exclamation-triangle me-1"></i>Violations: <span id="vCount">0</span>/3
  </span>
</div>

<div id="webcamPip" style="display:none;">
  <video id="pipVideo" autoplay playsinline muted></video>
  <span class="pip-label"><i class="fas fa-circle text-danger me-1" style="font-size:6px;"></i>REC</span>
</div>

<div id="gazeWarning">
  <span class="badge bg-warning text-dark p-2 shadow"><i class="fas fa-eye-slash me-1"></i>Look at the screen!</span>
</div>

<div id="examContent">
  <div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="fw-bold mb-0"><?php echo sanitize($examTitle); ?></h4>
      <div class="d-flex align-items-center gap-3">
        <div id="examTimer" class="badge bg-danger fs-6 p-2" data-duration="<?php echo $durationMinutes; ?>">
          <i class="fas fa-clock me-1"></i><span id="timerDisplay">--:--</span>
        </div>
        <span class="text-muted small"><?php echo sanitize($lang->get('exams.auto_submit_warning')); ?></span>
      </div>
    </div>

    <form id="examForm" method="POST" action="/api/exams">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="submit">
      <input type="hidden" name="exam_id" value="<?php echo sanitize($examId); ?>">

      <?php foreach ($questions as $qIdx => $question): ?>
        <?php
          $qText = $question['question_text'];
          $options = json_decode($question['options'], true);
          if (!is_array($options)) $options = [];
        ?>
        <div class="card border-0 shadow-sm mb-3">
          <div class="card-body">
            <div class="d-flex gap-2 mb-3">
              <span class="badge bg-primary rounded-pill"><?php echo $qIdx + 1; ?></span>
              <h6 class="mb-0"><?php echo sanitize($qText); ?></h6>
            </div>
            <div class="ms-4">
              <?php foreach ($options as $oIdx => $option): ?>
                <div class="form-check mb-2">
                  <input class="form-check-input" type="radio" name="answers[<?php echo sanitize($question['id']); ?>]" value="<?php echo $oIdx; ?>" id="q_<?php echo sanitize($question['id']); ?>_<?php echo $oIdx; ?>">
                  <label class="form-check-label" for="q_<?php echo sanitize($question['id']); ?>_<?php echo $oIdx; ?>">
                    <?php echo sanitize($option); ?>
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
            <input type="hidden" name="marks[<?php echo sanitize($question['id']); ?>]" value="<?php echo sanitize($question['marks']); ?>">
          </div>
        </div>
      <?php endforeach; ?>

      <?php if (empty($questions)): ?>
        <div class="card border-0 shadow-sm">
          <div class="card-body text-center py-5">
            <i class="fas fa-question-circle fa-3x text-muted mb-3"></i>
            <p class="text-muted"><?php echo sanitize($lang->get('common.no_data')); ?></p>
          </div>
        </div>
      <?php else: ?>
        <div class="text-center mt-4">
          <button type="submit" class="btn btn-primary btn-lg px-5" id="submitExamBtn">
            <i class="fas fa-paper-plane me-2"></i><?php echo sanitize($lang->get('exams.submit')); ?>
          </button>
        </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<script>
var proctorStream = null;
var proctorCanvas = null;
var captureInterval = null;
var violationCount = 0;
var examStarted = false;
var examSubmitting = false;
var proctorExamId = '<?php echo addslashes(sanitize($examId)); ?>';
var proctorCsrfToken = '<?php echo addslashes(csrf_token()); ?>';

var audioCtx = null;
function getAudioCtx() {
  if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
  return audioCtx;
}

function playBeep(freq, duration, vol) {
  try {
    var ctx = getAudioCtx();
    var osc = ctx.createOscillator();
    var gain = ctx.createGain();
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.frequency.value = freq || 800;
    osc.type = 'sine';
    gain.gain.value = vol || 0.3;
    osc.start();
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + (duration || 0.3));
    osc.stop(ctx.currentTime + (duration || 0.3));
  } catch(e) {}
}

function playWarningBeep() {
  playBeep(600, 0.15, 0.4);
  setTimeout(function() { playBeep(600, 0.15, 0.4); }, 200);
  setTimeout(function() { playBeep(600, 0.15, 0.4); }, 400);
}

function playViolationBeep() {
  playBeep(400, 0.25, 0.5);
  setTimeout(function() { playBeep(300, 0.35, 0.5); }, 300);
}

function speakWarning(text) {
  try {
    if (!window.speechSynthesis) return;
    window.speechSynthesis.cancel();
    var utter = new SpeechSynthesisUtterance(text);
    utter.rate = 1.1;
    utter.pitch = 1.0;
    utter.volume = 1.0;
    utter.lang = 'en-US';
    var voices = window.speechSynthesis.getVoices();
    for (var i = 0; i < voices.length; i++) {
      if (voices[i].name.indexOf('Microsoft') !== -1 || voices[i].name.indexOf('Google') !== -1 || voices[i].name.indexOf('Female') !== -1) {
        utter.voice = voices[i];
        break;
      }
    }
    window.speechSynthesis.speak(utter);
  } catch(e) {}
}

if (window.speechSynthesis) {
  window.speechSynthesis.getVoices();
  if (window.speechSynthesis.onvoiceschanged !== undefined) {
    window.speechSynthesis.onvoiceschanged = function() { window.speechSynthesis.getVoices(); };
  }
}

function initProctoring() {
  var btn = document.getElementById('startProctorBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Requesting Camera...';

  navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 640, height: 480 }, audio: false })
    .then(function(stream) {
      proctorStream = stream;
      var preview = document.getElementById('cameraPreview');
      preview.srcObject = stream;
      document.getElementById('cameraPreviewContainer').style.display = 'block';
      btn.style.display = 'none';
      document.getElementById('beginExamBtn').style.display = 'inline-block';
    })
    .catch(function(err) {
      document.getElementById('cameraError').style.display = 'block';
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-video me-2"></i>Enable Camera & Start Exam';
    });
}

function beginExam() {
  examStarted = true;

  document.getElementById('proctorGate').style.display = 'none';
  document.getElementById('examContent').style.display = 'block';

  var pipVideo = document.getElementById('pipVideo');
  pipVideo.srcObject = proctorStream;
  document.getElementById('webcamPip').style.display = 'block';

  proctorCanvas = document.createElement('canvas');
  proctorCanvas.width = 640;
  proctorCanvas.height = 480;

  var docEl = document.documentElement;
  if (docEl.requestFullscreen) {
    docEl.requestFullscreen().catch(function(){});
  } else if (docEl.webkitRequestFullscreen) {
    docEl.webkitRequestFullscreen();
  } else if (docEl.msRequestFullscreen) {
    docEl.msRequestFullscreen();
  }

  captureAndUpload();
  captureInterval = setInterval(captureAndUpload, 60000);

  setupAntiCheat();
  initFaceDetection();
  initExamTimer();
}

function captureAndUpload() {
  if (!proctorStream || !proctorCanvas) return;
  var video = document.getElementById('pipVideo');
  if (!video || video.readyState < 2) return;

  var ctx = proctorCanvas.getContext('2d');
  ctx.drawImage(video, 0, 0, 640, 480);
  var imageData = proctorCanvas.toDataURL('image/jpeg', 0.7);

  fetch('/api/exams', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: 'upload-proctor-image',
      exam_id: proctorExamId,
      image: imageData,
      csrf_token: proctorCsrfToken
    })
  }).catch(function(){});
}

var faceCheckInterval = null;
var noFaceSince = 0;
var gazeWarningShown = false;
var gazeViolationFired = false;
var faceApiReady = false;
var faceApiLoading = false;
var faceApiLoadFailed = false;
var faceDetectErrors = 0;
var detectorUnavailableLogged = false;

function initFaceDetection() {
  if (faceApiLoading || faceApiReady) {
    startFaceCheckLoop();
    return;
  }
  faceApiLoading = true;

  var script = document.createElement('script');
  script.src = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.js';
  script.onload = function() {
    var MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model';
    Promise.all([
      faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
      faceapi.nets.faceLandmark68TinyNet.loadFromUri(MODEL_URL)
    ]).then(function() {
      faceApiReady = true;
      faceApiLoading = false;
      console.log('Face-api.js models loaded');
      startFaceCheckLoop();
    }).catch(function(err) {
      console.error('Face model load error:', err);
      faceApiLoading = false;
      faceApiLoadFailed = true;
      toastr.warning('Face detection models could not load. Proctoring will monitor for face presence.');
      startFaceCheckLoop();
    });
  };
  script.onerror = function() {
    console.error('Failed to load face-api.js');
    faceApiLoading = false;
    faceApiLoadFailed = true;
    toastr.warning('Face detection library could not load. Proctoring will monitor for face presence.');
    startFaceCheckLoop();
  };
  document.head.appendChild(script);
}

function startFaceCheckLoop() {
  if (faceCheckInterval) return;
  faceCheckInterval = setInterval(checkFacePresence, 2000);
}

async function checkFacePresence() {
  if (!examStarted || examSubmitting || !proctorStream) return;
  var video = document.getElementById('pipVideo');
  if (!video || video.readyState < 2) return;

  var facingScreen = false;

  if (faceApiReady && window.faceapi) {
    try {
      var detection = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.4 })).withFaceLandmarks(true);

      if (detection) {
        faceDetectErrors = 0;
        var box = detection.detection.box;
        var landmarks = detection.landmarks;

        var vw = video.videoWidth || 640;
        var vh = video.videoHeight || 480;

        var faceCenterX = box.x + box.width / 2;
        var driftX = Math.abs(faceCenterX - vw / 2) / (vw / 2);

        var nose = landmarks.getNose();
        var leftEye = landmarks.getLeftEye();
        var rightEye = landmarks.getRightEye();

        var noseCenter = nose[3];
        var leftEyeCenter = { x: 0, y: 0 };
        var rightEyeCenter = { x: 0, y: 0 };
        for (var i = 0; i < leftEye.length; i++) {
          leftEyeCenter.x += leftEye[i].x;
          leftEyeCenter.y += leftEye[i].y;
        }
        leftEyeCenter.x /= leftEye.length;
        leftEyeCenter.y /= leftEye.length;
        for (var j = 0; j < rightEye.length; j++) {
          rightEyeCenter.x += rightEye[j].x;
          rightEyeCenter.y += rightEye[j].y;
        }
        rightEyeCenter.x /= rightEye.length;
        rightEyeCenter.y /= rightEye.length;

        var eyeMidX = (leftEyeCenter.x + rightEyeCenter.x) / 2;
        var eyeWidth = Math.abs(rightEyeCenter.x - leftEyeCenter.x);
        var noseOffset = 0;
        if (eyeWidth > 0) {
          noseOffset = (noseCenter.x - eyeMidX) / eyeWidth;
        }

        var jawline = landmarks.getJawOutline();
        var jawLeft = jawline[0];
        var jawRight = jawline[jawline.length - 1];
        var jawWidth = Math.abs(jawRight.x - jawLeft.x);
        var leftJawToNose = Math.abs(noseCenter.x - jawLeft.x);
        var rightJawToNose = Math.abs(jawRight.x - noseCenter.x);
        var jawSymmetry = 0;
        if (jawWidth > 0) {
          jawSymmetry = Math.abs(leftJawToNose - rightJawToNose) / jawWidth;
        }

        var lookingAway = Math.abs(noseOffset) > 0.35 || jawSymmetry > 0.25 || driftX > 0.45;
        facingScreen = !lookingAway;
      }
    } catch(e) {
      faceDetectErrors++;
      if (faceDetectErrors > 5) {
        logProctorEvent('detector_error', 'Face detection runtime errors: ' + faceDetectErrors);
        faceDetectErrors = 0;
      }
      facingScreen = false;
    }
  } else {
    if (faceApiLoading) {
      facingScreen = true;
    } else if (faceApiLoadFailed) {
      facingScreen = true;
      if (!detectorUnavailableLogged) {
        detectorUnavailableLogged = true;
        logProctorEvent('detector_unavailable', 'Face detection not available - models failed to load');
      }
    } else {
      facingScreen = true;
    }
  }

  var pip = document.getElementById('webcamPip');
  var warn = document.getElementById('gazeWarning');

  if (facingScreen) {
    noFaceSince = 0;
    gazeWarningShown = false;
    gazeViolationFired = false;
    pip.classList.remove('gaze-warn', 'gaze-danger');
    warn.style.display = 'none';
  } else {
    if (noFaceSince === 0) {
      noFaceSince = Date.now();
    }
    var elapsed = Date.now() - noFaceSince;

    if (elapsed >= 10000 && !gazeViolationFired) {
      gazeViolationFired = true;
      pip.classList.remove('gaze-warn');
      pip.classList.add('gaze-danger');
      warn.style.display = 'none';
      addViolation('Looking away from screen');
      captureAndUpload();
      setTimeout(function() {
        noFaceSince = 0;
        gazeWarningShown = false;
        gazeViolationFired = false;
        pip.classList.remove('gaze-danger');
      }, 3000);
    } else if (elapsed >= 5000 && !gazeWarningShown) {
      gazeWarningShown = true;
      pip.classList.add('gaze-warn');
      warn.style.display = 'block';
      playWarningBeep();
      setTimeout(function() { speakWarning('Please look at the screen. You will get a violation in 5 seconds.'); }, 500);
      logProctorEvent('gaze_warning', 'Looking away from screen for 5+ seconds');
    }
  }
}

function logProctorEvent(eventType, eventDetail) {
  fetch('/api/exams', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: 'log-proctor-event',
      exam_id: proctorExamId,
      event_type: eventType,
      event_detail: eventDetail,
      csrf_token: proctorCsrfToken
    })
  }).catch(function(){});
}

function addViolation(reason) {
  if (!examStarted || examSubmitting) return;
  violationCount++;
  document.getElementById('violationCount').style.display = 'inline-block';
  document.getElementById('vCount').textContent = violationCount;

  logProctorEvent('violation', reason);
  playViolationBeep();

  if (violationCount >= 3) {
    document.getElementById('violationCount').classList.remove('bg-warning');
    document.getElementById('violationCount').classList.add('bg-danger', 'text-white');
    toastr.error('Maximum violations reached! Exam is being auto-submitted.');
    speakWarning('Maximum violations reached. Your exam is being submitted now.');
    captureAndUpload();
    setTimeout(function() { submitExam(true); }, 2500);
  } else {
    var remaining = 3 - violationCount;
    setTimeout(function() { speakWarning('Violation recorded. ' + remaining + ' more and your exam will be auto submitted.'); }, 400);
    Swal.fire({
      title: 'Warning!',
      html: '<strong>' + reason + '</strong><br>Violation ' + violationCount + ' of 3.<br>Your exam will be auto-submitted after 3 violations.',
      icon: 'warning',
      confirmButtonText: 'I Understand',
      allowOutsideClick: false
    });
    if (violationCount >= 2) {
      document.getElementById('violationCount').classList.remove('bg-warning');
      document.getElementById('violationCount').classList.add('bg-danger', 'text-white');
    }
  }
}

function setupAntiCheat() {
  var lastViolationTime = 0;
  function addTabViolation(reason) {
    var now = Date.now();
    if (now - lastViolationTime < 2000) return;
    lastViolationTime = now;
    addViolation(reason);
    captureAndUpload();
  }

  document.addEventListener('visibilitychange', function() {
    if (!examStarted || examSubmitting) return;
    if (document.hidden) {
      addTabViolation('Tab switch / window hidden');
    }
  });

  window.addEventListener('blur', function() {
    if (!examStarted || examSubmitting) return;
    if (!document.hidden) {
      addTabViolation('Window lost focus');
    }
  });

  document.addEventListener('contextmenu', function(e) {
    if (!examStarted) return;
    e.preventDefault();
    addViolation('Right-click attempt');
  });

  document.addEventListener('copy', function(e) {
    if (!examStarted) return;
    e.preventDefault();
    addViolation('Copy attempt');
  });

  document.addEventListener('cut', function(e) {
    if (!examStarted) return;
    e.preventDefault();
    addViolation('Cut attempt');
  });

  document.addEventListener('paste', function(e) {
    if (!examStarted) return;
    e.preventDefault();
    addViolation('Paste attempt');
  });

  document.addEventListener('keydown', function(e) {
    if (!examStarted) return;
    if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'J' || e.key === 'C')) || (e.ctrlKey && e.key === 'u') || (e.ctrlKey && e.key === 'p') || e.key === 'PrintScreen') {
      e.preventDefault();
      addViolation('Blocked shortcut: ' + (e.ctrlKey ? 'Ctrl+' : '') + (e.shiftKey ? 'Shift+' : '') + e.key);
    }
    if (e.key === 'Escape') {
      e.preventDefault();
    }
  });

  document.addEventListener('fullscreenchange', function() {
    if (!examStarted || examSubmitting) return;
    if (!document.fullscreenElement) {
      addViolation('Exited fullscreen');
      setTimeout(function() {
        if (!examSubmitting) {
          var docEl = document.documentElement;
          if (docEl.requestFullscreen) {
            docEl.requestFullscreen().catch(function(){});
          }
        }
      }, 500);
    }
  });
}

function stopProctoring() {
  if (captureInterval) {
    clearInterval(captureInterval);
    captureInterval = null;
  }
  if (faceCheckInterval) {
    clearInterval(faceCheckInterval);
    faceCheckInterval = null;
  }
  if (proctorStream) {
    proctorStream.getTracks().forEach(function(track) { track.stop(); });
    proctorStream = null;
  }
  document.getElementById('webcamPip').style.display = 'none';
  document.getElementById('gazeWarning').style.display = 'none';

  if (document.fullscreenElement) {
    document.exitFullscreen().catch(function(){});
  }
}

function initExamTimer() {
  var script = document.createElement('script');
  script.src = '<?php echo asset("assets/js/exam-timer.js"); ?>';
  document.body.appendChild(script);
}

document.addEventListener('DOMContentLoaded', function() {
  var form = document.getElementById('examForm');
  if (form) {
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      Swal.fire({
        title: '<?php echo addslashes($lang->get('exams.confirm_submit')); ?>',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: '<?php echo addslashes($lang->get('common.yes')); ?>',
        cancelButtonText: '<?php echo addslashes($lang->get('common.cancel')); ?>'
      }).then(function(result) {
        if (result.isConfirmed) {
          submitExam(false);
        }
      });
    });
  }
});

function submitExam(autoSubmit) {
  if (examSubmitting) return;
  examSubmitting = true;

  captureAndUpload();

  if (autoSubmit) {
    logProctorEvent('auto_submit', 'Exam auto-submitted due to ' + violationCount + ' violations');
  } else {
    logProctorEvent('manual_submit', 'Exam submitted by student');
  }

  var form = document.getElementById('examForm');
  var formData = new FormData(form);
  var data = {};
  formData.forEach(function(value, key) {
    var match = key.match(/^answers\[(.+)\]$/);
    if (match) {
      if (!data.answers) data.answers = {};
      data.answers[match[1]] = value;
    } else {
      data[key] = value;
    }
  });
  data.violations = violationCount;

  setTimeout(function() {
    stopProctoring();
  }, 500);

  SafeCore.ajaxRequest('/api/exams', {
    method: 'POST',
    body: JSON.stringify(data)
  }).then(function(response) {
    if (response.success) {
      var d = response.data || response;
      sessionStorage.removeItem('exam_timer_<?php echo sanitize($examId); ?>');
      var resultHtml = '<?php echo addslashes($lang->get('exams.score')); ?>: ' + d.score + '/' + d.total_marks + '<br>' +
            '<?php echo addslashes($lang->get('common.status')); ?>: ' + (d.status === 'passed' ? '<span class="text-success fw-bold">Passed</span>' : '<span class="text-danger fw-bold">Failed</span>');

      if (violationCount > 0) {
        resultHtml += '<br><br><div class="alert alert-warning mt-2 mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Violations recorded: ' + violationCount + '</div>';
      }

      if (d.certificate_generated) {
        resultHtml += '<br><div class="alert alert-success mt-2 mb-0"><i class="fas fa-certificate me-2"></i><strong>Certificate Auto-Generated!</strong><br>Certificate No: <code>' + d.certificate_number + '</code></div>';
      }

      Swal.fire({
        title: '<?php echo addslashes($lang->get('exams.exam_completed')); ?>',
        html: resultHtml,
        icon: d.status === 'passed' ? 'success' : 'error',
        confirmButtonText: 'OK'
      }).then(function() {
        if (d.certificate_generated) {
          window.location.href = '/student/certificates';
        } else {
          window.location.href = '/student/exams';
        }
      });
    } else {
      examSubmitting = false;
      toastr.error(response.message || 'Error submitting exam');
    }
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
