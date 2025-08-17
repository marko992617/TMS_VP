<?php
// get_vehicle_markers.php — dinamičko otkrivanje kolone vozila u tabeli 'tours'
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db.php';

$date = isset($_GET['date']) ? $_GET['date'] : null;
$vehicle_id = isset($_GET['vehicle_id']) ? $_GET['vehicle_id'] : null;
if (!$date || $vehicle_id===null || $vehicle_id==='') {
    echo json_encode(['ok'=>false, 'error'=>'Parametri date i vehicle_id su obavezni.']); exit;
}

$TOURS_TABLE = 'tours';
$VEHICLE_COL_CANDIDATES = ['vozilo_id','vozilo','vehicle_id','vehicle','id_vozila','idvozila'];
$DELIVERY_COL_CANDIDATES = ['delivery_points','istovar','istovari','mesta_istovara','odredisca','destinations'];

function columnExists(PDO $pdo, $table, $column) {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE " . $pdo->quote($column));
        return (bool)$stmt->fetchColumn();
    } catch (Exception $e) { return false; }
}
function detectColumn(PDO $pdo, $table, $cands) {
    foreach ($cands as $c) { if (columnExists($pdo, $table, $c)) return $c; }
    return null;
}

$vehicleCol = detectColumn($pdo, $TOURS_TABLE, $VEHICLE_COL_CANDIDATES);
if (!$vehicleCol) { echo json_encode(['ok'=>false, 'error'=>"Nisam našao kolonu vozila u '{$TOURS_TABLE}'."]); exit; }

$deliveryCol = detectColumn($pdo, $TOURS_TABLE, $DELIVERY_COL_CANDIDATES);
if (!$deliveryCol) { echo json_encode(['ok'=>false, 'error'=>"Nisam našao kolonu sa mestima istovara u '{$TOURS_TABLE}'."]); exit; }

// Učitavanje redova za datum i zadato vozilo
$sql = "SELECT `{$deliveryCol}` AS dp FROM `{$TOURS_TABLE}` WHERE `datum` = :d AND `{$vehicleCol}` = :v";
$stmt = $pdo->prepare($sql);
$stmt->execute([':d'=>$date, ':v'=>$vehicle_id]);
$rows = $stmt->fetchAll();

if (!$rows) { echo json_encode(['ok'=>true, 'markers'=>[], 'missing'=>[]]); exit; }

// Parsiranje tačaka
$raw_points = [];
foreach ($rows as $r) {
    $txt = (string)($r['dp'] ?? '');
    if ($txt==='') continue;
    $parts = preg_split('/[;,\n]+/', $txt);
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p!=='') $raw_points[] = $p;
    }
}
if (!$raw_points) { echo json_encode(['ok'=>true, 'markers'=>[], 'missing'=>[]]); exit; }

// Normalizacija šifre: skini "TMO", izvuci 6 cifara (3+3)
$codes = [];
$labelByDigits = [];
foreach ($raw_points as $p) {
    $orig = $p;
    $p = preg_replace('/^\s*TMO\s*/i', '', $p);
    $p = preg_replace('/\s+/', ' ', $p);
    if (preg_match('/(\d{3})\D*(\d{3})/', $p, $m)) {
        $digits = $m[1] . $m[2];
        $codes[] = $digits;
        if (!isset($labelByDigits[$digits])) $labelByDigits[$digits] = trim($orig);
    }
}
$codes = array_values(array_unique($codes));
if (!$codes) { echo json_encode(['ok'=>true, 'markers'=>[], 'missing'=>[]]); exit; }

// Učitavanje objekata prema kanonskoj sifri bez znakova
$placeholders = implode(',', array_fill(0, count($codes), '?'));
$sql2 = "SELECT id, sifra, naziv, adresa, grad, lat, lng,
                REPLACE(REPLACE(REPLACE(sifra,'-',''),' ',''), '/', '') AS canon
         FROM objekti
         WHERE REPLACE(REPLACE(REPLACE(sifra,'-',''),' ',''), '/', '') IN ($placeholders)";
$stmt2 = $pdo->prepare($sql2);
$stmt2->execute($codes);
$found = $stmt2->fetchAll();

$objByCanon = [];
foreach ($found as $f) {
    $canon = preg_replace('/[^0-9]/', '', $f['sifra']);
    $objByCanon[$canon] = $f;
}

$markers = []; $missing = [];
foreach ($codes as $digits) {
    if (isset($objByCanon[$digits])) {
        $o = $objByCanon[$digits];
        $title = $o['naziv'] ?: $o['sifra'];
        $addr = trim($o['adresa'] . ( $o['grad'] ? ', '.$o['grad'] : '' ));
        if ($o['lat']!==null && $o['lng']!==null) {
            $markers[] = [
                'title' => $title,
                'addr'  => $addr,
                'sifra' => $o['sifra'],
                'lat'   => (float)$o['lat'],
                'lng'   => (float)$o['lng'],
            ];
        } else {
            $missing[] = ['title'=>$title, 'addr'=>$addr, 'sifra'=>$o['sifra']];
        }
    } else {
        $lbl = $labelByDigits[$digits] ?? $digits;
        $missing[] = ['title'=>$lbl, 'addr'=>'', 'sifra'=>$lbl];
    }
}

echo json_encode(['ok'=>true, 'markers'=>$markers, 'missing'=>$missing], JSON_UNESCAPED_UNICODE);