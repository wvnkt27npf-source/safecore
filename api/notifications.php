<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$userId = $_SESSION['user_id'] ?? '';
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'count') {
    $notifications = $db->where('notifications', 'user_id', $userId);
    $unread = array_filter($notifications, fn($n) => ($n['is_read'] ?? '0') === '0');
    echo json_encode(['success' => true, 'count' => count($unread)]);
    exit;
}

if ($method === 'GET' && $action === '') {
    $notifications = $db->where('notifications', 'user_id', $userId);
    $notifications = $db->orderBy($notifications, 'created_at', 'desc');
    $notifications = array_slice($notifications, 0, 20);
    echo json_encode(['success' => true, 'data' => array_values($notifications)]);
    exit;
}

if ($method === 'POST' && $action === 'mark-read') {
    if (!verify_csrf($input)) {
        echo json_encode(['success' => false, 'error' => 'Invalid CSRF']);
        exit;
    }
    $input = json_decode(file_get_contents('php://input'), true);
    $notifId = $input['id'] ?? '';

    if ($notifId) {
        $notif = $db->getById('notifications', $notifId);
        if ($notif && $notif['user_id'] === $userId) {
            $db->update('notifications', $notifId, ['is_read' => '1']);
        }
    }
    echo json_encode(['success' => true]);
    exit;
}

if ($method === 'POST' && $action === 'mark-all-read') {
    if (!verify_csrf($input)) {
        echo json_encode(['success' => false, 'error' => 'Invalid CSRF']);
        exit;
    }
    $notifications = $db->where('notifications', 'user_id', $userId);
    foreach ($notifications as $n) {
        if (($n['is_read'] ?? '0') === '0') {
            $db->update('notifications', $n['id'], ['is_read' => '1']);
        }
    }
    echo json_encode(['success' => true]);
    exit;
}

if ($method === 'POST' && $action === 'create') {
    if (!verify_csrf($input)) {
        echo json_encode(['success' => false, 'error' => 'Invalid CSRF']);
        exit;
    }
    $role = $_SESSION['role'] ?? '';
    if ($role !== 'admin') {
        echo json_encode(['success' => false, 'error' => 'Admin only']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $targetUserId = $input['user_id'] ?? '';
    $type = $input['type'] ?? 'general';
    $title = $input['title'] ?? '';
    $message = $input['message'] ?? '';
    $link = $input['link'] ?? '';

    if (empty($targetUserId) || empty($title)) {
        echo json_encode(['success' => false, 'error' => 'user_id and title required']);
        exit;
    }

    $result = $db->insert('notifications', [
        'user_id' => $targetUserId,
        'type' => $type,
        'title' => $title,
        'message' => $message,
        'link' => $link,
        'is_read' => '0',
    ]);

    echo json_encode(['success' => true, 'data' => $result]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Invalid request']);
