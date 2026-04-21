<?php
require_once __DIR__ . '/../config.php';

checkApiAuth();

if (!verify_csrf($input)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$action = $input['action'] ?? '';
$userId = $_SESSION['user_id'];

if ($action === 'mark_complete') {
    $lessonId = $input['lesson_id'] ?? '';
    $courseId = $input['course_id'] ?? '';

    if (empty($lessonId) || empty($courseId)) {
        echo json_encode(['success' => false, 'message' => 'Missing parameters']);
        exit;
    }

    $enrollments = $db->where('enrollments', 'user_id', $userId);
    $enrolledCourseIds = array_column($enrollments, 'course_id');
    if (!in_array($courseId, $enrolledCourseIds)) {
        echo json_encode(['success' => false, 'message' => 'Not enrolled']);
        exit;
    }

    $existing = $db->where('student_progress', 'user_id', $userId);
    foreach ($existing as $p) {
        if ($p['lesson_id'] === $lessonId && ($p['is_completed'] ?? '') === 'true') {
            echo json_encode(['success' => true, 'message' => 'Already completed']);
            exit;
        }
    }

    $lesson = $db->getById('lessons', $lessonId);
    $moduleId = $lesson ? ($lesson['module_id'] ?? '') : '';

    $db->insert('student_progress', [
        'user_id' => $userId,
        'lesson_id' => $lessonId,
        'module_id' => $moduleId,
        'course_id' => $courseId,
        'is_completed' => 'true',
        'completed_at' => date('Y-m-d H:i:s'),
    ]);

    global $analytics;
    if (isset($analytics)) {
        try {
            $courseProgress = array_filter($existing, function($p) use ($courseId) {
                return ($p['course_id'] ?? '') === $courseId && ($p['is_completed'] ?? '') === 'true';
            });
            if (count($courseProgress) === 0) {
                $analytics->trackEvent('course_start', $userId, ['course_id' => $courseId]);
            }
            $analytics->trackEvent('lesson_complete', $userId, ['lesson_id' => $lessonId, 'course_id' => $courseId]);
            $allLessons = $db->where('modules', 'course_id', $courseId);
            $totalLessons = 0;
            foreach ($allLessons as $m) {
                $mLessons = $db->where('lessons', 'module_id', $m['id'] ?? '');
                $totalLessons += count($mLessons);
            }
            $completedLessons = array_filter($db->where('student_progress', 'user_id', $userId), function($p) use ($courseId) {
                return ($p['course_id'] ?? '') === $courseId && ($p['is_completed'] ?? '') === 'true';
            });
            if (count($completedLessons) >= $totalLessons && $totalLessons > 0) {
                $analytics->trackEvent('course_complete', $userId, ['course_id' => $courseId]);
            }
        } catch (Throwable $e) {}
    }

    echo json_encode(['success' => true, 'message' => 'Lesson marked as complete']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
