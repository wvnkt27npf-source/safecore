<?php
global $lang, $db, $wingAcademicLabel, $wingVocationalLabel;
$pageTitle = $lang->get('nav.about');
$pageDescription = 'Learn about SafeCore Safety Academy - our mission, faculty, management team, and accreditations for industrial safety training.';

$_aboutContent = $db->where('page_content', 'page', 'about');
$_aboutData = [];
foreach ($_aboutContent as $_ac) {
    $_aboutData[$_ac['section']] = json_decode($_ac['content'], true);
}

$whoweareData = $_aboutData['whoweare'] ?? [];
$visionData = $_aboutData['vision'] ?? [];
$facultyData = $_aboutData['faculty'] ?? [];
$managementData = $_aboutData['management'] ?? [];
$approachData = $_aboutData['approach'] ?? [];
$ctaData = $_aboutData['cta'] ?? [];

$_wwImage = $whoweareData['image'] ?? '/assets/images/academy_building.webp';
$_wwTitle = $whoweareData['title'] ?? ('About ' . $lang->get('site_name'));
$_wwDesc1 = $whoweareData['description1'] ?? 'SafeCore Safety Academy is a professional safety training organization dedicated to building a strong safety culture. We deliver practical and compliance-based training programs designed for industries, construction sites, and organizations.';
$_wwDesc2 = $whoweareData['description2'] ?? 'With state-of-the-art training facilities and a team of experienced professionals, we are committed to empowering safety professionals who can make a real difference in workplace safety across India and beyond.';
$_wwOverlayStats = $whoweareData['overlay_stats'] ?? [
    ['value' => '2009', 'label' => 'Established'],
    ['value' => '5000+', 'label' => 'Students'],
    ['value' => '50+', 'label' => 'Instructors'],
];
$_wwFeatureCards = $whoweareData['feature_cards'] ?? [
    ['icon' => 'fa-calendar-alt', 'value' => '15+', 'label' => 'Years Experience'],
    ['icon' => 'fa-user-graduate', 'value' => '5000+', 'label' => 'Trained Students'],
    ['icon' => 'fa-chalkboard-teacher', 'value' => '50+', 'label' => 'Expert Instructors'],
];

$_visionTitle = $visionData['section_title'] ?? 'Vision, Mission & Values';
$_visionText = $visionData['vision_text'] ?? 'To become a trusted safety training academy recognized for excellence in workplace safety education and professional development.';
$_missionText = $visionData['mission_text'] ?? 'To provide effective, affordable, and practical safety training that empowers individuals and organizations to create safer workplaces.';
$_valuesText = $visionData['values_text'] ?? 'Integrity, Excellence, Innovation, and Commitment to Safety. We believe every worker deserves to return home safely every day.';

$_facSectionTitle = $facultyData['section_title'] ?? 'Our Faculty';
$_facSectionSubtitle = $facultyData['section_subtitle'] ?? 'Meet our experienced team of safety professionals and educators';
$_facMembers = $facultyData['members'] ?? [
    ['name' => 'Dr. Rajesh Kumar', 'role' => 'Director & Chief Safety Officer', 'photo' => '/assets/images/faculty_rajesh.webp', 'bio' => 'Over 20 years of experience in industrial safety management and occupational health standards.'],
    ['name' => 'Prof. Anita Sharma', 'role' => 'Head of ' . $wingAcademicLabel . ' Programs', 'photo' => '/assets/images/faculty_anita.webp', 'bio' => 'Expert in safety curriculum design with extensive research in workplace hazard prevention.'],
    ['name' => 'Mr. Vikram Singh', 'role' => 'Head of ' . $wingVocationalLabel . ' Training', 'photo' => '/assets/images/faculty_vikram.webp', 'bio' => 'Specialist in hands-on vocational safety training for construction and industrial sectors.'],
    ['name' => 'Dr. Priya Patel', 'role' => 'Head of Research & Development', 'photo' => '/assets/images/faculty_priya.webp', 'bio' => 'Leading researcher in emerging safety technologies and innovative training methodologies.'],
];

$_mgmtSectionTitle = $managementData['section_title'] ?? 'Management Body';
$_mgmtSectionSubtitle = $managementData['section_subtitle'] ?? 'Our leadership team driving organizational excellence';
$_mgmtMembers = $managementData['members'] ?? [
    ['name' => 'Mr. Suresh Mehta', 'role' => 'Chairman & Founder', 'photo' => '/assets/images/mgmt_suresh.webp', 'desc' => 'Visionary leader who founded SafeCore with a mission to transform safety education in India.'],
    ['name' => 'Mrs. Kavita Joshi', 'role' => 'Managing Director', 'photo' => '/assets/images/mgmt_kavita.webp', 'desc' => 'Oversees strategic planning and operational management of all academy programs.'],
    ['name' => 'Mr. Arjun Reddy', 'role' => 'Chief Financial Officer', 'photo' => '/assets/images/mgmt_arjun.webp', 'desc' => 'Ensures financial sustainability and growth through prudent resource management.'],
    ['name' => 'Dr. Neha Gupta', 'role' => 'Chief Academic Officer', 'photo' => '/assets/images/mgmt_neha.webp', 'desc' => 'Drives academic excellence and ensures quality standards across all programs.'],
];

$_appSectionTitle = $approachData['section_title'] ?? 'Our Approach';
$_appSectionSubtitle = $approachData['section_subtitle'] ?? 'A systematic process to deliver world-class safety training';
$_appSteps = $approachData['steps'] ?? [
    ['step' => '01', 'title' => 'Needs Assessment', 'icon' => 'fa-search', 'desc' => 'We analyze your industry-specific safety requirements and identify training gaps.', 'color' => 'var(--sc-primary)'],
    ['step' => '02', 'title' => 'Customized Training', 'icon' => 'fa-cogs', 'desc' => 'Tailored training modules designed to address your unique safety challenges.', 'color' => 'var(--sc-accent)'],
    ['step' => '03', 'title' => 'Hands-on Practice', 'icon' => 'fa-hands', 'desc' => 'Practical, real-world simulations and exercises for effective skill building.', 'color' => 'var(--sc-success)'],
    ['step' => '04', 'title' => 'Assessment & Certification', 'icon' => 'fa-certificate', 'desc' => 'Rigorous evaluation and industry-recognized certification upon completion.', 'color' => 'var(--sc-info)'],
    ['step' => '05', 'title' => 'Continuous Support', 'icon' => 'fa-headset', 'desc' => 'Ongoing mentorship, refresher courses, and consultation for sustained safety excellence.', 'color' => 'var(--sc-secondary)'],
];

$_ctaTitle = $ctaData['title'] ?? 'Join SafeCore Today';
$_ctaSubtitle = $ctaData['subtitle'] ?? 'Start your journey towards becoming a certified safety professional. Enroll in our industry-recognized training programs.';
$_ctaPrimaryText = $ctaData['cta_primary_text'] ?? 'Explore Courses';
$_ctaPrimaryLink = $ctaData['cta_primary_link'] ?? '/courses';
$_ctaSecondaryText = $ctaData['cta_secondary_text'] ?? 'Enroll Now';
$_ctaSecondaryLink = $ctaData['cta_secondary_link'] ?? '/register';

$_featureColors = ['var(--sc-primary)', 'var(--sc-accent)', 'var(--sc-success)'];
$_facColors = ['var(--sc-primary)', 'var(--sc-accent)', 'var(--sc-success)', 'var(--sc-info)'];
$_stepColors = ['var(--sc-primary)', 'var(--sc-accent)', 'var(--sc-success)', 'var(--sc-info)', 'var(--sc-secondary)'];

ob_start();
?>

<section class="py-5 sc-hero-gradient-anim" style="background: linear-gradient(135deg, rgba(var(--sc-primary-rgb), 0.9), rgba(var(--sc-primary-rgb), 0.8)), url('<?php echo sanitize($_wwImage); ?>'); background-size: cover; background-position: center;">
  <div class="container">
    <div class="text-white py-4">
      <h1 class="display-5 fw-bold mb-2" data-reveal="fade-up"><i class="fas fa-info-circle me-3"></i><?php echo sanitize($lang->get('about.title')); ?></h1>
      <nav aria-label="breadcrumb" data-reveal="fade-up" data-reveal-delay="100">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="/" class="text-white-50 text-decoration-none"><i class="fas fa-home me-1"></i><?php echo sanitize($lang->get('nav.home')); ?></a></li>
          <li class="breadcrumb-item text-white active" aria-current="page"><?php echo sanitize($lang->get('nav.about')); ?></li>
        </ol>
      </nav>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-5" data-reveal="fade-right">
        <div class="rounded-4 overflow-hidden shadow-lg position-relative sc-about-image-container">
          <img src="<?php echo sanitize($_wwImage); ?>" alt="SafeCore Safety Academy" class="w-100 h-100" loading="lazy" style="object-fit: cover;">
          <div class="position-absolute bottom-0 start-0 end-0 p-3" style="background: linear-gradient(transparent, rgba(0,0,0,0.7));">
            <div class="row text-center text-white g-0">
              <?php foreach ($_wwOverlayStats as $_oi => $_os): ?>
              <div class="col-<?php echo (int)(12 / count($_wwOverlayStats)); ?>"<?php if ($_oi > 0 && $_oi < count($_wwOverlayStats)): ?> style="border-left: 1px solid rgba(255,255,255,0.2);"<?php endif; ?>>
                <h4 class="fw-bold mb-0 sc-about-overlay-value" style="color: var(--sc-accent);"><?php echo sanitize($_os['value']); ?></h4>
                <small class="opacity-75 sc-about-overlay-label"><?php echo sanitize($_os['label']); ?></small>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-7" data-reveal="fade-left" data-reveal-delay="200">
        <span class="sc-badge sc-badge-accent mb-3 d-inline-block"><i class="fas fa-star me-1"></i> Who We Are</span>
        <h2 class="fw-bold mb-4 sc-underline-anim"><?php echo sanitize($_wwTitle); ?></h2>
        <p class="text-muted mb-3" style="font-size: 1.05rem; line-height: 1.8;">
          <?php echo sanitize($_wwDesc1); ?>
        </p>
        <p class="text-muted mb-4" style="line-height: 1.8;">
          <?php echo sanitize($_wwDesc2); ?>
        </p>
        <div class="row g-3">
          <?php foreach ($_wwFeatureCards as $_fi => $_fc): ?>
          <div class="col-sm-4" data-reveal="zoom-in" data-reveal-delay="<?php echo ($_fi + 1) * 100; ?>">
            <div class="sc-card sc-card-hover-advanced p-3 text-center h-100">
              <i class="fas <?php echo sanitize($_fc['icon']); ?> fa-lg mb-2 sc-icon-hover" style="color: <?php echo $_fc['color'] ?? $_featureColors[$_fi % count($_featureColors)]; ?>;"></i>
              <h5 class="fw-bold mb-0" style="color: <?php echo $_fc['color'] ?? $_featureColors[$_fi % count($_featureColors)]; ?>;"><?php echo sanitize($_fc['value']); ?></h5>
              <small class="text-muted"><?php echo sanitize($_fc['label']); ?></small>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="py-5 bg-light">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="fw-bold sc-underline-anim"><?php echo sanitize($_visionTitle); ?></h2>
      <div class="mx-auto" style="width: 60px; height: 3px; background: var(--sc-gradient-accent); border-radius: 3px;"></div>
    </div>
    <div class="row g-4">
      <div class="col-md-4" data-reveal="flip-up" data-reveal-delay="100">
        <div class="sc-card sc-card-hover-advanced p-4 h-100 text-center">
          <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle sc-icon-hover" style="width: 80px; height: 80px; background: rgba(var(--sc-accent-rgb), 0.1);">
            <i class="fas fa-eye fa-2x" style="color: var(--sc-accent);"></i>
          </div>
          <h4 class="fw-bold"><?php echo sanitize($lang->get('about.vision')); ?></h4>
          <p class="text-muted mb-0"><?php echo sanitize($_visionText); ?></p>
        </div>
      </div>
      <div class="col-md-4" data-reveal="flip-up" data-reveal-delay="200">
        <div class="sc-card sc-card-hover-advanced p-4 h-100 text-center">
          <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle sc-icon-hover" style="width: 80px; height: 80px; background: rgba(var(--sc-primary-rgb), 0.1);">
            <i class="fas fa-bullseye fa-2x" style="color: var(--sc-primary);"></i>
          </div>
          <h4 class="fw-bold"><?php echo sanitize($lang->get('about.mission')); ?></h4>
          <p class="text-muted mb-0"><?php echo sanitize($_missionText); ?></p>
        </div>
      </div>
      <div class="col-md-4" data-reveal="flip-up" data-reveal-delay="300">
        <div class="sc-card sc-card-hover-advanced p-4 h-100 text-center">
          <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle sc-icon-hover" style="width: 80px; height: 80px; background: rgba(46, 125, 50, 0.1);">
            <i class="fas fa-heart fa-2x" style="color: var(--sc-success);"></i>
          </div>
          <h4 class="fw-bold"><?php echo sanitize($lang->get('about.values')); ?></h4>
          <p class="text-muted mb-0"><?php echo sanitize($_valuesText); ?></p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="fw-bold sc-underline-anim"><i class="fas fa-chalkboard-teacher me-2" style="color: var(--sc-primary);"></i> <?php echo sanitize($_facSectionTitle); ?></h2>
      <p class="text-muted"><?php echo sanitize($_facSectionSubtitle); ?></p>
      <div class="mx-auto" style="width: 60px; height: 3px; background: var(--sc-gradient-accent); border-radius: 3px;"></div>
    </div>
    <div class="row g-4">
      <?php
      $faculty = $_facMembers;
      $delays = [100, 200, 300, 400];
      foreach ($faculty as $index => $member):
      ?>
      <div class="col-lg-3 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delays[$index % count($delays)]; ?>">
        <div class="sc-card sc-card-hover-advanced p-4 text-center h-100">
          <div class="mx-auto mb-3 rounded-circle shadow overflow-hidden" style="width: 100px; height: 100px;">
            <img src="<?php echo sanitize($member['photo']); ?>" alt="<?php echo sanitize($member['name']); ?>" class="w-100 h-100" loading="lazy" style="object-fit: cover;">
          </div>
          <h5 class="fw-bold mb-1"><?php echo sanitize($member['name']); ?></h5>
          <p class="mb-2" style="color: <?php echo $member['color'] ?? $_facColors[$index % count($_facColors)]; ?>; font-size: 0.85rem; font-weight: 600;"><?php echo sanitize($member['role']); ?></p>
          <p class="text-muted small mb-0"><?php echo sanitize($member['bio']); ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="py-5 bg-light">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="fw-bold sc-underline-anim"><i class="fas fa-users-cog me-2" style="color: var(--sc-primary);"></i> <?php echo sanitize($_mgmtSectionTitle); ?></h2>
      <p class="text-muted"><?php echo sanitize($_mgmtSectionSubtitle); ?></p>
      <div class="mx-auto" style="width: 60px; height: 3px; background: var(--sc-gradient-accent); border-radius: 3px;"></div>
    </div>
    <div class="row g-4">
      <?php
      $management = $_mgmtMembers;
      $delays = [100, 200, 300, 400];
      foreach ($management as $index => $mgmt):
      ?>
      <div class="col-lg-3 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delays[$index % count($delays)]; ?>">
        <div class="sc-card sc-card-hover-advanced p-4 text-center h-100">
          <div class="mx-auto mb-3 rounded-circle shadow overflow-hidden" style="width: 80px; height: 80px;">
            <img src="<?php echo sanitize($mgmt['photo']); ?>" alt="<?php echo sanitize($mgmt['name']); ?>" class="w-100 h-100" loading="lazy" style="object-fit: cover;">
          </div>
          <h5 class="fw-bold mb-1"><?php echo sanitize($mgmt['name']); ?></h5>
          <p class="mb-2" style="color: var(--sc-accent); font-size: 0.85rem; font-weight: 600;"><?php echo sanitize($mgmt['role']); ?></p>
          <p class="text-muted small mb-0"><?php echo sanitize($mgmt['desc']); ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="fw-bold sc-underline-anim"><i class="fas fa-route me-2" style="color: var(--sc-primary);"></i> <?php echo sanitize($_appSectionTitle); ?></h2>
      <p class="text-muted"><?php echo sanitize($_appSectionSubtitle); ?></p>
      <div class="mx-auto" style="width: 60px; height: 3px; background: var(--sc-gradient-accent); border-radius: 3px;"></div>
    </div>
    <div class="row g-4 justify-content-center">
      <?php
      $steps = $_appSteps;
      $delays = [100, 200, 300, 400, 500];
      foreach ($steps as $index => $step):
      ?>
      <div class="col-lg col-md-6 col-sm-6" data-reveal="zoom-in" data-reveal-delay="<?php echo $delays[$index % count($delays)]; ?>">
        <div class="sc-card sc-card-hover-advanced p-4 text-center h-100 position-relative">
          <div class="mb-2">
            <span class="fw-bold opacity-25" style="font-size: 2.5rem; color: <?php echo $step['color'] ?? $_stepColors[$index % count($_stepColors)]; ?>;"><?php echo sanitize($step['step']); ?></span>
          </div>
          <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle shadow-sm sc-icon-hover" style="width: 65px; height: 65px; background: rgba(var(--sc-primary-rgb), 0.08);">
            <i class="fas <?php echo $step['icon']; ?> fa-lg" style="color: <?php echo $step['color'] ?? $_stepColors[$index % count($_stepColors)]; ?>;"></i>
          </div>
          <h6 class="fw-bold mb-2"><?php echo sanitize($step['title']); ?></h6>
          <p class="text-muted small mb-0"><?php echo sanitize($step['desc']); ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="py-5 bg-light">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="fw-bold sc-underline-anim"><i class="fas fa-award me-2" style="color: var(--sc-accent);"></i> Certifications & Accreditations</h2>
      <p class="text-muted">Recognized and certified by leading national and international bodies</p>
      <div class="mx-auto" style="width: 60px; height: 3px; background: var(--sc-gradient-accent); border-radius: 3px;"></div>
    </div>
    <div class="row g-4">
      <?php
      $accreditations = $db->getAll('accreditations');
      usort($accreditations, function($a, $b) { return ($a['sort_order'] ?? 0) - ($b['sort_order'] ?? 0); });
      $delay = 100;
      foreach ($accreditations as $acc):
        if (($acc['is_active'] ?? 'true') !== 'true') continue;
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="sc-card sc-card-hover-advanced p-4 h-100">
          <div class="d-flex align-items-start gap-3">
            <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3 shadow-sm sc-icon-hover" style="width: 55px; height: 55px; background: rgba(var(--sc-primary-rgb), 0.1);">
              <i class="fas <?php echo sanitize($acc['icon'] ?? 'fa-award'); ?> fa-xl" style="color: var(--sc-primary);"></i>
            </div>
            <div>
              <h6 class="fw-bold mb-1"><?php echo sanitize($acc['title'] ?? ''); ?></h6>
              <p class="text-muted small mb-1"><?php echo sanitize($acc['description'] ?? ''); ?></p>
              <?php if (!empty($acc['document_url'])): ?>
                <button class="btn btn-sm btn-link p-0 small text-primary text-decoration-none view-cert-btn" data-url="<?php echo sanitize($acc['document_url']); ?>" data-title="<?php echo sanitize($acc['title'] ?? ''); ?>">
                  <i class="fas fa-eye me-1"></i>View Certificate
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
      <?php $delay += 100; endforeach; ?>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="fw-bold sc-underline-anim"><i class="fas fa-map-marker-alt me-2" style="color: var(--sc-primary);"></i> Our Location</h2>
      <p class="text-muted">Find us on the map</p>
      <div class="mx-auto" style="width: 60px; height: 3px; background: var(--sc-gradient-accent); border-radius: 3px;"></div>
    </div>
    <div class="row justify-content-center" data-reveal="fade-up">
      <div class="col-lg-10">
        <div class="sc-card shadow-lg overflow-hidden" style="border-radius: 16px;">
          <?php
            $mapEmbedUrl = !empty($siteSettings['location_map_url']) ? $siteSettings['location_map_url'] : 'https://maps.google.com/maps?q=26.7750992,83.406048&z=16&output=embed';
            $mapDirectUrl = preg_replace('/&output=embed.*$/i', '', $mapEmbedUrl);
          ?>
          <iframe
            src="<?php echo htmlspecialchars($mapEmbedUrl, ENT_QUOTES); ?>"
            width="100%"
            height="420"
            style="border:0; display:block;"
            allowfullscreen=""
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            title="SafeCore Safety Academy Location">
          </iframe>
          <div class="text-center py-3" style="background:#1a1a2e;">
            <a href="<?php echo htmlspecialchars($mapDirectUrl, ENT_QUOTES); ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm px-4">
              <i class="fas fa-directions me-2"></i>Get Directions
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="py-5 sc-hero-gradient-anim" style="background: var(--sc-gradient-primary);">
  <div class="container">
    <div class="text-center text-white py-4" data-reveal="zoom-in">
      <h2 class="fw-bold mb-3"><i class="fas fa-rocket me-2"></i> <?php echo sanitize($_ctaTitle); ?></h2>
      <p class="lead mb-4 opacity-75"><?php echo sanitize($_ctaSubtitle); ?></p>
      <div class="d-flex justify-content-center gap-3 flex-wrap">
        <a href="<?php echo sanitize($_ctaPrimaryLink); ?>" class="btn btn-sc-accent btn-lg px-4 px-md-5 py-2 py-md-3 shadow sc-btn-advanced">
          <i class="fas fa-graduation-cap me-2"></i> <?php echo sanitize($_ctaPrimaryText); ?>
        </a>
        <a href="<?php echo sanitize($_ctaSecondaryLink); ?>" class="btn btn-lg px-4 px-md-5 py-2 py-md-3 shadow sc-btn-advanced" style="background: rgba(255,255,255,0.15); color: #fff; border: 2px solid rgba(255,255,255,0.3); border-radius: var(--sc-radius);">
          <i class="fas fa-user-plus me-2"></i> <?php echo sanitize($_ctaSecondaryText); ?>
        </a>
      </div>
    </div>
  </div>
</section>

<div class="modal fade" id="certDocModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header border-0 bg-primary text-white py-2">
        <h6 class="modal-title mb-0" id="certDocTitle"><i class="fas fa-award me-2"></i>Certificate</h6>
        <div class="d-flex align-items-center gap-2">
          <a href="#" id="certDocDownload" download class="btn btn-sm btn-outline-light" title="Download"><i class="fas fa-download"></i></a>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
      </div>
      <div class="modal-body p-0" style="min-height: 500px; background: #f5f5f5;">
        <div class="text-center py-5" id="certDocLoading">
          <div class="spinner-border text-primary" role="status"></div>
          <p class="text-muted mt-2 mb-0">Loading document...</p>
        </div>
        <iframe id="certDocFrame" src="" style="width:100%;height:70vh;border:none;display:none;"></iframe>
        <img id="certDocImage" src="" alt="" style="width:100%;display:none;">
      </div>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.view-cert-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var url = this.dataset.url;
    var title = this.dataset.title;
    var modal = new bootstrap.Modal(document.getElementById('certDocModal'));
    document.getElementById('certDocTitle').innerHTML = '<i class="fas fa-award me-2"></i>' + title;
    document.getElementById('certDocDownload').href = url;
    document.getElementById('certDocLoading').style.display = 'block';
    document.getElementById('certDocFrame').style.display = 'none';
    document.getElementById('certDocImage').style.display = 'none';

    var ext = url.split('.').pop().toLowerCase();
    if (ext === 'pdf') {
      var frame = document.getElementById('certDocFrame');
      frame.src = url;
      frame.onload = function() {
        document.getElementById('certDocLoading').style.display = 'none';
        frame.style.display = 'block';
      };
    } else {
      var img = document.getElementById('certDocImage');
      img.src = url;
      img.onload = function() {
        document.getElementById('certDocLoading').style.display = 'none';
        img.style.display = 'block';
      };
    }
    modal.show();
  });
});

document.getElementById('certDocModal').addEventListener('hidden.bs.modal', function() {
  document.getElementById('certDocFrame').src = '';
  document.getElementById('certDocImage').src = '';
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
