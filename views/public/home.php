<?php
global $lang, $db, $homepageTemplate, $wingAcademicLabel, $wingVocationalLabel;
$pageTitle = $lang->get('nav.home');

$_homeContent = $db->where('page_content', 'page', 'home');
$_homeData = [];
foreach ($_homeContent as $_hc) {
    $_homeData[$_hc['section']] = json_decode($_hc['content'], true);
}

$heroData = $_homeData['hero'] ?? [];
$statsData = $_homeData['stats'] ?? [];
$strengthsData = $_homeData['strengths'] ?? [];
$approachData = $_homeData['approach'] ?? [];
$counterData = $_homeData['counter'] ?? [];
$facultyData = $_homeData['faculty'] ?? [];
$ctaData = $_homeData['cta'] ?? [];

$_approvedReviews = array_filter($db->getAll('reviews'), fn($r) => ($r['status'] ?? '') === 'approved');
$_approvedReviews = array_values($_approvedReviews);
rsort($_approvedReviews);
$_testimonialProfiles = [];
if (!empty($_approvedReviews)) {
    $_allProfiles = $db->getAll('profiles');
    foreach ($_allProfiles as $_tp) { $_testimonialProfiles[$_tp['user_id'] ?? ''] = $_tp; }
}
$_testimonialCourses = [];
$_allCourses = $db->getAll('courses');
foreach ($_allCourses as $_tc) { $_testimonialCourses[$_tc['id'] ?? ''] = $_tc['title'] ?? ''; }
$_testimonials = [];
foreach (array_slice($_approvedReviews, 0, 6) as $_tr) {
    $_tProfile = $_testimonialProfiles[$_tr['user_id'] ?? ''] ?? [];
    $_testimonials[] = [
        'name'         => $_tProfile['name'] ?? 'Student',
        'avatar_url'   => $_tProfile['avatar_url'] ?? '',
        'rating'       => (int)($_tr['rating'] ?? 5),
        'review_text'  => $_tr['review_text'] ?? '',
        'course_title' => $_testimonialCourses[$_tr['course_id'] ?? ''] ?? '',
        'created_at'   => $_tr['created_at'] ?? '',
    ];
}

$_tplMap = [
    'corporate' => 'home_corporate.php',
    'gradient' => 'home_gradient.php',
    'minimal' => 'home_minimal.php',
    'dark' => 'home_dark.php',
    'premium' => 'home_premium.php',
];
$_tpl = $homepageTemplate ?? 'classic';
if (isset($_tplMap[$_tpl])) {
    $tplFile = BASE_PATH . '/views/templates/' . $_tplMap[$_tpl];
    if (file_exists($tplFile)) {
        include $tplFile;
        return;
    }
}

ob_start();
?>

<style>
.gh-hero {
  min-height: 100vh;
  display: flex;
  align-items: center;
  position: relative;
  overflow: hidden;
  background: linear-gradient(135deg, #0a0e27 0%, #1a1a4e 25%, #0d1b3e 50%, #120f30 75%, #0a0e27 100%);
}
.gh-hero::before {
  content: '';
  position: absolute;
  inset: 0;
  background:
    radial-gradient(ellipse 80% 50% at 20% 40%, rgba(var(--sc-primary-rgb), 0.3) 0%, transparent 60%),
    radial-gradient(ellipse 60% 40% at 80% 30%, rgba(var(--sc-accent-rgb), 0.15) 0%, transparent 50%),
    radial-gradient(ellipse 50% 50% at 50% 80%, rgba(99, 102, 241, 0.2) 0%, transparent 50%);
  animation: gh-mesh 8s ease-in-out infinite alternate;
}
@keyframes gh-mesh {
  0% { opacity: 1; transform: scale(1); }
  100% { opacity: 0.7; transform: scale(1.05); }
}
.gh-particles {
  position: absolute;
  inset: 0;
  background-image: radial-gradient(circle, rgba(255,255,255,0.12) 1px, transparent 1px);
  background-size: 40px 40px;
  animation: gh-particle-drift 20s linear infinite;
}
@keyframes gh-particle-drift {
  0% { transform: translate(0, 0); }
  100% { transform: translate(40px, 40px); }
}
.gh-geo {
  position: absolute;
  border-radius: 50%;
  border: 1px solid rgba(255,255,255,0.08);
  animation: gh-float 6s ease-in-out infinite;
}
.gh-geo-1 { width: 300px; height: 300px; top: -80px; right: -60px; animation-delay: 0s; }
.gh-geo-2 { width: 200px; height: 200px; bottom: 10%; left: -50px; animation-delay: 2s; border-color: rgba(var(--sc-accent-rgb), 0.12); }
.gh-geo-3 { width: 120px; height: 120px; top: 30%; right: 20%; animation-delay: 4s; }
.gh-hex {
  position: absolute;
  width: 80px;
  height: 80px;
  background: rgba(255,255,255,0.03);
  clip-path: polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%);
  animation: gh-float 8s ease-in-out infinite;
}
.gh-hex-1 { top: 15%; left: 8%; animation-delay: 1s; }
.gh-hex-2 { bottom: 25%; right: 10%; animation-delay: 3s; width: 60px; height: 60px; }
@keyframes gh-float {
  0%, 100% { transform: translateY(0) rotate(0deg); }
  50% { transform: translateY(-20px) rotate(5deg); }
}
.gh-glass {
  background: rgba(255, 255, 255, 0.07);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 16px;
}
.gh-glass-card {
  background: rgba(255, 255, 255, 0.06);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 20px;
  transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}
.gh-glass-card:hover {
  background: rgba(255, 255, 255, 0.1);
  border-color: rgba(255, 255, 255, 0.2);
  transform: translateY(-8px);
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}
.gh-gradient-text {
  background: linear-gradient(135deg, #fff 0%, #a5b4fc 50%, var(--sc-accent) 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}
.gh-badge-float {
  background: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border: 1px solid rgba(255, 255, 255, 0.15);
  border-radius: 16px;
  padding: 14px 20px;
  color: #fff;
  animation: gh-badge-bob 3s ease-in-out infinite;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
}
@keyframes gh-badge-bob {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-8px); }
}
.gh-hero-img-wrap {
  perspective: 1000px;
}
.gh-hero-img-inner {
  border-radius: 24px;
  overflow: hidden;
  border: 2px solid rgba(255, 255, 255, 0.1);
  box-shadow: 0 25px 80px rgba(0, 0, 0, 0.4), 0 0 40px rgba(var(--sc-accent-rgb), 0.1);
  transition: transform 0.5s cubic-bezier(0.16, 1, 0.3, 1);
  transform: rotateY(-5deg) rotateX(3deg);
}
.gh-hero-img-wrap:hover .gh-hero-img-inner {
  transform: rotateY(0deg) rotateX(0deg) scale(1.02);
}
.gh-stat-glass {
  background: rgba(255, 255, 255, 0.06);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 16px;
  padding: 20px 16px;
  text-align: center;
  transition: all 0.3s ease;
}
.gh-stat-glass:hover {
  background: rgba(255, 255, 255, 0.12);
  transform: translateY(-4px);
}
.gh-wave {
  position: absolute;
  bottom: 0;
  left: 0;
  width: 100%;
}

.gh-section-programs { position: relative; overflow: hidden; }
.gh-tab-pill {
  background: rgba(var(--sc-primary-rgb), 0.08) !important;
  border: 1px solid rgba(var(--sc-primary-rgb), 0.15) !important;
  border-radius: 50px !important;
  color: var(--sc-text) !important;
  backdrop-filter: blur(10px);
  transition: all 0.4s ease !important;
  font-weight: 600 !important;
}
.gh-tab-pill.active, .gh-tab-pill:hover {
  background: var(--sc-gradient-primary) !important;
  color: #fff !important;
  border-color: transparent !important;
  box-shadow: 0 4px 20px rgba(var(--sc-primary-rgb), 0.4) !important;
}
.gh-program-card {
  background: rgba(var(--sc-primary-rgb), 0.03);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  border: 1px solid var(--sc-border);
  border-radius: 20px;
  border-left: 4px solid var(--sc-primary);
  transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
  position: relative;
  overflow: hidden;
  perspective: 800px;
}
.gh-program-card::before {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, rgba(var(--sc-primary-rgb), 0.05), rgba(var(--sc-accent-rgb), 0.03));
  opacity: 0;
  transition: opacity 0.4s ease;
}
.gh-program-card:hover::before { opacity: 1; }
.gh-program-card:hover {
  transform: perspective(800px) rotateX(2deg) rotateY(-2deg) translateY(-8px);
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.12);
  border-color: rgba(var(--sc-primary-rgb), 0.3);
}
.gh-program-card.accent-border { border-left-color: var(--sc-accent); }
.gh-program-card.success-border { border-left-color: var(--sc-success); }
.gh-icon-3d {
  width: 55px;
  height: 55px;
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
  transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}
.gh-program-card:hover .gh-icon-3d {
  transform: scale(1.1) rotate(5deg);
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.gh-why-card {
  background: rgba(var(--sc-primary-rgb), 0.02);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  border: 1px solid rgba(var(--sc-primary-rgb), 0.08);
  border-radius: 24px;
  padding: 2rem;
  text-align: center;
  transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
  position: relative;
  overflow: hidden;
}
.gh-why-card::after {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, transparent 40%, rgba(var(--sc-primary-rgb), 0.04));
  opacity: 0;
  transition: opacity 0.4s ease;
}
.gh-why-card:hover::after { opacity: 1; }
.gh-why-card:hover {
  transform: translateY(-12px);
  box-shadow: 0 25px 60px rgba(0, 0, 0, 0.1);
  border-color: rgba(var(--sc-primary-rgb), 0.2);
}
.gh-why-icon {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1.2rem;
  position: relative;
  backdrop-filter: blur(10px);
  transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}
.gh-why-card:hover .gh-why-icon {
  transform: translateY(-8px) scale(1.1);
}

.gh-timeline { position: relative; }
.gh-timeline-line {
  position: absolute;
  top: 50%;
  left: 5%;
  right: 5%;
  height: 4px;
  background: linear-gradient(90deg, rgba(var(--sc-primary-rgb), 0.15), rgba(var(--sc-accent-rgb), 0.3), rgba(var(--sc-primary-rgb), 0.15));
  border-radius: 4px;
  transform: translateY(-50%);
  z-index: 0;
}
.gh-timeline-line::after {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(90deg, var(--sc-primary), var(--sc-accent));
  border-radius: 4px;
  animation: gh-progress-line 3s ease-in-out infinite alternate;
}
@keyframes gh-progress-line {
  0% { width: 0%; opacity: 0.5; }
  100% { width: 100%; opacity: 1; }
}
.gh-step-card {
  position: relative;
  z-index: 1;
  text-align: center;
}
.gh-step-num {
  width: 70px;
  height: 70px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 0.8rem;
  background: var(--sc-gradient-primary);
  color: #fff;
  font-size: 1.3rem;
  box-shadow: 0 8px 30px rgba(var(--sc-primary-rgb), 0.35), 0 3px 0 rgba(0,0,0,0.1);
  transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
  position: relative;
}
.gh-step-num::after {
  content: '';
  position: absolute;
  inset: -4px;
  border-radius: 50%;
  border: 2px solid rgba(var(--sc-primary-rgb), 0.2);
  transition: all 0.4s ease;
}
.gh-step-card:hover .gh-step-num {
  transform: translateY(-8px) scale(1.1);
  box-shadow: 0 16px 40px rgba(var(--sc-primary-rgb), 0.5);
}
.gh-step-card:hover .gh-step-num::after {
  border-color: rgba(var(--sc-accent-rgb), 0.4);
  inset: -8px;
}
.gh-step-label {
  background: rgba(var(--sc-primary-rgb), 0.04);
  backdrop-filter: blur(10px);
  border: 1px solid rgba(var(--sc-primary-rgb), 0.1);
  border-radius: 16px;
  padding: 1rem;
  transition: all 0.3s ease;
}
.gh-step-card:hover .gh-step-label {
  background: rgba(var(--sc-primary-rgb), 0.08);
  border-color: rgba(var(--sc-primary-rgb), 0.2);
}
@media (max-width: 767.98px) {
  .gh-timeline-line { display: none; }
}

.gh-stats-section {
  background: linear-gradient(135deg, #0a0e27 0%, #1a1a4e 50%, #0d1b3e 100%);
  position: relative;
  overflow: hidden;
}
.gh-stats-section .gh-bg-shape {
  position: absolute;
  border-radius: 50%;
  background: rgba(var(--sc-accent-rgb), 0.06);
  animation: gh-float 8s ease-in-out infinite;
}
.gh-stat-card-dark {
  background: rgba(255, 255, 255, 0.06);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 20px;
  padding: 2rem 1.5rem;
  text-align: center;
  transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}
.gh-stat-card-dark:hover {
  background: rgba(255, 255, 255, 0.12);
  transform: translateY(-8px);
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  border-color: rgba(255, 255, 255, 0.2);
}
.gh-stat-number {
  font-size: 2.5rem;
  font-weight: 800;
  color: #fff;
  text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
}

.gh-faculty-card {
  background: rgba(var(--sc-primary-rgb), 0.03);
  backdrop-filter: blur(10px);
  border: 1px solid var(--sc-border);
  border-radius: 24px;
  padding: 2rem;
  text-align: center;
  transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
  position: relative;
  overflow: hidden;
}
.gh-faculty-card:hover {
  transform: translateY(-12px) scale(1.02);
  box-shadow: 0 25px 60px rgba(0, 0, 0, 0.12);
}
.gh-avatar-ring {
  width: 100px;
  height: 100px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  font-weight: 700;
  color: #fff;
  margin: 0 auto 1rem;
  position: relative;
  transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}
.gh-avatar-ring::before {
  content: '';
  position: absolute;
  inset: -5px;
  border-radius: 50%;
  border: 2px solid rgba(var(--sc-accent-rgb), 0.3);
  transition: all 0.4s ease;
}
.gh-avatar-ring::after {
  content: '';
  position: absolute;
  inset: -10px;
  border-radius: 50%;
  border: 1px solid rgba(var(--sc-accent-rgb), 0.15);
  transition: all 0.4s ease;
}
.gh-faculty-card:hover .gh-avatar-ring {
  transform: scale(1.1);
  box-shadow: 0 0 30px rgba(var(--sc-accent-rgb), 0.3);
}
.gh-faculty-card:hover .gh-avatar-ring::before {
  border-color: rgba(var(--sc-accent-rgb), 0.5);
  inset: -8px;
}
.gh-social-link {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: rgba(var(--sc-primary-rgb), 0.06);
  color: var(--sc-text-muted);
  transition: all 0.3s ease;
  text-decoration: none;
  border: 1px solid transparent;
}
.gh-social-link:hover {
  background: rgba(var(--sc-primary-rgb), 0.12);
  color: var(--sc-primary);
  transform: translateY(-3px);
  border-color: rgba(var(--sc-primary-rgb), 0.2);
  box-shadow: 0 4px 15px rgba(var(--sc-primary-rgb), 0.15);
}

.gh-accred-card {
  background: var(--sc-card-bg);
  border: 1px solid var(--sc-border);
  border-radius: 20px;
  padding: 2rem;
  text-align: center;
  position: relative;
  overflow: hidden;
  transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}
.gh-accred-card::before {
  content: '';
  position: absolute;
  top: -50%;
  left: -50%;
  width: 200%;
  height: 200%;
  background: linear-gradient(45deg, transparent 40%, rgba(255, 255, 255, 0.08) 50%, transparent 60%);
  transition: all 0.6s ease;
  transform: rotate(45deg) translateX(-100%);
}
.gh-accred-card:hover::before {
  transform: rotate(45deg) translateX(100%);
}
.gh-accred-card:hover {
  transform: translateY(-10px) scale(1.02);
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.1);
}
.gh-accred-icon {
  width: 75px;
  height: 75px;
  border-radius: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1rem;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
  transition: all 0.4s ease;
}
.gh-accred-card:hover .gh-accred-icon {
  transform: translateY(-5px) scale(1.1);
}

.gh-gallery-item {
  border-radius: 16px;
  overflow: hidden;
  position: relative;
  aspect-ratio: 1;
  background: #f0f0f0;
  transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}
.gh-gallery-item:hover {
  transform: translateY(-8px) scale(1.03);
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
  z-index: 2;
}
.gh-gallery-item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.5s ease;
}
.gh-gallery-item:hover img { transform: scale(1.1); }
.gh-gallery-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, rgba(0, 0, 0, 0.6), transparent 60%);
  opacity: 0;
  transition: opacity 0.4s ease;
  display: flex;
  align-items: flex-end;
  padding: 1rem;
  backdrop-filter: blur(2px);
}
.gh-gallery-item:hover .gh-gallery-overlay { opacity: 1; }

.gh-cta-section {
  background: linear-gradient(135deg, #0a0e27 0%, #1a1a4e 50%, #0d1b3e 100%);
  position: relative;
  overflow: hidden;
}
.gh-cta-glass {
  background: rgba(255, 255, 255, 0.06);
  backdrop-filter: blur(24px);
  -webkit-backdrop-filter: blur(24px);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 32px;
  padding: 3rem;
  position: relative;
}
.gh-cta-float {
  position: absolute;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.08);
  animation: gh-float 6s ease-in-out infinite;
}
.gh-btn-3d {
  position: relative;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3), 0 3px 0 rgba(0,0,0,0.1);
  transition: all 0.3s ease;
}
.gh-btn-3d:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4), 0 5px 0 rgba(0,0,0,0.1);
}

.gh-section-title {
  position: relative;
  display: inline-block;
}
.gh-section-title::after {
  content: '';
  display: block;
  width: 60px;
  height: 4px;
  background: var(--sc-gradient-accent);
  border-radius: 4px;
  margin: 12px auto 0;
}

@media (max-width: 991.98px) {
  .gh-hero::before {
    animation: none !important;
  }
  .gh-particles {
    animation: none !important;
    background-size: 60px 60px;
    opacity: 0.5;
  }
  .gh-glass,
  .gh-glass-card,
  .gh-stat-glass,
  .gh-why-card,
  .gh-step-label,
  .gh-tab-pill,
  .gh-program-card,
  .gh-badge-float,
  .gh-stat-card-dark,
  .gh-cta-glass,
  .gh-faculty-card {
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
  }
  .gh-why-icon {
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
  }
  .gh-badge-bob,
  .gh-float {
    animation-duration: 0s !important;
  }
  .gh-badge-float {
    animation: none !important;
  }
  .gh-geo, .gh-hex {
    animation: none !important;
  }
  .gh-program-card:hover,
  .gh-why-card:hover,
  .gh-faculty-card:hover,
  .gh-accred-card:hover,
  .gh-stat-card-dark:hover {
    transform: none !important;
  }
}

@media (max-width: 767.98px) {
  .gh-hero {
    min-height: auto;
    padding-top: 1rem;
    padding-bottom: 2rem;
  }
  .gh-hero .container {
    padding-top: 1rem !important;
    padding-bottom: 1rem !important;
  }
  .gh-hero .col-lg-7 {
    text-align: center;
  }
  .gh-hero .col-lg-7 .d-flex.flex-wrap {
    justify-content: center !important;
  }
  .gh-hero .col-lg-7 .list-unstyled {
    text-align: left;
    display: inline-block;
  }
  .gh-hero .col-lg-7 h1 {
    font-size: clamp(1.8rem, 7vw, 2.5rem) !important;
    line-height: 1.15 !important;
  }
  .gh-hero .col-lg-7 h4 {
    font-size: 1rem !important;
  }
  .gh-hero .col-lg-7 .lead {
    font-size: 0.9rem !important;
  }
  .gh-geo-1, .gh-geo-2, .gh-geo-3,
  .gh-hex-1, .gh-hex-2 {
    display: none;
  }
  .gh-hero-img-inner {
    width: 100% !important;
    height: auto !important;
    max-width: 280px;
    aspect-ratio: 1;
    transform: none !important;
  }
  .gh-badge-float {
    padding: 8px 12px !important;
    font-size: 0.75rem;
  }
  .gh-badge-float[style*="right: -30px"],
  .gh-badge-float[style*="right: -10px"],
  .gh-badge-float[style*="left: -20px"] {
    right: 0 !important;
    left: auto !important;
  }
  .gh-stat-glass {
    padding: 10px 6px;
  }
  .gh-stat-glass .fs-3 {
    font-size: 1.1rem !important;
  }
  .gh-stat-glass small {
    font-size: 0.65rem;
  }
  .gh-hero .btn-lg {
    padding: 0.55rem 1.2rem !important;
    font-size: 0.85rem !important;
  }
  .gh-hero .btn-lg.px-5 {
    padding-left: 1.2rem !important;
    padding-right: 1.2rem !important;
  }
  .gh-hero .btn-lg.py-3 {
    padding-top: 0.55rem !important;
    padding-bottom: 0.55rem !important;
  }
  .gh-stat-number {
    font-size: 1.6rem;
  }
  .gh-stat-card-dark {
    padding: 1rem 0.8rem;
  }
  .gh-stat-card-dark .fa-3x {
    font-size: 1.5rem !important;
  }
  .gh-faculty-card {
    padding: 1.2rem 0.8rem;
  }
  .gh-avatar-ring {
    width: 70px;
    height: 70px;
    font-size: 1.3rem;
  }
  .gh-cta-glass {
    padding: 1.2rem;
    border-radius: 18px;
  }
  .gh-cta-glass .btn-lg {
    padding: 0.55rem 1.2rem !important;
    font-size: 0.85rem !important;
  }
  .gh-cta-glass .btn-lg.px-5 {
    padding-left: 1.2rem !important;
    padding-right: 1.2rem !important;
  }
  .gh-cta-glass .btn-lg.py-3 {
    padding-top: 0.55rem !important;
    padding-bottom: 0.55rem !important;
  }
  .gh-cta-float {
    display: none;
  }
  .gh-why-card {
    padding: 1.2rem;
  }
  .gh-why-icon {
    width: 54px;
    height: 54px;
  }
  .gh-why-icon .fa-2x {
    font-size: 1.2rem !important;
  }
  .gh-step-num {
    width: 50px;
    height: 50px;
    font-size: 0.95rem;
  }
  .gh-step-label h6 {
    font-size: 0.72rem !important;
  }
  .gh-stats-section .gh-bg-shape {
    display: none;
  }
  .gh-accred-card {
    padding: 1.2rem;
  }
  .gh-accred-icon {
    width: 54px;
    height: 54px;
    border-radius: 14px;
  }
  .gh-tab-pill {
    font-size: 0.75rem !important;
    padding: 0.35rem 0.8rem !important;
  }
  .gh-program-card {
    padding: 0.8rem !important;
  }
  .gh-section-programs,
  .gh-stats-section,
  .gh-cta-section,
  section.py-5 {
    overflow: hidden;
  }
  section.py-5 {
    padding-top: 2rem !important;
    padding-bottom: 2rem !important;
  }
  .btn-lg.px-5 {
    padding-left: 1.2rem !important;
    padding-right: 1.2rem !important;
  }
  .btn-lg.py-3 {
    padding-top: 0.55rem !important;
    padding-bottom: 0.55rem !important;
  }
}
</style>

<section class="gh-hero">
  <div class="gh-particles"></div>
  <div class="gh-geo gh-geo-1"></div>
  <div class="gh-geo gh-geo-2"></div>
  <div class="gh-geo gh-geo-3"></div>
  <div class="gh-hex gh-hex-1"></div>
  <div class="gh-hex gh-hex-2"></div>

  <div class="container position-relative py-5" style="z-index: 2;">
    <div class="row align-items-center">
      <div class="col-lg-7 text-white">
        <div class="gh-glass d-inline-block px-4 py-2 mb-4" data-reveal="fade-right" data-reveal-delay="100" style="border-radius: 50px;">
          <i class="fas fa-star me-2" style="color: var(--sc-accent);"></i>
          <span class="fw-semibold"><?php echo sanitize($heroData['badge_text'] ?? '#1 Safety Academy'); ?></span>
        </div>
        <h1 class="fw-bold mb-3 gh-gradient-text" style="font-size: clamp(2.5rem, 5vw, 4rem); line-height: 1.1;" data-reveal="fade-up" data-reveal-delay="200"><?php echo sanitize($heroData['title'] ?? 'SafeCore Safety Academy'); ?></h1>
        <?php
        $typewriterTexts = $heroData['typewriter_texts'] ?? 'Professional Safety Training,Industrial Safety Experts,Certified & Recognized Programs,Your Career in Safety Starts Here';
        $typewriterPipe = str_replace(',', '|', $typewriterTexts);
        ?>
        <h4 class="fw-light mb-3 opacity-90" data-reveal="fade-up" data-reveal-delay="300">
          <span class="sc-typewriter" data-texts="<?php echo sanitize($typewriterPipe); ?>"></span>
          <span class="d-inline-block" style="border-right: 2px solid var(--sc-accent); animation: sc-typewriter-cursor 1s step-end infinite; width: 2px; height: 1.2em; vertical-align: text-bottom;"></span>
        </h4>
        <p class="lead mb-4" style="color: rgba(255,255,255,0.7); font-size: 1.1rem;" data-reveal="fade-up" data-reveal-delay="400"><?php echo sanitize($heroData['description'] ?? 'We are committed to developing safety skills, awareness, and compliance through practical, industry-focused training programs.'); ?></p>

        <?php $heroChecklist = $heroData['checklist'] ?? ['Industrial Safety Training', 'Certified & Experienced Trainers', 'Practical + Site-Oriented Approach']; ?>
        <ul class="list-unstyled mb-4 sc-stagger-container" data-reveal="fade-up" data-reveal-delay="500">
          <?php foreach ($heroChecklist as $checkItem): ?>
          <li class="mb-2 sc-stagger-item"><i class="fas fa-check-circle me-2" style="color: var(--sc-accent);"></i> <?php echo sanitize($checkItem); ?></li>
          <?php endforeach; ?>
        </ul>

        <div class="d-flex flex-wrap gap-3 mb-5" data-reveal="fade-up" data-reveal-delay="600">
          <a href="<?php echo sanitize($heroData['cta_primary_link'] ?? '/auth/register'); ?>" class="btn btn-sc-accent btn-lg px-5 py-3 gh-btn-3d sc-btn-advanced sc-magnetic-btn">
            <i class="fas fa-user-plus me-2"></i><?php echo sanitize($heroData['cta_primary_text'] ?? $lang->get('courses.enroll_now')); ?>
          </a>
          <a href="<?php echo sanitize($heroData['cta_secondary_link'] ?? '/about'); ?>" class="btn btn-outline-light btn-lg px-5 py-3 sc-btn-advanced sc-magnetic-btn">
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

        $isDynamic = ($statsData['mode'] ?? 'static') === 'dynamic';
        if ($isDynamic) {
            $studentCount = count($db->where('user_roles', 'role', 'student'));
            $instructorCount = count($db->where('user_roles', 'role', 'instructor'));
            $allCourses = $db->getAll('courses');
            $courseCount = count(array_filter($allCourses, function($c) {
                $v = strtolower(trim($c['is_active'] ?? '1'));
                return $v === '1' || $v === 'true' || $v === 'yes';
            }));
            $yearsCount = (int)date('Y') - 2009;

            foreach ($heroStats as &$stat) {
                $label = strtolower($stat['label'] ?? '');
                if (str_contains($label, 'student') || str_contains($label, 'enroll')) {
                    $stat['value'] = (string)$studentCount;
                } elseif (str_contains($label, 'course') || str_contains($label, 'program')) {
                    $stat['value'] = (string)$courseCount;
                } elseif (str_contains($label, 'train') || str_contains($label, 'instructor') || str_contains($label, 'faculty')) {
                    $stat['value'] = (string)$instructorCount;
                } elseif (str_contains($label, 'year') || str_contains($label, 'experience')) {
                    $stat['value'] = (string)$yearsCount;
                }
            }
            unset($stat);
        }
        ?>
        <div class="row g-3 pt-3" data-reveal="fade-up" data-reveal-delay="700">
          <?php foreach ($heroStats as $hs): ?>
          <div class="col-6 col-md-3">
            <div class="gh-stat-glass">
              <div class="fs-3 fw-bold sc-counter" data-target="<?php echo sanitize($hs['value']); ?>">0</div>
              <small style="color: rgba(255,255,255,0.65);"><?php echo sanitize($hs['label']); ?></small>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="col-lg-5 d-none d-lg-block">
        <div class="position-relative gh-hero-img-wrap" data-reveal="zoom-in" data-reveal-delay="400">
          <div class="gh-hero-img-inner" style="width: 420px; height: 420px; margin: 0 auto;">
            <img src="<?php echo sanitize($heroData['hero_image'] ?? '/assets/images/training_classroom.webp'); ?>" alt="Safety Training" class="w-100 h-100" loading="lazy" style="object-fit: cover;">
          </div>
          <?php
          $floatingBadges = $heroData['floating_badges'] ?? [
              ['icon' => 'fa-hard-hat', 'text' => 'ISO Certified', 'position' => 'top-right'],
              ['icon' => 'fa-award', 'text' => 'AICTE Approved', 'position' => 'bottom-left'],
              ['icon' => 'fa-users', 'text' => '5000+ Students', 'position' => 'middle-right'],
          ];
          $badgeStyles = [
              'top-right' => 'top: -10px; right: -10px; animation-delay: 0s;',
              'bottom-left' => 'bottom: 20px; left: -20px; animation-delay: 1s;',
              'middle-right' => 'top: 45%; right: -30px; animation-delay: 2s; padding: 10px 16px;',
          ];
          foreach ($floatingBadges as $fb):
              $pos = $fb['position'] ?? 'top-right';
              $style = $badgeStyles[$pos] ?? $badgeStyles['top-right'];
          ?>
          <div class="gh-badge-float position-absolute" style="<?php echo $style; ?>">
            <i class="fas <?php echo sanitize($fb['icon'] ?? 'fa-star'); ?> me-2" style="color: var(--sc-accent);"></i><strong><?php echo sanitize($fb['text'] ?? ''); ?></strong>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="gh-wave">
    <svg viewBox="0 0 1440 100" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M0 50L60 45C120 40 240 30 360 35C480 40 600 60 720 65C840 70 960 60 1080 50C1200 40 1320 30 1380 25L1440 20V100H1380C1320 100 1200 100 1080 100C960 100 840 100 720 100C600 100 480 100 360 100C240 100 120 100 60 100H0V50Z" fill="var(--sc-body-bg)"/>
    </svg>
  </div>
</section>

<section class="py-5 gh-section-programs sc-section-divider">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="sc-badge sc-badge-primary text-uppercase mb-2 d-inline-block">Explore Programs</span>
      <h2 class="fw-bold gh-section-title">Our Training Programs</h2>
    </div>

    <ul class="nav nav-pills justify-content-center mb-4 gap-2" id="programTabs" role="tablist" data-reveal="fade-up" data-reveal-delay="200">
      <li class="nav-item" role="presentation">
        <button class="nav-link gh-tab-pill active px-4 py-2" id="academic-tab" data-bs-toggle="pill" data-bs-target="#academicPane" type="button" role="tab" aria-controls="academicPane" aria-selected="true">
          <i class="fas fa-graduation-cap me-2"></i><?php echo sanitize($wingAcademicLabel); ?> Wing
        </button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link gh-tab-pill px-4 py-2" id="vocational-tab" data-bs-toggle="pill" data-bs-target="#vocationalPane" type="button" role="tab" aria-controls="vocationalPane" aria-selected="false">
          <i class="fas fa-tools me-2"></i><?php echo sanitize($wingVocationalLabel); ?> Wing
        </button>
      </li>
    </ul>

    <div class="tab-content" id="programTabsContent">
      <div class="tab-pane fade show active" id="academicPane" role="tabpanel" aria-labelledby="academic-tab">
        <div class="row g-4 justify-content-center">
          <div class="col-lg-5 col-md-6" data-reveal="fade-up" data-reveal-delay="100">
            <div class="gh-program-card p-4 h-100">
              <div class="d-flex align-items-center gap-3 mb-3">
                <div class="gh-icon-3d" style="background: rgba(var(--sc-primary-rgb), 0.1);">
                  <i class="fas fa-user-graduate fa-lg" style="color: var(--sc-primary);"></i>
                </div>
                <div>
                  <h5 class="fw-semibold mb-0">Diploma in Industrial Safety Management</h5>
                </div>
              </div>
              <p class="text-muted small mb-3">Comprehensive diploma program covering all aspects of industrial safety management with practical training and site visits.</p>
              <div class="d-flex gap-2 mb-3">
                <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-laptop me-1"></i>Online</span>
                <span class="badge bg-primary bg-opacity-10 text-primary"><i class="fas fa-building me-1"></i>Offline</span>
              </div>
              <a href="/courses" class="btn btn-sc-outline btn-sm sc-btn-advanced">View Details <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
          </div>
          <div class="col-lg-5 col-md-6" data-reveal="fade-up" data-reveal-delay="200">
            <div class="gh-program-card accent-border p-4 h-100">
              <div class="d-flex align-items-center gap-3 mb-3">
                <div class="gh-icon-3d" style="background: rgba(var(--sc-accent-rgb), 0.1);">
                  <i class="fas fa-award fa-lg" style="color: var(--sc-accent);"></i>
                </div>
                <div>
                  <h5 class="fw-semibold mb-0">PG Diploma in Industrial Safety Management</h5>
                </div>
              </div>
              <p class="text-muted small mb-3">Advanced postgraduate program for safety professionals seeking to enhance their expertise with specialized modules and research.</p>
              <div class="d-flex gap-2 mb-3">
                <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-laptop me-1"></i>Online</span>
                <span class="badge bg-primary bg-opacity-10 text-primary"><i class="fas fa-building me-1"></i>Offline</span>
              </div>
              <a href="/courses" class="btn btn-sc-outline btn-sm sc-btn-advanced">View Details <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
          </div>
        </div>
      </div>

      <div class="tab-pane fade" id="vocationalPane" role="tabpanel" aria-labelledby="vocational-tab">
        <h6 class="fw-bold text-uppercase text-muted mb-3" data-reveal="fade-right"><i class="fas fa-link me-2"></i>Rigging Courses</h6>
        <div class="row g-4 mb-4">
          <?php
          $rigging = [
            ['icon' => 'fa-link', 'title' => 'Rigger', 'desc' => 'Learn safe rigging practices, load calculations, and equipment inspection.'],
            ['icon' => 'fa-user-tie', 'title' => 'Rigging Supervisor', 'desc' => 'Supervisory skills for managing rigging operations and team safety.'],
            ['icon' => 'fa-clipboard-check', 'title' => 'Rigging Foreman', 'desc' => 'Advanced rigging leadership, planning, and compliance management.'],
          ];
          $delay = 100;
          foreach ($rigging as $course):
          ?>
          <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
            <div class="gh-program-card p-4 h-100">
              <div class="position-relative mb-3" style="height:140px;border-radius:var(--sc-radius-md);overflow:hidden;">
                <img src="/assets/images/vocational_rigging.webp" alt="Rigging Course" class="w-100 h-100" style="object-fit:cover;" loading="lazy">
                <div class="position-absolute top-0 start-0 w-100 h-100" style="background:linear-gradient(180deg,transparent 50%,rgba(0,0,0,0.4));"></div>
                <div class="position-absolute bottom-0 start-0 p-2">
                  <span class="badge text-white" style="background:var(--sc-primary);"><i class="fas <?php echo $course['icon']; ?> me-1"></i><?php echo sanitize($course['title']); ?></span>
                </div>
              </div>
              <p class="text-muted small mb-3"><?php echo sanitize($course['desc']); ?></p>
              <div class="d-flex gap-2 mb-3">
                <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-laptop me-1"></i>Online</span>
                <span class="badge bg-primary bg-opacity-10 text-primary"><i class="fas fa-building me-1"></i>Offline</span>
              </div>
              <a href="/courses" class="btn btn-sc-outline btn-sm sc-btn-advanced">View Details <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
          </div>
          <?php $delay += 100; endforeach; ?>
        </div>

        <h6 class="fw-bold text-uppercase text-muted mb-3" data-reveal="fade-right"><i class="fas fa-layer-group me-2"></i>Scaffolding Courses</h6>
        <div class="row g-4 mb-4">
          <?php
          $scaffolding = [
            ['icon' => 'fa-layer-group', 'title' => 'Scaffolder', 'desc' => 'Foundation course on scaffolding erection, dismantling, and safety.'],
            ['icon' => 'fa-user-cog', 'title' => 'Scaffolding Supervisor', 'desc' => 'Supervision of scaffolding operations and compliance enforcement.'],
            ['icon' => 'fa-search', 'title' => 'Scaffolding Inspector', 'desc' => 'Inspection techniques, standards compliance, and documentation.'],
          ];
          $delay = 100;
          foreach ($scaffolding as $course):
          ?>
          <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
            <div class="gh-program-card accent-border p-4 h-100">
              <div class="position-relative mb-3" style="height:140px;border-radius:var(--sc-radius-md);overflow:hidden;">
                <img src="/assets/images/vocational_scaffolding.webp" alt="Scaffolding Course" class="w-100 h-100" style="object-fit:cover;" loading="lazy">
                <div class="position-absolute top-0 start-0 w-100 h-100" style="background:linear-gradient(180deg,transparent 50%,rgba(0,0,0,0.4));"></div>
                <div class="position-absolute bottom-0 start-0 p-2">
                  <span class="badge text-white" style="background:var(--sc-accent);"><i class="fas <?php echo $course['icon']; ?> me-1"></i><?php echo sanitize($course['title']); ?></span>
                </div>
              </div>
              <p class="text-muted small mb-3"><?php echo sanitize($course['desc']); ?></p>
              <div class="d-flex gap-2 mb-3">
                <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-laptop me-1"></i>Online</span>
                <span class="badge bg-primary bg-opacity-10 text-primary"><i class="fas fa-building me-1"></i>Offline</span>
              </div>
              <a href="/courses" class="btn btn-sc-outline btn-sm sc-btn-advanced">View Details <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
          </div>
          <?php $delay += 100; endforeach; ?>
        </div>

        <h6 class="fw-bold text-uppercase text-muted mb-3" data-reveal="fade-right"><i class="fas fa-cogs me-2"></i>Other Specialized Courses</h6>
        <div class="row g-4">
          <?php
          $others = [
            ['icon' => 'fa-wind', 'title' => 'Authorized Gas Tester', 'desc' => 'Gas testing procedures, equipment handling, and safety protocols.'],
            ['icon' => 'fa-brain', 'title' => 'BBS (Behavior Based Safety)', 'desc' => 'Behavior observation, analysis, and intervention techniques.'],
            ['icon' => 'fa-file-signature', 'title' => 'PTW (Permit to Work)', 'desc' => 'Work permit systems, risk assessment, and authorization processes.'],
            ['icon' => 'fa-flask', 'title' => 'Chemical Handling', 'desc' => 'Safe handling, storage, and disposal of hazardous chemicals.'],
            ['icon' => 'fa-boxes-stacked', 'title' => 'Material Handling', 'desc' => 'Safe manual and mechanical handling of materials in workplaces.'],
            ['icon' => 'fa-fire-extinguisher', 'title' => 'Fire Fighting', 'desc' => 'Fire prevention, detection, suppression, and emergency response.'],
          ];
          $delay = 100;
          foreach ($others as $course):
          ?>
          <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
            <div class="gh-program-card success-border p-4 h-100">
              <div class="position-relative mb-3" style="height:140px;border-radius:var(--sc-radius-md);overflow:hidden;">
                <img src="/assets/images/vocational_other_trades.webp" alt="Safety Training" class="w-100 h-100" style="object-fit:cover;" loading="lazy">
                <div class="position-absolute top-0 start-0 w-100 h-100" style="background:linear-gradient(180deg,transparent 50%,rgba(0,0,0,0.4));"></div>
                <div class="position-absolute bottom-0 start-0 p-2">
                  <span class="badge text-white" style="background:var(--sc-success);"><i class="fas <?php echo $course['icon']; ?> me-1"></i><?php echo sanitize($course['title']); ?></span>
                </div>
              </div>
              <p class="text-muted small mb-3"><?php echo sanitize($course['desc']); ?></p>
              <div class="d-flex gap-2 mb-3">
                <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-laptop me-1"></i>Online</span>
                <span class="badge bg-primary bg-opacity-10 text-primary"><i class="fas fa-building me-1"></i>Offline</span>
              </div>
              <a href="/courses" class="btn btn-sc-outline btn-sm sc-btn-advanced">View Details <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
          </div>
          <?php $delay += 100; endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="py-5" style="background: var(--sc-light);">
  <div class="container">
    <?php
    $defaultColors = ['var(--sc-primary)', 'var(--sc-secondary)', 'var(--sc-accent)', 'var(--sc-success)', 'var(--sc-info)', 'var(--sc-danger)'];
    $strengthItems = $strengthsData['items'] ?? [
        ['icon' => 'fa-certificate', 'title' => 'Government Recognized Certifications', 'desc' => 'All certifications are recognized by government bodies and industry standards for maximum career value.'],
        ['icon' => 'fa-laptop-code', 'title' => 'Online & Offline Learning', 'desc' => 'Flexible learning modes — attend classes online from anywhere or join our campus for hands-on training.'],
        ['icon' => 'fa-chalkboard-teacher', 'title' => 'Expert Instructors', 'desc' => 'Learn from industry veterans with decades of real-world safety experience across industries.'],
        ['icon' => 'fa-hard-hat', 'title' => 'Practical + Site-Oriented Approach', 'desc' => 'Our training emphasizes practical application with real site scenarios and hands-on exercises.'],
        ['icon' => 'fa-briefcase', 'title' => 'Placement Support', 'desc' => 'Comprehensive career guidance, resume building, and placement assistance for all students.'],
        ['icon' => 'fa-indian-rupee-sign', 'title' => 'Affordable Fees', 'desc' => 'Quality education at competitive prices with flexible payment options and EMI facilities.'],
    ];
    ?>
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="sc-badge sc-badge-accent text-uppercase mb-2 d-inline-block"><?php echo sanitize($strengthsData['section_badge'] ?? 'Our Strengths'); ?></span>
      <h2 class="fw-bold gh-section-title"><?php echo sanitize($strengthsData['section_title'] ?? $lang->get('home.why_choose_us')); ?></h2>
    </div>
    <div class="row g-4">
      <?php
      $delay = 100;
      foreach ($strengthItems as $idx => $item):
        $color = $item['color'] ?? ($defaultColors[$idx % count($defaultColors)]);
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="gh-why-card h-100">
          <div class="gh-why-icon" style="background: <?php echo $color; ?>12; box-shadow: 0 8px 25px <?php echo $color; ?>20;">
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

<section class="py-5">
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
      <span class="sc-badge sc-badge-primary text-uppercase mb-2 d-inline-block"><?php echo sanitize($approachData['section_badge'] ?? 'How It Works'); ?></span>
      <h2 class="fw-bold gh-section-title"><?php echo sanitize($approachData['section_title'] ?? 'Our Approach'); ?></h2>
      <p class="text-muted mt-3"><?php echo sanitize($approachData['section_subtitle'] ?? 'Your journey from enrollment to certification in 6 simple steps'); ?></p>
    </div>
    <div class="gh-timeline position-relative">
      <div class="gh-timeline-line d-none d-md-block"></div>
      <div class="row g-4 justify-content-center">
        <?php
        $delay = 100;
        foreach ($approachSteps as $step):
        ?>
        <div class="col-lg-2 col-md-4 col-6" data-reveal="zoom-in" data-reveal-delay="<?php echo $delay; ?>">
          <div class="gh-step-card">
            <div class="gh-step-num">
              <i class="fas <?php echo sanitize($step['icon']); ?>"></i>
            </div>
            <div class="gh-step-label">
              <span class="badge rounded-pill mb-2" style="background: var(--sc-gradient-accent); color: #fff;">Step <?php echo sanitize($step['num']); ?></span>
              <h6 class="fw-semibold mb-0" style="font-size: 0.85rem;"><?php echo sanitize($step['label']); ?></h6>
            </div>
          </div>
        </div>
        <?php $delay += 100; endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="py-5 gh-stats-section">
  <div class="gh-bg-shape" style="width: 200px; height: 200px; top: -50px; right: 10%;"></div>
  <div class="gh-bg-shape" style="width: 150px; height: 150px; bottom: -30px; left: 5%; animation-delay: 3s;"></div>
  <div class="gh-bg-shape" style="width: 100px; height: 100px; top: 40%; left: 50%; animation-delay: 5s;"></div>
  <div class="container position-relative" style="z-index: 2;">
    <?php
    $counterItems = $counterData['items'] ?? [
        ['icon' => 'fa-user-graduate', 'value' => '5000', 'suffix' => '+', 'label' => $lang->get('home.stats_students')],
        ['icon' => 'fa-book', 'value' => '50', 'suffix' => '+', 'label' => $lang->get('home.stats_courses')],
        ['icon' => 'fa-chalkboard-teacher', 'value' => '100', 'suffix' => '+', 'label' => 'Trainers'],
        ['icon' => 'fa-award', 'value' => '15', 'suffix' => '+', 'label' => $lang->get('home.stats_years')],
    ];
    if (!empty($isDynamic)) {
        foreach ($counterItems as &$ci) {
            $label = strtolower($ci['label'] ?? '');
            if (str_contains($label, 'student') || str_contains($label, 'enroll')) {
                $ci['value'] = (string)($studentCount ?? 0);
            } elseif (str_contains($label, 'course') || str_contains($label, 'program')) {
                $ci['value'] = (string)($courseCount ?? 0);
            } elseif (str_contains($label, 'train') || str_contains($label, 'instructor') || str_contains($label, 'faculty')) {
                $ci['value'] = (string)($instructorCount ?? 0);
            } elseif (str_contains($label, 'year') || str_contains($label, 'experience')) {
                $ci['value'] = (string)($yearsCount ?? 0);
            }
        }
        unset($ci);
    }
    ?>
    <div class="text-center mb-5" data-reveal="fade-up">
      <h2 class="fw-bold text-white gh-section-title"><?php echo sanitize($counterData['section_title'] ?? $lang->get('home.academic_excellence')); ?></h2>
    </div>
    <div class="row g-4 text-white text-center">
      <?php
      $delay = 100;
      foreach ($counterItems as $stat):
      ?>
      <div class="col-lg-3 col-md-6 col-6" data-reveal="zoom-in" data-reveal-delay="<?php echo $delay; ?>">
        <div class="gh-stat-card-dark">
          <i class="fas <?php echo sanitize($stat['icon']); ?> fa-3x mb-3 sc-float-anim" style="color: var(--sc-accent);"></i>
          <div class="gh-stat-number"><span class="sc-counter" data-target="<?php echo sanitize($stat['value']); ?>">0</span><span style="font-size: 1.5rem;"><?php echo sanitize($stat['suffix'] ?? '+'); ?></span></div>
          <p class="mt-2 mb-0" style="color: rgba(255,255,255,0.65);"><?php echo sanitize($stat['label']); ?></p>
        </div>
      </div>
      <?php $delay += 150; endforeach; ?>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <?php
    $defaultBgs = ['var(--sc-gradient-primary)', 'var(--sc-gradient-accent)', 'var(--sc-gradient-dark)', 'linear-gradient(135deg, #2e7d32, #43a047)'];
    $facultyMembers = $facultyData['members'] ?? [
        ['name' => 'Dr. Rajesh Kumar', 'role' => 'Director', 'initials' => 'RK'],
        ['name' => 'Prof. Anita Sharma', 'role' => 'Head - ' . $wingAcademicLabel . ' Wing', 'initials' => 'AS'],
        ['name' => 'Mr. Vikram Singh', 'role' => 'Head - ' . $wingVocationalLabel . ' Wing', 'initials' => 'VS'],
        ['name' => 'Dr. Priya Patel', 'role' => 'Head - R&D', 'initials' => 'PP'],
    ];
    ?>
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="sc-badge sc-badge-accent text-uppercase mb-2 d-inline-block"><?php echo sanitize($facultyData['section_badge'] ?? 'Meet Our Team'); ?></span>
      <h2 class="fw-bold gh-section-title"><?php echo sanitize($facultyData['section_title'] ?? 'Our Faculty'); ?></h2>
    </div>
    <div class="row g-4 justify-content-center">
      <?php
      $delay = 100;
      foreach ($facultyMembers as $idx => $member):
        $bg = $member['bg'] ?? ($defaultBgs[$idx % count($defaultBgs)]);
      ?>
      <div class="col-lg-3 col-md-6" data-reveal="flip-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="gh-faculty-card h-100">
          <?php if (!empty($member['photo'])): ?>
            <div class="gh-avatar-ring" style="background: <?php echo $bg; ?>; padding:0; overflow:hidden;">
              <img src="<?php echo sanitize($member['photo']); ?>" alt="<?php echo sanitize($member['name']); ?>" style="width:100%; height:100%; object-fit:cover; border-radius:50%;">
            </div>
          <?php else: ?>
            <div class="gh-avatar-ring" style="background: <?php echo $bg; ?>;">
              <?php echo sanitize($member['initials'] ?? ''); ?>
            </div>
          <?php endif; ?>
          <h5 class="fw-semibold mb-1"><?php echo sanitize($member['name']); ?></h5>
          <p class="text-muted small mb-3"><?php echo sanitize($member['role']); ?></p>
          <div class="d-flex justify-content-center gap-2">
            <?php if (!empty($member['linkedin'])): ?>
              <a href="<?php echo sanitize($member['linkedin']); ?>" target="_blank" rel="noopener" class="gh-social-link"><i class="fab fa-linkedin"></i></a>
            <?php endif; ?>
            <?php if (!empty($member['twitter'])): ?>
              <a href="<?php echo sanitize($member['twitter']); ?>" target="_blank" rel="noopener" class="gh-social-link"><i class="fab fa-twitter"></i></a>
            <?php endif; ?>
            <?php if (!empty($member['email'])): ?>
              <a href="mailto:<?php echo sanitize($member['email']); ?>" class="gh-social-link"><i class="fas fa-envelope"></i></a>
            <?php endif; ?>
            <?php if (empty($member['linkedin']) && empty($member['twitter']) && empty($member['email'])): ?>
              <a href="#" class="gh-social-link"><i class="fab fa-linkedin"></i></a>
              <a href="#" class="gh-social-link"><i class="fas fa-envelope"></i></a>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php $delay += 150; endforeach; ?>
    </div>
  </div>
</section>

<section class="py-5" style="background: var(--sc-light);">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="sc-badge sc-badge-primary text-uppercase mb-2 d-inline-block">Trust & Quality</span>
      <h2 class="fw-bold gh-section-title">Certifications &amp; Accreditations</h2>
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
        <div class="gh-accred-card h-100">
          <div class="gh-accred-icon" style="background: <?php echo sanitize($acc['color'] ?? '#1a237e'); ?>12;">
            <i class="fas <?php echo sanitize($acc['icon'] ?? 'fa-award'); ?> fa-2x" style="color: <?php echo sanitize($acc['color'] ?? '#1a237e'); ?>;"></i>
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
      <span class="sc-badge sc-badge-primary text-uppercase mb-2 d-inline-block">Our Activities</span>
      <h2 class="fw-bold gh-section-title">Site Visits & Offline Training</h2>
      <p class="text-muted mt-2">Real-world industrial safety training and hands-on site visit sessions</p>
    </div>
    <div class="row g-3">
      <?php $gDelay = 100; foreach ($previewImages as $gIdx => $gImg): ?>
        <div class="col-6 col-md-3" data-reveal="fade-up" data-reveal-delay="<?php echo $gDelay; ?>">
          <div class="gh-gallery-item" onclick="openHomeLightbox(<?php echo $gIdx; ?>)" style="cursor:pointer;">
            <img src="<?php echo sanitize($gImg); ?>" alt="Training Photo" loading="lazy">
            <div class="gh-gallery-overlay">
              <span class="text-white fw-semibold small"><i class="fas fa-expand me-1"></i>View</span>
            </div>
          </div>
        </div>
      <?php $gDelay += 50; endforeach; ?>
    </div>
    <?php if (count($galleryImages) > 8): ?>
      <div class="text-center mt-4" data-reveal="fade-up">
        <a href="/gallery" class="btn btn-sc-primary btn-lg px-5 sc-btn-advanced gh-btn-3d">
          <i class="fas fa-images me-2"></i>View All <?php echo count($galleryImages); ?> Photos
        </a>
      </div>
    <?php else: ?>
      <div class="text-center mt-4" data-reveal="fade-up">
        <a href="/gallery" class="btn btn-sc-primary btn-lg px-5 sc-btn-advanced gh-btn-3d">
          <i class="fas fa-images me-2"></i>View Full Gallery
        </a>
      </div>
    <?php endif; ?>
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
.gallery-lightbox {
  display: none;
  position: fixed;
  top: 0; left: 0; right: 0; bottom: 0;
  background: rgba(0,0,0,0.95);
  z-index: 99999;
  align-items: center;
  justify-content: center;
}
.gallery-lightbox.active {
  display: flex;
}
.lightbox-close {
  position: absolute;
  top: 20px;
  right: 20px;
  background: none;
  border: none;
  color: #fff;
  font-size: 28px;
  cursor: pointer;
  z-index: 10;
  width: 50px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  transition: background 0.2s;
}
.lightbox-close:hover { background: rgba(255,255,255,0.15); }
.lightbox-nav {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  background: rgba(255,255,255,0.1);
  border: none;
  color: #fff;
  font-size: 24px;
  cursor: pointer;
  z-index: 10;
  width: 50px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  transition: background 0.2s;
}
.lightbox-nav:hover { background: rgba(255,255,255,0.25); }
.lightbox-prev { left: 20px; }
.lightbox-next { right: 20px; }
.lightbox-content {
  max-width: 90vw;
  max-height: 90vh;
  text-align: center;
}
.lightbox-content img {
  max-width: 90vw;
  max-height: 85vh;
  object-fit: contain;
  border-radius: 8px;
  box-shadow: 0 8px 32px rgba(0,0,0,0.5);
}
.lightbox-counter {
  color: rgba(255,255,255,0.7);
  margin-top: 12px;
  font-size: 14px;
}
@media (max-width: 768px) {
  .lightbox-nav { width: 40px; height: 40px; font-size: 18px; }
  .lightbox-prev { left: 8px; }
  .lightbox-next { right: 8px; }
}
</style>

<script>
var homeGalleryImages = <?php echo json_encode(array_values($previewImages)); ?>;
var homeCurrentIndex = 0;

function openHomeLightbox(idx) {
  homeCurrentIndex = idx;
  var lb = document.getElementById('homeLightbox');
  document.getElementById('homeLightboxImg').src = homeGalleryImages[idx];
  document.getElementById('homeLightboxCounter').textContent = (idx + 1) + ' / ' + homeGalleryImages.length;
  lb.classList.add('active');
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

<?php if (!empty($_testimonials)): ?>
<section class="py-5" style="background: var(--sc-light);" data-reveal="fade-up">
  <div class="container">
    <div class="text-center mb-5">
      <span class="sc-badge sc-badge-accent text-uppercase mb-2 d-inline-block">Student Voices</span>
      <h2 class="fw-bold gh-section-title">What Our Students Say</h2>
      <p class="text-muted mt-2">Real experiences from our certified safety professionals</p>
    </div>
    <div class="row g-4">
      <?php foreach ($_testimonials as $_tidx => $_t):
        $delay = 100 + $_tidx * 100;
        $stars = (int)($_t['rating']);
        $initial = mb_strtoupper(mb_substr($_t['name'], 0, 1));
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="zoom-in" data-reveal-delay="<?php echo $delay; ?>">
        <div class="sc-card h-100 p-4 position-relative" style="border-top: 3px solid var(--sc-primary);">
          <div class="position-absolute top-0 end-0 p-3" style="opacity:0.08;font-size:4rem;line-height:1;user-select:none;">&ldquo;</div>
          <div class="d-flex gap-2 mb-3">
            <?php for ($si = 1; $si <= 5; $si++): ?>
              <i class="<?php echo $si <= $stars ? 'fas' : 'far'; ?> fa-star text-warning"></i>
            <?php endfor; ?>
          </div>
          <?php if (!empty($_t['review_text'])): ?>
            <p class="text-muted mb-4" style="font-style:italic;line-height:1.7;">"<?php echo sanitize($_t['review_text']); ?>"</p>
          <?php endif; ?>
          <div class="d-flex align-items-center gap-3 mt-auto">
            <?php if (!empty($_t['avatar_url'])): ?>
              <img src="<?php echo sanitize($_t['avatar_url']); ?>" alt="<?php echo sanitize($_t['name']); ?>"
                class="rounded-circle flex-shrink-0" style="width:48px;height:48px;object-fit:cover;"
                onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
              <div class="rounded-circle flex-shrink-0 d-none align-items-center justify-content-center fw-bold text-white"
                style="width:48px;height:48px;background:var(--sc-gradient-primary);"><?php echo htmlspecialchars($initial); ?></div>
            <?php else: ?>
              <div class="rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center fw-bold text-white"
                style="width:48px;height:48px;background:var(--sc-gradient-primary);"><?php echo htmlspecialchars($initial); ?></div>
            <?php endif; ?>
            <div>
              <div class="fw-semibold"><?php echo sanitize($_t['name']); ?></div>
              <?php if (!empty($_t['course_title'])): ?>
                <div class="text-muted small"><?php echo sanitize($_t['course_title']); ?></div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="py-5 gh-cta-section">
  <div class="gh-cta-float" style="width: 200px; height: 200px; top: -60px; right: 10%;"></div>
  <div class="gh-cta-float" style="width: 120px; height: 120px; bottom: -30px; left: 8%; animation-delay: 2s;"></div>
  <div class="gh-cta-float" style="width: 80px; height: 80px; top: 30%; left: 20%; animation-delay: 4s;"></div>
  <div class="container position-relative" style="z-index: 2;">
    <div class="gh-cta-glass text-center" data-reveal="zoom-in">
      <h2 class="fw-bold text-white mb-3" style="font-size: clamp(1.5rem, 3vw, 2.5rem);"><?php echo sanitize($ctaData['title'] ?? 'Ready to Start Your Safety Career?'); ?></h2>
      <p class="mb-4 lead" style="color: rgba(255,255,255,0.7);"><?php echo sanitize($ctaData['subtitle'] ?? 'Join thousands of safety professionals who trust SafeCore Academy'); ?></p>
      <div class="d-flex justify-content-center gap-3 flex-wrap">
        <a href="<?php echo sanitize($ctaData['cta_primary_link'] ?? '/auth/register'); ?>" class="btn btn-sc-accent btn-lg px-5 py-3 gh-btn-3d sc-btn-advanced sc-magnetic-btn shadow-lg">
          <i class="fas fa-rocket me-2"></i><?php echo sanitize($ctaData['cta_primary_text'] ?? 'Enroll Now'); ?>
        </a>
        <a href="<?php echo sanitize($ctaData['cta_secondary_link'] ?? '/courses'); ?>" class="btn btn-outline-light btn-lg px-5 py-3 sc-btn-advanced sc-magnetic-btn">
          <i class="fas fa-book-open me-2"></i><?php echo sanitize($ctaData['cta_secondary_text'] ?? 'Browse Courses'); ?>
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
?>