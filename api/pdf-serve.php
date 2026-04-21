<?php
require_once __DIR__ . '/../config.php';

if (!$auth->isLoggedIn()) {
    http_response_code(403);
    exit('Access denied');
}

$lessonId = $_GET['lesson_id'] ?? '';
if (empty($lessonId)) {
    http_response_code(400);
    exit('Lesson ID required');
}

$lessonId = basename($lessonId);
$lesson = $db->getById('lessons', $lessonId);
if (!$lesson) {
    http_response_code(404);
    exit('Lesson not found');
}

$pdfUrl = $lesson['pdf_url'] ?? '';
if (empty($pdfUrl)) {
    http_response_code(404);
    exit('No PDF for this lesson');
}

$userId = $_SESSION['user_id'] ?? '';
$role   = $_SESSION['role'] ?? '';

if (!in_array($role, ['admin', 'instructor'], true)) {
    $module = $db->getById('modules', $lesson['module_id'] ?? '');
    if (!$module) {
        http_response_code(403);
        exit('Access denied');
    }
    $courseId   = $module['course_id'] ?? '';
    $enrollment = $db->where('enrollments', 'user_id', $userId);
    $isEnrolled = false;
    foreach ($enrollment as $e) {
        if (($e['course_id'] ?? '') === $courseId && ($e['payment_status'] ?? '') !== 'pending') {
            $isEnrolled = true;
            break;
        }
    }
    if (!$isEnrolled) {
        http_response_code(403);
        exit('Access denied');
    }
}

if (!str_starts_with($pdfUrl, '/uploads/')) {
    http_response_code(403);
    exit('Access denied');
}

$filePath = realpath(BASE_PATH . $pdfUrl);
$allowedDir = realpath(BASE_PATH . '/uploads');

if (!$filePath || !$allowedDir || strpos($filePath, $allowedDir) !== 0 || !file_exists($filePath)) {
    http_response_code(404);
    exit('File not found');
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $filePath);
finfo_close($finfo);

if ($mime !== 'application/pdf') {
    http_response_code(400);
    exit('Invalid file type');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="study-material.pdf"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

readfile($filePath);
exit;
