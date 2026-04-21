<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = 'Admin Activity Logs';

/* ── filters ── */
$filterAction  = $_GET['filter_action']  ?? '';
$filterUser    = $_GET['filter_user']    ?? '';
$filterDateFrom = trim($_GET['date_from'] ?? '');
$filterDateTo   = trim($_GET['date_to']   ?? '');
$search        = $_GET['search']         ?? '';
$page          = max(1, intval($_GET['page'] ?? 1));
$perPage       = 50;

/* ── handle clear ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'clear') {
    if (verify_csrf($_POST)) {
        ActivityLog::clearAll();
        header('Location: /admin/logs?cleared=1');
        exit;
    }
}

/* ── entity → admin URL map ── */
$entityUrlMap = [
    'course'      => '/admin/courses',
    'payment'     => '/admin/payments',
    'certificate' => '/admin/certificates',
    'coupon'      => '/admin/coupons',
    'live_class'  => '/admin/live-classes',
    'blog_post'   => '/admin/blog',
    'broadcast'   => '/admin/email-broadcast',
    'settings'    => '/admin/settings',
    'backup'      => '/admin/backups',
    'enquiry'     => '/admin/enquiries',
    'document'    => '/admin/documents',
];

/* ── shared filter function ── */
$applyFilters = function(array $rows) use (&$filterAction, &$filterUser, &$filterDateFrom, &$filterDateTo, &$search): array {
    return array_values(array_filter($rows, function($r) use ($filterAction, $filterUser, $filterDateFrom, $filterDateTo, $search) {
        if ($filterAction && ($r['action'] ?? '') !== $filterAction) return false;
        if ($filterUser) {
            $hay = strtolower(($r['user_name'] ?? '') . ' ' . ($r['user_id'] ?? ''));
            if (strpos($hay, strtolower($filterUser)) === false) return false;
        }
        if ($filterDateFrom || $filterDateTo) {
            $rowDate = substr($r['timestamp'] ?? '', 0, 10);
            if ($filterDateFrom && $rowDate < $filterDateFrom) return false;
            if ($filterDateTo   && $rowDate > $filterDateTo)   return false;
        }
        if ($search) {
            $hay = strtolower(($r['description'] ?? '') . ' ' . ($r['action'] ?? '') . ' ' . ($r['user_name'] ?? ''));
            if (strpos($hay, strtolower($search)) === false) return false;
        }
        return true;
    }));
};

/* ── handle CSV export ── */
if (($_GET['export'] ?? '') === 'csv') {
    $rows = $applyFilters(ActivityLog::readAll());
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="activity_logs_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Timestamp', 'User', 'Role', 'Action', 'Description', 'Entity', 'Entity ID', 'IP']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'] ?? '',
            $r['timestamp'] ?? '',
            $r['user_name'] ?? '',
            $r['role'] ?? '',
            $r['action'] ?? '',
            $r['description'] ?? '',
            $r['entity_type'] ?? '',
            $r['entity_id'] ?? '',
            $r['ip_address'] ?? '',
        ]);
    }
    fclose($out);
    exit;
}

/* ── load & filter ── */
$allLogs = ActivityLog::readAll();

$actionOptions = [];
foreach ($allLogs as $r) {
    $a = $r['action'] ?? '';
    if ($a !== '') $actionOptions[$a] = true;
}
ksort($actionOptions);

$filtered = $applyFilters($allLogs);

$total     = count($filtered);
$totalPages = max(1, (int)ceil($total / $perPage));
$page       = min($page, $totalPages);
$paginated  = array_slice($filtered, ($page - 1) * $perPage, $perPage);

/* ── action → badge colour map ── */
$badgeMap = [
    'login'            => 'success',
    'logout'           => 'secondary',
    'register'         => 'info',
    'instructor_added' => 'primary',
    'enrollment'       => 'primary',
    'trade_enrollment' => 'primary',
    'cert_issued'      => 'warning',
    'cert_bulk'        => 'warning',
    'payment'          => 'success',
    'course_created'   => 'info',
    'course_updated'   => 'info',
    'course_deleted'   => 'danger',
    'blog_post'        => 'info',
    'coupon_created'   => 'info',
    'coupon_used'      => 'success',
    'email_broadcast'  => 'primary',
    'live_class'       => 'info',
    'document_uploaded'=> 'secondary',
    'backup'           => 'dark',
    'settings'         => 'secondary',
    'enquiry'          => 'warning',
];

$iconMap = [
    'login'            => 'sign-in-alt',
    'logout'           => 'sign-out-alt',
    'register'         => 'user-plus',
    'instructor_added' => 'chalkboard-teacher',
    'enrollment'       => 'graduation-cap',
    'trade_enrollment' => 'hard-hat',
    'cert_issued'      => 'certificate',
    'cert_bulk'        => 'certificate',
    'payment'          => 'credit-card',
    'course_created'   => 'plus-circle',
    'course_updated'   => 'edit',
    'course_deleted'   => 'trash',
    'blog_post'        => 'rss',
    'coupon_created'   => 'tag',
    'coupon_used'      => 'tag',
    'email_broadcast'  => 'envelope-open-text',
    'live_class'       => 'video',
    'document_uploaded'=> 'file-upload',
    'backup'           => 'database',
    'settings'         => 'cog',
    'enquiry'          => 'envelope',
];

ob_start();
?>

<div class="container-fluid py-4">

  <!-- Header -->
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h4 class="mb-1"><i class="fas fa-clipboard-list me-2 text-primary"></i>Activity Logs</h4>
      <p class="text-muted mb-0">
        Track every action performed by admins, instructors, and students.
        <?php if ($total > 0): ?>
          <span class="badge bg-secondary ms-1"><?= number_format($total) ?> event<?= $total !== 1 ? 's' : '' ?></span>
        <?php endif; ?>
      </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv', 'page' => 1])) ?>" class="btn btn-outline-success btn-sm">
        <i class="fas fa-download me-1"></i>Export CSV
      </a>
      <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#clearModal">
        <i class="fas fa-trash me-1"></i>Clear Logs
      </button>
    </div>
  </div>

  <?php if (isset($_GET['cleared'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
      <i class="fas fa-check me-2"></i>Activity logs cleared successfully.
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Filters -->
  <div class="card shadow-sm mb-4 border-0">
    <div class="card-body p-3">
      <form method="GET" action="/admin/logs" class="row g-2 align-items-end">
        <div class="col-12 col-md-3">
          <label class="form-label form-label-sm mb-1 fw-semibold">Search</label>
          <input type="text" name="search" class="form-control form-control-sm"
                 placeholder="User, action, or description…" value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-12 col-md-2">
          <label class="form-label form-label-sm mb-1 fw-semibold">Action</label>
          <select name="filter_action" class="form-select form-select-sm">
            <option value="">All actions</option>
            <?php foreach (array_keys($actionOptions) as $a): ?>
              <option value="<?= htmlspecialchars($a) ?>" <?= $filterAction === $a ? 'selected' : '' ?>>
                <?= htmlspecialchars(str_replace('_', ' ', ucfirst($a))) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 col-md-2">
          <label class="form-label form-label-sm mb-1 fw-semibold">User</label>
          <input type="text" name="filter_user" class="form-control form-control-sm"
                 placeholder="Name or ID" value="<?= htmlspecialchars($filterUser) ?>">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label form-label-sm mb-1 fw-semibold">From Date</label>
          <input type="date" name="date_from" class="form-control form-control-sm"
                 value="<?= htmlspecialchars($filterDateFrom) ?>">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label form-label-sm mb-1 fw-semibold">To Date</label>
          <input type="date" name="date_to" class="form-control form-control-sm"
                 value="<?= htmlspecialchars($filterDateTo) ?>">
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter me-1"></i>Filter</button>
          <a href="/admin/logs" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <!-- Timeline -->
  <?php if (empty($paginated)): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center py-5 text-muted">
        <i class="fas fa-clipboard-list fa-3x mb-3 opacity-25"></i>
        <p class="mb-0">No activity logs found<?= ($filterAction || $filterUser || $filterDateFrom || $filterDateTo || $search) ? ' matching your filters' : '' ?>.</p>
      </div>
    </div>
  <?php else: ?>
    <div class="activity-timeline">
      <?php
      $prevDate = '';
      foreach ($paginated as $row):
        $ts        = $row['timestamp']   ?? '';
        $action    = $row['action']      ?? '';
        $desc      = $row['description'] ?? '';
        $uname     = $row['user_name']   ?? 'System';
        $role      = $row['role']        ?? '';
        $ip        = $row['ip_address']  ?? '';
        $entity    = $row['entity_type'] ?? '';
        $entityId  = $row['entity_id']   ?? '';
        $rowDate   = substr($ts, 0, 10);
        $badge     = $badgeMap[$action]  ?? 'secondary';
        $icon      = $iconMap[$action]   ?? 'circle';
        $timeStr   = isset($ts[10]) ? substr($ts, 11, 5) : '';
        $entityUrl = $entityUrlMap[$entity] ?? '';
      ?>

      <?php if ($rowDate !== $prevDate): $prevDate = $rowDate; ?>
        <div class="timeline-date-divider">
          <span class="badge bg-light text-dark border px-3 py-2 fw-semibold">
            <i class="fas fa-calendar-alt me-1 text-primary"></i>
            <?= date('D, d M Y', strtotime($rowDate)) ?>
          </span>
        </div>
      <?php endif; ?>

      <div class="timeline-item">
        <div class="timeline-icon bg-<?= $badge ?> bg-opacity-10 text-<?= $badge ?>">
          <i class="fas fa-<?= $icon ?>"></i>
        </div>
        <div class="timeline-content card border-0 shadow-sm">
          <div class="card-body py-3 px-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-1 mb-1">
              <div>
                <span class="badge bg-<?= $badge ?> me-1">
                  <?= htmlspecialchars(str_replace('_', ' ', strtoupper($action))) ?>
                </span>
                <?php if ($entity): ?>
                  <?php if ($entityUrl): ?>
                    <a href="<?= htmlspecialchars($entityUrl) ?>" class="badge bg-light text-primary border me-1 text-decoration-none">
                      <i class="fas fa-link me-1"></i><?= htmlspecialchars(str_replace('_', ' ', $entity)) ?>
                    </a>
                  <?php else: ?>
                    <span class="badge bg-light text-secondary border me-1">
                      <?= htmlspecialchars(str_replace('_', ' ', $entity)) ?>
                    </span>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
              <small class="text-muted">
                <i class="fas fa-clock me-1"></i><?= htmlspecialchars($timeStr) ?>
              </small>
            </div>
            <p class="mb-1 lh-sm"><?= htmlspecialchars($desc) ?></p>
            <div class="d-flex flex-wrap gap-3 mt-1">
              <small class="text-muted">
                <i class="fas fa-user me-1"></i>
                <strong><?= htmlspecialchars($uname) ?></strong>
                <?php if ($role): ?>
                  <span class="text-muted">(<?= htmlspecialchars($role) ?>)</span>
                <?php endif; ?>
              </small>
              <?php if ($ip): ?>
                <small class="text-muted"><i class="fas fa-network-wired me-1"></i><?= htmlspecialchars($ip) ?></small>
              <?php endif; ?>
              <?php if ($entityId): ?>
                <small class="text-muted font-monospace" title="Entity ID">
                  <?php if ($entityUrl): ?>
                    <a href="<?= htmlspecialchars($entityUrl) ?>" class="text-muted text-decoration-none">
                      #<?= htmlspecialchars(substr($entityId, 0, 12)) ?>
                    </a>
                  <?php else: ?>
                    #<?= htmlspecialchars(substr($entityId, 0, 12)) ?>
                  <?php endif; ?>
                </small>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
      <nav class="mt-4">
        <ul class="pagination justify-content-center flex-wrap gap-1 mb-0">
          <?php
          $qs = $_GET;
          unset($qs['export']);
          if ($page > 1):
            $qs['page'] = $page - 1;
          ?>
            <li class="page-item"><a class="page-link" href="?<?= http_build_query($qs) ?>"><i class="fas fa-chevron-left"></i></a></li>
          <?php endif; ?>

          <?php
          $start = max(1, $page - 2);
          $end   = min($totalPages, $page + 2);
          for ($p = $start; $p <= $end; $p++):
            $qs['page'] = $p;
          ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
              <a class="page-link" href="?<?= http_build_query($qs) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>

          <?php if ($page < $totalPages):
            $qs['page'] = $page + 1;
          ?>
            <li class="page-item"><a class="page-link" href="?<?= http_build_query($qs) ?>"><i class="fas fa-chevron-right"></i></a></li>
          <?php endif; ?>
        </ul>
        <p class="text-center text-muted small mt-2">
          Page <?= $page ?> of <?= $totalPages ?> &bull; <?= number_format($total) ?> total events
        </p>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>

<!-- Clear Modal -->
<div class="modal fade" id="clearModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Clear All Logs</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p>This will permanently delete all <strong><?= number_format($total) ?></strong> activity log entries. This action cannot be undone.</p>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <form method="POST" action="/admin/logs" class="d-inline">
          <?= csrf_field() ?>
          <input type="hidden" name="do" value="clear">
          <button type="submit" class="btn btn-danger">Yes, Clear All</button>
        </form>
      </div>
    </div>
  </div>
</div>

<style>
.activity-timeline { position: relative; }
.timeline-date-divider {
  text-align: center;
  margin: 1.5rem 0 1rem;
}
.timeline-item {
  display: flex;
  gap: 1rem;
  margin-bottom: 1rem;
  align-items: flex-start;
}
.timeline-icon {
  flex-shrink: 0;
  width: 38px;
  height: 38px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.85rem;
  border: 1px solid rgba(0,0,0,.06);
}
.timeline-content {
  flex: 1;
  min-width: 0;
}
.timeline-content .card-body p {
  font-size: 0.92rem;
}
@media (max-width: 576px) {
  .timeline-icon { width: 30px; height: 30px; font-size: 0.75rem; }
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/admin.php';
?>
