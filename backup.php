<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit();
}

include 'config/config.php';

// Set headers to download SQL file
$filename = 'db_laudry_backup_' . date('Y-m-d_H-i-s') . '.sql';
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = "-- SQL Dump Backup\n";
$out .= "-- Created: " . date('Y-m-d H:i:s') . "\n";
$out .= "-- Database: `db_laudry`\n\n";

$out .= "SET FOREIGN_KEY_CHECKS=0;\n";
$out .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
$out .= "START TRANSACTION;\n\n";

// Get list of tables
$tables = [];
$res = mysqli_query($conn, "SHOW TABLES");
if ($res) {
    while ($row = mysqli_fetch_row($res)) {
        $tables[] = $row[0];
    }
}

foreach ($tables as $table) {
    $out .= "-- --------------------------------------------------------\n";
    $out .= "-- Struktur tabel untuk `$table`\n";
    $out .= "-- --------------------------------------------------------\n\n";
    $out .= "DROP TABLE IF EXISTS `$table`;\n";
    
    $create_res = mysqli_query($conn, "SHOW CREATE TABLE `$table`");
    if ($create_res) {
        $create_row = mysqli_fetch_row($create_res);
        $out .= $create_row[1] . ";\n\n";
    }
    
    $out .= "-- Data untuk tabel `$table`\n\n";
    $data_res = mysqli_query($conn, "SELECT * FROM `$table`");
    if ($data_res) {
        $num_fields = mysqli_num_fields($data_res);
        while ($row = mysqli_fetch_row($data_res)) {
            $out .= "INSERT INTO `$table` VALUES(";
            for ($i = 0; $i < $num_fields; $i++) {
                if (isset($row[$i])) {
                    $val = mysqli_real_escape_string($conn, $row[$i]);
                    $out .= '"' . $val . '"';
                } else {
                    $out .= 'NULL';
                }
                if ($i < ($num_fields - 1)) {
                    $out .= ',';
                }
            }
            $out .= ");\n";
        }
    }
    $out .= "\n\n";
}

$out .= "SET FOREIGN_KEY_CHECKS=1;\n";
$out .= "COMMIT;\n";

echo $out;
exit();
?>
