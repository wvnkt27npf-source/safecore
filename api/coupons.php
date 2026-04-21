<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

global $db, $auth;

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';

    if ($action === 'list') {
        if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        $items = $db->getAll('coupons');
        echo json_encode(['success' => true, 'data' => $items]);
        exit;
    }

    if ($action === 'validate') {
        $code = strtoupper(trim($_GET['code'] ?? ''));
        $courseId = trim($_GET['course_id'] ?? '');

        if (empty($code)) {
            echo json_encode(['success' => false, 'message' => 'Coupon code is required']);
            exit;
        }

        $coupons = $db->getAll('coupons');
        $coupon = null;
        foreach ($coupons as $c) {
            if (strtoupper($c['code']) === $code) {
                $coupon = $c;
                break;
            }
        }

        if (!$coupon) {
            echo json_encode(['success' => false, 'message' => 'Invalid coupon code']);
            exit;
        }

        if ($coupon['is_active'] !== 'true') {
            echo json_encode(['success' => false, 'message' => 'This coupon is no longer active']);
            exit;
        }

        $today = date('Y-m-d');
        if (!empty($coupon['valid_from']) && $today < $coupon['valid_from']) {
            echo json_encode(['success' => false, 'message' => 'This coupon is not yet valid']);
            exit;
        }
        if (!empty($coupon['valid_until']) && $today > $coupon['valid_until']) {
            echo json_encode(['success' => false, 'message' => 'This coupon has expired']);
            exit;
        }

        $maxUses = intval($coupon['max_uses']);
        $usedCount = intval($coupon['used_count']);
        if ($maxUses > 0 && $usedCount >= $maxUses) {
            echo json_encode(['success' => false, 'message' => 'This coupon has reached its usage limit']);
            exit;
        }

        if ($coupon['applies_to'] === 'specific' && !empty($courseId)) {
            $allowedCourses = array_map('trim', explode('|', $coupon['course_ids']));
            if (!in_array($courseId, $allowedCourses)) {
                echo json_encode(['success' => false, 'message' => 'This coupon does not apply to this course']);
                exit;
            }
        }

        $minAmount = floatval($coupon['min_amount'] ?? 0);
        if ($minAmount > 0 && !empty($courseId)) {
            $courseForMin = $db->getById('courses', $courseId);
            if ($courseForMin && floatval($courseForMin['fees']) < $minAmount) {
                echo json_encode(['success' => false, 'message' => 'Minimum order amount for this coupon is ₹' . number_format($minAmount, 0)]);
                exit;
            }
        }

        $discountInfo = [
            'coupon_id' => $coupon['id'],
            'code' => $coupon['code'],
            'discount_type' => $coupon['discount_type'],
            'discount_value' => floatval($coupon['discount_value']),
            'description' => $coupon['description'],
        ];

        if (!empty($courseId)) {
            $course = $db->getById('courses', $courseId);
            if ($course) {
                $fees = floatval($course['fees']);
                if ($coupon['discount_type'] === 'percentage') {
                    $discountAmount = round($fees * floatval($coupon['discount_value']) / 100, 2);
                } else {
                    $discountAmount = min(floatval($coupon['discount_value']), $fees);
                }
                $discountInfo['original_price'] = $fees;
                $discountInfo['discount_amount'] = $discountAmount;
                $discountInfo['final_price'] = $fees - $discountAmount;
            }
        }

        echo json_encode(['success' => true, 'data' => $discountInfo]);
        exit;
    }

    if ($action === 'usage') {
        if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        $couponId = trim($_GET['coupon_id'] ?? '');
        if (empty($couponId)) {
            echo json_encode(['success' => false, 'message' => 'Coupon ID required']);
            exit;
        }
        $usage = $db->where('coupon_usage', 'coupon_id', $couponId);
        echo json_encode(['success' => true, 'data' => $usage]);
        exit;
    }
}

if ($method === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'multipart/form-data') !== false) {
        $input = $_POST;
    } else {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    }

    $action = $input['action'] ?? '';

    if ($action === 'apply') {
        if (!$auth->isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'You must be logged in to apply a coupon']);
            exit;
        }

        if (!verify_csrf($input)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            exit;
        }

        $code = strtoupper(trim($input['code'] ?? ''));
        $courseId = trim($input['course_id'] ?? '');

        if (empty($code) || empty($courseId)) {
            echo json_encode(['success' => false, 'message' => 'Coupon code and course ID are required']);
            exit;
        }

        $coupons = $db->getAll('coupons');
        $coupon = null;
        foreach ($coupons as $c) {
            if (strtoupper($c['code']) === $code) {
                $coupon = $c;
                break;
            }
        }

        if (!$coupon) {
            echo json_encode(['success' => false, 'message' => 'Invalid coupon code']);
            exit;
        }

        if ($coupon['is_active'] !== 'true') {
            echo json_encode(['success' => false, 'message' => 'This coupon is no longer active']);
            exit;
        }

        $today = date('Y-m-d');
        if (!empty($coupon['valid_from']) && $today < $coupon['valid_from']) {
            echo json_encode(['success' => false, 'message' => 'This coupon is not yet valid']);
            exit;
        }
        if (!empty($coupon['valid_until']) && $today > $coupon['valid_until']) {
            echo json_encode(['success' => false, 'message' => 'This coupon has expired']);
            exit;
        }

        $maxUses = intval($coupon['max_uses']);
        $usedCount = intval($coupon['used_count']);
        if ($maxUses > 0 && $usedCount >= $maxUses) {
            echo json_encode(['success' => false, 'message' => 'This coupon has reached its usage limit']);
            exit;
        }

        if ($coupon['applies_to'] === 'specific') {
            $allowedCourses = array_map('trim', explode('|', $coupon['course_ids']));
            if (!in_array($courseId, $allowedCourses)) {
                echo json_encode(['success' => false, 'message' => 'This coupon does not apply to this course']);
                exit;
            }
        }

        $course = $db->getById('courses', $courseId);
        if (!$course) {
            echo json_encode(['success' => false, 'message' => 'Course not found']);
            exit;
        }

        $fees = floatval($course['fees']);

        $minAmount = floatval($coupon['min_amount'] ?? 0);
        if ($minAmount > 0 && $fees < $minAmount) {
            echo json_encode(['success' => false, 'message' => 'Minimum order amount for this coupon is ₹' . number_format($minAmount, 0)]);
            exit;
        }
        if ($coupon['discount_type'] === 'percentage') {
            $discountAmount = round($fees * floatval($coupon['discount_value']) / 100, 2);
        } else {
            $discountAmount = min(floatval($coupon['discount_value']), $fees);
        }

        $userId = $auth->user()['id'];

        $db->insert('coupon_usage', [
            'coupon_id' => $coupon['id'],
            'user_id' => $userId,
            'course_id' => $courseId,
            'discount_amount' => $discountAmount,
            'used_at' => date('Y-m-d H:i:s'),
        ]);

        $newUsedCount = intval($coupon['used_count']) + 1;
        $db->update('coupons', $coupon['id'], ['used_count' => $newUsedCount]);
        ActivityLog::log('coupon_used', 'Coupon "' . $code . '" applied for course ' . ($course['title'] ?? $courseId) . ' (discount: ₹' . number_format($discountAmount, 2) . ')', 'coupon', $coupon['id'] ?? '');

        echo json_encode([
            'success' => true,
            'message' => 'Coupon applied successfully',
            'data' => [
                'discount_amount' => $discountAmount,
                'final_price' => $fees - $discountAmount,
            ],
        ]);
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

    try {
        switch ($action) {
            case 'add':
                $code = strtoupper(trim($input['code'] ?? ''));
                $description = trim($input['description'] ?? '');
                if (empty($code)) {
                    echo json_encode(['success' => false, 'message' => 'Coupon code is required']);
                    exit;
                }

                $existing = $db->getAll('coupons');
                foreach ($existing as $c) {
                    if (strtoupper($c['code']) === $code) {
                        echo json_encode(['success' => false, 'message' => 'A coupon with this code already exists']);
                        exit;
                    }
                }

                $result = $db->insert('coupons', [
                    'code' => sanitize($code),
                    'description' => sanitize($description),
                    'discount_type' => sanitize($input['discount_type'] ?? 'percentage'),
                    'discount_value' => floatval($input['discount_value'] ?? 0),
                    'applies_to' => sanitize($input['applies_to'] ?? 'all'),
                    'course_ids' => sanitize($input['course_ids'] ?? ''),
                    'min_amount' => floatval($input['min_amount'] ?? 0),
                    'max_uses' => intval($input['max_uses'] ?? 0),
                    'used_count' => 0,
                    'is_active' => sanitize($input['is_active'] ?? 'true'),
                    'valid_from' => sanitize($input['valid_from'] ?? ''),
                    'valid_until' => sanitize($input['valid_until'] ?? ''),
                ]);
                if ($result) { ActivityLog::log('coupon_created', 'Coupon created: ' . $code . ' (' . ($input['discount_value'] ?? '') . '% off)', 'coupon', $result['id'] ?? ''); }
                echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Coupon added successfully' : 'Failed to add coupon']);
                break;

            case 'edit':
                $id = sanitize($input['id'] ?? '');
                if (empty($id)) {
                    echo json_encode(['success' => false, 'message' => 'ID required']);
                    exit;
                }

                $code = strtoupper(trim($input['code'] ?? ''));
                if (empty($code)) {
                    echo json_encode(['success' => false, 'message' => 'Coupon code is required']);
                    exit;
                }

                $existing = $db->getAll('coupons');
                foreach ($existing as $c) {
                    if (strtoupper($c['code']) === $code && $c['id'] !== $id) {
                        echo json_encode(['success' => false, 'message' => 'A coupon with this code already exists']);
                        exit;
                    }
                }

                $updateData = [
                    'code' => sanitize($code),
                    'description' => sanitize(trim($input['description'] ?? '')),
                    'discount_type' => sanitize($input['discount_type'] ?? 'percentage'),
                    'discount_value' => floatval($input['discount_value'] ?? 0),
                    'applies_to' => sanitize($input['applies_to'] ?? 'all'),
                    'course_ids' => sanitize($input['course_ids'] ?? ''),
                    'min_amount' => floatval($input['min_amount'] ?? 0),
                    'max_uses' => intval($input['max_uses'] ?? 0),
                    'is_active' => sanitize($input['is_active'] ?? 'true'),
                    'valid_from' => sanitize($input['valid_from'] ?? ''),
                    'valid_until' => sanitize($input['valid_until'] ?? ''),
                ];

                $result = $db->update('coupons', $id, $updateData);
                echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Coupon updated successfully' : 'Failed to update coupon']);
                break;

            case 'delete':
                $id = sanitize($input['id'] ?? '');
                if (empty($id)) {
                    echo json_encode(['success' => false, 'message' => 'ID required']);
                    exit;
                }
                $result = $db->delete('coupons', $id);
                echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Coupon deleted successfully' : 'Failed to delete coupon']);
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
