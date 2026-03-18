<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin') { header('Location: index.php'); exit; }
$mysqli = db();

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    if ($_POST['action']==='add') {
        $name = $_POST['name']; $email = $_POST['email']; $role = $_POST['role']; $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $ins = $mysqli->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)');
        $ins->bind_param('ssss', $name, $email, $pass, $role);
        $ins->execute();
    } elseif ($_POST['action']==='delete') {
        $id = intval($_POST['id']);
        $del = $mysqli->prepare('DELETE FROM users WHERE id=?'); $del->bind_param('i',$id); $del->execute();
    }
    header('Location: admin_users.php'); exit;
}

$res = $mysqli->query('SELECT id,name,email,role,created_at FROM users ORDER BY created_at DESC');

$page_title = 'Manage Users';
require 'partials/header.php';
?>

<div class="row mb-4">
   <div class="col-12 d-flex justify-content-between align-items-center">
      <h4 class="fw-bold mb-0">Platform Users</h4>
      <div class="d-flex gap-2">
         <button type="button" class="btn btn-sm btn-saas btn-saas-outline" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='admin_dashboard.php'; }"><i class="bi bi-arrow-left me-1"></i> Back</button>
         <button type="button" class="btn btn-sm btn-saas btn-saas-primary" data-bs-toggle="collapse" data-bs-target="#addUserCol"><i class="bi bi-person-plus me-1"></i> Add Account</button>
      </div>
   </div>
</div>

<div class="collapse mb-4" id="addUserCol">
   <div class="css-card border-top border-primary border-3">
      <h5 class="fw-bold mb-3"><i class="bi bi-person-plus text-primary me-2"></i> Register New User</h5>
      <form method="post" class="row g-3">
        <input type="hidden" name="action" value="add">
        <div class="col-md-3">
          <label class="form-label small text-muted text-uppercase fw-bold">Full Name</label>
          <input name="name" class="form-control" placeholder="Jane Doe" required>
        </div>
        <div class="col-md-3">
          <label class="form-label small text-muted text-uppercase fw-bold">Email Address</label>
          <input type="email" name="email" class="form-control" placeholder="jane@univ.edu" required>
        </div>
        <div class="col-md-2">
          <label class="form-label small text-muted text-uppercase fw-bold">Access Role</label>
          <select name="role" class="form-select">
             <option value="admin">Admin</option>
             <option value="technician">Technician</option>
             <option value="designer">Designer</option>
             <option value="student">Student</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small text-muted text-uppercase fw-bold">Initial Password</label>
          <input type="password" name="password" class="form-control" placeholder="••••••••" required>
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button class="btn btn-saas btn-saas-primary w-100 fw-bold"><i class="bi bi-plus-circle me-1"></i> Create</button>
        </div>
      </form>
   </div>
</div>

<div class="css-card">
  <div class="table-wrapper">
    <table class="modern-table">
      <thead>
         <tr>
            <th>ID</th>
            <th>Personnel Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Registered</th>
            <th>Control</th>
         </tr>
      </thead>
      <tbody>
      <?php while($row = $res->fetch_assoc()): 
         $role_badge = 'bg-secondary';
         if ($row['role'] === 'admin') $role_badge = 'bg-danger';
         if ($row['role'] === 'designer') $role_badge = 'bg-primary';
         if ($row['role'] === 'technician') $role_badge = 'bg-warning text-dark';
         if ($row['role'] === 'student') $role_badge = 'bg-success';
      ?>
        <tr>
          <td class="text-muted fw-medium">#<?php echo $row['id']; ?></td>
          <td class="fw-semibold">
             <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle bg-light d-flex align-items-center justify-content-center text-primary fw-bold" style="width: 32px; height: 32px;">
                   <?php echo strtoupper(substr($row['name'], 0, 1)); ?>
                </div>
                <span><?php echo htmlspecialchars($row['name']); ?></span>
             </div>
          </td>
          <td class="text-muted small"><?php echo htmlspecialchars($row['email']); ?></td>
          <td><span class="badge <?php echo $role_badge; ?> px-2 py-1 text-uppercase border"><?php echo $row['role']; ?></span></td>
          <td class="text-muted small"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
          <td>
            <form method="post" style="display:inline" onsubmit="return confirm('Permanently delete user <?php echo htmlspecialchars($row['name']); ?>?');">
              <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
              <input type="hidden" name="action" value="delete">
              <button class="btn btn-sm btn-saas btn-saas-danger py-1 px-2" title="Delete Account" <?php if($row['id'] == $_SESSION['user_id']) echo 'disabled'; ?>><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require 'partials/footer.php'; ?>
