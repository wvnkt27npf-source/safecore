<?php
global $lang, $db, $auth, $routeParams;
$tradeId = $routeParams['id'] ?? '';
$trade = $db->getById('trades', $tradeId);

if (!$trade || ($trade['is_active'] ?? '') !== 'true') {
    http_response_code(404);
    $pageTitle = '404';
    ob_start();
    echo '<div class="container py-5 text-center"><h1>404</h1><p>Trade not found.</p><a href="/trade-validation" class="btn btn-sc-primary">Back to Trade Validation</a></div>';
    $content = ob_get_clean();
    include BASE_PATH . '/views/layouts/public.php';
    return;
}

$isHindi = $lang->getCurrentLang() === 'hi';
$title = ($isHindi && !empty($trade['title_hi'])) ? $trade['title_hi'] : ($trade['title'] ?? '');
$description = ($isHindi && !empty($trade['description_hi'])) ? $trade['description_hi'] : ($trade['description'] ?? '');
$pageTitle = $title . ' - Trade Validation';
$pageDescription = mb_substr(strip_tags($description), 0, 160);
$pageImage = !empty($trade['thumbnail_url']) ? getBaseUrl() . $trade['thumbnail_url'] : null;

$categoryColors = [
    'Rigging' => '#1565c0',
    'Scaffolding' => '#2e7d32',
    'Crane Operations' => '#e65100',
    'Other Trades' => '#6a1b9a',
];
$catColor = $categoryColors[$trade['category'] ?? ''] ?? '#1a237e';

$isEnrolled = false;
$isPaid = false;
$hasPendingManual = false;
if ($auth->isLoggedIn()) {
    $myEnrollments = $db->where('enrollments', 'user_id', $_SESSION['user_id']);
    foreach ($myEnrollments as $me) {
        if (($me['trade_id'] ?? '') === $tradeId) {
            $isEnrolled = true;
            if (($me['payment_status'] ?? '') === 'paid') $isPaid = true;
            break;
        }
    }
    $myPayments = $db->where('payments', 'user_id', $_SESSION['user_id']);
    foreach ($myPayments as $mp) {
        if (($mp['trade_id'] ?? '') === $tradeId && ($mp['payment_method'] ?? '') === 'manual' && ($mp['status'] ?? '') === 'pending') {
            $hasPendingManual = true;
            break;
        }
    }
}

$tradeFees = floatval($trade['fees'] ?? 0);
$razorpaySettings = $db->where('payment_settings', 'gateway_name', 'razorpay');
$razorpayActive = !empty($razorpaySettings) && ($razorpaySettings[0]['is_active'] ?? 'false') === 'true';
$manualPaySettings = $db->where('payment_settings', 'gateway_name', 'manual');
$manualActive = !empty($manualPaySettings) && ($manualPaySettings[0]['is_active'] ?? 'false') === 'true';
$manualBankInfo = [];
if ($manualActive && !empty($manualPaySettings[0]['api_key'])) {
    $manualBankInfo = json_decode($manualPaySettings[0]['api_key'], true) ?: [];
}
$hasAnyPaymentOption = ($tradeFees > 0 && ($razorpayActive || $manualActive));

$activeTerms = $db->getAll('terms');
$activeTerms = array_values(array_filter($activeTerms, fn($t) => ($t['is_active'] ?? 'true') === 'true'));
usort($activeTerms, function($a, $b) {
    return ((int)($a['display_order'] ?? 0)) - ((int)($b['display_order'] ?? 0));
});

ob_start();
?>

<style>
@media (max-width: 575.98px) {
  .sc-td-hero h1 { font-size: 1.5rem; }
  .sc-td-hero .badge { font-size: 0.75rem; padding: 0.35rem 0.6rem !important; }
  .sc-td-sidebar .display-5 { font-size: 2rem; }
  .sc-td-sidebar .card-body { padding: 1rem !important; }
  .sc-td-sidebar ul li { flex-direction: column; align-items: flex-start !important; gap: 0.25rem; }
}
</style>

<section class="py-4" style="background: linear-gradient(135deg, <?php echo $catColor; ?>, <?php echo $catColor; ?>dd);">
  <div class="container">
    <div class="text-white py-3 sc-td-hero">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2">
          <li class="breadcrumb-item"><a href="/" class="text-white-50"><?php echo sanitize($lang->get('nav.home')); ?></a></li>
          <li class="breadcrumb-item"><a href="/trade-validation" class="text-white-50">Trade Validation</a></li>
          <li class="breadcrumb-item text-white active"><?php echo sanitize($title); ?></li>
        </ol>
      </nav>
      <h1 class="fw-bold mb-2"><?php echo sanitize($title); ?></h1>
      <div class="d-flex flex-wrap gap-3 align-items-center">
        <span class="badge px-3 py-2" style="background:rgba(255,255,255,0.2);">
          <i class="fas fa-<?php echo sanitize($trade['icon'] ?? 'tools'); ?> me-1"></i><?php echo sanitize($trade['category'] ?? 'Trade'); ?>
        </span>
        <?php if (!empty($trade['duration'])): ?>
        <span><i class="fas fa-clock me-1"></i><?php echo sanitize($trade['duration']); ?></span>
        <?php endif; ?>
        <?php if (!empty($trade['eligibility'])): ?>
        <span><i class="fas fa-check-circle me-1"></i><?php echo sanitize($trade['eligibility']); ?></span>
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
            <h3 class="fw-bold mb-3">About This Trade</h3>
            <p class="text-muted"><?php echo nl2br(sanitize($description)); ?></p>
          </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body p-4">
            <h3 class="fw-bold mb-3"><i class="fas fa-certificate text-warning me-2"></i>What You Get</h3>
            <div class="row g-3">
              <div class="col-md-6">
                <div class="d-flex align-items-start gap-3 p-3 rounded" style="background: #f8f9fa;">
                  <i class="fas fa-award fa-2x" style="color: <?php echo $catColor; ?>;"></i>
                  <div>
                    <h6 class="fw-bold mb-1">Trade Certificate</h6>
                    <p class="text-muted small mb-0">Official certification upon successful validation</p>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="d-flex align-items-start gap-3 p-3 rounded" style="background: #f8f9fa;">
                  <i class="fas fa-id-card fa-2x" style="color: <?php echo $catColor; ?>;"></i>
                  <div>
                    <h6 class="fw-bold mb-1">Industry Recognition</h6>
                    <p class="text-muted small mb-0">Recognized by safety regulatory bodies</p>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="d-flex align-items-start gap-3 p-3 rounded" style="background: #f8f9fa;">
                  <i class="fas fa-clipboard-check fa-2x" style="color: <?php echo $catColor; ?>;"></i>
                  <div>
                    <h6 class="fw-bold mb-1">Skill Assessment</h6>
                    <p class="text-muted small mb-0">Comprehensive evaluation of trade competency</p>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="d-flex align-items-start gap-3 p-3 rounded" style="background: #f8f9fa;">
                  <i class="fas fa-hard-hat fa-2x" style="color: <?php echo $catColor; ?>;"></i>
                  <div>
                    <h6 class="fw-bold mb-1">Safety Compliance</h6>
                    <p class="text-muted small mb-0">Meets industrial safety standards</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-body p-4">
            <h3 class="fw-bold mb-3"><i class="fas fa-list-ol me-2" style="color: <?php echo $catColor; ?>;"></i>Validation Process</h3>
            <div class="d-flex flex-column gap-3">
              <div class="d-flex align-items-start gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:36px;height:36px;background:<?php echo $catColor; ?>;color:#fff;font-weight:700;">1</div>
                <div>
                  <h6 class="fw-bold mb-1">Enroll & Pay</h6>
                  <p class="text-muted small mb-0">Complete registration and payment for your trade validation</p>
                </div>
              </div>
              <div class="d-flex align-items-start gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:36px;height:36px;background:<?php echo $catColor; ?>;color:#fff;font-weight:700;">2</div>
                <div>
                  <h6 class="fw-bold mb-1">Document Submission</h6>
                  <p class="text-muted small mb-0">Submit required documents and work experience proof</p>
                </div>
              </div>
              <div class="d-flex align-items-start gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:36px;height:36px;background:<?php echo $catColor; ?>;color:#fff;font-weight:700;">3</div>
                <div>
                  <h6 class="fw-bold mb-1">Practical Assessment</h6>
                  <p class="text-muted small mb-0">Demonstrate your skills in a supervised practical test</p>
                </div>
              </div>
              <div class="d-flex align-items-start gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:36px;height:36px;background:<?php echo $catColor; ?>;color:#fff;font-weight:700;">4</div>
                <div>
                  <h6 class="fw-bold mb-1">Certification</h6>
                  <p class="text-muted small mb-0">Receive your official trade validation certificate</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card border-0 shadow-sm sticky-top sc-td-sidebar" style="top: 100px;">
          <div class="position-relative" style="height: 200px; background: linear-gradient(135deg, <?php echo $catColor; ?>, <?php echo $catColor; ?>cc); display: flex; align-items: center; justify-content: center;">
            <?php if (!empty($trade['thumbnail_url'])): ?>
              <img src="<?php echo sanitize($trade['thumbnail_url']); ?>" class="w-100 h-100" loading="lazy" style="object-fit: cover;" alt="<?php echo sanitize($title); ?>">
            <?php else: ?>
              <i class="fas fa-<?php echo sanitize($trade['icon'] ?? 'tools'); ?> fa-4x text-white opacity-50"></i>
            <?php endif; ?>
          </div>
          <div class="card-body p-4">
            <div class="text-center mb-4">
              <span class="display-5 fw-bold" style="color: <?php echo $catColor; ?>;">
                <?php echo $tradeFees > 0 ? formatCurrency($tradeFees) : '<span class="fs-4">Contact Us</span>'; ?>
              </span>
            </div>

            <ul class="list-unstyled mb-4">
              <li class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted"><i class="fas fa-tag me-2"></i>Category</span>
                <strong><?php echo sanitize($trade['category'] ?? ''); ?></strong>
              </li>
              <?php if (!empty($trade['duration'])): ?>
              <li class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted"><i class="fas fa-clock me-2"></i>Duration</span>
                <strong><?php echo sanitize($trade['duration']); ?></strong>
              </li>
              <?php endif; ?>
              <?php if (!empty($trade['eligibility'])): ?>
              <li class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted"><i class="fas fa-check-circle me-2"></i>Eligibility</span>
                <strong><?php echo sanitize($trade['eligibility']); ?></strong>
              </li>
              <?php endif; ?>
            </ul>

            <div class="mb-3">
              <a class="text-decoration-none d-flex align-items-center justify-content-between py-2 px-3 rounded" style="background: #f8f9fa; cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#couponSection" role="button" aria-expanded="false" aria-controls="couponSection" onclick="event.preventDefault()">
                <span><i class="fas fa-tags me-2" style="color: <?php echo $catColor; ?>;"></i>Have a coupon?</span>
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
                    <span id="couponFinalPrice" class="fw-bold" style="color: <?php echo $catColor; ?>; font-size: 1.1rem;"></span>
                  </div>
                </div>
              </div>
              <input type="hidden" id="appliedCouponCode" value="">
            </div>

            <?php if ($auth->isLoggedIn() && $isEnrolled && $isPaid): ?>
              <div class="alert alert-success text-center mb-2">
                <i class="fas fa-check-circle me-2"></i>You are enrolled in this trade validation!
              </div>
              <a href="/student/courses" class="btn w-100 btn-lg mb-2 text-white" style="background:<?php echo $catColor; ?>;border-radius:10px;">
                <i class="fas fa-book-open me-2"></i>My Courses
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
                      <button type="button" class="btn flex-fill payment-method-btn active text-white" data-method="razorpay" onclick="selectPaymentMethod('razorpay')" style="background:<?php echo $catColor; ?>;">
                        <i class="fas fa-bolt me-1"></i>Online Payment
                      </button>
                      <button type="button" class="btn btn-outline-secondary flex-fill payment-method-btn" data-method="manual" onclick="selectPaymentMethod('manual')">
                        <i class="fas fa-university me-1"></i>Bank Transfer
                      </button>
                    </div>
                  </div>
                  <div id="razorpayPaySection">
                    <button type="button" id="payNowBtn" class="btn w-100 btn-lg mb-2 text-white" onclick="initiatePayment()" style="background:<?php echo $catColor; ?>;">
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
                      <input type="hidden" name="trade_id" value="<?php echo sanitize($tradeId); ?>">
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
                      <button type="submit" id="manualPayBtn" class="btn w-100 btn-lg mb-2 text-white" style="background:<?php echo $catColor; ?>;">
                        <i class="fas fa-paper-plane me-2"></i>Submit Payment Proof
                      </button>
                    </form>
                  </div>
                <?php elseif ($razorpayActive): ?>
                  <button type="button" id="payNowBtn" class="btn w-100 btn-lg mb-2 text-white" onclick="initiatePayment()" style="background:<?php echo $catColor; ?>;">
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
                    <input type="hidden" name="trade_id" value="<?php echo sanitize($tradeId); ?>">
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
                    <button type="submit" id="manualPayBtn" class="btn w-100 btn-lg mb-2 text-white" style="background:<?php echo $catColor; ?>;">
                      <i class="fas fa-paper-plane me-2"></i>Submit Payment Proof
                    </button>
                  </form>
                <?php endif; ?>
              <?php elseif ($tradeFees <= 0): ?>
                <button type="button" id="enrollFreeBtn" class="btn w-100 btn-lg mb-2 text-white" onclick="enrollFree()" style="background:<?php echo $catColor; ?>;">
                  <i class="fas fa-user-plus me-2"></i>Enroll Now
                </button>
              <?php else: ?>
                <div class="alert alert-info text-center mb-2">
                  <i class="fas fa-info-circle me-2"></i>Payment gateway not configured. Please contact admin.
                </div>
              <?php endif; ?>
              <a href="/student/courses" class="btn btn-sc-outline w-100">
                <i class="fas fa-book-open me-2"></i>My Courses
              </a>
            <?php else: ?>
              <a href="/auth/register?trade_id=<?php echo urlencode($tradeId); ?>&trade_name=<?php echo urlencode($title); ?>" class="btn w-100 btn-lg mb-2 text-white" style="background:<?php echo $catColor; ?>;">
                <i class="fas fa-user-plus me-2"></i>Register & Enroll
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
      <div class="modal-header" style="background: <?php echo $catColor; ?>; color: #fff; border: none;">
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
          <button type="button" class="btn flex-fill text-white" id="termsAgreeBtn" disabled onclick="acceptTermsAndProceed()" style="background:<?php echo $catColor; ?>;">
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
  const tradeId = '<?php echo sanitize($tradeId); ?>';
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

  if (applyBtn) {
    applyBtn.addEventListener('click', function() {
      const code = couponInput.value.trim();
      if (!code) {
        showMessage('Please enter a coupon code', 'danger');
        return;
      }
      applyBtn.disabled = true;
      applyBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
      fetch('/api/coupons?action=validate&code=' + encodeURIComponent(code) + '&trade_id=' + encodeURIComponent(tradeId))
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
          showMessage('<i class="fas fa-exclamation-triangle me-1"></i>Something went wrong.', 'danger');
        });
    });

    couponInput.addEventListener('keypress', function(e) {
      if (e.key === 'Enter') applyBtn.click();
    });
  }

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
        trade_id: tradeId,
        coupon_code: couponCode,
        csrf_token: csrfToken
      })
    })
    .then(r => r.json())
    .then(data => {
      if (!data.success) {
        if (data.data && data.data.free) {
          Swal.fire({ icon: 'success', title: 'Enrolled!', text: data.message, confirmButtonColor: '#ff6f00' }).then(() => { window.location.href = data.data.redirect; });
          return;
        }
        payBtn.disabled = false;
        payBtn.innerHTML = '<i class="fas fa-lock me-2"></i>Pay & Enroll Now';
        toastr.error(data.message);
        return;
      }
      if (data.data && data.data.free) {
        Swal.fire({ icon: 'success', title: 'Enrolled!', text: data.message, confirmButtonColor: '#ff6f00' }).then(() => { window.location.href = data.data.redirect; });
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
        theme: { color: '<?php echo $catColor; ?>' },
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
              trade_id: tradeId,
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
                  '<p><strong>Trade:</strong> ' + (verifyData.data.course_title || '') + '</p>' +
                  '<p><strong>Amount:</strong> ₹' + parseFloat(verifyData.data.amount || 0).toLocaleString('en-IN') + '</p>' +
                  '<p><strong>Receipt:</strong> ' + (verifyData.data.receipt_number || '') + '</p>' +
                  '</div>',
                confirmButtonText: 'Go to My Courses',
                confirmButtonColor: '#ff6f00',
                allowOutsideClick: false
              }).then(() => { window.location.href = verifyData.data.redirect; });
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
        Swal.fire({ icon: 'error', title: 'Payment Failed', text: response.error.description || 'Payment could not be processed.' });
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
      body: JSON.stringify({ action: 'trade_enroll', trade_id: tradeId, trade_name: '<?php echo addslashes($title); ?>', csrf_token: csrfToken })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        Swal.fire({ icon: 'success', title: 'Enrolled!', text: 'You have been enrolled successfully.', confirmButtonColor: '#ff6f00' }).then(() => { window.location.href = '/student/courses'; });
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
      b.classList.remove('active');
      b.classList.add('btn-outline-secondary');
      b.style.background = '';
      b.style.color = '';
    });
    const activeBtn = document.querySelector('.payment-method-btn[data-method="' + method + '"]');
    if (activeBtn) {
      activeBtn.classList.remove('btn-outline-secondary');
      activeBtn.classList.add('active');
      if (method === 'razorpay') {
        activeBtn.style.background = '<?php echo $catColor; ?>';
        activeBtn.style.color = '#fff';
      }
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
          }).then(() => { window.location.reload(); });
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

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
