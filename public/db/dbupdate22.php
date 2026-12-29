<?php
/*
  MilanZ
  evidence obcanskeho prukazu (viz legislativa 2026)
*/

$check = $conn->query("
    SELECT 1
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = '$table_matches'
    AND COLUMN_NAME = 'Zavod_obcansky_prukaz'
");

if ($check->num_rows == 0) {

    $result = $conn->query("
        ALTER TABLE `$table_matches`
        ADD COLUMN `Zavod_obcansky_prukaz` TINYINT(1) DEFAULT 1
        AFTER `Zavod_zbrojni_prukaz`
    ");

    if (!$result) {
        die("MySQL error: " . $conn->error);
    }
}
/* aktualizace verze databaze */
$result = $conn->query("
    UPDATE $table_setting
    SET parValue='2.2'
    WHERE parName='dbver'
");

if (!$result) {
    die("MySQL error 2.2: " . $conn->error);
}
?>
