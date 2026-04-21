<?php
require_once __DIR__ . '/../config.php';

if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

/* ── GET ─────────────────────────────────────────────────────────── */
if ($method === 'GET') {
    header('Content-Type: application/json');
    $action = $_GET['action'] ?? '';

    if ($action === 'list') {
        $courses  = $db->getAll('courses');
        usort($courses, fn($a,$b) => strcmp($a['title']??'', $b['title']??''));
        $designs  = $db->getAll('cert_designs');
        $designMap = [];
        foreach ($designs as $d) $designMap[$d['course_id']] = $d['id'];
        $rows = [];
        foreach ($courses as $c) {
            $rows[] = [
                'course_id'    => $c['id'],
                'course_title' => $c['title'] ?? 'Untitled',
                'has_design'   => isset($designMap[$c['id']]),
                'design_id'    => $designMap[$c['id']] ?? null,
            ];
        }
        echo json_encode(['success' => true, 'rows' => $rows]);
        exit;
    }

    $courseId = sanitize($_GET['course_id'] ?? '');
    if (empty($courseId)) {
        echo json_encode(['success' => false, 'message' => 'course_id required']);
        exit;
    }
    $designs = $db->where('cert_designs', 'course_id', $courseId);
    if (!empty($designs)) {
        $d = $designs[0];
        $decoded = json_decode($d['design_json'] ?? '{}', true);
        echo json_encode(['success' => true, 'design' => $decoded, 'id' => $d['id']]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No design found']);
    }
    exit;
}

/* ── DELETE ──────────────────────────────────────────────────────── */
if ($method === 'DELETE') {
    header('Content-Type: application/json');
    $raw   = file_get_contents('php://input');
    $input = json_decode($raw, true) ?: [];
    if (!verify_csrf($input)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    $courseId = sanitize($input['course_id'] ?? '');
    if (empty($courseId)) {
        echo json_encode(['success' => false, 'message' => 'course_id required']);
        exit;
    }
    $existing = $db->where('cert_designs', 'course_id', $courseId);
    if (!empty($existing)) {
        $db->delete('cert_designs', $existing[0]['id']);
        echo json_encode(['success' => true, 'message' => 'Design unassigned']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No design found for this course']);
    }
    exit;
}

/* ── POST ────────────────────────────────────────────────────────── */
if ($method === 'POST') {

    /* ---- image upload (multipart/form-data) ---- */
    if (!empty($_FILES['image'])) {
        header('Content-Type: application/json');
        $csrfFromPost = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfFromPost)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            exit;
        }
        $url = uploadFile($_FILES['image'], 'cert-uploads', [
            'image/jpeg','image/png','image/gif','image/webp','image/svg+xml'
        ]);
        if ($url) {
            echo json_encode(['success' => true, 'url' => $url]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Upload failed — use JPG/PNG/GIF/WebP/SVG under 10 MB']);
        }
        exit;
    }

    /* ---- save / unassign JSON ---- */
    header('Content-Type: application/json');
    $raw   = file_get_contents('php://input');
    $input = json_decode($raw, true) ?: $_POST;

    if (!verify_csrf($input)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }

    $action   = $input['action'] ?? 'save';
    $courseId = sanitize($input['course_id'] ?? '');

    if ($action === 'bulk_save') {
        $courseIds  = $input['course_ids'] ?? [];
        $designJson = $input['design_json'] ?? '';
        if (empty($courseIds) || empty($designJson)) {
            echo json_encode(['success' => false, 'message' => 'course_ids and design_json required']);
            exit;
        }
        if (is_array($designJson)) $designJson = json_encode($designJson);
        $savedCount  = 0;
        $failedCount = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($courseIds as $cid) {
            $cid = sanitize((string)$cid);
            if (empty($cid)) { $failedCount++; continue; }
            try {
                $existing = $db->where('cert_designs', 'course_id', $cid);
                if (!empty($existing)) {
                    $db->update('cert_designs', $existing[0]['id'], [
                        'design_json' => $designJson,
                        'updated_at'  => $now,
                    ]);
                } else {
                    $db->insert('cert_designs', [
                        'course_id'   => $cid,
                        'design_json' => $designJson,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                }
                $savedCount++;
            } catch (Exception $e) {
                $failedCount++;
            }
        }
        echo json_encode([
            'success'      => true,
            'saved_count'  => $savedCount,
            'failed_count' => $failedCount,
        ]);
        exit;
    }

    if ($action === 'unassign') {
        if (empty($courseId)) {
            echo json_encode(['success' => false, 'message' => 'course_id required']);
            exit;
        }
        $existing = $db->where('cert_designs', 'course_id', $courseId);
        if (!empty($existing)) {
            $db->delete('cert_designs', $existing[0]['id']);
            echo json_encode(['success' => true, 'message' => 'Design unassigned']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No design found']);
        }
        exit;
    }

    /* default: save */
    $designJson = $input['design_json'] ?? '';
    if (empty($courseId) || empty($designJson)) {
        echo json_encode(['success' => false, 'message' => 'course_id and design_json required']);
        exit;
    }
    if (is_array($designJson)) $designJson = json_encode($designJson);

    $existing = $db->where('cert_designs', 'course_id', $courseId);
    if (!empty($existing)) {
        $id = $existing[0]['id'];
        $db->update('cert_designs', $id, [
            'design_json' => $designJson,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        echo json_encode(['success' => true, 'message' => 'Design saved', 'id' => $id]);
    } else {
        $now = date('Y-m-d H:i:s');
        $inserted = $db->insert('cert_designs', [
            'course_id'   => $courseId,
            'design_json' => $designJson,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        echo json_encode(['success' => true, 'message' => 'Design created', 'id' => $inserted['id'] ?? '']);
    }
    exit;
}

http_response_code(405);
header('Content-Type: application/json');
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
