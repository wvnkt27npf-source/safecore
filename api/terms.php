<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'list';

    if ($action === 'list') {
        $items = $db->getAll('terms');
        $isAdmin = $auth->isLoggedIn() && $auth->hasRole('admin');
        if (!$isAdmin) {
            $items = array_values(array_filter($items, fn($t) => ($t['is_active'] ?? 'true') === 'true'));
        } else {
            $activeOnly = $_GET['active_only'] ?? '';
            if ($activeOnly === 'true') {
                $items = array_values(array_filter($items, fn($t) => ($t['is_active'] ?? 'true') === 'true'));
            }
        }
        usort($items, function($a, $b) {
            return ((int)($a['display_order'] ?? 0)) - ((int)($b['display_order'] ?? 0));
        });
        echo json_encode(['success' => true, 'data' => $items]);
        exit;
    }

    if ($action === 'get') {
        $id = $_GET['id'] ?? '';
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ID required']);
            exit;
        }
        $item = $db->getById('terms', $id);
        if (!$item) {
            echo json_encode(['success' => false, 'message' => 'Term not found']);
            exit;
        }
        echo json_encode(['success' => true, 'data' => $item]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($method === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
    } else {
        $input = $_POST;
    }

    if (!verify_csrf($input)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }

    $action = $input['action'] ?? '';

    try {
        switch ($action) {
            case 'create':
                $title = trim($input['title'] ?? '');
                $content = trim($input['content'] ?? '');
                if (empty($title) || empty($content)) {
                    echo json_encode(['success' => false, 'message' => 'Title and content are required']);
                    exit;
                }

                $allTerms = $db->getAll('terms');
                $maxOrder = 0;
                foreach ($allTerms as $t) {
                    $order = (int)($t['display_order'] ?? 0);
                    if ($order > $maxOrder) $maxOrder = $order;
                }

                $record = $db->insert('terms', [
                    'title' => $title,
                    'content' => $content,
                    'is_active' => $input['is_active'] ?? 'true',
                    'display_order' => $input['display_order'] ?? (string)($maxOrder + 1),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

                echo json_encode(['success' => true, 'message' => 'Term created', 'data' => $record]);
                break;

            case 'update':
                $id = $input['id'] ?? '';
                if (empty($id)) {
                    echo json_encode(['success' => false, 'message' => 'ID required']);
                    exit;
                }

                $existing = $db->getById('terms', $id);
                if (!$existing) {
                    echo json_encode(['success' => false, 'message' => 'Term not found']);
                    exit;
                }

                $updateData = ['updated_at' => date('Y-m-d H:i:s')];
                if (isset($input['title'])) $updateData['title'] = trim($input['title']);
                if (isset($input['content'])) $updateData['content'] = trim($input['content']);
                if (isset($input['is_active'])) $updateData['is_active'] = $input['is_active'];
                if (isset($input['display_order'])) $updateData['display_order'] = $input['display_order'];

                $db->update('terms', $id, $updateData);
                echo json_encode(['success' => true, 'message' => 'Term updated']);
                break;

            case 'delete':
                $id = $input['id'] ?? '';
                if (empty($id)) {
                    echo json_encode(['success' => false, 'message' => 'ID required']);
                    exit;
                }

                $db->delete('terms', $id);
                echo json_encode(['success' => true, 'message' => 'Term deleted']);
                break;

            case 'toggle_status':
                $id = $input['id'] ?? '';
                if (empty($id)) {
                    echo json_encode(['success' => false, 'message' => 'ID required']);
                    exit;
                }

                $existing = $db->getById('terms', $id);
                if (!$existing) {
                    echo json_encode(['success' => false, 'message' => 'Term not found']);
                    exit;
                }

                $newStatus = ($existing['is_active'] ?? 'true') === 'true' ? 'false' : 'true';
                $db->update('terms', $id, [
                    'is_active' => $newStatus,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

                echo json_encode(['success' => true, 'message' => 'Status updated', 'data' => ['is_active' => $newStatus]]);
                break;

            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Method not allowed']);
