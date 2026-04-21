<?php
require_once __DIR__ . '/../config.php';
require_once BASE_PATH . '/lib/StudyHtmlSanitizer.php';

header('Content-Type: application/json');

if (!$auth->isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
if (empty($action) && $method === 'POST') {
    $raw = file_get_contents('php://input');
    $tmp = json_decode($raw, true);
    $action = $tmp['action'] ?? ($_POST['action'] ?? '');
}

function getStudyContentPath(string $lessonId): string {
    return BASE_PATH . '/uploads/study_content/' . $lessonId . '.html';
}


if ($method === 'GET' && $action === 'get') {
    $lessonId = basename($_GET['lesson_id'] ?? '');
    if (empty($lessonId)) {
        echo json_encode(['success' => false, 'message' => 'Lesson ID required']);
        exit;
    }

    $lesson = $db->getById('lessons', $lessonId);
    if (!$lesson) {
        echo json_encode(['success' => false, 'message' => 'Lesson not found']);
        exit;
    }

    $userId = $_SESSION['user_id'] ?? '';
    $role   = $_SESSION['role'] ?? '';

    $module = $db->getById('modules', $lesson['module_id'] ?? '');
    if (!$module) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }
    $courseId = $module['course_id'] ?? '';

    if ($role === 'admin') {
        // admins have unrestricted access
    } elseif ($role === 'instructor') {
        $course = $db->getById('courses', $courseId);
        if (!$course || ($course['instructor_id'] ?? '') !== $userId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }
    } else {
        $enrollments = $db->where('enrollments', 'user_id', $userId);
        $isEnrolled  = false;
        foreach ($enrollments as $e) {
            if (($e['course_id'] ?? '') === $courseId && ($e['payment_status'] ?? '') !== 'pending') {
                $isEnrolled = true;
                break;
            }
        }
        if (!$isEnrolled) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }
    }

    $filePath = getStudyContentPath($lessonId);
    if (!file_exists($filePath)) {
        echo json_encode(['success' => true, 'html' => '']);
        exit;
    }

    $html = file_get_contents($filePath);
    $html = sanitizeStudyHtml($html);
    echo json_encode(['success' => true, 'html' => $html]);
    exit;
}

if ($method === 'POST' && $action === 'save') {
    $role = $_SESSION['role'] ?? '';
    if (!in_array($role, ['admin', 'instructor'], true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }

    $raw   = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (!is_array($input)) $input = $_POST;

    $csrf = $input['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }

    $lessonId = basename($input['lesson_id'] ?? '');
    if (empty($lessonId)) {
        echo json_encode(['success' => false, 'message' => 'Lesson ID required']);
        exit;
    }

    $lesson = $db->getById('lessons', $lessonId);
    if (!$lesson) {
        echo json_encode(['success' => false, 'message' => 'Lesson not found']);
        exit;
    }

    $userId = $_SESSION['user_id'] ?? '';
    if ($role !== 'admin') {
        $module = $db->getById('modules', $lesson['module_id'] ?? '');
        if (!$module) {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }
        $course = $db->getById('courses', $module['course_id'] ?? '');
        if (!$course || ($course['instructor_id'] ?? '') !== $userId) {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }
    }

    $html = $input['html'] ?? '';
    $html = sanitizeStudyHtml($html);

    $contentDir = BASE_PATH . '/uploads/study_content';
    if (!is_dir($contentDir)) mkdir($contentDir, 0755, true);

    $filePath  = getStudyContentPath($lessonId);
    $studyPath = '/uploads/study_content/' . $lessonId . '.html';

    if (empty(trim(strip_tags($html)))) {
        if (file_exists($filePath)) unlink($filePath);
        $db->update('lessons', $lessonId, ['study_html' => '']);
        echo json_encode(['success' => true, 'message' => 'Content cleared']);
        exit;
    }

    file_put_contents($filePath, $html);
    $db->update('lessons', $lessonId, ['study_html' => $studyPath]);
    echo json_encode(['success' => true, 'message' => 'Content saved']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
