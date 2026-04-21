<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

$user = $auth->getCurrentUser();
if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$input = [];
if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true) ?? [];
} elseif ($method === 'GET') {
    $input = $_GET;
}

$action = $input['action'] ?? '';
$roomId = $input['room_id'] ?? '';
$meetingsDir = BASE_PATH . '/data/meetings';

if (!is_dir($meetingsDir)) {
    if (!@mkdir($meetingsDir, 0755, true)) {
        echo json_encode(['success' => false, 'message' => 'Cannot create meetings directory']);
        exit;
    }
}

function checkMeetingAccess($db, $user, $roomId) {
    $roles = $db->where('user_roles', 'user_id', $user['user_id']);
    $userRole = $roles[0]['role'] ?? 'student';
    if ($userRole === 'admin') return true;
    $allClasses = $db->getAll('live_classes');
    $classInfo = null;
    foreach ($allClasses as $c) {
        if (($c['room_id'] ?? '') === $roomId) { $classInfo = $c; break; }
    }
    if (!$classInfo) return false;
    if ($userRole === 'instructor') {
        return ($classInfo['instructor_id'] ?? '') === $user['user_id'];
    }
    $enrollments = $db->where('enrollments', 'user_id', $user['user_id']);
    $enrolledCourseIds = array_column($enrollments, 'course_id');
    return in_array($classInfo['course_id'] ?? '', $enrolledCourseIds);
}

if (!empty($roomId) && !checkMeetingAccess($db, $user, $roomId)) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

function getRoomFile($meetingsDir, $roomId) {
    return $meetingsDir . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '', $roomId) . '.json';
}

function loadRoomLocked($file, &$fp) {
    if (!file_exists($file)) {
        $fp = null;
        return null;
    }
    $fp = fopen($file, 'r+');
    if (!$fp) return null;
    flock($fp, LOCK_EX);
    $contents = stream_get_contents($fp);
    $data = json_decode($contents, true);
    if (!is_array($data)) {
        $data = null;
    }
    return $data;
}

function saveRoomLocked($file, $data, &$fp) {
    if ($fp) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
        $fp = null;
    } else {
        file_put_contents($file, json_encode($data), LOCK_EX);
    }
}

function unlockFile(&$fp) {
    if ($fp) {
        flock($fp, LOCK_UN);
        fclose($fp);
        $fp = null;
    }
}

switch ($action) {
    case 'join':
        if (empty($roomId)) {
            echo json_encode(['success' => false, 'message' => 'Room ID required']);
            exit;
        }

        $file = getRoomFile($meetingsDir, $roomId);
        $fp = null;
        $room = loadRoomLocked($file, $fp);

        if (!$room) {
            if ($fp) unlockFile($fp);
            $room = [
                'room_id' => $roomId,
                'created_at' => date('Y-m-d H:i:s'),
                'participants' => [],
                'chat' => [],
                'next_chat_id' => 1,
                'mute_all_ts' => 0,
                'ended' => false,
                'whiteboard' => '',
            ];
        }

        if (!isset($room['next_chat_id'])) $room['next_chat_id'] = count($room['chat'] ?? []) + 1;
        if (!isset($room['mute_all_ts'])) $room['mute_all_ts'] = 0;
        if (!isset($room['ended'])) $room['ended'] = false;
        if (!isset($room['whiteboard'])) $room['whiteboard'] = '';

        if (!empty($room['ended'])) {
            if ($fp) unlockFile($fp);
            echo json_encode(['success' => false, 'message' => 'This meeting has ended', 'ended' => true]);
            exit;
        }

        $peerId = $input['peer_id'] ?? '';
        $userName = $user['name'] ?? 'Unknown';
        $userRole = '';
        $roles = $db->where('user_roles', 'user_id', $user['user_id']);
        $userRole = $roles[0]['role'] ?? 'student';

        $room['participants'] = array_filter($room['participants'], function($p) {
            return (time() - ($p['last_seen'] ?? 0)) < 30;
        });
        $room['participants'] = array_values($room['participants']);

        if ($userRole === 'student') {
            $instructorPresent = false;
            foreach ($room['participants'] as $p) {
                if (($p['role'] === 'instructor' || $p['role'] === 'admin') && (time() - ($p['last_seen'] ?? 0)) < 30) {
                    $instructorPresent = true;
                    break;
                }
            }
            if (!$instructorPresent) {
                if ($fp) unlockFile($fp);
                else saveRoomLocked($file, $room, $fp);
                echo json_encode(['success' => false, 'message' => 'Waiting for instructor to start the meeting...', 'waiting' => true]);
                exit;
            }
        }

        $found = false;
        foreach ($room['participants'] as &$p) {
            if ($p['user_id'] === $user['user_id']) {
                $p['peer_id'] = $peerId;
                $p['last_seen'] = time();
                $p['is_active'] = true;
                $found = true;
                break;
            }
        }
        unset($p);

        if (!$found) {
            $room['participants'][] = [
                'user_id' => $user['user_id'],
                'peer_id' => $peerId,
                'name' => $userName,
                'role' => $userRole,
                'avatar_url' => $user['avatar_url'] ?? '',
                'joined_at' => date('Y-m-d H:i:s'),
                'last_seen' => time(),
                'is_active' => true,
                'is_muted' => false,
                'is_video_off' => false,
                'is_screen_sharing' => false,
                'hand_raised' => false,
            ];
        }

        saveRoomLocked($file, $room, $fp);

        echo json_encode([
            'success' => true,
            'participants' => $room['participants'],
            'chat' => array_slice($room['chat'] ?? [], -50),
            'mute_all_ts' => $room['mute_all_ts'] ?? 0,
            'force_muted' => $room['force_muted'] ?? false,
            'ended' => $room['ended'] ?? false,
            'whiteboard' => $room['whiteboard'] ?? '',
        ]);
        break;

    case 'heartbeat':
        if (empty($roomId)) {
            echo json_encode(['success' => false, 'message' => 'Room ID required']);
            exit;
        }

        $file = getRoomFile($meetingsDir, $roomId);
        $fp = null;
        $room = loadRoomLocked($file, $fp);
        if (!$room) {
            if ($fp) unlockFile($fp);
            echo json_encode(['success' => false, 'message' => 'Room not found']);
            exit;
        }

        $peerId = $input['peer_id'] ?? '';
        $isMuted = $input['is_muted'] ?? false;
        $isVideoOff = $input['is_video_off'] ?? false;
        $isScreenSharing = $input['is_screen_sharing'] ?? false;
        $handRaised = $input['hand_raised'] ?? false;

        foreach ($room['participants'] as &$p) {
            if ($p['user_id'] === $user['user_id']) {
                $p['peer_id'] = $peerId;
                $p['last_seen'] = time();
                $p['is_active'] = true;
                $p['is_muted'] = $isMuted;
                $p['is_video_off'] = $isVideoOff;
                $p['is_screen_sharing'] = $isScreenSharing;
                $p['hand_raised'] = $handRaised;
                break;
            }
        }
        unset($p);

        $room['participants'] = array_filter($room['participants'], function($p) {
            return (time() - ($p['last_seen'] ?? 0)) < 30;
        });
        $room['participants'] = array_values($room['participants']);

        $lastChatId = intval($input['last_chat_id'] ?? 0);
        $newChats = [];
        foreach (($room['chat'] ?? []) as $c) {
            if (($c['id'] ?? 0) > $lastChatId) {
                $newChats[] = $c;
            }
        }

        saveRoomLocked($file, $room, $fp);

        echo json_encode([
            'success' => true,
            'participants' => $room['participants'],
            'new_chats' => $newChats,
            'mute_all_ts' => $room['mute_all_ts'] ?? 0,
            'force_muted' => $room['force_muted'] ?? false,
            'ended' => $room['ended'] ?? false,
            'whiteboard' => $room['whiteboard'] ?? '',
        ]);
        break;

    case 'chat':
        if (empty($roomId)) {
            echo json_encode(['success' => false, 'message' => 'Room ID required']);
            exit;
        }

        $file = getRoomFile($meetingsDir, $roomId);
        $fp = null;
        $room = loadRoomLocked($file, $fp);
        if (!$room) {
            if ($fp) unlockFile($fp);
            echo json_encode(['success' => false, 'message' => 'Room not found']);
            exit;
        }

        $message = trim($input['message'] ?? '');
        if (empty($message)) {
            unlockFile($fp);
            echo json_encode(['success' => false, 'message' => 'Message required']);
            exit;
        }

        if (mb_strlen($message) > 1000) {
            $message = mb_substr($message, 0, 1000);
        }

        $lastChatTimes = $room['_chat_rate'] ?? [];
        $uid = $user['user_id'];
        $now = microtime(true);
        if (isset($lastChatTimes[$uid]) && ($now - $lastChatTimes[$uid]) < 0.5) {
            unlockFile($fp);
            echo json_encode(['success' => false, 'message' => 'Please wait before sending another message']);
            exit;
        }
        $lastChatTimes[$uid] = $now;
        $room['_chat_rate'] = $lastChatTimes;

        if (!isset($room['chat'])) $room['chat'] = [];
        if (!isset($room['next_chat_id'])) $room['next_chat_id'] = count($room['chat']) + 1;

        $chatId = $room['next_chat_id'];
        $room['next_chat_id'] = $chatId + 1;

        $room['chat'][] = [
            'id' => $chatId,
            'user_id' => $user['user_id'],
            'name' => $user['name'] ?? 'Unknown',
            'message' => htmlspecialchars($message, ENT_QUOTES, 'UTF-8'),
            'time' => date('H:i'),
        ];

        if (count($room['chat']) > 200) {
            $room['chat'] = array_slice($room['chat'], -100);
        }

        saveRoomLocked($file, $room, $fp);
        echo json_encode(['success' => true, 'chat_id' => $chatId]);
        break;

    case 'mute-all':
        if (empty($roomId)) {
            echo json_encode(['success' => false, 'message' => 'Room ID required']);
            exit;
        }

        $roles = $db->where('user_roles', 'user_id', $user['user_id']);
        $userRole = $roles[0]['role'] ?? 'student';
        if ($userRole !== 'instructor' && $userRole !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Only instructors can mute all']);
            exit;
        }

        $file = getRoomFile($meetingsDir, $roomId);
        $fp = null;
        $room = loadRoomLocked($file, $fp);
        if (!$room) {
            if ($fp) unlockFile($fp);
            echo json_encode(['success' => false, 'message' => 'Room not found']);
            exit;
        }

        $room['mute_all_ts'] = time();
        $room['force_muted'] = true;

        saveRoomLocked($file, $room, $fp);
        echo json_encode(['success' => true, 'message' => 'All participants muted']);
        break;

    case 'unmute-all':
        if (empty($roomId)) {
            echo json_encode(['success' => false, 'message' => 'Room ID required']);
            exit;
        }

        $roles = $db->where('user_roles', 'user_id', $user['user_id']);
        $userRole = $roles[0]['role'] ?? 'student';
        if ($userRole !== 'instructor' && $userRole !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Only instructors can unmute all']);
            exit;
        }

        $file = getRoomFile($meetingsDir, $roomId);
        $fp = null;
        $room = loadRoomLocked($file, $fp);
        if (!$room) {
            if ($fp) unlockFile($fp);
            echo json_encode(['success' => false, 'message' => 'Room not found']);
            exit;
        }

        $room['force_muted'] = false;

        saveRoomLocked($file, $room, $fp);
        echo json_encode(['success' => true, 'message' => 'All participants unmuted']);
        break;

    case 'end-meeting':
        if (empty($roomId)) {
            echo json_encode(['success' => false, 'message' => 'Room ID required']);
            exit;
        }

        $roles = $db->where('user_roles', 'user_id', $user['user_id']);
        $userRole = $roles[0]['role'] ?? 'student';
        if ($userRole !== 'instructor' && $userRole !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Only instructors can end meetings']);
            exit;
        }

        $file = getRoomFile($meetingsDir, $roomId);
        $fp = null;
        $room = loadRoomLocked($file, $fp);
        if (!$room) {
            if ($fp) unlockFile($fp);
            echo json_encode(['success' => false, 'message' => 'Room not found']);
            exit;
        }

        $room['ended'] = true;
        $room['ended_at'] = date('Y-m-d H:i:s');

        saveRoomLocked($file, $room, $fp);
        echo json_encode(['success' => true, 'message' => 'Meeting ended for all']);
        break;

    case 'whiteboard':
        if (empty($roomId)) {
            echo json_encode(['success' => false, 'message' => 'Room ID required']);
            exit;
        }

        $roles = $db->where('user_roles', 'user_id', $user['user_id']);
        $userRole = $roles[0]['role'] ?? 'student';

        $file = getRoomFile($meetingsDir, $roomId);
        $fp = null;
        $room = loadRoomLocked($file, $fp);
        if (!$room) {
            if ($fp) unlockFile($fp);
            echo json_encode(['success' => false, 'message' => 'Room not found']);
            exit;
        }

        if ($method === 'POST' && ($userRole === 'instructor' || $userRole === 'admin')) {
            $wbData = $input['data'] ?? '';
            if (strlen($wbData) > 2000000) {
                unlockFile($fp);
                echo json_encode(['success' => false, 'message' => 'Whiteboard data too large']);
                exit;
            }
            $room['whiteboard'] = $wbData;
            saveRoomLocked($file, $room, $fp);
            echo json_encode(['success' => true]);
        } else {
            unlockFile($fp);
            echo json_encode(['success' => true, 'whiteboard' => $room['whiteboard'] ?? '']);
        }
        break;

    case 'leave':
        if (empty($roomId)) {
            echo json_encode(['success' => false, 'message' => 'Room ID required']);
            exit;
        }

        $file = getRoomFile($meetingsDir, $roomId);
        $fp = null;
        $room = loadRoomLocked($file, $fp);
        if (!$room) {
            if ($fp) unlockFile($fp);
            echo json_encode(['success' => true]);
            exit;
        }

        $room['participants'] = array_filter($room['participants'], function($p) use ($user) {
            return $p['user_id'] !== $user['user_id'];
        });
        $room['participants'] = array_values($room['participants']);

        if (empty($room['participants'])) {
            unlockFile($fp);
            @unlink($file);
        } else {
            saveRoomLocked($file, $room, $fp);
        }

        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
