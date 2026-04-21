<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Certificate Builder';

$courses = $db->getAll('courses');
usort($courses, fn($a, $b) => strcmp($a['title'] ?? '', $b['title'] ?? ''));

$trades = $db->getAll('trades');
usort($trades, fn($a, $b) => strcmp($a['title'] ?? '', $b['title'] ?? ''));

$certSettingsAll = $db->getAll('certificate_settings');
$cs = !empty($certSettingsAll) ? $certSettingsAll[0] : [];

// Logo: use cert logo if file exists, otherwise fall back to site logo
$defaultLogoUrl = $cs['logo_url'] ?? '';
if (!empty($defaultLogoUrl) && !file_exists(BASE_PATH . $defaultLogoUrl)) $defaultLogoUrl = '';
if (empty($defaultLogoUrl)) {
    $siteSettings = $db->getAll('site_settings');
    $ss = !empty($siteSettings) ? $siteSettings[0] : [];
    $defaultLogoUrl = $ss['logo_url'] ?? '';
}

// Signature: use cert signature if file exists
$defaultSigUrl = $cs['signature_url'] ?? '';
if (!empty($defaultSigUrl) && !file_exists(BASE_PATH . $defaultSigUrl)) $defaultSigUrl = '';

$csrfToken = $_SESSION['csrf_token'] ?? '';
$preselectedCourseId = sanitize($_GET['course_id'] ?? '');

ob_start();
?>

<link rel="stylesheet" href="/assets/css/certificates.css">
<style>
  .cb-app {
    display: flex;
    flex-direction: column;
    height: calc(100vh - 70px);
    overflow: hidden;
    background: #f0f2f5;
  }
  .cb-topbar {
    background: #1e293b;
    color: #fff;
    padding: 0 12px;
    display: flex;
    align-items: center;
    gap: 6px;
    min-height: 54px;
    flex-wrap: wrap;
    border-bottom: 2px solid #334155;
    position: relative;
    z-index: 10;
  }
  .cb-topbar .cb-section-divider {
    width: 1px; height: 28px; background: #475569; margin: 0 4px;
  }
  .cb-topbar label {
    font-size: 11px; color: #94a3b8; margin-right: 2px; white-space: nowrap;
  }
  .cb-topbar select, .cb-topbar input[type=number], .cb-topbar input[type=color] {
    border: 1px solid #475569; border-radius: 4px; background: #0f172a; color: #e2e8f0;
    font-size: 12px; height: 30px; padding: 0 6px;
  }
  .cb-topbar select { min-width: 90px; }
  .cb-topbar input[type=number] { width: 52px; }
  .cb-topbar input[type=color] { width: 36px; height: 30px; padding: 2px 3px; cursor: pointer; }
  .cb-topbar .cb-btn {
    background: #334155; color: #e2e8f0; border: 1px solid #475569;
    border-radius: 4px; padding: 4px 9px; font-size: 12px; cursor: pointer;
    white-space: nowrap; transition: background .15s;
  }
  .cb-topbar .cb-btn:hover { background: #475569; }
  .cb-topbar .cb-btn.active { background: #3b82f6; border-color: #3b82f6; color: #fff; }
  .cb-topbar .cb-btn-danger { background: #7f1d1d; border-color: #991b1b; }
  .cb-topbar .cb-btn-danger:hover { background: #991b1b; }
  .cb-topbar .cb-btn:disabled { opacity: .4; cursor: not-allowed; }
  .cb-topbar .cb-format-bar { display: flex; align-items: center; gap: 5px; }
  .cb-topbar .cb-format-bar.hidden { display: none; }

  .cb-workspace {
    display: flex;
    flex: 1;
    overflow: hidden;
  }

  .cb-palette {
    width: 152px;
    min-width: 152px;
    background: #1e293b;
    border-right: 1px solid #334155;
    overflow-y: auto;
    padding: 10px 8px;
    scrollbar-width: thin;
  }
  .cb-palette-title {
    color: #64748b; font-size: 10px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 1px; margin-bottom: 10px; padding: 0 2px;
    border-bottom: 1px solid #334155; padding-bottom: 6px;
  }
  .cb-elem-btn {
    display: flex; flex-direction: row; align-items: center; justify-content: flex-start;
    gap: 8px; background: #0f172a; border: 1px solid #334155; border-radius: 6px;
    color: #94a3b8; font-size: 11px; cursor: pointer; padding: 8px 10px; margin-bottom: 5px;
    width: 100%; text-align: left; transition: all .15s;
  }
  .cb-elem-btn:hover { background: #1e3a5f; color: #e2e8f0; border-color: #3b82f6; }
  .cb-elem-btn i { font-size: 14px; color: #60a5fa; min-width: 16px; text-align: center; }
  .cb-upload-btn {
    display: flex; align-items: center; justify-content: flex-start; gap: 8px;
    background: #1e3a5f; border: 1px dashed #3b82f6; border-radius: 6px;
    color: #93c5fd; font-size: 11px; cursor: pointer; padding: 8px 10px; margin-bottom: 5px;
    width: 100%; transition: all .15s;
  }
  .cb-upload-btn:hover { background: #1e40af; color: #fff; }
  .cb-upload-btn i { font-size: 14px; min-width: 16px; text-align: center; }

  .cb-canvas-area {
    flex: 1;
    overflow: auto;
    background: #cbd5e1;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 0;
    position: relative;
  }
  .cb-zoom-bar {
    width: 100%; background: #1e293b; border-bottom: 1px solid #334155;
    display: flex; align-items: center; gap: 6px; padding: 5px 12px;
    flex-shrink: 0; z-index: 5; position: sticky; top: 0;
  }
  .cb-zoom-bar .cb-zoom-label { color: #94a3b8; font-size: 11px; }
  .cb-zoom-bar .cb-zoom-pct { color: #e2e8f0; font-size: 12px; font-weight: 600; min-width: 44px; text-align: center; }
  .cb-zoom-btn {
    background: #334155; border: 1px solid #475569; color: #e2e8f0;
    border-radius: 4px; width: 26px; height: 26px; font-size: 14px; line-height: 1;
    cursor: pointer; display: flex; align-items: center; justify-content: center;
    transition: background .12s;
  }
  .cb-zoom-btn:hover { background: #475569; }
  .cb-canvas-scroll {
    flex: 1; overflow: auto; width: 100%;
    display: flex; align-items: flex-start; justify-content: center;
    padding: 30px 20px;
  }

  #cbCanvas {
    width: 1123px;
    height: 794px;
    position: relative;
    background: #ffffff;
    box-shadow: 0 8px 40px rgba(0,0,0,.25);
    flex-shrink: 0;
    overflow: hidden;
    border: 8px solid #c8a951;
    box-sizing: border-box;
    user-select: none;
  }
  #cbCanvas .canvas-bg-img {
    position: absolute; inset: 0; width: 100%; height: 100%;
    object-fit: cover; pointer-events: none; z-index: 0;
  }

  .cb-el {
    position: absolute;
    cursor: grab;
    box-sizing: border-box;
    min-width: 20px;
    min-height: 20px;
    z-index: 2;
    touch-action: none;
  }
  .cb-el:hover { outline: 1px dashed #60a5fa; }
  .cb-el.selected { outline: 2px solid #3b82f6; z-index: 5; }
  .cb-el.selected::after {
    content: ''; position: absolute; bottom: -6px; right: -6px;
    width: 12px; height: 12px; background: #3b82f6; border-radius: 2px; cursor: se-resize;
  }
  .cb-el-inner {
    width: 100%; height: 100%; overflow: hidden; pointer-events: none;
  }
  .cb-el-divider { border: none; border-top: 2px solid #c8a951; margin: 0; width: 100%; }
  .cb-el-img { width: 100%; height: 100%; object-fit: contain; }
  .cb-el-qr { width: 100%; height: 100%; object-fit: contain; }
  .cb-el-text { width: 100%; height: 100%; display: flex; align-items: center; }
  .cb-el-text span { width: 100%; word-wrap: break-word; white-space: pre-wrap; line-height: 1.35; }

  .cb-el[data-editing="1"] .cb-el-text span {
    pointer-events: all !important;
    outline: none;
    cursor: text;
  }

  .cb-side {
    width: 236px;
    min-width: 236px;
    background: #1e293b;
    border-left: 1px solid #334155;
    overflow-y: auto;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 0;
    scrollbar-width: thin;
  }
  .cb-side-section {
    border-bottom: 1px solid #334155;
  }
  .cb-side-title {
    color: #94a3b8; font-size: 10px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 1px; display: flex; align-items: center; gap: 5px;
    padding: 10px 12px; cursor: pointer; user-select: none; transition: background .12s;
  }
  .cb-side-title:hover { background: rgba(255,255,255,.03); }
  .cb-side-title i.sec-icon { color: #60a5fa; font-size: 11px; }
  .cb-side-title .sec-chevron { margin-left: auto; color: #475569; font-size: 10px; transition: transform .2s; }
  .cb-side-title.collapsed .sec-chevron { transform: rotate(-90deg); }
  .cb-side-section-body { padding: 0 12px 12px; }
  .cb-side-section-body.collapsed { display: none; }
  .cb-side label { color: #94a3b8; font-size: 11px; display: block; margin-bottom: 2px; margin-top: 6px; }
  .cb-side label:first-of-type { margin-top: 0; }
  .cb-side select, .cb-side input[type=color], .cb-side input[type=text], .cb-side input[type=number], .cb-side textarea {
    width: 100%; border: 1px solid #475569; border-radius: 4px;
    background: #0f172a; color: #e2e8f0; font-size: 12px; padding: 5px 7px;
  }
  .cb-side input[type=color] { height: 32px; padding: 2px 4px; }
  .cb-side textarea { resize: vertical; min-height: 56px; }
  .cb-side-btn {
    display: block; width: 100%; padding: 8px 10px; border-radius: 5px;
    font-size: 12px; font-weight: 600; cursor: pointer; border: none;
    margin-bottom: 5px; transition: opacity .15s; text-align: left;
  }
  .cb-side-btn:last-child { margin-bottom: 0; }
  .cb-side-btn:hover { opacity: .85; }
  .cb-side-btn-save    { background: #16a34a; color: #fff; }
  .cb-side-btn-load    { background: #1d4ed8; color: #fff; }
  .cb-side-btn-preview { background: #7c3aed; color: #fff; }
  .cb-side-btn-clear   { background: #b91c1c; color: #fff; }
  .cb-side-btn-bulk    { background: #0891b2; color: #fff; }
  .cb-side-btn-sm {
    display: inline-block; padding: 5px 8px; border-radius: 4px;
    font-size: 11px; font-weight: 600; cursor: pointer; border: none;
    transition: opacity .15s; margin-top: 4px; margin-right: 3px;
  }
  .cb-side-btn-sm:hover { opacity: .8; }

  .cb-side-props { display: none; }
  .cb-side-props.visible { display: block; }
  .cb-side-section-body.collapsed { display: none !important; }

  .cb-bg-preview {
    width: 100%; height: 52px; border-radius: 5px; margin-top: 6px; margin-bottom: 4px;
    background: #0f172a; border: 1px solid #475569; overflow: hidden; position: relative;
    display: flex; align-items: center; justify-content: center;
  }
  .cb-bg-preview img { width: 100%; height: 100%; object-fit: cover; }
  .cb-bg-preview .cb-bg-empty { color: #475569; font-size: 11px; }
  .cb-bg-clear-btn {
    position: absolute; top: 3px; right: 3px; background: rgba(0,0,0,.7); color: #fff;
    border: none; border-radius: 3px; font-size: 11px; cursor: pointer; padding: 1px 5px;
    line-height: 1.4;
  }
  .cb-bg-upload-btn {
    display: flex; align-items: center; gap: 6px; width: 100%; background: #0f172a;
    color: #60a5fa; border: 1px dashed #475569; border-radius: 4px; cursor: pointer;
    font-size: 11px; padding: 7px 8px; transition: all .15s; margin-top: 6px;
  }
  .cb-bg-upload-btn:hover { background: #1e3a5f; border-color: #3b82f6; color: #93c5fd; }

  @media print { .cb-app { display: none; } }
</style>

<div class="cb-app">

  <!-- ===== TOP FORMAT TOOLBAR ===== -->
  <?php
  $paletteItems = [
    ['type'=>'text',         'icon'=>'fa-font',        'label'=>'Text'],
    ['type'=>'student_name', 'icon'=>'fa-user',        'label'=>'Student Name'],
    ['type'=>'course_title', 'icon'=>'fa-book',        'label'=>'Course Title'],
    ['type'=>'cert_number',  'icon'=>'fa-hashtag',     'label'=>'Cert Number'],
    ['type'=>'issued_date',  'icon'=>'fa-calendar',    'label'=>'Issue Date'],
    ['type'=>'valid_until',  'icon'=>'fa-clock',       'label'=>'Valid Until'],
    ['type'=>'father_name',  'icon'=>'fa-user-friends','label'=>'Father Name'],
    ['type'=>'reg_no',       'icon'=>'fa-id-badge',    'label'=>'Reg. No'],
    ['type'=>'duration',     'icon'=>'fa-hourglass-half','label'=>'Duration'],
    ['type'=>'logo',         'icon'=>'fa-image',       'label'=>'Logo'],
    ['type'=>'signature',    'icon'=>'fa-signature',   'label'=>'Signature'],
    ['type'=>'divider',          'icon'=>'fa-minus',          'label'=>'Divider Line'],
    ['type'=>'info_table',       'icon'=>'fa-table',          'label'=>'Info Table'],
    ['type'=>'cert_no_box',      'icon'=>'fa-hashtag',        'label'=>'Cert No Box'],
    ['type'=>'issue_date_box',   'icon'=>'fa-calendar-alt',   'label'=>'Date Box'],
    ['type'=>'valid_until_box',  'icon'=>'fa-clock',          'label'=>'Valid Until Box'],
    ['type'=>'duration_box',     'icon'=>'fa-hourglass-half', 'label'=>'Duration Box'],
    ['type'=>'qr',               'icon'=>'fa-qrcode',         'label'=>'QR Code'],
  ];
  ?>
  <div class="cb-topbar">
    <!-- Undo / Redo -->
    <button class="cb-btn" id="btnUndo" onclick="undo()" title="Undo (Ctrl+Z)" disabled>
      <i class="fas fa-undo me-1"></i>Undo
    </button>
    <button class="cb-btn" id="btnRedo" onclick="redo()" title="Redo (Ctrl+Y)" disabled>
      <i class="fas fa-redo me-1"></i>Redo
    </button>

    <div class="cb-section-divider"></div>

    <!-- Upload Image (canvas element) -->
    <button class="cb-btn" title="Upload an image and add it to the canvas" onclick="triggerImgUpload()">
      <i class="fas fa-upload me-1"></i>Upload Image
    </button>
    <input type="file" id="cbImgFileInput" accept="image/*" style="display:none" onchange="uploadImageFile(this)">

    <div class="cb-section-divider"></div>

    <!-- FORMAT BAR (visible when element selected) -->
    <div class="cb-format-bar hidden" id="cbFormatBar">
      <label>Font</label>
      <select id="fmtFont" onchange="applyFmt('fontFamily',this.value)">
        <option value="'Poppins',sans-serif">Poppins</option>
        <option value="'Times New Roman',serif">Times New Roman</option>
        <option value="'Georgia',serif">Georgia</option>
        <option value="'Arial',sans-serif">Arial</option>
        <option value="'Courier New',monospace">Courier</option>
        <option value="'Palatino',serif">Palatino</option>
        <option value="'Garamond',serif">Garamond</option>
        <option value="'Cinzel',serif">Cinzel</option>
        <option value="'Great Vibes',cursive">Great Vibes</option>
      </select>

      <label>Sz</label>
      <input type="number" id="fmtSize" value="16" min="6" max="120" style="width:52px"
             onchange="applyFmt('fontSize',this.value+'px')">

      <button class="cb-btn" id="fmtBold" onclick="toggleFmt('fontWeight','bold','normal')"><b>B</b></button>
      <button class="cb-btn" id="fmtItalic" onclick="toggleFmt('fontStyle','italic','normal')"><i>I</i></button>
      <button class="cb-btn" id="fmtUnder" onclick="toggleFmt('textDecoration','underline','none')"><u>U</u></button>

      <div class="cb-section-divider"></div>

      <label>Color</label>
      <input type="color" id="fmtColor" value="#000000" onchange="applyFmt('color',this.value)">

      <label>BG</label>
      <input type="color" id="fmtBg" value="#ffffff" onchange="applyFmt('backgroundColor',this.value)"
             title="Element background color">

      <div class="cb-section-divider"></div>

      <button class="cb-btn" title="Align Left"   onclick="applyFmt('textAlign','left')">
        <i class="fas fa-align-left"></i></button>
      <button class="cb-btn" title="Center"       onclick="applyFmt('textAlign','center')">
        <i class="fas fa-align-center"></i></button>
      <button class="cb-btn" title="Align Right"  onclick="applyFmt('textAlign','right')">
        <i class="fas fa-align-right"></i></button>

      <div class="cb-section-divider"></div>

      <button class="cb-btn" title="Move Up layer" onclick="changeLayer(1)"><i class="fas fa-layer-group"></i>↑</button>
      <button class="cb-btn" title="Move Down layer" onclick="changeLayer(-1)"><i class="fas fa-layer-group"></i>↓</button>

      <div class="cb-section-divider"></div>

      <button class="cb-btn cb-btn-danger" onclick="deleteSelected()">
        <i class="fas fa-trash"></i> Delete
      </button>
    </div>
  </div>

  <!-- ===== MAIN WORKSPACE ===== -->
  <div class="cb-workspace">

    <!-- Left palette -->
    <div class="cb-palette">
      <div class="cb-palette-title"><i class="fas fa-shapes me-1"></i>Add Elements</div>
      <?php foreach ($paletteItems as $pi): ?>
        <button class="cb-elem-btn" onclick="addElement('<?php echo $pi['type']; ?>')" title="<?php echo $pi['label']; ?>">
          <i class="fas <?php echo $pi['icon']; ?>"></i>
          <span><?php echo $pi['label']; ?></span>
        </button>
      <?php endforeach; ?>
      <button class="cb-upload-btn" onclick="triggerImgUpload()" title="Upload image and add to canvas">
        <i class="fas fa-upload"></i><span>Upload Image</span>
      </button>
    </div>

    <!-- Canvas -->
    <div class="cb-canvas-area">
      <div class="cb-zoom-bar">
        <span class="cb-zoom-label">Zoom</span>
        <button class="cb-zoom-btn" onclick="setZoom(cbZoom - 0.1)" title="Zoom Out">−</button>
        <span class="cb-zoom-pct" id="cbZoomPct">100%</span>
        <button class="cb-zoom-btn" onclick="setZoom(cbZoom + 0.1)" title="Zoom In">+</button>
        <button class="cb-zoom-btn" onclick="setZoom(1)" title="Reset Zoom" style="width:auto;padding:0 8px;font-size:11px;letter-spacing:.3px">1:1</button>
        <button class="cb-zoom-btn" onclick="fitZoom()" title="Fit to Window" style="width:auto;padding:0 8px;font-size:11px">Fit</button>
      </div>
      <div class="cb-canvas-scroll" id="cbCanvasScroll">
        <div id="cbCanvasTransform" style="transform-origin: top center;">
          <div id="cbCanvas" onclick="canvasClick(event)">
            <!-- Elements will be appended here dynamically -->
          </div>
        </div>
      </div>
    </div>

    <!-- Right side panel -->
    <div class="cb-side" id="cbSide">

      <!-- ① Link to Course / Trade (always open, no toggle) -->
      <div class="cb-side-section">
        <div class="cb-side-title" style="cursor:default">
          <i class="fas fa-link sec-icon"></i>Link to Course / Trade
        </div>
        <div class="cb-side-section-body">
          <select id="sideCourseSel" style="width:100%" onchange="autoLoadDesign(this.value)">
            <option value="">— Select Course or Trade —</option>
            <optgroup label="Courses">
            <?php foreach ($courses as $c): ?>
              <option value="<?php echo htmlspecialchars($c['id']); ?>"
                <?php echo ($c['id'] === $preselectedCourseId) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($c['title'] ?? 'Untitled'); ?>
              </option>
            <?php endforeach; ?>
            </optgroup>
            <optgroup label="Trade Validation">
            <?php foreach ($trades as $t): ?>
              <option value="<?php echo htmlspecialchars($t['id']); ?>"
                <?php echo ($t['id'] === $preselectedCourseId) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($t['title'] ?? 'Untitled'); ?>
              </option>
            <?php endforeach; ?>
            </optgroup>
          </select>
        </div>
      </div>

      <!-- ② Actions (always open, no toggle) -->
      <div class="cb-side-section">
        <div class="cb-side-title" style="cursor:default">
          <i class="fas fa-bolt sec-icon"></i>Actions
        </div>
        <div class="cb-side-section-body">
          <button class="cb-side-btn cb-side-btn-save" onclick="saveDesign()">
            <i class="fas fa-save me-1"></i>Save Design
          </button>
        </div>
      </div>

      <!-- ③ Element Properties (shown when element selected, collapsible) -->
      <div class="cb-side-section cb-side-props" id="sideElProps">
        <div class="cb-side-title" onclick="toggleSection(this)">
          <i class="fas fa-sliders-h sec-icon"></i>Element Properties
          <i class="fas fa-chevron-down sec-chevron"></i>
        </div>
        <div class="cb-side-section-body">
          <div id="sideElTextProp" style="display:none">
            <label>Text Content</label>
            <textarea id="sideElText" rows="3" oninput="updateElText()"></textarea>
          </div>
          <div id="sideElImgProp" style="display:none">
            <label>Image URL</label>
            <input type="text" id="sideElImg" placeholder="/uploads/..." oninput="updateElImg()">
          </div>
          <label>Opacity (%)</label>
          <input type="number" id="sideElOpacity" value="100" min="0" max="100" step="5" oninput="updateElOpacity()">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:5px;margin-top:4px">
            <div>
              <label>X (px)</label>
              <input type="number" id="sideElX" oninput="updateElPos()">
            </div>
            <div>
              <label>Y (px)</label>
              <input type="number" id="sideElY" oninput="updateElPos()">
            </div>
            <div>
              <label>W (px)</label>
              <input type="number" id="sideElW" oninput="updateElSize()">
            </div>
            <div>
              <label>H (px)</label>
              <input type="number" id="sideElH" oninput="updateElSize()">
            </div>
          </div>
        </div>
      </div>

      <!-- ④ Canvas Style (collapsible, default open) -->
      <div class="cb-side-section">
        <div class="cb-side-title" onclick="toggleSection(this)">
          <i class="fas fa-paint-brush sec-icon"></i>Canvas Style
          <i class="fas fa-chevron-down sec-chevron"></i>
        </div>
        <div class="cb-side-section-body">
          <label>Background Color</label>
          <input type="color" id="sideBgColor" value="#ffffff" onchange="updateCanvasBg()">

          <label>Background Image</label>
          <input type="text" id="sideBgImage" style="display:none" oninput="updateCanvasBg()">
          <div class="cb-bg-preview" id="cbBgPreview">
            <span class="cb-bg-empty">No background image</span>
          </div>
          <button type="button" class="cb-bg-upload-btn" onclick="triggerBgUpload()">
            <i class="fas fa-cloud-upload-alt"></i> Upload BG Image
          </button>
          <input type="file" id="cbBgFileInput" accept="image/*" style="display:none" onchange="uploadBgImageFile(this)">

          <label>Border Color</label>
          <input type="color" id="sideBorderColor" value="#c8a951" onchange="updateCanvasBorder()">
          <label>Border Width (px)</label>
          <input type="number" id="sideBorderWidth" value="8" min="0" max="40" onchange="updateCanvasBorder()">
          <label>Border Style</label>
          <select id="sideBorderStyle" onchange="updateCanvasBorder()">
            <option value="solid">Solid</option>
            <option value="double">Double</option>
            <option value="dashed">Dashed</option>
            <option value="dotted">Dotted</option>
            <option value="groove">Groove</option>
            <option value="ridge">Ridge</option>
            <option value="inset">Inset</option>
            <option value="outset">Outset</option>
          </select>
        </div>
      </div>

      <!-- ⑤ Shortcodes Reference (collapsible, default closed) -->
      <div class="cb-side-section">
        <div class="cb-side-title collapsed" onclick="toggleSection(this)">
          <i class="fas fa-code sec-icon"></i>Shortcodes Reference
          <i class="fas fa-chevron-down sec-chevron"></i>
        </div>
        <div class="cb-side-section-body collapsed">
          <p style="font-size:11px;color:#64748b;margin:0 0 8px">Use these codes in <em>Text</em> elements to insert live data:</p>
          <table style="width:100%;font-size:11px;border-collapse:collapse">
            <tr style="background:#f1f5f9"><th style="padding:3px 5px;text-align:left">Code</th><th style="padding:3px 5px;text-align:left">Value</th></tr>
            <tr><td style="padding:3px 5px;font-family:monospace;color:#0f766e">{student_name}</td><td style="padding:3px 5px;color:#475569">Student full name</td></tr>
            <tr style="background:#f8fafc"><td style="padding:3px 5px;font-family:monospace;color:#0f766e">{course_title}</td><td style="padding:3px 5px;color:#475569">Course / trade title</td></tr>
            <tr><td style="padding:3px 5px;font-family:monospace;color:#0f766e">{cert_number}</td><td style="padding:3px 5px;color:#475569">Certificate number</td></tr>
            <tr style="background:#f8fafc"><td style="padding:3px 5px;font-family:monospace;color:#0f766e">{issued_date}</td><td style="padding:3px 5px;color:#475569">Issue date</td></tr>
            <tr><td style="padding:3px 5px;font-family:monospace;color:#0f766e">{valid_until}</td><td style="padding:3px 5px;color:#475569">Expiry date</td></tr>
            <tr style="background:#f8fafc"><td style="padding:3px 5px;font-family:monospace;color:#0f766e">{father_name}</td><td style="padding:3px 5px;color:#475569">Father's name (trade)</td></tr>
            <tr><td style="padding:3px 5px;font-family:monospace;color:#0f766e">{reg_no}</td><td style="padding:3px 5px;color:#475569">Registration number</td></tr>
            <tr style="background:#f8fafc"><td style="padding:3px 5px;font-family:monospace;color:#0f766e">{duration}</td><td style="padding:3px 5px;color:#475569">Course duration</td></tr>
            <tr><td style="padding:3px 5px;font-family:monospace;color:#0f766e">{site_name}</td><td style="padding:3px 5px;color:#475569">Academy name</td></tr>
          </table>
        </div>
      </div>

      <!-- ⑥ Quick Templates (collapsible, default open) -->
      <div class="cb-side-section">
        <div class="cb-side-title" onclick="toggleSection(this)">
          <i class="fas fa-magic sec-icon"></i>Quick Templates
          <i class="fas fa-chevron-down sec-chevron"></i>
        </div>
        <div class="cb-side-section-body">
          <button class="cb-side-btn" style="background:#0f766e;color:#fff" onclick="loadTemplate('default')">
            <i class="fas fa-certificate me-1"></i>Classic Gold
          </button>
          <button class="cb-side-btn" style="background:#1e3a8a;color:#fff" onclick="loadTemplate('academic')">
            <i class="fas fa-graduation-cap me-1"></i>Academic Blue
          </button>
          <button class="cb-side-btn" style="background:#374151;color:#fff" onclick="loadTemplate('minimal')">
            <i class="fas fa-align-center me-1"></i>Modern Minimal
          </button>
        </div>
      </div>

    </div>
  </div>

</div>

<!-- interact.js for drag + resize -->
<script src="https://cdn.jsdelivr.net/npm/interactjs@1.10.27/dist/interact.min.js"></script>
<script>
const CSRF_TOKEN = <?php echo json_encode($csrfToken); ?>;
const DEFAULT_LOGO = <?php echo json_encode($defaultLogoUrl); ?>;
const DEFAULT_SIG  = <?php echo json_encode($defaultSigUrl); ?>;
const VERIFY_BASE  = <?php echo json_encode(getBaseUrl() . '/verify-certificate?number=CERT_NO'); ?>;
const canvas = document.getElementById('cbCanvas');
const canvasTransform = document.getElementById('cbCanvasTransform');
let selectedEl = null;
let savedSelection = null;      // saved text range for partial formatting
let selectionBelongsTo = null;  // the cb-el-span the range lives in
let elCounter = 0;
let _buildingBatch = false; // suppress per-element history during batch add

/* ================= ZOOM ================= */
let cbZoom = 1.0;
const CB_ZOOM_MIN = 0.25;
const CB_ZOOM_MAX = 2.0;

function setZoom(z) {
  cbZoom = Math.min(CB_ZOOM_MAX, Math.max(CB_ZOOM_MIN, Math.round(z * 10) / 10));
  canvasTransform.style.transform = `scale(${cbZoom})`;
  canvasTransform.style.transformOrigin = 'top center';
  // Adjust wrapper height so scrollbar tracks the scaled canvas
  canvasTransform.style.marginBottom = (794 * cbZoom - 794) + 'px';
  document.getElementById('cbZoomPct').textContent = Math.round(cbZoom * 100) + '%';
}

function fitZoom() {
  const scroll = document.getElementById('cbCanvasScroll');
  const availW = scroll.clientWidth  - 60;
  const availH = scroll.clientHeight - 60;
  const zW = availW / 1123;
  const zH = availH / 794;
  setZoom(Math.min(zW, zH));
}

// Ctrl+scroll to zoom
document.addEventListener('wheel', (e) => {
  if (!e.ctrlKey) return;
  e.preventDefault();
  const delta = e.deltaY > 0 ? -0.1 : 0.1;
  setZoom(cbZoom + delta);
}, { passive: false });

/* ================= UNDO / REDO ================= */
/*
 * Post-mutation snapshot model:
 *   cbHistory[idx] = committed canvas state AFTER each action.
 *   Undo: restore cbHistory[idx-1] then idx--.
 *   Redo: restore cbHistory[idx+1] then idx++.
 *   commitState() is called AFTER every mutation.
 *   _historyLocked=true while restoring so re-entrant mutations are suppressed.
 */
let cbHistory = [];
let cbHistoryIdx = -1;
let _historyLocked = false;
let _commitTimer = null;
const MAX_HISTORY = 50;

function commitState() {
  if (_historyLocked) return;
  const snapshot = JSON.stringify(getDesignJSON());
  /* Drop any future (redo) branch */
  if (cbHistoryIdx < cbHistory.length - 1) {
    cbHistory = cbHistory.slice(0, cbHistoryIdx + 1);
  }
  cbHistory.push(snapshot);
  if (cbHistory.length > MAX_HISTORY) cbHistory.shift();
  else cbHistoryIdx++;
  updateUndoRedoBtns();
}

function commitStateDebounced(ms) {
  clearTimeout(_commitTimer);
  _commitTimer = setTimeout(commitState, ms || 600);
}

function undo() {
  if (cbHistoryIdx <= 0) return;
  cbHistoryIdx--;
  _restoreHistory();
}

function redo() {
  if (cbHistoryIdx >= cbHistory.length - 1) return;
  cbHistoryIdx++;
  _restoreHistory();
}

function _restoreHistory() {
  const snapshot = cbHistory[cbHistoryIdx];
  if (!snapshot) return;
  _historyLocked = true;
  _applyDesignInternal(JSON.parse(snapshot));
  _historyLocked = false;
  updateUndoRedoBtns();
}

function updateUndoRedoBtns() {
  document.getElementById('btnUndo').disabled = cbHistoryIdx <= 0;
  document.getElementById('btnRedo').disabled = cbHistoryIdx >= cbHistory.length - 1;
}

/* keyboard shortcuts */
document.addEventListener('keydown', (e) => {
  const tag = document.activeElement?.tagName?.toLowerCase();
  if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
  if (document.activeElement?.isContentEditable) return;
  if ((e.ctrlKey || e.metaKey) && e.key === 'z' && !e.shiftKey) { e.preventDefault(); undo(); return; }
  if ((e.ctrlKey || e.metaKey) && (e.key === 'y' || (e.key === 'z' && e.shiftKey))) { e.preventDefault(); redo(); return; }
  if (e.key === 'Delete' && selectedEl) { e.preventDefault(); deleteSelected(); return; }
  if (!selectedEl) return;
  let dx = 0, dy = 0;
  if (e.key === 'ArrowLeft')  { dx = e.shiftKey ? -10 : -1; }
  if (e.key === 'ArrowRight') { dx = e.shiftKey ?  10 :  1; }
  if (e.key === 'ArrowUp')    { dy = e.shiftKey ? -10 : -1; }
  if (e.key === 'ArrowDown')  { dy = e.shiftKey ?  10 :  1; }
  if (dx || dy) {
    e.preventDefault();
    const x = Math.max(0, (parseFloat(selectedEl.style.left) || 0) + dx);
    const y = Math.max(0, (parseFloat(selectedEl.style.top)  || 0) + dy);
    selectedEl.style.left = x + 'px';
    selectedEl.style.top  = y + 'px';
    document.getElementById('sideElX').value = Math.round(x);
    document.getElementById('sideElY').value = Math.round(y);
    commitStateDebounced(600);
  }
});

/* ================= ELEMENT DEFAULTS ================= */
const EL_DEFAULTS = {
  text:         { w:300, h:50,  label:'Text Block',       icon:'fa-font' },
  student_name: { w:500, h:60,  label:'Student Name',     icon:'fa-user' },
  course_title: { w:500, h:50,  label:'Course Title',     icon:'fa-book' },
  cert_number:  { w:300, h:36,  label:'Certificate No',   icon:'fa-hashtag' },
  issued_date:  { w:200, h:34,  label:'Issue Date',       icon:'fa-calendar' },
  valid_until:  { w:220, h:34,  label:'Valid Until',      icon:'fa-clock' },
  father_name:  { w:340, h:34,  label:'Father Name',      icon:'fa-user-friends' },
  reg_no:       { w:240, h:34,  label:'Reg. No',          icon:'fa-id-badge' },
  duration:     { w:200, h:34,  label:'Duration',         icon:'fa-hourglass-half' },
  logo:         { w:120, h:120, label:'Logo',             icon:'fa-image' },
  signature:    { w:160, h:70,  label:'Signature',        icon:'fa-signature' },
  divider:      { w:860, h:4,   label:'Divider Line',     icon:'fa-minus' },
  info_table:      { w:860, h:80,  label:'Info Table',        icon:'fa-table' },
  cert_no_box:     { w:180, h:56,  label:'Cert No Box',      icon:'fa-hashtag' },
  issue_date_box:  { w:180, h:56,  label:'Date Box',         icon:'fa-calendar-alt' },
  valid_until_box: { w:180, h:56,  label:'Valid Until Box',  icon:'fa-clock' },
  duration_box:    { w:180, h:56,  label:'Duration Box',     icon:'fa-hourglass-half' },
  qr:           { w:100, h:100, label:'QR Code',          icon:'fa-qrcode' },
};

const EL_STYLE_DEFAULTS = {
  text:         { fontFamily:"'Poppins',sans-serif", fontSize:'15px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#1e293b', backgroundColor:'transparent', textAlign:'left' },
  student_name: { fontFamily:"'Cinzel',serif",       fontSize:'32px', fontWeight:'bold',   fontStyle:'normal', textDecoration:'none', color:'#b91c1c', backgroundColor:'transparent', textAlign:'center' },
  course_title: { fontFamily:"'Poppins',sans-serif", fontSize:'18px', fontWeight:'600',    fontStyle:'normal', textDecoration:'none', color:'#1e40af', backgroundColor:'transparent', textAlign:'center' },
  cert_number:  { fontFamily:"'Poppins',sans-serif", fontSize:'13px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#475569', backgroundColor:'transparent', textAlign:'right' },
  issued_date:  { fontFamily:"'Poppins',sans-serif", fontSize:'13px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#334155', backgroundColor:'transparent', textAlign:'center' },
  valid_until:  { fontFamily:"'Poppins',sans-serif", fontSize:'13px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#334155', backgroundColor:'transparent', textAlign:'center' },
  father_name:  { fontFamily:"'Poppins',sans-serif", fontSize:'13px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#334155', backgroundColor:'transparent', textAlign:'left' },
  reg_no:       { fontFamily:"'Poppins',sans-serif", fontSize:'13px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#475569', backgroundColor:'transparent', textAlign:'left' },
  duration:     { fontFamily:"'Poppins',sans-serif", fontSize:'13px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#334155', backgroundColor:'transparent', textAlign:'center' },
  logo:         { fontFamily:"'Poppins',sans-serif", fontSize:'14px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#000', backgroundColor:'transparent', textAlign:'center' },
  signature:    { fontFamily:"'Poppins',sans-serif", fontSize:'14px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#000', backgroundColor:'transparent', textAlign:'center' },
  divider:      { fontFamily:"'Poppins',sans-serif", fontSize:'14px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#c8a951', backgroundColor:'transparent', textAlign:'left' },
  info_table:      { fontFamily:"'Poppins',sans-serif", fontSize:'12px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#334155', backgroundColor:'transparent', textAlign:'center' },
  cert_no_box:     { fontFamily:"'Poppins',sans-serif", fontSize:'12px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#334155', backgroundColor:'transparent', textAlign:'center' },
  issue_date_box:  { fontFamily:"'Poppins',sans-serif", fontSize:'12px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#334155', backgroundColor:'transparent', textAlign:'center' },
  valid_until_box: { fontFamily:"'Poppins',sans-serif", fontSize:'12px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#334155', backgroundColor:'transparent', textAlign:'center' },
  duration_box:    { fontFamily:"'Poppins',sans-serif", fontSize:'12px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#334155', backgroundColor:'transparent', textAlign:'center' },
  qr:           { fontFamily:"'Poppins',sans-serif", fontSize:'12px', fontWeight:'normal', fontStyle:'normal', textDecoration:'none', color:'#000', backgroundColor:'transparent', textAlign:'center' },
};

function getPlaceholderContent(type) {
  const map = {
    student_name: 'Mr./Ms. Student Name',
    course_title: 'Course Title',
    cert_number:  'CERT-000001',
    issued_date:  '01 Jan 2026',
    valid_until:  '01 Jan 2029',
    father_name:  'S/O: Father Name',
    reg_no:       'Reg. No: REG-000001',
    duration:     'Duration: 3 Months',
    text:         'Double-click to edit text',
  };
  return map[type] || '';
}

/* ================= ADD ELEMENT ================= */
function addElement(type, cfg={}) {
  elCounter++;
  const id = cfg.id || ('el_' + Date.now() + '_' + elCounter);
  const def = EL_DEFAULTS[type] || {w:200, h:50};
  const styleD = EL_STYLE_DEFAULTS[type] || EL_STYLE_DEFAULTS.text;

  const x  = cfg.x  ?? Math.round((1123 - def.w) / 2);
  const y  = cfg.y  ?? Math.round((794  - def.h) / 2);
  const w  = cfg.w  ?? def.w;
  const h  = cfg.h  ?? def.h;
  const st = Object.assign({}, styleD, cfg.style || {});
  const opacity = cfg.opacity ?? 1;
  const content = cfg.content ?? getPlaceholderContent(type);
  const imgSrc  = cfg.src ?? (type === 'logo' ? DEFAULT_LOGO : type === 'signature' ? DEFAULT_SIG : '');
  const zIndex  = cfg.zIndex ?? 2;

  const el = document.createElement('div');
  el.className = 'cb-el';
  el.dataset.id = id;
  el.dataset.type = type;
  el.dataset.content = content;
  el.dataset.src = imgSrc;
  el.style.cssText = `
    left:${x}px; top:${y}px; width:${w}px; height:${h}px;
    font-family:${st.fontFamily}; font-size:${st.fontSize};
    font-weight:${st.fontWeight}; font-style:${st.fontStyle};
    text-decoration:${st.textDecoration}; color:${st.color};
    background-color:${st.backgroundColor}; text-align:${st.textAlign};
    opacity:${opacity}; z-index:${zIndex};
  `;

  el.innerHTML = buildElInner(type, content, imgSrc, st);

  el.addEventListener('click', (e) => { e.stopPropagation(); selectEl(el); });
  el.addEventListener('dblclick', (e) => { e.stopPropagation(); startEdit(el); });

  canvas.appendChild(el);
  makeDraggable(el);
  makeResizable(el);
  selectEl(el);
  if (!_buildingBatch && !_historyLocked) commitState();
  return el;
}

function buildElInner(type, content, src, st) {
  if (type === 'logo' || type === 'signature') {
    if (src) return `<div class="cb-el-inner"><img src="${src}" class="cb-el-img" draggable="false"></div>`;
    return `<div class="cb-el-inner" style="display:flex;align-items:center;justify-content:center;background:#e2e8f0;color:#94a3b8;font-size:11px;height:100%">${EL_DEFAULTS[type]?.label || 'Image'}</div>`;
  }
  if (type === 'qr') {
    return `<div class="cb-el-inner"><img src="/api/qr-proxy?data=${encodeURIComponent(VERIFY_BASE)}&size=200" class="cb-el-qr" draggable="false"></div>`;
  }
  if (type === 'divider') {
    const color = (st && st.color) ? st.color : '#c8a951';
    return `<div class="cb-el-inner" style="display:flex;align-items:center;height:100%"><hr class="cb-el-divider" style="border-top-color:${color}"></div>`;
  }
  if (type === 'info_table') {
    const fc = (st && st.color) ? st.color : '#334155';
    const ff = (st && st.fontFamily) ? st.fontFamily : "'Poppins',sans-serif";
    const fs = (st && st.fontSize) ? st.fontSize : '12px';
    return `<div class="cb-el-inner" style="width:100%;height:100%;display:flex;align-items:center">
      <table style="width:100%;border-collapse:collapse;font-family:${ff};font-size:${fs};color:${fc}">
        <tr>
          <td style="padding:4px 8px;border:1px solid #c8a951;text-align:center">
            <div style="font-size:10px;opacity:.65;text-transform:uppercase;letter-spacing:1px">Cert No</div>
            <div style="font-weight:600">{cert_number}</div>
          </td>
          <td style="padding:4px 8px;border:1px solid #c8a951;text-align:center">
            <div style="font-size:10px;opacity:.65;text-transform:uppercase;letter-spacing:1px">Issue Date</div>
            <div style="font-weight:600">{issued_date}</div>
          </td>
          <td style="padding:4px 8px;border:1px solid #c8a951;text-align:center">
            <div style="font-size:10px;opacity:.65;text-transform:uppercase;letter-spacing:1px">Valid Until</div>
            <div style="font-weight:600">{valid_until}</div>
          </td>
          <td style="padding:4px 8px;border:1px solid #c8a951;text-align:center">
            <div style="font-size:10px;opacity:.65;text-transform:uppercase;letter-spacing:1px">Duration</div>
            <div style="font-weight:600">{duration}</div>
          </td>
        </tr>
      </table>
    </div>`;
  }
  /* Individual info boxes — one field per element */
  const BOX_META = {
    cert_no_box:     { label: 'CERT NO',     value: '{cert_number}' },
    issue_date_box:  { label: 'ISSUE DATE',  value: '{issued_date}' },
    valid_until_box: { label: 'VALID UNTIL', value: '{valid_until}' },
    duration_box:    { label: 'DURATION',    value: '{duration}'    },
  };
  if (BOX_META[type]) {
    const fc = (st && st.color)      ? st.color      : '#334155';
    const ff = (st && st.fontFamily) ? st.fontFamily : "'Poppins',sans-serif";
    const fs = (st && st.fontSize)   ? st.fontSize   : '12px';
    const meta = BOX_META[type];
    return `<div class="cb-el-inner" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center">
      <div style="border:1px solid #c8a951;text-align:center;padding:6px 10px;width:100%;height:100%;display:flex;flex-direction:column;justify-content:center;box-sizing:border-box;font-family:${ff};font-size:${fs};color:${fc}">
        <div style="font-size:10px;opacity:.65;text-transform:uppercase;letter-spacing:1px;font-weight:600">${meta.label}</div>
        <div style="font-weight:600;margin-top:3px">${meta.value}</div>
      </div>
    </div>`;
  }
  return `<div class="cb-el-inner cb-el-text"><span contenteditable="false" class="cb-el-span">${content}</span></div>`;
}

function escHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

/* ================= SELECT ELEMENT ================= */
function selectEl(el) {
  if (selectedEl && selectedEl !== el) {
    savedSelection = null;
    selectionBelongsTo = null;
  }
  if (selectedEl) selectedEl.classList.remove('selected');
  selectedEl = el;
  el.classList.add('selected');
  document.getElementById('cbFormatBar').classList.remove('hidden');

  const type = el.dataset.type;

  // Reflect current styles in toolbar
  const cs = window.getComputedStyle(el);
  const ff = el.style.fontFamily || cs.fontFamily;
  const fmtFont = document.getElementById('fmtFont');
  for (let i = 0; i < fmtFont.options.length; i++) {
    if (ff.includes(fmtFont.options[i].value.replace(/'/g,''))) { fmtFont.selectedIndex = i; break; }
  }
  const fs = el.style.fontSize;
  document.getElementById('fmtSize').value = parseInt(fs) || 16;
  document.getElementById('fmtBold').classList.toggle('active', el.style.fontWeight === 'bold');
  document.getElementById('fmtItalic').classList.toggle('active', el.style.fontStyle === 'italic');
  document.getElementById('fmtUnder').classList.toggle('active', el.style.textDecoration === 'underline');
  document.getElementById('fmtColor').value = rgbToHex(el.style.color || '#000000');
  const bg = el.style.backgroundColor;
  document.getElementById('fmtBg').value = (bg && bg !== 'transparent' && bg !== '') ? rgbToHex(bg) : '#ffffff';

  // Side panel element props
  document.getElementById('sideElProps').classList.add('visible');
  document.getElementById('sideElOpacity').value = Math.round((parseFloat(el.style.opacity) || 1) * 100);
  document.getElementById('sideElX').value = parseInt(el.style.left) || 0;
  document.getElementById('sideElY').value = parseInt(el.style.top) || 0;
  document.getElementById('sideElW').value = parseInt(el.style.width) || 0;
  document.getElementById('sideElH').value = parseInt(el.style.height) || 0;

  const isText = !['logo','signature','qr','divider','info_table','cert_no_box','issue_date_box','valid_until_box','duration_box'].includes(type);
  const isImg  = ['logo','signature'].includes(type);
  document.getElementById('sideElTextProp').style.display = isText ? 'block' : 'none';
  document.getElementById('sideElImgProp').style.display  = isImg  ? 'block' : 'none';
  if (isText) {
    const span = el.querySelector('.cb-el-span');
    document.getElementById('sideElText').value = span ? span.innerText : (el.dataset.content || '');
  }
  if (isImg)  document.getElementById('sideElImg').value  = el.dataset.src || '';
}

function canvasClick(e) {
  if (e.target === canvas) {
    if (selectedEl) selectedEl.classList.remove('selected');
    selectedEl = null;
    savedSelection = null;
    selectionBelongsTo = null;
    document.getElementById('cbFormatBar').classList.add('hidden');
    document.getElementById('sideElProps').classList.remove('visible');
  }
}

/* ================= INLINE TEXT EDIT ================= */
function startEdit(el) {
  const type = el.dataset.type;
  if (['logo','signature','qr','divider'].includes(type)) return;
  el.dataset.editing = '1';
  const span = el.querySelector('.cb-el-span');
  if (!span) return;
  span.contentEditable = 'true';
  span.style.pointerEvents = 'all';
  span.focus();
  const range = document.createRange();
  range.selectNodeContents(span);
  const sel = window.getSelection();
  sel.removeAllRanges();
  sel.addRange(range);

  function finish() {
    span.contentEditable = 'false';
    span.style.pointerEvents = '';
    el.dataset.editing = '0';
    el.dataset.content = span.innerHTML;
    document.getElementById('sideElText').value = span.innerText;
    span.removeEventListener('blur', finish);
    commitState();
  }
  span.addEventListener('blur', finish);
}

/* ================= SELECTION TRACKING ================= */
document.addEventListener('selectionchange', function () {
  const sel = window.getSelection();
  if (!sel || sel.isCollapsed || sel.rangeCount === 0) return;
  let node = sel.anchorNode;
  if (!node) return;
  let n = (node.nodeType === Node.TEXT_NODE) ? node.parentElement : node;
  while (n) {
    if (n.classList && n.classList.contains('cb-el-span')) {
      if (n.contentEditable === 'true') {
        savedSelection = sel.getRangeAt(0).cloneRange();
        selectionBelongsTo = n;
      }
      break;
    }
    n = n.parentElement;
  }
});

/* Wrap selected text in a <span> with a given style property */
function wrapSelectionWithStyle(prop, val) {
  const sel = window.getSelection();
  if (!sel || sel.rangeCount === 0 || sel.isCollapsed) return;
  const range = sel.getRangeAt(0);
  const wrapSpan = document.createElement('span');
  wrapSpan.style[prop] = val;
  try {
    const fragment = range.extractContents();
    wrapSpan.appendChild(fragment);
    range.insertNode(wrapSpan);
    const newRange = document.createRange();
    newRange.selectNodeContents(wrapSpan);
    sel.removeAllRanges();
    sel.addRange(newRange);
    savedSelection = newRange.cloneRange();
  } catch (e) { /* cross-element selection — skip */ }
}

/* Apply a format property to savedSelection inside its span */
function applyFmtToSavedSelection(prop, val) {
  if (!savedSelection || !selectionBelongsTo) return false;
  const span = selectionBelongsTo;
  const el = span.closest('.cb-el');
  if (!el) return false;

  const wasEditable = span.contentEditable === 'true';
  span.contentEditable = 'true';
  span.focus();

  const sel = window.getSelection();
  sel.removeAllRanges();
  try { sel.addRange(savedSelection.cloneRange()); } catch (e) { span.contentEditable = wasEditable ? 'true' : 'false'; return false; }

  if (prop === 'color') {
    document.execCommand('foreColor', false, val);
  } else if (prop === 'backgroundColor') {
    document.execCommand('backColor', false, val);
  } else {
    wrapSelectionWithStyle(prop, val);
  }

  el.dataset.content = span.innerHTML;
  document.getElementById('sideElText').value = span.innerText;
  if (!wasEditable) {
    sel.removeAllRanges();
    span.contentEditable = 'false';
  }
  return true;
}

/* ================= FORMAT APPLY ================= */
function applyFmt(prop, val) {
  if (!selectedEl) return;

  // If a text selection exists inside a span, apply to selection only
  if (savedSelection && selectionBelongsTo && !savedSelection.collapsed) {
    if (applyFmtToSavedSelection(prop, val)) {
      commitStateDebounced();
      return;
    }
  }

  // Fallback: apply to whole element
  selectedEl.style[prop] = val;
  const type = selectedEl.dataset.type;
  if (type === 'divider' && prop === 'color') {
    const hr = selectedEl.querySelector('.cb-el-divider');
    if (hr) hr.style.borderTopColor = val;
  }
  commitStateDebounced();
}

function toggleFmt(prop, on, off) {
  if (!selectedEl) return;

  // If a text selection exists inside a span, apply execCommand to selection only
  if (savedSelection && selectionBelongsTo && !savedSelection.collapsed) {
    const span = selectionBelongsTo;
    const el = span.closest('.cb-el');
    if (el) {
      const wasEditable = span.contentEditable === 'true';
      span.contentEditable = 'true';
      span.focus();
      const sel = window.getSelection();
      sel.removeAllRanges();
      try { sel.addRange(savedSelection.cloneRange()); } catch (e) {}
      if (prop === 'fontWeight')      document.execCommand('bold');
      else if (prop === 'fontStyle')  document.execCommand('italic');
      else if (prop === 'textDecoration') document.execCommand('underline');
      el.dataset.content = span.innerHTML;
      document.getElementById('sideElText').value = span.innerText;
      if (!wasEditable) { sel.removeAllRanges(); span.contentEditable = 'false'; }
      commitStateDebounced();
      return;
    }
  }

  // Fallback: apply to whole element
  const cur = selectedEl.style[prop];
  const btn = {
    fontWeight: 'fmtBold', fontStyle: 'fmtItalic', textDecoration: 'fmtUnder'
  }[prop];
  if (cur === on) {
    selectedEl.style[prop] = off;
    if (btn) document.getElementById(btn).classList.remove('active');
  } else {
    selectedEl.style[prop] = on;
    if (btn) document.getElementById(btn).classList.add('active');
  }
  commitStateDebounced();
}

function changeLayer(dir) {
  if (!selectedEl) return;
  let z = parseInt(selectedEl.style.zIndex) || 2;
  z = Math.max(1, z + dir);
  selectedEl.style.zIndex = z;
  commitState();
}

function deleteSelected() {
  if (!selectedEl) return;
  if (!confirm('Delete this element?')) return;
  selectedEl.remove();
  selectedEl = null;
  document.getElementById('cbFormatBar').classList.add('hidden');
  document.getElementById('sideElProps').classList.remove('visible');
  commitState();
}

/* ================= SIDE PANEL UPDATES ================= */
function updateCanvasBg() {
  const color = document.getElementById('sideBgColor').value;
  const img   = document.getElementById('sideBgImage').value.trim();
  canvas.style.backgroundColor = color;
  const old = canvas.querySelector('.canvas-bg-img');
  if (old) old.remove();
  if (img) {
    const imgEl = document.createElement('img');
    imgEl.className = 'canvas-bg-img';
    imgEl.src = img;
    imgEl.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;object-fit:cover;pointer-events:none;z-index:0;';
    canvas.prepend(imgEl);
  }
  commitStateDebounced();
}

function updateCanvasBorder() {
  const color = document.getElementById('sideBorderColor').value;
  const width = document.getElementById('sideBorderWidth').value;
  const style = document.getElementById('sideBorderStyle').value;
  canvas.style.border = `${width}px ${style} ${color}`;
  commitStateDebounced();
}

function updateElText() {
  if (!selectedEl) return;
  const text = document.getElementById('sideElText').value;
  const escaped = escHtml(text);
  selectedEl.dataset.content = escaped;
  const span = selectedEl.querySelector('.cb-el-span');
  if (span) span.innerHTML = escaped;
  savedSelection = null;
  selectionBelongsTo = null;
  commitStateDebounced();
}

function updateElImg() {
  if (!selectedEl) return;
  const src = document.getElementById('sideElImg').value;
  selectedEl.dataset.src = src;
  const img = selectedEl.querySelector('img');
  if (img) img.src = src;
  commitStateDebounced();
}

function updateElOpacity() {
  if (!selectedEl) return;
  const val = document.getElementById('sideElOpacity').value;
  selectedEl.style.opacity = (parseInt(val) / 100).toString();
  commitStateDebounced();
}

function updateElPos() {
  if (!selectedEl) return;
  selectedEl.style.left = document.getElementById('sideElX').value + 'px';
  selectedEl.style.top  = document.getElementById('sideElY').value + 'px';
  commitStateDebounced();
}

function updateElSize() {
  if (!selectedEl) return;
  selectedEl.style.width  = document.getElementById('sideElW').value + 'px';
  selectedEl.style.height = document.getElementById('sideElH').value + 'px';
  commitStateDebounced();
}

/* ================= DRAG & RESIZE (interact.js) ================= */
function makeDraggable(el) {
  interact(el).draggable({
    listeners: {
      move(e) {
        if (el.dataset.editing === '1') return;
        const z = cbZoom || 1;
        let x = (parseFloat(el.style.left) || 0) + e.dx / z;
        let y = (parseFloat(el.style.top)  || 0) + e.dy / z;
        x = Math.max(0, Math.min(1123 - (parseInt(el.style.width) || 100), x));
        y = Math.max(0, Math.min(794  - (parseInt(el.style.height) || 30), y));
        el.style.left = x + 'px';
        el.style.top  = y + 'px';
        if (el === selectedEl) {
          document.getElementById('sideElX').value = Math.round(x);
          document.getElementById('sideElY').value = Math.round(y);
        }
      },
      end() { commitState(); }
    },
    modifiers: [
      interact.modifiers.restrictRect({ restriction: '#cbCanvas', elementRect: {top:0,left:0,bottom:1,right:1} })
    ]
  });
}

function makeResizable(el) {
  interact(el).resizable({
    edges: { right: true, bottom: true, bottomRight: true },
    listeners: {
      move(e) {
        const z = cbZoom || 1;
        const w = e.rect.width  / z;
        const h = e.rect.height / z;
        el.style.width  = w + 'px';
        el.style.height = h + 'px';
        if (el === selectedEl) {
          document.getElementById('sideElW').value = Math.round(w);
          document.getElementById('sideElH').value = Math.round(h);
        }
      },
      end() { commitState(); }
    },
    modifiers: [
      interact.modifiers.restrictSize({ min: { width: 20, height: 4 } })
    ]
  });
}

/* ================= SAVE DESIGN ================= */
function getDesignJSON() {
  const bw = parseInt(canvas.style.borderWidth) || 8;
  const bc = canvas.style.borderColor || '#c8a951';
  const bg = canvas.style.backgroundColor || '#ffffff';
  const bgImg = document.getElementById('sideBgImage').value.trim();
  const bgImgEl = canvas.querySelector('.canvas-bg-img');

  const bs = document.getElementById('sideBorderStyle').value;
  const design = {
    canvas: {
      bgColor: bg,
      bgImage: bgImgEl ? bgImgEl.src : bgImg,
      borderColor: bc,
      borderWidth: bw,
      borderStyle: bs
    },
    elements: []
  };

  canvas.querySelectorAll('.cb-el').forEach(el => {
    const cs = el.style;
    design.elements.push({
      id:      el.dataset.id,
      type:    el.dataset.type,
      x:       parseInt(cs.left)   || 0,
      y:       parseInt(cs.top)    || 0,
      w:       parseInt(cs.width)  || 100,
      h:       parseInt(cs.height) || 40,
      content: el.dataset.content || '',
      src:     el.dataset.src || '',
      opacity: parseFloat(cs.opacity) || 1,
      zIndex:  parseInt(cs.zIndex) || 2,
      style: {
        fontFamily:      cs.fontFamily || "'Poppins',sans-serif",
        fontSize:        cs.fontSize   || '15px',
        fontWeight:      cs.fontWeight || 'normal',
        fontStyle:       cs.fontStyle  || 'normal',
        textDecoration:  cs.textDecoration || 'none',
        color:           cs.color || '#000000',
        backgroundColor: cs.backgroundColor || 'transparent',
        textAlign:       cs.textAlign || 'left',
      }
    });
  });
  return design;
}

function saveDesign() {
  const courseId = document.getElementById('sideCourseSel').value;
  if (!courseId) { alert('Please select a course or trade first!'); return; }

  const design = getDesignJSON();
  fetch('/api/cert-builder', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ course_id: courseId, design_json: design, csrf_token: CSRF_TOKEN })
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      if (typeof toastr !== 'undefined') toastr.success('Design saved successfully!');
      else alert('Design saved!');
    } else {
      if (typeof toastr !== 'undefined') toastr.error(data.message || 'Save failed');
      else alert('Error: ' + (data.message || 'Save failed'));
    }
  })
  .catch(e => {
    if (typeof toastr !== 'undefined') toastr.error('Network error');
    else alert('Network error');
  });
}

/* Auto-load when course/trade is selected from the dropdown */
function autoLoadDesign(courseId) {
  if (!courseId) return;
  fetch('/api/cert-builder?course_id=' + encodeURIComponent(courseId))
  .then(r => r.json())
  .then(data => {
    if (data.success && data.design) {
      _applyDesignInternal(data.design);
      cbHistory = [JSON.stringify(getDesignJSON())];
      cbHistoryIdx = 0;
      updateUndoRedoBtns();
      if (typeof toastr !== 'undefined') toastr.info('Saved design loaded.');
    } else {
      /* No saved design for this course — reset to default so the canvas
         always matches the selected course, never shows another course's design. */
      loadTemplate('default', true);
      cbHistory = [JSON.stringify(getDesignJSON())];
      cbHistoryIdx = 0;
      updateUndoRedoBtns();
      if (typeof toastr !== 'undefined') toastr.info('No saved design yet — showing default template.');
    }
  })
  .catch(() => { /* network error — silently ignore */ });
}

function loadDesign() {
  const courseId = document.getElementById('sideCourseSel').value;
  if (!courseId) { alert('Please select a course or trade first!'); return; }

  fetch('/api/cert-builder?course_id=' + encodeURIComponent(courseId))
  .then(r => r.json())
  .then(data => {
    if (data.success && data.design) {
      applyDesign(data.design);
      if (typeof toastr !== 'undefined') toastr.success('Design loaded!');
    } else {
      if (typeof toastr !== 'undefined') toastr.warning('No saved design for this course');
      else alert('No saved design found for this course.');
    }
  })
  .catch(e => {
    if (typeof toastr !== 'undefined') toastr.error('Network error');
  });
}

function _applyDesignInternal(design) {
  _buildingBatch = true;
  clearCanvas();

  const canvasD = design.canvas || {};
  document.getElementById('sideBgColor').value     = canvasD.bgColor     || '#ffffff';
  document.getElementById('sideBgImage').value     = canvasD.bgImage     || '';
  document.getElementById('sideBorderColor').value = canvasD.borderColor || '#c8a951';
  document.getElementById('sideBorderWidth').value = canvasD.borderWidth ?? 8;
  const bsEl = document.getElementById('sideBorderStyle');
  if (canvasD.borderStyle) bsEl.value = canvasD.borderStyle;

  canvas.style.backgroundColor = canvasD.bgColor || '#ffffff';
  canvas.style.border = `${canvasD.borderWidth ?? 8}px ${canvasD.borderStyle || 'solid'} ${canvasD.borderColor || '#c8a951'}`;
  const existBg = canvas.querySelector('.canvas-bg-img');
  if (existBg) existBg.remove();
  if (canvasD.bgImage) {
    const imgEl = document.createElement('img');
    imgEl.className = 'canvas-bg-img';
    imgEl.src = canvasD.bgImage;
    imgEl.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;object-fit:cover;pointer-events:none;z-index:0;';
    canvas.prepend(imgEl);
  }
  updateBgPreview(canvasD.bgImage || '');

  (design.elements || []).forEach(el => addElement(el.type, el));
  _buildingBatch = false;
}

function applyDesign(design) {
  _applyDesignInternal(design);
  commitState();
}

function clearCanvas() {
  canvas.querySelectorAll('.cb-el').forEach(el => el.remove());
  selectedEl = null;
  savedSelection = null;
  selectionBelongsTo = null;
  document.getElementById('cbFormatBar').classList.add('hidden');
  document.getElementById('sideElProps').classList.remove('visible');
}

function previewDesign() {
  const courseId = document.getElementById('sideCourseSel').value;
  if (!courseId) {
    if (typeof toastr !== 'undefined') toastr.warning('Please select a course or trade first.');
    else alert('Please select a course or trade first.');
    return;
  }
  // Open blank tab synchronously within the user gesture to avoid popup blockers.
  const previewTab = window.open('about:blank', '_blank');
  if (typeof toastr !== 'undefined') toastr.info('Saving design…');
  const design = getDesignJSON();
  const previewUrl = '/admin/cert-preview?course_id=' + encodeURIComponent(courseId);
  fetch('/api/cert-builder', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ course_id: courseId, design_json: design, csrf_token: CSRF_TOKEN })
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      if (previewTab && !previewTab.closed) {
        previewTab.location.href = previewUrl;
      } else {
        // Popup was blocked — fall back to same-tab navigation.
        window.location.href = previewUrl;
      }
    } else {
      if (previewTab && !previewTab.closed) previewTab.close();
      if (typeof toastr !== 'undefined') toastr.error(data.message || 'Save failed — preview cancelled.');
      else alert('Save failed: ' + (data.message || 'Unknown error'));
    }
  })
  .catch(() => {
    if (previewTab && !previewTab.closed) previewTab.close();
    if (typeof toastr !== 'undefined') toastr.error('Network error — preview cancelled.');
    else alert('Network error — could not save before preview.');
  });
}

/* ================= QUICK TEMPLATES ================= */
function loadTemplate(name, _silent=false) {
  if (!_silent && canvas.querySelectorAll('.cb-el').length > 0) {
    if (!confirm('This will replace the current canvas. Continue?')) return;
  }
  _buildingBatch = true;
  clearCanvas();

  if (name === 'default') {
    document.getElementById('sideBorderColor').value = '#c8a951';
    document.getElementById('sideBorderWidth').value = 8;
    document.getElementById('sideBgColor').value = '#ffffff';
    updateCanvasBorder(); updateCanvasBg();

    addElement('logo',         { x:40,  y:30,  w:90,  h:90,  src: DEFAULT_LOGO });
    addElement('text',         { x:140, y:25,  w:800, h:44,  content:'SafeCore Safety Academy',
      style: { fontFamily:"'Poppins',sans-serif", fontSize:'28px', fontWeight:'bold', color:'#1e3a5f', textAlign:'center' }});
    addElement('text',         { x:140, y:72,  w:800, h:26,  content:'Registered under Govt. of India Ministry of Corporate affairs',
      style: { fontSize:'11px', color:'#64748b', textAlign:'center' }});
    addElement('text',         { x:140, y:96,  w:800, h:22,  content:'An ISO 9001-2015 Certified Institute',
      style: { fontSize:'11px', color:'#64748b', textAlign:'center' }});

    addElement('divider',      { x:40,  y:140, w:1040, h:4,  style: { color:'#c8a951' }});

    addElement('text',         { x:40,  y:160, w:1040, h:50,  content:'CERTIFICATE OF COMPLETION',
      style: { fontFamily:"'Cinzel',serif", fontSize:'30px', fontWeight:'bold', color:'#1a237e', textAlign:'center' }});

    addElement('text',         { x:40,  y:230, w:1040, h:32,  content:'This is to certify that',
      style: { fontSize:'15px', color:'#334155', textAlign:'center' }});

    addElement('student_name', { x:40,  y:265, w:1040, h:60 });

    addElement('text',         { x:40,  y:335, w:1040, h:28,  content:'has successfully completed the course',
      style: { fontSize:'14px', color:'#334155', textAlign:'center' }});

    addElement('course_title', { x:40,  y:365, w:1040, h:48 });

    addElement('divider',      { x:40,  y:430, w:1040, h:2,  style: { color:'#e2e8f0' }});

    addElement('cert_number',  { x:40,  y:450, w:300, h:30,
      style: { fontSize:'12px', color:'#64748b', textAlign:'left' }});
    addElement('issued_date',  { x:420, y:450, w:260, h:30,
      style: { fontSize:'12px', color:'#64748b', textAlign:'center' }});
    addElement('valid_until',  { x:760, y:450, w:320, h:30,
      style: { fontSize:'12px', color:'#64748b', textAlign:'right' }});

    addElement('signature',    { x:80,  y:520, w:160, h:70,  src: DEFAULT_SIG });
    addElement('text',         { x:80,  y:593, w:160, h:20,  content:'________________________________',
      style: { fontSize:'12px', color:'#c8a951', textAlign:'center' }});
    addElement('text',         { x:80,  y:613, w:160, h:20,  content:'Director',
      style: { fontSize:'12px', color:'#334155', textAlign:'center' }});

    addElement('qr',           { x:490, y:510, w:100, h:100 });

    addElement('signature',    { x:840, y:520, w:160, h:70,  src: DEFAULT_SIG });
    addElement('text',         { x:840, y:593, w:160, h:20,  content:'________________________________',
      style: { fontSize:'12px', color:'#c8a951', textAlign:'center' }});
    addElement('text',         { x:840, y:613, w:160, h:20,  content:'Authorized Signatory',
      style: { fontSize:'12px', color:'#334155', textAlign:'center' }});

    addElement('text',         { x:40,  y:680, w:700, h:20,  content:'Mohanpur, Chauhan Tola, Padri Bazar, Gorakhpur- 273014, Uttar Pradesh',
      style: { fontSize:'11px', color:'#94a3b8', textAlign:'left' }});
    addElement('text',         { x:40,  y:700, w:700, h:20,  content:'www.safecoresafetyacademy.com',
      style: { fontSize:'11px', color:'#2563eb', textAlign:'left' }});

  } else if (name === 'academic') {
    document.getElementById('sideBorderColor').value = '#1a237e';
    document.getElementById('sideBorderWidth').value = 10;
    document.getElementById('sideBgColor').value = '#fffdf5';
    updateCanvasBorder(); updateCanvasBg();

    addElement('logo',         { x:40,  y:30,  w:90,  h:90,  src: DEFAULT_LOGO });
    addElement('text',         { x:150, y:30,  w:750, h:44,  content:'SafeCore Safety Academy',
      style: { fontFamily:"'Cinzel',serif", fontSize:'28px', fontWeight:'bold', color:'#1a237e', textAlign:'center' }});
    addElement('text',         { x:150, y:78,  w:750, h:22,  content:'An ISO 9001-2015 Certified Institute',
      style: { fontSize:'11px', color:'#7c3aed', textAlign:'center' }});
    addElement('text',         { x:920, y:25,  w:160, h:30,  content:'Reg. No – U85500UP2026PTC244653',
      style: { fontSize:'10px', color:'#94a3b8', textAlign:'right' }});

    addElement('divider',      { x:40,  y:140, w:1040, h:4, style: { color:'#1a237e' }});

    addElement('text',         { x:40,  y:160, w:1040, h:50,  content:'CERTIFICATE OF ACHIEVEMENT',
      style: { fontFamily:"'Cinzel',serif", fontSize:'30px', fontWeight:'bold', color:'#1a237e', textAlign:'center' }});

    addElement('text',         { x:40,  y:230, w:1040, h:30,  content:'This is to certify that',
      style: { fontSize:'15px', color:'#334155', textAlign:'center' }});

    addElement('student_name', { x:40,  y:265, w:1040, h:60 });

    addElement('text',         { x:40,  y:335, w:1040, h:28,  content:"has successfully completed the course and passed the final examination and has been awarded the degree of",
      style: { fontSize:'13px', color:'#334155', textAlign:'center' }});

    addElement('course_title', { x:40,  y:368, w:1040, h:48 });

    addElement('cert_number',  { x:40,  y:435, w:320, h:30,
      style: { fontSize:'12px', color:'#64748b', textAlign:'left' }});
    addElement('issued_date',  { x:410, y:435, w:260, h:30,
      style: { fontSize:'12px', color:'#64748b', textAlign:'center' }});

    addElement('signature',    { x:80,  y:520, w:160, h:70, src: DEFAULT_SIG });
    addElement('text',         { x:80,  y:593, w:160, h:22, content:'Director', style:{ fontSize:'12px', color:'#1a237e', textAlign:'center' }});

    addElement('qr',           { x:490, y:510, w:100, h:100 });

    addElement('signature',    { x:840, y:520, w:160, h:70, src: DEFAULT_SIG });
    addElement('text',         { x:840, y:593, w:160, h:22, content:'Authorized Signatory', style:{ fontSize:'12px', color:'#1a237e', textAlign:'center' }});

    addElement('text',         { x:40,  y:680, w:800, h:20, content:'Mohanpur, Chauhan Tola, Padri Bazar, Gorakhpur- 273014, Uttar Pradesh',
      style: { fontSize:'11px', color:'#94a3b8', textAlign:'left' }});

  } else if (name === 'minimal') {
    document.getElementById('sideBorderColor').value = '#e2e8f0';
    document.getElementById('sideBorderWidth').value = 2;
    document.getElementById('sideBgColor').value = '#ffffff';
    document.getElementById('sideBgImage').value = '';
    updateCanvasBorder(); updateCanvasBg();
    updateBgPreview('');

    addElement('logo',         { x:40,  y:28,  w:80,  h:80,  src: DEFAULT_LOGO });
    addElement('text',         { x:140, y:28,  w:900, h:46,  content:'SafeCore Safety Academy',
      style: { fontFamily:"'Poppins',sans-serif", fontSize:'26px', fontWeight:'700', color:'#0f172a', textAlign:'center' }});
    addElement('text',         { x:140, y:78,  w:900, h:20,  content:'An ISO 9001-2015 Certified Institute',
      style: { fontSize:'11px', color:'#94a3b8', textAlign:'center' }});

    addElement('divider',      { x:40,  y:128, w:1040, h:2,  style: { color:'#e2e8f0' }});

    addElement('text',         { x:40,  y:155, w:1040, h:44,  content:'CERTIFICATE OF COMPLETION',
      style: { fontFamily:"'Poppins',sans-serif", fontSize:'28px', fontWeight:'700', color:'#2563eb', textAlign:'center' }});

    addElement('text',         { x:40,  y:218, w:1040, h:26,  content:'This is to certify that',
      style: { fontSize:'14px', color:'#64748b', textAlign:'center' }});

    addElement('student_name', { x:40,  y:250, w:1040, h:60,
      style: { fontFamily:"'Poppins',sans-serif", fontSize:'34px', fontWeight:'700', color:'#0f172a', textAlign:'center', backgroundColor:'transparent' }});

    addElement('text',         { x:40,  y:320, w:1040, h:26,  content:'has successfully completed',
      style: { fontSize:'14px', color:'#64748b', textAlign:'center' }});

    addElement('course_title', { x:40,  y:352, w:1040, h:44,
      style: { fontFamily:"'Poppins',sans-serif", fontSize:'20px', fontWeight:'600', color:'#2563eb', textAlign:'center', backgroundColor:'transparent' }});

    addElement('divider',      { x:40,  y:416, w:1040, h:2,  style: { color:'#e2e8f0' }});

    addElement('cert_number',  { x:40,  y:438, w:340, h:28,
      style: { fontSize:'12px', color:'#94a3b8', textAlign:'left' }});
    addElement('issued_date',  { x:390, y:438, w:340, h:28,
      style: { fontSize:'12px', color:'#94a3b8', textAlign:'center' }});
    addElement('valid_until',  { x:730, y:438, w:350, h:28,
      style: { fontSize:'12px', color:'#94a3b8', textAlign:'right' }});

    addElement('signature',    { x:80,  y:520, w:160, h:70,  src: DEFAULT_SIG });
    addElement('text',         { x:80,  y:593, w:160, h:20,  content:'Director',
      style: { fontSize:'12px', color:'#475569', textAlign:'center' }});

    addElement('qr',           { x:490, y:508, w:100, h:100 });

    addElement('signature',    { x:840, y:520, w:160, h:70,  src: DEFAULT_SIG });
    addElement('text',         { x:840, y:593, w:160, h:20,  content:'Authorized Signatory',
      style: { fontSize:'12px', color:'#475569', textAlign:'center' }});

    addElement('divider',      { x:40,  y:656, w:1040, h:2,  style: { color:'#f1f5f9' }});
    addElement('text',         { x:40,  y:668, w:700,  h:20,  content:'Mohanpur, Chauhan Tola, Padri Bazar, Gorakhpur- 273014, Uttar Pradesh',
      style: { fontSize:'10px', color:'#cbd5e1', textAlign:'left' }});
    addElement('text',         { x:40,  y:688, w:700,  h:20,  content:'www.safecoresafetyacademy.com',
      style: { fontSize:'10px', color:'#93c5fd', textAlign:'left' }});
  }
  _buildingBatch = false;
  if (!_silent) commitState();
}

/* ================= HELPER ================= */
function rgbToHex(rgb) {
  if (!rgb || rgb === 'transparent') return '#ffffff';
  if (rgb.startsWith('#')) return rgb;
  const m = rgb.match(/\d+/g);
  if (!m || m.length < 3) return '#000000';
  return '#' + m.slice(0,3).map(n => parseInt(n).toString(16).padStart(2,'0')).join('');
}

/* ================= ACCORDION ================= */
function toggleSection(titleEl) {
  const body = titleEl.nextElementSibling;
  if (!body || !body.classList.contains('cb-side-section-body')) return;
  const collapsed = body.classList.toggle('collapsed');
  titleEl.classList.toggle('collapsed', collapsed);
}

/* ================= BACKGROUND IMAGE UPLOAD ================= */
function triggerBgUpload() {
  document.getElementById('cbBgFileInput').value = '';
  document.getElementById('cbBgFileInput').click();
}

function uploadBgImageFile(input) {
  const file = input.files[0];
  if (!file) return;
  if (file.size > 10 * 1024 * 1024) {
    if (typeof toastr !== 'undefined') toastr.error('File too large (max 10 MB)');
    return;
  }
  const fd = new FormData();
  fd.append('action', 'upload-image');
  fd.append('image', file);
  fd.append('csrf_token', <?php echo json_encode($csrfToken); ?>);

  if (typeof toastr !== 'undefined') toastr.info('Uploading background image…');
  fetch('/api/cert-builder', { method: 'POST', body: fd })
  .then(r => r.json())
  .then(d => {
    if (d.success && d.url) {
      document.getElementById('sideBgImage').value = d.url;
      updateCanvasBg();
      updateBgPreview(d.url);
      if (typeof toastr !== 'undefined') toastr.success('Background image set!');
    } else {
      if (typeof toastr !== 'undefined') toastr.error(d.message || 'Upload failed');
    }
  })
  .catch(() => {
    if (typeof toastr !== 'undefined') toastr.error('Network error during upload');
  });
}

function updateBgPreview(url) {
  const preview = document.getElementById('cbBgPreview');
  if (!preview) return;
  if (url) {
    preview.innerHTML = `<img src="${url}" alt="BG"><button class="cb-bg-clear-btn" onclick="clearBgImage()" title="Remove background">✕</button>`;
  } else {
    preview.innerHTML = '<span class="cb-bg-empty">No background image</span>';
  }
}

function clearBgImage() {
  document.getElementById('sideBgImage').value = '';
  updateCanvasBg();
  updateBgPreview('');
}

/* ================= IMAGE UPLOAD ================= */
function triggerImgUpload() {
  document.getElementById('cbImgFileInput').value = '';
  document.getElementById('cbImgFileInput').click();
}

function uploadImageFile(input) {
  const file = input.files[0];
  if (!file) return;
  const MAX_MB = 5;
  if (file.size > MAX_MB * 1024 * 1024) {
    if (typeof toastr !== 'undefined') toastr.error('File too large (max ' + MAX_MB + ' MB)');
    else alert('File too large (max ' + MAX_MB + ' MB)');
    return;
  }
  const fd = new FormData();
  fd.append('action', 'upload-image');
  fd.append('image', file);
  fd.append('csrf_token', <?php echo json_encode($csrfToken); ?>);

  fetch('/api/cert-builder', { method: 'POST', body: fd })
  .then(r => r.json())
  .then(d => {
    if (d.success && d.url) {
      const iw = 200, ih = 150;
      const cx = Math.round((1123 - iw) / 2);
      const cy = Math.round((794  - ih) / 2);
      addElement('logo', { x: cx, y: cy, w: iw, h: ih, src: d.url });
      if (typeof toastr !== 'undefined') toastr.success('Image uploaded and added to canvas');
    } else {
      if (typeof toastr !== 'undefined') toastr.error(d.message || 'Upload failed');
      else alert(d.message || 'Upload failed');
    }
  })
  .catch(() => {
    if (typeof toastr !== 'undefined') toastr.error('Network error during upload');
  });
}

/* ================= INIT ================= */
window.addEventListener('DOMContentLoaded', () => {
  /* Auto-fit zoom so the canvas fits the viewport on load. */
  setTimeout(fitZoom, 80);

  /* Load default template silently then seed history with the initial state (S0). */
  loadTemplate('default', true);
  cbHistory = [JSON.stringify(getDesignJSON())];
  cbHistoryIdx = 0;
  updateUndoRedoBtns();

  <?php if ($preselectedCourseId): ?>
  /* Auto-load saved design when arriving from assignments panel.
   * Reset history so S0 = the loaded design (no spurious undo back to default). */
  const preId = <?php echo json_encode($preselectedCourseId); ?>;
  if (preId) {
    fetch('/api/cert-builder?course_id=' + encodeURIComponent(preId))
    .then(r => r.json())
    .then(d => {
      if (d.success && d.design) {
        _applyDesignInternal(d.design);
        cbHistory = [JSON.stringify(getDesignJSON())];
        cbHistoryIdx = 0;
        updateUndoRedoBtns();
        if (typeof toastr !== 'undefined') toastr.info('Loaded saved design for course / trade');
      }
    });
  }
  <?php endif; ?>
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
?>
