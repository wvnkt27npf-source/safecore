<?php
global $lang, $auth;
$pageTitle = $lang->get('auth.login_title');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($email) || empty($password)) {
        flash('error', 'Email and password are required.');
        redirect('/auth/login');
    }
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    $now = time();
    $_SESSION['login_attempts'] = array_filter($_SESSION['login_attempts'], function ($t) use ($now) {
        return ($now - $t) < 900;
    });
    if (count($_SESSION['login_attempts']) >= 5) {
        flash('error', 'Too many login attempts. Please try again after 15 minutes.');
        redirect('/auth/login');
    }
    if ($auth->login($email, $password)) {
        $_SESSION['login_attempts'] = [];
        $role = $_SESSION['role'] ?? 'student';
        $redirectMap = ['admin' => '/admin/dashboard', 'instructor' => '/instructor/dashboard', 'student' => '/student/dashboard'];
        redirect($redirectMap[$role] ?? '/student/dashboard');
    } else {
        $_SESSION['login_attempts'][] = $now;
        flash('error', 'Invalid email or password.');
        redirect('/auth/login');
    }
}

ob_start();
?>

<section class="py-5" style="min-height: 80vh; display: flex; align-items: center; background: var(--sc-body-bg);">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-5 col-md-7">
        <?php if (isset($_GET['session_kicked'])): ?>
          <div class="alert alert-warning alert-dismissible fade show mb-3" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>You have been logged out</strong> because your account was logged in from another device or browser.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>
        <div class="text-center mb-4">
          <a href="/" class="text-decoration-none">
            <?php global $siteLogo, $siteName; if ($siteLogo): ?>
              <img src="<?php echo sanitize($siteLogo); ?>" alt="Logo" style="max-height:60px;">
            <?php else: ?>
              <i class="fas fa-shield-alt fa-3x" style="color: var(--sc-accent);"></i>
            <?php endif; ?>
            <h4 class="fw-bold mt-2" style="color: var(--sc-primary);"><?php echo sanitize($siteName); ?></h4>
          </a>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-body p-4 p-md-5">
            <h3 class="fw-bold text-center mb-4"><?php echo sanitize($lang->get('auth.login_title')); ?></h3>

            <form id="loginForm" method="POST" action="/auth/login" class="needs-validation" novalidate>
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="login">

              <div class="mb-3">
                <label class="form-label fw-semibold"><?php echo sanitize($lang->get('auth.email')); ?></label>
                <div class="input-group">
                  <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                  <input type="email" class="form-control" id="loginEmail" name="email" placeholder="<?php echo sanitize($lang->get('auth.email')); ?>" required>
                </div>
                <div class="invalid-feedback"><?php echo sanitize($lang->get('validation.email_invalid')); ?></div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-semibold"><?php echo sanitize($lang->get('auth.password')); ?></label>
                <div class="input-group">
                  <span class="input-group-text"><i class="fas fa-lock"></i></span>
                  <input type="password" class="form-control" id="loginPassword" name="password" placeholder="<?php echo sanitize($lang->get('auth.password')); ?>" required minlength="6">
                  <button class="btn btn-outline-secondary" type="button" onclick="this.previousElementSibling.type = this.previousElementSibling.type === 'password' ? 'text' : 'password'"><i class="fas fa-eye"></i></button>
                </div>
                <div class="invalid-feedback"><?php echo sanitize($lang->get('validation.password_min')); ?></div>
              </div>

              <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="rememberMe">
                  <label class="form-check-label small" for="rememberMe"><?php echo sanitize($lang->get('auth.remember_me')); ?></label>
                </div>
                <a href="/auth/forgot-password" class="small text-decoration-none" style="color: var(--sc-primary);"><?php echo sanitize($lang->get('auth.forgot_password')); ?></a>
              </div>

              <button type="submit" class="btn btn-sc-primary w-100 btn-lg mb-3">
                <i class="fas fa-sign-in-alt me-2"></i><?php echo sanitize($lang->get('auth.login_btn')); ?>
              </button>
            </form>


            <div class="text-center">
              <span class="text-muted"><?php echo sanitize($lang->get('auth.dont_have_account')); ?></span>
              <a href="/auth/register" class="fw-semibold text-decoration-none" style="color: var(--sc-accent);"> <?php echo sanitize($lang->get('nav.register')); ?></a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
