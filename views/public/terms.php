<?php
global $lang, $db;
$pageTitle = 'Terms & Conditions';
$pageDescription = 'Terms and Conditions for SafeCore Safety Academy.';

$terms = $db->getAll('terms');
$terms = array_values(array_filter($terms, fn($t) => ($t['is_active'] ?? 'true') === 'true'));
usort($terms, function($a, $b) {
    return ((int)($a['display_order'] ?? 0)) - ((int)($b['display_order'] ?? 0));
});

ob_start();
?>

<section class="py-4" style="background: var(--sc-gradient-primary);">
  <div class="container">
    <div class="text-white py-3">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2">
          <li class="breadcrumb-item"><a href="/" class="text-white-50">Home</a></li>
          <li class="breadcrumb-item text-white active">Terms & Conditions</li>
        </ol>
      </nav>
      <h1 class="fw-bold mb-0">Terms & Conditions</h1>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-10">
        <?php if (empty($terms)): ?>
          <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
              <i class="fas fa-file-contract fa-3x text-muted mb-3"></i>
              <p class="text-muted mb-0">No terms and conditions available at this time.</p>
            </div>
          </div>
        <?php else: ?>
          <div class="accordion" id="termsAccordion">
            <?php foreach ($terms as $idx => $term): ?>
            <div class="accordion-item border mb-3 rounded overflow-hidden shadow-sm">
              <h2 class="accordion-header">
                <button class="accordion-button <?php echo $idx > 0 ? 'collapsed' : ''; ?> fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#term<?php echo $idx; ?>">
                  <i class="fas fa-file-contract me-2" style="color: var(--sc-accent);"></i>
                  <?php echo sanitize($term['title'] ?? ''); ?>
                </button>
              </h2>
              <div id="term<?php echo $idx; ?>" class="accordion-collapse collapse <?php echo $idx === 0 ? 'show' : ''; ?>" data-bs-parent="#termsAccordion">
                <div class="accordion-body">
                  <?php echo nl2br(sanitize($term['content'] ?? '')); ?>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
