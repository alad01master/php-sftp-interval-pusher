<?php
$config = [
    'ftp' => [
        'host' => 'eu-central-1.sftpcloud.io', // Replace with your FTP host or IP
        'port' => 21,                 // 21 for FTP or FTPS Explicit, 990 for FTPS Implicit
        'user' => 'a4b25a7a3a294f49b59e08d93bc40b3f',    // FTP username
        'pass' => '93DblbH49Mb8AY4ckym5P5ZreVA624NU',    // FTP password
        'ssl'  => false                // true = use FTPS, false = use plain FTP
    ]
];

echo "Testing FTP connection...\n";

if ($config['ftp']['ssl']) {
    echo "Connecting via FTPS...\n";
    $conn_id = ftp_ssl_connect($config['ftp']['host'], $config['ftp']['port'], 10);
} else {
    echo "Connecting via plain FTP...\n";
    $conn_id = ftp_connect($config['ftp']['host'], $config['ftp']['port'], 10);
}

if (!$conn_id) {
    die("❌ Could not connect to server {$config['ftp']['host']} on port {$config['ftp']['port']}\n");
}

echo "✅ Connected to {$config['ftp']['host']}\n";

if (@ftp_login($conn_id, $config['ftp']['user'], $config['ftp']['pass'])) {
    echo "✅ Login successful\n";
} else {
    die("❌ Login failed. Please check username/password.\n");
}

// Optional: Enable passive mode
if (ftp_pasv($conn_id, true)) {
    echo "✅ Passive mode enabled\n";
} else {
    echo "⚠ Passive mode could not be enabled\n";
}

// Try to list files in root directory
echo "Listing files...\n";
$files = @ftp_nlist($conn_id, ".");
if ($files !== false) {
    echo "✅ Files in root:\n";
    print_r($files);
} else {
    echo "❌ Could not list files\n";
}

ftp_close($conn_id);
echo "Connection test finished.\n";
?>
