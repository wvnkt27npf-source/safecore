<?php global $lang, $siteLogo, $siteName, $siteSettings;
$socialLinks = json_decode($siteSettings['social_links'] ?? '{}', true) ?: [];
$contactEmail = $siteSettings['contact_email'] ?? 'info@safecoreacademy.com';
$contactPhone = $siteSettings['contact_phone'] ?? '+91 98765 43210';
$contactAddress = $siteSettings['contact_address'] ?? 'New Delhi, India';
?>

<footer class="sc-footer mt-5">
  <div class="container py-5">
    <div class="row g-4 g-xl-5">

      <div class="col-lg-4 col-md-12">
        <a href="/" class="text-decoration-none d-flex align-items-center gap-2 mb-3">
          <?php if ($siteLogo): ?>
            <img src="<?php echo sanitize($siteLogo); ?>" alt="Logo" style="max-height:40px;">
          <?php else: ?>
            <i class="fas fa-shield-alt fs-3" style="color: var(--sc-accent);"></i>
          <?php endif; ?>
          <span class="fs-4 fw-bold text-white"><?php echo sanitize($siteName); ?></span>
        </a>
        <p class="sc-footer-tagline"><?php echo sanitize($lang->get('footer.tagline')); ?></p>
        <div class="sc-social-icons mb-4">
          <?php
          $platformIconMap = [
            'facebook'  => 'fab fa-facebook-f',
            'twitter'   => 'fab fa-twitter',
            'linkedin'  => 'fab fa-linkedin-in',
            'youtube'   => 'fab fa-youtube',
            'instagram' => 'fab fa-instagram',
            'pinterest' => 'fab fa-pinterest-p',
            'whatsapp'  => 'fab fa-whatsapp',
            'telegram'  => 'fab fa-telegram-plane',
            'tiktok'    => 'fab fa-tiktok',
            'snapchat'  => 'fab fa-snapchat-ghost',
            'github'    => 'fab fa-github',
            'discord'   => 'fab fa-discord',
            'reddit'    => 'fab fa-reddit-alien',
            'twitch'    => 'fab fa-twitch',
            'quora'     => 'fab fa-quora',
            'medium'    => 'fab fa-medium-m',
            'dribbble'  => 'fab fa-dribbble',
            'behance'   => 'fab fa-behance',
            'website'   => 'fas fa-globe',
            'custom'    => 'fas fa-link',
          ];
          foreach ($socialLinks as $key => $url):
            if (empty($url) || $url === '#') continue;
            $icon = $platformIconMap[$key] ?? 'fas fa-link';
          ?>
          <a href="<?php echo sanitize($url); ?>" target="_blank" rel="noopener" title="<?php echo htmlspecialchars(ucfirst($key), ENT_QUOTES); ?>"><i class="<?php echo $icon; ?>"></i></a>
          <?php endforeach; ?>
          <?php if (empty($socialLinks)): ?>
            <span class="small" style="color:rgba(255,255,255,0.4);">—</span>
          <?php endif; ?>
        </div>
        <h6 class="text-white mb-2 fw-semibold"><?php echo sanitize($lang->get('footer.newsletter')); ?></h6>
        <p class="small mb-2" style="color:rgba(255,255,255,0.5);">Stay updated with our latest courses &amp; safety tips.</p>
        <form class="newsletter-form d-flex" onsubmit="event.preventDefault(); if(typeof toastr!=='undefined') toastr.success('<?php echo sanitize($lang->get('footer.subscribe_success')); ?>');">
          <?php echo csrf_field(); ?>
          <input type="email" class="form-control form-control-sm" placeholder="<?php echo sanitize($lang->get('footer.enter_email')); ?>" required>
          <button type="submit" class="btn btn-sc-accent btn-sm"><?php echo sanitize($lang->get('footer.subscribe')); ?></button>
        </form>
      </div>

      <div class="col-lg-5 col-sm-6">
        <h5><?php echo sanitize($lang->get('footer.quick_links')); ?></h5>
        <div class="row g-0">
          <div class="col-6">
            <ul class="list-unstyled footer-link-list">
              <li><a href="/"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('nav.home')); ?></a></li>
              <li><a href="/about"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('nav.about')); ?></a></li>
              <li><a href="/elearning"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('nav.elearning')); ?></a></li>
              <li><a href="/contact"><i class="fas fa-chevron-right"></i>Contact Us</a></li>
            </ul>
          </div>
          <div class="col-6">
            <ul class="list-unstyled footer-link-list">
              <li><a href="/faq"><i class="fas fa-chevron-right"></i>FAQ</a></li>
              <li><a href="/privacy-policy"><i class="fas fa-chevron-right"></i>Privacy Policy</a></li>
              <li><a href="/refund-policy"><i class="fas fa-chevron-right"></i>Refund Policy</a></li>
              <li><a href="/terms"><i class="fas fa-chevron-right"></i>Terms &amp; Conditions</a></li>
            </ul>
          </div>
        </div>
      </div>

      <div class="col-lg-3 col-md-12">
        <h5><?php echo sanitize($lang->get('footer.contact_us')); ?></h5>
        <ul class="list-unstyled sc-footer-contact">
          <li>
            <div class="sc-footer-contact-icon"><i class="fas fa-map-marker-alt"></i></div>
            <span><?php echo sanitize($contactAddress); ?></span>
          </li>
          <li>
            <div class="sc-footer-contact-icon"><i class="fas fa-phone"></i></div>
            <a href="tel:<?php echo sanitize(preg_replace('/\s+/', '', $contactPhone)); ?>"><?php echo sanitize($contactPhone); ?></a>
          </li>
          <li>
            <div class="sc-footer-contact-icon"><i class="fas fa-envelope"></i></div>
            <a href="mailto:<?php echo sanitize($contactEmail); ?>"><?php echo sanitize($contactEmail); ?></a>
          </li>
          <li>
            <div class="sc-footer-contact-icon"><i class="fas fa-clock"></i></div>
            <span>Mon &ndash; Sat: 9:00 AM &ndash; 6:00 PM</span>
          </li>
        </ul>
        <div class="sc-footer-badge mt-3">
          <div class="d-flex align-items-center gap-2 p-3" style="background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.07);border-radius:12px;">
            <i class="fas fa-shield-alt" style="color:var(--sc-accent);font-size:1.4rem;"></i>
            <div>
              <div class="text-white fw-semibold small">ISO Certified Academy</div>
              <div style="color:rgba(255,255,255,0.45);font-size:0.72rem;">Trusted safety training</div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>

  <div class="sc-footer-bottom">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span>&copy; <?php echo date('Y'); ?> <?php echo sanitize($lang->get('site_name')); ?>. <?php echo sanitize($lang->get('footer.copyright')); ?>.</span>
      <div class="d-flex align-items-center gap-3">
        <a href="/terms" style="color:#6b7280;font-size:0.8rem;text-decoration:none;">Terms</a>
        <a href="/privacy-policy" style="color:#6b7280;font-size:0.8rem;text-decoration:none;">Privacy Policy</a>
        <a href="/refund-policy" style="color:#6b7280;font-size:0.8rem;text-decoration:none;">Refund Policy</a>
        <a href="/verify-certificate" style="color:#6b7280;font-size:0.8rem;text-decoration:none;">Verify Certificate</a>
        <span><?php echo $lang->get('footer.made_in_india'); ?></span>
      </div>
    </div>
  </div>
</footer>

<button id="backToTop" class="sc-back-to-top" title="<?php echo sanitize($lang->get('footer.back_to_top') ?: 'Back to top'); ?>">
  <i class="fas fa-arrow-up"></i>
</button>

<?php
$isAdminPage = strpos($_SERVER['REQUEST_URI'] ?? '', '/admin/') !== false;
$isInstructorPage = strpos($_SERVER['REQUEST_URI'] ?? '', '/instructor/') !== false;
if (!$isAdminPage && !$isInstructorPage) {
    include __DIR__ . '/chat_widget.php';
}
?>
