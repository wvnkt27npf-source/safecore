<?php
if (isset($_SESSION['is_impersonating']) && $_SESSION['is_impersonating']):
  $impersonatedName = $_SESSION['user_name'] ?? 'User';
  $impersonatedRole = $_SESSION['role'] ?? 'student';
  $adminName = $_SESSION['impersonate_admin_name'] ?? 'Admin';
?>
<div id="impersonateBar" style="position:fixed;top:0;left:0;right:0;z-index:99999;background:linear-gradient(135deg,#e74c3c,#c0392b);color:#fff;padding:8px 20px;display:flex;align-items:center;justify-content:center;gap:15px;font-family:'Poppins',sans-serif;font-size:14px;box-shadow:0 2px 10px rgba(0,0,0,0.3);">
  <i class="fas fa-user-secret"></i>
  <span>
    <strong><?php echo sanitize($adminName); ?></strong> &rarr;
    Viewing as <strong><?php echo sanitize($impersonatedName); ?></strong>
    (<?php echo ucfirst(sanitize($impersonatedRole)); ?>)
  </span>
  <a href="/admin/stop-impersonate?<?php echo session_name() . '=' . session_id(); ?>" style="background:#fff;color:#e74c3c;border:none;border-radius:20px;padding:4px 16px;font-weight:600;font-size:13px;cursor:pointer;display:inline-flex;align-items:center;gap:5px;transition:all 0.3s;text-decoration:none;">
    <i class="fas fa-arrow-left"></i> Back to Admin
  </a>
</div>
<style>
  body { padding-top: 44px !important; }
  .sc-sidebar { top: 44px !important; }
  .sc-main-content .sc-topbar { top: 44px !important; }
</style>
<?php endif; ?>
