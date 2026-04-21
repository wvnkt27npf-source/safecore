<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = 'Certificate Template Settings';

$settings = $db->getAll('certificate_settings');
$certSettings = !empty($settings) ? $settings[0] : [
    'template_name' => 'Default',
    'logo_url' => '',
    'signature_url' => '',
    'issuer_name' => '',
    'issuer_title' => 'SafeCore Safety Academy',
    'background_url' => '',
    'border_color' => '#c8a951',
    'title_color' => '#1a237e',
    'name_color' => '#c62828',
    'header_text' => 'CERTIFICATE OF COMPLETION',
    'subtitle_text' => 'Empowering Safety Professionals',
    'signatory_1_name' => '',
    'signatory_1_title' => 'Director',
    'signatory_2_name' => '',
    'signatory_2_title' => 'Authorized Signatory',
    'certificate_template' => 'classic_gold',
];

$activeTemplate = $certSettings['certificate_template'] ?? 'classic_gold';

$certTemplate = $activeTemplate;
$borderColor = $certSettings['border_color'] ?? '#c8a951';
$titleColor = $certSettings['title_color'] ?? '#1a237e';
$nameColor = $certSettings['name_color'] ?? '#c62828';
$headerText = $certSettings['header_text'] ?? 'CERTIFICATE OF COMPLETION';
$subtitleText = $certSettings['subtitle_text'] ?? 'Empowering Safety Professionals';
$logoUrl = $certSettings['logo_url'] ?? '';
if (!empty($logoUrl) && !file_exists(BASE_PATH . $logoUrl)) $logoUrl = '';
$signatureUrl = $certSettings['signature_url'] ?? '';
if (!empty($signatureUrl) && !file_exists(BASE_PATH . $signatureUrl)) $signatureUrl = '';
$backgroundUrl = $certSettings['background_url'] ?? '';
if (!empty($backgroundUrl) && !file_exists(BASE_PATH . $backgroundUrl)) $backgroundUrl = '';
$sig1Name = $certSettings['signatory_1_name'] ?? '';
$sig1Title = $certSettings['signatory_1_title'] ?? 'Director';
$sig2Name = $certSettings['signatory_2_name'] ?? '';
$sig2Title = $certSettings['signatory_2_title'] ?? 'Authorized Signatory';
$issuerTitle = $certSettings['issuer_title'] ?? '';
$studentName = 'Student Name';
$courseTitle = 'Course Name';
$issuedDate = date('d M Y');
$certNumber = 'SC-' . date('Y') . '-00001';

ob_start();
?>

<link rel="stylesheet" href="/assets/css/certificates.css">

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="mb-1"><i class="fas fa-palette me-2 text-primary"></i>Certificate Template Settings</h4>
    <p class="text-muted mb-0 small">Customize how your certificates look when issued to students</p>
  </div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-outline-success" onclick="downloadPreviewPDF()">
      <i class="fas fa-download me-1"></i>Download Preview
    </button>
    <a href="/admin/certificates" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
  </div>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-header border-0 py-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="d-flex justify-content-between align-items-center">
      <span class="text-white fw-semibold"><i class="fas fa-swatchbook me-2"></i>Choose a Template</span>
      <span class="badge bg-white text-dark"><i class="fas fa-check-circle me-1 text-success"></i>Active: <?php
        $tNames = ['classic_gold'=>'Classic Gold','modern_blue'=>'Modern Blue','royal_purple'=>'Royal Purple','emerald_green'=>'Emerald Green','crimson_red'=>'Crimson Red'];
        echo $tNames[$activeTemplate] ?? $activeTemplate;
      ?></span>
    </div>
  </div>
  <div class="card-body p-4">
    <div class="row g-3 justify-content-center" id="templateGrid">
      <div class="col-lg col-md-4 col-6">
        <div class="template-card <?php echo $activeTemplate === 'classic_gold' ? 'active' : ''; ?>" data-template="classic_gold" onclick="selectTemplate('classic_gold')">
          <div class="template-preview" style="background:linear-gradient(180deg,#fffdf5,#fff);">
            <div style="border:2px double #c8a951;padding:5px;height:100%;position:relative;">
              <div style="position:absolute;top:-1px;left:-1px;width:14px;height:14px;border-top:2px solid #c8a951;border-left:2px solid #c8a951;"></div>
              <div style="position:absolute;top:-1px;right:-1px;width:14px;height:14px;border-top:2px solid #c8a951;border-right:2px solid #c8a951;"></div>
              <div style="border:1px solid #c8a951;padding:6px;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;">
                <div style="font-size:6px;color:#c8a951;">&#9733;</div>
                <div style="width:22px;height:1px;background:linear-gradient(90deg,transparent,#c8a951,transparent);margin:2px 0;"></div>
                <div style="font-size:7px;font-weight:700;color:#1a237e;letter-spacing:1px;">CERTIFICATE</div>
                <div style="width:22px;height:1px;background:linear-gradient(90deg,transparent,#c8a951,transparent);margin:2px 0;"></div>
                <div style="font-size:10px;font-weight:700;color:#c62828;margin:2px 0;">Student Name</div>
                <div style="font-size:6px;color:#666;">Course Title</div>
              </div>
            </div>
          </div>
          <div class="template-label"><i class="fas fa-crown me-1" style="color:#c8a951;"></i>Classic Gold</div>
          <div class="template-check"><i class="fas fa-check-circle"></i></div>
        </div>
      </div>

      <div class="col-lg col-md-4 col-6">
        <div class="template-card <?php echo $activeTemplate === 'modern_blue' ? 'active' : ''; ?>" data-template="modern_blue" onclick="selectTemplate('modern_blue')">
          <div class="template-preview" style="background:#fff;">
            <div style="background:linear-gradient(135deg,#1565c0,#0d47a1);height:32px;border-radius:6px 6px 0 0;clip-path:polygon(0 0,100% 0,100% 80%,50% 100%,0 80%);display:flex;align-items:center;justify-content:center;">
              <span style="font-size:6px;color:#fff;font-weight:700;letter-spacing:1.5px;">CERTIFICATE</span>
            </div>
            <div style="border-top:2px solid #1565c0;margin:0 8px;padding:6px 0;text-align:center;">
              <div style="font-size:10px;font-weight:700;color:#1565c0;background:linear-gradient(180deg,transparent 60%,rgba(21,101,192,0.1) 60%);display:inline;padding:0 3px;">Student Name</div>
              <div style="font-size:6px;color:#666;margin-top:3px;">Course Title</div>
            </div>
            <div style="position:absolute;bottom:0;left:0;right:0;height:3px;background:linear-gradient(90deg,#1565c0,#0d47a1);border-radius:0 0 6px 6px;"></div>
          </div>
          <div class="template-label"><i class="fas fa-gem me-1" style="color:#1565c0;"></i>Modern Blue</div>
          <div class="template-check"><i class="fas fa-check-circle"></i></div>
        </div>
      </div>

      <div class="col-lg col-md-4 col-6">
        <div class="template-card <?php echo $activeTemplate === 'royal_purple' ? 'active' : ''; ?>" data-template="royal_purple" onclick="selectTemplate('royal_purple')">
          <div class="template-preview" style="background:linear-gradient(135deg,#f8f0ff,#fff,#f5eeff);">
            <div style="text-align:center;margin-bottom:3px;">
              <div style="display:inline-flex;width:22px;height:22px;background:linear-gradient(135deg,#6a1b9a,#9c27b0);border-radius:50%;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(106,27,154,0.3);">
                <i class="fas fa-award" style="font-size:10px;color:#fff;"></i>
              </div>
            </div>
            <div style="border:2px solid #6a1b9a;padding:3px;margin:0 4px;">
              <div style="border:1px dashed rgba(106,27,154,0.4);padding:5px;text-align:center;">
                <div style="font-size:7px;font-weight:700;color:#4a148c;letter-spacing:1px;">CERTIFICATE</div>
                <div style="width:30px;height:1px;background:linear-gradient(90deg,transparent,#d4af37,transparent);margin:3px auto;"></div>
                <div style="font-size:10px;font-weight:700;color:#b71c1c;">Student Name</div>
                <div style="font-size:6px;color:#666;margin-top:2px;">Course Title</div>
              </div>
            </div>
          </div>
          <div class="template-label"><i class="fas fa-chess-queen me-1" style="color:#6a1b9a;"></i>Royal Purple</div>
          <div class="template-check"><i class="fas fa-check-circle"></i></div>
        </div>
      </div>

      <div class="col-lg col-md-4 col-6">
        <div class="template-card <?php echo $activeTemplate === 'emerald_green' ? 'active' : ''; ?>" data-template="emerald_green" onclick="selectTemplate('emerald_green')">
          <div class="template-preview" style="background:#fff;">
            <div style="position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,#1b5e20,#43a047,#66bb6a,#43a047,#1b5e20);"></div>
            <div style="border:3px double #2e7d32;padding:4px;height:calc(100% - 8px);margin-top:4px;">
              <div style="border:1px solid rgba(46,125,50,0.3);padding:6px;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;">
                <div style="font-size:7px;font-weight:700;color:#1b5e20;letter-spacing:1px;">CERTIFICATE</div>
                <div style="width:28px;height:2px;background:linear-gradient(90deg,#2e7d32,#d4af37,#2e7d32);margin:3px 0;"></div>
                <div style="font-size:10px;font-weight:700;color:#bf360c;">Student Name</div>
                <div style="font-size:6px;color:#666;margin-top:2px;">Course Title</div>
              </div>
            </div>
            <div style="position:absolute;bottom:0;left:0;right:0;height:4px;background:linear-gradient(90deg,#1b5e20,#43a047,#66bb6a,#43a047,#1b5e20);"></div>
          </div>
          <div class="template-label"><i class="fas fa-leaf me-1" style="color:#2e7d32;"></i>Emerald Green</div>
          <div class="template-check"><i class="fas fa-check-circle"></i></div>
        </div>
      </div>

      <div class="col-lg col-md-4 col-6">
        <div class="template-card <?php echo $activeTemplate === 'crimson_red' ? 'active' : ''; ?>" data-template="crimson_red" onclick="selectTemplate('crimson_red')">
          <div class="template-preview" style="background:#fff;position:relative;">
            <div style="position:absolute;left:0;top:0;bottom:0;width:3px;background:linear-gradient(180deg,#b71c1c,#880e4f,#b71c1c);"></div>
            <div style="position:absolute;right:0;top:0;bottom:0;width:3px;background:linear-gradient(180deg,#b71c1c,#880e4f,#b71c1c);"></div>
            <div style="position:absolute;top:0;left:0;border-top:20px solid rgba(183,28,28,0.12);border-right:20px solid transparent;"></div>
            <div style="position:absolute;bottom:0;right:0;border-bottom:20px solid rgba(183,28,28,0.12);border-left:20px solid transparent;"></div>
            <div style="border:2px solid #b71c1c;margin:4px 8px;padding:0;height:calc(100% - 8px);">
              <div style="height:3px;background:linear-gradient(90deg,#b71c1c,#ff5252,#b71c1c);"></div>
              <div style="padding:6px;text-align:center;">
                <div style="font-size:6px;text-transform:uppercase;letter-spacing:2px;color:#666;font-weight:500;">THIS CERTIFIES THAT</div>
                <div style="font-size:11px;font-weight:800;color:#1a237e;margin:2px 0;border-bottom:2px solid #b71c1c;display:inline-block;padding-bottom:1px;">Student Name</div>
                <div style="font-size:6px;color:#666;margin-top:2px;">Course Title</div>
              </div>
            </div>
          </div>
          <div class="template-label"><i class="fas fa-fire me-1" style="color:#b71c1c;"></i>Crimson Red</div>
          <div class="template-check"><i class="fas fa-check-circle"></i></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <form id="certSettingsForm" enctype="multipart/form-data">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
      <input type="hidden" name="existing_logo_url" id="existingLogoUrl" value="<?php echo sanitize($certSettings['logo_url'] ?? ''); ?>">
      <input type="hidden" name="existing_signature_url" id="existingSigUrl" value="<?php echo sanitize($certSettings['signature_url'] ?? ''); ?>">
      <input type="hidden" name="existing_signature_url_2" id="existingSigUrl2" value="<?php echo sanitize($certSettings['signature_url_2'] ?? ''); ?>">
      <input type="hidden" name="existing_background_url" id="existingBgUrl" value="<?php echo sanitize($certSettings['background_url'] ?? ''); ?>">
      <input type="hidden" name="certificate_template" id="certificateTemplateInput" value="<?php echo sanitize($activeTemplate); ?>">

      <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-primary text-white py-2">
          <i class="fas fa-building me-2"></i>Organization Branding
        </div>
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label fw-semibold"><i class="fas fa-image me-1 text-primary"></i>Organization Logo</label>
            <p class="text-muted small mb-2">Recommended: PNG with transparent background, 200x80px</p>
            <?php
              $logoPath = $certSettings['logo_url'] ?? '';
              $logoExists = !empty($logoPath) && file_exists(BASE_PATH . $logoPath);
            ?>
            <div class="img-upload-zone" id="logoZone">
              <?php if ($logoExists): ?>
                <div class="uploaded-img-box" id="logoPreviewBox">
                  <img src="<?php echo sanitize($logoPath); ?>" alt="Organization Logo" id="logoDisplayImg" class="uploaded-img">
                  <div class="uploaded-img-actions">
                    <button type="button" class="btn btn-sm btn-danger" onclick="removeImage('logo_url')"><i class="fas fa-trash-alt me-1"></i>Remove</button>
                  </div>
                </div>
              <?php else: ?>
                <div class="upload-placeholder" id="logoPlaceholder">
                  <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                  <span class="text-muted small">Click or drag to upload logo</span>
                </div>
              <?php endif; ?>
              <input type="file" class="form-control d-none" name="logo" id="logoFileInput" accept="image/*" onchange="handleImageUpload(this,'logo')">
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold"><i class="fas fa-signature me-1 text-success"></i>Signature 1 <span class="text-muted fw-normal">(<?php echo sanitize($sig1Name ?: 'Signatory 1'); ?>)</span></label>
              <p class="text-muted small mb-2">PNG with transparent background recommended</p>
              <?php
                $sigPath = $certSettings['signature_url'] ?? '';
                $sigExists = !empty($sigPath) && file_exists(BASE_PATH . $sigPath);
              ?>
              <div class="img-upload-zone" id="sigZone">
                <?php if ($sigExists): ?>
                  <div class="uploaded-img-box" id="sigPreviewBox">
                    <img src="<?php echo sanitize($sigPath); ?>" alt="Signature" id="sigDisplayImg" class="uploaded-img sig-img">
                    <div class="uploaded-img-actions">
                      <button type="button" class="btn btn-sm btn-danger" onclick="removeImage('signature_url')"><i class="fas fa-trash-alt me-1"></i>Remove</button>
                    </div>
                  </div>
                <?php else: ?>
                  <div class="upload-placeholder" id="sigPlaceholder">
                    <i class="fas fa-pen-fancy fa-2x text-muted mb-2"></i>
                    <span class="text-muted small">Click or drag to upload</span>
                  </div>
                <?php endif; ?>
                <input type="file" class="form-control d-none" name="signature" id="sigFileInput" accept="image/*" onchange="handleImageUpload(this,'sig')">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold"><i class="fas fa-signature me-1 text-warning"></i>Signature 2 <span class="text-muted fw-normal">(<?php echo sanitize($sig2Name ?: 'Signatory 2'); ?>)</span></label>
              <p class="text-muted small mb-2">PNG with transparent background recommended</p>
              <?php
                $sig2Path = $certSettings['signature_url_2'] ?? '';
                $sig2Exists = !empty($sig2Path) && file_exists(BASE_PATH . $sig2Path);
              ?>
              <div class="img-upload-zone" id="sig2Zone">
                <?php if ($sig2Exists): ?>
                  <div class="uploaded-img-box" id="sig2PreviewBox">
                    <img src="<?php echo sanitize($sig2Path); ?>" alt="Signature 2" id="sig2DisplayImg" class="uploaded-img sig-img">
                    <div class="uploaded-img-actions">
                      <button type="button" class="btn btn-sm btn-danger" onclick="removeImage('signature_url_2')"><i class="fas fa-trash-alt me-1"></i>Remove</button>
                    </div>
                  </div>
                <?php else: ?>
                  <div class="upload-placeholder" id="sig2Placeholder">
                    <i class="fas fa-pen-fancy fa-2x text-muted mb-2"></i>
                    <span class="text-muted small">Click or drag to upload</span>
                  </div>
                <?php endif; ?>
                <input type="file" class="form-control d-none" name="signature_2" id="sig2FileInput" accept="image/*" onchange="handleImageUpload(this,'sig2')">
              </div>
            </div>
          </div>

          <div class="mb-0">
            <label class="form-label fw-semibold"><i class="fas fa-th-large me-1 text-info"></i>Background Image <span class="badge bg-light text-dark">Optional</span></label>
            <p class="text-muted small mb-2">Watermark or pattern background (rendered at 8% opacity)</p>
            <?php
              $bgPath = $certSettings['background_url'] ?? '';
              $bgExists = !empty($bgPath) && file_exists(BASE_PATH . $bgPath);
            ?>
            <div class="img-upload-zone img-upload-zone-sm" id="bgZone">
              <?php if ($bgExists): ?>
                <div class="uploaded-img-box" id="bgPreviewBox">
                  <img src="<?php echo sanitize($bgPath); ?>" alt="Background" id="bgDisplayImg" class="uploaded-img">
                  <div class="uploaded-img-actions">
                    <button type="button" class="btn btn-sm btn-danger" onclick="removeImage('background_url')"><i class="fas fa-trash-alt me-1"></i>Remove</button>
                  </div>
                </div>
              <?php else: ?>
                <div class="upload-placeholder" id="bgPlaceholder">
                  <i class="fas fa-image fa-lg text-muted mb-1"></i>
                  <span class="text-muted small">Upload background</span>
                </div>
              <?php endif; ?>
              <input type="file" class="form-control d-none" name="background" id="bgFileInput" accept="image/*" onchange="handleImageUpload(this,'bg')">
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-success text-white py-2">
          <i class="fas fa-heading me-2"></i>Certificate Content
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-semibold">Certificate Title</label>
              <input type="text" class="form-control" name="header_text" value="<?php echo sanitize($certSettings['header_text'] ?? 'CERTIFICATE OF COMPLETION'); ?>" oninput="updatePreview()" placeholder="e.g., CERTIFICATE OF ACHIEVEMENT">
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Subtitle / Tagline</label>
              <input type="text" class="form-control" name="subtitle_text" value="<?php echo sanitize($certSettings['subtitle_text'] ?? ''); ?>" oninput="updatePreview()" placeholder="e.g., Industrial Safety Training Institute">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Issuer Name</label>
              <input type="text" class="form-control" name="issuer_name" value="<?php echo sanitize($certSettings['issuer_name'] ?? ''); ?>" placeholder="e.g., SafeCore Academy" oninput="updatePreview()">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Issuer Title / Accreditation</label>
              <input type="text" class="form-control" name="issuer_title" value="<?php echo sanitize($certSettings['issuer_title'] ?? ''); ?>" placeholder="e.g., ISO Certified Training" oninput="updatePreview()">
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Template Label</label>
              <input type="text" class="form-control form-control-sm" name="template_name" value="<?php echo sanitize($certSettings['template_name'] ?? 'Default'); ?>">
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm mb-3">
        <div class="card-header text-white py-2" style="background:#e67e22;">
          <i class="fas fa-user-tie me-2"></i>Signatories
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12"><p class="text-muted small mb-0">Add one or two authorized signatories who will appear on the certificate</p></div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Signatory 1 Name</label>
              <input type="text" class="form-control" name="signatory_1_name" value="<?php echo sanitize($certSettings['signatory_1_name'] ?? ''); ?>" placeholder="e.g., Dr. Rajesh Kumar" oninput="updatePreview()">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Signatory 1 Designation</label>
              <input type="text" class="form-control" name="signatory_1_title" value="<?php echo sanitize($certSettings['signatory_1_title'] ?? 'Director'); ?>" placeholder="e.g., Director" oninput="updatePreview()">
            </div>
            <div class="col-12"><hr class="my-0"></div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Signatory 2 Name</label>
              <input type="text" class="form-control" name="signatory_2_name" value="<?php echo sanitize($certSettings['signatory_2_name'] ?? ''); ?>" placeholder="e.g., Priya Sharma" oninput="updatePreview()">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Signatory 2 Designation</label>
              <input type="text" class="form-control" name="signatory_2_title" value="<?php echo sanitize($certSettings['signatory_2_title'] ?? 'Authorized Signatory'); ?>" placeholder="e.g., Head of Training" oninput="updatePreview()">
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-info text-white py-2">
          <i class="fas fa-paint-brush me-2"></i>Custom Colors
          <small class="opacity-75 ms-1">(auto-filled by template)</small>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-4">
              <label class="form-label fw-semibold small">Border Color</label>
              <div class="d-flex align-items-center gap-2">
                <input type="color" class="form-control form-control-color" name="border_color" id="borderColorInput" value="<?php echo sanitize($certSettings['border_color'] ?? '#c8a951'); ?>" oninput="updatePreview()">
                <code class="small" id="borderColorHex"><?php echo sanitize($certSettings['border_color'] ?? '#c8a951'); ?></code>
              </div>
            </div>
            <div class="col-4">
              <label class="form-label fw-semibold small">Title Color</label>
              <div class="d-flex align-items-center gap-2">
                <input type="color" class="form-control form-control-color" name="title_color" id="titleColorInput" value="<?php echo sanitize($certSettings['title_color'] ?? '#1a237e'); ?>" oninput="updatePreview()">
                <code class="small" id="titleColorHex"><?php echo sanitize($certSettings['title_color'] ?? '#1a237e'); ?></code>
              </div>
            </div>
            <div class="col-4">
              <label class="form-label fw-semibold small">Name Color</label>
              <div class="d-flex align-items-center gap-2">
                <input type="color" class="form-control form-control-color" name="name_color" id="nameColorInput" value="<?php echo sanitize($certSettings['name_color'] ?? '#c62828'); ?>" oninput="updatePreview()">
                <code class="small" id="nameColorHex"><?php echo sanitize($certSettings['name_color'] ?? '#c62828'); ?></code>
              </div>
            </div>
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
        <i class="fas fa-save me-2"></i>Save Certificate Settings
      </button>
    </form>
  </div>

  <div class="col-lg-7">
    <div class="card border-0 shadow-sm sticky-top" style="top:80px;">
      <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-2">
        <span><i class="fas fa-eye me-2"></i>Live Preview</span>
        <div class="d-flex gap-2">
          <button class="btn btn-sm btn-outline-light" onclick="downloadPreviewPDF()"><i class="fas fa-file-pdf me-1"></i>PDF</button>
        </div>
      </div>
      <div class="card-body p-2" style="overflow:visible;background:#e8e8e8;position:relative;">
        <div id="certPreviewWrap" style="transform-origin:top left;overflow:hidden;">
          <?php
            $isValid = true;
            $qrUrl = '';
            include BASE_PATH . '/views/partials/certificate_render.php';
          ?>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
.template-card {
  border: 2px solid #e0e0e0;
  border-radius: 12px;
  overflow: hidden;
  cursor: pointer;
  transition: all 0.3s ease;
  position: relative;
  background: #fff;
}
.template-card:hover {
  border-color: #667eea;
  transform: translateY(-4px);
  box-shadow: 0 8px 25px rgba(102, 126, 234, 0.2);
}
.template-card.active {
  border-color: #667eea;
  box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}
.template-card.active .template-check {
  display: flex;
}
.template-check {
  display: none;
  position: absolute;
  top: 8px;
  right: 8px;
  width: 24px;
  height: 24px;
  background: #667eea;
  border-radius: 50%;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-size: 12px;
  z-index: 2;
}
.template-preview {
  height: 110px;
  padding: 10px;
  position: relative;
}
.template-label {
  padding: 8px 10px;
  text-align: center;
  font-weight: 600;
  font-size: 12px;
  border-top: 1px solid #eee;
  background: #fafafa;
}

.img-upload-zone {
  border: 2px dashed #d0d0d0;
  border-radius: 10px;
  padding: 12px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s;
  min-height: 100px;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
}
.img-upload-zone:hover {
  border-color: #667eea;
  background: rgba(102,126,234,0.03);
}
.img-upload-zone-sm {
  min-height: 70px;
}
.upload-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
}
.uploaded-img-box {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  gap: 12px;
}
.uploaded-img {
  max-height: 60px;
  max-width: 200px;
  border-radius: 4px;
  border: 1px solid #eee;
  padding: 4px;
  background: #fafafa;
}
.uploaded-img.sig-img {
  max-height: 45px;
}
.uploaded-img-actions {
  flex-shrink: 0;
}
.form-control-color {
  width: 44px !important;
  height: 36px !important;
  padding: 3px;
  border-radius: 6px;
}
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '<?php echo csrf_token(); ?>';

const templatePresets = {
  classic_gold:  { border_color: '#c8a951', title_color: '#1a237e', name_color: '#c62828' },
  modern_blue:   { border_color: '#1565c0', title_color: '#0d47a1', name_color: '#1565c0' },
  royal_purple:  { border_color: '#6a1b9a', title_color: '#4a148c', name_color: '#b71c1c' },
  emerald_green: { border_color: '#2e7d32', title_color: '#1b5e20', name_color: '#bf360c' },
  crimson_red:   { border_color: '#b71c1c', title_color: '#880e4f', name_color: '#1a237e' }
};

document.querySelectorAll('.img-upload-zone').forEach(function(zone) {
  zone.addEventListener('click', function(e) {
    if (e.target.closest('button')) return;
    var input = zone.querySelector('input[type="file"]');
    if (input) input.click();
  });
});

function handleImageUpload(input, type) {
  var file = input.files[0];
  if (!file) return;
  var reader = new FileReader();
  reader.onload = function(e) {
    var dataUrl = e.target.result;
    if (type === 'logo') {
      var zone = document.getElementById('logoZone');
      zone.innerHTML = '<div class="uploaded-img-box" id="logoPreviewBox">' +
        '<img src="' + dataUrl + '" alt="Logo" class="uploaded-img" id="logoDisplayImg">' +
        '<div class="uploaded-img-actions"><button type="button" class="btn btn-sm btn-outline-danger" onclick="clearFileInput(\'logo\')"><i class="fas fa-times"></i></button></div>' +
        '</div><input type="file" class="form-control d-none" name="logo" id="logoFileInput" accept="image/*" onchange="handleImageUpload(this,\'logo\')">';
      document.getElementById('logoFileInput').files = input.files;
      var pl = document.querySelector('.cert-head-logo');
      var icon = document.querySelector('.cert-head-icon');
      if (pl) { pl.src = dataUrl; pl.style.display = ''; }
      else if (icon) {
        var img = document.createElement('img');
        img.src = dataUrl;
        img.alt = 'Logo';
        img.className = 'cert-head-logo';
        icon.parentNode.replaceChild(img, icon);
      }
    } else if (type === 'sig') {
      var zone = document.getElementById('sigZone');
      zone.innerHTML = '<div class="uploaded-img-box" id="sigPreviewBox">' +
        '<img src="' + dataUrl + '" alt="Signature" class="uploaded-img sig-img" id="sigDisplayImg">' +
        '<div class="uploaded-img-actions"><button type="button" class="btn btn-sm btn-outline-danger" onclick="clearFileInput(\'sig\')"><i class="fas fa-times"></i></button></div>' +
        '</div><input type="file" class="form-control d-none" name="signature" id="sigFileInput" accept="image/*" onchange="handleImageUpload(this,\'sig\')">';
      document.getElementById('sigFileInput').files = input.files;
      document.querySelectorAll('.cert-sign-img').forEach(function(img) {
        img.src = dataUrl;
        img.style.display = '';
      });
    } else if (type === 'sig2') {
      var zone = document.getElementById('sig2Zone');
      zone.innerHTML = '<div class="uploaded-img-box" id="sig2PreviewBox">' +
        '<img src="' + dataUrl + '" alt="Signature 2" class="uploaded-img sig-img" id="sig2DisplayImg">' +
        '<div class="uploaded-img-actions"><button type="button" class="btn btn-sm btn-outline-danger" onclick="clearFileInput(\'sig2\')"><i class="fas fa-times"></i></button></div>' +
        '</div><input type="file" class="form-control d-none" name="signature_2" id="sig2FileInput" accept="image/*" onchange="handleImageUpload(this,\'sig2\')">';
      document.getElementById('sig2FileInput').files = input.files;
    } else if (type === 'bg') {
      var zone = document.getElementById('bgZone');
      zone.innerHTML = '<div class="uploaded-img-box" id="bgPreviewBox">' +
        '<img src="' + dataUrl + '" alt="Background" class="uploaded-img" id="bgDisplayImg">' +
        '<div class="uploaded-img-actions"><button type="button" class="btn btn-sm btn-outline-danger" onclick="clearFileInput(\'bg\')"><i class="fas fa-times"></i></button></div>' +
        '</div><input type="file" class="form-control d-none" name="background" id="bgFileInput" accept="image/*" onchange="handleImageUpload(this,\'bg\')">';
      document.getElementById('bgFileInput').files = input.files;
    }
  };
  reader.readAsDataURL(file);
}

function clearFileInput(type) {
  if (type === 'logo') {
    var zone = document.getElementById('logoZone');
    zone.innerHTML = '<div class="upload-placeholder" id="logoPlaceholder"><i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i><span class="text-muted small">Click or drag to upload logo</span></div>' +
      '<input type="file" class="form-control d-none" name="logo" id="logoFileInput" accept="image/*" onchange="handleImageUpload(this,\'logo\')">';
    document.getElementById('existingLogoUrl').value = '';
    var pl = document.getElementById('previewLogo');
    var icon = document.getElementById('previewLogoIcon');
    if (pl) { pl.style.display = 'none'; pl.src = ''; }
    if (icon) icon.style.display = 'inline-block';
    bindZoneClick(zone);
  } else if (type === 'sig') {
    var zone = document.getElementById('sigZone');
    zone.innerHTML = '<div class="upload-placeholder" id="sigPlaceholder"><i class="fas fa-pen-fancy fa-2x text-muted mb-2"></i><span class="text-muted small">Click or drag to upload</span></div>' +
      '<input type="file" class="form-control d-none" name="signature" id="sigFileInput" accept="image/*" onchange="handleImageUpload(this,\'sig\')">';
    document.getElementById('existingSigUrl').value = '';
    var s1 = document.getElementById('previewSig1Img');
    var s2 = document.getElementById('previewSig2Img');
    if (s1) { s1.style.display = 'none'; s1.src = ''; }
    if (s2) { s2.style.display = 'none'; s2.src = ''; }
    bindZoneClick(zone);
  } else if (type === 'sig2') {
    var zone = document.getElementById('sig2Zone');
    zone.innerHTML = '<div class="upload-placeholder" id="sig2Placeholder"><i class="fas fa-pen-fancy fa-2x text-muted mb-2"></i><span class="text-muted small">Click or drag to upload</span></div>' +
      '<input type="file" class="form-control d-none" name="signature_2" id="sig2FileInput" accept="image/*" onchange="handleImageUpload(this,\'sig2\')">';
    document.getElementById('existingSigUrl2').value = '';
    bindZoneClick(zone);
  } else if (type === 'bg') {
    var zone = document.getElementById('bgZone');
    zone.innerHTML = '<div class="upload-placeholder" id="bgPlaceholder"><i class="fas fa-image fa-lg text-muted mb-1"></i><span class="text-muted small">Upload background</span></div>' +
      '<input type="file" class="form-control d-none" name="background" id="bgFileInput" accept="image/*" onchange="handleImageUpload(this,\'bg\')">';
    document.getElementById('existingBgUrl').value = '';
    bindZoneClick(zone);
  }
}

function bindZoneClick(zone) {
  zone.addEventListener('click', function(e) {
    if (e.target.closest('button')) return;
    var input = zone.querySelector('input[type="file"]');
    if (input) input.click();
  });
}

var currentTemplate = '<?php echo sanitize($activeTemplate); ?>';

function selectTemplate(templateKey) {
  document.querySelectorAll('.template-card').forEach(function(c) { c.classList.remove('active'); });
  var card = document.querySelector('[data-template="' + templateKey + '"]');
  if (card) card.classList.add('active');
  document.getElementById('certificateTemplateInput').value = templateKey;
  currentTemplate = templateKey;

  var certEl = document.getElementById('certificateContent');
  if (certEl) {
    certEl.className = 'cert-a4 cert-tpl-' + templateKey;
  }

  var preset = templatePresets[templateKey];
  if (preset) {
    document.getElementById('borderColorInput').value = preset.border_color;
    document.getElementById('titleColorInput').value = preset.title_color;
    document.getElementById('nameColorInput').value = preset.name_color;
    document.querySelector('[name="border_color"]').value = preset.border_color;
    document.querySelector('[name="title_color"]').value = preset.title_color;
    document.querySelector('[name="name_color"]').value = preset.name_color;
    updatePreview();
  }

  if (typeof toastr !== 'undefined') {
    var names = { classic_gold:'Classic Gold', modern_blue:'Modern Blue', royal_purple:'Royal Purple', emerald_green:'Emerald Green', crimson_red:'Crimson Red' };
    toastr.info('Template "' + (names[templateKey] || templateKey) + '" applied. Save to confirm!');
  }
}

function updatePreview() {
  var form = document.getElementById('certSettingsForm');
  var fd = new FormData(form);

  var borderColor = fd.get('border_color') || '#c8a951';
  var titleColor = fd.get('title_color') || '#1a237e';
  var nameColor = fd.get('name_color') || '#c62828';
  var headerText = fd.get('header_text') || 'CERTIFICATE OF COMPLETION';
  var subtitleText = fd.get('subtitle_text') || '';
  var issuerTitle = fd.get('issuer_title') || '';
  var sig1Name = fd.get('signatory_1_name') || '';
  var sig1Title = fd.get('signatory_1_title') || 'Director';
  var sig2Name = fd.get('signatory_2_name') || '';
  var sig2Title = fd.get('signatory_2_title') || 'Authorized Signatory';

  var frame = document.querySelector('.cert-frame');
  if (frame) {
    frame.style.setProperty('--cert-border', borderColor);
    frame.style.setProperty('--cert-title', titleColor);
    frame.style.setProperty('--cert-name', nameColor);
  }

  var title = document.querySelector('.cert-title-text');
  if (title) { title.textContent = headerText; title.style.color = titleColor; }

  var orgSub = document.querySelector('.cert-org-sub');
  if (orgSub) orgSub.textContent = subtitleText;

  var orgAccr = document.querySelector('.cert-org-accr');
  if (orgAccr) { orgAccr.textContent = issuerTitle; orgAccr.style.display = issuerTitle ? '' : 'none'; }

  var orgName = document.querySelector('.cert-org-name');
  if (orgName) orgName.style.color = titleColor;

  var student = document.querySelector('.cert-student');
  if (student) { student.style.color = nameColor; student.style.borderBottomColor = borderColor; }

  var course = document.querySelector('.cert-course');
  if (course) course.style.color = titleColor;

  var signs = document.querySelectorAll('.cert-sign');
  if (signs.length >= 2) {
    var sn1 = signs[0].querySelector('.cert-sign-name');
    var st1 = signs[0].querySelector('.cert-sign-title');
    var sn2 = signs[1].querySelector('.cert-sign-name');
    var st2 = signs[1].querySelector('.cert-sign-title');
    if (sn1) sn1.textContent = sig1Name;
    if (st1) st1.textContent = sig1Title;
    if (sn2) sn2.textContent = sig2Name;
    if (st2) st2.textContent = sig2Title;
  }

  var headIcon = document.querySelector('.cert-head-icon');
  if (headIcon) headIcon.style.color = borderColor;

  document.getElementById('borderColorHex').textContent = borderColor;
  document.getElementById('titleColorHex').textContent = titleColor;
  document.getElementById('nameColorHex').textContent = nameColor;

  scalePreview();
}

function removeImage(field) {
  Swal.fire({
    title: 'Remove Image?',
    text: 'This will remove the uploaded image permanently.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc3545',
    confirmButtonText: 'Yes, remove it'
  }).then(function(r) {
    if (r.isConfirmed) {
      fetch('/api/certificate_settings', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
        body: JSON.stringify({action: 'remove-logo', field: field, csrf_token: csrfToken})
      }).then(function(r) { return r.json(); }).then(function(d) {
        if (d.success) { toastr.success('Image removed'); location.reload(); }
        else toastr.error(d.message || 'Error');
      });
    }
  });
}

function downloadPreviewPDF() {
  var el = document.getElementById('certificateContent');
  if (!el) return;
  var btn = document.querySelector('[onclick="downloadPreviewPDF()"]');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Generating...'; }

  var origTransform = el.style.transform;
  el.style.transform = 'none';
  var wrap = document.getElementById('certPreviewWrap');
  var origWrapTransform = wrap.style.transform;
  wrap.style.transform = 'none';

  html2canvas(el, {
    scale: 2,
    useCORS: true,
    allowTaint: true,
    backgroundColor: '#ffffff',
    width: el.scrollWidth,
    height: el.scrollHeight,
    logging: false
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
    pdf.save('Certificate_Preview_' + new Date().toISOString().slice(0,10) + '.pdf');
    el.style.transform = origTransform;
    wrap.style.transform = origWrapTransform;
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-download me-1"></i>Download Preview'; }
    if (typeof toastr !== 'undefined') toastr.success('Preview PDF downloaded!');
  }).catch(function(err) {
    console.error(err);
    el.style.transform = origTransform;
    wrap.style.transform = origWrapTransform;
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-download me-1"></i>Download Preview'; }
    if (typeof toastr !== 'undefined') toastr.error('Failed to generate PDF');
  });
}

document.getElementById('certSettingsForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var btn = this.querySelector('[type="submit"]');
  var origHTML = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';

  var formData = new FormData(this);

  fetch('/api/certificate_settings', {
    method: 'POST',
    headers: {'X-CSRF-TOKEN': csrfToken},
    body: formData
  }).then(function(r) { return r.json(); }).then(function(d) {
    if (d.success) {
      toastr.success(d.message || 'Settings saved!');
      setTimeout(function() { location.reload(); }, 1000);
    } else {
      btn.disabled = false;
      btn.innerHTML = origHTML;
      toastr.error(d.message || 'Failed to save');
    }
  }).catch(function(err) {
    btn.disabled = false;
    btn.innerHTML = origHTML;
    toastr.error('Error saving settings');
  });
});

function scalePreview() {
  var previewWrap = document.getElementById('certPreviewWrap');
  if (!previewWrap) return;
  var container = previewWrap.parentElement;
  var certEl = document.getElementById('certificateContent');
  if (!certEl) return;
  var cw = container.clientWidth - 8;
  var pw = certEl.scrollWidth || 1122;
  var scale = cw / pw;
  if (scale > 1) scale = 1;
  previewWrap.style.transform = 'scale(' + scale + ')';
  previewWrap.style.transformOrigin = 'top left';
  previewWrap.style.width = pw + 'px';
  var h = (certEl.scrollHeight || 793) * scale + 10;
  container.style.height = h + 'px';
  container.style.overflow = 'hidden';
}

var cw = document.querySelector('.certificate-wrapper');
if (cw) { cw.style.padding = '0'; cw.style.justifyContent = 'flex-start'; }
setTimeout(scalePreview, 100);
window.addEventListener('resize', scalePreview);
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
