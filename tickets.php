<?php
session_start(); require 'config.php';
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
$mysqli = db();
$is_admin = (($_SESSION['role'] ?? '') === 'admin');
if ($is_admin && empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$res = $mysqli->query('SELECT t.*, s.name as student_name, a.name as assignee_name FROM tickets t LEFT JOIN users s ON t.student_id=s.id LEFT JOIN users a ON t.assigned_to=a.id ORDER BY t.created_at DESC');

$page_title = 'All Tickets';
require 'partials/header.php';
?>

<!-- Action Messages -->
<?php if (isset($_GET['deleted']) && $_GET['deleted'] === '1'): ?>
  <div class="alert alert-success shadow-sm border-0 mb-4"><i class="bi bi-check-circle me-1"></i> Ticket deleted successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['delete_error'])): ?>
  <div class="alert alert-danger shadow-sm border-0 mb-4">
    <i class="bi bi-exclamation-triangle me-1"></i> Delete failed (<?php echo htmlspecialchars($_GET['delete_error']); ?>). Refresh and try again.
  </div>
<?php endif; ?>

<div class="row mb-4">
   <div class="col-12 d-flex justify-content-between align-items-center">
      <h4 class="fw-bold mb-0">System Tickets</h4>
      <div class="d-flex gap-2">
         <button type="button" class="btn btn-sm btn-saas btn-saas-outline" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='dashboard_router.php'; }"><i class="bi bi-arrow-left me-1"></i> Back</button>
         <?php if($_SESSION['role'] === 'student'): ?>
            <a href="create_ticket.php" class="btn btn-sm btn-saas btn-saas-primary"><i class="bi bi-plus-lg me-1"></i> Report Fault</a>
         <?php endif; ?>
      </div>
   </div>
</div>

<div class="css-card">
  <div class="table-wrapper">
    <table class="modern-table">
      <thead>
         <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Reporter</th>
            <th>Assigned</th>
            <th>Status</th>
            <th>Actions</th>
         </tr>
      </thead>
      <tbody>
      <?php while($t = $res->fetch_assoc()): 
          $badge_class = 'badge-primary';
          if($t['status'] === 'open') $badge_class = 'badge-open';
          if($t['status'] === 'in_progress') $badge_class = 'badge-inprogress';
          if($t['status'] === 'resolved' || $t['status'] === 'closed') $badge_class = 'badge-resolved';
      ?>
        <tr>
          <td class="text-muted fw-medium">#<?php echo $t['id']; ?></td>
          <td class="fw-semibold text-truncate" style="max-width: 250px;" title="<?php echo htmlspecialchars($t['title']); ?>">
             <?php echo htmlspecialchars($t['title']); ?>
          </td>
          <td>
             <?php if($t['student_name']): ?>
                <div class="d-flex align-items-center gap-2">
                   <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                      <i class="bi bi-person text-muted small"></i>
                   </div>
                   <span class="small fw-medium"><?php echo htmlspecialchars($t['student_name']); ?></span>
                </div>
             <?php else: ?>
                <span class="text-muted small">System / Staff</span>
             <?php endif; ?>
          </td>
          <td class="text-muted small"><?php echo htmlspecialchars($t['assignee_name'] ?? 'Unassigned'); ?></td>
          <td><span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $t['status']))); ?></span></td>
          <td>
             <div class="d-flex gap-2">
               <?php if($is_admin): ?>
                 <a class="btn btn-sm btn-saas btn-saas-outline py-1 px-2" href="assign_ticket.php?id=<?php echo $t['id']; ?>" title="Assign"><i class="bi bi-person-lines-fill"></i></a>
               <?php endif; ?>
               <a class="btn btn-sm btn-saas btn-saas-primary py-1 px-2" href="update_ticket.php?id=<?php echo $t['id']; ?>" title="Update Status"><i class="bi bi-pencil"></i></a>
               <?php if ($is_admin): ?>
                 <form method="post" action="delete_ticket.php" class="d-inline m-0" onsubmit="return confirm('Delete ticket #<?php echo $t['id']; ?>? This cannot be undone.');">
                   <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                   <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                   <input type="hidden" name="return_to" value="tickets.php">
                   <button type="submit" class="btn btn-sm btn-saas btn-saas-danger py-1 px-2" title="Delete"><i class="bi bi-trash"></i></button>
                 </form>
               <?php endif; ?>
             </div>
          </td>
        </tr>
      <?php endwhile; ?>
      <?php if($res->num_rows === 0): ?>
         <tr><td colspan="6" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-3 d-block mb-2"></i> No tickets found.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require 'partials/footer.php'; ?>
