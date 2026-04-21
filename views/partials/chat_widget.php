<?php
global $db;
$chatSettings = $db->getAll('site_settings');
$cs = !empty($chatSettings) ? $chatSettings[0] : [];
$chatWidgetEnabled = ($cs['chat_enabled'] ?? 'false') === 'true';
if (!$chatWidgetEnabled) return;

$cwBotName = $cs['chat_bot_name'] ?? 'SafeCore AI Assistant';
$cwWelcome = $cs['chat_welcome_message'] ?? 'Hello! How can I help you today?';
$cwDefaultLang = $cs['chat_default_language'] ?? 'en';
?>

<div id="scChatWidget">
  <div id="scChatPanel" class="sc-chat-panel">
    <div class="sc-chat-header">
      <div class="d-flex align-items-center gap-2">
        <div class="sc-chat-avatar">
          <i class="fas fa-robot"></i>
        </div>
        <div>
          <div class="sc-chat-bot-name"><?php echo sanitize($cwBotName); ?></div>
          <div class="sc-chat-status"><span class="sc-chat-dot"></span>Online</div>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2">
        <select id="scChatLang" class="sc-chat-lang-select" title="Language">
          <option value="en" <?php echo $cwDefaultLang === 'en' ? 'selected' : ''; ?>>EN</option>
          <option value="hi" <?php echo $cwDefaultLang === 'hi' ? 'selected' : ''; ?>>HI</option>
          <option value="bn" <?php echo $cwDefaultLang === 'bn' ? 'selected' : ''; ?>>BN</option>
          <option value="te" <?php echo $cwDefaultLang === 'te' ? 'selected' : ''; ?>>TE</option>
          <option value="ta" <?php echo $cwDefaultLang === 'ta' ? 'selected' : ''; ?>>TA</option>
          <option value="mr" <?php echo $cwDefaultLang === 'mr' ? 'selected' : ''; ?>>MR</option>
          <option value="gu" <?php echo $cwDefaultLang === 'gu' ? 'selected' : ''; ?>>GU</option>
          <option value="kn" <?php echo $cwDefaultLang === 'kn' ? 'selected' : ''; ?>>KN</option>
          <option value="ml" <?php echo $cwDefaultLang === 'ml' ? 'selected' : ''; ?>>ML</option>
          <option value="pa" <?php echo $cwDefaultLang === 'pa' ? 'selected' : ''; ?>>PA</option>
          <option value="ur" <?php echo $cwDefaultLang === 'ur' ? 'selected' : ''; ?>>UR</option>
          <option value="ar" <?php echo $cwDefaultLang === 'ar' ? 'selected' : ''; ?>>AR</option>
          <option value="es" <?php echo $cwDefaultLang === 'es' ? 'selected' : ''; ?>>ES</option>
          <option value="fr" <?php echo $cwDefaultLang === 'fr' ? 'selected' : ''; ?>>FR</option>
          <option value="de" <?php echo $cwDefaultLang === 'de' ? 'selected' : ''; ?>>DE</option>
          <option value="pt" <?php echo $cwDefaultLang === 'pt' ? 'selected' : ''; ?>>PT</option>
          <option value="ru" <?php echo $cwDefaultLang === 'ru' ? 'selected' : ''; ?>>RU</option>
          <option value="ja" <?php echo $cwDefaultLang === 'ja' ? 'selected' : ''; ?>>JA</option>
          <option value="ko" <?php echo $cwDefaultLang === 'ko' ? 'selected' : ''; ?>>KO</option>
          <option value="zh" <?php echo $cwDefaultLang === 'zh' ? 'selected' : ''; ?>>ZH</option>
        </select>
        <button class="sc-chat-new-btn" onclick="scChatNewSession()" title="New Chat">
          <i class="fas fa-plus"></i>
        </button>
        <button class="sc-chat-close-btn" onclick="scChatToggle()" title="Close">
          <i class="fas fa-times"></i>
        </button>
      </div>
    </div>

    <div id="scChatWelcome" class="sc-chat-welcome">
      <div class="sc-chat-welcome-inner">
        <div class="sc-chat-welcome-icon">
          <i class="fas fa-robot"></i>
        </div>
        <h6 class="sc-chat-welcome-title"><?php echo sanitize($cwBotName); ?></h6>
        <p class="sc-chat-welcome-text"><?php echo sanitize($cwWelcome); ?></p>
        <p class="sc-chat-welcome-prompt">How would you like to connect?</p>
        <div class="sc-chat-welcome-options">
          <button class="sc-chat-option-btn sc-chat-option-text" onclick="scChatSelectMode('chat')">
            <i class="fas fa-comments"></i>
            <span>Chat</span>
            <small>Type your questions</small>
          </button>
          <button class="sc-chat-option-btn sc-chat-option-voice" onclick="scChatSelectMode('voice')">
            <i class="fas fa-phone-alt"></i>
            <span>Voice</span>
            <small>Talk with AI assistant</small>
          </button>
        </div>
      </div>
    </div>

    <div id="scChatMessages" class="sc-chat-messages" style="display:none;"></div>

    <div id="scChatVoiceArea" class="sc-chat-voice-area" style="display:none;">
      <div class="sc-chat-voice-inner">
        <div class="sc-chat-voice-avatar" id="scVoiceAvatar">
          <i class="fas fa-robot"></i>
        </div>
        <div class="sc-chat-voice-status" id="scVoiceStatus">Tap the mic to start speaking</div>
        <div class="sc-chat-voice-transcript" id="scVoiceTranscript"></div>
        <div class="sc-chat-voice-controls">
          <button class="sc-chat-voice-mic" id="scVoiceMicBtn" onclick="scVoiceToggleMic()">
            <i class="fas fa-microphone"></i>
          </button>
        </div>
        <button class="btn btn-sm btn-outline-secondary mt-3" onclick="scChatSelectMode('chat')">
          <i class="fas fa-keyboard me-1"></i>Switch to Chat
        </button>
      </div>
    </div>

    <div id="scChatInputArea" class="sc-chat-input-area" style="display:none;">
      <form id="scChatForm" onsubmit="scChatSend(event)">
        <div class="sc-chat-input-wrap">
          <input type="text" id="scChatInput" class="sc-chat-input" placeholder="Type your message..." autocomplete="off">
          <button type="button" class="sc-chat-voice-inline-btn" onclick="scChatSelectMode('voice')" title="Switch to Voice">
            <i class="fas fa-microphone"></i>
          </button>
          <button type="submit" class="sc-chat-send-btn" id="scChatSendBtn">
            <i class="fas fa-paper-plane"></i>
          </button>
        </div>
      </form>
      <div class="sc-chat-powered">Powered by SafeCore AI</div>
    </div>
  </div>

  <button id="scChatToggleBtn" class="sc-chat-toggle-btn" onclick="scChatToggle()" title="Chat with us">
    <i class="fas fa-comments" id="scChatToggleIcon"></i>
    <span class="sc-chat-badge" id="scChatBadge" style="display:none;">1</span>
  </button>
</div>

<style>
.sc-chat-panel {
  position: fixed;
  bottom: 90px;
  right: 20px;
  width: 390px;
  max-width: calc(100vw - 30px);
  height: 540px;
  max-height: calc(100vh - 120px);
  background: var(--bs-body-bg, #fff);
  border-radius: 20px;
  box-shadow: 0 12px 48px rgba(0,0,0,0.16), 0 2px 8px rgba(0,0,0,0.08);
  display: flex;
  flex-direction: column;
  z-index: 10000;
  opacity: 0;
  transform: translateY(20px) scale(0.95);
  pointer-events: none;
  transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
  overflow: hidden;
}
.sc-chat-panel.sc-chat-open {
  opacity: 1;
  transform: translateY(0) scale(1);
  pointer-events: auto;
}
.sc-chat-header {
  background: linear-gradient(135deg, var(--sc-primary, #4361ee), var(--sc-accent, #f72585));
  color: #fff;
  padding: 14px 18px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-shrink: 0;
}
.sc-chat-avatar {
  width: 38px;
  height: 38px;
  background: rgba(255,255,255,0.2);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.1rem;
  backdrop-filter: blur(4px);
}
.sc-chat-bot-name {
  font-weight: 600;
  font-size: 0.95rem;
  line-height: 1.2;
}
.sc-chat-status {
  font-size: 0.72rem;
  opacity: 0.9;
  display: flex;
  align-items: center;
  gap: 4px;
}
.sc-chat-dot {
  width: 7px;
  height: 7px;
  background: #4ade80;
  border-radius: 50%;
  display: inline-block;
  animation: scDotPulse 2s ease-in-out infinite;
}
@keyframes scDotPulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.4; }
}
.sc-chat-lang-select {
  background: rgba(255,255,255,0.2);
  color: #fff;
  border: 1px solid rgba(255,255,255,0.3);
  border-radius: 6px;
  padding: 2px 6px;
  font-size: 0.75rem;
  cursor: pointer;
  outline: none;
  backdrop-filter: blur(4px);
}
.sc-chat-lang-select option {
  color: #333;
  background: #fff;
}
.sc-chat-new-btn,
.sc-chat-close-btn {
  background: rgba(255,255,255,0.15);
  border: none;
  color: #fff;
  width: 30px;
  height: 30px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 0.8rem;
  transition: background 0.2s, transform 0.2s;
}
.sc-chat-new-btn:hover,
.sc-chat-close-btn:hover {
  background: rgba(255,255,255,0.3);
  transform: scale(1.1);
}
.sc-chat-messages {
  flex: 1;
  overflow-y: auto;
  padding: 18px 16px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  scroll-behavior: smooth;
}
.sc-chat-bubble {
  max-width: 85%;
  display: flex;
  flex-direction: column;
  animation: scBubbleIn 0.3s ease-out;
}
@keyframes scBubbleIn {
  from { opacity: 0; transform: translateY(8px); }
  to { opacity: 1; transform: translateY(0); }
}
.sc-chat-bubble.sc-chat-bot {
  align-self: flex-start;
}
.sc-chat-bubble.sc-chat-user {
  align-self: flex-end;
}
.sc-chat-bubble-content {
  padding: 10px 14px;
  border-radius: 16px;
  font-size: 0.86rem;
  line-height: 1.5;
  word-wrap: break-word;
  white-space: pre-wrap;
}
.sc-chat-bot .sc-chat-bubble-content {
  background: var(--bs-tertiary-bg, #f0f0f0);
  color: var(--bs-body-color, #333);
  border-bottom-left-radius: 4px;
}
.sc-chat-user .sc-chat-bubble-content {
  background: linear-gradient(135deg, var(--sc-primary, #4361ee), var(--sc-accent, #f72585));
  color: #fff;
  border-bottom-right-radius: 4px;
}
.sc-chat-bubble-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 3px;
  padding: 0 4px;
}
.sc-chat-time {
  font-size: 0.65rem;
  color: var(--bs-secondary-color, #999);
}
.sc-chat-user .sc-chat-time {
  text-align: right;
  margin-top: 3px;
  padding: 0 4px;
}
.sc-chat-speak-btn {
  background: none;
  border: none;
  color: var(--sc-primary, #4361ee);
  cursor: pointer;
  font-size: 0.75rem;
  padding: 2px 6px;
  border-radius: 4px;
  transition: all 0.2s;
  opacity: 0.5;
}
.sc-chat-speak-btn:hover {
  opacity: 1;
  background: rgba(0,0,0,0.04);
}
.sc-chat-speak-btn.sc-speaking {
  opacity: 1;
  color: var(--sc-accent, #f72585);
  animation: scSpeakPulse 1s ease-in-out infinite;
}
.sc-chat-welcome {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  overflow-y: auto;
}
.sc-chat-welcome-inner {
  text-align: center;
  width: 100%;
}
.sc-chat-welcome-icon {
  width: 64px;
  height: 64px;
  background: linear-gradient(135deg, var(--sc-primary, #4361ee), var(--sc-accent, #f72585));
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 12px;
  font-size: 1.6rem;
  color: #fff;
  box-shadow: 0 4px 20px rgba(67,97,238,0.25);
}
.sc-chat-welcome-title {
  font-weight: 700;
  font-size: 1.05rem;
  color: var(--bs-body-color, #333);
  margin-bottom: 6px;
}
.sc-chat-welcome-text {
  font-size: 0.82rem;
  color: var(--bs-secondary-color, #777);
  margin-bottom: 16px;
  line-height: 1.4;
}
.sc-chat-welcome-prompt {
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--bs-body-color, #555);
  margin-bottom: 14px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}
.sc-chat-welcome-options {
  display: flex;
  gap: 12px;
  justify-content: center;
}
.sc-chat-option-btn {
  flex: 1;
  max-width: 140px;
  border: 2px solid var(--bs-border-color, #e0e0e0);
  background: var(--bs-body-bg, #fff);
  border-radius: 14px;
  padding: 16px 12px;
  cursor: pointer;
  transition: all 0.25s;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
}
.sc-chat-option-btn i {
  font-size: 1.5rem;
  color: var(--sc-primary, #4361ee);
}
.sc-chat-option-btn span {
  font-weight: 700;
  font-size: 0.88rem;
  color: var(--bs-body-color, #333);
}
.sc-chat-option-btn small {
  font-size: 0.68rem;
  color: var(--bs-secondary-color, #999);
}
.sc-chat-option-btn:hover {
  border-color: var(--sc-primary, #4361ee);
  background: rgba(67,97,238,0.04);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}
.sc-chat-option-voice i {
  color: var(--sc-accent, #f72585);
}
.sc-chat-voice-area {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}
.sc-chat-voice-inner {
  text-align: center;
  width: 100%;
}
.sc-chat-voice-avatar {
  width: 80px;
  height: 80px;
  background: linear-gradient(135deg, var(--sc-primary, #4361ee), var(--sc-accent, #f72585));
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 14px;
  font-size: 2rem;
  color: #fff;
  transition: all 0.3s;
}
.sc-chat-voice-avatar.sc-voice-active {
  animation: scVoicePulse 1.5s ease-in-out infinite;
  box-shadow: 0 0 0 8px rgba(67,97,238,0.15);
}
@keyframes scVoicePulse {
  0%, 100% { box-shadow: 0 0 0 8px rgba(67,97,238,0.15); }
  50% { box-shadow: 0 0 0 18px rgba(67,97,238,0.05); }
}
.sc-chat-voice-status {
  font-size: 0.85rem;
  color: var(--bs-secondary-color, #777);
  margin-bottom: 10px;
  min-height: 20px;
}
.sc-chat-voice-transcript {
  font-size: 0.82rem;
  color: var(--bs-body-color, #333);
  margin-bottom: 16px;
  min-height: 40px;
  max-height: 100px;
  overflow-y: auto;
  padding: 0 10px;
  line-height: 1.4;
}
.sc-chat-voice-controls {
  display: flex;
  justify-content: center;
  gap: 16px;
}
.sc-chat-voice-mic {
  width: 60px;
  height: 60px;
  border: none;
  background: linear-gradient(135deg, var(--sc-accent, #f72585), #e91e63);
  color: #fff;
  border-radius: 50%;
  font-size: 1.4rem;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 15px rgba(247,37,133,0.3);
}
.sc-chat-voice-mic:hover {
  transform: scale(1.05);
}
.sc-chat-voice-mic.sc-mic-active {
  background: #ef4444;
  animation: scMicPulse 1s ease-in-out infinite;
}
@keyframes scMicPulse {
  0%, 100% { box-shadow: 0 0 0 4px rgba(239,68,68,0.2); }
  50% { box-shadow: 0 0 0 12px rgba(239,68,68,0.1); }
}
@keyframes scSpeakPulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}
.sc-chat-typing {
  align-self: flex-start;
  padding: 12px 18px;
  background: var(--bs-tertiary-bg, #f0f0f0);
  border-radius: 16px;
  border-bottom-left-radius: 4px;
  display: flex;
  gap: 5px;
  align-items: center;
  animation: scBubbleIn 0.3s ease-out;
}
.sc-chat-typing-dot {
  width: 8px;
  height: 8px;
  background: var(--bs-secondary-color, #999);
  border-radius: 50%;
  animation: scTypingBounce 1.4s infinite ease-in-out both;
}
.sc-chat-typing-dot:nth-child(1) { animation-delay: -0.32s; }
.sc-chat-typing-dot:nth-child(2) { animation-delay: -0.16s; }
@keyframes scTypingBounce {
  0%, 80%, 100% { transform: scale(0.6); opacity: 0.4; }
  40% { transform: scale(1); opacity: 1; }
}
.sc-chat-input-area {
  padding: 12px 16px 10px;
  border-top: 1px solid var(--bs-border-color, #e5e5e5);
  flex-shrink: 0;
  background: var(--bs-body-bg, #fff);
}
.sc-chat-input-wrap {
  display: flex;
  gap: 8px;
  align-items: center;
  background: var(--bs-tertiary-bg, #f5f5f5);
  border-radius: 24px;
  padding: 4px 4px 4px 16px;
  transition: box-shadow 0.2s;
}
.sc-chat-input-wrap:focus-within {
  box-shadow: 0 0 0 2px rgba(67,97,238,0.2);
}
.sc-chat-input {
  flex: 1;
  border: none;
  background: transparent;
  padding: 8px 0;
  font-size: 0.88rem;
  outline: none;
  color: var(--bs-body-color, #333);
}
.sc-chat-voice-inline-btn {
  width: 34px;
  height: 34px;
  border: none;
  background: transparent;
  color: var(--bs-secondary-color, #999);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 0.8rem;
  transition: color 0.2s;
  flex-shrink: 0;
}
.sc-chat-voice-inline-btn:hover {
  color: var(--sc-accent, #f72585);
}
.sc-chat-send-btn {
  width: 36px;
  height: 36px;
  border: none;
  background: linear-gradient(135deg, var(--sc-primary, #4361ee), var(--sc-accent, #f72585));
  color: #fff;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 0.82rem;
  transition: transform 0.2s, opacity 0.2s;
  flex-shrink: 0;
}
.sc-chat-send-btn:hover {
  transform: scale(1.08);
}
.sc-chat-send-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.sc-chat-powered {
  text-align: center;
  font-size: 0.63rem;
  color: var(--bs-secondary-color, #aaa);
  padding: 4px 0 0;
}
.sc-chat-link {
  color: var(--sc-primary, #4361ee);
  text-decoration: underline;
  word-break: break-all;
}
.sc-chat-link:hover {
  color: var(--sc-accent, #f72585);
}
.sc-chat-suggestions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  padding: 6px 12px 10px;
  animation: scBubbleIn 0.3s ease-out;
}
.sc-chat-sugg-btn {
  background: var(--bs-body-bg, #fff);
  border: 1px solid var(--sc-primary, #4361ee);
  color: var(--sc-primary, #4361ee);
  border-radius: 18px;
  padding: 5px 14px;
  font-size: 0.76rem;
  cursor: pointer;
  transition: all 0.2s;
  white-space: nowrap;
}
.sc-chat-sugg-btn:hover {
  background: var(--sc-primary, #4361ee);
  color: #fff;
  transform: translateY(-1px);
}
.sc-chat-bot .sc-chat-bubble-content br {
  display: block;
  margin-bottom: 2px;
}
.sc-chat-toggle-btn {
  position: fixed;
  bottom: 20px;
  right: 20px;
  width: 58px;
  height: 58px;
  border: none;
  background: linear-gradient(135deg, var(--sc-primary, #4361ee), var(--sc-accent, #f72585));
  color: #fff;
  border-radius: 50%;
  font-size: 1.4rem;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  z-index: 10001;
  box-shadow: 0 4px 24px rgba(67,97,238,0.35);
  transition: transform 0.3s, box-shadow 0.3s;
}
.sc-chat-toggle-btn:hover {
  transform: scale(1.1);
  box-shadow: 0 6px 32px rgba(67,97,238,0.4);
}
.sc-chat-badge {
  position: absolute;
  top: -2px;
  right: -2px;
  width: 20px;
  height: 20px;
  background: #ef4444;
  color: #fff;
  border-radius: 50%;
  font-size: 0.65rem;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
}
@media (max-width: 575px) {
  .sc-chat-panel {
    bottom: 0;
    right: 0;
    width: 100vw;
    max-width: 100vw;
    height: 100vh;
    max-height: 100vh;
    border-radius: 0;
  }
  .sc-chat-toggle-btn {
    bottom: 16px;
    right: 16px;
    width: 52px;
    height: 52px;
    font-size: 1.2rem;
  }
}
</style>

<script>
(function() {
  let scChatSessionId = sessionStorage.getItem('sc_chat_session') || '';
  let scChatIsOpen = false;
  let scChatMode = sessionStorage.getItem('sc_chat_mode') || '';
  let scVoiceRecognition = null;
  let scVoiceIsListening = false;
  let scVoiceProcessing = false;
  let scVoiceAudio = null;

  function showSection(section) {
    document.getElementById('scChatWelcome').style.display = section === 'welcome' ? 'flex' : 'none';
    document.getElementById('scChatMessages').style.display = section === 'chat' ? 'flex' : 'none';
    document.getElementById('scChatInputArea').style.display = section === 'chat' ? 'block' : 'none';
    document.getElementById('scChatVoiceArea').style.display = section === 'voice' ? 'flex' : 'none';
  }

  window.scChatSelectMode = function(mode) {
    scChatMode = mode;
    sessionStorage.setItem('sc_chat_mode', mode);
    if (mode === 'chat') {
      showSection('chat');
      if (document.getElementById('scChatMessages').children.length === 0) {
        addBotBubble(<?php echo json_encode($cwWelcome); ?>);
      }
      stopVoiceRecognition();
      setTimeout(function() {
        var inp = document.getElementById('scChatInput');
        if (inp) inp.focus();
      }, 100);
    } else if (mode === 'voice') {
      showSection('voice');
      document.getElementById('scVoiceStatus').textContent = 'Tap the mic to start speaking';
      document.getElementById('scVoiceTranscript').textContent = '';
      initVoiceRecognition();
    }
  };

  window.scChatToggle = function() {
    const panel = document.getElementById('scChatPanel');
    const icon = document.getElementById('scChatToggleIcon');
    const badge = document.getElementById('scChatBadge');
    scChatIsOpen = !scChatIsOpen;
    panel.classList.toggle('sc-chat-open', scChatIsOpen);
    icon.className = scChatIsOpen ? 'fas fa-times' : 'fas fa-comments';
    if (scChatIsOpen) {
      badge.style.display = 'none';
      if (scChatMode === 'chat') {
        showSection('chat');
        setTimeout(function() {
          var inp = document.getElementById('scChatInput');
          if (inp) inp.focus();
        }, 100);
      } else if (scChatMode === 'voice') {
        showSection('voice');
      } else {
        showSection('welcome');
      }
    } else {
      stopVoiceRecognition();
    }
  };

  window.scChatNewSession = function() {
    scChatSessionId = '';
    scChatMode = '';
    sessionStorage.removeItem('sc_chat_session');
    sessionStorage.removeItem('sc_chat_mode');
    stopVoiceRecognition();
    document.getElementById('scChatMessages').innerHTML = '';
    document.getElementById('scVoiceTranscript').textContent = '';
    showSection('welcome');
  };

  window.scChatSend = function(e) {
    e.preventDefault();
    const input = document.getElementById('scChatInput');
    const msg = input.value.trim();
    if (!msg) return;

    input.value = '';
    addUserBubble(msg);
    showTyping();

    const lang = document.getElementById('scChatLang').value;

    fetch('/api/chat', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({
        action: 'send_message',
        message: msg,
        session_id: scChatSessionId,
        language: lang
      })
    })
    .then(r => r.json())
    .then(data => {
      hideTyping();
      if (data.success) {
        if (data.session_id) {
          scChatSessionId = data.session_id;
          sessionStorage.setItem('sc_chat_session', scChatSessionId);
        }
        addBotBubble(data.response, data.suggestions || null);
      } else {
        addBotBubble('Sorry, something went wrong. Please try again.');
      }
    })
    .catch(() => {
      hideTyping();
      addBotBubble('Connection error. Please try again.');
    });
  };

  function addUserBubble(text) {
    const container = document.getElementById('scChatMessages');
    const bubble = document.createElement('div');
    bubble.className = 'sc-chat-bubble sc-chat-user';
    bubble.innerHTML = '<div class="sc-chat-bubble-content">' + escHtml(text) + '</div>'
      + '<div class="sc-chat-time">' + timeNow() + '</div>';
    container.appendChild(bubble);
    container.scrollTop = container.scrollHeight;
  }

  function formatBotText(text) {
    var safe = escHtml(text);
    safe = safe.replace(/\n/g, '<br>');
    safe = safe.replace(/(👉[^:]*:\s*)(\/[a-z0-9\-\/]+)/gi, function(m, prefix, path) {
      return prefix + '<a href="' + path + '" target="_blank" class="sc-chat-link">' + path + '</a>';
    });
    safe = safe.replace(/(?<![">\/a-z])(\/(?:courses|about|e-learning|trade-validation|certificate-verification|contact|gallery|auth\/login|auth\/register|elearning)[a-z0-9\-\/]*)/gi, function(m, path) {
      return '<a href="' + path + '" target="_blank" class="sc-chat-link">' + path + '</a>';
    });
    return safe;
  }

  function addBotBubble(text, suggestions) {
    const container = document.getElementById('scChatMessages');
    const bubble = document.createElement('div');
    bubble.className = 'sc-chat-bubble sc-chat-bot';
    const content = document.createElement('div');
    content.className = 'sc-chat-bubble-content';
    content.innerHTML = formatBotText(text);
    bubble.appendChild(content);

    const footer = document.createElement('div');
    footer.className = 'sc-chat-bubble-footer';
    footer.innerHTML = '<span class="sc-chat-time">' + timeNow() + '</span>';

    const speakBtn = document.createElement('button');
    speakBtn.className = 'sc-chat-speak-btn';
    speakBtn.title = 'Listen';
    speakBtn.innerHTML = '<i class="fas fa-volume-up"></i>';
    speakBtn.addEventListener('click', function() { scChatSpeak(this, text); });
    footer.appendChild(speakBtn);

    bubble.appendChild(footer);
    container.appendChild(bubble);

    if (suggestions && suggestions.length > 0) {
      var oldSugg = container.querySelector('.sc-chat-suggestions');
      if (oldSugg) oldSugg.remove();
      var suggDiv = document.createElement('div');
      suggDiv.className = 'sc-chat-suggestions';
      suggestions.forEach(function(s) {
        var btn = document.createElement('button');
        btn.className = 'sc-chat-sugg-btn';
        btn.textContent = s.label || s.text;
        btn.addEventListener('click', function() {
          suggDiv.remove();
          document.getElementById('scChatInput').value = s.text;
          scChatSend(new Event('submit'));
        });
        suggDiv.appendChild(btn);
      });
      container.appendChild(suggDiv);
    }

    container.scrollTop = container.scrollHeight;
  }

  function showTyping() {
    const container = document.getElementById('scChatMessages');
    let typing = document.getElementById('scChatTyping');
    if (typing) return;
    typing = document.createElement('div');
    typing.id = 'scChatTyping';
    typing.className = 'sc-chat-typing';
    typing.innerHTML = '<div class="sc-chat-typing-dot"></div><div class="sc-chat-typing-dot"></div><div class="sc-chat-typing-dot"></div>';
    container.appendChild(typing);
    container.scrollTop = container.scrollHeight;
    document.getElementById('scChatSendBtn').disabled = true;
  }

  function hideTyping() {
    const typing = document.getElementById('scChatTyping');
    if (typing) typing.remove();
    document.getElementById('scChatSendBtn').disabled = false;
  }

  function escHtml(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
  }

  function timeNow() {
    return new Date().toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
  }

  let scChatAudio = null;
  let scChatSpeakingBtn = null;

  window.scChatSpeak = function(btn, text) {
    if (scChatAudio && !scChatAudio.paused) {
      scChatAudio.pause();
      scChatAudio.currentTime = 0;
      if (scChatSpeakingBtn) {
        scChatSpeakingBtn.innerHTML = '<i class="fas fa-volume-up"></i>';
        scChatSpeakingBtn.classList.remove('sc-speaking');
      }
      if (scChatSpeakingBtn === btn) {
        scChatSpeakingBtn = null;
        return;
      }
    }

    const lang = document.getElementById('scChatLang').value;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btn.disabled = true;
    scChatSpeakingBtn = btn;

    fetch('/api/chat', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({ action: 'speak', text: text, language: lang })
    })
    .then(r => r.json())
    .then(data => {
      btn.disabled = false;
      if (data.success && data.audio_url) {
        scChatAudio = new Audio(data.audio_url);
        btn.innerHTML = '<i class="fas fa-stop"></i>';
        btn.classList.add('sc-speaking');
        scChatAudio.play();
        scChatAudio.onended = function() {
          btn.innerHTML = '<i class="fas fa-volume-up"></i>';
          btn.classList.remove('sc-speaking');
          scChatSpeakingBtn = null;
        };
        scChatAudio.onerror = function() {
          btn.innerHTML = '<i class="fas fa-volume-up"></i>';
          btn.classList.remove('sc-speaking');
          scChatSpeakingBtn = null;
        };
      } else {
        btn.innerHTML = '<i class="fas fa-volume-up"></i>';
        scChatSpeakingBtn = null;
      }
    })
    .catch(() => {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-volume-up"></i>';
      scChatSpeakingBtn = null;
    });
  };

  function initVoiceRecognition() {
    var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SpeechRecognition) {
      document.getElementById('scVoiceStatus').textContent = 'Voice not supported in this browser. Try Chrome.';
      document.getElementById('scVoiceMicBtn').disabled = true;
      return;
    }
    if (scVoiceRecognition) return;
    scVoiceRecognition = new SpeechRecognition();
    scVoiceRecognition.continuous = false;
    scVoiceRecognition.interimResults = true;
    scVoiceRecognition.maxAlternatives = 1;

    var langMap = {
      'en':'en-US','hi':'hi-IN','bn':'bn-IN','ta':'ta-IN','te':'te-IN',
      'mr':'mr-IN','gu':'gu-IN','kn':'kn-IN','ml':'ml-IN','pa':'pa-IN',
      'ur':'ur-IN','or':'or-IN','as':'as-IN','ne':'ne-NP','si':'si-LK',
      'ar':'ar-SA','fr':'fr-FR','de':'de-DE','es':'es-ES','pt':'pt-BR',
      'ru':'ru-RU','ja':'ja-JP','ko':'ko-KR','zh':'zh-CN','it':'it-IT'
    };
    var lang = document.getElementById('scChatLang').value;
    scVoiceRecognition.lang = langMap[lang] || 'en-US';

    scVoiceRecognition.onresult = function(event) {
      var transcript = '';
      var isFinal = false;
      for (var i = event.resultIndex; i < event.results.length; i++) {
        transcript += event.results[i][0].transcript;
        if (event.results[i].isFinal) isFinal = true;
      }
      document.getElementById('scVoiceTranscript').textContent = transcript;
      if (isFinal && transcript.trim()) {
        scVoiceIsListening = false;
        updateMicUI();
        processVoiceMessage(transcript.trim());
      }
    };

    scVoiceRecognition.onend = function() {
      if (scVoiceIsListening) {
        scVoiceIsListening = false;
        updateMicUI();
      }
    };

    scVoiceRecognition.onerror = function(e) {
      scVoiceIsListening = false;
      updateMicUI();
      if (e.error === 'not-allowed') {
        document.getElementById('scVoiceStatus').textContent = 'Microphone access denied. Please allow it.';
      } else if (e.error !== 'aborted' && e.error !== 'no-speech') {
        document.getElementById('scVoiceStatus').textContent = 'Could not hear you. Tap mic to try again.';
      }
    };
  }

  function stopVoiceRecognition() {
    if (scVoiceRecognition && scVoiceIsListening) {
      scVoiceIsListening = false;
      try { scVoiceRecognition.abort(); } catch(e) {}
    }
    if (scVoiceAudio && !scVoiceAudio.paused) {
      scVoiceAudio.pause();
      scVoiceAudio.currentTime = 0;
      scVoiceAudio = null;
    }
    scVoiceProcessing = false;
    updateMicUI();
  }

  function updateMicUI() {
    var btn = document.getElementById('scVoiceMicBtn');
    var avatar = document.getElementById('scVoiceAvatar');
    if (!btn) return;
    if (scVoiceIsListening) {
      btn.classList.add('sc-mic-active');
      btn.innerHTML = '<i class="fas fa-stop"></i>';
      avatar.classList.add('sc-voice-active');
    } else if (scVoiceProcessing) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
      avatar.classList.add('sc-voice-active');
    } else {
      btn.classList.remove('sc-mic-active');
      btn.innerHTML = '<i class="fas fa-microphone"></i>';
      btn.disabled = false;
      avatar.classList.remove('sc-voice-active');
    }
  }

  window.scVoiceToggleMic = function() {
    if (scVoiceProcessing) return;
    if (scVoiceIsListening) {
      scVoiceIsListening = false;
      try { scVoiceRecognition.stop(); } catch(e) {}
      updateMicUI();
      return;
    }
    if (!scVoiceRecognition) {
      initVoiceRecognition();
      if (!scVoiceRecognition) return;
    }
    var langMap = {
      'en':'en-US','hi':'hi-IN','bn':'bn-IN','ta':'ta-IN','te':'te-IN',
      'mr':'mr-IN','gu':'gu-IN','kn':'kn-IN','ml':'ml-IN','pa':'pa-IN',
      'ur':'ur-IN','or':'or-IN','as':'as-IN','ne':'ne-NP','si':'si-LK',
      'ar':'ar-SA','fr':'fr-FR','de':'de-DE','es':'es-ES','pt':'pt-BR',
      'ru':'ru-RU','ja':'ja-JP','ko':'ko-KR','zh':'zh-CN','it':'it-IT'
    };
    var lang = document.getElementById('scChatLang').value;
    scVoiceRecognition.lang = langMap[lang] || 'en-US';

    document.getElementById('scVoiceStatus').textContent = 'Listening...';
    document.getElementById('scVoiceTranscript').textContent = '';
    scVoiceIsListening = true;
    updateMicUI();
    try { scVoiceRecognition.start(); } catch(e) {
      scVoiceIsListening = false;
      updateMicUI();
    }
  };

  function processVoiceMessage(text) {
    scVoiceProcessing = true;
    document.getElementById('scVoiceStatus').textContent = 'Thinking...';
    updateMicUI();

    var lang = document.getElementById('scChatLang').value;

    fetch('/api/chat', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({
        action: 'send_message',
        message: text,
        session_id: scChatSessionId,
        language: lang
      })
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (data.success) {
        if (data.session_id) {
          scChatSessionId = data.session_id;
          sessionStorage.setItem('sc_chat_session', scChatSessionId);
        }
        document.getElementById('scVoiceStatus').textContent = 'Speaking...';
        document.getElementById('scVoiceTranscript').textContent = data.response;

        fetch('/api/chat', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({ action: 'speak', text: data.response, language: lang })
        })
        .then(function(r) { return r.json(); })
        .then(function(audioData) {
          scVoiceProcessing = false;
          updateMicUI();
          if (audioData.success && audioData.audio_url) {
            scVoiceAudio = new Audio(audioData.audio_url);
            document.getElementById('scVoiceAvatar').classList.add('sc-voice-active');
            scVoiceAudio.play().catch(function() {});
            scVoiceAudio.onended = function() {
              document.getElementById('scVoiceAvatar').classList.remove('sc-voice-active');
              document.getElementById('scVoiceStatus').textContent = 'Tap the mic to speak again';
              scVoiceAudio = null;
            };
            scVoiceAudio.onerror = function() {
              document.getElementById('scVoiceAvatar').classList.remove('sc-voice-active');
              document.getElementById('scVoiceStatus').textContent = 'Tap the mic to speak again';
              scVoiceAudio = null;
            };
          } else {
            document.getElementById('scVoiceStatus').textContent = 'Tap the mic to speak again';
          }
        })
        .catch(function() {
          scVoiceProcessing = false;
          updateMicUI();
          document.getElementById('scVoiceStatus').textContent = 'Tap the mic to speak again';
        });
      } else {
        scVoiceProcessing = false;
        updateMicUI();
        document.getElementById('scVoiceTranscript').textContent = 'Sorry, something went wrong.';
        document.getElementById('scVoiceStatus').textContent = 'Tap the mic to try again';
      }
    })
    .catch(function() {
      scVoiceProcessing = false;
      updateMicUI();
      document.getElementById('scVoiceTranscript').textContent = 'Connection error.';
      document.getElementById('scVoiceStatus').textContent = 'Tap the mic to try again';
    });
  }

  function loadChatHistory() {
    if (!scChatSessionId) return;
    fetch('/api/chat?action=get_history&session_id=' + encodeURIComponent(scChatSessionId))
    .then(r => r.json())
    .then(data => {
      if (data.success && data.messages && data.messages.length > 0) {
        const container = document.getElementById('scChatMessages');
        container.innerHTML = '';
        data.messages.forEach(m => {
          if (m.role === 'user') addUserBubble(m.message);
          else addBotBubble(m.message);
        });
      }
    })
    .catch(() => {});
  }

  if (scChatMode === 'chat') {
    showSection('chat');
    if (scChatSessionId) {
      loadChatHistory();
    } else {
      addBotBubble(<?php echo json_encode($cwWelcome); ?>);
    }
  } else if (scChatMode === 'voice') {
    showSection('voice');
  }
})();
</script>
