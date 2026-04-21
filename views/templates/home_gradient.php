<?php ob_start(); ?>

<style>
.vg-hero {
  min-height: 100vh;
  display: flex;
  align-items: center;
  position: relative;
  overflow: hidden;
  background: linear-gradient(135deg, #7c3aed 0%, #ec4899 50%, #f97316 100%);
}
.vg-hero::before {
  content: '';
  position: absolute;
  inset: 0;
  background: radial-gradient(ellipse 80% 60% at 20% 40%, rgba(124,58,237,0.4) 0%, transparent 60%),
    radial-gradient(ellipse 60% 50% at 80% 60%, rgba(249,115,22,0.3) 0%, transparent 50%);
}
.vg-hero-particles {
  position: absolute;
  inset: 0;
  background-image: radial-gradient(circle, rgba(255,255,255,0.15) 1px, transparent 1px);
  background-size: 50px 50px;
  animation: vg-drift 25s linear infinite;
}
@keyframes vg-drift {
  0% { transform: translate(0,0); }
  100% { transform: translate(50px,50px); }
}
.vg-blob {
  position: absolute;
  border-radius: 50%;
  background: rgba(255,255,255,0.06);
  animation: vg-float 7s ease-in-out infinite;
}
@keyframes vg-float {
  0%,100% { transform: translateY(0) scale(1); }
  50% { transform: translateY(-25px) scale(1.05); }
}
.vg-wave svg { display: block; width: 100%; }
.vg-gradient-text {
  background: linear-gradient(135deg, #fff 0%, #fde68a 50%, #fbbf24 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}
.vg-card {
  background: var(--sc-card-bg);
  border-radius: 20px;
  position: relative;
  overflow: hidden;
  transition: all 0.4s cubic-bezier(0.16,1,0.3,1);
}
.vg-card::before {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: 20px;
  padding: 2px;
  background: linear-gradient(135deg, #7c3aed, #ec4899, #f97316);
  -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
  -webkit-mask-composite: xor;
  mask-composite: exclude;
  pointer-events: none;
}
.vg-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 20px 50px rgba(124,58,237,0.15);
}
.vg-stat-card {
  border-radius: 20px;
  padding: 2rem 1.5rem;
  text-align: center;
  color: #fff;
  transition: all 0.4s ease;
  position: relative;
  overflow: hidden;
}
.vg-stat-card:hover { transform: translateY(-6px) scale(1.03); }
.vg-stat-card:nth-child(1) { background: linear-gradient(135deg, #7c3aed, #a78bfa); }
.vg-stat-card:nth-child(2) { background: linear-gradient(135deg, #ec4899, #f472b6); }
.vg-stat-card:nth-child(3) { background: linear-gradient(135deg, #f97316, #fb923c); }
.vg-stat-card:nth-child(4) { background: linear-gradient(135deg, #06b6d4, #22d3ee); }
.vg-program-card {
  background: var(--sc-card-bg);
  border-radius: 20px;
  border-left: 5px solid #7c3aed;
  padding: 1.5rem;
  transition: all 0.4s ease;
  position: relative;
  overflow: hidden;
}
.vg-program-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 15px 40px rgba(0,0,0,0.1);
}
.vg-program-card.accent-pink { border-left-color: #ec4899; }
.vg-program-card.accent-orange { border-left-color: #f97316; }
.vg-program-card.accent-cyan { border-left-color: #06b6d4; }
.vg-program-card.accent-green { border-left-color: #10b981; }
.vg-icon-box {
  width: 50px;
  height: 50px;
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.vg-why-card {
  background: var(--sc-card-bg);
  border-radius: 20px;
  padding: 2rem;
  text-align: center;
  position: relative;
  overflow: hidden;
  transition: all 0.4s ease;
}
.vg-why-card::before {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: 20px;
  padding: 2px;
  background: linear-gradient(135deg, #7c3aed, #ec4899, #f97316);
  -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
  -webkit-mask-composite: xor;
  mask-composite: exclude;
  pointer-events: none;
  opacity: 0;
  transition: opacity 0.3s;
}
.vg-why-card:hover::before { opacity: 1; }
.vg-why-card:hover { transform: translateY(-8px); box-shadow: 0 20px 50px rgba(124,58,237,0.12); }
.vg-why-icon {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1rem;
  transition: transform 0.4s ease;
}
.vg-why-card:hover .vg-why-icon { transform: scale(1.15) rotate(5deg); }
.vg-step-num {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 0.8rem;
  background: linear-gradient(135deg, #7c3aed, #ec4899);
  color: #fff;
  font-size: 1.2rem;
  font-weight: 700;
  box-shadow: 0 8px 25px rgba(124,58,237,0.35);
  transition: all 0.4s ease;
}
.vg-step-card:hover .vg-step-num { transform: translateY(-6px) scale(1.1); }
.vg-timeline-line {
  position: absolute;
  top: 50%;
  left: 5%;
  right: 5%;
  height: 3px;
  background: linear-gradient(90deg, #7c3aed, #ec4899, #f97316);
  border-radius: 3px;
  transform: translateY(-50%);
  z-index: 0;
  opacity: 0.3;
}
.vg-faculty-card {
  background: var(--sc-card-bg);
  border: 1px solid var(--sc-border);
  border-radius: 20px;
  padding: 2rem;
  text-align: center;
  transition: all 0.5s ease;
  position: relative;
  overflow: hidden;
}
.vg-faculty-card::after {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, rgba(124,58,237,0.08), rgba(236,72,153,0.08));
  opacity: 0;
  transition: opacity 0.4s;
  border-radius: 20px;
}
.vg-faculty-card:hover::after { opacity: 1; }
.vg-faculty-card:hover { transform: translateY(-10px); box-shadow: 0 20px 50px rgba(124,58,237,0.12); }
.vg-avatar {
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
  position: relative;
  z-index: 1;
}
.vg-avatar::before {
  content: '';
  position: absolute;
  inset: -4px;
  border-radius: 50%;
  background: linear-gradient(135deg, #7c3aed, #ec4899, #f97316);
  z-index: -1;
}
.vg-accred-card {
  background: var(--sc-card-bg);
  border: 1px solid var(--sc-border);
  border-radius: 20px;
  padding: 2rem;
  text-align: center;
  transition: all 0.4s ease;
}
.vg-accred-card:hover { transform: translateY(-8px); box-shadow: 0 16px 40px rgba(0,0,0,0.1); }
.vg-gallery-item {
  border-radius: 16px;
  overflow: hidden;
  position: relative;
  aspect-ratio: 1;
  cursor: pointer;
  transition: all 0.4s ease;
}
.vg-gallery-item:hover { transform: scale(1.04); box-shadow: 0 12px 30px rgba(0,0,0,0.2); z-index: 2; }
.vg-gallery-item img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.4s; }
.vg-gallery-item:hover img { transform: scale(1.1); }
.vg-gallery-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, rgba(124,58,237,0.7), transparent 60%);
  opacity: 0;
  transition: opacity 0.3s;
  display: flex;
  align-items: flex-end;
  padding: 1rem;
}
.vg-gallery-item:hover .vg-gallery-overlay { opacity: 1; }
.vg-cta-section {
  background: linear-gradient(135deg, #7c3aed 0%, #ec4899 50%, #f97316 100%);
  position: relative;
  overflow: hidden;
}
.vg-cta-glass {
  background: rgba(255,255,255,0.1);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border: 1px solid rgba(255,255,255,0.2);
  border-radius: 28px;
  padding: 3rem;
}
.vg-section-title { position: relative; display: inline-block; }
.vg-section-title::after {
  content: '';
  display: block;
  width: 60px;
  height: 4px;
  background: linear-gradient(90deg, #7c3aed, #ec4899, #f97316);
  border-radius: 4px;
  margin: 10px auto 0;
}
.vg-badge-glass {
  background: rgba(255,255,255,0.15);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(255,255,255,0.2);
  border-radius: 50px;
  padding: 10px 20px;
  color: #fff;
  display: inline-block;
  animation: vg-float 4s ease-in-out infinite;
}
.vg-hero-img {
  border-radius: 24px;
  overflow: hidden;
  border: 3px solid rgba(255,255,255,0.2);
  box-shadow: 0 30px 80px rgba(0,0,0,0.3);
}
.gallery-lightbox-vg { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.95); z-index:99999; align-items:center; justify-content:center; }
.gallery-lightbox-vg.active { display:flex; }
.gallery-lightbox-vg .lb-close { position:absolute; top:20px; right:20px; background:none; border:none; color:#fff; font-size:28px; cursor:pointer; width:50px; height:50px; display:flex; align-items:center; justify-content:center; border-radius:50%; }
.gallery-lightbox-vg .lb-close:hover { background:rgba(255,255,255,0.15); }
.gallery-lightbox-vg .lb-nav { position:absolute; top:50%; transform:translateY(-50%); background:rgba(255,255,255,0.1); border:none; color:#fff; font-size:22px; cursor:pointer; width:50px; height:50px; display:flex; align-items:center; justify-content:center; border-radius:50%; }
.gallery-lightbox-vg .lb-nav:hover { background:rgba(255,255,255,0.25); }
.gallery-lightbox-vg .lb-prev { left:20px; }
.gallery-lightbox-vg .lb-next { right:20px; }
.gallery-lightbox-vg .lb-content { max-width:90vw; max-height:90vh; text-align:center; }
.gallery-lightbox-vg .lb-content img { max-width:90vw; max-height:85vh; object-fit:contain; border-radius:8px; }
.gallery-lightbox-vg .lb-counter { color:rgba(255,255,255,0.7); margin-top:10px; font-size:14px; }
@media (max-width:991.98px) {
  .vg-hero::before { animation:none!important; }
  .vg-hero-particles { animation:none!important; opacity:0.4; }
  .vg-blob { animation:none!important; }
  .vg-badge-glass { animation:none!important; }
  .vg-card:hover,.vg-why-card:hover,.vg-faculty-card:hover,.vg-accred-card:hover,.vg-stat-card:hover { transform:none!important; }
  .vg-cta-glass { backdrop-filter:none!important; -webkit-backdrop-filter:none!important; }
}
@media (max-width:767.98px) {
  .vg-hero { min-height:auto; padding-top:1rem; padding-bottom:2rem; }
  .vg-hero h1 { font-size:clamp(1.8rem,7vw,2.5rem)!important; }
  .vg-timeline-line { display:none; }
  .vg-stat-card { padding:1.2rem 1rem; }
  .vg-cta-glass { padding:1.5rem; border-radius:18px; }
  .vg-blob { display:none; }
  section.py-5 { padding-top:2rem!important; padding-bottom:2rem!important; }
}
</style>

<section class="vg-hero">
  <div class="vg-hero-particles"></div>
  <div class="vg-blob" style="width:300px;height:300px;top:-80px;right:-60px;"></div>
  <div class="vg-blob" style="width:200px;height:200px;bottom:10%;left:-50px;animation-delay:2s;"></div>
  <div class="vg-blob" style="width:120px;height:120px;top:35%;right:20%;animation-delay:4s;"></div>

  <div class="container position-relative py-5" style="z-index:2;">
    <div class="row align-items-center">
      <div class="col-lg-7 text-white">
        <div class="vg-badge-glass mb-4" data-reveal="fade-right" data-reveal-delay="100">
          <i class="fas fa-star me-2" style="color:#fbbf24;"></i>
          <span class="fw-semibold"><?php echo sanitize($heroData['badge_text'] ?? '#1 Safety Academy'); ?></span>
        </div>
        <h1 class="fw-bold mb-3 vg-gradient-text" style="font-size:clamp(2.5rem,5vw,4.2rem);line-height:1.1;" data-reveal="fade-up" data-reveal-delay="200"><?php echo sanitize($heroData['title'] ?? 'SafeCore Safety Academy'); ?></h1>
        <?php
        $typewriterTexts = $heroData['typewriter_texts'] ?? 'Professional Safety Training,Industrial Safety Experts,Certified & Recognized Programs,Your Career in Safety Starts Here';
        $typewriterPipe = str_replace(',', '|', $typewriterTexts);
        ?>
        <h4 class="fw-light mb-3 opacity-90" data-reveal="fade-up" data-reveal-delay="300">
          <span class="sc-typewriter" data-texts="<?php echo sanitize($typewriterPipe); ?>"></span>
          <span class="d-inline-block" style="border-right:2px solid #fbbf24;animation:sc-typewriter-cursor 1s step-end infinite;width:2px;height:1.2em;vertical-align:text-bottom;"></span>
        </h4>
        <p class="lead mb-4" style="color:rgba(255,255,255,0.8);font-size:1.1rem;" data-reveal="fade-up" data-reveal-delay="400"><?php echo sanitize($heroData['description'] ?? 'We are committed to developing safety skills, awareness, and compliance through practical, industry-focused training programs.'); ?></p>
        <?php $heroChecklist = $heroData['checklist'] ?? ['Industrial Safety Training', 'Certified & Experienced Trainers', 'Practical + Site-Oriented Approach']; ?>
        <ul class="list-unstyled mb-4" data-reveal="fade-up" data-reveal-delay="500">
          <?php foreach ($heroChecklist as $checkItem): ?>
          <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#fbbf24;"></i> <?php echo sanitize($checkItem); ?></li>
          <?php endforeach; ?>
        </ul>
        <div class="d-flex flex-wrap gap-3 mb-4" data-reveal="fade-up" data-reveal-delay="600">
          <a href="<?php echo sanitize($heroData['cta_primary_link'] ?? '/auth/register'); ?>" class="btn btn-warning btn-lg px-5 py-3 fw-bold rounded-pill shadow-lg">
            <i class="fas fa-user-plus me-2"></i><?php echo sanitize($heroData['cta_primary_text'] ?? $lang->get('courses.enroll_now')); ?>
          </a>
          <a href="<?php echo sanitize($heroData['cta_secondary_link'] ?? '/about'); ?>" class="btn btn-outline-light btn-lg px-5 py-3 rounded-pill">
            <i class="fas fa-envelope me-2"></i><?php echo sanitize($heroData['cta_secondary_text'] ?? 'Contact Us'); ?>
          </a>
        </div>
      </div>
      <div class="col-lg-5 d-none d-lg-block">
        <div class="position-relative" data-reveal="zoom-in" data-reveal-delay="400">
          <div class="vg-hero-img" style="width:400px;height:400px;margin:0 auto;">
            <img src="<?php echo sanitize($heroData['hero_image'] ?? '/assets/images/training_classroom.webp'); ?>" alt="Safety Training" class="w-100 h-100" loading="lazy" style="object-fit:cover;">
          </div>
          <?php
          $floatingBadges = $heroData['floating_badges'] ?? [
              ['icon' => 'fa-hard-hat', 'text' => 'ISO Certified', 'position' => 'top-right'],
              ['icon' => 'fa-award', 'text' => 'AICTE Approved', 'position' => 'bottom-left'],
              ['icon' => 'fa-users', 'text' => '5000+ Students', 'position' => 'middle-right'],
          ];
          $badgePos = [
              'top-right' => 'top:-10px;right:-10px;',
              'bottom-left' => 'bottom:20px;left:-20px;animation-delay:1s;',
              'middle-right' => 'top:45%;right:-30px;animation-delay:2s;',
          ];
          foreach ($floatingBadges as $fb):
              $pos = $fb['position'] ?? 'top-right';
              $style = $badgePos[$pos] ?? $badgePos['top-right'];
          ?>
          <div class="vg-badge-glass position-absolute" style="<?php echo $style; ?>padding:10px 16px;font-size:0.85rem;">
            <i class="fas <?php echo sanitize($fb['icon'] ?? 'fa-star'); ?> me-1" style="color:#fbbf24;"></i><strong><?php echo sanitize($fb['text'] ?? ''); ?></strong>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
  <div class="vg-wave" style="position:absolute;bottom:0;left:0;width:100%;">
    <svg viewBox="0 0 1440 120" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M0 80L48 74C96 68 192 56 288 50C384 44 480 44 576 52C672 60 768 76 864 80C960 84 1056 76 1152 66C1248 56 1344 44 1392 38L1440 32V120H0Z" fill="var(--sc-body-bg)"/></svg>
  </div>
</section>

<?php
$heroStats = $statsData['items'] ?? [
    ['value' => '5000', 'suffix' => '+', 'label' => $lang->get('home.stats_students')],
    ['value' => '50', 'suffix' => '+', 'label' => $lang->get('home.stats_courses')],
    ['value' => '100', 'suffix' => '+', 'label' => 'Trainers'],
    ['value' => '15', 'suffix' => '+', 'label' => $lang->get('home.stats_years')],
];
?>
<section class="py-5" data-reveal="fade-up">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($heroStats as $hs): ?>
      <div class="col-lg-3 col-md-6 col-6">
        <div class="vg-stat-card">
          <div class="fs-2 fw-bold"><span class="sc-counter" data-target="<?php echo sanitize($hs['value']); ?>">0</span><?php echo sanitize($hs['suffix'] ?? '+'); ?></div>
          <p class="mb-0 mt-1 small opacity-90"><?php echo sanitize($hs['label']); ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<div style="margin-top:-1px;">
  <svg viewBox="0 0 1440 60" fill="none" xmlns="http://www.w3.org/2000/svg" style="display:block;width:100%;"><path d="M0 30C240 0 480 60 720 30C960 0 1200 60 1440 30V60H0Z" fill="var(--sc-light)"/></svg>
</div>

<?php
$courses = $db->getAll('courses');
$activeCourses = array_filter($courses, function($c) { return ($c['status'] ?? '') === 'active'; });
$accentClasses = ['', 'accent-pink', 'accent-orange', 'accent-cyan', 'accent-green'];
$accentColors = ['#7c3aed', '#ec4899', '#f97316', '#06b6d4', '#10b981'];
?>
<section class="py-5" style="background:var(--sc-light);">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="badge rounded-pill text-uppercase mb-2" style="background:linear-gradient(135deg,#7c3aed,#ec4899);color:#fff;padding:8px 20px;">Explore Programs</span>
      <h2 class="fw-bold vg-section-title">Our Training Programs</h2>
    </div>
    <div class="row g-4">
      <?php
      $delay = 100;
      $idx = 0;
      foreach ($activeCourses as $course):
        $accent = $accentClasses[$idx % count($accentClasses)];
        $color = $accentColors[$idx % count($accentColors)];
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="vg-program-card <?php echo $accent; ?> h-100">
          <div class="d-flex align-items-start gap-3 mb-3">
            <div class="vg-icon-box" style="background:<?php echo $color; ?>15;">
              <i class="fas fa-graduation-cap fa-lg" style="color:<?php echo $color; ?>;"></i>
            </div>
            <div>
              <h5 class="fw-semibold mb-1"><?php echo sanitize($course['title'] ?? ''); ?></h5>
              <p class="text-muted small mb-2"><?php echo sanitize(mb_strimwidth($course['description'] ?? '', 0, 120, '...')); ?></p>
              <div class="d-flex gap-2 mb-2">
                <?php if (!empty($course['mode']) && stripos($course['mode'], 'online') !== false): ?>
                <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-laptop me-1"></i>Online</span>
                <?php endif; ?>
                <?php if (!empty($course['mode']) && stripos($course['mode'], 'offline') !== false): ?>
                <span class="badge bg-primary bg-opacity-10 text-primary"><i class="fas fa-building me-1"></i>Offline</span>
                <?php endif; ?>
                <?php if (empty($course['mode'])): ?>
                <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-laptop me-1"></i>Online</span>
                <span class="badge bg-primary bg-opacity-10 text-primary"><i class="fas fa-building me-1"></i>Offline</span>
                <?php endif; ?>
              </div>
              <a href="/courses" class="btn btn-sm rounded-pill" style="border:1px solid <?php echo $color; ?>;color:<?php echo $color; ?>;">View Details <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
          </div>
        </div>
      </div>
      <?php $delay += 100; $idx++; endforeach; ?>
      <?php if (empty($activeCourses)): ?>
      <?php
      $staticPrograms = [
          ['icon' => 'fa-user-graduate', 'title' => 'Diploma in Industrial Safety Management', 'desc' => 'Comprehensive diploma program covering all aspects of industrial safety management.'],
          ['icon' => 'fa-award', 'title' => 'PG Diploma in Industrial Safety Management', 'desc' => 'Advanced postgraduate program for safety professionals.'],
          ['icon' => 'fa-link', 'title' => 'Rigger Training', 'desc' => 'Learn safe rigging practices, load calculations, and equipment inspection.'],
          ['icon' => 'fa-layer-group', 'title' => 'Scaffolder Training', 'desc' => 'Foundation course on scaffolding erection, dismantling, and safety.'],
          ['icon' => 'fa-fire-extinguisher', 'title' => 'Fire Fighting', 'desc' => 'Fire prevention, detection, suppression, and emergency response.'],
          ['icon' => 'fa-flask', 'title' => 'Chemical Handling', 'desc' => 'Safe handling, storage, and disposal of hazardous chemicals.'],
      ];
      $delay = 100;
      foreach ($staticPrograms as $si => $sp):
        $accent = $accentClasses[$si % count($accentClasses)];
        $color = $accentColors[$si % count($accentColors)];
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="vg-program-card <?php echo $accent; ?> h-100">
          <div class="d-flex align-items-start gap-3 mb-3">
            <div class="vg-icon-box" style="background:<?php echo $color; ?>15;">
              <i class="fas <?php echo $sp['icon']; ?> fa-lg" style="color:<?php echo $color; ?>;"></i>
            </div>
            <div>
              <h5 class="fw-semibold mb-1"><?php echo sanitize($sp['title']); ?></h5>
              <p class="text-muted small mb-2"><?php echo sanitize($sp['desc']); ?></p>
              <a href="/courses" class="btn btn-sm rounded-pill" style="border:1px solid <?php echo $color; ?>;color:<?php echo $color; ?>;">View Details <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
          </div>
        </div>
      </div>
      <?php $delay += 100; endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<svg viewBox="0 0 1440 60" fill="none" xmlns="http://www.w3.org/2000/svg" style="display:block;width:100%;margin-top:-1px;"><path d="M0 0H1440V30C1200 60 960 0 720 30C480 60 240 0 0 30V0Z" fill="var(--sc-light)"/></svg>

<?php
$strengthItems = $strengthsData['items'] ?? [
    ['icon' => 'fa-certificate', 'title' => 'Government Recognized Certifications', 'desc' => 'All certifications are recognized by government bodies and industry standards.'],
    ['icon' => 'fa-laptop-code', 'title' => 'Online & Offline Learning', 'desc' => 'Flexible learning modes — attend classes online or join campus for hands-on training.'],
    ['icon' => 'fa-chalkboard-teacher', 'title' => 'Expert Instructors', 'desc' => 'Learn from industry veterans with decades of real-world safety experience.'],
    ['icon' => 'fa-hard-hat', 'title' => 'Practical Approach', 'desc' => 'Training emphasizes practical application with real site scenarios.'],
    ['icon' => 'fa-briefcase', 'title' => 'Placement Support', 'desc' => 'Career guidance, resume building, and placement assistance.'],
    ['icon' => 'fa-indian-rupee-sign', 'title' => 'Affordable Fees', 'desc' => 'Quality education at competitive prices with flexible payment options.'],
];
$whyColors = ['#7c3aed', '#ec4899', '#f97316', '#06b6d4', '#10b981', '#8b5cf6'];
?>
<section class="py-5">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="badge rounded-pill text-uppercase mb-2" style="background:linear-gradient(135deg,#ec4899,#f97316);color:#fff;padding:8px 20px;"><?php echo sanitize($strengthsData['section_badge'] ?? 'Our Strengths'); ?></span>
      <h2 class="fw-bold vg-section-title"><?php echo sanitize($strengthsData['section_title'] ?? $lang->get('home.why_choose_us')); ?></h2>
    </div>
    <div class="row g-4">
      <?php $delay = 100; foreach ($strengthItems as $si => $item):
        $c = $item['color'] ?? $whyColors[$si % count($whyColors)];
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="vg-why-card h-100">
          <div class="vg-why-icon" style="background:<?php echo $c; ?>15;box-shadow:0 8px 20px <?php echo $c; ?>20;">
            <i class="fas <?php echo sanitize($item['icon']); ?> fa-2x" style="color:<?php echo $c; ?>;"></i>
          </div>
          <h5 class="fw-semibold mb-2"><?php echo sanitize($item['title']); ?></h5>
          <p class="text-muted small mb-0"><?php echo sanitize($item['desc']); ?></p>
        </div>
      </div>
      <?php $delay += 100; endforeach; ?>
    </div>
  </div>
</section>

<div style="margin-top:-1px;">
  <svg viewBox="0 0 1440 60" fill="none" xmlns="http://www.w3.org/2000/svg" style="display:block;width:100%;"><path d="M0 60L60 50C120 40 240 20 360 15C480 10 600 20 720 30C840 40 960 50 1080 48C1200 46 1320 32 1380 25L1440 18V0H0Z" fill="var(--sc-body-bg)"/></svg>
</div>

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
<section class="py-5" style="background:linear-gradient(180deg,var(--sc-light) 0%,var(--sc-body-bg) 100%);">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="badge rounded-pill text-uppercase mb-2" style="background:linear-gradient(135deg,#7c3aed,#ec4899);color:#fff;padding:8px 20px;"><?php echo sanitize($approachData['section_badge'] ?? 'How It Works'); ?></span>
      <h2 class="fw-bold vg-section-title"><?php echo sanitize($approachData['section_title'] ?? 'Our Approach'); ?></h2>
      <p class="text-muted mt-3"><?php echo sanitize($approachData['section_subtitle'] ?? 'Your journey from enrollment to certification in 6 simple steps'); ?></p>
    </div>
    <div class="position-relative">
      <div class="vg-timeline-line d-none d-md-block"></div>
      <div class="row g-4 justify-content-center">
        <?php $delay = 100; foreach ($approachSteps as $step): ?>
        <div class="col-lg-2 col-md-4 col-6" data-reveal="zoom-in" data-reveal-delay="<?php echo $delay; ?>">
          <div class="vg-step-card text-center" style="position:relative;z-index:1;">
            <div class="vg-step-num">
              <i class="fas <?php echo sanitize($step['icon']); ?>"></i>
            </div>
            <span class="badge rounded-pill mb-2" style="background:linear-gradient(135deg,#f97316,#ec4899);color:#fff;">Step <?php echo sanitize($step['num']); ?></span>
            <h6 class="fw-semibold mb-0" style="font-size:0.85rem;"><?php echo sanitize($step['label']); ?></h6>
          </div>
        </div>
        <?php $delay += 100; endforeach; ?>
      </div>
    </div>
  </div>
</section>

<svg viewBox="0 0 1440 60" fill="none" xmlns="http://www.w3.org/2000/svg" style="display:block;width:100%;margin-top:-1px;"><path d="M0 0V40C160 60 320 20 480 30C640 40 800 60 960 50C1120 40 1280 20 1440 30V0H0Z" fill="var(--sc-body-bg)"/></svg>

<?php
$counterItems = $counterData['items'] ?? [
    ['icon' => 'fa-user-graduate', 'value' => '5000', 'suffix' => '+', 'label' => $lang->get('home.stats_students')],
    ['icon' => 'fa-book', 'value' => '50', 'suffix' => '+', 'label' => $lang->get('home.stats_courses')],
    ['icon' => 'fa-chalkboard-teacher', 'value' => '100', 'suffix' => '+', 'label' => 'Trainers'],
    ['icon' => 'fa-award', 'value' => '15', 'suffix' => '+', 'label' => $lang->get('home.stats_years')],
];
$statGradients = ['linear-gradient(135deg,#7c3aed,#a78bfa)','linear-gradient(135deg,#ec4899,#f472b6)','linear-gradient(135deg,#f97316,#fbbf24)','linear-gradient(135deg,#06b6d4,#22d3ee)'];
?>
<section class="py-5" style="background:linear-gradient(135deg,#1e1b4b 0%,#312e81 50%,#1e1b4b 100%);">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <h2 class="fw-bold text-white vg-section-title"><?php echo sanitize($counterData['section_title'] ?? $lang->get('home.academic_excellence')); ?></h2>
    </div>
    <div class="row g-4 text-center">
      <?php $delay = 100; foreach ($counterItems as $ci => $stat): ?>
      <div class="col-lg-3 col-md-6 col-6" data-reveal="zoom-in" data-reveal-delay="<?php echo $delay; ?>">
        <div class="vg-stat-card" style="background:<?php echo $statGradients[$ci % count($statGradients)]; ?>;">
          <i class="fas <?php echo sanitize($stat['icon']); ?> fa-3x mb-3" style="opacity:0.9;"></i>
          <div class="fs-2 fw-bold"><span class="sc-counter" data-target="<?php echo sanitize($stat['value']); ?>">0</span><span style="font-size:1.3rem;"><?php echo sanitize($stat['suffix'] ?? '+'); ?></span></div>
          <p class="mt-2 mb-0 small" style="opacity:0.85;"><?php echo sanitize($stat['label']); ?></p>
        </div>
      </div>
      <?php $delay += 150; endforeach; ?>
    </div>
  </div>
</section>

<svg viewBox="0 0 1440 60" fill="none" xmlns="http://www.w3.org/2000/svg" style="display:block;width:100%;margin-top:-1px;"><path d="M0 30L80 25C160 20 320 10 480 15C640 20 800 40 960 45C1120 50 1280 40 1360 35L1440 30V60H0Z" fill="var(--sc-body-bg)"/></svg>

<?php
$defaultBgs = ['linear-gradient(135deg,#7c3aed,#a78bfa)','linear-gradient(135deg,#ec4899,#f472b6)','linear-gradient(135deg,#f97316,#fb923c)','linear-gradient(135deg,#06b6d4,#22d3ee)'];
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
      <span class="badge rounded-pill text-uppercase mb-2" style="background:linear-gradient(135deg,#7c3aed,#ec4899);color:#fff;padding:8px 20px;"><?php echo sanitize($facultyData['section_badge'] ?? 'Meet Our Team'); ?></span>
      <h2 class="fw-bold vg-section-title"><?php echo sanitize($facultyData['section_title'] ?? 'Our Faculty'); ?></h2>
    </div>
    <div class="row g-4 justify-content-center">
      <?php $delay = 100; foreach ($facultyMembers as $fi => $member):
        $bg = $member['bg'] ?? $defaultBgs[$fi % count($defaultBgs)];
      ?>
      <div class="col-lg-3 col-md-6" data-reveal="flip-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="vg-faculty-card h-100">
          <div class="vg-avatar" style="background:<?php echo $bg; ?>;"><?php echo sanitize($member['initials'] ?? ''); ?></div>
          <h5 class="fw-semibold mb-1 position-relative" style="z-index:1;"><?php echo sanitize($member['name']); ?></h5>
          <p class="text-muted small mb-3 position-relative" style="z-index:1;"><?php echo sanitize($member['role']); ?></p>
          <div class="d-flex justify-content-center gap-2 position-relative" style="z-index:1;">
            <a href="#" class="text-decoration-none" style="width:34px;height:34px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:rgba(124,58,237,0.08);color:#7c3aed;transition:all 0.3s;"><i class="fab fa-linkedin"></i></a>
            <a href="#" class="text-decoration-none" style="width:34px;height:34px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:rgba(236,72,153,0.08);color:#ec4899;transition:all 0.3s;"><i class="fas fa-envelope"></i></a>
          </div>
        </div>
      </div>
      <?php $delay += 150; endforeach; ?>
    </div>
  </div>
</section>

<div style="margin-top:-1px;">
  <svg viewBox="0 0 1440 60" fill="none" xmlns="http://www.w3.org/2000/svg" style="display:block;width:100%;"><path d="M0 60L120 45C240 30 480 0 720 5C960 10 1200 40 1320 55L1440 60V0H0Z" fill="var(--sc-body-bg)"/></svg>
</div>

<section class="py-5" style="background:var(--sc-light);">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="badge rounded-pill text-uppercase mb-2" style="background:linear-gradient(135deg,#f97316,#ec4899);color:#fff;padding:8px 20px;">Trust & Quality</span>
      <h2 class="fw-bold vg-section-title">Certifications &amp; Accreditations</h2>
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
        <div class="vg-accred-card h-100">
          <div style="width:70px;height:70px;border-radius:18px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;background:<?php echo sanitize($acc['color'] ?? '#7c3aed'); ?>15;">
            <i class="fas <?php echo sanitize($acc['icon'] ?? 'fa-award'); ?> fa-2x" style="color:<?php echo sanitize($acc['color'] ?? '#7c3aed'); ?>;"></i>
          </div>
          <h5 class="fw-semibold"><?php echo sanitize($acc['title'] ?? ''); ?></h5>
          <p class="text-muted small mb-2"><?php echo sanitize($acc['description'] ?? ''); ?></p>
          <?php if (!empty($acc['document_url'])): ?>
            <button class="btn btn-sm rounded-pill mt-1 view-cert-btn" style="border:1px solid #7c3aed;color:#7c3aed;" data-url="<?php echo sanitize($acc['document_url']); ?>" data-title="<?php echo sanitize($acc['title'] ?? ''); ?>">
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
<svg viewBox="0 0 1440 60" fill="none" xmlns="http://www.w3.org/2000/svg" style="display:block;width:100%;margin-top:-1px;"><path d="M0 0V40C200 55 400 25 600 35C800 45 1000 55 1200 40C1300 32 1400 25 1440 22V0H0Z" fill="var(--sc-light)"/></svg>
<section class="py-5">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="badge rounded-pill text-uppercase mb-2" style="background:linear-gradient(135deg,#7c3aed,#ec4899);color:#fff;padding:8px 20px;">Our Activities</span>
      <h2 class="fw-bold vg-section-title">Site Visits & Offline Training</h2>
      <p class="text-muted mt-2">Real-world industrial safety training and hands-on site visit sessions</p>
    </div>
    <div class="row g-3">
      <?php $gDelay = 100; foreach ($previewImages as $gIdx => $gImg): ?>
      <div class="col-6 col-md-3" data-reveal="fade-up" data-reveal-delay="<?php echo $gDelay; ?>">
        <div class="vg-gallery-item" onclick="openVgLightbox(<?php echo $gIdx; ?>)">
          <img src="<?php echo sanitize($gImg); ?>" alt="Training Photo" loading="lazy">
          <div class="vg-gallery-overlay">
            <span class="text-white fw-semibold small"><i class="fas fa-expand me-1"></i>View</span>
          </div>
        </div>
      </div>
      <?php $gDelay += 50; endforeach; ?>
    </div>
    <div class="text-center mt-4" data-reveal="fade-up">
      <a href="/gallery" class="btn btn-lg px-5 rounded-pill fw-bold text-white shadow-lg" style="background:linear-gradient(135deg,#7c3aed,#ec4899);">
        <i class="fas fa-images me-2"></i><?php echo count($galleryImages) > 8 ? 'View All ' . count($galleryImages) . ' Photos' : 'View Full Gallery'; ?>
      </a>
    </div>
  </div>
</section>

<div class="gallery-lightbox-vg" id="vgLightbox" onclick="closeVgLightbox(event)">
  <button class="lb-close" onclick="closeVgLightbox(event)"><i class="fas fa-times"></i></button>
  <button class="lb-nav lb-prev" onclick="event.stopPropagation();navVgLightbox(-1)"><i class="fas fa-chevron-left"></i></button>
  <button class="lb-nav lb-next" onclick="event.stopPropagation();navVgLightbox(1)"><i class="fas fa-chevron-right"></i></button>
  <div class="lb-content" onclick="event.stopPropagation()">
    <img id="vgLbImg" src="" alt="Gallery Photo">
    <div class="lb-counter" id="vgLbCounter"></div>
  </div>
</div>
<script>
var vgGalleryImages=<?php echo json_encode(array_values($previewImages)); ?>;
var vgCurrentIdx=0;
function openVgLightbox(i){vgCurrentIdx=i;document.getElementById('vgLbImg').src=vgGalleryImages[i];document.getElementById('vgLbCounter').textContent=(i+1)+' / '+vgGalleryImages.length;document.getElementById('vgLightbox').classList.add('active');document.body.style.overflow='hidden';}
function closeVgLightbox(e){if(e)e.stopPropagation();document.getElementById('vgLightbox').classList.remove('active');document.body.style.overflow='';}
function navVgLightbox(d){vgCurrentIdx=(vgCurrentIdx+d+vgGalleryImages.length)%vgGalleryImages.length;document.getElementById('vgLbImg').src=vgGalleryImages[vgCurrentIdx];document.getElementById('vgLbCounter').textContent=(vgCurrentIdx+1)+' / '+vgGalleryImages.length;}
document.addEventListener('keydown',function(e){if(!document.getElementById('vgLightbox').classList.contains('active'))return;if(e.key==='Escape')closeVgLightbox(e);if(e.key==='ArrowLeft')navVgLightbox(-1);if(e.key==='ArrowRight')navVgLightbox(1);});
</script>
<?php endif; ?>

<div style="margin-top:-1px;">
  <svg viewBox="0 0 1440 80" fill="none" xmlns="http://www.w3.org/2000/svg" style="display:block;width:100%;"><path d="M0 40L60 35C120 30 240 20 360 25C480 30 600 50 720 55C840 60 960 50 1080 40C1200 30 1320 20 1380 15L1440 10V80H0Z" fill="#7c3aed"/></svg>
</div>

<section class="py-5 vg-cta-section">
  <div class="container position-relative" style="z-index:2;">
    <div class="vg-cta-glass text-center" data-reveal="zoom-in">
      <h2 class="fw-bold text-white mb-3" style="font-size:clamp(1.5rem,3vw,2.5rem);"><?php echo sanitize($ctaData['title'] ?? 'Ready to Start Your Safety Career?'); ?></h2>
      <p class="mb-4 lead" style="color:rgba(255,255,255,0.8);"><?php echo sanitize($ctaData['subtitle'] ?? 'Join thousands of safety professionals who trust SafeCore Academy'); ?></p>
      <div class="d-flex justify-content-center gap-3 flex-wrap">
        <a href="<?php echo sanitize($ctaData['cta_primary_link'] ?? '/auth/register'); ?>" class="btn btn-warning btn-lg px-5 py-3 fw-bold rounded-pill shadow-lg">
          <i class="fas fa-rocket me-2"></i><?php echo sanitize($ctaData['cta_primary_text'] ?? 'Enroll Now'); ?>
        </a>
        <a href="<?php echo sanitize($ctaData['cta_secondary_link'] ?? '/courses'); ?>" class="btn btn-outline-light btn-lg px-5 py-3 rounded-pill">
          <i class="fas fa-book-open me-2"></i><?php echo sanitize($ctaData['cta_secondary_text'] ?? 'Browse Courses'); ?>
        </a>
      </div>
    </div>
  </div>
</section>

<div class="modal fade" id="certDocModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:20px;overflow:hidden;">
      <div class="modal-header border-0 text-white py-2" style="background:linear-gradient(135deg,#7c3aed,#ec4899);">
        <h6 class="modal-title mb-0" id="certDocTitle"><i class="fas fa-award me-2"></i>Certificate</h6>
        <div class="d-flex align-items-center gap-2">
          <a href="#" id="certDocDownload" download class="btn btn-sm btn-outline-light rounded-pill" title="Download"><i class="fas fa-download"></i></a>
          <a href="#" id="certDocOpen" target="_blank" class="btn btn-sm btn-outline-light rounded-pill" title="Open in new tab"><i class="fas fa-external-link-alt"></i></a>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
      </div>
      <div class="modal-body p-0" style="min-height:400px;background:#f5f5f5;">
        <div class="text-center py-5" id="certDocLoading"><div class="spinner-border" style="color:#7c3aed;" role="status"></div><p class="text-muted mt-2 mb-0">Loading document...</p></div>
        <div id="certDocPdfWrap" style="display:none;width:100%;height:70vh;"></div>
        <img id="certDocImage" src="" alt="" style="width:100%;display:none;">
      </div>
    </div>
  </div>
</div>
<script>
function certEsc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
function certSafeUrl(u){if(/^\/uploads\//.test(u))return u;return '#';}
document.querySelectorAll('.view-cert-btn').forEach(function(btn){btn.addEventListener('click',function(){var url=certSafeUrl(this.dataset.url);var title=this.dataset.title;var modal=new bootstrap.Modal(document.getElementById('certDocModal'));document.getElementById('certDocTitle').innerHTML='<i class="fas fa-award me-2"></i>'+certEsc(title);document.getElementById('certDocDownload').href=url;document.getElementById('certDocOpen').href=url;document.getElementById('certDocLoading').style.display='block';document.getElementById('certDocPdfWrap').style.display='none';document.getElementById('certDocPdfWrap').innerHTML='';document.getElementById('certDocImage').style.display='none';var ext=url.split('.').pop().toLowerCase().split('?')[0];if(ext==='pdf'){var isMobile=/Android|iPhone|iPad|iPod/i.test(navigator.userAgent);document.getElementById('certDocLoading').style.display='none';var wrap=document.getElementById('certDocPdfWrap');if(isMobile){wrap.style.display='flex';wrap.style.alignItems='center';wrap.style.justifyContent='center';wrap.style.height='auto';wrap.style.minHeight='300px';wrap.innerHTML='<div style="text-align:center;padding:40px 20px;"><i class="fas fa-file-pdf fa-4x mb-3" style="color:#e53935;"></i><h5 class="fw-semibold mb-2">'+certEsc(title)+'</h5><p class="text-muted mb-3">PDF cannot be previewed on mobile.</p><a href="'+certEsc(url)+'" target="_blank" class="btn btn-primary me-2"><i class="fas fa-external-link-alt me-1"></i>Open PDF</a><a href="'+certEsc(url)+'" download class="btn btn-outline-secondary"><i class="fas fa-download me-1"></i>Download</a></div>';}else{wrap.innerHTML='<object data="'+certEsc(url)+'" type="application/pdf" style="width:100%;height:70vh;"><p style="text-align:center;padding:40px;">Unable to display PDF. <a href="'+certEsc(url)+'" target="_blank">Open in new tab</a></p></object>';wrap.style.display='block';wrap.style.height='70vh';}}else{var img=document.getElementById('certDocImage');img.src=url;img.onload=function(){document.getElementById('certDocLoading').style.display='none';img.style.display='block';};}modal.show();});});
document.getElementById('certDocModal').addEventListener('hidden.bs.modal',function(){document.getElementById('certDocPdfWrap').innerHTML='';document.getElementById('certDocPdfWrap').style.display='none';document.getElementById('certDocImage').src='';document.getElementById('certDocImage').style.display='none';});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
