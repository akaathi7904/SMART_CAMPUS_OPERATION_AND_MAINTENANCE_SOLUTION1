<?php
require 'config.php';

$mysqli = db_server_connection();

if (db_should_create_database()) {
    $db_name_escaped = $mysqli->real_escape_string($DB_NAME);
    $created = $mysqli->query("CREATE DATABASE IF NOT EXISTS `{$db_name_escaped}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    if (!$created) {
        die('Database creation error: ' . $mysqli->error);
    }
}

if (!$mysqli->select_db($DB_NAME)) {
    die('Database selection error: ' . $mysqli->error . '. Set DB_CREATE_DATABASE=true only when your MySQL user is allowed to create databases.');
}

$schema_queries = [
    "CREATE TABLE IF NOT EXISTS users (
      id INT AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(100),
      email VARCHAR(150) UNIQUE,
      password VARCHAR(255),
      role ENUM('admin','technician','designer','student') DEFAULT 'student',
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS tickets (
      id INT AUTO_INCREMENT PRIMARY KEY,
      student_id INT,
      title VARCHAR(255),
      description TEXT,
      assigned_to INT DEFAULT NULL,
      assigned_role ENUM('technician','designer') DEFAULT NULL,
      status ENUM('open','in_progress','resolved','closed') DEFAULT 'open',
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS blueprints (
      id VARCHAR(96) NOT NULL PRIMARY KEY,
      name VARCHAR(255) NOT NULL,
      department VARCHAR(120) NOT NULL DEFAULT 'General',
      file_path VARCHAR(255) NOT NULL DEFAULT '',
      svg_markup LONGTEXT NOT NULL,
      source_format VARCHAR(16) NOT NULL DEFAULT 'svg',
      trace_mode VARCHAR(24) NOT NULL DEFAULT 'direct',
      uploaded_by VARCHAR(120) NOT NULL DEFAULT 'designer',
      uploaded_at DATETIME NOT NULL,
      is_active TINYINT(1) NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS blueprint_components (
      plan_id VARCHAR(96) NOT NULL PRIMARY KEY,
      components_json LONGTEXT NULL,
      updated_at DATETIME NOT NULL,
      updated_by VARCHAR(120) NOT NULL DEFAULT 'designer'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
];

foreach ($schema_queries as $sql) {
    if (!$mysqli->query($sql)) {
        die('Schema setup error: ' . $mysqli->error);
    }
}

$alter_queries = [
    "ALTER TABLE blueprints ADD COLUMN file_path VARCHAR(255) NOT NULL DEFAULT ''",
    "ALTER TABLE blueprints ADD COLUMN source_format VARCHAR(16) NOT NULL DEFAULT 'svg'",
    "ALTER TABLE blueprints ADD COLUMN trace_mode VARCHAR(24) NOT NULL DEFAULT 'direct'",
    "ALTER TABLE blueprint_components ADD COLUMN components_json LONGTEXT NULL"
];

foreach ($alter_queries as $sql) {
    @$mysqli->query($sql);
}

$stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ?');
if (!$stmt) {
    die('Admin lookup error: ' . $mysqli->error);
}

$admin_email = 'admin@gmail.com';
$stmt->bind_param('s', $admin_email);
$stmt->execute();
$stmt->store_result();

$admin_created = false;
if ($stmt->num_rows == 0) {
    $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $insert = $mysqli->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, "admin")');
    if (!$insert) {
        die('Admin insert error: ' . $mysqli->error);
    }

    $admin_name = 'Admin';
    $insert->bind_param('sss', $admin_name, $admin_email, $password_hash);
    if (!$insert->execute()) {
        die('Admin insert error: ' . $insert->error);
    }
    $admin_created = true;
}

$mode = db_should_create_database() ? 'database + schema ensured' : 'schema ensured';
$admin_message = $admin_created ? 'Admin created: admin@gmail.com / admin123' : 'Admin already exists: admin@gmail.com';

echo "Setup complete ({$mode}). {$admin_message}";

?>
