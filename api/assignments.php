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
        case 'list':
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $role = $_SESSION['role'] ?? '';
            $userId = $_SESSION['user_id'];

            if ($role === 'instructor') {
                $assignments = $db->where('assignments', 'instructor_id', $userId);
            } elseif ($role === 'admin') {
                $assignments = $db->getAll('assignments');
            } elseif ($role === 'student') {
                $enrollments = $db->where('enrollments', 'user_id', $userId);
                $courseIds = array_column($enrollments, 'course_id');
                $allAssignments = $db->getAll('assignments');
                $assignments = array_values(array_filter($allAssignments, function($a) use ($courseIds) {
                    return in_array($a['course_id'], $courseIds);
                }));
            } else {
                $assignments = [];
            }

            $assignments = $db->orderBy($assignments, 'created_at', 'desc');

            foreach ($assignments as &$a) {
                $course = $db->getById('courses', $a['course_id']);
                $a['course_title'] = $course['title'] ?? 'Unknown';
                $submissions = $db->where('submissions', 'assignment_id', $a['id']);
                $a['submission_count'] = count($submissions);
                $graded = array_filter($submissions, function($s) { return $s['status'] === 'graded'; });
                $a['graded_count'] = count($graded);

                if ($role === 'student') {
                    $mySubmissions = array_values(array_filter($submissions, function($s) use ($userId) {
                        return $s['student_id'] === $userId;
                    }));
                    $a['my_submission'] = !empty($mySubmissions) ? $mySubmissions[0] : null;
                }
            }
            unset($a);

            echo json_encode(['success' => true, 'data' => $assignments]);
            break;

        case 'create':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !($auth->hasRole('admin') || $auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $courseId = sanitize($input['course_id'] ?? '');
            $title = sanitize($input['title'] ?? '');
            $description = sanitize($input['description'] ?? '');
            $dueDate = sanitize($input['due_date'] ?? '');
            $maxMarks = sanitize($input['max_marks'] ?? '100');
            $allowLate = ($input['allow_late'] ?? 'false') === 'true' ? 'true' : 'false';
            $fileTypes = sanitize($input['file_types'] ?? 'pdf,doc,docx,jpg,png,zip');

            if (empty($courseId) || empty($title)) {
                echo json_encode(['success' => false, 'message' => 'Course and title are required']);
                exit;
            }

            $result = $db->insert('assignments', [
                'course_id' => $courseId,
                'instructor_id' => $_SESSION['user_id'],
                'title' => $title,
                'description' => $description,
                'due_date' => $dueDate,
                'max_marks' => $maxMarks,
                'allow_late' => $allowLate,
                'file_types' => $fileTypes,
            ]);

            echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Assignment created successfully' : 'Failed to create assignment']);
            break;

        case 'update':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !($auth->hasRole('admin') || $auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $id = sanitize($input['id'] ?? '');
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'Assignment ID is required']);
                exit;
            }

            $assignment = $db->getById('assignments', $id);
            if (!$assignment) {
                echo json_encode(['success' => false, 'message' => 'Assignment not found']);
                exit;
            }

            if (!$auth->hasRole('admin') && $assignment['instructor_id'] !== $_SESSION['user_id']) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $result = $db->update('assignments', $id, [
                'course_id' => sanitize($input['course_id'] ?? $assignment['course_id']),
                'title' => sanitize($input['title'] ?? ''),
                'description' => sanitize($input['description'] ?? ''),
                'due_date' => sanitize($input['due_date'] ?? ''),
                'max_marks' => sanitize($input['max_marks'] ?? '100'),
                'allow_late' => ($input['allow_late'] ?? 'false') === 'true' ? 'true' : 'false',
                'file_types' => sanitize($input['file_types'] ?? 'pdf,doc,docx,jpg,png,zip'),
            ]);

            echo json_encode(['success' => $result, 'message' => $result ? 'Assignment updated successfully' : 'Failed to update']);
            break;

        case 'delete':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !($auth->hasRole('admin') || $auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $id = sanitize($input['id'] ?? '');
            $assignment = $db->getById('assignments', $id);
            if (!$assignment) {
                echo json_encode(['success' => false, 'message' => 'Assignment not found']);
                exit;
            }
            if (!$auth->hasRole('admin') && $assignment['instructor_id'] !== $_SESSION['user_id']) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $submissions = $db->where('submissions', 'assignment_id', $id);
            foreach ($submissions as $sub) {
                $db->delete('submissions', $sub['id']);
            }
            $result = $db->delete('assignments', $id);
            echo json_encode(['success' => $result, 'message' => $result ? 'Assignment deleted' : 'Failed to delete']);
            break;

        case 'submit':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !$auth->hasRole('student')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $assignmentId = sanitize($input['assignment_id'] ?? '');
            $remarks = sanitize($input['remarks'] ?? '');
            $userId = $_SESSION['user_id'];

            $assignment = $db->getById('assignments', $assignmentId);
            if (!$assignment) {
                echo json_encode(['success' => false, 'message' => 'Assignment not found']);
                exit;
            }

            if (!empty($assignment['due_date']) && $assignment['allow_late'] !== 'true') {
                if (strtotime($assignment['due_date']) < time()) {
                    echo json_encode(['success' => false, 'message' => 'Submission deadline has passed']);
                    exit;
                }
            }

            $existing = $db->where('submissions', 'assignment_id', $assignmentId);
            $myExisting = array_filter($existing, function($s) use ($userId) { return $s['student_id'] === $userId; });

            $fileUrl = '';
            $fileName = '';
            if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === UPLOAD_ERR_OK) {
                $allowedMimes = [
                    'application/pdf', 'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'image/jpeg', 'image/png', 'image/gif',
                    'application/zip', 'application/x-zip-compressed',
                    'text/plain',
                ];
                $uploaded = uploadFile($_FILES['submission_file'], 'assignments', $allowedMimes);
                if ($uploaded) {
                    $fileUrl = $uploaded;
                    $fileName = $_FILES['submission_file']['name'];
                } else {
                    echo json_encode(['success' => false, 'message' => 'File upload failed. Check file type and size.']);
                    exit;
                }
            }

            if (empty($fileUrl) && empty($myExisting)) {
                echo json_encode(['success' => false, 'message' => 'Please upload a file']);
                exit;
            }

            if (!empty($myExisting)) {
                $sub = array_values($myExisting)[0];
                $updateData = [
                    'remarks' => $remarks,
                    'status' => 'submitted',
                    'submitted_at' => date('Y-m-d H:i:s'),
                ];
                if (!empty($fileUrl)) {
                    $updateData['file_url'] = $fileUrl;
                    $updateData['file_name'] = $fileName;
                }
                $result = $db->update('submissions', $sub['id'], $updateData);
                echo json_encode(['success' => $result, 'message' => $result ? 'Submission updated successfully' : 'Failed to update']);
            } else {
                $result = $db->insert('submissions', [
                    'assignment_id' => $assignmentId,
                    'student_id' => $userId,
                    'file_url' => $fileUrl,
                    'file_name' => $fileName,
                    'remarks' => $remarks,
                    'marks' => '',
                    'feedback' => '',
                    'status' => 'submitted',
                    'submitted_at' => date('Y-m-d H:i:s'),
                    'graded_at' => '',
                ]);
                echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Submitted successfully' : 'Failed to submit']);
            }
            break;

        case 'get_submissions':
            if (!$auth->isLoggedIn() || !($auth->hasRole('admin') || $auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $assignmentId = sanitize($input['assignment_id'] ?? '');
            if (empty($assignmentId)) {
                echo json_encode(['success' => false, 'message' => 'Assignment ID required']);
                exit;
            }

            $submissions = $db->where('submissions', 'assignment_id', $assignmentId);
            $submissions = $db->orderBy($submissions, 'submitted_at', 'desc');

            foreach ($submissions as &$sub) {
                $profile = $db->where('profiles', 'user_id', $sub['student_id']);
                $sub['student_name'] = !empty($profile) ? ($profile[0]['name'] ?? 'Unknown') : 'Unknown';
            }
            unset($sub);

            echo json_encode(['success' => true, 'data' => $submissions]);
            break;

        case 'grade':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !($auth->hasRole('admin') || $auth->hasRole('instructor'))) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $submissionId = sanitize($input['submission_id'] ?? '');
            $marks = sanitize($input['marks'] ?? '');
            $feedback = sanitize($input['feedback'] ?? '');

            if (empty($submissionId) || $marks === '') {
                echo json_encode(['success' => false, 'message' => 'Submission ID and marks are required']);
                exit;
            }

            $result = $db->update('submissions', $submissionId, [
                'marks' => $marks,
                'feedback' => $feedback,
                'status' => 'graded',
                'graded_at' => date('Y-m-d H:i:s'),
            ]);

            echo json_encode(['success' => $result, 'message' => $result ? 'Graded successfully' : 'Failed to grade']);
            break;

        case 'get':
            if (!$auth->isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $id = sanitize($input['id'] ?? '');
            $assignment = $db->getById('assignments', $id);
            if (!$assignment) {
                echo json_encode(['success' => false, 'message' => 'Not found']);
                exit;
            }
            $course = $db->getById('courses', $assignment['course_id']);
            $assignment['course_title'] = $course['title'] ?? 'Unknown';
            echo json_encode(['success' => true, 'data' => $assignment]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
