<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('admin.whatsapp_settings');

$waSettings = $db->getAll('whatsapp_settings');
$ws = !empty($waSettings) ? $waSettings[0] : [];
$templates = $db->getAll('whatsapp_templates');
$broadcasts = $db->getAll('whatsapp_broadcasts');
$broadcasts = $db->orderBy($broadcasts, 'created_at', 'desc');
$logs = $db->getAll('whatsapp_logs');
$logs = $db->orderBy($logs, 'created_at', 'desc');

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fab fa-whatsapp me-2"></i><?php echo sanitize($lang->get('admin.whatsapp_settings')); ?></h4>
</div>

<ul class="nav nav-tabs mb-4" id="waTabs" role="tablist">
  <li class="nav-item">
    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#waSettingsTab">
      <i class="fas fa-cog me-1"></i><?php echo sanitize($lang->get('admin.settings')); ?>
    </button>
  </li>
  <li class="nav-item">
    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#waTemplatesTab">
      <i class="fas fa-file-alt me-1"></i><?php echo sanitize($lang->get('admin.templates')); ?>
    </button>
  </li>
  <li class="nav-item">
    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#waBroadcastsTab">
      <i class="fas fa-bullhorn me-1"></i><?php echo sanitize($lang->get('admin.broadcast')); ?>
    </button>
  </li>
  <li class="nav-item">
    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#waAutoRemindersTab">
      <i class="fas fa-clock me-1"></i>Auto Reminders
    </button>
  </li>
  <li class="nav-item">
    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#waLogsTab">
      <i class="fas fa-list me-1"></i><?php echo sanitize($lang->get('admin.logs')); ?>
    </button>
  </li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade show active" id="waSettingsTab">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <h5 class="mb-1"><i class="fab fa-whatsapp text-success me-2"></i>UltraMSG Configuration</h5>
                <small class="text-muted">Connect your UltraMSG instance to send WhatsApp messages</small>
              </div>
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="waActive" <?php echo ($ws['is_active'] ?? 'false') === 'true' ? 'checked' : ''; ?>>
                <label class="form-check-label fw-semibold"><?php echo sanitize($lang->get('common.active')); ?></label>
              </div>
            </div>
          </div>
          <div class="card-body">
            <div class="alert alert-info small mb-4">
              <i class="fas fa-info-circle me-1"></i>
              <strong>How to get your credentials:</strong>
              <ol class="mb-0 mt-2">
                <li>Go to <a href="https://www.ultramsg.com" target="_blank" class="fw-semibold">ultramsg.com</a> and create an account</li>
                <li>Create a new instance and scan the QR code with your WhatsApp</li>
                <li>Copy your <strong>Instance ID</strong> and <strong>API Token</strong> from the dashboard</li>
                <li>Paste them below and enable the integration</li>
              </ol>
            </div>
            <form id="waSettingsForm">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="id" value="<?php echo sanitize($ws['id'] ?? ''); ?>">
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label fw-semibold"><i class="fas fa-hashtag me-1 text-primary"></i>Instance ID <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" name="instance_id" id="wa_instance_id" value="<?php echo sanitize($ws['instance_id'] ?? ''); ?>" placeholder="e.g., instance12345" required>
                  <div class="form-text">Found on your UltraMSG dashboard</div>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label fw-semibold"><i class="fas fa-key me-1 text-primary"></i>API Token <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input type="password" class="form-control" name="api_token" id="wa_api_token" value="<?php echo sanitize($ws['api_token'] ?? ''); ?>" placeholder="Your UltraMSG token" required>
                    <button class="btn btn-outline-secondary" type="button" onclick="toggleTokenVisibility()">
                      <i class="fas fa-eye" id="tokenEyeIcon"></i>
                    </button>
                  </div>
                  <div class="form-text">Keep this token secret</div>
                </div>
              </div>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i><?php echo sanitize($lang->get('common.save')); ?></button>
                <button type="button" class="btn btn-outline-success" onclick="testConnection()">
                  <i class="fas fa-plug me-1"></i>Test Connection
                </button>
              </div>
              <div id="testResult" class="mt-3" style="display:none;"></div>
            </form>
          </div>
        </div>

        <div class="card border-0 shadow-sm mt-4">
          <div class="card-header bg-transparent">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <h5 class="mb-1"><i class="fab fa-whatsapp text-success me-2"></i>Floating Chat Button</h5>
                <small class="text-muted">Show a WhatsApp chat bubble on the public website so visitors can contact you instantly</small>
              </div>
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="chatEnabled" <?php echo ($ws['chat_enabled'] ?? 'false') === 'true' ? 'checked' : ''; ?>>
                <label class="form-check-label fw-semibold">Enable Button</label>
              </div>
            </div>
          </div>
          <div class="card-body">
            <form id="chatButtonForm">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="id" value="<?php echo sanitize($ws['id'] ?? ''); ?>">
              <div class="row">
                <div class="col-md-5 mb-3">
                  <label class="form-label fw-semibold"><i class="fas fa-phone me-1 text-success"></i>WhatsApp Phone Number <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" name="chat_phone" id="chat_phone" value="<?php echo sanitize($ws['chat_phone'] ?? ''); ?>" placeholder="e.g., 919876543210">
                  <div class="form-text">With country code, no + or spaces (e.g., 919876543210 for India)</div>
                </div>
                <div class="col-md-7 mb-3">
                  <label class="form-label fw-semibold"><i class="fas fa-comment me-1 text-success"></i>Pre-filled Message</label>
                  <input type="text" class="form-control" name="chat_message" id="chat_message" value="<?php echo sanitize($ws['chat_message'] ?? 'Hello! I have a question about your safety courses.'); ?>" placeholder="Hello! I have a question about your safety courses.">
                  <div class="form-text">This message auto-fills when the visitor opens WhatsApp</div>
                </div>
              </div>
              <button type="submit" class="btn btn-success"><i class="fas fa-save me-1"></i>Save Chat Button Settings</button>
              <div id="chatBtnResult" class="mt-2" style="display:none;"></div>
            </form>
          </div>
        </div>

        <div class="card border-0 shadow-sm mt-4">
          <div class="card-header bg-transparent">
            <h5 class="mb-0"><i class="fas fa-paper-plane text-primary me-2"></i>Quick Send Test Message</h5>
          </div>
          <div class="card-body">
            <form id="testMessageForm">
              <?php echo csrf_field(); ?>
              <div class="row">
                <div class="col-md-5 mb-3">
                  <label class="form-label fw-semibold">Phone Number</label>
                  <input type="text" class="form-control" id="test_phone" placeholder="919876543210" required>
                  <div class="form-text">With country code, no + or spaces</div>
                </div>
                <div class="col-md-7 mb-3">
                  <label class="form-label fw-semibold">Message</label>
                  <input type="text" class="form-control" id="test_message" value="Hello from SafeCore Safety Academy! This is a test message." required>
                </div>
              </div>
              <button type="submit" class="btn btn-success"><i class="fab fa-whatsapp me-1"></i>Send Test Message</button>
              <div id="testMsgResult" class="mt-2" style="display:none;"></div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="waTemplatesTab">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h5 class="mb-0">Message Templates</h5>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#templateModal" onclick="resetTemplateForm()">
        <i class="fas fa-plus me-1"></i>Add Template
      </button>
    </div>
    <?php if (empty($templates)): ?>
      <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
          <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
          <h5 class="text-muted">No templates yet</h5>
          <p class="text-muted">Click "Add Template" to create your first message template</p>
          <button class="btn btn-success" onclick="addDefaultTemplates()">
            <i class="fas fa-magic me-1"></i>Add Default Templates
          </button>
        </div>
      </div>
    <?php else: ?>
      <div class="row g-3">
        <?php foreach ($templates as $t): ?>
          <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
              <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><?php echo sanitize($t['name'] ?? ''); ?></h6>
                <span class="badge bg-<?php echo ($t['is_active'] ?? 'true') === 'true' ? 'success' : 'secondary'; ?>">
                  <?php echo ($t['is_active'] ?? 'true') === 'true' ? 'Active' : 'Inactive'; ?>
                </span>
              </div>
              <div class="card-body">
                <div class="bg-light rounded p-3 mb-3" style="font-size:0.85rem;white-space:pre-wrap;max-height:150px;overflow-y:auto;"><?php echo sanitize($t['content'] ?? ''); ?></div>
                <?php if (!empty($t['variables'])): ?>
                  <div class="mb-2">
                    <small class="text-muted">Variables: </small>
                    <?php
                      $vars = is_string($t['variables']) ? explode(',', $t['variables']) : [];
                      foreach ($vars as $v):
                        $v = trim($v);
                        if (!empty($v)):
                    ?>
                      <span class="badge bg-primary bg-opacity-10 text-primary me-1">{{<?php echo sanitize($v); ?>}}</span>
                    <?php endif; endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
              <div class="card-footer bg-transparent d-flex gap-2">
                <button class="btn btn-sm btn-outline-primary flex-fill" onclick="editTemplate('<?php echo sanitize($t['id']); ?>')">
                  <i class="fas fa-edit me-1"></i>Edit
                </button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteTemplate('<?php echo sanitize($t['id']); ?>')">
                  <i class="fas fa-trash"></i>
                </button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="tab-pane fade" id="waBroadcastsTab">
    <div class="row g-4">
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent"><h5 class="mb-0"><i class="fas fa-bullhorn me-2 text-primary"></i>Create Broadcast</h5></div>
          <div class="card-body">
            <form id="broadcastForm">
              <?php echo csrf_field(); ?>
              <div class="mb-3">
                <label class="form-label fw-semibold">Select Template</label>
                <select class="form-select" name="template_id" id="broadcast_template" required>
                  <option value=""><?php echo sanitize($lang->get('common.select')); ?></option>
                  <?php foreach ($templates as $t): ?>
                    <?php if (($t['is_active'] ?? 'true') === 'true'): ?>
                      <option value="<?php echo sanitize($t['id']); ?>" data-content="<?php echo sanitize($t['content'] ?? ''); ?>"><?php echo sanitize($t['name'] ?? ''); ?></option>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mb-3" id="broadcastPreview" style="display:none;">
                <label class="form-label fw-semibold">Message Preview</label>
                <div class="bg-light rounded p-3 small" id="broadcastPreviewText" style="white-space:pre-wrap;"></div>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Recipients</label>
                <textarea class="form-control" name="recipients" rows="4" placeholder="919876543210&#10;919876543211&#10;919876543212" required></textarea>
                <div class="form-text">One phone number per line (with country code, no + or spaces)</div>
              </div>
              <button type="submit" class="btn btn-success w-100"><i class="fas fa-paper-plane me-1"></i>Send Broadcast</button>
            </form>
          </div>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent"><h5 class="mb-0">Past Broadcasts</h5></div>
          <div class="card-body">
            <div class="table-responsive">
            <table class="table table-hover datatable w-100">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Template</th>
                  <th><?php echo sanitize($lang->get('admin.total_sent')); ?></th>
                  <th><?php echo sanitize($lang->get('admin.total_failed')); ?></th>
                  <th><?php echo sanitize($lang->get('common.status')); ?></th>
                  <th>Sent At</th>
                </tr>
              </thead>
              <tbody>
                <?php $idx = 1; foreach ($broadcasts as $b): ?>
                  <?php
                    $tpl = $db->getById('whatsapp_templates', $b['template_id'] ?? '');
                    $tplName = $tpl['name'] ?? 'Custom Message';
                  ?>
                  <tr>
                    <td><?php echo $idx++; ?></td>
                    <td><?php echo sanitize($tplName); ?></td>
                    <td><span class="badge bg-success"><?php echo sanitize($b['sent_count'] ?? '0'); ?></span></td>
                    <td><span class="badge bg-danger"><?php echo sanitize($b['failed_count'] ?? '0'); ?></span></td>
                    <td><span class="badge bg-info"><?php echo sanitize(ucfirst($b['status'] ?? '')); ?></span></td>
                    <td><?php echo formatDate($b['sent_at'] ?? $b['created_at'] ?? ''); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="waAutoRemindersTab">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <h5 class="mb-1"><i class="fas fa-clock text-primary me-2"></i>Auto-Reminder Configuration</h5>
                <small class="text-muted">Configure automatic WhatsApp reminders for classes, exams, and payments</small>
              </div>
            </div>
          </div>
          <div class="card-body">
            <div class="alert alert-info small mb-4">
              <i class="fas fa-info-circle me-1"></i>
              <strong>How auto-reminders work:</strong>
              <ul class="mb-0 mt-2">
                <li><strong>Class Reminders:</strong> Automatically sent to enrolled students before a scheduled live class</li>
                <li><strong>Exam Reminders:</strong> Daily reminder to students with pending exams</li>
                <li><strong>Payment Confirmation:</strong> Sent automatically when a payment is recorded</li>
                <li><strong>Enrollment Confirmation:</strong> Sent automatically when a student enrolls in a course</li>
              </ul>
              <hr class="my-2">
              <i class="fas fa-cog me-1"></i> Use the <strong>"Run Auto-Reminders Now"</strong> button to trigger class &amp; exam reminders manually, or set up a cron job calling <code>GET /api/whatsapp?action=run-auto-reminders</code> every 15 minutes.
            </div>
            <form id="autoReminderForm">
              <?php echo csrf_field(); ?>
              <div class="mb-4">
                <h6 class="fw-semibold mb-3"><i class="fas fa-video text-success me-2"></i>Live Class Reminders</h6>
                <div class="row align-items-center">
                  <div class="col-md-6">
                    <div class="form-check form-switch mb-2">
                      <input class="form-check-input" type="checkbox" id="autoClassReminder" <?php echo ($ws['auto_class_reminder'] ?? 'false') === 'true' ? 'checked' : ''; ?>>
                      <label class="form-check-label fw-semibold" for="autoClassReminder">Enable Class Reminders</label>
                    </div>
                    <small class="text-muted">Send WhatsApp reminder before each scheduled live class</small>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label fw-semibold">Remind Before (minutes)</label>
                    <select class="form-select" id="classReminderMinutes">
                      <option value="15" <?php echo ($ws['class_reminder_minutes'] ?? '60') === '15' ? 'selected' : ''; ?>>15 minutes</option>
                      <option value="30" <?php echo ($ws['class_reminder_minutes'] ?? '60') === '30' ? 'selected' : ''; ?>>30 minutes</option>
                      <option value="60" <?php echo ($ws['class_reminder_minutes'] ?? '60') === '60' ? 'selected' : ''; ?>>1 hour</option>
                      <option value="120" <?php echo ($ws['class_reminder_minutes'] ?? '60') === '120' ? 'selected' : ''; ?>>2 hours</option>
                      <option value="1440" <?php echo ($ws['class_reminder_minutes'] ?? '60') === '1440' ? 'selected' : ''; ?>>1 day</option>
                    </select>
                  </div>
                </div>
              </div>
              <hr>
              <div class="mb-4">
                <h6 class="fw-semibold mb-3"><i class="fas fa-file-alt text-warning me-2"></i>Exam Reminders</h6>
                <div class="form-check form-switch mb-2">
                  <input class="form-check-input" type="checkbox" id="autoExamReminder" <?php echo ($ws['auto_exam_reminder'] ?? 'false') === 'true' ? 'checked' : ''; ?>>
                  <label class="form-check-label fw-semibold" for="autoExamReminder">Enable Exam Reminders</label>
                </div>
                <small class="text-muted">Send daily reminder to students who have pending (not yet passed) exams</small>
              </div>
              <hr>
              <div class="mb-4">
                <h6 class="fw-semibold mb-3"><i class="fas fa-rupee-sign text-info me-2"></i>Payment Confirmation</h6>
                <div class="form-check form-switch mb-2">
                  <input class="form-check-input" type="checkbox" id="autoPaymentConfirm" <?php echo ($ws['auto_payment_confirm'] ?? 'false') === 'true' ? 'checked' : ''; ?>>
                  <label class="form-check-label fw-semibold" for="autoPaymentConfirm">Enable Payment Confirmations</label>
                </div>
                <small class="text-muted">Automatically send payment receipt via WhatsApp when payment is recorded</small>
              </div>
              <hr>
              <div class="mb-4">
                <h6 class="fw-semibold mb-3"><i class="fas fa-user-plus text-primary me-2"></i>Enrollment Confirmation</h6>
                <div class="form-check form-switch mb-2">
                  <input class="form-check-input" type="checkbox" id="autoEnrollmentConfirm" <?php echo ($ws['auto_enrollment_confirm'] ?? 'false') === 'true' ? 'checked' : ''; ?>>
                  <label class="form-check-label fw-semibold" for="autoEnrollmentConfirm">Enable Enrollment Confirmations</label>
                </div>
                <small class="text-muted">Automatically send WhatsApp message when a student enrolls in a course</small>
              </div>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Auto-Reminder Settings</button>
                <button type="button" class="btn btn-outline-success" onclick="runAutoReminders()">
                  <i class="fas fa-play me-1"></i>Run Auto-Reminders Now
                </button>
              </div>
              <div id="autoReminderResult" class="mt-3" style="display:none;"></div>
            </form>
          </div>
        </div>

        <div class="card border-0 shadow-sm mt-4">
          <div class="card-header bg-transparent">
            <h5 class="mb-0"><i class="fas fa-terminal text-secondary me-2"></i>Cron Job Setup</h5>
          </div>
          <div class="card-body">
            <p class="small text-muted mb-2">To automate reminders, set up a cron job on your server that calls the auto-reminder endpoint periodically:</p>
            <div class="bg-light rounded p-3 mb-3" style="font-family:monospace;font-size:0.82rem;">
              */15 * * * * curl -s "<?php echo getBaseUrl(); ?>/api/whatsapp?action=run-auto-reminders" > /dev/null 2>&1
            </div>
            <small class="text-muted"><i class="fas fa-info-circle me-1"></i>This runs every 15 minutes and triggers class &amp; exam reminders. Payment and enrollment confirmations are sent instantly when the event occurs.</small>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="waLogsTab">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
        <table class="table table-hover datatable w-100">
          <thead>
            <tr>
              <th>#</th>
              <th>Recipient</th>
              <th>Message</th>
              <th><?php echo sanitize($lang->get('common.status')); ?></th>
              <th>Error</th>
              <th>Sent At</th>
            </tr>
          </thead>
          <tbody>
            <?php $idx = 1; foreach ($logs as $l): ?>
              <tr>
                <td><?php echo $idx++; ?></td>
                <td><?php echo sanitize($l['recipient'] ?? ''); ?></td>
                <td><small><?php echo sanitize(mb_substr($l['message'] ?? '', 0, 80)); ?></small></td>
                <td>
                  <span class="badge bg-<?php echo ($l['status'] ?? '') === 'sent' ? 'success' : (($l['status'] ?? '') === 'failed' ? 'danger' : 'warning'); ?>">
                    <?php echo sanitize(ucfirst($l['status'] ?? '')); ?>
                  </span>
                </td>
                <td><small class="text-danger"><?php echo sanitize($l['error_message'] ?? ''); ?></small></td>
                <td><?php echo formatDate($l['sent_at'] ?? $l['created_at'] ?? ''); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="templateModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="templateModalTitle">Add Template</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="templateForm">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="template_action" value="add" id="templateAction">
        <input type="hidden" name="id" id="templateId">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Template Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="name" id="templateName" required placeholder="e.g., Class Reminder">
          </div>
          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label fw-semibold mb-0">Message Content <span class="text-danger">*</span></label>
              <button type="button" class="btn btn-outline-info btn-sm" onclick="document.getElementById('variablesHelp').style.display = document.getElementById('variablesHelp').style.display === 'none' ? 'block' : 'none'">
                <i class="fas fa-question-circle me-1"></i>Variables Help
              </button>
            </div>
            <div id="variablesHelp" class="card border-info mb-2" style="display:none;">
              <div class="card-body p-3">
                <h6 class="card-title text-info mb-2"><i class="fas fa-code me-1"></i>Available Variables <small class="text-muted">(click to insert)</small></h6>
                <div class="row g-2">
                  <div class="col-12">
                    <small class="text-muted fw-semibold d-block mb-1"><i class="fas fa-user me-1"></i>Student Info</small>
                    <span class="badge bg-primary bg-opacity-10 text-primary me-1 mb-1 var-badge" role="button" onclick="insertVariable('name')">{{name}}</span>
                    <span class="badge bg-primary bg-opacity-10 text-primary me-1 mb-1 var-badge" role="button" onclick="insertVariable('email')">{{email}}</span>
                    <span class="badge bg-primary bg-opacity-10 text-primary me-1 mb-1 var-badge" role="button" onclick="insertVariable('mobile')">{{mobile}}</span>
                    <span class="badge bg-primary bg-opacity-10 text-primary me-1 mb-1 var-badge" role="button" onclick="insertVariable('student_id')">{{student_id}}</span>
                  </div>
                  <div class="col-12">
                    <small class="text-muted fw-semibold d-block mb-1"><i class="fas fa-book me-1"></i>Course Info</small>
                    <span class="badge bg-success bg-opacity-10 text-success me-1 mb-1 var-badge" role="button" onclick="insertVariable('course')">{{course}}</span>
                    <span class="badge bg-success bg-opacity-10 text-success me-1 mb-1 var-badge" role="button" onclick="insertVariable('course_id')">{{course_id}}</span>
                    <span class="badge bg-success bg-opacity-10 text-success me-1 mb-1 var-badge" role="button" onclick="insertVariable('module')">{{module}}</span>
                    <span class="badge bg-success bg-opacity-10 text-success me-1 mb-1 var-badge" role="button" onclick="insertVariable('lesson')">{{lesson}}</span>
                  </div>
                  <div class="col-12">
                    <small class="text-muted fw-semibold d-block mb-1"><i class="fas fa-video me-1"></i>Live Class Info</small>
                    <span class="badge bg-warning bg-opacity-10 text-warning me-1 mb-1 var-badge" role="button" onclick="insertVariable('class_name')">{{class_name}}</span>
                    <span class="badge bg-warning bg-opacity-10 text-warning me-1 mb-1 var-badge" role="button" onclick="insertVariable('date')">{{date}}</span>
                    <span class="badge bg-warning bg-opacity-10 text-warning me-1 mb-1 var-badge" role="button" onclick="insertVariable('time')">{{time}}</span>
                    <span class="badge bg-warning bg-opacity-10 text-warning me-1 mb-1 var-badge" role="button" onclick="insertVariable('duration')">{{duration}}</span>
                    <span class="badge bg-warning bg-opacity-10 text-warning me-1 mb-1 var-badge" role="button" onclick="insertVariable('meeting_link')">{{meeting_link}}</span>
                  </div>
                  <div class="col-12">
                    <small class="text-muted fw-semibold d-block mb-1"><i class="fas fa-file-alt me-1"></i>Exam & Certificate</small>
                    <span class="badge bg-danger bg-opacity-10 text-danger me-1 mb-1 var-badge" role="button" onclick="insertVariable('exam_name')">{{exam_name}}</span>
                    <span class="badge bg-danger bg-opacity-10 text-danger me-1 mb-1 var-badge" role="button" onclick="insertVariable('score')">{{score}}</span>
                    <span class="badge bg-danger bg-opacity-10 text-danger me-1 mb-1 var-badge" role="button" onclick="insertVariable('passing_score')">{{passing_score}}</span>
                    <span class="badge bg-danger bg-opacity-10 text-danger me-1 mb-1 var-badge" role="button" onclick="insertVariable('certificate_number')">{{certificate_number}}</span>
                    <span class="badge bg-danger bg-opacity-10 text-danger me-1 mb-1 var-badge" role="button" onclick="insertVariable('result')">{{result}}</span>
                  </div>
                  <div class="col-12">
                    <small class="text-muted fw-semibold d-block mb-1"><i class="fas fa-rupee-sign me-1"></i>Payment Info</small>
                    <span class="badge bg-info bg-opacity-10 text-info me-1 mb-1 var-badge" role="button" onclick="insertVariable('amount')">{{amount}}</span>
                    <span class="badge bg-info bg-opacity-10 text-info me-1 mb-1 var-badge" role="button" onclick="insertVariable('transaction_id')">{{transaction_id}}</span>
                    <span class="badge bg-info bg-opacity-10 text-info me-1 mb-1 var-badge" role="button" onclick="insertVariable('payment_date')">{{payment_date}}</span>
                    <span class="badge bg-info bg-opacity-10 text-info me-1 mb-1 var-badge" role="button" onclick="insertVariable('payment_status')">{{payment_status}}</span>
                  </div>
                  <div class="col-12">
                    <small class="text-muted fw-semibold d-block mb-1"><i class="fas fa-cog me-1"></i>General</small>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary me-1 mb-1 var-badge" role="button" onclick="insertVariable('message')">{{message}}</span>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary me-1 mb-1 var-badge" role="button" onclick="insertVariable('academy_name')">{{academy_name}}</span>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary me-1 mb-1 var-badge" role="button" onclick="insertVariable('website_url')">{{website_url}}</span>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary me-1 mb-1 var-badge" role="button" onclick="insertVariable('today_date')">{{today_date}}</span>
                  </div>
                </div>
              </div>
            </div>
            <textarea class="form-control" name="content" id="templateContent" rows="6" placeholder="Hello {{name}},&#10;&#10;Your class {{class_name}} is scheduled on {{date}}.&#10;&#10;Regards,&#10;SafeCore Safety Academy" required></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Variables</label>
            <input type="text" class="form-control" name="variables" id="templateVariables" placeholder="name, course, date, time">
            <div class="form-text">Comma-separated list of variable names used in the template (auto-filled when you insert variables)</div>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" id="templateActiveSwitch" value="true" checked>
            <label class="form-check-label"><?php echo sanitize($lang->get('common.active')); ?></label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo sanitize($lang->get('common.cancel')); ?></button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i><?php echo sanitize($lang->get('common.save')); ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  $('.datatable').DataTable({responsive:true, dom:'Bfrtip', buttons:['csv','excel','print']});
});

const templates = <?php echo json_encode($templates); ?>;

function insertVariable(varName) {
  var textarea = document.getElementById('templateContent');
  var start = textarea.selectionStart;
  var end = textarea.selectionEnd;
  var text = textarea.value;
  var insert = '{{' + varName + '}}';
  textarea.value = text.substring(0, start) + insert + text.substring(end);
  textarea.selectionStart = textarea.selectionEnd = start + insert.length;
  textarea.focus();
  var varsInput = document.getElementById('templateVariables');
  var existing = varsInput.value.split(',').map(function(v) { return v.trim(); }).filter(function(v) { return v.length > 0; });
  if (existing.indexOf(varName) === -1) {
    existing.push(varName);
    varsInput.value = existing.join(', ');
  }
}

function toggleTokenVisibility() {
  var inp = document.getElementById('wa_api_token');
  var icon = document.getElementById('tokenEyeIcon');
  if (inp.type === 'password') { inp.type = 'text'; icon.className = 'fas fa-eye-slash'; }
  else { inp.type = 'password'; icon.className = 'fas fa-eye'; }
}

document.getElementById('waSettingsForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var data = {
    action: 'save-settings',
    id: this.querySelector('[name="id"]').value,
    provider: 'ultramsg',
    instance_id: document.getElementById('wa_instance_id').value,
    api_token: document.getElementById('wa_api_token').value,
    api_url: 'https://api.ultramsg.com/' + document.getElementById('wa_instance_id').value + '/messages/chat',
    is_active: document.getElementById('waActive').checked ? 'true' : 'false'
  };
  SafeCore.ajaxRequest('/api/whatsapp', { method: 'POST', body: JSON.stringify(data) })
    .then(function(d) {
      if (d.success) toastr.success(d.message || 'Settings saved successfully');
      else toastr.error(d.message || 'Error saving settings');
    });
});

function testConnection() {
  var instanceId = document.getElementById('wa_instance_id').value;
  var token = document.getElementById('wa_api_token').value;
  if (!instanceId || !token) { toastr.error('Please enter Instance ID and API Token first'); return; }
  var resultDiv = document.getElementById('testResult');
  resultDiv.style.display = 'block';
  resultDiv.className = 'mt-3 alert alert-info';
  resultDiv.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Testing connection...';
  SafeCore.ajaxRequest('/api/whatsapp', {
    method: 'POST',
    body: JSON.stringify({ action: 'test-connection', instance_id: instanceId, api_token: token })
  }).then(function(d) {
    if (d.success) {
      resultDiv.className = 'mt-3 alert alert-success';
      resultDiv.innerHTML = '<i class="fas fa-check-circle me-1"></i>' + (d.message || 'Connection successful!');
    } else {
      resultDiv.className = 'mt-3 alert alert-danger';
      resultDiv.innerHTML = '<i class="fas fa-times-circle me-1"></i>' + (d.message || 'Connection failed');
    }
  });
}

document.getElementById('chatButtonForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var phone = document.getElementById('chat_phone').value.trim();
  if (!phone) { toastr.error('Please enter a phone number'); return; }
  var data = {
    action: 'save-settings',
    id: this.querySelector('[name="id"]').value,
    instance_id: document.getElementById('wa_instance_id').value,
    api_token: document.getElementById('wa_api_token').value,
    api_url: document.getElementById('wa_instance_id').value ? 'https://api.ultramsg.com/' + document.getElementById('wa_instance_id').value + '/messages/chat' : '',
    is_active: document.getElementById('waActive').checked ? 'true' : 'false',
    chat_phone: phone,
    chat_message: document.getElementById('chat_message').value.trim(),
    chat_enabled: document.getElementById('chatEnabled').checked ? 'true' : 'false'
  };
  SafeCore.ajaxRequest('/api/whatsapp', { method: 'POST', body: JSON.stringify(data) })
    .then(function(d) {
      if (d.success) toastr.success('Chat button settings saved!');
      else toastr.error(d.message || 'Failed to save settings');
    });
});

document.getElementById('testMessageForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var phone = document.getElementById('test_phone').value.trim();
  var message = document.getElementById('test_message').value.trim();
  if (!phone || !message) return;
  var resultDiv = document.getElementById('testMsgResult');
  resultDiv.style.display = 'block';
  resultDiv.className = 'mt-2 alert alert-info';
  resultDiv.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Sending...';
  SafeCore.ajaxRequest('/api/whatsapp', {
    method: 'POST',
    body: JSON.stringify({ action: 'send', recipient: phone, message: message })
  }).then(function(d) {
    if (d.success) {
      resultDiv.className = 'mt-2 alert alert-success';
      resultDiv.innerHTML = '<i class="fas fa-check-circle me-1"></i>' + (d.message || 'Sent!');
    } else {
      resultDiv.className = 'mt-2 alert alert-danger';
      resultDiv.innerHTML = '<i class="fas fa-times-circle me-1"></i>' + (d.message || 'Failed');
    }
  });
});

function resetTemplateForm() {
  document.getElementById('templateForm').reset();
  document.getElementById('templateAction').value = 'add';
  document.getElementById('templateId').value = '';
  document.getElementById('templateActiveSwitch').checked = true;
  document.getElementById('templateModalTitle').textContent = 'Add Template';
}

function editTemplate(id) {
  var t = templates.find(function(x) { return x.id === id; });
  if (!t) return;
  document.getElementById('templateAction').value = 'update';
  document.getElementById('templateId').value = t.id;
  document.getElementById('templateName').value = t.name || '';
  document.getElementById('templateContent').value = t.content || '';
  document.getElementById('templateVariables').value = t.variables || '';
  document.getElementById('templateActiveSwitch').checked = (t.is_active || 'true') === 'true';
  document.getElementById('templateModalTitle').textContent = 'Edit Template';
  new bootstrap.Modal(document.getElementById('templateModal')).show();
}

document.getElementById('templateForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var tplAction = document.getElementById('templateAction').value;
  var apiAction = tplAction === 'update' ? 'update-template' : 'add-template';
  var data = {
    action: apiAction,
    id: document.getElementById('templateId').value,
    name: document.getElementById('templateName').value,
    content: document.getElementById('templateContent').value,
    variables: document.getElementById('templateVariables').value,
    is_active: document.getElementById('templateActiveSwitch').checked ? 'true' : 'false'
  };
  SafeCore.ajaxRequest('/api/whatsapp', { method: 'POST', body: JSON.stringify(data) })
    .then(function(d) {
      if (d.success) { toastr.success(d.message || 'Saved'); setTimeout(function() { location.reload(); }, 800); }
      else toastr.error(d.message || 'Error');
    });
});

function deleteTemplate(id) {
  Swal.fire({title:'Delete this template?', icon:'warning', showCancelButton:true, confirmButtonColor:'#dc3545', confirmButtonText:'Delete'}).then(function(r) {
    if (r.isConfirmed) {
      SafeCore.ajaxRequest('/api/whatsapp', {
        method: 'POST',
        body: JSON.stringify({ action: 'delete-template', id: id })
      }).then(function(d) {
        if (d.success) { toastr.success('Deleted'); setTimeout(function() { location.reload(); }, 800); }
        else toastr.error(d.message || 'Error');
      });
    }
  });
}

document.getElementById('broadcast_template').addEventListener('change', function() {
  var sel = this.options[this.selectedIndex];
  var preview = document.getElementById('broadcastPreview');
  var previewText = document.getElementById('broadcastPreviewText');
  if (sel.value) {
    preview.style.display = 'block';
    previewText.textContent = sel.getAttribute('data-content') || '';
  } else {
    preview.style.display = 'none';
  }
});

document.getElementById('broadcastForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var templateId = document.getElementById('broadcast_template').value;
  var recipientsText = this.querySelector('[name="recipients"]').value.trim();
  var recipients = recipientsText.split(/[\n,]+/).map(function(r) { return r.trim().replace(/[^0-9]/g, ''); }).filter(function(r) { return r.length > 0; });
  if (recipients.length === 0) { toastr.error('Please enter at least one recipient'); return; }
  SafeCore.ajaxRequest('/api/whatsapp', {
    method: 'POST',
    body: JSON.stringify({ action: 'broadcast', template_id: templateId, recipients: recipients })
  }).then(function(d) {
    if (d.success) {
      toastr.success(d.message || 'Broadcast sent');
      setTimeout(function() { location.reload(); }, 1000);
    } else toastr.error(d.message || 'Error');
  });
});

function addDefaultTemplates() {
  SafeCore.ajaxRequest('/api/whatsapp', {
    method: 'POST',
    body: JSON.stringify({ action: 'add-default-templates' })
  }).then(function(d) {
    if (d.success) { toastr.success(d.message || 'Default templates added'); setTimeout(function() { location.reload(); }, 800); }
    else toastr.error(d.message || 'Error');
  });
}

document.getElementById('autoReminderForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var data = {
    action: 'save-auto-reminder-settings',
    auto_class_reminder: document.getElementById('autoClassReminder').checked ? 'true' : 'false',
    class_reminder_minutes: document.getElementById('classReminderMinutes').value,
    auto_exam_reminder: document.getElementById('autoExamReminder').checked ? 'true' : 'false',
    auto_payment_confirm: document.getElementById('autoPaymentConfirm').checked ? 'true' : 'false',
    auto_enrollment_confirm: document.getElementById('autoEnrollmentConfirm').checked ? 'true' : 'false'
  };
  SafeCore.ajaxRequest('/api/whatsapp', { method: 'POST', body: JSON.stringify(data) })
    .then(function(d) {
      if (d.success) toastr.success(d.message || 'Auto-reminder settings saved');
      else toastr.error(d.message || 'Error saving settings');
    });
});

function runAutoReminders() {
  var resultDiv = document.getElementById('autoReminderResult');
  resultDiv.style.display = 'block';
  resultDiv.className = 'mt-3 alert alert-info';
  resultDiv.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Running auto-reminders...';
  SafeCore.ajaxRequest('/api/whatsapp', {
    method: 'POST',
    body: JSON.stringify({ action: 'run-auto-reminders' })
  }).then(function(d) {
    if (d.success) {
      var count = (d.data && d.data.length) || 0;
      resultDiv.className = 'mt-3 alert alert-success';
      var html = '<i class="fas fa-check-circle me-1"></i>' + (d.message || 'Done');
      if (count > 0) {
        html += '<ul class="mb-0 mt-2">';
        d.data.forEach(function(r) {
          var icon = r.status === 'sent' ? '<i class="fas fa-check text-success me-1"></i>' : '<i class="fas fa-times text-danger me-1"></i>';
          html += '<li>' + icon + r.type.replace('_', ' ') + ' → ' + r.recipient + ' (' + r.status + ')</li>';
        });
        html += '</ul>';
      }
      resultDiv.innerHTML = html;
    } else {
      resultDiv.className = 'mt-3 alert alert-danger';
      resultDiv.innerHTML = '<i class="fas fa-times-circle me-1"></i>' + (d.message || 'Error');
    }
  });
}
</script>

<style>
.var-badge { cursor: pointer; font-size: 0.8rem; padding: 5px 10px; transition: transform 0.15s, box-shadow 0.15s; }
.var-badge:hover { transform: scale(1.08); box-shadow: 0 2px 6px rgba(0,0,0,0.15); }
</style>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
