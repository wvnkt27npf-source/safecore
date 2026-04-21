<?php
/**
 * ActivityLog — lightweight append-only activity logger.
 * Stores rows in data/activity_logs.csv with auto-rotation at 2000 entries.
 *
 * Usage:
 *   ActivityLog::log('enrollment', 'Student enrolled in First Aid', 'course', 'course-id-xyz');
 */
class ActivityLog
{
    const FILE       = __DIR__ . '/../data/activity_logs.csv';
    const MAX_ROWS   = 2000;
    const HEADERS    = ['id', 'timestamp', 'user_id', 'user_name', 'role', 'action', 'description', 'entity_type', 'entity_id', 'ip_address'];

    /**
     * Append one activity log entry.
     *
     * @param string $action      Short machine key, e.g. 'login', 'enrollment', 'cert_issued'
     * @param string $description Human-readable sentence describing the event
     * @param string $entityType  Type of the related entity (course, certificate, payment, etc.)
     * @param string $entityId    ID of the related entity (may be empty)
     */
    public static function log(
        string $action,
        string $description,
        string $entityType = '',
        string $entityId   = ''
    ): void {
        try {
            $userId   = $_SESSION['user_id']   ?? '';
            $userName = $_SESSION['user_name'] ?? 'System';
            $role     = $_SESSION['role']      ?? 'system';
            $ip       = $_SERVER['HTTP_X_FORWARDED_FOR']
                     ?? $_SERVER['REMOTE_ADDR']
                     ?? '';
            /* Trim forwarded IPs to just the first address */
            if (strpos($ip, ',') !== false) {
                $ip = trim(explode(',', $ip)[0]);
            }

            $row = [
                self::generateId(),
                date('Y-m-d H:i:s'),
                $userId,
                $userName,
                $role,
                $action,
                $description,
                $entityType,
                $entityId,
                $ip,
            ];

            self::appendRow($row);
        } catch (Throwable $e) {
            /* Logging must never break the application */
        }
    }

    /* ─── private helpers ─── */

    private static function generateId(): string
    {
        return substr(md5(uniqid('', true)), 0, 12);
    }

    private static function appendRow(array $row): void
    {
        $file = self::FILE;

        $handle = fopen($file, file_exists($file) ? 'r+' : 'w');
        if ($handle === false) {
            return;
        }

        flock($handle, LOCK_EX);

        /* Read existing rows */
        $existingHeaders = [];
        $rows = [];

        if (filesize($file) > 0) {
            rewind($handle);
            $existingHeaders = fgetcsv($handle) ?: [];
            $existingHeaders = array_map('trim', $existingHeaders);
            while (($r = fgetcsv($handle)) !== false) {
                $rows[] = $r;
            }
        }

        /* Auto-rotate: keep only the newest (MAX_ROWS - 1) rows */
        if (count($rows) >= self::MAX_ROWS) {
            $rows = array_slice($rows, -(self::MAX_ROWS - 1));
        }

        /* Add new row */
        $rows[] = $row;

        /* Rewrite file */
        rewind($handle);
        ftruncate($handle, 0);
        fputcsv($handle, self::HEADERS);
        foreach ($rows as $r) {
            fputcsv($handle, $r);
        }

        flock($handle, LOCK_UN);
        fclose($handle);
    }

    /**
     * Read all log rows, newest first.
     * Each row is an associative array keyed by HEADERS.
     */
    public static function readAll(): array
    {
        $file = self::FILE;
        if (!file_exists($file) || filesize($file) === 0) {
            return [];
        }

        $handle = fopen($file, 'r');
        if (!$handle) {
            return [];
        }

        flock($handle, LOCK_SH);
        $headers = fgetcsv($handle);
        if (!$headers) {
            flock($handle, LOCK_UN);
            fclose($handle);
            return [];
        }
        $headers = array_map('trim', $headers);

        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) >= count($headers)) {
                $rows[] = array_combine($headers, array_slice($row, 0, count($headers)));
            }
        }
        flock($handle, LOCK_UN);
        fclose($handle);

        return array_reverse($rows);
    }

    /**
     * Delete all log entries.
     */
    public static function clearAll(): bool
    {
        $file = self::FILE;
        $handle = fopen($file, 'w');
        if (!$handle) {
            return false;
        }
        flock($handle, LOCK_EX);
        fputcsv($handle, self::HEADERS);
        flock($handle, LOCK_UN);
        fclose($handle);
        return true;
    }
}
