<?php

class Auth {
    private CsvDatabase $db;

    public function __construct(CsvDatabase $db) {
        $this->db = $db;
    }

    public function register(string $name, string $email, string $mobile, string $password, string $aadharNumber = '', string $fatherName = ''): array|false {
        $existing = $this->db->where('profiles', 'email', $email);
        if (!empty($existing)) {
            return false;
        }

        $userId = generateUUID();
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        $profile = $this->db->insert('profiles', [
            'user_id' => $userId,
            'name' => $name,
            'email' => $email,
            'mobile' => $mobile,
            'password_hash' => $passwordHash,
            'avatar_url' => '',
            'language_preference' => DEFAULT_LANG,
            'is_approved' => 'true',
            'aadhar_number' => $aadharNumber,
            'documents' => '[]',
            'father_name' => $fatherName,
            'registration_number' => '',
        ]);

        $this->db->insert('user_roles', [
            'user_id' => $userId,
            'role' => 'student',
        ]);

        global $analytics;
        if (isset($analytics)) {
            try { $analytics->trackEvent('registration', $userId); } catch (Throwable $e) {}
        }

        return $profile;
    }

    public function login(string $email, string $password): bool {
        $profiles = $this->db->where('profiles', 'email', $email);
        if (empty($profiles)) {
            return false;
        }

        $user = $profiles[0];

        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }

        if (isset($user['is_approved']) && $user['is_approved'] !== 'true') {
            return false;
        }

        $roles = $this->db->where('user_roles', 'user_id', $user['user_id']);
        $role = !empty($roles) ? $roles[0]['role'] : 'student';

        $this->invalidatePreviousSession($user['user_id']);

        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role'] = $role;
        $_SESSION['user_name'] = $user['name'];

        $this->registerActiveSession($user['user_id'], session_id());

        global $analytics;
        if (isset($analytics)) {
            try { $analytics->trackEvent('login', $user['user_id']); } catch (Throwable $e) {}
        }

        return true;
    }

    public function logout(): void {
        if (isset($_SESSION['user_id'])) {
            $this->clearActiveSession($_SESSION['user_id'], session_id());
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
    }

    public function getCurrentUser(): ?array {
        if (!$this->isLoggedIn()) {
            return null;
        }

        $profiles = $this->db->where('profiles', 'user_id', $_SESSION['user_id']);
        if (empty($profiles)) {
            return null;
        }
        $profile = $profiles[0];
        if (!empty($profile['avatar_url'])) {
            $diskPath = defined('BASE_PATH') ? BASE_PATH . $profile['avatar_url'] : ltrim($profile['avatar_url'], '/');
            if (!file_exists($diskPath)) {
                $profile['avatar_url'] = '';
            }
        }
        return $profile;
    }

    public function hasRole(string $role): bool {
        if (!$this->isLoggedIn()) {
            return false;
        }

        $roles = $this->db->where('user_roles', 'user_id', $_SESSION['user_id']);
        foreach ($roles as $r) {
            if ($r['role'] === $role) {
                return true;
            }
        }
        return false;
    }

    public function requireAuth(?string $role = null): void {
        if (!$this->isLoggedIn()) {
            if ($this->sessionKicked) {
                redirect('/auth/login?session_kicked=1');
            }
            flash('error', 'Please login to continue.');
            redirect('/auth/login');
        }

        if ($role !== null && !$this->hasRole($role)) {
            flash('error', 'You do not have permission to access this page.');
            redirect('/');
        }
    }

    public function generateOTP(string $email, string $purpose): string {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = date('Y-m-d H:i:s', time() + 600);

        $this->db->insert('otp_codes', [
            'email' => $email,
            'otp' => $otp,
            'purpose' => $purpose,
            'expires_at' => $expiresAt,
            'is_used' => 'false',
        ]);

        return $otp;
    }

    public function verifyOTP(string $email, string $otp, string $purpose): bool {
        $codes = $this->db->where('otp_codes', 'email', $email);

        foreach ($codes as $code) {
            if ($code['otp'] === $otp
                && $code['purpose'] === $purpose
                && $code['is_used'] === 'false'
                && strtotime($code['expires_at']) > time()
            ) {
                $this->db->update('otp_codes', $code['id'], ['is_used' => 'true']);
                return true;
            }
        }

        return false;
    }

    public function resetPassword(string $email, string $newPassword): bool {
        $profiles = $this->db->where('profiles', 'email', $email);
        if (empty($profiles)) {
            return false;
        }

        $user = $profiles[0];
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        return $this->db->update('profiles', $user['id'], ['password_hash' => $hash]);
    }

    public function isLoggedIn(): bool {
        if (!empty($_SESSION['session_kicked'])) {
            $this->sessionKicked = true;
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params['path'], $params['domain'],
                    $params['secure'], $params['httponly']
                );
            }
            session_destroy();
            return false;
        }

        if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            return false;
        }

        if (!empty($_SESSION['is_impersonating'])) {
            return true;
        }

        $activeSessionId = $this->getActiveSession($_SESSION['user_id']);
        if ($activeSessionId !== null && $activeSessionId !== session_id()) {
            $this->sessionKicked = true;
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params['path'], $params['domain'],
                    $params['secure'], $params['httponly']
                );
            }
            session_destroy();
            return false;
        }

        return true;
    }

    public bool $sessionKicked = false;

    private function getSessionsFile(): string {
        return DATA_DIR . '/active_sessions.csv';
    }

    private function withSessionFileLock(callable $callback) {
        $file = $this->getSessionsFile();
        $lockFile = $file . '.lock';
        $lockHandle = fopen($lockFile, 'c');
        if ($lockHandle === false) {
            return $callback([]);
        }
        flock($lockHandle, LOCK_EX);

        $sessions = [];
        if (file_exists($file) && filesize($file) > 0) {
            $handle = fopen($file, 'r');
            if ($handle !== false) {
                $headers = fgetcsv($handle);
                if ($headers !== false) {
                    while (($row = fgetcsv($handle)) !== false) {
                        if (count($row) >= 2) {
                            $sessions[$row[0]] = $row[1];
                        }
                    }
                }
                fclose($handle);
            }
        }

        $result = $callback($sessions);

        if (is_array($result)) {
            $handle = fopen($file, 'w');
            if ($handle !== false) {
                fputcsv($handle, ['user_id', 'session_id']);
                foreach ($result as $uid => $sid) {
                    fputcsv($handle, [$uid, $sid]);
                }
                fclose($handle);
            }
        }

        flock($lockHandle, LOCK_UN);
        fclose($lockHandle);
        return $result;
    }

    private function registerActiveSession(string $userId, string $sessionId): void {
        $this->withSessionFileLock(function(array $sessions) use ($userId, $sessionId) {
            $sessions[$userId] = $sessionId;
            return $sessions;
        });
    }

    private function getActiveSession(string $userId): ?string {
        $result = null;
        $this->withSessionFileLock(function(array $sessions) use ($userId, &$result) {
            $result = $sessions[$userId] ?? null;
            return null;
        });
        return $result;
    }

    private function invalidatePreviousSession(string $userId): void {
        $oldSessionId = null;
        $this->withSessionFileLock(function(array $sessions) use ($userId, &$oldSessionId) {
            $oldSessionId = $sessions[$userId] ?? null;
            return null;
        });
        if ($oldSessionId && $oldSessionId !== session_id()) {
            $sessionDir = ini_get('session.save_path');
            if ($sessionDir) {
                $sessionFile = $sessionDir . '/sess_' . $oldSessionId;
                if (file_exists($sessionFile)) {
                    file_put_contents($sessionFile, 'session_kicked|b:1;', LOCK_EX);
                }
            }
        }
    }

    private function clearActiveSession(string $userId, string $currentSessionId): void {
        $this->withSessionFileLock(function(array $sessions) use ($userId, $currentSessionId) {
            if (isset($sessions[$userId]) && $sessions[$userId] === $currentSessionId) {
                unset($sessions[$userId]);
            }
            return $sessions;
        });
    }

}
