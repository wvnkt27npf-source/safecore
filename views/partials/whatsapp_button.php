<?php
global $siteSettings, $db;

$_waSettings = $db->getAll('whatsapp_settings');
$_waCfg = !empty($_waSettings) ? $_waSettings[0] : [];

$_waEnabled = ($_waCfg['chat_enabled'] ?? 'false') === 'true';
$_waPhone   = preg_replace('/[^0-9]/', '', $_waCfg['chat_phone'] ?? '');
$_waMsg     = $_waCfg['chat_message'] ?? 'Hello! I am interested in your safety courses.';

if (!$_waEnabled || empty($_waPhone)) return;

$_waUrl = 'https://wa.me/' . $_waPhone . '?text=' . rawurlencode($_waMsg);
?>
<style>
.sc-wa-fab {
  position: fixed;
  bottom: 92px;
  right: 20px;
  z-index: 9999;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 8px;
}
.sc-wa-btn {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  background: #25D366;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.75rem;
  box-shadow: 0 4px 20px rgba(37,211,102,0.55);
  text-decoration: none;
  transition: transform 0.25s ease, box-shadow 0.25s ease;
  animation: sc-wa-pulse 2.5s infinite;
  flex-shrink: 0;
}
.sc-wa-btn:hover {
  transform: scale(1.12);
  box-shadow: 0 6px 28px rgba(37,211,102,0.7);
  color: #fff;
}
@keyframes sc-wa-pulse {
  0%,100% { box-shadow: 0 4px 20px rgba(37,211,102,0.55); }
  50%      { box-shadow: 0 4px 32px rgba(37,211,102,0.85), 0 0 0 8px rgba(37,211,102,0.12); }
}
.sc-wa-tip {
  background: #fff;
  color: #1a1a1a;
  border-radius: 8px;
  padding: 6px 14px;
  font-size: 0.8rem;
  font-weight: 600;
  box-shadow: 0 2px 12px rgba(0,0,0,0.15);
  white-space: nowrap;
  opacity: 0;
  transform: translateX(10px);
  transition: opacity 0.2s ease, transform 0.2s ease;
  pointer-events: none;
  border-left: 3px solid #25D366;
}
.sc-wa-fab:hover .sc-wa-tip {
  opacity: 1;
  transform: translateX(0);
}
@media (max-width: 575.98px) {
  .sc-wa-fab { bottom: 84px; right: 14px; }
  .sc-wa-btn { width: 52px; height: 52px; font-size: 1.5rem; }
}
</style>
<div class="sc-wa-fab">
  <span class="sc-wa-tip">Chat with us on WhatsApp</span>
  <a class="sc-wa-btn" href="<?php echo htmlspecialchars($_waUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp">
    <i class="fab fa-whatsapp"></i>
  </a>
</div>
