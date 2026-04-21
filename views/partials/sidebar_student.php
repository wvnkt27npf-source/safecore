<?php
global $auth, $lang;
$currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$user = $auth->getCurrentUser();
$userName = $user['name'] ?? ($_SESSION['user_name'] ?? 'Student');
$avatarUrl = $user['avatar_url'] ?? '';
$initial = mb_strtoupper(mb_substr($userName, 0, 1));
?>

<div id="sidebarOverlay" class="sc-sidebar-overlay"></div>

<aside id="scSidebar" class="sc-sidebar">
  <div class="sidebar-brand">
    <?php global $siteLogo, $siteName; if ($siteLogo): ?>
      <img src="<?php echo sanitize($siteLogo); ?>" alt="Logo" style="max-height:30px;">
    <?php else: ?>
      <i class="fas fa-shield-alt"></i>
    <?php endif; ?>
    <span><?php echo sanitize($siteName); ?></span>
    <button class="sidebar-close-btn d-lg-none" onclick="document.getElementById('scSidebar').classList.remove('show');document.getElementById('sidebarOverlay').classList.remove('show');">
      <i class="fas fa-times"></i>
    </button>
  </div>

  <div class="sidebar-profile">
    <div class="sidebar-profile-inner">
      <?php if ($avatarUrl): ?>
        <img src="<?php echo sanitize($avatarUrl); ?>" alt="Avatar" class="avatar">
      <?php else: ?>
        <div class="avatar-placeholder"><?php echo $initial; ?></div>
      <?php endif; ?>
      <div class="sidebar-profile-info">
        <div class="user-name"><?php echo sanitize($userName); ?></div>
        <div class="user-role"><span class="role-badge">Student</span></div>
      </div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <ul class="list-unstyled mb-0">

      <li class="nav-section-title"><span>Main</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/student/dashboard' ? 'active' : ''; ?>" href="/student/dashboard">
          <i class="fas fa-th-large"></i><span>Dashboard</span>
        </a>
      </li>

      <li class="nav-section-title"><span>Learning</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/student/courses' ? 'active' : ''; ?>" href="/student/courses">
          <i class="fas fa-book-open"></i><span>My Courses</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/student/exams' ? 'active' : ''; ?>" href="/student/exams">
          <i class="fas fa-clipboard-check"></i><span>Exams</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/student/live-classes' ? 'active' : ''; ?>" href="/student/live-classes">
          <i class="fas fa-video"></i><span>Live Classes</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/student/assignments' ? 'active' : ''; ?>" href="/student/assignments">
          <i class="fas fa-tasks"></i><span>Assignments</span>
        </a>
      </li>

      <li class="nav-section-title"><span>My Stuff</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/student/certificates' ? 'active' : ''; ?>" href="/student/certificates">
          <i class="fas fa-award"></i><span>Certificates</span>
        </a>
      </li>
      <?php
        $sidebarUserId = $_SESSION['user_id'] ?? '';
        $sidebarHasMarksheet = false;
        if ($sidebarUserId) {
            $sidebarMarksheets = $db->where('marksheets', 'student_id', $sidebarUserId);
            $sidebarHasMarksheet = !empty($sidebarMarksheets);
        }
      ?>
      <?php if ($sidebarHasMarksheet): ?>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/student/marksheets' ? 'active' : ''; ?>" href="/student/marksheets">
          <i class="fas fa-scroll"></i><span>Marksheets</span>
        </a>
      </li>
      <?php endif; ?>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/student/documents' ? 'active' : ''; ?>" href="/student/documents">
          <i class="fas fa-folder-open"></i><span>Documents</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/student/offline-videos' ? 'active' : ''; ?>" href="/student/offline-videos">
          <i class="fas fa-cloud-download-alt"></i><span>Offline Videos</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/student/payments' ? 'active' : ''; ?>" href="/student/payments">
          <i class="fas fa-credit-card"></i><span>Payments</span>
        </a>
      </li>

      <li class="nav-section-title"><span>Account</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/student/profile' ? 'active' : ''; ?>" href="/student/profile">
          <i class="fas fa-user-cog"></i><span>My Profile</span>
        </a>
      </li>
    </ul>
  </nav>

  <div class="sidebar-footer">
    <a class="nav-link" href="/" target="_blank">
      <i class="fas fa-external-link-alt"></i><span>Visit Site</span>
    </a>
    <a class="nav-link text-danger-subtle" href="/auth/logout">
      <i class="fas fa-sign-out-alt"></i><span>Logout</span>
    </a>
  </div>
</aside>
