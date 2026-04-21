<?php
global $auth, $lang;
$user = $auth->getCurrentUser();
$userName = $user['name'] ?? ($_SESSION['user_name'] ?? 'Instructor');
$avatarUrl = $user['avatar_url'] ?? '';
$initial = mb_strtoupper(mb_substr($userName, 0, 1));
$currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$segments = explode('/', trim($currentUri, '/'));
$breadcrumbTitle = ucfirst(end($segments));
?>
<!DOCTYPE html>
<html lang="<?php echo $lang->getCurrentLang(); ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo csrf_token(); ?>">
  <meta name="robots" content="noindex, nofollow">
  <title><?php echo sanitize($pageTitle ?? 'Instructor Panel'); ?> - <?php echo sanitize($lang->get('site_name')); ?></title>
  <link rel="icon" type="image/x-icon" href="<?php echo asset('assets/img/favicon.ico'); ?>">
  <link rel="manifest" href="/manifest.json">
  <meta name="theme-color" content="#1a237e">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="SafeCore">
  <link rel="apple-touch-icon" href="/assets/icons/icon-192x192.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">
  <link href="<?php echo asset('assets/css/style.css'); ?>" rel="stylesheet">
  <script>
    (function(){
      const t = localStorage.getItem('sc-theme') || 'light';
      document.documentElement.setAttribute('data-bs-theme', t);
      const st = localStorage.getItem('sc-site-theme') || 'classic';
      document.documentElement.setAttribute('data-sc-theme', st);
    })();
  </script>
</head>
<body>
  <?php include BASE_PATH . '/views/partials/impersonate_bar.php'; ?>
  <?php include BASE_PATH . '/views/partials/sidebar_instructor.php'; ?>

  <div class="sc-main-content">
    <div class="sc-topbar">
      <div class="d-flex align-items-center gap-3">
        <button id="sidebarToggle" class="sc-sidebar-toggle">
          <i class="fas fa-bars"></i>
        </button>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="/instructor/dashboard" class="text-decoration-none">Instructor</a></li>
            <li class="breadcrumb-item active"><?php echo sanitize($breadcrumbTitle); ?></li>
          </ol>
        </nav>
      </div>
      <div class="d-flex align-items-center gap-3">
        <button class="sc-theme-toggle" onclick="SafeCore.toggleTheme()" id="themeToggleBtn">
          <i class="fas fa-moon"></i>
        </button>
        <div class="sc-notif-wrap position-relative">
          <button class="sc-notif-bell" id="notifBellBtn" type="button">
            <i class="fas fa-bell"></i>
            <span class="sc-notif-badge d-none" id="notifBadge">0</span>
          </button>
          <div class="sc-notif-dropdown d-none" id="notifDropdown">
            <div class="sc-notif-header">
              <span>Notifications</span>
              <button id="notifMarkAllRead">Mark all read</button>
            </div>
            <div class="sc-notif-list" id="notifList">
              <div class="sc-notif-empty" id="notifEmpty">
                <i class="fas fa-bell-slash"></i>
                <span>No notifications</span>
              </div>
            </div>
          </div>
        </div>
        <div class="sc-gtranslate-wrap"></div>
        <div class="user-menu dropdown">
          <a href="#" class="dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            <?php if ($avatarUrl): ?>
              <img src="<?php echo sanitize($avatarUrl); ?>" alt="Avatar" class="avatar-sm">
            <?php else: ?>
              <span class="avatar-sm-placeholder"><?php echo $initial; ?></span>
            <?php endif; ?>
            <span class="d-none d-md-inline"><?php echo sanitize($userName); ?></span>
            <i class="fas fa-chevron-down small"></i>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="/instructor/dashboard"><i class="fas fa-tachometer-alt me-2"></i><?php echo sanitize($lang->get('nav.dashboard')); ?></a></li>
            <li><a class="dropdown-item" href="/instructor/profile"><i class="fas fa-user-cog me-2"></i><?php echo sanitize($lang->get('nav.profile')); ?></a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="/auth/logout"><i class="fas fa-sign-out-alt me-2"></i><?php echo sanitize($lang->get('nav.logout')); ?></a></li>
          </ul>
        </div>
      </div>
    </div>

    <div class="sc-content-area">
      <?php echo $content ?? ''; ?>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
  <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
  <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <?php include BASE_PATH . '/views/partials/bottom_bar_instructor.php'; ?>

  <script src="<?php echo asset('assets/js/app.js'); ?>"></script>
  <script src="<?php echo asset('assets/js/gtranslate.js'); ?>"></script>
  <?php
    $flashMessages = getFlash();
    if (!empty($flashMessages)):
  ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      SafeCore.showFlash(<?php echo json_encode($flashMessages); ?>);
    });
  </script>
  <?php endif; ?>
</body>
</html>
