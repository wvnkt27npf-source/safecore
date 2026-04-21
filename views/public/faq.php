<?php
global $lang, $db;
$pageTitle = 'FAQ – Frequently Asked Questions';
$pageDescription = 'Frequently asked questions about SafeCore Safety Academy courses, admissions, certifications, and policies.';

$_pageContent = $db->where('page_content', 'page', 'faq');
$_pageData = [];
foreach ($_pageContent as $_pc) {
    $_pageData[$_pc['section']] = json_decode($_pc['content'], true);
}

$_introData = $_pageData['intro'] ?? [];
$_faqsData  = $_pageData['faqs']['faqs'] ?? [];

$_introTitle    = $_introData['title']    ?? 'Frequently Asked Questions';
$_introSubtitle = $_introData['subtitle'] ?? 'Find answers to the most common questions about our courses, admissions, certifications, and policies.';

$_defaultFaqs = [
    ['q' => 'Who can enroll in SafeCore Safety Academy programs?', 'a' => 'Our programs are open to anyone interested in safety training — fresh graduates, working professionals, industry workers, and organizations looking for bulk training.'],
    ['q' => 'Are your certifications recognized by the government?', 'a' => 'Yes. Our certifications are recognized by relevant government bodies and industry standards. Specific recognition details are listed on each course page.'],
    ['q' => 'How long does it take to complete a course?', 'a' => 'Course duration varies by program. Short-term courses range from a few days to 3 months. Diploma programs may take 6–12 months. Full details are available on each course\'s page.'],
    ['q' => 'Is online learning available?', 'a' => 'Yes, we offer both online and offline (campus) learning. Our e-learning platform provides video lectures, study materials, and online exams accessible from anywhere.'],
    ['q' => 'How are examinations conducted?', 'a' => 'Examinations are conducted online through our platform. Offline exam options are available for certain programs. Results are declared within 7–10 business days.'],
    ['q' => 'What is the refund policy?', 'a' => 'Refund requests must be submitted within 7 days of enrollment and before accessing more than 20% of course content. Please visit our Refund Policy page for complete details.'],
    ['q' => 'How do I verify a certificate?', 'a' => 'Certificates can be verified online on our Verify Certificate page using the unique certificate number. Employers can also contact us directly for verification.'],
    ['q' => 'How do I contact the academy for admissions?', 'a' => 'You can reach us through our Contact Us page, by email, or by calling our office during working hours (Monday–Saturday, 9 AM–6 PM).'],
];

$_faqs = !empty($_faqsData) ? $_faqsData : $_defaultFaqs;

ob_start();
?>

<section class="py-4 sc-hero-gradient-anim" style="background: var(--sc-gradient-primary);">
  <div class="container">
    <div class="text-white py-3">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2">
          <li class="breadcrumb-item"><a href="/" class="text-white-50"><i class="fas fa-home me-1"></i>Home</a></li>
          <li class="breadcrumb-item text-white active">FAQ</li>
        </ol>
      </nav>
      <h1 class="fw-bold mb-0"><i class="fas fa-question-circle me-2"></i><?php echo sanitize($_introTitle); ?></h1>
      <p class="mb-0 opacity-75 mt-1"><?php echo sanitize($_introSubtitle); ?></p>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-10">

        <?php if (empty($_faqs)): ?>
          <div class="sc-card p-5 text-center">
            <i class="fas fa-question-circle fa-3x text-muted mb-3"></i>
            <p class="text-muted mb-0">No FAQ items available at this time.</p>
          </div>
        <?php else: ?>
          <div class="accordion" id="faqAccordion">
            <?php foreach ($_faqs as $idx => $faq): ?>
            <div class="accordion-item border mb-3 rounded overflow-hidden shadow-sm" data-reveal="fade-up" data-reveal-delay="<?php echo ($idx + 1) * 50; ?>">
              <h2 class="accordion-header">
                <button class="accordion-button <?php echo $idx > 0 ? 'collapsed' : ''; ?> fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?php echo $idx; ?>">
                  <i class="fas fa-question-circle me-2" style="color: var(--sc-accent);"></i>
                  <?php echo sanitize($faq['q'] ?? ''); ?>
                </button>
              </h2>
              <div id="faq<?php echo $idx; ?>" class="accordion-collapse collapse <?php echo $idx === 0 ? 'show' : ''; ?>" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-muted" style="line-height: 1.8;">
                  <?php echo nl2br(sanitize($faq['a'] ?? '')); ?>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="sc-card p-4 mt-4 text-center" style="background: rgba(var(--sc-primary-rgb),0.04); border: 1px solid rgba(var(--sc-primary-rgb),0.12);">
          <h6 class="fw-bold mb-1">Still have questions?</h6>
          <p class="text-muted small mb-3">Our team is happy to help you with any queries not covered above.</p>
          <a href="/contact" class="btn btn-primary btn-sm px-4"><i class="fas fa-envelope me-1"></i>Contact Us</a>
        </div>

      </div>
    </div>
  </div>
</section>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
