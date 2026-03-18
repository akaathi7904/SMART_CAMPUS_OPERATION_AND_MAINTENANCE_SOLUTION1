<?php
session_start(); require 'config.php';
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
$mysqli = db();
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $title = $_POST['title']; $desc = $_POST['description']; $student = $_SESSION['user_id'];
    $ins = $mysqli->prepare('INSERT INTO tickets (student_id,title,description) VALUES (?,?,?)');
    $ins->bind_param('iss',$student,$title,$desc); $ins->execute();
    header('Location: student_dashboard.php'); exit;
}
$page_title = 'Raise Ticket';
require 'partials/header.php';
?>

<div class="row justify-content-center">
   <div class="col-12 col-md-8 col-xl-6">
      <div class="d-flex align-items-center mb-4">
         <button type="button" class="btn btn-sm btn-light border me-3" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='student_dashboard.php'; }">
            <i class="bi bi-arrow-left"></i>
         </button>
         <h4 class="fw-bold mb-0">Manual Fault Report</h4>
      </div>

      <div class="css-card">
         <div class="mb-4">
            <h5 class="fw-bold mb-1"><i class="bi bi-exclamation-triangle text-primary me-2"></i> Create Ticket</h5>
            <p class="text-muted small">Submit a manual infrastructure fault if you cannot locate the hardware on the interactive blueprint maps.</p>
         </div>

         <form method="post">
           <div class="mb-3">
             <label class="form-label fw-bold text-muted small text-uppercase">Incident Title</label>
             <input name="title" class="form-control form-control-lg" placeholder="e.g. Broken AC in Lab 4" required autofocus>
           </div>
           <div class="mb-4">
             <label class="form-label fw-bold text-muted small text-uppercase">Detailed Description</label>
             <textarea name="description" class="form-control" rows="5" placeholder="Provide as much context as possible (asset ID, specific room corner, nature of the issue)..." required></textarea>
           </div>
           
           <hr class="mb-4 mt-0">
           
           <div class="d-flex gap-3">
             <button type="submit" class="btn btn-saas btn-saas-primary px-5 py-2 fw-bold">Submit Report</button>
             <a href="student_dashboard.php" class="btn btn-saas btn-saas-outline py-2 px-4">Cancel</a>
           </div>
         </form>
      </div>
   </div>
</div>

<?php require 'partials/footer.php'; ?>
