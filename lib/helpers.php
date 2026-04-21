<?php

function redirect(string $url): void {
    $sep = (strpos($url, '?') !== false) ? '&' : '?';
    $url = $url . $sep . session_name() . '=' . session_id();
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void {
    if (!isset($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function getFlash(): array {
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">';
}

function csrf_token(): string {
    return $_SESSION['csrf_token'] ?? '';
}

function checkApiAuth(): void {
    global $auth;
    if (!$auth->isLoggedIn()) {
        $response = ['success' => false, 'message' => 'Unauthorized'];
        if ($auth->sessionKicked) {
            $response['session_kicked'] = true;
            $response['message'] = 'Your session was ended because your account was logged in from another device.';
        }
        echo json_encode($response);
        exit;
    }
}

function verify_csrf(?array $parsedInput = null): bool {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($token) && $parsedInput !== null) {
        $token = $parsedInput['csrf_token'] ?? '';
    }
    if (empty($token)) {
        $rawInput = file_get_contents('php://input');
        if ($rawInput) {
            $jsonInput = json_decode($rawInput, true);
            $token = $jsonInput['csrf_token'] ?? '';
        }
    }
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function slugify(string $text): string {
    $text = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    $text = trim($text, '-');
    return mb_strtolower($text);
}

function sanitize(string $input): string {
    $decoded = html_entity_decode($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return htmlspecialchars($decoded, ENT_QUOTES, 'UTF-8');
}

function clean_input(string $input): string {
    $input = html_entity_decode($input, ENT_QUOTES, 'UTF-8');
    $input = strip_tags($input);
    return trim($input);
}

function generateUUID(): string {
    return substr(bin2hex(random_bytes(4)), 0, 8);
}

function formatDate(string $date, string $format = 'd M Y, h:i A'): string {
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return $date;
    }
    return date($format, $timestamp);
}

function formatCurrency(float $amount): string {
    return '₹' . number_format($amount, 2);
}

function isAjax(): bool {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function uploadFile(array $file, string $directory, array $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf']): string|false {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return false;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!in_array($mimeType, $allowedTypes)) {
        return false;
    }

    $videoTypes = ['video/mp4', 'video/webm', 'video/ogg'];
    if (!in_array($mimeType, $videoTypes)) {
        $maxSize = 10 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            return false;
        }
    }

    $uploadDir = UPLOAD_DIR . '/' . trim($directory, '/');
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = generateUUID() . '.' . strtolower($extension);
    $destination = $uploadDir . '/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return '/uploads/' . trim($directory, '/') . '/' . $filename;
    }

    return false;
}

function getBaseUrl(): string {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:5000';
    return $protocol . '://' . $host;
}

function asset(string $path): string {
    return '/' . ltrim($path, '/');
}

function getCertificateCategory(array $course, $db = null): array {
    $wing = strtolower(trim($course['wing'] ?? ''));
    $title = strtolower(trim($course['title'] ?? ''));

    if ($db) {
        $trades = $db->getAll('trades');
        foreach ($trades as $trade) {
            $tradeTitleLower = strtolower(trim($trade['title'] ?? ''));
            if ($tradeTitleLower === $title) {
                $certType = deriveTradeCategory($trade);
                return buildCertCategoryResult($certType, $course, $title, $trade);
            }
        }
    }

    if ($wing === 'academic') {
        return buildCertCategoryResult('academic', $course, $title);
    }

    return buildCertCategoryResult('elearning', $course, $title);
}

function deriveTradeCategory(array $trade): string {
    $category = strtolower(trim($trade['category'] ?? ''));
    $eligibility = strtolower(trim($trade['eligibility'] ?? ''));

    $competencyDomains = ['rigging', 'scaffolding'];
    $isCompetencyDomain = in_array($category, $competencyDomains);

    $hasExperiencePrereq = (
        strpos($eligibility, 'certificate') !== false ||
        strpos($eligibility, 'yrs') !== false ||
        strpos($eligibility, 'years') !== false ||
        strpos($eligibility, 'supervisor') !== false ||
        strpos($eligibility, 'inspector') !== false
    );

    if ($isCompetencyDomain && $hasExperiencePrereq) {
        return 'competency_building';
    }

    return 'trade_validation';
}

function buildCertCategoryResult(string $type, array $course, string $titleLower, ?array $trade = null): array {
    $categoryRules = [
        'academic' => [
            'validity_years' => 0,
            'has_id_card' => false,
            'header_text' => 'CERTIFICATE OF ACHIEVEMENT',
        ],
        'competency_building' => [
            'validity_years' => 3,
            'has_id_card' => true,
            'header_text' => 'CERTIFICATE OF COMPETENCY',
        ],
        'trade_validation' => [
            'validity_years' => 1,
            'has_id_card' => true,
            'header_text' => 'CERTIFICATE OF COMPETENCY',
        ],
        'elearning' => [
            'validity_years' => 0,
            'has_id_card' => false,
            'header_text' => 'CERTIFICATE OF COMPLETION',
        ],
    ];

    $rules = $categoryRules[$type] ?? $categoryRules['elearning'];
    $result = [
        'type' => $type,
        'validity_years' => $rules['validity_years'],
        'has_id_card' => $rules['has_id_card'],
        'header_text' => $rules['header_text'],
    ];

    if ($type === 'academic') {
        $result['has_marksheet'] = (strpos($titleLower, 'diploma') !== false);
        $result['show_duration'] = (strpos($titleLower, 'safety professional') !== false
                                    || strpos($titleLower, 'skill enhancement') !== false);
    }

    if ($trade) {
        $result['trade_id']       = $trade['id'] ?? '';
        $result['trade_category'] = $trade['category'] ?? '';
        $result['trade_title']    = $trade['title'] ?? '';
        $result['trade_duration'] = $trade['duration'] ?? '';
    } elseif ($type === 'competency_building' || $type === 'trade_validation') {
        $result['trade_id']       = '';
        $result['trade_category'] = '';
        $result['trade_title']    = $course['title'] ?? '';
        $result['trade_duration'] = $course['duration'] ?? '';
    }

    return $result;
}

function getCurrentFYSuffix(): string {
    $month = (int)date('n');
    $year = (int)date('Y');
    if ($month >= 4) {
        $fy1 = $year % 100;
        $fy2 = ($year + 1) % 100;
    } else {
        $fy1 = ($year - 1) % 100;
        $fy2 = $year % 100;
    }
    return str_pad($fy1, 2, '0', STR_PAD_LEFT) . '-' . str_pad($fy2, 2, '0', STR_PAD_LEFT);
}

function generateCertNumber(CsvDatabase $db): string {
    $fySuffix = getCurrentFYSuffix();
    $allCerts = $db->getAll('certificates');
    $fyCount = 0;
    foreach ($allCerts as $c) {
        $cn = $c['certificate_number'] ?? '';
        if (str_ends_with($cn, '/' . $fySuffix)) {
            $fyCount++;
        }
    }
    $seq = $fyCount + 1;
    return str_pad($seq, 3, '0', STR_PAD_LEFT) . '/' . $fySuffix;
}

function getCertCategoryFromRecord(array $certificate): string {
    return $certificate['cert_category'] ?? 'elearning';
}

function hasCertIdCard(array $certificate): bool {
    return ($certificate['has_id_card'] ?? 'false') === 'true';
}

function getCertValidUntil(array $certificate): string {
    return $certificate['valid_until'] ?? '';
}

function isCertExpired(array $certificate, string $computedValidUntil = ''): bool {
    $validUntil = getCertValidUntil($certificate);
    if (empty($validUntil)) {
        $validUntil = $computedValidUntil;
    }
    if (empty($validUntil)) return false;
    return strtotime($validUntil) < time();
}
