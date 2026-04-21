<?php
$currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$morePages = ['/student/assignments', '/student/certificates', '/student/documents', '/student/payments', '/student/profile'];
$isMoreActive = in_array($currentUri, $morePages);
?>
<nav class="sc-bottom-bar d-lg-none">
  <a href="/student/dashboard" class="sc-bottom-item <?php echo $currentUri === '/student/dashboard' ? 'active' : ''; ?>">
    <i class="fas fa-th-large"></i>
    <span>Home</span>
  </a>
  <a href="/student/courses" class="sc-bottom-item <?php echo strpos($currentUri, '/student/courses') === 0 ? 'active' : ''; ?>">
    <i class="fas fa-book-open"></i>
    <span>Courses</span>
  </a>
  <a href="/student/exams" class="sc-bottom-item <?php echo strpos($currentUri, '/student/exams') === 0 ? 'active' : ''; ?>">
    <i class="fas fa-clipboard-check"></i>
    <span>Exams</span>
  </a>
  <a href="/student/documents" class="sc-bottom-item <?php echo $currentUri === '/student/documents' ? 'active' : ''; ?>">
    <i class="fas fa-folder-open"></i>
    <span>Docs</span>
  </a>
  <button class="sc-bottom-item sc-more-trigger <?php echo $isMoreActive ? 'active' : ''; ?>" onclick="toggleBottomMore(this)" data-target="scMoreMenuStudent">
    <i class="fas fa-ellipsis-h"></i>
    <span>More</span>
  </button>
</nav>

<div class="sc-more-menu d-lg-none" id="scMoreMenuStudent">
  <div class="sc-more-overlay" onclick="closeBottomMore()"></div>
  <div class="sc-more-sheet">
    <div class="sc-more-handle"></div>
    <div class="sc-more-grid">
      <a href="/student/live-classes" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-video"></i></div>
        <span>Live Classes</span>
      </a>
      <a href="/student/assignments" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-tasks"></i></div>
        <span>Assignments</span>
      </a>
      <a href="/student/certificates" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-award"></i></div>
        <span>Certificates</span>
      </a>
      <a href="/student/payments" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-credit-card"></i></div>
        <span>Payments</span>
      </a>
      <a href="/student/profile" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-user-cog"></i></div>
        <span>Profile</span>
      </a>
      <a href="/auth/logout" class="sc-more-item sc-more-danger">
        <div class="sc-more-icon"><i class="fas fa-sign-out-alt"></i></div>
        <span>Logout</span>
      </a>
    </div>
  </div>
</div>
