<?php
global $db, $auth, $lang;
$pageTitle = 'SEO Settings';

$settings = $db->getAll('site_settings');
$s = !empty($settings) ? $settings[0] : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
        flash('error', 'Invalid CSRF token');
        redirect('/admin/seo-settings');
    }

    $updateData = [
        'ga4_id' => trim($_POST['ga4_id'] ?? ''),
        'gtm_id' => trim($_POST['gtm_id'] ?? ''),
        'gsc_verification' => trim($_POST['gsc_verification'] ?? ''),
        'fb_pixel_id' => trim($_POST['fb_pixel_id'] ?? ''),
        'custom_head_scripts' => $_POST['custom_head_scripts'] ?? '',
        'seo_title' => trim($_POST['seo_title'] ?? ''),
        'seo_description' => trim($_POST['seo_description'] ?? ''),
        'seo_keywords' => trim($_POST['seo_keywords'] ?? ''),
        'updated_at' => date('Y-m-d H:i:s'),
    ];

    if (!empty($_FILES['default_og_image']['name'])) {
        $uploadDir = UPLOAD_DIR . '/img/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['default_og_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (in_array($ext, $allowed)) {
            $filename = 'og_' . bin2hex(random_bytes(4)) . '.' . $ext;
            move_uploaded_file($_FILES['default_og_image']['tmp_name'], $uploadDir . $filename);
            $updateData['default_og_image'] = '/uploads/img/' . $filename;
        }
    }

    if (!empty($s['id'])) {
        $db->update('site_settings', $s['id'], $updateData);
    }

    flash('success', 'SEO settings saved successfully');
    redirect('/admin/seo-settings');
}

$s = $db->getAll('site_settings');
$s = !empty($s) ? $s[0] : [];

ob_start();
?>

<div class="container-fluid py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4 class="mb-1"><i class="fas fa-search-plus me-2"></i>SEO & Tracking Settings</h4>
      <p class="text-muted mb-0">Configure search engine optimization and analytics tracking</p>
    </div>
  </div>

  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">

    <div class="row g-4">
      <div class="col-lg-6">
        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white">
            <h6 class="mb-0"><i class="fab fa-google me-2"></i>Google Services</h6>
          </div>
          <div class="card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Google Analytics 4 (GA4) Measurement ID</label>
              <input type="text" class="form-control" name="ga4_id" value="<?php echo sanitize($s['ga4_id'] ?? ''); ?>" placeholder="G-XXXXXXXXXX">
              <small class="text-muted">Enter your GA4 Measurement ID to track website traffic</small>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Google Tag Manager Container ID</label>
              <input type="text" class="form-control" name="gtm_id" value="<?php echo sanitize($s['gtm_id'] ?? ''); ?>" placeholder="GTM-XXXXXXX">
              <small class="text-muted">GTM container for managing all tracking tags</small>
            </div>
            <div class="mb-0">
              <label class="form-label fw-semibold">Google Search Console Verification</label>
              <input type="text" class="form-control" name="gsc_verification" value="<?php echo sanitize($s['gsc_verification'] ?? ''); ?>" placeholder="verification_token">
              <small class="text-muted">Meta tag content value for Search Console verification</small>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white">
            <h6 class="mb-0"><i class="fab fa-facebook me-2"></i>Social & Third-Party</h6>
          </div>
          <div class="card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Facebook Pixel ID</label>
              <input type="text" class="form-control" name="fb_pixel_id" value="<?php echo sanitize($s['fb_pixel_id'] ?? ''); ?>" placeholder="Enter Pixel ID">
              <small class="text-muted">Track Facebook ad conversions and build audiences</small>
            </div>
            <div class="mb-0">
              <label class="form-label fw-semibold">Custom Head Scripts</label>
              <textarea class="form-control" name="custom_head_scripts" rows="5" placeholder="<!-- Paste any tracking scripts here -->"><?php echo htmlspecialchars($s['custom_head_scripts'] ?? ''); ?></textarea>
              <small class="text-muted">Custom HTML/JavaScript injected into the &lt;head&gt; of every page</small>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card shadow-sm">
          <div class="card-header bg-success text-white">
            <h6 class="mb-0"><i class="fas fa-search me-2"></i>Default SEO Meta Tags</h6>
          </div>
          <div class="card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Default SEO Title</label>
              <input type="text" class="form-control" name="seo_title" value="<?php echo sanitize($s['seo_title'] ?? ''); ?>" placeholder="SafeCore Safety Academy">
              <small class="text-muted">Used as fallback title for pages without specific titles</small>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Default Meta Description</label>
              <textarea class="form-control" name="seo_description" rows="3" placeholder="Describe your academy..."><?php echo sanitize($s['seo_description'] ?? ''); ?></textarea>
              <small class="text-muted">Recommended: 150-160 characters</small>
            </div>
            <div class="mb-0">
              <label class="form-label fw-semibold">Meta Keywords</label>
              <input type="text" class="form-control" name="seo_keywords" value="<?php echo sanitize($s['seo_keywords'] ?? ''); ?>" placeholder="safety, training, courses...">
              <small class="text-muted">Comma-separated keywords</small>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card shadow-sm">
          <div class="card-header bg-success text-white">
            <h6 class="mb-0"><i class="fas fa-image me-2"></i>Social Sharing Image</h6>
          </div>
          <div class="card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Default Open Graph Image</label>
              <?php if (!empty($s['default_og_image'])): ?>
                <div class="mb-2">
                  <img src="<?php echo sanitize($s['default_og_image']); ?>" alt="Current OG Image" class="img-thumbnail" style="max-height:120px;">
                </div>
              <?php endif; ?>
              <input type="file" class="form-control" name="default_og_image" accept="image/*">
              <small class="text-muted">Recommended: 1200x630px. Used when sharing links on social media</small>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="mt-4 text-end">
      <button type="submit" class="btn btn-primary btn-lg">
        <i class="fas fa-save me-2"></i>Save SEO Settings
      </button>
    </div>
  </form>

  <div class="card shadow-sm mt-4">
    <div class="card-header bg-info text-white">
      <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>SEO Status</h6>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-4">
          <div class="d-flex align-items-center">
            <i class="fas fa-check-circle text-success me-2 fs-5"></i>
            <div>
              <strong>Sitemap</strong><br>
              <small class="text-muted"><a href="/sitemap.xml" target="_blank">/sitemap.xml</a> - Auto-generated</small>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="d-flex align-items-center">
            <i class="fas fa-check-circle text-success me-2 fs-5"></i>
            <div>
              <strong>Robots.txt</strong><br>
              <small class="text-muted"><a href="/robots.txt" target="_blank">/robots.txt</a> - Configured</small>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="d-flex align-items-center">
            <i class="fas <?php echo !empty($s['ga4_id']) ? 'fa-check-circle text-success' : 'fa-times-circle text-warning'; ?> me-2 fs-5"></i>
            <div>
              <strong>Google Analytics</strong><br>
              <small class="text-muted"><?php echo !empty($s['ga4_id']) ? 'Connected: ' . sanitize($s['ga4_id']) : 'Not configured'; ?></small>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="d-flex align-items-center">
            <i class="fas <?php echo !empty($s['gtm_id']) ? 'fa-check-circle text-success' : 'fa-times-circle text-warning'; ?> me-2 fs-5"></i>
            <div>
              <strong>Tag Manager</strong><br>
              <small class="text-muted"><?php echo !empty($s['gtm_id']) ? 'Connected: ' . sanitize($s['gtm_id']) : 'Not configured'; ?></small>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="d-flex align-items-center">
            <i class="fas <?php echo !empty($s['fb_pixel_id']) ? 'fa-check-circle text-success' : 'fa-times-circle text-warning'; ?> me-2 fs-5"></i>
            <div>
              <strong>Facebook Pixel</strong><br>
              <small class="text-muted"><?php echo !empty($s['fb_pixel_id']) ? 'Connected' : 'Not configured'; ?></small>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="d-flex align-items-center">
            <i class="fas fa-check-circle text-success me-2 fs-5"></i>
            <div>
              <strong>Structured Data</strong><br>
              <small class="text-muted">Schema.org JSON-LD active</small>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
