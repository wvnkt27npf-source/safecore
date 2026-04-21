<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$input = ($method === 'POST')
    ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
    : $_GET;

$action = $input['action'] ?? '';

try {
    switch ($action) {
        case 'submit':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Please log in first']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $requestedLang = sanitize($input['requested_lang'] ?? '');
            $lessonId = sanitize($input['lesson_id'] ?? '');
            $message = sanitize($input['message'] ?? '');

            if (empty($requestedLang) || empty($lessonId)) {
                echo json_encode(['success' => false, 'message' => 'Language and lesson are required']);
                exit;
            }

            $lesson = $db->getById('lessons', $lessonId);
            if (!$lesson) {
                echo json_encode(['success' => false, 'message' => 'Lesson not found']);
                exit;
            }

            $module = $db->getById('modules', $lesson['module_id'] ?? '');
            $course = $module ? $db->getById('courses', $module['course_id'] ?? '') : null;

            $profile = $db->where('profiles', 'user_id', $_SESSION['user_id']);
            $studentName = !empty($profile) ? ($profile[0]['name'] ?? 'Unknown') : 'Unknown';

            $existing = $db->getAll('language_requests');
            foreach ($existing as $req) {
                if (($req['student_id'] ?? '') === $_SESSION['user_id']
                    && ($req['lesson_id'] ?? '') === $lessonId
                    && ($req['requested_lang'] ?? '') === $requestedLang
                    && ($req['status'] ?? '') === 'pending') {
                    echo json_encode(['success' => false, 'message' => 'You have already requested this language for this lesson']);
                    exit;
                }
            }

            $result = $db->insert('language_requests', [
                'student_id' => $_SESSION['user_id'],
                'student_name' => $studentName,
                'lesson_id' => $lessonId,
                'lesson_title' => $lesson['title'] ?? '',
                'course_title' => $course ? ($course['title'] ?? '') : '',
                'requested_lang' => $requestedLang,
                'message' => $message,
                'status' => 'pending',
            ]);

            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Language request submitted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to submit request']);
            }
            break;

        case 'list':
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $requests = $db->getAll('language_requests');
            usort($requests, function($a, $b) {
                return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
            });

            echo json_encode(['success' => true, 'data' => array_values($requests)]);
            break;

        case 'update-status':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $reqId = sanitize($input['id'] ?? '');
            $newStatus = sanitize($input['status'] ?? '');

            if (empty($reqId) || !in_array($newStatus, ['done', 'dismissed'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid request']);
                exit;
            }

            $result = $db->update('language_requests', $reqId, ['status' => $newStatus]);
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Status updated to ' . ucfirst($newStatus) : 'Failed to update'
            ]);
            break;

        case 'pending-count':
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $requests = $db->getAll('language_requests');
            $pendingCount = 0;
            foreach ($requests as $req) {
                if (($req['status'] ?? '') === 'pending') $pendingCount++;
            }

            echo json_encode(['success' => true, 'count' => $pendingCount]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
