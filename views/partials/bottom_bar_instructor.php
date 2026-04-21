<?php
$currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$morePages = ['/instructor/assignments', '/instructor/profile'];
$isMoreActive = in_array($currentUri, $morePages);
?>
<nav class="sc-bottom-bar d-lg-none">
  <a href="/instructor/dashboard" class="sc-bottom-item <?php echo $currentUri === '/instructor/dashboard' ? 'active' : ''; ?>">
    <i class="fas fa-th-large"></i>
    <span>Home</span>
  </a>
  <a href="/instructor/content" class="sc-bottom-item <?php echo strpos($currentUri, '/instructor/content') === 0 ? 'active' : ''; ?>">
    <i class="fas fa-book-reader"></i>
    <span>Content</span>
  </a>
  <a href="/instructor/live-classes" class="sc-bottom-item <?php echo strpos($currentUri, '/instructor/live-classes') === 0 ? 'active' : ''; ?>">
    <i class="fas fa-video"></i>
    <span>Live Class</span>
  </a>
  <a href="/instructor/students" class="sc-bottom-item <?php echo strpos($currentUri, '/instructor/students') === 0 ? 'active' : ''; ?>">
    <i class="fas fa-user-graduate"></i>
    <span>Progress</span>
  </a>
  <button class="sc-bottom-item sc-more-trigger <?php echo $isMoreActive ? 'active' : ''; ?>" onclick="toggleBottomMore(this)" data-target="scMoreMenuInstructor">
    <i class="fas fa-ellipsis-h"></i>
    <span>More</span>
  </button>
</nav>

<div class="sc-more-menu d-lg-none" id="scMoreMenuInstructor">
  <div class="sc-more-overlay" onclick="closeBottomMore()"></div>
  <div class="sc-more-sheet">
    <div class="sc-more-handle"></div>
    <div class="sc-more-grid">
      <a href="/instructor/assignments" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-tasks"></i></div>
        <span>Assignments</span>
      </a>
      <a href="/instructor/profile" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-user-cog"></i></div>
        <span>Profile</span>
      </a>
      <a href="/" class="sc-more-item" target="_blank">
        <div class="sc-more-icon"><i class="fas fa-external-link-alt"></i></div>
        <span>Visit Site</span>
      </a>
      <a href="/auth/logout" class="sc-more-item sc-more-danger">
        <div class="sc-more-icon"><i class="fas fa-sign-out-alt"></i></div>
        <span>Logout</span>
      </a>
    </div>
  </div>
</div>
