<?php
global $lang, $db, $auth, $routeParams, $wingAcademicLabel, $wingVocationalLabel;
$courseId = $routeParams['id'] ?? '';
$course = $db->getById('courses', $courseId);

if (!$course) {
    http_response_code(404);
    $pageTitle = '404';
    ob_start();
    echo '<div class="container py-5 text-center"><h1>404</h1><p>Course not found.</p><a href="/courses" class="btn btn-sc-primary">Back to Courses</a></div>';
    $content = ob_get_clean();
    include BASE_PATH . '/views/layouts/public.php';
    return;
}

$title = $course['title'];
$description = $course['description'];
$pageTitle = !empty($course['seo_title']) ? $course['seo_title'] : $title;
$pageDescription = !empty($course['seo_description']) ? $course['seo_description'] : mb_substr(strip_tags($description), 0, 160);
$pageImage = !empty($course['thumbnail_url']) ? getBaseUrl() . $course['thumbnail_url'] : null;

$modules = $db->where('modules', 'course_id', $courseId);
$modules = $db->orderBy($modules, 'order_index', 'asc');

$profiles = $db->getAll('profiles');
$instructorName = 'Instructor';
$instructorAvatar = '';
foreach ($profiles as $p) {
    if (($p['user_id'] ?? '') === ($course['instructor_id'] ?? '')) {
        $instructorName = $p['name'] ?? 'Instructor';
        $instructorAvatar = $p['avatar_url'] ?? '';
        break;
    }
}

$modeBadgeClass = match($course['mode'] ?? '') {
    'online' => 'bg-success',
    'offline' => 'bg-primary',
    'hybrid' => 'bg-info',
    default => 'bg-secondary'
};

$detailReviews = $db->where('reviews', 'course_id', $courseId);
$detailReviews = array_filter($detailReviews, fn($r) => ($r['status'] ?? 'approved') === 'approved');
$detailReviews = array_values($detailReviews);
$detailReviewCount = count($detailReviews);
$detailAvgRating = 0;
if ($detailReviewCount > 0) {
    $detailAvgRating = round(array_sum(array_map(fn($r) => (int)($r['rating'] ?? 0), $detailReviews)) / $detailReviewCount, 1);
}

ob_start();
?>

<style>
@media (max-width: 575.98px) {
  .sc-cd-hero h1 { font-size: 1.5rem; }
  .sc-cd-hero .badge { font-size: 0.75rem; padding: 0.35rem 0.6rem !important; }
  .sc-cd-sidebar .display-5 { font-size: 2rem; }
  .sc-cd-sidebar .card-body { padding: 1rem !important; }
  .sc-cd-sidebar ul li { flex-direction: column; align-items: flex-start !important; gap: 0.25rem; }
}
</style>
<section class="py-4" style="background: var(--sc-gradient-primary);">
  <div class="container">
    <div class="text-white py-3 sc-cd-hero">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2">
          <li class="breadcrumb-item"><a href="/" class="text-white-50"><?php echo sanitize($lang->get('nav.home')); ?></a></li>
          <li class="breadcrumb-item"><a href="/courses" class="text-white-50"><?php echo sanitize($lang->get('nav.courses')); ?></a></li>
          <li class="breadcrumb-item text-white active"><?php echo sanitize($title); ?></li>
        </ol>
      </nav>
      <h1 class="fw-bold mb-2"><?php echo sanitize($title); ?></h1>
      <div class="d-flex flex-wrap gap-3 align-items-center">
        <span class="badge <?php echo $modeBadgeClass; ?> px-3 py-2"><?php echo sanitize($lang->get('courses.' . ($course['mode'] ?? 'online'))); ?></span>
        <span class="badge bg-warning text-dark px-3 py-2"><?php echo sanitize(($course['wing'] ?? 'academic') === 'academic' ? $wingAcademicLabel : $wingVocationalLabel); ?></span>
        <span><i class="fas fa-clock me-1"></i><?php echo sanitize($course['duration'] ?? ''); ?></span>
        <span><i class="fas fa-user me-1"></i><?php echo sanitize($instructorName); ?></span>
        <?php if (!empty($course['venue']) && in_array($course['mode'] ?? '', ['offline', 'hybrid'])): ?>
        <span><i class="fas fa-map-marker-alt me-1"></i><?php echo sanitize($course['venue']); ?></span>
        <?php endif; ?>
        <?php if ($detailReviewCount > 0): ?>
        <span>
          <?php for ($si = 1; $si <= 5; $si++): ?>
            <i class="<?php echo $si <= round($detailAvgRating) ? 'fas' : 'far'; ?> fa-star text-warning"></i>
          <?php endfor; ?>
          <strong><?php echo $detailAvgRating; ?></strong>
          <span class="opacity-75">(<?php echo $detailReviewCount; ?> review<?php echo $detailReviewCount > 1 ? 's' : ''; ?>)</span>
        </span>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body p-4">
            <h3 class="fw-bold mb-3"><?php echo sanitize($lang->get('courses.description')); ?></h3>
            <p class="text-muted"><?php echo nl2br(sanitize($description)); ?></p>
          </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body p-4">
            <h3 class="fw-bold mb-3"><?php echo sanitize($lang->get('courses.course_content')); ?></h3>
            <p class="text-muted mb-3"><?php echo count($modules); ?> <?php echo sanitize($lang->get('courses.modules')); ?></p>

            <div class="accordion" id="courseAccordion">
              <?php foreach ($modules as $idx => $module):
                $moduleTitle = $module['title'];
                $lessons = $db->where('lessons', 'module_id', $module['id']);
                $lessons = $db->orderBy($lessons, 'order_index', 'asc');
              ?>
              <div class="accordion-item border mb-2 rounded overflow-hidden">
                <h2 class="accordion-header">
                  <button class="accordion-button <?php echo $idx > 0 ? 'collapsed' : ''; ?> fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#module<?php echo $idx; ?>">
                    <i class="fas fa-folder me-2" style="color: var(--sc-accent);"></i>
                    <?php echo sanitize($moduleTitle); ?>
                    <span class="badge bg-secondary ms-2"><?php echo count($lessons); ?> <?php echo sanitize($lang->get('courses.lessons')); ?></span>
                  </button>
                </h2>
                <div id="module<?php echo $idx; ?>" class="accordion-collapse collapse <?php echo $idx === 0 ? 'show' : ''; ?>" data-bs-parent="#courseAccordion">
                  <div class="accordion-body p-0">
                    <ul class="list-group list-group-flush">
                      <?php foreach ($lessons as $lesson):
                        $lessonTitle = $lesson['title'];
                      ?>
                      <li class="list-group-item d-flex justify-content-between align-items-center px-3 px-sm-4 py-3">
                        <div>
                          <i class="fas <?php echo !empty($lesson['video_url']) ? 'fa-play-circle text-primary' : 'fa-file-alt text-muted'; ?> me-2"></i>
                          <?php echo sanitize($lessonTitle); ?>
                        </div>
                        <span class="text-muted small"><?php echo sanitize($lesson['duration_minutes'] ?? '0'); ?> min</span>
                      </li>
                      <?php endforeach; ?>
                      <?php if (empty($lessons)): ?>
                      <li class="list-group-item text-muted text-center py-3"><?php echo sanitize($lang->get('common.no_data')); ?></li>
                      <?php endif; ?>
                    </ul>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
              <?php if (empty($modules)): ?>
              <div class="text-center py-4 text-muted">
                <i class="fas fa-folder-open fa-3x mb-2"></i>
                <p><?php echo sanitize($lang->get('common.no_data')); ?></p>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-body p-4">
            <h3 class="fw-bold mb-3"><?php echo sanitize($lang->get('courses.instructor')); ?></h3>
            <div class="d-flex align-items-center gap-3">
              <?php if (!empty($instructorAvatar)): ?>
                <img src="<?php echo sanitize($instructorAvatar); ?>" alt="<?php echo sanitize($instructorName); ?>" class="rounded-circle" style="width: 70px; height: 70px; object-fit: cover; border: 3px solid rgba(var(--sc-primary-rgb), 0.2);" loading="lazy">
              <?php else: ?>
                <div class="d-flex align-items-center justify-content-center rounded-circle" style="width: 70px; height: 70px; background: var(--sc-gradient-primary); color: #fff; font-size: 1.5rem; font-weight: 700;">
                  <?php echo strtoupper(substr($instructorName, 0, 1)); ?>
                </div>
              <?php endif; ?>
              <div>
                <h5 class="fw-bold mb-0"><?php echo sanitize($instructorName); ?></h5>
                <p class="text-muted mb-0">Safety Training Expert</p>
              </div>
            </div>
          </div>
        </div>

        <?php
        $courseReviews = $db->where('reviews', 'course_id', $courseId);
        $courseReviews = array_filter($courseReviews, fn($r) => ($r['status'] ?? 'approved') === 'approved');
        $courseReviews = array_values($courseReviews);
        $reviewCount = count($courseReviews);
        $avgRating = 0;
        if ($reviewCount > 0) {
            $avgRating = round(array_sum(array_map(fn($r) => (int)($r['rating'] ?? 0), $courseReviews)) / $reviewCount, 1);
        }
        $reviewProfiles = $db->getAll('profiles');
        $reviewProfileMap = [];
        foreach ($reviewProfiles as $rp) {
            $reviewProfileMap[$rp['user_id'] ?? ''] = $rp;
        }
        ?>
        <div class="card border-0 shadow-sm mt-4">
          <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
              <h3 class="fw-bold mb-0"><i class="fas fa-star text-warning me-2"></i>Reviews</h3>
              <div>
                <?php if ($reviewCount > 0): ?>
                  <span class="fs-4 fw-bold text-warning"><?php echo $avgRating; ?></span>
                  <span class="text-muted">/ 5</span>
                  <span class="text-muted small ms-1">(<?php echo $reviewCount; ?> review<?php echo $reviewCount > 1 ? 's' : ''; ?>)</span>
                <?php endif; ?>
              </div>
            </div>
            <?php if ($reviewCount > 0): ?>
              <div class="mb-3">
                <?php for ($s = 5; $s >= 1; $s--):
                  $sCount = count(array_filter($courseReviews, fn($r) => (int)($r['rating'] ?? 0) === $s));
                  $sPct = $reviewCount > 0 ? round(($sCount / $reviewCount) * 100) : 0;
                ?>
                <div class="d-flex align-items-center gap-2 mb-1">
                  <span class="small fw-semibold" style="width:20px;"><?php echo $s; ?></span>
                  <i class="fas fa-star text-warning small"></i>
                  <div class="progress flex-grow-1" style="height:8px;">
                    <div class="progress-bar bg-warning" style="width:<?php echo $sPct; ?>%"></div>
                  </div>
                  <span class="small text-muted" style="width:30px;"><?php echo $sCount; ?></span>
                </div>
                <?php endfor; ?>
              </div>
              <?php foreach (array_slice($courseReviews, 0, 10) as $rev):
                $revProfile = $reviewProfileMap[$rev['user_id'] ?? ''] ?? [];
                $revName = $revProfile['name'] ?? 'Student';
                $revAvatar = $revProfile['avatar_url'] ?? '';
                $revInitial = strtoupper(substr($revName, 0, 1));
                $revRating = (int)($rev['rating'] ?? 0);
              ?>
              <div class="d-flex gap-3 mb-3 pb-3 border-bottom">
                <div class="flex-shrink-0">
                  <?php if ($revAvatar): ?>
                    <img src="<?php echo sanitize($revAvatar); ?>" class="rounded-circle" loading="lazy" style="width:40px;height:40px;object-fit:cover;">
                  <?php else: ?>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:40px;height:40px;background:var(--sc-gradient-primary);color:#fff;font-weight:600;"><?php echo $revInitial; ?></div>
                  <?php endif; ?>
                </div>
                <div class="flex-grow-1">
                  <div class="d-flex justify-content-between align-items-start">
                    <div>
                      <strong><?php echo sanitize($revName); ?></strong>
                      <div>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                          <i class="<?php echo $i <= $revRating ? 'fas' : 'far'; ?> fa-star text-warning small"></i>
                        <?php endfor; ?>
                      </div>
                    </div>
                    <small class="text-muted"><?php echo sanitize($rev['created_at'] ?? ''); ?></small>
                  </div>
                  <?php if (!empty($rev['review_text'])): ?>
                    <p class="mb-0 mt-1 text-muted"><?php echo sanitize($rev['review_text']); ?></p>
                  <?php endif; ?>
                </div>
              </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="text-center py-3 text-muted">
                <i class="fas fa-comment-slash fa-2x mb-2"></i>
                <p class="mb-0">No reviews yet</p>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card border-0 shadow-sm sticky-top sc-cd-sidebar" style="top: 100px;">
          <div class="position-relative" style="height: 200px; background: var(--sc-gradient-primary); display: flex; align-items: center; justify-content: center;">
            <?php if (!empty($course['thumbnail_url'])): ?>
              <img src="<?php echo sanitize($course['thumbnail_url']); ?>" class="w-100 h-100" loading="lazy" style="object-fit: cover;" alt="<?php echo sanitize($title); ?>">
            <?php else: ?>
              <i class="fas fa-book-open fa-4x text-white opacity-25"></i>
            <?php endif; ?>
          </div>
          <div class="card-body p-4">
            <div class="text-center mb-4">
              <span class="display-5 fw-bold" style="color: var(--sc-primary);"><?php echo formatCurrency((float)($course['fees'] ?? 0)); ?></span>
            </div>

            <ul class="list-unstyled mb-4">
              <li class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted"><i class="fas fa-clock me-2"></i><?php echo sanitize($lang->get('courses.duration')); ?></span>
                <strong><?php echo sanitize($course['duration'] ?? ''); ?></strong>
              </li>
              <li class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted"><i class="fas fa-laptop me-2"></i><?php echo sanitize($lang->get('courses.mode')); ?></span>
                <strong><?php echo sanitize($lang->get('courses.' . ($course['mode'] ?? 'online'))); ?></strong>
              </li>
              <li class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted"><i class="fas fa-graduation-cap me-2"></i><?php echo sanitize($lang->get('courses.wing')); ?></span>
                <strong><?php echo sanitize(($course['wing'] ?? 'academic') === 'academic' ? $wingAcademicLabel : $wingVocationalLabel); ?></strong>
              </li>
              <li class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted"><i class="fas fa-check-circle me-2"></i><?php echo sanitize($lang->get('courses.eligibility')); ?></span>
                <strong><?php echo sanitize($course['eligibility'] ?? ''); ?></strong>
              </li>
              <?php if (!empty($course['venue']) && in_array($course['mode'] ?? '', ['offline', 'hybrid'])): ?>
              <li class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted"><i class="fas fa-map-marker-alt me-2"></i>Venue</span>
                <strong><?php echo sanitize($course['venue']); ?></strong>
              </li>
              <?php endif; ?>
              <li class="d-flex justify-content-between py-2">
                <span class="text-muted"><i class="fas fa-user me-2"></i><?php echo sanitize($lang->get('courses.instructor')); ?></span>
                <strong><?php echo sanitize($instructorName); ?></strong>
              </li>
            </ul>

            <div class="mb-3">
              <a class="text-decoration-none d-flex align-items-center justify-content-between py-2 px-3 rounded" style="background: #f8f9fa; cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#couponSection" role="button" aria-expanded="false" aria-controls="couponSection" onclick="event.preventDefault()">
                <span><i class="fas fa-tags me-2" style="color: var(--sc-accent);"></i>Have a coupon?</span>
                <i class="fas fa-chevron-down small"></i>
              </a>
              <div class="collapse mt-2" id="couponSection">
                <div class="input-group">
                  <input type="text" id="couponCodeInput" class="form-control" placeholder="Enter coupon code" style="text-transform: uppercase;">
                  <button class="btn btn-sc-primary" type="button" id="applyCouponBtn">Apply</button>
                </div>
                <div id="couponMessage" class="mt-2" style="display: none;"></div>
                <div id="couponDiscount" class="mt-2" style="display: none;">
                  <div class="d-flex justify-content-between align-items-center py-1">
                    <span class="text-muted">Original Price:</span>
                    <span id="couponOriginalPrice" class="text-decoration-line-through"></span>
                  </div>
                  <div class="d-flex justify-content-between align-items-center py-1">
                    <span class="text-muted">Discount:</span>
                    <span id="couponDiscountAmount" class="text-success fw-bold"></span>
                  </div>
                  <div class="d-flex justify-content-between align-items-center py-1 border-top">
                    <span class="fw-bold">New Price:</span>
                    <span id="couponFinalPrice" class="fw-bold" style="color: var(--sc-primary); font-size: 1.1rem;"></span>
                  </div>
                </div>
              </div>
              <input type="hidden" id="appliedCouponCode" value="">
            </div>

            <?php
              $isEnrolled = false;
              $isPaid = false;
              if ($auth->isLoggedIn()) {
                  $myEnrollments = $db->where('enrollments', 'user_id', $_SESSION['user_id']);
                  foreach ($myEnrollments as $me) {
                      if ($me['course_id'] === $courseId) {
                          $isEnrolled = true;
                          if (($me['payment_status'] ?? '') === 'paid') $isPaid = true;
                          break;
                      }
                  }
              }
              $courseFees = floatval($course['fees'] ?? 0);
              $razorpaySettings = $db->where('payment_settings', 'gateway_name', 'razorpay');
              $razorpayActive = !empty($razorpaySettings) && ($razorpaySettings[0]['is_active'] ?? 'false') === 'true';
              $manualPaySettings = $db->where('payment_settings', 'gateway_name', 'manual');
              $manualActive = !empty($manualPaySettings) && ($manualPaySettings[0]['is_active'] ?? 'false') === 'true';
              $manualBankInfo = [];
              if ($manualActive && !empty($manualPaySettings[0]['api_key'])) {
                  $manualBankInfo = json_decode($manualPaySettings[0]['api_key'], true) ?: [];
              }
              $hasPendingManual = false;
              if ($auth->isLoggedIn()) {
                  $myPayments = $db->where('payments', 'user_id', $_SESSION['user_id']);
                  foreach ($myPayments as $mp) {
                      if (($mp['course_id'] ?? '') === $courseId && ($mp['payment_method'] ?? '') === 'manual' && ($mp['status'] ?? '') === 'pending') {
                          $hasPendingManual = true;
                          break;
                      }
                  }
              }
              $hasAnyPaymentOption = ($courseFees > 0 && ($razorpayActive || $manualActive));
            ?>
            <?php
              $activeTerms = $db->getAll('terms');
              $activeTerms = array_values(array_filter($activeTerms, fn($t) => ($t['is_active'] ?? 'true') === 'true'));
              usort($activeTerms, function($a, $b) {
                  return ((int)($a['display_order'] ?? 0)) - ((int)($b['display_order'] ?? 0));
              });
            ?>

            <?php if ($auth->isLoggedIn() && $isEnrolled && $isPaid): ?>
              <a href="/student/courses/<?php echo sanitize($courseId); ?>" class="btn btn-sc-accent w-100 btn-lg mb-2">
                <i class="fas fa-play-circle me-2"></i><?php echo sanitize($lang->get('courses.start_learning')); ?>
              </a>
            <?php elseif ($auth->isLoggedIn() && $hasPendingManual): ?>
              <div class="alert alert-warning text-center mb-2">
                <i class="fas fa-clock me-2"></i>Your manual payment is pending admin approval.
              </div>
              <a href="/student/courses" class="btn btn-sc-outline w-100">
                <i class="fas fa-book-open me-2"></i>My Courses
              </a>
            <?php elseif ($auth->isLoggedIn()): ?>
              <?php if ($hasAnyPaymentOption): ?>
                <?php if ($razorpayActive && $manualActive): ?>
                  <div class="mb-3">
                    <label class="form-label fw-semibold">Choose Payment Method:</label>
                    <div class="d-flex flex-column flex-sm-row gap-2">
                      <button type="button" class="btn btn-sc-accent flex-fill payment-method-btn active" data-method="razorpay" onclick="selectPaymentMethod('razorpay')">
                        <i class="fas fa-bolt me-1"></i>Online Payment
                      </button>
                      <button type="button" class="btn btn-outline-secondary flex-fill payment-method-btn" data-method="manual" onclick="selectPaymentMethod('manual')">
                        <i class="fas fa-university me-1"></i>Bank Transfer
                      </button>
                    </div>
                  </div>
                  <div id="razorpayPaySection">
                    <button type="button" id="payNowBtn" class="btn btn-sc-accent w-100 btn-lg mb-2" onclick="initiatePayment()">
                      <i class="fas fa-lock me-2"></i>Pay & Enroll Now
                    </button>
                  </div>
                  <div id="manualPaySection" style="display:none;">
                    <?php if (!empty($manualBankInfo)): ?>
                    <div class="card bg-light border mb-3">
                      <div class="card-body py-2 px-3">
                        <h6 class="fw-bold mb-2"><i class="fas fa-university me-1"></i>Bank Details</h6>
                        <?php if (!empty($manualBankInfo['account_name'])): ?>
                        <div class="small mb-1"><span class="text-muted">Account Name:</span> <strong><?php echo sanitize($manualBankInfo['account_name']); ?></strong></div>
                        <?php endif; ?>
                        <?php if (!empty($manualBankInfo['account_number'])): ?>
                        <div class="small mb-1"><span class="text-muted">Account No:</span> <strong><?php echo sanitize($manualBankInfo['account_number']); ?></strong></div>
                        <?php endif; ?>
                        <?php if (!empty($manualBankInfo['ifsc_code'])): ?>
                        <div class="small mb-1"><span class="text-muted">IFSC:</span> <strong><?php echo sanitize($manualBankInfo['ifsc_code']); ?></strong></div>
                        <?php endif; ?>
                        <?php if (!empty($manualBankInfo['upi_id'])): ?>
                        <div class="small mb-1"><span class="text-muted">UPI ID:</span> <strong><?php echo sanitize($manualBankInfo['upi_id']); ?></strong></div>
                        <?php endif; ?>
                        <?php if (!empty($manualBankInfo['instructions'])): ?>
                        <div class="small mt-2 text-muted"><i class="fas fa-info-circle me-1"></i><?php echo sanitize($manualBankInfo['instructions']); ?></div>
                        <?php endif; ?>
                      </div>
                    </div>
                    <?php endif; ?>
                    <form id="manualPaymentForm" enctype="multipart/form-data">
                      <input type="hidden" name="action" value="manual-payment-submit">
                      <input type="hidden" name="course_id" value="<?php echo sanitize($courseId); ?>">
                      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                      <input type="hidden" name="coupon_code" id="manualCouponCode" value="">
                      <div class="mb-2">
                        <label class="form-label small fw-semibold">Transaction ID / UTR Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" name="transaction_id" required placeholder="Enter UTR or transaction reference">
                      </div>
                      <div class="mb-2">
                        <label class="form-label small fw-semibold">Payment Date</label>
                        <input type="date" class="form-control form-control-sm" name="payment_date" value="<?php echo date('Y-m-d'); ?>">
                      </div>
                      <div class="mb-3">
                        <label class="form-label small fw-semibold">Payment Proof (Screenshot)</label>
                        <input type="file" class="form-control form-control-sm" name="payment_proof" accept="image/*,.pdf">
                        <div class="form-text small">Upload payment screenshot or receipt (JPG, PNG, PDF)</div>
                      </div>
                      <button type="submit" id="manualPayBtn" class="btn btn-sc-accent w-100 btn-lg mb-2">
                        <i class="fas fa-paper-plane me-2"></i>Submit Payment Proof
                      </button>
                    </form>
                  </div>
                <?php elseif ($razorpayActive): ?>
                  <button type="button" id="payNowBtn" class="btn btn-sc-accent w-100 btn-lg mb-2" onclick="initiatePayment()">
                    <i class="fas fa-lock me-2"></i>Pay & Enroll Now
                  </button>
                <?php elseif ($manualActive): ?>
                  <?php if (!empty($manualBankInfo)): ?>
                  <div class="card bg-light border mb-3">
                    <div class="card-body py-2 px-3">
                      <h6 class="fw-bold mb-2"><i class="fas fa-university me-1"></i>Bank Details</h6>
                      <?php if (!empty($manualBankInfo['account_name'])): ?>
                      <div class="small mb-1"><span class="text-muted">Account Name:</span> <strong><?php echo sanitize($manualBankInfo['account_name']); ?></strong></div>
                      <?php endif; ?>
                      <?php if (!empty($manualBankInfo['account_number'])): ?>
                      <div class="small mb-1"><span class="text-muted">Account No:</span> <strong><?php echo sanitize($manualBankInfo['account_number']); ?></strong></div>
                      <?php endif; ?>
                      <?php if (!empty($manualBankInfo['ifsc_code'])): ?>
                      <div class="small mb-1"><span class="text-muted">IFSC:</span> <strong><?php echo sanitize($manualBankInfo['ifsc_code']); ?></strong></div>
                      <?php endif; ?>
                      <?php if (!empty($manualBankInfo['upi_id'])): ?>
                      <div class="small mb-1"><span class="text-muted">UPI ID:</span> <strong><?php echo sanitize($manualBankInfo['upi_id']); ?></strong></div>
                      <?php endif; ?>
                      <?php if (!empty($manualBankInfo['instructions'])): ?>
                      <div class="small mt-2 text-muted"><i class="fas fa-info-circle me-1"></i><?php echo sanitize($manualBankInfo['instructions']); ?></div>
                      <?php endif; ?>
                    </div>
                  </div>
                  <?php endif; ?>
                  <form id="manualPaymentForm" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="manual-payment-submit">
                    <input type="hidden" name="course_id" value="<?php echo sanitize($courseId); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="coupon_code" id="manualCouponCode" value="">
                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Transaction ID / UTR Number <span class="text-danger">*</span></label>
                      <input type="text" class="form-control form-control-sm" name="transaction_id" required placeholder="Enter UTR or transaction reference">
                    </div>
                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Payment Date</label>
                      <input type="date" class="form-control form-control-sm" name="payment_date" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="mb-3">
                      <label class="form-label small fw-semibold">Payment Proof (Screenshot)</label>
                      <input type="file" class="form-control form-control-sm" name="payment_proof" accept="image/*,.pdf">
                      <div class="form-text small">Upload payment screenshot or receipt (JPG, PNG, PDF)</div>
                    </div>
                    <button type="submit" id="manualPayBtn" class="btn btn-sc-accent w-100 btn-lg mb-2">
                      <i class="fas fa-paper-plane me-2"></i>Submit Payment Proof
                    </button>
                  </form>
                <?php endif; ?>
              <?php else: ?>
                <button type="button" id="enrollFreeBtn" class="btn btn-sc-accent w-100 btn-lg mb-2" onclick="enrollFree()">
                  <i class="fas fa-user-plus me-2"></i><?php echo sanitize($lang->get('courses.enroll_now')); ?>
                </button>
              <?php endif; ?>
              <a href="/student/courses" class="btn btn-sc-outline w-100">
                <i class="fas fa-book-open me-2"></i>My Courses
              </a>
            <?php else: ?>
              <a href="/auth/register" class="btn btn-sc-accent w-100 btn-lg mb-2">
                <i class="fas fa-user-plus me-2"></i><?php echo sanitize($lang->get('courses.enroll_now')); ?>
              </a>
              <a href="/auth/login" class="btn btn-sc-outline w-100">
                <i class="fas fa-sign-in-alt me-2"></i><?php echo sanitize($lang->get('nav.login')); ?>
              </a>
            <?php endif; ?>

          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($auth->isLoggedIn() && !empty($activeTerms) && !$isEnrolled): ?>
<div class="modal fade" id="termsModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content" style="border-radius: 16px; overflow: hidden;">
      <div class="modal-header" style="background: var(--sc-gradient-primary); color: #fff; border: none;">
        <h5 class="modal-title"><i class="fas fa-file-contract me-2"></i>Terms & Conditions</h5>
      </div>
      <div class="modal-body" style="max-height: 400px; overflow-y: auto;" id="termsModalBody">
        <p class="text-muted small mb-3">Please read and agree to the following terms before proceeding with enrollment.</p>
        <?php foreach ($activeTerms as $tIdx => $aTerm): ?>
        <div class="mb-3 p-3 rounded" style="background: #f8f9fa;">
          <h6 class="fw-bold mb-2"><span class="badge bg-primary rounded-pill me-1"><?php echo $tIdx + 1; ?></span> <?php echo sanitize($aTerm['title'] ?? ''); ?></h6>
          <p class="mb-0 small text-muted"><?php echo nl2br(sanitize($aTerm['content'] ?? '')); ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="modal-footer flex-column border-top">
        <div class="form-check mb-3 w-100">
          <input class="form-check-input" type="checkbox" id="agreeTermsCheck">
          <label class="form-check-label small fw-semibold" for="agreeTermsCheck">
            I have read and agree to all the Terms & Conditions
          </label>
        </div>
        <div class="d-flex gap-2 w-100">
          <button type="button" class="btn btn-outline-secondary flex-fill" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-sc-accent flex-fill" id="termsAgreeBtn" disabled onclick="acceptTermsAndProceed()">
            <i class="fas fa-check me-1"></i>Agree & Continue
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($auth->isLoggedIn() && $razorpayActive): ?>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const courseId = '<?php echo sanitize($courseId); ?>';
  const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
  const couponInput = document.getElementById('couponCodeInput');
  const applyBtn = document.getElementById('applyCouponBtn');
  const msgDiv = document.getElementById('couponMessage');
  const discountDiv = document.getElementById('couponDiscount');
  const hiddenInput = document.getElementById('appliedCouponCode');
  const priceDisplay = document.querySelector('.display-5.fw-bold');

  const hasTerms = <?php echo (!empty($activeTerms) && $auth->isLoggedIn() && !$isEnrolled) ? 'true' : 'false'; ?>;
  let termsAccepted = !hasTerms;
  let pendingAction = null;

  if (hasTerms) {
    const agreeCheck = document.getElementById('agreeTermsCheck');
    const agreeBtn = document.getElementById('termsAgreeBtn');
    if (agreeCheck && agreeBtn) {
      agreeCheck.addEventListener('change', function() {
        agreeBtn.disabled = !this.checked;
      });
    }
  }

  window.acceptTermsAndProceed = function() {
    termsAccepted = true;
    const modal = bootstrap.Modal.getInstance(document.getElementById('termsModal'));
    if (modal) modal.hide();
    if (pendingAction === 'razorpay') {
      initiatePayment();
    } else if (pendingAction === 'manual') {
      document.getElementById('manualPaymentForm').dispatchEvent(new Event('submit'));
    } else if (pendingAction === 'free') {
      enrollFree();
    }
    pendingAction = null;
  };

  function showTermsFirst(action) {
    if (termsAccepted) return false;
    pendingAction = action;
    const modal = new bootstrap.Modal(document.getElementById('termsModal'));
    modal.show();
    return true;
  }

  function formatCurrency(amount) {
    return '₹' + Number(amount).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
  }

  applyBtn.addEventListener('click', function() {
    const code = couponInput.value.trim();
    if (!code) {
      showMessage('Please enter a coupon code', 'danger');
      return;
    }

    applyBtn.disabled = true;
    applyBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    fetch('/api/coupons?action=validate&code=' + encodeURIComponent(code) + '&course_id=' + encodeURIComponent(courseId))
      .then(r => r.json())
      .then(data => {
        applyBtn.disabled = false;
        applyBtn.innerHTML = 'Apply';

        if (data.success) {
          const info = data.data;
          hiddenInput.value = info.code;

          const discountLabel = info.discount_type === 'percentage'
            ? info.discount_value + '% off'
            : formatCurrency(info.discount_value) + ' off';

          showMessage('<i class="fas fa-check-circle me-1"></i>Coupon <strong>' + info.code + '</strong> applied! (' + discountLabel + ')', 'success');

          if (info.original_price !== undefined) {
            document.getElementById('couponOriginalPrice').textContent = formatCurrency(info.original_price);
            document.getElementById('couponDiscountAmount').textContent = '- ' + formatCurrency(info.discount_amount);
            document.getElementById('couponFinalPrice').textContent = formatCurrency(info.final_price);
            discountDiv.style.display = 'block';

            if (priceDisplay) {
              priceDisplay.innerHTML = '<span class="text-decoration-line-through text-muted" style="font-size: 0.6em;">' + formatCurrency(info.original_price) + '</span> ' + formatCurrency(info.final_price);
            }
          }

          couponInput.disabled = true;
          applyBtn.disabled = true;
          applyBtn.innerHTML = '<i class="fas fa-check"></i>';
        } else {
          hiddenInput.value = '';
          discountDiv.style.display = 'none';
          showMessage('<i class="fas fa-times-circle me-1"></i>' + data.message, 'danger');
        }
      })
      .catch(function() {
        applyBtn.disabled = false;
        applyBtn.innerHTML = 'Apply';
        showMessage('<i class="fas fa-exclamation-triangle me-1"></i>Something went wrong. Please try again.', 'danger');
      });
  });

  couponInput.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') applyBtn.click();
  });

  function showMessage(html, type) {
    msgDiv.innerHTML = '<div class="alert alert-' + type + ' py-2 px-3 mb-0 small">' + html + '</div>';
    msgDiv.style.display = 'block';
  }

  window.initiatePayment = function() {
    if (showTermsFirst('razorpay')) return;

    const payBtn = document.getElementById('payNowBtn');
    if (!payBtn) return;
    payBtn.disabled = true;
    payBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';

    const couponCode = hiddenInput ? hiddenInput.value : '';

    fetch('/api/payments', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
      body: JSON.stringify({
        action: 'create-order',
        course_id: courseId,
        coupon_code: couponCode,
        csrf_token: csrfToken
      })
    })
    .then(r => r.json())
    .then(data => {
      if (!data.success) {
        if (data.data && data.data.free) {
          Swal.fire({
            icon: 'success',
            title: 'Enrolled!',
            text: data.message,
            confirmButtonColor: '#ff6f00'
          }).then(() => {
            window.location.href = data.data.redirect;
          });
          return;
        }
        payBtn.disabled = false;
        payBtn.innerHTML = '<i class="fas fa-lock me-2"></i>Pay & Enroll Now';
        toastr.error(data.message);
        return;
      }

      if (data.data && data.data.free) {
        Swal.fire({
          icon: 'success',
          title: 'Enrolled!',
          text: data.message,
          confirmButtonColor: '#ff6f00'
        }).then(() => {
          window.location.href = data.data.redirect;
        });
        return;
      }

      const orderData = data.data;
      const options = {
        key: orderData.key,
        amount: orderData.amount,
        currency: orderData.currency,
        name: 'SafeCore Safety Academy',
        description: orderData.course_title,
        order_id: orderData.order_id,
        prefill: orderData.prefill,
        theme: { color: '#1a237e' },
        modal: {
          ondismiss: function() {
            payBtn.disabled = false;
            payBtn.innerHTML = '<i class="fas fa-lock me-2"></i>Pay & Enroll Now';
          }
        },
        handler: function(response) {
          payBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Verifying...';

          fetch('/api/payments', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({
              action: 'verify-payment',
              razorpay_payment_id: response.razorpay_payment_id,
              razorpay_order_id: response.razorpay_order_id,
              razorpay_signature: response.razorpay_signature,
              course_id: courseId,
              coupon_code: couponCode,
              csrf_token: csrfToken
            })
          })
          .then(r => r.json())
          .then(verifyData => {
            if (verifyData.success) {
              Swal.fire({
                icon: 'success',
                title: 'Payment Successful!',
                html: '<div class="text-start">' +
                  '<p><strong>Course:</strong> ' + (verifyData.data.course_title || '') + '</p>' +
                  '<p><strong>Amount:</strong> ₹' + parseFloat(verifyData.data.amount || 0).toLocaleString('en-IN') + '</p>' +
                  '<p><strong>Receipt:</strong> ' + (verifyData.data.receipt_number || '') + '</p>' +
                  '</div>',
                confirmButtonText: 'Start Learning',
                confirmButtonColor: '#ff6f00',
                allowOutsideClick: false
              }).then(() => {
                window.location.href = verifyData.data.redirect;
              });
            } else {
              payBtn.disabled = false;
              payBtn.innerHTML = '<i class="fas fa-lock me-2"></i>Pay & Enroll Now';
              Swal.fire({ icon: 'error', title: 'Verification Failed', text: verifyData.message });
            }
          })
          .catch(() => {
            payBtn.disabled = false;
            payBtn.innerHTML = '<i class="fas fa-lock me-2"></i>Pay & Enroll Now';
            Swal.fire({ icon: 'error', title: 'Error', text: 'Payment verification failed. Please contact support.' });
          });
        }
      };

      const rzp = new Razorpay(options);
      rzp.on('payment.failed', function(response) {
        payBtn.disabled = false;
        payBtn.innerHTML = '<i class="fas fa-lock me-2"></i>Pay & Enroll Now';
        Swal.fire({
          icon: 'error',
          title: 'Payment Failed',
          text: response.error.description || 'Payment could not be processed. Please try again.'
        });
      });
      rzp.open();
    })
    .catch(() => {
      payBtn.disabled = false;
      payBtn.innerHTML = '<i class="fas fa-lock me-2"></i>Pay & Enroll Now';
      toastr.error('Something went wrong. Please try again.');
    });
  };

  window.enrollFree = function() {
    if (showTermsFirst('free')) return;

    const btn = document.getElementById('enrollFreeBtn');
    if (!btn) return;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Enrolling...';

    fetch('/api/enrollments', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
      body: JSON.stringify({
        action: 'enroll',
        course_id: courseId,
        csrf_token: csrfToken
      })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        Swal.fire({
          icon: 'success',
          title: 'Enrolled!',
          text: 'You have been enrolled successfully.',
          confirmButtonColor: '#ff6f00'
        }).then(() => {
          window.location.href = '/student/courses/' + courseId;
        });
      } else {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-user-plus me-2"></i>Enroll Now';
        toastr.error(data.message);
      }
    })
    .catch(() => {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-user-plus me-2"></i>Enroll Now';
      toastr.error('Something went wrong.');
    });
  };

  window.selectPaymentMethod = function(method) {
    document.querySelectorAll('.payment-method-btn').forEach(b => {
      b.classList.remove('active', 'btn-sc-accent');
      b.classList.add('btn-outline-secondary');
    });
    const activeBtn = document.querySelector('.payment-method-btn[data-method="' + method + '"]');
    if (activeBtn) {
      activeBtn.classList.remove('btn-outline-secondary');
      activeBtn.classList.add('active', 'btn-sc-accent');
    }
    const razorpaySection = document.getElementById('razorpayPaySection');
    const manualSection = document.getElementById('manualPaySection');
    if (razorpaySection) razorpaySection.style.display = method === 'razorpay' ? 'block' : 'none';
    if (manualSection) manualSection.style.display = method === 'manual' ? 'block' : 'none';
  };

  const manualForm = document.getElementById('manualPaymentForm');
  if (manualForm) {
    manualForm.addEventListener('submit', function(e) {
      e.preventDefault();
      if (showTermsFirst('manual')) return;

      const btn = document.getElementById('manualPayBtn');
      if (!btn) return;

      const manualCouponInput = document.getElementById('manualCouponCode');
      if (manualCouponInput && hiddenInput) {
        manualCouponInput.value = hiddenInput.value;
      }

      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting...';

      const formData = new FormData(this);
      fetch('/api/payments', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken },
        body: formData
      })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: 'Payment Submitted!',
            text: data.message,
            confirmButtonColor: '#ff6f00',
            allowOutsideClick: false
          }).then(() => {
            window.location.reload();
          });
        } else {
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Submit Payment Proof';
          toastr.error(data.message);
        }
      })
      .catch(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Submit Payment Proof';
        toastr.error('Something went wrong. Please try again.');
      });
    });
  }
});
</script>

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Course",
  "name": "<?php echo sanitize($title); ?>",
  "description": "<?php echo sanitize($pageDescription); ?>",
  "provider": {
    "@type": "EducationalOrganization",
    "name": "SafeCore Safety Academy",
    "url": "<?php echo getBaseUrl(); ?>"
  },
  <?php if (!empty($course['thumbnail_url'])): ?>
  "image": "<?php echo getBaseUrl() . sanitize($course['thumbnail_url']); ?>",
  <?php endif; ?>
  <?php if (!empty($course['fees']) && (float)$course['fees'] > 0): ?>
  "offers": {
    "@type": "Offer",
    "price": "<?php echo (float)$course['fees']; ?>",
    "priceCurrency": "INR",
    "availability": "https://schema.org/InStock",
    "url": "<?php echo getBaseUrl() . '/courses/' . sanitize($course['id']); ?>"
  },
  <?php endif; ?>
  "hasCourseInstance": {
    "@type": "CourseInstance",
    "courseMode": "<?php echo sanitize($course['mode'] ?? 'online'); ?>"
  }
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
