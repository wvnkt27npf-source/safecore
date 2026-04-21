<?php

class Analytics {
    private CsvDatabase $db;
    private string $pageViewsFile;
    private string $eventsFile;

    public function __construct(CsvDatabase $db) {
        $this->db = $db;
        $this->pageViewsFile = DATA_DIR . '/page_views.csv';
        $this->eventsFile = DATA_DIR . '/analytics_events.csv';
        $this->ensureFiles();
    }

    private function ensureFiles(): void {
        if (!file_exists($this->pageViewsFile)) {
            file_put_contents($this->pageViewsFile, "id,page_url,ip_hash,user_agent,device_type,browser,os,referrer_url,referrer_domain,referrer_type,user_id,session_id,created_at\n");
        }
        if (!file_exists($this->eventsFile)) {
            file_put_contents($this->eventsFile, "id,event_type,user_id,metadata,created_at\n");
        }
    }

    public function trackPageView(): void {
        if ($this->isBot()) return;
        if (!empty($_SERVER['HTTP_DNT']) && $_SERVER['HTTP_DNT'] === '1') return;

        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $referrer = $_SERVER['HTTP_REFERER'] ?? '';
        $pageUrl = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $ip = explode(',', $ip)[0];
        $ipHash = hash('sha256', $ip . date('Y-m-d'));

        $device = $this->parseDevice($ua);
        $browser = $this->parseBrowser($ua);
        $os = $this->parseOS($ua);
        $referrerDomain = '';
        $referrerType = 'direct';
        if (!empty($referrer)) {
            $parsed = parse_url($referrer);
            $referrerDomain = $parsed['host'] ?? '';
            $referrerType = $this->classifyReferrer($referrerDomain);
        }

        $sessionId = session_id() ?: '';
        $userId = $_SESSION['user_id'] ?? '';

        $row = [
            generateUUID(),
            $pageUrl,
            $ipHash,
            substr($ua, 0, 500),
            $device,
            $browser,
            $os,
            substr($referrer, 0, 500),
            $referrerDomain,
            $referrerType,
            $userId,
            $sessionId,
            date('Y-m-d H:i:s')
        ];

        $fp = fopen($this->pageViewsFile, 'a');
        if ($fp) {
            flock($fp, LOCK_EX);
            fputcsv($fp, $row);
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    public function trackEvent(string $eventType, string $userId = '', array $metadata = []): void {
        $row = [
            generateUUID(),
            $eventType,
            $userId ?: ($_SESSION['user_id'] ?? ''),
            json_encode($metadata),
            date('Y-m-d H:i:s')
        ];

        $fp = fopen($this->eventsFile, 'a');
        if ($fp) {
            flock($fp, LOCK_EX);
            fputcsv($fp, $row);
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    public function getPageViews(string $from = '', string $to = '', string $page = ''): array {
        $rows = $this->readCsv($this->pageViewsFile);
        return $this->filterByDateRange($rows, $from, $to, 'created_at', $page ? ['page_url' => $page] : []);
    }

    public function getEvents(string $from = '', string $to = '', string $type = ''): array {
        $rows = $this->readCsv($this->eventsFile);
        return $this->filterByDateRange($rows, $from, $to, 'created_at', $type ? ['event_type' => $type] : []);
    }

    public function getOverview(string $from, string $to): array {
        $views = $this->getPageViews($from, $to);
        $totalViews = count($views);
        $uniqueIps = count(array_unique(array_column($views, 'ip_hash')));
        $sessions = array_unique(array_filter(array_column($views, 'session_id')));
        $sessionCount = max(count($sessions), 1);
        $pagesPerSession = $sessionCount > 0 ? round($totalViews / $sessionCount, 1) : 0;

        $events = $this->getEvents($from, $to);
        $totalEvents = count($events);

        $prevDays = (strtotime($to) - strtotime($from)) / 86400;
        $prevFrom = date('Y-m-d', strtotime($from) - ($prevDays * 86400));
        $prevTo = date('Y-m-d', strtotime($from) - 86400);
        $prevViews = $this->getPageViews($prevFrom, $prevTo);
        $prevTotal = count($prevViews);
        $prevUnique = count(array_unique(array_column($prevViews, 'ip_hash')));

        $viewsChange = $prevTotal > 0 ? round((($totalViews - $prevTotal) / $prevTotal) * 100, 1) : 0;
        $visitorsChange = $prevUnique > 0 ? round((($uniqueIps - $prevUnique) / $prevUnique) * 100, 1) : 0;

        return [
            'total_views' => $totalViews,
            'unique_visitors' => $uniqueIps,
            'pages_per_session' => $pagesPerSession,
            'total_events' => $totalEvents,
            'views_change' => $viewsChange,
            'visitors_change' => $visitorsChange,
        ];
    }

    public function getTrafficChart(string $from, string $to): array {
        $views = $this->getPageViews($from, $to);
        $daily = [];
        foreach ($views as $v) {
            $day = substr($v['created_at'] ?? '', 0, 10);
            if ($day) {
                $daily[$day] = ($daily[$day] ?? 0) + 1;
            }
        }

        $result = [];
        $current = strtotime($from);
        $end = strtotime($to);
        while ($current <= $end) {
            $d = date('Y-m-d', $current);
            $result[] = ['date' => $d, 'views' => $daily[$d] ?? 0];
            $current += 86400;
        }
        return $result;
    }

    public function getTrafficSources(string $from, string $to): array {
        $views = $this->getPageViews($from, $to);
        $sources = ['direct' => 0, 'search' => 0, 'social' => 0, 'referral' => 0];
        $domains = [];
        foreach ($views as $v) {
            $type = $v['referrer_type'] ?? 'direct';
            $sources[$type] = ($sources[$type] ?? 0) + 1;
            $dom = $v['referrer_domain'] ?? '';
            if ($dom) {
                $domains[$dom] = ($domains[$dom] ?? 0) + 1;
            }
        }
        arsort($domains);
        return ['summary' => $sources, 'domains' => array_slice($domains, 0, 20, true)];
    }

    public function getPopularPages(string $from, string $to, int $limit = 20): array {
        $views = $this->getPageViews($from, $to);
        $pages = [];
        foreach ($views as $v) {
            $url = $v['page_url'] ?? '';
            $pages[$url] = ($pages[$url] ?? 0) + 1;
        }
        arsort($pages);
        $result = [];
        $i = 0;
        foreach ($pages as $url => $count) {
            if ($i >= $limit) break;
            $result[] = ['page' => $url, 'views' => $count];
            $i++;
        }
        return $result;
    }

    public function getDeviceStats(string $from, string $to): array {
        $views = $this->getPageViews($from, $to);
        $devices = [];
        $browsers = [];
        $oses = [];
        foreach ($views as $v) {
            $d = $v['device_type'] ?? 'unknown';
            $b = $v['browser'] ?? 'unknown';
            $o = $v['os'] ?? 'unknown';
            $devices[$d] = ($devices[$d] ?? 0) + 1;
            $browsers[$b] = ($browsers[$b] ?? 0) + 1;
            $oses[$o] = ($oses[$o] ?? 0) + 1;
        }
        arsort($devices);
        arsort($browsers);
        arsort($oses);
        return [
            'devices' => $devices,
            'browsers' => array_slice($browsers, 0, 10, true),
            'os' => array_slice($oses, 0, 10, true),
        ];
    }

    public function getActiveUsers(): int {
        $sessFile = DATA_DIR . '/active_sessions.csv';
        if (!file_exists($sessFile)) return 0;
        $lines = file($sessFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $count = 0;
        foreach ($lines as $line) {
            $parts = str_getcsv($line);
            if (count($parts) >= 2 && $parts[0] !== 'user_id') {
                $count++;
            }
        }
        return $count;
    }

    public function getRecentEvents(int $limit = 20): array {
        $rows = $this->readCsv($this->eventsFile);
        usort($rows, fn($a, $b) => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''));
        return array_slice($rows, 0, $limit);
    }

    public function getConversionFunnel(string $from, string $to): array {
        $events = $this->getEvents($from, $to);
        $registrations = 0;
        $enrollments = 0;
        $courseStarts = 0;
        $courseCompletes = 0;
        $certifications = 0;
        foreach ($events as $e) {
            switch ($e['event_type'] ?? '') {
                case 'registration': $registrations++; break;
                case 'enrollment': $enrollments++; break;
                case 'course_start': $courseStarts++; break;
                case 'course_complete': $courseCompletes++; break;
                case 'certificate_download': $certifications++; break;
            }
        }

        $allProfiles = $this->db->getAll('profiles');
        $allEnrollments = $this->db->getAll('enrollments');
        if ($registrations === 0) $registrations = count($allProfiles);
        if ($enrollments === 0) $enrollments = count($allEnrollments);

        return [
            ['stage' => 'Registrations', 'count' => $registrations, 'percent' => 100],
            ['stage' => 'Enrollments', 'count' => $enrollments, 'percent' => $registrations > 0 ? round(($enrollments / $registrations) * 100, 1) : 0],
            ['stage' => 'Course Started', 'count' => $courseStarts, 'percent' => $enrollments > 0 ? round(($courseStarts / $enrollments) * 100, 1) : 0],
            ['stage' => 'Course Completed', 'count' => $courseCompletes, 'percent' => $courseStarts > 0 ? round(($courseCompletes / $courseStarts) * 100, 1) : 0],
            ['stage' => 'Certified', 'count' => $certifications, 'percent' => $courseCompletes > 0 ? round(($certifications / $courseCompletes) * 100, 1) : 0],
        ];
    }

    public function getRevenueTrends(string $from, string $to, string $group = 'daily'): array {
        $payments = $this->db->getAll('payments');
        $grouped = [];
        foreach ($payments as $p) {
            $date = $p['created_at'] ?? ($p['paid_at'] ?? '');
            if (empty($date)) continue;
            $dateOnly = substr($date, 0, 10);
            if ($dateOnly < $from || $dateOnly > $to) continue;
            $amount = (float)($p['amount'] ?? 0);
            $status = strtolower($p['status'] ?? '');
            if ($status !== 'completed' && $status !== 'paid' && $status !== 'success') continue;

            $key = $dateOnly;
            if ($group === 'weekly') {
                $key = date('Y-W', strtotime($dateOnly));
            } elseif ($group === 'monthly') {
                $key = substr($dateOnly, 0, 7);
            }
            $grouped[$key] = ($grouped[$key] ?? 0) + $amount;
        }
        ksort($grouped);
        $result = [];
        foreach ($grouped as $k => $v) {
            $result[] = ['period' => $k, 'revenue' => $v];
        }
        return $result;
    }

    public function getCoursePerformance(): array {
        $courses = $this->db->getAll('courses');
        $enrollments = $this->db->getAll('enrollments');
        $progress = $this->db->getAll('student_progress');
        $lessons = $this->db->getAll('lessons');

        $courseEnrollments = [];
        foreach ($enrollments as $e) {
            $cid = $e['course_id'] ?? '';
            $courseEnrollments[$cid] = ($courseEnrollments[$cid] ?? 0) + 1;
        }

        $courseLessonCount = [];
        foreach ($lessons as $l) {
            $mid = $l['module_id'] ?? '';
            $modules = $this->db->getAll('modules');
            foreach ($modules as $m) {
                if (($m['id'] ?? '') === $mid) {
                    $cid = $m['course_id'] ?? '';
                    $courseLessonCount[$cid] = ($courseLessonCount[$cid] ?? 0) + 1;
                    break;
                }
            }
        }

        $result = [];
        foreach ($courses as $c) {
            $cid = $c['id'] ?? '';
            $enrolled = $courseEnrollments[$cid] ?? 0;
            $totalLessons = $courseLessonCount[$cid] ?? 0;
            $result[] = [
                'course_id' => $cid,
                'title' => $c['title'] ?? '',
                'enrollments' => $enrolled,
                'total_lessons' => $totalLessons,
            ];
        }
        usort($result, fn($a, $b) => $b['enrollments'] - $a['enrollments']);
        return $result;
    }

    public function getExamPerformance(): array {
        $exams = $this->db->getAll('exams');
        $results = $this->db->getAll('exam_results');

        $examStats = [];
        foreach ($results as $r) {
            $eid = $r['exam_id'] ?? '';
            if (!isset($examStats[$eid])) {
                $examStats[$eid] = ['total' => 0, 'passed' => 0, 'scores' => []];
            }
            $examStats[$eid]['total']++;
            $score = (float)($r['score'] ?? 0);
            $examStats[$eid]['scores'][] = $score;
            if (($r['status'] ?? '') === 'passed') {
                $examStats[$eid]['passed']++;
            }
        }

        $result = [];
        foreach ($exams as $e) {
            $eid = $e['id'] ?? '';
            $stats = $examStats[$eid] ?? ['total' => 0, 'passed' => 0, 'scores' => []];
            $avgScore = !empty($stats['scores']) ? round(array_sum($stats['scores']) / count($stats['scores']), 1) : 0;
            $passRate = $stats['total'] > 0 ? round(($stats['passed'] / $stats['total']) * 100, 1) : 0;
            $result[] = [
                'exam_id' => $eid,
                'title' => $e['title'] ?? '',
                'total_attempts' => $stats['total'],
                'passed' => $stats['passed'],
                'pass_rate' => $passRate,
                'avg_score' => $avgScore,
            ];
        }
        return $result;
    }

    public function exportCsv(string $reportType, string $from, string $to): string {
        $output = '';
        switch ($reportType) {
            case 'page_views':
                $data = $this->getPageViews($from, $to);
                $output = "Page URL,Device,Browser,OS,Referrer Type,Date\n";
                foreach ($data as $r) {
                    $output .= '"' . ($r['page_url'] ?? '') . '","' . ($r['device_type'] ?? '') . '","' . ($r['browser'] ?? '') . '","' . ($r['os'] ?? '') . '","' . ($r['referrer_type'] ?? '') . '","' . ($r['created_at'] ?? '') . "\"\n";
                }
                break;
            case 'events':
                $data = $this->getEvents($from, $to);
                $output = "Event Type,User ID,Metadata,Date\n";
                foreach ($data as $r) {
                    $output .= '"' . ($r['event_type'] ?? '') . '","' . ($r['user_id'] ?? '') . '","' . str_replace('"', '""', $r['metadata'] ?? '') . '","' . ($r['created_at'] ?? '') . "\"\n";
                }
                break;
            case 'popular_pages':
                $data = $this->getPopularPages($from, $to, 100);
                $output = "Page,Views\n";
                foreach ($data as $r) {
                    $output .= '"' . $r['page'] . '",' . $r['views'] . "\n";
                }
                break;
            case 'traffic_sources':
                $data = $this->getTrafficSources($from, $to);
                $output = "Source,Count\n";
                foreach ($data['summary'] as $k => $v) {
                    $output .= '"' . $k . '",' . $v . "\n";
                }
                break;
            case 'funnel':
                $data = $this->getConversionFunnel($from, $to);
                $output = "Stage,Count,Percent\n";
                foreach ($data as $r) {
                    $output .= '"' . $r['stage'] . '",' . $r['count'] . ',' . $r['percent'] . "\n";
                }
                break;
            case 'revenue':
                $data = $this->getRevenueTrends($from, $to);
                $output = "Period,Revenue\n";
                foreach ($data as $r) {
                    $output .= '"' . $r['period'] . '",' . $r['revenue'] . "\n";
                }
                break;
            case 'courses':
                $data = $this->getCoursePerformance();
                $output = "Course,Enrollments,Total Lessons\n";
                foreach ($data as $r) {
                    $output .= '"' . $r['title'] . '",' . $r['enrollments'] . ',' . $r['total_lessons'] . "\n";
                }
                break;
            case 'exams':
                $data = $this->getExamPerformance();
                $output = "Exam,Attempts,Passed,Pass Rate,Avg Score\n";
                foreach ($data as $r) {
                    $output .= '"' . $r['title'] . '",' . $r['total_attempts'] . ',' . $r['passed'] . ',' . $r['pass_rate'] . ',' . $r['avg_score'] . "\n";
                }
                break;
        }
        return $output;
    }

    private function readCsv(string $file): array {
        if (!file_exists($file)) return [];
        $rows = [];
        $fp = fopen($file, 'r');
        if (!$fp) return [];
        $headers = fgetcsv($fp);
        if (!$headers) { fclose($fp); return []; }
        while (($line = fgetcsv($fp)) !== false) {
            if (count($line) === count($headers)) {
                $rows[] = array_combine($headers, $line);
            }
        }
        fclose($fp);
        return $rows;
    }

    private function filterByDateRange(array $rows, string $from, string $to, string $dateCol, array $filters = []): array {
        $result = [];
        foreach ($rows as $r) {
            $date = substr($r[$dateCol] ?? '', 0, 10);
            if ($from && $date < $from) continue;
            if ($to && $date > $to) continue;
            $match = true;
            foreach ($filters as $k => $v) {
                if (($r[$k] ?? '') !== $v) { $match = false; break; }
            }
            if ($match) $result[] = $r;
        }
        return $result;
    }

    private function isBot(): bool {
        $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
        $bots = ['googlebot', 'bingbot', 'yandexbot', 'duckduckbot', 'slurp', 'baiduspider', 'facebookexternalhit', 'twitterbot', 'linkedinbot', 'mj12bot', 'ahrefsbot', 'semrushbot', 'dotbot', 'rogerbot', 'sogou', 'ia_archiver', 'curl', 'wget', 'python-requests', 'scrapy', 'bot', 'spider', 'crawl'];
        foreach ($bots as $bot) {
            if (str_contains($ua, $bot)) return true;
        }
        return false;
    }

    private function parseDevice(string $ua): string {
        $ua = strtolower($ua);
        if (preg_match('/mobile|android.*mobile|iphone|ipod|windows phone|blackberry|opera mini|opera mobi/i', $ua)) return 'Mobile';
        if (preg_match('/tablet|ipad|android(?!.*mobile)|kindle|silk/i', $ua)) return 'Tablet';
        return 'Desktop';
    }

    private function parseBrowser(string $ua): string {
        if (preg_match('/edg\//i', $ua)) return 'Edge';
        if (preg_match('/opr\/|opera/i', $ua)) return 'Opera';
        if (preg_match('/chrome\//i', $ua) && !preg_match('/edg\//i', $ua)) return 'Chrome';
        if (preg_match('/firefox\//i', $ua)) return 'Firefox';
        if (preg_match('/safari\//i', $ua) && !preg_match('/chrome\//i', $ua)) return 'Safari';
        if (preg_match('/msie|trident/i', $ua)) return 'IE';
        if (preg_match('/samsung/i', $ua)) return 'Samsung';
        return 'Other';
    }

    private function parseOS(string $ua): string {
        if (preg_match('/windows nt/i', $ua)) return 'Windows';
        if (preg_match('/macintosh|mac os/i', $ua)) return 'macOS';
        if (preg_match('/linux/i', $ua) && !preg_match('/android/i', $ua)) return 'Linux';
        if (preg_match('/android/i', $ua)) return 'Android';
        if (preg_match('/iphone|ipad|ipod/i', $ua)) return 'iOS';
        if (preg_match('/cros/i', $ua)) return 'Chrome OS';
        return 'Other';
    }

    private function classifyReferrer(string $domain): string {
        if (empty($domain)) return 'direct';
        $domain = strtolower($domain);
        $searchEngines = ['google.', 'bing.com', 'yahoo.com', 'duckduckgo.com', 'baidu.com', 'yandex.', 'ecosia.org', 'ask.com'];
        foreach ($searchEngines as $se) {
            if (str_contains($domain, $se)) return 'search';
        }
        $social = ['facebook.com', 'fb.com', 'twitter.com', 'x.com', 'linkedin.com', 'instagram.com', 'youtube.com', 'pinterest.com', 'reddit.com', 'tiktok.com', 'whatsapp.com', 't.co'];
        foreach ($social as $s) {
            if (str_contains($domain, $s)) return 'social';
        }
        return 'referral';
    }
}
