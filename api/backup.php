<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

if (strpos($contentType, 'multipart/form-data') !== false) {
    $input = $_POST;
} else {
    $input = ($method === 'POST')
        ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
        : $_GET;
}

$action = $input['action'] ?? '';

$backupDir = BASE_PATH . '/data/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

$settingsFile = $backupDir . '/backup_settings.json';

function getBackupSettings() {
    global $settingsFile;
    $defaults = [
        'auto_enabled'    => false,
        'auto_interval'   => 'daily',
        'auto_time'       => '02:00',
        'max_backups'     => 10,
        'include_uploads' => true,
        'last_auto_backup' => null,
    ];
    if (file_exists($settingsFile)) {
        $data = json_decode(file_get_contents($settingsFile), true);
        return array_merge($defaults, $data ?: []);
    }
    return $defaults;
}

function saveBackupSettings($settings) {
    global $settingsFile;
    file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT));
}

function getBackupList() {
    global $backupDir;
    $backups = [];
    $files = glob($backupDir . '/backup_*.zip');
    if ($files) {
        foreach ($files as $f) {
            $fname = basename($f);
            preg_match('/backup_(\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2})(?:_(auto|manual|pre_restore|uploaded))?\.zip/', $fname, $m);
            $backups[] = [
                'filename'       => $fname,
                'size'           => filesize($f),
                'size_formatted' => formatFileSize(filesize($f)),
                'created_at'     => isset($m[1]) ? str_replace('_', ' ', str_replace('-', ':', substr($m[1], 11))) : filemtime($f),
                'created_date'   => isset($m[1]) ? substr($m[1], 0, 10) : date('Y-m-d', filemtime($f)),
                'created_time'   => isset($m[1]) ? str_replace('-', ':', substr($m[1], 11)) : date('H:i:s', filemtime($f)),
                'type'           => isset($m[2]) ? $m[2] : 'manual',
                'timestamp'      => filemtime($f),
            ];
        }
        usort($backups, function($a, $b) { return $b['timestamp'] - $a['timestamp']; });
    }
    return $backups;
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) return round($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576)   return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)      return round($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}

/**
 * Recursively add a directory to a ZipArchive.
 * $zipBase: the prefix inside the zip (e.g. "uploads/avatars")
 */
function addDirToZip(ZipArchive $zip, $realDir, $zipBase) {
    $count = 0;
    if (!is_dir($realDir)) return 0;
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($realDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    foreach ($items as $item) {
        if (!$item->isFile()) continue;
        $realPath = $item->getRealPath();
        // relative path inside the directory
        $relative  = ltrim(str_replace($realDir, '', $realPath), DIRECTORY_SEPARATOR);
        $relative  = str_replace(DIRECTORY_SEPARATOR, '/', $relative);
        $zip->addFile($realPath, $zipBase . '/' . $relative);
        $count++;
    }
    return $count;
}

function createBackup($type = 'manual') {
    global $backupDir;
    $settings  = getBackupSettings();
    $dataDir   = BASE_PATH . '/data';
    $uploadsDir= BASE_PATH . '/uploads';
    $langDir   = BASE_PATH . '/lang';
    $timestamp = date('Y-m-d_H-i-s');
    $zipFile   = $backupDir . "/backup_{$timestamp}_{$type}.zip";

    $zip = new ZipArchive();
    if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        return ['success' => false, 'message' => 'Failed to create backup archive'];
    }

    $fileCount = 0;

    // --- data/*.csv ---
    foreach (glob($dataDir . '/*.csv') ?: [] as $f) {
        $zip->addFile($f, 'data/' . basename($f));
        $fileCount++;
    }

    // --- data/*.json (excluding session/cache files) ---
    foreach (glob($dataDir . '/*.json') ?: [] as $f) {
        $zip->addFile($f, 'data/' . basename($f));
        $fileCount++;
    }

    // --- data/meetings/ ---
    $meetingsDir = $dataDir . '/meetings';
    if (is_dir($meetingsDir)) {
        foreach (glob($meetingsDir . '/*.json') ?: [] as $f) {
            $zip->addFile($f, 'data/meetings/' . basename($f));
            $fileCount++;
        }
    }

    // --- lang/ ---
    foreach (glob($langDir . '/*.json') ?: [] as $f) {
        $zip->addFile($f, 'lang/' . basename($f));
        $fileCount++;
    }

    // --- uploads/ (all subdirectories) ---
    $includeUploads = $settings['include_uploads'] ?? true;
    $uploadCount = 0;
    if ($includeUploads && is_dir($uploadsDir)) {
        $uploadDirs = array_filter(glob($uploadsDir . '/*'), 'is_dir');
        foreach ($uploadDirs as $subDir) {
            $subName = basename($subDir);
            $n = addDirToZip($zip, $subDir, 'uploads/' . $subName);
            $uploadCount += $n;
            $fileCount   += $n;
        }
        // Also grab any root-level files in uploads/
        foreach (glob($uploadsDir . '/*') ?: [] as $f) {
            if (is_file($f)) {
                $zip->addFile($f, 'uploads/' . basename($f));
                $fileCount++;
                $uploadCount++;
            }
        }
    }

    // --- manifest ---
    $manifest = [
        'created_at'      => date('Y-m-d H:i:s'),
        'type'            => $type,
        'file_count'      => $fileCount,
        'upload_count'    => $uploadCount,
        'includes_uploads'=> $includeUploads,
        'php_version'     => PHP_VERSION,
        'app_version'     => '1.0',
    ];
    $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT));
    $zip->close();

    if ($type === 'auto') {
        $settings['last_auto_backup'] = date('Y-m-d H:i:s');
        saveBackupSettings($settings);
    }

    cleanupOldBackups();

    return [
        'success'       => true,
        'message'       => 'Backup created successfully',
        'filename'      => basename($zipFile),
        'size'          => formatFileSize(filesize($zipFile)),
        'file_count'    => $fileCount,
        'upload_count'  => $uploadCount,
        'includes_uploads' => $includeUploads,
    ];
}

function cleanupOldBackups() {
    $settings   = getBackupSettings();
    $maxBackups = (int)($settings['max_backups'] ?: 10);
    $backups    = getBackupList();
    if (count($backups) > $maxBackups) {
        global $backupDir;
        $toDelete = array_slice($backups, $maxBackups);
        foreach ($toDelete as $old) {
            $path = $backupDir . '/' . $old['filename'];
            if (file_exists($path)) unlink($path);
        }
    }
}

function restoreBackup($filename) {
    global $backupDir;
    $zipPath = $backupDir . '/' . basename($filename);
    if (!file_exists($zipPath)) {
        return ['success' => false, 'message' => 'Backup file not found'];
    }

    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        return ['success' => false, 'message' => 'Failed to open backup archive'];
    }

    // Read manifest
    $manifest = null;
    $manifestContent = $zip->getFromName('manifest.json');
    if ($manifestContent) {
        $manifest = json_decode($manifestContent, true);
    }

    // Create a pre-restore safety backup
    $preRestoreBackup = createBackup('pre_restore');

    $restored    = 0;
    $skipped     = 0;
    $dataDir     = BASE_PATH . '/data';
    $uploadsDir  = BASE_PATH . '/uploads';
    $langDir     = BASE_PATH . '/lang';

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entry = $zip->getNameIndex($i);
        if ($entry === 'manifest.json') continue;
        // skip directory entries
        if (substr($entry, -1) === '/') continue;

        $content = $zip->getFromIndex($i);
        if ($content === false) {
            $skipped++;
            continue;
        }

        if (strpos($entry, 'data/meetings/') === 0) {
            $dir = $dataDir . '/meetings';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            file_put_contents($dir . '/' . basename($entry), $content);
            $restored++;

        } elseif (strpos($entry, 'data/') === 0) {
            $base = basename($entry);
            if ($base === 'backups' || $base === '') {
                $skipped++;
                continue;
            }
            file_put_contents($dataDir . '/' . $base, $content);
            $restored++;

        } elseif (strpos($entry, 'lang/') === 0) {
            file_put_contents($langDir . '/' . basename($entry), $content);
            $restored++;

        } elseif (strpos($entry, 'uploads/') === 0) {
            // Preserve full relative path under uploads/
            $relative = substr($entry, strlen('uploads/'));  // e.g. "avatars/abc.jpg"
            if ($relative === '' || $relative === false) {
                $skipped++;
                continue;
            }
            $targetPath = $uploadsDir . '/' . $relative;
            $targetDir  = dirname($targetPath);
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            // Security: prevent path traversal
            $realUploads = realpath($uploadsDir);
            $realTarget  = realpath($targetDir) ?: $targetDir;
            if (strpos($realTarget, $realUploads) !== 0) {
                $skipped++;
                continue;
            }
            file_put_contents($targetPath, $content);
            $restored++;
        } else {
            $skipped++;
        }
    }

    $zip->close();

    return [
        'success'             => true,
        'message'             => "Restore completed. {$restored} files restored" . ($skipped > 0 ? ", {$skipped} skipped" : "") . ". A pre-restore backup was created automatically.",
        'restored_count'      => $restored,
        'skipped_count'       => $skipped,
        'pre_restore_backup'  => $preRestoreBackup['filename'] ?? null,
        'manifest'            => $manifest,
    ];
}

function shouldAutoBackup() {
    $settings = getBackupSettings();
    if (!$settings['auto_enabled']) return false;

    $lastBackup = $settings['last_auto_backup'];
    if (!$lastBackup) return true;

    $lastTime = strtotime($lastBackup);
    $now      = time();
    $interval = $settings['auto_interval'];

    switch ($interval) {
        case 'hourly': return ($now - $lastTime) >= 3600;
        case 'daily':  return ($now - $lastTime) >= 86400;
        case 'weekly': return ($now - $lastTime) >= 604800;
        default:       return ($now - $lastTime) >= 86400;
    }
}

try {
    if (!$auth->isLoggedIn()) {
        if ($action === 'auto_check') {
            if (shouldAutoBackup()) {
                $result = createBackup('auto');
                echo json_encode($result);
            } else {
                echo json_encode(['success' => true, 'message' => 'No auto backup needed']);
            }
            exit;
        }
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $currentUser = $auth->getCurrentUser();
    $roles = $db->where('user_roles', 'user_id', $currentUser['user_id']);
    $role  = $roles[0]['role'] ?? '';
    if ($role !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        exit;
    }

    switch ($action) {
        case 'list':
            $backups  = getBackupList();
            $settings = getBackupSettings();
            echo json_encode([
                'success'      => true,
                'backups'      => $backups,
                'settings'     => $settings,
                'total_count'  => count($backups),
            ]);
            break;

        case 'create':
            if ($method !== 'POST') { echo json_encode(['success' => false, 'message' => 'Method not allowed']); exit; }
            if (!verify_csrf($input)) { echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']); exit; }
            $result = createBackup('manual');
            if (!empty($result['success'])) {
                ActivityLog::log('backup', 'Manual backup created: ' . ($result['filename'] ?? '') . ' (' . ($result['size'] ?? '') . ')', 'backup', '');
            }
            echo json_encode($result);
            break;

        case 'restore':
            if ($method !== 'POST') { echo json_encode(['success' => false, 'message' => 'Method not allowed']); exit; }
            if (!verify_csrf($input)) { echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']); exit; }
            $filename = $input['filename'] ?? '';
            if (empty($filename)) { echo json_encode(['success' => false, 'message' => 'No backup file specified']); exit; }
            if (preg_match('/[\/\\\\]/', $filename)) { echo json_encode(['success' => false, 'message' => 'Invalid filename']); exit; }
            $result = restoreBackup($filename);
            echo json_encode($result);
            break;

        case 'delete':
            if ($method !== 'POST') { echo json_encode(['success' => false, 'message' => 'Method not allowed']); exit; }
            if (!verify_csrf($input)) { echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']); exit; }
            $filename = $input['filename'] ?? '';
            if (empty($filename) || preg_match('/[\/\\\\]/', $filename)) { echo json_encode(['success' => false, 'message' => 'Invalid filename']); exit; }
            $path = $backupDir . '/' . basename($filename);
            if (file_exists($path)) {
                unlink($path);
                echo json_encode(['success' => true, 'message' => 'Backup deleted']);
            } else {
                echo json_encode(['success' => false, 'message' => 'File not found']);
            }
            break;

        case 'download':
            $filename = $_GET['filename'] ?? $input['filename'] ?? '';
            if (empty($filename) || preg_match('/[\/\\\\]/', $filename)) {
                echo json_encode(['success' => false, 'message' => 'Invalid filename']); exit;
            }
            $path = $backupDir . '/' . basename($filename);
            if (!file_exists($path)) {
                echo json_encode(['success' => false, 'message' => 'File not found']); exit;
            }
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: no-cache');
            readfile($path);
            exit;

        case 'save_settings':
            if ($method !== 'POST') { echo json_encode(['success' => false, 'message' => 'Method not allowed']); exit; }
            if (!verify_csrf($input)) { echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']); exit; }
            $settings = getBackupSettings();
            $settings['auto_enabled']    = filter_var($input['auto_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $allowedIntervals            = ['hourly', 'daily', 'weekly'];
            $settings['auto_interval']   = in_array($input['auto_interval'] ?? '', $allowedIntervals) ? $input['auto_interval'] : 'daily';
            $settings['max_backups']     = max(1, min(50, (int)($input['max_backups'] ?? 10)));
            $settings['include_uploads'] = filter_var($input['include_uploads'] ?? true, FILTER_VALIDATE_BOOLEAN);
            saveBackupSettings($settings);
            echo json_encode(['success' => true, 'message' => 'Backup settings saved', 'settings' => $settings]);
            break;

        case 'upload_restore':
            if ($method !== 'POST') { echo json_encode(['success' => false, 'message' => 'Method not allowed']); exit; }
            if (!verify_csrf($input)) { echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']); exit; }
            if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']); exit;
            }
            $uploadedFile = $_FILES['backup_file'];
            $ext = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
            if ($ext !== 'zip') {
                echo json_encode(['success' => false, 'message' => 'Only ZIP files are allowed']); exit;
            }
            $destName = 'backup_' . date('Y-m-d_H-i-s') . '_uploaded.zip';
            $destPath = $backupDir . '/' . $destName;
            if (!move_uploaded_file($uploadedFile['tmp_name'], $destPath)) {
                echo json_encode(['success' => false, 'message' => 'Failed to save uploaded file']); exit;
            }
            $result = restoreBackup($destName);
            echo json_encode($result);
            break;

        case 'auto_check':
            if (shouldAutoBackup()) {
                $result = createBackup('auto');
                echo json_encode($result);
            } else {
                echo json_encode(['success' => true, 'message' => 'No auto backup needed']);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
