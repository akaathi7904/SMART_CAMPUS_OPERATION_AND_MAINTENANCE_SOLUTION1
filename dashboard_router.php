<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

switch ($_SESSION['role']) {
    case 'admin':
        header('Location: admin_dashboard.php');
        break;
    case 'technician':
        header('Location: technician_dashboard.php');
        break;
    case 'designer':
        header('Location: designer_dashboard.php');
        break;
    default:
        header('Location: student_dashboard.php');
}
exit;

?>
