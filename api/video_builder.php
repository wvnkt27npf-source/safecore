<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../lib/PptParser.php';

header('Content-Type: application/json');

if (!$auth->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to continue']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

if (strpos($contentType, 'multipart/form-data') !== false) {
    $input = $_POST;
} else {
    $input = ($method === 'POST')
        ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
        : $_GET;
}

if ($method === 'POST' && !verify_csrf($input)) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$action = $input['action'] ?? '';

function verifyBuilderLessonAccess(string $lessonId): bool {
    global $db;
    $role = $_SESSION['role'] ?? '';
    if ($role === 'admin') return true;
    if ($role !== 'instructor') return false;

    $lesson = $db->getById('lessons', $lessonId);
    if (!$lesson) return false;
    $module = $db->getById('modules', $lesson['module_id'] ?? '');
    if (!$module) return false;
    $course = $db->getById('courses', $module['course_id'] ?? '');
    if (!$course) return false;
    return ($course['instructor_id'] ?? '') === ($_SESSION['user_id'] ?? '');
}

function getBuilderTTSSettings(): array {
    global $db;
    $settings = $db->getAll('site_settings');
    $s = !empty($settings) ? $settings[0] : [];
    $provider = $s['tts_provider'] ?? 'elevenlabs';
    $rawKeys = $s['elevenlabs_api_key'] ?? '';
    $keys = array_values(array_filter(array_map('trim', preg_split('/[\r\n|,;]+/', $rawKeys))));
    return [
        'provider' => $provider,
        'api_keys' => $keys,
        'api_key' => $keys[0] ?? '',
        'voice_id' => $s['elevenlabs_voice_id'] ?? '21m00Tcm4TlvDq8ikWAM',
        'model' => $s['elevenlabs_model'] ?? 'eleven_multilingual_v2',
        'google_tts_api_key' => $s['google_tts_api_key'] ?? '',
        'google_tts_voice_type' => $s['google_tts_voice_type'] ?? 'Neural2',
        'google_tts_voice_name' => $s['google_tts_voice_name'] ?? 'hi-IN-Neural2-A',
        'google_tts_speaking_rate' => floatval($s['google_tts_speaking_rate'] ?? '1.0'),
        'edge_tts_voice' => $s['edge_tts_voice'] ?? 'auto',
        'edge_tts_rate' => $s['edge_tts_rate'] ?? '+0%',
    ];
}

function generateBuilderSlideImage(string $title, string $description, int $slideNum, int $totalSlides, string $outputPath, string $slideImage = '', string $bgColor = ''): bool {
    $width = 1280;
    $height = 720;

    $poppinsRegular = BASE_PATH . '/assets/fonts/Poppins-Regular.ttf';
    $poppinsBold = BASE_PATH . '/assets/fonts/Poppins-Bold.ttf';
    $fontRegular = file_exists($poppinsRegular) ? $poppinsRegular : '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
    $fontBold = file_exists($poppinsBold) ? $poppinsBold : '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
    if (!file_exists($fontRegular)) $fontRegular = '';
    if (!file_exists($fontBold)) $fontBold = $fontRegular;

    $textToCheck = $title . $description;
    $scriptFontMap = [
        ['pattern' => '/[\x{0900}-\x{097F}]/u', 'font' => 'NotoSansDevanagari-Regular.ttf'],
        ['pattern' => '/[\x{0980}-\x{09FF}]/u', 'font' => 'NotoSansBengali-Regular.ttf'],
        ['pattern' => '/[\x{0A00}-\x{0A7F}]/u', 'font' => 'NotoSansGurmukhi-Regular.ttf'],
        ['pattern' => '/[\x{0A80}-\x{0AFF}]/u', 'font' => 'NotoSansGujarati-Regular.ttf'],
        ['pattern' => '/[\x{0B00}-\x{0B7F}]/u', 'font' => 'NotoSansOriya-Regular.ttf'],
        ['pattern' => '/[\x{0B80}-\x{0BFF}]/u', 'font' => 'NotoSansTamil-Regular.ttf'],
        ['pattern' => '/[\x{0C00}-\x{0C7F}]/u', 'font' => 'NotoSansTelugu-Regular.ttf'],
        ['pattern' => '/[\x{0C80}-\x{0CFF}]/u', 'font' => 'NotoSansKannada-Regular.ttf'],
        ['pattern' => '/[\x{0D00}-\x{0D7F}]/u', 'font' => 'NotoSansMalayalam-Regular.ttf'],
        ['pattern' => '/[\x{0D80}-\x{0DFF}]/u', 'font' => 'NotoSansSinhala-Regular.ttf'],
        ['pattern' => '/[\x{0E00}-\x{0E7F}]/u', 'font' => 'NotoSansThai-Regular.ttf'],
        ['pattern' => '/[\x{0600}-\x{06FF}]/u', 'font' => 'NotoSansArabic-Regular.ttf'],
        ['pattern' => '/[\x{3040}-\x{30FF}\x{4E00}-\x{9FFF}]/u', 'font' => 'NotoSansJP-Regular.ttf'],
        ['pattern' => '/[\x{AC00}-\x{D7AF}]/u', 'font' => 'NotoSansKR-Regular.ttf'],
    ];
    $detectedFont = '';
    foreach ($scriptFontMap as $entry) {
        if (preg_match($entry['pattern'], $textToCheck)) {
            $fontPath = BASE_PATH . '/assets/fonts/' . $entry['font'];
            if (file_exists($fontPath)) {
                $detectedFont = $fontPath;
                break;
            }
        }
    }
    if ($detectedFont) {
        $fontRegular = $detectedFont;
        $fontBold = $detectedFont;
    }

    $bgGradients = [
        [[20, 30, 80], [40, 60, 130]],
        [[15, 50, 90], [30, 80, 140]],
        [[50, 20, 80], [80, 40, 130]],
        [[10, 55, 70], [25, 90, 120]],
        [[60, 30, 50], [100, 50, 90]],
    ];

    $img = imagecreatetruecolor($width, $height);
    imagesavealpha($img, true);

    $customBg = false;
    if (!empty($bgColor) && preg_match('/^#([0-9a-fA-F]{6})$/', $bgColor)) {
        $customBg = true;
        $r1 = hexdec(substr($bgColor, 1, 2));
        $g1 = hexdec(substr($bgColor, 3, 2));
        $b1 = hexdec(substr($bgColor, 5, 2));
        $r2 = max(0, intval($r1 * 0.7));
        $g2 = max(0, intval($g1 * 0.7));
        $b2 = max(0, intval($b1 * 0.7));
        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / $height;
            $r = intval($r1 + ($r2 - $r1) * $ratio);
            $g = intval($g1 + ($g2 - $g1) * $ratio);
            $b = intval($b1 + ($b2 - $b1) * $ratio);
            $color = imagecolorallocate($img, $r, $g, $b);
            imageline($img, 0, $y, $width, $y, $color);
        }
    } else {
        $bg = $bgGradients[$slideNum % count($bgGradients)];
        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / $height;
            $r = intval($bg[0][0] + ($bg[1][0] - $bg[0][0]) * $ratio);
            $g = intval($bg[0][1] + ($bg[1][1] - $bg[0][1]) * $ratio);
            $b = intval($bg[0][2] + ($bg[1][2] - $bg[0][2]) * $ratio);
            $color = imagecolorallocate($img, $r, $g, $b);
            imageline($img, 0, $y, $width, $y, $color);
        }
    }

    $accentGold = imagecolorallocate($img, 218, 175, 55);
    imagefilledrectangle($img, 0, 0, $width, 4, $accentGold);
    imagefilledrectangle($img, 0, $height - 4, $width, $height, $accentGold);

    $white = imagecolorallocate($img, 255, 255, 255);
    $lightGray = imagecolorallocate($img, 180, 195, 220);
    $dimWhite = imagecolorallocate($img, 225, 235, 250);

    $slideLabel = $slideNum . ' / ' . $totalSlides;
    if ($fontRegular) {
        imagettftext($img, 11, 0, $width - 80, 28, $lightGray, $fontRegular, $slideLabel);
    }

    $hasUploadedImage = false;
    $uploadedImg = null;
    if (!empty($slideImage)) {
        $imgPath = realpath(BASE_PATH . $slideImage);
        $allowedImgDir = realpath(BASE_PATH . '/uploads/builder_images');
        if (!$imgPath || !file_exists($imgPath)) {
            $base = BASE_PATH . preg_replace('/\.[^.]+$/', '', $slideImage);
            foreach (['webp', 'png', 'jpg', 'jpeg', 'gif'] as $ext) {
                $tryPath = $base . '.' . $ext;
                if (file_exists($tryPath)) {
                    $imgPath = realpath($tryPath);
                    break;
                }
            }
        }
        if ($imgPath && $allowedImgDir && strpos($imgPath, $allowedImgDir) === 0 && file_exists($imgPath)) {
            $mime = @mime_content_type($imgPath);
            if ($mime === 'image/jpeg') $uploadedImg = @imagecreatefromjpeg($imgPath);
            elseif ($mime === 'image/png') $uploadedImg = @imagecreatefrompng($imgPath);
            elseif ($mime === 'image/gif') $uploadedImg = @imagecreatefromgif($imgPath);
            elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) $uploadedImg = @imagecreatefromwebp($imgPath);
            if ($uploadedImg) $hasUploadedImage = true;
        }
    }

    $marginX = 80;
    $fullMaxW = $width - ($marginX * 2);
    if ($hasUploadedImage) {
        $textAreaWidth = intval($width * 0.50);
        $descMaxW = $textAreaWidth - $marginX - 20;
        $imgAreaX = $textAreaWidth + 10;
        $imgAreaW = $width - $imgAreaX - 40;
    } else {
        $descMaxW = $fullMaxW;
    }
    $titleY = 70;

    if ($fontBold && !empty(trim($title))) {
        $titleSize = 32;
        if (mb_strlen($title) > 80) $titleSize = 26;
        if (mb_strlen($title) > 120) $titleSize = 22;

        $titleLines = wrapTextForGD($title, $fontBold, $titleSize, $fullMaxW);
        foreach ($titleLines as $tl) {
            if ($titleY > 200) break;
            imagettftext($img, $titleSize, 0, $marginX, $titleY, $white, $fontBold, $tl);
            $titleY += $titleSize + 12;
        }

        $divY = $titleY + 4;
        $divColor = imagecolorallocatealpha($img, 218, 175, 55, 80);
        imagefilledrectangle($img, $marginX, $divY, $marginX + 140, $divY + 3, $divColor);
        $titleY = $divY + 20;
    } elseif (!empty(trim($title))) {
        imagestring($img, 5, $marginX, $titleY, $title, $white);
        $titleY += 40;
    }

    if ($fontRegular && !empty(trim($description))) {
        $descSize = 18;
        if (mb_strlen($description) > 200) $descSize = 16;
        if (mb_strlen($description) > 400) $descSize = 14;
        if ($hasUploadedImage) $descSize = min($descSize, 16);

        $descLines = wrapTextForGD($description, $fontRegular, $descSize, $descMaxW);
        $descY = $titleY;
        foreach ($descLines as $dl) {
            if ($descY > $height - 60) break;
            imagettftext($img, $descSize, 0, $marginX, $descY, $dimWhite, $fontRegular, $dl);
            $descY += $descSize + 10;
        }
    } elseif (!empty(trim($description))) {
        $words = explode(' ', $description);
        $line = '';
        $dy = $titleY;
        foreach ($words as $w) {
            $test = $line ? $line . ' ' . $w : $w;
            if (imagefontwidth(4) * strlen($test) > $descMaxW) {
                imagestring($img, 4, $marginX, $dy, $line, $dimWhite);
                $dy += 20;
                $line = $w;
            } else {
                $line = $test;
            }
        }
        if ($line) imagestring($img, 4, $marginX, $dy, $line, $dimWhite);
    }

    if ($hasUploadedImage && $uploadedImg) {
        $origW = imagesx($uploadedImg);
        $origH = imagesy($uploadedImg);
        $imgAreaY = $titleY;
        $imgAreaH = $height - $imgAreaY - 40;
        $scale = min($imgAreaW / $origW, $imgAreaH / $origH);
        $newW = intval($origW * $scale);
        $newH = intval($origH * $scale);
        $destX = $imgAreaX + intval(($imgAreaW - $newW) / 2);
        $destY = $imgAreaY + intval(($imgAreaH - $newH) / 2);

        $borderColor = imagecolorallocatealpha($img, 255, 255, 255, 100);
        imagefilledrectangle($img, $destX - 4, $destY - 4, $destX + $newW + 4, $destY + $newH + 4, $borderColor);

        imagecopyresampled($img, $uploadedImg, $destX, $destY, 0, 0, $newW, $newH, $origW, $origH);
        imagedestroy($uploadedImg);
    }

    imagepng($img, $outputPath);
    imagedestroy($img);
    return file_exists($outputPath);
}

function wrapTextForGD(string $text, string $font, int $size, int $maxWidth): array {
    $lines = [];
    $paragraphs = explode("\n", $text);
    foreach ($paragraphs as $para) {
        $para = trim($para);
        if (empty($para)) { $lines[] = ''; continue; }
        $words = preg_split('/\s+/u', $para);
        $current = '';
        foreach ($words as $word) {
            $test = $current ? $current . ' ' . $word : $word;
            $bbox = @imagettfbbox($size, 0, $font, $test);
            $testW = $bbox ? abs($bbox[2] - $bbox[0]) : mb_strlen($test) * $size * 0.6;
            if ($testW > $maxWidth && $current) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $test;
            }
        }
        if ($current) $lines[] = $current;
    }
    return $lines;
}

function generateBuilderAudio(string $text, string $lessonId, int $slideIndex, string $lang = 'en'): ?string {
    if (empty(trim($text))) return null;

    $cacheDir = BASE_PATH . '/uploads/builder_audio/' . basename($lessonId) . '/' . basename($lang);
    if (!is_dir($cacheDir)) mkdir($cacheDir, 0755, true);
    $cachePath = $cacheDir . '/slide_' . intval($slideIndex) . '.mp3';
    $relPath = '/uploads/builder_audio/' . basename($lessonId) . '/' . basename($lang) . '/slide_' . intval($slideIndex) . '.mp3';

    if (file_exists($cachePath) && filesize($cachePath) > 0) return $relPath;

    $settings = getBuilderTTSSettings();
    $provider = $settings['provider'];

    if ($provider === 'edge') {
        return generateBuilderEdgeTTS($text, $cachePath, $relPath, $lang, $settings);
    } elseif ($provider === 'google') {
        return generateBuilderGoogleTTS($text, $cachePath, $relPath, $lang, $settings);
    } else {
        return generateBuilderElevenLabsTTS($text, $cachePath, $relPath, $settings);
    }
}

function generateBuilderEdgeTTS(string $text, string $cachePath, string $relPath, string $lang, array $settings): ?string {
    $voiceMap = [
        'hi' => 'hi-IN-SwaraNeural', 'en' => 'en-US-AriaNeural',
        'ta' => 'ta-IN-PallaviNeural', 'te' => 'te-IN-ShrutiNeural',
        'bn' => 'bn-IN-TanishaaNeural', 'mr' => 'mr-IN-AarohiNeural',
        'gu' => 'gu-IN-DhwaniNeural', 'kn' => 'kn-IN-SapnaNeural',
        'ml' => 'ml-IN-SobhanaNeural', 'pa' => 'pa-IN-GurpreetNeural',
        'es' => 'es-ES-ElviraNeural', 'fr' => 'fr-FR-DeniseNeural',
        'de' => 'de-DE-KatjaNeural', 'ja' => 'ja-JP-NanamiNeural',
        'ko' => 'ko-KR-SunHiNeural', 'zh' => 'zh-CN-XiaoxiaoNeural',
        'ar' => 'ar-SA-ZariyahNeural', 'pt' => 'pt-BR-FranciscaNeural',
        'ru' => 'ru-RU-SvetlanaNeural', 'it' => 'it-IT-ElsaNeural',
    ];

    $voice = $settings['edge_tts_voice'] ?? 'auto';
    if ($voice === 'auto' || empty($voice)) {
        $voice = $voiceMap[$lang] ?? $voiceMap['en'];
    }
    $rate = $settings['edge_tts_rate'] ?? '+0%';

    $python = defined('PYTHON_BIN') ? PYTHON_BIN : 'python3';

    $script = BASE_PATH . '/scripts/edge_tts_generate.py';
    if (!file_exists($script)) return null;

    $cmd = escapeshellarg($python) . ' ' . escapeshellarg($script)
         . ' ' . escapeshellarg($voice)
         . ' ' . escapeshellarg($rate)
         . ' ' . escapeshellarg($cachePath);

    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open($cmd, $descriptors, $pipes);
    if (!is_resource($proc)) return null;

    fwrite($pipes[0], $text);
    fclose($pipes[0]);
    stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    proc_close($proc);

    return (file_exists($cachePath) && filesize($cachePath) > 100) ? $relPath : null;
}

function generateBuilderGoogleTTS(string $text, string $cachePath, string $relPath, string $lang, array $settings): ?string {
    $apiKey = $settings['google_tts_api_key'] ?? '';
    if (empty($apiKey)) return generateBuilderEdgeTTS($text, $cachePath, $relPath, $lang, $settings);

    $voiceName = $settings['google_tts_voice_name'] ?? 'hi-IN-Neural2-A';
    $rate = $settings['google_tts_speaking_rate'] ?? 1.0;
    $langCode = substr($voiceName, 0, 5);

    $payload = [
        'input' => ['text' => $text],
        'voice' => [
            'languageCode' => $langCode,
            'name' => $voiceName,
        ],
        'audioConfig' => [
            'audioEncoding' => 'MP3',
            'speakingRate' => $rate,
        ],
    ];

    $ch = curl_init('https://texttospeech.googleapis.com/v1/text:synthesize?key=' . urlencode($apiKey));
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($resp, true);
    if (!empty($data['audioContent'])) {
        file_put_contents($cachePath, base64_decode($data['audioContent']));
        return (file_exists($cachePath) && filesize($cachePath) > 100) ? $relPath : null;
    }
    return null;
}

function generateBuilderElevenLabsTTS(string $text, string $cachePath, string $relPath, array $settings): ?string {
    $keys = $settings['api_keys'] ?? [];
    if (empty($keys)) return generateBuilderEdgeTTS($text, $cachePath, $relPath, 'en', $settings);

    $voiceId = $settings['voice_id'] ?? '21m00Tcm4TlvDq8ikWAM';
    $model = $settings['model'] ?? 'eleven_multilingual_v2';

    foreach ($keys as $key) {
        $payload = [
            'text' => $text,
            'model_id' => $model,
            'voice_settings' => ['stability' => 0.5, 'similarity_boost' => 0.75],
        ];

        $ch = curl_init("https://api.elevenlabs.io/v1/text-to-speech/{$voiceId}");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'xi-api-key: ' . $key,
                'Accept: audio/mpeg',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);
        $resp = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && strlen($resp) > 100) {
            file_put_contents($cachePath, $resp);
            return $relPath;
        }
    }
    return generateBuilderEdgeTTS($text, $cachePath, $relPath, 'en', $settings);
}

function builderTranslateText(string $text, string $targetLang): string {
    if ($targetLang === 'en' || empty($text)) return $text;
    $url = 'https://translate.googleapis.com/translate_a/single?client=gtx'
         . '&sl=en&tl=' . urlencode($targetLang) . '&dt=t&q=' . urlencode($text);
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_USERAGENT => 'Mozilla/5.0',
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        $result = '';
        if (is_array($data) && isset($data[0]) && is_array($data[0])) {
            foreach ($data[0] as $part) {
                if (isset($part[0])) $result .= $part[0];
            }
        }
        return $result ?: $text;
    }
    return $text;
}

switch ($action) {
    case 'upload-slide-image':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }
        if (!$auth->isLoggedIn() || !in_array($_SESSION['role'] ?? '', ['admin', 'instructor'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errCode = isset($_FILES['image']) ? $_FILES['image']['error'] : -1;
            $errMsgs = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds server upload limit (upload_max_filesize)',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds form limit',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'No file was selected',
                UPLOAD_ERR_NO_TMP_DIR => 'Server missing temp folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write to disk',
                UPLOAD_ERR_EXTENSION => 'Upload blocked by server extension',
            ];
            $msg = $errMsgs[$errCode] ?? 'No image uploaded or upload error (code: ' . $errCode . ')';
            echo json_encode(['success' => false, 'message' => $msg]);
            exit;
        }
        $file = $_FILES['image'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mimeType, $allowedTypes)) {
            echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, GIF, WEBP images allowed']);
            exit;
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'Image must be less than 5MB']);
            exit;
        }
        $uploadDir = BASE_PATH . '/uploads/builder_images';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $mimeToExt = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        $ext = $mimeToExt[$mimeType] ?? null;
        if (!$ext) {
            echo json_encode(['success' => false, 'message' => 'Unsupported image format']);
            exit;
        }
        $filename = substr(md5(uniqid(mt_rand(), true)), 0, 12) . '.' . $ext;
        $destPath = $uploadDir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            echo json_encode(['success' => false, 'message' => 'Failed to save image']);
            exit;
        }
        echo json_encode(['success' => true, 'data' => ['url' => '/uploads/builder_images/' . $filename, 'filename' => $filename]]);
        break;

    case 'save-slides':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }

        $lessonId = $input['lesson_id'] ?? '';
        $slides = $input['slides'] ?? [];

        if (empty($lessonId)) {
            echo json_encode(['success' => false, 'message' => 'Lesson ID required']);
            exit;
        }

        if (!verifyBuilderLessonAccess($lessonId)) {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }

        if (empty($slides) || !is_array($slides)) {
            echo json_encode(['success' => false, 'message' => 'At least one slide is required']);
            exit;
        }

        $slideData = [];
        foreach ($slides as $i => $slide) {
            $title = trim($slide['title'] ?? '');
            $description = trim($slide['description'] ?? '');
            if (empty($title) && empty($description)) continue;
            $showTitle           = ($slide['show_title']           ?? true) !== false;
            $showDesc            = ($slide['show_desc']            ?? true) !== false;
            $showBullets         = ($slide['show_bullets']         ?? true) !== false;
            $showNarration       = ($slide['show_narration']       ?? true) !== false;
            $showTitleNarration  = ($slide['show_title_narration']  ?? true) !== false;
            $showBulletsNarration= ($slide['show_bullets_narration']?? true) !== false;
            $sd = [
                'slide'                 => $i + 1,
                'title'                 => $title,
                'description'          => $description,
                'is_visible'            => true,
                'show_title'            => $showTitle,
                'show_desc'             => $showDesc,
                'show_bullets'          => $showBullets,
                'show_narration'        => $showNarration,
                'show_title_narration'  => $showTitleNarration,
                'show_bullets_narration'=> $showBulletsNarration,
            ];
            $image = trim($slide['image'] ?? '');
            if (!empty($image) && strpos($image, '/uploads/builder_images/') === 0) {
                $realPath = realpath(BASE_PATH . $image);
                $allowedDir = realpath(BASE_PATH . '/uploads/builder_images');
                if ($realPath && $allowedDir && strpos($realPath, $allowedDir) === 0) {
                    $sd['image'] = $image;
                }
            }
            $bgColor = trim($slide['bg_color'] ?? '');
            if (!empty($bgColor) && preg_match('/^#[0-9a-fA-F]{6}$/', $bgColor)) {
                $sd['bg_color'] = $bgColor;
            }
            $titleColor = trim($slide['title_color'] ?? '');
            if (!empty($titleColor) && preg_match('/^#[0-9a-fA-F]{6}$/', $titleColor)) {
                $sd['title_color'] = $titleColor;
            }
            $listStyle = trim($slide['list_style'] ?? '');
            $allowedListStyles = ['bullet', 'decimal', 'lower-alpha', 'lower-roman', 'upper-alpha'];
            if (!empty($listStyle) && in_array($listStyle, $allowedListStyles)) {
                $sd['list_style'] = $listStyle;
            }
            $bulletColor = trim($slide['bullet_color'] ?? '');
            if (!empty($bulletColor) && preg_match('/^#[0-9a-fA-F]{6}$/', $bulletColor)) {
                $sd['bullet_color'] = $bulletColor;
            }
            $cleanBullets = [];
            if (!empty($slide['bullets']) && is_array($slide['bullets'])) {
                foreach (array_slice($slide['bullets'], 0, 10) as $bullet) {
                    if (!is_string($bullet) && !is_int($bullet) && !is_float($bullet)) continue;
                    $b = trim((string)$bullet);
                    if ($b !== '' && mb_strlen($b) <= 300) {
                        $cleanBullets[] = $b;
                    }
                }
                if (!empty($cleanBullets)) {
                    $sd['bullets'] = $cleanBullets;
                }
            }
            $titleNarPart  = $showTitleNarration ? $title : '';
            $bulletsForNar = ($showBulletsNarration && !empty($cleanBullets)) ? $cleanBullets : [];
            if (!empty($bulletsForNar)) {
                $sd['text'] = ($titleNarPart !== '' ? $titleNarPart . "\n" : '') . implode('. ', $bulletsForNar);
            } elseif ($showNarration && $description !== '') {
                $descText = trim(strip_tags(html_entity_decode($description, ENT_QUOTES, 'UTF-8')));
                $sd['text'] = ($titleNarPart !== '' ? $titleNarPart . "\n" : '') . $descText;
            } elseif ($titleNarPart !== '') {
                $sd['text'] = $titleNarPart;
            } else {
                $sd['text'] = '';
            }
            $slideData[] = $sd;
        }

        if (empty($slideData)) {
            echo json_encode(['success' => false, 'message' => 'At least one slide with content is required']);
            exit;
        }

        $dataDir = BASE_PATH . '/uploads/ppt_data';
        if (!is_dir($dataDir)) mkdir($dataDir, 0755, true);

        $builderMeta = $dataDir . '/' . basename($lessonId) . '_builder.json';
        file_put_contents($builderMeta, json_encode([
            'type' => 'video_builder',
            'slides' => $slideData,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $oldImagesDir = BASE_PATH . '/uploads/builder_slides/' . basename($lessonId);
        if (is_dir($oldImagesDir)) {
            array_map('unlink', glob($oldImagesDir . '/slide-*.png'));
        }
        $oldAudioDir = BASE_PATH . '/uploads/builder_audio/' . basename($lessonId);
        if (is_dir($oldAudioDir)) {
            $langDirs = glob($oldAudioDir . '/*', GLOB_ONLYDIR);
            foreach ($langDirs as $ld) {
                array_map('unlink', glob($ld . '/slide_*.mp3'));
            }
        }
        $oldVideoDir = BASE_PATH . '/uploads/ppt_video/' . basename($lessonId);
        if (is_dir($oldVideoDir)) {
            array_map('unlink', glob($oldVideoDir . '/*.mp4'));
        }

        echo json_encode(['success' => true, 'message' => 'Slides saved', 'data' => ['slide_count' => count($slideData)]]);
        break;

    case 'generate-images':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }

        $lessonId = $input['lesson_id'] ?? '';
        if (empty($lessonId) || !verifyBuilderLessonAccess($lessonId)) {
            echo json_encode(['success' => false, 'message' => 'Access denied or invalid lesson']);
            exit;
        }

        $jsonPath = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '_builder.json';
        if (!file_exists($jsonPath)) {
            $jsonPath = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '.json';
        }
        if (!file_exists($jsonPath)) {
            echo json_encode(['success' => false, 'message' => 'No slide data found. Save slides first.']);
            exit;
        }
        $rawData = json_decode(file_get_contents($jsonPath), true);
        $slides = isset($rawData['slides']) ? $rawData['slides'] : $rawData;
        if (empty($slides)) {
            echo json_encode(['success' => false, 'message' => 'No slide data found']);
            exit;
        }
        $slides = array_values(array_filter($slides, function($s) { return ($s['is_visible'] ?? true) !== false; }));
        if (empty($slides)) {
            echo json_encode(['success' => false, 'message' => 'No visible slides to generate. Please make at least one slide visible.']);
            exit;
        }

        $outputDir = BASE_PATH . '/uploads/builder_slides/' . basename($lessonId);
        if (!is_dir($outputDir)) mkdir($outputDir, 0755, true);

        $existingImages = glob($outputDir . '/slide-*.png');
        if (!empty($existingImages)) {
            array_map('unlink', $existingImages);
        }

        $totalSlides = count($slides);
        $images = [];
        $failedCount = 0;
        foreach ($slides as $i => $s) {
            $showTitle = ($s['show_title'] ?? true) !== false;
            $showDesc  = ($s['show_desc']  ?? true) !== false;
            $title = $showTitle ? ($s['title'] ?? '') : '';
            $rawDesc = $showDesc ? ($s['description'] ?? '') : '';
            $desc = trim(strip_tags(html_entity_decode($rawDesc, ENT_QUOTES, 'UTF-8')));
            $slideImage = $s['image'] ?? '';
            $slideBgColor = $s['bg_color'] ?? '';
            $filename = sprintf('slide-%02d.png', $i + 1);
            $filepath = $outputDir . '/' . $filename;
            $ok = generateBuilderSlideImage($title, $desc, $i, $totalSlides, $filepath, $slideImage, $slideBgColor);
            if ($ok) {
                $images[] = str_replace(BASE_PATH, '', $filepath);
            } else {
                $failedCount++;
            }
        }

        if ($failedCount > 0 && empty($images)) {
            echo json_encode(['success' => false, 'message' => 'Failed to generate slide images. GD library may not be available.']);
        } else {
            echo json_encode(['success' => true, 'message' => 'Slide images generated' . ($failedCount > 0 ? " ($failedCount failed)" : ''), 'data' => ['images' => $images, 'count' => count($images)]]);
        }
        break;

    case 'generate-audio':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }

        $lessonId = $input['lesson_id'] ?? '';
        $slideIndex = intval($input['slide_index'] ?? -1);
        $lang = preg_replace('/[^a-zA-Z\-]/', '', $input['lang'] ?? 'en');

        if (empty($lessonId) || !verifyBuilderLessonAccess($lessonId)) {
            echo json_encode(['success' => false, 'message' => 'Access denied or invalid lesson']);
            exit;
        }

        $jsonPath = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '_builder.json';
        if (!file_exists($jsonPath)) {
            $jsonPath = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '.json';
        }
        if (!file_exists($jsonPath)) {
            echo json_encode(['success' => false, 'message' => 'No slide data found']);
            exit;
        }
        $rawData = json_decode(file_get_contents($jsonPath), true);
        $slides = isset($rawData['slides']) ? $rawData['slides'] : $rawData;
        $slides = array_values(array_filter($slides, function($s) { return ($s['is_visible'] ?? true) !== false; }));

        if ($slideIndex >= 0) {
            if (!isset($slides[$slideIndex])) {
                echo json_encode(['success' => false, 'message' => 'Invalid slide index']);
                exit;
            }
            $sl = $slides[$slideIndex];
            $showNarration = ($sl['show_narration'] ?? true) !== false;
            $desc = $showNarration ? ($sl['text'] ?? $sl['description'] ?? '') : '';
            $audioUrl = generateBuilderAudio($desc, $lessonId, $slideIndex, $lang);
            echo json_encode(['success' => true, 'data' => ['audio_url' => $audioUrl, 'slide_index' => $slideIndex, 'has_audio' => !empty($audioUrl)]]);
        } else {
            $results = [];
            $successCount = 0;
            $skipCount = 0;
            foreach ($slides as $i => $s) {
                $showNarration = ($s['show_narration'] ?? true) !== false;
                $desc = $showNarration ? ($s['text'] ?? $s['description'] ?? '') : '';
                if (empty(trim($desc))) {
                    $results[] = ['slide_index' => $i, 'audio_url' => null, 'skipped' => true];
                    $skipCount++;
                    continue;
                }
                $audioUrl = generateBuilderAudio($desc, $lessonId, $i, $lang);
                $results[] = ['slide_index' => $i, 'audio_url' => $audioUrl, 'has_audio' => !empty($audioUrl)];
                if (!empty($audioUrl)) $successCount++;
            }
            echo json_encode(['success' => true, 'message' => "$successCount audio files generated" . ($skipCount > 0 ? ", $skipCount slides skipped (no description)" : ''), 'data' => ['results' => $results, 'count' => count($results)]]);
        }
        break;

    case 'generate-video':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }

        $lessonId = $input['lesson_id'] ?? '';
        $lang = preg_replace('/[^a-zA-Z\-]/', '', $input['lang'] ?? 'en');
        $forceRegenerate = !empty($input['force']);

        if (empty($lessonId) || !verifyBuilderLessonAccess($lessonId)) {
            echo json_encode(['success' => false, 'message' => 'Access denied or invalid lesson']);
            exit;
        }

        $videoDir = BASE_PATH . '/uploads/ppt_video/' . basename($lessonId);
        $videoFile = $videoDir . '/' . basename($lang) . '.mp4';
        $videoUrl = '/uploads/ppt_video/' . basename($lessonId) . '/' . basename($lang) . '.mp4';
        $jsonPath = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '_builder.json';
        if (!file_exists($jsonPath)) {
            $jsonPath = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '.json';
        }

        if (!$forceRegenerate && file_exists($videoFile) && filesize($videoFile) > 1000) {
            $videoTime = filemtime($videoFile);
            $jsonTime = file_exists($jsonPath) ? filemtime($jsonPath) : 0;
            $transJsonCheck = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '_' . basename($lang) . '.json';
            if (file_exists($transJsonCheck)) {
                $transTime = filemtime($transJsonCheck);
                if ($transTime > $jsonTime) $jsonTime = $transTime;
            }
            if ($videoTime > $jsonTime) {
                echo json_encode(['success' => true, 'data' => ['video_url' => $videoUrl, 'cached' => true]]);
                exit;
            }
        }
        if (!file_exists($jsonPath)) {
            echo json_encode(['success' => false, 'message' => 'No slide data found']);
            exit;
        }
        $rawData = json_decode(file_get_contents($jsonPath), true);
        $slides = isset($rawData['slides']) ? $rawData['slides'] : $rawData;
        $slides = array_values(array_filter($slides, function($s) { return ($s['is_visible'] ?? true) !== false; }));

        $translatedSlides = null;
        if ($lang !== 'en') {
            $transJsonPath = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '_builder_' . basename($lang) . '.json';
            if (!file_exists($transJsonPath)) {
                $transJsonPath = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '_' . basename($lang) . '.json';
            }
            if (file_exists($transJsonPath)) {
                $transData = json_decode(file_get_contents($transJsonPath), true);
                if (is_array($transData) && isset($transData['translations'])) {
                    $translatedSlides = $transData['translations'];
                } elseif (is_array($transData) && !empty($transData) && !isset($transData['hash'])) {
                    $translatedSlides = $transData;
                }
            }
            if ($translatedSlides === null && !empty($slides)) {
                $translatedSlides = [];
                foreach ($slides as $s) {
                    $showTitle     = ($s['show_title']     ?? true) !== false;
                    $showDesc      = ($s['show_desc']      ?? true) !== false;
                    $showNarration = ($s['show_narration'] ?? true) !== false;
                    $title = $showTitle ? trim($s['title'] ?? '') : '';
                    $desc  = $showDesc  ? trim($s['description'] ?? '') : '';
                    if (!empty($title) || !empty($desc)) {
                        $tTitle = !empty($title) ? builderTranslateText($title, $lang) : '';
                        $tDesc  = !empty($desc)  ? builderTranslateText($desc,  $lang) : '';
                        $translatedSlides[] = $tTitle . ($tDesc ? "\n" . $tDesc : '');
                    } elseif ($showNarration) {
                        $text = trim($s['text'] ?? '');
                        $translatedSlides[] = !empty($text) ? builderTranslateText($text, $lang) : '';
                    } else {
                        $translatedSlides[] = '';
                    }
                }
                if (!empty($translatedSlides)) {
                    $cacheDir = BASE_PATH . '/uploads/ppt_data';
                    if (!is_dir($cacheDir)) mkdir($cacheDir, 0755, true);
                    $sourceTexts = array_map(function($s) { return $s['text'] ?? ''; }, $slides);
                    $cacheData = ['hash' => md5(json_encode($sourceTexts)), 'translations' => $translatedSlides];
                    $builderCachePath = $cacheDir . '/' . basename($lessonId) . '_builder_' . basename($lang) . '.json';
                    file_put_contents($builderCachePath, json_encode($cacheData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                }
            }
        }

        if ($lang !== 'en') {
            $slideImagesDir = BASE_PATH . '/uploads/builder_slides/' . basename($lessonId) . '/' . basename($lang);
        } else {
            $slideImagesDir = BASE_PATH . '/uploads/builder_slides/' . basename($lessonId);
        }

        $totalSlides = count($slides);
        if (!is_dir($slideImagesDir)) mkdir($slideImagesDir, 0755, true);
        $existingImages = glob($slideImagesDir . '/slide-*.png');
        if (!empty($existingImages)) {
            array_map('unlink', $existingImages);
        }
        foreach ($slides as $i => $s) {
            $filename = sprintf('slide-%02d.png', $i + 1);
            $filepath = $slideImagesDir . '/' . $filename;
            $slideImage = $s['image'] ?? '';

            $slideBgColor = $s['bg_color'] ?? '';
            if ($translatedSlides !== null && isset($translatedSlides[$i])) {
                $transText = is_string($translatedSlides[$i]) ? $translatedSlides[$i] : ($translatedSlides[$i]['text'] ?? '');
                $lines = explode("\n", $transText, 2);
                $transTitle = trim($lines[0] ?? '');
                $transDesc = trim($lines[1] ?? '');
                generateBuilderSlideImage($transTitle, $transDesc, $i, $totalSlides, $filepath, $slideImage, $slideBgColor);
            } else {
                $showTitle = ($s['show_title'] ?? true) !== false;
                $showDesc  = ($s['show_desc']  ?? true) !== false;
                $rawDescImg = $showDesc ? ($s['description'] ?? '') : '';
                generateBuilderSlideImage(
                    $showTitle ? ($s['title'] ?? '') : '',
                    trim(strip_tags(html_entity_decode($rawDescImg, ENT_QUOTES, 'UTF-8'))),
                    $i, $totalSlides, $filepath, $slideImage, $slideBgColor
                );
            }
        }
        $imageFiles = glob($slideImagesDir . '/slide-*.png');
        sort($imageFiles);

        if (empty($imageFiles)) {
            echo json_encode(['success' => false, 'message' => 'Failed to generate slide images']);
            exit;
        }

        if (!is_dir($videoDir)) mkdir($videoDir, 0755, true);

        $tempDir = sys_get_temp_dir() . '/vb_' . basename($lessonId) . '_' . time();
        mkdir($tempDir, 0755, true);

        $segmentFiles = [];
        $totalSlides = min(count($imageFiles), count($slides));
        $defaultDuration = 5;

        for ($i = 0; $i < $totalSlides; $i++) {
            $imgPath = $imageFiles[$i];
            $audioPath = BASE_PATH . '/uploads/builder_audio/' . basename($lessonId) . '/' . basename($lang) . '/slide_' . $i . '.mp3';
            $segFile = $tempDir . '/seg_' . str_pad($i, 4, '0', STR_PAD_LEFT) . '.mp4';

            $showNarration = ($slides[$i]['show_narration'] ?? true) !== false;
            $desc = $showNarration ? ($slides[$i]['text'] ?? $slides[$i]['description'] ?? '') : '';
            if (!empty(trim($desc)) && !file_exists($audioPath)) {
                generateBuilderAudio($desc, $lessonId, $i, $lang);
            }

            if (file_exists($audioPath) && filesize($audioPath) > 100) {
                $durationCmd = "ffprobe -v quiet -show_entries format=duration -of csv=p=0 " . escapeshellarg($audioPath) . " 2>/dev/null";
                $audioDuration = trim(shell_exec($durationCmd) ?? '');
                $dur = floatval($audioDuration);
                if ($dur < 1) $dur = $defaultDuration;

                $cmd = "ffmpeg -y -loop 1 -i " . escapeshellarg($imgPath)
                     . " -i " . escapeshellarg($audioPath)
                     . " -c:v libx264 -preset ultrafast -tune stillimage -pix_fmt yuv420p"
                     . " -c:a aac -b:a 128k -ar 44100 -ac 2"
                     . " -t " . escapeshellarg(number_format($dur + 0.5, 2, '.', ''))
                     . " -shortest -vf \"scale=1280:720:force_original_aspect_ratio=decrease,pad=1280:720:(ow-iw)/2:(oh-ih)/2:black\""
                     . " " . escapeshellarg($segFile) . " 2>&1";
            } else {
                $cmd = "ffmpeg -y -loop 1 -i " . escapeshellarg($imgPath)
                     . " -f lavfi -i anullsrc=r=44100:cl=stereo"
                     . " -c:v libx264 -preset ultrafast -tune stillimage -pix_fmt yuv420p"
                     . " -c:a aac -b:a 128k"
                     . " -t " . $defaultDuration
                     . " -vf \"scale=1280:720:force_original_aspect_ratio=decrease,pad=1280:720:(ow-iw)/2:(oh-ih)/2:black\""
                     . " " . escapeshellarg($segFile) . " 2>&1";
            }

            shell_exec($cmd);
            if (file_exists($segFile) && filesize($segFile) > 0) {
                $segmentFiles[] = $segFile;
            }
        }

        if (empty($segmentFiles)) {
            shell_exec("rm -rf " . escapeshellarg($tempDir));
            echo json_encode(['success' => false, 'message' => 'Failed to generate video segments. FFmpeg may not be available.']);
            exit;
        }

        $concatFile = $tempDir . '/filelist.txt';
        $lines = [];
        foreach ($segmentFiles as $sf) {
            $lines[] = "file " . escapeshellarg($sf);
        }
        file_put_contents($concatFile, implode("\n", $lines));

        $concatCmd = "ffmpeg -y -f concat -safe 0 -i " . escapeshellarg($concatFile)
                   . " -c:v libx264 -preset ultrafast -pix_fmt yuv420p"
                   . " -c:a aac -b:a 128k"
                   . " " . escapeshellarg($videoFile) . " 2>&1";
        shell_exec($concatCmd);

        shell_exec("rm -rf " . escapeshellarg($tempDir));

        if (file_exists($videoFile) && filesize($videoFile) > 1000) {
            echo json_encode(['success' => true, 'data' => ['video_url' => $videoUrl]]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to generate final video. FFmpeg may not be available.']);
        }
        break;

    case 'get-slides':
        $lessonId = $input['lesson_id'] ?? '';
        if (empty($lessonId)) {
            echo json_encode(['success' => false, 'message' => 'Lesson ID required']);
            exit;
        }

        if (!verifyBuilderLessonAccess($lessonId)) {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }

        $builderMeta = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '_builder.json';
        if (!file_exists($builderMeta)) {
            echo json_encode(['success' => true, 'data' => ['slides' => [], 'is_builder' => false]]);
            exit;
        }

        $meta = json_decode(file_get_contents($builderMeta), true);
        $slides = $meta['slides'] ?? [];

        echo json_encode(['success' => true, 'data' => ['slides' => $slides, 'is_builder' => true]]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action: ' . $action]);
        break;
}
