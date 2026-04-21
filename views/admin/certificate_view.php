<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();

$certId = $routeParams['id'] ?? '';
$certificate = $db->getById('certificates', $certId);

if (!$certificate) {
    flash('error', 'Certificate not found.');
    redirect('/admin/certificates');
}

$course = $db->getById('courses', $certificate['course_id']);
$courseTitle = $course ? $course['title'] : 'Unknown Course';

$profile = $db->where('profiles', 'user_id', $certificate['user_id']);
$studentName = !empty($profile) ? $profile[0]['name'] : 'Unknown Student';
$avatarUrl = !empty($profile) ? ($profile[0]['avatar_url'] ?? '') : '';
$fatherName = !empty($profile) ? ($profile[0]['father_name'] ?? '') : '';
$registrationNumber = !empty($profile) ? ($profile[0]['registration_number'] ?? '') : '';

$pageTitle = 'Certificate: ' . ($certificate['certificate_number'] ?? '');

$certSettingsAll = $db->getAll('certificate_settings');
$cs = !empty($certSettingsAll) ? $certSettingsAll[0] : [];

$certTemplate = $cs['certificate_template'] ?? 'classic_gold';

$templateDefaults = [
    'classic_gold' => ['border' => '#c8a951', 'title' => '#1a237e', 'name' => '#c62828'],
    'modern_blue' => ['border' => '#1565c0', 'title' => '#0d47a1', 'name' => '#1565c0'],
    'royal_purple' => ['border' => '#6a1b9a', 'title' => '#4a148c', 'name' => '#b71c1c'],
    'emerald_green' => ['border' => '#2e7d32', 'title' => '#1b5e20', 'name' => '#bf360c'],
    'crimson_red' => ['border' => '#b71c1c', 'title' => '#880e4f', 'name' => '#1a237e'],
];

$borderColor = $cs['border_color'] ?? ($templateDefaults[$certTemplate]['border'] ?? '#c8a951');
$titleColor = $cs['title_color'] ?? ($templateDefaults[$certTemplate]['title'] ?? '#1a237e');
$nameColor = $cs['name_color'] ?? ($templateDefaults[$certTemplate]['name'] ?? '#c62828');
$headerText = $cs['header_text'] ?? 'CERTIFICATE OF COMPLETION';
$subtitleText = $cs['subtitle_text'] ?? 'Empowering Safety Professionals';
$logoUrl = $cs['logo_url'] ?? '';
$signatureUrl = $cs['signature_url'] ?? '';
$backgroundUrl = $cs['background_url'] ?? '';
$sig1Name = $cs['signatory_1_name'] ?? '';
$sig1Title = $cs['signatory_1_title'] ?? 'Director';
$sig2Name = $cs['signatory_2_name'] ?? '';
$sig2Title = $cs['signatory_2_title'] ?? 'Authorized Signatory';
$issuerTitle = $cs['issuer_title'] ?? '';

$certNumber = $certificate['certificate_number'];
$issuedDate = formatDate($certificate['issued_at'], 'd M Y');
$isValid = ($certificate['is_valid'] ?? 'true') === 'true';
$verifyUrl = getBaseUrl() . '/verify-certificate?number=' . urlencode($certNumber);
$qrUrl = '/api/qr-proxy?data=' . urlencode($verifyUrl);

$certCategory = $certificate['cert_category'] ?? '';
$validUntil = $certificate['valid_until'] ?? '';
$validityYears = $certificate['validity_years'] ?? '0';
$hasIdCard = ($certificate['has_id_card'] ?? 'false') === 'true';
$courseDuration = $course['duration'] ?? '';

if ($course) {
    $catInfo = getCertificateCategory($course, $db);
    if (empty($certCategory)) {
        $certCategory = $catInfo['type'] ?? 'elearning';
    }
    if (!$hasIdCard && ($catInfo['has_id_card'] ?? false)) {
        $hasIdCard = true;
    }
    // For trade/competency certs only: month-based duration takes priority over category year rules
    $_isTradeOrComp = in_array($catInfo['type'] ?? '', ['trade_validation', 'competency_building']);
    $_tradeMonths = 0;
    if ($_isTradeOrComp) {
        $tradeDurStr = $catInfo['trade_duration'] ?? $courseDuration;
        if (preg_match('/(\d+)\s*month/i', (string)$tradeDurStr, $_m)) {
            $_tradeMonths = (int)$_m[1];
        }
    }
    if (empty($validUntil) && $_tradeMonths > 0 && !empty($certificate['issued_at'])) {
        $validUntil = date('Y-m-d', strtotime($certificate['issued_at'] . ' + ' . $_tradeMonths . ' months'));
        $validityLabel = $_tradeMonths . ' Month' . ($_tradeMonths > 1 ? 's' : '');
    } else {
        // Fall back to year-based validity (applies to all categories including academic/elearning)
        if ((empty($validityYears) || $validityYears === '0') && ($catInfo['validity_years'] ?? 0) > 0) {
            $validityYears = (string)$catInfo['validity_years'];
        }
        if (empty($validUntil) && (int)$validityYears > 0 && !empty($certificate['issued_at'])) {
            $validUntil = date('Y-m-d', strtotime($certificate['issued_at'] . ' + ' . $validityYears . ' years'));
        }
    }
} else {
    $catInfo = ['type' => $certCategory ?: 'elearning'];
}

$tradeIdForDesign = $catInfo['trade_id'] ?? '';
$validUntilFormatted = !empty($validUntil) ? formatDate($validUntil, 'd M Y') : '';
$validityLabel = $validityLabel ?? (((int)$validityYears > 0) ? $validityYears . ' Year' . ((int)$validityYears > 1 ? 's' : '') : '');

$showIdCard = isset($_GET['view']) && $_GET['view'] === 'idcard' && $hasIdCard;
$autoDownload = isset($_GET['auto_download']) && $_GET['auto_download'] === '1';

$catLabels = [
    'academic' => 'Academic',
    'competency_building' => 'Competency Building',
    'trade_validation' => 'Trade Validation',
    'elearning' => 'E-Learning',
];
$catBadgeColors = [
    'academic' => 'bg-primary',
    'competency_building' => 'bg-success',
    'trade_validation' => 'bg-warning text-dark',
    'elearning' => 'bg-info',
];

ob_start();
?>

<link rel="stylesheet" href="/assets/css/certificates.css">

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
  <a href="/admin/certificates" class="btn btn-outline-secondary">
    <i class="fas fa-arrow-left me-1"></i>Back to Certificates
  </a>
  <div class="d-flex gap-2 align-items-center">
    <div class="me-3">
      <span class="fw-semibold"><?php echo sanitize($studentName); ?></span>
      <span class="text-muted mx-1">|</span>
      <code><?php echo sanitize($certNumber); ?></code>
      <span class="text-muted mx-1">|</span>
      <span class="badge <?php echo $catBadgeColors[$certCategory] ?? 'bg-secondary'; ?>"><?php echo $catLabels[$certCategory] ?? 'Certificate'; ?></span>
      <span class="text-muted mx-1">|</span>
      <?php if ($isValid): ?>
        <span class="badge bg-success">Valid</span>
      <?php else: ?>
        <span class="badge bg-danger">Revoked</span>
      <?php endif; ?>
    </div>
    <?php if ($hasIdCard): ?>
      <?php if ($showIdCard): ?>
        <a href="/admin/certificate-view/<?php echo sanitize($certId); ?>" class="btn btn-outline-primary btn-sm">
          <i class="fas fa-certificate me-1"></i>Certificate
        </a>
      <?php else: ?>
        <a href="/admin/certificate-view/<?php echo sanitize($certId); ?>?view=idcard" class="btn btn-outline-info btn-sm">
          <i class="fas fa-id-card me-1"></i>ID Card
        </a>
      <?php endif; ?>
    <?php endif; ?>
    <button onclick="window.print()" class="btn btn-primary">
      <i class="fas fa-print me-1"></i>Print
    </button>
    <?php if ($showIdCard): ?>
      <button onclick="downloadIdCardPDF()" class="btn btn-success" id="btnDownload">
        <i class="fas fa-download me-1"></i>Download ID Card
      </button>
    <?php else: ?>
      <button onclick="downloadCertificatePDF()" class="btn btn-success" id="btnDownload">
        <i class="fas fa-download me-1"></i>Download PDF
      </button>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($validUntil)): ?>
  <?php $isExpired = isCertExpired($certificate, $validUntil); ?>
  <div class="alert <?php echo $isExpired ? 'alert-danger' : 'alert-info'; ?> no-print mb-3">
    <i class="fas fa-<?php echo $isExpired ? 'exclamation-triangle' : 'info-circle'; ?> me-2"></i>
    <?php if ($isExpired): ?>
      This certificate expired on <?php echo formatDate($validUntil, 'd M Y'); ?>.
    <?php else: ?>
      Valid until <?php echo formatDate($validUntil, 'd M Y'); ?>
      <?php if (!empty($validityLabel)): ?>(<?php echo sanitize($validityLabel); ?> validity).<?php endif; ?>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if ($showIdCard): ?>
  <?php
  $certCategoryType = $certCategory;
  $siteName = $lang->get('site_name');
  include BASE_PATH . '/views/partials/id_card_render.php';
  ?>
<?php else: ?>
  <?php include BASE_PATH . '/views/partials/certificate_render.php'; ?>
<?php endif; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
function downloadCertificatePDF() {
  var btn = document.getElementById('btnDownload');
  var origText = btn.innerHTML;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Generating PDF...';
  btn.disabled = true;

  var el = document.getElementById('certificateContent');
  var origTransform = el.style.transform;
  el.style.transform = 'none';

  html2canvas(el, {
    scale: 2, useCORS: true, allowTaint: true, backgroundColor: '#ffffff',
    width: el.scrollWidth, height: el.scrollHeight, logging: false
  }).then(function(canvas) {
    var jsPDF = window.jspdf.jsPDF;
    var pdf = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    var pdfW = 297, pdfH = 210;
    var cW = canvas.width, cH = canvas.height;
    var ratio = cW / cH;
    var pdfRatio = pdfW / pdfH;
    var imgW, imgH, oX = 0, oY = 0;
    if (ratio > pdfRatio) { imgW = pdfW; imgH = pdfW / ratio; oY = (pdfH - imgH) / 2; }
    else { imgH = pdfH; imgW = pdfH * ratio; oX = (pdfW - imgW) / 2; }
    var imgData = canvas.toDataURL('image/jpeg', 0.95);
    pdf.addImage(imgData, 'JPEG', oX, oY, imgW, imgH);

    var marksheetEl = document.getElementById('marksheetContent');
    if (marksheetEl) {
      html2canvas(marksheetEl, {
        scale: 2, useCORS: true, allowTaint: true, backgroundColor: '#ffffff',
        width: marksheetEl.scrollWidth, height: marksheetEl.scrollHeight, logging: false
      }).then(function(msCanvas) {
        pdf.addPage('a4', 'landscape');
        var msCW = msCanvas.width, msCH = msCanvas.height;
        var msRatio = msCW / msCH;
        var msImgW, msImgH, msOX = 0, msOY = 0;
        if (msRatio > pdfRatio) { msImgW = pdfW; msImgH = pdfW / msRatio; msOY = (pdfH - msImgH) / 2; }
        else { msImgH = pdfH; msImgW = pdfH * msRatio; msOX = (pdfW - msImgW) / 2; }
        var msImgData = msCanvas.toDataURL('image/jpeg', 0.95);
        pdf.addImage(msImgData, 'JPEG', msOX, msOY, msImgW, msImgH);
        pdf.save('<?php echo sanitize($certNumber); ?>_<?php echo sanitize(str_replace(' ', '_', $studentName)); ?>.pdf');
        el.style.transform = origTransform; btn.innerHTML = origText; btn.disabled = false;
        if (typeof toastr !== 'undefined') toastr.success('Certificate downloaded!');
      });
    } else {
      pdf.save('<?php echo sanitize($certNumber); ?>_<?php echo sanitize(str_replace(' ', '_', $studentName)); ?>.pdf');
      el.style.transform = origTransform; btn.innerHTML = origText; btn.disabled = false;
      if (typeof toastr !== 'undefined') toastr.success('Certificate downloaded!');
    }
  }).catch(function(err) {
    console.error(err);
    el.style.transform = origTransform; btn.innerHTML = origText; btn.disabled = false;
    if (typeof toastr !== 'undefined') toastr.error('Failed to generate PDF.');
  });
}

function downloadIdCardPDF() {
  var btn = document.getElementById('btnDownload');
  var origText = btn.innerHTML;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Generating PDF...';
  btn.disabled = true;

  var el = document.getElementById('idCardContent');
  html2canvas(el, {
    scale: 3, useCORS: true, allowTaint: true, backgroundColor: '#ffffff',
    width: el.scrollWidth, height: el.scrollHeight, logging: false
  }).then(function(canvas) {
    var jsPDF = window.jspdf.jsPDF;
    var pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: [90, 130] });
    var imgData = canvas.toDataURL('image/png');
    pdf.addImage(imgData, 'PNG', 2, 2, 86, 126);
    pdf.save('<?php echo sanitize($certNumber); ?>_ID_Card.pdf');
    btn.innerHTML = origText; btn.disabled = false;
    if (typeof toastr !== 'undefined') toastr.success('ID Card downloaded!');
  }).catch(function(err) {
    console.error(err);
    btn.innerHTML = origText; btn.disabled = false;
    if (typeof toastr !== 'undefined') toastr.error('Failed to generate ID Card PDF.');
  });
}

<?php if ($autoDownload): ?>
window.addEventListener('load', function() { setTimeout(downloadCertificatePDF, 1200); });
<?php endif; ?>
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
