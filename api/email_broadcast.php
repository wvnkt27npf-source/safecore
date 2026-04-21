<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

if (!verify_csrf($input)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$action = $input['action'] ?? '';

try {
    switch ($action) {

        case 'send_broadcast':
            $subject    = trim($input['subject'] ?? '');
            $body       = trim($input['body'] ?? '');
            $audience   = $input['audience'] ?? 'all_students';

            if (empty($subject) || empty($body)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Subject and message body are required.']);
                exit;
            }
            if (mb_strlen($subject) > 200) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Subject must be 200 characters or fewer.']);
                exit;
            }

            $mailer = new Mailer($db);
            if (!$mailer->isActive()) {
                echo json_encode(['success' => false, 'message' => 'Email is not configured or inactive. Please set up SMTP in Email Settings.']);
                exit;
            }

            $userRoles   = $db->getAll('user_roles');
            $profiles    = $db->getAll('profiles');
            $enrollments = $db->getAll('enrollments');

            $profileMap = [];
            foreach ($profiles as $p) {
                $profileMap[$p['user_id'] ?? ''] = $p;
            }

            $enrolledUserIds = array_unique(array_column($enrollments, 'user_id'));

            $targets = [];
            foreach ($userRoles as $ur) {
                $uid  = $ur['user_id'] ?? '';
                $role = $ur['role'] ?? '';
                $prof = $profileMap[$uid] ?? [];
                $email = $prof['email'] ?? '';
                if (empty($email) || empty($uid)) continue;

                switch ($audience) {
                    case 'all_students':
                        if ($role === 'student') $targets[$uid] = ['name' => $prof['name'] ?? 'Student', 'email' => $email];
                        break;
                    case 'enrolled_students':
                        if ($role === 'student' && in_array($uid, $enrolledUserIds)) {
                            $targets[$uid] = ['name' => $prof['name'] ?? 'Student', 'email' => $email];
                        }
                        break;
                    case 'instructors':
                        if ($role === 'instructor') $targets[$uid] = ['name' => $prof['name'] ?? 'Instructor', 'email' => $email];
                        break;
                    case 'all_users':
                        if (in_array($role, ['student', 'instructor'])) {
                            $targets[$uid] = ['name' => $prof['name'] ?? 'User', 'email' => $email];
                        }
                        break;
                }
            }

            if (empty($targets)) {
                echo json_encode(['success' => false, 'message' => 'No recipients found for the selected audience.']);
                exit;
            }

            $siteName   = $db->getAll('site_settings');
            $siteName   = !empty($siteName) ? ($siteName[0]['site_name'] ?? 'SafeCore Safety Academy') : 'SafeCore Safety Academy';
            $sent = 0; $failed = 0; $errors = [];

            foreach ($targets as $uid => $recipient) {
                $personalBody = str_replace(
                    ['{name}', '{site_name}'],
                    [htmlspecialchars($recipient['name']), htmlspecialchars($siteName)],
                    $body
                );
                $htmlBody = buildBroadcastEmail($siteName, $subject, $personalBody);
                $result = $mailer->send($recipient['email'], $subject, $htmlBody);
                if ($result['success']) {
                    $sent++;
                } else {
                    $failed++;
                    $errors[] = $recipient['email'] . ': ' . ($result['error'] ?? 'Unknown error');
                    if ($failed >= 3) break;
                }
            }

            $message = "Broadcast complete: {$sent} sent" . ($failed > 0 ? ", {$failed} failed." : ".");
            ActivityLog::log('email_broadcast', 'Email broadcast sent: "' . $subject . '" — ' . $sent . ' delivered, ' . $failed . ' failed', 'broadcast', '');
            echo json_encode([
                'success' => true,
                'message' => $message,
                'sent'    => $sent,
                'failed'  => $failed,
                'errors'  => array_slice($errors, 0, 5),
            ]);
            break;

        case 'preview':
            $body = trim($input['body'] ?? '');
            $siteName = 'SafeCore Safety Academy';
            $html = buildBroadcastEmail($siteName, $input['subject'] ?? 'Preview', str_replace(
                ['{name}', '{site_name}'], ['Student Name', $siteName], $body
            ));
            echo json_encode(['success' => true, 'html' => $html]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
    }
} catch (Throwable $e) {
    error_log('[email_broadcast API] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An internal error occurred. Please try again later.']);
}

function buildBroadcastEmail(string $siteName, string $subject, string $body): string {
    $bodyHtml = nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8'));
    return "<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1.0'></head>
<body style='margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;'>
<table width='100%' cellpadding='0' cellspacing='0' style='background:#f3f4f6;padding:30px 0;'>
<tr><td align='center'>
<table width='600' cellpadding='0' cellspacing='0' style='background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,0.07);max-width:600px;width:100%;'>
<tr><td style='background:linear-gradient(135deg,#1e40af,#3b82f6);padding:30px;text-align:center;'>
<h1 style='color:#fff;margin:0;font-size:22px;'>" . htmlspecialchars($siteName) . "</h1>
</td></tr>
<tr><td style='padding:30px;'>
<h2 style='color:#1f2937;margin:0 0 20px;font-size:20px;'>" . htmlspecialchars($subject) . "</h2>
<div style='color:#374151;line-height:1.7;font-size:15px;'>" . $bodyHtml . "</div>
</td></tr>
<tr><td style='background:#f9fafb;padding:20px;text-align:center;border-top:1px solid #e5e7eb;'>
<p style='color:#9ca3af;font-size:12px;margin:0;'>&copy; " . date('Y') . " " . htmlspecialchars($siteName) . ". All rights reserved.</p>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>";
}
