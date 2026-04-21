<?php
global $db, $auth, $lang;
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'] ?? '';
$userRole = $_SESSION['role'] ?? 'student';

if (!in_array($userRole, ['instructor', 'admin'])) {
    flash('error', 'Unauthorized');
    redirect('/');
}

$lessonId = $routeParams['id'] ?? '';
$lesson = $db->getById('lessons', $lessonId);

if (!$lesson) {
    flash('error', 'Lesson not found.');
    redirect('/instructor/content-manager');
}

$module = $db->getById('modules', $lesson['module_id']);
$courseId = $module ? $module['course_id'] : '';
$course = $courseId ? $db->getById('courses', $courseId) : null;

if ($userRole === 'instructor') {
    if (!$course || ($course['instructor_id'] ?? '') !== $userId) {
        flash('error', 'You do not have access to this lesson.');
        redirect('/instructor/content-manager');
    }
}

$previewLang = $_GET['lang'] ?? 'en';
$previewLang = preg_replace('/[^a-zA-Z\-]/', '', $previewLang);

$isEnrolled = true;
$lessonTitle = $lesson['title'];
$pageTitle = $lessonTitle . ' - PPT Preview';

include BASE_PATH . '/views/student/ppt_viewer.php';
