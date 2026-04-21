<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if (!$auth->hasRole('admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$query = trim($_GET['q'] ?? '');

if (strlen($query) < 2) {
    echo json_encode(['success' => true, 'data' => []]);
    exit;
}

$results = [];

$students = $db->getAll('profiles');
$studentRoles = $db->where('user_roles', 'role', 'student');
$studentIds = array_column($studentRoles, 'user_id');
$q = mb_strtolower($query);

foreach ($students as $student) {
    if (!in_array($student['user_id'] ?? ($student['id'] ?? ''), $studentIds)) continue;
    $name = mb_strtolower($student['name'] ?? '');
    $email = mb_strtolower($student['email'] ?? '');
    $phone = mb_strtolower($student['phone'] ?? '');
    if (str_contains($name, $q) || str_contains($email, $q) || str_contains($phone, $q)) {
        $results[] = [
            'type' => 'student',
            'icon' => 'fa-user-graduate',
            'title' => $student['name'] ?? '',
            'subtitle' => $student['email'] ?? '',
            'url' => '/admin/students'
        ];
    }
    if (count($results) >= 20) break;
}

$courses = $db->getAll('courses');
foreach ($courses as $course) {
    $title = mb_strtolower($course['title'] ?? '');
    $code = mb_strtolower($course['code'] ?? '');
    if (str_contains($title, $q) || str_contains($code, $q)) {
        $results[] = [
            'type' => 'course',
            'icon' => 'fa-book',
            'title' => $course['title'] ?? '',
            'subtitle' => ($course['code'] ?? '') . ' - ' . ($course['wing'] ?? ''),
            'url' => '/admin/courses'
        ];
    }
    if (count($results) >= 20) break;
}

$exams = $db->getAll('exams');
foreach ($exams as $exam) {
    $title = mb_strtolower($exam['title'] ?? '');
    if (str_contains($title, $q)) {
        $results[] = [
            'type' => 'exam',
            'icon' => 'fa-file-alt',
            'title' => $exam['title'] ?? '',
            'subtitle' => 'Duration: ' . ($exam['duration_minutes'] ?? '?') . ' min',
            'url' => '/admin/exams'
        ];
    }
    if (count($results) >= 20) break;
}

$certificates = $db->getAll('certificates');
foreach ($certificates as $cert) {
    $certNo = mb_strtolower($cert['certificate_number'] ?? '');
    $studentName = mb_strtolower($cert['student_name'] ?? '');
    if (str_contains($certNo, $q) || str_contains($studentName, $q)) {
        $results[] = [
            'type' => 'certificate',
            'icon' => 'fa-award',
            'title' => $cert['certificate_number'] ?? '',
            'subtitle' => $cert['student_name'] ?? '',
            'url' => '/admin/certificates'
        ];
    }
    if (count($results) >= 20) break;
}

$instructors = [];
$instrRoles = $db->where('user_roles', 'role', 'instructor');
$instrIds = array_column($instrRoles, 'user_id');
foreach ($students as $profile) {
    $uid = $profile['user_id'] ?? ($profile['id'] ?? '');
    if (!in_array($uid, $instrIds)) continue;
    $name = mb_strtolower($profile['name'] ?? '');
    $email = mb_strtolower($profile['email'] ?? '');
    if (str_contains($name, $q) || str_contains($email, $q)) {
        $results[] = [
            'type' => 'instructor',
            'icon' => 'fa-chalkboard-teacher',
            'title' => $profile['name'] ?? '',
            'subtitle' => $profile['email'] ?? '',
            'url' => '/admin/instructors'
        ];
    }
    if (count($results) >= 20) break;
}

$results = array_slice($results, 0, 15);

echo json_encode(['success' => true, 'data' => $results]);
