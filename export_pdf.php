<?php
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

require 'vendor/autoload.php';
use Dompdf\Dompdf;
require 'config.php';
require 'functions.php';

date_default_timezone_set('Europe/Belgrade');

if (empty($_GET['id'])) {
    die('Nije definisana tura za export.');
}
$id = intval($_GET['id']);
$tours = getTours(['id' => $id]);
$t = $tours[0] ?? null;
if (!$t) {
    die('Tura nije pronađena.');
}

$driverSafe = str_replace(' ', '_', $t['driver']);
$vehicleSafe = str_replace(' ', '_', $t['vehicle']);
$filename = "$driverSafe" . "_" . "$vehicleSafe.pdf";

$html = '<!DOCTYPE html><html lang="sr"><head><meta charset="UTF-8"><style>
body { font-family: DejaVu Sans, sans-serif; margin:20px; color:#333; }
.header { text-align:center; margin-bottom:10px; }
.header .company { font-size:16px; font-weight:bold; }
.header .address, .header .ids { font-size:12px; }
.title { text-align:center; font-size:18px; font-weight:bold; margin:15px 0; }
.card { border:1px solid #aaa; padding:15px; margin-bottom:20px; }
.card .table { width:100%; border-collapse:collapse; margin-bottom:0; }
.card .table td { padding:6px 8px; border-bottom:1px solid #ccc; }
.card .table tr:last-child td { border-bottom:none; }
.card .field { width:30%; font-weight:bold; }
.card .value { width:70%; }
.footer { position:absolute; bottom:20px; right:20px; font-size:10px; color:#666; }
</style></head><body>';

$html .= '<div class="header">
    <div class="company">VAŠ POTRČKO DOO BEOGRAD</div>
    <div class="address">Aleksandra Stamboliškog 6A</div>
    <div class="ids">PIB 107418055 | MB 20798513</div>
</div>';
$html .= '<div class="title">NALOG ZA UTOVAR</div>';
$html .= '<div class="card"><table class="table">';
$rows = [
    ['Šifra ture', $t['id']],
    ['ORS ID', $t['ors_id']],
    ['Vozač', $t['driver']],
    ['Vozilo', $t['vehicle']],
    ['Datum', $t['date']],
    ['Vreme utovara', $t['loading_time']],
    ['Mesto utovara', $t['loading_loc']],
    ['Istovar', $t['unloading_loc']],
    ['Tip isporuke', $t['delivery_type']],
    ['Relacija', $t['relation'] ?? ''],
    ['Napomena', $t['note'] ?? '']
];
foreach ($rows as $row) {
    $html .= '<tr><td class="field">'.htmlspecialchars($row[0]).'</td><td class="value">'.htmlspecialchars($row[1]).'</td></tr>';
}
$html .= '</table></div>';
$printDate = date('d.m.Y. H:i');
$html .= '<div class="footer">Datum štampe: ' . $printDate . '</div>';
$html .= '</body></html>';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4','portrait');
$dompdf->render();
$dompdf->stream($filename, ['Attachment' => false]);
exit;
?>