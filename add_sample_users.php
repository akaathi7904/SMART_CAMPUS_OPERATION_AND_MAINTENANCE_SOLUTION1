<?php
require 'config.php';

$users = [
    ['name'=>'Tech User','email'=>'technician@gmail.com','password'=>'tech123','role'=>'technician'],
    ['name'=>'Designer User','email'=>'designer@gmail.com','password'=>'design123','role'=>'designer'],
    ['name'=>'Student User','email'=>'student@gmail.com','password'=>'student123','role'=>'student'],
];

$mysqli = db();
foreach ($users as $u) {
    $stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->bind_param('s', $u['email']);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows == 0) {
        $hash = password_hash($u['password'], PASSWORD_DEFAULT);
        $ins = $mysqli->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)');
        $ins->bind_param('ssss', $u['name'], $u['email'], $hash, $u['role']);
        $ins->execute();
        echo "Inserted {$u['email']} ({$u['role']})\n";
    } else {
        echo "Already exists: {$u['email']}\n";
    }
}

echo "Done.\n";

?>
