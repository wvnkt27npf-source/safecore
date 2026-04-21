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
        case 'get':
            $page = $input['page'] ?? '';
            if (!in_array($page, ['home', 'about', 'privacy-policy', 'refund-policy', 'contact', 'faq'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid page']);
                exit;
            }
            $allContent = $db->getAll('page_content');
            $sections = [];
            foreach ($allContent as $row) {
                if ($row['page'] === $page) {
                    $sections[$row['section']] = json_decode($row['content'], true) ?? [];
                }
            }
            echo json_encode(['success' => true, 'data' => $sections]);
            break;

        case 'save':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $page = $input['page'] ?? '';
            $section = $input['section'] ?? '';
            $content = $input['content'] ?? '';

            if (!in_array($page, ['home', 'about', 'privacy-policy', 'refund-policy', 'contact', 'faq'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid page']);
                exit;
            }
            if (empty($section)) {
                echo json_encode(['success' => false, 'message' => 'Section is required']);
                exit;
            }

            if (is_string($content)) {
                $decoded = json_decode($content, true);
                if ($decoded === null && $content !== 'null') {
                    echo json_encode(['success' => false, 'message' => 'Invalid JSON content']);
                    exit;
                }
                $contentJson = $content;
            } else {
                $contentJson = json_encode($content);
            }

            $allContent = $db->getAll('page_content');
            $existingId = null;
            foreach ($allContent as $row) {
                if ($row['page'] === $page && $row['section'] === $section) {
                    $existingId = $row['id'];
                    break;
                }
            }

            if ($existingId) {
                $db->update('page_content', $existingId, ['content' => $contentJson]);
            } else {
                $newId = 'pc' . generateUUID();
                $db->insert('page_content', [
                    'id' => $newId,
                    'page' => $page,
                    'section' => $section,
                    'content' => $contentJson
                ]);
            }

            echo json_encode(['success' => true, 'message' => 'Content saved successfully']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
