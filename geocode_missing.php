<?php
// geocode_missing.php
require __DIR__ . '/db.php';

$COUNTRY = 'Serbia';
$RATE_DELAY_MS = 1200;
$USER_AGENT = 'DrivelineTMS/1.0 (contact: you@example.com)';

function geocode($q, $ua) {
    $url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' . urlencode($q);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => [ 'User-Agent: ' . $ua ],
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code!==200 || !$resp) return null;
    $arr = json_decode($resp, true);
    if (!is_array($arr) || empty($arr)) return null;
    return ['lat'=>(float)$arr[0]['lat'], 'lng'=>(float)$arr[0]['lon']];
}

$q = $pdo->query("SELECT id, sifra, naziv, adresa, grad FROM objekti WHERE lat IS NULL OR lng IS NULL ORDER BY id ASC LIMIT 2000");
$rows = $q->fetchAll();
$upd = $pdo->prepare("UPDATE objekti SET lat=:lat, lng=:lng WHERE id=:id");

$done=0; $ok=0; $fail=0;
foreach ($rows as $r) {
    $full = trim($r['adresa'] . ', ' . $r['grad'] . ', ' . $COUNTRY);
    if ($full===', , '.$COUNTRY) { $fail++; $done++; continue; }
    $g = geocode($full, $USER_AGENT);
    if ($g) { $upd->execute([':lat'=>$g['lat'], ':lng'=>$g['lng'], ':id'=>$r['id']]); $ok++; }
    else { $fail++; }
    $done++; usleep($RATE_DELAY_MS * 1000);
}

header('Content-Type: text/plain; charset=utf-8');
echo "Processed: $done; Updated: $ok; Failed: $fail\n";