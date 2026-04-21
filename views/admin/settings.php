<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('admin.settings');

$settings = $db->getAll('site_settings');
$s = !empty($settings) ? $settings[0] : [];

$certSettingsAll = $db->getAll('certificate_settings');
$certS = !empty($certSettingsAll) ? $certSettingsAll[0] : [];
$currentSigUrl = $certS['signature_url'] ?? '';
if (!empty($currentSigUrl) && !file_exists(BASE_PATH . $currentSigUrl)) $currentSigUrl = '';
$currentSigUrl2 = $certS['signature_url_2'] ?? '';
if (!empty($currentSigUrl2) && !file_exists(BASE_PATH . $currentSigUrl2)) $currentSigUrl2 = '';
$sig1NameLabel = trim($certS['signatory_1_name'] ?? '') ?: 'Signatory 1';
$sig2NameLabel = trim($certS['signatory_2_name'] ?? '') ?: 'Signatory 2';

if (!array_key_exists('tts_enabled_languages', $s)) {
    $csvPath = defined('BASE_PATH') ? BASE_PATH . '/data/site_settings.csv' : __DIR__ . '/../../data/site_settings.csv';
    if (file_exists($csvPath)) {
        $chk = fopen($csvPath, 'r');
        $existingHeaders = $chk ? fgetcsv($chk) : false;
        if ($chk) fclose($chk);
        if (is_array($existingHeaders) && !in_array('tts_enabled_languages', array_map('trim', $existingHeaders))) {
            $allRows = [];
            $rh = fopen($csvPath, 'r');
            $hdrs = fgetcsv($rh);
            while (($row = fgetcsv($rh)) !== false) { $allRows[] = $row; }
            fclose($rh);
            $hdrs[] = 'tts_enabled_languages';
            $wh = fopen($csvPath, 'w');
            if ($wh !== false) {
                fputcsv($wh, $hdrs);
                foreach ($allRows as $row) { $row[] = ''; fputcsv($wh, $row); }
                fclose($wh);
            }
        }
    }
    $settings = $db->getAll('site_settings');
    $s = !empty($settings) ? $settings[0] : [];
}

ob_start();
?>

<style>
.settings-hero {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border-radius: 16px;
  padding: 2rem 2.5rem;
  margin-bottom: 2rem;
  color: #fff;
  position: relative;
  overflow: hidden;
}
.settings-hero::before {
  content: '';
  position: absolute;
  top: -50%;
  right: -20%;
  width: 300px;
  height: 300px;
  background: rgba(255,255,255,0.08);
  border-radius: 50%;
}
.settings-hero::after {
  content: '';
  position: absolute;
  bottom: -30%;
  left: 10%;
  width: 200px;
  height: 200px;
  background: rgba(255,255,255,0.05);
  border-radius: 50%;
}
.settings-hero h4 { font-weight: 700; margin: 0; position: relative; z-index: 1; }
.settings-hero p { opacity: 0.85; margin: 0.5rem 0 0; position: relative; z-index: 1; font-size: 0.95rem; }

.settings-card {
  border: none;
  border-radius: 14px;
  box-shadow: 0 2px 12px rgba(0,0,0,0.06);
  transition: all 0.3s ease;
  overflow: hidden;
  margin-bottom: 1.5rem;
}
.settings-card:hover {
  box-shadow: 0 8px 30px rgba(0,0,0,0.1);
  transform: translateY(-2px);
}
.settings-card .card-header-gradient {
  padding: 1rem 1.5rem;
  border: none;
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.settings-card .card-header-gradient h5 {
  margin: 0;
  font-weight: 600;
  font-size: 1.05rem;
  color: #fff;
}
.settings-card .card-header-gradient .header-icon {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: rgba(255,255,255,0.2);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1rem;
  color: #fff;
  flex-shrink: 0;
}
.gradient-general { background: linear-gradient(135deg, #667eea, #764ba2); }
.gradient-seo { background: linear-gradient(135deg, #f093fb, #f5576c); }
.gradient-social { background: linear-gradient(135deg, #4facfe, #00f2fe); }
.gradient-tts { background: linear-gradient(135deg, #43e97b, #38f9d7); }
.gradient-demo { background: linear-gradient(135deg, #fa709a, #fee140); }
.gradient-template { background: linear-gradient(135deg, #a18cd1, #fbc2eb); }

.settings-card .card-body {
  padding: 1.5rem;
}

.form-floating-custom {
  position: relative;
  margin-bottom: 1.25rem;
}
.form-floating-custom label {
  font-weight: 500;
  font-size: 0.85rem;
  color: #64748b;
  margin-bottom: 0.4rem;
  display: flex;
  align-items: center;
  gap: 0.4rem;
}
.form-floating-custom label .label-icon {
  width: 22px;
  height: 22px;
  border-radius: 6px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.65rem;
  color: #fff;
  flex-shrink: 0;
}
.form-floating-custom .form-control,
.form-floating-custom .form-select {
  border-radius: 10px;
  border: 1.5px solid #e2e8f0;
  padding: 0.65rem 1rem;
  font-size: 0.9rem;
  transition: all 0.2s ease;
}
.form-floating-custom .form-control:focus,
.form-floating-custom .form-select:focus {
  border-color: #667eea;
  box-shadow: 0 0 0 3px rgba(102,126,234,0.15);
}

.logo-gallery-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(90px, 1fr));
  gap: 0.75rem;
}
.logo-gallery-item {
  aspect-ratio: 1;
  border-radius: 12px;
  border: 2px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0.5rem;
  cursor: pointer;
  transition: all 0.25s ease;
  position: relative;
  background: #fff;
}
.logo-gallery-item:hover {
  border-color: #667eea;
  transform: scale(1.05);
  box-shadow: 0 4px 15px rgba(102,126,234,0.2);
}
.logo-gallery-item.active {
  border-color: #667eea;
  border-width: 3px;
  background: #f0f4ff;
  box-shadow: 0 4px 15px rgba(102,126,234,0.2);
}
.logo-gallery-item img {
  max-width: 100%;
  max-height: 60px;
  object-fit: contain;
}
.logo-gallery-item .check-badge {
  position: absolute;
  top: -6px;
  right: -6px;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: #667eea;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.6rem;
  box-shadow: 0 2px 6px rgba(102,126,234,0.4);
}
.current-logo-preview {
  background: linear-gradient(135deg, #f8fafc, #eef2ff);
  border-radius: 14px;
  padding: 1.5rem;
  text-align: center;
  margin-bottom: 1.25rem;
  border: 2px dashed #cbd5e1;
}
.current-logo-preview img {
  max-height: 80px;
  filter: drop-shadow(0 4px 8px rgba(0,0,0,0.1));
}

.tpl-select-card {
  border: 2px solid #e2e8f0;
  border-radius: 14px;
  padding: 1.25rem 1rem;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
  position: relative;
  height: 100%;
  background: #fff;
}
.tpl-select-card:hover {
  border-color: #667eea;
  transform: translateY(-4px);
  box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}
.tpl-select-card.tpl-active {
  border-color: #22c55e;
  background: linear-gradient(to bottom, rgba(34,197,94,0.04), rgba(34,197,94,0.01));
  box-shadow: 0 4px 20px rgba(34,197,94,0.15);
}
.tpl-color-dots {
  display: flex;
  justify-content: center;
  gap: 6px;
  margin-bottom: 0.75rem;
}
.tpl-color-dots span {
  width: 22px;
  height: 22px;
  border-radius: 50%;
  border: 2px solid rgba(0,0,0,0.08);
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.tpl-select-card .active-badge {
  position: absolute;
  top: -8px;
  right: -8px;
  background: #22c55e;
  color: #fff;
  padding: 0.2rem 0.6rem;
  border-radius: 20px;
  font-size: 0.7rem;
  font-weight: 600;
  box-shadow: 0 2px 8px rgba(34,197,94,0.4);
}

.tts-provider-btn {
  border: 2px solid #e2e8f0;
  border-radius: 14px;
  padding: 1.25rem 1rem;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
  flex: 1;
  background: #fff;
}
.tts-provider-btn:hover {
  border-color: #667eea;
  box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}
.tts-provider-btn.active {
  border-color: #667eea;
  background: linear-gradient(to bottom, rgba(102,126,234,0.08), rgba(102,126,234,0.02));
  box-shadow: 0 4px 15px rgba(102,126,234,0.2);
}
.tts-provider-btn .provider-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 0.75rem;
  font-size: 1.3rem;
  color: #fff;
}
.tts-provider-btn input[type="radio"] { display: none; }

.sticky-save-bar {
  position: sticky;
  bottom: 0;
  background: rgba(255,255,255,0.95);
  backdrop-filter: blur(10px);
  border-top: 1px solid #e2e8f0;
  padding: 1rem 1.5rem;
  margin: 0 -1.5rem -1.5rem;
  border-radius: 0 0 14px 14px;
  z-index: 10;
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
}
.sticky-save-bar .btn-save {
  background: linear-gradient(135deg, #667eea, #764ba2);
  border: none;
  color: #fff;
  padding: 0.75rem 2.5rem;
  border-radius: 10px;
  font-weight: 600;
  font-size: 1rem;
  transition: all 0.3s ease;
  box-shadow: 0 4px 15px rgba(102,126,234,0.3);
}
.sticky-save-bar .btn-save:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(102,126,234,0.4);
}

.section-nav {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-bottom: 1.5rem;
}
.section-nav a {
  padding: 0.5rem 1rem;
  border-radius: 10px;
  font-size: 0.85rem;
  font-weight: 500;
  color: #64748b;
  text-decoration: none;
  background: #f1f5f9;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  gap: 0.4rem;
}
.section-nav a:hover {
  background: #667eea;
  color: #fff;
}

.upload-zone {
  border: 2px dashed #cbd5e1;
  border-radius: 12px;
  padding: 1.25rem;
  text-align: center;
  transition: all 0.2s ease;
  cursor: pointer;
  background: #fafbfc;
}
.upload-zone:hover {
  border-color: #667eea;
  background: #f0f4ff;
}

@media (max-width: 768px) {
  .settings-hero { padding: 1.5rem; border-radius: 12px; }
  .settings-card .card-body { padding: 1rem; }
  .tts-provider-btn { padding: 0.75rem 0.5rem; }
  .tts-provider-btn .provider-icon { width: 40px; height: 40px; font-size: 1rem; }
  .sticky-save-bar { padding: 0.75rem 1rem; margin: 0 -1rem -1rem; }
  .section-nav { gap: 0.35rem; }
  .section-nav a { padding: 0.4rem 0.75rem; font-size: 0.8rem; }
  .logo-gallery-grid { grid-template-columns: repeat(auto-fill, minmax(70px, 1fr)); }
}
</style>

<div class="settings-hero">
  <h4><i class="fas fa-cog me-2"></i><?php echo sanitize($lang->get('admin.settings')); ?></h4>
  <p>Configure your platform settings, branding, SEO, and integrations</p>
</div>

<div class="section-nav">
  <a href="#section-general"><i class="fas fa-sliders-h"></i> General</a>
  <a href="#section-template"><i class="fas fa-palette"></i> Homepage</a>
  <a href="#section-seo"><i class="fas fa-search"></i> SEO</a>
  <a href="#section-social"><i class="fas fa-share-alt"></i> Social</a>
  <a href="#section-tts"><i class="fas fa-volume-up"></i> TTS</a>
  <a href="#section-demo"><i class="fas fa-headphones"></i> Demo</a>
</div>

<form id="settingsForm" enctype="multipart/form-data">
  <?php echo csrf_field(); ?>
  <input type="hidden" name="action" value="save_settings">
  <input type="hidden" name="id" value="<?php echo sanitize($s['id'] ?? ''); ?>">

  <div class="row g-4">

    <div class="col-lg-6" id="section-general">
      <div class="card settings-card">
        <div class="card-header-gradient gradient-general">
          <div class="header-icon"><i class="fas fa-sliders-h"></i></div>
          <h5>General Settings</h5>
        </div>
        <div class="card-body">
          <div class="form-floating-custom">
            <label><span class="label-icon" style="background:#667eea;"><i class="fas fa-heading"></i></span> <?php echo sanitize($lang->get('admin.site_name')); ?></label>
            <input type="text" class="form-control" name="site_name" value="<?php echo sanitize($s['site_name'] ?? SITE_NAME); ?>">
          </div>

          <div class="form-floating-custom">
            <label><span class="label-icon" style="background:#667eea;"><i class="fas fa-image"></i></span> <?php echo sanitize($lang->get('admin.logo')); ?></label>

            <?php if (!empty($s['logo_url'])): ?>
              <div class="current-logo-preview">
                <small class="text-muted d-block mb-2">Current Logo</small>
                <img src="<?php echo sanitize($s['logo_url']); ?>" alt="Current Logo" id="currentLogoPreview">
              </div>
            <?php endif; ?>

            <label class="text-muted" style="font-size:0.8rem;margin-bottom:0.5rem;">Pre-made Logos — Click to apply</label>
            <div class="logo-gallery-grid" id="premadeLogos">
              <?php
              $logoFiles = glob(__DIR__ . '/../../uploads/logos/*.png');
              sort($logoFiles);
              foreach ($logoFiles as $lf):
                $logoPath = '/uploads/logos/' . basename($lf);
                $isActive = (($s['logo_url'] ?? '') === $logoPath);
              ?>
              <div class="logo-gallery-item <?php echo $isActive ? 'active' : ''; ?>"
                   data-logo-url="<?php echo sanitize($logoPath); ?>"
                   onclick="selectPremadeLogo(this)">
                <img src="<?php echo sanitize($logoPath); ?>" alt="Logo Option">
                <?php if ($isActive): ?>
                  <span class="check-badge"><i class="fas fa-check"></i></span>
                <?php endif; ?>
              </div>
              <?php endforeach; ?>
            </div>

            <div class="upload-zone mt-3" onclick="document.getElementById('logoUpload').click()">
              <i class="fas fa-cloud-upload-alt text-muted mb-1 d-block" style="font-size:1.5rem;"></i>
              <span class="text-muted" style="font-size:0.85rem;">Or upload your own logo</span>
              <input type="file" class="d-none" id="logoUpload" name="logo" accept="image/*">
            </div>
          </div>

          <div class="form-floating-custom">
            <label><span class="label-icon" style="background:#10b981;"><i class="fas fa-signature"></i></span> Certificate Signatures</label>
            <p class="text-muted small mb-2">Uploaded signatures appear on certificates and ID cards. Recommended: PNG with transparent background.</p>
            <div class="row g-3">
              <!-- Signature 1 -->
              <div class="col-12 col-md-6">
                <div class="border rounded p-2">
                  <small class="fw-semibold text-success d-block mb-2"><i class="fas fa-pen-fancy me-1"></i>Signature 1 — <?php echo sanitize($sig1NameLabel); ?></small>
                  <?php if (!empty($currentSigUrl)): ?>
                    <div class="mb-2" id="currentSigPreviewWrap">
                      <img src="<?php echo sanitize($currentSigUrl); ?>" alt="Signature 1" id="currentSigPreview"
                           style="max-height:70px;max-width:100%;object-fit:contain;border:1px solid #dee2e6;border-radius:6px;padding:4px;background:#fff;display:block;">
                      <button type="button" class="btn btn-sm btn-outline-danger mt-1" onclick="removeSig()">
                        <i class="fas fa-trash-alt me-1"></i>Remove
                      </button>
                    </div>
                  <?php endif; ?>
                  <input type="hidden" name="existing_signature_url" id="existingSigUrl" value="<?php echo sanitize($certS['signature_url'] ?? ''); ?>">
                  <div class="upload-zone" onclick="document.getElementById('signatureUpload').click()" id="sigUploadZone" style="padding:10px 12px;">
                    <i class="fas fa-cloud-upload-alt text-muted mb-1 d-block" style="font-size:1.2rem;"></i>
                    <span class="text-muted" style="font-size:0.8rem;"><?php echo empty($currentSigUrl) ? 'Click to upload' : 'Upload new'; ?></span>
                    <input type="file" class="d-none" id="signatureUpload" name="signature" accept="image/*" onchange="previewSigUpload(this)">
                  </div>
                  <div id="sigNewPreview" class="mt-2 d-none">
                    <small class="text-success d-block mb-1"><i class="fas fa-check-circle me-1"></i>Selected</small>
                    <img id="sigNewPreviewImg" src="" alt="Preview" style="max-height:60px;max-width:100%;object-fit:contain;border:1px solid #10b981;border-radius:6px;padding:4px;background:#fff;">
                  </div>
                </div>
              </div>
              <!-- Signature 2 -->
              <div class="col-12 col-md-6">
                <div class="border rounded p-2">
                  <small class="fw-semibold text-warning d-block mb-2"><i class="fas fa-pen-fancy me-1"></i>Signature 2 — <?php echo sanitize($sig2NameLabel); ?></small>
                  <?php if (!empty($currentSigUrl2)): ?>
                    <div class="mb-2" id="currentSig2PreviewWrap">
                      <img src="<?php echo sanitize($currentSigUrl2); ?>" alt="Signature 2" id="currentSig2Preview"
                           style="max-height:70px;max-width:100%;object-fit:contain;border:1px solid #dee2e6;border-radius:6px;padding:4px;background:#fff;display:block;">
                      <button type="button" class="btn btn-sm btn-outline-danger mt-1" onclick="removeSig2()">
                        <i class="fas fa-trash-alt me-1"></i>Remove
                      </button>
                    </div>
                  <?php endif; ?>
                  <input type="hidden" name="existing_signature_url_2" id="existingSigUrl2" value="<?php echo sanitize($certS['signature_url_2'] ?? ''); ?>">
                  <div class="upload-zone" onclick="document.getElementById('signatureUpload2').click()" id="sig2UploadZone" style="padding:10px 12px;">
                    <i class="fas fa-cloud-upload-alt text-muted mb-1 d-block" style="font-size:1.2rem;"></i>
                    <span class="text-muted" style="font-size:0.8rem;"><?php echo empty($currentSigUrl2) ? 'Click to upload' : 'Upload new'; ?></span>
                    <input type="file" class="d-none" id="signatureUpload2" name="signature_2" accept="image/*" onchange="previewSig2Upload(this)">
                  </div>
                  <div id="sig2NewPreview" class="mt-2 d-none">
                    <small class="text-success d-block mb-1"><i class="fas fa-check-circle me-1"></i>Selected</small>
                    <img id="sig2NewPreviewImg" src="" alt="Preview" style="max-height:60px;max-width:100%;object-fit:contain;border:1px solid #f59e0b;border-radius:6px;padding:4px;background:#fff;">
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="form-floating-custom">
            <label><span class="label-icon" style="background:#667eea;"><i class="fas fa-envelope"></i></span> <?php echo sanitize($lang->get('admin.contact_email')); ?></label>
            <input type="email" class="form-control" name="contact_email" value="<?php echo sanitize($s['contact_email'] ?? ''); ?>">
          </div>
          <div class="form-floating-custom">
            <label><span class="label-icon" style="background:#667eea;"><i class="fas fa-phone"></i></span> <?php echo sanitize($lang->get('admin.contact_phone')); ?></label>
            <input type="text" class="form-control" name="contact_phone" value="<?php echo sanitize($s['contact_phone'] ?? ''); ?>">
          </div>
          <div class="form-floating-custom">
            <label><span class="label-icon" style="background:#667eea;"><i class="fas fa-map-marker-alt"></i></span> <?php echo sanitize($lang->get('admin.contact_address')); ?></label>
            <textarea class="form-control" name="contact_address" rows="2"><?php echo sanitize($s['contact_address'] ?? ''); ?></textarea>
          </div>
          <div class="form-floating-custom">
            <label><span class="label-icon" style="background:#667eea;"><i class="fas fa-map"></i></span> Our Location – Google Maps Embed URL</label>
            <input type="url" class="form-control" name="location_map_url" value="<?php echo sanitize($s['location_map_url'] ?? ''); ?>" placeholder="https://maps.google.com/maps?q=...&output=embed">
            <small class="text-muted d-block mt-1"><i class="fas fa-info-circle me-1"></i>Google Maps &rarr; Share &rarr; Embed a map &rarr; copy the <code>src="..."</code> URL. Make sure it ends with <code>&amp;output=embed</code>.</small>
          </div>
          <div class="form-floating-custom">
            <label><span class="label-icon" style="background:#667eea;"><i class="fas fa-adjust"></i></span> <?php echo sanitize($lang->get('admin.theme')); ?></label>
            <select class="form-select" name="active_theme">
              <option value="light" <?php echo ($s['active_theme'] ?? '') === 'light' ? 'selected' : ''; ?>>☀️ Light</option>
              <option value="dark" <?php echo ($s['active_theme'] ?? '') === 'dark' ? 'selected' : ''; ?>>🌙 Dark</option>
              <option value="auto" <?php echo ($s['active_theme'] ?? '') === 'auto' ? 'selected' : ''; ?>>🔄 Auto</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div id="section-seo">
        <div class="card settings-card">
          <div class="card-header-gradient gradient-seo">
            <div class="header-icon"><i class="fas fa-search"></i></div>
            <h5>SEO Settings</h5>
          </div>
          <div class="card-body">
            <div class="form-floating-custom">
              <label><span class="label-icon" style="background:#f5576c;"><i class="fas fa-tag"></i></span> <?php echo sanitize($lang->get('admin.seo_title')); ?></label>
              <input type="text" class="form-control" name="seo_title" value="<?php echo sanitize($s['seo_title'] ?? ''); ?>">
            </div>
            <div class="form-floating-custom">
              <label><span class="label-icon" style="background:#f5576c;"><i class="fas fa-align-left"></i></span> <?php echo sanitize($lang->get('admin.seo_description')); ?></label>
              <textarea class="form-control" name="seo_description" rows="3"><?php echo sanitize($s['seo_description'] ?? ''); ?></textarea>
            </div>
            <div class="form-floating-custom">
              <label><span class="label-icon" style="background:#f5576c;"><i class="fas fa-key"></i></span> <?php echo sanitize($lang->get('admin.seo_keywords')); ?></label>
              <input type="text" class="form-control" name="seo_keywords" value="<?php echo sanitize($s['seo_keywords'] ?? ''); ?>">
            </div>
          </div>
        </div>
      </div>

      <div id="section-social">
        <div class="card settings-card">
          <div class="card-header-gradient gradient-social">
            <div class="header-icon"><i class="fas fa-share-alt"></i></div>
            <h5><?php echo sanitize($lang->get('admin.social_links')); ?></h5>
          </div>
          <div class="card-body">
            <?php
            $socialLinks = json_decode($s['social_links'] ?? '{}', true) ?: [];
            $knownPlatforms = [
              'facebook'  => ['label'=>'Facebook',  'icon'=>'fab fa-facebook-f',   'color'=>'#1877f2','ph'=>'https://facebook.com/...'],
              'twitter'   => ['label'=>'Twitter / X','icon'=>'fab fa-twitter',      'color'=>'#1da1f2','ph'=>'https://twitter.com/...'],
              'instagram' => ['label'=>'Instagram',  'icon'=>'fab fa-instagram',    'color'=>'#e1306c','ph'=>'https://instagram.com/...'],
              'linkedin'  => ['label'=>'LinkedIn',   'icon'=>'fab fa-linkedin-in',  'color'=>'#0a66c2','ph'=>'https://linkedin.com/...'],
              'youtube'   => ['label'=>'YouTube',    'icon'=>'fab fa-youtube',      'color'=>'#ff0000','ph'=>'https://youtube.com/...'],
              'whatsapp'  => ['label'=>'WhatsApp',   'icon'=>'fab fa-whatsapp',     'color'=>'#25d366','ph'=>'https://wa.me/...'],
              'telegram'  => ['label'=>'Telegram',   'icon'=>'fab fa-telegram-plane','color'=>'#2ca5e0','ph'=>'https://t.me/...'],
              'tiktok'    => ['label'=>'TikTok',     'icon'=>'fab fa-tiktok',       'color'=>'#010101','ph'=>'https://tiktok.com/...'],
              'pinterest' => ['label'=>'Pinterest',  'icon'=>'fab fa-pinterest',    'color'=>'#e60023','ph'=>'https://pinterest.com/...'],
              'github'    => ['label'=>'GitHub',     'icon'=>'fab fa-github',       'color'=>'#333333','ph'=>'https://github.com/...'],
              'website'   => ['label'=>'Website',    'icon'=>'fas fa-globe',        'color'=>'#6c757d','ph'=>'https://...'],
            ];
            ?>
            <p class="text-muted small mb-3">Add or remove social links that appear on your site footer and contact pages.</p>
            <div id="socialLinksList">
              <?php foreach ($socialLinks as $key => $url):
                $meta = $knownPlatforms[$key] ?? ['label'=>ucfirst($key),'icon'=>'fas fa-link','color'=>'#6c757d','ph'=>'https://...'];
              ?>
              <div class="social-link-row d-flex align-items-center gap-2 mb-2" data-key="<?php echo sanitize($key); ?>">
                <span class="label-icon flex-shrink-0" style="background:<?php echo $meta['color']; ?>;width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;color:#fff;font-size:0.85rem;">
                  <i class="<?php echo $meta['icon']; ?>"></i>
                </span>
                <span class="flex-shrink-0" style="width:100px;font-size:0.85rem;font-weight:600;"><?php echo sanitize($meta['label']); ?></span>
                <input type="hidden" name="social_link_key[]" value="<?php echo sanitize($key); ?>">
                <input type="url" class="form-control form-control-sm" name="social_link_val[]"
                       value="<?php echo sanitize($url); ?>" placeholder="<?php echo $meta['ph']; ?>">
                <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0" onclick="removeSocialRow(this)" title="Remove">
                  <i class="fas fa-times"></i>
                </button>
              </div>
              <?php endforeach; ?>
            </div>

            <div class="mt-3">
              <button type="button" class="btn btn-sm btn-outline-primary" onclick="showAddSocialPanel()">
                <i class="fas fa-plus me-1"></i>Add Social Link
              </button>
            </div>

            <div id="addSocialPanel" class="border rounded p-3 mt-3 d-none" style="background:#f8fafc;">
              <p class="small fw-semibold mb-2">Choose platform to add:</p>
              <div class="row g-2 mb-2" id="platformPicker">
                <?php foreach ($knownPlatforms as $pk => $pm): ?>
                <div class="col-auto">
                  <button type="button" class="btn btn-sm btn-outline-secondary platform-pick-btn"
                          data-key="<?php echo $pk; ?>"
                          data-label="<?php echo $pm['label']; ?>"
                          data-icon="<?php echo $pm['icon']; ?>"
                          data-color="<?php echo $pm['color']; ?>"
                          data-ph="<?php echo $pm['ph']; ?>"
                          onclick="pickPlatform(this)">
                    <i class="<?php echo $pm['icon']; ?> me-1"></i><?php echo $pm['label']; ?>
                  </button>
                </div>
                <?php endforeach; ?>
                <div class="col-auto">
                  <button type="button" class="btn btn-sm btn-outline-secondary platform-pick-btn"
                          data-key="custom" data-label="Custom" data-icon="fas fa-link"
                          data-color="#6c757d" data-ph="https://..."
                          onclick="pickPlatform(this)">
                    <i class="fas fa-link me-1"></i>Custom
                  </button>
                </div>
              </div>
              <div id="addSocialFields" class="d-none">
                <div class="d-flex align-items-center gap-2 mb-2">
                  <span id="addSocialIcon" class="label-icon flex-shrink-0" style="width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;color:#fff;font-size:0.85rem;background:#6c757d;"></span>
                  <span id="addSocialLabel" class="fw-semibold small" style="width:100px;"></span>
                  <input type="text" id="addSocialCustomKey" class="form-control form-control-sm d-none" placeholder="platform-key (e.g. snapchat)" style="width:130px;">
                </div>
                <div class="d-flex gap-2">
                  <input type="url" id="addSocialUrl" class="form-control form-control-sm" placeholder="https://...">
                  <button type="button" class="btn btn-sm btn-primary" onclick="confirmAddSocial()">Add</button>
                  <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cancelAddSocial()">Cancel</button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12" id="section-template">
      <div class="card settings-card">
        <div class="card-header-gradient gradient-template">
          <div class="header-icon"><i class="fas fa-palette"></i></div>
          <h5>Homepage Template</h5>
        </div>
        <div class="card-body">
          <p class="text-muted mb-3" style="font-size:0.9rem;">Choose a homepage design template. Each template has a unique look and feel.</p>
          <?php $currentTpl = $s['homepage_template'] ?? 'classic'; ?>
          <input type="hidden" name="homepage_template" id="homepageTemplateInput" value="<?php echo sanitize($currentTpl); ?>">
          <div class="row g-3">
            <?php
            $templates = [
                ['id' => 'classic', 'name' => 'Classic', 'desc' => 'Deep indigo glassmorphism with animated particles and 3D elements', 'icon' => 'fa-gem', 'colors' => ['#0a0e27', '#1a1a4e', '#f97316']],
                ['id' => 'corporate', 'name' => 'Corporate', 'desc' => 'Professional navy blue and white clean corporate design', 'icon' => 'fa-building', 'colors' => ['#1e3a5f', '#ffffff', '#2563eb']],
                ['id' => 'gradient', 'name' => 'Vibrant Gradient', 'desc' => 'Bold colorful gradients with modern wave dividers', 'icon' => 'fa-paint-brush', 'colors' => ['#7c3aed', '#ec4899', '#f97316']],
                ['id' => 'minimal', 'name' => 'Minimal Clean', 'desc' => 'Ultra-clean whitespace-focused minimalist design', 'icon' => 'fa-feather', 'colors' => ['#ffffff', '#f8fafc', '#1e293b']],
                ['id' => 'dark', 'name' => 'Bold Dark', 'desc' => 'Dark theme with neon cyan and green accents', 'icon' => 'fa-moon', 'colors' => ['#0a0a0a', '#111827', '#06b6d4']],
            ];
            foreach ($templates as $tpl):
            ?>
            <div class="col-xl col-lg-4 col-md-4 col-6">
              <div class="tpl-select-card <?php echo $currentTpl === $tpl['id'] ? 'tpl-active' : ''; ?>" data-tpl="<?php echo sanitize($tpl['id']); ?>" onclick="selectTemplate('<?php echo sanitize($tpl['id']); ?>')">
                <div class="tpl-color-dots">
                  <?php foreach ($tpl['colors'] as $c): ?>
                  <span style="background:<?php echo $c; ?>;"></span>
                  <?php endforeach; ?>
                </div>
                <div class="mb-2"><i class="fas <?php echo sanitize($tpl['icon']); ?> fa-2x" style="color: <?php echo $tpl['colors'][2]; ?>;"></i></div>
                <h6 class="fw-semibold mb-1" style="font-size:0.95rem;"><?php echo sanitize($tpl['name']); ?></h6>
                <p class="text-muted mb-0" style="font-size:0.72rem;"><?php echo sanitize($tpl['desc']); ?></p>
                <?php if ($currentTpl === $tpl['id']): ?>
                <span class="active-badge"><i class="fas fa-check me-1"></i>Active</span>
                <?php endif; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6" id="section-tts">
      <div class="card settings-card">
        <div class="card-header-gradient gradient-tts">
          <div class="header-icon"><i class="fas fa-volume-up"></i></div>
          <h5>Text-to-Speech (TTS)</h5>
        </div>
        <div class="card-body">
          <?php $ttsProvider = $s['tts_provider'] ?? 'elevenlabs'; ?>
          <label class="text-muted mb-3 d-block" style="font-size:0.85rem;font-weight:500;">Select TTS Provider</label>
          <div class="d-flex gap-3 mb-4 flex-wrap">
            <label class="tts-provider-btn <?php echo $ttsProvider === 'elevenlabs' ? 'active' : ''; ?>" id="labelElevenlabs">
              <input type="radio" name="tts_provider" id="providerElevenlabs" value="elevenlabs" <?php echo $ttsProvider === 'elevenlabs' ? 'checked' : ''; ?> onchange="toggleTTSProvider()">
              <div class="provider-icon" style="background:linear-gradient(135deg,#667eea,#764ba2);"><i class="fas fa-microphone-alt"></i></div>
              <strong style="font-size:0.85rem;">ElevenLabs</strong>
              <div class="text-muted" style="font-size:0.7rem;">Premium AI Voices</div>
            </label>
            <label class="tts-provider-btn <?php echo $ttsProvider === 'google_tts' ? 'active' : ''; ?>" id="labelGoogleTTS">
              <input type="radio" name="tts_provider" id="providerGoogleTTS" value="google_tts" <?php echo $ttsProvider === 'google_tts' ? 'checked' : ''; ?> onchange="toggleTTSProvider()">
              <div class="provider-icon" style="background:linear-gradient(135deg,#4285f4,#34a853);"><i class="fab fa-google"></i></div>
              <strong style="font-size:0.85rem;">Google Cloud</strong>
              <div class="text-muted" style="font-size:0.7rem;">Neural2 / WaveNet</div>
            </label>
            <label class="tts-provider-btn <?php echo $ttsProvider === 'edge_tts' ? 'active' : ''; ?>" id="labelEdgeTTS">
              <input type="radio" name="tts_provider" id="providerEdgeTTS" value="edge_tts" <?php echo $ttsProvider === 'edge_tts' ? 'checked' : ''; ?> onchange="toggleTTSProvider()">
              <div class="provider-icon" style="background:linear-gradient(135deg,#0078d4,#00bcf2);"><i class="fab fa-microsoft"></i></div>
              <strong style="font-size:0.85rem;">Edge TTS</strong>
              <div class="text-muted" style="font-size:0.7rem;">Free / No API Key</div>
            </label>
          </div>

          <?php
            $allAdminLangs = [
              'en'=>'English','hi'=>'Hindi','ta'=>'Tamil','te'=>'Telugu',
              'bn'=>'Bengali','mr'=>'Marathi','gu'=>'Gujarati','kn'=>'Kannada',
              'ml'=>'Malayalam','pa'=>'Punjabi','or'=>'Odia','as'=>'Assamese',
              'ur'=>'Urdu','ne'=>'Nepali','si'=>'Sinhala',
              'kok'=>'Konkani','sa'=>'Sanskrit','mai'=>'Maithili',
              'ks'=>'Kashmiri','sd'=>'Sindhi','mni'=>'Manipuri',
              'sat'=>'Santali','brx'=>'Bodo',
              'zh'=>'Chinese','ja'=>'Japanese','ko'=>'Korean',
              'id'=>'Indonesian','ms'=>'Malay','fil'=>'Filipino',
              'th'=>'Thai','vi'=>'Vietnamese','my'=>'Burmese',
              'km'=>'Khmer','lo'=>'Lao','jv'=>'Javanese',
              'su'=>'Sundanese','ceb'=>'Cebuano','mg'=>'Malagasy',
              'ar'=>'Arabic','fa'=>'Persian','he'=>'Hebrew',
              'ku'=>'Kurdish','ps'=>'Pashto','uz'=>'Uzbek',
              'kk'=>'Kazakh','az'=>'Azerbaijani','tg'=>'Tajik',
              'ky'=>'Kyrgyz','tk'=>'Turkmen',
              'fr'=>'French','es'=>'Spanish','de'=>'German',
              'pt'=>'Portuguese','it'=>'Italian','ru'=>'Russian',
              'pl'=>'Polish','nl'=>'Dutch','tr'=>'Turkish',
              'sv'=>'Swedish','uk'=>'Ukrainian','da'=>'Danish',
              'fi'=>'Finnish','nb'=>'Norwegian','cs'=>'Czech',
              'el'=>'Greek','ro'=>'Romanian','hu'=>'Hungarian',
              'sk'=>'Slovak','bg'=>'Bulgarian','hr'=>'Croatian',
              'af'=>'Afrikaans','ca'=>'Catalan','sq'=>'Albanian',
              'hy'=>'Armenian','be'=>'Belarusian','bs'=>'Bosnian',
              'et'=>'Estonian','eu'=>'Basque','gl'=>'Galician',
              'ka'=>'Georgian','is'=>'Icelandic','ga'=>'Irish',
              'lv'=>'Latvian','lt'=>'Lithuanian','mk'=>'Macedonian',
              'mt'=>'Maltese','mn'=>'Mongolian','sr'=>'Serbian',
              'sl'=>'Slovenian','cy'=>'Welsh','lb'=>'Luxembourgish',
              'eo'=>'Esperanto',
              'sw'=>'Swahili','am'=>'Amharic','ha'=>'Hausa',
              'yo'=>'Yoruba','ig'=>'Igbo','zu'=>'Zulu',
              'xh'=>'Xhosa','so'=>'Somali','ny'=>'Chichewa',
              'rw'=>'Kinyarwanda','sn'=>'Shona','st'=>'Sesotho',
            ];
            $indianCodes = ['en','hi','ta','te','bn','mr','gu','kn','ml','pa','or','as',
                            'ur','ne','si','kok','sa','mai','ks','sd','mni','sat','brx'];
            $savedEnabledRaw = $s['tts_enabled_languages'] ?? '';
            $savedEnabled = array_filter(array_map('trim', explode('|', $savedEnabledRaw)));
            $allEnabled = empty($savedEnabled);
            function isLangEnabled($code, $savedEnabled, $allEnabled) {
              return $allEnabled || in_array($code, $savedEnabled);
            }
          ?>
          <div class="p-3 rounded-3 mb-3" style="background:#f0fdf4;border:1px solid #bbf7d0;">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <div>
                <h6 class="mb-0" style="color:#15803d;font-size:0.9rem;"><i class="fas fa-language me-1"></i>Enabled Languages</h6>
                <small class="text-muted">Choose which languages appear in the Slide/Video Builder. When none are selected, all supported languages are available.</small>
              </div>
            </div>
            <div class="mb-2">
              <div class="fw-semibold small text-muted mb-1"><i class="fas fa-flag me-1"></i>Indian Languages + English</div>
              <div class="d-flex gap-2 mb-2 flex-wrap">
                <button type="button" class="btn btn-xs btn-outline-success rounded-pill px-2 py-0" style="font-size:0.72rem;" onclick="toggleLangGroup('indian',true)">Select All</button>
                <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0" style="font-size:0.72rem;" onclick="toggleLangGroup('indian',false)">Deselect All</button>
              </div>
              <div class="row g-1" id="langGroupIndian">
                <?php foreach ($allAdminLangs as $code => $name):
                  if (!in_array($code, $indianCodes)) continue;
                  $checked = isLangEnabled($code, $savedEnabled, $allEnabled) ? 'checked' : '';
                ?>
                <div class="col-6 col-md-4 col-lg-3">
                  <div class="form-check" style="margin:0;">
                    <input class="form-check-input lang-enable-cb indian-lang-cb" type="checkbox"
                           name="tts_enabled_languages[]" value="<?php echo $code; ?>"
                           id="ttsLang_<?php echo $code; ?>" <?php echo $checked; ?>>
                    <label class="form-check-label small" for="ttsLang_<?php echo $code; ?>"><?php echo $name; ?></label>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
            <div>
              <a class="fw-semibold small text-decoration-none d-block mb-1" data-bs-toggle="collapse"
                 href="#adminAdditionalLangs" role="button" aria-expanded="false" style="color:#15803d;">
                <i class="fas fa-globe me-1"></i>Additional Languages
                <span id="additionalLangCount" class="badge bg-success ms-1" style="font-size:0.65rem;">
                  <?php echo count($allAdminLangs) - count($indianCodes); ?>
                </span>
                <i class="fas fa-chevron-down ms-1" style="font-size:0.6rem;"></i>
              </a>
              <div class="collapse" id="adminAdditionalLangs">
                <div class="d-flex gap-2 mb-2 flex-wrap">
                  <button type="button" class="btn btn-xs btn-outline-success rounded-pill px-2 py-0" style="font-size:0.72rem;" onclick="toggleLangGroup('additional',true)">Select All</button>
                  <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0" style="font-size:0.72rem;" onclick="toggleLangGroup('additional',false)">Deselect All</button>
                </div>
                <div class="row g-1" id="langGroupAdditional">
                  <?php foreach ($allAdminLangs as $code => $name):
                    if (in_array($code, $indianCodes)) continue;
                    $checked = isLangEnabled($code, $savedEnabled, $allEnabled) ? 'checked' : '';
                  ?>
                  <div class="col-6 col-md-4 col-lg-3">
                    <div class="form-check" style="margin:0;">
                      <input class="form-check-input lang-enable-cb additional-lang-cb" type="checkbox"
                             name="tts_enabled_languages[]" value="<?php echo $code; ?>"
                             id="ttsLang_<?php echo $code; ?>" <?php echo $checked; ?>>
                      <label class="form-check-label small" for="ttsLang_<?php echo $code; ?>"><?php echo $name; ?></label>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>

          <div id="elevenLabsSection" style="<?php echo $ttsProvider !== 'elevenlabs' ? 'display:none;' : ''; ?>">
            <div class="p-3 rounded-3 mb-3" style="background:#f8f7ff;border:1px solid #e8e5ff;">
              <h6 class="mb-3" style="color:#667eea;font-size:0.9rem;"><i class="fas fa-microphone-alt me-1"></i>ElevenLabs Configuration</h6>
              <div class="form-floating-custom">
                <label>API Keys</label>
                <textarea class="form-control font-monospace" name="elevenlabs_api_key" rows="4" placeholder="Paste one API key per line&#10;sk_key1...&#10;sk_key2...&#10;sk_key3..." style="font-size:0.8rem;"><?php echo sanitize(str_replace('|', "\n", $s['elevenlabs_api_key'] ?? '')); ?></textarea>
                <small class="text-muted">One key per line. Auto-failover when quota exhausted.</small>
                <button type="button" class="btn btn-sm btn-outline-primary mt-2 rounded-pill" id="testApiKeysBtn" onclick="testApiKeys()">
                  <i class="fas fa-vial me-1"></i>Test API Keys
                </button>
                <div id="apiKeyTestResults" class="mt-2" style="display:none;"></div>
              </div>
              <div class="form-floating-custom">
                <label>Voice ID</label>
                <input type="text" class="form-control" name="elevenlabs_voice_id" value="<?php echo sanitize($s['elevenlabs_voice_id'] ?? '21m00Tcm4TlvDq8ikWAM'); ?>" placeholder="21m00Tcm4TlvDq8ikWAM">
                <small class="text-muted">Default: Rachel (21m00Tcm4TlvDq8ikWAM)</small>
              </div>
              <div class="form-floating-custom mb-0">
                <label>Model</label>
                <select class="form-select" name="elevenlabs_model">
                  <option value="eleven_multilingual_v2" <?php echo ($s['elevenlabs_model'] ?? '') === 'eleven_multilingual_v2' ? 'selected' : ''; ?>>Multilingual v2</option>
                  <option value="eleven_turbo_v2" <?php echo ($s['elevenlabs_model'] ?? '') === 'eleven_turbo_v2' ? 'selected' : ''; ?>>Turbo v2</option>
                </select>
              </div>
            </div>
          </div>

          <div id="googleTTSSection" style="<?php echo $ttsProvider !== 'google_tts' ? 'display:none;' : ''; ?>">
            <div class="p-3 rounded-3 mb-3" style="background:#f0fdf4;border:1px solid #bbf7d0;">
              <h6 class="mb-3" style="color:#16a34a;font-size:0.9rem;"><i class="fab fa-google me-1"></i>Google Cloud TTS Configuration</h6>
              <div class="form-floating-custom">
                <label>Google Cloud API Key</label>
                <input type="text" class="form-control font-monospace" name="google_tts_api_key" value="<?php echo sanitize($s['google_tts_api_key'] ?? ''); ?>" placeholder="AIzaSy..." style="font-size:0.85rem;">
                <small class="text-muted">Enable "Cloud Text-to-Speech API" in Google Cloud Console</small>
                <button type="button" class="btn btn-sm btn-outline-success mt-2 rounded-pill" id="testGoogleTTSBtn" onclick="testGoogleTTS()">
                  <i class="fas fa-vial me-1"></i>Test Google API Key
                </button>
                <div id="googleTTSTestResults" class="mt-2" style="display:none;"></div>
              </div>
              <div class="form-floating-custom">
                <label>Voice Quality</label>
                <select class="form-select" name="google_tts_voice_type" id="googleVoiceType">
                  <?php $vt = $s['google_tts_voice_type'] ?? 'Neural2'; ?>
                  <option value="Neural2" <?php echo $vt === 'Neural2' ? 'selected' : ''; ?>>Neural2 (High Quality - Recommended)</option>
                  <option value="WaveNet" <?php echo $vt === 'WaveNet' ? 'selected' : ''; ?>>WaveNet (Natural Sounding)</option>
                  <option value="Studio" <?php echo $vt === 'Studio' ? 'selected' : ''; ?>>Studio (Premium - Limited Languages)</option>
                </select>
              </div>
              <div class="form-floating-custom">
                <label>Default Voice Name</label>
                <input type="text" class="form-control" name="google_tts_voice_name" value="<?php echo sanitize($s['google_tts_voice_name'] ?? 'hi-IN-Neural2-A'); ?>" placeholder="hi-IN-Neural2-A">
                <small class="text-muted">Auto-mapped per language. This is fallback default.</small>
              </div>
              <div class="form-floating-custom mb-0">
                <label>Speaking Rate</label>
                <input type="range" class="form-range" name="google_tts_speaking_rate" id="speakingRateRange" min="0.5" max="2.0" step="0.1" value="<?php echo sanitize($s['google_tts_speaking_rate'] ?? '1.0'); ?>" oninput="document.getElementById('rateVal').textContent=this.value+'x'">
                <div class="d-flex justify-content-between small text-muted">
                  <span>Slow (0.5x)</span>
                  <span id="rateVal" class="fw-bold" style="color:#16a34a;"><?php echo sanitize($s['google_tts_speaking_rate'] ?? '1.0'); ?>x</span>
                  <span>Fast (2.0x)</span>
                </div>
              </div>
            </div>
          </div>

          <div id="edgeTTSSection" style="<?php echo $ttsProvider !== 'edge_tts' ? 'display:none;' : ''; ?>">
            <div class="p-3 rounded-3 mb-3" style="background:#eff6ff;border:1px solid #bfdbfe;">
              <h6 class="mb-3" style="color:#2563eb;font-size:0.9rem;"><i class="fab fa-microsoft me-1"></i>Microsoft Edge TTS Configuration</h6>
              <div class="alert alert-success py-2 small mb-3 rounded-pill text-center">
                <i class="fas fa-check-circle me-1"></i><strong>Free!</strong> No API key required.
              </div>
              <div class="form-floating-custom">
                <label>Default Voice</label>
                <select class="form-select" name="edge_tts_voice" id="edgeTTSVoice">
                  <?php $ev = $s['edge_tts_voice'] ?? 'auto'; ?>
                  <option value="auto" <?php echo $ev === 'auto' ? 'selected' : ''; ?>>Auto (per language)</option>
                  <optgroup label="Hindi / हिन्दी">
                    <option value="hi-IN-SwaraNeural" <?php echo $ev === 'hi-IN-SwaraNeural' ? 'selected' : ''; ?>>Swara (Female)</option>
                    <option value="hi-IN-MadhurNeural" <?php echo $ev === 'hi-IN-MadhurNeural' ? 'selected' : ''; ?>>Madhur (Male)</option>
                  </optgroup>
                  <optgroup label="English">
                    <option value="en-US-AriaNeural" <?php echo $ev === 'en-US-AriaNeural' ? 'selected' : ''; ?>>Aria (Female, US)</option>
                    <option value="en-US-GuyNeural" <?php echo $ev === 'en-US-GuyNeural' ? 'selected' : ''; ?>>Guy (Male, US)</option>
                    <option value="en-US-JennyNeural" <?php echo $ev === 'en-US-JennyNeural' ? 'selected' : ''; ?>>Jenny (Female, US)</option>
                    <option value="en-IN-NeerjaNeural" <?php echo $ev === 'en-IN-NeerjaNeural' ? 'selected' : ''; ?>>Neerja (Female, Indian English)</option>
                    <option value="en-IN-PrabhatNeural" <?php echo $ev === 'en-IN-PrabhatNeural' ? 'selected' : ''; ?>>Prabhat (Male, Indian English)</option>
                  </optgroup>
                  <optgroup label="Tamil / தமிழ்">
                    <option value="ta-IN-PallaviNeural" <?php echo $ev === 'ta-IN-PallaviNeural' ? 'selected' : ''; ?>>Pallavi (Female)</option>
                    <option value="ta-IN-ValluvarNeural" <?php echo $ev === 'ta-IN-ValluvarNeural' ? 'selected' : ''; ?>>Valluvar (Male)</option>
                  </optgroup>
                  <optgroup label="Telugu / తెలుగు">
                    <option value="te-IN-ShrutiNeural" <?php echo $ev === 'te-IN-ShrutiNeural' ? 'selected' : ''; ?>>Shruti (Female)</option>
                    <option value="te-IN-MohanNeural" <?php echo $ev === 'te-IN-MohanNeural' ? 'selected' : ''; ?>>Mohan (Male)</option>
                  </optgroup>
                  <optgroup label="Bengali / বাংলা">
                    <option value="bn-IN-TanishaaNeural" <?php echo $ev === 'bn-IN-TanishaaNeural' ? 'selected' : ''; ?>>Tanishaa (Female)</option>
                    <option value="bn-IN-BashkarNeural" <?php echo $ev === 'bn-IN-BashkarNeural' ? 'selected' : ''; ?>>Bashkar (Male)</option>
                  </optgroup>
                  <optgroup label="Marathi / मराठी">
                    <option value="mr-IN-AarohiNeural" <?php echo $ev === 'mr-IN-AarohiNeural' ? 'selected' : ''; ?>>Aarohi (Female)</option>
                    <option value="mr-IN-ManoharNeural" <?php echo $ev === 'mr-IN-ManoharNeural' ? 'selected' : ''; ?>>Manohar (Male)</option>
                  </optgroup>
                  <optgroup label="Gujarati / ગુજરાતી">
                    <option value="gu-IN-DhwaniNeural" <?php echo $ev === 'gu-IN-DhwaniNeural' ? 'selected' : ''; ?>>Dhwani (Female)</option>
                    <option value="gu-IN-NiranjanNeural" <?php echo $ev === 'gu-IN-NiranjanNeural' ? 'selected' : ''; ?>>Niranjan (Male)</option>
                  </optgroup>
                  <optgroup label="Kannada / ಕನ್ನಡ">
                    <option value="kn-IN-SapnaNeural" <?php echo $ev === 'kn-IN-SapnaNeural' ? 'selected' : ''; ?>>Sapna (Female)</option>
                    <option value="kn-IN-GaganNeural" <?php echo $ev === 'kn-IN-GaganNeural' ? 'selected' : ''; ?>>Gagan (Male)</option>
                  </optgroup>
                  <optgroup label="Malayalam / മലയാളം">
                    <option value="ml-IN-SobhanaNeural" <?php echo $ev === 'ml-IN-SobhanaNeural' ? 'selected' : ''; ?>>Sobhana (Female)</option>
                    <option value="ml-IN-MidhunNeural" <?php echo $ev === 'ml-IN-MidhunNeural' ? 'selected' : ''; ?>>Midhun (Male)</option>
                  </optgroup>
                  <optgroup label="Urdu / اردو">
                    <option value="ur-IN-GulNeural" <?php echo $ev === 'ur-IN-GulNeural' ? 'selected' : ''; ?>>Gul (Female)</option>
                    <option value="ur-IN-SalmanNeural" <?php echo $ev === 'ur-IN-SalmanNeural' ? 'selected' : ''; ?>>Salman (Male)</option>
                  </optgroup>
                </select>
                <small class="text-muted">When set to "Auto", voice is automatically selected per language.</small>
              </div>
              <div class="form-floating-custom">
                <label>Speaking Rate</label>
                <select class="form-select" name="edge_tts_rate" id="edgeTTSRate">
                  <?php $er = $s['edge_tts_rate'] ?? '+0%'; ?>
                  <option value="-50%" <?php echo $er === '-50%' ? 'selected' : ''; ?>>Very Slow (-50%)</option>
                  <option value="-25%" <?php echo $er === '-25%' ? 'selected' : ''; ?>>Slow (-25%)</option>
                  <option value="+0%" <?php echo $er === '+0%' ? 'selected' : ''; ?>>Normal</option>
                  <option value="+25%" <?php echo $er === '+25%' ? 'selected' : ''; ?>>Fast (+25%)</option>
                  <option value="+50%" <?php echo $er === '+50%' ? 'selected' : ''; ?>>Very Fast (+50%)</option>
                </select>
              </div>
              <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" onclick="testEdgeTTS()">
                <i class="fas fa-vial me-1"></i>Test Edge TTS
              </button>
              <div id="edgeTTSTestResults" class="mt-2" style="display:none;"></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6" id="section-demo">
      <div class="card settings-card">
        <div class="card-header-gradient gradient-demo">
          <div class="header-icon"><i class="fas fa-headphones"></i></div>
          <h5>TTS Demo</h5>
        </div>
        <div class="card-body">
          <div class="form-floating-custom">
            <label>Demo Text</label>
            <textarea class="form-control" id="demoText" rows="2" placeholder="Type text to hear...">SafeCore Safety Academy mein aapka swagat hai. Yeh ek demo hai.</textarea>
          </div>
          <div class="form-floating-custom">
            <label>Language</label>
            <select class="form-select" id="demoLang">
              <option value="en">English</option>
              <option value="hi" selected>हिन्दी (Hindi)</option>
              <option value="ta">தமிழ் (Tamil)</option>
              <option value="te">తెలుగు (Telugu)</option>
              <option value="bn">বাংলা (Bengali)</option>
              <option value="mr">मराठी (Marathi)</option>
              <option value="gu">ગુજરાતી (Gujarati)</option>
              <option value="kn">ಕನ್ನಡ (Kannada)</option>
              <option value="ml">മലയാളം (Malayalam)</option>
              <option value="pa">ਪੰਜਾਬੀ (Punjabi)</option>
              <option value="es">Español (Spanish)</option>
              <option value="fr">Français (French)</option>
              <option value="de">Deutsch (German)</option>
              <option value="ar">العربية (Arabic)</option>
              <option value="ja">日本語 (Japanese)</option>
              <option value="zh">中文 (Chinese)</option>
            </select>
          </div>
          <div class="d-flex gap-2 align-items-center">
            <button type="button" class="btn btn-primary rounded-pill px-4" id="demoPlayBtn" onclick="playTTSDemo()">
              <i class="fas fa-play me-1"></i>Generate & Play
            </button>
            <span id="demoProvider" class="badge bg-secondary rounded-pill" style="display:none;"></span>
          </div>
          <div id="demoAudioContainer" class="mt-3" style="display:none;">
            <audio id="demoAudio" controls class="w-100" style="height:40px;border-radius:20px;"></audio>
          </div>
          <div id="demoError" class="mt-2" style="display:none;"></div>
        </div>
      </div>
    </div>

  </div>

  <div class="sticky-save-bar">
    <button type="submit" class="btn btn-save"><i class="fas fa-save me-2"></i><?php echo sanitize($lang->get('common.save')); ?></button>
  </div>
</form>

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function toggleLangGroup(group, select) {
  var cls = group === 'indian' ? '.indian-lang-cb' : '.additional-lang-cb';
  document.querySelectorAll(cls).forEach(function(cb) { cb.checked = select; });
}

function toggleTTSProvider() {
  var isElevenlabs = document.getElementById('providerElevenlabs').checked;
  var isGoogle = document.getElementById('providerGoogleTTS').checked;
  var isEdge = document.getElementById('providerEdgeTTS').checked;
  document.getElementById('elevenLabsSection').style.display = isElevenlabs ? '' : 'none';
  document.getElementById('googleTTSSection').style.display = isGoogle ? '' : 'none';
  document.getElementById('edgeTTSSection').style.display = isEdge ? '' : 'none';
  document.getElementById('labelElevenlabs').classList.toggle('active', isElevenlabs);
  document.getElementById('labelGoogleTTS').classList.toggle('active', isGoogle);
  document.getElementById('labelEdgeTTS').classList.toggle('active', isEdge);
}

function testEdgeTTS() {
  var resDiv = document.getElementById('edgeTTSTestResults');
  resDiv.style.display = 'block';
  resDiv.innerHTML = '<div class="alert alert-info py-2 px-3 small mb-0 rounded-pill"><i class="fas fa-spinner fa-spin me-1"></i>Testing Edge TTS...</div>';
  fetch('/api/ppt', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action: 'test-edge-tts', csrf_token: csrfToken})
  }).then(function(r){ return r.json(); }).then(function(d) {
    if (d.success) {
      resDiv.innerHTML = '<div class="alert alert-success py-2 px-3 small mb-0 rounded-pill"><i class="fas fa-check-circle me-1"></i>' + d.message + '</div>';
    } else {
      resDiv.innerHTML = '<div class="alert alert-danger py-2 px-3 small mb-0 rounded-pill"><i class="fas fa-times-circle me-1"></i>' + (d.message || 'Test failed') + '</div>';
    }
  }).catch(function(e) {
    resDiv.innerHTML = '<div class="alert alert-danger py-2 px-3 small mb-0 rounded-pill">Error: ' + e.message + '</div>';
  });
}
toggleTTSProvider();

function testApiKeys() {
  var btn = document.getElementById('testApiKeysBtn');
  var results = document.getElementById('apiKeyTestResults');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Testing...';
  results.style.display = 'block';
  results.innerHTML = '<div class="text-muted small">Checking API keys...</div>';
  fetch('/api/ppt', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action: 'test-api-key', csrf_token: csrfToken})
  }).then(function(r){return r.json();}).then(function(d){
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-vial me-1"></i>Test API Keys';
    if (!d.data || !d.data.keys) {
      results.innerHTML = '<div class="alert alert-danger py-1 px-2 small mb-0">' + (d.message || 'Failed to test keys') + '</div>';
      return;
    }
    var html = '';
    var totalChars = 0;
    var validCount = 0;
    d.data.keys.forEach(function(k){
      if (k.status === 'valid') {
        totalChars += (k.characters_remaining || 0);
        validCount++;
        html += '<div class="alert alert-success py-1 px-2 small mb-1"><i class="fas fa-check-circle me-1"></i><code>' + k.key + '</code> - Valid (' + k.characters_remaining.toLocaleString() + ' chars remaining)</div>';
      } else {
        html += '<div class="alert alert-danger py-1 px-2 small mb-1"><i class="fas fa-times-circle me-1"></i><code>' + k.key + '</code> - ' + (k.message || 'Invalid') + '</div>';
      }
    });
    if (validCount > 1) {
      html += '<div class="alert alert-info py-1 px-2 small mb-0 fw-bold"><i class="fas fa-calculator me-1"></i>Total across ' + validCount + ' valid keys: ' + totalChars.toLocaleString() + ' chars remaining</div>';
    }
    results.innerHTML = html;
  }).catch(function(e){
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-vial me-1"></i>Test API Keys';
    results.innerHTML = '<div class="alert alert-danger py-1 px-2 small mb-0">Error: ' + e.message + '</div>';
  });
}

function testGoogleTTS() {
  var btn = document.getElementById('testGoogleTTSBtn');
  var results = document.getElementById('googleTTSTestResults');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Testing...';
  results.style.display = 'block';
  results.innerHTML = '<div class="text-muted small">Checking Google Cloud TTS API key...</div>';
  fetch('/api/ppt', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action: 'test-google-tts', csrf_token: csrfToken})
  }).then(function(r){return r.json();}).then(function(d){
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-vial me-1"></i>Test Google API Key';
    if (d.success) {
      results.innerHTML = '<div class="alert alert-success py-1 px-2 small mb-0"><i class="fas fa-check-circle me-1"></i>' + d.message + '</div>';
    } else {
      results.innerHTML = '<div class="alert alert-danger py-1 px-2 small mb-0"><i class="fas fa-times-circle me-1"></i>' + (d.message || 'Failed') + '</div>';
    }
  }).catch(function(e){
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-vial me-1"></i>Test Google API Key';
    results.innerHTML = '<div class="alert alert-danger py-1 px-2 small mb-0">Error: ' + e.message + '</div>';
  });
}

function playTTSDemo() {
  var btn = document.getElementById('demoPlayBtn');
  var audioContainer = document.getElementById('demoAudioContainer');
  var audio = document.getElementById('demoAudio');
  var errDiv = document.getElementById('demoError');
  var providerBadge = document.getElementById('demoProvider');
  var text = document.getElementById('demoText').value.trim();
  var lang = document.getElementById('demoLang').value;

  if (!text) { toastr.warning('Please enter demo text'); return; }

  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Generating...';
  errDiv.style.display = 'none';
  audioContainer.style.display = 'none';

  fetch('/api/ppt', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action: 'test-tts-demo', text: text, lang: lang, csrf_token: csrfToken})
  }).then(function(r){return r.json();}).then(function(d){
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-play me-1"></i>Generate & Play';
    if (d.success && d.audio_url) {
      var fullUrl = window.location.origin + d.audio_url;
      audioContainer.style.display = 'block';
      providerBadge.style.display = 'inline-block';
      providerBadge.textContent = d.provider || 'TTS';
      providerBadge.className = 'badge rounded-pill ' + (d.provider && d.provider.includes('Google') ? 'bg-success' : 'bg-primary');
      toastr.success('Audio generated via ' + (d.provider || 'TTS'));
      fetch(fullUrl).then(function(resp){ return resp.blob(); }).then(function(blob){
        var blobUrl = URL.createObjectURL(blob);
        audioContainer.innerHTML = '<audio controls autoplay class="w-100" style="height:40px;border-radius:20px;" src="' + blobUrl + '"></audio><div class="mt-2"><a href="' + fullUrl + '" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill"><i class="fas fa-external-link-alt me-1"></i>Open Audio</a></div>';
      }).catch(function(){
        audioContainer.innerHTML = '<div class="mt-2"><a href="' + fullUrl + '" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill"><i class="fas fa-play me-1"></i>Play Audio</a></div>';
      });
    } else {
      errDiv.style.display = 'block';
      errDiv.innerHTML = '<div class="alert alert-danger py-2 px-3 small mb-0"><i class="fas fa-exclamation-triangle me-1"></i>' + (d.message || 'Audio generation failed') + '</div>';
      toastr.error(d.message || 'Audio generation failed');
    }
  }).catch(function(e){
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-play me-1"></i>Generate & Play';
    errDiv.style.display = 'block';
    errDiv.innerHTML = '<div class="alert alert-danger py-2 px-3 small mb-0">Error: ' + e.message + '</div>';
  });
}

function previewSigUpload(input) {
  if (!input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = function(e) {
    const preview = document.getElementById('sigNewPreview');
    const img = document.getElementById('sigNewPreviewImg');
    if (preview) preview.classList.remove('d-none');
    if (img) img.src = e.target.result;
  };
  reader.readAsDataURL(input.files[0]);
}

var _pickedPlatform = {};

function showAddSocialPanel() {
  document.getElementById('addSocialPanel').classList.remove('d-none');
  document.getElementById('addSocialFields').classList.add('d-none');
  _pickedPlatform = {};
}
function cancelAddSocial() {
  document.getElementById('addSocialPanel').classList.add('d-none');
  _pickedPlatform = {};
}
function pickPlatform(btn) {
  _pickedPlatform = {
    key:   btn.dataset.key,
    label: btn.dataset.label,
    icon:  btn.dataset.icon,
    color: btn.dataset.color,
    ph:    btn.dataset.ph
  };
  document.querySelectorAll('.platform-pick-btn').forEach(function(b){ b.classList.remove('active'); });
  btn.classList.add('active');
  var iconEl = document.getElementById('addSocialIcon');
  iconEl.style.background = _pickedPlatform.color;
  iconEl.innerHTML = '<i class="' + _pickedPlatform.icon + '"></i>';
  document.getElementById('addSocialLabel').textContent = _pickedPlatform.key === 'custom' ? '' : _pickedPlatform.label;
  var customKey = document.getElementById('addSocialCustomKey');
  customKey.classList.toggle('d-none', _pickedPlatform.key !== 'custom');
  document.getElementById('addSocialUrl').value = '';
  document.getElementById('addSocialUrl').placeholder = _pickedPlatform.ph;
  document.getElementById('addSocialFields').classList.remove('d-none');
}
function confirmAddSocial() {
  var key = _pickedPlatform.key === 'custom'
    ? document.getElementById('addSocialCustomKey').value.trim().toLowerCase().replace(/[^a-z0-9_-]/g,'')
    : _pickedPlatform.key;
  var url = document.getElementById('addSocialUrl').value.trim();
  if (!key) { alert('Please enter a platform key.'); return; }
  if (!url) { alert('Please enter a URL.'); return; }
  var existing = document.querySelector('#socialLinksList [data-key="' + key + '"]');
  if (existing) { existing.querySelector('input[name="social_link_val[]"]').value = url; cancelAddSocial(); return; }
  var knownMeta = {
    facebook:{'color':'#1877f2','icon':'fab fa-facebook-f','label':'Facebook'},
    twitter:{'color':'#1da1f2','icon':'fab fa-twitter','label':'Twitter / X'},
    instagram:{'color':'#e1306c','icon':'fab fa-instagram','label':'Instagram'},
    linkedin:{'color':'#0a66c2','icon':'fab fa-linkedin-in','label':'LinkedIn'},
    youtube:{'color':'#ff0000','icon':'fab fa-youtube','label':'YouTube'},
    whatsapp:{'color':'#25d366','icon':'fab fa-whatsapp','label':'WhatsApp'},
    telegram:{'color':'#2ca5e0','icon':'fab fa-telegram-plane','label':'Telegram'},
    tiktok:{'color':'#010101','icon':'fab fa-tiktok','label':'TikTok'},
    pinterest:{'color':'#e60023','icon':'fab fa-pinterest','label':'Pinterest'},
    github:{'color':'#333333','icon':'fab fa-github','label':'GitHub'},
    website:{'color':'#6c757d','icon':'fas fa-globe','label':'Website'}
  };
  var meta = knownMeta[key] || {color: _pickedPlatform.color||'#6c757d', icon: _pickedPlatform.icon||'fas fa-link', label: key.charAt(0).toUpperCase()+key.slice(1)};
  var row = document.createElement('div');
  row.className = 'social-link-row d-flex align-items-center gap-2 mb-2';
  row.dataset.key = key;
  row.innerHTML =
    '<span class="label-icon flex-shrink-0" style="background:'+meta.color+';width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;color:#fff;font-size:0.85rem;"><i class="'+meta.icon+'"></i></span>' +
    '<span class="flex-shrink-0" style="width:100px;font-size:0.85rem;font-weight:600;">'+meta.label+'</span>' +
    '<input type="hidden" name="social_link_key[]" value="'+key+'">' +
    '<input type="url" class="form-control form-control-sm" name="social_link_val[]" value="'+url+'" placeholder="https://...">' +
    '<button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0" onclick="removeSocialRow(this)" title="Remove"><i class="fas fa-times"></i></button>';
  document.getElementById('socialLinksList').appendChild(row);
  cancelAddSocial();
}
function removeSocialRow(btn) {
  btn.closest('.social-link-row').remove();
}

function removeSig() {
  document.getElementById('existingSigUrl').value = '';
  const wrap = document.getElementById('currentSigPreviewWrap');
  if (wrap) wrap.remove();
}

function previewSig2Upload(input) {
  if (!input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = function(e) {
    const preview = document.getElementById('sig2NewPreview');
    const img = document.getElementById('sig2NewPreviewImg');
    if (preview) preview.classList.remove('d-none');
    if (img) img.src = e.target.result;
  };
  reader.readAsDataURL(input.files[0]);
}

function removeSig2() {
  document.getElementById('existingSigUrl2').value = '';
  const wrap = document.getElementById('currentSig2PreviewWrap');
  if (wrap) wrap.remove();
}

function selectPremadeLogo(el) {
  const logoUrl = el.getAttribute('data-logo-url');
  if (!logoUrl) return;

  document.querySelectorAll('.logo-gallery-item').forEach(c => {
    c.classList.remove('active');
    const badge = c.querySelector('.check-badge');
    if (badge) badge.remove();
  });

  el.classList.add('active');
  const badge = document.createElement('span');
  badge.className = 'check-badge';
  badge.innerHTML = '<i class="fas fa-check"></i>';
  el.appendChild(badge);

  fetch('/api/auth', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
    body: JSON.stringify({action: 'select_logo', logo_url: logoUrl, csrf_token: csrfToken})
  }).then(r => r.json()).then(d => {
    if (d.success) {
      toastr.success('Logo updated!');
      const preview = document.getElementById('currentLogoPreview');
      if (preview) {
        preview.src = logoUrl;
      } else {
        location.reload();
      }
    } else {
      toastr.error(d.message || 'Failed to update logo');
    }
  }).catch(() => toastr.error('Network error'));
}

document.getElementById('settingsForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  formData.append('csrf_token', csrfToken);
  fetch('/api/auth', {
    method: 'POST',
    headers: {'X-CSRF-TOKEN': csrfToken},
    body: formData
  }).then(r=>r.json()).then(d=>{
    if(d.success) {
      toastr.success(d.message||'Settings saved');
      setTimeout(function(){ location.reload(); }, 800);
    }
    else toastr.error(d.error||'Error saving settings');
  });
});

function selectTemplate(tplId) {
  document.getElementById('homepageTemplateInput').value = tplId;
  document.querySelectorAll('.tpl-select-card').forEach(function(c) {
    c.classList.remove('tpl-active');
    var badge = c.querySelector('.active-badge');
    if (badge) badge.remove();
  });
  var sel = document.querySelector('.tpl-select-card[data-tpl="' + tplId + '"]');
  if (sel) {
    sel.classList.add('tpl-active');
    var badge = document.createElement('span');
    badge.className = 'active-badge';
    badge.innerHTML = '<i class="fas fa-check me-1"></i>Active';
    sel.appendChild(badge);
  }
}

document.querySelectorAll('.section-nav a').forEach(function(a) {
  a.addEventListener('click', function(e) {
    e.preventDefault();
    var target = document.querySelector(this.getAttribute('href'));
    if (target) {
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
