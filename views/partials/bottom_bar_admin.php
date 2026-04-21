<?php
$currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$morePages = ['/admin/exams', '/admin/certificates', '/admin/documents', '/admin/trades', '/admin/live-classes', '/admin/coupons', '/admin/accreditations', '/admin/image-library', '/admin/reviews', '/admin/terms', '/admin/chat-settings', '/admin/reports', '/admin/settings', '/admin/payment-settings', '/admin/email-settings', '/admin/whatsapp', '/admin/page-content', '/admin/backups', '/admin/profile', '/admin/admissions', '/admin/instructors'];
$isMoreActive = in_array($currentUri, $morePages);
?>
<nav class="sc-bottom-bar d-lg-none">
  <a href="/admin/dashboard" class="sc-bottom-item <?php echo $currentUri === '/admin/dashboard' ? 'active' : ''; ?>">
    <i class="fas fa-th-large"></i>
    <span>Dashboard</span>
  </a>
  <a href="/admin/students" class="sc-bottom-item <?php echo strpos($currentUri, '/admin/students') === 0 ? 'active' : ''; ?>">
    <i class="fas fa-user-graduate"></i>
    <span>Students</span>
  </a>
  <a href="/admin/courses" class="sc-bottom-item <?php echo strpos($currentUri, '/admin/courses') === 0 ? 'active' : ''; ?>">
    <i class="fas fa-book-open"></i>
    <span>Courses</span>
  </a>
  <a href="/admin/payments" class="sc-bottom-item <?php echo strpos($currentUri, '/admin/payments') === 0 ? 'active' : ''; ?>">
    <i class="fas fa-credit-card"></i>
    <span>Payments</span>
  </a>
  <button class="sc-bottom-item sc-more-trigger <?php echo $isMoreActive ? 'active' : ''; ?>" onclick="toggleBottomMore(this)" data-target="scMoreMenuAdmin">
    <i class="fas fa-ellipsis-h"></i>
    <span>More</span>
  </button>
</nav>

<div class="sc-more-menu d-lg-none" id="scMoreMenuAdmin">
  <div class="sc-more-overlay" onclick="closeBottomMore()"></div>
  <div class="sc-more-sheet">
    <div class="sc-more-handle"></div>
    <div class="sc-more-grid">
      <a href="/admin/admissions" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-user-plus"></i></div>
        <span>Admissions</span>
      </a>
      <a href="/admin/instructors" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-chalkboard-teacher"></i></div>
        <span>Instructors</span>
      </a>
      <a href="/admin/exams" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-clipboard-check"></i></div>
        <span>Exams</span>
      </a>
      <a href="/admin/certificates" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-award"></i></div>
        <span>Certificates</span>
      </a>
      <a href="/admin/documents" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-folder-open"></i></div>
        <span>Documents</span>
      </a>
      <a href="/admin/live-classes" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-video"></i></div>
        <span>Live Classes</span>
      </a>
      <a href="/admin/coupons" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-tags"></i></div>
        <span>Coupons</span>
      </a>
      <a href="/admin/reports" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-chart-bar"></i></div>
        <span>Reports</span>
      </a>
      <a href="/admin/settings" class="sc-more-item">
        <div class="sc-more-icon"><i class="fas fa-cog"></i></div>
        <span>Settings</span>
      </a>
      <a href="/admin/profile" class="sc-more-item">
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
