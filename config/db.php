<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$__db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
$__db->set_charset('utf8mb4');

function db(): mysqli
{
    global $__db;
    return $__db;
}
