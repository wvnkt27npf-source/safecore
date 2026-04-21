<?php ob_start(); ?>

<style>
.mn-section { border-bottom: 1px solid #e2e8f0; padding: 5rem 0; }
.mn-section:last-of-type { border-bottom: none; }
.mn-hero { padding: 8rem 0 6rem; text-align: center; background: #fff; border-bottom: 1px solid #e2e8f0; }
.mn-hero h1 { font-family: Georgia, 'Times New Roman', serif; font-size: clamp(2.8rem, 6vw, 4.5rem); color: #1e293b; line-height: 1.1; font-weight: 700; margin-bottom: 1.5rem; }
.mn-hero .mn-subtitle { font-size: 1.15rem; color: #64748b; max-width: 600px; margin: 0 auto 1rem; line-height: 1.7; }
.mn-hero .mn-typewriter-wrap { font-size: 1.1rem; color: #475569; margin-bottom: 2rem; }
.mn-hero .mn-typewriter-wrap .mn-cursor { display: inline-block; border-right: 2px solid #475569; width: 2px; height: 1.2em; vertical-align: text-bottom; animation: sc-typewriter-cursor 1s step-end infinite; }
.mn-btn-outline { display: inline-block; padding: 0.75rem 2.5rem; border: 1px solid #1e293b; color: #1e293b; text-decoration: none; font-size: 0.9rem; letter-spacing: 0.05em; text-transform: uppercase; transition: background 0.2s, color 0.2s; }
.mn-btn-outline:hover { background: #1e293b; color: #fff; }
.mn-btn-filled { display: inline-block; padding: 0.75rem 2.5rem; background: #1e293b; color: #fff; text-decoration: none; font-size: 0.9rem; letter-spacing: 0.05em; text-transform: uppercase; border: 1px solid #1e293b; transition: background 0.2s, color 0.2s; }
.mn-btn-filled:hover { background: #0f172a; color: #fff; }
.mn-section-title { font-family: Georgia, 'Times New Roman', serif; font-size: 2rem; color: #1e293b; font-weight: 700; margin-bottom: 0.5rem; }
.mn-section-sub { color: #64748b; font-size: 0.95rem; }
.mn-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.15em; color: #94a3b8; margin-bottom: 0.5rem; }
.mn-stats-row { display: flex; justify-content: center; flex-wrap: wrap; gap: 3rem; }
.mn-stat-item { text-align: center; }
.mn-stat-item .mn-stat-num { font-family: Georgia, 'Times New Roman', serif; font-size: 3rem; color: #1e293b; font-weight: 700; line-height: 1; }
.mn-stat-item .mn-stat-label { font-size: 0.8rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.1em; margin-top: 0.5rem; }
.mn-program-item { border: 1px solid #e2e8f0; padding: 1.5rem 2rem; margin-bottom: -1px; display: flex; align-items: center; gap: 1.5rem; transition: background 0.2s; }
.mn-program-item:first-child { border-top-left-radius: 4px; border-top-right-radius: 4px; }
.mn-program-item:last-child { border-bottom-left-radius: 4px; border-bottom-right-radius: 4px; }
.mn-program-item:hover { background: #f8fafc; }
.mn-program-item .mn-prog-icon { width: 40px; height: 40px; border-radius: 50%; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; color: #475569; flex-shrink: 0; }
.mn-program-item h6 { margin: 0 0 0.25rem; color: #1e293b; font-weight: 600; }
.mn-program-item p { margin: 0; color: #64748b; font-size: 0.85rem; }
.mn-strength-item { padding: 2rem 0; border-bottom: 1px solid #e2e8f0; }
.mn-strength-item:last-child { border-bottom: none; }
.mn-strength-item h5 { color: #1e293b; font-weight: 600; margin-bottom: 0.5rem; }
.mn-strength-item p { color: #64748b; font-size: 0.9rem; margin: 0; }
.mn-strength-item i { color: #475569; }
.mn-step { text-align: center; padding: 1rem; }
.mn-step-num { width: 48px; height: 48px; border-radius: 50%; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem; font-family: Georgia, 'Times New Roman', serif; font-size: 1.1rem; color: #1e293b; font-weight: 700; }
.mn-step-label { font-size: 0.85rem; color: #475569; }
.mn-faculty-item { text-align: center; }
.mn-faculty-avatar { width: 80px; height: 80px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-family: Georgia, 'Times New Roman', serif; font-size: 1.3rem; color: #475569; font-weight: 700; border: 1px solid #e2e8f0; }
.mn-faculty-item h6 { color: #1e293b; font-weight: 600; margin-bottom: 0.25rem; }
.mn-faculty-item p { color: #94a3b8; font-size: 0.8rem; margin: 0; }
.mn-accred-item { text-align: center; padding: 1.5rem; border: 1px solid #e2e8f0; border-radius: 4px; }
.mn-accred-item i { color: #475569; margin-bottom: 0.75rem; }
.mn-accred-item h6 { color: #1e293b; font-weight: 600; font-size: 0.9rem; margin-bottom: 0.25rem; }
.mn-accred-item p { color: #94a3b8; font-size: 0.8rem; margin: 0; }
.mn-gallery-img { aspect-ratio: 1; overflow: hidden; border: 1px solid #e2e8f0; cursor: pointer; position: relative; }
.mn-gallery-img img { width: 100%; height: 100%; object-fit: cover; transition: opacity 0.2s; }
.mn-gallery-img:hover img { opacity: 0.85; }
.mn-cta { text-align: center; padding: 6rem 0; background: #fff; }
.mn-cta h2 { font-family: Georgia, 'Times New Roman', serif; font-size: 2rem; color: #1e293b; margin-bottom: 1rem; }
.mn-cta p { color: #64748b; margin-bottom: 2rem; font-size: 1rem; }
.mn-divider { width: 40px; height: 1px; background: #cbd5e1; margin: 0 auto 2rem; }
.mn-checklist { list-style: none; padding: 0; margin: 0 auto 2rem; display: inline-block; text-align: left; }
.mn-checklist li { padding: 0.3rem 0; color: #475569; font-size: 0.9rem; }
.mn-checklist li i { color: #94a3b8; margin-right: 0.5rem; }
@media (max-width: 767.98px) {
  .mn-hero { padding: 5rem 0 3rem; }
  .mn-hero h1 { font-size: clamp(2rem, 8vw, 2.8rem); }
  .mn-section { padding: 3rem 0; }
  .mn-stats-row { gap: 1.5rem; }
  .mn-stat-item .mn-stat-num { font-size: 2rem; }
  .mn-program-item { flex-direction: column; text-align: center; gap: 0.75rem; padding: 1.2rem; }
  .mn-cta { padding: 4rem 0; }
}
</style>

<?php
$typewriterTexts = $heroData['typewriter_texts'] ?? 'Professional Safety Training,Industrial Safety Experts,Certified & Recognized Programs,Your Career in Safety Starts Here';
$typewriterPipe = str_replace(',', '|', $typewriterTexts);
$heroChecklist = $heroData['checklist'] ?? ['Industrial Safety Training', 'Certified & Experienced Trainers', 'Practical + Site-Oriented Approach'];
?>
<section class="mn-hero" data-reveal="fade-up">
  <div class="container">
    <div class="mn-label"><?php echo sanitize($heroData['badge_text'] ?? '#1 Safety Academy'); ?></div>
    <h1><?php echo sanitize($heroData['title'] ?? 'SafeCore Safety Academy'); ?></h1>
    <div class="mn-typewriter-wrap">
      <span class="sc-typewriter" data-texts="<?php echo sanitize($typewriterPipe); ?>"></span><span class="mn-cursor"></span>
    </div>
    <p class="mn-subtitle"><?php echo sanitize($heroData['description'] ?? 'We are committed to developing safety skills, awareness, and compliance through practical, industry-focused training programs.'); ?></p>
    <ul class="mn-checklist">
      <?php foreach ($heroChecklist as $checkItem): ?>
      <li><i class="fas fa-check"></i> <?php echo sanitize($checkItem); ?></li>
      <?php endforeach; ?>
    </ul>
    <div class="d-flex justify-content-center gap-3 flex-wrap">
      <a href="<?php echo sanitize($heroData['cta_primary_link'] ?? '/auth/register'); ?>" class="mn-btn-filled"><?php echo sanitize($heroData['cta_primary_text'] ?? $lang->get('courses.enroll_now')); ?></a>
      <a href="<?php echo sanitize($heroData['cta_secondary_link'] ?? '/about'); ?>" class="mn-btn-outline"><?php echo sanitize($heroData['cta_secondary_text'] ?? 'Contact Us'); ?></a>
    </div>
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
<section class="mn-section" data-reveal="fade-up">
  <div class="container">
    <div class="mn-stats-row">
      <?php foreach ($heroStats as $hs): ?>
      <div class="mn-stat-item">
        <div class="mn-stat-num"><span class="sc-counter" data-target="<?php echo sanitize($hs['value']); ?>">0</span><?php echo sanitize($hs['suffix'] ?? '+'); ?></div>
        <div class="mn-stat-label"><?php echo sanitize($hs['label']); ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php $courses = $db->getAll('courses'); ?>
<section class="mn-section" data-reveal="fade-up">
  <div class="container">
    <div class="text-center mb-5">
      <div class="mn-label">Programs</div>
      <h2 class="mn-section-title">Our Training Programs</h2>
      <p class="mn-section-sub">Professional safety courses designed for industry needs</p>
    </div>
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <?php if (!empty($courses)): ?>
          <?php foreach ($courses as $course): if (($course['status'] ?? '') !== 'active') continue; ?>
          <div class="mn-program-item" data-reveal="fade-up">
            <div class="mn-prog-icon"><i class="fas fa-graduation-cap"></i></div>
            <div>
              <h6><?php echo sanitize($course['title'] ?? ''); ?></h6>
              <p><?php echo sanitize(mb_strimwidth($course['description'] ?? '', 0, 120, '...')); ?></p>
            </div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="mn-program-item" data-reveal="fade-up">
            <div class="mn-prog-icon"><i class="fas fa-user-graduate"></i></div>
            <div>
              <h6>Diploma in Industrial Safety Management</h6>
              <p>Comprehensive diploma covering all aspects of industrial safety management.</p>
            </div>
          </div>
          <div class="mn-program-item" data-reveal="fade-up">
            <div class="mn-prog-icon"><i class="fas fa-award"></i></div>
            <div>
              <h6>PG Diploma in Industrial Safety Management</h6>
              <p>Advanced postgraduate program for safety professionals.</p>
            </div>
          </div>
        <?php endif; ?>
        <div class="text-center mt-4">
          <a href="/courses" class="mn-btn-outline">View All Courses</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php
$strengthItems = $strengthsData['items'] ?? [
    ['icon' => 'fa-certificate', 'title' => 'Government Recognized Certifications', 'desc' => 'All certifications are recognized by government bodies and industry standards for maximum career value.'],
    ['icon' => 'fa-laptop-code', 'title' => 'Online & Offline Learning', 'desc' => 'Flexible learning modes — attend classes online from anywhere or join our campus for hands-on training.'],
    ['icon' => 'fa-chalkboard-teacher', 'title' => 'Expert Instructors', 'desc' => 'Learn from industry veterans with decades of real-world safety experience across industries.'],
    ['icon' => 'fa-hard-hat', 'title' => 'Practical + Site-Oriented Approach', 'desc' => 'Our training emphasizes practical application with real site scenarios and hands-on exercises.'],
    ['icon' => 'fa-briefcase', 'title' => 'Placement Support', 'desc' => 'Comprehensive career guidance, resume building, and placement assistance for all students.'],
    ['icon' => 'fa-indian-rupee-sign', 'title' => 'Affordable Fees', 'desc' => 'Quality education at competitive prices with flexible payment options and EMI facilities.'],
];
?>
<section class="mn-section" data-reveal="fade-up">
  <div class="container">
    <div class="text-center mb-4">
      <div class="mn-label"><?php echo sanitize($strengthsData['section_badge'] ?? 'Our Strengths'); ?></div>
      <h2 class="mn-section-title"><?php echo sanitize($strengthsData['section_title'] ?? $lang->get('home.why_choose_us')); ?></h2>
    </div>
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <?php foreach ($strengthItems as $item): ?>
        <div class="mn-strength-item" data-reveal="fade-up">
          <div class="d-flex align-items-start gap-3">
            <i class="fas <?php echo sanitize($item['icon']); ?> mt-1"></i>
            <div>
              <h5><?php echo sanitize($item['title']); ?></h5>
              <p><?php echo sanitize($item['desc']); ?></p>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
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
<section class="mn-section" data-reveal="fade-up">
  <div class="container">
    <div class="text-center mb-5">
      <div class="mn-label"><?php echo sanitize($approachData['section_badge'] ?? 'How It Works'); ?></div>
      <h2 class="mn-section-title"><?php echo sanitize($approachData['section_title'] ?? 'Our Approach'); ?></h2>
      <p class="mn-section-sub"><?php echo sanitize($approachData['section_subtitle'] ?? 'Your journey from enrollment to certification in 6 simple steps'); ?></p>
    </div>
    <div class="row g-3 justify-content-center">
      <?php foreach ($approachSteps as $step): ?>
      <div class="col-lg-2 col-md-4 col-6" data-reveal="fade-up">
        <div class="mn-step">
          <div class="mn-step-num"><?php echo sanitize($step['num']); ?></div>
          <div class="mn-step-label"><?php echo sanitize($step['label']); ?></div>
        </div>
      </div>
      <?php endforeach; ?>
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
<section class="mn-section" style="background: #f8fafc;" data-reveal="fade-up">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="mn-section-title"><?php echo sanitize($counterData['section_title'] ?? $lang->get('home.academic_excellence')); ?></h2>
    </div>
    <div class="mn-stats-row">
      <?php foreach ($counterItems as $stat): ?>
      <div class="mn-stat-item" data-reveal="fade-up">
        <div class="mn-stat-num"><span class="sc-counter" data-target="<?php echo sanitize($stat['value']); ?>">0</span><?php echo sanitize($stat['suffix'] ?? '+'); ?></div>
        <div class="mn-stat-label"><?php echo sanitize($stat['label']); ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php
$facultyMembers = $facultyData['members'] ?? [
    ['name' => 'Dr. Rajesh Kumar', 'role' => 'Director', 'initials' => 'RK'],
    ['name' => 'Prof. Anita Sharma', 'role' => 'Head - ' . $wingAcademicLabel . ' Wing', 'initials' => 'AS'],
    ['name' => 'Mr. Vikram Singh', 'role' => 'Head - ' . $wingVocationalLabel . ' Wing', 'initials' => 'VS'],
    ['name' => 'Dr. Priya Patel', 'role' => 'Head - R&D', 'initials' => 'PP'],
];
?>
<section class="mn-section" data-reveal="fade-up">
  <div class="container">
    <div class="text-center mb-5">
      <div class="mn-label"><?php echo sanitize($facultyData['section_badge'] ?? 'Meet Our Team'); ?></div>
      <h2 class="mn-section-title"><?php echo sanitize($facultyData['section_title'] ?? 'Our Faculty'); ?></h2>
    </div>
    <div class="row g-4 justify-content-center">
      <?php foreach ($facultyMembers as $member): ?>
      <div class="col-lg-3 col-md-6 col-6" data-reveal="fade-up">
        <div class="mn-faculty-item">
          <div class="mn-faculty-avatar"><?php echo sanitize($member['initials'] ?? ''); ?></div>
          <h6><?php echo sanitize($member['name']); ?></h6>
          <p><?php echo sanitize($member['role']); ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php
$accreditations = $db->getAll('accreditations');
usort($accreditations, function($a, $b) { return ($a['sort_order'] ?? 0) - ($b['sort_order'] ?? 0); });
$activeAccreds = array_filter($accreditations, function($a) { return ($a['is_active'] ?? 'true') === 'true'; });
if (!empty($activeAccreds)):
?>
<section class="mn-section" style="background: #f8fafc;" data-reveal="fade-up">
  <div class="container">
    <div class="text-center mb-5">
      <div class="mn-label">Trust & Quality</div>
      <h2 class="mn-section-title">Certifications &amp; Accreditations</h2>
    </div>
    <div class="row g-4 justify-content-center">
      <?php foreach ($activeAccreds as $acc): ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up">
        <div class="mn-accred-item h-100">
          <i class="fas <?php echo sanitize($acc['icon'] ?? 'fa-award'); ?> fa-2x"></i>
          <h6><?php echo sanitize($acc['title'] ?? ''); ?></h6>
          <p><?php echo sanitize($acc['description'] ?? ''); ?></p>
          <?php if (!empty($acc['document_url'])): ?>
            <button class="mn-btn-outline view-cert-btn" style="padding: 0.4rem 1rem; font-size: 0.75rem; margin-top: 0.5rem;" data-url="<?php echo sanitize($acc['document_url']); ?>" data-title="<?php echo sanitize($acc['title'] ?? ''); ?>">View Certificate</button>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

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
<section class="mn-section" data-reveal="fade-up">
  <div class="container">
    <div class="text-center mb-5">
      <div class="mn-label">Our Activities</div>
      <h2 class="mn-section-title">Site Visits & Offline Training</h2>
      <p class="mn-section-sub">Real-world industrial safety training and hands-on sessions</p>
    </div>
    <div class="row g-2">
      <?php foreach ($previewImages as $gIdx => $gImg): ?>
      <div class="col-6 col-md-3" data-reveal="fade-up">
        <div class="mn-gallery-img" onclick="openHomeLightbox(<?php echo $gIdx; ?>)">
          <img src="<?php echo sanitize($gImg); ?>" alt="Training Photo" loading="lazy">
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4">
      <a href="/gallery" class="mn-btn-outline">
        View All <?php echo count($galleryImages); ?> Photos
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

<style>
.gallery-lightbox { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.95); z-index: 99999; align-items: center; justify-content: center; }
.gallery-lightbox.active { display: flex; }
.lightbox-close { position: absolute; top: 20px; right: 20px; background: none; border: none; color: #fff; font-size: 28px; cursor: pointer; z-index: 10; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; border-radius: 50%; }
.lightbox-close:hover { background: rgba(255,255,255,0.15); }
.lightbox-nav { position: absolute; top: 50%; transform: translateY(-50%); background: rgba(255,255,255,0.1); border: none; color: #fff; font-size: 24px; cursor: pointer; z-index: 10; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; border-radius: 50%; }
.lightbox-nav:hover { background: rgba(255,255,255,0.25); }
.lightbox-prev { left: 20px; }
.lightbox-next { right: 20px; }
.lightbox-content { max-width: 90vw; max-height: 90vh; text-align: center; }
.lightbox-content img { max-width: 90vw; max-height: 85vh; object-fit: contain; border-radius: 4px; }
.lightbox-counter { color: rgba(255,255,255,0.7); margin-top: 12px; font-size: 14px; }
</style>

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

<section class="mn-cta" data-reveal="fade-up">
  <div class="container">
    <div class="mn-divider"></div>
    <h2><?php echo sanitize($ctaData['title'] ?? 'Ready to Start Your Safety Career?'); ?></h2>
    <p><?php echo sanitize($ctaData['subtitle'] ?? 'Join thousands of safety professionals who trust SafeCore Academy'); ?></p>
    <div class="d-flex justify-content-center gap-3 flex-wrap">
      <a href="<?php echo sanitize($ctaData['cta_primary_link'] ?? '/auth/register'); ?>" class="mn-btn-filled"><?php echo sanitize($ctaData['cta_primary_text'] ?? 'Enroll Now'); ?></a>
      <a href="<?php echo sanitize($ctaData['cta_secondary_link'] ?? '/courses'); ?>" class="mn-btn-outline"><?php echo sanitize($ctaData['cta_secondary_text'] ?? 'Browse Courses'); ?></a>
    </div>
  </div>
</section>

<div class="modal fade" id="certDocModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0">
      <div class="modal-header border-bottom py-2" style="border-color: #e2e8f0 !important;">
        <h6 class="modal-title mb-0" id="certDocTitle" style="color: #1e293b;"><i class="fas fa-award me-2"></i>Certificate</h6>
        <div class="d-flex align-items-center gap-2">
          <a href="#" id="certDocDownload" download class="mn-btn-outline" style="padding: 0.25rem 0.75rem; font-size: 0.75rem;"><i class="fas fa-download"></i></a>
          <a href="#" id="certDocOpen" target="_blank" class="mn-btn-outline" style="padding: 0.25rem 0.75rem; font-size: 0.75rem;" title="Open in new tab"><i class="fas fa-external-link-alt"></i></a>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
      </div>
      <div class="modal-body p-0" style="min-height: 400px; background: #f8fafc;">
        <div class="text-center py-5" id="certDocLoading">
          <div class="spinner-border" style="color: #475569;" role="status"></div>
          <p class="mt-2 mb-0" style="color: #64748b;">Loading document...</p>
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
