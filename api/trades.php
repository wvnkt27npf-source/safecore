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

try {
    switch ($action) {
        case 'list':
            $trades = $db->getAll('trades');
            $trades = array_filter($trades, function($t) { return ($t['is_active'] ?? '') === 'true'; });
            usort($trades, function($a, $b) {
                return ((int)($a['display_order'] ?? 999)) - ((int)($b['display_order'] ?? 999));
            });
            $trades = array_values($trades);
            echo json_encode(['success' => true, 'data' => $trades]);
            break;

        case 'get':
            $id = sanitize($input['id'] ?? '');
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'Trade ID is required']);
                exit;
            }
            $trade = $db->getById('trades', $id);
            if (!$trade) {
                echo json_encode(['success' => false, 'message' => 'Trade not found']);
                exit;
            }
            echo json_encode(['success' => true, 'data' => $trade]);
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
                $thumbnailUrl = uploadFile($_FILES['thumbnail'], 'trades', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']) ?: '';
            }

            $userOrder = isset($input['display_order']) && $input['display_order'] !== '' ? (int)$input['display_order'] : null;
            if ($userOrder === null) {
                $allTrades = $db->getAll('trades');
                $maxOrder = 0;
                foreach ($allTrades as $t) {
                    $o = (int)($t['display_order'] ?? 0);
                    if ($o > $maxOrder) $maxOrder = $o;
                }
                $userOrder = $maxOrder + 1;
            }

            $result = $db->insert('trades', [
                'title' => sanitize($input['title'] ?? ''),
                'title_hi' => sanitize($input['title_hi'] ?? ''),
                'description' => sanitize($input['description'] ?? ''),
                'description_hi' => sanitize($input['description_hi'] ?? ''),
                'category' => sanitize($input['category'] ?? ''),
                'icon' => sanitize($input['icon'] ?? 'fa-tools'),
                'thumbnail_url' => $thumbnailUrl,
                'fees' => sanitize($input['fees'] ?? '0'),
                'duration' => sanitize($input['duration'] ?? ''),
                'eligibility' => sanitize($input['eligibility'] ?? ''),
                'is_active' => $input['is_active'] ?? 'true',
                'is_featured' => $input['is_featured'] ?? 'false',
                'display_order' => $userOrder,
            ]);

            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Trade created successfully', 'data' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to create trade']);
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
                echo json_encode(['success' => false, 'message' => 'Trade ID is required']);
                exit;
            }

            $existing = $db->getById('trades', $id);
            if (!$existing) {
                echo json_encode(['success' => false, 'message' => 'Trade not found']);
                exit;
            }

            $updateData = [
                'title' => sanitize($input['title'] ?? ''),
                'title_hi' => sanitize($input['title_hi'] ?? ''),
                'description' => sanitize($input['description'] ?? ''),
                'description_hi' => sanitize($input['description_hi'] ?? ''),
                'category' => sanitize($input['category'] ?? ''),
                'icon' => sanitize($input['icon'] ?? 'fa-tools'),
                'fees' => sanitize($input['fees'] ?? '0'),
                'duration' => sanitize($input['duration'] ?? ''),
                'eligibility' => sanitize($input['eligibility'] ?? ''),
                'is_active' => $input['is_active'] ?? 'true',
                'is_featured' => $input['is_featured'] ?? 'false',
                'display_order' => sanitize($input['display_order'] ?? $existing['display_order'] ?? '0'),
            ];

            if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
                $newThumb = uploadFile($_FILES['thumbnail'], 'trades', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
                if ($newThumb) {
                    $updateData['thumbnail_url'] = $newThumb;
                }
            }

            $result = $db->update('trades', $id, $updateData);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Trade updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update trade']);
            }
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
                echo json_encode(['success' => false, 'message' => 'Trade ID is required']);
                exit;
            }

            $result = $db->delete('trades', $id);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Trade deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete trade']);
            }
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
            $isActive = sanitize($input['is_active'] ?? 'true');

            $result = $db->update('trades', $id, ['is_active' => $isActive]);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Status updated']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update status']);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
