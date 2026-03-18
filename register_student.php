<?php
session_start();
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: student_portal.php');
    exit;
}

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$confirm_password = (string)($_POST['confirm_password'] ?? '');

if ($name === '' || $email === '' || $password === '' || $confirm_password === '') {
    $_SESSION['student_register_error'] = 'Fill all registration fields.';
    header('Location: student_portal.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['student_register_error'] = 'Enter a valid email address.';
    header('Location: student_portal.php');
    exit;
}

if (strlen($password) < 6) {
    $_SESSION['student_register_error'] = 'Password must be at least 6 characters.';
    header('Location: student_portal.php');
    exit;
}

if (!hash_equals($password, $confirm_password)) {
    $_SESSION['student_register_error'] = 'Passwords do not match.';
    header('Location: student_portal.php');
    exit;
}

$mysqli = db();
$check = $mysqli->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$check->bind_param('s', $email);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    $_SESSION['student_register_error'] = 'Email already registered.';
    header('Location: student_portal.php');
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$role = 'student';
$ins = $mysqli->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)');
$ins->bind_param('ssss', $name, $email, $hash, $role);

if (!$ins->execute()) {
    $_SESSION['student_register_error'] = 'Registration failed. Try again.';
    header('Location: student_portal.php');
    exit;
}

$_SESSION['student_success'] = 'Registration successful. Please login.';
header('Location: student_portal.php');
exit;

?>

