<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

$input = ($method === 'POST')
    ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
    : $_GET;

$action = $input['action'] ?? '';

function sendUltraMsgMessage($instanceId, $token, $to, $body) {
    $url = "https://api.ultramsg.com/{$instanceId}/messages/chat";
    $params = [
        'token' => $token,
        'to' => $to,
        'body' => $body
    ];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        return ['success' => false, 'error' => $error];
    }

    $data = json_decode($response, true);
    if (isset($data['sent']) && $data['sent'] === 'true') {
        return ['success' => true, 'data' => $data];
    }
    if (isset($data['id'])) {
        return ['success' => true, 'data' => $data];
    }
    return ['success' => false, 'error' => $data['error'] ?? $response, 'data' => $data];
}

function getWhatsAppSettings($db) {
    $settings = $db->getAll('whatsapp_settings');
    return !empty($settings) ? $settings[0] : null;
}

try {
    switch ($action) {
        case 'save-settings':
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

            $existingId = sanitize($input['id'] ?? '');
            $settingsData = [
                'provider' => 'ultramsg',
                'api_url' => sanitize($input['api_url'] ?? ''),
                'api_token' => sanitize($input['api_token'] ?? ''),
                'instance_id' => sanitize($input['instance_id'] ?? ''),
                'is_active' => sanitize($input['is_active'] ?? 'false'),
                'chat_phone' => sanitize($input['chat_phone'] ?? ''),
                'chat_message' => sanitize($input['chat_message'] ?? ''),
                'chat_enabled' => sanitize($input['chat_enabled'] ?? 'false'),
            ];

            if (!empty($existingId)) {
                $result = $db->update('whatsapp_settings', $existingId, $settingsData);
            } else {
                $result = $db->insert('whatsapp_settings', $settingsData);
            }

            echo json_encode(['success' => (bool)$result, 'message' => $result ? 'WhatsApp settings saved successfully' : 'Failed to save settings']);
            break;

        case 'test-connection':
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

            $instanceId = sanitize($input['instance_id'] ?? '');
            $token = sanitize($input['api_token'] ?? '');

            if (empty($instanceId) || empty($token)) {
                echo json_encode(['success' => false, 'message' => 'Instance ID and API Token are required']);
                exit;
            }

            $url = "https://api.ultramsg.com/{$instanceId}/instance/status?token={$token}";
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($error) {
                echo json_encode(['success' => false, 'message' => 'Connection error: ' . $error]);
                exit;
            }

            $data = json_decode($response, true);
            $status = $data['status'] ?? '';

            if ($status === 'authenticated') {
                echo json_encode(['success' => true, 'message' => 'Connected successfully! WhatsApp is authenticated and ready.']);
            } elseif ($status === 'got qr code') {
                echo json_encode(['success' => false, 'message' => 'Instance found but not authenticated. Please scan QR code on UltraMSG dashboard.']);
            } elseif ($httpCode === 200) {
                echo json_encode(['success' => true, 'message' => 'Instance found. Status: ' . ($status ?: 'active')]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Connection failed. Check your Instance ID and Token. Response: ' . ($response ?: 'No response')]);
            }
            break;

        case 'send':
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

            $recipient = sanitize($input['recipient'] ?? '');
            $templateId = sanitize($input['template_id'] ?? '');
            $message = $input['message'] ?? '';

            if (empty($recipient)) {
                echo json_encode(['success' => false, 'message' => 'Recipient is required']);
                exit;
            }

            if (empty($message) && !empty($templateId)) {
                $template = $db->getById('whatsapp_templates', $templateId);
                if ($template) {
                    $message = $template['content'];
                }
            }

            if (empty($message)) {
                echo json_encode(['success' => false, 'message' => 'Message or template is required']);
                exit;
            }

            $ws = getWhatsAppSettings($db);
            $sendStatus = 'logged';
            $errorMsg = '';

            if ($ws && ($ws['is_active'] ?? 'false') === 'true' && !empty($ws['instance_id']) && !empty($ws['api_token'])) {
                $result = sendUltraMsgMessage($ws['instance_id'], $ws['api_token'], $recipient, $message);
                if ($result['success']) {
                    $sendStatus = 'sent';
                } else {
                    $sendStatus = 'failed';
                    $errorMsg = $result['error'] ?? 'Unknown error';
                }
            }

            $db->insert('whatsapp_logs', [
                'recipient' => $recipient,
                'template_id' => $templateId,
                'message' => $message,
                'status' => $sendStatus,
                'error_message' => $errorMsg,
                'sent_at' => date('Y-m-d H:i:s'),
            ]);

            if ($sendStatus === 'sent') {
                echo json_encode(['success' => true, 'message' => 'Message sent successfully via WhatsApp']);
            } elseif ($sendStatus === 'failed') {
                echo json_encode(['success' => false, 'message' => 'Failed to send: ' . $errorMsg]);
            } else {
                echo json_encode(['success' => true, 'message' => 'Message logged (WhatsApp not configured or inactive)']);
            }
            break;

        case 'send-bulk':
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

            $recipients = $input['recipients'] ?? [];
            $message = $input['message'] ?? '';

            if (empty($recipients) || !is_array($recipients) || empty($message)) {
                echo json_encode(['success' => false, 'message' => 'Recipients and message are required']);
                exit;
            }

            $ws = getWhatsAppSettings($db);
            $sentCount = 0;
            $failedCount = 0;

            foreach ($recipients as $recipient) {
                $recipient = preg_replace('/[^0-9]/', '', $recipient);
                if (empty($recipient)) continue;

                $sendStatus = 'logged';
                $errorMsg = '';

                if ($ws && ($ws['is_active'] ?? 'false') === 'true' && !empty($ws['instance_id']) && !empty($ws['api_token'])) {
                    $result = sendUltraMsgMessage($ws['instance_id'], $ws['api_token'], $recipient, $message);
                    if ($result['success']) {
                        $sendStatus = 'sent';
                        $sentCount++;
                    } else {
                        $sendStatus = 'failed';
                        $errorMsg = is_string($result['error'] ?? '') ? ($result['error'] ?? '') : json_encode($result['error'] ?? '');
                        $failedCount++;
                    }
                } else {
                    $sendStatus = 'logged';
                    $sentCount++;
                }

                $db->insert('whatsapp_logs', [
                    'recipient' => $recipient,
                    'template_id' => '',
                    'message' => $message,
                    'status' => $sendStatus,
                    'error_message' => $errorMsg,
                    'sent_at' => date('Y-m-d H:i:s'),
                ]);
            }

            echo json_encode([
                'success' => true,
                'message' => "Sent to {$sentCount} recipients" . ($failedCount > 0 ? ", {$failedCount} failed" : ''),
                'data' => ['sent_count' => $sentCount, 'failed_count' => $failedCount]
            ]);
            break;

        case 'broadcast':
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

            $recipients = $input['recipients'] ?? [];
            $templateId = sanitize($input['template_id'] ?? '');
            $message = $input['message'] ?? '';

            if (empty($recipients) || !is_array($recipients)) {
                echo json_encode(['success' => false, 'message' => 'Recipients list is required']);
                exit;
            }

            if (empty($message) && !empty($templateId)) {
                $template = $db->getById('whatsapp_templates', $templateId);
                if ($template) {
                    $message = $template['content'];
                }
            }

            if (empty($message)) {
                echo json_encode(['success' => false, 'message' => 'Message or template is required']);
                exit;
            }

            $ws = getWhatsAppSettings($db);
            $sentCount = 0;
            $failedCount = 0;

            foreach ($recipients as $recipient) {
                $recipient = preg_replace('/[^0-9]/', '', sanitize($recipient));
                if (empty($recipient)) continue;

                $sendStatus = 'logged';
                $errorMsg = '';

                if ($ws && ($ws['is_active'] ?? 'false') === 'true' && !empty($ws['instance_id']) && !empty($ws['api_token'])) {
                    $result = sendUltraMsgMessage($ws['instance_id'], $ws['api_token'], $recipient, $message);
                    if ($result['success']) {
                        $sendStatus = 'sent';
                        $sentCount++;
                    } else {
                        $sendStatus = 'failed';
                        $errorMsg = is_string($result['error'] ?? '') ? ($result['error'] ?? '') : json_encode($result['error'] ?? '');
                        $failedCount++;
                    }
                } else {
                    $sendStatus = 'logged';
                    $sentCount++;
                }

                $db->insert('whatsapp_logs', [
                    'recipient' => $recipient,
                    'template_id' => $templateId,
                    'message' => $message,
                    'status' => $sendStatus,
                    'error_message' => $errorMsg,
                    'sent_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $db->insert('whatsapp_broadcasts', [
                'template_id' => $templateId,
                'recipients' => json_encode($recipients),
                'sent_count' => (string)$sentCount,
                'failed_count' => (string)$failedCount,
                'status' => 'completed',
                'sent_at' => date('Y-m-d H:i:s'),
            ]);

            echo json_encode(['success' => true, 'message' => "Broadcast sent: {$sentCount} delivered, {$failedCount} failed", 'data' => [
                'sent_count' => $sentCount,
                'failed_count' => $failedCount,
            ]]);
            break;

        case 'add-template':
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

            $variables = $input['variables'] ?? '';
            if (is_array($variables)) {
                $variables = implode(', ', $variables);
            }

            $result = $db->insert('whatsapp_templates', [
                'name' => sanitize($input['name'] ?? ''),
                'content' => sanitize($input['content'] ?? ''),
                'variables' => $variables,
                'is_active' => $input['is_active'] ?? 'true',
            ]);

            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Template created successfully', 'data' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to create template']);
            }
            break;

        case 'add-default-templates':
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

            $defaults = [
                [
                    'name' => 'Welcome Message',
                    'content' => "Hello {{name}},\n\nWelcome to SafeCore Safety Academy! Your registration is confirmed.\n\nYou can now access your dashboard and explore our courses.\n\nRegards,\nSafeCore Safety Academy",
                    'variables' => 'name',
                ],
                [
                    'name' => 'Course Enrollment',
                    'content' => "Hello {{name}},\n\nYou have been successfully enrolled in the course: {{course}}.\n\nStart learning today from your student dashboard.\n\nRegards,\nSafeCore Safety Academy",
                    'variables' => 'name, course',
                ],
                [
                    'name' => 'Live Class Reminder',
                    'content' => "Dear {{name}},\n\nReminder: You have an upcoming live class.\n\nClass: {{class_name}}\nDate & Time: {{date}}\nDuration: {{duration}} minutes\n\nPlease join on time.\n\nRegards,\nSafeCore Safety Academy",
                    'variables' => 'name, class_name, date, duration',
                ],
                [
                    'name' => 'Exam Notification',
                    'content' => "Hello {{name}},\n\nYou have an exam scheduled.\n\nExam: {{exam_name}}\nCourse: {{course}}\nDuration: {{duration}} minutes\nPassing Score: {{passing_score}}%\n\nPlease prepare well. Best of luck!\n\nRegards,\nSafeCore Safety Academy",
                    'variables' => 'name, exam_name, course, duration, passing_score',
                ],
                [
                    'name' => 'Certificate Issued',
                    'content' => "Congratulations {{name}}!\n\nYour certificate for the course \"{{course}}\" has been issued.\n\nCertificate Number: {{certificate_number}}\n\nYou can download it from your student dashboard.\n\nRegards,\nSafeCore Safety Academy",
                    'variables' => 'name, course, certificate_number',
                ],
                [
                    'name' => 'Payment Confirmation',
                    'content' => "Hello {{name}},\n\nYour payment of Rs. {{amount}} for the course \"{{course}}\" has been received.\n\nTransaction ID: {{transaction_id}}\n\nThank you!\n\nRegards,\nSafeCore Safety Academy",
                    'variables' => 'name, amount, course, transaction_id',
                ],
                [
                    'name' => 'Class Cancelled',
                    'content' => "Dear {{name}},\n\nThe live class \"{{class_name}}\" scheduled on {{date}} has been cancelled.\n\nWe apologize for the inconvenience. A new schedule will be announced soon.\n\nRegards,\nSafeCore Safety Academy",
                    'variables' => 'name, class_name, date',
                ],
                [
                    'name' => 'General Announcement',
                    'content' => "Dear Student,\n\n{{message}}\n\nRegards,\nSafeCore Safety Academy",
                    'variables' => 'message',
                ],
            ];

            $added = 0;
            foreach ($defaults as $tpl) {
                $result = $db->insert('whatsapp_templates', [
                    'name' => $tpl['name'],
                    'content' => $tpl['content'],
                    'variables' => $tpl['variables'],
                    'is_active' => 'true',
                ]);
                if ($result) $added++;
            }

            echo json_encode(['success' => true, 'message' => "{$added} default templates added successfully"]);
            break;

        case 'update-template':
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
                echo json_encode(['success' => false, 'message' => 'Template ID is required']);
                exit;
            }

            $variables = $input['variables'] ?? '';
            if (is_array($variables)) {
                $variables = implode(', ', $variables);
            }

            $result = $db->update('whatsapp_templates', $id, [
                'name' => sanitize($input['name'] ?? ''),
                'content' => sanitize($input['content'] ?? ''),
                'variables' => $variables,
                'is_active' => $input['is_active'] ?? 'true',
            ]);

            echo json_encode(['success' => $result, 'message' => $result ? 'Template updated successfully' : 'Failed to update template']);
            break;

        case 'delete-template':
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
                echo json_encode(['success' => false, 'message' => 'Template ID is required']);
                exit;
            }

            $result = $db->delete('whatsapp_templates', $id);
            echo json_encode(['success' => $result, 'message' => $result ? 'Template deleted successfully' : 'Failed to delete template']);
            break;

        case 'logs':
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $logs = $db->getAll('whatsapp_logs');
            $logs = $db->orderBy($logs, 'created_at', 'desc');

            $page = intval($input['page'] ?? 1);
            $perPage = intval($input['per_page'] ?? ITEMS_PER_PAGE);
            $paginated = $db->paginate($logs, $page, $perPage);

            echo json_encode(['success' => true, 'message' => 'Logs retrieved', 'data' => $paginated]);
            break;

        case 'save-auto-reminder-settings':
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

            $ws = getWhatsAppSettings($db);
            $settingsId = $ws['id'] ?? '';

            $reminderData = [
                'auto_class_reminder' => sanitize($input['auto_class_reminder'] ?? 'false'),
                'class_reminder_minutes' => sanitize($input['class_reminder_minutes'] ?? '60'),
                'auto_exam_reminder' => sanitize($input['auto_exam_reminder'] ?? 'false'),
                'auto_payment_confirm' => sanitize($input['auto_payment_confirm'] ?? 'false'),
                'auto_enrollment_confirm' => sanitize($input['auto_enrollment_confirm'] ?? 'false'),
            ];

            if (!empty($settingsId)) {
                $result = $db->update('whatsapp_settings', $settingsId, $reminderData);
            } else {
                $reminderData['provider'] = 'ultramsg';
                $reminderData['api_url'] = '';
                $reminderData['api_token'] = '';
                $reminderData['instance_id'] = '';
                $reminderData['is_active'] = 'false';
                $result = $db->insert('whatsapp_settings', $reminderData);
            }

            echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Auto-reminder settings saved' : 'Failed to save settings']);
            break;

        case 'run-auto-reminders':
            $cronToken = $input['cron_token'] ?? '';
            $expectedToken = $db->getAll('site_settings')[0]['cron_secret'] ?? '';
            if (empty($cronToken) || $cronToken !== $expectedToken) {
                if (!$auth->isAuthenticated() || ($_SESSION['user_role'] ?? '') !== 'admin') {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                    exit;
                }
            }
            $sentReminders = [];
            $ws = getWhatsAppSettings($db);

            if (!$ws || ($ws['is_active'] ?? 'false') !== 'true') {
                echo json_encode(['success' => true, 'message' => 'WhatsApp not active, skipping reminders', 'data' => []]);
                exit;
            }

            $classReminderEnabled = ($ws['auto_class_reminder'] ?? 'false') === 'true';
            $classReminderMinutes = intval($ws['class_reminder_minutes'] ?? 60);
            $examReminderEnabled = ($ws['auto_exam_reminder'] ?? 'false') === 'true';

            if ($classReminderEnabled) {
                $classes = $db->getAll('live_classes');
                $now = time();
                $reminderWindow = $now + ($classReminderMinutes * 60);

                foreach ($classes as $class) {
                    if (($class['status'] ?? '') !== 'scheduled') continue;
                    $scheduledTime = strtotime($class['scheduled_at'] ?? '');
                    if ($scheduledTime === false) continue;

                    if ($scheduledTime > $now && $scheduledTime <= $reminderWindow) {
                        $existingLogs = $db->getAll('whatsapp_logs');
                        $alreadySentForClass = false;
                        $classId = $class['id'];
                        foreach ($existingLogs as $log) {
                            if (strpos($log['message'] ?? '', 'AUTOREMIND:class:' . $classId) !== false && ($log['status'] ?? '') !== 'failed') {
                                $alreadySentForClass = true;
                                break;
                            }
                        }
                        if ($alreadySentForClass) continue;

                        $courseId = $class['course_id'] ?? '';
                        $enrollments = $db->where('enrollments', 'course_id', $courseId);
                        $course = $db->getById('courses', $courseId);
                        $courseName = $course['title'] ?? 'Course';

                        foreach ($enrollments as $enrollment) {
                            if (($enrollment['status'] ?? '') !== 'active') continue;
                            $studentId = $enrollment['user_id'] ?? '';
                            if (empty($studentId)) continue;

                            $profiles = $db->where('profiles', 'user_id', $studentId);
                            $profile = !empty($profiles) ? $profiles[0] : null;
                            if (!$profile) continue;
                            $mobile = $profile['mobile'] ?? '';
                            if (empty($mobile)) continue;

                            $mobile = preg_replace('/[^0-9+]/', '', $mobile);
                            $studentName = $profile['name'] ?? 'Student';
                            $classTitle = $class['title'] ?? 'Live Class';
                            $classDate = date('d M Y, h:i A', $scheduledTime);
                            $duration = $class['duration_minutes'] ?? '60';

                            $message = "Dear {$studentName},\n\nReminder: Your live class is starting soon!\n\nClass: {$classTitle}\nCourse: {$courseName}\nDate & Time: {$classDate}\nDuration: {$duration} minutes\n\nPlease join on time.\n\nRegards,\nSafeCore Safety Academy\n\n[AUTOREMIND:class:{$classId}]";

                            $result = sendUltraMsgMessage($ws['instance_id'], $ws['api_token'], $mobile, $message);
                            $status = $result['success'] ? 'sent' : 'failed';
                            $errorMsg = $result['success'] ? '' : ($result['error'] ?? 'Unknown error');
                            if (is_array($errorMsg)) $errorMsg = json_encode($errorMsg);

                            $db->insert('whatsapp_logs', [
                                'recipient' => $mobile,
                                'template_id' => '',
                                'message' => $message,
                                'status' => $status,
                                'error_message' => $errorMsg,
                                'sent_at' => date('Y-m-d H:i:s'),
                            ]);

                            $sentReminders[] = ['type' => 'class_reminder', 'recipient' => $mobile, 'class' => $classTitle, 'status' => $status];
                        }
                    }
                }
            }

            if ($examReminderEnabled) {
                $liveClasses = $db->getAll('live_classes');
                $courses = $db->getAll('courses');
                $exams = $db->getAll('exams');
                $modules = $db->getAll('modules');
                $now = time();
                $tomorrow = $now + 86400;

                foreach ($courses as $course) {
                    $courseModules = array_filter($modules, function($m) use ($course) {
                        return ($m['course_id'] ?? '') === $course['id'];
                    });
                    $moduleIds = array_column(array_values($courseModules), 'id');

                    $courseExams = array_filter($exams, function($e) use ($moduleIds) {
                        return in_array($e['module_id'] ?? '', $moduleIds) && ($e['is_active'] ?? 'false') === 'true';
                    });

                    if (empty($courseExams)) continue;

                    $courseEnrollments = $db->where('enrollments', 'course_id', $course['id']);

                    foreach ($courseEnrollments as $enrollment) {
                        if (($enrollment['status'] ?? '') !== 'active') continue;
                        $studentId = $enrollment['user_id'] ?? '';
                        if (empty($studentId)) continue;

                        $examResults = $db->where('exam_results', 'user_id', $studentId);
                        $passedExamIds = [];
                        foreach ($examResults as $er) {
                            if (($er['passed'] ?? '') === 'true') {
                                $passedExamIds[] = $er['exam_id'] ?? '';
                            }
                        }

                        $pendingExams = array_filter($courseExams, function($e) use ($passedExamIds) {
                            return !in_array($e['id'], $passedExamIds);
                        });

                        if (empty($pendingExams)) continue;

                        $existingLogs = $db->getAll('whatsapp_logs');
                        $today = date('Y-m-d');
                        $alreadySent = false;
                        foreach ($existingLogs as $log) {
                            if (strpos($log['message'] ?? '', 'AUTOREMIND:exam:' . $course['id'] . ':' . $studentId) !== false
                                && strpos($log['sent_at'] ?? '', $today) === 0
                                && ($log['status'] ?? '') !== 'failed') {
                                $alreadySent = true;
                                break;
                            }
                        }
                        if ($alreadySent) continue;

                        $profiles = $db->where('profiles', 'user_id', $studentId);
                        $profile = !empty($profiles) ? $profiles[0] : null;
                        if (!$profile) continue;
                        $mobile = $profile['mobile'] ?? '';
                        if (empty($mobile)) continue;

                        $mobile = preg_replace('/[^0-9+]/', '', $mobile);
                        $studentName = $profile['name'] ?? 'Student';
                        $examList = implode(', ', array_map(function($e) { return $e['title'] ?? 'Exam'; }, array_values($pendingExams)));

                        $message = "Hello {$studentName},\n\nYou have pending exam(s) for the course \"{$course['title']}\":\n\n{$examList}\n\nPlease complete them from your student dashboard.\n\nBest of luck!\n\nRegards,\nSafeCore Safety Academy\n\n[AUTOREMIND:exam:{$course['id']}:{$studentId}]";

                        $result = sendUltraMsgMessage($ws['instance_id'], $ws['api_token'], $mobile, $message);
                        $status = $result['success'] ? 'sent' : 'failed';
                        $errorMsg = $result['success'] ? '' : ($result['error'] ?? 'Unknown error');
                        if (is_array($errorMsg)) $errorMsg = json_encode($errorMsg);

                        $db->insert('whatsapp_logs', [
                            'recipient' => $mobile,
                            'template_id' => '',
                            'message' => $message,
                            'status' => $status,
                            'error_message' => $errorMsg,
                            'sent_at' => date('Y-m-d H:i:s'),
                        ]);

                        $sentReminders[] = ['type' => 'exam_reminder', 'recipient' => $mobile, 'course' => $course['title'], 'status' => $status];
                    }
                }
            }

            echo json_encode([
                'success' => true,
                'message' => count($sentReminders) > 0 ? count($sentReminders) . ' auto-reminder(s) sent' : 'No reminders to send at this time',
                'data' => $sentReminders
            ]);
            break;

        case 'send-event-message':
            if (!$auth->isAuthenticated()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $eventType = sanitize($input['event_type'] ?? '');
            $userId = sanitize($input['user_id'] ?? '');
            $eventData = $input['event_data'] ?? [];

            if (empty($eventType) || empty($userId)) {
                echo json_encode(['success' => false, 'message' => 'Event type and user ID are required']);
                exit;
            }

            $ws = getWhatsAppSettings($db);
            if (!$ws || ($ws['is_active'] ?? 'false') !== 'true') {
                echo json_encode(['success' => true, 'message' => 'WhatsApp not active, skipped']);
                exit;
            }

            $enabled = false;
            if ($eventType === 'enrollment' && ($ws['auto_enrollment_confirm'] ?? 'false') === 'true') $enabled = true;
            if ($eventType === 'payment' && ($ws['auto_payment_confirm'] ?? 'false') === 'true') $enabled = true;

            if (!$enabled) {
                echo json_encode(['success' => true, 'message' => 'Auto-message for this event is disabled']);
                exit;
            }

            $profiles = $db->where('profiles', 'user_id', $userId);
            $profile = !empty($profiles) ? $profiles[0] : null;
            if (!$profile || empty($profile['mobile'] ?? '')) {
                echo json_encode(['success' => false, 'message' => 'User has no mobile number']);
                exit;
            }

            $mobile = preg_replace('/[^0-9+]/', '', $profile['mobile']);
            $studentName = $profile['name'] ?? 'Student';
            $message = '';

            if ($eventType === 'enrollment') {
                $courseName = $eventData['course_name'] ?? 'a course';
                $message = "Hello {$studentName},\n\nYou have been successfully enrolled in the course: {$courseName}.\n\nStart learning today from your student dashboard.\n\nRegards,\nSafeCore Safety Academy";
            } elseif ($eventType === 'payment') {
                $courseName = $eventData['course_name'] ?? 'a course';
                $amount = $eventData['amount'] ?? '0';
                $transactionId = $eventData['transaction_id'] ?? 'N/A';
                $message = "Hello {$studentName},\n\nYour payment of Rs. {$amount} for the course \"{$courseName}\" has been received.\n\nTransaction ID: {$transactionId}\n\nThank you!\n\nRegards,\nSafeCore Safety Academy";
            }

            if (empty($message)) {
                echo json_encode(['success' => false, 'message' => 'Unknown event type']);
                exit;
            }

            $result = sendUltraMsgMessage($ws['instance_id'], $ws['api_token'], $mobile, $message);
            $status = $result['success'] ? 'sent' : 'failed';
            $errorMsg = $result['success'] ? '' : ($result['error'] ?? 'Unknown error');
            if (is_array($errorMsg)) $errorMsg = json_encode($errorMsg);

            $db->insert('whatsapp_logs', [
                'recipient' => $mobile,
                'template_id' => '',
                'message' => $message,
                'status' => $status,
                'error_message' => $errorMsg,
                'sent_at' => date('Y-m-d H:i:s'),
            ]);

            echo json_encode(['success' => $result['success'], 'message' => $result['success'] ? 'Event message sent' : 'Failed: ' . $errorMsg]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
