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
        case 'get':
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $classId = sanitize($input['id'] ?? '');
            if (empty($classId)) {
                echo json_encode(['success' => false, 'message' => 'Class ID is required']);
                exit;
            }

            $class = $db->getById('live_classes', $classId);
            if (!$class) {
                echo json_encode(['success' => false, 'message' => 'Live class not found']);
                exit;
            }

            echo json_encode(['success' => true, 'message' => 'Live class retrieved', 'data' => $class]);
            break;

        case 'create':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            $courseId = sanitize($input['course_id'] ?? '');

            if (!$auth->hasRole('admin')) {
                $course = $db->getById('courses', $courseId);
                if (!$course || $course['instructor_id'] !== $userId) {
                    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                    exit;
                }
            }

            $roomId = 'sc-' . substr(md5(uniqid(mt_rand(), true)), 0, 12);

            $result = $db->insert('live_classes', [
                'title' => sanitize($input['title'] ?? ''),
                'title_hi' => sanitize($input['title_hi'] ?? ''),
                'course_id' => $courseId,
                'instructor_id' => $userId,
                'zoom_link' => sanitize($input['zoom_link'] ?? ''),
                'scheduled_at' => sanitize($input['scheduled_at'] ?? ''),
                'duration_minutes' => sanitize($input['duration_minutes'] ?? '60'),
                'recording_url' => '',
                'status' => 'scheduled',
                'room_id' => $roomId,
            ]);

            if ($result) {
                $classTitle = sanitize($input['title'] ?? 'Live Class');
                $enrollments = $db->where('enrollments', 'course_id', $courseId);
                foreach ($enrollments as $enrollment) {
                    if (($enrollment['status'] ?? '') === 'active') {
                        $db->insert('notifications', [
                            'user_id' => $enrollment['user_id'],
                            'type' => 'live_class',
                            'title' => 'New Live Class Scheduled',
                            'message' => $classTitle . ' - ' . sanitize($input['scheduled_at'] ?? ''),
                            'link' => '/student/live-classes',
                            'is_read' => '0',
                        ]);
                    }
                }
                ActivityLog::log('live_class', 'Live class scheduled: "' . ($input['title'] ?? 'Class') . '" on ' . ($input['scheduled_at'] ?? ''), 'live_class', $result['id'] ?? '');
                echo json_encode(['success' => true, 'message' => 'Live class scheduled successfully', 'data' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to create live class']);
            }
            break;

        case 'update':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $classId = sanitize($input['id'] ?? '');
            if (empty($classId)) {
                echo json_encode(['success' => false, 'message' => 'Class ID is required']);
                exit;
            }

            $class = $db->getById('live_classes', $classId);
            if (!$class) {
                echo json_encode(['success' => false, 'message' => 'Live class not found']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            if (!$auth->hasRole('admin') && $class['instructor_id'] !== $userId) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $result = $db->update('live_classes', $classId, [
                'title' => sanitize($input['title'] ?? $class['title']),
                'title_hi' => sanitize($input['title_hi'] ?? $class['title_hi']),
                'course_id' => sanitize($input['course_id'] ?? $class['course_id']),
                'zoom_link' => sanitize($input['zoom_link'] ?? $class['zoom_link']),
                'scheduled_at' => sanitize($input['scheduled_at'] ?? $class['scheduled_at']),
                'duration_minutes' => sanitize($input['duration_minutes'] ?? $class['duration_minutes']),
                'recording_url' => sanitize($input['recording_url'] ?? $class['recording_url']),
            ]);

            echo json_encode(['success' => $result, 'message' => $result ? 'Live class updated successfully' : 'Failed to update live class']);
            break;

        case 'delete':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $classId = sanitize($input['id'] ?? '');
            if (empty($classId)) {
                echo json_encode(['success' => false, 'message' => 'Class ID is required']);
                exit;
            }

            $class = $db->getById('live_classes', $classId);
            if (!$class) {
                echo json_encode(['success' => false, 'message' => 'Live class not found']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            if (!$auth->hasRole('admin') && $class['instructor_id'] !== $userId) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $result = $db->delete('live_classes', $classId);
            echo json_encode(['success' => $result, 'message' => $result ? 'Live class deleted successfully' : 'Failed to delete live class']);
            break;

        case 'list':
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $classes = $db->getAll('live_classes');

            $courseFilter = sanitize($input['course_id'] ?? '');
            $statusFilter = sanitize($input['status'] ?? '');

            if (!empty($courseFilter)) {
                $classes = array_values(array_filter($classes, function ($c) use ($courseFilter) {
                    return $c['course_id'] === $courseFilter;
                }));
            }

            if (!empty($statusFilter)) {
                $classes = array_values(array_filter($classes, function ($c) use ($statusFilter) {
                    return $c['status'] === $statusFilter;
                }));
            }

            $classes = $db->orderBy($classes, 'scheduled_at', 'desc');

            foreach ($classes as &$class) {
                $course = $db->getById('courses', $class['course_id']);
                $class['course_title'] = $course ? $course['title'] : '';
            }
            unset($class);

            echo json_encode(['success' => true, 'message' => 'Live classes retrieved', 'data' => $classes]);
            break;

        case 'notify-students':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $classId = sanitize($input['id'] ?? '');
            $message = $input['message'] ?? '';

            if (empty($classId) || empty($message)) {
                echo json_encode(['success' => false, 'message' => 'Class ID and message are required']);
                exit;
            }

            $class = $db->getById('live_classes', $classId);
            if (!$class) {
                echo json_encode(['success' => false, 'message' => 'Live class not found']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            if (!$auth->hasRole('admin') && ($class['instructor_id'] ?? '') !== $userId) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $courseId = $class['course_id'] ?? '';
            $enrollments = $db->where('enrollments', 'course_id', $courseId);
            $activeEnrollments = array_filter($enrollments, function($e) {
                return ($e['status'] ?? '') === 'active';
            });

            $waSettings = $db->getAll('whatsapp_settings');
            $ws = !empty($waSettings) ? $waSettings[0] : null;
            $waActive = $ws && ($ws['is_active'] ?? 'false') === 'true' && !empty($ws['instance_id']) && !empty($ws['api_token']);

            $sentCount = 0;
            $failedCount = 0;
            $noMobileCount = 0;
            $totalStudents = count($activeEnrollments);
            $recipients = [];

            foreach ($activeEnrollments as $enrollment) {
                $studentId = $enrollment['user_id'] ?? '';
                if (empty($studentId)) continue;

                $profile = $db->getById('profiles', $studentId);
                $mobile = $profile['mobile'] ?? '';

                if (empty($mobile)) {
                    $noMobileCount++;
                    continue;
                }

                $mobile = preg_replace('/[^0-9+]/', '', $mobile);
                $recipients[] = $mobile;

                $sendStatus = 'logged';
                $errorMsg = '';

                if ($waActive) {
                    $url = "https://api.ultramsg.com/{$ws['instance_id']}/messages/chat";
                    $params = ['token' => $ws['api_token'], 'to' => $mobile, 'body' => $message];
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    $response = curl_exec($ch);
                    curl_close($ch);
                    $data = json_decode($response, true);
                    if (isset($data['sent']) && $data['sent'] === 'true' || isset($data['id'])) {
                        $sendStatus = 'sent';
                        $sentCount++;
                    } else {
                        $sendStatus = 'failed';
                        $errorMsg = $data['error'] ?? $response ?? 'Unknown error';
                        if (is_array($errorMsg)) $errorMsg = json_encode($errorMsg);
                        $failedCount++;
                    }
                } else {
                    $sendStatus = 'logged';
                    $sentCount++;
                }

                $db->insert('whatsapp_logs', [
                    'recipient' => $mobile,
                    'template_id' => '',
                    'message' => $message,
                    'status' => $sendStatus,
                    'error_message' => $errorMsg,
                    'sent_at' => date('Y-m-d H:i:s'),
                ]);
            }

            if (count($recipients) > 0) {
                $db->insert('whatsapp_broadcasts', [
                    'template_id' => '',
                    'recipients' => json_encode($recipients),
                    'sent_count' => (string)$sentCount,
                    'failed_count' => (string)($failedCount + $noMobileCount),
                    'status' => 'completed',
                    'sent_at' => date('Y-m-d H:i:s'),
                ]);
            }

            echo json_encode([
                'success' => true,
                'message' => "Notification sent to {$sentCount} students" . ($failedCount > 0 ? ", {$failedCount} failed" : ''),
                'data' => [
                    'total_students' => $totalStudents,
                    'sent_count' => $sentCount,
                    'no_mobile_count' => $noMobileCount,
                    'failed_count' => $failedCount,
                ]
            ]);
            break;

        case 'update-status':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $classId = sanitize($input['id'] ?? '');
            $newStatus = sanitize($input['status'] ?? '');

            if (empty($classId) || empty($newStatus)) {
                echo json_encode(['success' => false, 'message' => 'Class ID and status are required']);
                exit;
            }

            if (!in_array($newStatus, ['scheduled', 'live', 'completed'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid status. Must be: scheduled, live, or completed']);
                exit;
            }

            $class = $db->getById('live_classes', $classId);
            if (!$class) {
                echo json_encode(['success' => false, 'message' => 'Live class not found']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            if (!$auth->hasRole('admin') && $class['instructor_id'] !== $userId) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $result = $db->update('live_classes', $classId, ['status' => $newStatus]);
            echo json_encode(['success' => $result, 'message' => $result ? 'Status updated successfully' : 'Failed to update status']);
            break;

        case 'upload-recording':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || (!$auth->hasRole('admin') && !$auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $csrfToken = $input['csrf_token'] ?? $_POST['csrf_token'] ?? '';
            if (empty($csrfToken) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $classId = sanitize($input['id'] ?? '');
            if (empty($classId)) {
                echo json_encode(['success' => false, 'message' => 'Class ID is required']);
                exit;
            }

            $class = $db->getById('live_classes', $classId);
            if (!$class) {
                echo json_encode(['success' => false, 'message' => 'Live class not found']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            if (!$auth->hasRole('admin') && $class['instructor_id'] !== $userId) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $recordingUrl = '';
            if (!empty($_FILES['recording_file']) && $_FILES['recording_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['recording_file'];
                $maxSize = 512 * 1024 * 1024;
                if ($file['size'] > $maxSize) {
                    echo json_encode(['success' => false, 'message' => 'File too large. Maximum 512MB allowed.']);
                    exit;
                }

                $allowedTypes = ['video/mp4', 'video/webm', 'video/x-matroska', 'video/avi', 'video/x-msvideo'];
                $allowedExts = ['mp4', 'webm', 'mkv', 'avi'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExts)) {
                    echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: MP4, WebM, MKV, AVI']);
                    exit;
                }

                $uploadDir = BASE_PATH . '/uploads/recordings';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $filename = $classId . '_' . substr(md5(uniqid(mt_rand(), true)), 0, 8) . '.' . $ext;
                $destPath = $uploadDir . '/' . $filename;

                if (move_uploaded_file($file['tmp_name'], $destPath)) {
                    $recordingUrl = '/uploads/recordings/' . $filename;
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to save uploaded file']);
                    exit;
                }
            }

            $updateData = ['status' => 'completed'];
            if (!empty($recordingUrl)) {
                $updateData['recording_url'] = $recordingUrl;
            }

            $result = $db->update('live_classes', $classId, $updateData);
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Class completed' . (!empty($recordingUrl) ? ' & recording uploaded' : '') : 'Failed to update',
                'recording_url' => $recordingUrl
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
