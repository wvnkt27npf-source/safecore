<?php
global $lang;
$pageTitle = $lang->get('nav.cert_verification');
$pageDescription = 'Verify the authenticity of SafeCore Safety Academy certificates using certificate number or QR code scanning.';
ob_start();
?>

<section class="py-4" style="background: linear-gradient(135deg, rgba(var(--sc-primary-rgb), 0.9), rgba(var(--sc-primary-rgb), 0.8)), url('/assets/images/verify_certificate_hero.webp'); background-size: cover; background-position: center;">
  <div class="container">
    <div class="text-white py-3">
      <h1 class="fw-bold"><?php echo sanitize($lang->get('certificates.verify')); ?></h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="/" class="text-white-50"><?php echo sanitize($lang->get('nav.home')); ?></a></li>
          <li class="breadcrumb-item text-white active"><?php echo sanitize($lang->get('nav.cert_verification')); ?></li>
        </ol>
      </nav>
    </div>
  </div>
</section>

<style>
.verify-main-card {
  border: none;
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 12px 40px rgba(0,0,0,0.08);
}
.verify-left-panel {
  background: linear-gradient(160deg, var(--sc-primary) 0%, #0f3460 100%);
  padding: 48px 36px;
  color: #fff;
  display: flex;
  flex-direction: column;
  justify-content: center;
  min-height: 420px;
}
.verify-shield-icon {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  background: rgba(255,255,255,0.12);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 24px;
  font-size: 2rem;
  border: 2px solid rgba(255,255,255,0.2);
}
.verify-step {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  margin-bottom: 20px;
}
.verify-step-num {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: rgba(255,255,255,0.15);
  border: 1px solid rgba(255,255,255,0.25);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.85rem;
  flex-shrink: 0;
}
.verify-step-text h6 {
  margin: 0 0 2px;
  font-weight: 600;
  font-size: 0.95rem;
}
.verify-step-text p {
  margin: 0;
  font-size: 0.8rem;
  opacity: 0.7;
  line-height: 1.4;
}
.verify-right-panel {
  padding: 48px 40px;
  display: flex;
  flex-direction: column;
  justify-content: center;
}
.verify-input-wrapper {
  position: relative;
  margin-bottom: 20px;
}
.verify-input-wrapper .form-control {
  border: 2px solid #e0e0e0;
  border-radius: 14px;
  padding: 16px 20px 16px 52px;
  font-size: 1.05rem;
  transition: border-color 0.3s, box-shadow 0.3s;
  letter-spacing: 1px;
  font-weight: 500;
}
.verify-input-wrapper .form-control:focus {
  border-color: var(--sc-primary);
  box-shadow: 0 0 0 4px rgba(var(--sc-primary-rgb), 0.1);
}
.verify-input-wrapper .input-icon {
  position: absolute;
  left: 18px;
  top: 50%;
  transform: translateY(-50%);
  color: #aaa;
  font-size: 1.1rem;
  pointer-events: none;
  transition: color 0.3s;
}
.verify-input-wrapper .form-control:focus + .input-icon,
.verify-input-wrapper .form-control:not(:placeholder-shown) + .input-icon {
  color: var(--sc-primary);
}
.verify-submit-btn {
  width: 100%;
  border: none;
  border-radius: 14px;
  padding: 16px;
  font-size: 1.05rem;
  font-weight: 600;
  background: var(--sc-gradient-primary);
  color: #fff;
  cursor: pointer;
  transition: transform 0.2s, box-shadow 0.2s;
  position: relative;
  overflow: hidden;
}
.verify-submit-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(var(--sc-primary-rgb), 0.3);
}
.verify-submit-btn:active {
  transform: translateY(0);
}
.verify-trust-badges {
  display: flex;
  gap: 16px;
  justify-content: center;
  flex-wrap: wrap;
  margin-top: 24px;
}
.verify-trust-badge {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.78rem;
  color: #888;
}
.verify-trust-badge i {
  font-size: 0.85rem;
}
.verify-sample {
  text-align: center;
  margin-top: 16px;
}
.verify-sample span {
  font-size: 0.8rem;
  color: #aaa;
}
.verify-sample code {
  font-size: 0.8rem;
  background: rgba(var(--sc-primary-rgb), 0.08);
  color: var(--sc-primary);
  padding: 3px 10px;
  border-radius: 6px;
  cursor: pointer;
  transition: background 0.2s;
}
.verify-sample code:hover {
  background: rgba(var(--sc-primary-rgb), 0.15);
}
.verify-features {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 24px;
  margin-top: 48px;
}
.verify-feature-card {
  text-align: center;
  padding: 28px 20px;
  background: #fff;
  border-radius: 16px;
  box-shadow: 0 4px 16px rgba(0,0,0,0.05);
  transition: transform 0.3s, box-shadow 0.3s;
}
.verify-feature-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 24px rgba(0,0,0,0.1);
}
.verify-feature-icon {
  width: 56px;
  height: 56px;
  border-radius: 14px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1.3rem;
  margin-bottom: 14px;
}
.verify-feature-card h6 {
  font-weight: 700;
  margin-bottom: 6px;
  font-size: 0.95rem;
}
.verify-feature-card p {
  font-size: 0.82rem;
  color: #888;
  margin: 0;
  line-height: 1.5;
}
@media (max-width: 991px) {
  .verify-left-panel {
    min-height: auto;
    padding: 36px 28px;
  }
  .verify-right-panel {
    padding: 36px 28px;
  }
}
@media (max-width: 767px) {
  .verify-features {
    grid-template-columns: 1fr;
    gap: 16px;
    margin-top: 32px;
  }
  .verify-right-panel {
    padding: 28px 20px;
  }
  .verify-left-panel {
    padding: 28px 20px;
  }
}

.cert-result-card {
  border-radius: 16px;
  overflow: hidden;
  border: none;
  box-shadow: 0 8px 32px rgba(0,0,0,0.12);
}
.cert-result-header {
  padding: 28px 24px 20px;
  text-align: center;
}
.cert-result-header.valid {
  background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
}
.cert-result-header.invalid {
  background: linear-gradient(135deg, #ffebee, #ffcdd2);
}
.cert-check-icon {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 12px;
  font-size: 1.8rem;
}
.cert-check-icon.valid {
  background: #fff;
  color: #2e7d32;
  box-shadow: 0 4px 12px rgba(46,125,50,0.2);
}
.cert-check-icon.invalid {
  background: #fff;
  color: #c62828;
  box-shadow: 0 4px 12px rgba(198,40,40,0.2);
}
.cert-avatar {
  width: 88px;
  height: 88px;
  border-radius: 50%;
  object-fit: cover;
  border: 4px solid #fff;
  box-shadow: 0 4px 16px rgba(0,0,0,0.15);
  margin-top: -44px;
  background: #fff;
}
.cert-avatar-placeholder {
  width: 88px;
  height: 88px;
  border-radius: 50%;
  border: 4px solid #fff;
  box-shadow: 0 4px 16px rgba(0,0,0,0.15);
  margin-top: -44px;
  background: linear-gradient(135deg, #e3f2fd, #bbdefb);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #1565c0;
  font-size: 2rem;
}
.cert-detail-row {
  display: flex;
  align-items: flex-start;
  padding: 10px 0;
  border-bottom: 1px solid #f0f0f0;
  gap: 12px;
}
.cert-detail-row:last-child {
  border-bottom: none;
}
.cert-detail-icon {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 0.85rem;
}
.cert-detail-label {
  font-size: 0.75rem;
  color: #999;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin-bottom: 2px;
}
.cert-detail-value {
  font-weight: 600;
  color: #333;
  font-size: 0.95rem;
  word-break: break-word;
}
@media (max-width: 576px) {
  .cert-result-card { border-radius: 12px; }
  .cert-result-header { padding: 20px 16px 16px; }
  .cert-detail-value { font-size: 0.88rem; }
}
</style>

<section class="py-5" style="background: var(--sc-light);">
  <div class="container">
    <div class="verify-main-card" data-reveal="fade-up">
      <div class="row g-0">
        <div class="col-lg-5">
          <div class="verify-left-panel">
            <div class="verify-shield-icon">
              <i class="fas fa-shield-alt"></i>
            </div>
            <h3 class="fw-bold mb-2">Instant Certificate Verification</h3>
            <p style="opacity:0.75;font-size:0.9rem;margin-bottom:32px;line-height:1.6;">Verify the authenticity of any certificate issued by SafeCore Safety Academy in seconds. Our tamper-proof system ensures trust and credibility.</p>

            <div class="verify-step">
              <div class="verify-step-num">1</div>
              <div class="verify-step-text">
                <h6>Enter Certificate Number</h6>
                <p>Find the number on your certificate or scan the QR code</p>
              </div>
            </div>
            <div class="verify-step">
              <div class="verify-step-num">2</div>
              <div class="verify-step-text">
                <h6>Instant Verification</h6>
                <p>Our system checks against the secure database instantly</p>
              </div>
            </div>
            <div class="verify-step">
              <div class="verify-step-num">3</div>
              <div class="verify-step-text">
                <h6>View Certificate Details</h6>
                <p>See student info, course name, and issue date</p>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-7">
          <div class="verify-right-panel">
            <div class="text-center mb-4">
              <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle" style="width:72px;height:72px;background:linear-gradient(135deg, rgba(var(--sc-primary-rgb),0.1), rgba(var(--sc-primary-rgb),0.05));">
                <i class="fas fa-qrcode fa-2x" style="color:var(--sc-primary);"></i>
              </div>
              <h4 class="fw-bold mb-1">Verify a Certificate</h4>
              <p class="text-muted" style="font-size:0.9rem;">Enter the certificate number printed on the document</p>
            </div>

            <form id="verifyCertForm" class="needs-validation" novalidate>
              <?php echo csrf_field(); ?>
              <div class="verify-input-wrapper">
                <input type="text" class="form-control" id="certNumber" name="certificate_number" placeholder="e.g. 001/25-26" required autocomplete="off">
                <i class="fas fa-hashtag input-icon"></i>
              </div>
              <div class="invalid-feedback text-start mb-3" style="margin-top:-14px;"><?php echo sanitize($lang->get('validation.required')); ?></div>

              <button type="submit" class="verify-submit-btn" id="verifyBtn">
                <i class="fas fa-search me-2"></i>Verify Certificate
              </button>
            </form>

            <div class="verify-sample">
              <span>Try sample: </span>
              <code id="sampleCert">001/25-26</code>
            </div>

            <div class="verify-trust-badges">
              <div class="verify-trust-badge">
                <i class="fas fa-lock" style="color:#2e7d32;"></i>
                <span>Secure Verification</span>
              </div>
              <div class="verify-trust-badge">
                <i class="fas fa-bolt" style="color:#f57f17;"></i>
                <span>Instant Results</span>
              </div>
              <div class="verify-trust-badge">
                <i class="fas fa-check-circle" style="color:#1565c0;"></i>
                <span>Official Records</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="verify-features" data-reveal="fade-up" data-reveal-delay="200">
      <div class="verify-feature-card">
        <div class="verify-feature-icon" style="background:#e3f2fd;color:#1565c0;">
          <i class="fas fa-qrcode"></i>
        </div>
        <h6>QR Code Scan</h6>
        <p>Scan the QR code on any certificate for instant verification via your phone camera</p>
      </div>
      <div class="verify-feature-card">
        <div class="verify-feature-icon" style="background:#fff3e0;color:#e65100;">
          <i class="fas fa-user-check"></i>
        </div>
        <h6>Identity Verified</h6>
        <p>View student photo and masked Aadhaar for identity confirmation</p>
      </div>
      <div class="verify-feature-card">
        <div class="verify-feature-icon" style="background:#e8f5e9;color:#2e7d32;">
          <i class="fas fa-globe"></i>
        </div>
        <h6>Employer Friendly</h6>
        <p>Share the verification link with employers for quick background checks</p>
      </div>
    </div>
  </div>
</section>

<div class="modal fade" id="certResultModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
    <div class="modal-content cert-result-card">
      <div id="certResultContent"></div>
    </div>
  </div>
</div>

<script>
document.getElementById('sampleCert').addEventListener('click', function() {
  document.getElementById('certNumber').value = this.textContent;
  document.getElementById('certNumber').focus();
});

function verifyCertificate(certNum) {
  var csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  var btn = document.getElementById('verifyBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Verifying...';

  fetch('/api/certificates', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify({ action: 'verify', certificate_number: certNum })
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-search me-2"></i>Verify Certificate';
    if (data.success && data.data && data.data.is_valid && !data.data.is_expired) {
      showValidCert(data.data);
    } else if (data.success && data.data && data.data.is_valid && data.data.is_expired) {
      showExpiredCert(data.data);
    } else {
      showInvalidCert();
    }
  })
  .catch(function() {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-search me-2"></i>Verify Certificate';
    showInvalidCert();
  });
}

function showValidCert(d) {
  var avatarHtml = '';
  if (d.avatar_url) {
    avatarHtml = '<img src="' + escHtml(d.avatar_url) + '" alt="Photo" class="cert-avatar">';
  } else {
    avatarHtml = '<div class="cert-avatar-placeholder"><i class="fas fa-user-graduate"></i></div>';
  }

  var aadharRow = '';
  if (d.masked_aadhar) {
    aadharRow = '<div class="cert-detail-row">' +
      '<div class="cert-detail-icon" style="background:#fff3e0;color:#e65100;"><i class="fas fa-id-card"></i></div>' +
      '<div><div class="cert-detail-label">Aadhaar Number</div><div class="cert-detail-value">' + escHtml(d.masked_aadhar) + '</div></div>' +
      '</div>';
  }

  var html = '<div class="cert-result-header valid">' +
    '<div class="cert-check-icon valid"><i class="fas fa-check"></i></div>' +
    '<h5 style="color:#2e7d32;font-weight:700;margin:0;">Certificate Verified</h5>' +
    '<p style="color:#558b2f;font-size:0.85rem;margin:4px 0 0;">This certificate is authentic and valid</p>' +
    '</div>' +
    '<div class="text-center">' + avatarHtml + '</div>' +
    '<div class="text-center mt-2 mb-1"><h6 class="fw-bold mb-0">' + escHtml(d.student_name || 'N/A') + '</h6></div>' +
    '<div class="px-4 pb-4 pt-2">' +
    '<div class="cert-detail-row">' +
    '<div class="cert-detail-icon" style="background:#e3f2fd;color:#1565c0;"><i class="fas fa-hashtag"></i></div>' +
    '<div><div class="cert-detail-label">Certificate Number</div><div class="cert-detail-value">' + escHtml(d.certificate_number || '') + '</div></div>' +
    '</div>' +
    aadharRow +
    '<div class="cert-detail-row">' +
    '<div class="cert-detail-icon" style="background:#f3e5f5;color:#7b1fa2;"><i class="fas fa-book"></i></div>' +
    '<div><div class="cert-detail-label">Course Name</div><div class="cert-detail-value">' + escHtml(d.course_title || 'N/A') + '</div></div>' +
    '</div>' +
    '<div class="cert-detail-row">' +
    '<div class="cert-detail-icon" style="background:#e8f5e9;color:#2e7d32;"><i class="fas fa-calendar-check"></i></div>' +
    '<div><div class="cert-detail-label">Issued Date</div><div class="cert-detail-value">' + formatDate(d.issued_at) + '</div></div>' +
    '</div>' +
    (d.valid_until ? '<div class="cert-detail-row">' +
    '<div class="cert-detail-icon" style="background:#e3f2fd;color:#0277bd;"><i class="fas fa-clock"></i></div>' +
    '<div><div class="cert-detail-label">Valid Until</div><div class="cert-detail-value">' + escHtml(d.valid_until) + '</div></div>' +
    '</div>' : '') +
    '<button class="btn btn-sc-primary w-100 mt-3" data-bs-dismiss="modal" style="border-radius:10px;padding:10px;"><i class="fas fa-check me-2"></i>Done</button>' +
    '</div>';

  document.getElementById('certResultContent').innerHTML = html;
  var modal = new bootstrap.Modal(document.getElementById('certResultModal'));
  modal.show();
}

function showExpiredCert(d) {
  var avatarHtml = '';
  if (d.avatar_url) {
    avatarHtml = '<img src="' + escHtml(d.avatar_url) + '" alt="Photo" class="cert-avatar">';
  } else {
    avatarHtml = '<div class="cert-avatar-placeholder" style="background:#fff3e0;color:#e65100;"><i class="fas fa-user-graduate"></i></div>';
  }

  var aadharRow = '';
  if (d.masked_aadhar) {
    aadharRow = '<div class="cert-detail-row">' +
      '<div class="cert-detail-icon" style="background:#fff3e0;color:#e65100;"><i class="fas fa-id-card"></i></div>' +
      '<div><div class="cert-detail-label">Aadhaar Number</div><div class="cert-detail-value">' + escHtml(d.masked_aadhar) + '</div></div>' +
      '</div>';
  }

  var html = '<div class="cert-result-header" style="background:linear-gradient(135deg,#fff8e1,#ffe082);border-bottom:3px solid #f9a825;padding:28px 20px 20px;text-align:center;">' +
    '<div class="cert-check-icon" style="background:#fff3e0;color:#e65100;width:56px;height:56px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.5rem;margin:0 auto 12px;border:2px solid #ffcc02;"><i class="fas fa-exclamation-triangle"></i></div>' +
    '<h5 style="color:#bf360c;font-weight:700;margin:0;">Certificate Expired</h5>' +
    '<p style="color:#e65100;font-size:0.85rem;margin:4px 0 0;">This certificate has passed its validity date</p>' +
    '</div>' +
    '<div class="text-center">' + avatarHtml + '</div>' +
    '<div class="text-center mt-2 mb-1"><h6 class="fw-bold mb-0">' + escHtml(d.student_name || 'N/A') + '</h6></div>' +
    '<div class="px-4 pb-4 pt-2">' +
    '<div class="cert-detail-row">' +
    '<div class="cert-detail-icon" style="background:#e3f2fd;color:#1565c0;"><i class="fas fa-hashtag"></i></div>' +
    '<div><div class="cert-detail-label">Certificate Number</div><div class="cert-detail-value">' + escHtml(d.certificate_number || '') + '</div></div>' +
    '</div>' +
    aadharRow +
    '<div class="cert-detail-row">' +
    '<div class="cert-detail-icon" style="background:#f3e5f5;color:#7b1fa2;"><i class="fas fa-book"></i></div>' +
    '<div><div class="cert-detail-label">Course Name</div><div class="cert-detail-value">' + escHtml(d.course_title || 'N/A') + '</div></div>' +
    '</div>' +
    '<div class="cert-detail-row">' +
    '<div class="cert-detail-icon" style="background:#e8f5e9;color:#2e7d32;"><i class="fas fa-calendar-check"></i></div>' +
    '<div><div class="cert-detail-label">Issued Date</div><div class="cert-detail-value">' + formatDate(d.issued_at) + '</div></div>' +
    '</div>' +
    (d.valid_until ? '<div class="cert-detail-row">' +
    '<div class="cert-detail-icon" style="background:#ffebee;color:#c62828;"><i class="fas fa-calendar-times"></i></div>' +
    '<div><div class="cert-detail-label">Expired On</div><div class="cert-detail-value" style="color:#c62828;font-weight:600;">' + escHtml(d.valid_until) + '</div></div>' +
    '</div>' : '') +
    '<div class="alert mt-3 mb-0 py-2 px-3" style="background:#fff8e1;border:1px solid #ffca28;border-radius:8px;font-size:0.82rem;color:#5d4037;"><i class="fas fa-info-circle me-1"></i>Please contact SafeCore Safety Academy to renew this certification.</div>' +
    '<button class="btn w-100 mt-3" data-bs-dismiss="modal" style="background:#e65100;color:#fff;border-radius:10px;padding:10px;font-weight:600;"><i class="fas fa-times me-2"></i>Close</button>' +
    '</div>';

  document.getElementById('certResultContent').innerHTML = html;
  var modal = new bootstrap.Modal(document.getElementById('certResultModal'));
  modal.show();
}

function showInvalidCert() {
  var html = '<div class="cert-result-header invalid">' +
    '<div class="cert-check-icon invalid"><i class="fas fa-times"></i></div>' +
    '<h5 style="color:#c62828;font-weight:700;margin:0;">Certificate Not Found</h5>' +
    '<p style="color:#d32f2f;font-size:0.85rem;margin:4px 0 0;">This certificate could not be verified</p>' +
    '</div>' +
    '<div class="p-4 text-center">' +
    '<div class="mb-3"><i class="fas fa-exclamation-triangle fa-2x" style="color:#ffb74d;"></i></div>' +
    '<p class="text-muted mb-1">The certificate number you entered does not match our records.</p>' +
    '<p class="text-muted small">Please double-check the number and try again. If you believe this is an error, please contact the academy.</p>' +
    '<button class="btn btn-outline-danger w-100 mt-2" data-bs-dismiss="modal" style="border-radius:10px;padding:10px;"><i class="fas fa-arrow-left me-2"></i>Try Again</button>' +
    '</div>';

  document.getElementById('certResultContent').innerHTML = html;
  var modal = new bootstrap.Modal(document.getElementById('certResultModal'));
  modal.show();
}

function escHtml(str) {
  if (!str) return '';
  var div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

function formatDate(dateStr) {
  if (!dateStr) return 'N/A';
  try {
    var d = new Date(dateStr);
    if (isNaN(d.getTime())) return dateStr;
    var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    return d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
  } catch(e) {
    return dateStr;
  }
}

document.addEventListener('DOMContentLoaded', function() {
  document.getElementById('verifyCertForm').addEventListener('submit', function(e) {
    e.preventDefault();
    if (!this.checkValidity()) { this.classList.add('was-validated'); return; }
    verifyCertificate(document.getElementById('certNumber').value.trim());
  });

  var urlParams = new URLSearchParams(window.location.search);
  var certFromUrl = urlParams.get('number');
  if (certFromUrl && certFromUrl.trim()) {
    document.getElementById('certNumber').value = certFromUrl.trim();
    verifyCertificate(certFromUrl.trim());
  }
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
