<?php
session_start(); require 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin') { header('Location: index.php'); exit; }
$mysqli = db();
$id = intval($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $assigned_to = intval($_POST['assigned_to']); $assigned_role = $_POST['assigned_role'];
    $upd = $mysqli->prepare('UPDATE tickets SET assigned_to=?, assigned_role=? WHERE id=?');
    $upd->bind_param('isi',$assigned_to,$assigned_role,$id); $upd->execute();
    header('Location: tickets.php'); exit;
}
$users = $mysqli->query('SELECT id,name,role FROM users WHERE role IN ("technician","designer")');
$ticket = $mysqli->query("SELECT * FROM tickets WHERE id={$id}")->fetch_assoc();

$page_title = 'Assign Ticket #' . $id;
require 'partials/header.php';
?>

<div class="row justify-content-center">
   <div class="col-12 col-xl-6">
      <div class="d-flex align-items-center mb-4">
         <button type="button" class="btn btn-sm btn-light border me-3" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='tickets.php'; }">
            <i class="bi bi-arrow-left"></i>
         </button>
         <div>
            <h4 class="fw-bold mb-0">Assign Ticket</h4>
            <div class="text-muted small">Delegate infrastructural tasks to faculty</div>
         </div>
      </div>

      <div class="css-card mb-4 border-top border-primary border-3">
         <div class="badge bg-light text-dark border mb-2">Ticket #<?php echo $id; ?></div>
         <h5 class="fw-bold text-primary mb-1"><?php echo htmlspecialchars($ticket['title']); ?></h5>
      </div>

      <div class="css-card">
         <form method="post">
           <div class="mb-4">
             <label class="form-label fw-bold text-muted small text-uppercase">Role Level</label>
             <select name="assigned_role" class="form-select form-select-lg">
               <option value="technician">Technician (Maintenance & Repair)</option>
               <option value="designer">Designer (Blueprint Operations)</option>
             </select>
           </div>
           
           <div class="mb-4">
             <label class="form-label fw-bold text-muted small text-uppercase">Assign To Staff Member</label>
             <select name="assigned_to" class="form-select form-select-lg">
               <?php while($u = $users->fetch_assoc()): ?>
                 <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['name']); ?> (<?php echo ucfirst($u['role']); ?>)</option>
               <?php endwhile; ?>
             </select>
           </div>
           
           <hr class="mb-4 mt-0">
           
           <div class="d-flex gap-3">
             <button type="submit" class="btn btn-saas btn-saas-primary px-5 py-2 fw-bold"><i class="bi bi-person-check me-1"></i> Finalize Assignment</button>
             <a href="tickets.php" class="btn btn-saas btn-saas-outline py-2 px-4">Cancel</a>
           </div>
         </form>
      </div>
   </div>
</div>

<?php require 'partials/footer.php'; ?>
