<?php
global $auth, $lang, $db;
$currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$user = $auth->getCurrentUser();
$userName = $user['name'] ?? ($_SESSION['user_name'] ?? 'Admin');
$avatarUrl = $user['avatar_url'] ?? '';
$initial = mb_strtoupper(mb_substr($userName, 0, 1));
$settingsUris = ['/admin/settings', '/admin/payment-settings', '/admin/email-settings', '/admin/email-broadcast', '/admin/whatsapp', '/admin/page-content', '/admin/backups', '/admin/seo-settings'];
$isSettingsActive = in_array($currentUri, $settingsUris);
?>

<div id="sidebarOverlay" class="sc-sidebar-overlay"></div>

<aside id="scSidebar" class="sc-sidebar">
  <div class="sidebar-brand">
    <?php global $siteLogo, $siteName; if ($siteLogo): ?>
      <img src="<?php echo sanitize($siteLogo); ?>" alt="Logo" style="max-height:32px;">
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
        <div class="user-role"><span class="role-badge">Admin</span></div>
      </div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <ul class="list-unstyled mb-0">

      <li class="nav-section-title"><span>Main</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/dashboard' ? 'active' : ''; ?>" href="/admin/dashboard">
          <i class="fas fa-th-large"></i><span>Dashboard</span>
        </a>
      </li>

      <li class="nav-section-title"><span>People</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/students' ? 'active' : ''; ?>" href="/admin/students">
          <i class="fas fa-user-graduate"></i><span>Students</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/instructors' ? 'active' : ''; ?>" href="/admin/instructors">
          <i class="fas fa-chalkboard-teacher"></i><span>Instructors</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/admissions' ? 'active' : ''; ?>" href="/admin/admissions">
          <i class="fas fa-user-plus"></i><span>Admissions</span>
        </a>
      </li>

      <?php
        $newEnquiries = 0;
        $allEnq = $db->getAll('contact_submissions');
        foreach ($allEnq as $_eq) { if (($_eq['status'] ?? 'new') === 'new') $newEnquiries++; }
      ?>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/enquiries' ? 'active' : ''; ?>" href="/admin/enquiries">
          <i class="fas fa-inbox"></i><span>Enquiries</span>
          <?php if ($newEnquiries > 0): ?>
            <span class="badge bg-danger rounded-pill ms-auto sidebar-enq-badge" style="font-size:0.65rem;"><?php echo $newEnquiries; ?></span>
          <?php endif; ?>
        </a>
      </li>

      <li class="nav-section-title"><span>Academics</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/courses' ? 'active' : ''; ?>" href="/admin/courses">
          <i class="fas fa-book-open"></i><span>Courses</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/exams' ? 'active' : ''; ?>" href="/admin/exams">
          <i class="fas fa-clipboard-check"></i><span>Exams</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/assignments' ? 'active' : ''; ?>" href="/admin/assignments">
          <i class="fas fa-tasks"></i><span>Assignments</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/certificates' ? 'active' : ''; ?>" href="/admin/certificates">
          <i class="fas fa-award"></i><span>Certificates</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/documents' ? 'active' : ''; ?>" href="/admin/documents">
          <i class="fas fa-folder-open"></i><span>Documents</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/trades' ? 'active' : ''; ?>" href="/admin/trades">
          <i class="fas fa-hard-hat"></i><span>Trade Validation</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/live-classes' ? 'active' : ''; ?>" href="/admin/live-classes">
          <i class="fas fa-video"></i><span>Live Classes</span>
        </a>
      </li>
      <?php
        $pendingLangReqs = 0;
        $allLangReqs = $db->getAll('language_requests');
        foreach ($allLangReqs as $_lr) { if (($_lr['status'] ?? '') === 'pending') $pendingLangReqs++; }
      ?>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/language-requests' ? 'active' : ''; ?>" href="/admin/language-requests">
          <i class="fas fa-language"></i><span>Language Requests</span>
          <?php if ($pendingLangReqs > 0): ?>
            <span class="badge bg-danger rounded-pill ms-auto" style="font-size:0.65rem;"><?php echo $pendingLangReqs; ?></span>
          <?php endif; ?>
        </a>
      </li>

      <li class="nav-section-title"><span>Results</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/marksheets' ? 'active' : ''; ?>" href="/admin/marksheets">
          <i class="fas fa-scroll"></i><span>Marksheets</span>
        </a>
      </li>

      <li class="nav-section-title"><span>Finance</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/payments' ? 'active' : ''; ?>" href="/admin/payments">
          <i class="fas fa-credit-card"></i><span>Payments</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/coupons' ? 'active' : ''; ?>" href="/admin/coupons">
          <i class="fas fa-tags"></i><span>Coupons</span>
        </a>
      </li>

      <li class="nav-section-title"><span>Content</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/accreditations' ? 'active' : ''; ?>" href="/admin/accreditations">
          <i class="fas fa-medal"></i><span>Accreditations</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/image-library' ? 'active' : ''; ?>" href="/admin/image-library">
          <i class="fas fa-images"></i><span>Image Library</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/reviews' ? 'active' : ''; ?>" href="/admin/reviews">
          <i class="fas fa-star"></i><span>Reviews</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/terms' ? 'active' : ''; ?>" href="/admin/terms">
          <i class="fas fa-file-contract"></i><span>Terms & Conditions</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/blog' ? 'active' : ''; ?>" href="/admin/blog">
          <i class="fas fa-blog"></i><span>Blog</span>
        </a>
      </li>

      <li class="nav-section-title"><span>Analytics & Tools</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/analytics' ? 'active' : ''; ?>" href="/admin/analytics">
          <i class="fas fa-chart-line"></i><span>Analytics</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/logs' ? 'active' : ''; ?>" href="/admin/logs">
          <i class="fas fa-clipboard-list"></i><span>Activity Logs</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/reports' ? 'active' : ''; ?>" href="/admin/reports">
          <i class="fas fa-chart-bar"></i><span>Reports</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/seo-settings' ? 'active' : ''; ?>" href="/admin/seo-settings">
          <i class="fas fa-search-plus"></i><span>SEO Settings</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentUri === '/admin/chat-settings' ? 'active' : ''; ?>" href="/admin/chat-settings">
          <i class="fas fa-robot"></i><span>AI Chat</span>
        </a>
      </li>

      <li class="nav-section-title"><span>Configuration</span></li>
      <li class="nav-item">
        <a class="nav-link <?php echo $isSettingsActive ? '' : 'collapsed'; ?>"
           data-bs-toggle="collapse" href="#settingsMenu" role="button"
           aria-expanded="<?php echo $isSettingsActive ? 'true' : 'false'; ?>">
          <i class="fas fa-cog"></i><span>Settings</span>
          <i class="fas fa-chevron-down ms-auto sc-collapse-icon"></i>
        </a>
        <div class="collapse <?php echo $isSettingsActive ? 'show' : ''; ?>" id="settingsMenu">
          <a class="nav-link sub-link <?php echo $currentUri === '/admin/settings' ? 'active' : ''; ?>" href="/admin/settings">
            <i class="fas fa-sliders-h"></i><span>General</span>
          </a>
          <a class="nav-link sub-link <?php echo $currentUri === '/admin/payment-settings' ? 'active' : ''; ?>" href="/admin/payment-settings">
            <i class="fas fa-money-bill-wave"></i><span>Payment Gateway</span>
          </a>
          <a class="nav-link sub-link <?php echo $currentUri === '/admin/email-settings' ? 'active' : ''; ?>" href="/admin/email-settings">
            <i class="fas fa-envelope"></i><span>Email / SMTP</span>
          </a>
          <a class="nav-link sub-link <?php echo $currentUri === '/admin/email-broadcast' ? 'active' : ''; ?>" href="/admin/email-broadcast">
            <i class="fas fa-paper-plane"></i><span>Email Broadcast</span>
          </a>
          <a class="nav-link sub-link <?php echo $currentUri === '/admin/whatsapp' ? 'active' : ''; ?>" href="/admin/whatsapp">
            <i class="fab fa-whatsapp"></i><span>WhatsApp</span>
          </a>
          <a class="nav-link sub-link <?php echo $currentUri === '/admin/page-content' ? 'active' : ''; ?>" href="/admin/page-content">
            <i class="fas fa-file-edit"></i><span>Page Content</span>
          </a>
          <a class="nav-link sub-link <?php echo $currentUri === '/admin/backups' ? 'active' : ''; ?>" href="/admin/backups">
            <i class="fas fa-database"></i><span>Backup & Restore</span>
          </a>
        </div>
      </li>
    </ul>
  </nav>

  <div class="sidebar-footer">
    <a class="nav-link" href="/" target="_blank">
      <i class="fas fa-external-link-alt"></i><span>Visit Site</span>
    </a>
    <a class="nav-link" href="/admin/profile">
      <i class="fas fa-user-cog"></i><span>My Profile</span>
    </a>
    <a class="nav-link text-danger-subtle" href="/auth/logout">
      <i class="fas fa-sign-out-alt"></i><span>Logout</span>
    </a>
  </div>
</aside>
