<?php ob_start(); ?>

<style>
:root {
  --pm-primary: #6366f1;
  --pm-secondary: #8b5cf6;
  --pm-accent: #f59e0b;
  --pm-cyan: #06b6d4;
  --pm-emerald: #10b981;
  --pm-rose: #f43f5e;
  --pm-dark: #0f172a;
  --pm-darker: #020617;
}

.pm-hero {
  min-height: 100vh;
  display: flex;
  align-items: center;
  position: relative;
  overflow: hidden;
  background: var(--pm-darker);
}
.pm-hero::before {
  content: '';
  position: absolute;
  inset: 0;
  background:
    radial-gradient(ellipse 60% 50% at 15% 50%, rgba(99,102,241,0.15) 0%, transparent 60%),
    radial-gradient(ellipse 50% 40% at 85% 30%, rgba(139,92,246,0.1) 0%, transparent 50%),
    radial-gradient(ellipse 40% 60% at 50% 90%, rgba(6,182,212,0.08) 0%, transparent 50%);
}
.pm-grid-bg {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(99,102,241,0.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(99,102,241,0.03) 1px, transparent 1px);
  background-size: 60px 60px;
  mask-image: radial-gradient(ellipse 80% 70% at 50% 50%, black 30%, transparent 80%);
  -webkit-mask-image: radial-gradient(ellipse 80% 70% at 50% 50%, black 30%, transparent 80%);
}
.pm-orb {
  position: absolute;
  border-radius: 50%;
  filter: blur(80px);
  opacity: 0.4;
  animation: pm-orb-float 10s ease-in-out infinite alternate;
}
@keyframes pm-orb-float {
  0% { transform: translate(0, 0) scale(1); }
  100% { transform: translate(30px, -20px) scale(1.1); }
}
.pm-gradient-text {
  background: linear-gradient(135deg, #fff 0%, #a5b4fc 40%, var(--pm-accent) 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}
.pm-accent-text {
  color: var(--pm-accent);
}
.pm-badge-glow {
  background: rgba(99,102,241,0.12);
  border: 1px solid rgba(99,102,241,0.25);
  border-radius: 100px;
  padding: 8px 20px;
  color: #a5b4fc;
  font-size: 0.8rem;
  font-weight: 600;
  letter-spacing: 1.5px;
  text-transform: uppercase;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.pm-badge-glow::before {
  content: '';
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--pm-accent);
  box-shadow: 0 0 10px var(--pm-accent);
  animation: pm-pulse-dot 2s ease-in-out infinite;
}
@keyframes pm-pulse-dot {
  0%, 100% { opacity: 1; transform: scale(1); }
  50% { opacity: 0.5; transform: scale(1.5); }
}
.pm-hero-title {
  font-size: clamp(2.2rem, 5.5vw, 4.5rem);
  font-weight: 800;
  line-height: 1.05;
  letter-spacing: -0.02em;
}
.pm-hero-sub {
  font-size: 1.15rem;
  color: rgba(255,255,255,0.55);
  line-height: 1.7;
  max-width: 540px;
}
.pm-check-list li {
  color: rgba(255,255,255,0.8);
  padding: 6px 0;
  display: flex;
  align-items: center;
  gap: 10px;
}
.pm-check-icon {
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: rgba(16,185,129,0.15);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.pm-check-icon i { font-size: 0.6rem; color: var(--pm-emerald); }
.pm-btn-primary {
  background: linear-gradient(135deg, var(--pm-primary), var(--pm-secondary));
  border: none;
  color: #fff;
  padding: 14px 36px;
  border-radius: 14px;
  font-weight: 700;
  font-size: 0.95rem;
  transition: all 0.3s ease;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  box-shadow: 0 4px 20px rgba(99,102,241,0.35);
}
.pm-btn-primary:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 30px rgba(99,102,241,0.5);
  color: #fff;
}
.pm-btn-outline {
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.15);
  color: #fff;
  padding: 14px 36px;
  border-radius: 14px;
  font-weight: 600;
  font-size: 0.95rem;
  transition: all 0.3s ease;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.pm-btn-outline:hover {
  background: rgba(255,255,255,0.08);
  border-color: rgba(255,255,255,0.3);
  color: #fff;
  transform: translateY(-2px);
}
.pm-hero-visual {
  position: relative;
}
.pm-hero-card {
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 24px;
  overflow: hidden;
  box-shadow: 0 30px 80px rgba(0,0,0,0.4);
}
.pm-hero-card img {
  width: 100%;
  height: 400px;
  object-fit: cover;
  display: block;
}
.pm-float-tag {
  position: absolute;
  background: rgba(15,23,42,0.85);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 14px;
  padding: 12px 16px;
  color: #fff;
  font-size: 0.8rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 8px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.3);
  animation: pm-tag-float 4s ease-in-out infinite;
  z-index: 5;
}
@keyframes pm-tag-float {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-8px); }
}
.pm-float-tag-icon {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.85rem;
}
.pm-stat-inline {
  display: flex;
  gap: 24px;
  flex-wrap: wrap;
  margin-top: 2rem;
}
.pm-stat-item {
  text-align: center;
}
.pm-stat-num {
  font-size: 1.5rem;
  font-weight: 800;
  background: linear-gradient(135deg, #fff, var(--pm-accent));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}
.pm-stat-label {
  font-size: 0.7rem;
  color: rgba(255,255,255,0.4);
  text-transform: uppercase;
  letter-spacing: 1px;
}
.pm-wave-divider { position: relative; margin-top: -1px; }
.pm-wave-divider svg { display: block; width: 100%; }

.pm-section { position: relative; overflow: hidden; }
.pm-section-badge {
  background: linear-gradient(135deg, var(--pm-primary), var(--pm-secondary));
  color: #fff;
  padding: 6px 18px;
  border-radius: 100px;
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 1px;
  text-transform: uppercase;
  display: inline-block;
}
.pm-section-title {
  font-size: clamp(1.6rem, 3.5vw, 2.4rem);
  font-weight: 800;
  letter-spacing: -0.01em;
}
.pm-section-title-line {
  width: 50px;
  height: 4px;
  background: linear-gradient(90deg, var(--pm-primary), var(--pm-accent));
  border-radius: 4px;
  margin: 10px auto 0;
}

.pm-counter-section {
  background: linear-gradient(135deg, var(--pm-dark) 0%, #1e1b4b 100%);
  position: relative;
  overflow: hidden;
}
.pm-counter-card {
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 20px;
  padding: 2rem 1.5rem;
  text-align: center;
  transition: all 0.4s ease;
  position: relative;
}
.pm-counter-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 50%;
  transform: translateX(-50%);
  width: 60px;
  height: 3px;
  border-radius: 0 0 3px 3px;
  background: linear-gradient(90deg, var(--pm-primary), var(--pm-accent));
  opacity: 0;
  transition: opacity 0.3s;
}
.pm-counter-card:hover::before { opacity: 1; }
.pm-counter-card:hover {
  background: rgba(255,255,255,0.08);
  transform: translateY(-6px);
  border-color: rgba(99,102,241,0.2);
}
.pm-counter-icon {
  width: 56px;
  height: 56px;
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1rem;
  font-size: 1.3rem;
}
.pm-counter-num {
  font-size: 2.5rem;
  font-weight: 800;
  color: #fff;
}

.pm-program-card {
  background: var(--sc-card-bg);
  border: 1px solid var(--sc-border);
  border-radius: 20px;
  padding: 1.5rem;
  transition: all 0.4s cubic-bezier(0.16,1,0.3,1);
  position: relative;
  overflow: hidden;
}
.pm-program-card::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: linear-gradient(90deg, var(--pm-primary), var(--pm-accent));
  transform: scaleX(0);
  transform-origin: left;
  transition: transform 0.4s ease;
}
.pm-program-card:hover::after { transform: scaleX(1); }
.pm-program-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 20px 50px rgba(0,0,0,0.1);
  border-color: rgba(99,102,241,0.2);
}
.pm-program-icon {
  width: 48px;
  height: 48px;
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: transform 0.3s;
}
.pm-program-card:hover .pm-program-icon { transform: scale(1.1) rotate(5deg); }

.pm-strength-card {
  background: var(--sc-card-bg);
  border: 1px solid var(--sc-border);
  border-radius: 24px;
  padding: 2rem;
  text-align: center;
  transition: all 0.4s cubic-bezier(0.16,1,0.3,1);
  position: relative;
}
.pm-strength-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 24px 60px rgba(0,0,0,0.08);
  border-color: rgba(99,102,241,0.15);
}
.pm-strength-icon {
  width: 72px;
  height: 72px;
  border-radius: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1.2rem;
  transition: all 0.4s ease;
  position: relative;
}
.pm-strength-card:hover .pm-strength-icon {
  transform: translateY(-4px) scale(1.08);
}
.pm-strength-card:hover .pm-strength-icon::after {
  content: '';
  position: absolute;
  inset: -4px;
  border-radius: 24px;
  border: 2px solid rgba(99,102,241,0.15);
}

.pm-steps-track {
  position: relative;
  display: flex;
  justify-content: center;
  gap: 0;
}
.pm-step-item {
  flex: 1;
  text-align: center;
  position: relative;
  max-width: 160px;
}
.pm-step-connector {
  position: absolute;
  top: 28px;
  left: 50%;
  right: -50%;
  height: 2px;
  background: linear-gradient(90deg, rgba(99,102,241,0.3), rgba(245,158,11,0.3));
  z-index: 0;
}
.pm-step-item:last-child .pm-step-connector { display: none; }
.pm-step-circle {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 0.8rem;
  background: linear-gradient(135deg, var(--pm-primary), var(--pm-secondary));
  color: #fff;
  font-size: 1rem;
  position: relative;
  z-index: 1;
  box-shadow: 0 6px 20px rgba(99,102,241,0.3);
  transition: all 0.3s ease;
}
.pm-step-item:hover .pm-step-circle {
  transform: translateY(-4px) scale(1.1);
  box-shadow: 0 10px 30px rgba(99,102,241,0.5);
}
.pm-step-label {
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--sc-text);
}
.pm-step-badge {
  font-size: 0.6rem;
  background: rgba(99,102,241,0.1);
  color: var(--pm-primary);
  padding: 2px 10px;
  border-radius: 50px;
  font-weight: 700;
}

.pm-faculty-card {
  background: var(--sc-card-bg);
  border: 1px solid var(--sc-border);
  border-radius: 24px;
  padding: 2rem 1.5rem;
  text-align: center;
  transition: all 0.4s ease;
  position: relative;
  overflow: hidden;
}
.pm-faculty-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 20px 50px rgba(0,0,0,0.1);
}
.pm-faculty-avatar {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.6rem;
  font-weight: 700;
  color: #fff;
  margin: 0 auto 1rem;
  position: relative;
}
.pm-faculty-avatar::before {
  content: '';
  position: absolute;
  inset: -3px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--pm-primary), var(--pm-accent));
  z-index: -1;
}
.pm-faculty-social {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: rgba(99,102,241,0.06);
  color: var(--sc-text-muted);
  transition: all 0.3s ease;
  text-decoration: none;
  border: 1px solid transparent;
}
.pm-faculty-social:hover {
  background: rgba(99,102,241,0.15);
  color: var(--pm-primary);
  border-color: rgba(99,102,241,0.2);
}

.pm-accred-card {
  background: var(--sc-card-bg);
  border: 1px solid var(--sc-border);
  border-radius: 20px;
  padding: 2rem;
  text-align: center;
  transition: all 0.4s ease;
}
.pm-accred-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 16px 40px rgba(0,0,0,0.08);
  border-color: rgba(99,102,241,0.15);
}
.pm-accred-icon {
  width: 64px;
  height: 64px;
  border-radius: 18px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1rem;
  transition: transform 0.3s;
}
.pm-accred-card:hover .pm-accred-icon { transform: scale(1.1); }

.pm-gallery-item {
  border-radius: 16px;
  overflow: hidden;
  position: relative;
  aspect-ratio: 1;
  cursor: pointer;
  transition: all 0.4s ease;
}
.pm-gallery-item:hover { transform: scale(1.04); box-shadow: 0 12px 30px rgba(0,0,0,0.15); z-index: 2; }
.pm-gallery-item img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s; }
.pm-gallery-item:hover img { transform: scale(1.12); }
.pm-gallery-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, rgba(99,102,241,0.8) 0%, transparent 60%);
  opacity: 0;
  transition: opacity 0.3s;
  display: flex;
  align-items: flex-end;
  padding: 1rem;
}
.pm-gallery-item:hover .pm-gallery-overlay { opacity: 1; }

.pm-cta-section {
  background: linear-gradient(135deg, var(--pm-dark) 0%, #1e1b4b 100%);
  position: relative;
  overflow: hidden;
}
.pm-cta-box {
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 32px;
  padding: 3.5rem;
  text-align: center;
  position: relative;
  z-index: 1;
}
.pm-cta-glow {
  position: absolute;
  width: 300px;
  height: 300px;
  border-radius: 50%;
  filter: blur(120px);
  opacity: 0.15;
}

.gallery-lightbox-pm { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.95); z-index:99999; align-items:center; justify-content:center; }
.gallery-lightbox-pm.active { display:flex; }
.gallery-lightbox-pm .lb-close { position:absolute; top:20px; right:20px; background:none; border:none; color:#fff; font-size:28px; cursor:pointer; width:50px; height:50px; display:flex; align-items:center; justify-content:center; border-radius:50%; }
.gallery-lightbox-pm .lb-close:hover { background:rgba(255,255,255,0.15); }
.gallery-lightbox-pm .lb-nav { position:absolute; top:50%; transform:translateY(-50%); background:rgba(255,255,255,0.1); border:none; color:#fff; font-size:22px; cursor:pointer; width:50px; height:50px; display:flex; align-items:center; justify-content:center; border-radius:50%; }
.gallery-lightbox-pm .lb-nav:hover { background:rgba(255,255,255,0.25); }
.gallery-lightbox-pm .lb-prev { left:20px; }
.gallery-lightbox-pm .lb-next { right:20px; }
.gallery-lightbox-pm .lb-content { max-width:90vw; max-height:90vh; text-align:center; }
.gallery-lightbox-pm .lb-content img { max-width:90vw; max-height:85vh; object-fit:contain; border-radius:8px; }
.gallery-lightbox-pm .lb-counter { color:rgba(255,255,255,0.7); margin-top:10px; font-size:14px; }

@media (max-width:991.98px) {
  .pm-orb { animation:none!important; }
  .pm-float-tag { animation:none!important; }
  .pm-program-card:hover,
  .pm-strength-card:hover,
  .pm-faculty-card:hover,
  .pm-counter-card:hover,
  .pm-accred-card:hover { transform:none!important; }
}
@media (max-width:767.98px) {
  .pm-hero { min-height:auto; padding-top:1rem; padding-bottom:2rem; }
  .pm-hero .container { padding-top:0.5rem!important; padding-bottom:1rem!important; }
  .pm-hero-title { font-size:clamp(1.8rem,7vw,2.5rem)!important; }
  .pm-hero-sub { font-size:0.95rem; }
  .pm-btn-primary, .pm-btn-outline { padding:10px 22px; font-size:0.85rem; }
  .pm-stat-inline { gap:16px; }
  .pm-stat-num { font-size:1.2rem; }
  .pm-counter-card { padding:1.2rem 0.8rem; }
  .pm-counter-num { font-size:1.8rem; }
  .pm-counter-icon { width:42px; height:42px; font-size:1rem; }
  .pm-strength-card { padding:1.2rem; }
  .pm-strength-icon { width:54px; height:54px; border-radius:16px; }
  .pm-faculty-card { padding:1.2rem; }
  .pm-faculty-avatar { width:60px; height:60px; font-size:1.2rem; }
  .pm-cta-box { padding:1.5rem; border-radius:20px; }
  .pm-steps-track { flex-wrap:wrap; gap:12px; }
  .pm-step-connector { display:none; }
  .pm-step-item { flex:0 0 calc(33.33% - 8px); max-width:none; }
  .pm-step-circle { width:42px; height:42px; font-size:0.8rem; }
  .pm-step-label { font-size:0.65rem; }
  .pm-float-tag { display:none; }
  .pm-program-card { padding:1rem; }
  section.py-5 { padding-top:2rem!important; padding-bottom:2rem!important; }
  .pm-accred-card { padding:1.2rem; }
  .pm-accred-icon { width:48px; height:48px; }
}
</style>

<section class="pm-hero">
  <div class="pm-grid-bg"></div>
  <div class="pm-orb" style="width:400px;height:400px;top:-100px;right:-100px;background:var(--pm-primary);"></div>
  <div class="pm-orb" style="width:300px;height:300px;bottom:-50px;left:-80px;background:var(--pm-secondary);animation-delay:3s;"></div>
  <div class="pm-orb" style="width:200px;height:200px;top:40%;left:60%;background:var(--pm-cyan);animation-delay:6s;"></div>

  <div class="container position-relative py-5" style="z-index:2;">
    <div class="row align-items-center g-5">
      <div class="col-lg-7 text-white">
        <div class="pm-badge-glow mb-4" data-reveal="fade-right" data-reveal-delay="100">
          <?php echo sanitize($heroData['badge_text'] ?? '#1 Safety Academy'); ?>
        </div>
        <h1 class="pm-hero-title pm-gradient-text mb-3" data-reveal="fade-up" data-reveal-delay="200"><?php echo sanitize($heroData['title'] ?? 'SafeCore Safety Academy'); ?></h1>
        <?php
        $typewriterTexts = $heroData['typewriter_texts'] ?? 'Professional Safety Training,Industrial Safety Experts,Certified & Recognized Programs,Your Career in Safety Starts Here';
        $typewriterPipe = str_replace(',', '|', $typewriterTexts);
        ?>
        <h4 class="fw-light mb-3" style="color:rgba(255,255,255,0.7);" data-reveal="fade-up" data-reveal-delay="300">
          <span class="sc-typewriter" data-texts="<?php echo sanitize($typewriterPipe); ?>"></span>
          <span class="d-inline-block" style="border-right:2px solid var(--pm-accent);animation:sc-typewriter-cursor 1s step-end infinite;width:2px;height:1.2em;vertical-align:text-bottom;"></span>
        </h4>
        <p class="pm-hero-sub mb-4" data-reveal="fade-up" data-reveal-delay="400"><?php echo sanitize($heroData['description'] ?? 'We are committed to developing safety skills, awareness, and compliance through practical, industry-focused training programs.'); ?></p>
        <?php $heroChecklist = $heroData['checklist'] ?? ['Industrial Safety Training', 'Certified & Experienced Trainers', 'Practical + Site-Oriented Approach']; ?>
        <ul class="list-unstyled pm-check-list mb-4" data-reveal="fade-up" data-reveal-delay="500">
          <?php foreach ($heroChecklist as $checkItem): ?>
          <li>
            <span class="pm-check-icon"><i class="fas fa-check"></i></span>
            <?php echo sanitize($checkItem); ?>
          </li>
          <?php endforeach; ?>
        </ul>
        <div class="d-flex flex-wrap gap-3 mb-4" data-reveal="fade-up" data-reveal-delay="600">
          <a href="<?php echo sanitize($heroData['cta_primary_link'] ?? '/auth/register'); ?>" class="pm-btn-primary">
            <i class="fas fa-user-plus"></i><?php echo sanitize($heroData['cta_primary_text'] ?? $lang->get('courses.enroll_now')); ?>
          </a>
          <a href="<?php echo sanitize($heroData['cta_secondary_link'] ?? '/about'); ?>" class="pm-btn-outline">
            <i class="fas fa-envelope"></i><?php echo sanitize($heroData['cta_secondary_text'] ?? 'Contact Us'); ?>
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
        <div class="pm-stat-inline" data-reveal="fade-up" data-reveal-delay="700">
          <?php foreach ($heroStats as $hs): ?>
          <div class="pm-stat-item">
            <div class="pm-stat-num"><span class="sc-counter" data-target="<?php echo sanitize($hs['value']); ?>">0</span><?php echo sanitize($hs['suffix'] ?? '+'); ?></div>
            <div class="pm-stat-label"><?php echo sanitize($hs['label']); ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="col-lg-5 d-none d-lg-block">
        <div class="pm-hero-visual" data-reveal="zoom-in" data-reveal-delay="400">
          <div class="pm-hero-card">
            <img src="<?php echo sanitize($heroData['hero_image'] ?? '/assets/images/training_classroom.webp'); ?>" alt="Safety Training" loading="lazy">
          </div>
          <?php
          $floatingBadges = $heroData['floating_badges'] ?? [
              ['icon' => 'fa-hard-hat', 'text' => 'ISO Certified', 'position' => 'top-right'],
              ['icon' => 'fa-award', 'text' => 'AICTE Approved', 'position' => 'bottom-left'],
              ['icon' => 'fa-users', 'text' => '5000+ Students', 'position' => 'middle-right'],
          ];
          $tagPos = [
              'top-right' => 'top:-15px;right:-20px;',
              'bottom-left' => 'bottom:30px;left:-25px;animation-delay:1.5s;',
              'middle-right' => 'top:45%;right:-30px;animation-delay:3s;',
          ];
          $tagColors = ['rgba(99,102,241,0.2)', 'rgba(16,185,129,0.2)', 'rgba(245,158,11,0.2)'];
          $tagIconColors = ['var(--pm-primary)', 'var(--pm-emerald)', 'var(--pm-accent)'];
          foreach ($floatingBadges as $fi => $fb):
              $pos = $fb['position'] ?? 'top-right';
              $style = $tagPos[$pos] ?? $tagPos['top-right'];
          ?>
          <div class="pm-float-tag" style="<?php echo $style; ?>">
            <span class="pm-float-tag-icon" style="background:<?php echo $tagColors[$fi % 3]; ?>;">
              <i class="fas <?php echo sanitize($fb['icon'] ?? 'fa-star'); ?>" style="color:<?php echo $tagIconColors[$fi % 3]; ?>;"></i>
            </span>
            <?php echo sanitize($fb['text'] ?? ''); ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="pm-wave-divider">
    <svg viewBox="0 0 1440 80" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M0 40L48 37C96 34 192 28 288 30C384 32 480 42 576 47C672 52 768 52 864 47C960 42 1056 32 1152 28C1248 24 1344 26 1392 27L1440 28V80H0Z" fill="var(--sc-body-bg)"/>
    </svg>
  </div>
</section>

<?php
$courses = $db->getAll('courses');
$activeCourses = array_filter($courses, function($c) { return ($c['status'] ?? '') === 'active'; });
$programColors = ['var(--pm-primary)', 'var(--pm-secondary)', 'var(--pm-accent)', 'var(--pm-cyan)', 'var(--pm-emerald)', 'var(--pm-rose)'];
?>
<section class="py-5 pm-section">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="pm-section-badge mb-3">Explore Programs</span>
      <h2 class="pm-section-title mt-3">Our Training Programs</h2>
      <div class="pm-section-title-line"></div>
    </div>
    <div class="row g-4">
      <?php
      $delay = 100;
      $idx = 0;
      foreach ($activeCourses as $course):
        $color = $programColors[$idx % count($programColors)];
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="pm-program-card h-100">
          <div class="d-flex align-items-start gap-3 mb-3">
            <div class="pm-program-icon" style="background:<?php echo $color; ?>12;">
              <i class="fas fa-graduation-cap fa-lg" style="color:<?php echo $color; ?>;"></i>
            </div>
            <div>
              <h5 class="fw-semibold mb-1" style="font-size:1rem;"><?php echo sanitize($course['title'] ?? ''); ?></h5>
              <p class="text-muted small mb-2"><?php echo sanitize(mb_strimwidth($course['description'] ?? '', 0, 100, '...')); ?></p>
              <div class="d-flex gap-2 mb-2">
                <?php if (!empty($course['mode']) && stripos($course['mode'], 'online') !== false): ?>
                <span class="badge" style="background:rgba(16,185,129,0.1);color:var(--pm-emerald);font-size:0.7rem;"><i class="fas fa-laptop me-1"></i>Online</span>
                <?php endif; ?>
                <?php if (!empty($course['mode']) && stripos($course['mode'], 'offline') !== false): ?>
                <span class="badge" style="background:rgba(99,102,241,0.1);color:var(--pm-primary);font-size:0.7rem;"><i class="fas fa-building me-1"></i>Offline</span>
                <?php endif; ?>
                <?php if (empty($course['mode'])): ?>
                <span class="badge" style="background:rgba(16,185,129,0.1);color:var(--pm-emerald);font-size:0.7rem;"><i class="fas fa-laptop me-1"></i>Online</span>
                <span class="badge" style="background:rgba(99,102,241,0.1);color:var(--pm-primary);font-size:0.7rem;"><i class="fas fa-building me-1"></i>Offline</span>
                <?php endif; ?>
              </div>
              <a href="/courses" class="btn btn-sm rounded-pill" style="border:1px solid <?php echo $color; ?>;color:<?php echo $color; ?>;font-size:0.78rem;padding:4px 14px;">View Details <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
          </div>
        </div>
      </div>
      <?php $delay += 100; $idx++; endforeach; ?>
      <?php if (empty($activeCourses)):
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
          $color = $programColors[$si % count($programColors)];
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="pm-program-card h-100">
          <div class="d-flex align-items-start gap-3">
            <div class="pm-program-icon" style="background:<?php echo $color; ?>12;">
              <i class="fas <?php echo $sp['icon']; ?> fa-lg" style="color:<?php echo $color; ?>;"></i>
            </div>
            <div>
              <h5 class="fw-semibold mb-1" style="font-size:1rem;"><?php echo sanitize($sp['title']); ?></h5>
              <p class="text-muted small mb-2"><?php echo sanitize($sp['desc']); ?></p>
              <a href="/courses" class="btn btn-sm rounded-pill" style="border:1px solid <?php echo $color; ?>;color:<?php echo $color; ?>;font-size:0.78rem;padding:4px 14px;">View Details <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
          </div>
        </div>
      </div>
      <?php $delay += 100; endforeach; endif; ?>
    </div>
  </div>
</section>

<?php
$strengthItems = $strengthsData['items'] ?? [
    ['icon' => 'fa-certificate', 'title' => 'Government Recognized Certifications', 'desc' => 'All certifications are recognized by government bodies and industry standards.'],
    ['icon' => 'fa-laptop-code', 'title' => 'Online & Offline Learning', 'desc' => 'Flexible learning modes - attend classes online or join campus for hands-on training.'],
    ['icon' => 'fa-chalkboard-teacher', 'title' => 'Expert Instructors', 'desc' => 'Learn from industry veterans with decades of real-world safety experience.'],
    ['icon' => 'fa-hard-hat', 'title' => 'Practical Approach', 'desc' => 'Training emphasizes practical application with real site scenarios.'],
    ['icon' => 'fa-briefcase', 'title' => 'Placement Support', 'desc' => 'Career guidance, resume building, and placement assistance.'],
    ['icon' => 'fa-indian-rupee-sign', 'title' => 'Affordable Fees', 'desc' => 'Quality education at competitive prices with flexible payment options.'],
];
$strengthColors = ['var(--pm-primary)', 'var(--pm-cyan)', 'var(--pm-accent)', 'var(--pm-emerald)', 'var(--pm-secondary)', 'var(--pm-rose)'];
?>
<section class="py-5 pm-section" style="background:var(--sc-light);">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="pm-section-badge mb-3"><?php echo sanitize($strengthsData['section_badge'] ?? 'Our Strengths'); ?></span>
      <h2 class="pm-section-title mt-3"><?php echo sanitize($strengthsData['section_title'] ?? $lang->get('home.why_choose_us')); ?></h2>
      <div class="pm-section-title-line"></div>
    </div>
    <div class="row g-4">
      <?php $delay = 100; foreach ($strengthItems as $si => $item):
        $c = $item['color'] ?? $strengthColors[$si % count($strengthColors)];
      ?>
      <div class="col-lg-4 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="pm-strength-card h-100">
          <div class="pm-strength-icon" style="background:<?php echo $c; ?>10;box-shadow:0 6px 20px <?php echo $c; ?>15;">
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
<section class="py-5 pm-section">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="pm-section-badge mb-3"><?php echo sanitize($approachData['section_badge'] ?? 'How It Works'); ?></span>
      <h2 class="pm-section-title mt-3"><?php echo sanitize($approachData['section_title'] ?? 'Our Approach'); ?></h2>
      <div class="pm-section-title-line"></div>
      <p class="text-muted mt-3"><?php echo sanitize($approachData['section_subtitle'] ?? 'Your journey from enrollment to certification in 6 simple steps'); ?></p>
    </div>
    <div class="pm-steps-track" data-reveal="fade-up" data-reveal-delay="200">
      <?php foreach ($approachSteps as $step): ?>
      <div class="pm-step-item">
        <div class="pm-step-connector"></div>
        <div class="pm-step-circle">
          <i class="fas <?php echo sanitize($step['icon']); ?>"></i>
        </div>
        <div class="pm-step-badge mb-1">Step <?php echo sanitize($step['num']); ?></div>
        <div class="pm-step-label"><?php echo sanitize($step['label']); ?></div>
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
$counterColors = ['var(--pm-primary)', 'var(--pm-accent)', 'var(--pm-cyan)', 'var(--pm-emerald)'];
?>
<section class="py-5 pm-counter-section">
  <div class="pm-cta-glow" style="background:var(--pm-primary);top:-50px;right:10%;"></div>
  <div class="pm-cta-glow" style="background:var(--pm-secondary);bottom:-50px;left:10%;"></div>
  <div class="container position-relative" style="z-index:2;">
    <div class="text-center mb-5" data-reveal="fade-up">
      <h2 class="fw-bold text-white pm-section-title"><?php echo sanitize($counterData['section_title'] ?? $lang->get('home.academic_excellence')); ?></h2>
      <div class="pm-section-title-line"></div>
    </div>
    <div class="row g-4 text-white text-center">
      <?php $delay = 100; foreach ($counterItems as $ci => $stat):
        $cc = $counterColors[$ci % count($counterColors)];
      ?>
      <div class="col-lg-3 col-md-6 col-6" data-reveal="zoom-in" data-reveal-delay="<?php echo $delay; ?>">
        <div class="pm-counter-card">
          <div class="pm-counter-icon" style="background:<?php echo $cc; ?>15;">
            <i class="fas <?php echo sanitize($stat['icon']); ?>" style="color:<?php echo $cc; ?>;"></i>
          </div>
          <div class="pm-counter-num"><span class="sc-counter" data-target="<?php echo sanitize($stat['value']); ?>">0</span><span style="font-size:1.2rem;"><?php echo sanitize($stat['suffix'] ?? '+'); ?></span></div>
          <p class="mt-2 mb-0 small" style="color:rgba(255,255,255,0.5);"><?php echo sanitize($stat['label']); ?></p>
        </div>
      </div>
      <?php $delay += 150; endforeach; ?>
    </div>
  </div>
</section>

<?php
$defaultBgs = ['linear-gradient(135deg,#6366f1,#8b5cf6)', 'linear-gradient(135deg,#f59e0b,#f97316)', 'linear-gradient(135deg,#06b6d4,#0891b2)', 'linear-gradient(135deg,#10b981,#059669)'];
$facultyMembers = $facultyData['members'] ?? [
    ['name' => 'Dr. Rajesh Kumar', 'role' => 'Director', 'initials' => 'RK'],
    ['name' => 'Prof. Anita Sharma', 'role' => 'Head - ' . $wingAcademicLabel . ' Wing', 'initials' => 'AS'],
    ['name' => 'Mr. Vikram Singh', 'role' => 'Head - ' . $wingVocationalLabel . ' Wing', 'initials' => 'VS'],
    ['name' => 'Dr. Priya Patel', 'role' => 'Head - R&D', 'initials' => 'PP'],
];
?>
<section class="py-5 pm-section">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="pm-section-badge mb-3"><?php echo sanitize($facultyData['section_badge'] ?? 'Meet Our Team'); ?></span>
      <h2 class="pm-section-title mt-3"><?php echo sanitize($facultyData['section_title'] ?? 'Our Faculty'); ?></h2>
      <div class="pm-section-title-line"></div>
    </div>
    <div class="row g-4 justify-content-center">
      <?php $delay = 100; foreach ($facultyMembers as $fi => $member):
        $bg = $member['bg'] ?? ($defaultBgs[$fi % count($defaultBgs)]);
      ?>
      <div class="col-lg-3 col-md-6" data-reveal="fade-up" data-reveal-delay="<?php echo $delay; ?>">
        <div class="pm-faculty-card h-100">
          <div class="pm-faculty-avatar" style="background:<?php echo $bg; ?>;">
            <?php echo sanitize($member['initials'] ?? ''); ?>
          </div>
          <h5 class="fw-semibold mb-1" style="font-size:1rem;"><?php echo sanitize($member['name']); ?></h5>
          <p class="text-muted small mb-3"><?php echo sanitize($member['role']); ?></p>
          <div class="d-flex justify-content-center gap-2">
            <a href="#" class="pm-faculty-social"><i class="fab fa-linkedin"></i></a>
            <a href="#" class="pm-faculty-social"><i class="fas fa-envelope"></i></a>
          </div>
        </div>
      </div>
      <?php $delay += 150; endforeach; ?>
    </div>
  </div>
</section>

<section class="py-5 pm-section" style="background:var(--sc-light);">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="pm-section-badge mb-3">Trust & Quality</span>
      <h2 class="pm-section-title mt-3">Certifications &amp; Accreditations</h2>
      <div class="pm-section-title-line"></div>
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
        <div class="pm-accred-card h-100">
          <div class="pm-accred-icon" style="background:<?php echo sanitize($acc['color'] ?? '#6366f1'); ?>12;">
            <i class="fas <?php echo sanitize($acc['icon'] ?? 'fa-award'); ?> fa-2x" style="color:<?php echo sanitize($acc['color'] ?? '#6366f1'); ?>;"></i>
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
<section class="py-5 pm-section">
  <div class="container">
    <div class="text-center mb-5" data-reveal="fade-up">
      <span class="pm-section-badge mb-3">Our Activities</span>
      <h2 class="pm-section-title mt-3">Site Visits & Offline Training</h2>
      <div class="pm-section-title-line"></div>
      <p class="text-muted mt-2">Real-world industrial safety training and hands-on site visit sessions</p>
    </div>
    <div class="row g-3">
      <?php $gDelay = 100; foreach ($previewImages as $gIdx => $gImg): ?>
      <div class="col-6 col-md-3" data-reveal="fade-up" data-reveal-delay="<?php echo $gDelay; ?>">
        <div class="pm-gallery-item" onclick="openPmLightbox(<?php echo $gIdx; ?>)">
          <img src="<?php echo sanitize($gImg); ?>" alt="Training Photo" loading="lazy">
          <div class="pm-gallery-overlay">
            <span class="text-white fw-semibold small"><i class="fas fa-expand me-1"></i>View</span>
          </div>
        </div>
      </div>
      <?php $gDelay += 50; endforeach; ?>
    </div>
    <div class="text-center mt-4" data-reveal="fade-up">
      <a href="/gallery" class="pm-btn-primary">
        <i class="fas fa-images"></i>View Full Gallery
      </a>
    </div>
  </div>
</section>

<div class="gallery-lightbox-pm" id="pmLightbox" onclick="closePmLightbox(event)">
  <button class="lb-close" onclick="closePmLightbox(event)"><i class="fas fa-times"></i></button>
  <button class="lb-nav lb-prev" onclick="event.stopPropagation();navPmLightbox(-1)"><i class="fas fa-chevron-left"></i></button>
  <button class="lb-nav lb-next" onclick="event.stopPropagation();navPmLightbox(1)"><i class="fas fa-chevron-right"></i></button>
  <div class="lb-content" onclick="event.stopPropagation()">
    <img id="pmLbImg" src="" alt="Gallery Photo">
    <div class="lb-counter" id="pmLbCounter"></div>
  </div>
</div>

<script>
var pmGalleryImages = <?php echo json_encode(array_values($previewImages)); ?>;
var pmCurrentIndex = 0;
function openPmLightbox(idx) {
  pmCurrentIndex = idx;
  document.getElementById('pmLbImg').src = pmGalleryImages[idx];
  document.getElementById('pmLbCounter').textContent = (idx+1) + ' / ' + pmGalleryImages.length;
  document.getElementById('pmLightbox').classList.add('active');
  document.body.style.overflow = 'hidden';
}
function closePmLightbox(e) {
  if(e) e.stopPropagation();
  document.getElementById('pmLightbox').classList.remove('active');
  document.body.style.overflow = '';
}
function navPmLightbox(dir) {
  pmCurrentIndex = (pmCurrentIndex + dir + pmGalleryImages.length) % pmGalleryImages.length;
  document.getElementById('pmLbImg').src = pmGalleryImages[pmCurrentIndex];
  document.getElementById('pmLbCounter').textContent = (pmCurrentIndex+1) + ' / ' + pmGalleryImages.length;
}
document.addEventListener('keydown', function(e) {
  if(!document.getElementById('pmLightbox').classList.contains('active')) return;
  if(e.key==='Escape') closePmLightbox(e);
  if(e.key==='ArrowLeft') navPmLightbox(-1);
  if(e.key==='ArrowRight') navPmLightbox(1);
});
</script>
<?php endif; ?>

<section class="py-5 pm-cta-section">
  <div class="pm-cta-glow" style="background:var(--pm-primary);top:-80px;right:15%;"></div>
  <div class="pm-cta-glow" style="background:var(--pm-accent);bottom:-80px;left:15%;"></div>
  <div class="container position-relative" style="z-index:2;">
    <div class="pm-cta-box" data-reveal="zoom-in">
      <h2 class="fw-bold text-white mb-3" style="font-size:clamp(1.5rem,3vw,2.5rem);"><?php echo sanitize($ctaData['title'] ?? 'Ready to Start Your Safety Career?'); ?></h2>
      <p class="mb-4 lead" style="color:rgba(255,255,255,0.55);"><?php echo sanitize($ctaData['subtitle'] ?? 'Join thousands of safety professionals who trust SafeCore Academy'); ?></p>
      <div class="d-flex justify-content-center gap-3 flex-wrap">
        <a href="<?php echo sanitize($ctaData['cta_primary_link'] ?? '/auth/register'); ?>" class="pm-btn-primary" style="padding:16px 40px;">
          <i class="fas fa-rocket"></i><?php echo sanitize($ctaData['cta_primary_text'] ?? 'Enroll Now'); ?>
        </a>
        <a href="<?php echo sanitize($ctaData['cta_secondary_link'] ?? '/courses'); ?>" class="pm-btn-outline" style="padding:16px 40px;">
          <i class="fas fa-book-open"></i><?php echo sanitize($ctaData['cta_secondary_text'] ?? 'Browse Courses'); ?>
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
          <a href="#" id="certDocOpen" target="_blank" class="btn btn-sm btn-outline-light" title="Open in new tab"><i class="fas fa-external-link-alt"></i></a>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
      </div>
      <div class="modal-body p-0" style="min-height:400px;background:#f5f5f5;">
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
?>
