<?php
require_once __DIR__ . '/../../config.php';
$auth->requireAuth('student');
$user = $auth->getCurrentUser();
$userId = $_SESSION['user_id'];
$pageTitle = $lang->get('certificates.my_certificates');

$certificates = $db->where('certificates', 'user_id', $userId);
$certificates = $db->orderBy($certificates, 'issued_at', 'desc');

foreach ($certificates as &$cert) {
    $course = $db->getById('courses', $cert['course_id']);
    $cert['course_title'] = $course ? $course['title'] : '';

    if ($course) {
        $catInfo = getCertificateCategory($course, $db);
        if (empty($cert['cert_category'])) {
            $cert['cert_category'] = $catInfo['type'] ?? 'elearning';
        }
        if (($cert['has_id_card'] ?? 'false') !== 'true' && ($catInfo['has_id_card'] ?? false)) {
            $cert['has_id_card'] = 'true';
        }
        if ((empty($cert['validity_years']) || $cert['validity_years'] === '0') && ($catInfo['validity_years'] ?? 0) > 0) {
            $cert['validity_years'] = (string)$catInfo['validity_years'];
        }
        if (empty($cert['valid_until']) && (int)($cert['validity_years'] ?? 0) > 0 && !empty($cert['issued_at'])) {
            $cert['valid_until'] = date('Y-m-d', strtotime($cert['issued_at'] . ' + ' . $cert['validity_years'] . ' years'));
        }
    }
}
unset($cert);

ob_start();
?>

<div class="container-fluid">
  <h3 class="fw-bold mb-4"><?php echo sanitize($lang->get('certificates.my_certificates')); ?></h3>

  <?php if (empty($certificates)): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center py-5">
        <i class="fas fa-certificate fa-4x text-muted mb-3"></i>
        <h5 class="text-muted"><?php echo sanitize($lang->get('certificates.no_certificates')); ?></h5>
      </div>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($certificates as $cert): ?>
        <?php
        $catType = $cert['cert_category'] ?? 'elearning';
        $hasIdCard = ($cert['has_id_card'] ?? 'false') === 'true';
        $validUntil = $cert['valid_until'] ?? '';
        $isExpired = !empty($validUntil) && strtotime($validUntil) < time();
        $validityYears = $cert['validity_years'] ?? '0';

        $catIcons = [
            'academic' => 'fa-graduation-cap',
            'competency_building' => 'fa-hard-hat',
            'trade_validation' => 'fa-tools',
            'elearning' => 'fa-laptop',
        ];
        $catColors = [
            'academic' => 'text-primary',
            'competency_building' => 'text-success',
            'trade_validation' => 'text-warning',
            'elearning' => 'text-info',
        ];
        $catBgColors = [
            'academic' => 'bg-primary bg-opacity-10',
            'competency_building' => 'bg-success bg-opacity-10',
            'trade_validation' => 'bg-warning bg-opacity-10',
            'elearning' => 'bg-info bg-opacity-10',
        ];
        $catLabels = [
            'academic' => 'Academic',
            'competency_building' => 'Competency Building',
            'trade_validation' => 'Trade Validation',
            'elearning' => 'E-Learning',
        ];
        $catBadgeColors = [
            'academic' => 'bg-primary',
            'competency_building' => 'bg-success',
            'trade_validation' => 'bg-warning text-dark',
            'elearning' => 'bg-info',
        ];
        ?>
        <div class="col-md-6 col-xl-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
              <div class="mb-3">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center <?php echo $catBgColors[$catType] ?? 'bg-warning bg-opacity-10'; ?>" style="width:80px;height:80px;">
                  <i class="fas <?php echo $catIcons[$catType] ?? 'fa-award'; ?> fa-2x <?php echo $catColors[$catType] ?? 'text-warning'; ?>"></i>
                </div>
              </div>
              <span class="badge <?php echo $catBadgeColors[$catType] ?? 'bg-secondary'; ?> mb-2"><?php echo $catLabels[$catType] ?? 'Certificate'; ?></span>
              <h5 class="card-title"><?php echo sanitize($cert['course_title']); ?></h5>
              <div class="mb-2">
                <span class="text-muted small"><?php echo sanitize($lang->get('certificates.certificate_number')); ?>:</span><br>
                <span class="fw-bold"><?php echo sanitize($cert['certificate_number']); ?></span>
              </div>
              <div class="mb-2">
                <span class="text-muted small"><?php echo sanitize($lang->get('certificates.issued_date')); ?>:</span><br>
                <span><?php echo formatDate($cert['issued_at'], 'd M Y'); ?></span>
              </div>
              <?php if (!empty($validUntil)): ?>
              <div class="mb-2">
                <span class="text-muted small">Valid Until:</span><br>
                <?php if ($isExpired): ?>
                  <span class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i><?php echo formatDate($validUntil, 'd M Y'); ?> (Expired)</span>
                <?php else: ?>
                  <span class="text-success"><i class="fas fa-check-circle me-1"></i><?php echo formatDate($validUntil, 'd M Y'); ?></span>
                <?php endif; ?>
              </div>
              <?php endif; ?>
              <div class="d-flex gap-2 justify-content-center flex-wrap">
                <a href="/student/certificates/<?php echo sanitize($cert['id']); ?>" class="btn btn-primary btn-sm">
                  <i class="fas fa-eye me-1"></i><?php echo sanitize($lang->get('common.view')); ?>
                </a>
                <?php if (($cert['is_valid'] ?? 'true') === 'true' && !$isExpired): ?>
                <a href="/id-card?cert_id=<?php echo sanitize($cert['id']); ?>" target="_blank" class="btn btn-info btn-sm">
                  <i class="fas fa-id-card me-1"></i>ID Card
                </a>
                <?php endif; ?>
                <a href="/student/certificates/<?php echo sanitize($cert['id']); ?>" class="btn btn-outline-success btn-sm" onclick="window.open(this.href,'_blank');return false;">
                  <i class="fas fa-download me-1"></i><?php echo sanitize($lang->get('certificates.download')); ?>
                </a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
