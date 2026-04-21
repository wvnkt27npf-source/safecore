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
        case 'enroll':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $role = $_SESSION['role'] ?? '';
            $userId = ($role === 'admin') ? sanitize($input['user_id'] ?? $_SESSION['user_id']) : $_SESSION['user_id'];
            $courseId = sanitize($input['course_id'] ?? '');

            if (empty($courseId)) {
                echo json_encode(['success' => false, 'message' => 'Course ID is required']);
                exit;
            }

            $course = $db->getById('courses', $courseId);
            if (!$course) {
                echo json_encode(['success' => false, 'message' => 'Course not found']);
                exit;
            }

            $existing = $db->where('enrollments', 'user_id', $userId);
            foreach ($existing as $e) {
                if ($e['course_id'] === $courseId) {
                    echo json_encode(['success' => false, 'message' => 'Already enrolled in this course']);
                    exit;
                }
            }

            $result = $db->insert('enrollments', [
                'user_id' => $userId,
                'course_id' => $courseId,
                'status' => 'active',
                'payment_status' => 'pending',
                'enrolled_at' => date('Y-m-d H:i:s'),
            ]);

            if ($result) {
                $courseName = $course['title'] ?? 'a course';

                global $analytics;
                if (isset($analytics)) {
                    try { $analytics->trackEvent('enrollment', $userId, ['course_id' => $courseId, 'course' => $courseName]); } catch (Throwable $e) {}
                }

                $db->insert('notifications', [
                    'user_id' => $userId,
                    'type' => 'enrollment',
                    'title' => 'Enrolled Successfully',
                    'message' => 'You have been enrolled in ' . $courseName,
                    'link' => '/student/courses',
                    'is_read' => '0',
                ]);

                try {
                    $mailer = new Mailer($db);
                    $profiles = $db->where('profiles', 'user_id', $userId);
                    $profile = !empty($profiles) ? $profiles[0] : null;
                    if ($profile && !empty($profile['email'])) {
                        $mailer->sendEnrollmentConfirmation($profile['email'], $profile['name'] ?? 'Student', $courseName);
                    }
                } catch (Throwable $e) {}

                $waSettings = $db->getAll('whatsapp_settings');
                $waS = !empty($waSettings) ? $waSettings[0] : [];
                if (($waS['is_active'] ?? 'false') === 'true' && ($waS['auto_enrollment_confirm'] ?? 'false') === 'true') {
                    $profiles = $db->where('profiles', 'user_id', $userId);
                    $profile = !empty($profiles) ? $profiles[0] : null;
                    if ($profile && !empty($profile['mobile'] ?? '')) {
                        $mobile = preg_replace('/[^0-9+]/', '', $profile['mobile']);
                        $studentName = $profile['name'] ?? 'Student';
                        $waMsg = "Hello {$studentName},\n\nYou have been successfully enrolled in the course: {$courseName}.\n\nStart learning today from your student dashboard.\n\nRegards,\nSafeCore Safety Academy";
                        $waUrl = "https://api.ultramsg.com/{$waS['instance_id']}/messages/chat";
                        $waParams = ['token' => $waS['api_token'], 'to' => $mobile, 'body' => $waMsg];
                        $ch = curl_init();
                        curl_setopt($ch, CURLOPT_URL, $waUrl);
                        curl_setopt($ch, CURLOPT_POST, true);
                        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($waParams));
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                        $waResp = curl_exec($ch);
                        curl_close($ch);
                        $waData = json_decode($waResp, true);
                        $waStatus = (isset($waData['sent']) && $waData['sent'] === 'true') || isset($waData['id']) ? 'sent' : 'failed';
                        $db->insert('whatsapp_logs', [
                            'recipient' => $mobile, 'template_id' => '', 'message' => $waMsg,
                            'status' => $waStatus, 'error_message' => $waStatus === 'failed' ? ($waData['error'] ?? $waResp ?? '') : '',
                            'sent_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                }

                ActivityLog::log('enrollment', ($profile['name'] ?? 'Student') . ' enrolled in ' . $courseName, 'course', $courseId);
                echo json_encode(['success' => true, 'message' => 'Enrolled successfully', 'data' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to enroll']);
            }
            break;

        case 'trade_enroll':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Please login first']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            $tradeId = sanitize($input['trade_id'] ?? '');
            $tradeName = sanitize($input['trade_name'] ?? '');

            if (empty($tradeId)) {
                echo json_encode(['success' => false, 'message' => 'Trade ID is required']);
                exit;
            }

            $trade = $db->getById('trades', $tradeId);
            if (!$trade) {
                echo json_encode(['success' => false, 'message' => 'Trade not found']);
                exit;
            }

            $existing = $db->where('enrollments', 'user_id', $userId);
            foreach ($existing as $e) {
                if (($e['trade_id'] ?? '') === $tradeId) {
                    echo json_encode(['success' => true, 'message' => 'You are already enrolled in this trade', 'already_enrolled' => true]);
                    exit;
                }
            }

            $tradeFees = floatval($trade['fees'] ?? 0);
            $payStatus = $tradeFees <= 0 ? 'paid' : 'pending';

            $result = $db->insert('enrollments', [
                'user_id' => $userId,
                'course_id' => '',
                'trade_id' => $tradeId,
                'trade_name' => $trade['title'] ?? $tradeName,
                'status' => 'active',
                'payment_status' => $payStatus,
                'enrolled_at' => date('Y-m-d H:i:s'),
            ]);

            if ($result) {
                $notifMsg = $tradeFees <= 0
                    ? 'You have been enrolled in ' . ($trade['title'] ?? $tradeName) . '.'
                    : 'You have been enrolled in ' . ($trade['title'] ?? $tradeName) . '. Please complete payment.';
                $notifLink = $tradeFees <= 0 ? '/student/courses' : '/student/payments';
                $db->insert('notifications', [
                    'user_id' => $userId,
                    'type' => 'enrollment',
                    'title' => 'Trade Enrollment',
                    'message' => $notifMsg,
                    'link' => $notifLink,
                    'is_read' => '0',
                ]);
                ActivityLog::log('enrollment', ($_SESSION['user_name'] ?? 'Student') . ' enrolled in trade: ' . ($trade['title'] ?? $tradeName), 'trade', $tradeId);
                echo json_encode(['success' => true, 'message' => 'Enrolled in ' . ($trade['title'] ?? $tradeName) . ' successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to enroll']);
            }
            break;

        case 'update-payment':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $enrollmentId = sanitize($input['enrollment_id'] ?? '');
            $paymentStatus = sanitize($input['payment_status'] ?? '');
            $amount = sanitize($input['amount'] ?? '0');
            $paymentMethod = sanitize($input['payment_method'] ?? '');
            $transactionId = sanitize($input['transaction_id'] ?? '');

            if (empty($enrollmentId) || empty($paymentStatus)) {
                echo json_encode(['success' => false, 'message' => 'Enrollment ID and payment status are required']);
                exit;
            }

            $enrollment = $db->getById('enrollments', $enrollmentId);
            if (!$enrollment) {
                echo json_encode(['success' => false, 'message' => 'Enrollment not found']);
                exit;
            }

            $db->update('enrollments', $enrollmentId, ['payment_status' => $paymentStatus]);

            $db->insert('payments', [
                'user_id' => $enrollment['user_id'],
                'enrollment_id' => $enrollmentId,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'transaction_id' => $transactionId,
                'status' => $paymentStatus,
            ]);

            global $analytics;
            if (isset($analytics) && ($paymentStatus === 'paid' || $paymentStatus === 'completed')) {
                try { $analytics->trackEvent('payment', $enrollment['user_id'], ['amount' => $amount, 'method' => $paymentMethod]); } catch (Throwable $e) {}
            }

            if ($paymentStatus === 'paid' || $paymentStatus === 'completed') {
                $waSettings = $db->getAll('whatsapp_settings');
                $waS = !empty($waSettings) ? $waSettings[0] : [];
                if (($waS['is_active'] ?? 'false') === 'true' && ($waS['auto_payment_confirm'] ?? 'false') === 'true') {
                    $payUserId = $enrollment['user_id'] ?? '';
                    $profiles = $db->where('profiles', 'user_id', $payUserId);
                    $profile = !empty($profiles) ? $profiles[0] : null;
                    if ($profile && !empty($profile['mobile'] ?? '')) {
                        $mobile = preg_replace('/[^0-9+]/', '', $profile['mobile']);
                        $studentName = $profile['name'] ?? 'Student';
                        $payCourse = $db->getById('courses', $enrollment['course_id'] ?? '');
                        $payCourseName = $payCourse['title'] ?? 'a course';
                        $payTxnId = !empty($transactionId) ? $transactionId : 'N/A';
                        $waMsg = "Hello {$studentName},\n\nYour payment of Rs. {$amount} for the course \"{$payCourseName}\" has been received.\n\nTransaction ID: {$payTxnId}\n\nThank you!\n\nRegards,\nSafeCore Safety Academy";
                        $waUrl = "https://api.ultramsg.com/{$waS['instance_id']}/messages/chat";
                        $waParams = ['token' => $waS['api_token'], 'to' => $mobile, 'body' => $waMsg];
                        $ch = curl_init();
                        curl_setopt($ch, CURLOPT_URL, $waUrl);
                        curl_setopt($ch, CURLOPT_POST, true);
                        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($waParams));
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                        $waResp = curl_exec($ch);
                        curl_close($ch);
                        $waData = json_decode($waResp, true);
                        $waStatus = (isset($waData['sent']) && $waData['sent'] === 'true') || isset($waData['id']) ? 'sent' : 'failed';
                        $db->insert('whatsapp_logs', [
                            'recipient' => $mobile, 'template_id' => '', 'message' => $waMsg,
                            'status' => $waStatus, 'error_message' => $waStatus === 'failed' ? ($waData['error'] ?? $waResp ?? '') : '',
                            'sent_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }

            echo json_encode(['success' => true, 'message' => 'Payment updated successfully']);
            break;

        case 'my-enrollments':
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            $enrollments = $db->where('enrollments', 'user_id', $userId);

            foreach ($enrollments as &$enrollment) {
                $course = $db->getById('courses', $enrollment['course_id']);
                $enrollment['course'] = $course;

                $progress = $db->where('student_progress', 'user_id', $userId);
                $courseProgress = array_filter($progress, function ($p) use ($enrollment) {
                    return $p['course_id'] === $enrollment['course_id'] && ($p['is_completed'] ?? '') === 'true';
                });
                $enrollment['completed_lessons'] = count($courseProgress);

                $modules = $db->where('modules', 'course_id', $enrollment['course_id']);
                $totalLessons = 0;
                foreach ($modules as $module) {
                    $lessons = $db->where('lessons', 'module_id', $module['id']);
                    $totalLessons += count($lessons);
                }
                $enrollment['total_lessons'] = $totalLessons;
            }
            unset($enrollment);

            echo json_encode(['success' => true, 'message' => 'Enrollments retrieved', 'data' => $enrollments]);
            break;

        case 'mark-lesson-complete':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            $lessonId = sanitize($input['lesson_id'] ?? '');
            $moduleId = sanitize($input['module_id'] ?? '');
            $courseId = sanitize($input['course_id'] ?? '');

            if (empty($lessonId) || empty($courseId)) {
                echo json_encode(['success' => false, 'message' => 'Lesson ID and Course ID are required']);
                exit;
            }

            $enrollments = $db->where('enrollments', 'user_id', $userId);
            $enrolledCourseIds = array_column($enrollments, 'course_id');
            if (!in_array($courseId, $enrolledCourseIds)) {
                echo json_encode(['success' => false, 'message' => 'Not enrolled in this course']);
                exit;
            }

            if (empty($moduleId)) {
                $lesson = $db->getById('lessons', $lessonId);
                $moduleId = $lesson ? ($lesson['module_id'] ?? '') : '';
            }

            $existing = $db->where('student_progress', 'user_id', $userId);
            foreach ($existing as $p) {
                if ($p['lesson_id'] === $lessonId && ($p['is_completed'] ?? '') === 'true') {
                    echo json_encode(['success' => true, 'message' => 'Already completed']);
                    exit;
                }
            }

            $db->insert('student_progress', [
                'user_id' => $userId,
                'lesson_id' => $lessonId,
                'module_id' => $moduleId,
                'course_id' => $courseId,
                'is_completed' => 'true',
                'completed_at' => date('Y-m-d H:i:s'),
            ]);

            echo json_encode(['success' => true, 'message' => 'Lesson marked as complete']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
