<?php
// Load DB connection
require_once 'config.php'; // contains $pdo = new PDO(...);
require 'vendor/autoload.php';




use phpseclib3\Net\SFTP;

$sftp = new SFTP('172.30.21.21');
if (!$sftp->login('paas', 'Image0@Huawei123')) {
    echo " Login failed";
} else {
    echo " Login successful";
}


/*
// Create PDO connection
$pdo = new PDO("sqlsrv:Server=$db_host;Database=$db_name", $db_user, $db_pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// 1. Get interval and last run time from DB
$stmt = $pdo->query("SELECT interval_seconds, last_run FROM ftp_push_config LIMIT 1");
$config = $stmt->fetch(PDO::FETCH_ASSOC);

$interval = (int)$config['interval_seconds'];   // interval in seconds
$lastRun  = strtotime($config['last_run']);
$now      = time();

// 2. Check if enough time has passed
if (($now - $lastRun) < $interval) {
    // Skip this run
    echo "Skipping, interval not reached.\n";
    exit;
}
*/

echo "Done.\n";

?>