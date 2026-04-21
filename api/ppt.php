<?php
require_once __DIR__ . '/../config.php';

if (!$auth->isLoggedIn()) {
    header('Content-Type: application/json');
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

function verifyLessonAccess(string $lessonId): bool {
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

function getContentType(array $input): string {
    return ($input['type'] ?? 'ppt') === 'builder' ? 'builder' : 'ppt';
}

function getAudioBaseDir(string $lessonId, string $type): string {
    if ($type === 'builder') {
        return BASE_PATH . '/uploads/builder_audio/' . basename($lessonId);
    }
    return BASE_PATH . '/uploads/ppt_audio/' . basename($lessonId);
}

function getSlidesBaseDir(string $lessonId, string $type): string {
    if ($type === 'builder') {
        return BASE_PATH . '/uploads/builder_slides/' . basename($lessonId);
    }
    return BASE_PATH . '/uploads/ppt_slides/' . basename($lessonId);
}

function getLanguagesField(string $type): string {
    return $type === 'builder' ? 'builder_languages' : 'ppt_languages';
}

function getAudioRelBase(string $lessonId, string $type): string {
    if ($type === 'builder') {
        return '/uploads/builder_audio/' . basename($lessonId);
    }
    return '/uploads/ppt_audio/' . basename($lessonId);
}

function getTTSSettings(): array {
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

function getElevenLabsSettings(): array {
    return getTTSSettings();
}

function getGoogleTTSVoiceName(string $lang, string $voiceType, string $defaultVoice): string {
    $voiceMap = [
        'Neural2' => [
            'en' => 'en-US-Neural2-D', 'hi' => 'hi-IN-Neural2-A', 'ta' => 'ta-IN-Neural2-A',
            'te' => 'te-IN-Neural2-A', 'bn' => 'bn-IN-Neural2-A', 'mr' => 'mr-IN-Neural2-A',
            'gu' => 'gu-IN-Neural2-A', 'kn' => 'kn-IN-Neural2-A', 'ml' => 'ml-IN-Neural2-A',
            'pa' => 'pa-IN-Neural2-A', 'es' => 'es-US-Neural2-A', 'fr' => 'fr-FR-Neural2-A',
            'de' => 'de-DE-Neural2-A', 'ja' => 'ja-JP-Neural2-B', 'ko' => 'ko-KR-Neural2-A',
            'zh' => 'cmn-CN-Neural2-A', 'ar' => 'ar-XA-Neural2-A', 'pt' => 'pt-BR-Neural2-A',
            'ru' => 'ru-RU-Neural2-A', 'it' => 'it-IT-Neural2-A', 'nl' => 'nl-NL-Neural2-A',
            'tr' => 'tr-TR-Neural2-A', 'pl' => 'pl-PL-Neural2-A', 'sv' => 'sv-SE-Neural2-A',
            'id' => 'id-ID-Neural2-A', 'fil' => 'fil-PH-Neural2-A', 'uk' => 'uk-UA-Neural2-A',
            'da' => 'da-DK-Neural2-A', 'fi' => 'fi-FI-Neural2-A', 'nb' => 'nb-NO-Neural2-A',
            'th' => 'th-TH-Neural2-C', 'vi' => 'vi-VN-Neural2-A', 'cs' => 'cs-CZ-Neural2-A',
            'el' => 'el-GR-Neural2-A', 'ro' => 'ro-RO-Neural2-A', 'hu' => 'hu-HU-Neural2-A',
            'sk' => 'sk-SK-Neural2-A', 'bg' => 'bg-BG-Neural2-A', 'hr' => 'sr-RS-Neural2-A',
            'ms' => 'ms-MY-Neural2-A',
        ],
        'WaveNet' => [
            'en' => 'en-US-Wavenet-D', 'hi' => 'hi-IN-Wavenet-A', 'ta' => 'ta-IN-Wavenet-A',
            'te' => 'te-IN-Wavenet-A', 'bn' => 'bn-IN-Wavenet-A', 'mr' => 'mr-IN-Wavenet-A',
            'gu' => 'gu-IN-Wavenet-A', 'kn' => 'kn-IN-Wavenet-A', 'ml' => 'ml-IN-Wavenet-A',
            'es' => 'es-US-Wavenet-A', 'fr' => 'fr-FR-Wavenet-A', 'de' => 'de-DE-Wavenet-A',
            'ja' => 'ja-JP-Wavenet-B', 'ko' => 'ko-KR-Wavenet-A', 'zh' => 'cmn-CN-Wavenet-A',
            'ar' => 'ar-XA-Wavenet-A', 'pt' => 'pt-BR-Wavenet-A', 'ru' => 'ru-RU-Wavenet-A',
            'it' => 'it-IT-Wavenet-A', 'nl' => 'nl-NL-Wavenet-A', 'tr' => 'tr-TR-Wavenet-A',
            'pl' => 'pl-PL-Wavenet-A', 'sv' => 'sv-SE-Wavenet-A', 'id' => 'id-ID-Wavenet-A',
            'fil' => 'fil-PH-Wavenet-A', 'uk' => 'uk-UA-Wavenet-A', 'da' => 'da-DK-Wavenet-A',
            'fi' => 'fi-FI-Wavenet-A', 'nb' => 'nb-NO-Wavenet-A', 'th' => 'th-TH-Standard-A',
            'vi' => 'vi-VN-Wavenet-A', 'cs' => 'cs-CZ-Wavenet-A', 'el' => 'el-GR-Wavenet-A',
            'ro' => 'ro-RO-Wavenet-A', 'hu' => 'hu-HU-Wavenet-A', 'sk' => 'sk-SK-Wavenet-A',
            'bg' => 'bg-BG-Standard-A',
        ],
        'Studio' => [
            'en' => 'en-US-Studio-O', 'hi' => 'hi-IN-Neural2-A', 'de' => 'de-DE-Studio-B',
            'fr' => 'fr-FR-Studio-A', 'es' => 'es-US-Studio-B', 'pt' => 'pt-BR-Neural2-A',
            'it' => 'it-IT-Neural2-A',
        ],
    ];
    $map = $voiceMap[$voiceType] ?? $voiceMap['Neural2'];
    return $map[$lang] ?? $defaultVoice;
}

function generateAudioWithGoogleTTS(string $text, string $lang, string $cachePath, array $settings): ?string {
    global $lastAudioError;
    $apiKey = $settings['google_tts_api_key'];
    if (empty($apiKey)) {
        $lastAudioError = 'Google Cloud TTS API key not configured';
        return null;
    }

    $voiceType = $settings['google_tts_voice_type'];
    $voiceName = getGoogleTTSVoiceName($lang, $voiceType, $settings['google_tts_voice_name']);
    $speakingRate = $settings['google_tts_speaking_rate'];

    $langCodeMap = [
        'en' => 'en-US', 'hi' => 'hi-IN', 'ta' => 'ta-IN', 'te' => 'te-IN',
        'bn' => 'bn-IN', 'mr' => 'mr-IN', 'gu' => 'gu-IN', 'kn' => 'kn-IN',
        'ml' => 'ml-IN', 'pa' => 'pa-IN', 'es' => 'es-US', 'fr' => 'fr-FR',
        'de' => 'de-DE', 'ja' => 'ja-JP', 'ko' => 'ko-KR', 'zh' => 'cmn-CN',
        'ar' => 'ar-XA', 'pt' => 'pt-BR', 'ru' => 'ru-RU', 'it' => 'it-IT',
        'nl' => 'nl-NL', 'tr' => 'tr-TR', 'pl' => 'pl-PL', 'sv' => 'sv-SE',
        'id' => 'id-ID', 'fil' => 'fil-PH', 'uk' => 'uk-UA', 'da' => 'da-DK',
        'fi' => 'fi-FI', 'nb' => 'nb-NO', 'th' => 'th-TH', 'vi' => 'vi-VN',
        'cs' => 'cs-CZ', 'el' => 'el-GR', 'ro' => 'ro-RO', 'hu' => 'hu-HU',
        'sk' => 'sk-SK', 'bg' => 'bg-BG', 'hr' => 'sr-RS', 'ms' => 'ms-MY',
    ];
    $langCode = $langCodeMap[$lang] ?? 'en-US';

    $voiceNameParts = explode('-', $voiceName);
    if (count($voiceNameParts) >= 2) {
        $langCode = $voiceNameParts[0] . '-' . $voiceNameParts[1];
    }

    $body = [
        'input' => ['text' => $text],
        'voice' => [
            'languageCode' => $langCode,
            'name' => $voiceName,
        ],
        'audioConfig' => [
            'audioEncoding' => 'MP3',
            'speakingRate' => $speakingRate,
            'pitch' => 0,
        ],
    ];

    $url = 'https://texttospeech.googleapis.com/v1/text:synthesize?key=' . urlencode($apiKey);
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($body),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if (!empty($curlError)) {
        $lastAudioError = 'Google TTS connection error: ' . $curlError;
        return null;
    }

    $data = json_decode($response, true);

    if ($httpCode === 200 && isset($data['audioContent'])) {
        $audioBytes = base64_decode($data['audioContent']);
        if ($audioBytes && strlen($audioBytes) > 100) {
            file_put_contents($cachePath, $audioBytes);
            return true;
        }
        $lastAudioError = 'Google TTS returned empty audio';
        return null;
    }

    $errMsg = $data['error']['message'] ?? "HTTP $httpCode";
    $errCode = $data['error']['code'] ?? $httpCode;
    $lastAudioError = "Google TTS error ($errCode): $errMsg";
    return null;
}

function getEdgeTTSVoiceName(string $lang, string $defaultVoice): string {
    $voiceMap = [
        'en' => 'en-US-AriaNeural', 'hi' => 'hi-IN-SwaraNeural', 'ta' => 'ta-IN-PallaviNeural',
        'te' => 'te-IN-ShrutiNeural', 'bn' => 'bn-IN-TanishaaNeural', 'mr' => 'mr-IN-AarohiNeural',
        'gu' => 'gu-IN-DhwaniNeural', 'kn' => 'kn-IN-SapnaNeural', 'ml' => 'ml-IN-SobhanaNeural',
        'ur' => 'ur-IN-GulNeural',
        'es' => 'es-ES-ElviraNeural', 'fr' => 'fr-FR-DeniseNeural', 'de' => 'de-DE-KatjaNeural',
        'ja' => 'ja-JP-NanamiNeural', 'ko' => 'ko-KR-SunHiNeural', 'zh' => 'zh-CN-XiaoxiaoNeural',
        'ar' => 'ar-SA-ZariyahNeural', 'pt' => 'pt-BR-FranciscaNeural', 'ru' => 'ru-RU-SvetlanaNeural',
        'it' => 'it-IT-ElsaNeural', 'nl' => 'nl-NL-ColetteNeural', 'tr' => 'tr-TR-EmelNeural',
        'pl' => 'pl-PL-ZofiaNeural', 'sv' => 'sv-SE-SofieNeural', 'id' => 'id-ID-GadisNeural',
        'fil' => 'fil-PH-BlessicaNeural', 'uk' => 'uk-UA-PolinaNeural', 'da' => 'da-DK-ChristelNeural',
        'fi' => 'fi-FI-NooraNeural', 'nb' => 'nb-NO-PernilleNeural', 'th' => 'th-TH-PremwadeeNeural',
        'vi' => 'vi-VN-HoaiMyNeural', 'cs' => 'cs-CZ-VlastaNeural', 'el' => 'el-GR-AthinaNeural',
        'ro' => 'ro-RO-AlinaNeural', 'hu' => 'hu-HU-NoemiNeural', 'sk' => 'sk-SK-ViktoriaNeural',
        'bg' => 'bg-BG-KalinaNeural', 'hr' => 'hr-HR-GabrijelaNeural', 'ms' => 'ms-MY-YasminNeural',
        'af' => 'af-ZA-AdriNeural',
    ];
    return $voiceMap[$lang] ?? $defaultVoice;
}

function generateAudioWithEdgeTTS(string $text, string $lang, string $cachePath, array $settings): ?string {
    global $lastAudioError;

    if (empty(trim($text))) {
        $lastAudioError = 'Edge-TTS: No text provided for audio generation';
        return null;
    }

    $voice = $settings['edge_tts_voice'] ?? '';
    if (empty($voice) || $voice === 'auto') {
        $voice = getEdgeTTSVoiceName($lang, 'en-US-AriaNeural');
    }

    $rate = $settings['edge_tts_rate'] ?? '+0%';
    if ($rate === '0%' || $rate === '+0%') {
        $rate = '+0%';
    }

    if (file_exists($cachePath)) @unlink($cachePath);

    $scriptPath = BASE_PATH . '/scripts/edge_tts_generate.py';
    $cmd = sprintf(
        '%s %s %s %s %s',
        escapeshellarg(PYTHON_BIN),
        escapeshellarg($scriptPath),
        escapeshellarg($voice),
        escapeshellarg($rate),
        escapeshellarg($cachePath)
    );

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $proc = proc_open($cmd, $descriptors, $pipes);

    if (!is_resource($proc)) {
        $lastAudioError = 'Edge-TTS: Failed to start Python process';
        return null;
    }

    fwrite($pipes[0], $text);
    fclose($pipes[0]);

    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);

    $returnCode = proc_close($proc);

    $result = json_decode(trim($stdout), true);

    if ($result && ($result['success'] ?? false) && file_exists($cachePath) && filesize($cachePath) > 100) {
        return true;
    }

    $errorMsg = $result['error'] ?? trim($stderr ?: $stdout);
    $attempts = $result['attempts'] ?? 1;
    $lastAudioError = "Edge-TTS generation failed after {$attempts} attempts: " . $errorMsg;
    return null;
}

function resolveImagePath(string $relativePath): string {
    if (empty($relativePath)) return '';
    $fullPath = BASE_PATH . $relativePath;
    if (file_exists($fullPath)) return $relativePath;
    $base = preg_replace('/\.[^.]+$/', '', $relativePath);
    foreach (['webp', 'png', 'jpg', 'jpeg', 'gif'] as $ext) {
        $tryRel = $base . '.' . $ext;
        if (file_exists(BASE_PATH . $tryRel)) {
            return $tryRel;
        }
    }
    return $relativePath;
}

function getSlideData(string $lessonId, string $contentType = 'ppt'): ?array {
    if ($contentType === 'builder') {
        $jsonPath = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '_builder.json';
    } else {
        $jsonPath = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '.json';
    }
    if (!file_exists($jsonPath)) {
        return null;
    }
    $data = json_decode(file_get_contents($jsonPath), true);
    if ($contentType === 'builder' && isset($data['slides'])) {
        $slides = $data['slides'];
    } else {
        $slides = $data;
    }
    if (is_array($slides)) {
        $slides = array_values(array_filter($slides, function($s) { return ($s['is_visible'] ?? true) !== false; }));
        foreach ($slides as &$s) {
            if (isset($s['image']) && !empty($s['image'])) {
                $s['image'] = resolveImagePath($s['image']);
            }
            $showTitle            = ($s['show_title']            ?? true) !== false;
            $showDesc             = ($s['show_desc']             ?? true) !== false;
            $showBullets          = ($s['show_bullets']          ?? true) !== false;
            $showNarration        = ($s['show_narration']        ?? true) !== false;
            $showTitleNarration   = ($s['show_title_narration']  ?? true) !== false;
            $showBulletsNarration = ($s['show_bullets_narration']?? true) !== false;
            $rawTitle    = trim($s['title']       ?? '');
            $rawDesc     = trim(strip_tags($s['description'] ?? ''));
            $rawBullets  = (!empty($s['bullets']) && is_array($s['bullets']))
                ? array_values(array_filter(array_map('trim', $s['bullets'])))
                : [];
            if (!$showTitle)   { $s['title']       = ''; }
            if (!$showDesc)    { $s['description'] = ''; }
            if (!$showBullets) { $s['bullets']     = []; }
            $titleNarPart  = $showTitleNarration ? $rawTitle : '';
            $bulletsForNar = ($showBulletsNarration && !empty($rawBullets)) ? $rawBullets : [];
            if (!empty($bulletsForNar)) {
                $s['text'] = ($titleNarPart !== '' ? $titleNarPart . "\n" : '') . implode('. ', $bulletsForNar);
            } elseif ($showNarration && $rawDesc !== '') {
                $s['text'] = ($titleNarPart !== '' ? $titleNarPart . "\n" : '') . $rawDesc;
            } elseif ($titleNarPart !== '') {
                $s['text'] = $titleNarPart;
            } else {
                /* Fallback: old PptParser format stores text directly in the 'text'
                   key (no title/description/bullets). Preserve it so that
                   language-status correctly counts slides with text. */
                $legacy = trim($s['text'] ?? '');
                $s['text'] = $legacy;
            }
        }
        unset($s);
    }
    return $slides;
}

function translateText(string $text, string $targetLang): string {
    if ($targetLang === 'en' || empty($text)) {
        return $text;
    }

    $url = 'https://translate.googleapis.com/translate_a/single?client=gtx'
         . '&sl=en'
         . '&tl=' . urlencode($targetLang)
         . '&dt=t'
         . '&q=' . urlencode($text);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_USERAGENT => 'Mozilla/5.0',
        CURLOPT_ENCODING => '',
        CURLOPT_HTTPHEADER => ['Accept-Charset: utf-8'],
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        if (!mb_check_encoding($response, 'UTF-8')) {
            $response = mb_convert_encoding($response, 'UTF-8', 'auto');
        }
        $data = json_decode($response, true);
        $result = '';
        if (is_array($data) && isset($data[0]) && is_array($data[0])) {
            foreach ($data[0] as $part) {
                if (isset($part[0])) {
                    $result .= $part[0];
                }
            }
        }
        if (!empty($result)) {
            if (mb_check_encoding($result, 'UTF-8')) {
                return $result;
            }
            return $text;
        }
        return $text;
    }
    return $text;
}

$lastAudioError = '';

function generateAudioForSlide(string $text, string $lessonId, int $slideIndex, string $lang, string $contentType = 'ppt'): ?string {
    global $lastAudioError;
    $lastAudioError = '';

    $settings = getTTSSettings();
    $provider = $settings['provider'];

    $audioBase = getAudioBaseDir($lessonId, $contentType);
    $audioRelBase = getAudioRelBase($lessonId, $contentType);
    $cacheDir = $audioBase . '/' . basename($lang);
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0755, true);
    }
    $cachePath = $cacheDir . '/slide_' . intval($slideIndex) . '.mp3';
    $relPath = $audioRelBase . '/' . basename($lang) . '/slide_' . intval($slideIndex) . '.mp3';

    if (file_exists($cachePath) && filesize($cachePath) > 0) {
        return $relPath;
    }

    $translatedText = translateText($text, $lang);
    if (empty(trim($translatedText))) {
        $lastAudioError = 'Slide text is empty after translation';
        return null;
    }

    if ($provider === 'google_tts') {
        $result = generateAudioWithGoogleTTS($translatedText, $lang, $cachePath, $settings);
        if ($result) {
            return $relPath;
        }
        return null;
    }

    if ($provider === 'edge_tts') {
        $result = generateAudioWithEdgeTTS($translatedText, $lang, $cachePath, $settings);
        if ($result) {
            return $relPath;
        }
        return null;
    }

    $apiKeys = $settings['api_keys'];
    if (empty($apiKeys)) {
        $lastAudioError = 'ElevenLabs API key not configured';
        return null;
    }

    $voiceId = $settings['voice_id'];
    $url = "https://api.elevenlabs.io/v1/text-to-speech/{$voiceId}";

    $body = [
        'text' => $translatedText,
        'model_id' => $settings['model'],
        'voice_settings' => [
            'stability' => 0.5,
            'similarity_boost' => 0.75,
        ],
    ];

    $supportedLangCodes = ['en','es','fr','de','it','pt','pl','hi','ja','ko','zh','ar','nl','tr','sv','id','fil','tl','uk','el','cs','fi','ro','da','bg','ms','sk','hr','ta','ru'];
    if ($lang !== 'en' && in_array($lang, $supportedLangCodes)) {
        $body['language_code'] = $lang;
    }

    $allErrors = [];

    foreach ($apiKeys as $keyIndex => $apiKey) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'xi-api-key: ' . $apiKey,
                'Content-Type: application/json',
                'Accept: audio/mpeg',
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        curl_close($ch);

        if ($curlErrno !== 0) {
            $allErrors[] = 'Key ' . ($keyIndex + 1) . ': Connection error - ' . $curlError;
            continue;
        }

        if ($httpCode === 200 && $response && strlen($response) > 100) {
            file_put_contents($cachePath, $response);
            return $relPath;
        }

        if ($httpCode === 401 || $httpCode === 402 || $httpCode === 403 || $httpCode === 429) {
            $errBody = json_decode($response, true);
            $errMsg = $errBody['detail']['message'] ?? $errBody['detail'] ?? $errBody['message'] ?? "HTTP $httpCode";
            if (is_array($errMsg)) $errMsg = json_encode($errMsg);
            $allErrors[] = 'Key ' . ($keyIndex + 1) . ': ' . $errMsg;
            continue;
        }

        $errBody = json_decode($response, true);
        $errMsg = $errBody['detail']['message'] ?? $errBody['detail'] ?? $errBody['message'] ?? "HTTP $httpCode";
        if (is_array($errMsg)) $errMsg = json_encode($errMsg);
        $allErrors[] = 'Key ' . ($keyIndex + 1) . ': ' . $errMsg;
        break;
    }

    $lastAudioError = 'All API keys failed. ' . implode(' | ', $allErrors);
    return null;
}

try {
    switch ($action) {
        case 'get-slides':
            header('Content-Type: application/json');
            $lessonId = $input['lesson_id'] ?? '';
            if (empty($lessonId)) {
                echo json_encode(['success' => false, 'message' => 'Lesson ID required']);
                exit;
            }

            $contentType = getContentType($input);
            $slides = getSlideData($lessonId, $contentType);
            if ($slides === null) {
                echo json_encode(['success' => false, 'message' => 'No slide data found for this lesson']);
                exit;
            }

            $cachedAudio = [];
            $audioBaseDir = getAudioBaseDir($lessonId, $contentType);
            if (is_dir($audioBaseDir)) {
                $langDirs = scandir($audioBaseDir);
                foreach ($langDirs as $langDir) {
                    if ($langDir === '.' || $langDir === '..') continue;
                    $langPath = $audioBaseDir . '/' . $langDir;
                    if (is_dir($langPath)) {
                        $cachedSlides = [];
                        foreach (glob($langPath . '/slide_*.mp3') as $audioFile) {
                            if (preg_match('/slide_(\d+)\.mp3$/', $audioFile, $m)) {
                                $cachedSlides[] = intval($m[1]);
                            }
                        }
                        if (!empty($cachedSlides)) {
                            $cachedAudio[$langDir] = $cachedSlides;
                        }
                    }
                }
            }

            echo json_encode([
                'success' => true,
                'data' => [
                    'slides' => $slides,
                    'cached_audio' => $cachedAudio,
                    'total_slides' => count($slides),
                ]
            ]);
            break;

        case 'get-slide-images':
            header('Content-Type: application/json');
            $lessonId = $input['lesson_id'] ?? '';
            $requestLang = preg_replace('/[^a-zA-Z\-]/', '', $input['lang'] ?? '');
            if (empty($lessonId)) {
                echo json_encode(['success' => false, 'message' => 'Lesson ID required']);
                exit;
            }

            $contentType = getContentType($input);
            $slideImagesDir = getSlidesBaseDir($lessonId, $contentType);
            $slidesRelBase = ($contentType === 'builder') ? '/uploads/builder_slides/' : '/uploads/ppt_slides/';
            $images = [];
            $langMatched = false;

            // Always collect English base images first
            $englishImages = [];
            if (is_dir($slideImagesDir)) {
                $efiles = glob($slideImagesDir . '/slide-*.png');
                sort($efiles);
                foreach ($efiles as $f) {
                    if (!is_dir($slideImagesDir . '/' . pathinfo($f, PATHINFO_FILENAME))) {
                        $englishImages[] = $slidesRelBase . basename($lessonId) . '/' . basename($f);
                    }
                }
            }

            // Collect translated images (keyed by slide number) if a non-English lang was requested
            $translatedImageMap = [];
            if (!empty($requestLang) && $requestLang !== 'en') {
                $langImagesDir = $slideImagesDir . '/' . basename($requestLang);
                if (is_dir($langImagesDir)) {
                    $tfiles = glob($langImagesDir . '/slide-*.png');
                    sort($tfiles);
                    foreach ($tfiles as $f) {
                        if (preg_match('/slide-(\d+)\.png$/i', basename($f), $m)) {
                            $translatedImageMap[(int)$m[1]] = $slidesRelBase . basename($lessonId) . '/' . basename($requestLang) . '/' . basename($f);
                        }
                    }
                }
            }

            // Merge: for each English slide position, prefer translated image, fall back to English
            if (!empty($requestLang) && $requestLang !== 'en' && !empty($translatedImageMap)) {
                $langMatched = true;
                $images = [];
                foreach ($englishImages as $englishImg) {
                    if (preg_match('/slide-(\d+)\.png$/i', basename($englishImg), $m)) {
                        $images[] = $translatedImageMap[(int)$m[1]] ?? $englishImg;
                    } else {
                        $images[] = $englishImg;
                    }
                }
                // If no English images exist yet, serve whatever translated images we have
                if (empty($images)) {
                    $images = array_values($translatedImageMap);
                }
            } else {
                $images = $englishImages;
            }

            if (empty($images)) {
                if ($contentType === 'builder') {
                    $builderJsonPath = BASE_PATH . '/uploads/ppt_data/' . basename($lessonId) . '_builder.json';
                    if (file_exists($builderJsonPath)) {
                        require_once BASE_PATH . '/lib/PptParser.php';
                        $rawData = json_decode(file_get_contents($builderJsonPath), true);
                        $builderSlides = isset($rawData['slides']) ? $rawData['slides'] : $rawData;
                        $builderSlides = array_values(array_filter($builderSlides, function($s) { return ($s['is_visible'] ?? true) !== false; }));
                        if (!empty($builderSlides)) {
                            $dummyPpt = sys_get_temp_dir() . '/dummy_' . basename($lessonId) . '.pptx';
                            if (!file_exists($dummyPpt)) file_put_contents($dummyPpt, '');
                            $parser = new PptParser($dummyPpt);
                            $images = $parser->generateSlideImagesFromText($lessonId, $slideImagesDir, 'en', null, [], $builderSlides);
                        }
                    }
                } else {
                    $lesson = $db->getById('lessons', $lessonId);
                    if ($lesson && !empty($lesson['ppt_url'])) {
                        require_once BASE_PATH . '/lib/PptParser.php';
                        $pptFilePath = BASE_PATH . $lesson['ppt_url'];
                        if (file_exists($pptFilePath)) {
                            $parser = new PptParser($pptFilePath);
                            $images = $parser->generateSlideImages($lessonId);
                        }
                    }
                }
            }

            $availableLangImages = [];
            if (is_dir($slideImagesDir)) {
                $dirs = scandir($slideImagesDir);
                foreach ($dirs as $d) {
                    if ($d === '.' || $d === '..') continue;
                    if (is_dir($slideImagesDir . '/' . $d)) {
                        $langSlides = glob($slideImagesDir . '/' . $d . '/slide-*.png');
                        if (!empty($langSlides)) {
                            $availableLangImages[] = $d;
                        }
                    }
                }
            }

            $slides = getSlideData($lessonId, $contentType);
            $cachedAudio = [];
            $audioBaseDir = getAudioBaseDir($lessonId, $contentType);
            if (is_dir($audioBaseDir)) {
                $langDirs = scandir($audioBaseDir);
                foreach ($langDirs as $langDir) {
                    if ($langDir === '.' || $langDir === '..') continue;
                    $langPath = $audioBaseDir . '/' . $langDir;
                    if (is_dir($langPath)) {
                        $cachedSlides = [];
                        foreach (glob($langPath . '/slide_*.mp3') as $audioFile) {
                            if (preg_match('/slide_(\d+)\.mp3$/', $audioFile, $m)) {
                                $cachedSlides[] = intval($m[1]);
                            }
                        }
                        if (!empty($cachedSlides)) {
                            $cachedAudio[$langDir] = $cachedSlides;
                        }
                    }
                }
            }

            echo json_encode([
                'success' => !empty($images),
                'data' => [
                    'images' => $images,
                    'slides' => $slides ?: [],
                    'cached_audio' => $cachedAudio,
                    'total_slides' => count($images),
                    'available_lang_images' => $availableLangImages,
                    'lang_matched' => $langMatched,
                ],
                'message' => empty($images) ? 'No slide images available' : ''
            ]);
            break;

        case 'generate-translated-slides':
            header('Content-Type: application/json');
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $lessonId = $input['lesson_id'] ?? '';
            $langCode = preg_replace('/[^a-zA-Z\-]/', '', $input['lang'] ?? '');

            if (empty($lessonId) || empty($langCode)) {
                echo json_encode(['success' => false, 'message' => 'Lesson ID and language required']);
                exit;
            }

            $role = $_SESSION['role'] ?? '';
            $userId = $_SESSION['user_id'] ?? '';
            $accessOk = false;
            if ($role === 'admin') {
                $accessOk = true;
            } elseif ($role === 'instructor') {
                $accessOk = verifyLessonAccess($lessonId);
            } elseif ($role === 'student') {
                // Allow if the student is enrolled in the course that owns this lesson
                $lessonRow = $db->getById('lessons', $lessonId);
                if ($lessonRow) {
                    $moduleRow = $db->getById('modules', $lessonRow['module_id'] ?? '');
                    if ($moduleRow) {
                        $courseId = $moduleRow['course_id'] ?? '';
                        $enrollments = $db->getAll('enrollments');
                        foreach ($enrollments as $enr) {
                            if (($enr['user_id'] ?? '') === $userId && ($enr['course_id'] ?? '') === $courseId && ($enr['status'] ?? '') === 'active') {
                                $accessOk = true;
                                break;
                            }
                        }
                    }
                }
            }
            if (!$accessOk) {
                echo json_encode(['success' => false, 'message' => 'Access denied']);
                exit;
            }

            $contentType = getContentType($input);
            $lesson = $db->getById('lessons', $lessonId);
            $isBuilder = ($contentType === 'builder');

            if (!$lesson || (empty($lesson['ppt_url']) && !$isBuilder)) {
                echo json_encode(['success' => false, 'message' => 'No PPT file or builder data found']);
                exit;
            }

            require_once BASE_PATH . '/lib/PptParser.php';

            if ($isBuilder) {
                // Builder type uses HTML text overlay in the viewer — no image generation needed.
                // Translations are fetched lazily via the translate-slides action and cached.
                // Remove any previously generated partial images that would block the overlay path.
                $langDir = getSlidesBaseDir($lessonId, 'builder') . '/' . basename($langCode);
                if ($langCode !== 'en' && is_dir($langDir)) {
                    $staleImgs = glob($langDir . '/slide-*.png');
                    if (!empty($staleImgs)) array_map('unlink', $staleImgs);
                }
                echo json_encode(['success' => true, 'data' => ['images' => [], 'count' => 0, 'lang' => $langCode, 'overlay' => true]]);
                exit;
            }

            $pptFilePath = BASE_PATH . $lesson['ppt_url'];
            if (!file_exists($pptFilePath)) {
                echo json_encode(['success' => false, 'message' => 'PPT file missing']);
                exit;
            }

            $parser = new PptParser($pptFilePath);

            if ($langCode === 'en') {
                $images = $parser->generateSlideImages($lessonId);
            } else {
                $existingDir = getSlidesBaseDir($lessonId, 'ppt') . '/' . basename($langCode);
                $existingImages = is_dir($existingDir) ? glob($existingDir . '/slide-*.png') : [];
                if (!empty($existingImages)) {
                    foreach ($existingImages as $f) unlink($f);
                }

                $slides = getSlideData($lessonId);
                $cacheDir = BASE_PATH . '/uploads/ppt_data';
                $cacheFile = $cacheDir . '/' . basename($lessonId) . '_' . basename($langCode) . '.json';
                $cachedTranslations = null;
                if (file_exists($cacheFile)) {
                    $cachedTranslations = json_decode(file_get_contents($cacheFile), true);
                }
                if (!$cachedTranslations && $slides) {
                    $cachedTranslations = [];
                    foreach ($slides as $slide) {
                        $text = $slide['text'] ?? '';
                        $cachedTranslations[] = empty(trim($text)) ? '' : translateText($text, $langCode);
                    }
                    if (!is_dir($cacheDir)) mkdir($cacheDir, 0755, true);
                    file_put_contents($cacheFile, json_encode($cachedTranslations, JSON_UNESCAPED_UNICODE));
                }

                $images = $parser->generateSlideImagesFromText($lessonId, $existingDir, $langCode, 'translateText', $cachedTranslations ?: [], null, count((array)$slides));
            }

            echo json_encode([
                'success' => !empty($images),
                'data' => ['images' => $images, 'count' => count($images)],
                'message' => empty($images) ? 'Failed to generate translated slides' : 'Generated ' . count($images) . ' slides'
            ]);
            break;

        case 'generate-audio':
            header('Content-Type: application/json');
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $lessonId = $input['lesson_id'] ?? '';
            $slideIndex = intval($input['slide_index'] ?? -1);
            $lang = preg_replace('/[^a-zA-Z\-]/', '', $input['lang'] ?? 'en');

            if (empty($lessonId) || $slideIndex < 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
                exit;
            }

            $contentType = getContentType($input);

            $slides = getSlideData($lessonId, $contentType);
            if (!$slides || !isset($slides[$slideIndex])) {
                echo json_encode(['success' => false, 'message' => 'Slide not found']);
                exit;
            }

            $slideText = $slides[$slideIndex]['text'] ?? '';
            if (empty(trim($slideText))) {
                echo json_encode(['success' => false, 'message' => 'Slide has no text content']);
                exit;
            }

            $audioUrl = generateAudioForSlide($slideText, $lessonId, $slideIndex, $lang, $contentType);
            if ($audioUrl) {
                echo json_encode(['success' => true, 'data' => ['audio_url' => $audioUrl]]);
            } else {
                global $lastAudioError;
                $errorMsg = $lastAudioError ?: 'Failed to generate audio. Please try again.';
                $errorCode = 'unknown';
                if (stripos($errorMsg, 'not configured') !== false) $errorCode = 'no_api_key';
                elseif (stripos($errorMsg, '401') !== false || stripos($errorMsg, 'Unauthorized') !== false) $errorCode = 'invalid_key';
                elseif (stripos($errorMsg, '402') !== false || stripos($errorMsg, 'payment_required') !== false || stripos($errorMsg, 'paid_plan') !== false || stripos($errorMsg, 'upgrade') !== false) $errorCode = 'payment_required';
                elseif (stripos($errorMsg, '429') !== false || stripos($errorMsg, 'limit') !== false || stripos($errorMsg, 'quota') !== false) $errorCode = 'quota_exceeded';
                elseif (stripos($errorMsg, '403') !== false) $errorCode = 'forbidden';
                elseif (stripos($errorMsg, 'Connection') !== false || stripos($errorMsg, 'timeout') !== false) $errorCode = 'connection_error';
                elseif (stripos($errorMsg, 'empty') !== false) $errorCode = 'empty_text';
                echo json_encode(['success' => false, 'message' => $errorMsg, 'error_code' => $errorCode]);
            }
            break;

        case 'force-regenerate-slide':
            header('Content-Type: application/json');
            if ($method !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed']); exit; }
            if (!$auth->isLoggedIn() || !in_array($_SESSION['role']??'', ['admin','instructor'])) {
                echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
            }
            $lessonId = $input['lesson_id'] ?? '';
            $slideIndex = intval($input['slide_index'] ?? -1);
            $reqLangs = $input['langs'] ?? [];
            if (empty($lessonId) || $slideIndex < 0) {
                echo json_encode(['success'=>false,'message'=>'Invalid parameters']); exit;
            }
            if (!verifyLessonAccess($lessonId)) {
                echo json_encode(['success'=>false,'message'=>'Access denied']); exit;
            }
            $contentType = getContentType($input);
            $slides = getSlideData($lessonId, $contentType);
            if (!$slides || !isset($slides[$slideIndex])) {
                echo json_encode(['success'=>false,'message'=>'Slide not found']); exit;
            }
            $slideText = $slides[$slideIndex]['text'] ?? '';
            if (empty(trim($slideText))) {
                echo json_encode(['success'=>false,'message'=>'Slide has no text']); exit;
            }
            if (empty($reqLangs) || !is_array($reqLangs)) {
                $lesson = $db->getById('lessons', $lessonId);
                $langField = getLanguagesField($contentType);
                $reqLangs = array_values(array_filter(array_map('trim', explode('|', $lesson[$langField] ?? ''))));
            }
            if (empty($reqLangs)) {
                echo json_encode(['success'=>false,'message'=>'No languages configured for this lesson']); exit;
            }
            $audioBase = getAudioBaseDir($lessonId, $contentType);
            $results = [];
            foreach ($reqLangs as $lc) {
                $lc = preg_replace('/[^a-zA-Z\-]/', '', $lc);
                if (empty($lc)) continue;
                $cacheFile = $audioBase . '/' . basename($lc) . '/slide_' . $slideIndex . '.mp3';
                if (file_exists($cacheFile)) @unlink($cacheFile);
                if ($contentType === 'builder') {
                    $videoFile = BASE_PATH . '/uploads/ppt_video/' . basename($lessonId) . '/' . basename($lc) . '.mp4';
                    if (file_exists($videoFile)) @unlink($videoFile);
                }
                $audioUrl = generateAudioForSlide($slideText, $lessonId, $slideIndex, $lc, $contentType);
                $results[$lc] = $audioUrl ? 'ok' : 'failed';
            }
            $failed = array_filter($results, fn($v)=>$v==='failed');
            echo json_encode(['success'=>count($failed)===0,'results'=>$results,'failed'=>count($failed),'done'=>count($results)-count($failed)]);
            break;

        case 'get-audio':
            $lessonId = $input['lesson_id'] ?? '';
            $slideIndex = intval($input['slide_index'] ?? -1);
            $lang = preg_replace('/[^a-zA-Z\-]/', '', $input['lang'] ?? 'en');

            if (empty($lessonId) || $slideIndex < 0) {
                http_response_code(400);
                echo 'Invalid parameters';
                exit;
            }

            $contentType = getContentType($input);
            $cachePath = getAudioBaseDir($lessonId, $contentType) . '/' . basename($lang) . '/slide_' . intval($slideIndex) . '.mp3';

            if (!file_exists($cachePath)) {
                http_response_code(404);
                echo 'Audio not found';
                exit;
            }

            header('Content-Type: audio/mpeg');
            header('Content-Length: ' . filesize($cachePath));
            header('Accept-Ranges: bytes');
            header('Cache-Control: public, max-age=31536000');
            readfile($cachePath);
            exit;

        case 'translate-slides':
            header('Content-Type: application/json; charset=UTF-8');
            $lessonId = $input['lesson_id'] ?? '';
            $lang = preg_replace('/[^a-zA-Z\-]/', '', $input['lang'] ?? 'en');

            if (empty($lessonId)) {
                echo json_encode(['success' => false, 'message' => 'Lesson ID required']);
                exit;
            }

            $contentType = getContentType($input);
            $slides = getSlideData($lessonId, $contentType);
            if (!$slides) {
                echo json_encode(['success' => false, 'message' => 'No slide data found']);
                exit;
            }

            $cacheDir = BASE_PATH . '/uploads/ppt_data';
            $cachePrefix = ($contentType === 'builder') ? basename($lessonId) . '_builder_' : basename($lessonId) . '_';
            $cacheFile = $cacheDir . '/' . $cachePrefix . basename($lang) . '.json';

            $sourceTexts = [];
            foreach ($slides as $slide) {
                $sourceTexts[] = $slide['text'] ?? '';
            }
            $contentHash = md5(json_encode($sourceTexts));

            if ($lang === 'en') {
                echo json_encode(['success' => true, 'data' => ['translations' => $sourceTexts]]);
                exit;
            }

            if (file_exists($cacheFile)) {
                $cachedRaw = json_decode(file_get_contents($cacheFile), true);
                $cachedTranslations = null;
                $cachedHash = null;
                if (is_array($cachedRaw) && isset($cachedRaw['hash']) && isset($cachedRaw['translations'])) {
                    $cachedHash = $cachedRaw['hash'];
                    $cachedTranslations = $cachedRaw['translations'];
                } elseif (is_array($cachedRaw) && !isset($cachedRaw['hash'])) {
                    $cachedTranslations = $cachedRaw;
                }
                if ($cachedTranslations && count($cachedTranslations) === count($slides) && $cachedHash === $contentHash) {
                    echo json_encode(['success' => true, 'data' => ['translations' => $cachedTranslations, 'cached' => true]]);
                    exit;
                }
            }

            $translated = [];
            foreach ($slides as $idx => $slide) {
                $showTitle     = ($slide['show_title']     ?? true) !== false;
                $showDesc      = ($slide['show_desc']      ?? true) !== false;
                $showNarration = ($slide['show_narration'] ?? true) !== false;
                $title = $showTitle ? trim($slide['title'] ?? '') : '';
                $desc  = $showDesc  ? trim($slide['description'] ?? '') : '';
                $text  = trim($slide['text'] ?? '');
                if (!empty($title) || !empty($desc)) {
                    $tTitle = !empty($title) ? translateText($title, $lang) : '';
                    $tDesc  = !empty($desc)  ? translateText($desc,  $lang) : '';
                    $translated[] = $tTitle . ($tDesc ? "\n" . $tDesc : '');
                } elseif (!empty($text) && $showNarration) {
                    $translated[] = translateText($text, $lang);
                } else {
                    $translated[] = '';
                }
            }

            file_put_contents($cacheFile, json_encode(['hash' => $contentHash, 'translations' => $translated], JSON_UNESCAPED_UNICODE));

            echo json_encode(['success' => true, 'data' => ['translations' => $translated]], JSON_UNESCAPED_UNICODE);
            break;

        case 'generate-video':
            header('Content-Type: application/json');
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $lessonId = $input['lesson_id'] ?? '';
            $lang = preg_replace('/[^a-zA-Z\-]/', '', $input['lang'] ?? 'en');

            if (empty($lessonId)) {
                echo json_encode(['success' => false, 'message' => 'Lesson ID required']);
                exit;
            }

            $videoDir = BASE_PATH . '/uploads/ppt_video/' . basename($lessonId);
            $videoFile = $videoDir . '/' . basename($lang) . '.mp4';
            $videoUrl = '/uploads/ppt_video/' . basename($lessonId) . '/' . basename($lang) . '.mp4';

            if (file_exists($videoFile) && filesize($videoFile) > 1000) {
                echo json_encode(['success' => true, 'data' => ['video_url' => $videoUrl, 'cached' => true]]);
                exit;
            }

            $contentType = getContentType($input);
            $slides = getSlideData($lessonId, $contentType);
            $slideImagesDir = getSlidesBaseDir($lessonId, $contentType);

            if (!$slides || !is_dir($slideImagesDir)) {
                echo json_encode(['success' => false, 'message' => 'Slide data or images not found']);
                exit;
            }

            $imageFiles = glob($slideImagesDir . '/slide-*.png');
            sort($imageFiles);

            if (empty($imageFiles)) {
                echo json_encode(['success' => false, 'message' => 'No slide images found']);
                exit;
            }

            if (!is_dir($videoDir)) {
                mkdir($videoDir, 0755, true);
            }

            $tempDir = sys_get_temp_dir() . '/ppt_video_' . basename($lessonId) . '_' . basename($lang) . '_' . time();
            mkdir($tempDir, 0755, true);

            $segmentFiles = [];
            $totalSlides = min(count($imageFiles), count($slides));
            $defaultDuration = 4;

            for ($i = 0; $i < $totalSlides; $i++) {
                $imgPath = $imageFiles[$i];
                $audioPath = getAudioBaseDir($lessonId, $contentType) . '/' . basename($lang) . '/slide_' . $i . '.mp3';
                $segFile = $tempDir . '/seg_' . str_pad($i, 4, '0', STR_PAD_LEFT) . '.mp4';

                $text = $slides[$i]['text'] ?? '';
                $hasText = !empty(trim($text));

                if ($hasText && !file_exists($audioPath)) {
                    $audioUrl = generateAudioForSlide($text, $lessonId, $i, $lang, $contentType);
                }

                if (file_exists($audioPath) && filesize($audioPath) > 100) {
                    $durationCmd = "ffprobe -v quiet -show_entries format=duration -of csv=p=0 " . escapeshellarg($audioPath) . " 2>/dev/null";
                    $audioDuration = trim(shell_exec($durationCmd));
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
                echo json_encode(['success' => false, 'message' => 'Failed to generate video segments']);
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
                echo json_encode(['success' => false, 'message' => 'Failed to generate final video']);
            }
            break;

        case 'generate-all':
            header('Content-Type: application/json');
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $lessonId = $input['lesson_id'] ?? '';
            $lang = preg_replace('/[^a-zA-Z\-]/', '', $input['lang'] ?? 'en');
            $contentType = getContentType($input);

            if (empty($lessonId)) {
                echo json_encode(['success' => false, 'message' => 'Lesson ID required']);
                exit;
            }

            $slides = getSlideData($lessonId, $contentType);
            if (!$slides) {
                echo json_encode(['success' => false, 'message' => 'No slide data found']);
                exit;
            }

            $results = [];
            $generated = 0;
            $cached = 0;
            $failed = 0;

            foreach ($slides as $idx => $slide) {
                $text = $slide['text'] ?? '';
                if (empty(trim($text))) {
                    $results[] = ['slide' => $idx, 'status' => 'skipped', 'reason' => 'empty'];
                    continue;
                }

                $cacheCheck = getAudioBaseDir($lessonId, $contentType) . '/' . basename($lang) . '/slide_' . intval($idx) . '.mp3';
                if (file_exists($cacheCheck) && filesize($cacheCheck) > 0) {
                    $cached++;
                    $results[] = [
                        'slide' => $idx,
                        'status' => 'cached',
                        'audio_url' => getAudioRelBase($lessonId, $contentType) . '/' . basename($lang) . '/slide_' . intval($idx) . '.mp3'
                    ];
                    continue;
                }

                $audioUrl = generateAudioForSlide($text, $lessonId, $idx, $lang, $contentType);
                if ($audioUrl) {
                    $generated++;
                    $results[] = ['slide' => $idx, 'status' => 'generated', 'audio_url' => $audioUrl];
                } else {
                    global $lastAudioError;
                    $failed++;
                    $results[] = ['slide' => $idx, 'status' => 'failed', 'error' => $lastAudioError ?: 'Unknown error'];
                }
            }

            $firstError = '';
            foreach ($results as $r) {
                if (($r['status'] ?? '') === 'failed' && !empty($r['error'])) {
                    $firstError = $r['error'];
                    break;
                }
            }

            echo json_encode([
                'success' => true,
                'data' => [
                    'results' => $results,
                    'generated' => $generated,
                    'cached' => $cached,
                    'failed' => $failed,
                    'total' => count($slides),
                    'first_error' => $firstError,
                ]
            ]);
            break;

        case 'test-api-key':
            header('Content-Type: application/json');
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || $_SESSION['role'] !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $settings = getElevenLabsSettings();
            $apiKeys = $settings['api_keys'];
            if (empty($apiKeys)) {
                echo json_encode(['success' => false, 'message' => 'No API keys configured']);
                exit;
            }

            $keyResults = [];
            foreach ($apiKeys as $idx => $apiKey) {
                $ch = curl_init();
                curl_setopt_array($ch, [
                    CURLOPT_URL => 'https://api.elevenlabs.io/v1/user',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 15,
                    CURLOPT_HTTPHEADER => [
                        'xi-api-key: ' . $apiKey,
                        'Accept: application/json',
                    ],
                ]);
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_close($ch);

                $maskedKey = substr($apiKey, 0, 6) . '...' . substr($apiKey, -4);
                if ($httpCode === 200 && $response) {
                    $userData = json_decode($response, true);
                    $charLimit = $userData['subscription']['character_limit'] ?? 0;
                    $charUsed = $userData['subscription']['character_count'] ?? 0;
                    $charRemain = max(0, $charLimit - $charUsed);
                    $keyResults[] = [
                        'key' => $maskedKey,
                        'status' => 'valid',
                        'characters_remaining' => $charRemain,
                        'characters_limit' => $charLimit,
                    ];
                } elseif ($curlError) {
                    $keyResults[] = ['key' => $maskedKey, 'status' => 'error', 'message' => 'Connection error: ' . $curlError];
                } else {
                    $errBody = json_decode($response, true);
                    $errMsg = $errBody['detail']['message'] ?? $errBody['detail'] ?? $errBody['message'] ?? "HTTP $httpCode";
                    if (is_array($errMsg)) $errMsg = json_encode($errMsg);
                    $keyResults[] = ['key' => $maskedKey, 'status' => 'invalid', 'message' => $errMsg];
                }
            }

            $anyValid = false;
            foreach ($keyResults as $kr) {
                if ($kr['status'] === 'valid') { $anyValid = true; break; }
            }

            echo json_encode(['success' => $anyValid, 'data' => ['keys' => $keyResults]]);
            break;

        case 'test-google-tts':
            header('Content-Type: application/json');
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || $_SESSION['role'] !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $settings = getTTSSettings();
            $apiKey = $settings['google_tts_api_key'];
            if (empty($apiKey)) {
                echo json_encode(['success' => false, 'message' => 'Google Cloud TTS API key not configured']);
                exit;
            }

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => 'https://texttospeech.googleapis.com/v1/voices?key=' . urlencode($apiKey) . '&languageCode=en-US',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            ]);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if (!empty($curlError)) {
                echo json_encode(['success' => false, 'message' => 'Connection error: ' . $curlError]);
                exit;
            }
            $data = json_decode($response, true);
            if ($httpCode === 200 && isset($data['voices'])) {
                $voiceCount = count($data['voices']);
                echo json_encode(['success' => true, 'message' => "API key valid. $voiceCount voices available.", 'data' => ['voice_count' => $voiceCount]]);
            } else {
                $errMsg = $data['error']['message'] ?? "HTTP $httpCode";
                echo json_encode(['success' => false, 'message' => 'API error: ' . $errMsg]);
            }
            break;

        case 'test-edge-tts':
            header('Content-Type: application/json');
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || $_SESSION['role'] !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $output = [];
            $returnCode = 0;
            exec(escapeshellarg(EDGE_TTS_BIN) . ' --version 2>&1', $output, $returnCode);
            if ($returnCode === 0) {
                $version = trim(implode(' ', $output));
                $testDir = BASE_PATH . '/uploads/ppt_audio/_demo';
                if (!is_dir($testDir)) mkdir($testDir, 0755, true);
                $testFile = $testDir . '/edge_test.mp3';
                $testOutput = [];
                $testCode = 0;
                exec(escapeshellarg(EDGE_TTS_BIN) . " --text 'Test' --voice 'en-US-AriaNeural' --write-media " . escapeshellarg($testFile) . " 2>&1", $testOutput, $testCode);
                if ($testCode === 0 && file_exists($testFile) && filesize($testFile) > 100) {
                    @unlink($testFile);
                    echo json_encode(['success' => true, 'message' => "Edge TTS is working! Version: $version. 400+ neural voices available for free."]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Edge TTS installed but audio generation failed: ' . implode(' ', $testOutput)]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Edge TTS not installed. Run: pip install edge-tts']);
            }
            break;

        case 'test-tts-demo':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || $_SESSION['role'] !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $demoText = $input['text'] ?? 'Welcome to SafeCore Safety Academy. This is a demo of the text to speech system.';
            $demoLang = preg_replace('/[^a-zA-Z\-]/', '', $input['lang'] ?? 'en');

            if (!empty($demoLang) && $demoLang !== 'en') {
                $demoText = translateText($demoText, $demoLang);
            }

            $demoDir = BASE_PATH . '/uploads/ppt_audio/_demo';
            if (!is_dir($demoDir)) mkdir($demoDir, 0755, true);
            $demoFile = $demoDir . '/demo_' . $demoLang . '.mp3';

            $settings = getTTSSettings();
            $provider = $settings['provider'];

            if ($provider === 'google_tts') {
                $result = generateAudioWithGoogleTTS($demoText, $demoLang, $demoFile, $settings);
                if ($result) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'audio_url' => '/uploads/ppt_audio/_demo/demo_' . $demoLang . '.mp3?t=' . time(), 'provider' => 'Google Cloud TTS']);
                } else {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $lastAudioError ?: 'Google TTS generation failed', 'provider' => 'Google Cloud TTS']);
                }
            } elseif ($provider === 'edge_tts') {
                $result = generateAudioWithEdgeTTS($demoText, $demoLang, $demoFile, $settings);
                header('Content-Type: application/json');
                if ($result) {
                    echo json_encode(['success' => true, 'audio_url' => '/uploads/ppt_audio/_demo/demo_' . $demoLang . '.mp3?t=' . time(), 'provider' => 'Microsoft Edge TTS']);
                } else {
                    echo json_encode(['success' => false, 'message' => $lastAudioError ?: 'Edge TTS generation failed', 'provider' => 'Microsoft Edge TTS']);
                }
            } else {
                $apiKeys = $settings['api_keys'];
                if (empty($apiKeys)) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'ElevenLabs API key not configured']);
                    exit;
                }

                $voiceId = $settings['voice_id'];
                $url = "https://api.elevenlabs.io/v1/text-to-speech/{$voiceId}";
                $body = ['text' => $demoText, 'model_id' => $settings['model'], 'voice_settings' => ['stability' => 0.5, 'similarity_boost' => 0.75]];
                $supportedLangCodes = ['en','es','fr','de','it','pt','pl','hi','ja','ko','zh','ar','nl','tr','sv','id','fil','tl','uk','el','cs','fi','ro','da','bg','ms','sk','hr','ta','ru'];
                if ($demoLang !== 'en' && in_array($demoLang, $supportedLangCodes)) {
                    $body['language_code'] = $demoLang;
                }

                $generated = false;
                $errMsg = '';
                foreach ($apiKeys as $apiKey) {
                    $ch = curl_init();
                    curl_setopt_array($ch, [
                        CURLOPT_URL => $url,
                        CURLOPT_POST => true,
                        CURLOPT_POSTFIELDS => json_encode($body),
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_TIMEOUT => 60,
                        CURLOPT_HTTPHEADER => ['xi-api-key: ' . $apiKey, 'Content-Type: application/json', 'Accept: audio/mpeg'],
                    ]);
                    $response = curl_exec($ch);
                    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);

                    if ($httpCode === 200 && $response && strlen($response) > 100) {
                        file_put_contents($demoFile, $response);
                        $generated = true;
                        break;
                    }
                    $errBody = json_decode($response, true);
                    $errMsg = $errBody['detail']['message'] ?? $errBody['detail'] ?? $errBody['message'] ?? "HTTP $httpCode";
                    if (is_array($errMsg)) $errMsg = json_encode($errMsg);
                }

                header('Content-Type: application/json');
                if ($generated) {
                    echo json_encode(['success' => true, 'audio_url' => '/uploads/ppt_audio/_demo/demo_' . $demoLang . '.mp3?t=' . time(), 'provider' => 'ElevenLabs']);
                } else {
                    echo json_encode(['success' => false, 'message' => $errMsg ?: 'ElevenLabs generation failed', 'provider' => 'ElevenLabs']);
                }
            }
            break;

        case 'generate-languages':
            header('Content-Type: application/json');
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !in_array($_SESSION['role'], ['admin', 'instructor'])) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $lessonId = $input['lesson_id'] ?? '';
            $languages = $input['languages'] ?? [];
            $contentType = getContentType($input);

            if (!empty($lessonId) && !verifyLessonAccess($lessonId)) {
                echo json_encode(['success' => false, 'message' => 'You do not have access to this lesson']);
                exit;
            }

            if (empty($lessonId) || empty($languages) || !is_array($languages)) {
                echo json_encode(['success' => false, 'message' => 'Lesson ID and languages array required']);
                exit;
            }

            $slides = getSlideData($lessonId, $contentType);
            if (!$slides) {
                echo json_encode(['success' => false, 'message' => 'No slide data found']);
                exit;
            }

            $langResults = [];
            foreach ($languages as $langCode) {
                $langCode = preg_replace('/[^a-zA-Z\-]/', '', $langCode);
                if (empty($langCode)) continue;

                $langGenerated = 0;
                $langCached = 0;
                $langFailed = 0;
                $langError = '';

                if ($langCode !== 'en') {
                    $cacheDir = BASE_PATH . '/uploads/ppt_data';
                    $cacheFile = $cacheDir . '/' . basename($lessonId) . '_' . basename($langCode) . '.json';
                    if (!file_exists($cacheFile)) {
                        $translated = [];
                        foreach ($slides as $idx => $slide) {
                            $text = $slide['text'] ?? '';
                            $translated[] = empty(trim($text)) ? '' : translateText($text, $langCode);
                        }
                        file_put_contents($cacheFile, json_encode($translated, JSON_UNESCAPED_UNICODE));
                    }
                }

                foreach ($slides as $idx => $slide) {
                    $text = $slide['text'] ?? '';
                    if (empty(trim($text))) continue;

                    $cacheCheck = getAudioBaseDir($lessonId, $contentType) . '/' . basename($langCode) . '/slide_' . intval($idx) . '.mp3';
                    if (file_exists($cacheCheck) && filesize($cacheCheck) > 0) {
                        $langCached++;
                        continue;
                    }

                    $audioUrl = generateAudioForSlide($text, $lessonId, $idx, $langCode, $contentType);
                    if ($audioUrl) {
                        $langGenerated++;
                    } else {
                        global $lastAudioError;
                        $langFailed++;
                        if (empty($langError)) $langError = $lastAudioError ?: 'Unknown error';
                    }
                }

                $langResults[] = [
                    'lang' => $langCode,
                    'generated' => $langGenerated,
                    'cached' => $langCached,
                    'failed' => $langFailed,
                    'error' => $langError,
                    'success' => $langFailed === 0,
                ];
            }

            $successLangs = [];
            foreach ($langResults as $lr) {
                if ($lr['success']) $successLangs[] = $lr['lang'];
            }

            $langField = getLanguagesField($contentType);
            $lesson = $db->getById('lessons', $lessonId);
            if ($lesson) {
                $existingLangs = array_filter(array_map('trim', explode('|', $lesson[$langField] ?? '')));
                $allLangs = array_unique(array_merge($existingLangs, $successLangs));
                sort($allLangs);
                $db->update('lessons', $lessonId, [$langField => implode('|', $allLangs)]);
            }

            echo json_encode([
                'success' => true,
                'data' => [
                    'results' => $langResults,
                    $langField => implode('|', $allLangs ?? []),
                ]
            ]);
            break;

        case 'language-status':
            header('Content-Type: application/json');
            if (!in_array($_SESSION['role'] ?? '', ['admin', 'instructor'])) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $lessonId = $input['lesson_id'] ?? '';
            if (empty($lessonId)) {
                echo json_encode(['success' => false, 'message' => 'Lesson ID required']);
                exit;
            }
            if (!verifyLessonAccess($lessonId)) {
                echo json_encode(['success' => false, 'message' => 'You do not have access to this lesson']);
                exit;
            }

            $contentType = getContentType($input);
            $slides = getSlideData($lessonId, $contentType);
            $totalSlidesWithText = 0;
            if ($slides) {
                foreach ($slides as $slide) {
                    if (!empty(trim($slide['text'] ?? ''))) $totalSlidesWithText++;
                }
            }

            $lesson = $db->getById('lessons', $lessonId);
            $langField = getLanguagesField($contentType);
            $pptLanguages = array_filter(array_map('trim', explode('|', $lesson[$langField] ?? '')));

            $allLangs = [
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

            $ttsSettings = getTTSSettings();
            $activeProvider = $ttsSettings['provider'];
            $supportedCodes = [];

            if ($activeProvider === 'edge_tts') {
                $supportedCodes = ['en','hi','ta','te','bn','mr','gu','kn','ml','ur',
                    'es','fr','de','ja','ko','zh','ar','pt','ru','it','nl','tr','pl','sv',
                    'id','fil','uk','da','fi','nb','th','vi','cs','el','ro','hu','sk','bg','hr','ms','af'];
            } elseif ($activeProvider === 'google_tts') {
                $voiceType = $ttsSettings['google_tts_voice_type'] ?? 'Neural2';
                $googleVoiceMaps = [
                    'Neural2' => ['en','hi','ta','te','bn','mr','gu','kn','ml','pa','es','fr','de','ja','ko','zh','ar','pt','ru','it','nl','tr','pl','sv','id','fil','uk','da','fi','nb','th','vi','cs','el','ro','hu','sk','bg','hr','ms'],
                    'WaveNet' => ['en','hi','ta','te','bn','mr','gu','kn','ml','pa','es','fr','de','ja','ko','zh','ar','pt','ru','it','nl','tr','pl','sv','id','fil','uk','da','fi','nb','th','vi','cs','el','ro','hu','sk','bg'],
                    'Studio'  => ['en','hi','de','fr','es','pt','it'],
                ];
                $supportedCodes = $googleVoiceMaps[$voiceType] ?? $googleVoiceMaps['Neural2'];
            } else {
                $supportedCodes = [
                    'en','hi','ta','te','bn','mr','gu','kn','ml','pa','ur','ne','si',
                    'kok','sa','mai','ks','sd','mni','sat','brx',
                    'zh','ja','ko','id','ms','fil','th','vi','my','km','lo','jv','su','ceb','mg',
                    'ar','fa','he','ku','ps','uz','kk','az','tg','ky','tk',
                    'es','fr','de','pt','it','ru','pl','nl','tr','sv','uk','da','fi','nb',
                    'cs','el','ro','hu','sk','bg','hr','af','ca','sq','hy','be','bs',
                    'et','eu','gl','ka','is','ga','lv','lt','mk','mt','mn','sr','sl','cy','lb','eo',
                    'sw','am','ha','yo','ig','zu','xh','so','ny','rw','sn','st',
                ];
            }

            $audioBaseDir = getAudioBaseDir($lessonId, $contentType);
            $slidesBaseDir = getSlidesBaseDir($lessonId, $contentType);

            $codesWithData = [];
            foreach ($allLangs as $code => $name) {
                if (in_array($code, $pptLanguages)) {
                    $codesWithData[] = $code;
                    continue;
                }
                $langDir = $audioBaseDir . '/' . $code;
                if (is_dir($langDir) && count(glob($langDir . '/slide_*.mp3')) > 0) {
                    $codesWithData[] = $code;
                }
            }
            $visibleCodes = array_unique(array_merge($supportedCodes, $codesWithData));

            $providerNames = ['elevenlabs' => 'ElevenLabs', 'google_tts' => 'Google Cloud TTS', 'edge_tts' => 'Microsoft Edge TTS'];
            $filteredLangs = array_filter($allLangs, function($name, $code) use ($visibleCodes) {
                return in_array($code, $visibleCodes);
            }, ARRAY_FILTER_USE_BOTH);

            $sSettings = $db->getAll('site_settings');
            $ttsEnabledRaw = $sSettings[0]['tts_enabled_languages'] ?? '';
            $knownLangCodes = array_keys($allLangs);
            $ttsEnabledCodes = array_values(array_intersect(
                array_filter(array_map('trim', explode('|', $ttsEnabledRaw))),
                $knownLangCodes
            ));
            if (!empty($ttsEnabledCodes)) {
                // Admin whitelist replaces the provider filter entirely —
                // every language admin enabled appears regardless of provider support.
                // Languages with existing audio always bypass both filters.
                $filteredLangs = array_filter($allLangs, function($name, $code) use ($ttsEnabledCodes, $codesWithData) {
                    return in_array($code, $ttsEnabledCodes) || in_array($code, $codesWithData);
                }, ARRAY_FILTER_USE_BOTH);
            }

            $langStatus = [];
            foreach ($filteredLangs as $code => $name) {
                $audioCount = 0;
                $langDir = $audioBaseDir . '/' . $code;
                if (is_dir($langDir)) {
                    $audioCount = count(glob($langDir . '/slide_*.mp3'));
                }
                $hasSlides = false;
                if ($code === 'en') {
                    $hasSlides = is_dir($slidesBaseDir) && count(glob($slidesBaseDir . '/slide-*.png')) > 0;
                } else {
                    $langSlidesDir = $slidesBaseDir . '/' . $code;
                    $hasSlides = is_dir($langSlidesDir) && count(glob($langSlidesDir . '/slide-*.png')) > 0;
                }
                $isReady = $totalSlidesWithText > 0 ? ($audioCount >= $totalSlidesWithText) : in_array($code, $pptLanguages);
                $langStatus[] = [
                    'code' => $code,
                    'name' => $name,
                    'audio_count' => $audioCount,
                    'total_slides' => $totalSlidesWithText,
                    'is_ready' => $isReady,
                    'has_slides' => $hasSlides,
                ];
            }

            $isBuilder = ($contentType === 'builder');

            $builderVideoLinks = [];
            if (!empty($lesson['builder_video_links'])) {
                $decoded = json_decode($lesson['builder_video_links'], true);
                if (is_array($decoded)) $builderVideoLinks = $decoded;
            }

            echo json_encode([
                'success' => true,
                'data' => [
                    'languages' => $langStatus,
                    'ppt_languages' => $pptLanguages,
                    'total_slides_with_text' => $totalSlidesWithText,
                    'tts_provider' => $activeProvider,
                    'tts_provider_name' => $providerNames[$activeProvider] ?? $activeProvider,
                    'is_builder' => $isBuilder,
                    'content_type' => $contentType,
                    'supported_language_count' => count($filteredLangs),
                    'builder_video_links' => $builderVideoLinks,
                ]
            ]);
            break;

        case 'delete-language':
            header('Content-Type: application/json');
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !in_array($_SESSION['role'], ['admin', 'instructor'])) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $lessonId = $input['lesson_id'] ?? '';
            $langCode = preg_replace('/[^a-zA-Z\-]/', '', $input['lang'] ?? '');

            if (empty($lessonId) || empty($langCode)) {
                echo json_encode(['success' => false, 'message' => 'Lesson ID and language code required']);
                exit;
            }
            if (!verifyLessonAccess($lessonId)) {
                echo json_encode(['success' => false, 'message' => 'You do not have access to this lesson']);
                exit;
            }

            $contentType = getContentType($input);
            $deletedAudio = 0;
            $deletedSlides = 0;

            $audioDir = getAudioBaseDir($lessonId, $contentType) . '/' . basename($langCode);
            if (is_dir($audioDir)) {
                foreach (glob($audioDir . '/*.mp3') as $f) { @unlink($f); $deletedAudio++; }
                @rmdir($audioDir);
            }

            if ($langCode !== 'en') {
                $slidesDir = getSlidesBaseDir($lessonId, $contentType) . '/' . basename($langCode);
                if (is_dir($slidesDir)) {
                    foreach (glob($slidesDir . '/*.png') as $f) { @unlink($f); $deletedSlides++; }
                    @rmdir($slidesDir);
                }
            }

            if ($contentType === 'builder') {
                $videoFile = BASE_PATH . '/uploads/ppt_video/' . basename($lessonId) . '/' . basename($langCode) . '.mp4';
                if (file_exists($videoFile)) @unlink($videoFile);
            }

            $cachePrefix = ($contentType === 'builder') ? basename($lessonId) . '_builder_' : basename($lessonId) . '_';
            $transCacheFile = BASE_PATH . '/uploads/ppt_data/' . $cachePrefix . basename($langCode) . '.json';
            if (file_exists($transCacheFile)) @unlink($transCacheFile);

            $removeFromList = !empty($input['remove_language']);
            if ($removeFromList) {
                $langField = getLanguagesField($contentType);
                $lesson = $db->getById('lessons', $lessonId);
                $pptLangs = array_filter(array_map('trim', explode('|', $lesson[$langField] ?? '')));
                $pptLangs = array_values(array_filter($pptLangs, function($l) use ($langCode) { return $l !== $langCode; }));
                $db->update('lessons', $lessonId, [$langField => implode('|', $pptLangs)]);
            }

            echo json_encode([
                'success' => true,
                'message' => 'Generated content removed. Deleted ' . $deletedAudio . ' audio files and ' . $deletedSlides . ' slide images.',
                'data' => ['deleted_audio' => $deletedAudio, 'deleted_slides' => $deletedSlides]
            ]);
            break;

        case 'update-languages':
            header('Content-Type: application/json');
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !in_array($_SESSION['role'], ['admin', 'instructor'])) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $lessonId = $input['lesson_id'] ?? '';
            $languages = $input['languages'] ?? [];

            if (!empty($lessonId) && !verifyLessonAccess($lessonId)) {
                echo json_encode(['success' => false, 'message' => 'You do not have access to this lesson']);
                exit;
            }

            if (empty($lessonId)) {
                echo json_encode(['success' => false, 'message' => 'Lesson ID required']);
                exit;
            }

            $cleanLangs = [];
            if (is_array($languages)) {
                foreach ($languages as $l) {
                    $clean = preg_replace('/[^a-zA-Z\-]/', '', $l);
                    if (!empty($clean)) $cleanLangs[] = $clean;
                }
            }

            $contentType = getContentType($input);
            $langField = getLanguagesField($contentType);
            $result = $db->update('lessons', $lessonId, [
                $langField => implode('|', $cleanLangs)
            ]);

            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Languages updated' : 'Failed to update',
                'data' => [$langField => implode('|', $cleanLangs)]
            ]);
            break;

        case 'save-video-link':
            header('Content-Type: application/json');
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !in_array($_SESSION['role'], ['admin', 'instructor'])) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $lessonId = $input['lesson_id'] ?? '';
            $langCode = preg_replace('/[^a-zA-Z\-]/', '', $input['lang'] ?? '');
            $videoUrl = trim($input['video_url'] ?? '');

            if (empty($lessonId) || empty($langCode)) {
                echo json_encode(['success' => false, 'message' => 'Lesson ID and language code required']);
                exit;
            }
            if (!empty($videoUrl) && !preg_match('/^https?:\/\//i', $videoUrl)) {
                echo json_encode(['success' => false, 'message' => 'Video URL must start with http:// or https://']);
                exit;
            }
            if (!verifyLessonAccess($lessonId)) {
                echo json_encode(['success' => false, 'message' => 'You do not have access to this lesson']);
                exit;
            }

            $lesson = $db->getById('lessons', $lessonId);
            $links = [];
            if (!empty($lesson['builder_video_links'])) {
                $decoded = json_decode($lesson['builder_video_links'], true);
                if (is_array($decoded)) $links = $decoded;
            }

            if (empty($videoUrl)) {
                unset($links[$langCode]);
            } else {
                $links[$langCode] = $videoUrl;
            }

            $result = $db->update('lessons', $lessonId, ['builder_video_links' => json_encode($links)]);
            echo json_encode([
                'success' => $result,
                'message' => $result ? (empty($videoUrl) ? 'Link removed' : 'Link saved') : 'Failed to save',
            ]);
            break;

        default:
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
