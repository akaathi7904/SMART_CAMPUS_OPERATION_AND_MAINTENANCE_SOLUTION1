<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard_router.php');
    exit;
}
$page_title = 'Welcome - System portal';
$hide_nav = true;
require 'partials/header.php';
?>

<div class="auth-wrapper">
  <!-- Left Side: Interactive / Art -->
  <div class="auth-split-art auth-bg-main">
    <div class="auth-split-content">
      <h1>Smart Campus O&M</h1>
      <p>Streamline university operations and maintenance with intelligent ticket tracking and interactive blueprint mapping.</p>
    </div>
  </div>

  <!-- Right Side: Login Options -->
  <div class="auth-split-form">
    <div class="auth-card">
      <div class="auth-brand">
        <i class="bi bi-box-seam"></i>
        <span>Smart Campus</span>
      </div>
      
      <h2 class="auth-title">Welcome Back</h2>
      <p class="auth-subtitle">Choose your portal to sign in to your dashboard.</p>
      
      <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger shadow-sm border-0 mb-4"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
      <?php endif; ?>

      <div class="d-grid gap-3">
        <a href="staff_login.php" class="btn btn-saas btn-saas-primary btn-lg">
          <i class="bi bi-person-badge"></i> Staff & Faculty Sign In
        </a>
        <a href="student_portal.php" class="btn btn-saas btn-saas-outline btn-lg">
          <i class="bi bi-person-workspace"></i> Student Portal
        </a>
      </div>

      <div class="mt-5 text-center text-muted small">
        &copy; <?php echo date('Y'); ?> University Name. All rights reserved.
      </div>
    </div>
  </div>
</div>

<?php require 'partials/footer.php'; ?>
