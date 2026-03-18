<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard_router.php');
    exit;
}
$page_title = 'Student Portal - System portal';
$hide_nav = true;
$auth_js_path = __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . 'auth_ui.js';
$auth_js_version = is_readable($auth_js_path) ? (string)filemtime($auth_js_path) : (string)time();
$initial_panel = isset($_SESSION['student_register_error']) ? 'register' : 'login';
require 'partials/header.php';
?>

<div class="auth-wrapper">
  <!-- Left Side: Interactive / Art -->
  <div class="auth-split-art auth-bg-student">
    <div class="auth-split-content">
      <h1>Student Portal</h1>
      <p>Report issues directly from classroom blueprints and track resolution in real-time.</p>
    </div>
  </div>

  <!-- Right Side: Login Form -->
  <div class="auth-split-form">
    <div class="auth-card" data-auth-initial="<?php echo htmlspecialchars($initial_panel); ?>">
      <div class="mb-4">
        <a href="index.php" class="text-muted text-decoration-none small"><i class="bi bi-arrow-left me-1"></i> Back</a>
      </div>
      
      <h2 class="auth-title">Student Portal</h2>
      <p class="auth-subtitle">Login or register to submit infrastructure reports.</p>

      <ul class="nav nav-pills nav-fill mb-4 bg-light p-1 rounded">
        <li class="nav-item">
          <button class="nav-link auth-mode-btn <?php echo $initial_panel === 'login' ? 'active shadow-sm bg-white' : ''; ?>" data-auth-panel="login">Login</button>
        </li>
        <li class="nav-item">
          <button class="nav-link auth-mode-btn <?php echo $initial_panel === 'register' ? 'active shadow-sm bg-white' : 'text-muted'; ?>" data-auth-panel="register">Register</button>
        </li>
      </ul>

      <!-- Login Panel -->
      <div id="student-login-panel" class="auth-mode-panel <?php echo $initial_panel === 'login' ? '' : 'd-none'; ?>">
        <?php if (isset($_SESSION['student_error'])): ?>
          <div class="alert alert-danger shadow-sm border-0 mb-4"><?php echo htmlspecialchars($_SESSION['student_error']); unset($_SESSION['student_error']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['student_success'])): ?>
          <div class="alert alert-success shadow-sm border-0 mb-4"><?php echo htmlspecialchars($_SESSION['student_success']); unset($_SESSION['student_success']); ?></div>
        <?php endif; ?>
        
        <form method="post" action="auth.php">
          <input type="hidden" name="login_scope" value="student">
          <div class="mb-3">
            <label class="form-label">Email Address / Enrollment</label>
            <input type="email" name="email" class="form-control form-control-lg" required>
          </div>
          <div class="mb-4 position-relative">
            <label class="form-label">Password</label>
            <input id="student-password" type="password" name="password" class="form-control form-control-lg" required>
            <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y text-muted login-eye-toggle" data-target="student-password" style="margin-top: 14px; text-decoration: none;">
              <i class="bi bi-eye"></i>
            </button>
          </div>
          <button class="btn btn-saas btn-saas-primary w-100 btn-lg mb-3">Sign in</button>
        </form>
      </div>

      <!-- Register Panel -->
      <div id="student-register-panel" class="auth-mode-panel <?php echo $initial_panel === 'register' ? '' : 'd-none'; ?>">
        <?php if (isset($_SESSION['student_register_error'])): ?>
          <div class="alert alert-danger shadow-sm border-0 mb-4"><?php echo htmlspecialchars($_SESSION['student_register_error']); unset($_SESSION['student_register_error']); ?></div>
        <?php endif; ?>
        
        <form method="post" action="register_student.php">
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="mb-3 position-relative">
            <label class="form-label">Password</label>
            <input id="reg-password" type="password" name="password" class="form-control" required>
            <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y text-muted login-eye-toggle" data-target="reg-password" style="margin-top: 14px; text-decoration: none;"><i class="bi bi-eye"></i></button>
          </div>
          <div class="mb-4 position-relative">
            <label class="form-label">Confirm Password</label>
            <input id="reg-confirm" type="password" name="confirm_password" class="form-control" required>
            <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y text-muted login-eye-toggle" data-target="reg-confirm" style="margin-top: 14px; text-decoration: none;"><i class="bi bi-eye"></i></button>
          </div>
          <button class="btn btn-saas btn-saas-outline w-100 btn-lg mb-3">Create Account</button>
        </form>
      </div>

    </div>
  </div>
</div>

<script>
  // Simple Vanilla JS switch for login/register mode to match the new UI pills
  document.addEventListener('DOMContentLoaded', () => {
    const btns = document.querySelectorAll('.auth-mode-btn');
    const loginPanel = document.getElementById('student-login-panel');
    const regPanel = document.getElementById('student-register-panel');

    btns.forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        const mode = btn.getAttribute('data-auth-panel');
        
        btns.forEach(b => {
          b.classList.remove('active', 'shadow-sm', 'bg-white');
          b.classList.add('text-muted');
        });
        btn.classList.add('active', 'shadow-sm', 'bg-white');
        btn.classList.remove('text-muted');

        if (mode === 'login') {
          loginPanel.classList.remove('d-none');
          regPanel.classList.add('d-none');
        } else {
          loginPanel.classList.add('d-none');
          regPanel.classList.remove('d-none');
        }
      });
    });
  });
</script>

<script src="assets/js/auth_ui.js?v=<?php echo htmlspecialchars($auth_js_version); ?>"></script>
<?php require 'partials/footer.php'; ?>
