<?php
session_start();
require 'config.php';

function auth_redirect_target($scope)
{
    return $scope === 'staff' ? 'staff_login.php' : ($scope === 'student' ? 'student_portal.php' : 'index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $scope = trim((string)($_POST['login_scope'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        if ($scope === 'staff') {
            $_SESSION['staff_error'] = 'Enter email and password.';
        } elseif ($scope === 'student') {
            $_SESSION['student_error'] = 'Enter email and password.';
        } else {
            $_SESSION['error'] = 'Enter email and password.';
        }
        header('Location: ' . auth_redirect_target($scope));
        exit;
    }

    $mysqli = db();
    $stmt = $mysqli->prepare('SELECT id, password, role, name FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();
    $role_allowed = false;
    if ($stmt->num_rows == 1) {
        $stmt->bind_result($id, $hash, $role, $name);
        $stmt->fetch();
        if ($scope === 'staff') {
            $role_allowed = in_array($role, ['admin', 'technician', 'designer'], true);
        } elseif ($scope === 'student') {
            $role_allowed = ($role === 'student');
        } else {
            $role_allowed = true;
        }

        if (password_verify($password, $hash) && $role_allowed) {
            $_SESSION['user_id'] = $id;
            $_SESSION['role'] = $role;
            $_SESSION['name'] = $name;
            header('Location: dashboard_router.php');
            exit;
        }
    }

    if ($scope === 'staff') {
        $_SESSION['staff_error'] = 'Invalid staff credentials.';
    } elseif ($scope === 'student') {
        $_SESSION['student_error'] = 'Invalid student credentials.';
    } else {
        $_SESSION['error'] = 'Invalid credentials';
    }
    header('Location: ' . auth_redirect_target($scope));
    exit;
}

header('Location: index.php');
exit;

?>
