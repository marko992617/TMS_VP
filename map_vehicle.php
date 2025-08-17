<?php
// map_vehicle.php — dinamičko otkrivanje kolone vozila u tabeli 'tours'
require __DIR__ . '/db.php';

// Podesivo ime tabele koja sadrži ture (po potrebi promeni)
$TOURS_TABLE = 'tours';

// Kandidati za naziv kolone vozila (proveravamo redom)
$VEHICLE_COL_CANDIDATES = ['vozilo_id','vozilo','vehicle_id','vehicle','id_vozila','idvozila'];

// Opciona tabela sa vozilima (ako postoji)
$VEHICLE_TABLE = 'vozila'; // ako je nema, koristi DISTINCT iz $TOURS_TABLE

function tableExists(PDO $pdo, $table) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($table));
        return (bool)$stmt->fetchColumn();
    } catch (Exception $e) { return false; }
}
function columnExists(PDO $pdo, $table, $column) {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE " . $pdo->quote($column));
        return (bool)$stmt->fetchColumn();
    } catch (Exception $e) { return false; }
}
function detectVehicleColumn(PDO $pdo, $table, $cands) {
    foreach ($cands as $c) {
        if (columnExists($pdo, $table, $c)) return $c;
    }
    return null;
}

$vozila = [];
$vehicleCol = null;

// 1) Pokušaj iz 'vozila' ako tabela postoji
if (tableExists($pdo, $VEHICLE_TABLE)) {
    $q = $pdo->query("SELECT id, naziv FROM `{$VEHICLE_TABLE}` ORDER BY naziv");
    $vozila = $q->fetchAll();
} else {
    // 2) Fallback: DISTINCT iz 'tours' preko detekcije kolone
    $vehicleCol = detectVehicleColumn($pdo, $TOURS_TABLE, $VEHICLE_COL_CANDIDATES);
    if (!$vehicleCol) {
        http_response_code(500);
        echo "<pre>Greška: U tabeli '{$TOURS_TABLE}' nisam našao kolonu za vozilo. Proveri nazive: "
           . htmlspecialchars(implode(', ', $VEHICLE_COL_CANDIDATES), ENT_QUOTES, 'UTF-8')
           . "</pre>";
        exit;
    }
    $sql = "SELECT DISTINCT `{$vehicleCol}` AS id, CONCAT('Vozilo #', `{$vehicleCol}`) AS naziv
            FROM `{$TOURS_TABLE}`
            WHERE `{$vehicleCol}` IS NOT NULL AND `{$vehicleCol}`<>''
            ORDER BY `{$vehicleCol}`";
    $q = $pdo->query($sql);
    $vozila = $q->fetchAll();
}
?>
<!doctype html>
<html lang="sr">
<head>
  <meta charset="utf-8">
  <title>Mapa istovara po vozilu i datumu</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
  <style>
    html, body { height:100%; margin:0; font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial; }
    .layout { display:grid; grid-template-columns: 360px 1fr; height:100%; }
    .sidebar { padding:12px; border-right:1px solid #e5e7eb; overflow:auto; }
    .map { height:100%; }
    .muted{ color:#6b7280; font-size:12px; }
    .head { font-weight:600; margin:8px 0; }
    .list { list-style:none; margin:6px 0 16px; padding:0; }
    .list li{ padding:4px 0; border-bottom:1px dashed #e5e7eb; }
    label{ display:block; margin:6px 0 4px; }
    input, select, button{ padding:6px 8px; border-radius:6px; border:1px solid #d1d5db; }
    button{ cursor:pointer; }
    .box{ background:#f9fafb; border:1px solid #e5e7eb; padding:10px; border-radius:8px; margin-top:10px; }
    .nav { margin:8px 0; }
    .nav a{ margin-right:8px; }
  </style>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <h2>Mapa istovara po vozilu</h2>
    <div class="nav">
      <a href="index.html">Početna</a>
      <a href="map.php">Mapa po turi</a>
    </div>
    <div class="box">
      <label for="dt">Datum</label>
      <input type="date" id="dt" value="">
      <label for="veh">Vozilo</label>
      <select id="veh">
        <option value="">-- izaberi --</option>
        <?php foreach ($vozila as $v): ?>
          <option value="<?= htmlspecialchars((string)$v['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($v['naziv'] ?: ('Vozilo #'.$v['id']), ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
      </select>
      <div style="margin-top:8px;">
        <button id="btnShow">Prikaži na mapi</button>
      </div>
    </div>

    <div class="box">
      <div class="head">Sa koordinatama</div>
      <ul id="list" class="list"></ul>
      <div class="head">Bez koordinata</div>
      <div class="muted">Pokreni <a href="geocode_missing.php" target="_blank">geokodiranje</a> za objekte bez lat/lng.</div>
      <ul id="missing" class="list"></ul>
    </div>

    <div id="summary" class="muted">Izaberi datum i vozilo pa klikni “Prikaži”.</div>
  </aside>
  <main>
    <div id="map" class="map"></div>
  </main>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
  let map = L.map('map').setView([44.8125, 20.4612], 11);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19, attribution: '&copy; OpenStreetMap'
  }).addTo(map);
  let markersLayer = L.layerGroup().addTo(map);

  function escapeHtml(s){return (s??'').toString().replace(/[&<>"']/g, m=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));}
  function fmtPopup(m){
    const parts=[];
    parts.push('<strong>'+escapeHtml(m.title)+'</strong>');
    if (m.addr) parts.push('<div>'+escapeHtml(m.addr)+'</div>');
    if (m.sifra) parts.push('<div class="muted">Šifra: '+escapeHtml(m.sifra)+'</div>');
    return parts.join('');
  }

  document.getElementById('btnShow').addEventListener('click', async ()=>{
    const dt = document.getElementById('dt').value;
    const veh = document.getElementById('veh').value;
    if (!dt || !veh) { alert('Izaberi datum i vozilo.'); return; }
    const res = await fetch('get_vehicle_markers.php?date='+encodeURIComponent(dt)+'&vehicle_id='+encodeURIComponent(veh));
    const data = await res.json();
    if (!data.ok) { alert(data.error||'Greška'); return; }

    const list = document.getElementById('list'); list.innerHTML = '';
    const missing = document.getElementById('missing'); missing.innerHTML = '';

    markersLayer.clearLayers();
    let bounds = [];

    data.markers.forEach(m=>{
      const marker = L.marker([m.lat, m.lng]).bindPopup(fmtPopup(m));
      marker.addTo(markersLayer);
      bounds.push([m.lat, m.lng]);

      const li = document.createElement('li');
      li.textContent = (m.title || m.sifra) + (m.addr? (' — '+m.addr) : '');
      list.appendChild(li);
    });

    data.missing.forEach(m=>{
      const li = document.createElement('li');
      li.textContent = (m.title || m.sifra) + (m.addr? (' — '+m.addr) : '');
      missing.appendChild(li);
    });

    document.getElementById('summary').textContent =
      `Sa koordinatama: ${data.markers.length} | Bez koordinata: ${data.missing.length}`;

    if (bounds.length>0) {
      map.fitBounds(bounds, {padding:[30,30]});
    }
  });
</script>
</body>
</html>