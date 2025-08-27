<?php

date_default_timezone_set("Asia/Kuala_Lumpur");
// DB connection
$config = require "config.php";
        $db_host = $config['db']['host'];
        $db_name = $config['db']['name'];
        $db_user = $config['db']['user'];
        $db_pass = $config['db']['pass'];

try {
    $pdo = new PDO("sqlsrv:Server=$db_host;Database=$db_name", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Query data
    $stmt = $pdo->query("SELECT OnSite.*,CDR.*, convert( char(22), SignInDt, 120 ) as SInDt,
                    convert( char(22), WPStartDT, 120 ) as WP_StartDT,
                    convert( char(22), WPEndDt, 120 ) as WPCloseDt,
                    convert( char(22), GetDate(), 120 ) as CurDt,
                    convert( char(22), SignInDt+0.2083, 120 ) as ResignInDt,
                    CDR.ANumber, CDR.CallerType
                    FROM OnSite INNER JOIN CDR ON CDR.RecordID = OnSite.SignInCDRID
                    WHERE SignInDt >= GetDate()-1 AND ( OnSite.Status='S' OR OnSite.Status='A' OR OnSite.Status='C' OR OnSite.Status = 'X' OR OnSite.Status = 'Z' OR OnSite.Status='G' OR OnSite.Status='M' OR OnSite.Status='K')
                    ORDER BY SignInDt desc");
    

    // CSV file path
    $csvFile = __DIR__ . "/tempfile/NMCIVR_ONSITE_OFFSITE_" . date("Ymd_Hi") . ".csv";
    $fp = fopen($csvFile, 'w');

    // Get column headers
    $headers = array();
    for ($i = 0; $i < $stmt->columnCount(); $i++) {
        $meta = $stmt->getColumnMeta($i);
        $headers[] = $meta['name'];
    }
    fputcsv($fp, $headers);

    // Write rows
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($fp, $row);
    }

    fclose($fp);
    echo "File Path: $csvFile\n";
    echo "CSV Exported: " . basename($csvFile)."\n";
} catch (PDOException $e) {
    echo "DB Error: " . $e->getMessage();
}
?>