<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = 'AI Chat';

$settings = $db->getAll('site_settings');
$s = !empty($settings) ? $settings[0] : [];

$inworldKeys = str_replace('|', "\n", $s['inworld_api_keys'] ?? '');
$chatEnabled = ($s['chat_enabled'] ?? 'false') === 'true';
$botName = $s['chat_bot_name'] ?? 'SafeCore AI Assistant';
$welcomeMsg = $s['chat_welcome_message'] ?? 'Hello! How can I help you today?';
$defaultLang = $s['chat_default_language'] ?? 'en';
$workspace = $s['inworld_workspace'] ?? '';
$character = $s['inworld_character'] ?? '';

ob_start();
?>

<style>
.chat-page-wrap {
  display: flex;
  gap: 0;
  height: calc(100vh - 80px);
  margin: -1.5rem;
  overflow: hidden;
}
.chat-sidebar {
  width: 340px;
  min-width: 340px;
  background: var(--bs-body-bg, #fff);
  border-right: 1px solid var(--bs-border-color, #e5e5e5);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
.chat-sidebar-header {
  padding: 16px 20px;
  border-bottom: 1px solid var(--bs-border-color, #e5e5e5);
  flex-shrink: 0;
}
.chat-sidebar-header h5 {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  gap: 8px;
}
.chat-sidebar-search {
  padding: 12px 20px 8px;
  flex-shrink: 0;
}
.chat-sidebar-search input {
  border-radius: 20px;
  padding: 7px 14px 7px 36px;
  font-size: 0.82rem;
  border: 1px solid var(--bs-border-color, #ddd);
  background: var(--bs-tertiary-bg, #f8f9fa);
  width: 100%;
}
.chat-sidebar-search .search-icon {
  position: absolute;
  left: 32px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--bs-secondary-color, #999);
  font-size: 0.78rem;
}
.chat-session-list {
  flex: 1;
  overflow-y: auto;
  padding: 8px 12px;
}
.chat-session-item {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 12px 14px;
  border-radius: 10px;
  cursor: pointer;
  transition: background 0.15s;
  position: relative;
}
.chat-session-item:hover {
  background: var(--bs-tertiary-bg, #f0f2f5);
}
.chat-session-item.active {
  background: rgba(67, 97, 238, 0.08);
  border: 1px solid rgba(67, 97, 238, 0.15);
}
.chat-session-avatar {
  width: 40px;
  height: 40px;
  min-width: 40px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--sc-primary, #4361ee), var(--sc-accent, #f72585));
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.8rem;
  font-weight: 700;
}
.chat-session-avatar.guest {
  background: linear-gradient(135deg, #6c757d, #495057);
}
.chat-session-info {
  flex: 1;
  min-width: 0;
}
.chat-session-name {
  font-weight: 600;
  font-size: 0.85rem;
  color: var(--bs-body-color);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.chat-session-preview {
  font-size: 0.75rem;
  color: var(--bs-secondary-color, #888);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-top: 2px;
}
.chat-session-meta {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 3px;
}
.chat-session-meta .badge {
  font-size: 0.65rem;
  padding: 2px 6px;
}
.chat-session-time {
  font-size: 0.68rem;
  color: var(--bs-secondary-color, #aaa);
  white-space: nowrap;
}
.chat-session-actions {
  position: absolute;
  right: 10px;
  top: 10px;
  display: none;
}
.chat-session-item:hover .chat-session-actions {
  display: flex;
  gap: 4px;
}
.chat-session-actions button {
  width: 26px;
  height: 26px;
  border: none;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.7rem;
  cursor: pointer;
  transition: background 0.15s;
}
.chat-session-actions .btn-del {
  background: rgba(220, 53, 69, 0.1);
  color: #dc3545;
}
.chat-session-actions .btn-del:hover {
  background: rgba(220, 53, 69, 0.2);
}
.chat-main {
  flex: 1;
  display: flex;
  flex-direction: column;
  background: var(--bs-tertiary-bg, #f8f9fa);
  overflow: hidden;
}
.chat-main-header {
  padding: 14px 24px;
  background: var(--bs-body-bg, #fff);
  border-bottom: 1px solid var(--bs-border-color, #e5e5e5);
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-shrink: 0;
}
.chat-main-header h6 {
  margin: 0;
  font-weight: 700;
  font-size: 0.95rem;
}
.chat-main-body {
  flex: 1;
  overflow-y: auto;
  padding: 24px;
}
.chat-empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 100%;
  color: var(--bs-secondary-color, #999);
  text-align: center;
}
.chat-empty-state i {
  font-size: 3rem;
  opacity: 0.3;
  margin-bottom: 16px;
}
.chat-empty-state p {
  font-size: 0.9rem;
  margin: 0;
}
.chat-msg {
  margin-bottom: 16px;
  display: flex;
  gap: 10px;
  max-width: 85%;
}
.chat-msg.user-msg {
  margin-left: auto;
  flex-direction: row-reverse;
}
.chat-msg-avatar {
  width: 32px;
  height: 32px;
  min-width: 32px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.7rem;
  flex-shrink: 0;
}
.chat-msg.bot-msg .chat-msg-avatar {
  background: linear-gradient(135deg, var(--sc-primary, #4361ee), var(--sc-accent, #f72585));
  color: #fff;
}
.chat-msg.user-msg .chat-msg-avatar {
  background: var(--bs-secondary-bg, #e9ecef);
  color: var(--bs-body-color, #555);
}
.chat-msg-bubble {
  padding: 10px 14px;
  border-radius: 14px;
  font-size: 0.85rem;
  line-height: 1.5;
  white-space: pre-wrap;
  word-wrap: break-word;
}
.chat-msg.bot-msg .chat-msg-bubble {
  background: var(--bs-body-bg, #fff);
  color: var(--bs-body-color, #333);
  border-bottom-left-radius: 4px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.06);
}
.chat-msg.user-msg .chat-msg-bubble {
  background: linear-gradient(135deg, var(--sc-primary, #4361ee), #5a7cf7);
  color: #fff;
  border-bottom-right-radius: 4px;
}
.chat-msg-time {
  font-size: 0.65rem;
  color: var(--bs-secondary-color, #aaa);
  margin-top: 4px;
  padding: 0 4px;
}
.chat-msg.user-msg .chat-msg-time {
  text-align: right;
}
.settings-panel {
  position: fixed;
  top: 0;
  right: -480px;
  width: 480px;
  height: 100vh;
  background: var(--bs-body-bg, #fff);
  box-shadow: -4px 0 20px rgba(0,0,0,0.12);
  z-index: 1060;
  transition: right 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
.settings-panel.open {
  right: 0;
}
.settings-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0,0,0,0.3);
  z-index: 1055;
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.3s;
}
.settings-overlay.open {
  opacity: 1;
  pointer-events: auto;
}
.settings-panel-header {
  padding: 18px 24px;
  border-bottom: 1px solid var(--bs-border-color, #e5e5e5);
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-shrink: 0;
}
.settings-panel-header h5 {
  margin: 0;
  font-weight: 700;
  font-size: 1rem;
}
.settings-panel-body {
  flex: 1;
  overflow-y: auto;
  padding: 24px;
}
.settings-section {
  margin-bottom: 24px;
}
.settings-section-title {
  font-size: 0.8rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--bs-secondary-color, #888);
  margin-bottom: 12px;
  display: flex;
  align-items: center;
  gap: 6px;
}
.settings-panel-footer {
  padding: 16px 24px;
  border-top: 1px solid var(--bs-border-color, #e5e5e5);
  flex-shrink: 0;
}
.stats-row {
  display: flex;
  gap: 12px;
  margin-bottom: 16px;
}
.stat-card {
  flex: 1;
  padding: 14px;
  background: var(--bs-tertiary-bg, #f8f9fa);
  border-radius: 10px;
  text-align: center;
}
.stat-card .stat-val {
  font-size: 1.3rem;
  font-weight: 700;
  color: var(--sc-primary, #4361ee);
}
.stat-card .stat-label {
  font-size: 0.7rem;
  color: var(--bs-secondary-color, #888);
  margin-top: 2px;
}
.chat-no-sessions {
  text-align: center;
  padding: 40px 20px;
  color: var(--bs-secondary-color, #aaa);
}
.chat-no-sessions i {
  font-size: 2rem;
  opacity: 0.3;
  margin-bottom: 10px;
  display: block;
}
@media (max-width: 991px) {
  .chat-page-wrap { flex-direction: column; height: auto; margin: -1rem; }
  .chat-sidebar { width: 100%; min-width: 100%; max-height: 50vh; }
  .chat-main { min-height: 50vh; }
  .settings-panel { width: 100%; right: -100%; }
}
</style>

<div class="chat-page-wrap">
  <div class="chat-sidebar">
    <div class="chat-sidebar-header">
      <h5>
        <i class="fas fa-robot" style="color: var(--sc-primary, #4361ee);"></i>
        AI Chat
        <span class="badge bg-<?php echo $chatEnabled ? 'success' : 'secondary'; ?> ms-auto" style="font-size:0.7rem;">
          <?php echo $chatEnabled ? 'Active' : 'Off'; ?>
        </span>
      </h5>
    </div>
    <div class="stats-row px-3 pt-3">
      <div class="stat-card">
        <div class="stat-val" id="statSessions">-</div>
        <div class="stat-label">Sessions</div>
      </div>
      <div class="stat-card">
        <div class="stat-val" id="statMessages">-</div>
        <div class="stat-label">Messages</div>
      </div>
      <div class="stat-card">
        <div class="stat-val" id="statLangs">-</div>
        <div class="stat-label">Languages</div>
      </div>
    </div>
    <div class="chat-sidebar-search" style="position:relative;">
      <i class="fas fa-search search-icon"></i>
      <input type="text" id="sessionSearch" placeholder="Search sessions..." oninput="filterSessions(this.value)">
    </div>
    <div class="chat-session-list" id="sessionList">
      <div class="chat-no-sessions">
        <i class="fas fa-spinner fa-spin"></i>
        Loading sessions...
      </div>
    </div>
  </div>

  <div class="chat-main">
    <div class="chat-main-header">
      <div>
        <h6 id="chatViewTitle"><i class="fas fa-comments me-2 text-primary"></i>Chat Viewer</h6>
        <small class="text-muted" id="chatViewMeta"></small>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-sm btn-outline-secondary" onclick="loadSessions()" title="Refresh Sessions">
          <i class="fas fa-sync-alt"></i>
        </button>
        <button class="btn btn-sm btn-outline-primary" onclick="openSettings()" title="Settings">
          <i class="fas fa-cog"></i>
        </button>
      </div>
    </div>
    <div class="chat-main-body" id="chatViewBody">
      <div class="chat-empty-state">
        <i class="fas fa-comments"></i>
        <p>Select a chat session to view the conversation</p>
        <small class="text-muted mt-2">Or click <i class="fas fa-cog"></i> to configure chat settings</small>
      </div>
    </div>
  </div>
</div>

<div class="settings-overlay" id="settingsOverlay" onclick="closeSettings()"></div>
<div class="settings-panel" id="settingsPanel">
  <div class="settings-panel-header">
    <h5><i class="fas fa-cog me-2"></i>Chat Settings</h5>
    <button class="btn btn-sm btn-outline-secondary" onclick="closeSettings()">
      <i class="fas fa-times"></i>
    </button>
  </div>
  <div class="settings-panel-body">
    <form id="chatSettingsForm">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="save_settings">
      <input type="hidden" name="id" value="<?php echo sanitize($s['id'] ?? ''); ?>">

      <div class="settings-section">
        <div class="settings-section-title"><i class="fas fa-toggle-on"></i> General</div>
        <div class="mb-3">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="chat_enabled" value="true" id="chatEnabledToggle" <?php echo $chatEnabled ? 'checked' : ''; ?>>
            <label class="form-check-label fw-semibold" for="chatEnabledToggle">Enable Chat Widget</label>
          </div>
          <div class="form-text">Show the floating chat bubble on all public pages</div>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold small">Bot Name</label>
          <input type="text" class="form-control form-control-sm" name="chat_bot_name" value="<?php echo sanitize($botName); ?>">
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold small">Welcome Message</label>
          <textarea class="form-control form-control-sm" name="chat_welcome_message" rows="2"><?php echo sanitize($welcomeMsg); ?></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold small">Default Language</label>
          <select class="form-select form-select-sm" name="chat_default_language">
            <?php
            $languages = [
              'en' => 'English', 'hi' => 'Hindi', 'bn' => 'Bengali', 'te' => 'Telugu', 'ta' => 'Tamil',
              'mr' => 'Marathi', 'gu' => 'Gujarati', 'kn' => 'Kannada', 'ml' => 'Malayalam', 'pa' => 'Punjabi',
              'ur' => 'Urdu', 'ar' => 'Arabic', 'es' => 'Spanish', 'fr' => 'French', 'de' => 'German',
              'pt' => 'Portuguese', 'ru' => 'Russian', 'ja' => 'Japanese', 'ko' => 'Korean', 'zh' => 'Chinese',
              'th' => 'Thai', 'vi' => 'Vietnamese', 'id' => 'Indonesian', 'ms' => 'Malay',
              'tr' => 'Turkish', 'pl' => 'Polish', 'nl' => 'Dutch', 'it' => 'Italian', 'sv' => 'Swedish'
            ];
            foreach ($languages as $code => $name):
            ?>
              <option value="<?php echo $code; ?>" <?php echo $defaultLang === $code ? 'selected' : ''; ?>><?php echo $name; ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="settings-section">
        <div class="settings-section-title"><i class="fas fa-key"></i> Inworld.ai API</div>
        <div class="mb-3">
          <label class="form-label fw-semibold small">API Key</label>
          <textarea class="form-control form-control-sm font-monospace" name="inworld_api_keys" rows="2" placeholder="Base64 API key..." style="font-size:0.72rem;word-break:break-all;"><?php echo sanitize($inworldKeys); ?></textarea>
          <div class="form-text">Leave empty to use built-in responses</div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label fw-semibold small">Workspace</label>
            <input type="text" class="form-control form-control-sm" name="inworld_workspace" value="<?php echo sanitize($workspace); ?>" placeholder="my-workspace">
          </div>
          <div class="col-6">
            <label class="form-label fw-semibold small">Character</label>
            <input type="text" class="form-control form-control-sm" name="inworld_character" value="<?php echo sanitize($character); ?>" placeholder="safety-assistant">
          </div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" id="testKeyBtn" onclick="testApiKey()">
          <i class="fas fa-vial me-1"></i>Test Key
        </button>
        <div id="testKeyResult" class="mt-2"></div>
      </div>

      <div class="settings-section">
        <div class="settings-section-title"><i class="fas fa-info-circle"></i> Info</div>
        <div class="alert alert-light border small mb-0">
          <strong>Without API keys</strong>, the chat uses built-in responses about courses, certifications, fees, and safety training. Configure Inworld.ai for advanced AI conversations.
        </div>
      </div>
    </form>
  </div>
  <div class="settings-panel-footer">
    <button type="button" class="btn btn-primary w-100" onclick="saveSettings()">
      <i class="fas fa-save me-2"></i>Save Settings
    </button>
  </div>
</div>

<script>
let allSessions = [];
let activeSessionId = null;

function openSettings() {
  document.getElementById('settingsPanel').classList.add('open');
  document.getElementById('settingsOverlay').classList.add('open');
}
function closeSettings() {
  document.getElementById('settingsPanel').classList.remove('open');
  document.getElementById('settingsOverlay').classList.remove('open');
}

function saveSettings() {
  const form = document.getElementById('chatSettingsForm');
  const formData = new FormData(form);
  if (!form.querySelector('[name="chat_enabled"]').checked) {
    formData.set('chat_enabled', 'false');
  }
  fetch('/api/auth', { method: 'POST', body: formData })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      if (typeof toastr !== 'undefined') toastr.success('Chat settings saved!');
      closeSettings();
    } else {
      if (typeof toastr !== 'undefined') toastr.error(data.message || 'Save failed');
    }
  })
  .catch(() => { if (typeof toastr !== 'undefined') toastr.error('Network error'); });
}

function testApiKey() {
  const keys = document.querySelector('[name="inworld_api_keys"]').value.trim();
  const firstKey = keys.split('\n').map(k => k.trim()).filter(k => k)[0];
  const btn = document.getElementById('testKeyBtn');
  const result = document.getElementById('testKeyResult');
  if (!firstKey) { result.innerHTML = '<div class="alert alert-warning small py-1 px-2 mb-0">Enter an API key first</div>'; return; }
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Testing...';
  const csrfToken = document.querySelector('[name="csrf_token"]')?.value || '';
  fetch('/api/chat', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({action: 'test_key', api_key: firstKey, csrf_token: csrfToken}) })
  .then(r => r.json())
  .then(data => {
    result.innerHTML = '<div class="alert alert-' + (data.success ? 'success' : 'danger') + ' small py-1 px-2 mb-0">' + escapeHtml(data.message) + '</div>';
  })
  .catch(() => { result.innerHTML = '<div class="alert alert-danger small py-1 px-2 mb-0">Connection error</div>'; })
  .finally(() => { btn.disabled = false; btn.innerHTML = '<i class="fas fa-vial me-1"></i>Test Key'; });
}

function loadSessions() {
  const container = document.getElementById('sessionList');
  container.innerHTML = '<div class="chat-no-sessions"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
  fetch('/api/chat?action=list_sessions')
  .then(r => r.json())
  .then(data => {
    if (!data.success || !data.sessions || data.sessions.length === 0) {
      allSessions = [];
      container.innerHTML = '<div class="chat-no-sessions"><i class="fas fa-inbox"></i> No chat sessions yet</div>';
      updateStats();
      return;
    }
    allSessions = data.sessions;
    updateStats();
    renderSessions(allSessions);
  })
  .catch(() => { container.innerHTML = '<div class="chat-no-sessions"><i class="fas fa-exclamation-circle" style="color:#dc3545;"></i> Failed to load</div>'; });
}

function updateStats() {
  document.getElementById('statSessions').textContent = allSessions.length;
  let totalMsgs = 0;
  let langs = new Set();
  allSessions.forEach(s => {
    totalMsgs += s.message_count || 0;
    if (s.language) langs.add(s.language);
  });
  document.getElementById('statMessages').textContent = totalMsgs;
  document.getElementById('statLangs').textContent = langs.size;
}

function renderSessions(sessions) {
  const container = document.getElementById('sessionList');
  if (sessions.length === 0) {
    container.innerHTML = '<div class="chat-no-sessions"><i class="fas fa-search"></i> No matching sessions</div>';
    return;
  }
  let html = '';
  sessions.forEach(s => {
    const isGuest = (s.user_id || '').startsWith('guest_');
    const initial = isGuest ? 'G' : (s.user_id || 'U').charAt(0).toUpperCase();
    const avatarClass = isGuest ? 'chat-session-avatar guest' : 'chat-session-avatar';
    const displayId = isGuest ? 'Guest' : escapeHtml((s.user_id || '').substring(0, 12));
    const timeAgo = formatTimeAgo(s.updated_at || s.created_at || '');
    const isActive = activeSessionId === s.id ? ' active' : '';
    html += '<div class="chat-session-item' + isActive + '" onclick="viewSession(\'' + escapeHtml(s.id) + '\')" data-name="' + escapeHtml(s.session_name || '').toLowerCase() + '" data-user="' + escapeHtml(s.user_id || '').toLowerCase() + '">';
    html += '<div class="' + avatarClass + '">' + initial + '</div>';
    html += '<div class="chat-session-info">';
    html += '<div class="chat-session-name">' + escapeHtml(s.session_name || 'Unnamed') + '</div>';
    const msgPreview = s.last_message ? escapeHtml(s.last_message) : displayId;
    html += '<div class="chat-session-preview">' + msgPreview + '</div>';
    html += '<div class="chat-session-meta">';
    html += '<span class="badge bg-primary">' + (s.message_count || 0) + ' msgs</span>';
    html += '<span class="badge bg-light text-dark border">' + (s.language || 'en').toUpperCase() + '</span>';
    html += '<span class="chat-session-time">' + timeAgo + '</span>';
    html += '</div></div>';
    html += '<div class="chat-session-actions"><button class="btn-del" onclick="event.stopPropagation();deleteSession(\'' + escapeHtml(s.id) + '\')" title="Delete"><i class="fas fa-trash"></i></button></div>';
    html += '</div>';
  });
  container.innerHTML = html;
}

function filterSessions(query) {
  const q = query.toLowerCase().trim();
  if (!q) { renderSessions(allSessions); return; }
  const filtered = allSessions.filter(s => {
    return (s.session_name || '').toLowerCase().includes(q) || (s.user_id || '').toLowerCase().includes(q) || (s.language || '').toLowerCase().includes(q);
  });
  renderSessions(filtered);
}

function viewSession(sessionId) {
  activeSessionId = sessionId;
  renderSessions(allSessions.filter(s => {
    const q = (document.getElementById('sessionSearch').value || '').toLowerCase().trim();
    if (!q) return true;
    return (s.session_name || '').toLowerCase().includes(q) || (s.user_id || '').toLowerCase().includes(q);
  }));
  const body = document.getElementById('chatViewBody');
  const title = document.getElementById('chatViewTitle');
  const meta = document.getElementById('chatViewMeta');
  body.innerHTML = '<div class="chat-empty-state"><i class="fas fa-spinner fa-spin" style="font-size:1.5rem;"></i><p class="mt-2">Loading messages...</p></div>';
  fetch('/api/chat?action=view_session&session_id=' + encodeURIComponent(sessionId))
  .then(r => r.json())
  .then(data => {
    if (!data.success) { body.innerHTML = '<div class="chat-empty-state"><i class="fas fa-exclamation-circle" style="color:#dc3545;"></i><p>Failed to load</p></div>'; return; }
    if (data.session) {
      title.innerHTML = '<i class="fas fa-comments me-2 text-primary"></i>' + escapeHtml(data.session.session_name);
      meta.textContent = 'Language: ' + (data.session.language || 'en').toUpperCase() + ' | User: ' + escapeHtml(data.session.user_id || 'Unknown');
    }
    if (!data.messages || data.messages.length === 0) {
      body.innerHTML = '<div class="chat-empty-state"><i class="fas fa-comment-slash"></i><p>No messages in this session</p></div>';
      return;
    }
    let html = '';
    data.messages.forEach(m => {
      const isUser = m.role === 'user';
      const msgClass = isUser ? 'chat-msg user-msg' : 'chat-msg bot-msg';
      const icon = isUser ? '<i class="fas fa-user"></i>' : '<i class="fas fa-robot"></i>';
      const time = m.created_at ? m.created_at.substring(11, 16) : '';
      html += '<div class="' + msgClass + '">';
      html += '<div class="chat-msg-avatar">' + icon + '</div>';
      html += '<div>';
      html += '<div class="chat-msg-bubble">' + escapeHtml(m.message) + '</div>';
      if (time) html += '<div class="chat-msg-time">' + time + '</div>';
      html += '</div></div>';
    });
    body.innerHTML = html;
    body.scrollTop = body.scrollHeight;
  })
  .catch(() => { body.innerHTML = '<div class="chat-empty-state"><i class="fas fa-exclamation-circle" style="color:#dc3545;"></i><p>Connection error</p></div>'; });
}

function deleteSession(sessionId) {
  if (!confirm('Delete this chat session and all its messages?')) return;
  const csrfToken = document.querySelector('[name="csrf_token"]')?.value || '';
  fetch('/api/chat', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({action: 'delete_session', session_id: sessionId, csrf_token: csrfToken}) })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      if (typeof toastr !== 'undefined') toastr.success('Session deleted');
      if (activeSessionId === sessionId) {
        activeSessionId = null;
        document.getElementById('chatViewBody').innerHTML = '<div class="chat-empty-state"><i class="fas fa-comments"></i><p>Select a chat session to view the conversation</p></div>';
        document.getElementById('chatViewTitle').innerHTML = '<i class="fas fa-comments me-2 text-primary"></i>Chat Viewer';
        document.getElementById('chatViewMeta').textContent = '';
      }
      loadSessions();
    } else {
      if (typeof toastr !== 'undefined') toastr.error(data.message || 'Delete failed');
    }
  });
}

function formatTimeAgo(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr.replace(' ', 'T'));
  const now = new Date();
  const diff = Math.floor((now - d) / 1000);
  if (diff < 60) return 'just now';
  if (diff < 3600) return Math.floor(diff/60) + 'm ago';
  if (diff < 86400) return Math.floor(diff/3600) + 'h ago';
  if (diff < 604800) return Math.floor(diff/86400) + 'd ago';
  return dateStr.substring(5, 10);
}

function escapeHtml(str) {
  if (!str) return '';
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

document.addEventListener('DOMContentLoaded', loadSessions);
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/admin.php';
?>
