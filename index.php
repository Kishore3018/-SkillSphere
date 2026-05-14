<?php
declare(strict_types=1);

// Auto-setup database on first run
$conn = mysqli_connect('127.0.0.1', 'root', '', '', 3306);

if (!$conn) {
    die('MySQL Connection failed: ' . mysqli_connect_error());
}

// Create database if it doesn't exist
$createDbSql = "CREATE DATABASE IF NOT EXISTS talentmatrix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if (!mysqli_query($conn, $createDbSql)) {
    die('Error creating database: ' . mysqli_error($conn));
}

// Select the database
if (!mysqli_select_db($conn, 'talentmatrix')) {
    die('Error selecting database: ' . mysqli_error($conn));
}

// Check if tables exist
$result = mysqli_query($conn, "SHOW TABLES");
$tables_count = mysqli_num_rows($result);

// If no tables, import schema
if ($tables_count == 0) {
    $schema = file_get_contents(__DIR__ . '/database/schema.sql');
    $queries = array_filter(array_map('trim', explode(';', $schema)));
    
    foreach ($queries as $query) {
        if (!empty($query)) {
            if (!mysqli_query($conn, $query)) {
                die('Error importing schema: ' . mysqli_error($conn));
            }
        }
    }
}

mysqli_close($conn);

// Now proceed with normal app flow
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    $user = current_user();
    if ($user['role'] === 'admin') {
        header('Location: admin/index.php');
    } else {
        header('Location: employee/index.php');
    }
    exit;
}

header('Location: auth/login.php');
exit;
