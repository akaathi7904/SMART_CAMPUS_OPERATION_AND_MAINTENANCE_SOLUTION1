<?php
session_start(); require 'config.php';
if (!isset($_SESSION['user_id']) || (($_SESSION['role'] ?? '') !== 'admin')) { header('Location: index.php'); exit; }

$return_to = $_POST['return_to'] ?? 'tickets.php';
$allowed_return_paths = ['tickets.php', 'admin_dashboard.php'];
if (!in_array($return_to, $allowed_return_paths, true)) {
    $return_to = 'tickets.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . $return_to . '?delete_error=method'); exit; }

$posted_token = $_POST['csrf_token'] ?? '';
$session_token = $_SESSION['csrf_token'] ?? '';
if ($posted_token === '' || $session_token === '' || !hash_equals($session_token, $posted_token)) {
    header('Location: ' . $return_to . '?delete_error=csrf');
    exit;
}

$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . $return_to . '?delete_error=id');
    exit;
}

$mysqli = db();
$del = $mysqli->prepare('DELETE FROM tickets WHERE id=?');
if (!$del) {
    header('Location: ' . $return_to . '?delete_error=prepare');
    exit;
}
$del->bind_param('i', $id);
$ok = $del->execute();

if (!$ok) {
    header('Location: ' . $return_to . '?delete_error=execute');
    exit;
}

if ($del->affected_rows > 0) {
    header('Location: ' . $return_to . '?deleted=1');
} else {
    header('Location: ' . $return_to . '?delete_error=missing');
}
exit;

?>
