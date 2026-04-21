<?php
global $lang, $db;
$pageTitle = 'Privacy Policy';
$pageDescription = 'Privacy Policy for SafeCore Safety Academy. Learn how we collect, use, and protect your personal information.';

$_pageContent = $db->where('page_content', 'page', 'privacy-policy');
$_pageData = [];
foreach ($_pageContent as $_pc) {
    $_pageData[$_pc['section']] = json_decode($_pc['content'], true);
}

$_introData    = $_pageData['intro']    ?? [];
$_sectionsData = $_pageData['sections']['sections'] ?? [];

$_introTitle  = $_introData['title']        ?? 'Privacy Policy';
$_introText   = $_introData['description']  ?? 'At SafeCore Safety Academy, we are committed to protecting your privacy. This policy explains how we collect, use, and safeguard your personal information.';
$_lastUpdated = $_introData['last_updated'] ?? 'April 2024';

$_defaultSections = [
    ['title' => 'Information We Collect', 'content' => "We collect information you provide directly to us, such as:\n• Full name, email address, phone number and mailing address\n• Payment and billing information\n• Enrollment details and course progress\n• Identity documents submitted for admission", 'icon' => 'fa-database'],
    ['title' => 'How We Use Your Information', 'content' => "We use your information to:\n• Process enrollments and payments\n• Communicate about courses, exams and certifications\n• Provide customer support\n• Send important administrative notices\n• Improve our services and user experience", 'icon' => 'fa-cogs'],
    ['title' => 'Data Security', 'content' => "We implement industry-standard security measures to protect your personal data against unauthorized access, alteration, disclosure, or destruction. Your data is stored on secure servers and transmitted using SSL encryption.", 'icon' => 'fa-shield-alt'],
    ['title' => 'Cookies', 'content' => "Our website uses cookies to enhance your browsing experience. Cookies are small text files stored on your device. You may disable cookies in your browser settings, though some features of the site may not function properly without them.", 'icon' => 'fa-cookie-bite'],
    ['title' => 'Third-Party Disclosure', 'content' => "We do not sell, trade, or otherwise transfer your personally identifiable information to outside parties, except as necessary to provide our services (e.g., payment processors) or as required by law.", 'icon' => 'fa-handshake'],
    ['title' => 'Your Rights', 'content' => "You have the right to:\n• Access and review the personal information we hold about you\n• Request correction of inaccurate data\n• Request deletion of your personal data\n• Opt out of marketing communications at any time\n\nTo exercise these rights, contact us at info@safecoresafety.com", 'icon' => 'fa-user-shield'],
];

$_sections = !empty($_sectionsData) ? $_sectionsData : $_defaultSections;

ob_start();
?>

<section class="py-4" style="background: var(--sc-gradient-primary);">
  <div class="container">
    <div class="text-white py-3">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2">
          <li class="breadcrumb-item"><a href="/" class="text-white-50"><i class="fas fa-home me-1"></i>Home</a></li>
          <li class="breadcrumb-item text-white active">Privacy Policy</li>
        </ol>
      </nav>
      <h1 class="fw-bold mb-0"><i class="fas fa-shield-alt me-2"></i><?php echo sanitize($_introTitle); ?></h1>
      <p class="mb-0 opacity-75 mt-1"><small><i class="fas fa-calendar-alt me-1"></i>Last Updated: <?php echo sanitize($_lastUpdated); ?></small></p>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-10">

        <div class="sc-card shadow-sm p-4 mb-4" data-reveal="fade-up">
          <p class="text-muted mb-0" style="font-size: 1.05rem; line-height: 1.8;"><?php echo nl2br(sanitize($_introText)); ?></p>
        </div>

        <?php foreach ($_sections as $idx => $sec): ?>
        <div class="sc-card sc-card-hover-advanced shadow-sm mb-3" data-reveal="fade-up" data-reveal-delay="<?php echo ($idx + 1) * 50; ?>">
          <div class="p-4">
            <h5 class="fw-bold mb-3">
              <i class="fas <?php echo sanitize($sec['icon'] ?? 'fa-file-alt'); ?> me-2" style="color: var(--sc-primary);"></i>
              <?php echo sanitize($sec['title'] ?? ''); ?>
            </h5>
            <p class="text-muted mb-0" style="line-height: 1.8; white-space: pre-line;"><?php echo sanitize($sec['content'] ?? ''); ?></p>
          </div>
        </div>
        <?php endforeach; ?>

        <div class="sc-card p-4 mt-4 text-center" style="background: rgba(var(--sc-primary-rgb),0.04); border: 1px solid rgba(var(--sc-primary-rgb),0.12);">
          <p class="text-muted mb-2">Questions about our Privacy Policy?</p>
          <a href="/contact" class="btn btn-primary btn-sm px-4"><i class="fas fa-envelope me-1"></i>Contact Us</a>
        </div>

      </div>
    </div>
  </div>
</section>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
