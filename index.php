<?php

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$staticExtensions = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'woff', 'woff2', 'ttf', 'eot', 'map', 'webp', 'mp4', 'webm', 'ogg', 'pdf', 'mp3', 'pptx', 'json', 'txt', 'xml', 'html'];
$extension = pathinfo($uri, PATHINFO_EXTENSION);
if (in_array(strtolower($extension), $staticExtensions)) {
    $staticFile = __DIR__ . $uri;
    if (file_exists($staticFile)) {
        return false;
    }
}

require_once __DIR__ . '/config.php';

$routeParams = [];

$trackableUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!preg_match('#^/api/#', $trackableUri) && !preg_match('#^/uploads/#', $trackableUri) && $trackableUri !== '/sitemap.xml' && $trackableUri !== '/robots.txt') {
    try { $analytics->trackPageView(); } catch (Throwable $e) {}
}

$routes = [
    '/' => ['file' => 'views/public/home.php', 'role' => null],
    '/about' => ['file' => 'views/public/about.php', 'role' => null],
    '/courses' => ['file' => 'views/public/courses.php', 'role' => null],
    '/verify-certificate' => ['file' => 'views/public/verify_certificate.php', 'role' => null],
    '/trade-validation' => ['file' => 'views/public/trade_validation.php', 'role' => null],
    '/elearning' => ['file' => 'views/public/elearning.php', 'role' => null],
    '/gallery' => ['file' => 'views/public/gallery.php', 'role' => null],
    '/pitch-deck' => ['file' => 'views/public/pitch_deck.php', 'role' => null],
    '/terms' => ['file' => 'views/public/terms.php', 'role' => null],
    '/privacy-policy' => ['file' => 'views/public/privacy_policy.php', 'role' => null],
    '/refund-policy' => ['file' => 'views/public/refund_policy.php', 'role' => null],
    '/contact' => ['file' => 'views/public/contact.php', 'role' => null],
    '/faq' => ['file' => 'views/public/faq.php', 'role' => null],
    '/auth/login' => ['file' => 'views/auth/login.php', 'role' => null],
    '/auth/register' => ['file' => 'views/auth/register.php', 'role' => null],
    '/auth/forgot-password' => ['file' => 'views/auth/forgot_password.php', 'role' => null],
    '/auth/logout' => ['file' => 'views/auth/logout.php', 'role' => null],
    '/student/dashboard' => ['file' => 'views/student/dashboard.php', 'role' => 'student'],
    '/student/courses' => ['file' => 'views/student/courses.php', 'role' => 'student'],
    '/student/exams' => ['file' => 'views/student/exams.php', 'role' => 'student'],
    '/student/live-classes' => ['file' => 'views/student/live_classes.php', 'role' => 'student'],
    '/student/certificates' => ['file' => 'views/student/certificates.php', 'role' => 'student'],
    '/student/payments' => ['file' => 'views/student/payments.php', 'role' => 'student'],
    '/student/profile' => ['file' => 'views/student/profile.php', 'role' => 'student'],
    '/student/assignments' => ['file' => 'views/student/assignments.php', 'role' => 'student'],
    '/student/documents' => ['file' => 'views/student/documents.php', 'role' => 'student'],
    '/student/offline-videos' => ['file' => 'views/student/offline_videos.php', 'role' => 'student'],
    '/instructor/dashboard' => ['file' => 'views/instructor/dashboard.php', 'role' => 'instructor'],
    '/instructor/content' => ['file' => 'views/instructor/content_manager.php', 'role' => 'instructor'],
    '/instructor/live-classes' => ['file' => 'views/instructor/live_classes.php', 'role' => 'instructor'],
    '/instructor/students' => ['file' => 'views/instructor/student_progress.php', 'role' => 'instructor'],
    '/instructor/profile' => ['file' => 'views/instructor/profile.php', 'role' => 'instructor'],
    '/instructor/assignments' => ['file' => 'views/instructor/assignments.php', 'role' => 'instructor'],
    '/admin/dashboard' => ['file' => 'views/admin/dashboard.php', 'role' => 'admin'],
    '/admin/students' => ['file' => 'views/admin/students.php', 'role' => 'admin'],
    '/admin/instructors' => ['file' => 'views/admin/instructors.php', 'role' => 'admin'],
    '/admin/courses' => ['file' => 'views/admin/courses.php', 'role' => 'admin'],
    '/admin/assignments' => ['file' => 'views/admin/assignments.php', 'role' => 'admin'],
    '/admin/exams' => ['file' => 'views/admin/exams.php', 'role' => 'admin'],
    '/admin/certificates' => ['file' => 'views/admin/certificates.php', 'role' => 'admin'],
    '/admin/live-classes' => ['file' => 'views/admin/live_classes.php', 'role' => 'admin'],
    '/admin/permissions' => ['file' => 'views/admin/permissions.php', 'role' => 'admin'],
    '/admin/reports' => ['file' => 'views/admin/reports.php', 'role' => 'admin'],
    '/admin/backups' => ['file' => 'views/admin/backups.php', 'role' => 'admin'],
    '/admin/payments' => ['file' => 'views/admin/payments.php', 'role' => 'admin'],
    '/admin/admissions' => ['file' => 'views/admin/admissions.php', 'role' => 'admin'],
    '/admin/profile' => ['file' => 'views/admin/profile.php', 'role' => 'admin'],
    '/admin/settings' => ['file' => 'views/admin/settings.php', 'role' => 'admin'],
    '/admin/payment-settings' => ['file' => 'views/admin/payment_settings.php', 'role' => 'admin'],
    '/admin/email-settings' => ['file' => 'views/admin/email_settings.php', 'role' => 'admin'],
    '/admin/email-broadcast' => ['file' => 'views/admin/email_broadcast.php', 'role' => 'admin'],
    '/admin/whatsapp' => ['file' => 'views/admin/whatsapp_settings.php', 'role' => 'admin'],
    '/admin/cert-builder' => ['file' => 'views/admin/cert_builder.php', 'role' => 'admin'],
    '/admin/cert-preview' => ['file' => 'views/admin/cert_preview.php', 'role' => 'admin'],
    '/admin/accreditations' => ['file' => 'views/admin/accreditations.php', 'role' => 'admin'],
    '/admin/coupons' => ['file' => 'views/admin/coupons.php', 'role' => 'admin'],
    '/admin/image-library' => ['file' => 'views/admin/image_library.php', 'role' => 'admin'],
    '/admin/trades' => ['file' => 'views/admin/trades.php', 'role' => 'admin'],
    '/admin/reviews' => ['file' => 'views/admin/reviews.php', 'role' => 'admin'],
    '/admin/terms' => ['file' => 'views/admin/terms.php', 'role' => 'admin'],
    '/admin/chat-settings' => ['file' => 'views/admin/chat_settings.php', 'role' => 'admin'],
    '/admin/documents' => ['file' => 'views/admin/documents.php', 'role' => 'admin'],
    '/admin/page-content' => ['file' => 'views/admin/page_content.php', 'role' => 'admin'],
    '/admin/analytics' => ['file' => 'views/admin/analytics.php', 'role' => 'admin'],
    '/admin/logs' => ['file' => 'views/admin/activity_logs.php', 'role' => 'admin'],
    '/admin/seo-settings' => ['file' => 'views/admin/seo_settings.php', 'role' => 'admin'],
    '/admin/blog' => ['file' => 'views/admin/blog.php', 'role' => 'admin'],
    '/admin/language-requests' => ['file' => 'views/admin/language_requests.php', 'role' => 'admin'],
    '/admin/enquiries' => ['file' => 'views/admin/enquiries.php', 'role' => 'admin'],
    '/admin/marksheets' => ['file' => 'views/admin/marksheets.php', 'role' => 'admin'],
    '/student/marksheets' => ['file' => 'views/student/marksheets.php', 'role' => 'student'],
    '/id-card' => ['file' => 'views/shared/id_card.php', 'role' => null],
    '/blog' => ['file' => 'views/public/blog.php', 'role' => null],
    '/install_edge_tts' => ['file' => 'install_edge_tts.php', 'role' => 'admin'],
    '/tools/seed-diploma-test' => ['file' => 'tools/seed_diploma_test.php', 'role' => 'admin'],
];

$paramRoutes = [
    '/courses/{id}' => ['file' => 'views/public/course_detail.php', 'role' => null],
    '/student/courses/{id}' => ['file' => 'views/student/course_view.php', 'role' => 'student'],
    '/student/exams/{id}/take' => ['file' => 'views/student/exam_take.php', 'role' => 'student'],
    '/student/exams/{id}/result' => ['file' => 'views/student/exam_result.php', 'role' => 'student'],
    '/admin/certificate-view/{id}' => ['file' => 'views/admin/certificate_view.php', 'role' => 'admin'],
    '/admin/marksheets/{id}/print' => ['file' => 'views/admin/marksheet_print.php', 'role' => 'admin'],
    '/student/certificates/{id}' => ['file' => 'views/student/certificate_view.php', 'role' => 'student'],
    '/student/marksheets/{id}' => ['file' => 'views/student/marksheet_view.php', 'role' => 'student'],
    '/student/lessons/{id}/ppt' => ['file' => 'views/student/ppt_viewer.php', 'role' => 'student'],
    '/instructor/lessons/{id}/ppt-preview' => ['file' => 'views/instructor/ppt_preview.php', 'role' => 'instructor'],
    '/meeting/{room_id}' => ['file' => 'views/meeting/room.php', 'role' => null],
    '/blog/{slug}' => ['file' => 'views/public/blog_post.php', 'role' => null],
    '/trade-validation/{id}' => ['file' => 'views/public/trade_detail.php', 'role' => null],
];

if ($uri === '/admin/impersonate' && $method = $_SERVER['REQUEST_METHOD']) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $targetUserId = $_POST['user_id'] ?? '';
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
            flash('error', 'Only admin can impersonate users');
            redirect('/admin/dashboard');
        }
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
            flash('error', 'Invalid CSRF token');
            redirect('/admin/dashboard');
        }
        if (empty($targetUserId)) {
            flash('error', 'User ID required');
            redirect('/admin/dashboard');
        }

        $profiles = $db->where('profiles', 'user_id', $targetUserId);
        if (empty($profiles)) {
            flash('error', 'User not found');
            redirect('/admin/dashboard');
        }

        $targetProfile = $profiles[0];
        $targetRoles = $db->where('user_roles', 'user_id', $targetUserId);
        $targetRole = $targetRoles[0]['role'] ?? 'student';

        if ($targetRole === 'admin') {
            flash('error', 'Cannot impersonate another admin');
            redirect('/admin/dashboard');
        }

        $_SESSION['impersonate_admin_id'] = $_SESSION['user_id'];
        $_SESSION['impersonate_admin_name'] = $_SESSION['user_name'] ?? 'Admin';
        $_SESSION['impersonate_admin_role'] = 'admin';
        $_SESSION['user_id'] = $targetUserId;
        $_SESSION['user_name'] = $targetProfile['name'];
        $_SESSION['role'] = $targetRole;
        $_SESSION['is_impersonating'] = true;

        $redirectMap = ['instructor' => '/instructor/dashboard', 'student' => '/student/dashboard'];
        flash('success', 'Now viewing as ' . $targetProfile['name']);
        redirect($redirectMap[$targetRole] ?? '/student/dashboard');
    }
    redirect('/admin/dashboard');
}

if ($uri === '/admin/stop-impersonate') {
    if (isset($_SESSION['is_impersonating']) && $_SESSION['is_impersonating']) {
        $_SESSION['user_id'] = $_SESSION['impersonate_admin_id'];
        $_SESSION['user_name'] = $_SESSION['impersonate_admin_name'];
        $_SESSION['role'] = 'admin';
        unset($_SESSION['impersonate_admin_id'], $_SESSION['impersonate_admin_name'], $_SESSION['impersonate_admin_role'], $_SESSION['is_impersonating']);
        flash('success', 'Returned to admin account');
    }
    redirect('/admin/dashboard');
}

if ($uri === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=UTF-8');
    header('Cache-Control: public, max-age=3600');
    $sitemapBase = getBaseUrl();
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    $publicPages = [
        ['loc' => '/', 'priority' => '1.0', 'changefreq' => 'daily'],
        ['loc' => '/about', 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['loc' => '/courses', 'priority' => '0.9', 'changefreq' => 'weekly'],
        ['loc' => '/elearning', 'priority' => '0.7', 'changefreq' => 'monthly'],
        ['loc' => '/trade-validation', 'priority' => '0.7', 'changefreq' => 'monthly'],
        ['loc' => '/gallery', 'priority' => '0.5', 'changefreq' => 'monthly'],
        ['loc' => '/verify-certificate', 'priority' => '0.6', 'changefreq' => 'monthly'],
        ['loc' => '/auth/login', 'priority' => '0.4', 'changefreq' => 'yearly'],
        ['loc' => '/auth/register', 'priority' => '0.5', 'changefreq' => 'yearly'],
        ['loc' => '/blog', 'priority' => '0.8', 'changefreq' => 'daily'],
    ];
    foreach ($publicPages as $pg) {
        echo '  <url>' . "\n";
        echo '    <loc>' . htmlspecialchars($sitemapBase . $pg['loc']) . '</loc>' . "\n";
        echo '    <lastmod>' . date('Y-m-d') . '</lastmod>' . "\n";
        echo '    <changefreq>' . $pg['changefreq'] . '</changefreq>' . "\n";
        echo '    <priority>' . $pg['priority'] . '</priority>' . "\n";
        echo '  </url>' . "\n";
    }
    $allCourses = $db->getAll('courses');
    $allModules = $db->getAll('modules');
    $allLessons = $db->getAll('lessons');
    $modulesByCourse = [];
    foreach ($allModules as $m) { $modulesByCourse[$m['course_id'] ?? ''][] = $m; }
    $lessonsByModule = [];
    foreach ($allLessons as $l) { $lessonsByModule[$l['module_id'] ?? ''][] = $l; }
    foreach ($allCourses as $course) {
        if (!empty($course['id'])) {
            $timestamps = [$course['created_at'] ?? date('Y-m-d')];
            foreach ($modulesByCourse[$course['id']] ?? [] as $m) {
                if (!empty($m['created_at'])) $timestamps[] = $m['created_at'];
                foreach ($lessonsByModule[$m['id'] ?? ''] ?? [] as $l) {
                    if (!empty($l['created_at'])) $timestamps[] = $l['created_at'];
                }
            }
            rsort($timestamps);
            $lastmod = substr($timestamps[0], 0, 10);
            echo '  <url>' . "\n";
            echo '    <loc>' . htmlspecialchars($sitemapBase . '/courses/' . $course['id']) . '</loc>' . "\n";
            echo '    <lastmod>' . $lastmod . '</lastmod>' . "\n";
            echo '    <changefreq>weekly</changefreq>' . "\n";
            echo '    <priority>0.7</priority>' . "\n";
            if (!empty($course['thumbnail_url'])) {
                echo '    <image:image>' . "\n";
                echo '      <image:loc>' . htmlspecialchars($sitemapBase . $course['thumbnail_url']) . '</image:loc>' . "\n";
                echo '      <image:title>' . htmlspecialchars($course['title'] ?? '') . '</image:title>' . "\n";
                echo '    </image:image>' . "\n";
            }
            echo '  </url>' . "\n";
        }
    }
    $blogPosts = $db->where('blog_posts', 'status', 'published');
    foreach ($blogPosts as $bp) {
        if (!empty($bp['slug'])) {
            $bpLastmod = substr($bp['updated_at'] ?: ($bp['publish_date'] ?: ($bp['created_at'] ?? date('Y-m-d'))), 0, 10);
            echo '  <url>' . "\n";
            echo '    <loc>' . htmlspecialchars($sitemapBase . '/blog/' . $bp['slug']) . '</loc>' . "\n";
            echo '    <lastmod>' . $bpLastmod . '</lastmod>' . "\n";
            echo '    <changefreq>monthly</changefreq>' . "\n";
            echo '    <priority>0.6</priority>' . "\n";
            if (!empty($bp['featured_image'])) {
                echo '    <image:image>' . "\n";
                echo '      <image:loc>' . htmlspecialchars($sitemapBase . $bp['featured_image']) . '</image:loc>' . "\n";
                echo '      <image:title>' . htmlspecialchars($bp['title'] ?? '') . '</image:title>' . "\n";
                echo '    </image:image>' . "\n";
            }
            echo '  </url>' . "\n";
        }
    }
    echo '</urlset>';
    exit;
}

if (preg_match('#^/api/(.+)$#', $uri, $apiMatch)) {
    $apiFile = __DIR__ . '/api/' . $apiMatch[1] . '.php';
    if (file_exists($apiFile)) {
        header('Cache-Control: no-cache, no-store, must-revalidate');
        require $apiFile;
        exit;
    }
    header('Content-Type: application/json');
    http_response_code(404);
    echo json_encode(['error' => 'API endpoint not found']);
    exit;
}

if (isset($routes[$uri])) {
    $route = $routes[$uri];

    if ($route['role'] !== null) {
        $auth->requireAuth($route['role']);
    }

    $viewFile = __DIR__ . '/' . $route['file'];
    if (file_exists($viewFile)) {
        require $viewFile;
    } else {
        http_response_code(404);
        echo '<!DOCTYPE html><html><head><title>Page Not Found</title></head><body>';
        echo '<h1>404 - Page Not Found</h1>';
        echo '<p>The view file is not yet created.</p>';
        echo '<p><a href="/">Go to Home</a></p>';
        echo '</body></html>';
    }
    exit;
}

foreach ($paramRoutes as $pattern => $route) {
    $regex = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $pattern);
    $regex = '#^' . $regex . '$#';

    if (preg_match($regex, $uri, $matches)) {
        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $routeParams[$key] = $value;
            }
        }

        if ($route['role'] !== null) {
            $auth->requireAuth($route['role']);
        }

        $viewFile = __DIR__ . '/' . $route['file'];
        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            http_response_code(404);
            echo '<!DOCTYPE html><html><head><title>Page Not Found</title></head><body>';
            echo '<h1>404 - Page Not Found</h1>';
            echo '<p>The view file is not yet created.</p>';
            echo '<p><a href="/">Go to Home</a></p>';
            echo '</body></html>';
        }
        exit;
    }
}

http_response_code(404);
echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head><body>';
echo '<h1>404 - Page Not Found</h1>';
echo '<p>The requested URL was not found.</p>';
echo '<p><a href="/">Go to Home</a></p>';
echo '</body></html>';
