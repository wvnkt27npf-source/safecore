<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

$input = ($method === 'POST')
    ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
    : $_GET;

$action = $input['action'] ?? '';

try {
    switch ($action) {
        case 'issue':
        case 'generate':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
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

            $userId = sanitize($input['user_id'] ?? '');
            $courseId = sanitize($input['course_id'] ?? '');

            if (empty($userId) || empty($courseId)) {
                echo json_encode(['success' => false, 'message' => 'User ID and Course ID are required']);
                exit;
            }

            $profile = $db->where('profiles', 'user_id', $userId);
            if (empty($profile)) {
                echo json_encode(['success' => false, 'message' => 'User not found']);
                exit;
            }

            $course = $db->getById('courses', $courseId);
            if (!$course) {
                echo json_encode(['success' => false, 'message' => 'Course not found']);
                exit;
            }

            $enrollments = $db->where('enrollments', 'course_id', $courseId);
            $isEnrolled = false;
            foreach ($enrollments as $en) {
                if (($en['user_id'] ?? '') === $userId && ($en['status'] ?? '') === 'active') {
                    $isEnrolled = true;
                    break;
                }
            }
            if (!$isEnrolled) {
                echo json_encode(['success' => false, 'message' => 'Student is not enrolled in this course']);
                exit;
            }

            $existingCerts = $db->where('certificates', 'user_id', $userId);
            foreach ($existingCerts as $cert) {
                if ($cert['course_id'] === $courseId && ($cert['is_valid'] ?? 'true') === 'true') {
                    echo json_encode(['success' => false, 'message' => 'Certificate already exists for this user and course']);
                    exit;
                }
            }

            $certNumber = generateCertNumber($db);

            $catInfo = getCertificateCategory($course, $db);
            $validityYears = $catInfo['validity_years'] ?? 0;
            $validUntil = '';
            if ($validityYears > 0) {
                $validUntil = date('Y-m-d H:i:s', strtotime("+{$validityYears} years"));
            }

            $result = $db->insert('certificates', [
                'user_id' => $userId,
                'course_id' => $courseId,
                'certificate_number' => $certNumber,
                'issued_at' => date('Y-m-d H:i:s'),
                'is_valid' => 'true',
                'pdf_url' => '',
                'cert_category' => $catInfo['type'] ?? 'elearning',
                'validity_years' => (string)$validityYears,
                'valid_until' => $validUntil,
                'has_id_card' => ($catInfo['has_id_card'] ?? false) ? 'true' : 'false',
            ]);

            if ($result) {
                $courseName = $course['title'] ?? 'a course';
                $db->insert('notifications', [
                    'user_id' => $userId,
                    'type' => 'certificate',
                    'title' => 'Certificate Issued',
                    'message' => 'Your certificate for ' . $courseName . ' is ready',
                    'link' => '/student/certificates',
                    'is_read' => '0',
                ]);

                try {
                    $mailer = new Mailer($db);
                    $studentEmail = $profile[0]['email'] ?? '';
                    $studentName = $profile[0]['name'] ?? 'Student';
                    if (!empty($studentEmail)) {
                        $mailer->sendCertificateReady($studentEmail, $studentName, $courseName, $result['certificate_number'] ?? '');
                    }
                } catch (Throwable $e) {}

                ActivityLog::log('cert_issued', 'Certificate issued to ' . ($studentName ?? 'Student') . ' for ' . $courseName . ' (' . ($result['certificate_number'] ?? '') . ')', 'certificate', $result['id'] ?? '');
                echo json_encode(['success' => true, 'message' => 'Certificate generated successfully', 'data' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to generate certificate']);
            }
            break;

        case 'verify':
            $certNumber = sanitize($input['certificate_number'] ?? '');
            if (empty($certNumber)) {
                echo json_encode(['success' => false, 'message' => 'Certificate number is required']);
                exit;
            }

            $certs = $db->where('certificates', 'certificate_number', $certNumber);
            if (empty($certs)) {
                echo json_encode(['success' => false, 'message' => 'Certificate not found']);
                exit;
            }

            $cert = $certs[0];
            $profile = $db->where('profiles', 'user_id', $cert['user_id']);
            $course = $db->getById('courses', $cert['course_id']);

            $avatarUrl = '';
            $maskedAadhar = '';
            if (!empty($profile)) {
                $avatarUrl = $profile[0]['avatar_url'] ?? '';
                $aadhar = $profile[0]['aadhar_number'] ?? '';
                if (!empty($aadhar) && strlen($aadhar) >= 4) {
                    $maskedAadhar = str_repeat('X', strlen($aadhar) - 4) . substr($aadhar, -4);
                    if (strlen($aadhar) === 12) {
                        $maskedAadhar = 'XXXX-XXXX-' . substr($aadhar, -4);
                    }
                }
            }

            $storedValidUntil = $cert['valid_until'] ?? '';
            // For trade/competency certs only: if valid_until not stored, derive from trade duration
            $_certCat = $cert['cert_category'] ?? '';
            if (empty($storedValidUntil) && !empty($cert['issued_at'])
                && in_array($_certCat, ['trade_validation', 'competency_building'])) {
                $catInfo = $course ? getCertificateCategory($course, $db) : [];
                $tradeDur = $catInfo['trade_duration'] ?? ($course['duration'] ?? '');
                if (preg_match('/(\d+)\s*month/i', (string)$tradeDur, $_m)) {
                    $storedValidUntil = date('Y-m-d', strtotime($cert['issued_at'] . ' + ' . (int)$_m[1] . ' months'));
                } elseif ((int)($cert['validity_years'] ?? 0) > 0) {
                    $storedValidUntil = date('Y-m-d', strtotime($cert['issued_at'] . ' + ' . (int)$cert['validity_years'] . ' years'));
                }
            }
            // Date-based comparison: cert expires the day AFTER valid_until (still valid on that day)
            $isExpired = !empty($storedValidUntil) && strtotime($storedValidUntil) < strtotime('today');
            $validUntilFormatted = !empty($storedValidUntil) ? date('d M Y', strtotime($storedValidUntil)) : '';

            $certData = [
                'certificate_number' => $cert['certificate_number'],
                'is_valid' => $cert['is_valid'] === 'true',
                'is_expired' => $isExpired,
                'issued_at' => $cert['issued_at'] ?? $cert['created_at'] ?? '',
                'valid_until' => $validUntilFormatted,
                'cert_category' => $cert['cert_category'] ?? '',
                'student_name' => !empty($profile) ? $profile[0]['name'] : '',
                'course_title' => $course ? $course['title'] : '',
                'avatar_url' => $avatarUrl,
                'masked_aadhar' => $maskedAadhar,
            ];

            echo json_encode(['success' => true, 'message' => 'Certificate found', 'data' => $certData]);
            break;

        case 'revoke':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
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

            $certId = sanitize($input['certificate_id'] ?? $input['id'] ?? '');
            if (empty($certId)) {
                echo json_encode(['success' => false, 'message' => 'Certificate ID is required']);
                exit;
            }

            $result = $db->update('certificates', $certId, ['is_valid' => 'false']);
            echo json_encode(['success' => $result, 'message' => $result ? 'Certificate revoked successfully' : 'Failed to revoke certificate']);
            break;

        case 'list':
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $certificates = $db->getAll('certificates');
            $certificates = $db->orderBy($certificates, 'created_at', 'desc');

            foreach ($certificates as &$cert) {
                $profile = $db->where('profiles', 'user_id', $cert['user_id']);
                $cert['student_name'] = !empty($profile) ? $profile[0]['name'] : '';
                $course = $db->getById('courses', $cert['course_id']);
                $cert['course_title'] = $course ? $course['title'] : '';
            }
            unset($cert);

            echo json_encode(['success' => true, 'message' => 'Certificates retrieved', 'data' => $certificates]);
            break;

        case 'bulk_issue':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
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

            $userIds = $input['user_ids'] ?? [];
            $courseId = sanitize($input['course_id'] ?? '');

            if (empty($userIds) || !is_array($userIds) || empty($courseId)) {
                echo json_encode(['success' => false, 'message' => 'Students and course are required']);
                exit;
            }

            $course = $db->getById('courses', $courseId);
            if (!$course) {
                echo json_encode(['success' => false, 'message' => 'Course not found']);
                exit;
            }

            $allCerts = $db->getAll('certificates');
            $issuedCount = 0;
            $skippedCount = 0;

            $courseEnrollments = $db->where('enrollments', 'course_id', $courseId);
            $enrolledUserIds = [];
            foreach ($courseEnrollments as $en) {
                if (($en['status'] ?? '') === 'active') {
                    $enrolledUserIds[$en['user_id'] ?? ''] = true;
                }
            }

            foreach ($userIds as $uid) {
                $uid = sanitize($uid);
                if (!isset($enrolledUserIds[$uid])) continue;
                $profile = $db->where('profiles', 'user_id', $uid);
                if (empty($profile)) continue;

                $existingCerts = $db->where('certificates', 'user_id', $uid);
                $alreadyHas = false;
                foreach ($existingCerts as $cert) {
                    if ($cert['course_id'] === $courseId && ($cert['is_valid'] ?? 'true') === 'true') {
                        $alreadyHas = true;
                        break;
                    }
                }
                if ($alreadyHas) {
                    $skippedCount++;
                    continue;
                }

                $certNumber = generateCertNumber($db);

                $catInfo = getCertificateCategory($course, $db);
                $validityYears = $catInfo['validity_years'] ?? 0;
                $validUntil = '';
                if ($validityYears > 0) {
                    $validUntil = date('Y-m-d H:i:s', strtotime("+{$validityYears} years"));
                }

                $db->insert('certificates', [
                    'user_id' => $uid,
                    'course_id' => $courseId,
                    'certificate_number' => $certNumber,
                    'issued_at' => date('Y-m-d H:i:s'),
                    'is_valid' => 'true',
                    'pdf_url' => '',
                    'cert_category' => $catInfo['type'] ?? 'elearning',
                    'validity_years' => (string)$validityYears,
                    'valid_until' => $validUntil,
                    'has_id_card' => ($catInfo['has_id_card'] ?? false) ? 'true' : 'false',
                ]);
                $issuedCount++;
            }

            $msg = $issuedCount . ' certificate(s) issued successfully';
            if ($skippedCount > 0) $msg .= ', ' . $skippedCount . ' already had certificates';
            ActivityLog::log('cert_bulk', 'Bulk certificate issue: ' . $issuedCount . ' issued, ' . $skippedCount . ' skipped', 'certificate', '');
            echo json_encode(['success' => true, 'message' => $msg]);
            break;

        case 'update_validity':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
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

            $certId       = sanitize($input['id'] ?? '');
            $validType    = sanitize($input['valid_type'] ?? 'date'); // 'lifetime' or 'date'
            $validUntil   = sanitize($input['valid_until'] ?? '');

            if (empty($certId)) {
                echo json_encode(['success' => false, 'message' => 'Certificate ID is required']);
                exit;
            }

            $cert = $db->getById('certificates', $certId);
            if (!$cert) {
                echo json_encode(['success' => false, 'message' => 'Certificate not found']);
                exit;
            }

            if ($validType === 'lifetime') {
                $update = ['valid_until' => '', 'validity_years' => '0'];
            } else {
                if (empty($validUntil)) {
                    echo json_encode(['success' => false, 'message' => 'Please provide a valid date']);
                    exit;
                }
                $ts = strtotime($validUntil);
                if (!$ts) {
                    echo json_encode(['success' => false, 'message' => 'Invalid date format']);
                    exit;
                }
                $formattedDate = date('Y-m-d H:i:s', $ts);
                // Recalculate validity_years from issued_at to new date
                $issuedTs = strtotime($cert['issued_at'] ?? $cert['created_at'] ?? '');
                $yrs = $issuedTs ? max(0, round(($ts - $issuedTs) / (365.25 * 86400), 2)) : 0;
                $update = ['valid_until' => $formattedDate, 'validity_years' => (string)round($yrs)];
            }

            $result = $db->update('certificates', $certId, $update);
            ActivityLog::log('cert_validity_updated', 'Validity updated for certificate ' . ($cert['certificate_number'] ?? $certId), 'certificate', $certId);
            echo json_encode(['success' => (bool)$result, 'message' => $result ? 'Validity updated successfully' : 'Failed to update validity']);
            break;

        case 'enrolled_students':
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $courseId = sanitize($_GET['course_id'] ?? $input['course_id'] ?? '');
            if (empty($courseId)) {
                echo json_encode(['success' => false, 'message' => 'Course ID is required']);
                exit;
            }
            $enrollments = $db->where('enrollments', 'course_id', $courseId);
            $existingCerts = $db->getAll('certificates');
            $certIndex = [];
            foreach ($existingCerts as $cert) {
                if (($cert['course_id'] ?? '') === $courseId && ($cert['is_valid'] ?? 'true') === 'true') {
                    $certIndex[$cert['user_id'] ?? ''] = true;
                }
            }
            $profiles = $db->getAll('profiles');
            $profileMap = [];
            foreach ($profiles as $p) {
                $profileMap[$p['user_id'] ?? ''] = $p['name'] ?? '';
            }
            $enrolledStudents = [];
            $seen = [];
            foreach ($enrollments as $en) {
                $uid = $en['user_id'] ?? '';
                if (empty($uid) || isset($seen[$uid])) continue;
                if (($en['status'] ?? '') !== 'active') continue;
                $seen[$uid] = true;
                $enrolledStudents[] = [
                    'user_id' => $uid,
                    'name' => $profileMap[$uid] ?? $uid,
                    'status' => $en['status'] ?? '',
                    'has_certificate' => isset($certIndex[$uid]),
                ];
            }
            echo json_encode(['success' => true, 'data' => $enrolledStudents]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
