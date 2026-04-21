<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

function bootstrapMarksheetCsvs(string $dataDir): void {
    $msFile  = $dataDir . '/marksheets.csv';
    $subFile = $dataDir . '/marksheet_subjects.csv';
    if (!file_exists($msFile)) {
        $h = fopen($msFile, 'w');
        if ($h) {
            fputcsv($h, ['id','student_id','course_id','certificate_no','exam_type','exam_date','result_class','total_obtained','total_max','percentage','status','created_at']);
            fclose($h);
        }
    }
    if (!file_exists($subFile)) {
        $h = fopen($subFile, 'w');
        if ($h) {
            fputcsv($h, ['id','marksheet_id','subject_name','subject_head','max_marks','min_marks','marks_obtained','created_at']);
            fclose($h);
        }
    }
}
bootstrapMarksheetCsvs(DATA_DIR);

if (!$auth->isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$role   = $_SESSION['role'] ?? '';
$userId = $_SESSION['user_id'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

function resultClass(float $pct): string {
    if ($pct >= 60) return 'First Class';
    if ($pct >= 45) return 'Second Class';
    if ($pct >= 33) return 'Pass';
    return 'Fail';
}

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'list';

    if ($action === 'list') {
        if ($role === 'admin') {
            $marksheets = $db->getAll('marksheets');
            $filterStudentId = trim($_GET['student_id'] ?? '');
            $filterCourseId  = trim($_GET['course_id']  ?? '');
            $filterSearch    = trim($_GET['q']          ?? '');
            if ($filterStudentId) {
                $marksheets = array_values(array_filter($marksheets, fn($m) => ($m['student_id'] ?? '') === $filterStudentId));
            }
            if ($filterCourseId) {
                $marksheets = array_values(array_filter($marksheets, fn($m) => ($m['course_id'] ?? '') === $filterCourseId));
            }
        } elseif ($role === 'student') {
            $marksheets = $db->where('marksheets', 'student_id', $userId);
            $filterSearch = trim($_GET['q'] ?? '');
        } else {
            echo json_encode(['success' => false, 'error' => 'Forbidden']);
            exit;
        }
        $marksheets = $db->orderBy($marksheets, 'created_at', 'desc');
        $courses  = $db->getAll('courses');
        $profiles = $db->getAll('profiles');
        $courseMap  = array_column($courses,  null, 'id');
        $profileMap = array_column($profiles, null, 'user_id');
        foreach ($marksheets as &$ms) {
            $ms['course_title'] = $courseMap[$ms['course_id'] ?? '']['title'] ?? '';
            $ms['student_name'] = $profileMap[$ms['student_id'] ?? '']['name'] ?? '';
        }
        unset($ms);
        if (!empty($filterSearch)) {
            $q = mb_strtolower($filterSearch);
            $marksheets = array_values(array_filter($marksheets, function($m) use ($q) {
                return str_contains(mb_strtolower($m['student_name'] ?? ''), $q)
                    || str_contains(mb_strtolower($m['course_title'] ?? ''), $q)
                    || str_contains(mb_strtolower($m['certificate_no'] ?? ''), $q);
            }));
        }
        echo json_encode(['success' => true, 'data' => array_values($marksheets)]);
        exit;
    }

    if ($action === 'get') {
        $id = $_GET['id'] ?? '';
        $ms = $db->getById('marksheets', $id);
        if (!$ms) { echo json_encode(['success' => false, 'error' => 'Not found']); exit; }
        if ($role === 'student' && $ms['student_id'] !== $userId) {
            echo json_encode(['success' => false, 'error' => 'Forbidden']); exit;
        }
        $subjects = $db->where('marksheet_subjects', 'marksheet_id', $id);
        usort($subjects, fn($a, $b) => strcmp($a['subject_head'] ?? '', $b['subject_head'] ?? ''));
        $ms['subjects'] = $subjects;
        $course  = $db->getById('courses', $ms['course_id'] ?? '');
        $profile = null;
        $profiles = $db->where('profiles', 'user_id', $ms['student_id'] ?? '');
        if (!empty($profiles)) $profile = $profiles[0];
        $ms['course_title']   = $course['title'] ?? '';
        $ms['student_name']   = $profile['name']  ?? '';
        $ms['student_dob']    = $profile['date_of_birth'] ?? '';
        $ms['student_father'] = $profile['father_name']   ?? '';
        echo json_encode(['success' => true, 'data' => $ms]);
        exit;
    }

    if ($action === 'enrolled_students' && $role === 'admin') {
        $courseId = $_GET['course_id'] ?? '';
        $enrollments = $db->where('enrollments', 'course_id', $courseId);
        $profiles    = $db->getAll('profiles');
        $profileMap  = array_column($profiles, null, 'user_id');
        $existing    = $db->where('marksheets', 'course_id', $courseId);
        $existingStudentIds = array_column($existing, 'student_id');
        $students = [];
        foreach ($enrollments as $enr) {
            $uid = $enr['user_id'] ?? '';
            $p   = $profileMap[$uid] ?? null;
            $students[] = [
                'user_id'       => $uid,
                'name'          => $p['name'] ?? $uid,
                'has_marksheet' => in_array($uid, $existingStudentIds),
            ];
        }
        usort($students, fn($a, $b) => strcmp($a['name'], $b['name']));
        echo json_encode(['success' => true, 'data' => $students]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Unknown action']);
    exit;
}

if ($method === 'POST') {
    if ($role !== 'admin') {
        echo json_encode(['success' => false, 'error' => 'Admin only']);
        exit;
    }

    $input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $action = $input['action'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $input['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }

    if ($action === 'create') {
        $studentId    = trim($input['student_id']    ?? '');
        $courseId     = trim($input['course_id']     ?? '');
        $certNo       = trim($input['certificate_no'] ?? '');
        $examType     = trim($input['exam_type']     ?? 'Written');
        $examDate     = trim($input['exam_date']     ?? date('Y-m-d'));
        $subjects     = $input['subjects']           ?? [];

        if (!$studentId || !$courseId) {
            echo json_encode(['success' => false, 'error' => 'Student and course are required']);
            exit;
        }

        $course = $db->getById('courses', $courseId);
        if (!$course) {
            echo json_encode(['success' => false, 'error' => 'Course not found']);
            exit;
        }
        if (strtolower($course['wing'] ?? '') !== 'academic') {
            echo json_encode(['success' => false, 'error' => 'Marksheets can only be issued for Academic wing courses']);
            exit;
        }

        $enrollments = $db->where('enrollments', 'course_id', $courseId);
        $enrolledIds = array_column($enrollments, 'user_id');
        if (!in_array($studentId, $enrolledIds)) {
            echo json_encode(['success' => false, 'error' => 'Student is not enrolled in this course']);
            exit;
        }

        $totalObtained = 0;
        $totalMax      = 0;
        foreach ($subjects as $s) {
            $totalObtained += (int)($s['marks_obtained'] ?? 0);
            $totalMax      += (int)($s['max_marks']      ?? 0);
        }
        $percentage  = $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 2) : 0;
        $resClass    = resultClass($percentage);

        $ms = $db->insert('marksheets', [
            'student_id'     => $studentId,
            'course_id'      => $courseId,
            'certificate_no' => $certNo,
            'exam_type'      => $examType,
            'exam_date'      => $examDate,
            'result_class'   => $resClass,
            'total_obtained' => (string)$totalObtained,
            'total_max'      => (string)$totalMax,
            'percentage'     => (string)$percentage,
            'status'         => 'issued',
        ]);

        if (!$ms) {
            echo json_encode(['success' => false, 'error' => 'Failed to create marksheet record']);
            exit;
        }

        $insertedSubjectIds = [];
        $subjectErrors = [];
        foreach ($subjects as $s) {
            $inserted = $db->insert('marksheet_subjects', [
                'marksheet_id'   => $ms['id'],
                'subject_name'   => trim($s['subject_name']   ?? ''),
                'subject_head'   => trim($s['subject_head']   ?? ''),
                'max_marks'      => (string)(int)($s['max_marks']      ?? 0),
                'min_marks'      => (string)(int)($s['min_marks']      ?? 0),
                'marks_obtained' => (string)(int)($s['marks_obtained'] ?? 0),
            ]);
            if ($inserted) {
                $insertedSubjectIds[] = $inserted['id'];
            } else {
                $subjectErrors[] = $s['subject_name'] ?? 'unknown';
            }
        }
        if (!empty($subjectErrors)) {
            foreach ($insertedSubjectIds as $sid) $db->delete('marksheet_subjects', $sid);
            $db->delete('marksheets', $ms['id']);
            echo json_encode(['success' => false, 'error' => 'Failed to save subjects; marksheet rolled back']);
            exit;
        }

        echo json_encode(['success' => true, 'message' => 'Marksheet created successfully', 'data' => $ms]);
        exit;
    }

    if ($action === 'update') {
        $id          = trim($input['id']             ?? '');
        $certNo      = trim($input['certificate_no'] ?? '');
        $examType    = trim($input['exam_type']      ?? '');
        $examDate    = trim($input['exam_date']      ?? '');
        $subjects    = $input['subjects']            ?? [];

        $ms = $db->getById('marksheets', $id);
        if (!$ms) { echo json_encode(['success' => false, 'error' => 'Not found']); exit; }

        $totalObtained = 0;
        $totalMax      = 0;
        foreach ($subjects as $s) {
            $totalObtained += (int)($s['marks_obtained'] ?? 0);
            $totalMax      += (int)($s['max_marks']      ?? 0);
        }
        $percentage = $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 2) : 0;
        $resClass   = resultClass($percentage);

        $existingSubjects = $db->where('marksheet_subjects', 'marksheet_id', $id);

        $newlyInserted = [];
        $subjectErrors = [];
        foreach ($subjects as $s) {
            $ins = $db->insert('marksheet_subjects', [
                'marksheet_id'   => $id,
                'subject_name'   => trim($s['subject_name']   ?? ''),
                'subject_head'   => trim($s['subject_head']   ?? ''),
                'max_marks'      => (string)(int)($s['max_marks']      ?? 0),
                'min_marks'      => (string)(int)($s['min_marks']      ?? 0),
                'marks_obtained' => (string)(int)($s['marks_obtained'] ?? 0),
            ]);
            if ($ins) {
                $newlyInserted[] = $ins['id'];
            } else {
                $subjectErrors[] = $s['subject_name'] ?? 'unknown';
            }
        }
        if (!empty($subjectErrors)) {
            foreach ($newlyInserted as $nid) $db->delete('marksheet_subjects', $nid);
            echo json_encode(['success' => false, 'error' => 'Failed to stage subjects; no changes were made: ' . implode(', ', $subjectErrors)]);
            exit;
        }

        $updated = $db->update('marksheets', $id, [
            'certificate_no' => $certNo,
            'exam_type'      => $examType,
            'exam_date'      => $examDate,
            'result_class'   => $resClass,
            'total_obtained' => (string)$totalObtained,
            'total_max'      => (string)$totalMax,
            'percentage'     => (string)$percentage,
        ]);

        if (!$updated) {
            foreach ($newlyInserted as $nid) $db->delete('marksheet_subjects', $nid);
            echo json_encode(['success' => false, 'error' => 'Failed to update marksheet header; subject staging rolled back']);
            exit;
        }

        foreach ($existingSubjects as $es) {
            $db->delete('marksheet_subjects', $es['id']);
        }

        echo json_encode(['success' => true, 'message' => 'Marksheet updated successfully']);
        exit;
    }

    if ($action === 'delete') {
        $id = trim($input['id'] ?? '');
        $ms = $db->getById('marksheets', $id);
        if (!$ms) { echo json_encode(['success' => false, 'error' => 'Not found']); exit; }
        $existingSubjects = $db->where('marksheet_subjects', 'marksheet_id', $id);
        foreach ($existingSubjects as $es) $db->delete('marksheet_subjects', $es['id']);
        $db->delete('marksheets', $id);
        echo json_encode(['success' => true, 'message' => 'Marksheet deleted']);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Unknown action']);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Method not allowed']);
