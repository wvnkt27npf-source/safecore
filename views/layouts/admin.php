<?php
global $auth, $lang, $siteSettings;
$user = $auth->getCurrentUser();
$_ga4Id = $siteSettings['ga4_id'] ?? '';
$_gtmId = $siteSettings['gtm_id'] ?? '';
$_fbPixelId = $siteSettings['fb_pixel_id'] ?? '';
$_customHeadScripts = $siteSettings['custom_head_scripts'] ?? '';
$userName = $user['name'] ?? ($_SESSION['user_name'] ?? 'Admin');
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
  <title><?php echo sanitize($pageTitle ?? 'Admin Panel'); ?> - <?php echo sanitize($lang->get('site_name')); ?></title>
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
  <link href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css" rel="stylesheet">
  <link href="<?php echo asset('assets/css/style.css'); ?>" rel="stylesheet">
  <?php if ($_gtmId): ?>
  <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?php echo sanitize($_gtmId); ?>');</script>
  <?php endif; ?>
  <?php if ($_ga4Id): ?>
  <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo sanitize($_ga4Id); ?>"></script>
  <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?php echo sanitize($_ga4Id); ?>');</script>
  <?php endif; ?>
  <?php if ($_fbPixelId): ?>
  <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?php echo sanitize($_fbPixelId); ?>');fbq('track','PageView');</script>
  <?php endif; ?>
  <?php if ($_customHeadScripts): echo $_customHeadScripts; endif; ?>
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
  <?php if ($_gtmId): ?>
  <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo sanitize($_gtmId); ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
  <?php endif; ?>
  <?php include BASE_PATH . '/views/partials/sidebar_admin.php'; ?>

  <div class="sc-main-content">
    <div class="sc-topbar">
      <div class="d-flex align-items-center gap-3">
        <button id="sidebarToggle" class="sc-sidebar-toggle">
          <i class="fas fa-bars"></i>
        </button>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="/admin/dashboard" class="text-decoration-none">Admin</a></li>
            <li class="breadcrumb-item active"><?php echo sanitize($breadcrumbTitle); ?></li>
          </ol>
        </nav>
      </div>
      <div class="d-flex align-items-center gap-3">
        <div class="sc-global-search position-relative">
          <div class="sc-search-input-wrap">
            <i class="fas fa-search sc-search-icon"></i>
            <input type="text" id="adminGlobalSearch" class="form-control form-control-sm" placeholder="Search students, courses, exams..." autocomplete="off">
            <kbd class="sc-search-kbd d-none d-md-inline-block">/</kbd>
          </div>
          <div id="searchResultsDropdown" class="sc-search-results-dropdown d-none">
            <div id="searchResultsList"></div>
            <div id="searchNoResults" class="sc-search-empty d-none">
              <i class="fas fa-search"></i>
              <span>No results found</span>
            </div>
            <div id="searchLoading" class="sc-search-empty d-none">
              <i class="fas fa-spinner fa-spin"></i>
              <span>Searching...</span>
            </div>
          </div>
        </div>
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
            <li><a class="dropdown-item" href="/admin/profile"><i class="fas fa-user-edit me-2"></i><?php echo sanitize($lang->get('profile.edit_profile')); ?></a></li>
            <li><a class="dropdown-item" href="/admin/settings"><i class="fas fa-cog me-2"></i><?php echo sanitize($lang->get('admin.settings')); ?></a></li>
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
  <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <?php include BASE_PATH . '/views/partials/bottom_bar_admin.php'; ?>

  <script src="<?php echo asset('assets/js/app.js'); ?>"></script>
  <script src="<?php echo asset('assets/js/gtranslate.js'); ?>"></script>
  <script>
  (function(){
    const searchInput = document.getElementById('adminGlobalSearch');
    const dropdown = document.getElementById('searchResultsDropdown');
    const resultsList = document.getElementById('searchResultsList');
    const noResults = document.getElementById('searchNoResults');
    const searchLoading = document.getElementById('searchLoading');
    let debounceTimer = null;

    if (!searchInput) return;

    const typeColors = {
      student: '#1a237e',
      course: '#2e7d32',
      exam: '#e65100',
      certificate: '#6a1b9a',
      instructor: '#00838f'
    };

    function performSearch(query) {
      if (query.length < 2) {
        dropdown.classList.add('d-none');
        return;
      }
      dropdown.classList.remove('d-none');
      resultsList.innerHTML = '';
      noResults.classList.add('d-none');
      searchLoading.classList.remove('d-none');

      SafeCore.ajaxRequest('/api/search?q=' + encodeURIComponent(query), {
        method: 'GET',
        headers: { 'Content-Type': 'application/json' }
      }).then(function(res) {
        searchLoading.classList.add('d-none');
        if (!res.success || !res.data || res.data.length === 0) {
          noResults.classList.remove('d-none');
          resultsList.innerHTML = '';
          return;
        }
        noResults.classList.add('d-none');
        resultsList.innerHTML = '';
        res.data.forEach(function(item) {
          var a = document.createElement('a');
          a.href = item.url;
          a.className = 'sc-search-result-item';
          var color = typeColors[item.type] || '#1a237e';
          a.innerHTML = '<div class="sc-search-result-icon" style="background:' + color + '20;color:' + color + '"><i class="fas ' + item.icon + '"></i></div>' +
            '<div class="sc-search-result-info"><div class="sc-search-result-title">' + escapeHtml(item.title) + '</div>' +
            '<div class="sc-search-result-subtitle">' + escapeHtml(item.subtitle) + '</div></div>' +
            '<span class="sc-search-result-type">' + item.type + '</span>';
          resultsList.appendChild(a);
        });
      }).catch(function() {
        searchLoading.classList.add('d-none');
        noResults.classList.remove('d-none');
      });
    }

    function escapeHtml(str) {
      var div = document.createElement('div');
      div.textContent = str;
      return div.innerHTML;
    }

    searchInput.addEventListener('input', function() {
      clearTimeout(debounceTimer);
      var q = this.value.trim();
      debounceTimer = setTimeout(function() { performSearch(q); }, 300);
    });

    searchInput.addEventListener('focus', function() {
      if (this.value.trim().length >= 2) {
        dropdown.classList.remove('d-none');
      }
    });

    document.addEventListener('click', function(e) {
      if (!e.target.closest('.sc-global-search')) {
        dropdown.classList.add('d-none');
      }
    });

    document.addEventListener('keydown', function(e) {
      if (e.key === '/' && !['INPUT','TEXTAREA','SELECT'].includes(document.activeElement.tagName)) {
        e.preventDefault();
        searchInput.focus();
      }
      if (e.key === 'Escape') {
        dropdown.classList.add('d-none');
        searchInput.blur();
      }
    });
  })();
  </script>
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
