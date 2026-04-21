<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';
    if ($action === 'list') {
        $items = $db->getAll('accreditations');
        usort($items, function($a, $b) {
            return ($a['sort_order'] ?? 0) - ($b['sort_order'] ?? 0);
        });
        echo json_encode(['success' => true, 'data' => $items]);
        exit;
    }
}

if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($method === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $isMultipart = strpos($contentType, 'multipart/form-data') !== false;

    if ($isMultipart) {
        $input = $_POST;
    } else {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    }

    if (!verify_csrf($input)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }

    $action = $input['action'] ?? '';

    try {
        switch ($action) {
            case 'add':
                $title = trim($input['title'] ?? '');
                $description = trim($input['description'] ?? '');
                if (empty($title) || empty($description)) {
                    echo json_encode(['success' => false, 'message' => 'Title and description are required']);
                    exit;
                }

                $documentUrl = '';
                if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
                    $uploaded = uploadFile($_FILES['document'], 'accreditations', [
                        'application/pdf',
                        'image/jpeg',
                        'image/png',
                        'image/gif',
                        'image/webp',
                    ]);
                    if ($uploaded) {
                        $documentUrl = $uploaded;
                    }
                }

                $result = $db->insert('accreditations', [
                    'title' => sanitize($title),
                    'description' => sanitize($description),
                    'icon' => sanitize($input['icon'] ?? 'fa-award'),
                    'color' => sanitize($input['color'] ?? '#1a237e'),
                    'is_active' => sanitize($input['is_active'] ?? 'true'),
                    'sort_order' => intval($input['sort_order'] ?? 0),
                    'document_url' => $documentUrl,
                ]);
                echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Added' : 'Failed']);
                break;

            case 'edit':
                $id = sanitize($input['id'] ?? '');
                if (empty($id)) {
                    echo json_encode(['success' => false, 'message' => 'ID required']);
                    exit;
                }
                $title = trim($input['title'] ?? '');
                $description = trim($input['description'] ?? '');
                if (empty($title) || empty($description)) {
                    echo json_encode(['success' => false, 'message' => 'Title and description are required']);
                    exit;
                }

                $updateData = [
                    'title' => sanitize($title),
                    'description' => sanitize($description),
                    'icon' => sanitize($input['icon'] ?? 'fa-award'),
                    'color' => sanitize($input['color'] ?? '#1a237e'),
                    'is_active' => sanitize($input['is_active'] ?? 'true'),
                    'sort_order' => intval($input['sort_order'] ?? 0),
                ];

                if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
                    $uploaded = uploadFile($_FILES['document'], 'accreditations', [
                        'application/pdf',
                        'image/jpeg',
                        'image/png',
                        'image/gif',
                        'image/webp',
                    ]);
                    if ($uploaded) {
                        $updateData['document_url'] = $uploaded;
                    }
                }

                if (!empty($input['remove_document'])) {
                    $updateData['document_url'] = '';
                }

                $result = $db->update('accreditations', $id, $updateData);
                echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Updated' : 'Failed']);
                break;

            case 'delete':
                $id = sanitize($input['id'] ?? '');
                if (empty($id)) {
                    echo json_encode(['success' => false, 'message' => 'ID required']);
                    exit;
                }
                $result = $db->delete('accreditations', $id);
                echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Deleted' : 'Failed']);
                break;

            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
                break;
        }
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
