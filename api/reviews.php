<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($method === 'GET' && $action === 'get_course_reviews') {
    $courseId = $_GET['course_id'] ?? '';
    if (empty($courseId)) {
        echo json_encode(['success' => false, 'message' => 'Course ID required']);
        exit;
    }
    $reviews = $db->where('reviews', 'course_id', $courseId);
    $reviews = array_filter($reviews, fn($r) => ($r['status'] ?? 'approved') === 'approved');
    $reviews = array_values($reviews);

    $profiles = $db->getAll('profiles');
    $profileMap = [];
    foreach ($profiles as $p) {
        $profileMap[$p['user_id'] ?? ''] = $p;
    }

    $output = [];
    foreach ($reviews as $r) {
        $profile = $profileMap[$r['user_id'] ?? ''] ?? [];
        $output[] = [
            'id' => $r['id'],
            'rating' => (int)($r['rating'] ?? 0),
            'review_text' => $r['review_text'] ?? '',
            'user_name' => $profile['name'] ?? 'Student',
            'avatar_url' => $profile['avatar_url'] ?? '',
            'created_at' => $r['created_at'] ?? '',
        ];
    }

    echo json_encode(['success' => true, 'data' => $output]);
    exit;
}

if ($method === 'GET' && $action === 'average') {
    $courseId = $_GET['course_id'] ?? '';
    if (empty($courseId)) {
        echo json_encode(['success' => false, 'message' => 'Course ID required']);
        exit;
    }
    $reviews = $db->where('reviews', 'course_id', $courseId);
    $reviews = array_filter($reviews, fn($r) => ($r['status'] ?? 'approved') === 'approved');
    $reviews = array_values($reviews);
    $count = count($reviews);
    $avg = 0;
    if ($count > 0) {
        $sum = array_sum(array_map(fn($r) => (int)($r['rating'] ?? 0), $reviews));
        $avg = round($sum / $count, 1);
    }
    echo json_encode(['success' => true, 'data' => ['average' => $avg, 'count' => $count]]);
    exit;
}

if ($method === 'GET' && $action === 'check') {
    if (!$auth->isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        exit;
    }
    $courseId = $_GET['course_id'] ?? '';
    $userId = $_SESSION['user_id'];
    $reviews = $db->where('reviews', 'course_id', $courseId);
    $existing = array_filter($reviews, fn($r) => ($r['user_id'] ?? '') === $userId);
    if (!empty($existing)) {
        $review = array_values($existing)[0];
        echo json_encode(['success' => true, 'has_review' => true, 'data' => $review]);
    } else {
        echo json_encode(['success' => true, 'has_review' => false]);
    }
    exit;
}

if ($method === 'GET' && $action === 'list_all') {
    if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    $reviews = $db->getAll('reviews');
    $profiles = $db->getAll('profiles');
    $courses = $db->getAll('courses');
    $profileMap = [];
    foreach ($profiles as $p) {
        $profileMap[$p['user_id'] ?? ''] = $p['name'] ?? '';
    }
    $courseMap = [];
    foreach ($courses as $c) {
        $courseMap[$c['id'] ?? ''] = $c['title'] ?? '';
    }
    $output = [];
    foreach ($reviews as $r) {
        $r['user_name'] = $profileMap[$r['user_id'] ?? ''] ?? 'Unknown';
        $r['course_title'] = $courseMap[$r['course_id'] ?? ''] ?? 'Unknown';
        $output[] = $r;
    }
    echo json_encode(['success' => true, 'data' => $output]);
    exit;
}

if ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $input = json_decode($rawInput, true) ?? $_POST;
    $action = $input['action'] ?? '';

    if (!verify_csrf($input)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }

    if ($action === 'submit') {
        if (!$auth->isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Please log in to submit a review']);
            exit;
        }
        $userId = $_SESSION['user_id'];
        $courseId = $input['course_id'] ?? '';
        $rating = (int)($input['rating'] ?? 0);
        $reviewText = trim($input['review_text'] ?? '');

        if (empty($courseId) || $rating < 1 || $rating > 5) {
            echo json_encode(['success' => false, 'message' => 'Valid course ID and rating (1-5) required']);
            exit;
        }

        $enrollments = $db->where('enrollments', 'user_id', $userId);
        $isEnrolled = false;
        foreach ($enrollments as $e) {
            if (($e['course_id'] ?? '') === $courseId) {
                $isEnrolled = true;
                break;
            }
        }
        if (!$isEnrolled) {
            echo json_encode(['success' => false, 'message' => 'You must be enrolled in this course to review it']);
            exit;
        }

        $existingReviews = $db->where('reviews', 'course_id', $courseId);
        $existing = array_filter($existingReviews, fn($r) => ($r['user_id'] ?? '') === $userId);
        if (!empty($existing)) {
            $existingReview = array_values($existing)[0];
            $db->update('reviews', $existingReview['id'], [
                'rating' => (string)$rating,
                'review_text' => $reviewText,
                'status' => 'approved',
            ]);
            echo json_encode(['success' => true, 'message' => 'Review updated successfully']);
            exit;
        }

        $db->insert('reviews', [
            'course_id' => $courseId,
            'user_id' => $userId,
            'rating' => (string)$rating,
            'review_text' => $reviewText,
            'status' => 'approved',
        ]);

        echo json_encode(['success' => true, 'message' => 'Review submitted successfully']);
        exit;
    }

    if ($action === 'moderate') {
        if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        $reviewId = $input['id'] ?? '';
        $status = $input['status'] ?? '';
        if (empty($reviewId) || !in_array($status, ['approved', 'rejected'])) {
            echo json_encode(['success' => false, 'message' => 'Valid review ID and status required']);
            exit;
        }
        $result = $db->update('reviews', $reviewId, ['status' => $status]);
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Review ' . $status]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Review not found']);
        }
        exit;
    }

    if ($action === 'delete') {
        if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        $reviewId = $input['id'] ?? '';
        if (empty($reviewId)) {
            echo json_encode(['success' => false, 'message' => 'Review ID required']);
            exit;
        }
        $result = $db->delete('reviews', $reviewId);
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Review deleted']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Review not found']);
        }
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
