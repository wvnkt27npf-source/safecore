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
        case 'list':
            $cats = $db->getAll('trade_categories');
            usort($cats, function($a, $b) {
                return ((int)($a['display_order'] ?? 999)) - ((int)($b['display_order'] ?? 999));
            });
            echo json_encode(['success' => true, 'data' => array_values($cats)]);
            break;

        case 'get':
            $id = sanitize($input['id'] ?? '');
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'Category ID is required']);
                exit;
            }
            $cat = $db->getById('trade_categories', $id);
            if (!$cat) {
                echo json_encode(['success' => false, 'message' => 'Category not found']);
                exit;
            }
            echo json_encode(['success' => true, 'data' => $cat]);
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

            $name = sanitize($input['name'] ?? '');
            if (empty($name)) {
                echo json_encode(['success' => false, 'message' => 'Category name is required']);
                exit;
            }

            $data = [
                'name' => $name,
                'name_hi' => sanitize($input['name_hi'] ?? ''),
                'icon' => sanitize($input['icon'] ?? 'fa-tools'),
                'color' => sanitize($input['color'] ?? '#6c757d'),
                'display_order' => (int)($input['display_order'] ?? 0),
                'is_active' => sanitize($input['is_active'] ?? 'true'),
                'created_at' => date('Y-m-d H:i:s'),
            ];

            $result = $db->insert('trade_categories', $data);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Category created successfully', 'data' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to create category']);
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
                echo json_encode(['success' => false, 'message' => 'Category ID is required']);
                exit;
            }

            $existing = $db->getById('trade_categories', $id);
            if (!$existing) {
                echo json_encode(['success' => false, 'message' => 'Category not found']);
                exit;
            }

            $data = [
                'name' => sanitize($input['name'] ?? $existing['name']),
                'name_hi' => sanitize($input['name_hi'] ?? $existing['name_hi'] ?? ''),
                'icon' => sanitize($input['icon'] ?? $existing['icon'] ?? 'fa-tools'),
                'color' => sanitize($input['color'] ?? $existing['color'] ?? '#6c757d'),
                'display_order' => (int)($input['display_order'] ?? $existing['display_order'] ?? 0),
                'is_active' => sanitize($input['is_active'] ?? $existing['is_active'] ?? 'true'),
            ];

            $oldName = $existing['name'] ?? '';
            $newName = $data['name'];

            $result = $db->update('trade_categories', $id, $data);
            if ($result) {
                if ($oldName !== $newName && !empty($oldName)) {
                    $allTrades = $db->getAll('trades');
                    foreach ($allTrades as $t) {
                        if (($t['category'] ?? '') === $oldName) {
                            $db->update('trades', $t['id'], ['category' => $newName]);
                        }
                    }
                    $allTemplates = $db->getAll('certificate_templates');
                    foreach ($allTemplates as $t) {
                        if (($t['trade_id'] ?? '') === $oldName) {
                            $db->update('certificate_templates', $t['id'], ['trade_id' => $newName]);
                        }
                    }
                }
                echo json_encode(['success' => true, 'message' => 'Category updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update category']);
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
                echo json_encode(['success' => false, 'message' => 'Category ID is required']);
                exit;
            }

            $trades = $db->getAll('trades');
            $cat = $db->getById('trade_categories', $id);
            if ($cat) {
                $inUse = false;
                foreach ($trades as $t) {
                    if (($t['category'] ?? '') === ($cat['name'] ?? '')) {
                        $inUse = true;
                        break;
                    }
                }
                if ($inUse) {
                    echo json_encode(['success' => false, 'message' => 'Cannot delete: category is in use by trades']);
                    exit;
                }
            }

            $result = $db->delete('trade_categories', $id);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Category deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete category']);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
