<?php
if (!isset($page_title)) { $page_title = 'Classroom Support Portal'; }
$body_class = isset($body_class) ? trim((string)$body_class) : '';
$hide_nav = isset($hide_nav) ? (bool)$hide_nav : false;
$style_path = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'style.css';
$style_version = is_readable($style_path) ? (string)filemtime($style_path) : (string)time();

// Determine Role for navigation
$user_role = $_SESSION['role'] ?? null;
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <!-- Modern Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Optional: Bootstrap CSS (grid system mostly, styling handled by custom CSS) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Modern SaaS Styles -->
    <link href="assets/css/style.css?v=<?php echo htmlspecialchars($style_version); ?>" rel="stylesheet">
  </head>
  <body class="<?php echo htmlspecialchars($body_class); ?>">
    
    <?php if (!$hide_nav && $user_role): ?>
      <div class="app-layout">
        <!-- Sidebar Navigation -->
        <aside class="app-sidebar" id="appSidebar">
          <div class="sidebar-header">
            <i class="bi bi-box-seam brand-icon"></i>
            <span class="brand-title">Smart Campus</span>
          </div>
          
          <div class="sidebar-nav">
            <div class="nav-section-title">Menu</div>
            
            <a href="dashboard_router.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' || basename($_SERVER['PHP_SELF']) == 'designer_dashboard.php' || basename($_SERVER['PHP_SELF']) == 'technician_dashboard.php' || basename($_SERVER['PHP_SELF']) == 'student_dashboard.php' ? 'active' : ''; ?>">
              <i class="bi bi-grid-1x2"></i> Dashboard
            </a>

            <?php if ($user_role === 'admin'): ?>
              <div class="nav-section-title mt-4">Management</div>
              <a href="admin_users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'admin_users.php' ? 'active' : ''; ?>">
                <i class="bi bi-people"></i> Users
              </a>
              <a href="tickets.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'tickets.php' ? 'active' : ''; ?>">
                <i class="bi bi-card-list"></i> All Tickets
              </a>
              <a href="assign_ticket.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'assign_ticket.php' ? 'active' : ''; ?>">
                <i class="bi bi-arrow-left-right"></i> Assign Tasks
              </a>
            <?php elseif ($user_role === 'designer'): ?>
               <!-- Additional designer links if any -->
            <?php elseif ($user_role === 'technician'): ?>
               <!-- Additional technician links if any -->
            <?php elseif ($user_role === 'student'): ?>
              <a href="create_ticket.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'create_ticket.php' ? 'active' : ''; ?>">
                <i class="bi bi-plus-circle"></i> Create Complaint
              </a>
            <?php endif; ?>
          </div>
          
          <div class="sidebar-footer">
            &copy; <?php echo date('Y'); ?> Campus O&M
          </div>
        </aside>

        <!-- Main Content Wrapper -->
        <div class="app-main">
          <!-- Topbar -->
          <header class="app-topbar">
            <div class="topbar-left">
              <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
                <i class="bi bi-list"></i>
              </button>
              <div class="topbar-search d-none d-md-block">
                <i class="bi bi-search"></i>
                <input type="text" placeholder="Search across campus...">
              </div>
            </div>
            
            <div class="topbar-right">
              <div class="topbar-action">
                <i class="bi bi-bell"></i>
                <span class="notification-badge"></span>
              </div>
              <div class="dropdown">
                <div class="user-profile" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                  <div class="avatar">
                    <?php echo strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)); ?>
                  </div>
                  <div class="user-info d-none d-sm-flex">
                    <span class="user-name"><?php echo htmlspecialchars($_SESSION['name'] ?? ''); ?></span>
                    <span class="user-role"><?php echo htmlspecialchars($user_role); ?></span>
                  </div>
                </div>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                  <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
              </div>
            </div>
          </header>

          <!-- Main Scrollable Content -->
          <main class="page-content">
            <div class="page-header">
              <h1 class="page-title"><?php echo htmlspecialchars($page_title); ?></h1>
            </div>
            <!-- Alert container for backend messages -->
            <?php if (isset($_SESSION['error'])): ?>
              <div class="alert alert-danger shadow-sm border-0"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            <?php if (isset($_SESSION['success'])): ?>
              <div class="alert alert-success shadow-sm border-0"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
            <?php endif; ?>

    <?php else: ?>
      <!-- Unauthenticated OR hidden nav -> Default wrapper -->
      <?php if (!$hide_nav): ?>
        <!-- For pages like auth.php where navbar is visible but layout is not SaaS dashboard yet -->
        <nav class="navbar bg-white shadow-sm px-4 py-3 border-bottom">
           <a class="navbar-brand fw-bold text-primary" href="index.php"><i class="bi bi-box-seam me-2"></i>Smart Campus</a>
           <div class="d-flex gap-2">
              <a href="index.php" class="btn btn-outline-primary btn-sm">Login</a>
           </div>
        </nav>
      <?php endif; ?>
      <main class="container-fluid p-0">
    <?php endif; ?>
