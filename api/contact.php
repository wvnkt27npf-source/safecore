<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$input = ($method === 'POST')
    ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
    : $_GET;

$action = $input['action'] ?? 'submit';

try {
    switch ($action) {

        case 'submit':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }

            $name    = trim($input['name']    ?? '');
            $email   = trim($input['email']   ?? '');
            $phone   = trim($input['phone']   ?? '');
            $subject = trim($input['subject'] ?? '');
            $message = trim($input['message'] ?? '');

            if (empty($name) || empty($email) || empty($subject) || empty($message)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Name, email, subject and message are required.']);
                exit;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
                exit;
            }
            if (mb_strlen($message) < 10) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Message must be at least 10 characters.']);
                exit;
            }
            if ($phone !== '' && !preg_match('/^[+0-9][0-9\s\-(). ]{6,19}$/', $phone)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Please enter a valid phone number.']);
                exit;
            }

            $id = 'enq' . substr(str_replace('-', '', generateUUID()), 0, 10);
            $result = $db->insert('contact_submissions', [
                'id'         => $id,
                'name'       => $name,
                'email'      => $email,
                'phone'      => $phone,
                'subject'    => $subject,
                'message'    => $message,
                'status'     => 'new',
                'ip'         => $_SERVER['REMOTE_ADDR'] ?? '',
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            if ($result) {
                ActivityLog::log('enquiry', 'New contact enquiry from ' . $name . ' (' . $email . '): ' . $subject, 'enquiry', $id);
                echo json_encode(['success' => true, 'message' => 'Thank you! Your message has been received. We will get back to you within 24 hours.']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Failed to save your message. Please try again.']);
            }
            break;

        case 'update-status':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $id     = $input['id']     ?? '';
            $status = $input['status'] ?? '';
            $allowed = ['new', 'read', 'replied'];
            if (empty($id) || !in_array($status, $allowed)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
                exit;
            }

            $result = $db->update('contact_submissions', $id, ['status' => $status]);
            echo json_encode(['success' => (bool)$result]);
            break;

        case 'delete':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $id = $input['id'] ?? '';
            if (empty($id)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'ID required']);
                exit;
            }
            $result = $db->delete('contact_submissions', $id);
            echo json_encode(['success' => (bool)$result]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
    }
} catch (Throwable $e) {
    error_log('[contact API] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An internal error occurred. Please try again later.']);
}
