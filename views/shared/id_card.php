<?php
require_once __DIR__ . '/../../config.php';

if (!$auth->isLoggedIn()) {
    http_response_code(403);
    echo '<div style="text-align:center;padding:60px;font-family:sans-serif;"><h3>Access Denied</h3><a href="/auth/login">Login</a></div>';
    exit;
}

$role   = $_SESSION['role'] ?? 'student';
$userId = $_SESSION['user_id'] ?? '';
$certId = $_GET['cert_id'] ?? '';

if (empty($certId)) {
    http_response_code(400);
    echo '<div style="text-align:center;padding:60px;font-family:sans-serif;"><h3>Certificate ID required</h3></div>';
    exit;
}

$cert = $db->getById('certificates', $certId);
if (!$cert) {
    http_response_code(404);
    echo '<div style="text-align:center;padding:60px;font-family:sans-serif;"><h3>Certificate not found</h3></div>';
    exit;
}

$allowedRoles = ['admin', 'student', 'instructor'];
if (!in_array($role, $allowedRoles, true)) {
    http_response_code(403);
    echo '<div style="text-align:center;padding:60px;font-family:sans-serif;"><h3>Access Denied</h3></div>';
    exit;
}

if ($role === 'student' && ($cert['user_id'] ?? '') !== $userId) {
    http_response_code(403);
    echo '<div style="text-align:center;padding:60px;font-family:sans-serif;"><h3>Access Denied</h3></div>';
    exit;
}

$course    = $db->getById('courses', $cert['course_id'] ?? '');
$profiles  = $db->where('profiles', 'user_id', $cert['user_id'] ?? '');
$profile   = $profiles[0] ?? [];

$studentName    = $profile['name']       ?? 'Unknown Student';
$avatarUrl      = $profile['avatar_url'] ?? '';
$registrationNo = $profile['registration_number'] ?? '';
$courseTitle    = $course['title']       ?? 'Safety Programme';

$issuedDate = '';
$rawIssued  = $cert['issued_at']  ?? ($cert['created_at'] ?? '');
if ($rawIssued) $issuedDate = date('d M Y', strtotime($rawIssued));

$validUntil = '';
$rawValid   = $cert['valid_until'] ?? '';
if ($rawValid) {
    $validUntil = date('d M Y', strtotime($rawValid));
} else {
    $validUntil = 'Lifetime';
}

$certNumber = $cert['certificate_number'] ?? $certId;
$verifyUrl  = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/verify-certificate?number=' . urlencode($certNumber);
$qrCodeUrl  = '/api/qr-proxy?data=' . urlencode($verifyUrl) . '&size=150';

if (($cert['has_id_card'] ?? 'false') !== 'true') {
    $db->update('certificates', $certId, ['has_id_card' => 'true']);
}

/* ── Load certificate settings for signature ── */
$certSettingsAll = $db->getAll('certificate_settings');
$certSettings    = !empty($certSettingsAll) ? $certSettingsAll[0] : [];
$signatureUrl    = $certSettings['signature_url'] ?? '';
if (!empty($signatureUrl) && !file_exists(BASE_PATH . $signatureUrl)) {
    $signatureUrl = '';
}
/* Default label for second signatory from cert settings */
$sig2Default = trim(($certSettings['signatory_2_name'] ?? '') ?: ($certSettings['signatory_2_title'] ?? 'Co-Signatory'));
if (empty($sig2Default)) $sig2Default = 'Co-Signatory';
$signatureUrl2 = $certSettings['signature_url_2'] ?? '';
if (!empty($signatureUrl2) && !file_exists(BASE_PATH . $signatureUrl2)) {
    $signatureUrl2 = '';
}

/* Resolve persisted signatory2 from id_card_customization JSON */
$idCardCustomJson = $siteSettings['id_card_customization'] ?? '';
$idCardCustomArr  = $idCardCustomJson ? (json_decode($idCardCustomJson, true) ?? []) : [];
$sig2Saved        = $idCardCustomArr['signatory2'] ?? '';

global $siteSettings, $siteName, $siteLogo;
$orgName    = $siteName ?? 'SafeCore Safety Academy';
$orgAddress = $siteSettings['address']  ?? '';
$orgPhone   = $siteSettings['phone']    ?? '';
$orgEmail   = $siteSettings['email']    ?? '';
$orgWebsite = $siteSettings['website']  ?? '';
if (empty($orgWebsite)) {
    $orgWebsite = 'www.safecore.academy';
}

$isAdmin = ($role === 'admin');

/* ── Shortcode map ── */
$scMap = [
    '{course_title}'  => $courseTitle,
    '{student_name}'  => $studentName,
    '{cert_number}'   => $certNumber,
    '{issue_date}'    => $issuedDate,
    '{valid_until}'   => $validUntil,
    '{org_name}'      => $orgName,
    '{reg_no}'        => $registrationNo,
    /* Parenthetical aliases for convenience */
    '(course title)'  => $courseTitle,
    '(course_title)'  => $courseTitle,
    '(student name)'  => $studentName,
    '(student_name)'  => $studentName,
    '(cert number)'   => $certNumber,
    '(issue date)'    => $issuedDate,
    '(valid until)'   => $validUntil,
    '(org name)'      => $orgName,
];

function resolveIdCardShortcodes(string $text, array $map): string {
    return str_replace(array_keys($map), array_values($map), $text);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>ID Card &mdash; <?php echo sanitize($studentName); ?></title>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <style>
    /* Card dimensions: 85.6mm × 54mm (Aadhaar / Credit-Card size) */
    :root {
      --card-w: 85.6mm;
      --card-h: 54mm;
      --card-r: 3.5mm;
      /* Active template variables (overridden by JS) */
      --brand:  #1a237e;
      --brand2: #283593;
      --accent: #e65100;
      --light:  #e8eaf6;
      --front-grad: linear-gradient(145deg, var(--brand) 0%, var(--brand2) 55%, #3949ab 100%);
      --header-bg: rgba(255,255,255,.12);
      --footer-bg: rgba(0,0,0,.22);
    }

    /* ===== 5 TEMPLATE COLOUR SETS ===== */
    .tpl-classic {
      --brand: #1a237e; --brand2: #283593; --accent: #e65100; --light: #e8eaf6;
      --front-grad: linear-gradient(145deg, #1a237e 0%, #283593 55%, #3949ab 100%);
      --header-bg: rgba(255,255,255,.12); --footer-bg: rgba(0,0,0,.22);
    }
    .tpl-green {
      --brand: #1b5e20; --brand2: #2e7d32; --accent: #f57c00; --light: #e8f5e9;
      --front-grad: linear-gradient(145deg, #1b5e20 0%, #2e7d32 55%, #388e3c 100%);
      --header-bg: rgba(255,255,255,.13); --footer-bg: rgba(0,0,0,.25);
    }
    .tpl-black {
      --brand: #1a1a1a; --brand2: #2d2d2d; --accent: #fdd835; --light: #f5f5f5;
      --front-grad: linear-gradient(145deg, #1a1a1a 0%, #2d2d2d 55%, #424242 100%);
      --header-bg: rgba(255,255,255,.08); --footer-bg: rgba(0,0,0,.35);
    }
    .tpl-maroon {
      --brand: #6a0020; --brand2: #880e2f; --accent: #ffc107; --light: #fce4ec;
      --front-grad: linear-gradient(145deg, #6a0020 0%, #880e2f 55%, #ad1457 100%);
      --header-bg: rgba(255,255,255,.10); --footer-bg: rgba(0,0,0,.28);
    }
    .tpl-gold {
      --brand: #0d1b4b; --brand2: #1a2d6d; --accent: #c8a951; --light: #fdf6e3;
      --front-grad: linear-gradient(145deg, #0d1b4b 0%, #1a2d6d 55%, #c8a951 100%);
      --header-bg: rgba(200,169,81,.18); --footer-bg: rgba(0,0,0,.30);
    }

    @page { size: 85.6mm 54mm landscape; margin: 0; }
    *, *::before, *::after { box-sizing: border-box; }

    body {
      margin: 0; padding: 0;
      background: #e0e0e0;
      font-family: 'Arial', sans-serif;
      font-size: 10px;
    }

    /* ============================
       NO-PRINT TOOLBAR
    ============================== */
    .no-print {
      background: #fff;
      border-bottom: 1px solid #ddd;
      padding: 8px 16px;
      font-family: sans-serif;
      font-size: 14px;
    }
    .no-print-bar {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 8px;
    }
    .no-print button, .no-print a {
      padding: 6px 16px;
      border-radius: 5px;
      cursor: pointer;
      font-size: 13px;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 5px;
      border: 1px solid transparent;
      line-height: 1.4;
    }
    .btn-primary  { background: #1a237e; color: #fff; border-color: #1a237e; }
    .btn-sec      { background: #fff; color: #333; border-color: #bbb; }
    .btn-success  { background: #2e7d32; color: #fff; border-color: #2e7d32; }
    .btn-customize{ background: #f5f5f5; color: #333; border-color: #ccc; font-size: 12px; }
    .np-info { margin-left: auto; color: #888; font-size: 12px; }

    /* ============================
       CUSTOMIZE PANEL
    ============================== */
    #customizePanel {
      display: none;
      border-top: 1px solid #e0e0e0;
      background: #fafafa;
      padding: 14px 20px;
      animation: fadeIn .18s ease;
    }
    @keyframes fadeIn { from { opacity:0; transform:translateY(-4px); } to { opacity:1; transform:none; } }

    .cz-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 18px 28px;
    }
    @media (max-width: 700px) { .cz-grid { grid-template-columns: 1fr; } }

    .cz-section { }
    .cz-section-title {
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .7px;
      color: #555;
      margin-bottom: 10px;
      padding-bottom: 4px;
      border-bottom: 1px solid #e0e0e0;
    }
    .cz-field { margin-bottom: 9px; }
    .cz-field label {
      display: block;
      font-size: 11px;
      color: #666;
      margin-bottom: 3px;
      font-weight: 600;
    }
    .cz-field input, .cz-field textarea {
      width: 100%;
      border: 1px solid #d0d0d0;
      border-radius: 4px;
      padding: 5px 8px;
      font-size: 12px;
      font-family: inherit;
      background: #fff;
      color: #222;
      resize: vertical;
    }
    .cz-field input:focus, .cz-field textarea:focus {
      outline: none;
      border-color: #1a237e;
    }

    /* Template swatches */
    .tpl-swatches {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      margin-bottom: 4px;
    }
    .tpl-swatch {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 4px;
      cursor: pointer;
      border-radius: 6px;
      padding: 5px 7px;
      border: 2px solid transparent;
      transition: border-color .15s;
      background: none;
    }
    .tpl-swatch:hover { border-color: #aaa; }
    .tpl-swatch.active { border-color: #1a237e; box-shadow: 0 0 0 1px #1a237e; }
    .tpl-swatch-preview {
      width: 44px;
      height: 28px;
      border-radius: 3px;
      box-shadow: 0 1px 4px rgba(0,0,0,.18);
      overflow: hidden;
      display: flex;
      flex-direction: column;
    }
    .tpl-swatch-top  { flex: 1; }
    .tpl-swatch-bot  { height: 7px; }
    .tpl-swatch-name {
      font-size: 9.5px;
      color: #555;
      font-weight: 600;
      white-space: nowrap;
    }

    /* Individual swatch colours */
    .sw-classic .tpl-swatch-top { background: #1a237e; }
    .sw-classic .tpl-swatch-bot { background: #e65100; }
    .sw-green   .tpl-swatch-top { background: #2e7d32; }
    .sw-green   .tpl-swatch-bot { background: #f57c00; }
    .sw-black   .tpl-swatch-top { background: #1a1a1a; }
    .sw-black   .tpl-swatch-bot { background: #fdd835; }
    .sw-maroon  .tpl-swatch-top { background: #880e2f; }
    .sw-maroon  .tpl-swatch-bot { background: #ffc107; }
    .sw-gold    .tpl-swatch-top { background: #0d1b4b; }
    .sw-gold    .tpl-swatch-bot { background: #c8a951; }

    .cz-footer {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px solid #e0e0e0;
    }
    .cz-save-msg {
      font-size: 12px;
      color: #2e7d32;
      display: none;
    }

    /* ============================
       CARDS WRAPPER
    ============================== */
    .cards-wrapper {
      display: flex;
      gap: 20px;
      justify-content: center;
      align-items: flex-start;
      flex-wrap: wrap;
      padding: 28px 20px;
    }
    .card-label {
      text-align: center;
      font-family: sans-serif;
      font-size: 12px;
      color: #555;
      margin-bottom: 6px;
      font-weight: 600;
    }

    /* ============================
       SHARED CARD SHELL
    ============================== */
    .id-card {
      width:  var(--card-w);
      height: var(--card-h);
      border-radius: var(--card-r);
      overflow: hidden;
      position: relative;
      box-shadow: 0 4px 18px rgba(0,0,0,.22);
      flex-shrink: 0;
    }

    /* ============================
       FRONT
    ============================== */
    .card-front {
      background: var(--front-grad);
      color: #fff;
      display: flex;
      flex-direction: column;
    }
    .front-header {
      display: flex;
      align-items: center;
      gap: 3mm;
      background: var(--header-bg);
      padding: 2.5mm 3mm 2mm;
      border-bottom: 0.5mm solid rgba(255,255,255,.25);
    }
    .front-header-logo {
      width: 10mm; height: 10mm;
      flex-shrink: 0;
      display: flex; align-items: center; justify-content: center;
    }
    .front-header-logo img { max-width: 10mm; max-height: 10mm; object-fit: contain; }
    .front-header-logo-icon { font-size: 14px; opacity: .85; }
    .front-header-text { line-height: 1.25; }
    .front-org-name {
      font-size: 8.5px; font-weight: 700; letter-spacing: .4px; text-transform: uppercase;
    }
    .front-card-type { font-size: 7px; opacity: .82; letter-spacing: .3px; }

    .front-body {
      flex: 1; display: flex; align-items: center; gap: 3mm;
      padding: 2.5mm 3mm; overflow: hidden;
    }
    .front-photo-wrap { flex-shrink: 0; }
    .front-photo {
      width: 16mm; height: 20mm;
      border-radius: 1.5mm;
      border: 0.5mm solid rgba(255,255,255,.55);
      object-fit: cover;
    }
    .front-photo-placeholder {
      width: 16mm; height: 20mm;
      border-radius: 1.5mm;
      border: 0.5mm solid rgba(255,255,255,.45);
      background: rgba(255,255,255,.15);
      display: flex; align-items: center; justify-content: center;
      font-size: 20px; opacity: .7;
    }
    .front-info { flex: 1; overflow: hidden; }
    .front-name {
      font-size: 10px; font-weight: 700; letter-spacing: .3px;
      margin-bottom: 1.5mm;
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .front-course {
      font-size: 8.5px; font-weight: 600; color: #ffd740;
      margin-bottom: 1.2mm; line-height: 1.25;
    }
    .front-meta { font-size: 7px; opacity: .84; line-height: 1.5; }
    .front-meta span { display: block; }

    .front-footer {
      background: var(--footer-bg);
      padding: 1.5mm 3mm;
      display: flex; justify-content: space-between; align-items: center;
      font-size: 7px; opacity: .88;
    }
    .cert-badge {
      background: rgba(255,255,255,.15);
      border: 0.4mm solid rgba(255,255,255,.35);
      border-radius: 1mm;
      padding: 0.5mm 1.5mm;
      font-size: 6.5px; letter-spacing: .3px;
    }

    /* ============================
       BACK
    ============================== */
    .card-back {
      background: #fff;
      display: flex; flex-direction: column;
    }
    .back-header {
      background: var(--brand);
      color: #fff;
      padding: 2mm 3mm;
      display: flex; align-items: center; gap: 2mm;
      border-bottom: 0.5mm solid var(--accent);
    }
    .back-header-logo img { max-height: 8mm; max-width: 8mm; object-fit: contain; }
    .back-org { font-size: 8px; font-weight: 700; line-height: 1.2; }
    .back-tagline { font-size: 6.5px; opacity: .82; }

    .back-body {
      flex: 1; padding: 2mm 3mm 1.5mm;
      display: flex; flex-direction: column; gap: 1.5mm;
    }
    .back-cert-row {
      display: flex; align-items: center; gap: 1.5mm;
      background: var(--light);
      border-radius: 1mm; padding: 1.2mm 2mm;
      font-size: 7.5px; font-weight: 700; color: var(--brand); letter-spacing: .3px;
    }
    .back-statement {
      font-size: 6.5px; color: #333; line-height: 1.45;
      border-left: 0.8mm solid var(--accent); padding-left: 2mm;
    }
    .back-sig-row {
      display: flex; align-items: flex-end; justify-content: space-between;
      gap: 2mm;
      margin-top: auto;
    }
    .back-sig { text-align: center; flex: 1; min-width: 0; }
    .back-qr-wrap {
      width: 20mm; height: 20mm; margin: 0 auto 1mm;
      display: flex; align-items: center; justify-content: center;
      border: 0.3mm solid #c5cae9; border-radius: 0.8mm;
      background: #fff; overflow: hidden;
    }
    .back-qr-wrap img { width: 100%; height: 100%; display: block; object-fit: contain; }
    .back-sig-line  { border-top: 0.4mm solid #555; margin-bottom: 0.8mm; }
    .back-sig-label { font-size: 6px; color: #555; font-weight: 600; }
    .back-sig-img   { max-height: 12mm; max-width: 100%; object-fit: contain; display: block; margin: 0 auto 0.8mm; }
    .back-sig-spacer { height: 12mm; }

    .back-footer {
      background: var(--light);
      padding: 1.2mm 3mm; font-size: 6px; color: #555;
      border-top: 0.3mm solid #c5cae9;
      text-align: center; line-height: 1.4;
    }

    /* ============================
       PRINT
    ============================== */
    /* Force browsers to print background colours and gradients */
    .id-card,
    .card-front,
    .front-header,
    .front-body,
    .front-footer,
    .back-header,
    .back-body,
    .back-cert-row,
    .back-footer,
    .back-sig-line,
    .back-statement {
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
      color-adjust: exact !important;
    }
    @media print {
      .no-print { display: none !important; }
      body { background: #fff; margin: 0; padding: 0; }
      .cards-wrapper {
        display: flex; flex-wrap: wrap; gap: 8mm;
        justify-content: center; padding: 5mm;
      }
      .card-label { display: none; }
      .id-card { box-shadow: none; border: 0.3mm solid #999; page-break-inside: avoid; }
      .id-card,
      .card-front,
      .front-header,
      .front-body,
      .front-footer,
      .back-header,
      .back-body,
      .back-cert-row,
      .back-footer,
      .back-statement {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        color-adjust: exact !important;
      }
    }
  </style>
</head>
<body>

<!-- ============================
     NO-PRINT TOOLBAR
============================== -->
<div class="no-print" id="noPrintBar">
  <div class="no-print-bar">
    <button class="btn-primary" onclick="scPrintIdCard()">&#128424; Print ID Card</button>
    <button class="btn-success" id="downloadBtn" onclick="downloadIdCard()">&#11015; Download PDF</button>
    <?php if ($role === 'admin'): ?>
      <a class="btn-sec" href="/admin/certificates">&#8592; Certificates</a>
    <?php else: ?>
      <a class="btn-sec" href="/student/certificates">&#8592; My Certificates</a>
    <?php endif; ?>
    <?php if ($role !== 'student'): ?>
    <button class="btn-customize" id="customizeToggleBtn" onclick="toggleCustomizePanel()">
      &#9998; Customize &#9660;
    </button>
    <?php endif; ?>
    <span class="np-info">Aadhaar/Credit-card size (85.6&times;54 mm)</span>
  </div>

  <!-- ============ CUSTOMIZE PANEL (admin + instructor only) ============ -->
  <?php if ($role !== 'student'): ?>
  <div id="customizePanel">
    <div class="cz-grid">

      <!-- LEFT: Templates -->
      <div class="cz-section">
        <div class="cz-section-title">&#127912; Templates</div>
        <div class="tpl-swatches">
          <button class="tpl-swatch active sw-classic" data-tpl="classic" onclick="applyTemplate('classic',this)" title="Classic Blue">
            <div class="tpl-swatch-preview"><div class="tpl-swatch-top"></div><div class="tpl-swatch-bot"></div></div>
            <span class="tpl-swatch-name">Classic</span>
          </button>
          <button class="tpl-swatch sw-green" data-tpl="green" onclick="applyTemplate('green',this)" title="Safety Green">
            <div class="tpl-swatch-preview"><div class="tpl-swatch-top"></div><div class="tpl-swatch-bot"></div></div>
            <span class="tpl-swatch-name">Safety</span>
          </button>
          <button class="tpl-swatch sw-black" data-tpl="black" onclick="applyTemplate('black',this)" title="Executive Black">
            <div class="tpl-swatch-preview"><div class="tpl-swatch-top"></div><div class="tpl-swatch-bot"></div></div>
            <span class="tpl-swatch-name">Executive</span>
          </button>
          <button class="tpl-swatch sw-maroon" data-tpl="maroon" onclick="applyTemplate('maroon',this)" title="Bold Maroon">
            <div class="tpl-swatch-preview"><div class="tpl-swatch-top"></div><div class="tpl-swatch-bot"></div></div>
            <span class="tpl-swatch-name">Bold</span>
          </button>
          <button class="tpl-swatch sw-gold" data-tpl="gold" onclick="applyTemplate('gold',this)" title="Royal Gold">
            <div class="tpl-swatch-preview"><div class="tpl-swatch-top"></div><div class="tpl-swatch-bot"></div></div>
            <span class="tpl-swatch-name">Royal</span>
          </button>
        </div>
        <p style="font-size:11px;color:#888;margin:4px 0 0;">Click a template to preview instantly.</p>
      </div>

      <!-- RIGHT: Text Labels -->
      <div class="cz-section">
        <div class="cz-section-title">&#9997; Text Labels</div>
        <div class="cz-field">
          <label>Card Type Label (front header)</label>
          <input type="text" id="cz-card-type" value="Certificate of Competency"
                 oninput="liveUpdate('ic-card-type', this.value)" placeholder="Certificate of Competency">
        </div>
        <div class="cz-field">
          <label>Tagline (back header)</label>
          <input type="text" id="cz-tagline" value="Empowering Safety Professionals"
                 oninput="liveUpdate('ic-tagline', this.value)" placeholder="Empowering Safety Professionals">
        </div>
        <div class="cz-field">
          <label>Reg. No Label (back)</label>
          <input type="text" id="cz-reg-no" value="<?php echo sanitize($siteSettings['id_card_reg_no'] ?? 'Reg. No: U85500UP2026PTC244653'); ?>"
                 oninput="liveUpdate('ic-reg-no', this.value)">
        </div>
        <div class="cz-field">
          <label>Signatory 1 Label (back)</label>
          <input type="text" id="cz-signatory" value="Authorized Signatory"
                 oninput="liveUpdate('ic-signatory', this.value)">
        </div>
        <div class="cz-field">
          <label>Signatory 2 Label (back)</label>
          <input type="text" id="cz-signatory2" value="<?php echo sanitize(!empty($sig2Saved) ? $sig2Saved : $sig2Default); ?>"
                 oninput="liveUpdate('ic-signatory2', this.value)"
                 placeholder="<?php echo sanitize($sig2Default); ?>">
        </div>
        <div class="cz-field">
          <label>Back Statement</label>
          <textarea id="cz-statement" rows="3"
                    oninput="liveUpdate('ic-statement', this.value)"
                    placeholder="Use {course_title}, {student_name}, etc."><?php echo sanitize($siteSettings['id_card_statement'] ?? 'This card certifies that the holder has successfully completed training on {course_title} and passed the competency test. He/She is hereby certified as a qualified professional.'); ?></textarea>
          <p style="font-size:10px;color:#888;margin:3px 0 0;line-height:1.4;">
            Available shortcodes: <code>{course_title}</code> <code>{student_name}</code>
            <code>{issue_date}</code> <code>{valid_until}</code> <code>{cert_number}</code>
            <code>{org_name}</code> <code>{reg_no}</code>
          </p>
        </div>
      </div>
    </div>

    <!-- Footer: Save / Reset -->
    <div class="cz-footer">
      <button class="btn-success" onclick="saveCustomization()">&#128190; Save Preferences</button>
      <button class="btn-sec" onclick="resetCustomization()">&#8635; Reset to Default</button>
      <span class="cz-save-msg" id="czSaveMsg">&#10003; Saved!</span>
      <?php if (!$isAdmin): ?>
        <span style="font-size:11px;color:#888;margin-left:auto;">Your preferences are saved to this browser only.</span>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- ============================
     CARDS
============================== -->
<div class="cards-wrapper" id="cardsWrapper">

  <!-- FRONT -->
  <div>
    <div class="card-label">Front</div>
    <div class="id-card card-front tpl-classic" id="cardFront">

      <div class="front-header">
        <div class="front-header-logo">
          <?php if ($siteLogo): ?>
            <img src="<?php echo sanitize($siteLogo); ?>" alt="Logo">
          <?php else: ?>
            <span class="front-header-logo-icon">&#128737;</span>
          <?php endif; ?>
        </div>
        <div class="front-header-text">
          <div class="front-org-name"><?php echo sanitize($orgName); ?></div>
          <div class="front-card-type" id="ic-card-type">Certificate of Competency</div>
        </div>
      </div>

      <div class="front-body">
        <div class="front-photo-wrap">
          <?php if ($avatarUrl): ?>
            <img class="front-photo" src="<?php echo sanitize($avatarUrl); ?>" alt="Photo">
          <?php else: ?>
            <div class="front-photo-placeholder">&#128100;</div>
          <?php endif; ?>
        </div>
        <div class="front-info">
          <div class="front-name"><?php echo sanitize($studentName); ?></div>
          <div class="front-course"><?php echo sanitize($courseTitle); ?></div>
          <div class="front-meta">
            <?php if ($registrationNo): ?>
              <span>Reg: <?php echo sanitize($registrationNo); ?></span>
            <?php endif; ?>
            <span>Issue&nbsp;Date: <?php echo sanitize($issuedDate); ?></span>
            <span>Valid&nbsp;Up&nbsp;To: <?php echo sanitize($validUntil); ?></span>
          </div>
        </div>
      </div>

      <div class="front-footer">
        <span class="cert-badge">&#127313; CERTIFIED</span>
        <span><?php echo sanitize($certNumber); ?></span>
      </div>

    </div>
  </div>

  <!-- BACK -->
  <div>
    <div class="card-label">Back</div>
    <div class="id-card card-back tpl-classic" id="cardBack">

      <div class="back-header">
        <div class="back-header-logo">
          <?php if ($siteLogo): ?>
            <img src="<?php echo sanitize($siteLogo); ?>" alt="Logo">
          <?php else: ?>
            <span style="font-size:16px;">&#128737;</span>
          <?php endif; ?>
        </div>
        <div>
          <div class="back-org"><?php echo sanitize($orgName); ?></div>
          <div class="back-tagline" id="ic-tagline">Empowering Safety Professionals</div>
        </div>
      </div>

      <div class="back-body">

        <div class="back-cert-row">
          <span>&#127313;</span>
          <span id="ic-reg-no"><?php echo sanitize($siteSettings['id_card_reg_no'] ?? 'Reg. No: U85500UP2026PTC244653'); ?></span>
        </div>

        <div class="back-statement" id="ic-statement"><?php
          $rawStmt = $siteSettings['id_card_statement'] ?? 'This card certifies that the holder has successfully completed training on {course_title} and passed the competency test. He/She is hereby certified as a qualified professional.';
          echo sanitize(resolveIdCardShortcodes($rawStmt, $scMap));
        ?></div>

        <div class="back-sig-row">
          <div class="back-sig">
            <div class="back-qr-wrap">
              <div id="sc-id-qr-back" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;"></div>
            </div>
            <div class="back-sig-label">Scan to Verify</div>
          </div>
          <div class="back-sig" style="padding-bottom:3mm;">
            <?php if (!empty($signatureUrl)): ?>
              <img src="<?php echo sanitize($signatureUrl); ?>" alt="Signature"
                   class="back-sig-img" id="ic-sig-img">
            <?php endif; ?>
            <div class="back-sig-line"></div>
            <div class="back-sig-label" id="ic-signatory">Authorized Signatory</div>
          </div>
          <div class="back-sig" style="padding-bottom:3mm;">
            <?php if (!empty($signatureUrl2)): ?>
              <img src="<?php echo sanitize($signatureUrl2); ?>" alt="Signature 2"
                   class="back-sig-img">
            <?php else: ?>
              <div class="back-sig-spacer"></div>
            <?php endif; ?>
            <div class="back-sig-line"></div>
            <div class="back-sig-label" id="ic-signatory2"><?php echo sanitize(!empty($sig2Saved) ? $sig2Saved : $sig2Default); ?></div>
          </div>
        </div>

      </div>

      <div class="back-footer">
        <?php if ($orgWebsite): ?>&#127760; <?php echo sanitize($orgWebsite); ?><?php endif; ?>
        <?php if ($orgPhone): ?> &nbsp;|&nbsp; &#128222; <?php echo sanitize($orgPhone); ?><?php endif; ?>
        <?php if ($orgEmail): ?> &nbsp;|&nbsp; &#9993; <?php echo sanitize($orgEmail); ?><?php endif; ?>
      </div>

    </div>
  </div>

</div>

<script>
(function() {
  /* ─── PHP-seeded values ─── */
  var verifyUrl   = <?php echo json_encode($verifyUrl); ?>;
  var csrfToken   = <?php echo json_encode(csrf_token()); ?>;
  var isAdmin     = <?php echo json_encode($isAdmin); ?>;
  /* Backend-saved customization JSON (admin-persisted defaults) */
  var backendCustom = <?php
    $raw = $siteSettings['id_card_customization'] ?? '';
    $dec = json_decode($raw, true);
    echo json_encode(is_array($dec) ? $dec : null);
  ?>;
  /* Fallback: template name stored separately when full JSON is absent */
  var backendTpl = <?php echo json_encode($siteSettings['id_card_template'] ?? null); ?>;
  /* Shortcode replacement map for live statement preview */
  var SC_MAP = <?php echo json_encode([
    '{course_title}'  => $courseTitle,
    '{student_name}'  => $studentName,
    '{cert_number}'   => $certNumber,
    '{issue_date}'    => $issuedDate,
    '{valid_until}'   => $validUntil,
    '{org_name}'      => $orgName,
    '{reg_no}'        => $registrationNo,
    '(course title)'  => $courseTitle,
    '(course_title)'  => $courseTitle,
    '(student name)'  => $studentName,
    '(student_name)'  => $studentName,
    '(cert number)'   => $certNumber,
    '(issue date)'    => $issuedDate,
    '(valid until)'   => $validUntil,
    '(org name)'      => $orgName,
  ]); ?>;

  function resolveShortcodes(text) {
    Object.keys(SC_MAP).forEach(function(key) {
      text = text.split(key).join(SC_MAP[key]);
    });
    return text;
  }

  function generateQR(containerId, url) {
    var el = document.getElementById(containerId);
    if (!el || typeof QRCode === 'undefined' || !url) return;
    var tmp = document.createElement('div');
    tmp.style.cssText = 'position:fixed;left:-9999px;top:-9999px;width:200px;height:200px;overflow:hidden;';
    document.body.appendChild(tmp);
    try { new QRCode(tmp, { text: url, width:200, height:200, colorDark:'#000', colorLight:'#fff', correctLevel: QRCode.CorrectLevel.H }); } catch(e) {}
    setTimeout(function() {
      var src = '', canvas = tmp.querySelector('canvas'), img = tmp.querySelector('img');
      if (canvas) { try { src = canvas.toDataURL('image/png'); } catch(e) {} }
      if (!src && img && img.src) src = img.src;
      if (document.body.contains(tmp)) document.body.removeChild(tmp);
      if (src && el) { el.innerHTML = ''; var fi = document.createElement('img'); fi.src = src; fi.style.cssText = 'width:100%;height:100%;display:block;object-fit:contain;'; el.appendChild(fi); }
    }, 200);
  }

  /* ─── PRINT ─── */
  function scPrintIdCard() { setTimeout(function() { window.print(); }, 120); }
  window.scPrintIdCard = scPrintIdCard;

  /* ─── DOWNLOAD PDF ─── */
  window.downloadIdCard = function() {
    var btn = document.getElementById('downloadBtn');
    if (!btn) return;
    btn.disabled = true;
    btn.textContent = 'Generating…';

    var front = document.getElementById('cardFront');
    var back  = document.getElementById('cardBack');
    var scale = 3; /* higher = crisper */
    var opts  = { scale: scale, useCORS: true, allowTaint: true, backgroundColor: null, logging: false };

    Promise.all([html2canvas(front, opts), html2canvas(back, opts)]).then(function(canvases) {
      var jsPDF = window.jspdf ? window.jspdf.jsPDF : window.jsPDF;
      /* Credit-card landscape: 85.6 × 54 mm */
      var cardW = 85.6, cardH = 54;
      /* A5 landscape page fits both cards side-by-side with margin */
      var pageW = cardW * 2 + 15, pageH = cardH + 10;
      var pdf = new jsPDF({ orientation: 'landscape', unit: 'mm', format: [pageW, pageH] });

      var margin = 5;
      canvases.forEach(function(canvas, i) {
        var imgData = canvas.toDataURL('image/jpeg', 0.97);
        pdf.addImage(imgData, 'JPEG', margin + i * (cardW + 5), margin, cardW, cardH);
      });

      var fileName = 'ID_Card_<?php echo preg_replace('/[^a-zA-Z0-9_]/', '_', $studentName); ?>.pdf';
      pdf.save(fileName);
    }).catch(function(err) {
      alert('Download failed: ' + err.message);
    }).finally(function() {
      btn.disabled = false;
      btn.innerHTML = '&#11015; Download PDF';
    });
  };

  /* ─── TEMPLATES ─── */
  var TPL_CLASSES = ['tpl-classic','tpl-green','tpl-black','tpl-maroon','tpl-gold'];
  var currentTpl  = 'classic';

  window.applyTemplate = function(tpl, btn) {
    currentTpl = tpl;
    var cards = [document.getElementById('cardFront'), document.getElementById('cardBack')];
    cards.forEach(function(c) {
      if (!c) return;
      TPL_CLASSES.forEach(function(cls) { c.classList.remove(cls); });
      c.classList.add('tpl-' + tpl);
    });
    document.querySelectorAll('.tpl-swatch').forEach(function(s) { s.classList.remove('active'); });
    if (btn) btn.classList.add('active');
  };

  /* ─── LIVE TEXT UPDATE ─── */
  window.liveUpdate = function(id, val) {
    var el = document.getElementById(id);
    if (!el) return;
    /* Resolve shortcodes before displaying on card */
    el.textContent = (id === 'ic-statement') ? resolveShortcodes(val) : val;
  };

  /* ─── CUSTOMIZE PANEL TOGGLE ─── */
  var panelOpen = false;
  window.toggleCustomizePanel = function() {
    panelOpen = !panelOpen;
    document.getElementById('customizePanel').style.display = panelOpen ? 'block' : 'none';
    var btn = document.getElementById('customizeToggleBtn');
    btn.textContent = (panelOpen ? '\u2716 Close \u25B2' : '\u270E Customize \u25BC');
  };

  /* ─── DEFAULTS ─── */
  var DEFAULTS = {
    tpl:        'classic',
    cardType:   'Certificate of Competency',
    tagline:    'Empowering Safety Professionals',
    regNo:      document.getElementById('ic-reg-no') ? document.getElementById('ic-reg-no').textContent.trim() : 'Reg. No: U85500UP2026PTC244653',
    signatory:  'Authorized Signatory',
    signatory2: <?php echo json_encode($sig2Default); ?>,
    statement:  document.getElementById('ic-statement') ? document.getElementById('ic-statement').textContent.trim() : ''
  };

  /* ─── SAVE ─── */
  var LS_KEY = 'idcard_customize_<?php echo md5($orgName); ?>';

  window.saveCustomization = function() {
    var data = {
      tpl:        currentTpl,
      cardType:   document.getElementById('cz-card-type').value,
      tagline:    document.getElementById('cz-tagline').value,
      regNo:      document.getElementById('cz-reg-no').value,
      signatory:  document.getElementById('cz-signatory').value,
      signatory2: document.getElementById('cz-signatory2').value,
      statement:  document.getElementById('cz-statement').value
    };
    try { localStorage.setItem(LS_KEY, JSON.stringify(data)); } catch(e) {}

    var msg = document.getElementById('czSaveMsg');

    if (isAdmin) {
      /* Admin: persist to site settings via save-idcard */
      var payload = {
        action: 'save-idcard',
        id_card_customization: JSON.stringify(data),
        csrf_token: csrfToken
      };
      fetch('/api/settings', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: JSON.stringify(payload)
      }).then(function(r) { return r.json(); }).then(function(resp) {
        msg.textContent = resp.success ? '\u2713 Saved globally!' : '\u26A0 Local save only: ' + (resp.message || 'server error');
        msg.style.color  = resp.success ? '#2e7d32' : '#c62828';
        msg.style.display = 'inline';
        setTimeout(function() { msg.style.display = 'none'; msg.textContent = '\u2713 Saved!'; msg.style.color = '#2e7d32'; }, 3500);
      }).catch(function() {
        msg.textContent = '\u26A0 Local save only (network error)';
        msg.style.color = '#c62828';
        msg.style.display = 'inline';
        setTimeout(function() { msg.style.display = 'none'; msg.textContent = '\u2713 Saved!'; msg.style.color = '#2e7d32'; }, 3500);
      });
    } else {
      msg.textContent = '\u2713 Saved!';
      msg.style.color = '#2e7d32';
      msg.style.display = 'inline';
      setTimeout(function() { msg.style.display = 'none'; }, 2500);
    }
  };

  /* ─── RESET ─── */
  window.resetCustomization = function() {
    try { localStorage.removeItem(LS_KEY); } catch(e) {}
    applyFields(DEFAULTS);
    document.querySelectorAll('.tpl-swatch').forEach(function(s) {
      s.classList.toggle('active', s.dataset.tpl === 'classic');
    });
    applyTemplate('classic', document.querySelector('.sw-classic'));
  };

  /* ─── RESTORE ─── */
  function applyFields(data) {
    if (data.tpl) {
      var btn = document.querySelector('.tpl-swatch[data-tpl="' + data.tpl + '"]');
      applyTemplate(data.tpl, btn);
    }
    var map = {
      cardType:   ['cz-card-type',   'ic-card-type'],
      tagline:    ['cz-tagline',     'ic-tagline'],
      regNo:      ['cz-reg-no',      'ic-reg-no'],
      signatory:  ['cz-signatory',   'ic-signatory'],
      signatory2: ['cz-signatory2',  'ic-signatory2'],
      statement:  ['cz-statement',   'ic-statement']
    };
    Object.keys(map).forEach(function(key) {
      if (data[key] === undefined) return;
      var ids = map[key];
      var inp = document.getElementById(ids[0]);
      var disp = document.getElementById(ids[1]);
      if (inp) inp.value = data[key];
      if (disp) disp.textContent = (key === 'statement') ? resolveShortcodes(data[key]) : data[key];
    });
  }

  /* ─── INIT ─── */
  function init() {
    generateQR('sc-id-qr-back', verifyUrl);

    /*
     * Load precedence:
     *  1. Backend JSON (admin-global defaults) — applied first
     *  2. Backend template fallback when JSON absent/invalid
     *  3. localStorage override (user's browser-local preferences)
     */
    if (backendCustom) {
      applyFields(backendCustom);
    } else if (backendTpl) {
      /* JSON not present yet but template was saved separately */
      var fbBtn = document.querySelector('.tpl-swatch[data-tpl="' + backendTpl + '"]');
      applyTemplate(backendTpl, fbBtn);
    }
    try {
      var saved = localStorage.getItem(LS_KEY);
      if (saved) {
        var lsData = JSON.parse(saved);
        applyFields(lsData);
      }
    } catch(e) {}
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
</script>
</body>
</html>
