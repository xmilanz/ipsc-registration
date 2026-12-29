<?php
require_once __DIR__ . '/session_init.php';
require_once __DIR__ . '/config/data.php';
require_once __DIR__ . '/db/dbconn.php';
require_admin();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="'.$table.'-shooters-practiscore.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$stmt = $conn->prepare("
		SELECT
	Alias,
	Cislo,
	Jmeno,
	Prijmeni,
	Mail,
	Squad,
	Divize,
	Faktor,
	Kategorie,
	Zaplaceno,
	Staff,
	Region
		 FROM $table 
		 WHERE Squad >= 0 
		 ORDER BY Cislo
	");
$stmt->execute();
$result = $stmt->get_result();
$csvData = "IPSC#,Shooter#,First Name,Last Name,Email,Squad,Division,PF,Class,Categories,Checkins,Team,Country\r\n";

while ($z = mysqli_fetch_array($result)) {
	switch ($z['Divize']) {
		case "PRD": $z['Divize'] = "Production"; break;
		case "PDO": $z['Divize'] = "Production Optics"; break;
		case "STD": $z['Divize'] = "Standard"; break;
		case "CLA": $z['Divize'] = "Classic"; break;
		case "REV": $z['Divize'] = "Revolver"; break;
		case "REV6": $z['Divize'] = "Revolver"; break;
		case "OPN": $z['Divize'] = "Open"; break;
		case "OPT": $z['Divize'] = "Optics (Standard Optics)"; break;
		case "PCC": $z['Divize'] = "Pistol Caliber Carbine"; break;
		case "PCCI": $z['Divize'] = "PCC Iron"; break;
		case "PCCO": $z['Divize'] = "PCC Optics"; break;
		case "MR": $z['Divize'] = "Mini Rifle"; break;
		case "MRO": $z['Divize'] = "Mini Rifle Open"; break;
		case "MRS": $z['Divize'] = "Mini Rifle Standard"; break;
		default: $z['Divize'] = "Production"; break;
	}
//	switch ($z['Kategorie']) {
//		case "SSenior": $z['Kategorie'] = "Super Senior"; break;
//		case "GSenior": $z['Kategorie'] = "Grand Senior"; break;
//		case "LSenior": $z['Kategorie'] = "Super Lady"; break;
//		case "SJunior": $z['Kategorie'] = "Super Junior"; break;
//	}

	switch ($z['Kategorie']) {
		case "REGULAR": $z['Kategorie'] = "Regular"; break;
		case "SENIOR": $z['Kategorie'] = "Senior"; break;
		case "JUNIOR": $z['Kategorie'] = "Junior"; break;
		case "LADY": $z['Kategorie'] = "Lady"; break;
	}

	switch (true) {
		case ($z['Zaplaceno'] == 'on' && $z['Staff'] == 'RO'): $z['Zaplaceno'] = "RO"; break;
		case ($z['Zaplaceno'] == 'on' && $z['Staff'] == 'POM'): $z['Zaplaceno'] = "Staff"; break;
		case ($z['Zaplaceno'] == 'on'): $z['Zaplaceno'] = "Paid"; break;
		default: $z['Zaplaceno'] = ""; break;
	}
 $csvData .= "{$z['Alias']},{$z['Cislo']},{$z['Jmeno']},{$z['Prijmeni']},{$z['Mail']},{$z['Squad']},{$z['Divize']},{$z['Faktor']},,{$z['Kategorie']},{$z['Zaplaceno']},,{$z['Region']}\r\n";
}

echo iconv("UTF-8", "UTF-8", $csvData);
?>