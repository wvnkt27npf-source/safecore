<?php
require_once __DIR__ . '/../../config.php';

$user = $auth->getCurrentUser();
if (!$user) {
    header('Location: /auth/login');
    exit;
}

$roomId = $routeParams['room_id'] ?? '';
if (empty($roomId)) {
    header('Location: /');
    exit;
}

$roles = $db->where('user_roles', 'user_id', $user['user_id']);
$userRole = $roles[0]['role'] ?? 'student';
$isInstructor = ($userRole === 'instructor' || $userRole === 'admin');

$classInfo = null;
$allClasses = $db->getAll('live_classes');
foreach ($allClasses as $c) {
    if (($c['room_id'] ?? '') === $roomId) {
        $classInfo = $c;
        break;
    }
}

if (!$classInfo) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>Meeting Not Found</title></head><body><h1>Meeting not found</h1><p><a href="/">Go Home</a></p></body></html>';
    exit;
}

$hasAccess = false;
if ($userRole === 'admin') {
    $hasAccess = true;
} elseif ($userRole === 'instructor') {
    $hasAccess = ($classInfo['instructor_id'] ?? '') === $user['user_id'];
} elseif ($userRole === 'student') {
    $enrollments = $db->where('enrollments', 'user_id', $user['user_id']);
    $enrolledCourseIds = array_column($enrollments, 'course_id');
    $hasAccess = in_array($classInfo['course_id'] ?? '', $enrolledCourseIds);
}

if (!$hasAccess) {
    http_response_code(403);
    echo '<!DOCTYPE html><html><head><title>Access Denied</title></head><body><h1>Access Denied</h1><p>You don\'t have permission to join this meeting.</p><p><a href="/">Go Home</a></p></body></html>';
    exit;
}

$classTitle = $classInfo['title'] ?? 'Live Meeting';

$userName = $user['name'] ?? 'User';
$userInitial = mb_strtoupper(mb_substr($userName, 0, 1));
$userAvatarUrl = $user['avatar_url'] ?? '';
?>
<!DOCTYPE html>
<html lang="<?php echo $lang->getCurrentLang(); ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo csrf_token(); ?>">
  <title><?php echo sanitize($classTitle); ?> - SafeCore Meeting</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="<?php echo asset('assets/css/meeting.css'); ?>" rel="stylesheet">
  <style>body { font-family: 'Poppins', sans-serif; margin: 0; overflow: hidden; }</style>
</head>
<body>
  <div id="meetingPreview" class="meeting-preview">
    <div class="preview-card">
      <h4 class="mb-2"><?php echo sanitize($classTitle); ?></h4>
      <p class="text-white-50 mb-4">Ready to join the meeting?</p>

      <div class="preview-video-container">
        <video id="previewVideo" autoplay playsinline muted></video>
        <div class="video-placeholder" style="display:none;">
          <?php if (!empty($userAvatarUrl)): ?>
          <img src="<?php echo sanitize($userAvatarUrl); ?>" alt="<?php echo $userInitial; ?>" class="avatar-img" style="width:100px;height:100px;border-radius:50%;object-fit:cover;">
          <?php else: ?>
          <div class="avatar-circle"><?php echo $userInitial; ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="preview-controls">
        <button class="ctrl-btn" id="previewMicBtn">
          <i class="fas fa-microphone"></i>
        </button>
        <button class="ctrl-btn" id="previewVideoBtn">
          <i class="fas fa-video"></i>
        </button>
      </div>

      <div class="d-flex gap-3 justify-content-center">
        <button class="btn btn-lg px-5" id="joinNowBtn" style="background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff;border:none;border-radius:16px;font-weight:600;box-shadow:0 6px 24px rgba(34,197,94,0.3);font-size:0.95rem;">
          <i class="fas fa-video me-2"></i>Join Now
        </button>
        <button class="btn btn-lg px-4" id="backBtn" style="border-radius:16px;border:1px solid rgba(255,255,255,0.1);background:rgba(255,255,255,0.04);color:rgba(255,255,255,0.7);font-size:0.95rem;">
          <i class="fas fa-arrow-left me-2"></i>Back
        </button>
      </div>
    </div>
  </div>

  <div id="meetingRoom" class="meeting-container" style="display:none;">
    <div id="waitingOverlay" class="waiting-overlay" style="display:none;">
      <div class="waiting-content">
        <div class="waiting-spinner"></div>
        <div class="waiting-message">Waiting for instructor to start the meeting...</div>
        <p class="text-white-50 small mt-2">You will be connected automatically once the instructor joins.</p>
      </div>
    </div>

    <div class="meeting-header">
      <div class="meeting-info">
        <div class="header-logo"><i class="fas fa-shield-alt"></i></div>
        <span class="meeting-title"><?php echo sanitize($classTitle); ?></span>
        <span class="meeting-time" id="meetingTimer">00:00</span>
        <span class="participant-count-badge" title="Participants">
          <i class="fas fa-users"></i> <span id="headerParticipantCount">0</span>
        </span>
      </div>
      <div class="header-actions">
        <div id="recordingIndicator" class="recording-indicator" style="display:none;">
          <span class="rec-dot"></span>
          <span>REC</span>
          <span id="recordingTimer">00:00</span>
        </div>
        <button class="ctrl-btn" style="width:36px;height:36px;font-size:0.85rem;" id="fullscreenBtn" title="Fullscreen">
          <i class="fas fa-expand"></i>
        </button>
      </div>
    </div>

    <div class="meeting-body">
      <div id="videoGrid" class="video-grid grid-1"></div>

      <div id="sidePanel" class="side-panel hidden">
        <div class="side-panel-tabs">
          <button class="active" data-panel-tab="participants" id="tabParticipantsBtn">
            <i class="fas fa-users me-1"></i>Participants (<span id="participantCount">0</span>)
          </button>
          <button data-panel-tab="chat" id="tabChatBtn">
            <i class="fas fa-comments me-1"></i>Chat
          </button>
        </div>

        <div id="panelParticipants" class="side-panel-body">
          <div id="participantsList"></div>
        </div>

        <div id="panelChat" style="display:none;flex-direction:column;flex:1;overflow:hidden;">
          <div id="chatMessages" class="chat-messages"></div>
          <div class="chat-input-area">
            <input type="text" id="chatInput" placeholder="Type a message...">
            <button id="chatSendBtn"><i class="fas fa-paper-plane"></i></button>
          </div>
        </div>
      </div>
    </div>

    <div class="meeting-controls">
      <button class="ctrl-btn has-label" id="micBtn" data-label="Mic" title="Toggle Microphone">
        <i class="fas fa-microphone"></i>
        <span class="ctrl-label">Mic</span>
      </button>
      <button class="ctrl-btn has-label" id="videoBtn" data-label="Camera" title="Toggle Camera">
        <i class="fas fa-video"></i>
        <span class="ctrl-label">Camera</span>
      </button>
      <?php if ($isInstructor): ?>
      <button class="ctrl-btn has-label" id="screenBtn" data-label="Share" title="Share Screen">
        <i class="fas fa-desktop"></i>
        <span class="ctrl-label">Share</span>
      </button>
      <button class="ctrl-btn has-label" id="recordBtn" data-label="Record" title="Start Recording">
        <i class="fas fa-circle"></i>
        <span class="ctrl-label">Record</span>
      </button>
      <?php endif; ?>
      <div class="controls-divider"></div>
      <button class="ctrl-btn has-label" id="handBtn" data-label="Hand" title="Raise Hand">
        <i class="fas fa-hand-paper"></i>
        <span class="ctrl-label">Hand</span>
      </button>
      <?php if ($isInstructor): ?>
      <button class="ctrl-btn has-label" id="muteAllBtn" title="Mute All Students">
        <i class="fas fa-volume-mute"></i>
        <span class="ctrl-label">Mute All</span>
      </button>
      <button class="ctrl-btn has-label" id="unmuteAllBtn" title="Unmute All Students" style="display:none;">
        <i class="fas fa-volume-up"></i>
        <span class="ctrl-label">Unmute</span>
      </button>
      <?php endif; ?>
      <?php if ($isInstructor): ?>
      <button class="ctrl-btn has-label" id="whiteboardBtn" title="Whiteboard">
        <i class="fas fa-chalkboard"></i>
        <span class="ctrl-label">Board</span>
      </button>
      <?php endif; ?>
      <div class="controls-divider"></div>
      <button class="ctrl-btn has-label" id="participantsBtn" data-label="People" title="Participants">
        <i class="fas fa-users"></i>
        <span class="ctrl-label">People</span>
      </button>
      <button class="ctrl-btn has-label" id="chatBtn" data-label="Chat" title="Chat">
        <i class="fas fa-comments"></i>
        <span class="ctrl-label">Chat</span>
      </button>
      <button class="ctrl-btn has-label" id="settingsBtn" data-label="Settings" title="Settings">
        <i class="fas fa-cog"></i>
        <span class="ctrl-label">Settings</span>
      </button>
      <button class="ctrl-btn has-label" id="refreshBtn" data-label="Refresh" title="Refresh Connections">
        <i class="fas fa-sync-alt"></i>
        <span class="ctrl-label">Refresh</span>
      </button>
      <div class="controls-divider"></div>
      <?php if ($isInstructor): ?>
      <button class="ctrl-btn end-meeting-all" id="endMeetingBtn" title="End Meeting for All">
        <i class="fas fa-phone-slash"></i>
        <span class="end-label">End All</span>
      </button>
      <?php endif; ?>
      <button class="ctrl-btn end-call has-label" id="leaveBtn" title="Leave Meeting">
        <i class="fas fa-sign-out-alt"></i>
        <span class="ctrl-label">Leave</span>
      </button>
    </div>

    <div id="settingsOverlay" class="settings-overlay" style="display:none;">
      <div class="settings-modal">
        <div class="settings-header">
          <h5><i class="fas fa-cog me-2"></i>Settings</h5>
          <button class="settings-close" id="settingsCloseBtn"><i class="fas fa-times"></i></button>
        </div>
        <div class="settings-body">
          <div class="settings-group">
            <label><i class="fas fa-microphone me-2"></i>Microphone</label>
            <select id="micDeviceSelect" class="device-select"></select>
          </div>
          <div class="settings-group">
            <label><i class="fas fa-video me-2"></i>Camera</label>
            <select id="camDeviceSelect" class="device-select"></select>
          </div>
          <div class="settings-group">
            <label><i class="fas fa-volume-up me-2"></i>Speaker</label>
            <select id="speakerDeviceSelect" class="device-select"></select>
          </div>
        </div>
      </div>
    </div>

    <div id="whiteboardOverlay" class="whiteboard-overlay" style="display:none;">
      <div class="whiteboard-container">
        <div class="whiteboard-toolbar">
          <span class="whiteboard-title"><i class="fas fa-chalkboard me-2"></i>Whiteboard</span>
          <?php if ($isInstructor): ?>
          <div class="wb-tools">
            <button class="wb-color-btn active" data-color="#ffffff" style="background:#ffffff;" onclick="meeting.setWbColor('#ffffff')"></button>
            <button class="wb-color-btn" data-color="#ef4444" style="background:#ef4444;" onclick="meeting.setWbColor('#ef4444')"></button>
            <button class="wb-color-btn" data-color="#3b82f6" style="background:#3b82f6;" onclick="meeting.setWbColor('#3b82f6')"></button>
            <button class="wb-color-btn" data-color="#22c55e" style="background:#22c55e;" onclick="meeting.setWbColor('#22c55e')"></button>
            <button class="wb-color-btn" data-color="#eab308" style="background:#eab308;" onclick="meeting.setWbColor('#eab308')"></button>
            <button class="wb-tool-btn" id="wbEraserBtn" onclick="meeting.setWbEraser()" title="Eraser"><i class="fas fa-eraser"></i></button>
            <button class="wb-tool-btn" onclick="meeting.clearWhiteboard()" title="Clear All"><i class="fas fa-trash"></i></button>
          </div>
          <?php else: ?>
          <span class="text-white-50" style="font-size:0.8rem;">View Only</span>
          <?php endif; ?>
          <button class="wb-close-btn" onclick="meeting.toggleWhiteboard()"><i class="fas fa-times"></i></button>
        </div>
        <div class="whiteboard-canvas-wrap">
          <canvas id="whiteboardCanvas"></canvas>
        </div>
      </div>
    </div>
  </div>

  <script src="https://unpkg.com/peerjs@1.5.4/dist/peerjs.min.js"></script>
  <script src="<?php echo asset('assets/js/meeting.js'); ?>"></script>
  <script>
  var meeting = null;
  (function() {
    try {
      meeting = new SafeCoreMeeting({
        roomId: '<?php echo addslashes($roomId); ?>',
        userName: '<?php echo addslashes($userName); ?>',
        userInitial: '<?php echo addslashes($userInitial); ?>',
        userId: '<?php echo addslashes($user['user_id']); ?>',
        csrfToken: '<?php echo csrf_token(); ?>',
        isInstructor: <?php echo $isInstructor ? 'true' : 'false'; ?>,
        userAvatarUrl: '<?php echo addslashes($userAvatarUrl); ?>',
        classId: '<?php echo addslashes($classInfo['id'] ?? ''); ?>',
        durationMinutes: <?php echo intval($classInfo['duration_minutes'] ?? 0); ?>,
        scheduledAt: '<?php echo addslashes($classInfo['scheduled_at'] ?? ''); ?>',
      });
    } catch(e) {
      console.error('Meeting init error:', e);
      return;
    }

    meeting.initPreview();

    function $(id) { return document.getElementById(id); }

    $('previewMicBtn').addEventListener('click', function() {
      meeting.togglePreviewMic();
    });
    $('previewVideoBtn').addEventListener('click', function() {
      meeting.togglePreviewVideo();
    });
    $('joinNowBtn').addEventListener('click', function() {
      meeting.joinMeeting();
    });
    $('backBtn').addEventListener('click', function() {
      var sid = (new URLSearchParams(window.location.search)).get('PHPSESSID');
      var role = '<?php echo $userRole; ?>';
      var backUrl = '/';
      if (role === 'instructor') backUrl = '/instructor/live-classes';
      else if (role === 'student') backUrl = '/student/live-classes';
      else if (role === 'admin') backUrl = '/admin/live-classes';
      if (sid) backUrl += '?PHPSESSID=' + encodeURIComponent(sid);
      window.location.href = backUrl;
    });

    $('fullscreenBtn').addEventListener('click', function() {
      meeting.toggleFullscreen();
    });
    $('tabParticipantsBtn').addEventListener('click', function() {
      meeting.toggleSidePanel('participants');
    });
    $('tabChatBtn').addEventListener('click', function() {
      meeting.toggleSidePanel('chat');
    });
    $('chatInput').addEventListener('keypress', function(e) {
      if (e.key === 'Enter') meeting.sendChatMessage();
    });
    $('chatSendBtn').addEventListener('click', function() {
      meeting.sendChatMessage();
    });

    $('micBtn').addEventListener('click', function() { meeting.toggleMic(); });
    $('videoBtn').addEventListener('click', function() { meeting.toggleVideo(); });
    if ($('screenBtn')) $('screenBtn').addEventListener('click', function() { meeting.toggleScreenShare(); });
    if ($('recordBtn')) $('recordBtn').addEventListener('click', function() { meeting.toggleRecording(); });
    $('handBtn').addEventListener('click', function() { meeting.toggleHand(); });
    $('participantsBtn').addEventListener('click', function() { meeting.toggleSidePanel('participants'); });
    $('chatBtn').addEventListener('click', function() { meeting.toggleSidePanel('chat'); });
    $('settingsBtn').addEventListener('click', function() { meeting.toggleSettings(); });
    $('refreshBtn').addEventListener('click', function() { meeting.refreshConnections(); });

    if ($('whiteboardBtn')) {
      $('whiteboardBtn').addEventListener('click', function() { meeting.toggleWhiteboard(); });
    }

    <?php if ($isInstructor): ?>
    if ($('muteAllBtn')) {
      $('muteAllBtn').addEventListener('click', function() { meeting.muteAll(); });
    }
    if ($('unmuteAllBtn')) {
      $('unmuteAllBtn').addEventListener('click', function() { meeting.unmuteAll(); });
    }
    if ($('endMeetingBtn')) {
      $('endMeetingBtn').addEventListener('click', function() { meeting.endMeetingForAll(); });
    }
    <?php endif; ?>

    $('leaveBtn').addEventListener('click', function() {
      if (confirm('Are you sure you want to leave the meeting?')) {
        meeting.leaveMeeting();
      }
    });

    $('settingsCloseBtn').addEventListener('click', function() { meeting.toggleSettings(); });
    $('settingsOverlay').addEventListener('click', function(e) { meeting.closeSettingsOutside(e); });
    $('micDeviceSelect').addEventListener('change', function() { meeting.switchAudioDevice(this.value); });
    $('camDeviceSelect').addEventListener('change', function() { meeting.switchVideoDevice(this.value); });
    $('speakerDeviceSelect').addEventListener('change', function() { meeting.switchSpeakerDevice(this.value); });

    var timerSeconds = 0;
    setInterval(function() {
      if (meeting && meeting.joined) {
        timerSeconds++;
        var m = Math.floor(timerSeconds / 60).toString().padStart(2, '0');
        var s = (timerSeconds % 60).toString().padStart(2, '0');
        $('meetingTimer').textContent = m + ':' + s;
      }
    }, 1000);

    window.addEventListener('beforeunload', function() {
      if (meeting && meeting.joined) {
        navigator.sendBeacon(meeting.getApiUrl('/api/meeting'), JSON.stringify({
          action: 'leave',
          room_id: meeting.roomId,
        }));
        if (meeting.isInstructor && meeting.classId) {
          navigator.sendBeacon(meeting.getApiUrl('/api/live_classes'), JSON.stringify({
            action: 'update-status',
            id: meeting.classId,
            status: 'scheduled',
            csrf_token: meeting.csrfToken,
          }));
        }
      }
    });
  })();
  </script>
</body>
</html>
