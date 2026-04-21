<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$isMultipart = isset($_SERVER['CONTENT_TYPE']) && str_contains($_SERVER['CONTENT_TYPE'], 'multipart/form-data');

if ($isMultipart) {
    $input = $_POST;
} else {
    $input = ($method === 'POST')
        ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
        : $_GET;
}

$action = $input['action'] ?? '';

switch ($action) {

    case 'list-types':
        if (!$auth->hasRole('admin')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        $types = $db->getAll('document_types');
        usort($types, function($a, $b) {
            return strtotime($b['created_at'] ?? '0') - strtotime($a['created_at'] ?? '0');
        });
        echo json_encode(['success' => true, 'data' => $types]);
        break;

    case 'create-type':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }
        if (!$auth->hasRole('admin')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        if (!verify_csrf($input)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            exit;
        }

        $name = trim($input['name'] ?? '');
        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'Document name is required']);
            exit;
        }

        $data = [
            'name' => sanitize($name),
            'description' => sanitize(trim($input['description'] ?? '')),
            'course_ids' => json_encode([]),
            'is_required' => ($input['is_required'] ?? 'false') === 'true' ? 'true' : 'false',
            'status' => 'active'
        ];

        $db->insert('document_types', $data);
        echo json_encode(['success' => true, 'message' => 'Document created successfully']);
        break;

    case 'update-type':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }
        if (!$auth->hasRole('admin')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        if (!verify_csrf($input)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            exit;
        }

        $id = $input['id'] ?? '';
        $name = trim($input['name'] ?? '');
        if (empty($id) || empty($name)) {
            echo json_encode(['success' => false, 'message' => 'ID and name are required']);
            exit;
        }

        $existing = $db->getById('document_types', $id);
        $updateData = [
            'name' => sanitize($name),
            'description' => sanitize(trim($input['description'] ?? '')),
            'course_ids' => $existing['course_ids'] ?? '[]',
            'is_required' => ($input['is_required'] ?? 'false') === 'true' ? 'true' : 'false',
            'status' => sanitize($input['status'] ?? 'active')
        ];

        $db->update('document_types', $id, $updateData);
        echo json_encode(['success' => true, 'message' => 'Document updated successfully']);
        break;

    case 'delete-type':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }
        if (!$auth->hasRole('admin')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        if (!verify_csrf($input)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            exit;
        }

        $id = $input['id'] ?? '';
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ID is required']);
            exit;
        }

        $existingDocs = $db->where('student_documents', 'document_type_id', $id);
        $forceDelete = ($input['force'] ?? 'false') === 'true';
        if (!empty($existingDocs) && !$forceDelete) {
            echo json_encode(['success' => false, 'message' => 'This document type has ' . count($existingDocs) . ' student submission(s). Use force delete to confirm.', 'has_submissions' => true, 'count' => count($existingDocs)]);
            exit;
        }

        if ($forceDelete && !empty($existingDocs)) {
            foreach ($existingDocs as $doc) {
                if (!empty($doc['file_path']) && file_exists(BASE_PATH . $doc['file_path'])) {
                    unlink(BASE_PATH . $doc['file_path']);
                }
                $db->delete('student_documents', $doc['id']);
            }
        }

        $db->delete('document_types', $id);
        echo json_encode(['success' => true, 'message' => 'Document type deleted']);
        break;

    case 'get-type':
        if (!$auth->hasRole('admin')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        $id = $input['id'] ?? $_GET['id'] ?? '';
        $type = $db->getById('document_types', $id);
        if ($type) {
            echo json_encode(['success' => true, 'data' => $type]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Not found']);
        }
        break;

    case 'link-course':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }
        if (!$auth->hasRole('admin')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        if (!verify_csrf($input)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            exit;
        }

        $courseId = $input['course_id'] ?? '';
        if (empty($courseId)) {
            echo json_encode(['success' => false, 'message' => 'Please select a course']);
            exit;
        }

        $docTypeIds = $input['document_type_ids'] ?? '[]';
        if (is_string($docTypeIds)) {
            $docTypeIds = json_decode($docTypeIds, true) ?? [];
        }

        $allDocTypes = $db->getAll('document_types');
        foreach ($allDocTypes as $dt) {
            $currentCourseIds = json_decode($dt['course_ids'] ?? '[]', true) ?: [];
            $isSelected = in_array($dt['id'], $docTypeIds);
            $isCurrentlyLinked = in_array($courseId, $currentCourseIds);

            if ($isSelected && !$isCurrentlyLinked) {
                $currentCourseIds[] = $courseId;
                $db->update('document_types', $dt['id'], ['course_ids' => json_encode(array_values($currentCourseIds))]);
            } elseif (!$isSelected && $isCurrentlyLinked) {
                $currentCourseIds = array_values(array_diff($currentCourseIds, [$courseId]));
                $db->update('document_types', $dt['id'], ['course_ids' => json_encode($currentCourseIds)]);
            }
        }

        echo json_encode(['success' => true, 'message' => 'Course documents updated successfully']);
        break;

    case 'upload':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }
        if (!$auth->isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        if (!verify_csrf($input)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            exit;
        }

        $userId = $_SESSION['user_id'];
        $documentTypeId = $input['document_type_id'] ?? '';

        if (empty($documentTypeId)) {
            echo json_encode(['success' => false, 'message' => 'Please select a document type']);
            exit;
        }

        $docType = $db->getById('document_types', $documentTypeId);
        if (!$docType || ($docType['status'] ?? 'active') !== 'active') {
            echo json_encode(['success' => false, 'message' => 'Invalid or inactive document type']);
            exit;
        }

        $linkedCourses = json_decode($docType['course_ids'] ?? '[]', true) ?: [];
        if (empty($linkedCourses)) {
            echo json_encode(['success' => false, 'message' => 'This document is not linked to any course']);
            exit;
        }
        $enrollments = $db->where('enrollments', 'user_id', $userId);
        $paidEnrollments = array_filter($enrollments, function($e) {
            return ($e['payment_status'] ?? '') === 'paid';
        });
        $enrolledCourseIds = array_map(function($e) { return $e['course_id'] ?? ''; }, $paidEnrollments);
        $hasMatch = false;
        foreach ($linkedCourses as $cid) {
            if (in_array($cid, $enrolledCourseIds)) { $hasMatch = true; break; }
        }
        if (!$hasMatch) {
            echo json_encode(['success' => false, 'message' => 'This document type is not applicable to your paid courses']);
            exit;
        }

        if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'Please select a file to upload']);
            exit;
        }

        $filePath = uploadFile($_FILES['document'], 'documents', ['image/jpeg', 'image/png', 'application/pdf']);
        if (!$filePath) {
            echo json_encode(['success' => false, 'message' => 'Upload failed. Use JPEG, PNG or PDF (max 10MB)']);
            exit;
        }

        $originalName = $_FILES['document']['name'] ?? 'document';

        $data = [
            'student_id' => $userId,
            'document_type_id' => sanitize($documentTypeId),
            'file_path' => $filePath,
            'file_name' => sanitize($originalName),
            'status' => 'pending',
            'admin_remarks' => '',
            'reviewed_at' => '',
            'reviewed_by' => '',
            'uploaded_at' => date('Y-m-d H:i:s')
        ];

        $db->insert('student_documents', $data);
        ActivityLog::log('document_uploaded', 'Document uploaded: ' . sanitize($originalName), 'document', '');
        echo json_encode(['success' => true, 'message' => 'Document uploaded successfully']);
        break;

    case 'delete-upload':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }
        if (!$auth->isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        if (!verify_csrf($input)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            exit;
        }

        $id = $input['id'] ?? '';
        $doc = $db->getById('student_documents', $id);
        if (!$doc) {
            echo json_encode(['success' => false, 'message' => 'Document not found']);
            exit;
        }

        $userId = $_SESSION['user_id'];
        $isAdmin = $auth->hasRole('admin');
        if ($doc['student_id'] !== $userId && !$isAdmin) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        if ($doc['status'] === 'verified' && !$isAdmin) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete a verified document']);
            exit;
        }

        if (!empty($doc['file_path']) && file_exists(BASE_PATH . $doc['file_path'])) {
            unlink(BASE_PATH . $doc['file_path']);
        }

        $db->delete('student_documents', $id);
        echo json_encode(['success' => true, 'message' => 'Document deleted']);
        break;

    case 'review':
        if ($method !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }
        if (!$auth->hasRole('admin')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        if (!verify_csrf($input)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            exit;
        }

        $id = $input['id'] ?? '';
        $status = $input['status'] ?? '';
        $remarks = trim($input['admin_remarks'] ?? '');

        if (empty($id) || !in_array($status, ['verified', 'rejected'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit;
        }

        $db->update('student_documents', $id, [
            'status' => $status,
            'admin_remarks' => sanitize($remarks),
            'reviewed_at' => date('Y-m-d H:i:s'),
            'reviewed_by' => $_SESSION['user_id']
        ]);

        echo json_encode(['success' => true, 'message' => 'Document ' . $status . ' successfully']);
        break;

    case 'list-student-docs':
        if (!$auth->isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $userId = $_SESSION['user_id'];
        $isAdmin = $auth->hasRole('admin');

        if ($isAdmin) {
            $docs = $db->getAll('student_documents');
        } else {
            $docs = $db->where('student_documents', 'student_id', $userId);
        }

        echo json_encode(['success' => true, 'data' => $docs]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
