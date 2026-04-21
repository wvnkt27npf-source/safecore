<?php
global $lang, $db, $auth, $wingAcademicLabel, $wingVocationalLabel;
$pageTitle = $lang->get('courses.all_courses');
$pageDescription = 'Browse our professional safety training courses - industrial safety, fire safety, construction safety, and more. Online and offline modes available.';

$allCourses = $db->getAll('courses');
$courses = array_filter($allCourses, function($c) {
    return ($c['is_active'] ?? '') === 'true' &&
           in_array(strtolower($c['wing'] ?? ''), ['academic', 'vocational', 'trade_validation']);
});

$wingFilter = $_GET['wing'] ?? '';
$modeFilter = $_GET['mode'] ?? '';
$searchQuery = $_GET['q'] ?? '';

if ($wingFilter) {
    $courses = array_filter($courses, function($c) use ($wingFilter) { return ($c['wing'] ?? '') === $wingFilter; });
}
if ($modeFilter) {
    $courses = array_filter($courses, function($c) use ($modeFilter) { return ($c['mode'] ?? '') === $modeFilter; });
}
if ($searchQuery) {
    $q = mb_strtolower(trim($searchQuery));
    $courses = array_filter($courses, function($c) use ($q) {
        return str_contains(mb_strtolower($c['title'] ?? ''), $q) || str_contains(mb_strtolower($c['description'] ?? ''), $q);
    });
}
$courses = array_values($courses);
$isHindi = $lang->getCurrentLang() === 'hi';

$profiles = $db->getAll('profiles');
$instructorMap = [];
foreach ($profiles as $p) {
    $instructorMap[$p['user_id'] ?? ''] = $p['name'] ?? '';
}

$allReviews = $db->getAll('reviews');
$approvedReviews = array_filter($allReviews, fn($r) => ($r['status'] ?? 'approved') === 'approved');
$courseRatings = [];
foreach ($approvedReviews as $r) {
    $cid = $r['course_id'] ?? '';
    if (!isset($courseRatings[$cid])) $courseRatings[$cid] = ['sum' => 0, 'count' => 0];
    $courseRatings[$cid]['sum'] += (int)($r['rating'] ?? 0);
    $courseRatings[$cid]['count']++;
}

ob_start();
?>

<section class="py-5 sc-hero-gradient-anim" style="background: linear-gradient(135deg, rgba(var(--sc-primary-rgb), 0.9), rgba(var(--sc-primary-rgb), 0.8)), url('/assets/images/course_construction_safety.webp'); background-size: cover; background-position: center;">
  <div class="container">
    <div class="text-white py-4" data-reveal="fade-up">
      <h1 class="fw-bold display-5"><i class="fas fa-graduation-cap me-3"></i><?php echo sanitize($lang->get('courses.all_courses')); ?></h1>
      <p class="lead mb-3 opacity-75">Explore our comprehensive range of safety training programs</p>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="/" class="text-white-50 text-decoration-none"><i class="fas fa-home me-1"></i><?php echo sanitize($lang->get('nav.home')); ?></a></li>
          <li class="breadcrumb-item text-white active" aria-current="page"><?php echo sanitize($lang->get('nav.courses')); ?></li>
        </ol>
      </nav>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="text-center mb-4" data-reveal="fade-up">
      <h2 class="fw-bold" style="color: var(--sc-primary);">Course Wings</h2>
      <p class="text-muted">Choose your learning path</p>
    </div>

    <?php
    $tvWingCourses = array_values(array_filter($allCourses, fn($c) => ($c['is_active'] ?? '') === 'true' && strtolower($c['wing'] ?? '') === 'trade_validation'));
    ?>
    <ul class="nav nav-pills justify-content-center mb-5 gap-3" id="wingTabs" role="tablist" data-reveal="fade-up" data-reveal-delay="200">
      <li class="nav-item" role="presentation">
        <button class="nav-link active px-4 py-3 fw-semibold d-flex align-items-center gap-2" id="academic-tab" data-bs-toggle="pill" data-bs-target="#academicWing" type="button" role="tab" aria-controls="academicWing" aria-selected="true" style="border-radius: var(--sc-radius-lg); font-size: 1.1rem;">
          <i class="fas fa-university fa-lg"></i> <?php echo sanitize($wingAcademicLabel); ?> Wing
        </button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link px-4 py-3 fw-semibold d-flex align-items-center gap-2" id="vocational-tab" data-bs-toggle="pill" data-bs-target="#vocationalWing" type="button" role="tab" aria-controls="vocationalWing" aria-selected="false" style="border-radius: var(--sc-radius-lg); font-size: 1.1rem;">
          <i class="fas fa-hard-hat fa-lg"></i> <?php echo sanitize($wingVocationalLabel); ?> Wing
        </button>
      </li>
      <?php if (!empty($tvWingCourses)): ?>
      <li class="nav-item" role="presentation">
        <button class="nav-link px-4 py-3 fw-semibold d-flex align-items-center gap-2" id="trade-tab" data-bs-toggle="pill" data-bs-target="#tradeWing" type="button" role="tab" aria-controls="tradeWing" aria-selected="false" style="border-radius: var(--sc-radius-lg); font-size: 1.1rem;">
          <i class="fas fa-tools fa-lg"></i> Trade Validation
        </button>
      </li>
      <?php endif; ?>
    </ul>

    <div class="tab-content" id="wingTabContent">

      <div class="tab-pane fade show active" id="academicWing" role="tabpanel" aria-labelledby="academic-tab">

        <div class="row g-4 mb-4">
          <div class="col-lg-6" data-reveal="fade-up" data-reveal-delay="100">
            <div class="card sc-card sc-card-hover-advanced sc-tilt-card border-0 shadow-sm h-100" style="border-radius: var(--sc-radius-lg); overflow: hidden;">
              <div class="sc-tilt-shine"></div>
              <div class="position-relative" style="height: 180px; overflow: hidden;">
                <img src="/assets/images/course_diploma_safety.webp" class="w-100 h-100" style="object-fit: cover;" alt="Diploma in Industrial Safety Management" loading="lazy">
                <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(180deg, transparent 30%, rgba(0,0,0,0.6));"></div>
                <div class="position-absolute bottom-0 start-0 p-3">
                  <h4 class="mb-0 fw-bold text-white"><i class="fas fa-award me-2"></i>Diploma in Industrial Safety Management</h4>
                </div>
              </div>
              <div class="card-body p-4">
                <p class="text-muted mb-3">A comprehensive diploma program designed to equip students with in-depth knowledge of industrial safety practices, hazard identification, risk assessment, and safety management systems used across industries.</p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                  <span class="badge bg-success"><i class="fas fa-wifi me-1"></i><?php echo sanitize($lang->get('courses.online')); ?></span>
                  <span class="badge" style="background: var(--sc-primary);"><i class="fas fa-building me-1"></i><?php echo sanitize($lang->get('courses.offline')); ?></span>
                </div>
                <ul class="list-unstyled mb-3">
                  <li class="mb-2"><i class="fas fa-clock me-2" style="color: var(--sc-accent);"></i><strong><?php echo sanitize($lang->get('courses.duration')); ?>:</strong> 1 Year</li>
                  <li class="mb-2"><i class="fas fa-indian-rupee-sign me-2" style="color: var(--sc-accent);"></i><strong><?php echo sanitize($lang->get('courses.fees')); ?>:</strong> Contact for Details</li>
                  <li class="mb-2"><i class="fas fa-check-circle me-2" style="color: var(--sc-success);"></i><strong><?php echo sanitize($lang->get('courses.eligibility')); ?>:</strong> 10+2 or Equivalent</li>
                </ul>
              </div>
              <div class="card-footer bg-transparent border-0 p-4 pt-0">
                <?php if ($auth->isLoggedIn()): ?>
                <a href="/student/courses" class="btn btn-sc-accent sc-btn-advanced w-100">
                  <i class="fas fa-book-open me-2"></i>My Courses
                </a>
                <?php else: ?>
                <a href="/auth/register" class="btn btn-sc-accent sc-btn-advanced w-100">
                  <i class="fas fa-pen-to-square me-2"></i>Register Now
                </a>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="col-lg-6" data-reveal="fade-up" data-reveal-delay="200">
            <div class="card sc-card sc-card-hover-advanced sc-tilt-card border-0 shadow-sm h-100" style="border-radius: var(--sc-radius-lg); overflow: hidden;">
              <div class="sc-tilt-shine"></div>
              <div class="position-relative" style="height: 180px; overflow: hidden;">
                <img src="/assets/images/course_pg_diploma_safety.webp" class="w-100 h-100" style="object-fit: cover;" alt="PG Diploma in Industrial Safety Management" loading="lazy">
                <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(180deg, transparent 30%, rgba(0,0,0,0.6));"></div>
                <div class="position-absolute bottom-0 start-0 p-3">
                  <h4 class="mb-0 fw-bold text-white"><i class="fas fa-award me-2"></i>PG Diploma in Industrial Safety Management</h4>
                </div>
              </div>
              <div class="card-body p-4">
                <p class="text-muted mb-3">An advanced post-graduate diploma program focused on higher-level safety engineering concepts, safety auditing, occupational health, and leadership in safety management for experienced professionals.</p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                  <span class="badge bg-success"><i class="fas fa-wifi me-1"></i><?php echo sanitize($lang->get('courses.online')); ?></span>
                  <span class="badge" style="background: var(--sc-primary);"><i class="fas fa-building me-1"></i><?php echo sanitize($lang->get('courses.offline')); ?></span>
                </div>
                <ul class="list-unstyled mb-3">
                  <li class="mb-2"><i class="fas fa-clock me-2" style="color: var(--sc-accent);"></i><strong><?php echo sanitize($lang->get('courses.duration')); ?>:</strong> 1 Year</li>
                  <li class="mb-2"><i class="fas fa-indian-rupee-sign me-2" style="color: var(--sc-accent);"></i><strong><?php echo sanitize($lang->get('courses.fees')); ?>:</strong> Contact for Details</li>
                  <li class="mb-2"><i class="fas fa-check-circle me-2" style="color: var(--sc-success);"></i><strong><?php echo sanitize($lang->get('courses.eligibility')); ?>:</strong> Graduation (BA/B.Sc/B.Com or equivalent)</li>
                </ul>
              </div>
              <div class="card-footer bg-transparent border-0 p-4 pt-0">
                <?php if ($auth->isLoggedIn()): ?>
                <a href="/student/courses" class="btn btn-sc-accent sc-btn-advanced w-100">
                  <i class="fas fa-book-open me-2"></i>My Courses
                </a>
                <?php else: ?>
                <a href="/auth/register" class="btn btn-sc-accent sc-btn-advanced w-100">
                  <i class="fas fa-pen-to-square me-2"></i>Register Now
                </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

      </div>

      <div class="tab-pane fade" id="vocationalWing" role="tabpanel" aria-labelledby="vocational-tab">

        <div class="mb-5">
          <h4 class="fw-bold mb-3" style="color: var(--sc-primary);" data-reveal="fade-right"><i class="fas fa-link me-2"></i>Rigging</h4>
          <div class="row g-4">
            <?php
            $riggingCourses = [
                ['name' => 'Rigger', 'icon' => 'fa-link', 'desc' => 'Learn fundamentals of rigging operations, load calculations, and safe lifting practices.'],
                ['name' => 'Rigging Supervisor', 'icon' => 'fa-user-tie', 'desc' => 'Advanced rigging supervision, planning complex lifts, and team management.'],
                ['name' => 'Rigging Foreman', 'icon' => 'fa-helmet-safety', 'desc' => 'Senior-level rigging management, crane operations oversight, and safety compliance.'],
            ];
            $riggingDelay = 100;
            foreach ($riggingCourses as $rc): ?>
            <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $riggingDelay; ?>">
              <div class="sc-card sc-card-hover-advanced h-100 d-flex flex-column">
                <div class="position-relative" style="height:160px;">
                  <img src="/assets/images/vocational_rigging.webp" alt="<?php echo sanitize($rc['name']); ?>" class="w-100 h-100" style="object-fit:cover;" loading="lazy">
                  <div class="position-absolute top-0 start-0 w-100 h-100" style="background:linear-gradient(180deg,transparent 50%,rgba(0,0,0,0.4));"></div>
                  <div class="position-absolute bottom-0 start-0 p-2">
                    <span class="badge text-white" style="background:var(--sc-primary);"><i class="fas <?php echo $rc['icon']; ?> me-1"></i><?php echo sanitize($rc['name']); ?></span>
                  </div>
                </div>
                <div class="card-body p-3 flex-grow-1 d-flex flex-column">
                  <p class="text-muted small flex-grow-1"><?php echo sanitize($rc['desc']); ?></p>
                  <?php if ($auth->isLoggedIn()): ?>
                  <a href="/student/courses" class="btn btn-sc-primary sc-btn-advanced btn-sm w-100 mt-2">
                    <i class="fas fa-book-open me-1"></i>My Courses
                  </a>
                  <?php else: ?>
                  <a href="/auth/register" class="btn btn-sc-primary sc-btn-advanced btn-sm w-100 mt-2">
                    <i class="fas fa-pen-to-square me-1"></i>Register Now
                  </a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <?php $riggingDelay += 100; endforeach; ?>
          </div>
        </div>

        <div class="mb-5">
          <h4 class="fw-bold mb-3" style="color: var(--sc-primary);" data-reveal="fade-right"><i class="fas fa-layer-group me-2"></i>Scaffolding</h4>
          <div class="row g-4">
            <?php
            $scaffoldingCourses = [
                ['name' => 'Scaffolder', 'icon' => 'fa-layer-group', 'desc' => 'Basic scaffolding erection, dismantling, and safety procedures.'],
                ['name' => 'Scaffolding Supervisor', 'icon' => 'fa-user-tie', 'desc' => 'Supervise scaffolding operations, conduct inspections, and ensure compliance.'],
                ['name' => 'Scaffolding Inspector', 'icon' => 'fa-clipboard-check', 'desc' => 'Certified inspection of scaffolding structures, tagging systems, and safety audits.'],
            ];
            $scaffoldingDelay = 100;
            foreach ($scaffoldingCourses as $sc): ?>
            <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $scaffoldingDelay; ?>">
              <div class="sc-card sc-card-hover-advanced h-100 d-flex flex-column">
                <div class="position-relative" style="height:160px;">
                  <img src="/assets/images/vocational_scaffolding.webp" alt="<?php echo sanitize($sc['name']); ?>" class="w-100 h-100" style="object-fit:cover;" loading="lazy">
                  <div class="position-absolute top-0 start-0 w-100 h-100" style="background:linear-gradient(180deg,transparent 50%,rgba(0,0,0,0.4));"></div>
                  <div class="position-absolute bottom-0 start-0 p-2">
                    <span class="badge text-white" style="background:var(--sc-accent);"><i class="fas <?php echo $sc['icon']; ?> me-1"></i><?php echo sanitize($sc['name']); ?></span>
                  </div>
                </div>
                <div class="card-body p-3 flex-grow-1 d-flex flex-column">
                  <p class="text-muted small flex-grow-1"><?php echo sanitize($sc['desc']); ?></p>
                  <?php if ($auth->isLoggedIn()): ?>
                  <a href="/student/courses" class="btn btn-sc-primary sc-btn-advanced btn-sm w-100 mt-2">
                    <i class="fas fa-book-open me-1"></i>My Courses
                  </a>
                  <?php else: ?>
                  <a href="/auth/register" class="btn btn-sc-primary sc-btn-advanced btn-sm w-100 mt-2">
                    <i class="fas fa-pen-to-square me-1"></i>Register Now
                  </a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <?php $scaffoldingDelay += 100; endforeach; ?>
          </div>
        </div>

        <div class="mb-4">
          <h4 class="fw-bold mb-3" style="color: var(--sc-primary);" data-reveal="fade-right"><i class="fas fa-tools me-2"></i>Other Trades</h4>
          <div class="row g-4">
            <?php
            $otherCourses = [
                ['name' => 'Authorized Gas Tester', 'icon' => 'fa-flask'],
                ['name' => 'BBS (Behavior Based Safety)', 'icon' => 'fa-brain'],
                ['name' => 'PTW (Permit to Work)', 'icon' => 'fa-file-signature'],
                ['name' => 'Chemical Handling', 'icon' => 'fa-vial'],
                ['name' => 'Material Handling', 'icon' => 'fa-boxes-stacked'],
                ['name' => 'Fire Fighting', 'icon' => 'fa-fire-extinguisher'],
            ];
            $otherDelay = 100;
            foreach ($otherCourses as $oc): ?>
            <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $otherDelay; ?>">
              <div class="sc-card sc-card-hover-advanced h-100 d-flex flex-column">
                <div class="position-relative" style="height:160px;">
                  <img src="/assets/images/vocational_other_trades.webp" alt="<?php echo sanitize($oc['name']); ?>" class="w-100 h-100" style="object-fit:cover;" loading="lazy">
                  <div class="position-absolute top-0 start-0 w-100 h-100" style="background:linear-gradient(180deg,transparent 50%,rgba(0,0,0,0.4));"></div>
                  <div class="position-absolute bottom-0 start-0 p-2">
                    <span class="badge text-white" style="background:var(--sc-accent);"><i class="fas <?php echo $oc['icon']; ?> me-1"></i><?php echo sanitize($oc['name']); ?></span>
                  </div>
                </div>
                <div class="card-body p-3 flex-grow-1 d-flex flex-column">
                  <?php if ($auth->isLoggedIn()): ?>
                  <a href="/student/courses" class="btn btn-sc-accent sc-btn-advanced btn-sm w-100 mt-auto">
                    <i class="fas fa-book-open me-1"></i>My Courses
                  </a>
                  <?php else: ?>
                  <a href="/auth/register" class="btn btn-sc-accent sc-btn-advanced btn-sm w-100 mt-auto">
                    <i class="fas fa-pen-to-square me-1"></i>Register Now
                  </a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <?php $otherDelay += 100; endforeach; ?>
          </div>
        </div>

      </div>

      <?php if (!empty($tvWingCourses)): ?>
      <div class="tab-pane fade" id="tradeWing" role="tabpanel" aria-labelledby="trade-tab">
        <div class="row g-4">
          <?php $tvTabDelay = 100; foreach ($tvWingCourses as $tvc):
            $tvTitle = ($isHindi && !empty($tvc['title_hi'])) ? $tvc['title_hi'] : $tvc['title'];
            $tvDesc  = ($isHindi && !empty($tvc['description_hi'])) ? $tvc['description_hi'] : $tvc['description'];
            $tvModeClass = match($tvc['mode'] ?? '') { 'online' => 'bg-success', 'offline' => 'bg-primary', 'hybrid' => 'bg-info text-dark', default => 'bg-secondary' };
            $tvModeLabel = ucfirst($tvc['mode'] ?? '');
          ?>
          <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $tvTabDelay; ?>">
            <div class="sc-card sc-card-hover-advanced h-100 d-flex flex-column">
              <div class="position-relative" style="height:180px;overflow:hidden;">
                <?php if (!empty($tvc['thumbnail_url'])): ?>
                  <img src="<?php echo sanitize($tvc['thumbnail_url']); ?>" class="w-100 h-100" style="object-fit:cover;" loading="lazy" alt="<?php echo sanitize($tvTitle); ?>">
                <?php else: ?>
                  <div class="w-100 h-100 d-flex align-items-center justify-content-center" style="background:var(--sc-gradient-primary);">
                    <i class="fas fa-tools fa-4x text-white opacity-25"></i>
                  </div>
                <?php endif; ?>
                <div class="position-absolute top-0 end-0 p-2">
                  <span class="badge <?php echo $tvModeClass; ?>"><?php echo $tvModeLabel; ?></span>
                </div>
                <div class="position-absolute top-0 start-0 p-2">
                  <span class="badge" style="background:#1565c0;"><i class="fas fa-tools me-1"></i>Trade Validation</span>
                </div>
              </div>
              <div class="card-body p-3 flex-grow-1 d-flex flex-column">
                <h6 class="fw-bold mb-2"><?php echo sanitize($tvTitle); ?></h6>
                <?php if (!empty($tvDesc)): ?>
                <p class="text-muted small flex-grow-1 mb-2"><?php echo sanitize(mb_substr($tvDesc, 0, 110)) . (mb_strlen($tvDesc) > 110 ? '…' : ''); ?></p>
                <?php endif; ?>
                <div class="d-flex flex-wrap gap-2 small mb-3" style="color:var(--sc-text-muted);">
                  <?php if (!empty($tvc['duration'])): ?><span><i class="fas fa-clock me-1"></i><?php echo sanitize($tvc['duration']); ?></span><?php endif; ?>
                  <?php if (!empty($tvc['fees']) && (float)$tvc['fees'] > 0): ?><span><i class="fas fa-indian-rupee-sign me-1"></i><?php echo number_format((float)$tvc['fees']); ?></span><?php endif; ?>
                </div>
                <div class="mt-auto">
                  <a href="/courses/<?php echo sanitize($tvc['id']); ?>" class="btn btn-sc-primary sc-btn-advanced w-100 btn-sm">
                    <i class="fas fa-arrow-right me-1"></i>View Course &amp; Enroll
                  </a>
                </div>
              </div>
            </div>
          </div>
          <?php $tvTabDelay += 100; endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

    </div>
  </div>
</section>

<section class="py-5" style="background: var(--sc-light);">
  <div class="container">
    <div class="text-center mb-4" data-reveal="fade-up">
      <h2 class="fw-bold" style="color: var(--sc-primary);"><i class="fas fa-book-open me-2"></i>Browse All Courses</h2>
      <p class="text-muted">Explore courses from our database</p>
    </div>

    <div class="card border-0 shadow-sm mb-4" style="border-radius: var(--sc-radius-lg);" data-reveal="fade-up" data-reveal-delay="200">
      <div class="card-body p-4">
        <form method="GET" action="/courses" class="row g-3 align-items-end">
          <div class="col-md-3">
            <label class="form-label fw-semibold"><i class="fas fa-layer-group me-1" style="color: var(--sc-primary);"></i><?php echo sanitize($lang->get('courses.filter_wing')); ?></label>
            <select name="wing" class="form-select">
              <option value=""><?php echo sanitize($lang->get('common.all')); ?></option>
              <option value="academic" <?php echo $wingFilter === 'academic' ? 'selected' : ''; ?>><?php echo sanitize($wingAcademicLabel); ?></option>
              <option value="vocational" <?php echo $wingFilter === 'vocational' ? 'selected' : ''; ?>><?php echo sanitize($wingVocationalLabel); ?></option>
              <option value="trade_validation" <?php echo $wingFilter === 'trade_validation' ? 'selected' : ''; ?>>Trade Validation</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold"><i class="fas fa-signal me-1" style="color: var(--sc-primary);"></i><?php echo sanitize($lang->get('courses.filter_mode')); ?></label>
            <select name="mode" class="form-select">
              <option value=""><?php echo sanitize($lang->get('common.all')); ?></option>
              <option value="online" <?php echo $modeFilter === 'online' ? 'selected' : ''; ?>><?php echo sanitize($lang->get('courses.online')); ?></option>
              <option value="offline" <?php echo $modeFilter === 'offline' ? 'selected' : ''; ?>><?php echo sanitize($lang->get('courses.offline')); ?></option>
              <option value="hybrid" <?php echo $modeFilter === 'hybrid' ? 'selected' : ''; ?>><?php echo sanitize($lang->get('courses.hybrid')); ?></option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold"><i class="fas fa-search me-1" style="color: var(--sc-primary);"></i><?php echo sanitize($lang->get('courses.search')); ?></label>
            <input type="text" name="q" class="form-control" placeholder="<?php echo sanitize($lang->get('courses.search')); ?>..." value="<?php echo sanitize($searchQuery); ?>">
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-sc-primary w-100"><i class="fas fa-search me-1"></i><?php echo sanitize($lang->get('common.search')); ?></button>
          </div>
        </form>
      </div>
    </div>

    <?php if (empty($courses)): ?>
    <div class="text-center py-5">
      <i class="fas fa-book-open fa-4x mb-3" style="color: var(--sc-text-muted);"></i>
      <h4 style="color: var(--sc-text-muted);"><?php echo sanitize($lang->get('courses.no_courses')); ?></h4>
    </div>
    <?php else: ?>
    <div class="row g-4">
      <?php 
      $courseDelay = 100;
      foreach ($courses as $course):
        $title = $course['title'];
        $instructorName = $instructorMap[$course['instructor_id'] ?? ''] ?? 'Instructor';
        $modeBadgeClass = match($course['mode'] ?? '') {
          'online' => 'bg-success',
          'offline' => 'bg-primary',
          'hybrid' => 'bg-info',
          default => 'bg-secondary'
        };
        $wingBadgeClass = match($course['wing'] ?? '') {
          'academic'         => 'sc-badge-primary',
          'trade_validation' => 'sc-badge-info',
          default            => 'sc-badge-accent',
        };
        $wingLabel = match($course['wing'] ?? '') {
          'academic'         => $wingAcademicLabel,
          'trade_validation' => 'Trade Validation',
          default            => $wingVocationalLabel,
        };
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $courseDelay; ?>">
        <div class="sc-card sc-card-hover-advanced h-100 d-flex flex-column">
          <div class="position-relative" style="height: 200px; background: var(--sc-gradient-primary); display: flex; align-items: center; justify-content: center;">
            <?php if (!empty($course['thumbnail_url'])): ?>
              <img src="<?php echo sanitize($course['thumbnail_url']); ?>" class="w-100 h-100" loading="lazy" style="object-fit: cover;" alt="<?php echo sanitize($title); ?>">
            <?php else: ?>
              <i class="fas fa-book-open fa-4x text-white opacity-25"></i>
            <?php endif; ?>
            <div class="position-absolute top-0 end-0 p-2">
              <span class="badge <?php echo $modeBadgeClass; ?>"><?php echo sanitize($lang->get('courses.' . ($course['mode'] ?? 'online'))); ?></span>
            </div>
            <?php if (($course['is_featured'] ?? '') === 'true'): ?>
            <div class="position-absolute top-0 start-0 p-2">
              <span class="badge bg-warning text-dark"><i class="fas fa-star me-1"></i><?php echo sanitize($lang->get('courses.featured')); ?></span>
            </div>
            <?php endif; ?>
          </div>
          <div class="card-body p-3 flex-grow-1 d-flex flex-column">
            <div class="d-flex gap-2 mb-2">
              <span class="sc-badge <?php echo $wingBadgeClass; ?>"><?php echo sanitize($wingLabel); ?></span>
            </div>
            <h5 class="fw-bold mb-2"><?php echo sanitize($title); ?></h5>
            <div class="d-flex flex-wrap gap-3 small mb-2" style="color: var(--sc-text-muted);">
              <span><i class="fas fa-clock me-1"></i><?php echo sanitize($course['duration'] ?? ''); ?></span>
              <span><i class="fas fa-user me-1"></i><?php echo sanitize($instructorName); ?></span>
              <?php if (!empty($course['venue']) && in_array($course['mode'] ?? '', ['offline', 'hybrid'])): ?>
              <span><i class="fas fa-map-marker-alt me-1"></i><?php echo sanitize($course['venue']); ?></span>
              <?php endif; ?>
            </div>
            <?php
              $cRating = $courseRatings[$course['id'] ?? ''] ?? null;
              if ($cRating && $cRating['count'] > 0):
                $cAvg = round($cRating['sum'] / $cRating['count'], 1);
            ?>
            <div class="d-flex align-items-center gap-1 mb-2">
              <?php for ($si = 1; $si <= 5; $si++): ?>
                <i class="<?php echo $si <= round($cAvg) ? 'fas' : 'far'; ?> fa-star text-warning small"></i>
              <?php endfor; ?>
              <span class="small fw-semibold ms-1"><?php echo $cAvg; ?></span>
              <span class="small text-muted">(<?php echo $cRating['count']; ?>)</span>
            </div>
            <?php endif; ?>
            <div class="mt-auto pt-3 d-flex justify-content-between align-items-center border-top">
              <span class="fs-5 fw-bold" style="color: var(--sc-primary);"><?php echo formatCurrency((float)($course['fees'] ?? 0)); ?></span>
              <a href="/courses/<?php echo sanitize($course['id']); ?>" class="btn btn-sc-accent sc-btn-advanced btn-sm"><?php echo sanitize($lang->get('courses.enroll_now')); ?></a>
            </div>
          </div>
        </div>
      </div>
      <?php $courseDelay += 100; endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<style>
  #wingTabs .nav-link {
    background: var(--sc-card-bg);
    border: 2px solid var(--sc-border);
    color: var(--sc-text);
    transition: var(--sc-transition);
  }
  #wingTabs .nav-link:hover {
    border-color: var(--sc-primary);
    color: var(--sc-primary);
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(var(--sc-primary-rgb), 0.15);
  }
  #wingTabs .nav-link.active {
    background: var(--sc-gradient-primary);
    border-color: transparent;
    color: #fff;
    box-shadow: 0 4px 15px rgba(var(--sc-primary-rgb), 0.4);
  }
</style>


<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
