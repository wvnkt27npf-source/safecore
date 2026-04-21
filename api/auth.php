<?php
ob_start();
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');
ini_set('display_errors', '0');
ini_set('html_errors', '0');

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

ob_end_clean();

try {
    switch ($action) {
        case 'login':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }

            if (!isset($_SESSION['login_attempts'])) {
                $_SESSION['login_attempts'] = [];
            }
            $now = time();
            $_SESSION['login_attempts'] = array_filter($_SESSION['login_attempts'], function ($t) use ($now) {
                return ($now - $t) < 900;
            });
            if (count($_SESSION['login_attempts']) >= 5) {
                echo json_encode(['success' => false, 'message' => 'Too many login attempts. Please try again after 15 minutes.']);
                exit;
            }

            $email = sanitize($input['email'] ?? '');
            $password = $input['password'] ?? '';

            if (empty($email) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Email and password are required']);
                exit;
            }

            if ($auth->login($email, $password)) {
                $_SESSION['login_attempts'] = [];
                $role = $_SESSION['role'] ?? 'student';
                $redirectMap = [
                    'admin' => '/admin/dashboard',
                    'instructor' => '/instructor/dashboard',
                    'student' => '/student/dashboard',
                ];
                $redirect = $redirectMap[$role] ?? '/student/dashboard';
                ActivityLog::log('login', ($_SESSION['user_name'] ?? $email) . ' logged in as ' . $role, 'user', $_SESSION['user_id'] ?? '');
                echo json_encode(['success' => true, 'message' => 'Login successful', 'data' => ['redirect' => $redirect, 'role' => $role]]);
            } else {
                $_SESSION['login_attempts'][] = $now;
                echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
            }
            break;

        case 'register':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $name = sanitize($input['name'] ?? '');
            $email = sanitize($input['email'] ?? '');
            $mobile = sanitize($input['mobile'] ?? '');
            $password = $input['password'] ?? '';
            $aadhar = sanitize($input['aadhar_number'] ?? '');
            $fatherName = sanitize($input['father_name'] ?? '');

            if (empty($name) || empty($email) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Name, email, and password are required']);
                exit;
            }

            if (strlen($password) < 8) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
                exit;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Invalid email address']);
                exit;
            }

            $result = $auth->register($name, $email, $mobile, $password, $aadhar, $fatherName);
            if ($result) {
                try {
                    $mailer = new Mailer($db);
                    $mailer->sendWelcome($email, $name);
                } catch (Exception $e) {}
                $tradeId = sanitize($input['trade_id'] ?? '');
                $tradeName = sanitize($input['trade_name'] ?? '');
                if ($tradeId) {
                    $trade = $db->getById('trades', $tradeId);
                    if ($trade) {
                        $userProfile = $db->where('profiles', 'email', $email);
                        if (!empty($userProfile)) {
                            $userId = $userProfile[0]['user_id'];
                            $existingEnroll = array_filter($db->getAll('enrollments'), function($e) use ($userId, $tradeId) {
                                return $e['user_id'] === $userId && ($e['trade_id'] ?? '') === $tradeId;
                            });
                            if (empty($existingEnroll)) {
                                $db->insert('enrollments', [
                                    'user_id' => $userId,
                                    'course_id' => '',
                                    'trade_id' => $tradeId,
                                    'trade_name' => $trade['title'] ?? $tradeName,
                                    'status' => 'active',
                                    'payment_status' => 'pending',
                                    'enrolled_at' => date('Y-m-d H:i:s'),
                                ]);
                            }
                        }
                    }
                }
                ActivityLog::log('register', 'New student registered: ' . $name . ' (' . $email . ')', 'user', '');
                echo json_encode(['success' => true, 'message' => 'Registration successful. Please login.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Email already registered. Please login to enroll in trades.']);
            }
            break;

        case 'register_instructor':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $currentUser = $auth->getCurrentUser();
            $currentRole = '';
            if ($currentUser) {
                $roles = $db->where('user_roles', 'user_id', $currentUser['user_id']);
                $currentRole = $roles[0]['role'] ?? '';
            }
            if ($currentRole !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Only admin can add instructors']);
                exit;
            }

            $name = sanitize($input['name'] ?? '');
            $email = sanitize($input['email'] ?? '');
            $mobile = sanitize($input['mobile'] ?? '');
            $password = $input['password'] ?? '';

            if (empty($name) || empty($email) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Name, email, and password are required']);
                exit;
            }

            $existing = $db->where('profiles', 'email', $email);
            if (!empty($existing)) {
                echo json_encode(['success' => false, 'message' => 'Email already registered']);
                exit;
            }

            $userId = generateUUID();
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            $db->insert('profiles', [
                'user_id' => $userId,
                'name' => $name,
                'email' => $email,
                'mobile' => $mobile,
                'password_hash' => $passwordHash,
                'avatar_url' => '',
                'language_preference' => DEFAULT_LANG,
                'is_approved' => 'true',
                'aadhar_number' => '',
                'documents' => '[]',
            ]);
            $db->insert('user_roles', [
                'user_id' => $userId,
                'role' => 'instructor',
            ]);

            ActivityLog::log('instructor_added', 'New instructor added: ' . $name . ' (' . $email . ')', 'user', $userId);
            echo json_encode(['success' => true, 'message' => 'Instructor added successfully']);
            break;

        case 'impersonate':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Only admin can impersonate users']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $targetUserId = $input['user_id'] ?? '';
            if (empty($targetUserId)) {
                echo json_encode(['success' => false, 'message' => 'User ID required']);
                exit;
            }

            $profiles = $db->where('profiles', 'user_id', $targetUserId);
            if (empty($profiles)) {
                echo json_encode(['success' => false, 'message' => 'User not found']);
                exit;
            }

            $targetProfile = $profiles[0];
            $targetRoles = $db->where('user_roles', 'user_id', $targetUserId);
            $targetRole = $targetRoles[0]['role'] ?? 'student';

            if ($targetRole === 'admin') {
                echo json_encode(['success' => false, 'message' => 'Cannot impersonate another admin']);
                exit;
            }

            $_SESSION['impersonate_admin_id'] = $_SESSION['user_id'];
            $_SESSION['impersonate_admin_name'] = $_SESSION['user_name'] ?? 'Admin';
            $_SESSION['impersonate_admin_role'] = 'admin';

            $_SESSION['user_id'] = $targetUserId;
            $_SESSION['user_name'] = $targetProfile['name'];
            $_SESSION['role'] = $targetRole;
            $_SESSION['is_impersonating'] = true;

            $redirectMap = [
                'instructor' => '/instructor/dashboard',
                'student' => '/student/dashboard',
            ];
            $redirect = $redirectMap[$targetRole] ?? '/student/dashboard';

            echo json_encode([
                'success' => true,
                'message' => 'Now viewing as ' . $targetProfile['name'],
                'data' => ['redirect' => $redirect, 'role' => $targetRole, 'name' => $targetProfile['name']]
            ]);
            break;

        case 'stop_impersonate':
            if (!isset($_SESSION['is_impersonating']) || !$_SESSION['is_impersonating']) {
                echo json_encode(['success' => false, 'message' => 'Not impersonating anyone']);
                exit;
            }

            $_SESSION['user_id'] = $_SESSION['impersonate_admin_id'];
            $_SESSION['user_name'] = $_SESSION['impersonate_admin_name'];
            $_SESSION['role'] = 'admin';

            unset($_SESSION['impersonate_admin_id']);
            unset($_SESSION['impersonate_admin_name']);
            unset($_SESSION['impersonate_admin_role']);
            unset($_SESSION['is_impersonating']);

            echo json_encode([
                'success' => true,
                'message' => 'Returned to admin account',
                'data' => ['redirect' => '/admin/dashboard']
            ]);
            break;

        case 'logout':
            if (isset($_SESSION['is_impersonating']) && $_SESSION['is_impersonating']) {
                $_SESSION['user_id'] = $_SESSION['impersonate_admin_id'];
                $_SESSION['user_name'] = $_SESSION['impersonate_admin_name'];
                $_SESSION['role'] = 'admin';
                unset($_SESSION['impersonate_admin_id']);
                unset($_SESSION['impersonate_admin_name']);
                unset($_SESSION['impersonate_admin_role']);
                unset($_SESSION['is_impersonating']);
                echo json_encode(['success' => true, 'message' => 'Returned to admin', 'data' => ['redirect' => '/admin/dashboard']]);
                exit;
            }
            $logName = $_SESSION['user_name'] ?? 'User';
            $logId   = $_SESSION['user_id']   ?? '';
            ActivityLog::log('logout', $logName . ' logged out', 'user', $logId);
            $auth->logout();
            echo json_encode(['success' => true, 'message' => 'Logged out successfully']);
            break;

        case 'forgot-password':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $email = sanitize($input['email'] ?? '');
            if (empty($email)) {
                echo json_encode(['success' => false, 'message' => 'Email is required']);
                exit;
            }

            $profiles = $db->where('profiles', 'email', $email);
            if (empty($profiles)) {
                echo json_encode(['success' => true, 'message' => 'If the email exists, an OTP has been sent']);
                exit;
            }

            $otp = $auth->generateOTP($email, 'password_reset');

            /* Send OTP via email */
            try {
                $mailer = new Mailer($db);
                $userName = !empty($profiles) ? ($profiles[0]['name'] ?? 'User') : 'User';
                $mailer->sendPasswordResetOtp($email, $userName, $otp);
            } catch (Throwable $e) {}

            echo json_encode(['success' => true, 'message' => 'If the email exists, an OTP has been sent to your registered email/phone']);
            break;

        case 'verify-otp':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $email = sanitize($input['email'] ?? '');
            $otp = sanitize($input['otp'] ?? '');

            if (empty($email) || empty($otp)) {
                echo json_encode(['success' => false, 'message' => 'Email and OTP are required']);
                exit;
            }

            if ($auth->verifyOTP($email, $otp, 'password_reset')) {
                /* Store a short-lived session flag so step 3 can proceed without re-verifying */
                $_SESSION['pwd_reset_verified_email'] = strtolower($email);
                $_SESSION['pwd_reset_verified_at']    = time();
                echo json_encode(['success' => true, 'message' => 'OTP verified successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid or expired OTP']);
            }
            break;

        case 'reset-password':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $email       = sanitize($input['email'] ?? '');
            $newPassword = $input['new_password'] ?? ($input['password'] ?? '');

            if (empty($email) || empty($newPassword)) {
                echo json_encode(['success' => false, 'message' => 'Email and new password are required']);
                exit;
            }

            if (strlen($newPassword) < 8) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
                exit;
            }

            /* Validate using the session flag set in verify-otp (OTP already consumed) */
            $verifiedEmail = $_SESSION['pwd_reset_verified_email'] ?? '';
            $verifiedAt    = $_SESSION['pwd_reset_verified_at']    ?? 0;
            $sessionOk = !empty($verifiedEmail)
                && strtolower($email) === $verifiedEmail
                && (time() - $verifiedAt) < 1800; /* 30-minute window */

            /* Fallback: allow re-verification via OTP if provided and session missing */
            if (!$sessionOk) {
                $otp = sanitize($input['otp'] ?? '');
                if (!empty($otp) && $auth->verifyOTP($email, $otp, 'password_reset')) {
                    $sessionOk = true;
                }
            }

            if ($sessionOk) {
                if ($auth->resetPassword($email, $newPassword)) {
                    /* Clear the session flag after successful reset */
                    unset($_SESSION['pwd_reset_verified_email'], $_SESSION['pwd_reset_verified_at']);
                    ActivityLog::log('password_reset', 'Password reset for ' . $email, 'user', '');
                    echo json_encode(['success' => true, 'message' => 'Password reset successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to reset password. Email not found.']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Session expired. Please restart the password reset process.']);
            }
            break;

        case 'update-profile':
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
            $profiles = $db->where('profiles', 'user_id', $userId);
            if (empty($profiles)) {
                echo json_encode(['success' => false, 'message' => 'Profile not found']);
                exit;
            }

            $profile = $profiles[0];
            $updateData = [];

            if (isset($input['name']) && !empty(trim($input['name']))) {
                $updateData['name'] = sanitize(trim($input['name']));
                $_SESSION['user_name'] = $updateData['name'];
            }
            if (isset($input['email']) && !empty(trim($input['email']))) {
                $newEmail = strtolower(trim($input['email']));
                if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
                    exit;
                }
                if ($newEmail !== strtolower($profile['email'] ?? '')) {
                    $existingProfiles = $db->getAll('profiles');
                    foreach ($existingProfiles as $ep) {
                        if (strtolower($ep['email']) === $newEmail && $ep['user_id'] !== $userId) {
                            echo json_encode(['success' => false, 'message' => 'This email is already in use by another account']);
                            exit;
                        }
                    }
                    $updateData['email'] = $newEmail;
                    $_SESSION['user_email'] = $newEmail;
                }
            }
            if (isset($input['mobile'])) {
                $updateData['mobile'] = sanitize(trim($input['mobile']));
            }
            if (isset($input['language_preference']) && in_array($input['language_preference'], ['en', 'hi'])) {
                $updateData['language_preference'] = $input['language_preference'];
                $_SESSION['lang'] = $input['language_preference'];
            }
            if (isset($input['aadhar_number'])) {
                $updateData['aadhar_number'] = sanitize(trim($input['aadhar_number']));
            }
            if (isset($input['father_name'])) {
                $updateData['father_name'] = sanitize(trim($input['father_name']));
            }
            if (isset($input['registration_number']) && ($_SESSION['role'] ?? '') === 'admin') {
                $updateData['registration_number'] = sanitize(trim($input['registration_number']));
            }
            if (isset($_FILES['avatar'])) {
                if ($_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                    $avatarPath = uploadFile($_FILES['avatar'], 'avatars', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
                    if ($avatarPath) {
                        $updateData['avatar_url'] = $avatarPath;
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to upload avatar. Please use JPEG, PNG, GIF or WebP format (max 10MB).']);
                        exit;
                    }
                } elseif ($_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $errorMessages = [
                        UPLOAD_ERR_INI_SIZE => 'File too large (server limit)',
                        UPLOAD_ERR_FORM_SIZE => 'File too large (form limit)',
                        UPLOAD_ERR_PARTIAL => 'File upload incomplete',
                        UPLOAD_ERR_NO_TMP_DIR => 'Server temp directory missing',
                        UPLOAD_ERR_CANT_WRITE => 'Failed to write file',
                    ];
                    $errMsg = $errorMessages[$_FILES['avatar']['error']] ?? 'Upload error code: ' . $_FILES['avatar']['error'];
                    echo json_encode(['success' => false, 'message' => $errMsg]);
                    exit;
                }
            }

            if (!empty($updateData)) {
                $db->update('profiles', $profile['id'], $updateData);
            }

            echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
            break;

        case 'upload-document':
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
            $profiles = $db->where('profiles', 'user_id', $userId);
            if (empty($profiles)) {
                echo json_encode(['success' => false, 'message' => 'Profile not found']);
                exit;
            }

            $profile = $profiles[0];

            if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'No file uploaded']);
                exit;
            }

            $docPath = uploadFile($_FILES['document'], 'documents', ['image/jpeg', 'image/png', 'application/pdf']);
            if (!$docPath) {
                echo json_encode(['success' => false, 'message' => 'Invalid file format. Use JPEG, PNG or PDF']);
                exit;
            }

            $documents = json_decode($profile['documents'] ?? '[]', true);
            if (!is_array($documents)) $documents = [];
            $documents[] = $docPath;

            $db->update('profiles', $profile['id'], ['documents' => json_encode($documents)]);
            echo json_encode(['success' => true, 'message' => 'Document uploaded successfully']);
            break;

        case 'change-password':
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

            $currentPassword = $input['current_password'] ?? '';
            $newPassword = $input['new_password'] ?? '';

            if (empty($currentPassword) || empty($newPassword)) {
                echo json_encode(['success' => false, 'message' => 'All fields are required']);
                exit;
            }

            if (strlen($newPassword) < 8) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            $profiles = $db->where('profiles', 'user_id', $userId);
            if (empty($profiles)) {
                echo json_encode(['success' => false, 'message' => 'Profile not found']);
                exit;
            }

            $profile = $profiles[0];
            if (!password_verify($currentPassword, $profile['password_hash'])) {
                echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
                exit;
            }

            $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
            $db->update('profiles', $profile['id'], ['password_hash' => $newHash]);

            echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
            break;

        case 'admin_update_student':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }
            $targetUserId = $input['user_id'] ?? '';
            if (empty($targetUserId)) {
                echo json_encode(['success' => false, 'message' => 'Student ID required']);
                exit;
            }
            $targetProfiles = $db->where('profiles', 'user_id', $targetUserId);
            if (empty($targetProfiles)) {
                echo json_encode(['success' => false, 'message' => 'Student not found']);
                exit;
            }
            $studentUpdateData = [];
            if (isset($input['father_name'])) {
                $studentUpdateData['father_name'] = sanitize(trim($input['father_name']));
            }
            if (isset($input['registration_number'])) {
                $studentUpdateData['registration_number'] = sanitize(trim($input['registration_number']));
            }
            if (!empty($studentUpdateData)) {
                $db->update('profiles', $targetProfiles[0]['id'], $studentUpdateData);
            }
            echo json_encode(['success' => true, 'message' => 'Student updated successfully']);
            break;

        case 'approve_student':
        case 'block_student':
        case 'delete_student':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $studentId = $input['user_id'] ?? '';
            if (empty($studentId)) {
                echo json_encode(['success' => false, 'message' => 'Student ID required']);
                exit;
            }

            $profiles = $db->where('profiles', 'user_id', $studentId);
            if (empty($profiles)) {
                echo json_encode(['success' => false, 'message' => 'Student not found']);
                exit;
            }

            if ($action === 'approve_student') {
                $db->update('profiles', $profiles[0]['id'], ['is_approved' => 'true']);
                echo json_encode(['success' => true, 'message' => 'Student approved successfully']);
            } elseif ($action === 'block_student') {
                $db->update('profiles', $profiles[0]['id'], ['is_approved' => 'false']);
                echo json_encode(['success' => true, 'message' => 'Student blocked successfully']);
            } else {
                $db->delete('profiles', $profiles[0]['id']);
                $roles = $db->where('user_roles', 'user_id', $studentId);
                foreach ($roles as $r) {
                    $db->delete('user_roles', $r['id']);
                }
                echo json_encode(['success' => true, 'message' => 'Student deleted successfully']);
            }
            break;

        case 'update_admission':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $admissionId = $input['id'] ?? '';
            $status = $input['status'] ?? '';
            $remarks = $input['remarks'] ?? '';

            if (empty($admissionId) || empty($status)) {
                echo json_encode(['success' => false, 'message' => 'ID and status required']);
                exit;
            }

            $admission = $db->getById('admission_applications', $admissionId);
            if (!$admission) {
                echo json_encode(['success' => false, 'message' => 'Application not found']);
                exit;
            }

            $db->update('admission_applications', $admissionId, ['status' => $status, 'remarks' => $remarks]);
            echo json_encode(['success' => true, 'message' => 'Application updated successfully']);
            break;

        case 'save_settings':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $settings = $db->getAll('site_settings');
            $updateData = [];
            $formData = !empty($_POST) ? $_POST : $input;
            $fields = ['site_name', 'contact_email', 'contact_phone', 'contact_address', 'location_map_url', 'seo_title', 'seo_description', 'seo_keywords', 'active_theme', 'homepage_template', 'elevenlabs_api_key', 'elevenlabs_voice_id', 'elevenlabs_model', 'tts_provider', 'google_tts_api_key', 'google_tts_voice_type', 'google_tts_voice_name', 'google_tts_speaking_rate', 'edge_tts_voice', 'edge_tts_rate', 'inworld_api_keys', 'chat_enabled', 'chat_bot_name', 'chat_welcome_message', 'chat_default_language', 'inworld_workspace', 'inworld_character', 'ticker_enabled', 'ticker_text', 'tts_enabled_languages'];
            $allowedTemplates = ['classic', 'corporate', 'gradient', 'minimal', 'dark'];
            foreach ($fields as $f) {
                if (isset($formData[$f])) {
                    $val = $formData[$f];
                    if ($f === 'elevenlabs_api_key' || $f === 'inworld_api_keys') {
                        $keys = array_filter(array_map('trim', preg_split('/[\r\n]+/', $val)));
                        $val = implode('|', $keys);
                    }
                    if ($f === 'homepage_template' && !in_array($val, $allowedTemplates)) {
                        $val = 'classic';
                    }
                    if ($f === 'tts_enabled_languages') {
                        $codes = is_array($val) ? $val : explode('|', $val);
                        $allowed = [
                            'en','hi','ta','te','bn','mr','gu','kn','ml','pa','or','as','ur','ne','si',
                            'kok','sa','mai','ks','sd','mni','sat','brx',
                            'zh','ja','ko','id','ms','fil','th','vi','my','km','lo','jv','su','ceb','mg',
                            'ar','fa','he','ku','ps','uz','kk','az','tg','ky','tk',
                            'fr','es','de','pt','it','ru','pl','nl','tr','sv','uk','da','fi','nb',
                            'cs','el','ro','hu','sk','bg','hr','af','ca','sq','hy','be','bs',
                            'et','eu','gl','ka','is','ga','lv','lt','mk','mt','mn','sr','sl','cy','lb','eo',
                            'sw','am','ha','yo','ig','zu','xh','so','ny','rw','sn','st',
                        ];
                        $codes = array_values(array_intersect(array_map('trim', $codes), $allowed));
                        $val = implode('|', $codes);
                    }
                    $updateData[$f] = sanitize($val);
                }
            }

            if (!isset($formData['tts_enabled_languages'])) {
                $updateData['tts_enabled_languages'] = '';
            }

            // Dynamic social links from key[]/val[] pairs
            $socialLinksArr = [];
            if (!empty($_POST['social_link_key']) && is_array($_POST['social_link_key'])) {
                $keys = $_POST['social_link_key'];
                $vals = $_POST['social_link_val'] ?? [];
                foreach ($keys as $i => $k) {
                    $k = trim(preg_replace('/[^a-z0-9_\-]/i', '', $k));
                    $v = trim($vals[$i] ?? '');
                    if ($k !== '' && $v !== '') {
                        $socialLinksArr[$k] = $v;
                    }
                }
            } else {
                // Fallback: legacy hardcoded fields
                foreach (['facebook','twitter','linkedin','youtube'] as $p) {
                    $v = trim($formData['social_' . $p] ?? '');
                    if ($v !== '') $socialLinksArr[$p] = $v;
                }
            }
            $updateData['social_links'] = json_encode($socialLinksArr);
            $updateData['updated_at'] = date('Y-m-d H:i:s');

            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $logoUrl = uploadFile($_FILES['logo'], 'img', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml']);
                if ($logoUrl) {
                    $updateData['logo_url'] = $logoUrl;
                    // Sync logo to certificate_settings so cert builder picks it up
                    $certSettings = $db->getAll('certificate_settings');
                    if (!empty($certSettings)) {
                        $db->update('certificate_settings', $certSettings[0]['id'], ['logo_url' => $logoUrl]);
                    }
                }
            }

            // Handle signature upload → save to certificate_settings
            $sigCertData = [];
            if (isset($_FILES['signature']) && $_FILES['signature']['error'] === UPLOAD_ERR_OK) {
                $sigUrl = uploadFile($_FILES['signature'], 'cert-uploads', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml']);
                if ($sigUrl) {
                    $sigCertData['signature_url'] = $sigUrl;
                }
            } elseif (isset($_POST['existing_signature_url']) && $_POST['existing_signature_url'] === '') {
                // User clicked "Remove Signature"
                $sigCertData['signature_url'] = '';
            }
            // Handle second signature upload
            if (isset($_FILES['signature_2']) && $_FILES['signature_2']['error'] === UPLOAD_ERR_OK) {
                $sigUrl2 = uploadFile($_FILES['signature_2'], 'cert-uploads', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml']);
                if ($sigUrl2) {
                    $sigCertData['signature_url_2'] = $sigUrl2;
                }
            } elseif (isset($_POST['existing_signature_url_2']) && $_POST['existing_signature_url_2'] === '') {
                $sigCertData['signature_url_2'] = '';
            }
            if (!empty($sigCertData)) {
                $certSettings = $db->getAll('certificate_settings');
                if (!empty($certSettings)) {
                    $db->update('certificate_settings', $certSettings[0]['id'], $sigCertData);
                } else {
                    $db->insert('certificate_settings', $sigCertData);
                }
            }

            $csvPath = __DIR__ . '/../data/site_settings.csv';
            if (file_exists($csvPath)) {
                $csvHandle = fopen($csvPath, 'r');
                if ($csvHandle !== false) {
                    $existingHeaders = fgetcsv($csvHandle);
                    fclose($csvHandle);
                    if (is_array($existingHeaders) && !in_array('tts_enabled_languages', array_map('trim', $existingHeaders))) {
                        $allRows = [];
                        $readHandle = fopen($csvPath, 'r');
                        $headers = fgetcsv($readHandle);
                        while (($row = fgetcsv($readHandle)) !== false) {
                            $allRows[] = $row;
                        }
                        fclose($readHandle);
                        $headers[] = 'tts_enabled_languages';
                        $writeHandle = fopen($csvPath, 'w');
                        if ($writeHandle !== false) {
                            fputcsv($writeHandle, $headers);
                            foreach ($allRows as $row) {
                                $row[] = '';
                                fputcsv($writeHandle, $row);
                            }
                            fclose($writeHandle);
                        }
                    }
                }
            }

            if (!empty($settings)) {
                $db->update('site_settings', $settings[0]['id'], $updateData);
            } else {
                $updateData['id'] = 's1';
                $db->insert('site_settings', $updateData);
            }
            echo json_encode(['success' => true, 'message' => 'Settings saved successfully']);
            break;

        case 'select_logo':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }
            $logoUrl = $input['logo_url'] ?? '';
            if (empty($logoUrl) || !preg_match('#^/uploads/(logos|img)/.+\.(png|jpg|jpeg|webp|gif|svg)$#i', $logoUrl)) {
                echo json_encode(['success' => false, 'message' => 'Invalid logo path']);
                exit;
            }
            $realPath = __DIR__ . '/../' . ltrim($logoUrl, '/');
            if (!file_exists($realPath)) {
                echo json_encode(['success' => false, 'message' => 'Logo file not found']);
                exit;
            }
            $settings = $db->getAll('site_settings');
            if (!empty($settings)) {
                $db->update('site_settings', $settings[0]['id'], ['logo_url' => $logoUrl, 'updated_at' => date('Y-m-d H:i:s')]);
            } else {
                $db->insert('site_settings', ['id' => 's1', 'logo_url' => $logoUrl, 'updated_at' => date('Y-m-d H:i:s')]);
            }
            echo json_encode(['success' => true, 'message' => 'Logo updated successfully', 'logo_url' => $logoUrl]);
            break;

        case 'save_payment_gateway':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $gatewayName = $input['gateway_name'] ?? '';
            $apiKey = $input['api_key'] ?? '';
            $apiSecret = $input['api_secret'] ?? '';
            $isActive = $input['is_active'] ?? 'false';
            $mode = $input['mode'] ?? 'test';

            $existing = $db->where('payment_settings', 'gateway_name', $gatewayName);
            $data = [
                'gateway_name' => $gatewayName,
                'api_key' => $apiKey,
                'api_secret' => $apiSecret,
                'is_active' => $isActive,
                'mode' => $mode,
            ];

            if (!empty($existing)) {
                $db->update('payment_settings', $existing[0]['id'], $data);
            } else {
                $data['id'] = 'pg' . generateUUID();
                $data['created_at'] = date('Y-m-d H:i:s');
                $db->insert('payment_settings', $data);
            }
            echo json_encode(['success' => true, 'message' => 'Payment gateway saved successfully']);
            break;

        case 'save_email_settings':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $emailSettings = $db->getAll('email_settings');
            $data = [
                'smtp_host' => $input['smtp_host'] ?? '',
                'smtp_port' => $input['smtp_port'] ?? '587',
                'smtp_user' => $input['smtp_user'] ?? '',
                'smtp_password' => $input['smtp_password'] ?? '',
                'from_email' => $input['from_email'] ?? '',
                'from_name' => $input['from_name'] ?? '',
                'is_active' => $input['is_active'] ?? 'false',
                'enable_welcome' => $input['enable_welcome'] ?? 'true',
                'enable_enrollment' => $input['enable_enrollment'] ?? 'true',
                'enable_exam_result' => $input['enable_exam_result'] ?? 'true',
                'enable_certificate' => $input['enable_certificate'] ?? 'true',
            ];

            if (!empty($emailSettings)) {
                $db->update('email_settings', $emailSettings[0]['id'], $data);
            } else {
                $data['id'] = 'es1';
                $data['created_at'] = date('Y-m-d H:i:s');
                $db->insert('email_settings', $data);
            }
            echo json_encode(['success' => true, 'message' => 'Email settings saved successfully']);
            break;

        case 'test_email':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $testTo = sanitize($input['email'] ?? '');
            if (empty($testTo) || !filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Valid email address required']);
                exit;
            }
            $mailer = new Mailer($db);
            if (!$mailer->isActive()) {
                echo json_encode(['success' => false, 'message' => 'Email is not active. Enable it first.']);
                exit;
            }
            $testResult = $mailer->sendTestEmail($testTo);
            if ($testResult['success']) {
                echo json_encode(['success' => true, 'message' => 'Test email sent successfully to ' . $testTo]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed: ' . ($testResult['error'] ?? 'Unknown error')]);
            }
            break;

        case 'save_whatsapp_settings':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $waSettings = $db->getAll('whatsapp_settings');
            $data = [
                'provider' => $input['provider'] ?? 'ultramsg',
                'api_url' => $input['api_url'] ?? '',
                'api_token' => $input['api_token'] ?? '',
                'instance_id' => $input['instance_id'] ?? '',
                'is_active' => $input['is_active'] ?? 'false',
            ];

            if (!empty($waSettings)) {
                $db->update('whatsapp_settings', $waSettings[0]['id'], $data);
            } else {
                $data['id'] = 'ws1';
                $data['created_at'] = date('Y-m-d H:i:s');
                $db->insert('whatsapp_settings', $data);
            }
            echo json_encode(['success' => true, 'message' => 'WhatsApp settings saved successfully']);
            break;

        case 'create_template':
        case 'update_template':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $tplData = [
                'name' => sanitize($input['name'] ?? ''),
                'content' => $input['content'] ?? '',
                'variables' => $input['variables'] ?? '',
                'is_active' => $input['is_active'] ?? 'true',
            ];

            if ($action === 'update_template' && !empty($input['id'])) {
                $db->update('whatsapp_templates', $input['id'], $tplData);
                echo json_encode(['success' => true, 'message' => 'Template updated']);
            } else {
                $tplData['id'] = 'wt' . generateUUID();
                $tplData['created_at'] = date('Y-m-d H:i:s');
                $db->insert('whatsapp_templates', $tplData);
                echo json_encode(['success' => true, 'message' => 'Template created']);
            }
            break;

        case 'delete_template':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $tplId = $input['id'] ?? '';
            if (!empty($tplId)) {
                $db->delete('whatsapp_templates', $tplId);
                echo json_encode(['success' => true, 'message' => 'Template deleted']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Template ID required']);
            }
            break;

        case 'send_broadcast':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $templateId = $input['template_id'] ?? '';
            $recipients = $input['recipients'] ?? '';
            $recipientList = array_filter(array_map('trim', explode(',', $recipients)));

            $broadcastData = [
                'id' => 'wb' . generateUUID(),
                'template_id' => $templateId,
                'recipients' => $recipients,
                'sent_count' => (string) count($recipientList),
                'failed_count' => '0',
                'status' => 'sent',
                'sent_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
            ];
            $db->insert('whatsapp_broadcasts', $broadcastData);
            echo json_encode(['success' => true, 'message' => 'Broadcast sent to ' . count($recipientList) . ' recipients']);
            break;

        case 'save_permissions':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $permissions = $input['permissions'] ?? [];
            if (empty($permissions)) {
                echo json_encode(['success' => false, 'message' => 'No permissions data']);
                exit;
            }

            $roles = ['admin', 'instructor', 'student'];
            $modulesList = ['dashboard', 'courses', 'exams', 'certificates', 'live_classes', 'payments', 'admissions', 'reports', 'settings', 'students', 'permissions'];
            $permTypes = ['can_view', 'can_create', 'can_edit', 'can_delete'];

            $existingPerms = $db->getAll('permissions');
            $permMap = [];
            foreach ($existingPerms as $ep) {
                $permMap[($ep['role'] ?? '') . '_' . ($ep['module'] ?? '')] = $ep;
            }

            foreach ($roles as $role) {
                foreach ($modulesList as $mod) {
                    $key = $role . '_' . $mod;
                    $data = [
                        'role' => $role,
                        'module' => $mod,
                        'can_view' => (($permissions[$role][$mod]['can_view'] ?? '') === 'true') ? 'true' : 'false',
                        'can_create' => (($permissions[$role][$mod]['can_create'] ?? '') === 'true') ? 'true' : 'false',
                        'can_edit' => (($permissions[$role][$mod]['can_edit'] ?? '') === 'true') ? 'true' : 'false',
                        'can_delete' => (($permissions[$role][$mod]['can_delete'] ?? '') === 'true') ? 'true' : 'false',
                    ];

                    if (isset($permMap[$key])) {
                        $db->update('permissions', $permMap[$key]['id'], $data);
                    } else {
                        $data['id'] = 'pm' . generateUUID();
                        $data['created_at'] = date('Y-m-d H:i:s');
                        $db->insert('permissions', $data);
                    }
                }
            }

            echo json_encode(['success' => true, 'message' => 'Permissions saved successfully']);
            break;

        case 'bulk_approve_students':
        case 'bulk_block_students':
        case 'bulk_delete_students':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $userIds = $input['user_ids'] ?? [];
            if (empty($userIds) || !is_array($userIds)) {
                echo json_encode(['success' => false, 'message' => 'No students selected']);
                exit;
            }

            $successCount = 0;
            foreach ($userIds as $sid) {
                $sid = sanitize($sid);
                $profiles = $db->where('profiles', 'user_id', $sid);
                if (empty($profiles)) continue;

                if ($action === 'bulk_approve_students') {
                    $db->update('profiles', $profiles[0]['id'], ['is_approved' => 'true']);
                    $successCount++;
                } elseif ($action === 'bulk_block_students') {
                    $db->update('profiles', $profiles[0]['id'], ['is_approved' => 'false']);
                    $successCount++;
                } else {
                    $db->delete('profiles', $profiles[0]['id']);
                    $roles = $db->where('user_roles', 'user_id', $sid);
                    foreach ($roles as $r) {
                        $db->delete('user_roles', $r['id']);
                    }
                    $successCount++;
                }
            }

            $actionLabel = str_replace('bulk_', '', str_replace('_students', '', $action));
            $actionLabel = $actionLabel === 'delete' ? 'deleted' : ($actionLabel === 'approve' ? 'approved' : 'blocked');
            echo json_encode(['success' => true, 'message' => $successCount . ' student(s) ' . $actionLabel . ' successfully']);
            break;

        case 'bulk_enroll':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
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

            $enrolledCount = 0;
            $skippedCount = 0;
            foreach ($userIds as $uid) {
                $uid = sanitize($uid);
                $existing = $db->where('enrollments', 'user_id', $uid);
                $alreadyEnrolled = false;
                foreach ($existing as $e) {
                    if ($e['course_id'] === $courseId) {
                        $alreadyEnrolled = true;
                        break;
                    }
                }
                if ($alreadyEnrolled) {
                    $skippedCount++;
                    continue;
                }
                $db->insert('enrollments', [
                    'user_id' => $uid,
                    'course_id' => $courseId,
                    'status' => 'active',
                    'payment_status' => 'paid',
                    'enrolled_at' => date('Y-m-d H:i:s'),
                ]);
                $enrolledCount++;
            }

            $msg = $enrolledCount . ' student(s) enrolled successfully';
            if ($skippedCount > 0) $msg .= ', ' . $skippedCount . ' already enrolled';
            echo json_encode(['success' => true, 'message' => $msg]);
            break;

        case 'export_students':
            if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Admin access required']);
                exit;
            }

            $csrfToken = $input['csrf_token'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Invalid security token']);
                exit;
            }

            $allProfiles = $db->getAll('profiles');
            $userRoles = $db->getAll('user_roles');
            $rolesMap = [];
            foreach ($userRoles as $ur) {
                $rolesMap[$ur['user_id']] = $ur['role'];
            }
            $students = [];
            foreach ($allProfiles as $p) {
                $role = $rolesMap[$p['user_id'] ?? ''] ?? 'student';
                if ($role === 'student') {
                    $students[] = $p;
                }
            }

            header_remove('Content-Type');
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="students_export_' . date('Y-m-d') . '.csv"');
            header('Pragma: no-cache');
            header('Expires: 0');

            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($output, ['#', 'Full Name', 'Email', 'Mobile', 'Father Name', 'Registration No', 'Status', 'Joined Date']);

            $i = 1;
            foreach ($students as $s) {
                fputcsv($output, [
                    $i++,
                    $s['name'] ?? '',
                    $s['email'] ?? '',
                    $s['mobile'] ?? '',
                    $s['father_name'] ?? '',
                    $s['registration_number'] ?? '',
                    ($s['is_approved'] ?? '') === 'true' ? 'Approved' : 'Pending',
                    isset($s['created_at']) ? date('Y-m-d', strtotime($s['created_at'])) : ''
                ]);
            }
            fclose($output);
            exit;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
