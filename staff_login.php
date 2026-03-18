<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard_router.php');
    exit;
}
$page_title = 'Staff Login - System portal';
$hide_nav = true;
$auth_js_path = __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . 'auth_ui.js';
$auth_js_version = is_readable($auth_js_path) ? (string)filemtime($auth_js_path) : (string)time();
require 'partials/header.php';
?>

<div class="auth-wrapper">
  <!-- Left Side: Interactive / Art -->
  <div class="auth-split-art auth-bg-staff">
    <div class="auth-split-content">
      <h1>Staff Portal</h1>
      <p>Manage tickets, upload blueprints, and coordinate campus maintenance seamlessly.</p>
    </div>
  </div>

  <!-- Right Side: Login Form -->
  <div class="auth-split-form">
    <div class="auth-card">
      <div class="mb-4">
        <a href="index.php" class="text-muted text-decoration-none small"><i class="bi bi-arrow-left me-1"></i> Back</a>
      </div>
      
      <h2 class="auth-title">Staff Sign In</h2>
      <p class="auth-subtitle">Enter your credentials to access your dashboard.</p>
      
      <?php if (isset($_SESSION['staff_error'])): ?>
        <div class="alert alert-danger shadow-sm border-0 mb-4"><?php echo htmlspecialchars($_SESSION['staff_error']); unset($_SESSION['staff_error']); ?></div>
      <?php endif; ?>

      <form method="post" action="auth.php">
        <input type="hidden" name="login_scope" value="staff">
        
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control form-control-lg" placeholder="admin@gmail.com" required>
        </div>
        
        <div class="mb-4 position-relative">
          <label class="form-label">Password</label>
          <input id="staff-password" type="password" name="password" class="form-control form-control-lg" placeholder="••••••••" required>
          <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y text-muted login-eye-toggle" data-target="staff-password" style="margin-top: 14px; text-decoration: none;">
            <i class="bi bi-eye"></i>
          </button>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
          <label class="form-check m-0">
            <input class="form-check-input" type="checkbox" name="remember_me" value="1">
            <span class="form-check-label small text-muted">Remember me</span>
          </label>
          <a href="#" class="small text-decoration-none">Forgot Password?</a>
        </div>
        
        <button class="btn btn-saas btn-saas-primary w-100 btn-lg mb-3">Sign in</button>
      </form>
      
      <div class="text-center mt-4 pt-3 border-top">
        <p class="text-muted small mb-0">Demo Account:</p>
        <p class="text-muted fw-bold small">admin@gmail.com / admin123</p>
      </div>
    </div>
  </div>
</div>

<script src="assets/js/auth_ui.js?v=<?php echo htmlspecialchars($auth_js_version); ?>"></script>
<?php require 'partials/footer.php'; ?>
