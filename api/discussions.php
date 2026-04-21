<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if (!$auth->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$userId = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'student';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';
    $courseId = $_GET['course_id'] ?? '';

    if ($action === 'list' && $courseId) {
        $allDiscussions = $db->where('discussions', 'course_id', $courseId);
        $allDiscussions = $db->orderBy($allDiscussions, 'created_at', 'desc');

        $topLevel = [];
        $replies = [];
        foreach ($allDiscussions as $d) {
            if (empty($d['parent_id'])) {
                $topLevel[] = $d;
            } else {
                $replies[$d['parent_id']][] = $d;
            }
        }

        $profilesCache = [];
        $result = [];
        foreach ($topLevel as $q) {
            $qUserId = $q['user_id'];
            if (!isset($profilesCache[$qUserId])) {
                $profiles = $db->where('profiles', 'user_id', $qUserId);
                $profilesCache[$qUserId] = !empty($profiles) ? $profiles[0] : null;
            }
            $profile = $profilesCache[$qUserId];
            $roles = $db->where('user_roles', 'user_id', $qUserId);
            $userRole = !empty($roles) ? $roles[0]['role'] : 'student';

            $qReplies = [];
            if (isset($replies[$q['id']])) {
                $sortedReplies = $db->orderBy($replies[$q['id']], 'created_at', 'asc');
                foreach ($sortedReplies as $r) {
                    $rUserId = $r['user_id'];
                    if (!isset($profilesCache[$rUserId])) {
                        $profiles = $db->where('profiles', 'user_id', $rUserId);
                        $profilesCache[$rUserId] = !empty($profiles) ? $profiles[0] : null;
                    }
                    $rProfile = $profilesCache[$rUserId];
                    $rRoles = $db->where('user_roles', 'user_id', $rUserId);
                    $rUserRole = !empty($rRoles) ? $rRoles[0]['role'] : 'student';

                    $rUpvotedBy = array_filter(explode('|', $r['upvoted_by'] ?? ''));
                    $qReplies[] = [
                        'id' => $r['id'],
                        'content' => $r['content'],
                        'user_name' => $rProfile['name'] ?? 'Unknown',
                        'avatar_url' => $rProfile['avatar_url'] ?? '',
                        'user_role' => $rUserRole,
                        'upvotes' => (int)($r['upvotes'] ?? 0),
                        'has_upvoted' => in_array($userId, $rUpvotedBy),
                        'is_own' => $rUserId === $userId,
                        'created_at' => $r['created_at'] ?? '',
                    ];
                }
            }

            $qUpvotedBy = array_filter(explode('|', $q['upvoted_by'] ?? ''));
            $result[] = [
                'id' => $q['id'],
                'content' => $q['content'],
                'user_name' => $profile['name'] ?? 'Unknown',
                'avatar_url' => $profile['avatar_url'] ?? '',
                'user_role' => $userRole,
                'upvotes' => (int)($q['upvotes'] ?? 0),
                'has_upvoted' => in_array($userId, $qUpvotedBy),
                'is_own' => $qUserId === $userId,
                'created_at' => $q['created_at'] ?? '',
                'replies' => $qReplies,
            ];
        }

        echo json_encode(['success' => true, 'data' => $result]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

if ($method === 'POST') {
    if (!verify_csrf($input)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }

    $action = $input['action'] ?? '';

    if ($action === 'post') {
        $courseId = $input['course_id'] ?? '';
        $content = trim($input['content'] ?? '');
        $parentId = $input['parent_id'] ?? '';

        if (empty($courseId) || empty($content)) {
            echo json_encode(['success' => false, 'message' => 'Course ID and content are required']);
            exit;
        }

        if (mb_strlen($content) > 2000) {
            echo json_encode(['success' => false, 'message' => 'Content is too long (max 2000 characters)']);
            exit;
        }

        $discussion = $db->insert('discussions', [
            'course_id' => $courseId,
            'user_id' => $userId,
            'parent_id' => $parentId,
            'content' => $content,
            'upvotes' => '0',
            'upvoted_by' => '',
        ]);

        if ($discussion) {
            echo json_encode(['success' => true, 'message' => 'Posted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to post']);
        }
        exit;
    }

    if ($action === 'upvote') {
        $discussionId = $input['discussion_id'] ?? '';
        if (empty($discussionId)) {
            echo json_encode(['success' => false, 'message' => 'Discussion ID required']);
            exit;
        }

        $discussion = $db->getById('discussions', $discussionId);
        if (!$discussion) {
            echo json_encode(['success' => false, 'message' => 'Discussion not found']);
            exit;
        }

        $upvotedBy = array_filter(explode('|', $discussion['upvoted_by'] ?? ''));

        if (in_array($userId, $upvotedBy)) {
            $upvotedBy = array_values(array_diff($upvotedBy, [$userId]));
            $newUpvotes = max(0, (int)($discussion['upvotes'] ?? 0) - 1);
            $db->update('discussions', $discussionId, [
                'upvotes' => (string)$newUpvotes,
                'upvoted_by' => implode('|', $upvotedBy),
            ]);
            echo json_encode(['success' => true, 'message' => 'Upvote removed', 'upvotes' => $newUpvotes, 'has_upvoted' => false]);
        } else {
            $upvotedBy[] = $userId;
            $newUpvotes = (int)($discussion['upvotes'] ?? 0) + 1;
            $db->update('discussions', $discussionId, [
                'upvotes' => (string)$newUpvotes,
                'upvoted_by' => implode('|', $upvotedBy),
            ]);
            echo json_encode(['success' => true, 'message' => 'Upvoted', 'upvotes' => $newUpvotes, 'has_upvoted' => true]);
        }
        exit;
    }

    if ($action === 'delete') {
        $discussionId = $input['discussion_id'] ?? '';
        if (empty($discussionId)) {
            echo json_encode(['success' => false, 'message' => 'Discussion ID required']);
            exit;
        }

        $discussion = $db->getById('discussions', $discussionId);
        if (!$discussion) {
            echo json_encode(['success' => false, 'message' => 'Discussion not found']);
            exit;
        }

        if ($discussion['user_id'] !== $userId && $role !== 'admin' && $role !== 'instructor') {
            echo json_encode(['success' => false, 'message' => 'Not authorized']);
            exit;
        }

        if (empty($discussion['parent_id'])) {
            $replies = $db->where('discussions', 'parent_id', $discussionId);
            foreach ($replies as $reply) {
                $db->delete('discussions', $reply['id']);
            }
        }

        $db->delete('discussions', $discussionId);
        echo json_encode(['success' => true, 'message' => 'Deleted successfully']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Method not allowed']);
