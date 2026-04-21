<?php
if (!defined('BASE_PATH')) {
    require_once __DIR__ . '/config.php';
}

$setupFlagFile = BASE_PATH . '/data/install_complete.flag';
$setupDone = file_exists($setupFlagFile);

if ($setupDone) {
    if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Admin Required</title>'
            . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">'
            . '</head><body class="d-flex align-items-center justify-content-center vh-100 bg-light">'
            . '<div class="text-center"><h3>Admin Login Required</h3>'
            . '<p class="text-muted">Setup is complete. Log in as admin to access this page.</p>'
            . '<a href="/auth/login" class="btn btn-primary mt-2">Login as Admin</a></div></body></html>';
        exit;
    }
}

$dirsCreated = false;
$dirErrors   = [];
$flagMarked  = false;

$requiredDirs = [
    'data',
    'data/sessions',
    'uploads',
    'uploads/accreditations',
    'uploads/avatars',
    'uploads/blog',
    'uploads/builder_audio',
    'uploads/builder_images',
    'uploads/builder_slides',
    'uploads/cert-uploads',
    'uploads/chat_audio',
    'uploads/gallery',
    'uploads/img',
    'uploads/payment_proofs',
    'uploads/pdfs',
    'uploads/ppt',
    'uploads/ppt_audio',
    'uploads/ppt_data',
    'uploads/ppt_slides',
    'uploads/ppt_video',
    'uploads/recordings',
    'uploads/study_content',
    'uploads/trades',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfOk = verify_csrf($_POST);

    if (!$csrfOk) {
        $dirErrors[] = 'Invalid CSRF token.';
    } elseif (($_POST['action'] ?? '') === 'create_dirs') {
        foreach ($requiredDirs as $dir) {
            $fullPath = BASE_PATH . '/' . $dir;
            if (!is_dir($fullPath)) {
                if (!@mkdir($fullPath, 0755, true)) {
                    $dirErrors[] = 'Could not create: ' . htmlspecialchars($dir);
                }
            }
        }
        $dirsCreated = empty($dirErrors);
    } elseif (($_POST['action'] ?? '') === 'mark_complete') {
        if (!$setupDone) {
            file_put_contents($setupFlagFile, date('Y-m-d H:i:s'));
            $flagMarked = true;
            $setupDone  = true;
        }
    }
}

function checkExt(string $ext): bool {
    return extension_loaded($ext);
}

function shellExecEnabled(): bool {
    $disabled = array_map('trim', explode(',', ini_get('disable_functions')));
    return function_exists('shell_exec') && !in_array('shell_exec', $disabled);
}

function execEnabled(): bool {
    $disabled = array_map('trim', explode(',', ini_get('disable_functions')));
    return function_exists('exec') && !in_array('exec', $disabled);
}

function procOpenEnabled(): bool {
    $disabled = array_map('trim', explode(',', ini_get('disable_functions')));
    return function_exists('proc_open') && !in_array('proc_open', $disabled);
}

function findBinaryPath(string $name): string {
    $disabled = array_map('trim', explode(',', ini_get('disable_functions')));
    if (function_exists('shell_exec') && !in_array('shell_exec', $disabled)) {
        $result = @shell_exec('which ' . escapeshellarg($name) . ' 2>/dev/null');
        if ($result !== null && $result !== false) {
            $path = trim($result);
            if ($path !== '' && file_exists($path)) return $path;
        }
    }
    return '';
}

$phpOk  = version_compare(phpversion(), '8.2.0', '>=');
$phpVer = phpversion();

$extChecks = [
    'json'     => ['label' => 'json',     'required' => true,  'note' => 'JSON encode/decode'],
    'mbstring' => ['label' => 'mbstring', 'required' => true,  'note' => 'Multibyte string functions'],
    'curl'     => ['label' => 'curl',     'required' => true,  'note' => 'HTTP requests (translation, external APIs)'],
    'fileinfo' => ['label' => 'fileinfo', 'required' => true,  'note' => 'File MIME type detection for uploads'],
    'zip'      => ['label' => 'zip',      'required' => true,  'note' => 'PPTX file parsing'],
    'gd'       => ['label' => 'gd',       'required' => true,  'note' => 'Slide image generation (imagepng, imagettftext)'],
    'dom'      => ['label' => 'dom',      'required' => true,  'note' => 'PPTX XML parsing'],
    'libxml'   => ['label' => 'libxml',   'required' => true,  'note' => 'XML support (required by dom)'],
    'session'  => ['label' => 'session',  'required' => true,  'note' => 'User sessions'],
    'openssl'  => ['label' => 'openssl',  'required' => true,  'note' => 'CSRF tokens, random bytes'],
    'pdo'      => ['label' => 'pdo',      'required' => false, 'note' => 'Not used (CSV flat-file storage)'],
    'intl'     => ['label' => 'intl',     'required' => false, 'note' => 'Improved Unicode handling (optional)'],
];

$pythonBinInstall = PYTHON_BIN;
$edgeTtsInstall   = EDGE_TTS_BIN;

$pythonPath   = file_exists($pythonBinInstall) ? $pythonBinInstall : findBinaryPath('python3');
$edgeTtsPath  = file_exists($edgeTtsInstall)   ? $edgeTtsInstall  : findBinaryPath('edge-tts');
$pythonFound  = !empty($pythonPath);
$edgeTtsFound = !empty($edgeTtsPath);

$loPath       = findBinaryPath('libreoffice') ?: findBinaryPath('soffice');
$loFound      = !empty($loPath);
$pdftoppmPath = findBinaryPath('pdftoppm');
$pdftoppmFound = !empty($pdftoppmPath);

$htaccessOk   = file_exists(BASE_PATH . '/.htaccess');
$uploadWritable = is_dir(BASE_PATH . '/uploads') && is_writable(BASE_PATH . '/uploads');
$dataWritable   = is_dir(BASE_PATH . '/data')    && is_writable(BASE_PATH . '/data');

function statusBadge(bool $ok, string $labelOk = 'OK', string $labelFail = 'Missing', bool $isOptional = false): string {
    if ($ok) {
        return '<span class="badge bg-success"><i class="fas fa-check me-1"></i>' . htmlspecialchars($labelOk) . '</span>';
    }
    if ($isOptional) {
        return '<span class="badge bg-warning text-dark"><i class="fas fa-exclamation-triangle me-1"></i>' . htmlspecialchars($labelFail) . '</span>';
    }
    return '<span class="badge bg-danger"><i class="fas fa-times me-1"></i>' . htmlspecialchars($labelFail) . '</span>';
}

$csrfToken = $_SESSION['csrf_token'] ?? '';

$requiredFailing = [];
if (!$phpOk) $requiredFailing[] = 'PHP 8.2+';
foreach ($extChecks as $ext => $info) {
    if ($info['required'] && !checkExt($ext)) $requiredFailing[] = $ext . ' extension';
}
if (!$uploadWritable) $requiredFailing[] = 'uploads/ writable';
if (!$dataWritable)   $requiredFailing[] = 'data/ writable';
if (!$htaccessOk)     $requiredFailing[] = '.htaccess present';

$missingDirs = array_filter($requiredDirs, fn($d) => !is_dir(BASE_PATH . '/' . $d));
$allReady    = empty($requiredFailing) && empty($missingDirs);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Server Setup Check &mdash; <?= htmlspecialchars($siteName) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; }
.setup-card { max-width: 960px; margin: 40px auto; }
.hero { background: linear-gradient(135deg, #1a237e 0%, #283593 50%, #3949ab 100%); color: white; border-radius: 12px 12px 0 0; padding: 28px 32px; }
.section-title { font-size: 1rem; font-weight: 700; color: #344; margin-bottom: 12px; border-bottom: 2px solid #e0e6ef; padding-bottom: 6px; }
.check-row { display: flex; align-items: center; gap: 10px; padding: 8px 0; border-bottom: 1px solid #f0f0f0; font-size: 0.9rem; }
.check-label { min-width: 220px; font-weight: 500; color: #333; }
.check-note { color: #888; font-size: 0.82rem; }
.dir-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 6px; margin-top: 10px; }
.dir-item { display: flex; align-items: center; gap: 6px; font-size: 0.82rem; padding: 4px 8px; border-radius: 6px; }
.dir-ok { background: #d4edda; color: #155724; }
.dir-missing { background: #fff3cd; color: #856404; }
code { background: #f1f3f5; padding: 1px 5px; border-radius: 4px; font-size: 0.85em; }
.first-run-banner { background: #e8f4fd; border: 1px solid #b3d7f0; border-radius: 8px; padding: 14px 18px; margin-bottom: 20px; }
</style>
</head>
<body>
<div class="setup-card">
    <div class="hero">
        <h2 class="mb-1"><i class="fas fa-server me-2"></i>Server Setup Check</h2>
        <p class="mb-0 opacity-75"><?= htmlspecialchars($siteName) ?> &mdash; Deployment Health Report</p>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius:0 0 12px 12px;">
    <div class="card-body p-4">

        <?php if (!$setupDone): ?>
        <div class="first-run-banner">
            <i class="fas fa-tools me-2 text-primary"></i>
            <strong>Initial Setup Mode</strong> &mdash; This page is publicly accessible until you click
            <em>Mark Setup Complete</em> below. After that, admin login is required to view it again.
        </div>
        <?php endif; ?>

        <?php if ($flagMarked): ?>
        <div class="alert alert-success"><i class="fas fa-lock me-2"></i><strong>Setup marked as complete.</strong> This page now requires admin login.</div>
        <?php endif; ?>

        <?php if ($dirsCreated): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>All required directories were created successfully.</div>
        <?php elseif (!empty($dirErrors)): ?>
        <div class="alert alert-danger"><i class="fas fa-times-circle me-2"></i><strong>Some directories could not be created:</strong><br><?= implode('<br>', $dirErrors) ?></div>
        <?php endif; ?>

        <!-- PHP Version -->
        <div class="section-title"><i class="fab fa-php me-1"></i>PHP Version</div>
        <div class="check-row">
            <span class="check-label">PHP Version</span>
            <?= statusBadge($phpOk, $phpVer, $phpVer . ' (need 8.2+)') ?>
            <span class="check-note">Minimum required: 8.2</span>
        </div>

        <!-- PHP Extensions -->
        <div class="section-title mt-4"><i class="fas fa-puzzle-piece me-1"></i>PHP Extensions</div>
        <?php foreach ($extChecks as $ext => $info): ?>
        <div class="check-row">
            <span class="check-label"><code><?= htmlspecialchars($info['label']) ?></code></span>
            <?php
            $loaded = checkExt($ext);
            echo statusBadge($loaded, 'Loaded', $info['required'] ? 'NOT LOADED' : 'Not loaded', !$info['required']);
            ?>
            <span class="check-note"><?= htmlspecialchars($info['note']) ?></span>
        </div>
        <?php endforeach; ?>

        <!-- Shell Functions -->
        <div class="section-title mt-4"><i class="fas fa-terminal me-1"></i>Shell Functions</div>
        <div class="check-row">
            <span class="check-label"><code>shell_exec()</code></span>
            <?= statusBadge(shellExecEnabled(), 'Enabled', 'Disabled — TTS will not work', true) ?>
            <span class="check-note">Required for TTS audio generation</span>
        </div>
        <div class="check-row">
            <span class="check-label"><code>exec()</code></span>
            <?= statusBadge(execEnabled(), 'Enabled', 'Disabled', true) ?>
            <span class="check-note">Used for LibreOffice PPT conversion</span>
        </div>
        <div class="check-row">
            <span class="check-label"><code>proc_open()</code></span>
            <?= statusBadge(procOpenEnabled(), 'Enabled', 'Disabled', true) ?>
            <span class="check-note">Optional — improves TTS streaming</span>
        </div>

        <!-- Python / TTS -->
        <div class="section-title mt-4"><i class="fas fa-microphone me-1"></i>Text-to-Speech (Edge TTS)</div>
        <div class="check-row">
            <span class="check-label">python3</span>
            <?= statusBadge($pythonFound, 'Found', 'Not found', true) ?>
            <span class="check-note"><code><?= htmlspecialchars($pythonFound ? $pythonPath : PYTHON_BIN) ?></code></span>
        </div>
        <div class="check-row">
            <span class="check-label">edge-tts</span>
            <?= statusBadge($edgeTtsFound, 'Found', 'Not found — TTS disabled', true) ?>
            <span class="check-note"><code><?= htmlspecialchars($edgeTtsFound ? $edgeTtsPath : EDGE_TTS_BIN) ?></code></span>
        </div>
        <?php if (!$edgeTtsFound): ?>
        <div class="alert alert-info mt-2 mb-0 py-2 px-3" style="font-size:0.85rem;">
            <i class="fas fa-info-circle me-1"></i>
            Install via SSH: <code>pip install edge-tts</code> &nbsp;|&nbsp;
            Or use <a href="/install_edge_tts.php">the TTS installer page</a>.
        </div>
        <?php endif; ?>

        <!-- LibreOffice / PPT conversion -->
        <div class="section-title mt-4"><i class="fas fa-file-powerpoint me-1"></i>PPT-to-Image Conversion</div>
        <div class="check-row">
            <span class="check-label">LibreOffice / soffice</span>
            <?= statusBadge($loFound, 'Found: ' . ($loPath ?: ''), 'Not found (text fallback used)', true) ?>
            <span class="check-note">Converts uploaded PPTX files to slide images</span>
        </div>
        <div class="check-row">
            <span class="check-label">pdftoppm</span>
            <?= statusBadge($pdftoppmFound, 'Found: ' . ($pdftoppmPath ?: ''), 'Not found (text fallback used)', true) ?>
            <span class="check-note">Converts PDF pages to PNG slides</span>
        </div>
        <?php if (!$loFound || !$pdftoppmFound): ?>
        <div class="alert alert-info mt-2 mb-0 py-2 px-3" style="font-size:0.85rem;">
            <i class="fas fa-info-circle me-1"></i>
            Without LibreOffice, PPTX slides are rendered as text-based images using GD. All core features still work.
            Ubuntu/Debian: <code>apt install libreoffice poppler-utils</code>
        </div>
        <?php endif; ?>

        <!-- Routing -->
        <div class="section-title mt-4"><i class="fas fa-route me-1"></i>Routing</div>
        <div class="check-row">
            <span class="check-label">.htaccess file</span>
            <?= statusBadge($htaccessOk, 'Present', 'Missing — routing will not work') ?>
            <span class="check-note">Routes all requests through <code>index.php</code></span>
        </div>

        <!-- Permissions -->
        <div class="section-title mt-4"><i class="fas fa-lock-open me-1"></i>Directory Permissions</div>
        <div class="check-row">
            <span class="check-label"><code>uploads/</code> writable</span>
            <?= statusBadge($uploadWritable, 'Writable', 'NOT writable — uploads will fail') ?>
            <span class="check-note">Must be writable by the web server user</span>
        </div>
        <div class="check-row">
            <span class="check-label"><code>data/</code> writable</span>
            <?= statusBadge($dataWritable, 'Writable', 'NOT writable — data cannot be saved') ?>
            <span class="check-note">Must be writable by the web server user</span>
        </div>

        <!-- Required Directories -->
        <div class="section-title mt-4"><i class="fas fa-folder me-1"></i>Required Directories</div>
        <div class="dir-grid">
        <?php foreach ($requiredDirs as $dir): ?>
            <?php $exists = is_dir(BASE_PATH . '/' . $dir); ?>
            <div class="dir-item <?= $exists ? 'dir-ok' : 'dir-missing' ?>">
                <i class="fas <?= $exists ? 'fa-check-circle' : 'fa-folder-plus' ?>"></i>
                <code style="font-size:0.78rem;"><?= htmlspecialchars($dir) ?></code>
            </div>
        <?php endforeach; ?>
        </div>

        <?php if (!empty($missingDirs)): ?>
        <form method="POST" class="mt-3">
            <input type="hidden" name="action" value="create_dirs">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-folder-plus me-2"></i>Create <?= count($missingDirs) ?> Missing Director<?= count($missingDirs) === 1 ? 'y' : 'ies' ?>
            </button>
        </form>
        <?php else: ?>
        <div class="alert alert-success mt-3 py-2">
            <i class="fas fa-check-circle me-2"></i>All required directories exist.
        </div>
        <?php endif; ?>

        <!-- Summary -->
        <div class="mt-4">
        <?php if (empty($requiredFailing) && empty($missingDirs)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i>
                <strong>All required checks passed.</strong> Your server is ready to run <?= htmlspecialchars($siteName) ?>.
                <?php if (!$edgeTtsFound): ?>
                TTS is optional — install edge-tts to enable audio narration.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-<?= empty($requiredFailing) ? 'warning' : 'danger' ?>">
                <i class="fas fa-<?= empty($requiredFailing) ? 'exclamation-triangle' : 'times-circle' ?> me-2"></i>
                <?php if (!empty($requiredFailing)): ?>
                <strong>Action required:</strong> The following required items are missing:
                <ul class="mb-0 mt-1">
                <?php foreach ($requiredFailing as $f): ?>
                    <li><?= htmlspecialchars($f) ?></li>
                <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <strong>Note:</strong> Some directories are missing — click "Create Missing Directories" above.
                <?php endif; ?>
            </div>
        <?php endif; ?>
        </div>

        <!-- Mark Complete / Navigation -->
        <div class="d-flex align-items-center justify-content-between mt-3 flex-wrap gap-2">
            <?php if (!$setupDone): ?>
            <form method="POST">
                <input type="hidden" name="action" value="mark_complete">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-lock me-2"></i>Mark Setup Complete &amp; Lock This Page
                </button>
            </form>
            <?php else: ?>
            <div></div>
            <?php endif; ?>
            <?php if ($auth->isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin'): ?>
            <a href="/admin/dashboard" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i>Back to Admin Dashboard
            </a>
            <?php endif; ?>
        </div>

    </div>
    </div>

    <p class="text-center text-muted mt-3" style="font-size:0.8rem;">
        For TTS installation help: <a href="/install_edge_tts.php">install_edge_tts.php</a>
    </p>
</div>
</body>
</html>
