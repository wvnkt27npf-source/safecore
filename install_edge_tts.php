<?php
if (!defined('BASE_PATH')) {
    require_once __DIR__ . '/config.php';
}

if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo '<h1>403 - Forbidden</h1><p>Admin login required.</p><p><a href="/auth/login">Login</a></p>';
    exit;
}

$results = [];
$pythonBin = '';
$pipBin = '';
$edgeTtsBin = '';

function safeWhich(string $cmd): string {
    try {
        $disabled = array_map('trim', explode(',', ini_get('disable_functions')));
        if (function_exists('shell_exec') && !in_array('shell_exec', $disabled)) {
            $result = @shell_exec('which ' . $cmd . ' 2>/dev/null');
            if ($result !== null && $result !== false) return trim($result);
        }
    } catch (\Throwable $e) {}
    return '';
}

function findPython(): string {
    $home = getenv('HOME') ?: ($_SERVER['HOME'] ?? '');
    if ($home) {
        $found = glob("$home/virtualenv/*/3.*/bin/python3");
        if (!empty($found)) { rsort($found); return $found[0]; }
        $pythonLibs = "$home/workspace/.pythonlibs/bin/python3";
        if (file_exists($pythonLibs)) return $pythonLibs;
    }
    $which = safeWhich('python3');
    if ($which && file_exists($which)) return $which;
    $which = safeWhich('python');
    if ($which && file_exists($which)) return $which;
    return 'python3';
}

function findPip(string $pythonBin): string {
    $dir = dirname($pythonBin);
    if ($dir !== '.' && $dir !== '') {
        $pip3 = $dir . '/pip3';
        if (file_exists($pip3)) return $pip3;
        $pip = $dir . '/pip';
        if (file_exists($pip)) return $pip;
    }
    $home = getenv('HOME') ?: ($_SERVER['HOME'] ?? '');
    if ($home) {
        $found = glob("$home/virtualenv/*/3.*/bin/pip3");
        if (!empty($found)) { rsort($found); return $found[0]; }
        $found = glob("$home/virtualenv/*/3.*/bin/pip");
        if (!empty($found)) { rsort($found); return $found[0]; }
    }
    $which = safeWhich('pip3');
    if ($which && file_exists($which)) return $which;
    return $pythonBin . ' -m pip';
}

function findEdgeTts(string $pythonBin): string {
    $dir = dirname($pythonBin);
    if ($dir !== '.' && $dir !== '') {
        $bin = $dir . '/edge-tts';
        if (file_exists($bin)) return $bin;
    }
    $home = getenv('HOME') ?: ($_SERVER['HOME'] ?? '');
    if ($home) {
        $found = glob("$home/virtualenv/*/3.*/bin/edge-tts");
        if (!empty($found)) { rsort($found); return $found[0]; }
        $pythonLibs = "$home/workspace/.pythonlibs/bin/edge-tts";
        if (file_exists($pythonLibs)) return $pythonLibs;
    }
    $which = safeWhich('edge-tts');
    if ($which && file_exists($which)) return $which;
    return 'edge-tts';
}

function runCmd(string $cmd): array {
    $disabled = array_map('trim', explode(',', ini_get('disable_functions')));
    $hasExec = function_exists('exec') && !in_array('exec', $disabled);
    $hasShellExec = function_exists('shell_exec') && !in_array('shell_exec', $disabled);

    if ($hasExec) {
        $output = [];
        $code = -1;
        exec($cmd . ' 2>&1', $output, $code);
        return ['output' => implode("\n", $output), 'code' => $code];
    }

    if ($hasShellExec) {
        $result = shell_exec($cmd . ' 2>&1');
        $out = $result ?? '';
        $code = ($result === null) ? 1 : 0;
        return ['output' => $out, 'code' => $code];
    }

    return ['output' => 'Error: Both exec() and shell_exec() are disabled on this server.', 'code' => 1];
}

$pythonBin = findPython();
$pipBin = findPip($pythonBin);
$edgeTtsBin = findEdgeTts($pythonBin);

$phpVersion = phpversion();
$pyVersionResult = runCmd(escapeshellarg($pythonBin) . ' --version');
$pyVersion = $pyVersionResult['output'] ?: 'Not found';

$disabledFns = array_map('trim', explode(',', ini_get('disable_functions')));
$execAvail = function_exists('exec') && !in_array('exec', $disabledFns);
$shellExecAvail = function_exists('shell_exec') && !in_array('shell_exec', $disabledFns);

$installRan = false;
$installOutput = '';
$installSuccess = false;
$verifyOutput = '';
$verifySuccess = false;
$ttsTestOutput = '';
$ttsTestSuccess = false;

$preCheck = runCmd(escapeshellarg($pythonBin) . ' -c "import edge_tts; print(edge_tts.__version__)"');
$alreadyInstalled = ($preCheck['code'] === 0 && !empty(trim($preCheck['output'])));

if (isset($_POST['action']) && $_POST['action'] === 'install') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
        $results[] = ['type' => 'error', 'msg' => 'Invalid CSRF token'];
    } else {
        $installRan = true;

        $pipCmd = (str_contains($pipBin, ' -m pip'))
            ? $pipBin . ' install edge-tts --upgrade'
            : escapeshellarg($pipBin) . ' install edge-tts --upgrade';
        $installResult = runCmd($pipCmd);
        $installOutput = $installResult['output'];
        $installSuccess = ($installResult['code'] === 0);

        $verifyResult = runCmd(escapeshellarg($pythonBin) . ' -c "import edge_tts; print(\'edge_tts version:\', edge_tts.__version__)"');
        $verifyOutput = $verifyResult['output'];
        $verifySuccess = ($verifyResult['code'] === 0);

        if ($verifySuccess) {
            $testFile = __DIR__ . '/uploads/tts_install_test.mp3';
            $disabled = array_map('trim', explode(',', ini_get('disable_functions')));
            $hasProcOpen = function_exists('proc_open') && !in_array('proc_open', $disabled);

            if ($hasProcOpen) {
                $testCmd = escapeshellarg($pythonBin) . ' ' . escapeshellarg(__DIR__ . '/scripts/edge_tts_generate.py')
                    . ' "en-US-AriaNeural" "+0%" ' . escapeshellarg($testFile);
                $proc = proc_open($testCmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
                if ($proc) {
                    fwrite($pipes[0], 'Hello, Edge TTS is working.');
                    fclose($pipes[0]);
                    $ttsTestOutput = stream_get_contents($pipes[1]);
                    fclose($pipes[1]);
                    fclose($pipes[2]);
                    proc_close($proc);
                } else {
                    $ttsTestOutput = 'proc_open failed';
                }
            } else {
                $directScript = __DIR__ . '/scripts/edge_tts_direct.py';
                $textFile = __DIR__ . '/uploads/tts_install_test_text.txt';
                file_put_contents($textFile, 'Hello, Edge TTS is working.');
                $testCmd = escapeshellarg($pythonBin) . ' ' . escapeshellarg($directScript)
                    . ' "en-US-AriaNeural" "+0%" ' . escapeshellarg($testFile) . ' ' . escapeshellarg($textFile);
                $testResult = runCmd($testCmd);
                $ttsTestOutput = $testResult['output'];
                @unlink($textFile);
            }
            $ttsTestSuccess = file_exists($testFile) && filesize($testFile) > 100;
            if ($ttsTestSuccess) @unlink($testFile);
        }

        $edgeTtsBin = findEdgeTts($pythonBin);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edge TTS Installer - <?= htmlspecialchars($siteName) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; }
.installer-card { max-width: 900px; margin: 40px auto; }
.status-badge { font-size: 0.85rem; padding: 4px 12px; border-radius: 20px; }
.status-ok { background: #d4edda; color: #155724; }
.status-warn { background: #fff3cd; color: #856404; }
.status-err { background: #f8d7da; color: #721c24; }
.output-box { background: #1e1e1e; color: #d4d4d4; padding: 16px; border-radius: 8px; font-family: 'Consolas', monospace; font-size: 0.85rem; max-height: 300px; overflow-y: auto; white-space: pre-wrap; word-break: break-all; }
.info-table td { padding: 8px 12px; }
.info-table td:first-child { font-weight: 600; width: 200px; color: #555; }
.hero { background: linear-gradient(135deg, #1a237e 0%, #283593 50%, #3949ab 100%); color: white; border-radius: 12px 12px 0 0; padding: 30px; }
</style>
</head>
<body>
<div class="installer-card">
    <div class="hero">
        <h2><i class="fas fa-download me-2"></i>Edge TTS Installer</h2>
        <p class="mb-0 opacity-75">Install Microsoft Edge Text-to-Speech engine for <?= htmlspecialchars($siteName) ?></p>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius: 0 0 12px 12px;">
        <div class="card-body p-4">

            <h5 class="mb-3"><i class="fas fa-server me-2 text-primary"></i>System Information</h5>
            <table class="table table-sm info-table mb-4">
                <tr>
                    <td>PHP Version</td>
                    <td><?= htmlspecialchars($phpVersion) ?></td>
                </tr>
                <tr>
                    <td>Python Path</td>
                    <td><code><?= htmlspecialchars($pythonBin) ?></code>
                        <?php if (file_exists($pythonBin)): ?>
                            <span class="status-badge status-ok ms-2"><i class="fas fa-check"></i> Found</span>
                        <?php else: ?>
                            <span class="status-badge status-warn ms-2"><i class="fas fa-exclamation-triangle"></i> Using system default</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td>Python Version</td>
                    <td><?= htmlspecialchars($pyVersion) ?></td>
                </tr>
                <tr>
                    <td>Pip Path</td>
                    <td><code><?= htmlspecialchars($pipBin) ?></code></td>
                </tr>
                <tr>
                    <td>Edge TTS Binary</td>
                    <td><code><?= htmlspecialchars($edgeTtsBin) ?></code>
                        <?php if (file_exists($edgeTtsBin)): ?>
                            <span class="status-badge status-ok ms-2"><i class="fas fa-check"></i> Found</span>
                        <?php else: ?>
                            <span class="status-badge status-err ms-2"><i class="fas fa-times"></i> Not found</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td>exec() Available</td>
                    <td><?= $execAvail ? '<span class="status-badge status-ok"><i class="fas fa-check"></i> Yes</span>' : '<span class="status-badge status-err"><i class="fas fa-times"></i> Disabled</span>' ?></td>
                </tr>
                <tr>
                    <td>shell_exec() Available</td>
                    <td><?= $shellExecAvail ? '<span class="status-badge status-ok"><i class="fas fa-check"></i> Yes</span>' : '<span class="status-badge status-err"><i class="fas fa-times"></i> Disabled</span>' ?></td>
                </tr>
                <tr>
                    <td>Edge TTS Status</td>
                    <td>
                        <?php if ($alreadyInstalled): ?>
                            <span class="status-badge status-ok"><i class="fas fa-check-circle"></i> Already installed (v<?= htmlspecialchars(trim($preCheck['output'])) ?>)</span>
                        <?php else: ?>
                            <span class="status-badge status-err"><i class="fas fa-times-circle"></i> Not installed</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>

            <?php if (!$execAvail && !$shellExecAvail): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <strong>Cannot install:</strong> Both <code>exec()</code> and <code>shell_exec()</code> are disabled on this server.
                    Please contact your hosting provider to enable them, or install via SSH:
                    <div class="output-box mt-2"><?= htmlspecialchars($pipBin) ?> install edge-tts</div>
                </div>
            <?php elseif ($installRan): ?>
                <h5 class="mb-3"><i class="fas fa-terminal me-2 text-primary"></i>Installation Results</h5>

                <div class="mb-3">
                    <strong>1. pip install edge-tts:</strong>
                    <?= $installSuccess ? '<span class="status-badge status-ok"><i class="fas fa-check"></i> Success</span>' : '<span class="status-badge status-err"><i class="fas fa-times"></i> Failed</span>' ?>
                    <div class="output-box mt-2"><?= htmlspecialchars($installOutput) ?></div>
                </div>

                <div class="mb-3">
                    <strong>2. Import Verification:</strong>
                    <?= $verifySuccess ? '<span class="status-badge status-ok"><i class="fas fa-check"></i> Success</span>' : '<span class="status-badge status-err"><i class="fas fa-times"></i> Failed</span>' ?>
                    <div class="output-box mt-2"><?= htmlspecialchars($verifyOutput ?: 'No output') ?></div>
                </div>

                <?php if ($verifySuccess): ?>
                <div class="mb-3">
                    <strong>3. TTS Audio Test:</strong>
                    <?= $ttsTestSuccess ? '<span class="status-badge status-ok"><i class="fas fa-check"></i> Audio generated successfully!</span>' : '<span class="status-badge status-err"><i class="fas fa-times"></i> Failed</span>' ?>
                    <div class="output-box mt-2"><?= htmlspecialchars($ttsTestOutput ?: 'No output') ?></div>
                </div>
                <?php endif; ?>

                <?php if ($installSuccess && $verifySuccess && $ttsTestSuccess): ?>
                    <div class="alert alert-success mt-3">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Edge TTS installed and working!</strong> All voice/TTS features should now work correctly.
                        You can go to <a href="/admin/settings" class="alert-link">Settings → TTS</a> to test it.
                    </div>
                <?php elseif ($installSuccess && $verifySuccess): ?>
                    <div class="alert alert-warning mt-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Edge TTS is installed but the audio test didn't pass. TTS may still work — try from
                        <a href="/admin/settings" class="alert-link">Settings → TTS Demo</a>.
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger mt-3">
                        <i class="fas fa-times-circle me-2"></i>
                        Installation had issues. Try installing via SSH:
                        <code><?= htmlspecialchars($pipBin) ?> install edge-tts</code>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <form method="POST" class="mt-3">
                    <input type="hidden" name="action" value="install">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

                    <?php if ($alreadyInstalled): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Edge TTS is already installed. Click below to <strong>reinstall/upgrade</strong> if needed.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Click the button below to install <strong>edge-tts</strong> Python package. This will run:
                            <code><?= htmlspecialchars($pipBin) ?> install edge-tts --upgrade</code>
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-download me-2"></i>
                        <?= $alreadyInstalled ? 'Reinstall / Upgrade Edge TTS' : 'Install Edge TTS Now' ?>
                    </button>
                    <a href="/admin/settings" class="btn btn-outline-secondary btn-lg ms-2">
                        <i class="fas fa-arrow-left me-2"></i> Back to Settings
                    </a>
                </form>
            <?php endif; ?>

        </div>
    </div>

    <div class="text-center mt-3 text-muted">
        <small><a href="/admin/dashboard" class="text-muted"><i class="fas fa-home me-1"></i>Admin Dashboard</a></small>
    </div>
</div>
</body>
</html>
