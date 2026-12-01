<?php
mysqli_report(MYSQLI_REPORT_OFF);

$dbHost = getenv('SKILLBRIDGE_DB_HOST') ?: 'localhost';
$dbUser = getenv('SKILLBRIDGE_DB_USER') ?: 'root';
$dbPass = getenv('SKILLBRIDGE_DB_PASS');
$dbName = getenv('SKILLBRIDGE_DB_NAME') ?: 'skillbridge_db';
if ($dbPass === false) {
    $dbPass = '';
}

$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($conn->connect_errno) {
    http_response_code(500);
    die('Database connection failed. Check your SkillBridge database settings and confirm that MySQL is running.');
}
$conn->set_charset('utf8mb4');
?>
