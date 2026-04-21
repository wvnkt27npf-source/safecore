<?php
require_once __DIR__ . '/../../config.php';
$auth->requireAuth('student');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = $lang->get('live_classes.upcoming');

$enrollments = $db->where('enrollments', 'user_id', $userId);
$paidEnrollments = array_filter($enrollments, fn($e) => ($e['payment_status'] ?? 'paid') === 'paid');
$enrolledCourseIds = array_column($paidEnrollments, 'course_id');

$allClasses = [];
foreach ($enrolledCourseIds as $cid) {
    $classes = $db->where('live_classes', 'course_id', $cid);
    foreach ($classes as $c) {
        $course = $db->getById('courses', $cid);
        $c['course_title'] = $course ? $course['title'] : '';
        $instructor = null;
        if (!empty($c['instructor_id'])) {
            $profiles = $db->where('profiles', 'user_id', $c['instructor_id']);
            $instructor = !empty($profiles) ? $profiles[0] : null;
        }
        $c['instructor_name'] = $instructor['name'] ?? '';
        $allClasses[] = $c;
    }
}

$now = date('Y-m-d H:i:s');
$nowTs = time();
$upcoming = [];
$live = [];
$completed = [];
foreach ($allClasses as $c) {
    $scheduledTs = strtotime($c['scheduled_at'] ?? '');
    $endTs = $scheduledTs + (intval($c['duration_minutes'] ?? 60) * 60);
    $dbStatus = $c['status'] ?? '';
    if ($dbStatus === 'live' || ($nowTs >= $scheduledTs && $nowTs <= $endTs)) {
        $c['live_status'] = 'live';
        $live[] = $c;
    } elseif (($c['scheduled_at'] ?? '') > $now) {
        $c['live_status'] = 'scheduled';
        $upcoming[] = $c;
    } else {
        $c['live_status'] = 'completed';
        $completed[] = $c;
    }
}
$live = $db->orderBy($live, 'scheduled_at', 'asc');
$upcoming = array_merge($live, $db->orderBy($upcoming, 'scheduled_at', 'asc'));
$completed = $db->orderBy($completed, 'scheduled_at', 'desc');

$activeTab = $_GET['tab'] ?? 'upcoming';

ob_start();
?>

<div class="container-fluid">
  <h3 class="fw-bold mb-4"><i class="fas fa-video me-2"></i><?php echo sanitize($lang->get('live_classes.upcoming')); ?></h3>

  <ul class="nav nav-tabs mb-4">
    <li class="nav-item">
      <a class="nav-link <?php echo $activeTab === 'upcoming' ? 'active' : ''; ?>" href="?tab=upcoming">
        <i class="fas fa-calendar me-1"></i><?php echo sanitize($lang->get('live_classes.upcoming')); ?>
        <span class="badge bg-primary ms-1"><?php echo count($upcoming); ?></span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?php echo $activeTab === 'completed' ? 'active' : ''; ?>" href="?tab=completed">
        <i class="fas fa-check-circle me-1"></i><?php echo sanitize($lang->get('live_classes.completed')); ?>
        <span class="badge bg-secondary ms-1"><?php echo count($completed); ?></span>
      </a>
    </li>
  </ul>

  <?php $classes = $activeTab === 'completed' ? $completed : $upcoming; ?>

  <?php if (empty($classes)): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center py-5">
        <i class="fas fa-video fa-4x text-muted mb-3"></i>
        <h5 class="text-muted"><?php echo sanitize($lang->get('live_classes.no_classes')); ?></h5>
      </div>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($classes as $class): ?>
        <?php
          $classTitle = $class['title'];
          $roomId = $class['room_id'] ?? '';
          $isLive = ($class['live_status'] ?? '') === 'live';
          $scheduledTs = strtotime($class['scheduled_at'] ?? '');
          $canJoinEarly = ($scheduledTs - $nowTs) < 600;
        ?>
        <div class="col-md-6 col-xl-4">
          <div class="card border-0 shadow-sm h-100 <?php echo $isLive ? 'border-start border-4 border-danger' : ''; ?>">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <h5 class="card-title mb-0"><?php echo sanitize($classTitle); ?></h5>
                <?php if ($isLive): ?>
                  <span class="badge bg-danger"><i class="fas fa-circle me-1" style="font-size:0.5rem;vertical-align:middle;animation:blink 1s infinite;"></i>LIVE</span>
                <?php elseif ($activeTab === 'upcoming'): ?>
                  <span class="badge bg-info"><?php echo sanitize($lang->get('live_classes.scheduled')); ?></span>
                <?php else: ?>
                  <span class="badge bg-secondary"><?php echo sanitize($lang->get('live_classes.completed')); ?></span>
                <?php endif; ?>
              </div>
              <p class="text-muted small mb-3"><?php echo sanitize($class['course_title']); ?></p>
              <div class="mb-3">
                <div class="d-flex align-items-center gap-2 mb-1">
                  <i class="fas fa-calendar text-muted"></i>
                  <span class="small"><?php echo formatDate($class['scheduled_at']); ?></span>
                </div>
                <?php if (!empty($class['instructor_name'])): ?>
                  <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="fas fa-user text-muted"></i>
                    <span class="small"><?php echo sanitize($class['instructor_name']); ?></span>
                  </div>
                <?php endif; ?>
                <div class="d-flex align-items-center gap-2">
                  <i class="fas fa-clock text-muted"></i>
                  <span class="small"><?php echo sanitize($class['duration_minutes']); ?> min</span>
                </div>
              </div>

              <?php if ($activeTab === 'upcoming' && !empty($roomId) && ($isLive || $canJoinEarly)): ?>
                <a href="/meeting/<?php echo sanitize($roomId); ?>?<?php echo session_name() . '=' . session_id(); ?>" class="btn btn-success w-100 mb-2" target="_blank">
                  <i class="fas fa-video me-1"></i>Join Meeting
                </a>
              <?php elseif ($activeTab === 'upcoming' && !$isLive && !$canJoinEarly): ?>
                <button class="btn btn-outline-secondary w-100 mb-2" disabled>
                  <i class="fas fa-clock me-1"></i>Starts <?php
                    $diff = $scheduledTs - $nowTs;
                    if ($diff > 86400) echo ceil($diff / 86400) . ' days';
                    elseif ($diff > 3600) echo ceil($diff / 3600) . ' hours';
                    else echo ceil($diff / 60) . ' min';
                  ?>
                </button>
              <?php endif; ?>

              <?php if ($activeTab === 'upcoming' && !empty($class['zoom_link'])): ?>
                <a href="<?php echo sanitize($class['zoom_link']); ?>" target="_blank" class="btn btn-outline-primary w-100">
                  <i class="fas fa-external-link-alt me-1"></i>External Link
                </a>
              <?php elseif ($activeTab === 'completed' && !empty($class['recording_url'])): ?>
                <?php
                  $recUrl = sanitize($class['recording_url']);
                  $recExt = strtolower(pathinfo($recUrl, PATHINFO_EXTENSION));
                  $isVideo = in_array($recExt, ['mp4', 'webm', 'mkv', 'avi']);
                ?>
                <?php if ($isVideo): ?>
                  <button class="btn btn-primary w-100" onclick="playRecording('<?php echo $recUrl; ?>', '<?php echo sanitize(addslashes($class['title'] ?? '')); ?>')">
                    <i class="fas fa-play me-1"></i>Watch Recording
                  </button>
                <?php else: ?>
                  <a href="<?php echo $recUrl; ?>" target="_blank" class="btn btn-primary w-100">
                    <i class="fas fa-play me-1"></i><?php echo sanitize($lang->get('live_classes.recording')); ?>
                  </a>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<div class="modal fade" id="recordingModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header bg-primary text-white py-2">
        <h6 class="modal-title mb-0" id="recordingModalTitle"><i class="fas fa-play-circle me-2"></i>Recording</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-0" style="background:#000;">
        <video id="recordingPlayer" controls style="width:100%;max-height:70vh;" controlsList="nodownload">
          Your browser does not support video playback.
        </video>
      </div>
    </div>
  </div>
</div>

<style>
@keyframes blink { 0%,100%{opacity:1;} 50%{opacity:0.3;} }
</style>

<script>
function playRecording(url, title) {
  document.getElementById('recordingModalTitle').innerHTML = '<i class="fas fa-play-circle me-2"></i>' + title;
  var player = document.getElementById('recordingPlayer');
  player.src = url;
  new bootstrap.Modal(document.getElementById('recordingModal')).show();
  player.play().catch(function(){});
}
document.getElementById('recordingModal').addEventListener('hidden.bs.modal', function() {
  var player = document.getElementById('recordingPlayer');
  player.pause();
  player.src = '';
});

setInterval(function() {
  fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function(r) { return r.text(); })
    .then(function(html) {
      var parser = new DOMParser();
      var doc = parser.parseFromString(html, 'text/html');
      var newCards = doc.querySelector('.row.g-4');
      var oldCards = document.querySelector('.row.g-4');
      if (newCards && oldCards) {
        oldCards.innerHTML = newCards.innerHTML;
      }
    }).catch(function() {});
}, 15000);
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
