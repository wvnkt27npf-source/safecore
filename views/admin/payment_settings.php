<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('admin.payment_settings');

$paymentSettings = $db->getAll('payment_settings');
$razorpay = null;
$phonepe = null;
$manualSettings = null;
foreach ($paymentSettings as $ps) {
    if (($ps['gateway_name'] ?? '') === 'razorpay') $razorpay = $ps;
    if (($ps['gateway_name'] ?? '') === 'phonepe') $phonepe = $ps;
    if (($ps['gateway_name'] ?? '') === 'manual') $manualSettings = $ps;
}
$manualBankDetails = [];
if ($manualSettings && !empty($manualSettings['api_key'])) {
    $manualBankDetails = json_decode($manualSettings['api_key'], true) ?: [];
}

$allPayments = $db->getAll('payments');
$totalRevenue = 0;
$totalPaid = 0;
$totalPending = 0;
$totalRefunded = 0;
$totalFailed = 0;
$todayRevenue = 0;
$monthRevenue = 0;
$today = date('Y-m-d');
$thisMonth = date('Y-m');
$recentPayments = [];
foreach ($allPayments as $p) {
    $amt = floatval($p['amount'] ?? 0);
    $st = $p['status'] ?? '';
    $createdAt = $p['created_at'] ?? '';
    if ($st === 'paid' || $st === 'captured' || $st === 'completed') {
        $totalRevenue += $amt;
        $totalPaid++;
        if (str_starts_with($createdAt, $today)) $todayRevenue += $amt;
        if (str_starts_with($createdAt, $thisMonth)) $monthRevenue += $amt;
    }
    elseif ($st === 'pending') $totalPending++;
    elseif ($st === 'refunded') { $totalRefunded++; }
    elseif ($st === 'failed') { $totalFailed++; }
}
usort($allPayments, function($a, $b) {
    return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
});
$recentPayments = array_slice($allPayments, 0, 8);

$siteSettings = $db->getAll('site_settings');
$currentSettings = !empty($siteSettings) ? $siteSettings[0] : [];

$gstEnabled = $manualBankDetails['gst_enabled'] ?? 'false';
$gstNumber = $manualBankDetails['gst_number'] ?? '';
$gstRate = $manualBankDetails['gst_rate'] ?? '18';
$currency = $manualBankDetails['currency'] ?? 'INR';
$currencySymbol = $manualBankDetails['currency_symbol'] ?? '₹';

$profiles = $db->getAll('profiles');
$profileMap = [];
foreach ($profiles as $p) {
    $profileMap[$p['user_id'] ?? ''] = $p;
}
$courses = $db->getAll('courses');
$courseMap = [];
foreach ($courses as $c) {
    $courseMap[$c['id'] ?? ''] = $c;
}

ob_start();
?>

<style>
.ps-page-header {
  background: var(--sc-gradient-primary);
  border-radius: 16px;
  padding: 24px 28px;
  color: #fff;
  margin-bottom: 24px;
}
.ps-page-header h4 { color: #fff; }
.ps-gateway-card {
  border: none;
  border-radius: 16px;
  overflow: hidden;
  transition: all 0.3s ease;
}
.ps-gateway-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(0,0,0,0.1) !important;
}
.ps-gateway-header {
  padding: 20px 24px;
  border-bottom: 1px solid rgba(0,0,0,0.05);
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.ps-gateway-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.3rem;
  color: #fff;
}
.ps-stat-card {
  border: none;
  border-radius: 14px;
  padding: 20px;
  text-align: center;
  transition: all 0.3s ease;
}
.ps-stat-card:hover { transform: translateY(-3px); }
.ps-stat-icon {
  width: 50px;
  height: 50px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
  margin: 0 auto 10px;
}
.ps-status-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  display: inline-block;
  margin-right: 6px;
}
.ps-status-active { background: #28a745; box-shadow: 0 0 8px rgba(40,167,69,0.5); }
.ps-status-inactive { background: #dc3545; }
.ps-section-title {
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: #6c757d;
  font-weight: 600;
  margin-bottom: 16px;
}
.ps-bank-preview {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border-radius: 14px;
  padding: 20px;
  color: #fff;
  position: relative;
  overflow: hidden;
}
.ps-bank-preview::before {
  content: '';
  position: absolute;
  top: -50%;
  right: -30%;
  width: 200px;
  height: 200px;
  border-radius: 50%;
  background: rgba(255,255,255,0.08);
}
.ps-bank-preview .label { font-size: 0.7rem; opacity: 0.7; text-transform: uppercase; letter-spacing: 1px; }
.ps-bank-preview .value { font-size: 1rem; font-weight: 600; }
.ps-toggle-switch .form-check-input {
  width: 44px;
  height: 22px;
  cursor: pointer;
}
.ps-toggle-switch .form-check-input:checked {
  background-color: #28a745;
  border-color: #28a745;
}
.ps-nav-tabs {
  border: none;
  background: #f8f9fa;
  border-radius: 12px;
  padding: 4px;
  display: inline-flex;
  gap: 4px;
}
.ps-nav-tabs .nav-link {
  border: none;
  border-radius: 8px;
  padding: 8px 16px;
  color: #6c757d;
  font-weight: 500;
  font-size: 0.85rem;
  transition: all 0.2s;
}
.ps-nav-tabs .nav-link.active {
  background: #fff;
  color: var(--sc-primary);
  box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}
.ps-nav-tabs .nav-link:hover:not(.active) {
  color: var(--sc-primary);
  background: rgba(0,0,0,0.03);
}
.ps-recent-table th {
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: #6c757d;
  font-weight: 600;
  border-bottom: 2px solid #e9ecef;
}
.ps-recent-table td {
  font-size: 0.85rem;
  vertical-align: middle;
  padding: 10px 12px;
}
.ps-qr-upload-zone {
  border: 2px dashed #dee2e6;
  border-radius: 12px;
  padding: 20px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s;
  background: #fafafa;
}
.ps-qr-upload-zone:hover {
  border-color: var(--sc-primary);
  background: rgba(var(--sc-primary-rgb), 0.02);
}
.ps-qr-upload-zone img {
  max-width: 150px;
  max-height: 150px;
  border-radius: 8px;
}
</style>

<div class="container-fluid">
  <div class="ps-page-header">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-cog me-2"></i>Payment Settings</h4>
        <p class="mb-0 small opacity-75">Configure payment gateways, tax settings, and manage transactions</p>
      </div>
      <div class="d-flex gap-2">
        <a href="/admin/payments" class="btn btn-light btn-sm">
          <i class="fas fa-list me-1"></i>All Payments
        </a>
        <a href="/admin/coupons" class="btn btn-light btn-sm">
          <i class="fas fa-tags me-1"></i>Coupons
        </a>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
      <div class="ps-stat-card shadow-sm" style="background: linear-gradient(135deg, rgba(40,167,69,0.1), rgba(40,167,69,0.05));">
        <div class="ps-stat-icon" style="background: rgba(40,167,69,0.15); color: #28a745;">
          <i class="fas fa-rupee-sign"></i>
        </div>
        <div class="small text-muted mb-1">Total Revenue</div>
        <div class="fw-bold fs-5 text-success">₹<?php echo number_format($totalRevenue, 0); ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="ps-stat-card shadow-sm" style="background: linear-gradient(135deg, rgba(13,110,253,0.1), rgba(13,110,253,0.05));">
        <div class="ps-stat-icon" style="background: rgba(13,110,253,0.15); color: #0d6efd;">
          <i class="fas fa-calendar-day"></i>
        </div>
        <div class="small text-muted mb-1">This Month</div>
        <div class="fw-bold fs-5" style="color: #0d6efd;">₹<?php echo number_format($monthRevenue, 0); ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="ps-stat-card shadow-sm" style="background: linear-gradient(135deg, rgba(255,193,7,0.1), rgba(255,193,7,0.05));">
        <div class="ps-stat-icon" style="background: rgba(255,193,7,0.15); color: #ffc107;">
          <i class="fas fa-clock"></i>
        </div>
        <div class="small text-muted mb-1">Pending</div>
        <div class="fw-bold fs-5 text-warning"><?php echo $totalPending; ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="ps-stat-card shadow-sm" style="background: linear-gradient(135deg, rgba(220,53,69,0.1), rgba(220,53,69,0.05));">
        <div class="ps-stat-icon" style="background: rgba(220,53,69,0.15); color: #dc3545;">
          <i class="fas fa-undo"></i>
        </div>
        <div class="small text-muted mb-1">Refunded</div>
        <div class="fw-bold fs-5 text-danger"><?php echo $totalRefunded; ?></div>
      </div>
    </div>
  </div>

  <ul class="nav ps-nav-tabs mb-4" id="paymentTabs" role="tablist">
    <li class="nav-item">
      <button class="nav-link active" id="gateways-tab" data-bs-toggle="tab" data-bs-target="#gatewaysPane" type="button" role="tab">
        <i class="fas fa-plug me-1"></i>Gateways
      </button>
    </li>
    <li class="nav-item">
      <button class="nav-link" id="bank-tab" data-bs-toggle="tab" data-bs-target="#bankPane" type="button" role="tab">
        <i class="fas fa-university me-1"></i>Bank Transfer
      </button>
    </li>
    <li class="nav-item">
      <button class="nav-link" id="tax-tab" data-bs-toggle="tab" data-bs-target="#taxPane" type="button" role="tab">
        <i class="fas fa-receipt me-1"></i>Tax & Invoice
      </button>
    </li>
    <li class="nav-item">
      <button class="nav-link" id="recent-tab" data-bs-toggle="tab" data-bs-target="#recentPane" type="button" role="tab">
        <i class="fas fa-history me-1"></i>Recent Payments
      </button>
    </li>
  </ul>

  <div class="tab-content" id="paymentTabContent">
    <div class="tab-pane fade show active" id="gatewaysPane" role="tabpanel">
      <div class="row g-4 mb-4">
        <div class="col-lg-6">
          <div class="card ps-gateway-card shadow-sm">
            <div class="ps-gateway-header">
              <div class="d-flex align-items-center gap-3">
                <div class="ps-gateway-icon" style="background: linear-gradient(135deg, #2962ff, #0039cb);">
                  <i class="fas fa-bolt"></i>
                </div>
                <div>
                  <h5 class="fw-bold mb-0">Razorpay</h5>
                  <small class="text-muted d-flex align-items-center gap-1">
                    <span class="ps-status-dot <?php echo ($razorpay['is_active'] ?? 'false') === 'true' ? 'ps-status-active' : 'ps-status-inactive'; ?>"></span>
                    <?php echo ($razorpay['is_active'] ?? 'false') === 'true' ? 'Active' : 'Inactive'; ?>
                    <?php if (!empty($razorpay['mode'])): ?>
                      · <span class="badge <?php echo $razorpay['mode'] === 'live' ? 'bg-success' : 'bg-warning text-dark'; ?> rounded-pill" style="font-size:0.65rem;"><?php echo ucfirst($razorpay['mode']); ?></span>
                    <?php endif; ?>
                  </small>
                </div>
              </div>
              <div class="ps-toggle-switch form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="razorpayActive" <?php echo ($razorpay['is_active'] ?? 'false') === 'true' ? 'checked' : ''; ?>>
              </div>
            </div>
            <div class="card-body p-4">
              <form id="razorpayForm">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_payment_gateway">
                <input type="hidden" name="gateway_name" value="razorpay">
                <input type="hidden" name="id" value="<?php echo sanitize($razorpay['id'] ?? ''); ?>">
                <div class="mb-3">
                  <label class="form-label small fw-semibold">API Key ID</label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-key"></i></span>
                    <input type="text" class="form-control" name="api_key" value="<?php echo sanitize($razorpay['api_key'] ?? ''); ?>" placeholder="rzp_test_xxxx or rzp_live_xxxx">
                  </div>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold">API Secret</label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" name="api_secret" value="<?php echo sanitize($razorpay['api_secret'] ?? ''); ?>" placeholder="Enter API secret">
                    <button class="btn btn-outline-secondary" type="button" onclick="this.previousElementSibling.type = this.previousElementSibling.type === 'password' ? 'text' : 'password'">
                      <i class="fas fa-eye"></i>
                    </button>
                  </div>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Webhook Secret <small class="text-muted fw-normal">(Optional)</small></label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-link"></i></span>
                    <input type="password" class="form-control" name="webhook_secret" value="<?php echo sanitize($razorpay['webhook_secret'] ?? ''); ?>" placeholder="Webhook secret for signature verification">
                    <button class="btn btn-outline-secondary" type="button" onclick="this.previousElementSibling.type = this.previousElementSibling.type === 'password' ? 'text' : 'password'">
                      <i class="fas fa-eye"></i>
                    </button>
                  </div>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Environment Mode</label>
                  <div class="d-flex gap-2">
                    <div class="form-check form-check-inline">
                      <input class="form-check-input" type="radio" name="mode" id="rzpTest" value="test" <?php echo ($razorpay['mode'] ?? 'test') === 'test' ? 'checked' : ''; ?>>
                      <label class="form-check-label small" for="rzpTest"><i class="fas fa-flask me-1 text-warning"></i>Test</label>
                    </div>
                    <div class="form-check form-check-inline">
                      <input class="form-check-input" type="radio" name="mode" id="rzpLive" value="live" <?php echo ($razorpay['mode'] ?? '') === 'live' ? 'checked' : ''; ?>>
                      <label class="form-check-label small" for="rzpLive"><i class="fas fa-rocket me-1 text-success"></i>Live</label>
                    </div>
                  </div>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                  <i class="fas fa-save me-1"></i>Save Razorpay Settings
                </button>
              </form>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card ps-gateway-card shadow-sm">
            <div class="ps-gateway-header">
              <div class="d-flex align-items-center gap-3">
                <div class="ps-gateway-icon" style="background: linear-gradient(135deg, #7b1fa2, #4a148c);">
                  <i class="fas fa-mobile-alt"></i>
                </div>
                <div>
                  <h5 class="fw-bold mb-0">PhonePe</h5>
                  <small class="text-muted d-flex align-items-center gap-1">
                    <span class="ps-status-dot <?php echo ($phonepe['is_active'] ?? 'false') === 'true' ? 'ps-status-active' : 'ps-status-inactive'; ?>"></span>
                    <?php echo ($phonepe['is_active'] ?? 'false') === 'true' ? 'Active' : 'Inactive'; ?>
                    <?php if (!empty($phonepe['mode'])): ?>
                      · <span class="badge <?php echo $phonepe['mode'] === 'live' ? 'bg-success' : 'bg-warning text-dark'; ?> rounded-pill" style="font-size:0.65rem;"><?php echo ucfirst($phonepe['mode']); ?></span>
                    <?php endif; ?>
                  </small>
                </div>
              </div>
              <div class="ps-toggle-switch form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="phonepeActive" <?php echo ($phonepe['is_active'] ?? 'false') === 'true' ? 'checked' : ''; ?>>
              </div>
            </div>
            <div class="card-body p-4">
              <form id="phonepeForm">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_payment_gateway">
                <input type="hidden" name="gateway_name" value="phonepe">
                <input type="hidden" name="id" value="<?php echo sanitize($phonepe['id'] ?? ''); ?>">
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Merchant ID</label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-key"></i></span>
                    <input type="text" class="form-control" name="api_key" value="<?php echo sanitize($phonepe['api_key'] ?? ''); ?>" placeholder="Enter Merchant ID">
                  </div>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Salt Key</label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" name="api_secret" value="<?php echo sanitize($phonepe['api_secret'] ?? ''); ?>" placeholder="Enter Salt Key">
                    <button class="btn btn-outline-secondary" type="button" onclick="this.previousElementSibling.type = this.previousElementSibling.type === 'password' ? 'text' : 'password'">
                      <i class="fas fa-eye"></i>
                    </button>
                  </div>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Salt Index</label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-hashtag"></i></span>
                    <input type="text" class="form-control" name="salt_index" value="<?php echo sanitize($phonepe['salt_index'] ?? '1'); ?>" placeholder="e.g. 1">
                  </div>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Environment Mode</label>
                  <div class="d-flex gap-2">
                    <div class="form-check form-check-inline">
                      <input class="form-check-input" type="radio" name="mode" id="ppTest" value="test" <?php echo ($phonepe['mode'] ?? 'test') === 'test' ? 'checked' : ''; ?>>
                      <label class="form-check-label small" for="ppTest"><i class="fas fa-flask me-1 text-warning"></i>Test</label>
                    </div>
                    <div class="form-check form-check-inline">
                      <input class="form-check-input" type="radio" name="mode" id="ppLive" value="live" <?php echo ($phonepe['mode'] ?? '') === 'live' ? 'checked' : ''; ?>>
                      <label class="form-check-label small" for="ppLive"><i class="fas fa-rocket me-1 text-success"></i>Live</label>
                    </div>
                  </div>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                  <i class="fas fa-save me-1"></i>Save PhonePe Settings
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm" style="border-radius: 16px;">
            <div class="card-body">
              <h6 class="fw-bold mb-3"><i class="fas fa-shield-alt me-2 text-success"></i>Payment Security</h6>
              <div class="d-flex align-items-start gap-2 mb-2">
                <i class="fas fa-check-circle text-success mt-1"></i>
                <small>SSL-encrypted payment processing</small>
              </div>
              <div class="d-flex align-items-start gap-2 mb-2">
                <i class="fas fa-check-circle text-success mt-1"></i>
                <small>Razorpay signature verification enabled</small>
              </div>
              <div class="d-flex align-items-start gap-2 mb-2">
                <i class="fas fa-check-circle text-success mt-1"></i>
                <small>Manual payments require admin approval</small>
              </div>
              <div class="d-flex align-items-start gap-2 mb-2">
                <i class="fas fa-check-circle text-success mt-1"></i>
                <small>Course access gated until payment confirmed</small>
              </div>
              <div class="d-flex align-items-start gap-2">
                <i class="fas fa-check-circle text-success mt-1"></i>
                <small>CSRF protection on all payment endpoints</small>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm" style="border-radius: 16px;">
            <div class="card-body">
              <h6 class="fw-bold mb-3"><i class="fas fa-chart-pie me-2" style="color: var(--sc-primary);"></i>Payment Summary</h6>
              <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <span class="small text-muted">Total Transactions</span>
                <span class="fw-bold"><?php echo count($allPayments); ?></span>
              </div>
              <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <span class="small text-muted">Successful Payments</span>
                <span class="fw-bold text-success"><?php echo $totalPaid; ?></span>
              </div>
              <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <span class="small text-muted">Pending Approvals</span>
                <span class="fw-bold text-warning"><?php echo $totalPending; ?></span>
              </div>
              <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <span class="small text-muted">Refunded</span>
                <span class="fw-bold text-danger"><?php echo $totalRefunded; ?></span>
              </div>
              <div class="d-flex justify-content-between align-items-center py-2">
                <span class="small text-muted">Today's Revenue</span>
                <span class="fw-bold text-success">₹<?php echo number_format($todayRevenue, 0); ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="tab-pane fade" id="bankPane" role="tabpanel">
      <div class="row g-4 mb-4">
        <div class="col-lg-7">
          <div class="card ps-gateway-card shadow-sm">
            <div class="ps-gateway-header">
              <div class="d-flex align-items-center gap-3">
                <div class="ps-gateway-icon" style="background: linear-gradient(135deg, #00897b, #004d40);">
                  <i class="fas fa-university"></i>
                </div>
                <div>
                  <h5 class="fw-bold mb-0">Bank Transfer</h5>
                  <small class="text-muted d-flex align-items-center gap-1">
                    <span class="ps-status-dot <?php echo ($manualSettings['is_active'] ?? 'false') === 'true' ? 'ps-status-active' : 'ps-status-inactive'; ?>"></span>
                    <?php echo ($manualSettings['is_active'] ?? 'false') === 'true' ? 'Active' : 'Inactive'; ?>
                  </small>
                </div>
              </div>
              <div class="ps-toggle-switch form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="manualActive" <?php echo ($manualSettings['is_active'] ?? 'false') === 'true' ? 'checked' : ''; ?>>
              </div>
            </div>
            <div class="card-body p-4">
              <form id="manualForm">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_payment_gateway">
                <input type="hidden" name="gateway_name" value="manual">
                <input type="hidden" name="id" value="<?php echo sanitize($manualSettings['id'] ?? ''); ?>">
                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold"><i class="fas fa-user me-1"></i>Account Holder Name</label>
                    <input type="text" class="form-control" name="account_name" value="<?php echo sanitize($manualBankDetails['account_name'] ?? ''); ?>" placeholder="e.g. SafeCore Safety Academy">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold"><i class="fas fa-hashtag me-1"></i>Account Number</label>
                    <input type="text" class="form-control" name="account_number" value="<?php echo sanitize($manualBankDetails['account_number'] ?? ''); ?>" placeholder="e.g. 1234567890">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold"><i class="fas fa-code-branch me-1"></i>IFSC Code</label>
                    <input type="text" class="form-control" name="ifsc_code" value="<?php echo sanitize($manualBankDetails['ifsc_code'] ?? ''); ?>" placeholder="e.g. SBIN0001234" style="text-transform: uppercase;">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold"><i class="fas fa-qrcode me-1"></i>UPI ID</label>
                    <input type="text" class="form-control" name="upi_id" value="<?php echo sanitize($manualBankDetails['upi_id'] ?? ''); ?>" placeholder="e.g. academy@upi">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold"><i class="fas fa-phone me-1"></i>Contact Number</label>
                    <input type="text" class="form-control" name="contact_number" value="<?php echo sanitize($manualBankDetails['contact_number'] ?? ''); ?>" placeholder="e.g. +91 9876543210">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold"><i class="fas fa-building me-1"></i>Bank Name</label>
                    <input type="text" class="form-control" name="bank_name" value="<?php echo sanitize($manualBankDetails['bank_name'] ?? ''); ?>" placeholder="e.g. State Bank of India">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold"><i class="fas fa-code me-1"></i>Account Type</label>
                    <select class="form-select" name="account_type">
                      <option value="savings" <?php echo ($manualBankDetails['account_type'] ?? '') === 'savings' ? 'selected' : ''; ?>>Savings</option>
                      <option value="current" <?php echo ($manualBankDetails['account_type'] ?? '') === 'current' ? 'selected' : ''; ?>>Current</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold"><i class="fas fa-code-branch me-1"></i>Branch Name</label>
                    <input type="text" class="form-control" name="branch_name" value="<?php echo sanitize($manualBankDetails['branch_name'] ?? ''); ?>" placeholder="e.g. Connaught Place Branch">
                  </div>
                  <div class="col-12">
                    <label class="form-label small fw-semibold"><i class="fas fa-info-circle me-1"></i>Instructions for Students</label>
                    <textarea class="form-control" name="instructions" rows="3" placeholder="Enter payment instructions shown to students during checkout..."><?php echo sanitize($manualBankDetails['instructions'] ?? ''); ?></textarea>
                  </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 mt-3">
                  <i class="fas fa-save me-1"></i>Save Bank Transfer Settings
                </button>
              </form>
            </div>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="ps-section-title mb-2"><i class="fas fa-eye me-1"></i>Bank Card Preview</div>
          <div class="ps-bank-preview mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <i class="fas fa-university fa-lg"></i>
              <span class="badge bg-light text-dark rounded-pill" style="font-size:0.7rem;" id="previewBankName"><?php echo sanitize($manualBankDetails['bank_name'] ?? 'Bank Name'); ?></span>
            </div>
            <div class="mb-2">
              <div class="label">Account Holder</div>
              <div class="value" id="previewAccName"><?php echo sanitize($manualBankDetails['account_name'] ?? 'Account Holder Name'); ?></div>
            </div>
            <div class="mb-2">
              <div class="label">Account Number</div>
              <div class="value" id="previewAccNum" style="letter-spacing: 2px;"><?php echo sanitize($manualBankDetails['account_number'] ?? '•••• •••• ••••'); ?></div>
            </div>
            <div class="d-flex gap-4">
              <div>
                <div class="label">IFSC Code</div>
                <div class="value small" id="previewIFSC"><?php echo sanitize($manualBankDetails['ifsc_code'] ?? 'XXXX0000000'); ?></div>
              </div>
              <div>
                <div class="label">UPI ID</div>
                <div class="value small" id="previewUPI"><?php echo sanitize($manualBankDetails['upi_id'] ?? 'upi@bank'); ?></div>
              </div>
            </div>
          </div>

          <div class="card border-0 shadow-sm mb-3" style="border-radius: 14px;">
            <div class="card-body">
              <h6 class="fw-bold mb-3"><i class="fas fa-qrcode me-2" style="color: var(--sc-primary);"></i>UPI QR Code</h6>
              <p class="text-muted small mb-2">Upload a QR code image that students can scan for UPI payments.</p>
              <div class="ps-qr-upload-zone" onclick="document.getElementById('qrCodeInput').click()">
                <?php if (!empty($manualBankDetails['qr_code_url'])): ?>
                  <img src="<?php echo sanitize($manualBankDetails['qr_code_url']); ?>" alt="UPI QR Code" id="qrPreview">
                  <div class="mt-2 small text-muted">Click to change</div>
                <?php else: ?>
                  <div id="qrPlaceholder">
                    <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                    <p class="small text-muted mb-0">Click to upload QR code</p>
                  </div>
                  <img src="" alt="QR Preview" id="qrPreview" style="display:none;">
                <?php endif; ?>
              </div>
              <input type="file" id="qrCodeInput" class="d-none" accept="image/*">
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="tab-pane fade" id="taxPane" role="tabpanel">
      <div class="row g-4">
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm" style="border-radius: 16px;">
            <div class="card-body p-4">
              <h5 class="fw-bold mb-4"><i class="fas fa-receipt me-2 text-primary"></i>GST / Tax Settings</h5>
              <form id="taxForm">
                <?php echo csrf_field(); ?>
                <div class="mb-3">
                  <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="gstEnabled" <?php echo $gstEnabled === 'true' ? 'checked' : ''; ?> style="width:44px;height:22px;">
                    <label class="form-check-label fw-semibold" for="gstEnabled">Enable GST on Payments</label>
                  </div>
                  <small class="text-muted">When enabled, GST will be applied to all course payments</small>
                </div>
                <div id="gstFields" style="<?php echo $gstEnabled !== 'true' ? 'display:none;' : ''; ?>">
                  <div class="mb-3">
                    <label class="form-label small fw-semibold"><i class="fas fa-id-card me-1"></i>GSTIN Number</label>
                    <input type="text" class="form-control" name="gst_number" value="<?php echo sanitize($gstNumber); ?>" placeholder="e.g. 07AAACN0000A1Z5" style="text-transform: uppercase;">
                  </div>
                  <div class="mb-3">
                    <label class="form-label small fw-semibold"><i class="fas fa-percentage me-1"></i>GST Rate (%)</label>
                    <select class="form-select" name="gst_rate">
                      <option value="5" <?php echo $gstRate === '5' ? 'selected' : ''; ?>>5%</option>
                      <option value="12" <?php echo $gstRate === '12' ? 'selected' : ''; ?>>12%</option>
                      <option value="18" <?php echo $gstRate === '18' ? 'selected' : ''; ?>>18% (Standard)</option>
                      <option value="28" <?php echo $gstRate === '28' ? 'selected' : ''; ?>>28%</option>
                    </select>
                  </div>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                  <i class="fas fa-save me-1"></i>Save Tax Settings
                </button>
              </form>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card border-0 shadow-sm" style="border-radius: 16px;">
            <div class="card-body p-4">
              <h5 class="fw-bold mb-4"><i class="fas fa-file-invoice me-2 text-info"></i>Invoice Settings</h5>
              <form id="invoiceForm">
                <?php echo csrf_field(); ?>
                <div class="mb-3">
                  <label class="form-label small fw-semibold"><i class="fas fa-building me-1"></i>Company / Organization Name</label>
                  <input type="text" class="form-control" name="invoice_company" value="<?php echo sanitize($manualBankDetails['invoice_company'] ?? ($currentSettings['site_name'] ?? 'SafeCore Safety Academy')); ?>" placeholder="SafeCore Safety Academy">
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold"><i class="fas fa-map-marker-alt me-1"></i>Registered Address</label>
                  <textarea class="form-control" name="invoice_address" rows="2" placeholder="Enter registered address for invoices"><?php echo sanitize($manualBankDetails['invoice_address'] ?? ''); ?></textarea>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold"><i class="fas fa-envelope me-1"></i>Invoice Email</label>
                  <input type="email" class="form-control" name="invoice_email" value="<?php echo sanitize($manualBankDetails['invoice_email'] ?? ''); ?>" placeholder="billing@example.com">
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold"><i class="fas fa-phone me-1"></i>Invoice Phone</label>
                  <input type="text" class="form-control" name="invoice_phone" value="<?php echo sanitize($manualBankDetails['invoice_phone'] ?? ''); ?>" placeholder="+91 98765 43210">
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold"><i class="fas fa-sticky-note me-1"></i>Invoice Footer Note</label>
                  <textarea class="form-control" name="invoice_footer" rows="2" placeholder="e.g. Thank you for your payment!"><?php echo sanitize($manualBankDetails['invoice_footer'] ?? ''); ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                  <i class="fas fa-save me-1"></i>Save Invoice Settings
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>

      <div class="row mt-4">
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm" style="border-radius: 16px;">
            <div class="card-body p-4">
              <h5 class="fw-bold mb-4"><i class="fas fa-bell me-2 text-warning"></i>Payment Notifications</h5>
              <form id="notifForm">
                <?php echo csrf_field(); ?>
                <div class="form-check form-switch mb-3">
                  <input class="form-check-input" type="checkbox" id="notifPaymentSuccess" <?php echo ($manualBankDetails['notif_payment_success'] ?? 'true') !== 'false' ? 'checked' : ''; ?> style="width:44px;height:22px;">
                  <label class="form-check-label small fw-semibold" for="notifPaymentSuccess">Notify on Successful Payment</label>
                </div>
                <div class="form-check form-switch mb-3">
                  <input class="form-check-input" type="checkbox" id="notifManualPending" <?php echo ($manualBankDetails['notif_manual_pending'] ?? 'true') !== 'false' ? 'checked' : ''; ?> style="width:44px;height:22px;">
                  <label class="form-check-label small fw-semibold" for="notifManualPending">Notify on Manual Payment Submission</label>
                </div>
                <div class="form-check form-switch mb-3">
                  <input class="form-check-input" type="checkbox" id="notifRefund" <?php echo ($manualBankDetails['notif_refund'] ?? 'true') !== 'false' ? 'checked' : ''; ?> style="width:44px;height:22px;">
                  <label class="form-check-label small fw-semibold" for="notifRefund">Notify on Refund Processed</label>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold"><i class="fas fa-envelope me-1"></i>Admin Notification Email</label>
                  <input type="email" class="form-control" name="admin_notify_email" value="<?php echo sanitize($manualBankDetails['admin_notify_email'] ?? ''); ?>" placeholder="admin@example.com">
                </div>
                <button type="submit" class="btn btn-primary w-100">
                  <i class="fas fa-save me-1"></i>Save Notification Settings
                </button>
              </form>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card border-0 shadow-sm" style="border-radius: 16px;">
            <div class="card-body p-4">
              <h5 class="fw-bold mb-4"><i class="fas fa-money-bill-wave me-2 text-success"></i>Currency Settings</h5>
              <form id="currencyForm">
                <?php echo csrf_field(); ?>
                <div class="mb-3">
                  <label class="form-label small fw-semibold"><i class="fas fa-globe me-1"></i>Currency</label>
                  <select class="form-select" name="currency" id="currencySelect">
                    <option value="INR" <?php echo $currency === 'INR' ? 'selected' : ''; ?>>INR - Indian Rupee (₹)</option>
                    <option value="USD" <?php echo $currency === 'USD' ? 'selected' : ''; ?>>USD - US Dollar ($)</option>
                    <option value="EUR" <?php echo $currency === 'EUR' ? 'selected' : ''; ?>>EUR - Euro (€)</option>
                    <option value="GBP" <?php echo $currency === 'GBP' ? 'selected' : ''; ?>>GBP - British Pound (£)</option>
                    <option value="AED" <?php echo $currency === 'AED' ? 'selected' : ''; ?>>AED - UAE Dirham (د.إ)</option>
                    <option value="SAR" <?php echo $currency === 'SAR' ? 'selected' : ''; ?>>SAR - Saudi Riyal (﷼)</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold"><i class="fas fa-dollar-sign me-1"></i>Currency Symbol</label>
                  <input type="text" class="form-control" name="currency_symbol" id="currencySymbolInput" value="<?php echo sanitize($currencySymbol); ?>" placeholder="₹">
                </div>
                <button type="submit" class="btn btn-primary w-100">
                  <i class="fas fa-save me-1"></i>Save Currency Settings
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="tab-pane fade" id="recentPane" role="tabpanel">
      <div class="card border-0 shadow-sm" style="border-radius: 16px;">
        <div class="card-body p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0"><i class="fas fa-history me-2 text-primary"></i>Recent Payments</h5>
            <a href="/admin/payments" class="btn btn-outline-primary btn-sm">
              <i class="fas fa-external-link-alt me-1"></i>View All
            </a>
          </div>
          <?php if (!empty($recentPayments)): ?>
          <div class="table-responsive">
            <table class="table ps-recent-table">
              <thead>
                <tr>
                  <th>Student</th>
                  <th>Course</th>
                  <th>Amount</th>
                  <th>Method</th>
                  <th>Status</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentPayments as $rp):
                  $rpProfile = $profileMap[$rp['user_id'] ?? ''] ?? [];
                  $rpCourse = $courseMap[$rp['course_id'] ?? ''] ?? [];
                  $rpStatus = $rp['status'] ?? 'unknown';
                  $rpStatusClass = match($rpStatus) {
                    'completed', 'paid', 'captured' => 'bg-success',
                    'pending' => 'bg-warning text-dark',
                    'refunded' => 'bg-danger',
                    'failed' => 'bg-secondary',
                    default => 'bg-secondary'
                  };
                ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:30px;height:30px;background:var(--sc-gradient-primary);color:#fff;font-size:0.7rem;font-weight:600;flex-shrink:0;">
                        <?php echo strtoupper(substr($rpProfile['name'] ?? 'U', 0, 1)); ?>
                      </div>
                      <span class="small"><?php echo sanitize($rpProfile['name'] ?? 'Unknown'); ?></span>
                    </div>
                  </td>
                  <td class="small"><?php echo sanitize(mb_substr($rpCourse['title'] ?? 'N/A', 0, 30)); ?><?php echo mb_strlen($rpCourse['title'] ?? '') > 30 ? '...' : ''; ?></td>
                  <td class="fw-semibold">₹<?php echo number_format(floatval($rp['amount'] ?? 0), 0); ?></td>
                  <td><span class="badge bg-light text-dark" style="font-size:0.7rem;"><?php echo ucfirst($rp['payment_method'] ?? 'N/A'); ?></span></td>
                  <td><span class="badge <?php echo $rpStatusClass; ?> rounded-pill" style="font-size:0.7rem;"><?php echo ucfirst($rpStatus); ?></span></td>
                  <td class="small text-muted"><?php echo sanitize(substr($rp['created_at'] ?? '', 0, 16)); ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php else: ?>
          <div class="text-center py-5 text-muted">
            <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
            <p class="mb-0">No payments recorded yet</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

['razorpayForm','phonepeForm'].forEach(formId => {
  document.getElementById(formId).addEventListener('submit', function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this));
    data.csrf_token = csrfToken;
    const activeEl = document.getElementById(formId === 'razorpayForm' ? 'razorpayActive' : 'phonepeActive');
    data.is_active = activeEl.checked ? 'true' : 'false';
    fetch('/api/auth', {
      method:'POST',
      headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
      body:JSON.stringify(data)
    }).then(r=>r.json()).then(d=>{
      if(d.success) toastr.success(d.message||'Settings saved successfully!');
      else toastr.error(d.error||'Error saving settings');
    });
  });
});

document.getElementById('manualForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const formData = Object.fromEntries(new FormData(this));
  const bankDetails = JSON.stringify({
    account_name: formData.account_name || '',
    account_number: formData.account_number || '',
    ifsc_code: formData.ifsc_code || '',
    upi_id: formData.upi_id || '',
    contact_number: formData.contact_number || '',
    bank_name: formData.bank_name || '',
    account_type: formData.account_type || 'savings',
    branch_name: formData.branch_name || '',
    instructions: formData.instructions || '',
    qr_code_url: document.getElementById('qrPreview')?.src || '',
    gst_enabled: document.getElementById('gstEnabled')?.checked ? 'true' : 'false',
    gst_number: document.querySelector('[name="gst_number"]')?.value || '',
    gst_rate: document.querySelector('[name="gst_rate"]')?.value || '18',
    currency: document.getElementById('currencySelect')?.value || 'INR',
    currency_symbol: document.getElementById('currencySymbolInput')?.value || '₹',
    invoice_company: document.querySelector('[name="invoice_company"]')?.value || '',
    invoice_address: document.querySelector('[name="invoice_address"]')?.value || '',
    invoice_email: document.querySelector('[name="invoice_email"]')?.value || '',
    invoice_phone: document.querySelector('[name="invoice_phone"]')?.value || '',
    invoice_footer: document.querySelector('[name="invoice_footer"]')?.value || '',
    notif_payment_success: document.getElementById('notifPaymentSuccess')?.checked ? 'true' : 'false',
    notif_manual_pending: document.getElementById('notifManualPending')?.checked ? 'true' : 'false',
    notif_refund: document.getElementById('notifRefund')?.checked ? 'true' : 'false',
    admin_notify_email: document.querySelector('[name="admin_notify_email"]')?.value || ''
  });
  const data = {
    action: 'save_payment_gateway',
    gateway_name: 'manual',
    api_key: bankDetails,
    api_secret: '',
    is_active: document.getElementById('manualActive').checked ? 'true' : 'false',
    mode: 'live',
    csrf_token: csrfToken,
    id: formData.id || ''
  };
  fetch('/api/auth', {
    method:'POST',
    headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
    body:JSON.stringify(data)
  }).then(r=>r.json()).then(d=>{
    if(d.success) toastr.success(d.message||'Bank transfer settings saved!');
    else toastr.error(d.error||'Error saving settings');
  });
});

function saveAllSettings(successMsg) {
  const manualForm = document.getElementById('manualForm');
  if (manualForm) {
    manualForm.dispatchEvent(new Event('submit'));
  }
}

['taxForm', 'invoiceForm', 'notifForm', 'currencyForm'].forEach(formId => {
  const form = document.getElementById(formId);
  if (form) {
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      saveAllSettings(formId + ' saved');
    });
  }
});

document.getElementById('gstEnabled')?.addEventListener('change', function() {
  document.getElementById('gstFields').style.display = this.checked ? '' : 'none';
});

const manualForm = document.getElementById('manualForm');
if (manualForm) {
  manualForm.querySelectorAll('input[name="account_name"], input[name="account_number"], input[name="ifsc_code"], input[name="upi_id"], input[name="bank_name"]').forEach(el => {
    el.addEventListener('input', function() {
      const field = this.name;
      const val = this.value || '';
      if (field === 'account_name') document.getElementById('previewAccName').textContent = val || 'Account Holder Name';
      if (field === 'account_number') document.getElementById('previewAccNum').textContent = val || '•••• •••• ••••';
      if (field === 'ifsc_code') document.getElementById('previewIFSC').textContent = val || 'XXXX0000000';
      if (field === 'upi_id') document.getElementById('previewUPI').textContent = val || 'upi@bank';
      if (field === 'bank_name') document.getElementById('previewBankName').textContent = val || 'Bank Name';
    });
  });
}

const qrInput = document.getElementById('qrCodeInput');
if (qrInput) {
  qrInput.addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;
    const formData = new FormData();
    formData.append('image', file);
    formData.append('action', 'upload');
    formData.append('target_folder', 'uploads');
    formData.append('csrf_token', csrfToken);
    fetch('/api/images', {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': csrfToken },
      body: formData
    }).then(r => r.json()).then(d => {
      if (d.success && d.url) {
        const preview = document.getElementById('qrPreview');
        const placeholder = document.getElementById('qrPlaceholder');
        if (preview) {
          preview.src = d.url;
          preview.style.display = '';
        }
        if (placeholder) placeholder.style.display = 'none';
        toastr.success('QR code uploaded! Save settings to apply.');
      } else {
        toastr.error(d.message || 'Upload failed');
      }
    }).catch(() => toastr.error('Upload failed'));
  });
}

const currencyMap = {INR:'₹', USD:'$', EUR:'€', GBP:'£', AED:'د.إ', SAR:'﷼'};
document.getElementById('currencySelect')?.addEventListener('change', function() {
  const sym = currencyMap[this.value] || this.value;
  document.getElementById('currencySymbolInput').value = sym;
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
