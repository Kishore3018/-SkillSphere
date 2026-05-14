<?php
// Database auto-setup - First create DB, then import schema

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Connect without selecting database
$connect = new mysqli('127.0.0.1', 'root', '', '', 3306);

if ($connect->connect_error) {
    http_response_code(500);
    echo "❌ Connection Error: " . $connect->connect_error;
    exit;
}

// Step 1: Create database
$createDb = "CREATE DATABASE IF NOT EXISTS talentmatrix;";
if (!$connect->query($createDb)) {
    http_response_code(500);
    echo "❌ Error creating database: " . $connect->error;
    $connect->close();
    exit;
}

// Step 2: Select database
if (!$connect->select_db('talentmatrix')) {
    http_response_code(500);
    echo "❌ Error selecting database: " . $connect->error;
    $connect->close();
    exit;
}

// Step 3: Read and execute schema
$schema = file_get_contents(__DIR__ . '/database/schema.sql');

if ($connect->multi_query($schema)) {
    // Clean up any remaining results
    while ($connect->next_result()) {
        if ($result = $connect->store_result()) {
            $result->free();
        }
    }
    
    http_response_code(200);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Setup Complete</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: #f0f0f0; }
            .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 20px; border-radius: 5px; margin: 20px auto; max-width: 500px; }
            .success h1 { margin: 0 0 10px 0; color: #155724; }
            .success p { margin: 5px 0; }
            a { color: #007bff; text-decoration: none; font-weight: bold; }
            a:hover { text-decoration: underline; }
        </style>
    </head>
    <body>
        <div class="success">
            <h1>✅ Setup Complete!</h1>
            <p>Database 'talentmatrix' created successfully!</p>
            <p>All tables have been imported.</p>
            <p style="margin-top: 20px;"><a href="/TalentMatrix">→ Go to TalentMatrix</a></p>
        </div>
    </body>
    </html>
    <?php
} else {
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Setup Error</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: #f0f0f0; }
            .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 20px; border-radius: 5px; margin: 20px auto; max-width: 500px; }
        </style>
    </head>
    <body>
        <div class="error">
            <h1>❌ Error</h1>
            <p><?php echo htmlspecialchars($connect->error); ?></p>
        </div>
    </body>
    </html>
    <?php
}

$connect->close();
?>
