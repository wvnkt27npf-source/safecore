<?php
global $auth, $lang, $tickerEnabled, $tickerText;
$currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$currentLang = $lang->getCurrentLang();
$bannerText = !empty($tickerText) ? $tickerText : $lang->get('home.promo_banner');
?>

<div class="sc-accent-line"></div>

<div id="promoBanner" class="sc-promo-banner"<?php if ($tickerEnabled !== 'true'): ?> style="display:none"<?php endif; ?>>
  <div class="sc-marquee-wrap">
    <div class="sc-marquee">
      <span><i class="fas fa-bullhorn me-2"></i><?php echo sanitize($bannerText); ?></span>
      <span><i class="fas fa-graduation-cap me-2"></i><?php echo sanitize($bannerText); ?></span>
      <span><i class="fas fa-bullhorn me-2"></i><?php echo sanitize($bannerText); ?></span>
      <span><i class="fas fa-graduation-cap me-2"></i><?php echo sanitize($bannerText); ?></span>
    </div>
  </div>
  <button type="button" class="btn-close" aria-label="Close" onclick="SafeCore.dismissPromo()"></button>
</div>

<nav class="navbar navbar-expand-xl sc-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand" href="/">
      <?php global $siteLogo, $siteName; if ($siteLogo): ?>
        <img src="<?php echo sanitize($siteLogo); ?>" alt="<?php echo sanitize($siteName); ?>" style="max-height:36px;">
      <?php else: ?>
        <i class="fas fa-shield-alt"></i>
      <?php endif; ?>
      <span><?php echo sanitize($siteName); ?></span>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav" aria-controls="mobileNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarMain">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item">
          <a class="nav-link text-nowrap <?php echo $currentUri === '/about' ? 'active' : ''; ?>" href="/about"><?php echo sanitize($lang->get('nav.about')); ?></a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-nowrap <?php echo $currentUri === '/courses' ? 'active' : ''; ?>" href="/courses"><?php echo sanitize($lang->get('nav.courses')); ?></a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-nowrap <?php echo $currentUri === '/elearning' ? 'active' : ''; ?>" href="/elearning"><?php echo sanitize($lang->get('nav.elearning')); ?></a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-nowrap <?php echo $currentUri === '/trade-validation' ? 'active' : ''; ?>" href="/trade-validation"><?php echo sanitize($lang->get('nav.trade_validation')); ?></a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-nowrap <?php echo $currentUri === '/verify-certificate' ? 'active' : ''; ?>" href="/verify-certificate"><?php echo sanitize($lang->get('nav.cert_verification')); ?></a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-nowrap <?php echo strpos($currentUri, '/blog') === 0 ? 'active' : ''; ?>" href="/blog"><?php echo $lang->getCurrentLang() === 'hi' ? 'ब्लॉग' : 'Blog'; ?></a>
        </li>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <div class="dropdown">
          <button class="sc-theme-toggle dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Theme">
            <i class="fas fa-palette"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end p-3" style="min-width: 200px;">
            <li><h6 class="dropdown-header">Select Theme</h6></li>
            <li>
              <div class="sc-theme-selector px-2 py-1">
                <span class="sc-theme-dot" data-theme="classic" title="Classic Blue" onclick="SafeCore.setTheme('classic')"></span>
                <span class="sc-theme-dot" data-theme="ocean" title="Ocean Teal" onclick="SafeCore.setTheme('ocean')"></span>
                <span class="sc-theme-dot" data-theme="forest" title="Forest Green" onclick="SafeCore.setTheme('forest')"></span>
                <span class="sc-theme-dot" data-theme="royal" title="Royal Purple" onclick="SafeCore.setTheme('royal')"></span>
                <span class="sc-theme-dot" data-theme="crimson" title="Crimson Red" onclick="SafeCore.setTheme('crimson')"></span>
              </div>
            </li>
          </ul>
        </div>

        <button id="themeToggleBtn" class="sc-theme-toggle" onclick="SafeCore.toggleTheme()" title="<?php echo sanitize($lang->get('dark_mode')); ?>">
          <i class="fas fa-moon"></i>
        </button>

        <div class="sc-gtranslate-wrap"></div>

        <?php if ($auth->isLoggedIn()): ?>
          <?php
            $role = $_SESSION['role'] ?? 'student';
            $dashUrl = '/' . $role . '/dashboard';
          ?>
          <a href="<?php echo $dashUrl; ?>" class="btn btn-sc-primary btn-sm"><?php echo sanitize($lang->get('nav.dashboard')); ?></a>
          <a href="/auth/logout" class="btn btn-sc-outline btn-sm"><?php echo sanitize($lang->get('nav.logout')); ?></a>
        <?php else: ?>
          <a href="/auth/login" class="btn btn-sc-primary btn-sm"><?php echo sanitize($lang->get('nav.login')); ?></a>
          <a href="/auth/register" class="btn btn-sc-accent btn-sm"><?php echo sanitize($lang->get('nav.register')); ?></a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileNav" aria-labelledby="mobileNavLabel">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title" id="mobileNavLabel">
      <?php global $siteLogo, $siteName; if ($siteLogo): ?>
        <img src="<?php echo sanitize($siteLogo); ?>" alt="Logo" style="max-height:30px;" class="me-2">
      <?php else: ?>
        <i class="fas fa-shield-alt text-warning me-2"></i>
      <?php endif; ?>
      <?php echo sanitize($siteName); ?>
    </h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body">
    <nav class="sc-offcanvas-nav">
      <a class="nav-link <?php echo $currentUri === '/about' ? 'active' : ''; ?>" href="/about"><i class="fas fa-info-circle me-2"></i><?php echo sanitize($lang->get('nav.about')); ?></a>
      <a class="nav-link <?php echo $currentUri === '/courses' ? 'active' : ''; ?>" href="/courses"><i class="fas fa-book me-2"></i><?php echo sanitize($lang->get('nav.courses')); ?></a>
      <a class="nav-link <?php echo $currentUri === '/elearning' ? 'active' : ''; ?>" href="/elearning"><i class="fas fa-laptop me-2"></i><?php echo sanitize($lang->get('nav.elearning')); ?></a>
      <a class="nav-link <?php echo $currentUri === '/trade-validation' ? 'active' : ''; ?>" href="/trade-validation"><i class="fas fa-check-circle me-2"></i><?php echo sanitize($lang->get('nav.trade_validation')); ?></a>
      <a class="nav-link <?php echo $currentUri === '/verify-certificate' ? 'active' : ''; ?>" href="/verify-certificate"><i class="fas fa-certificate me-2"></i><?php echo sanitize($lang->get('nav.cert_verification')); ?></a>
      <a class="nav-link <?php echo strpos($currentUri, '/blog') === 0 ? 'active' : ''; ?>" href="/blog"><i class="fas fa-blog me-2"></i><?php echo $lang->getCurrentLang() === 'hi' ? 'ब्लॉग' : 'Blog'; ?></a>
    </nav>
    <hr>
    <div class="d-flex gap-2 mb-3 flex-wrap">
      <div class="dropdown">
        <button class="sc-theme-toggle dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Theme">
          <i class="fas fa-palette"></i>
        </button>
        <ul class="dropdown-menu p-3" style="min-width: 200px;">
          <li><h6 class="dropdown-header">Select Theme</h6></li>
          <li>
            <div class="sc-theme-selector px-2 py-1">
              <span class="sc-theme-dot" data-theme="classic" title="Classic Blue" onclick="SafeCore.setTheme('classic')"></span>
              <span class="sc-theme-dot" data-theme="ocean" title="Ocean Teal" onclick="SafeCore.setTheme('ocean')"></span>
              <span class="sc-theme-dot" data-theme="forest" title="Forest Green" onclick="SafeCore.setTheme('forest')"></span>
              <span class="sc-theme-dot" data-theme="royal" title="Royal Purple" onclick="SafeCore.setTheme('royal')"></span>
              <span class="sc-theme-dot" data-theme="crimson" title="Crimson Red" onclick="SafeCore.setTheme('crimson')"></span>
            </div>
          </li>
        </ul>
      </div>
      <button class="sc-theme-toggle" onclick="SafeCore.toggleTheme()"><i class="fas fa-moon"></i></button>
      <div class="sc-gtranslate-wrap"></div>
    </div>
    <div class="d-grid gap-2">
      <?php if ($auth->isLoggedIn()): ?>
        <a href="<?php echo $dashUrl ?? '/student/dashboard'; ?>" class="btn btn-sc-primary"><?php echo sanitize($lang->get('nav.dashboard')); ?></a>
        <a href="/auth/logout" class="btn btn-sc-outline"><?php echo sanitize($lang->get('nav.logout')); ?></a>
      <?php else: ?>
        <a href="/auth/login" class="btn btn-sc-primary"><?php echo sanitize($lang->get('nav.login')); ?></a>
        <a href="/auth/register" class="btn btn-sc-accent"><?php echo sanitize($lang->get('nav.register')); ?></a>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
(function() {
  var mobileNav = document.getElementById('mobileNav');
  if (!mobileNav) return;
  mobileNav.addEventListener('hidden.bs.offcanvas', function() {
    document.body.style.overflow = '';
    document.body.style.paddingRight = '';
  });
  mobileNav.addEventListener('hide.bs.offcanvas', function() {
    setTimeout(function() {
      document.body.style.overflow = '';
      document.body.style.paddingRight = '';
    }, 350);
  });
  document.addEventListener('visibilitychange', function() {
    if (!document.hidden && !mobileNav.classList.contains('show')) {
      document.body.style.overflow = '';
      document.body.style.paddingRight = '';
    }
  });
})();
</script>
