<?php
global $lang, $db;
$pageTitle = $lang->get('nav.trade_validation');
$pageDescription = 'Validate and certify trade skills - scaffolding, rigging, crane operation, electrical safety, and more specialized industrial trades.';
$isHindi = $lang->getCurrentLang() === 'hi';

$allTrades = $db->getAll('trades');
$trades = array_filter($allTrades, function($t) { return ($t['is_active'] ?? '') === 'true'; });
usort($trades, function($a, $b) {
    return ((int)($a['display_order'] ?? 999)) - ((int)($b['display_order'] ?? 999));
});
$trades = array_values($trades);

$allCourses = $db->getAll('courses');
$tvCourses = array_values(array_filter($allCourses, function($c) {
    return ($c['is_active'] === 'true' || $c['is_active'] === '1') &&
           strtolower($c['wing'] ?? '') === 'trade_validation';
}));

$categories = [];
foreach ($trades as $t) {
    $cat = $t['category'] ?? 'Other';
    if (!in_array($cat, $categories)) $categories[] = $cat;
}

$categoryFilter = $_GET['category'] ?? '';
$searchQuery = $_GET['q'] ?? '';
$filteredTrades = $trades;
if ($categoryFilter) {
    $filteredTrades = array_filter($filteredTrades, function($t) use ($categoryFilter) { return ($t['category'] ?? '') === $categoryFilter; });
}
if ($searchQuery) {
    $q = mb_strtolower(trim($searchQuery));
    $filteredTrades = array_filter($filteredTrades, function($t) use ($q) {
        return str_contains(mb_strtolower($t['title'] ?? ''), $q) || str_contains(mb_strtolower($t['description'] ?? ''), $q) || str_contains(mb_strtolower($t['category'] ?? ''), $q);
    });
}
$filteredTrades = array_values($filteredTrades);

$categoryColors = [
    'Rigging' => '#1565c0',
    'Scaffolding' => '#2e7d32',
    'Crane Operations' => '#e65100',
    'Other Trades' => '#6a1b9a',
];
$categoryIcons = [
    'Rigging' => 'fa-link',
    'Scaffolding' => 'fa-layer-group',
    'Crane Operations' => 'fa-truck-loading',
    'Other Trades' => 'fa-tools',
];

ob_start();
?>

<style>
.sc-trade-hero {
  background: linear-gradient(135deg, rgba(var(--sc-primary-rgb), 0.92), rgba(var(--sc-primary-rgb), 0.82)), url('/assets/images/trade_validation_hero.webp');
  background-size: cover;
  background-position: center;
}
.sc-trade-card {
  border-radius: var(--sc-radius-lg);
  overflow: hidden;
  transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
  border: 1px solid rgba(0,0,0,0.06);
}
.sc-trade-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 20px 40px rgba(0,0,0,0.12) !important;
}
.sc-trade-card .sc-trade-img {
  height: 200px;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  overflow: hidden;
}
.sc-trade-card .sc-trade-img img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.4s ease;
}
.sc-trade-card:hover .sc-trade-img img {
  transform: scale(1.05);
}
.sc-trade-card .sc-trade-img .sc-trade-icon-fallback {
  font-size: 3rem;
  opacity: 0.3;
}
.sc-trade-price {
  font-size: 1.35rem;
  font-weight: 700;
}
.sc-category-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 20px;
  border-radius: 50px;
  font-weight: 600;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.3s;
  border: 2px solid transparent;
  text-decoration: none;
}
.sc-category-pill:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}
.sc-category-pill.active {
  border-color: currentColor;
}
.sc-featured-badge {
  position: absolute;
  top: 12px;
  left: 12px;
  z-index: 2;
}
.sc-category-badge {
  position: absolute;
  top: 12px;
  right: 12px;
  z-index: 2;
}
.sc-step-connector {
  position: relative;
}
.sc-step-connector::after {
  content: '';
  position: absolute;
  top: 50%;
  right: -15px;
  width: 30px;
  height: 2px;
  background: var(--sc-text-muted);
  opacity: 0.3;
}
.sc-reg-stepper {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-wrap: wrap;
  gap: 0;
  padding: 1.5rem 0;
}
.sc-reg-step {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 18px;
  border-radius: 50px;
  font-weight: 600;
  font-size: 0.92rem;
  background: rgba(255,255,255,0.15);
  color: rgba(255,255,255,0.85);
  transition: all 0.3s;
}
.sc-reg-step .sc-step-num {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.85rem;
  background: rgba(255,255,255,0.25);
  color: #fff;
  flex-shrink: 0;
}
.sc-reg-step.active {
  background: rgba(255,255,255,0.3);
  color: #fff;
}
.sc-reg-step.active .sc-step-num {
  background: #fff;
  color: var(--sc-primary);
}
.sc-reg-arrow {
  color: rgba(255,255,255,0.4);
  font-size: 1.1rem;
  margin: 0 4px;
}
@media (max-width: 991px) {
  .sc-step-connector::after { display: none; }
  .sc-trade-card .sc-trade-img { height: 180px; }
  .sc-reg-step { padding: 8px 12px; font-size: 0.82rem; }
  .sc-reg-step .sc-step-num { width: 26px; height: 26px; font-size: 0.75rem; }
}
@media (max-width: 575.98px) {
  .sc-trade-hero .display-5 { font-size: 1.6rem; }
  .sc-trade-hero .fs-5 { font-size: 1rem !important; }
  .sc-category-pill { padding: 6px 14px; font-size: 0.82rem; }
  .sc-trade-price { font-size: 1.1rem; }
  .sc-trade-card .sc-trade-img { height: 160px; }
  .sc-reg-stepper { gap: 4px; }
  .sc-reg-step { padding: 6px 10px; font-size: 0.75rem; }
  .sc-reg-step .sc-step-label { display: none; }
  .sc-reg-arrow { font-size: 0.8rem; }
}
</style>

<section class="py-5 sc-hero-gradient-anim sc-trade-hero">
  <div class="container">
    <div class="text-white py-4" data-reveal="fade-up">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-3">
          <li class="breadcrumb-item"><a href="/" class="text-white-50 text-decoration-none"><i class="fas fa-home me-1"></i><?php echo sanitize($lang->get('nav.home')); ?></a></li>
          <li class="breadcrumb-item text-white active"><?php echo sanitize($lang->get('nav.trade_validation')); ?></li>
        </ol>
      </nav>
      <h1 class="fw-bold display-5 mb-2"><i class="fas fa-certificate me-3"></i><?php echo sanitize($lang->get('nav.trade_validation')); ?></h1>
      <p class="mb-0 fs-5 opacity-75">Get your trade skills validated and certified with industry-recognized standards</p>
      <div class="d-flex flex-wrap gap-3 mt-4">
        <div class="d-flex align-items-center gap-2 bg-white bg-opacity-10 rounded-pill px-3 py-2">
          <i class="fas fa-check-circle text-warning"></i>
          <span class="small"><?php echo count($trades); ?> Trade Programs</span>
        </div>
        <div class="d-flex align-items-center gap-2 bg-white bg-opacity-10 rounded-pill px-3 py-2">
          <i class="fas fa-award text-warning"></i>
          <span class="small">Industry Certified</span>
        </div>
        <div class="d-flex align-items-center gap-2 bg-white bg-opacity-10 rounded-pill px-3 py-2">
          <i class="fas fa-laptop text-warning"></i>
          <span class="small">Online + Offline</span>
        </div>
      </div>
      <div class="sc-reg-stepper mt-4">
        <div class="sc-reg-step active">
          <span class="sc-step-num">1</span>
          <i class="fas fa-hand-pointer"></i>
          <span class="sc-step-label">Select Trade</span>
        </div>
        <i class="fas fa-chevron-right sc-reg-arrow"></i>
        <div class="sc-reg-step">
          <span class="sc-step-num">2</span>
          <i class="fas fa-edit"></i>
          <span class="sc-step-label">Fill Details</span>
        </div>
        <i class="fas fa-chevron-right sc-reg-arrow"></i>
        <div class="sc-reg-step">
          <span class="sc-step-num">3</span>
          <i class="fas fa-credit-card"></i>
          <span class="sc-step-label">Payment</span>
        </div>
        <i class="fas fa-chevron-right sc-reg-arrow"></i>
        <div class="sc-reg-step">
          <span class="sc-step-num">4</span>
          <i class="fas fa-key"></i>
          <span class="sc-step-label">Get Credentials</span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="text-center mb-4" data-reveal="fade-up">
      <h2 class="fw-bold sc-section-title d-inline-block">Select Your Trade Category</h2>
      <p class="text-muted mt-2">Choose your trade specialization and register for validation</p>
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-3 mb-4" data-reveal="fade-up" data-reveal-delay="100">
      <a href="/trade-validation" class="sc-category-pill text-white <?php echo empty($categoryFilter) ? 'active' : ''; ?>" style="background:var(--sc-primary);">
        <i class="fas fa-th-large"></i> All Trades
      </a>
      <?php foreach ($categories as $cat):
        $color = $categoryColors[$cat] ?? '#555';
        $icon = $categoryIcons[$cat] ?? 'fa-tools';
      ?>
      <a href="/trade-validation?category=<?php echo urlencode($cat); ?>" class="sc-category-pill <?php echo $categoryFilter === $cat ? 'active' : ''; ?>" style="background:<?php echo $color; ?>;color:#fff;">
        <i class="fas <?php echo $icon; ?>"></i> <?php echo sanitize($cat); ?>
      </a>
      <?php endforeach; ?>
    </div>

    <div class="card border-0 shadow-sm mb-4" style="border-radius: var(--sc-radius-lg);" data-reveal="fade-up" data-reveal-delay="200">
      <div class="card-body p-3">
        <form method="GET" action="/trade-validation" class="row g-2 align-items-end">
          <?php if ($categoryFilter): ?>
            <input type="hidden" name="category" value="<?php echo sanitize($categoryFilter); ?>">
          <?php endif; ?>
          <div class="col-md-9">
            <div class="input-group">
              <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
              <input type="text" name="q" class="form-control" placeholder="Search trades..." value="<?php echo sanitize($searchQuery); ?>">
            </div>
          </div>
          <div class="col-md-3">
            <button type="submit" class="btn btn-sc-primary w-100"><i class="fas fa-search me-1"></i>Search</button>
          </div>
        </form>
      </div>
    </div>

    <?php if (empty($filteredTrades)): ?>
    <div class="text-center py-5" data-reveal="fade-up">
      <i class="fas fa-hard-hat fa-4x mb-3" style="color: var(--sc-text-muted);"></i>
      <h4 style="color: var(--sc-text-muted);">No trades found</h4>
      <p class="text-muted">Try a different search or category</p>
      <a href="/trade-validation" class="btn btn-sc-primary"><i class="fas fa-redo me-1"></i>Show All Trades</a>
    </div>
    <?php else: ?>

    <?php
    $groupedTrades = [];
    foreach ($filteredTrades as $t) {
        $cat = $t['category'] ?? 'Other';
        $groupedTrades[$cat][] = $t;
    }
    ?>

    <?php foreach ($groupedTrades as $catName => $catTrades):
      $catColor = $categoryColors[$catName] ?? '#555';
      $catIcon = $categoryIcons[$catName] ?? 'fa-tools';
    ?>
    <div class="mb-5">
      <div class="d-flex align-items-center gap-3 mb-4" data-reveal="fade-right">
        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:<?php echo $catColor; ?>;color:#fff;font-size:1.2rem;">
          <i class="fas <?php echo $catIcon; ?>"></i>
        </div>
        <div>
          <h4 class="fw-bold mb-0" style="color:<?php echo $catColor; ?>;"><?php echo sanitize($catName); ?></h4>
          <small class="text-muted"><?php echo count($catTrades); ?> program<?php echo count($catTrades) > 1 ? 's' : ''; ?> available</small>
        </div>
      </div>

      <div class="row g-4">
        <?php
        $tradeDelay = 100;
        foreach ($catTrades as $trade):
          $title = $isHindi && !empty($trade['title_hi']) ? $trade['title_hi'] : ($trade['title'] ?? '');
          $desc = $isHindi && !empty($trade['description_hi']) ? $trade['description_hi'] : ($trade['description'] ?? '');
        ?>
        <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $tradeDelay; ?>">
          <div class="card sc-trade-card border-0 shadow-sm h-100 d-flex flex-column">
            <div class="sc-trade-img" style="background: linear-gradient(135deg, <?php echo $catColor; ?>, <?php echo $catColor; ?>cc);">
              <?php if (!empty($trade['thumbnail_url'])): ?>
                <img src="<?php echo sanitize($trade['thumbnail_url']); ?>" alt="<?php echo sanitize($title); ?>" loading="lazy">
              <?php else: ?>
                <i class="fas <?php echo sanitize($trade['icon'] ?? 'fa-tools'); ?> text-white sc-trade-icon-fallback"></i>
              <?php endif; ?>
              <?php if (($trade['is_featured'] ?? '') === 'true'): ?>
              <div class="sc-featured-badge">
                <span class="badge bg-warning text-dark px-2 py-1"><i class="fas fa-star me-1"></i>Featured</span>
              </div>
              <?php endif; ?>
              <div class="sc-category-badge">
                <span class="badge text-white px-2 py-1" style="background:<?php echo $catColor; ?>;"><?php echo sanitize($catName); ?></span>
              </div>
            </div>
            <div class="card-body p-3 flex-grow-1 d-flex flex-column">
              <h5 class="fw-bold mb-2"><?php echo sanitize($title); ?></h5>
              <?php if (!empty($desc)): ?>
                <p class="text-muted small mb-3 flex-grow-1"><?php echo sanitize(mb_strimwidth($desc, 0, 120, '...')); ?></p>
              <?php else: ?>
                <div class="flex-grow-1"></div>
              <?php endif; ?>
              <div class="d-flex flex-wrap gap-2 mb-3">
                <?php if (!empty($trade['duration'])): ?>
                  <span class="badge bg-light text-dark border"><i class="fas fa-clock me-1" style="color:<?php echo $catColor; ?>;"></i><?php echo sanitize($trade['duration']); ?></span>
                <?php endif; ?>
                <?php if (!empty($trade['eligibility'])): ?>
                  <span class="badge bg-light text-dark border"><i class="fas fa-check-circle me-1 text-success"></i><?php echo sanitize($trade['eligibility']); ?></span>
                <?php endif; ?>
              </div>
              <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                <span class="sc-trade-price" style="color:<?php echo $catColor; ?>;">
                  <?php echo ((float)($trade['fees'] ?? 0)) > 0 ? formatCurrency((float)$trade['fees']) : '<span class="fs-6 fw-normal text-muted">Contact Us</span>'; ?>
                </span>
                <a class="btn btn-sm px-3 py-2 fw-semibold text-white" style="background:<?php echo $catColor; ?>;border-radius:var(--sc-radius-lg);" href="/trade-validation/<?php echo sanitize($trade['id'] ?? ''); ?>">
                  <i class="fas fa-clipboard-check me-1"></i>Enroll Now
                </a>
              </div>
            </div>
          </div>
        </div>
        <?php $tradeDelay += 100; endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>

    <?php endif; ?>
  </div>
</section>


<section class="py-5" style="background: var(--sc-light);">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <h2 class="fw-bold sc-section-title d-inline-block">Trade Validation Process</h2>
      <p class="text-muted mt-3">Follow these simple steps to get your trade validated</p>
    </div>
    <div class="row g-4 justify-content-center">
      <?php
      $steps = [
        ['icon' => 'fa-clipboard-check', 'title' => 'Select Trade & Fill Details', 'desc' => 'Choose your trade and submit registration details', 'color' => '#1565c0'],
        ['icon' => 'fa-credit-card', 'title' => 'Payment', 'desc' => 'Complete the payment for validation process', 'color' => '#2e7d32'],
        ['icon' => 'fa-key', 'title' => 'Receive User ID & Password', 'desc' => 'Get login credentials for study material access', 'color' => '#e65100'],
        ['icon' => 'fa-laptop', 'title' => 'E-Learning Training', 'desc' => 'Complete online training modules at your pace', 'color' => '#6a1b9a'],
        ['icon' => 'fa-certificate', 'title' => 'Get Certificate', 'desc' => 'View details and download your trade certificate', 'color' => '#c62828'],
      ];
      foreach ($steps as $i => $step):
      ?>
      <div class="col-lg col-md-4 col-sm-6" data-reveal="zoom-in" data-reveal-delay="<?php echo (($i + 1) * 100); ?>">
        <div class="card border-0 shadow-sm text-center h-100 position-relative sc-card-hover-advanced">
          <div class="card-body p-4">
            <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width:64px;height:64px;background:<?php echo $step['color']; ?>;color:#fff;font-size:1.5rem;">
              <i class="fas <?php echo $step['icon']; ?>"></i>
            </div>
            <div class="badge rounded-pill mb-2" style="background:<?php echo $step['color']; ?>;">Step <?php echo $i + 1; ?></div>
            <h6 class="fw-bold"><?php echo sanitize($step['title']); ?></h6>
            <p class="text-muted small mb-0"><?php echo sanitize($step['desc']); ?></p>
          </div>
          <?php if ($i < count($steps) - 1): ?>
          <div class="d-none d-lg-block position-absolute top-50 end-0 translate-middle-y" style="right:-20px !important;z-index:1;color:var(--sc-text-muted);font-size:1.5rem;">
            <i class="fas fa-chevron-right"></i>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-6" data-reveal="fade-left">
        <div class="card border-0 shadow-sm h-100" style="border-radius: var(--sc-radius-lg);">
          <div class="card-body p-4">
            <h4 class="fw-bold mb-3"><i class="fas fa-search-plus me-2" style="color: var(--sc-accent);"></i>Certificate Verification</h4>
            <p class="text-muted mb-4">Enter your registration number to view details or download certificate</p>
            <div class="input-group input-group-lg mb-3">
              <span class="input-group-text bg-white"><i class="fas fa-hashtag text-muted"></i></span>
              <input type="text" class="form-control" id="certRegNumber" placeholder="Enter Registration Number">
              <button class="btn btn-sc-accent" id="verifyCertBtn"><i class="fas fa-search me-1"></i>Verify</button>
            </div>
            <div id="certVerifyResult" class="mb-3"></div>
            <a href="/verify-certificate" class="text-decoration-none"><i class="fas fa-external-link-alt me-1"></i>Go to full certificate verification page</a>
          </div>
        </div>
      </div>
      <div class="col-lg-6" data-reveal="fade-right">
        <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid var(--sc-primary); border-radius: var(--sc-radius-lg);">
          <div class="card-body p-4 d-flex flex-column">
            <h4 class="fw-bold mb-3"><i class="fas fa-laptop-code me-2" style="color: var(--sc-primary);"></i>E-Learning Portal</h4>
            <p class="text-muted mb-4 flex-grow-1">Access comprehensive e-learning modules, study materials, and practice tests to prepare for your trade validation assessment.</p>
            <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
              <div class="d-flex align-items-center text-muted"><i class="fas fa-video me-2" style="color: var(--sc-accent);"></i>Video Lessons</div>
              <div class="d-flex align-items-center text-muted"><i class="fas fa-file-alt me-2" style="color: var(--sc-accent);"></i>Study Materials</div>
              <div class="d-flex align-items-center text-muted"><i class="fas fa-tasks me-2" style="color: var(--sc-accent);"></i>Practice Tests</div>
            </div>
            <a href="/elearning" class="btn btn-sc-primary btn-lg"><i class="fas fa-arrow-right me-2"></i>Access E-Learning Portal</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if (!empty($tvCourses)): ?>
<section class="py-5" style="background: var(--sc-light);">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <div class="sc-title-accent-bar mb-2"></div>
      <h2 class="fw-bold sc-section-title d-inline-block"><i class="fas fa-tools me-2" style="color:var(--sc-accent);"></i>Trade Validation Courses</h2>
      <p class="text-muted mt-3">Enroll in our structured trade validation courses — complete video training, study materials, exam, and earn your certificate</p>
    </div>
    <div class="row g-4">
      <?php $tvDelay = 100; foreach ($tvCourses as $tvc):
        $tvTitle = ($isHindi && !empty($tvc['title_hi'])) ? $tvc['title_hi'] : $tvc['title'];
        $tvDesc  = ($isHindi && !empty($tvc['description_hi'])) ? $tvc['description_hi'] : $tvc['description'];
        $modeBadges = ['online' => ['class'=>'bg-success','label'=>'Online'], 'offline' => ['class'=>'bg-primary','label'=>'Offline'], 'hybrid' => ['class'=>'bg-info text-dark','label'=>'Hybrid']];
        $tvMode = $modeBadges[$tvc['mode'] ?? ''] ?? ['class'=>'bg-secondary','label'=>ucfirst($tvc['mode'] ?? '')];
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $tvDelay; ?>">
        <div class="sc-card sc-card-hover-advanced h-100 d-flex flex-column">
          <div class="position-relative" style="height:180px;overflow:hidden;">
            <?php if (!empty($tvc['thumbnail_url'])): ?>
              <img src="<?php echo sanitize($tvc['thumbnail_url']); ?>" class="w-100 h-100" style="object-fit:cover;" loading="lazy" alt="<?php echo sanitize($tvTitle); ?>">
            <?php else: ?>
              <div class="w-100 h-100 d-flex align-items-center justify-content-center" style="background:var(--sc-gradient-primary);">
                <i class="fas fa-tools fa-4x text-white opacity-25"></i>
              </div>
            <?php endif; ?>
            <div class="position-absolute top-0 start-0 w-100 h-100" style="background:linear-gradient(180deg,transparent 40%,rgba(0,0,0,0.45));"></div>
            <div class="position-absolute top-0 end-0 p-2">
              <span class="badge <?php echo $tvMode['class']; ?>"><?php echo $tvMode['label']; ?></span>
            </div>
            <div class="position-absolute bottom-0 start-0 p-2">
              <span class="badge" style="background:#1565c0;"><i class="fas fa-tools me-1"></i>Trade Validation</span>
            </div>
          </div>
          <div class="card-body p-3 flex-grow-1 d-flex flex-column">
            <h6 class="fw-bold mb-2"><?php echo sanitize($tvTitle); ?></h6>
            <?php if (!empty($tvDesc)): ?>
            <p class="text-muted small flex-grow-1 mb-2"><?php echo sanitize(mb_substr($tvDesc, 0, 100)) . (mb_strlen($tvDesc) > 100 ? '…' : ''); ?></p>
            <?php endif; ?>
            <div class="d-flex flex-wrap gap-2 small mb-3" style="color:var(--sc-text-muted);">
              <?php if (!empty($tvc['duration'])): ?>
              <span><i class="fas fa-clock me-1"></i><?php echo sanitize($tvc['duration']); ?></span>
              <?php endif; ?>
              <?php if (!empty($tvc['fees']) && (float)$tvc['fees'] > 0): ?>
              <span><i class="fas fa-indian-rupee-sign me-1"></i><?php echo number_format((float)$tvc['fees']); ?></span>
              <?php endif; ?>
              <?php if (!empty($tvc['eligibility'])): ?>
              <span><i class="fas fa-check-circle me-1"></i><?php echo sanitize($tvc['eligibility']); ?></span>
              <?php endif; ?>
            </div>
            <div class="mt-auto">
              <a href="/courses/<?php echo sanitize($tvc['id']); ?>" class="btn btn-sc-primary sc-btn-advanced w-100 btn-sm">
                <i class="fas fa-arrow-right me-1"></i>View Course &amp; Enroll
              </a>
            </div>
          </div>
        </div>
      </div>
      <?php $tvDelay += 100; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="py-5 sc-hero-gradient-anim" style="background: var(--sc-gradient-primary);">
  <div class="container text-center text-white py-3" data-reveal="zoom-in">
    <h2 class="fw-bold mb-3"><i class="fas fa-rocket me-2"></i>Get Trade Validated Today</h2>
    <p class="fs-5 mb-4 opacity-75">Start your trade validation journey and boost your career with industry-recognized certification</p>
    <?php if ($auth->isLoggedIn()): ?>
      <a href="/student/dashboard" class="btn btn-sc-accent btn-lg px-4 px-sm-5 py-2 py-sm-3 fw-semibold sc-btn-advanced">
        <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard
      </a>
    <?php else: ?>
      <a href="/auth/register" class="btn btn-sc-accent btn-lg px-4 px-sm-5 py-2 py-sm-3 fw-semibold sc-btn-advanced">
        <i class="fas fa-clipboard-check me-2"></i>Register Now
      </a>
    <?php endif; ?>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var verifyCertBtn = document.getElementById('verifyCertBtn');
  if (verifyCertBtn) {
    verifyCertBtn.addEventListener('click', function() {
      var regNum = document.getElementById('certRegNumber').value.trim();
      var resultEl = document.getElementById('certVerifyResult');
      if (!regNum) {
        resultEl.innerHTML = '<div class="alert alert-warning py-2"><i class="fas fa-exclamation-triangle me-1"></i>Please enter a registration number</div>';
        return;
      }
      this.disabled = true;
      this.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Verifying...';
      var btn = this;
      setTimeout(function() {
        resultEl.innerHTML = '<div class="alert alert-info py-2"><i class="fas fa-info-circle me-1"></i>No certificate found for this registration number. <a href="/verify-certificate">Try detailed search</a></div>';
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-search me-1"></i>Verify';
      }, 1500);
    });
  }

});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
