<?php
global $auth, $lang;
$currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$user = $auth->getCurrentUser();
$userName = $user['name'] ?? ($_SESSION['user_name'] ?? 'Instructor');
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
        <div class="user-role"><span class="role-badge">Instructor</span></div>
      </div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <ul class="list-unstyled mb-0">

      <li class="nav-section-title"><span>Main</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/instructor/dashboard' ? 'active' : ''; ?>" href="/instructor/dashboard">
          <i class="fas fa-th-large"></i><span>Dashboard</span>
        </a>
      </li>

      <li class="nav-section-title"><span>Teaching</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/instructor/content' ? 'active' : ''; ?>" href="/instructor/content">
          <i class="fas fa-book-reader"></i><span>Course Content</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/instructor/live-classes' ? 'active' : ''; ?>" href="/instructor/live-classes">
          <i class="fas fa-video"></i><span>Live Classes</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/instructor/assignments' ? 'active' : ''; ?>" href="/instructor/assignments">
          <i class="fas fa-tasks"></i><span>Assignments</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/instructor/students' ? 'active' : ''; ?>" href="/instructor/students">
          <i class="fas fa-user-graduate"></i><span>Student Progress</span>
        </a>
      </li>

      <li class="nav-section-title"><span>Account</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/instructor/profile' ? 'active' : ''; ?>" href="/instructor/profile">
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
