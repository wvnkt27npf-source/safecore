<?php
/**
 * Certificate Render — JSON-based drag-and-drop design system.
 * Looks up the saved design for the course in cert_designs.csv.
 * Falls back to a built-in default (identical to builder's loadTemplate('default'))
 * if no design has been saved, so all certificates share the same renderer.
 *
 * Expected vars from calling page:
 *   $certificate, $course, $certCategory (string)
 *   $certNumber, $issuedDate, $isValid
 *   $studentName, $fatherName, $registrationNumber
 *   $validUntilFormatted, $validityLabel
 *   $qrUrl, $db, $lang
 *   $logoUrl (fallback), $signatureUrl (fallback)
 *   $sig1Name, $sig1Title, $sig2Name, $sig2Title
 */

/* ---------- STEP 1: LOAD SAVED DESIGN FROM DB ---------- */
$courseIdForDesign = $certificate['course_id'] ?? ($course['id'] ?? '');
$savedDesign = null;

if (!empty($courseIdForDesign) && isset($db)) {
    $designRows = $db->where('cert_designs', 'course_id', $courseIdForDesign);
    if (!empty($designRows)) {
        $designJson = $designRows[0]['design_json'] ?? '';
        if (!empty($designJson)) {
            $savedDesign = json_decode($designJson, true);
        }
    }
}

/* Step 1b: if no design found by course_id, fall back to the explicit trade ID
   passed by the calling view ($tradeIdForDesign). The builder saves trade designs
   using the trade ID (e.g. t_007) as the key, but certificates store a synthetic
   course_id (e.g. c_crane). The calling view resolves the trade ID via
   getCertificateCategory() and passes it here. */
if ($savedDesign === null && isset($db) && !empty($tradeIdForDesign ?? '')) {
    $designRowsTrade = $db->where('cert_designs', 'course_id', $tradeIdForDesign);
    if (!empty($designRowsTrade)) {
        $designJson = $designRowsTrade[0]['design_json'] ?? '';
        if (!empty($designJson)) {
            $savedDesign = json_decode($designJson, true);
        }
    }
}

/* ---------- STEP 1c: RENDERER-LEVEL VALID-UNTIL FALLBACK ----------
   If the calling view failed to compute validUntilFormatted (e.g. a custom
   caller or future view forgets the month-based logic), derive it here as a
   safety net for trade/competency certs with month-based durations. */
if (empty($validUntilFormatted) && isset($db) && !empty($tradeIdForDesign ?? '')) {
    $_tradeRec = $db->getById('trades', $tradeIdForDesign);
    if ($_tradeRec && !empty($certificate['issued_at'])) {
        $_dur = $_tradeRec['duration'] ?? '';
        if (preg_match('/(\d+)\s*month/i', (string)$_dur, $_mm)) {
            $_vu = date('Y-m-d', strtotime($certificate['issued_at'] . ' + ' . (int)$_mm[1] . ' months'));
            $validUntilFormatted = formatDate($_vu, 'd M Y');
        }
    }
}

/* ---------- STEP 2: PLACEHOLDERS ---------- */
$certRenderSubstitute = function(string $text, array $vars): string {
    foreach ($vars as $k => $v) {
        $text = str_replace('{' . $k . '}', $v, $text);
    }
    return $text;
};

$placeholders = [
    'student_name' => $studentName ?? '',
    'course_title' => $courseTitle ?? ($course['title'] ?? ''),
    'cert_number'  => $certNumber ?? '',
    'issued_date'  => $issuedDate ?? '',
    'valid_until'  => $validUntilFormatted ?? '',
    'father_name'  => $fatherName ?? '',
    'reg_no'       => $registrationNumber ?? '',
    'site_name'    => $lang->get('site_name') ?? 'SafeCore Safety Academy',
    'duration'     => $courseDuration ?? ($course['duration'] ?? ($courseDurationVal ?? '')),
];

/* ---------- STEP 3: ELEMENT CONTENT RESOLVER ---------- */
$certGetElContent = function(array $el, array $placeholders, string $qrUrl, string $logoUrl, string $sigUrl) use (&$certGetElContent, &$certRenderSubstitute): string {
    $type    = $el['type'] ?? 'text';
    $content = $el['content'] ?? '';
    $src     = $el['src']     ?? '';

    switch ($type) {
        case 'student_name':
            $name = htmlspecialchars($placeholders['student_name'] ?? '');
            return 'Mr./Ms. ' . $name;
        case 'course_title':
            $ct = html_entity_decode($placeholders['course_title'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return htmlspecialchars($ct, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        case 'cert_number':
            return 'Cert No: ' . htmlspecialchars($placeholders['cert_number'] ?? '');
        case 'issued_date':
            return 'Issue Date: ' . htmlspecialchars($placeholders['issued_date'] ?? '');
        case 'valid_until':
            $v = $placeholders['valid_until'] ?? '';
            return $v ? ('Valid Until: ' . htmlspecialchars($v)) : '';
        case 'father_name':
            $fn = $placeholders['father_name'] ?? '';
            return $fn ? ('S/O: ' . htmlspecialchars($fn)) : 'S/O: ___________';
        case 'reg_no':
            $rn = $placeholders['reg_no'] ?? '';
            return $rn ? ('Reg. No: ' . htmlspecialchars($rn)) : 'Reg. No: ___________';
        case 'duration':
            $dur = $placeholders['duration'] ?? '';
            return $dur ? ('Duration: ' . htmlspecialchars($dur)) : 'Duration: ___________';
        case 'logo':
            $url = !empty($src) ? $src : $logoUrl;
            if ($url) return '<img src="' . htmlspecialchars($url) . '" style="max-width:100%;max-height:100%;object-fit:contain" alt="" onerror="this.style.display=\'none\'">';
            return '';
        case 'signature':
            $url = !empty($src) ? $src : $sigUrl;
            if ($url) return '<img src="' . htmlspecialchars($url) . '" style="max-width:100%;max-height:100%;object-fit:contain" alt="" onerror="this.style.display=\'none\'">';
            return '';
        case 'qr':
            return '<img src="' . htmlspecialchars($qrUrl) . '" style="max-width:100%;max-height:100%;object-fit:contain" alt="QR Code">';
        case 'divider':
            $color = $el['style']['color'] ?? '#c8a951';
            return '<hr style="margin:0;border:0;border-top:2px solid ' . htmlspecialchars($color) . ';width:100%">';
        case 'info_table':
            $fc = htmlspecialchars($el['style']['color'] ?? '#334155');
            $ff = htmlspecialchars($el['style']['fontFamily'] ?? "'Poppins',sans-serif");
            $fs = htmlspecialchars($el['style']['fontSize'] ?? '12px');
            $certNo    = htmlspecialchars($placeholders['cert_number'] ?? '');
            $issuedD   = htmlspecialchars($placeholders['issued_date'] ?? '');
            $validU    = htmlspecialchars($placeholders['valid_until'] ?? '');
            $duration  = htmlspecialchars($placeholders['duration'] ?? '');
            return '<table style="width:100%;border-collapse:collapse;font-family:' . $ff . ';font-size:' . $fs . ';color:' . $fc . '">'
                 . '<tr>'
                 . '<td style="padding:4px 8px;border:1px solid #c8a951;text-align:center"><div style="font-size:10px;opacity:.65;text-transform:uppercase;letter-spacing:1px">Cert No</div><div style="font-weight:600">' . $certNo . '</div></td>'
                 . '<td style="padding:4px 8px;border:1px solid #c8a951;text-align:center"><div style="font-size:10px;opacity:.65;text-transform:uppercase;letter-spacing:1px">Issue Date</div><div style="font-weight:600">' . $issuedD . '</div></td>'
                 . '<td style="padding:4px 8px;border:1px solid #c8a951;text-align:center"><div style="font-size:10px;opacity:.65;text-transform:uppercase;letter-spacing:1px">Valid Until</div><div style="font-weight:600">' . $validU . '</div></td>'
                 . '<td style="padding:4px 8px;border:1px solid #c8a951;text-align:center"><div style="font-size:10px;opacity:.65;text-transform:uppercase;letter-spacing:1px">Duration</div><div style="font-weight:600">' . $duration . '</div></td>'
                 . '</tr></table>';
        case 'cert_no_box':
        case 'issue_date_box':
        case 'valid_until_box':
        case 'duration_box':
            $boxMeta = [
                'cert_no_box'     => ['label' => 'CERT NO',     'key' => 'cert_number'],
                'issue_date_box'  => ['label' => 'ISSUE DATE',  'key' => 'issued_date'],
                'valid_until_box' => ['label' => 'VALID UNTIL', 'key' => 'valid_until'],
                'duration_box'    => ['label' => 'DURATION',    'key' => 'duration'],
            ];
            $bm  = $boxMeta[$type];
            $bfc = htmlspecialchars($el['style']['color']      ?? '#334155');
            $bff = htmlspecialchars($el['style']['fontFamily'] ?? "'Poppins',sans-serif");
            $bfs = htmlspecialchars($el['style']['fontSize']   ?? '12px');
            $bv  = htmlspecialchars($placeholders[$bm['key']] ?? '');
            return '<div style="border:1px solid #c8a951;width:100%;height:100%;box-sizing:border-box;'
                 . 'display:flex;flex-direction:column;justify-content:center;'
                 . 'text-align:center;padding:6px 10px;'
                 . 'font-family:' . $bff . ';font-size:' . $bfs . ';color:' . $bfc . '">'
                 . '<div style="font-size:10px;opacity:.65;text-transform:uppercase;letter-spacing:1px;font-weight:600">' . htmlspecialchars($bm['label']) . '</div>'
                 . '<div style="font-weight:600;margin-top:3px">' . $bv . '</div>'
                 . '</div>';
        default:
            // Content may be plain text (old designs) or rich HTML (builder inline formatting).
            // Detect HTML by presence of tags and render accordingly.
            if (strpos($content, '<') !== false) {
                // Rich HTML content: substitute placeholders with HTML-escaped values.
                // Decode any double-encoded entities in the content first (e.g. &amp; → &)
                // then re-encode placeholder values and substitute.
                $content = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $htmlPlaceholders = array_map('htmlspecialchars', $placeholders);
                return $certRenderSubstitute($content, $htmlPlaceholders);
            }
            $raw = $certRenderSubstitute($content, $placeholders);
            // Decode HTML entities first (builder contenteditable encodes & as &amp;),
            // then re-encode once so the browser renders & correctly.
            $raw = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return nl2br(htmlspecialchars($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
};

/* ---------- STEP 4: FALLBACK — build default design matching loadTemplate('default') ---------- */
/* Each element's style is the full merge of EL_STYLE_DEFAULTS[type] + cfg.style from the builder
   (same as: Object.assign({}, EL_STYLE_DEFAULTS[type], cfg.style||{})).
   This guarantees pixel-identical output to the builder canvas for unsaved courses. */
if ($savedDesign === null) {
    $savedDesign = [
        'canvas' => [
            'bgColor'     => '#ffffff',
            'bgImage'     => '',
            'borderColor' => '#c8a951',
            'borderWidth' => 8,
            'borderStyle' => 'solid',
        ],
        'elements' => [
            /* ---- Logo (top-left) — src:'' → renderer falls back to $logoUrl (= DEFAULT_LOGO) ---- */
            ['type'=>'logo',         'x'=>40,  'y'=>30,  'w'=>90,  'h'=>90,  'opacity'=>1, 'zIndex'=>2, 'src'=>'',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'14px', 'fontWeight'=>'normal', 'color'=>'#000', 'textAlign'=>'center']],
            /* ---- Organisation name ---- */
            ['type'=>'text',         'x'=>140, 'y'=>25,  'w'=>800, 'h'=>44,  'opacity'=>1, 'zIndex'=>2,
                'content'=>'SafeCore Safety Academy',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'28px', 'fontWeight'=>'bold', 'color'=>'#1e3a5f', 'textAlign'=>'center']],
            /* ---- Govt tagline ---- */
            ['type'=>'text',         'x'=>140, 'y'=>72,  'w'=>800, 'h'=>26,  'opacity'=>1, 'zIndex'=>2,
                'content'=>'Registered under Govt. of India Ministry of Corporate affairs',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'11px', 'color'=>'#64748b', 'textAlign'=>'center']],
            /* ---- ISO tagline ---- */
            ['type'=>'text',         'x'=>140, 'y'=>96,  'w'=>800, 'h'=>22,  'opacity'=>1, 'zIndex'=>2,
                'content'=>'An ISO 9001-2015 Certified Institute',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'11px', 'color'=>'#64748b', 'textAlign'=>'center']],
            /* ---- Gold divider ---- */
            ['type'=>'divider',      'x'=>40,  'y'=>140, 'w'=>1040,'h'=>4,   'opacity'=>1, 'zIndex'=>2,
                'style'=>['color'=>'#c8a951']],
            /* ---- Certificate title ---- */
            ['type'=>'text',         'x'=>40,  'y'=>160, 'w'=>1040,'h'=>50,  'opacity'=>1, 'zIndex'=>2,
                'content'=>'CERTIFICATE OF COMPLETION',
                'style'=>['fontFamily'=>"'Cinzel',serif", 'fontSize'=>'30px', 'fontWeight'=>'bold', 'color'=>'#1a237e', 'textAlign'=>'center']],
            /* ---- "This is to certify that" ---- */
            ['type'=>'text',         'x'=>40,  'y'=>230, 'w'=>1040,'h'=>32,  'opacity'=>1, 'zIndex'=>2,
                'content'=>'This is to certify that',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'15px', 'color'=>'#334155', 'textAlign'=>'center']],
            /* ---- Student name — EL_STYLE_DEFAULTS.student_name merged with {} ---- */
            ['type'=>'student_name', 'x'=>40,  'y'=>265, 'w'=>1040,'h'=>60,  'opacity'=>1, 'zIndex'=>2,
                'style'=>['fontFamily'=>"'Cinzel',serif", 'fontSize'=>'32px', 'fontWeight'=>'bold', 'color'=>'#b91c1c', 'textAlign'=>'center']],
            /* ---- "has successfully completed the course" ---- */
            ['type'=>'text',         'x'=>40,  'y'=>335, 'w'=>1040,'h'=>28,  'opacity'=>1, 'zIndex'=>2,
                'content'=>'has successfully completed the course',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'14px', 'color'=>'#334155', 'textAlign'=>'center']],
            /* ---- Course title — EL_STYLE_DEFAULTS.course_title merged with {} ---- */
            ['type'=>'course_title', 'x'=>40,  'y'=>365, 'w'=>1040,'h'=>48,  'opacity'=>1, 'zIndex'=>2,
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'18px', 'fontWeight'=>'600', 'color'=>'#1e40af', 'textAlign'=>'center']],
            /* ---- Light divider ---- */
            ['type'=>'divider',      'x'=>40,  'y'=>430, 'w'=>1040,'h'=>2,   'opacity'=>1, 'zIndex'=>2,
                'style'=>['color'=>'#e2e8f0']],
            /* ---- Bottom info row (cert no | date | validity) ---- */
            ['type'=>'cert_number',  'x'=>40,  'y'=>450, 'w'=>300, 'h'=>30,  'opacity'=>1, 'zIndex'=>2,
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'12px', 'color'=>'#64748b', 'textAlign'=>'left']],
            ['type'=>'issued_date',  'x'=>420, 'y'=>450, 'w'=>260, 'h'=>30,  'opacity'=>1, 'zIndex'=>2,
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'12px', 'color'=>'#64748b', 'textAlign'=>'center']],
            ['type'=>'valid_until',  'x'=>760, 'y'=>450, 'w'=>320, 'h'=>30,  'opacity'=>1, 'zIndex'=>2,
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'12px', 'color'=>'#64748b', 'textAlign'=>'right']],
            /* ---- Left signature — src:'' → renderer falls back to $signatureUrl (= DEFAULT_SIG) ---- */
            ['type'=>'signature',    'x'=>80,  'y'=>520, 'w'=>160, 'h'=>70,  'opacity'=>1, 'zIndex'=>2, 'src'=>'',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'14px', 'color'=>'#000', 'textAlign'=>'center']],
            ['type'=>'text',         'x'=>80,  'y'=>593, 'w'=>160, 'h'=>20,  'opacity'=>1, 'zIndex'=>2,
                'content'=>'________________________________',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'12px', 'color'=>'#c8a951', 'textAlign'=>'center']],
            ['type'=>'text',         'x'=>80,  'y'=>613, 'w'=>160, 'h'=>20,  'opacity'=>1, 'zIndex'=>2,
                'content'=>'Director',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'12px', 'color'=>'#334155', 'textAlign'=>'center']],
            /* ---- QR code ---- */
            ['type'=>'qr',           'x'=>490, 'y'=>510, 'w'=>100, 'h'=>100, 'opacity'=>1, 'zIndex'=>2,
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'12px', 'color'=>'#000', 'textAlign'=>'center']],
            /* ---- Right signature ---- */
            ['type'=>'signature',    'x'=>840, 'y'=>520, 'w'=>160, 'h'=>70,  'opacity'=>1, 'zIndex'=>2, 'src'=>'',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'14px', 'color'=>'#000', 'textAlign'=>'center']],
            ['type'=>'text',         'x'=>840, 'y'=>593, 'w'=>160, 'h'=>20,  'opacity'=>1, 'zIndex'=>2,
                'content'=>'________________________________',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'12px', 'color'=>'#c8a951', 'textAlign'=>'center']],
            ['type'=>'text',         'x'=>840, 'y'=>613, 'w'=>160, 'h'=>20,  'opacity'=>1, 'zIndex'=>2,
                'content'=>'Authorized Signatory',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'12px', 'color'=>'#334155', 'textAlign'=>'center']],
            /* ---- Footer ---- */
            ['type'=>'text',         'x'=>40,  'y'=>680, 'w'=>700, 'h'=>20,  'opacity'=>1, 'zIndex'=>2,
                'content'=>'Mohanpur, Chauhan Tola, Padri Bazar, Gorakhpur- 273014, Uttar Pradesh',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'11px', 'color'=>'#94a3b8', 'textAlign'=>'left']],
            ['type'=>'text',         'x'=>40,  'y'=>700, 'w'=>700, 'h'=>20,  'opacity'=>1, 'zIndex'=>2,
                'content'=>'www.safecoresafetyacademy.com',
                'style'=>['fontFamily'=>"'Poppins',sans-serif", 'fontSize'=>'11px', 'color'=>'#2563eb', 'textAlign'=>'left']],
        ],
    ];
}

/* ---------- STEP 5: SINGLE RENDERER (used for both saved and default designs) ---------- */
$cD = $savedDesign['canvas'] ?? [];
$bgColor     = $cD['bgColor']     ?? '#ffffff';
$bgImage     = $cD['bgImage']     ?? '';
$certBorder  = $cD['borderColor'] ?? '#c8a951';
$certBorderW = (int)($cD['borderWidth'] ?? 8);
$certBorderS = preg_replace('/[^a-z\-]/', '', $cD['borderStyle'] ?? 'solid') ?: 'solid';

$canvasStyle = "background-color:" . htmlspecialchars($bgColor) . ";border:" . $certBorderW . "px " . $certBorderS . " " . htmlspecialchars($certBorder) . ";";
?>
<div class="certificate-wrapper no-print-hide" id="certificateWrapper">
  <div class="cert-a4" id="certificateContent" style="width:1123px;height:794px;position:relative;overflow:hidden;box-shadow:0 8px 40px rgba(0,0,0,.18);box-sizing:border-box;<?php echo $canvasStyle; ?>">
    <?php if (!empty($bgImage)): ?>
    <img src="<?php echo htmlspecialchars($bgImage); ?>" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;pointer-events:none;z-index:0;" alt="">
    <?php endif; ?>
    <?php
    $elements = $savedDesign['elements'] ?? [];
    usort($elements, fn($a,$b) => (int)($a['zIndex']??2) <=> (int)($b['zIndex']??2));
    foreach ($elements as $el):
        $x  = (int)($el['x'] ?? 0);
        $y  = (int)($el['y'] ?? 0);
        $w  = (int)($el['w'] ?? 100);
        $h  = (int)($el['h'] ?? 40);
        $op = (float)($el['opacity'] ?? 1);
        $z  = (int)($el['zIndex'] ?? 2);
        $st = $el['style'] ?? [];

        $elStyle = sprintf(
            'position:absolute;left:%dpx;top:%dpx;width:%dpx;height:%dpx;opacity:%s;z-index:%d;overflow:hidden;box-sizing:border-box;',
            $x, $y, $w, $h, number_format($op, 2, '.', ''), $z
        );
        if (!empty($st['fontFamily']))     $elStyle .= 'font-family:'      . $st['fontFamily']     . ';';
        if (!empty($st['fontSize']))       $elStyle .= 'font-size:'        . $st['fontSize']        . ';';
        if (!empty($st['fontWeight']))     $elStyle .= 'font-weight:'      . $st['fontWeight']      . ';';
        if (!empty($st['fontStyle']))      $elStyle .= 'font-style:'       . $st['fontStyle']       . ';';
        if (!empty($st['textDecoration'])) $elStyle .= 'text-decoration:'  . $st['textDecoration']  . ';';
        if (!empty($st['color']))          $elStyle .= 'color:'            . $st['color']           . ';';
        if (!empty($st['backgroundColor']) && $st['backgroundColor'] !== 'transparent') {
            $elStyle .= 'background-color:' . $st['backgroundColor'] . ';';
        }
        if (!empty($st['textAlign']))      $elStyle .= 'text-align:'       . $st['textAlign']       . ';';

        $type = $el['type'] ?? 'text';
        $isImgEl   = in_array($type, ['logo','signature','qr']);
        $isDivider = $type === 'divider';
        $isInfoTbl = in_array($type, ['info_table','cert_no_box','issue_date_box','valid_until_box','duration_box']);
        $innerContent = $certGetElContent($el, $placeholders, $qrUrl, $logoUrl ?? '', $signatureUrl ?? '');

        $ta = $st['textAlign'] ?? 'left';
        $jc = match($ta) { 'center' => 'center', 'right' => 'flex-end', default => 'flex-start' };

        if ($isImgEl) {
            $innerStyle = 'display:flex;align-items:center;justify-content:center;width:100%;height:100%;';
        } elseif ($isDivider) {
            $innerStyle = 'display:flex;align-items:center;width:100%;height:100%;';
        } elseif ($isInfoTbl) {
            $innerStyle = 'display:flex;align-items:center;justify-content:' . $jc . ';width:100%;height:100%;';
        } else {
            /* Use flex-direction:column so that block-level children (e.g. <div> tags
               inserted by the browser contenteditable when user presses Enter in the
               cert builder) stack vertically instead of appearing side-by-side.
               justify-content:center vertically centres the text block. */
            $innerStyle = 'display:flex;flex-direction:column;justify-content:center;width:100%;height:100%;overflow:hidden;';
        }
        /* Inner text wrapper for non-image, non-divider, non-table elements.
           Keeps text alignment, wrapping, and line-height in a single block child
           so the flex column parent can centre it without layout breakage. */
        $isTextEl = !$isImgEl && !$isDivider && !$isInfoTbl;
        $textWrapStyle = $isTextEl
            ? 'text-align:' . $ta . ';word-wrap:break-word;overflow-wrap:break-word;white-space:pre-wrap;line-height:1.35;width:100%;'
            : '';
    ?>
    <div style="<?php echo $elStyle; ?>">
      <div style="<?php echo $innerStyle; ?>">
        <?php if ($isTextEl): ?>
        <div style="<?php echo $textWrapStyle; ?>"><?php echo $innerContent; ?></div>
        <?php else: ?>
        <?php echo $innerContent; ?>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
