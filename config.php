<?php

define('BASE_PATH', __DIR__);
define('DATA_DIR', BASE_PATH . '/data');
define('UPLOAD_DIR', BASE_PATH . '/uploads');
define('LANG_DIR', BASE_PATH . '/lang');
define('SITE_NAME', 'SafeCore Safety Academy');
define('SITE_URL', '');
define('DEFAULT_LANG', 'en');
define('ITEMS_PER_PAGE', 10);

function safeShellExec($cmd) {
    try {
        $disabled = array_map('trim', explode(',', ini_get('disable_functions')));
        if (function_exists('shell_exec') && !in_array('shell_exec', $disabled)) {
            $result = @shell_exec($cmd);
            return ($result !== null && $result !== false) ? trim($result) : '';
        }
    } catch (\Throwable $e) {}
    return '';
}

function getPythonPath() {
    $home = getenv('HOME') ?: (isset($_SERVER['HOME']) ? $_SERVER['HOME'] : '');
    if ($home) {
        $found = glob("$home/virtualenv/*/3.*/bin/python3");
        if (!empty($found)) return $found[0];
        $replit = "$home/workspace/.pythonlibs/bin/python3";
        if (file_exists($replit)) return $replit;
    }
    $which = safeShellExec('which python3 2>/dev/null');
    if ($which && file_exists($which)) return $which;
    $which2 = safeShellExec('which python 2>/dev/null');
    if ($which2 && file_exists($which2)) return $which2;
    return 'python3';
}

function getEdgeTtsPath() {
    $home = getenv('HOME') ?: (isset($_SERVER['HOME']) ? $_SERVER['HOME'] : '');
    if ($home) {
        $found = glob("$home/virtualenv/*/3.*/bin/edge-tts");
        if (!empty($found)) return $found[0];
        $replit = "$home/workspace/.pythonlibs/bin/edge-tts";
        if (file_exists($replit)) return $replit;
    }
    $which = safeShellExec('which edge-tts 2>/dev/null');
    if ($which && file_exists($which)) return $which;
    return 'edge-tts';
}

define('PYTHON_BIN', getPythonPath());
define('EDGE_TTS_BIN', getEdgeTtsPath());

ini_set('upload_max_filesize', '50M');
ini_set('post_max_size', '55M');
ini_set('max_execution_time', '120');

$sessionDir = BASE_PATH . '/data/sessions';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0755, true);
}
ini_set('session.save_path', $sessionDir);
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    || (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
    || (isset($_SERVER['HTTP_HOST']) && (
        str_contains($_SERVER['HTTP_HOST'], '.replit.dev')
        || str_contains($_SERVER['HTTP_HOST'], '.repl.co')
        || str_contains($_SERVER['HTTP_HOST'], '.replit.app')
        || str_contains($_SERVER['HTTP_HOST'], 'degitalservice.com')
    ))
    || !empty($_SERVER['HTTP_X_FORWARDED_FOR']);

ini_set('session.cookie_secure', $isHttps ? '1' : '0');
ini_set('session.cookie_samesite', 'None');
session_set_cookie_params([
    'lifetime' => 86400,
    'path' => '/',
    'httponly' => true,
    'secure' => $isHttps,
    'samesite' => 'None',
]);
session_start();

if ($isHttps) {
    $sidName = session_name();
    $sidVal = session_id();
    $expires = gmdate('D, d M Y H:i:s T', time() + 86400);
    header("Set-Cookie: {$sidName}={$sidVal}; expires={$expires}; Max-Age=86400; path=/; HttpOnly; Secure; SameSite=None; Partitioned", false);
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once BASE_PATH . '/lib/CsvDatabase.php';
require_once BASE_PATH . '/lib/Auth.php';
require_once BASE_PATH . '/lib/Lang.php';
require_once BASE_PATH . '/lib/helpers.php';
require_once BASE_PATH . '/lib/Mailer.php';
require_once BASE_PATH . '/lib/Analytics.php';
require_once BASE_PATH . '/lib/ActivityLog.php';

$db = new CsvDatabase(DATA_DIR);
$auth = new Auth($db);
$lang = new Lang(LANG_DIR, $_SESSION['lang'] ?? DEFAULT_LANG);
$analytics = new Analytics($db);

$_siteSettings = $db->getAll('site_settings');
$siteSettings = !empty($_siteSettings) ? $_siteSettings[0] : [];
$siteLogo = $siteSettings['logo_url'] ?? '';
$siteName = $siteSettings['site_name'] ?? SITE_NAME;
$tickerEnabled = $siteSettings['ticker_enabled'] ?? 'true';
$tickerText = $siteSettings['ticker_text'] ?? '';
$homepageTemplate = $siteSettings['homepage_template'] ?? 'classic';
$wingAcademicLabel = !empty(trim($siteSettings['wing_academic_label'] ?? '')) ? $siteSettings['wing_academic_label'] : 'Academic';
$wingVocationalLabel = !empty(trim($siteSettings['wing_vocational_label'] ?? '')) ? $siteSettings['wing_vocational_label'] : 'Vocational';
