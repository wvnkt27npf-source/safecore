<?php
global $lang, $db;
$pageTitle = 'Refund Policy';
$pageDescription = 'Refund Policy for SafeCore Safety Academy courses and training programs.';

$_pageContent = $db->where('page_content', 'page', 'refund-policy');
$_pageData = [];
foreach ($_pageContent as $_pc) {
    $_pageData[$_pc['section']] = json_decode($_pc['content'], true);
}

$_introData    = $_pageData['intro']    ?? [];
$_sectionsData = $_pageData['sections']['sections'] ?? [];

$_introTitle  = $_introData['title']        ?? 'Refund Policy';
$_introText   = $_introData['description']  ?? 'We want you to be completely satisfied with your training at SafeCore Safety Academy. Please read our refund policy carefully before enrolling.';
$_lastUpdated = $_introData['last_updated'] ?? 'April 2024';

$_defaultSections = [
    ['title' => 'Eligibility for Refund', 'content' => "Refund requests are eligible under the following conditions:\n• Request submitted within 7 days of enrollment\n• Student has not accessed more than 20% of course content\n• Course has not yet commenced for offline/batch programs\n• Payment was made directly through our official website", 'icon' => 'fa-check-circle'],
    ['title' => 'Non-Refundable Cases', 'content' => "The following are not eligible for refunds:\n• Requests made after 7 days of enrollment\n• Courses that have been completed or certificate issued\n• Offline programs after the batch commencement date\n• Exam fees and re-examination fees\n• Discounted or scholarship-based enrollments", 'icon' => 'fa-times-circle'],
    ['title' => 'Refund Process', 'content' => "To request a refund:\n1. Send a written request to accounts@safecoresafety.com\n2. Include your name, enrollment ID, and reason for refund\n3. Our team will review your request within 3 business days\n4. Approved refunds will be processed to the original payment method", 'icon' => 'fa-tasks'],
    ['title' => 'Refund Timeline', 'content' => "Once a refund is approved:\n• Credit/Debit card payments: 5–7 business days\n• Net banking / UPI: 3–5 business days\n• Bank transfer: 7–10 business days\n\nTimelines may vary depending on your bank or payment provider.", 'icon' => 'fa-clock'],
    ['title' => 'Course Cancellation by Academy', 'content' => "In the rare event that SafeCore Safety Academy cancels a course or batch, enrolled students will receive a full refund or the option to transfer to another batch at no additional charge.", 'icon' => 'fa-ban'],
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
          <li class="breadcrumb-item text-white active">Refund Policy</li>
        </ol>
      </nav>
      <h1 class="fw-bold mb-0"><i class="fas fa-undo-alt me-2"></i><?php echo sanitize($_introTitle); ?></h1>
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

        <div class="sc-card p-4 mt-4 text-center" style="background: rgba(var(--sc-accent-rgb),0.05); border: 1px solid rgba(var(--sc-accent-rgb),0.15);">
          <p class="text-muted mb-2">Have a refund question or concern?</p>
          <a href="/contact" class="btn btn-primary btn-sm px-4 me-2"><i class="fas fa-envelope me-1"></i>Contact Us</a>
          <a href="/faq" class="btn btn-outline-secondary btn-sm px-4"><i class="fas fa-question-circle me-1"></i>View FAQ</a>
        </div>

      </div>
    </div>
  </div>
</section>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
