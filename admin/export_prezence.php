<?php
require_once __DIR__ . '/session_init.php';
require_once __DIR__ . '/config/data.php';
require_once __DIR__ . '/db/dbconn.php';
require_admin();

require_once __DIR__ . '/libs/PhpSpreadsheet/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

// ================= DATA =================

$stmt = $conn->prepare("
    SELECT 
        Cislo,
        Alias,
        CASE WHEN Prijmeni LIKE '% %' THEN CONCAT(SUBSTRING_INDEX(Prijmeni, ' ', 1), ' ', Jmeno, ' ', SUBSTRING_INDEX(Prijmeni, ' ', -1)) ELSE CONCAT(Prijmeni, ' ', Jmeno) END AS PrijmeniJmeno,
        TRIM(CONCAT(ObcanskyPrukaz,' ',IF(ZbrojniOpravneni = 1, '(zo)', ''))) AS `Občanský průkaz`,
        CisloZbrane
    FROM $table
    WHERE Vyrazeno IS NULL
    ORDER BY PrijmeniJmeno
");
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$result_match = $conn->query("SELECT Zavod,Zavod_datum,Zavod_cas_main FROM $table_matches WHERE Zavod_id='$table' LIMIT 1");
$match_data = $result_match->fetch_array();

// ================= EXCEL =================

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// ---------- PAGE SETUP (TISK) ----------

$sheet->getPageSetup()
    ->setPaperSize(PageSetup::PAPERSIZE_A4)
    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
    ->setFitToWidth(null)
    ->setFitToHeight(null);
    

// okraje
$sheet->getPageMargins()
    ->setTop(0.5)
    ->setBottom(0.5)
    ->setLeft(0.5)
    ->setRight(0.5);

// opakování hlavičky (řádky 1)
$sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 1);

// řádek 1 – hlavička tabulky
$sheet->fromArray(
    ['Datum', 'Čas', 'Příjmení Jméno', '', 'Druh / ráže', 'Výrobní číslo', 'Podpis střelce', 'Podpis správce'],
    null,
    'A1'
);

// ruční zalomení
$sheet->setCellValue('D1', "Doklad totožnosti\n(OP, ŘP, EZP, pas)");
$sheet->getStyle('D1')->getAlignment()->setWrapText(true);

// auto-height
$sheet->getRowDimension(1)->setRowHeight(-1);

// ================= DATA =================

$row = 2;
foreach ($data as $line) {
    $sheet->fromArray(
        [
            $match_data['Zavod_datum'],
            $match_data['Zavod_cas_main'],
            $line['PrijmeniJmeno'],
            $line['Občanský průkaz'],
            '',
            $line['CisloZbrane'],
            '',
            ''
        ],
        null,
        "A$row"
    );
    $row++;
}

$highestRow = $sheet->getHighestRow();

// ================= STYLY =================

$headerStyle = [
    'font' => ['bold' => true, 'size' => 12],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical'   => Alignment::VERTICAL_TOP,
        'wrapText'   => true
    ],
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
    ],
//    'fill' => [
//        'fillType' => Fill::FILL_SOLID,
//        'startColor' => ['rgb' => 'DDDDDD']
//    ],
];

$bodyStyle = [
    'font' => ['size' => 13],
    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
    ],
];

// hlavička tabulky
$sheet->getStyle("A1:H1")->applyFromArray($headerStyle);
$sheet->getRowDimension(1)->setRowHeight(-1);

// tělo tabulky
$sheet->getStyle("A1:H$highestRow")->applyFromArray($bodyStyle);

// malé písmo datumu a času
$sheet->getStyle("A2:B$highestRow")->getFont()->setSize(11);
$sheet->getStyle("D1")->getFont()->setSize(11);

// tučné jméno
//$sheet->getStyle("C2:C$highestRow")->getFont()->setBold(true)->setSize(14);

// centrování
$sheet->getStyle("D2:H$highestRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// výšky řádků
for ($i = 2; $i <= $highestRow; $i++) {
    $sheet->getRowDimension($i)->setRowHeight(27);
}

// ================= ŠÍŘKY SLOUPCŮ =================

$sheet->getColumnDimension('A')->setWidth(12);   // datum
$sheet->getColumnDimension('B')->setWidth(12);  // čas
$sheet->getColumnDimension('C')->setWidth(20);  // příjmení, jméno
$sheet->getColumnDimension('D')->setWidth(20);  // doklad totožnosti
$sheet->getColumnDimension('E')->setWidth(15);  // druh / ráže zbraně
$sheet->getColumnDimension('F')->setWidth(15);  // výrobní číslo
$sheet->getColumnDimension('G')->setWidth(20);  // podpis střelce
$sheet->getColumnDimension('H')->setWidth(20);  // podpis správce


// ================= VÝSTUP =================

$filename = 'Podpisovy_arch_' . $table . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
ob_clean();
$writer->save('php://output');
exit;
