<?php
session_start(); require 'config.php';
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
$mysqli = db();
$id = intval($_GET['id'] ?? 0);
$ticket = $mysqli->query("SELECT * FROM tickets WHERE id={$id}")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $status = $_POST['status'];
    $upd = $mysqli->prepare('UPDATE tickets SET status=? WHERE id=?');
    $upd->bind_param('si',$status,$id); $upd->execute();
    header('Location: ' . ($_SESSION['role']==='student' ? 'student_dashboard.php' : $_SESSION['role'].'_dashboard.php'));
    exit;
}
$page_title = 'Update Ticket #' . $id;
require 'partials/header.php';
?>

<div class="row justify-content-center">
   <div class="col-12 col-xl-8">
      <div class="d-flex align-items-center mb-4">
         <button type="button" class="btn btn-sm btn-light border me-3" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='dashboard_router.php'; }">
            <i class="bi bi-arrow-left"></i>
         </button>
         <div>
            <h4 class="fw-bold mb-0">Manage Ticket</h4>
            <div class="text-muted small">Update resolution workflow status</div>
         </div>
      </div>

      <div class="css-card mb-4 border-top border-primary border-3">
         <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
               <div class="badge bg-light text-dark border mb-2">Ticket #<?php echo $id; ?></div>
               <h5 class="fw-bold text-primary mb-1"><?php echo htmlspecialchars($ticket['title']); ?></h5>
               <small class="text-muted"><i class="bi bi-clock me-1"></i> Reported: <?php echo date('M d, Y H:i', strtotime($ticket['created_at'])); ?></small>
            </div>
            <?php 
               $badge_class = 'badge-primary';
               if($ticket['status'] === 'open') $badge_class = 'badge-open';
               if($ticket['status'] === 'in_progress') $badge_class = 'badge-inprogress';
               if($ticket['status'] === 'resolved' || $ticket['status'] === 'closed') $badge_class = 'badge-resolved';
            ?>
            <span class="badge <?php echo $badge_class; ?> fs-6 py-2 px-3"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $ticket['status']))); ?></span>
         </div>
         
         <div class="bg-light p-3 rounded border mb-0 text-sm" style="white-space: pre-wrap; font-family: monospace;"><?php echo htmlspecialchars($ticket['description']); ?></div>
      </div>

      <div class="css-card">
         <form method="post">
           <div class="mb-4">
             <label class="form-label fw-bold text-muted small text-uppercase">Change Incident Status</label>
             <select name="status" class="form-select form-select-lg">
               <option value="open" <?php if($ticket['status']=='open') echo 'selected'; ?>>Open / Fault</option>
               <option value="in_progress" <?php if($ticket['status']=='in_progress') echo 'selected'; ?>>In Progress / Repairing</option>
               <option value="resolved" <?php if($ticket['status']=='resolved') echo 'selected'; ?>>Resolved / Operational</option>
               <option value="closed" <?php if($ticket['status']=='closed') echo 'selected'; ?>>Closed Systematically</option>
             </select>
           </div>
           
           <hr class="mb-4 mt-0">
           
           <div class="d-flex gap-3">
             <button type="submit" class="btn btn-saas btn-saas-primary px-5 py-2 fw-bold"><i class="bi bi-save me-1"></i> Save Status</button>
             <a href="tickets.php" class="btn btn-saas btn-saas-outline py-2 px-4">Cancel</a>
           </div>
         </form>
      </div>
   </div>
</div>

<?php require 'partials/footer.php'; ?>
