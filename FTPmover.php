<?php

require 'vendor/autoload.php';
use phpseclib3\Net\SFTP;
date_default_timezone_set("Asia/Kuala_Lumpur");
$config = require "C:/Users/Tabaroni/Documents/Maxis/config.php";


function writeLog($message) {
    $logFile = __DIR__ . "/ftp_log.txt"; // Local log file path
    $time = date("Y-m-d H:i:s");
    $logMessage = "[$time] $message" . PHP_EOL;

    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

function logToDatabase($log_dt, $total_record,$filename, $status, $push_dt,array $config) {
    
    try {
        $pdo = new PDO("sqlsrv:Server=" . $config['db']['host'] . ";Database=" . $config['db']['name'], $config['db']['user'], $config['db']['pass']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        //INSERT INTO TableName (Column1, Column2, Column3) VALUES (value1, value2, value3);
        // Insert log
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO [FTP_test].[dbo].[FTP_Log] (log_dt, total_record, csv_filename, status, PushFile_dt) VALUES (:log_dt, :record, :filename, :status, :final_dt)");
        $stmt->execute([
            ':log_dt'   => $log_dt,
            ':record' => $total_record,
            ':filename' => $filename,
            ':status' => $status,
            ':final_dt' => $push_dt
        ]);

        $stmt2 = $pdo->prepare("UPDATE [FTP_test].[dbo].[FTP_configs] set last_run = :dates where id = 1");
        $stmt2->execute([
            ':dates'   => date("Y-m-d H:i:s")
        ]);

        $pdo->commit();

    } catch (PDOException $e) {
        // Fallback: write to a local file if DB fails
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        file_put_contents(sys_get_temp_dir() . "/db_log_fallback.txt", date("Y-m-d H:i:s") . " DB ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
    }finally {
        if (isset($stmt)) $stmt = null;
        if (isset($stmt2)) $stmt2 = null;
        if (isset($pdo)) $pdo = null;
    }
}

function getCSV(array $config){

    
    try {

        $pdo = new PDO("sqlsrv:Server=" . $config['db']['host'] . ";Database=" . $config['db']['name'], $config['db']['user'], $config['db']['pass']);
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

        if (!$fp) {
            writeLog("General Error: Unable to open file, ".$csvFile."");
            throw new RuntimeException("Unable to open file: $csvFile");
        }

        /*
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
        
        */
        $rowCount = 0;
        $firstRow = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($firstRow) {
            fputcsv($fp, array_keys($firstRow));
            fputcsv($fp, $firstRow);
            $rowCount++;
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($fp, $row);
                $rowCount++;
            }
        }
        fclose($fp);
        writeLog("CSV Exported: ".$csvFile ."\n");
        return $csvFile;    
    }catch (PDOException $e) {
        writeLog( "DB Error: " . $e->getMessage());
        return false;
    }catch (Exception $e) {
        writeLog("General Error: " . $e->getMessage());
        return false;
    }finally {
        if (isset($stmt)) $stmt = null;
        if (isset($fp) && is_resource($fp)) fclose($fp);
    }
}

function getrows($filename) {
    $totalrow = 0;

    // Handle empty variable
    if (empty($filename)) {
        writeLog("Filename is empty.");
        return 0;
    }

    // Check if file exists and is not empty
    if (!file_exists($filename) || filesize($filename) === 0) {
        writeLog("File does not exist or is empty: $filename");
        return 0;
    }

    if (($handle = fopen($filename, "r")) !== false) {
        while (($row = fgetcsv($handle, 1000, ",")) !== false) {
            if (!empty($row) && is_array(reset($row))) {
                $totalrow = count($row); // number of columns in the row
            }
        }
        fclose($handle);
    } else {
        writeLog("Unable to open file: $filename");
    }

    return $totalrow;
}

function pushfiles($remote_file, $local_file, array $config) {

    $int = 0;

    // Connect using FTP
    $conn_id = @ftp_connect($config['ftp']['host']);
    if (!$conn_id) {
        writeLog("Could not connect to FTP server: " . $config['ftp']['host']);
        return $int; // stop here if no connection
    }

    // Login
    if (!@ftp_login($conn_id, $config['ftp']['user'], $config['ftp']['pass'])) {
        writeLog("FTP login failed for user: " . $config['ftp']['user']);
        ftp_close($conn_id);
        return $int;
    }

    // Passive mode often needed for FTPS
    ftp_pasv($conn_id, true);

    // Upload file
    if (!@ftp_put($conn_id, $remote_file, $local_file, FTP_BINARY)) {
        writeLog("Failed to push file: $local_file to $remote_file");
    } else {
        writeLog("Successfully uploaded $local_file to $remote_file");
        $int = 1;
    }

    ftp_close($conn_id);
    return $int;
}

function sftppushfile($remoteFile,$local_file, array $config){

    $int = 0;

    try {

        if (!file_exists($local_file)) {
            writeLog("Local file not found: $local_file");
            return $int;
        }

        // 1. Connect
        $sftp = new SFTP($config['sftp']['host'], $config['sftp']['port']);
        if (!$sftp->login($config['sftp']['user'], $config['sftp']['pass'])) {
            writeLog("Login failed for user " . $config['sftp']['user']);
            return $int;
        }

        // 2. Push (upload) file
        if (!$sftp->put($remoteFile, $local_file,SFTP::SOURCE_LOCAL_FILE)) {
            writeLog("Failed to upload $local_file to $remoteFile");
            return $int;
        } else {
            $int = 1;
            return $int;
        }
    } catch (Exception $e) {
        writeLog("Error: " . $e->getMessage());
        return 0;
    } finally{
        unset($sftp);
    }
}


// setup variables
$local_file = getCSV($config); 
$remote_file = basename($local_file);      
$log_dt=(string)date("Ymd_His");
$total_record = getrows($local_file);
$db_host = $config['db']['host'];
$db_name = $config['db']['name'];
$db_user = $config['db']['user'];
$db_pass = $config['db']['pass'];

//check time interval
try{
    $pdo = new PDO("sqlsrv:Server=$db_host;Database=$db_name", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Get interval and last run time from DB
    $stmt = $pdo->query("SELECT TOP 1 push_interval, last_run FROM FTP_configs ORDER BY last_run DESC");
    $setting = $stmt->fetch(PDO::FETCH_ASSOC);

    $interval = (int)$setting['push_interval']*60;   // interval in seconds
    //$dt = DateTime::createFromFormat("Ymd_His", $config['last_run']);
    $lastRun  = strtotime($setting['last_run']);
    $now      = time();
    writeLog("Calculating time of push interval.\n");
    // 2. Check if enough time has passed
    if (($now - $lastRun) < $interval) {
        // Skip this run
        writeLog("Skipping, interval not reached.\n");
        exit;
    }
}catch(PDOException $e) {
    file_put_contents("db_log_fallback.txt", date("Y-m-d H:i:s") . " DB ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
}finally{
    if (isset($stmt)) $stmt = null;
}

//[][][][][]_start_[][][][][]\\

writeLog("Pushing File Start");

//push file to server and get its success stauts
$status = sftppushfile($remote_file,$local_file, $config);

//get timestamp when file pushed to server
$pushed_dt = (string)date("Ymd_His");

//log the process into db
logToDatabase($log_dt, $total_record,$remote_file,$status,$pushed_dt,$config);
writeLog("Pushing File End");
?>