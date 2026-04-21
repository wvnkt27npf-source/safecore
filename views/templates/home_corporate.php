<?php ob_start(); ?>

<style>
.corp-hero {
  min-height: 92vh;
  display: flex;
  align-items: center;
  background: #1e3a5f;
  position: relative;
  overflow: hidden;
}
.corp-hero::before {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, #1e3a5f 0%, #152d4a 60%, #0f2035 100%);
}
.corp-hero-content {
  position: relative;
  z-index: 2;
}
.corp-hero-img {
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}
.corp-hero-img img {
  width: 100%;
  height: 420px;
  object-fit: cover;
  display: block;
}
.corp-wave {
  position: absolute;
  bottom: 0;
  left: 0;
  width: 100%;
}
.corp-badge {
  display: inline-block;
  background: rgba(37,99,235,0.15);
  border: 1px solid rgba(37,99,235,0.3);
  color: #93c5fd;
  padding: 6px 18px;
  border-radius: 50px;
  font-size: 0.85rem;
  font-weight: 600;
}
.corp-section-title {
  position: relative;
  display: inline-block;
}
.corp-section-title::after {
  content: '';
  display: block;
  width: 50px;
  height: 3px;
  background: #2563eb;
  border-radius: 3px;
  margin: 10px auto 0;
}
.corp-program-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.5rem;
  transition: all 0.3s ease;
  height: 100%;
  border-top: 3px solid #2563eb;
}
.corp-program-card:hover {
  box-shadow: 0 8px 30px rgba(0,0,0,0.08);
  transform: translateY(-4px);
}
.corp-program-card.accent {
  border-top-color: #0ea5e9;
}
.corp-program-card.success {
  border-top-color: #16a34a;
}
.corp-program-icon {
  width: 48px;
  height: 48px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.corp-stats-section {
  background: #f8fafc;
}
.corp-stat-card {
  text-align: center;
  padding: 2rem 1rem;
}
.corp-stat-number {
  font-size: 2.5rem;
  font-weight: 800;
  color: #2563eb;
  line-height: 1;
}
.corp-stat-label {
  color: #64748b;
  font-size: 0.9rem;
  margin-top: 0.5rem;
}
.corp-stat-icon {
  color: #2563eb;
  margin-bottom: 0.75rem;
  font-size: 1.5rem;
}
.corp-strength-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.75rem;
  text-align: center;
  transition: all 0.3s ease;
  height: 100%;
}
.corp-strength-card:hover {
  box-shadow: 0 8px 30px rgba(0,0,0,0.06);
  transform: translateY(-4px);
}
.corp-strength-icon {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1rem;
}
.corp-step-card {
  text-align: center;
  position: relative;
  z-index: 1;
}
.corp-step-num {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 0.75rem;
  background: #2563eb;
  color: #fff;
  font-size: 1.1rem;
  font-weight: 700;
  box-shadow: 0 4px 15px rgba(37,99,235,0.3);
  transition: transform 0.3s ease;
}
.corp-step-card:hover .corp-step-num {
  transform: scale(1.1);
}
.corp-step-label {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 0.75rem;
}
.corp-timeline-line {
  position: absolute;
  top: 30px;
  left: 10%;
  right: 10%;
  height: 3px;
  background: linear-gradient(90deg, #e2e8f0, #2563eb, #e2e8f0);
  border-radius: 3px;
  z-index: 0;
}
.corp-faculty-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.75rem;
  text-align: center;
  transition: all 0.3s ease;
  height: 100%;
}
.corp-faculty-card:hover {
  box-shadow: 0 8px 30px rgba(0,0,0,0.08);
  transform: translateY(-4px);
}
.corp-avatar {
  width: 90px;
  height: 90px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.8rem;
  font-weight: 700;
  color: #fff;
  margin: 0 auto 1rem;
  border: 3px solid #e2e8f0;
}
.corp-accred-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.75rem;
  text-align: center;
  transition: all 0.3s ease;
  height: 100%;
}
.corp-accred-card:hover {
  box-shadow: 0 8px 30px rgba(0,0,0,0.06);
  transform: translateY(-4px);
}
.corp-accred-icon {
  width: 60px;
  height: 60px;
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1rem;
}
.corp-gallery-item {
  border-radius: 12px;
  overflow: hidden;
  position: relative;
  aspect-ratio: 1;
  cursor: pointer;
  transition: all 0.3s ease;
}
.corp-gallery-item:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 30px rgba(0,0,0,0.12);
}
.corp-gallery-item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.3s ease;
}
.corp-gallery-item:hover img {
  transform: scale(1.05);
}
.corp-gallery-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, rgba(0,0,0,0.5), transparent 60%);
  opacity: 0;
  transition: opacity 0.3s ease;
  display: flex;
  align-items: flex-end;
  padding: 0.75rem;
}
.corp-gallery-item:hover .corp-gallery-overlay {
  opacity: 1;
}
.corp-cta-section {
  background: #1e3a5f;
  position: relative;
  overflow: hidden;
}
.corp-cta-inner {
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 16px;
  padding: 3rem;
  background: rgba(255,255,255,0.05);
}
.corp-social-link {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: #f1f5f9;
  color: #64748b;
  transition: all 0.3s ease;
  text-decoration: none;
  border: 1px solid #e2e8f0;
}
.corp-social-link:hover {
  background: #2563eb;
  color: #fff;
  border-color: #2563eb;
}
.corp-hero-checklist li {
  color: rgba(255,255,255,0.85);
}
.gallery-lightbox {
  display: none;
  position: fixed;
  top: 0; left: 0; right: 0; bottom: 0;
  background: rgba(0,0,0,0.95);
  z-index: 99999;
  align-items: center;
  justify-content: center;
}
.gallery-lightbox.active { display: flex; }
.lightbox-close {
  position: absolute; top: 20px; right: 20px;
  background: none; border: none; color: #fff; font-size: 28px;
  cursor: pointer; z-index: 10; width: 50px; height: 50px;
  display: flex; align-items: center; justify-content: center;
  border-radius: 50%; transition: background 0.2s;
}
.lightbox-close:hover { background: rgba(255,255,255,0.15); }
.lightbox-nav {
  position: absolute; top: 50%; transform: translateY(-50%);
  background: rgba(255,255,255,0.1); border: none; color: #fff;
  font-size: 24px; cursor: pointer; z-index: 10;
  width: 50px; height: 50px; display: flex; align-items: center;
  justify-content: center; border-radius: 50%; transition: background 0.2s;
}
.lightbox-nav:hover { background: rgba(255,255,255,0.25); }
.lightbox-prev { left: 20px; }
.lightbox-next { right: 20px; }
.lightbox-content { max-width: 90vw; max-height: 90vh; text-align: center; }
.lightbox-content img { max-width: 90vw; max-height: 85vh; object-fit: contain; border-radius: 8px; }
.lightbox-counter { color: rgba(255,255,255,0.7); margin-top: 12px; font-size: 14px; }

@media (max-width: 991.98px) {
  .corp-timeline-line { display: none; }
}
@media (max-width: 767.98px) {
  .corp-hero { min-height: auto; padding-top: 1rem; padding-bottom: 2rem; }
  .corp-hero-img img { height: 250px; }
  .corp-stat-number { font-size: 1.8rem; }
  .corp-cta-inner { padding: 1.5rem; }
  .corp-step-num { width: 48px; height: 48px; font-size: 0.95rem; }
  .lightbox-nav { width: 40px; height: 40px; font-size: 18px; }
  .lightbox-prev { left: 8px; }
  .lightbox-next { right: 8px; }
}
</style>

<section class="corp-hero">
  <div class="corp-hero-content container py-5">
    <div class="row align-items-center g-5">
      <div class="col-lg-7 text-white">
        <div class="corp-badge mb-3" data-reveal="fade-right" data-reveal-delay="100">
          <i class="fas fa-shield-halved me-2"></i><?php echo sanitize($heroData['badge_text'] ?? '#1 Safety Academy'); ?>
        </div>
        <h1 class="fw-bold mb-3" style="font-size: clamp(2.2rem, 5vw, 3.5rem); line-height: 1.15;" data-reveal="fade-up" data-reveal-delay="200">
          <?php echo sanitize($heroData['title'] ?? 'SafeCore Safety Academy'); ?>
        </h1>
        <?php
        $typewriterTexts = $heroData['typewriter_texts'] ?? 'Professional Safety Training,Industrial Safety Experts,Certified & Recognized Programs,Your Career in Safety Starts Here';
        $typewriterPipe = str_replace(',', '|', $typewriterTexts);
        ?>
        <h4 class="fw-light mb-3" style="color: rgba(255,255,255,0.85);" data-reveal="fade-up" data-reveal-delay="300">
          <span class="sc-typewriter" data-texts="<?php echo sanitize($typewriterPipe); ?>"></span>
          <span class="d-inline-block" style="border-right: 2px solid #93c5fd; animation: sc-typewriter-cursor 1s step-end infinite; width: 2px; height: 1.2em; vertical-align: text-bottom;"></span>
        </h4>
        <p class="lead mb-4" style="color: rgba(255,255,255,0.7); font-size: 1.05rem;" data-reveal="fade-up" data-reveal-delay="400">
          <?php echo sanitize($heroData['description'] ?? 'We are committed to developing safety skills, awareness, and compliance through practical, industry-focused training programs.'); ?>
        </p>
        <?php $heroChecklist = $heroData['checklist'] ?? ['Industrial Safety Training', 'Certified & Experienced Trainers', 'Practical + Site-Oriented Approach']; ?>
        <ul class="list-unstyled mb-4 corp-hero-checklist" data-reveal="fade-up" data-reveal-delay="500">
          <?php foreach ($heroChecklist as $checkItem): ?>
          <li class="mb-2"><i class="fas fa-check-circle me-2" style="color: #93c5fd;"></i><?php echo sanitize($checkItem); ?></li>
          <?php endforeach; ?>
        </ul>
        <div class="d-flex flex-wrap gap-3" data-reveal="fade-up" data-reveal-delay="600">
          <a href="<?php echo sanitize($heroData['cta_primary_link'] ?? '/auth/register'); ?>" class="btn btn-lg px-4 py-2 fw-semibold" style="background: #2563eb; color: #fff; border-radius: 8px;">
            <i class="fas fa-user-plus me-2"></i><?php echo sanitize($heroData['cta_primary_text'] ?? $lang->get('courses.enroll_now')); ?>
          </a>
          <a href="<?php echo sanitize($heroData['cta_secondary_link'] ?? '/about'); ?>" class="btn btn-outline-light btn-lg px-4 py-2 fw-semibold" style="border-radius: 8px;">
            <i class="fas fa-envelope me-2"></i><?php echo sanitize($heroData['cta_secondary_text'] ?? 'Contact Us'); ?>
          </a>
        </div>
      </div>
      <div class="col-lg-5 d-none d-lg-block" data-reveal="fade-left" data-reveal-delay="400">
        <div class="corp-hero-img">
          <img src="<?php echo sanitize($heroData['hero_image'] ?? '/assets/images/training_classroom.webp'); ?>" alt="Safety Training" loading="lazy">
        </div>
      </div>
    </div>
  </div>
  <div class="corp-wave">
    <svg viewBox="0 0 1440 100" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M0 50L60 45C120 40 240 30 360 35C480 40 600 60 720 65C840 70 960 60 1080 50C1200 40 1320 30 1380 25L1440 20V100H1380C1320 100 1200 100 1080 100C960 100 840 100 720 100C600 100 480 100 360 100C240 100 120 100 60 100H0V50Z" fill="#ffffff"/>
    </svg>
  </div>
</section>

<?php
$courses = $db->getAll('courses');
if (!empty($courses)):
?>
<section class="py-5">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="corp-badge" style="background: rgba(37,99,235,0.08); color: #2563eb; border-color: rgba(37,99,235,0.2);">Our Courses</span>
      <h2 class="fw-bold mt-3 corp-section-title">Training Programs</h2>
    </div>
    <div class="row g-4">
      <?php
      $delay = 100;
      $cardStyles = ['', 'accent', 'success'];
      foreach ($courses as $idx => $course):
        $style = $cardStyles[$idx % 3];
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="corp-program-card <?php echo $style; ?>">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="corp-program-icon" style="background: <?php echo $style === 'accent' ? 'rgba(14,165,233,0.1)' : ($style === 'success' ? 'rgba(22,163,74,0.1)' : 'rgba(37,99,235,0.1)'); ?>;">
              <i class="fas fa-graduation-cap fa-lg" style="color: <?php echo $style === 'accent' ? '#0ea5e9' : ($style === 'success' ? '#16a34a' : '#2563eb'); ?>;"></i>
            </div>
            <h5 class="fw-semibold mb-0"><?php echo sanitize($course['title'] ?? ''); ?></h5>
          </div>
          <p class="text-muted small mb-3"><?php echo sanitize(mb_strimwidth($course['description'] ?? '', 0, 120, '...')); ?></p>
          <?php if (!empty($course['price'])): ?>
          <span class="badge bg-primary bg-opacity-10 text-primary mb-3">₹<?php echo sanitize($course['price']); ?></span>
          <?php endif; ?>
          <div class="d-block">
            <a href="/courses" class="btn btn-sm" style="color: #2563eb; border: 1px solid #2563eb; border-radius: 6px;">View Details <i class="fas fa-arrow-right ms-1"></i></a>
          </div>
        </div>
      </div>
      <?php $delay += 100; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php
$defaultColors = ['#2563eb', '#0ea5e9', '#7c3aed', '#16a34a', '#ea580c', '#dc2626'];
$strengthItems = $strengthsData['items'] ?? [
    ['icon' => 'fa-certificate', 'title' => 'Government Recognized Certifications', 'desc' => 'All certifications are recognized by government bodies and industry standards for maximum career value.'],
    ['icon' => 'fa-laptop-code', 'title' => 'Online & Offline Learning', 'desc' => 'Flexible learning modes — attend classes online from anywhere or join our campus for hands-on training.'],
    ['icon' => 'fa-chalkboard-teacher', 'title' => 'Expert Instructors', 'desc' => 'Learn from industry veterans with decades of real-world safety experience across industries.'],
    ['icon' => 'fa-hard-hat', 'title' => 'Practical + Site-Oriented Approach', 'desc' => 'Our training emphasizes practical application with real site scenarios and hands-on exercises.'],
    ['icon' => 'fa-briefcase', 'title' => 'Placement Support', 'desc' => 'Comprehensive career guidance, resume building, and placement assistance for all students.'],
    ['icon' => 'fa-indian-rupee-sign', 'title' => 'Affordable Fees', 'desc' => 'Quality education at competitive prices with flexible payment options and EMI facilities.'],
];
?>
<section class="py-5" style="background: #f8fafc;">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="corp-badge" style="background: rgba(37,99,235,0.08); color: #2563eb; border-color: rgba(37,99,235,0.2);"><?php echo sanitize($strengthsData['section_badge'] ?? 'Our Strengths'); ?></span>
      <h2 class="fw-bold mt-3 corp-section-title"><?php echo sanitize($strengthsData['section_title'] ?? $lang->get('home.why_choose_us')); ?></h2>
    </div>
    <div class="row g-4">
      <?php $delay = 100; foreach ($strengthItems as $idx => $item):
        $color = $item['color'] ?? $defaultColors[$idx % count($defaultColors)];
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="corp-strength-card">
          <div class="corp-strength-icon" style="background: <?php echo $color; ?>12;">
            <i class="fas <?php echo sanitize($item['icon']); ?> fa-2x" style="color: <?php echo $color; ?>;"></i>
          </div>
          <h5 class="fw-semibold mb-2"><?php echo sanitize($item['title']); ?></h5>
          <p class="text-muted small mb-0"><?php echo sanitize($item['desc']); ?></p>
        </div>
      </div>
      <?php $delay += 100; endforeach; ?>
    </div>
  </div>
</section>

<?php
$approachSteps = $approachData['steps'] ?? [
    ['icon' => 'fa-user-plus', 'label' => 'Register', 'num' => '1'],
    ['icon' => 'fa-credit-card', 'label' => 'Payment', 'num' => '2'],
    ['icon' => 'fa-key', 'label' => 'Get ID & Password', 'num' => '3'],
    ['icon' => 'fa-video', 'label' => 'Study (Video + Notes)', 'num' => '4'],
    ['icon' => 'fa-pen-to-square', 'label' => 'Examination', 'num' => '5'],
    ['icon' => 'fa-certificate', 'label' => 'Certificate', 'num' => '6'],
];
?>
<section class="py-5">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="corp-badge" style="background: rgba(37,99,235,0.08); color: #2563eb; border-color: rgba(37,99,235,0.2);"><?php echo sanitize($approachData['section_badge'] ?? 'How It Works'); ?></span>
      <h2 class="fw-bold mt-3 corp-section-title"><?php echo sanitize($approachData['section_title'] ?? 'Our Approach'); ?></h2>
      <p class="text-muted mt-2"><?php echo sanitize($approachData['section_subtitle'] ?? 'Your journey from enrollment to certification in 6 simple steps'); ?></p>
    </div>
    <div class="position-relative">
      <div class="corp-timeline-line d-none d-md-block"></div>
      <div class="row g-4 justify-content-center">
        <?php $delay = 100; foreach ($approachSteps as $step): ?>
        <div class="col-lg-2 col-md-4 col-6" data-reveal="zoom-in" data-reveal-delay="<?php echo $delay; ?>">
          <div class="corp-step-card">
            <div class="corp-step-num">
              <i class="fas <?php echo sanitize($step['icon']); ?>"></i>
            </div>
            <div class="corp-step-label">
              <span class="badge rounded-pill mb-2" style="background: #2563eb; color: #fff;">Step <?php echo sanitize($step['num']); ?></span>
              <h6 class="fw-semibold mb-0" style="font-size: 0.85rem;"><?php echo sanitize($step['label']); ?></h6>
            </div>
          </div>
        </div>
        <?php $delay += 100; endforeach; ?>
      </div>
    </div>
  </div>
</section>

<?php
$counterItems = $counterData['items'] ?? [
    ['icon' => 'fa-user-graduate', 'value' => '5000', 'suffix' => '+', 'label' => $lang->get('home.stats_students')],
    ['icon' => 'fa-book', 'value' => '50', 'suffix' => '+', 'label' => $lang->get('home.stats_courses')],
    ['icon' => 'fa-chalkboard-teacher', 'value' => '100', 'suffix' => '+', 'label' => 'Trainers'],
    ['icon' => 'fa-award', 'value' => '15', 'suffix' => '+', 'label' => $lang->get('home.stats_years')],
];
?>
<section class="py-5 corp-stats-section">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <h2 class="fw-bold corp-section-title"><?php echo sanitize($counterData['section_title'] ?? $lang->get('home.academic_excellence')); ?></h2>
    </div>
    <div class="row g-4">
      <?php $delay = 100; foreach ($counterItems as $stat): ?>
      <div class="col-lg-3 col-md-6 col-6" data-reveal="zoom-in" data-reveal-delay="<?php echo $delay; ?>">
        <div class="corp-stat-card">
          <div class="corp-stat-icon"><i class="fas <?php echo sanitize($stat['icon']); ?>"></i></div>
          <div class="corp-stat-number">
            <span class="sc-counter" data-target="<?php echo sanitize($stat['value']); ?>">0</span><span style="font-size: 1.5rem;"><?php echo sanitize($stat['suffix'] ?? '+'); ?></span>
          </div>
          <div class="corp-stat-label"><?php echo sanitize($stat['label']); ?></div>
        </div>
      </div>
      <?php $delay += 150; endforeach; ?>
    </div>
  </div>
</section>

<?php
$defaultBgs = ['#2563eb', '#0ea5e9', '#1e3a5f', '#16a34a'];
$facultyMembers = $facultyData['members'] ?? [
    ['name' => 'Dr. Rajesh Kumar', 'role' => 'Director', 'initials' => 'RK'],
    ['name' => 'Prof. Anita Sharma', 'role' => 'Head - ' . $wingAcademicLabel . ' Wing', 'initials' => 'AS'],
    ['name' => 'Mr. Vikram Singh', 'role' => 'Head - ' . $wingVocationalLabel . ' Wing', 'initials' => 'VS'],
    ['name' => 'Dr. Priya Patel', 'role' => 'Head - R&D', 'initials' => 'PP'],
];
?>
<section class="py-5">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="corp-badge" style="background: rgba(37,99,235,0.08); color: #2563eb; border-color: rgba(37,99,235,0.2);"><?php echo sanitize($facultyData['section_badge'] ?? 'Meet Our Team'); ?></span>
      <h2 class="fw-bold mt-3 corp-section-title"><?php echo sanitize($facultyData['section_title'] ?? 'Our Faculty'); ?></h2>
    </div>
    <div class="row g-4 justify-content-center">
      <?php $delay = 100; foreach ($facultyMembers as $idx => $member):
        $bg = $member['bg'] ?? ($defaultBgs[$idx % count($defaultBgs)]);
      ?>
      <div class="col-lg-3 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="corp-faculty-card">
          <div class="corp-avatar" style="background: <?php echo $bg; ?>;">
            <?php echo sanitize($member['initials'] ?? ''); ?>
          </div>
          <h5 class="fw-semibold mb-1"><?php echo sanitize($member['name']); ?></h5>
          <p class="text-muted small mb-3"><?php echo sanitize($member['role']); ?></p>
          <div class="d-flex justify-content-center gap-2">
            <a href="#" class="corp-social-link"><i class="fab fa-linkedin"></i></a>
            <a href="#" class="corp-social-link"><i class="fas fa-envelope"></i></a>
          </div>
        </div>
      </div>
      <?php $delay += 150; endforeach; ?>
    </div>
  </div>
</section>

<section class="py-5" style="background: #f8fafc;">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="corp-badge" style="background: rgba(37,99,235,0.08); color: #2563eb; border-color: rgba(37,99,235,0.2);">Trust & Quality</span>
      <h2 class="fw-bold mt-3 corp-section-title">Certifications &amp; Accreditations</h2>
    </div>
    <div class="row g-4 justify-content-center">
      <?php
      $accreditations = $db->getAll('accreditations');
      usort($accreditations, function($a, $b) { return ($a['sort_order'] ?? 0) - ($b['sort_order'] ?? 0); });
      $delay = 100;
      foreach ($accreditations as $acc):
        if (($acc['is_active'] ?? 'true') !== 'true') continue;
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="corp-accred-card">
          <div class="corp-accred-icon" style="background: <?php echo sanitize($acc['color'] ?? '#2563eb'); ?>12;">
            <i class="fas <?php echo sanitize($acc['icon'] ?? 'fa-award'); ?> fa-2x" style="color: <?php echo sanitize($acc['color'] ?? '#2563eb'); ?>;"></i>
          </div>
          <h5 class="fw-semibold"><?php echo sanitize($acc['title'] ?? ''); ?></h5>
          <p class="text-muted small mb-2"><?php echo sanitize($acc['description'] ?? ''); ?></p>
          <?php if (!empty($acc['document_url'])): ?>
            <button class="btn btn-sm btn-outline-primary mt-1 view-cert-btn" data-url="<?php echo sanitize($acc['document_url']); ?>" data-title="<?php echo sanitize($acc['title'] ?? ''); ?>">
              <i class="fas fa-eye me-1"></i>View Certificate
            </button>
          <?php endif; ?>
        </div>
      </div>
      <?php $delay += 100; endforeach; ?>
    </div>
  </div>
</section>

<?php
$galleryDir = BASE_PATH . '/uploads/gallery';
$galleryImages = [];
if (is_dir($galleryDir)) {
    $gFiles = glob($galleryDir . '/*.{jpeg,jpg,png,webp,gif}', GLOB_BRACE);
    sort($gFiles);
    foreach ($gFiles as $gf) {
        $galleryImages[] = '/uploads/gallery/' . basename($gf);
    }
}
if (!empty($galleryImages)):
    $previewImages = array_slice($galleryImages, 0, 8);
?>
<section class="py-5">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="corp-badge" style="background: rgba(37,99,235,0.08); color: #2563eb; border-color: rgba(37,99,235,0.2);">Our Activities</span>
      <h2 class="fw-bold mt-3 corp-section-title">Site Visits & Offline Training</h2>
      <p class="text-muted mt-2">Real-world industrial safety training and hands-on site visit sessions</p>
    </div>
    <div class="row g-3">
      <?php $gDelay = 100; foreach ($previewImages as $gIdx => $gImg): ?>
      <div class="col-6 col-md-3" data-reveal="fade-up" data-reveal-delay="<?php echo $gDelay; ?>">
        <div class="corp-gallery-item" onclick="openHomeLightbox(<?php echo $gIdx; ?>)">
          <img src="<?php echo sanitize($gImg); ?>" alt="Training Photo" loading="lazy">
          <div class="corp-gallery-overlay">
            <span class="text-white fw-semibold small"><i class="fas fa-expand me-1"></i>View</span>
          </div>
        </div>
      </div>
      <?php $gDelay += 50; endforeach; ?>
    </div>
    <div class="text-center mt-4" data-reveal="fade-up">
      <a href="/gallery" class="btn btn-lg px-4 fw-semibold" style="background: #2563eb; color: #fff; border-radius: 8px;">
        <i class="fas fa-images me-2"></i><?php echo count($galleryImages) > 8 ? 'View All ' . count($galleryImages) . ' Photos' : 'View Full Gallery'; ?>
      </a>
    </div>
  </div>
</section>

<div class="gallery-lightbox" id="homeLightbox" onclick="closeHomeLightbox(event)">
  <button class="lightbox-close" onclick="closeHomeLightbox(event)"><i class="fas fa-times"></i></button>
  <button class="lightbox-nav lightbox-prev" onclick="event.stopPropagation();navHomeLightbox(-1)"><i class="fas fa-chevron-left"></i></button>
  <button class="lightbox-nav lightbox-next" onclick="event.stopPropagation();navHomeLightbox(1)"><i class="fas fa-chevron-right"></i></button>
  <div class="lightbox-content" onclick="event.stopPropagation()">
    <img id="homeLightboxImg" src="" alt="Gallery Photo">
    <div class="lightbox-counter" id="homeLightboxCounter"></div>
  </div>
</div>

<script>
var homeGalleryImages = <?php echo json_encode(array_values($previewImages)); ?>;
var homeCurrentIndex = 0;
function openHomeLightbox(idx) {
  homeCurrentIndex = idx;
  document.getElementById('homeLightboxImg').src = homeGalleryImages[idx];
  document.getElementById('homeLightboxCounter').textContent = (idx + 1) + ' / ' + homeGalleryImages.length;
  document.getElementById('homeLightbox').classList.add('active');
  document.body.style.overflow = 'hidden';
}
function closeHomeLightbox(e) {
  if (e) e.stopPropagation();
  document.getElementById('homeLightbox').classList.remove('active');
  document.body.style.overflow = '';
}
function navHomeLightbox(dir) {
  homeCurrentIndex = (homeCurrentIndex + dir + homeGalleryImages.length) % homeGalleryImages.length;
  document.getElementById('homeLightboxImg').src = homeGalleryImages[homeCurrentIndex];
  document.getElementById('homeLightboxCounter').textContent = (homeCurrentIndex + 1) + ' / ' + homeGalleryImages.length;
}
document.addEventListener('keydown', function(e) {
  if (!document.getElementById('homeLightbox').classList.contains('active')) return;
  if (e.key === 'Escape') closeHomeLightbox(e);
  if (e.key === 'ArrowLeft') navHomeLightbox(-1);
  if (e.key === 'ArrowRight') navHomeLightbox(1);
});
</script>
<?php endif; ?>

<section class="py-5 corp-cta-section">
  <div class="container">
    <div class="corp-cta-inner text-center" data-reveal="zoom-in">
      <h2 class="fw-bold text-white mb-3" style="font-size: clamp(1.5rem, 3vw, 2.5rem);"><?php echo sanitize($ctaData['title'] ?? 'Ready to Start Your Safety Career?'); ?></h2>
      <p class="mb-4 lead" style="color: rgba(255,255,255,0.7);"><?php echo sanitize($ctaData['subtitle'] ?? 'Join thousands of safety professionals who trust SafeCore Academy'); ?></p>
      <div class="d-flex justify-content-center gap-3 flex-wrap">
        <a href="<?php echo sanitize($ctaData['cta_primary_link'] ?? '/auth/register'); ?>" class="btn btn-lg px-4 py-2 fw-semibold" style="background: #2563eb; color: #fff; border-radius: 8px;">
          <i class="fas fa-rocket me-2"></i><?php echo sanitize($ctaData['cta_primary_text'] ?? 'Enroll Now'); ?>
        </a>
        <a href="<?php echo sanitize($ctaData['cta_secondary_link'] ?? '/courses'); ?>" class="btn btn-outline-light btn-lg px-4 py-2 fw-semibold" style="border-radius: 8px;">
          <i class="fas fa-book-open me-2"></i><?php echo sanitize($ctaData['cta_secondary_text'] ?? 'Browse Courses'); ?>
        </a>
      </div>
    </div>
  </div>
</section>

<div class="modal fade" id="certDocModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header border-0 py-2" style="background: #1e3a5f; color: #fff;">
        <h6 class="modal-title mb-0" id="certDocTitle"><i class="fas fa-award me-2"></i>Certificate</h6>
        <div class="d-flex align-items-center gap-2">
          <a href="#" id="certDocDownload" download class="btn btn-sm btn-outline-light" title="Download"><i class="fas fa-download"></i></a>
          <a href="#" id="certDocOpen" target="_blank" class="btn btn-sm btn-outline-light" title="Open in new tab"><i class="fas fa-external-link-alt"></i></a>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
      </div>
      <div class="modal-body p-0" style="min-height: 400px; background: #f5f5f5;">
        <div class="text-center py-5" id="certDocLoading">
          <div class="spinner-border text-primary" role="status"></div>
          <p class="text-muted mt-2 mb-0">Loading document...</p>
        </div>
        <div id="certDocPdfWrap" style="display:none;width:100%;height:70vh;"></div>
        <img id="certDocImage" src="" alt="" style="width:100%;display:none;">
      </div>
    </div>
  </div>
</div>

<script>
function certEsc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
function certSafeUrl(u){if(/^\/uploads\//.test(u))return u;return '#';}
document.querySelectorAll('.view-cert-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var url = certSafeUrl(this.dataset.url);
    var title = this.dataset.title;
    var modal = new bootstrap.Modal(document.getElementById('certDocModal'));
    document.getElementById('certDocTitle').innerHTML = '<i class="fas fa-award me-2"></i>' + certEsc(title);
    document.getElementById('certDocDownload').href = url;
    document.getElementById('certDocOpen').href = url;
    document.getElementById('certDocLoading').style.display = 'block';
    document.getElementById('certDocPdfWrap').style.display = 'none';
    document.getElementById('certDocPdfWrap').innerHTML = '';
    document.getElementById('certDocImage').style.display = 'none';
    var ext = url.split('.').pop().toLowerCase().split('?')[0];
    if (ext === 'pdf') {
      var isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
      if (isMobile) {
        document.getElementById('certDocLoading').style.display = 'none';
        var wrap = document.getElementById('certDocPdfWrap');
        wrap.style.display = 'flex';
        wrap.style.alignItems = 'center';
        wrap.style.justifyContent = 'center';
        wrap.style.flexDirection = 'column';
        wrap.style.height = 'auto';
        wrap.style.minHeight = '300px';
        wrap.innerHTML = '<div style="text-align:center;padding:40px 20px;">' +
          '<i class="fas fa-file-pdf fa-4x mb-3" style="color:#e53935;"></i>' +
          '<h5 class="fw-semibold mb-2">' + certEsc(title) + '</h5>' +
          '<p class="text-muted mb-3">PDF documents cannot be previewed inline on mobile browsers.</p>' +
          '<a href="' + certEsc(url) + '" target="_blank" class="btn btn-primary me-2"><i class="fas fa-external-link-alt me-1"></i>Open PDF</a>' +
          '<a href="' + certEsc(url) + '" download class="btn btn-outline-secondary"><i class="fas fa-download me-1"></i>Download</a>' +
          '</div>';
      } else {
        var wrap = document.getElementById('certDocPdfWrap');
        wrap.innerHTML = '<object data="' + certEsc(url) + '" type="application/pdf" style="width:100%;height:70vh;">' +
          '<p style="text-align:center;padding:40px;"><i class="fas fa-file-pdf fa-3x mb-3" style="color:#e53935;display:block;"></i>' +
          'Unable to display PDF. <a href="' + certEsc(url) + '" target="_blank">Open in new tab</a></p>' +
          '</object>';
        wrap.style.display = 'block';
        wrap.style.height = '70vh';
        document.getElementById('certDocLoading').style.display = 'none';
      }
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
  document.getElementById('certDocPdfWrap').innerHTML = '';
  document.getElementById('certDocPdfWrap').style.display = 'none';
  document.getElementById('certDocImage').src = '';
  document.getElementById('certDocImage').style.display = 'none';
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
