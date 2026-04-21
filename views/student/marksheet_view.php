<?php
require_once __DIR__ . '/../../config.php';
$auth->requireAuth('student');
$userId      = $_SESSION['user_id'];
$marksheetId = $routeParams['id'] ?? '';

$ms = $db->getById('marksheets', $marksheetId);
if (!$ms || $ms['student_id'] !== $userId) {
    http_response_code(404);
    echo '<div style="text-align:center;padding:60px;font-family:sans-serif;"><h3>Marksheet not found</h3><a href="/student/marksheets">Back</a></div>';
    exit;
}

$subjects = $db->where('marksheet_subjects', 'marksheet_id', $marksheetId);
usort($subjects, fn($a, $b) => strcmp($a['subject_head'] ?? '', $b['subject_head'] ?? ''));

$course  = $db->getById('courses', $ms['course_id'] ?? '');
$profiles = $db->where('profiles', 'user_id', $userId);
$profile  = $profiles[0] ?? [];

global $siteSettings, $siteName, $siteLogo;

$res    = $ms['result_class'] ?? 'Fail';
$rColor = match(true) {
    str_contains($res, 'First')  => '#1b5e20',
    str_contains($res, 'Second') => '#0d47a1',
    str_contains($res, 'Pass')   => '#e65100',
    default                      => '#b71c1c',
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Marksheet - <?php echo sanitize($ms['certificate_no'] ?? $marksheetId); ?></title>
  <style>
    @page { size: A4 portrait; margin: 12mm; }
    *, *::before, *::after { box-sizing: border-box; }
    body { font-family: 'Times New Roman', serif; background: #f5f5f5; color: #000; font-size: 12.5px; margin: 0; padding: 0; }
    .marksheet-wrapper { width: 794px; margin: 20px auto; padding: 18px; border: 3px double #1a237e; background: #fff; min-height: 1060px; position: relative; box-shadow: 0 4px 20px rgba(0,0,0,.12); }
    .no-print { text-align: center; padding: 14px; font-family: sans-serif; background: #f8f9fa; border-bottom: 1px solid #ddd; }
    .no-print button, .no-print a { font-size: 14px; padding: 6px 18px; margin: 0 6px; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
    .no-print .btn-primary { background: #1a237e; color: #fff; border: none; }
    .no-print .btn-sec    { background: #fff; color: #333; border: 1px solid #999; }
    .header-wrap { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #1a237e; padding-bottom: 10px; margin-bottom: 10px; }
    .header-logo { width: 72px; text-align: center; }
    .header-logo img { max-height: 64px; }
    .header-center { flex: 1; text-align: center; padding: 0 10px; }
    .header-center .org-name { font-size: 19px; font-weight: 700; color: #1a237e; letter-spacing: .5px; }
    .header-center .org-sub  { font-size: 11px; color: #444; margin-top: 2px; }
    .header-cert { width: 140px; text-align: right; font-size: 11px; }
    .header-cert .cert-label { color: #666; }
    .header-cert .cert-value { font-weight: 700; font-size: 12px; letter-spacing: .5px; }
    .ms-title { text-align: center; font-size: 16px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; border: 1px solid #1a237e; padding: 5px 0; margin: 8px 0; background: #e8eaf6; color: #1a237e; }
    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 5px 18px; margin-bottom: 10px; }
    .info-row { display: flex; gap: 6px; align-items: flex-end; }
    .info-label { font-weight: 600; white-space: nowrap; min-width: 118px; font-size: 11.5px; }
    .info-val { border-bottom: 1px dotted #555; flex: 1; padding-bottom: 1px; font-size: 12px; }
    table.marks-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    table.marks-table th, table.marks-table td { border: 1px solid #444; padding: 4px 7px; font-size: 12px; }
    table.marks-table thead th { background: #1a237e; color: #fff; text-align: center; font-size: 11.5px; font-weight: 600; }
    table.marks-table tbody td { text-align: center; }
    table.marks-table tbody td.left { text-align: left; }
    table.marks-table tfoot td { font-weight: 700; background: #e8eaf6; font-size: 12px; }
    .result-summary { border: 2px solid #1a237e; border-radius: 5px; padding: 8px 14px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; background: #fafafa; }
    .result-summary .score-part { font-size: 12.5px; }
    .result-class-text { font-size: 15px; font-weight: 700; color: <?php echo $rColor; ?>; }
    .legend-box { border: 1px solid #bbb; border-radius: 4px; padding: 5px 10px; margin-bottom: 12px; font-size: 11px; color: #444; }
    .legend-box strong { color: #1a237e; }
    .legend-box span { margin-right: 14px; }
    .sig-row { display: flex; justify-content: space-between; margin-top: 36px; }
    .sig-block { text-align: center; width: 30%; }
    .sig-line { border-top: 1px solid #333; width: 100%; margin: 0 auto 3px; }
    .sig-label { font-size: 11.5px; }
    .stamp-circle { width: 80px; height: 80px; border-radius: 50%; border: 2px dashed #1a237e; margin: 0 auto; display: flex; align-items: center; justify-content: center; color: #9e9e9e; font-size: 10px; text-align: center; line-height: 1.2; }
    .watermark { position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%) rotate(-30deg); font-size: 68px; font-weight: 900; opacity: 0.035; color: #1a237e; white-space: nowrap; pointer-events: none; z-index: 0; }
    .content-z { position: relative; z-index: 1; }
    .footer-note { text-align: center; margin-top: 10px; font-size: 10.5px; color: #777; border-top: 1px dashed #aaa; padding-top: 6px; }
    @media print {
      .no-print { display: none !important; }
      body { background: #fff; }
      .marksheet-wrapper { margin: 0; box-shadow: none; }
    }
  </style>
</head>
<body>

<div class="no-print">
  <button class="btn-primary" onclick="window.print()">&#128424; Print Marksheet</button>
  <a class="btn-sec" href="/student/marksheets">&#8592; Back to My Marksheets</a>
</div>

<div class="marksheet-wrapper">
  <div class="watermark"><?php echo sanitize($res); ?></div>
  <div class="content-z">

    <!-- HEADER -->
    <div class="header-wrap">
      <div class="header-logo">
        <?php if ($siteLogo): ?>
          <img src="<?php echo sanitize($siteLogo); ?>" alt="Logo">
        <?php endif; ?>
      </div>
      <div class="header-center">
        <div class="org-name"><?php echo sanitize($siteName ?? 'SafeCore Safety Academy'); ?></div>
        <div class="org-sub">
          <?php echo sanitize($siteSettings['address'] ?? ''); ?>
          <?php if (!empty($siteSettings['phone'])): ?> &bull; <?php echo sanitize($siteSettings['phone']); ?><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="ms-title">Statement of Marks</div>

    <!-- STUDENT INFO -->
    <div class="info-grid">
      <div class="info-row"><span class="info-label">Student Name</span><span class="info-val"><?php echo sanitize($profile['name'] ?? ''); ?></span></div>
      <div class="info-row"><span class="info-label">Certificate No.</span><span class="info-val"><?php echo sanitize($ms['certificate_no'] ?? '-'); ?></span></div>
      <div class="info-row"><span class="info-label">Father's / Guardian's Name</span><span class="info-val"><?php echo sanitize($profile['father_name'] ?? '-'); ?></span></div>
      <div class="info-row"><span class="info-label">Registration No.</span><span class="info-val"><?php echo sanitize($profile['registration_number'] ?? '-'); ?></span></div>
      <div class="info-row"><span class="info-label">Course / Programme</span><span class="info-val"><?php echo sanitize($course['title'] ?? ''); ?></span></div>
      <div class="info-row"><span class="info-label">Exam Type</span><span class="info-val"><?php echo sanitize($ms['exam_type'] ?? ''); ?></span></div>
      <div class="info-row"><span class="info-label">Exam Date</span><span class="info-val"><?php echo sanitize($ms['exam_date'] ?? ''); ?></span></div>
      <div class="info-row"><span class="info-label">Issue Date</span><span class="info-val"><?php echo date('d M Y', strtotime($ms['created_at'] ?? 'now')); ?></span></div>
    </div>

    <!-- MARKS TABLE: Title | Head | Max Marks | Min Marks | Marks Obtained -->
    <table class="marks-table">
      <thead>
        <tr>
          <th>Subject Title</th>
          <th style="width:90px">Subject Head</th>
          <th style="width:80px">Max Marks</th>
          <th style="width:80px">Min Marks</th>
          <th style="width:90px">Marks Obtained</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($subjects as $s):
          $obt  = (int)($s['marks_obtained'] ?? 0);
          $min  = (int)($s['min_marks']      ?? 0);
          $pass = $obt >= $min;
        ?>
        <tr>
          <td class="left"><?php echo sanitize($s['subject_name'] ?? ''); ?></td>
          <td><?php echo sanitize($s['subject_head'] ?? ''); ?></td>
          <td><?php echo (int)($s['max_marks'] ?? 0); ?></td>
          <td><?php echo $min; ?></td>
          <td style="font-weight:700;color:<?php echo $pass ? '#1b5e20' : '#b71c1c'; ?>;"><?php echo $obt; ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="2" style="text-align:right;font-weight:700;">Grand Total</td>
          <td style="font-weight:700;"><?php echo (int)($ms['total_max'] ?? 0); ?></td>
          <td></td>
          <td style="font-weight:700;"><?php echo (int)($ms['total_obtained'] ?? 0); ?></td>
        </tr>
        <tr>
          <td colspan="2" style="text-align:right;font-weight:700;">Result</td>
          <td colspan="3" style="font-weight:700;color:<?php echo $rColor; ?>;">
            <?php echo sanitize($res); ?> &mdash; <?php echo number_format((float)($ms['percentage'] ?? 0), 2); ?>%
            &nbsp; (Total Marks Obtained: <?php echo (int)($ms['total_obtained'] ?? 0); ?> / <?php echo (int)($ms['total_max'] ?? 0); ?>)
          </td>
        </tr>
      </tfoot>
    </table>

    <!-- LEGEND -->
    <div class="legend-box">
      <strong>Legend:</strong>
      <span><strong>MM</strong> = Maximum Marks</span>
      <span><strong>PM</strong> = Passing Marks</span>
      <span><strong>MO</strong> = Marks Obtained</span>
      <span><strong>TH</strong> = Theory &nbsp; <strong>OR</strong> = Oral / Viva &nbsp; <strong>TW</strong> = Term Work / Practical &nbsp; <strong>SW</strong> = Sessional Work</span>
    </div>

    <!-- RESULT SUMMARY -->
    <div class="result-summary">
      <div class="score-part">
        <strong>Total Marks Obtained:</strong>
        <?php echo (int)($ms['total_obtained'] ?? 0); ?> / <?php echo (int)($ms['total_max'] ?? 0); ?>
        &nbsp;&nbsp;
        <strong>Percentage:</strong> <?php echo number_format((float)($ms['percentage'] ?? 0), 2); ?>%
      </div>
      <div class="result-class-text">Result: <?php echo sanitize($res); ?></div>
    </div>

    <!-- SIGNATURES -->
    <div class="sig-row">
      <div class="sig-block">
        <div class="stamp-circle">Office<br>Stamp</div>
        <div style="margin-top:4px;" class="sig-label">Official Seal</div>
      </div>
      <div class="sig-block" style="padding-top:44px;">
        <div class="sig-line"></div>
        <div class="sig-label">Examiner's Signature</div>
      </div>
      <div class="sig-block" style="padding-top:44px;">
        <div class="sig-line"></div>
        <div class="sig-label">Controller of Examination</div>
      </div>
      <div class="sig-block" style="padding-top:44px;">
        <div class="sig-line"></div>
        <div class="sig-label">Principal / Director</div>
      </div>
    </div>

    <div class="footer-note">
      This is a computer-generated Statement of Marks issued by <?php echo sanitize($siteName ?? 'SafeCore Safety Academy'); ?>.
      For verification, contact the institution.
    </div>

  </div><!-- .content-z -->
</div><!-- .marksheet-wrapper -->

</body>
</html>
