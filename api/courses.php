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
$action = str_replace('_', '-', $action);

function isAdminOrInstructor(): bool {
    global $auth;
    return $auth->hasRole('admin') || $auth->hasRole('instructor');
}

function verifyOwnership($db, $courseId, $userId): bool {
    $course = $db->getById('courses', $courseId);
    if (!$course) return false;
    global $auth;
    if ($auth->hasRole('admin')) return true;
    return $course['instructor_id'] === $userId;
}

function verifyModuleOwnership($db, $moduleId, $userId): bool {
    $module = $db->getById('modules', $moduleId);
    if (!$module) return false;
    return verifyOwnership($db, $module['course_id'], $userId);
}

function recursiveCopyDir(string $src, string $dest): void {
    if (!is_dir($dest)) {
        mkdir($dest, 0777, true);
    }
    $entries = scandir($src);
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $srcPath = $src . '/' . $entry;
        $destPath = $dest . '/' . $entry;
        if (is_dir($srcPath)) {
            recursiveCopyDir($srcPath, $destPath);
        } else {
            copy($srcPath, $destPath);
        }
    }
}

try {
    switch ($action) {
        case 'list':
            $courses = $db->where('courses', 'is_active', 'true');
            $courses = $db->orderBy($courses, 'created_at', 'desc');
            echo json_encode(['success' => true, 'message' => 'Courses retrieved', 'data' => $courses]);
            break;

        case 'get':
            $id = sanitize($input['id'] ?? '');
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'Course ID is required']);
                exit;
            }

            $course = $db->getById('courses', $id);
            if (!$course) {
                echo json_encode(['success' => false, 'message' => 'Course not found']);
                exit;
            }

            $modules = $db->where('modules', 'course_id', $id);
            $modules = $db->orderBy($modules, 'order_index', 'asc');

            foreach ($modules as &$module) {
                $lessons = $db->where('lessons', 'module_id', $module['id']);
                $module['lessons'] = $db->orderBy($lessons, 'order_index', 'asc');
            }
            unset($module);

            $course['modules'] = $modules;
            echo json_encode(['success' => true, 'message' => 'Course retrieved', 'data' => $course]);
            break;

        case 'create':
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

            $thumbnailUrl = '';
            if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
                $thumbnailUrl = uploadFile($_FILES['thumbnail'], 'thumbnails', ['image/jpeg', 'image/png', 'image/gif']) ?: '';
            }

            $result = $db->insert('courses', [
                'title' => clean_input($input['title'] ?? ''),
                'title_hi' => clean_input($input['title_hi'] ?? ''),
                'description' => sanitize($input['description'] ?? ''),
                'description_hi' => sanitize($input['description_hi'] ?? ''),
                'wing' => sanitize($input['wing'] ?? ''),
                'mode' => sanitize($input['mode'] ?? ''),
                'duration' => sanitize($input['duration'] ?? ''),
                'fees' => sanitize($input['fees'] ?? '0'),
                'eligibility' => sanitize($input['eligibility'] ?? ''),
                'is_active' => $input['is_active'] ?? 'true',
                'is_featured' => $input['is_featured'] ?? 'false',
                'instructor_id' => sanitize($input['instructor_id'] ?? ''),
                'thumbnail_url' => $thumbnailUrl,
                'venue' => sanitize($input['venue'] ?? ''),
                'seo_title' => sanitize($input['seo_title'] ?? ''),
                'seo_description' => sanitize($input['seo_description'] ?? ''),
            ]);

            if ($result) {
                ActivityLog::log('course_created', 'Course created: ' . ($result['title'] ?? ''), 'course', $result['id'] ?? '');
                echo json_encode(['success' => true, 'message' => 'Course created successfully', 'data' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to create course']);
            }
            break;

        case 'update':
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

            $id = sanitize($input['id'] ?? '');
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'Course ID is required']);
                exit;
            }

            $updateData = [
                'title' => clean_input($input['title'] ?? ''),
                'title_hi' => clean_input($input['title_hi'] ?? ''),
                'description' => sanitize($input['description'] ?? ''),
                'description_hi' => sanitize($input['description_hi'] ?? ''),
                'wing' => sanitize($input['wing'] ?? ''),
                'mode' => sanitize($input['mode'] ?? ''),
                'duration' => sanitize($input['duration'] ?? ''),
                'fees' => sanitize($input['fees'] ?? '0'),
                'eligibility' => sanitize($input['eligibility'] ?? ''),
                'is_active' => $input['is_active'] ?? 'true',
                'is_featured' => $input['is_featured'] ?? 'false',
                'instructor_id' => sanitize($input['instructor_id'] ?? ''),
                'venue' => sanitize($input['venue'] ?? ''),
                'seo_title' => sanitize($input['seo_title'] ?? ''),
                'seo_description' => sanitize($input['seo_description'] ?? ''),
            ];

            if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
                $thumbnailUrl = uploadFile($_FILES['thumbnail'], 'thumbnails', ['image/jpeg', 'image/png', 'image/gif']);
                if ($thumbnailUrl) {
                    $updateData['thumbnail_url'] = $thumbnailUrl;
                }
            }

            $result = $db->update('courses', $id, $updateData);
            if ($result) {
                ActivityLog::log('course_updated', 'Course updated: ' . ($updateData['title'] ?? $id), 'course', $id);
            }
            echo json_encode(['success' => $result, 'message' => $result ? 'Course updated successfully' : 'Failed to update course']);
            break;

        case 'delete':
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

            $id = sanitize($input['id'] ?? '');
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'Course ID is required']);
                exit;
            }

            $modules = $db->where('modules', 'course_id', $id);
            foreach ($modules as $module) {
                $lessons = $db->where('lessons', 'module_id', $module['id']);
                foreach ($lessons as $lesson) {
                    $db->delete('lessons', $lesson['id']);
                }
                $db->delete('modules', $module['id']);
            }

            $delCourse = $db->getById('courses', $id);
            $result = $db->delete('courses', $id);
            if ($result) {
                ActivityLog::log('course_deleted', 'Course deleted: ' . ($delCourse['title'] ?? $id), 'course', $id);
            }
            echo json_encode(['success' => $result, 'message' => $result ? 'Course deleted successfully' : 'Failed to delete course']);
            break;

        case 'toggle_status':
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

            $id = sanitize($input['id'] ?? '');
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'Course ID is required']);
                exit;
            }

            $isActive = ($input['is_active'] ?? 'true') === 'true' ? 'true' : 'false';
            $result = $db->update('courses', $id, ['is_active' => $isActive]);
            echo json_encode(['success' => $result, 'message' => $result ? 'Status updated' : 'Failed to update status']);
            break;

        case 'add-module':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !isAdminOrInstructor()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $courseId = sanitize($input['course_id'] ?? '');
            $userId = $_SESSION['user_id'];
            if (!verifyOwnership($db, $courseId, $userId)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $result = $db->insert('modules', [
                'course_id' => $courseId,
                'title' => clean_input($input['title'] ?? ''),
                'title_hi' => clean_input($input['title_hi'] ?? ''),
                'description' => sanitize($input['description'] ?? ''),
                'order_index' => sanitize($input['order_index'] ?? '0'),
                'is_locked_by_default' => $input['is_locked_by_default'] ?? 'false',
            ]);
            echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Module added successfully' : 'Failed to add module', 'data' => $result ?: null]);
            break;

        case 'update-module':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !isAdminOrInstructor()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $moduleId = sanitize($input['id'] ?? '');
            $userId = $_SESSION['user_id'];
            if (!verifyModuleOwnership($db, $moduleId, $userId)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $result = $db->update('modules', $moduleId, [
                'title' => clean_input($input['title'] ?? ''),
                'title_hi' => clean_input($input['title_hi'] ?? ''),
                'description' => sanitize($input['description'] ?? ''),
                'order_index' => sanitize($input['order_index'] ?? '0'),
                'is_locked_by_default' => $input['is_locked_by_default'] ?? 'false',
            ]);
            echo json_encode(['success' => $result, 'message' => $result ? 'Module updated successfully' : 'Failed to update module']);
            break;

        case 'delete-module':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !isAdminOrInstructor()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $moduleId = sanitize($input['id'] ?? '');
            $userId = $_SESSION['user_id'];
            if (!verifyModuleOwnership($db, $moduleId, $userId)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $lessons = $db->where('lessons', 'module_id', $moduleId);
            foreach ($lessons as $lesson) {
                $db->delete('lessons', $lesson['id']);
            }
            $result = $db->delete('modules', $moduleId);
            echo json_encode(['success' => $result, 'message' => $result ? 'Module deleted successfully' : 'Failed to delete module']);
            break;

        case 'add-lesson':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !isAdminOrInstructor()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $moduleId = sanitize($input['module_id'] ?? '');
            $userId = $_SESSION['user_id'];
            if (!verifyModuleOwnership($db, $moduleId, $userId)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $videoUrl = sanitize($input['video_url'] ?? '');
            if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
                $uploadedVideo = uploadFile($_FILES['video_file'], 'videos', ['video/mp4', 'video/webm', 'video/ogg']);
                if ($uploadedVideo) {
                    $videoUrl = $uploadedVideo;
                    $ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
                    if (empty($input['video_type'])) $input['video_type'] = $ext ?: 'mp4';
                }
            }

            $pdfUrl = sanitize($input['pdf_url'] ?? '');
            if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
                $uploadedPdf = uploadFile($_FILES['pdf_file'], 'pdfs', ['application/pdf']);
                if ($uploadedPdf) {
                    $pdfUrl = $uploadedPdf;
                }
            }

            $pptUrl = sanitize($input['ppt_url'] ?? '');
            if (isset($_FILES['ppt_file']) && $_FILES['ppt_file']['error'] === UPLOAD_ERR_OK) {
                $pptAllowed = ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream', 'application/x-zip-compressed'];
                $pptExt = strtolower(pathinfo($_FILES['ppt_file']['name'], PATHINFO_EXTENSION));
                if ($pptExt === 'pptx') {
                    $uploadedPpt = uploadFile($_FILES['ppt_file'], 'ppt', $pptAllowed);
                    if ($uploadedPpt) {
                        $pptUrl = $uploadedPpt;
                    }
                }
            }

            $result = $db->insert('lessons', [
                'module_id' => $moduleId,
                'title' => clean_input($input['title'] ?? ''),
                'title_hi' => clean_input($input['title_hi'] ?? ''),
                'video_url' => $videoUrl,
                'video_type' => sanitize($input['video_type'] ?? ''),
                'pdf_url' => $pdfUrl,
                'duration_minutes' => sanitize($input['duration_minutes'] ?? '0'),
                'order_index' => sanitize($input['order_index'] ?? '0'),
                'ppt_url' => $pptUrl,
                'ppt_languages' => '',
            ]);

            if ($result && !empty($pptUrl)) {
                require_once BASE_PATH . '/lib/PptParser.php';
                $pptFilePath = BASE_PATH . $pptUrl;
                if (file_exists($pptFilePath)) {
                    $parser = new PptParser($pptFilePath);
                    $parser->saveAsJson($result['id']);
                    $parser->generateSlideImages($result['id']);
                }
            }

            echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Lesson added successfully' : 'Failed to add lesson', 'lesson_id' => $result ? $result['id'] : null, 'data' => $result ?: null]);
            break;

        case 'update-lesson':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !isAdminOrInstructor()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $lessonId = sanitize($input['id'] ?? '');
            $lesson = $db->getById('lessons', $lessonId);
            if (!$lesson) {
                echo json_encode(['success' => false, 'message' => 'Lesson not found']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            if (!verifyModuleOwnership($db, $lesson['module_id'], $userId)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $videoUrl = sanitize($input['video_url'] ?? '');
            if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
                $uploadedVideo = uploadFile($_FILES['video_file'], 'videos', ['video/mp4', 'video/webm', 'video/ogg']);
                if ($uploadedVideo) {
                    $videoUrl = $uploadedVideo;
                    $ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
                    if (empty($input['video_type'])) $input['video_type'] = $ext ?: 'mp4';
                }
            }
            if (empty($videoUrl) && !empty($lesson['video_url']) && !isset($_FILES['video_file']) && empty($input['clear_video'])) {
                $videoUrl = $lesson['video_url'];
            }

            $pdfUrl = sanitize($input['pdf_url'] ?? '');
            if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
                $uploadedPdf = uploadFile($_FILES['pdf_file'], 'pdfs', ['application/pdf']);
                if ($uploadedPdf) {
                    $pdfUrl = $uploadedPdf;
                }
            }
            if (empty($pdfUrl) && !empty($lesson['pdf_url']) && !isset($_FILES['pdf_file']) && empty($input['clear_pdf'])) {
                $pdfUrl = $lesson['pdf_url'];
            }

            $pptUrl = sanitize($input['ppt_url'] ?? '');
            if (isset($_FILES['ppt_file']) && $_FILES['ppt_file']['error'] === UPLOAD_ERR_OK) {
                $pptAllowed = ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream', 'application/x-zip-compressed'];
                $pptExt = strtolower(pathinfo($_FILES['ppt_file']['name'], PATHINFO_EXTENSION));
                if ($pptExt === 'pptx') {
                    $uploadedPpt = uploadFile($_FILES['ppt_file'], 'ppt', $pptAllowed);
                    if ($uploadedPpt) {
                        $pptUrl = $uploadedPpt;
                    }
                }
            }
            if (empty($pptUrl) && !empty($lesson['ppt_url']) && !isset($_FILES['ppt_file']) && empty($input['clear_ppt'])) {
                $pptUrl = $lesson['ppt_url'];
            }

            $updateData = [
                'title' => clean_input($input['title'] ?? ''),
                'title_hi' => clean_input($input['title_hi'] ?? ''),
                'video_url' => $videoUrl,
                'video_type' => sanitize($input['video_type'] ?? ''),
                'pdf_url' => $pdfUrl,
                'duration_minutes' => sanitize($input['duration_minutes'] ?? '0'),
                'order_index' => sanitize($input['order_index'] ?? '0'),
                'ppt_url' => $pptUrl,
            ];
            if (!empty($pptUrl) && $pptUrl !== ($lesson['ppt_url'] ?? '')) {
                $updateData['ppt_languages'] = '';
            } else {
                $updateData['ppt_languages'] = $lesson['ppt_languages'] ?? '';
            }
            $result = $db->update('lessons', $lessonId, $updateData);

            if ($result && !empty($pptUrl) && $pptUrl !== ($lesson['ppt_url'] ?? '')) {
                require_once BASE_PATH . '/lib/PptParser.php';
                $pptFilePath = BASE_PATH . $pptUrl;
                if (file_exists($pptFilePath)) {
                    $parser = new PptParser($pptFilePath);
                    $parser->saveAsJson($lessonId);
                    $parser->generateSlideImages($lessonId);
                }
            }

            echo json_encode(['success' => $result, 'message' => $result ? 'Lesson updated successfully' : 'Failed to update lesson', 'lesson_id' => $lessonId]);
            break;

        case 'delete-lesson':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !isAdminOrInstructor()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $lessonId = sanitize($input['id'] ?? '');
            $lesson = $db->getById('lessons', $lessonId);
            if (!$lesson) {
                echo json_encode(['success' => false, 'message' => 'Lesson not found']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            if (!verifyModuleOwnership($db, $lesson['module_id'], $userId)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $result = $db->delete('lessons', $lessonId);
            echo json_encode(['success' => $result, 'message' => $result ? 'Lesson deleted successfully' : 'Failed to delete lesson']);
            break;

        case 'add-exam':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !isAdminOrInstructor()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $moduleId = sanitize($input['module_id'] ?? '');
            $userId = $_SESSION['user_id'];
            if (!verifyModuleOwnership($db, $moduleId, $userId)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $result = $db->insert('exams', [
                'module_id' => $moduleId,
                'title' => clean_input($input['title'] ?? ''),
                'title_hi' => clean_input($input['title_hi'] ?? ''),
                'duration_minutes' => sanitize($input['duration_minutes'] ?? '30'),
                'pass_marks' => sanitize($input['pass_marks'] ?? '40'),
                'total_marks' => sanitize($input['total_marks'] ?? '100'),
                'questions_per_exam' => sanitize($input['questions_per_exam'] ?? '0'),
                'is_active' => $input['is_active'] ?? 'true',
            ]);
            echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Exam added successfully' : 'Failed to add exam', 'data' => $result ?: null]);
            break;

        case 'update-exam':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !isAdminOrInstructor()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $examId = sanitize($input['id'] ?? '');
            $exam = $db->getById('exams', $examId);
            if (!$exam) {
                echo json_encode(['success' => false, 'message' => 'Exam not found']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            if (!verifyModuleOwnership($db, $exam['module_id'], $userId)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $result = $db->update('exams', $examId, [
                'title' => clean_input($input['title'] ?? ''),
                'title_hi' => clean_input($input['title_hi'] ?? ''),
                'duration_minutes' => sanitize($input['duration_minutes'] ?? '30'),
                'pass_marks' => sanitize($input['pass_marks'] ?? '40'),
                'total_marks' => sanitize($input['total_marks'] ?? '100'),
                'questions_per_exam' => sanitize($input['questions_per_exam'] ?? '0'),
                'is_active' => $input['is_active'] ?? 'true',
            ]);
            echo json_encode(['success' => $result, 'message' => $result ? 'Exam updated successfully' : 'Failed to update exam']);
            break;

        case 'delete-exam':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !isAdminOrInstructor()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $examId = sanitize($input['id'] ?? '');
            $exam = $db->getById('exams', $examId);
            if (!$exam) {
                echo json_encode(['success' => false, 'message' => 'Exam not found']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            if (!verifyModuleOwnership($db, $exam['module_id'], $userId)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $questions = $db->where('questions', 'exam_id', $examId);
            foreach ($questions as $q) {
                $db->delete('questions', $q['id']);
            }

            $result = $db->delete('exams', $examId);
            echo json_encode(['success' => $result, 'message' => $result ? 'Exam deleted successfully' : 'Failed to delete exam']);
            break;

        case 'duplicate':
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

            $srcCourseId = sanitize($input['id'] ?? '');
            if (empty($srcCourseId)) {
                echo json_encode(['success' => false, 'message' => 'Course ID is required']);
                exit;
            }

            $srcCourse = $db->getById('courses', $srcCourseId);
            if (!$srcCourse) {
                echo json_encode(['success' => false, 'message' => 'Course not found']);
                exit;
            }

            $newCourseData = $srcCourse;
            unset($newCourseData['id'], $newCourseData['created_at']);
            $newCourseData['title'] = ($srcCourse['title'] ?? '') . ' (Copy)';
            if (!empty($srcCourse['title_hi'])) {
                $newCourseData['title_hi'] = $srcCourse['title_hi'] . ' (Copy)';
            }
            $newCourseData['is_active'] = 'false';
            $newCourse = $db->insert('courses', $newCourseData);
            if (!$newCourse) {
                echo json_encode(['success' => false, 'message' => 'Failed to duplicate course']);
                exit;
            }

            $srcModules = $db->where('modules', 'course_id', $srcCourseId);
            $srcModules = $db->orderBy($srcModules, 'order_index', 'asc');

            $copiedLessons = 0;
            $copiedModules = 0;

            foreach ($srcModules as $srcMod) {
                $newModData = $srcMod;
                unset($newModData['id'], $newModData['created_at']);
                $newModData['course_id'] = $newCourse['id'];
                $newMod = $db->insert('modules', $newModData);
                if (!$newMod) continue;
                $copiedModules++;

                $srcLessons = $db->where('lessons', 'module_id', $srcMod['id']);
                $srcLessons = $db->orderBy($srcLessons, 'order_index', 'asc');

                foreach ($srcLessons as $srcLesson) {
                    $oldLessonId = $srcLesson['id'];
                    $newLessonData = $srcLesson;
                    unset($newLessonData['id'], $newLessonData['created_at']);
                    $newLessonData['module_id'] = $newMod['id'];
                    $newLesson = $db->insert('lessons', $newLessonData);
                    if (!$newLesson) continue;
                    $copiedLessons++;
                    $newLessonId = $newLesson['id'];

                    $pptDataDir = BASE_PATH . '/uploads/ppt_data';
                    if (is_dir($pptDataDir)) {
                        $exactFile = $pptDataDir . '/' . $oldLessonId . '.json';
                        if (file_exists($exactFile)) {
                            copy($exactFile, $pptDataDir . '/' . $newLessonId . '.json');
                        }
                        $prefixPattern = $pptDataDir . '/' . $oldLessonId . '_*.json';
                        foreach (glob($prefixPattern) as $srcFile) {
                            $basename = basename($srcFile);
                            $suffix = substr($basename, strlen($oldLessonId));
                            $destFile = $pptDataDir . '/' . $newLessonId . $suffix;
                            copy($srcFile, $destFile);
                        }
                    }

                    $dirsToCopy = [
                        BASE_PATH . '/uploads/ppt_audio/' . $oldLessonId => BASE_PATH . '/uploads/ppt_audio/' . $newLessonId,
                        BASE_PATH . '/uploads/builder_audio/' . $oldLessonId => BASE_PATH . '/uploads/builder_audio/' . $newLessonId,
                        BASE_PATH . '/uploads/ppt_slides/' . $oldLessonId => BASE_PATH . '/uploads/ppt_slides/' . $newLessonId,
                    ];

                    foreach ($dirsToCopy as $srcDir => $destDir) {
                        if (is_dir($srcDir)) {
                            recursiveCopyDir($srcDir, $destDir);
                        }
                    }
                }
            }

            echo json_encode([
                'success' => true,
                'message' => 'Course duplicated successfully (' . $copiedModules . ' modules, ' . $copiedLessons . ' lessons copied)',
                'data' => $newCourse
            ]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
