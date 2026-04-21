<?php
global $auth, $db, $analytics;

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'track-event') {
    if (!$auth->isLoggedIn()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    if (!verify_csrf($input)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $eventType = sanitize($input['event_type'] ?? '');
    $metadata = $input['metadata'] ?? [];
    if (!empty($eventType) && isset($analytics)) {
        $analytics->trackEvent($eventType, $_SESSION['user_id'] ?? '', is_array($metadata) ? $metadata : []);
    }
    echo json_encode(['success' => true]);
    exit;
}

if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$to = $_GET['to'] ?? date('Y-m-d');

switch ($action) {
    case 'overview':
        echo json_encode(['success' => true, 'data' => $analytics->getOverview($from, $to)]);
        break;

    case 'traffic_chart':
        echo json_encode(['success' => true, 'data' => $analytics->getTrafficChart($from, $to)]);
        break;

    case 'sources':
        echo json_encode(['success' => true, 'data' => $analytics->getTrafficSources($from, $to)]);
        break;

    case 'pages':
        $limit = (int)($_GET['limit'] ?? 20);
        echo json_encode(['success' => true, 'data' => $analytics->getPopularPages($from, $to, $limit)]);
        break;

    case 'devices':
        echo json_encode(['success' => true, 'data' => $analytics->getDeviceStats($from, $to)]);
        break;

    case 'events':
        $type = $_GET['type'] ?? '';
        echo json_encode(['success' => true, 'data' => $analytics->getEvents($from, $to, $type)]);
        break;

    case 'recent_events':
        $limit = (int)($_GET['limit'] ?? 20);
        echo json_encode(['success' => true, 'data' => $analytics->getRecentEvents($limit)]);
        break;

    case 'active_users':
        echo json_encode(['success' => true, 'data' => ['count' => $analytics->getActiveUsers()]]);
        break;

    case 'funnel':
        echo json_encode(['success' => true, 'data' => $analytics->getConversionFunnel($from, $to)]);
        break;

    case 'revenue':
        $group = $_GET['group'] ?? 'daily';
        echo json_encode(['success' => true, 'data' => $analytics->getRevenueTrends($from, $to, $group)]);
        break;

    case 'courses':
        echo json_encode(['success' => true, 'data' => $analytics->getCoursePerformance()]);
        break;

    case 'exams':
        echo json_encode(['success' => true, 'data' => $analytics->getExamPerformance()]);
        break;

    case 'export':
        $report = $_GET['report'] ?? '';
        $csv = $analytics->exportCsv($report, $from, $to);
        if (empty($csv)) {
            echo json_encode(['success' => false, 'message' => 'Invalid report type']);
            exit;
        }
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $report . '_' . $from . '_to_' . $to . '.csv"');
        echo $csv;
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
