<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Certificate Preview';

$courseId = $routeParams['id'] ?? ($_GET['course_id'] ?? '');
$course = $courseId ? $db->getById('courses', $courseId) : null;
$courseTitle = $course ? $course['title'] : 'Sample Course Title';

$cs = [];
$certSettingsAll = $db->getAll('certificate_settings');
if (!empty($certSettingsAll)) $cs = $certSettingsAll[0];

$borderColor   = $cs['border_color']     ?? '#c8a951';
$titleColor    = $cs['title_color']      ?? '#1a237e';
$nameColor     = $cs['name_color']       ?? '#c62828';
$headerText    = $cs['header_text']      ?? 'CERTIFICATE OF COMPLETION';
$logoUrl       = $cs['logo_url']         ?? '';
$signatureUrl  = $cs['signature_url']    ?? '';
$backgroundUrl = $cs['background_url']   ?? '';
$sig1Name      = $cs['signatory_1_name'] ?? '';
$sig1Title     = $cs['signatory_1_title'] ?? 'Director';
$sig2Name      = $cs['signatory_2_name'] ?? '';
$sig2Title     = $cs['signatory_2_title'] ?? 'Authorized Signatory';

$studentName         = 'John Sample';
$fatherName          = 'Richard Sample';
$registrationNumber  = 'REG-2025-001';
$certNumber          = 'CERT-PREVIEW-001';
// Resolve trade ID for design lookup (used by certificate_render.php Step 1b)
$tradeIdForDesign    = '';
if ($course) {
    $_catInfo = getCertificateCategory($course, $db);
    $tradeIdForDesign = $_catInfo['trade_id'] ?? '';
}
$issuedDate          = date('d M Y');
$validUntilFormatted = date('d M Y', strtotime('+3 years'));
$validityYears       = 3;
$validityLabel       = '3 Years';
$isValid             = true;
$certCategory        = $course['category'] ?? 'elearning';
$validUntil          = date('Y-m-d', strtotime('+3 years'));
$courseDuration      = $course['duration'] ?? '40 Hours';

$verifyUrl = getBaseUrl() . '/verify-certificate?number=' . urlencode($certNumber);
$qrUrl     = '/api/qr-proxy?data=' . urlencode($verifyUrl);

$certificate = [
    'id'                 => 'preview',
    'course_id'          => $courseId,
    'user_id'            => '',
    'certificate_number' => $certNumber,
    'issued_at'          => date('Y-m-d'),
    'is_valid'           => 'true',
    'cert_category'      => $certCategory,
    'valid_until'        => $validUntil,
    'validity_years'     => $validityYears,
];

ob_start();
?>
<link rel="stylesheet" href="/assets/css/certificates.css">
<style>
  body { background: #1e293b; }
  .cert-preview-toolbar {
    background: #0f172a;
    color: #fff;
    padding: 10px 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 0;
  }
  .cert-preview-toolbar a { color: #94a3b8; text-decoration: none; }
  .cert-preview-toolbar a:hover { color: #fff; }
  .cert-preview-label {
    font-size: 13px;
    background: #7c3aed;
    color: #fff;
    padding: 4px 10px;
    border-radius: 4px;
    font-weight: 600;
    letter-spacing: .5px;
  }
  .cert-preview-wrap {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 30px 20px 40px;
    min-height: calc(100vh - 60px);
    overflow-x: auto;
  }
  .no-print-hide {}
</style>

<div class="cert-preview-toolbar">
  <a href="/admin/cert-builder<?php echo $courseId ? '?course_id=' . urlencode($courseId) : ''; ?>">
    <i class="fas fa-arrow-left me-1"></i>Back to Builder
  </a>
  <span class="cert-preview-label"><i class="fas fa-eye me-1"></i>Design Preview</span>
  <span style="opacity:.6;font-size:13px">Sample data — not a real certificate</span>
  <?php if ($course): ?>
  <span style="opacity:.8;font-size:13px">Course: <strong><?php echo sanitize($course['title']); ?></strong></span>
  <?php endif; ?>
  <button onclick="window.print()" class="btn btn-sm btn-outline-light ms-auto">
    <i class="fas fa-print me-1"></i>Print Preview
  </button>
</div>

<div class="cert-preview-wrap">
  <?php include BASE_PATH . '/views/partials/certificate_render.php'; ?>
</div>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
