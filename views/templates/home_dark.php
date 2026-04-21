<?php ob_start(); ?>

<style>
.dk-hero {
  min-height: 100vh;
  display: flex;
  align-items: center;
  position: relative;
  overflow: hidden;
  background: #0a0a0a;
}
.dk-hero::before {
  content: '';
  position: absolute;
  inset: 0;
  background-image: radial-gradient(circle, rgba(6,182,212,0.15) 1px, transparent 1px);
  background-size: 30px 30px;
  opacity: 0.6;
}
.dk-hero::after {
  content: '';
  position: absolute;
  inset: 0;
  background: radial-gradient(ellipse 60% 50% at 30% 50%, rgba(6,182,212,0.08) 0%, transparent 70%),
              radial-gradient(ellipse 40% 40% at 80% 30%, rgba(16,185,129,0.06) 0%, transparent 60%);
}
.dk-neon-text { color: #06b6d4; }
.dk-neon-green { color: #10b981; }
.dk-section { background: #0a0a0a; }
.dk-section-alt { background: #111827; }
.dk-card {
  background: #1f2937;
  border: 1px solid rgba(6,182,212,0.1);
  border-radius: 16px;
  transition: all 0.4s ease;
}
.dk-card:hover {
  border-color: rgba(6,182,212,0.4);
  box-shadow: 0 0 20px rgba(6,182,212,0.15), 0 8px 32px rgba(0,0,0,0.4);
  transform: translateY(-6px);
}
.dk-badge {
  background: rgba(6,182,212,0.1);
  border: 1px solid rgba(6,182,212,0.3);
  color: #06b6d4;
  padding: 6px 16px;
  border-radius: 50px;
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 1px;
  display: inline-block;
}
.dk-title::after {
  content: '';
  display: block;
  width: 60px;
  height: 3px;
  background: linear-gradient(90deg, #06b6d4, #10b981);
  border-radius: 3px;
  margin: 12px auto 0;
}
.dk-stat-card {
  background: #1f2937;
  border: 1px solid rgba(6,182,212,0.1);
  border-radius: 16px;
  padding: 1.5rem 1rem;
  text-align: center;
  transition: all 0.4s ease;
}
.dk-stat-card:hover {
  border-color: rgba(6,182,212,0.4);
  box-shadow: 0 0 25px rgba(6,182,212,0.2);
  transform: translateY(-4px);
}
.dk-stat-num {
  font-size: 2.5rem;
  font-weight: 800;
  background: linear-gradient(135deg, #06b6d4, #10b981);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}
.dk-program-card {
  background: #1f2937;
  border: 1px solid rgba(6,182,212,0.08);
  border-left: 4px solid #06b6d4;
  border-radius: 16px;
  padding: 1.5rem;
  transition: all 0.4s ease;
}
.dk-program-card:hover {
  border-color: rgba(6,182,212,0.3);
  box-shadow: 0 0 20px rgba(6,182,212,0.15);
  transform: translateY(-4px);
}
.dk-program-card.green-accent { border-left-color: #10b981; }
.dk-program-card.green-accent:hover { box-shadow: 0 0 20px rgba(16,185,129,0.15); }
.dk-program-icon {
  width: 50px;
  height: 50px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(6,182,212,0.1);
  transition: all 0.3s ease;
}
.dk-program-card:hover .dk-program-icon { transform: scale(1.1); }
.dk-why-card {
  background: #1f2937;
  border: 1px solid rgba(6,182,212,0.08);
  border-radius: 20px;
  padding: 2rem;
  text-align: center;
  transition: all 0.4s ease;
}
.dk-why-card:hover {
  border-color: rgba(6,182,212,0.3);
  box-shadow: 0 0 25px rgba(6,182,212,0.12);
  transform: translateY(-8px);
}
.dk-why-icon {
  width: 70px;
  height: 70px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1rem;
  background: rgba(6,182,212,0.1);
  border: 1px solid rgba(6,182,212,0.2);
  transition: all 0.4s ease;
}
.dk-why-card:hover .dk-why-icon {
  box-shadow: 0 0 20px rgba(6,182,212,0.3);
  transform: scale(1.1);
}
.dk-step-num {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 0.8rem;
  background: linear-gradient(135deg, #06b6d4, #10b981);
  color: #fff;
  font-size: 1.2rem;
  box-shadow: 0 0 20px rgba(6,182,212,0.3);
  transition: all 0.4s ease;
}
.dk-step-card:hover .dk-step-num {
  transform: translateY(-6px) scale(1.1);
  box-shadow: 0 0 30px rgba(6,182,212,0.5);
}
.dk-step-label {
  background: #1f2937;
  border: 1px solid rgba(6,182,212,0.1);
  border-radius: 12px;
  padding: 0.8rem;
}
.dk-timeline-line {
  position: absolute;
  top: 50%;
  left: 5%;
  right: 5%;
  height: 3px;
  background: linear-gradient(90deg, rgba(6,182,212,0.1), rgba(16,185,129,0.3), rgba(6,182,212,0.1));
  border-radius: 3px;
  transform: translateY(-50%);
  z-index: 0;
}
.dk-faculty-card {
  background: #1f2937;
  border: 1px solid rgba(6,182,212,0.08);
  border-radius: 20px;
  padding: 2rem;
  text-align: center;
  transition: all 0.4s ease;
}
.dk-faculty-card:hover {
  border-color: rgba(6,182,212,0.3);
  box-shadow: 0 0 25px rgba(6,182,212,0.15);
  transform: translateY(-8px);
}
.dk-avatar {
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
  box-shadow: 0 0 0 3px #1f2937, 0 0 0 5px #06b6d4, 0 0 15px rgba(6,182,212,0.3);
  transition: all 0.4s ease;
}
.dk-faculty-card:hover .dk-avatar {
  box-shadow: 0 0 0 3px #1f2937, 0 0 0 5px #06b6d4, 0 0 30px rgba(6,182,212,0.5);
}
.dk-accred-card {
  background: #1f2937;
  border: 1px solid rgba(6,182,212,0.08);
  border-radius: 16px;
  padding: 1.5rem;
  text-align: center;
  transition: all 0.4s ease;
}
.dk-accred-card:hover {
  border-color: rgba(16,185,129,0.3);
  box-shadow: 0 0 20px rgba(16,185,129,0.15);
  transform: translateY(-6px);
}
.dk-accred-icon {
  width: 65px;
  height: 65px;
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1rem;
  background: rgba(16,185,129,0.1);
  border: 1px solid rgba(16,185,129,0.2);
}
.dk-gallery-item {
  border-radius: 12px;
  overflow: hidden;
  position: relative;
  aspect-ratio: 1;
  background: #1f2937;
  transition: all 0.4s ease;
  cursor: pointer;
}
.dk-gallery-item:hover {
  transform: translateY(-4px) scale(1.03);
  box-shadow: 0 0 20px rgba(6,182,212,0.2);
  z-index: 2;
}
.dk-gallery-item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.4s ease;
}
.dk-gallery-item:hover img { transform: scale(1.1); }
.dk-gallery-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, rgba(0,0,0,0.7), transparent 60%);
  opacity: 0;
  transition: opacity 0.3s ease;
  display: flex;
  align-items: flex-end;
  padding: 0.8rem;
}
.dk-gallery-item:hover .dk-gallery-overlay { opacity: 1; }
.dk-cta-section {
  background: #0a0a0a;
  position: relative;
  overflow: hidden;
}
.dk-cta-section::before {
  content: '';
  position: absolute;
  inset: 0;
  background-image: radial-gradient(circle, rgba(6,182,212,0.08) 1px, transparent 1px);
  background-size: 40px 40px;
}
.dk-cta-box {
  background: #1f2937;
  border: 1px solid rgba(6,182,212,0.15);
  border-radius: 24px;
  padding: 3rem;
  position: relative;
  z-index: 1;
}
.dk-btn-neon {
  background: transparent;
  border: 2px solid #06b6d4;
  color: #06b6d4;
  padding: 0.8rem 2.5rem;
  border-radius: 50px;
  font-weight: 600;
  transition: all 0.3s ease;
  text-decoration: none;
  display: inline-block;
}
.dk-btn-neon:hover {
  background: #06b6d4;
  color: #0a0a0a;
  box-shadow: 0 0 25px rgba(6,182,212,0.4);
}
.dk-btn-fill {
  background: linear-gradient(135deg, #06b6d4, #10b981);
  border: none;
  color: #fff;
  padding: 0.8rem 2.5rem;
  border-radius: 50px;
  font-weight: 600;
  transition: all 0.3s ease;
  text-decoration: none;
  display: inline-block;
}
.dk-btn-fill:hover {
  box-shadow: 0 0 25px rgba(6,182,212,0.4);
  transform: translateY(-2px);
  color: #fff;
}
.dk-social-link {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: rgba(6,182,212,0.1);
  color: #9ca3af;
  transition: all 0.3s ease;
  text-decoration: none;
  border: 1px solid transparent;
}
.dk-social-link:hover {
  background: rgba(6,182,212,0.2);
  color: #06b6d4;
  border-color: rgba(6,182,212,0.3);
  box-shadow: 0 0 10px rgba(6,182,212,0.2);
}
.dk-wave {
  position: absolute;
  bottom: 0;
  left: 0;
  width: 100%;
}
.dk-hero-stat {
  background: rgba(6,182,212,0.08);
  border: 1px solid rgba(6,182,212,0.15);
  border-radius: 12px;
  padding: 12px 10px;
  text-align: center;
}
.dk-tab-pill {
  background: rgba(6,182,212,0.08) !important;
  border: 1px solid rgba(6,182,212,0.2) !important;
  border-radius: 50px !important;
  color: #9ca3af !important;
  font-weight: 600 !important;
  transition: all 0.3s ease !important;
}
.dk-tab-pill.active, .dk-tab-pill:hover {
  background: linear-gradient(135deg, #06b6d4, #10b981) !important;
  color: #fff !important;
  border-color: transparent !important;
  box-shadow: 0 0 15px rgba(6,182,212,0.3) !important;
}
@media (max-width: 767.98px) {
  .dk-hero { min-height: auto; padding-top: 1rem; padding-bottom: 2rem; }
  .dk-hero .container { padding-top: 1rem !important; padding-bottom: 1rem !important; }
  .dk-hero h1 { font-size: clamp(1.8rem, 7vw, 2.5rem) !important; }
  .dk-stat-num { font-size: 1.6rem; }
  .dk-stat-card { padding: 1rem 0.6rem; }
  .dk-cta-box { padding: 1.5rem; border-radius: 16px; }
  .dk-why-card { padding: 1.2rem; }
  .dk-why-icon { width: 50px; height: 50px; }
  .dk-faculty-card { padding: 1.2rem; }
  .dk-avatar { width: 65px; height: 65px; font-size: 1.3rem; }
  .dk-step-num { width: 45px; height: 45px; font-size: 0.9rem; }
  .dk-timeline-line { display: none; }
  .dk-tab-pill { font-size: 0.75rem !important; padding: 0.35rem 0.8rem !important; }
  .dk-program-card { padding: 1rem !important; }
  .dk-btn-neon, .dk-btn-fill { padding: 0.6rem 1.5rem; font-size: 0.9rem; }
  section.py-5 { padding-top: 2rem !important; padding-bottom: 2rem !important; }
}
</style>

<section class="dk-hero">
  <div class="container position-relative py-5" style="z-index: 2;">
    <div class="row align-items-center">
      <div class="col-lg-7 text-white">
        <div class="dk-badge mb-4" data-reveal="fade-right" data-reveal-delay="100">
          <i class="fas fa-bolt me-2"></i><?php echo sanitize($heroData['badge_text'] ?? '#1 Safety Academy'); ?>
        </div>
        <h1 class="fw-bold mb-3" style="font-size: clamp(2.5rem, 5vw, 3.8rem); line-height: 1.1;" data-reveal="fade-up" data-reveal-delay="200">
          <?php echo sanitize($heroData['title'] ?? 'SafeCore Safety Academy'); ?>
        </h1>
        <?php
        $typewriterTexts = $heroData['typewriter_texts'] ?? 'Professional Safety Training,Industrial Safety Experts,Certified & Recognized Programs,Your Career in Safety Starts Here';
        $typewriterPipe = str_replace(',', '|', $typewriterTexts);
        ?>
        <h4 class="fw-light mb-3 dk-neon-text" data-reveal="fade-up" data-reveal-delay="300">
          <span class="sc-typewriter" data-texts="<?php echo sanitize($typewriterPipe); ?>"></span>
          <span class="d-inline-block" style="border-right: 2px solid #06b6d4; animation: sc-typewriter-cursor 1s step-end infinite; width: 2px; height: 1.2em; vertical-align: text-bottom;"></span>
        </h4>
        <p class="lead mb-4" style="color: #9ca3af; font-size: 1.1rem;" data-reveal="fade-up" data-reveal-delay="400"><?php echo sanitize($heroData['description'] ?? 'We are committed to developing safety skills, awareness, and compliance through practical, industry-focused training programs.'); ?></p>
        <?php $heroChecklist = $heroData['checklist'] ?? ['Industrial Safety Training', 'Certified & Experienced Trainers', 'Practical + Site-Oriented Approach']; ?>
        <ul class="list-unstyled mb-4" data-reveal="fade-up" data-reveal-delay="500">
          <?php foreach ($heroChecklist as $checkItem): ?>
          <li class="mb-2 text-white"><i class="fas fa-check-circle me-2 dk-neon-green"></i><?php echo sanitize($checkItem); ?></li>
          <?php endforeach; ?>
        </ul>
        <div class="d-flex flex-wrap gap-3 mb-5" data-reveal="fade-up" data-reveal-delay="600">
          <a href="<?php echo sanitize($heroData['cta_primary_link'] ?? '/auth/register'); ?>" class="dk-btn-fill btn-lg">
            <i class="fas fa-user-plus me-2"></i><?php echo sanitize($heroData['cta_primary_text'] ?? $lang->get('courses.enroll_now')); ?>
          </a>
          <a href="<?php echo sanitize($heroData['cta_secondary_link'] ?? '/about'); ?>" class="dk-btn-neon btn-lg">
            <i class="fas fa-envelope me-2"></i><?php echo sanitize($heroData['cta_secondary_text'] ?? 'Contact Us'); ?>
          </a>
        </div>
        <?php
        $heroStats = $statsData['items'] ?? [
            ['value' => '5000', 'suffix' => '+', 'label' => $lang->get('home.stats_students')],
            ['value' => '50', 'suffix' => '+', 'label' => $lang->get('home.stats_courses')],
            ['value' => '100', 'suffix' => '+', 'label' => 'Trainers'],
            ['value' => '15', 'suffix' => '+', 'label' => $lang->get('home.stats_years')],
        ];
        ?>
        <div class="row g-3" data-reveal="fade-up" data-reveal-delay="700">
          <?php foreach ($heroStats as $hs): ?>
          <div class="col-6 col-md-3">
            <div class="dk-hero-stat">
              <div class="fw-bold dk-neon-text fs-4 sc-counter" data-target="<?php echo sanitize($hs['value']); ?>">0</div>
              <small style="color: #6b7280;"><?php echo sanitize($hs['label']); ?></small>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="col-lg-5 d-none d-lg-block">
        <div class="position-relative" data-reveal="zoom-in" data-reveal-delay="400">
          <div style="border-radius: 20px; overflow: hidden; border: 2px solid rgba(6,182,212,0.3); box-shadow: 0 0 40px rgba(6,182,212,0.15); width: 400px; height: 400px; margin: 0 auto;">
            <img src="<?php echo sanitize($heroData['hero_image'] ?? '/assets/images/training_classroom.webp'); ?>" alt="Safety Training" class="w-100 h-100" loading="lazy" style="object-fit: cover;">
          </div>
          <?php
          $floatingBadges = $heroData['floating_badges'] ?? [
              ['icon' => 'fa-hard-hat', 'text' => 'ISO Certified', 'position' => 'top-right'],
              ['icon' => 'fa-award', 'text' => 'AICTE Approved', 'position' => 'bottom-left'],
          ];
          foreach ($floatingBadges as $fb):
            $pos = $fb['position'] ?? 'top-right';
            $pStyles = ['top-right' => 'top: -10px; right: -10px;', 'bottom-left' => 'bottom: 20px; left: -20px;', 'middle-right' => 'top: 45%; right: -30px;'];
          ?>
          <div class="position-absolute dk-badge" style="<?php echo $pStyles[$pos] ?? $pStyles['top-right']; ?> box-shadow: 0 0 15px rgba(6,182,212,0.2);">
            <i class="fas <?php echo sanitize($fb['icon'] ?? 'fa-star'); ?> me-1"></i><?php echo sanitize($fb['text'] ?? ''); ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
  <div class="dk-wave">
    <svg viewBox="0 0 1440 80" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M0 40L60 35C120 30 240 20 360 25C480 30 600 50 720 55C840 60 960 50 1080 40C1200 30 1320 20 1380 15L1440 10V80H0V40Z" fill="#111827"/>
    </svg>
  </div>
</section>

<section class="py-5 dk-section-alt">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="dk-badge mb-3">Explore Programs</span>
      <h2 class="fw-bold text-white dk-title">Our Training Programs</h2>
    </div>
    <ul class="nav nav-pills justify-content-center mb-4 gap-2" id="dkProgramTabs" role="tablist" data-reveal="fade-up" data-reveal-delay="200">
      <li class="nav-item" role="presentation">
        <button class="nav-link dk-tab-pill active px-4 py-2" id="dk-academic-tab" data-bs-toggle="pill" data-bs-target="#dkAcademicPane" type="button" role="tab">
          <i class="fas fa-graduation-cap me-2"></i><?php echo sanitize($wingAcademicLabel); ?> Wing
        </button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link dk-tab-pill px-4 py-2" id="dk-vocational-tab" data-bs-toggle="pill" data-bs-target="#dkVocationalPane" type="button" role="tab">
          <i class="fas fa-tools me-2"></i><?php echo sanitize($wingVocationalLabel); ?> Wing
        </button>
      </li>
    </ul>
    <?php $courses = $db->getAll('courses'); ?>
    <div class="tab-content" id="dkProgramTabsContent">
      <div class="tab-pane fade show active" id="dkAcademicPane" role="tabpanel">
        <div class="row g-4 justify-content-center">
          <div class="col-lg-5 col-md-6" data-reveal="fade-up" data-reveal-delay="100">
            <div class="dk-program-card h-100">
              <div class="d-flex align-items-center gap-3 mb-3">
                <div class="dk-program-icon"><i class="fas fa-user-graduate fa-lg dk-neon-text"></i></div>
                <h5 class="fw-semibold mb-0 text-white">Diploma in Industrial Safety Management</h5>
              </div>
              <p class="small mb-3" style="color: #9ca3af;">Comprehensive diploma program covering all aspects of industrial safety management with practical training.</p>
              <div class="d-flex gap-2 mb-3">
                <span class="badge" style="background: rgba(16,185,129,0.15); color: #10b981;"><i class="fas fa-laptop me-1"></i>Online</span>
                <span class="badge" style="background: rgba(6,182,212,0.15); color: #06b6d4;"><i class="fas fa-building me-1"></i>Offline</span>
              </div>
              <a href="/courses" class="dk-btn-neon" style="padding: 0.4rem 1.2rem; font-size: 0.85rem;">View Details <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
          </div>
          <div class="col-lg-5 col-md-6" data-reveal="fade-up" data-reveal-delay="200">
            <div class="dk-program-card green-accent h-100">
              <div class="d-flex align-items-center gap-3 mb-3">
                <div class="dk-program-icon" style="background: rgba(16,185,129,0.1);"><i class="fas fa-award fa-lg dk-neon-green"></i></div>
                <h5 class="fw-semibold mb-0 text-white">PG Diploma in Industrial Safety Management</h5>
              </div>
              <p class="small mb-3" style="color: #9ca3af;">Advanced postgraduate program for safety professionals seeking to enhance their expertise.</p>
              <div class="d-flex gap-2 mb-3">
                <span class="badge" style="background: rgba(16,185,129,0.15); color: #10b981;"><i class="fas fa-laptop me-1"></i>Online</span>
                <span class="badge" style="background: rgba(6,182,212,0.15); color: #06b6d4;"><i class="fas fa-building me-1"></i>Offline</span>
              </div>
              <a href="/courses" class="dk-btn-neon" style="padding: 0.4rem 1.2rem; font-size: 0.85rem;">View Details <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
          </div>
        </div>
      </div>
      <div class="tab-pane fade" id="dkVocationalPane" role="tabpanel">
        <div class="row g-4">
          <?php
          $vocational = [
            ['icon' => 'fa-link', 'title' => 'Rigger', 'desc' => 'Learn safe rigging practices, load calculations, and equipment inspection.'],
            ['icon' => 'fa-user-tie', 'title' => 'Rigging Supervisor', 'desc' => 'Supervisory skills for managing rigging operations and team safety.'],
            ['icon' => 'fa-layer-group', 'title' => 'Scaffolder', 'desc' => 'Foundation course on scaffolding erection, dismantling, and safety.'],
            ['icon' => 'fa-search', 'title' => 'Scaffolding Inspector', 'desc' => 'Inspection techniques, standards compliance, and documentation.'],
            ['icon' => 'fa-fire-extinguisher', 'title' => 'Fire Fighting', 'desc' => 'Fire prevention, detection, suppression, and emergency response.'],
            ['icon' => 'fa-flask', 'title' => 'Chemical Handling', 'desc' => 'Safe handling, storage, and disposal of hazardous chemicals.'],
          ];
          $delay = 100;
          foreach ($vocational as $idx => $course):
          ?>
          <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
            <div class="dk-program-card <?php echo $idx % 2 ? 'green-accent' : ''; ?> h-100">
              <div class="dk-program-icon mb-3" style="background: rgba(<?php echo $idx % 2 ? '16,185,129' : '6,182,212'; ?>,0.1);">
                <i class="fas <?php echo $course['icon']; ?> fa-lg" style="color: <?php echo $idx % 2 ? '#10b981' : '#06b6d4'; ?>;"></i>
              </div>
              <h6 class="fw-semibold text-white"><?php echo sanitize($course['title']); ?></h6>
              <p class="small mb-3" style="color: #9ca3af;"><?php echo sanitize($course['desc']); ?></p>
              <a href="/courses" class="dk-btn-neon" style="padding: 0.35rem 1rem; font-size: 0.8rem;">View Details <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
          </div>
          <?php $delay += 100; endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="py-5 dk-section">
  <div class="container">
    <?php
    $strengthItems = $strengthsData['items'] ?? [
        ['icon' => 'fa-certificate', 'title' => 'Government Recognized Certifications', 'desc' => 'All certifications are recognized by government bodies and industry standards.'],
        ['icon' => 'fa-laptop-code', 'title' => 'Online & Offline Learning', 'desc' => 'Flexible learning modes — attend classes online or join our campus.'],
        ['icon' => 'fa-chalkboard-teacher', 'title' => 'Expert Instructors', 'desc' => 'Learn from industry veterans with decades of real-world safety experience.'],
        ['icon' => 'fa-hard-hat', 'title' => 'Practical + Site-Oriented', 'desc' => 'Training emphasizes practical application with real site scenarios.'],
        ['icon' => 'fa-briefcase', 'title' => 'Placement Support', 'desc' => 'Comprehensive career guidance, resume building, and placement assistance.'],
        ['icon' => 'fa-indian-rupee-sign', 'title' => 'Affordable Fees', 'desc' => 'Quality education at competitive prices with flexible payment options.'],
    ];
    ?>
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="dk-badge mb-3"><?php echo sanitize($strengthsData['section_badge'] ?? 'Our Strengths'); ?></span>
      <h2 class="fw-bold text-white dk-title"><?php echo sanitize($strengthsData['section_title'] ?? $lang->get('home.why_choose_us')); ?></h2>
    </div>
    <div class="row g-4">
      <?php $delay = 100; foreach ($strengthItems as $idx => $item): $isGreen = $idx % 2; ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="dk-why-card h-100">
          <div class="dk-why-icon" style="background: rgba(<?php echo $isGreen ? '16,185,129' : '6,182,212'; ?>,0.1); border-color: rgba(<?php echo $isGreen ? '16,185,129' : '6,182,212'; ?>,0.2);">
            <i class="fas <?php echo sanitize($item['icon']); ?> fa-2x" style="color: <?php echo $isGreen ? '#10b981' : '#06b6d4'; ?>;"></i>
          </div>
          <h5 class="fw-semibold mb-2 text-white"><?php echo sanitize($item['title']); ?></h5>
          <p class="small mb-0" style="color: #9ca3af;"><?php echo sanitize($item['desc']); ?></p>
        </div>
      </div>
      <?php $delay += 100; endforeach; ?>
    </div>
  </div>
</section>

<section class="py-5 dk-section-alt">
  <div class="container">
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
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="dk-badge mb-3"><?php echo sanitize($approachData['section_badge'] ?? 'How It Works'); ?></span>
      <h2 class="fw-bold text-white dk-title"><?php echo sanitize($approachData['section_title'] ?? 'Our Approach'); ?></h2>
      <p class="mt-3" style="color: #9ca3af;"><?php echo sanitize($approachData['section_subtitle'] ?? 'Your journey from enrollment to certification in 6 simple steps'); ?></p>
    </div>
    <div class="position-relative">
      <div class="dk-timeline-line d-none d-md-block"></div>
      <div class="row g-4 justify-content-center">
        <?php $delay = 100; foreach ($approachSteps as $step): ?>
        <div class="col-lg-2 col-md-4 col-6" data-reveal="zoom-in" data-reveal-delay="<?php echo $delay; ?>">
          <div class="dk-step-card text-center" style="position: relative; z-index: 1;">
            <div class="dk-step-num"><i class="fas <?php echo sanitize($step['icon']); ?>"></i></div>
            <div class="dk-step-label">
              <span class="badge rounded-pill mb-2" style="background: linear-gradient(135deg, #06b6d4, #10b981); color: #fff;">Step <?php echo sanitize($step['num']); ?></span>
              <h6 class="fw-semibold mb-0 text-white" style="font-size: 0.8rem;"><?php echo sanitize($step['label']); ?></h6>
            </div>
          </div>
        </div>
        <?php $delay += 100; endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="py-5 dk-section">
  <div class="container">
    <?php
    $counterItems = $counterData['items'] ?? [
        ['icon' => 'fa-user-graduate', 'value' => '5000', 'suffix' => '+', 'label' => $lang->get('home.stats_students')],
        ['icon' => 'fa-book', 'value' => '50', 'suffix' => '+', 'label' => $lang->get('home.stats_courses')],
        ['icon' => 'fa-chalkboard-teacher', 'value' => '100', 'suffix' => '+', 'label' => 'Trainers'],
        ['icon' => 'fa-award', 'value' => '15', 'suffix' => '+', 'label' => $lang->get('home.stats_years')],
    ];
    ?>
    <div class="text-center mb-5" data-reveal="fade-up">
      <h2 class="fw-bold text-white dk-title"><?php echo sanitize($counterData['section_title'] ?? $lang->get('home.academic_excellence')); ?></h2>
    </div>
    <div class="row g-4 text-center">
      <?php $delay = 100; foreach ($counterItems as $stat): ?>
      <div class="col-lg-3 col-md-6 col-6" data-reveal="zoom-in" data-reveal-delay="<?php echo $delay; ?>">
        <div class="dk-stat-card">
          <i class="fas <?php echo sanitize($stat['icon']); ?> fa-3x mb-3" style="color: #06b6d4;"></i>
          <div class="dk-stat-num"><span class="sc-counter" data-target="<?php echo sanitize($stat['value']); ?>">0</span><span style="font-size: 1.5rem;"><?php echo sanitize($stat['suffix'] ?? '+'); ?></span></div>
          <p class="mt-2 mb-0" style="color: #6b7280;"><?php echo sanitize($stat['label']); ?></p>
        </div>
      </div>
      <?php $delay += 150; endforeach; ?>
    </div>
  </div>
</section>

<section class="py-5 dk-section-alt">
  <div class="container">
    <?php
    $defaultBgs = ['linear-gradient(135deg, #06b6d4, #0891b2)', 'linear-gradient(135deg, #10b981, #059669)', 'linear-gradient(135deg, #8b5cf6, #7c3aed)', 'linear-gradient(135deg, #f59e0b, #d97706)'];
    $facultyMembers = $facultyData['members'] ?? [
        ['name' => 'Dr. Rajesh Kumar', 'role' => 'Director', 'initials' => 'RK'],
        ['name' => 'Prof. Anita Sharma', 'role' => 'Head - ' . $wingAcademicLabel . ' Wing', 'initials' => 'AS'],
        ['name' => 'Mr. Vikram Singh', 'role' => 'Head - ' . $wingVocationalLabel . ' Wing', 'initials' => 'VS'],
        ['name' => 'Dr. Priya Patel', 'role' => 'Head - R&D', 'initials' => 'PP'],
    ];
    ?>
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="dk-badge mb-3"><?php echo sanitize($facultyData['section_badge'] ?? 'Meet Our Team'); ?></span>
      <h2 class="fw-bold text-white dk-title"><?php echo sanitize($facultyData['section_title'] ?? 'Our Faculty'); ?></h2>
    </div>
    <div class="row g-4 justify-content-center">
      <?php $delay = 100; foreach ($facultyMembers as $idx => $member): $bg = $member['bg'] ?? ($defaultBgs[$idx % count($defaultBgs)]); ?>
      <div class="col-lg-3 col-md-6" data-reveal="flip-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="dk-faculty-card h-100">
          <div class="dk-avatar" style="background: <?php echo $bg; ?>;"><?php echo sanitize($member['initials'] ?? ''); ?></div>
          <h5 class="fw-semibold mb-1 text-white"><?php echo sanitize($member['name']); ?></h5>
          <p class="small mb-3" style="color: #9ca3af;"><?php echo sanitize($member['role']); ?></p>
          <div class="d-flex justify-content-center gap-2">
            <a href="#" class="dk-social-link"><i class="fab fa-linkedin"></i></a>
            <a href="#" class="dk-social-link"><i class="fas fa-envelope"></i></a>
          </div>
        </div>
      </div>
      <?php $delay += 150; endforeach; ?>
    </div>
  </div>
</section>

<section class="py-5 dk-section">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="dk-badge mb-3">Trust & Quality</span>
      <h2 class="fw-bold text-white dk-title">Certifications &amp; Accreditations</h2>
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
        <div class="dk-accred-card h-100">
          <div class="dk-accred-icon">
            <i class="fas <?php echo sanitize($acc['icon'] ?? 'fa-award'); ?> fa-2x" style="color: #10b981;"></i>
          </div>
          <h5 class="fw-semibold text-white"><?php echo sanitize($acc['title'] ?? ''); ?></h5>
          <p class="small mb-2" style="color: #9ca3af;"><?php echo sanitize($acc['description'] ?? ''); ?></p>
          <?php if (!empty($acc['document_url'])): ?>
            <button class="btn btn-sm mt-1 view-cert-btn" style="border: 1px solid rgba(6,182,212,0.3); color: #06b6d4;" data-url="<?php echo sanitize($acc['document_url']); ?>" data-title="<?php echo sanitize($acc['title'] ?? ''); ?>">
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
<section class="py-5 dk-section-alt">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="dk-badge mb-3">Our Activities</span>
      <h2 class="fw-bold text-white dk-title">Site Visits & Offline Training</h2>
      <p class="mt-2" style="color: #9ca3af;">Real-world industrial safety training and hands-on site visit sessions</p>
    </div>
    <div class="row g-3">
      <?php $gDelay = 100; foreach ($previewImages as $gIdx => $gImg): ?>
      <div class="col-6 col-md-3" data-reveal="fade-up" data-reveal-delay="<?php echo $gDelay; ?>">
        <div class="dk-gallery-item" onclick="openHomeLightbox(<?php echo $gIdx; ?>)">
          <img src="<?php echo sanitize($gImg); ?>" alt="Training Photo" loading="lazy">
          <div class="dk-gallery-overlay">
            <span class="text-white fw-semibold small"><i class="fas fa-expand me-1"></i>View</span>
          </div>
        </div>
      </div>
      <?php $gDelay += 50; endforeach; ?>
    </div>
    <div class="text-center mt-4" data-reveal="fade-up">
      <a href="/gallery" class="dk-btn-fill">
        <i class="fas fa-images me-2"></i>View <?php echo count($galleryImages) > 8 ? 'All ' . count($galleryImages) . ' Photos' : 'Full Gallery'; ?>
      </a>
    </div>
  </div>
</section>

<div class="gallery-lightbox" id="homeLightbox" onclick="closeHomeLightbox(event)" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.95);z-index:99999;align-items:center;justify-content:center;">
  <button style="position:absolute;top:20px;right:20px;background:none;border:none;color:#fff;font-size:28px;cursor:pointer;z-index:10;width:50px;height:50px;display:flex;align-items:center;justify-content:center;border-radius:50%;" onclick="closeHomeLightbox(event)"><i class="fas fa-times"></i></button>
  <button style="position:absolute;top:50%;left:20px;transform:translateY(-50%);background:rgba(6,182,212,0.2);border:1px solid rgba(6,182,212,0.3);color:#06b6d4;font-size:24px;cursor:pointer;z-index:10;width:50px;height:50px;display:flex;align-items:center;justify-content:center;border-radius:50%;" onclick="event.stopPropagation();navHomeLightbox(-1)"><i class="fas fa-chevron-left"></i></button>
  <button style="position:absolute;top:50%;right:20px;transform:translateY(-50%);background:rgba(6,182,212,0.2);border:1px solid rgba(6,182,212,0.3);color:#06b6d4;font-size:24px;cursor:pointer;z-index:10;width:50px;height:50px;display:flex;align-items:center;justify-content:center;border-radius:50%;" onclick="event.stopPropagation();navHomeLightbox(1)"><i class="fas fa-chevron-right"></i></button>
  <div style="max-width:90vw;max-height:90vh;text-align:center;" onclick="event.stopPropagation()">
    <img id="homeLightboxImg" src="" alt="Gallery Photo" style="max-width:90vw;max-height:85vh;object-fit:contain;border-radius:8px;box-shadow:0 0 30px rgba(6,182,212,0.2);">
    <div id="homeLightboxCounter" style="color:rgba(255,255,255,0.6);margin-top:12px;font-size:14px;"></div>
  </div>
</div>
<script>
var homeGalleryImages = <?php echo json_encode(array_values($previewImages)); ?>;
var homeCurrentIndex = 0;
function openHomeLightbox(idx) {
  homeCurrentIndex = idx;
  var lb = document.getElementById('homeLightbox');
  document.getElementById('homeLightboxImg').src = homeGalleryImages[idx];
  document.getElementById('homeLightboxCounter').textContent = (idx + 1) + ' / ' + homeGalleryImages.length;
  lb.style.display = 'flex';
  document.body.style.overflow = 'hidden';
}
function closeHomeLightbox(e) {
  if (e) e.stopPropagation();
  document.getElementById('homeLightbox').style.display = 'none';
  document.body.style.overflow = '';
}
function navHomeLightbox(dir) {
  homeCurrentIndex = (homeCurrentIndex + dir + homeGalleryImages.length) % homeGalleryImages.length;
  document.getElementById('homeLightboxImg').src = homeGalleryImages[homeCurrentIndex];
  document.getElementById('homeLightboxCounter').textContent = (homeCurrentIndex + 1) + ' / ' + homeGalleryImages.length;
}
document.addEventListener('keydown', function(e) {
  if (document.getElementById('homeLightbox').style.display !== 'flex') return;
  if (e.key === 'Escape') closeHomeLightbox(e);
  if (e.key === 'ArrowLeft') navHomeLightbox(-1);
  if (e.key === 'ArrowRight') navHomeLightbox(1);
});
</script>
<?php endif; ?>

<section class="py-5 dk-cta-section">
  <div class="container position-relative" style="z-index: 2;">
    <div class="dk-cta-box text-center" data-reveal="zoom-in">
      <h2 class="fw-bold text-white mb-3" style="font-size: clamp(1.5rem, 3vw, 2.5rem);"><?php echo sanitize($ctaData['title'] ?? 'Ready to Start Your Safety Career?'); ?></h2>
      <p class="lead mb-4" style="color: #9ca3af;"><?php echo sanitize($ctaData['subtitle'] ?? 'Join thousands of safety professionals who trust SafeCore Academy'); ?></p>
      <div class="d-flex justify-content-center gap-3 flex-wrap">
        <a href="<?php echo sanitize($ctaData['cta_primary_link'] ?? '/auth/register'); ?>" class="dk-btn-fill btn-lg">
          <i class="fas fa-rocket me-2"></i><?php echo sanitize($ctaData['cta_primary_text'] ?? 'Enroll Now'); ?>
        </a>
        <a href="<?php echo sanitize($ctaData['cta_secondary_link'] ?? '/courses'); ?>" class="dk-btn-neon btn-lg">
          <i class="fas fa-book-open me-2"></i><?php echo sanitize($ctaData['cta_secondary_text'] ?? 'Browse Courses'); ?>
        </a>
      </div>
    </div>
  </div>
</section>

<div class="modal fade" id="certDocModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0" style="background: #1f2937; box-shadow: 0 0 30px rgba(6,182,212,0.15);">
      <div class="modal-header border-0 py-2" style="background: linear-gradient(135deg, #06b6d4, #10b981);">
        <h6 class="modal-title mb-0 text-white" id="certDocTitle"><i class="fas fa-award me-2"></i>Certificate</h6>
        <div class="d-flex align-items-center gap-2">
          <a href="#" id="certDocDownload" download class="btn btn-sm btn-outline-light" title="Download"><i class="fas fa-download"></i></a>
          <a href="#" id="certDocOpen" target="_blank" class="btn btn-sm btn-outline-light" title="Open in new tab"><i class="fas fa-external-link-alt"></i></a>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
      </div>
      <div class="modal-body p-0" style="min-height: 400px; background: #111827;">
        <div class="text-center py-5" id="certDocLoading">
          <div class="spinner-border" style="color: #06b6d4;" role="status"></div>
          <p class="mt-2 mb-0" style="color: #9ca3af;">Loading document...</p>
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
      document.getElementById('certDocLoading').style.display = 'none';
      var wrap = document.getElementById('certDocPdfWrap');
      if (isMobile) {
        wrap.style.display = 'flex'; wrap.style.alignItems = 'center'; wrap.style.justifyContent = 'center'; wrap.style.height = 'auto'; wrap.style.minHeight = '300px';
        wrap.innerHTML = '<div style="text-align:center;padding:40px 20px;"><i class="fas fa-file-pdf fa-4x mb-3" style="color:#e53935;"></i><h5 class="fw-semibold mb-2">' + certEsc(title) + '</h5><p class="text-muted mb-3">PDF cannot be previewed on mobile.</p><a href="' + certEsc(url) + '" target="_blank" class="btn btn-primary me-2"><i class="fas fa-external-link-alt me-1"></i>Open PDF</a><a href="' + certEsc(url) + '" download class="btn btn-outline-secondary"><i class="fas fa-download me-1"></i>Download</a></div>';
      } else {
        wrap.innerHTML = '<object data="' + certEsc(url) + '" type="application/pdf" style="width:100%;height:70vh;"><p style="text-align:center;padding:40px;">Unable to display PDF. <a href="' + certEsc(url) + '" target="_blank">Open in new tab</a></p></object>';
        wrap.style.display = 'block'; wrap.style.height = '70vh';
      }
    } else {
      var img = document.getElementById('certDocImage');
      img.src = url;
      img.onload = function() { document.getElementById('certDocLoading').style.display = 'none'; img.style.display = 'block'; };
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
