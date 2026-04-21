<?php
require_once __DIR__ . '/../config.php';
global $auth;

if (!$auth->isLoggedIn() || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

$input = [];
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    if (empty($action)) {
        $action = $input['action'] ?? '';
    }
    if (!verify_csrf($input)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
}

$ALLOWED_DIRS = [
    BASE_PATH . '/uploads',
    BASE_PATH . '/assets/img',
    BASE_PATH . '/assets/images',
];

function isPathAllowed(string $filePath): bool {
    global $ALLOWED_DIRS;
    $fullPath = BASE_PATH . '/' . $filePath;
    $realPath = realpath($fullPath);
    if ($realPath === false) {
        $realPath = realpath(dirname($fullPath));
        if ($realPath === false) return false;
        $realPath .= '/' . basename($fullPath);
    }
    foreach ($ALLOWED_DIRS as $dir) {
        if (strpos($realPath, $dir) === 0) return true;
    }
    return false;
}

function scanImages(string $dir, string $baseUrl = ''): array {
    $images = [];
    if (!is_dir($dir)) return $images;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file->isFile()) continue;
        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'])) continue;
        $fullPath = $file->getPathname();
        $relativePath = str_replace(BASE_PATH . '/', '', $fullPath);
        $urlPath = '/' . $relativePath;
        $size = $file->getSize();
        $images[] = [
            'path' => $relativePath,
            'url' => $urlPath,
            'name' => $file->getFilename(),
            'ext' => $ext,
            'size' => $size,
            'size_human' => formatBytes($size),
            'width' => 0,
            'height' => 0,
            'modified' => $file->getMTime(),
            'dir' => dirname($relativePath),
        ];
    }
    usort($images, function($a, $b) { return $b['modified'] - $a['modified']; });
    return $images;
}

function formatBytes(int $bytes): string {
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
    return round($bytes / 1048576, 2) . ' MB';
}

function replacePathInData(string $oldPath, string $newPath): array {
    $dataDir = BASE_PATH . '/data';
    $replacedIn = [];
    if (!is_dir($dataDir)) return $replacedIn;

    $csvFiles = glob($dataDir . '/*.csv');
    foreach ($csvFiles as $csvFile) {
        $content = file_get_contents($csvFile);
        if ($content === false) continue;
        if (strpos($content, $oldPath) === false) continue;

        $newContent = str_replace($oldPath, $newPath, $content);
        if ($newContent !== $content) {
            file_put_contents($csvFile, $newContent, LOCK_EX);
            $replacedIn[] = basename($csvFile);
        }
    }

    $viewFiles = glob(BASE_PATH . '/views/**/*.php') ?: [];
    $viewFiles = array_merge($viewFiles, glob(BASE_PATH . '/views/**/**/*.php') ?: []);
    foreach ($viewFiles as $viewFile) {
        $content = file_get_contents($viewFile);
        if ($content === false) continue;
        if (strpos($content, $oldPath) === false) continue;

        $newContent = str_replace($oldPath, $newPath, $content);
        if ($newContent !== $content) {
            file_put_contents($viewFile, $newContent, LOCK_EX);
            $replacedIn[] = str_replace(BASE_PATH . '/', '', $viewFile);
        }
    }

    return $replacedIn;
}

function optimizeImage(string $filePath, int $quality = 80): array {
    $fullPath = BASE_PATH . '/' . $filePath;
    if (!file_exists($fullPath)) {
        return ['success' => false, 'error' => 'File not found'];
    }

    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
    $originalSize = filesize($fullPath);

    $imageInfo = @getimagesize($fullPath);
    if (!$imageInfo) {
        return ['success' => false, 'error' => 'Not a valid image'];
    }

    $mime = $imageInfo['mime'];
    $width = $imageInfo[0];
    $height = $imageInfo[1];

    switch ($mime) {
        case 'image/png':
            $src = @imagecreatefrompng($fullPath);
            break;
        case 'image/jpeg':
            $src = @imagecreatefromjpeg($fullPath);
            break;
        case 'image/gif':
            $src = @imagecreatefromgif($fullPath);
            break;
        case 'image/webp':
            $src = @imagecreatefromwebp($fullPath);
            break;
        default:
            return ['success' => false, 'error' => 'Unsupported format: ' . $mime];
    }

    if (!$src) {
        return ['success' => false, 'error' => 'Failed to load image'];
    }

    imagepalettetotruecolor($src);
    imagealphablending($src, true);
    imagesavealpha($src, true);

    $webpPath = preg_replace('/\.(png|jpg|jpeg|gif)$/i', '.webp', $fullPath);
    $webpRelative = preg_replace('/\.(png|jpg|jpeg|gif)$/i', '.webp', $filePath);

    if ($ext === 'webp') {
        $webpPath = $fullPath;
        $webpRelative = $filePath;
    }

    $result = @imagewebp($src, $webpPath, $quality);
    imagedestroy($src);

    if (!$result || !file_exists($webpPath)) {
        return ['success' => false, 'error' => 'WebP conversion failed'];
    }

    $newSize = filesize($webpPath);
    $saved = $originalSize - $newSize;
    $savedPercent = $originalSize > 0 ? round(($saved / $originalSize) * 100, 1) : 0;

    if ($ext !== 'webp' && file_exists($fullPath)) {
        @unlink($fullPath);
    }

    if ($ext !== 'webp' && $filePath !== $webpRelative) {
        $replacedIn = replacePathInData('/' . $filePath, '/' . $webpRelative);
    } else {
        $replacedIn = [];
    }

    return [
        'success' => true,
        'original_path' => $filePath,
        'new_path' => $webpRelative,
        'replaced_in' => $replacedIn,
        'original_size' => $originalSize,
        'new_size' => $newSize,
        'original_size_human' => formatBytes($originalSize),
        'new_size_human' => formatBytes($newSize),
        'saved' => $saved,
        'saved_human' => formatBytes(abs($saved)),
        'saved_percent' => $savedPercent,
        'width' => $width,
        'height' => $height,
    ];
}

header('Content-Type: application/json');

switch ($action) {
    case 'list':
        $uploadsDir = BASE_PATH . '/uploads';
        $assetsImgDir = BASE_PATH . '/assets/img';
        $assetsImagesDir = BASE_PATH . '/assets/images';
        $images = array_merge(
            scanImages($uploadsDir),
            scanImages($assetsImgDir),
            scanImages($assetsImagesDir)
        );

        $totalSize = 0;
        $optimizedCount = 0;
        $unoptimizedCount = 0;
        foreach ($images as &$img) {
            $totalSize += $img['size'];
            if ($img['ext'] === 'webp') {
                $optimizedCount++;
            } else if (in_array($img['ext'], ['png', 'jpg', 'jpeg', 'gif'])) {
                $unoptimizedCount++;
            }
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'images' => $images,
                'total' => count($images),
                'total_size' => $totalSize,
                'total_size_human' => formatBytes($totalSize),
                'optimized' => $optimizedCount,
                'unoptimized' => $unoptimizedCount,
            ]
        ]);
        break;

    case 'optimize':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'POST required']);
            exit;
        }

        $input = $input ?? json_decode(file_get_contents('php://input'), true) ?: [];
        $filePath = $input['path'] ?? '';
        $quality = intval($input['quality'] ?? 80);
        $quality = max(50, min(100, $quality));

        if (empty($filePath) || strpos($filePath, '..') !== false || !isPathAllowed($filePath)) {
            echo json_encode(['success' => false, 'message' => 'Invalid or restricted file path']);
            exit;
        }

        $result = optimizeImage($filePath, $quality);
        echo json_encode($result);
        break;

    case 'optimize-bulk':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'POST required']);
            exit;
        }

        $input = $input ?? json_decode(file_get_contents('php://input'), true) ?: [];
        $paths = $input['paths'] ?? [];
        $quality = intval($input['quality'] ?? 80);
        $quality = max(50, min(100, $quality));

        if (empty($paths) || !is_array($paths)) {
            echo json_encode(['success' => false, 'message' => 'Paths array required']);
            exit;
        }

        $results = [];
        $totalSaved = 0;
        $successCount = 0;
        $failCount = 0;

        foreach ($paths as $path) {
            if (strpos($path, '..') !== false || !isPathAllowed($path)) continue;
            $r = optimizeImage($path, $quality);
            $results[] = $r;
            if ($r['success']) {
                $totalSaved += $r['saved'];
                $successCount++;
            } else {
                $failCount++;
            }
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'results' => $results,
                'success_count' => $successCount,
                'fail_count' => $failCount,
                'total_saved' => $totalSaved,
                'total_saved_human' => formatBytes(abs($totalSaved)),
            ]
        ]);
        break;

    case 'delete':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'POST required']);
            exit;
        }

        $input = $input ?? json_decode(file_get_contents('php://input'), true) ?: [];
        $filePath = $input['path'] ?? '';

        if (empty($filePath) || strpos($filePath, '..') !== false || !isPathAllowed($filePath)) {
            echo json_encode(['success' => false, 'message' => 'Invalid or restricted file path']);
            exit;
        }

        $fullPath = BASE_PATH . '/' . $filePath;
        if (file_exists($fullPath)) {
            @unlink($fullPath);
            echo json_encode(['success' => true, 'message' => 'Image deleted']);
        } else {
            echo json_encode(['success' => false, 'message' => 'File not found']);
        }
        break;

    case 'fix-links':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'POST required']);
            exit;
        }

        $exts = ['png', 'jpg', 'jpeg', 'gif'];
        $fixedCount = 0;
        $fixedFiles = [];

        $dataDir = BASE_PATH . '/data';
        $csvFiles = is_dir($dataDir) ? glob($dataDir . '/*.csv') : [];
        $viewFiles = array_merge(
            glob(BASE_PATH . '/views/**/*.php') ?: [],
            glob(BASE_PATH . '/views/**/**/*.php') ?: []
        );
        $allFiles = array_merge($csvFiles, $viewFiles);

        foreach ($allFiles as $file) {
            $content = file_get_contents($file);
            if ($content === false) continue;
            $newContent = $content;

            foreach ($exts as $ext) {
                if (preg_match_all('/\/((?:uploads|assets)\/[^\s"\',\)\\\\]+\.' . $ext . ')/', $newContent, $matches)) {
                    foreach ($matches[1] as $oldRelPath) {
                        $oldFull = BASE_PATH . '/' . $oldRelPath;
                        $webpPath = preg_replace('/\.' . $ext . '$/', '.webp', $oldRelPath);
                        $webpFull = BASE_PATH . '/' . $webpPath;
                        if (!file_exists($oldFull) && file_exists($webpFull)) {
                            $newContent = str_replace('/' . $oldRelPath, '/' . $webpPath, $newContent);
                            $fixedCount++;
                        }
                    }
                }
            }

            if ($newContent !== $content) {
                file_put_contents($file, $newContent, LOCK_EX);
                $fixedFiles[] = basename($file);
            }
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'fixed' => $fixedCount,
                'files' => array_unique($fixedFiles),
            ]
        ]);
        break;

    case 'upload':
        if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
            break;
        }
        $file = $_FILES['image'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid image type. Allowed: PNG, JPG, GIF, WebP, SVG']);
            break;
        }
        $targetDir = $_POST['target_folder'] ?? 'uploads/gallery';
        $allowedUploadDirs = ['uploads', 'uploads/gallery', 'assets/images'];
        if (!in_array($targetDir, $allowedUploadDirs)) {
            echo json_encode(['success' => false, 'message' => 'Invalid target folder']);
            break;
        }
        $fullTargetDir = BASE_PATH . '/' . $targetDir;
        if (!is_dir($fullTargetDir)) {
            mkdir($fullTargetDir, 0755, true);
        }
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
        $safeName = time() . '_' . $safeName;
        $targetPath = $fullTargetDir . '/' . $safeName;
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            echo json_encode([
                'success' => true,
                'message' => 'Image uploaded successfully',
                'path' => $targetDir . '/' . $safeName,
                'url' => '/' . $targetDir . '/' . $safeName
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to save file']);
        }
        break;

    case 'add-to-gallery':
        $path = $input['path'] ?? '';
        if (empty($path) || !isPathAllowed($path)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file path']);
            break;
        }
        $fullPath = BASE_PATH . '/' . $path;
        if (!file_exists($fullPath)) {
            echo json_encode(['success' => false, 'message' => 'File not found']);
            break;
        }
        $galleryDir = BASE_PATH . '/uploads/gallery';
        if (!is_dir($galleryDir)) {
            mkdir($galleryDir, 0755, true);
        }
        $filename = basename($path);
        $destPath = $galleryDir . '/' . $filename;
        if (file_exists($destPath)) {
            echo json_encode(['success' => false, 'message' => 'Image already exists in gallery']);
            break;
        }
        if (copy($fullPath, $destPath)) {
            echo json_encode([
                'success' => true,
                'message' => 'Image added to gallery',
                'gallery_path' => 'uploads/gallery/' . $filename
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to copy image to gallery']);
        }
        break;

    case 'remove-from-gallery':
        $path = $input['path'] ?? '';
        if (empty($path)) {
            echo json_encode(['success' => false, 'message' => 'Path required']);
            break;
        }
        $filename = basename($path);
        $galleryPath = BASE_PATH . '/uploads/gallery/' . $filename;
        if (!file_exists($galleryPath)) {
            echo json_encode(['success' => false, 'message' => 'Image not found in gallery']);
            break;
        }
        if (unlink($galleryPath)) {
            echo json_encode(['success' => true, 'message' => 'Image removed from gallery']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to remove image']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
