<?php
/*
   MilanZ
 */
$result = $conn->query("ALTER TABLE $table 
                                   ADD COLUMN `Rocnik` tinyint(4) AFTER `Jmeno`,
                                   ADD COLUMN `ZodpovednaOsoba` varchar(155) AFTER `Rocnik`,
                                   ADD COLUMN `Trenink` TINYINT(1) DEFAULT 0 AFTER `ZodpovednaOsoba`,
                                   ADD COLUMN `Klub` varchar(255) AFTER `Region`;
                                   ");

/* aktualizace verze databaze */
$result = $conn->query("
    UPDATE $table_setting
    SET parValue='2.5'
    WHERE parName='dbver'
");

if (!$result) {
    die("MySQL error 2.5: " . $conn->error);
}
?>
