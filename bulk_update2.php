<?php
// bulk_update2.php - Bulk update tours with adjusted layout

require 'header.php';
require 'config.php';
require 'functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Fetch drivers and vehicles
$drivers = $pdo->query("SELECT id, name FROM drivers ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$vehicles = $pdo->query("SELECT id, plate, fuel_consumption, depreciation_per_km FROM vehicles ORDER BY plate")->fetchAll(PDO::FETCH_ASSOC);

// Fetch fuel price
$fuelPrice = 0;
$stmtSetting = $pdo->prepare("SELECT `value` FROM settings WHERE `name` = ? LIMIT 1");
$stmtSetting->execute(['fuel_price']);
$setting = $stmtSetting->fetch(PDO::FETCH_ASSOC);
if ($setting) $fuelPrice = floatval($setting['value']);

// Handle date filter
$date_from = $_POST['date_from'] ?? '';
$date_to   = $_POST['date_to']   ?? '';

// Fetch tours
$params = [];
$sql = "SELECT t.id, t.driver_id, t.vehicle_id, t.turnover, t.km,
               DATE(t.loading_time) AS date, TIME(t.loading_time) AS time,
               t.loading_loc, t.unloading_loc
        FROM tours t WHERE 1=1";
if ($date_from) { $sql .= " AND DATE(t.loading_time) >= ?"; $params[] = $date_from; }
if ($date_to)   { $sql .= " AND DATE(t.loading_time) <= ?"; $params[] = $date_to; }
$sql .= " ORDER BY t.loading_time";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tours = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare lookups
$fuelCons = []; $deprec = [];
foreach ($vehicles as $v) {
    $fuelCons[$v['id']] = floatval($v['fuel_consumption']);
    $deprec[$v['id']]   = floatval($v['depreciation_per_km']);
}

// Handle save
if (isset($_POST['save'])) {
    foreach ($_POST['tour_km'] as $id => $km_input) {
        $km = intval($km_input);
        $driver = intval($_POST['tour_driver'][$id]);
        $vehicle = intval($_POST['tour_vehicle'][$id]);
        $turnover = floatval(str_replace(',', '.', $_POST['tour_turnover'][$id]));
        $upd = $pdo->prepare("UPDATE tours SET km=?, driver_id=?, vehicle_id=?, turnover=? WHERE id=?");
        $upd->execute([$km, $driver, $vehicle, $turnover, $id]);
    }
    header("Location: bulk_update2.php?msg=saved");
    exit;
}
?>
<div class="container">
  <h3>Bulk uređivanje tura</h3>
  <form method="post">
    <div class="row mb-3">
      <div class="col"><label>Od datuma</label><input type="date" name="date_from" class="form-control" value="<?=htmlspecialchars($date_from)?>"></div>
      <div class="col"><label>Do datuma</label><input type="date" name="date_to" class="form-control" value="<?=htmlspecialchars($date_to)?>"></div>
      <div class="col align-self-end"><button type="submit" class="btn btn-primary">Prikaži ture</button></div>
    </div>
    <?php if ($tours): ?>
    <div class="table-responsive">
      <table class="table table-bordered">
        <thead>
          <tr>
            <th style="width:4%;">ID</th>
            <th style="width:8%;">Datum</th>
            <th style="width:8%;">Vreme</th>
            <th style="width:6%;">Utovar</th>
            <th style="width:6%;">Istovar</th>
            <th style="width:25%;">Vozač</th>
            <th style="width:20%;">Vozilo</th>
            <th style="width:8%;">KM</th>
            <th style="width:10%;">Iznos ture (RSD)</th>
            <th style="width:8%;">Gorivo</th>
            <th style="width:8%;">Amortizacija</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tours as $t): 
            $km = floatval($t['km']);
            $fuelCost = round($km * ($fuelCons[$t['vehicle_id']] ?? 0) / 100 * $fuelPrice);
            $amortCost = round($km * ($deprec[$t['vehicle_id']] ?? 0));
          ?>
          <tr>
            <td><?=$t['id']?></td>
            <td><?=htmlspecialchars($t['date'])?></td>
            <td><?=htmlspecialchars($t['time'])?></td>
            <td><?=htmlspecialchars($t['loading_loc'])?></td>
            <td><?=htmlspecialchars($t['unloading_loc'])?></td>
            <td>
              <select name="tour_driver[<?=$t['id']?>]" class="form-select form-select-sm">
                <?php foreach ($drivers as $d): ?>
                <option value="<?=$d['id']?>" <?=$d['id']==$t['driver_id']?'selected':''?>>
                  <?=htmlspecialchars($d['name'])?>
                </option>
                <?php endforeach; ?>
              </select>
            </td>
            <td>
              <select name="tour_vehicle[<?=$t['id']?>]" class="form-select form-select-sm">
                <?php foreach ($vehicles as $v): ?>
                <option value="<?=$v['id']?>" <?=$v['id']==$t['vehicle_id']?'selected':''?>>
                  <?=htmlspecialchars($v['plate'])?>
                </option>
                <?php endforeach; ?>
              </select>
            </td>
            <td><input type="number" name="tour_km[<?=$t['id']?>]" class="form-control form-control-sm text-end" value="<?=$t['km']?>"></td>
            <td><input type="text" name="tour_turnover[<?=$t['id']?>]" class="form-control form-control-sm text-end" value="<?=number_format($t['turnover'],2,',','.')?>"></td>
            <td class="text-end"><?=number_format($fuelCost,0,',','.')?></td>
            <td class="text-end"><?=number_format($amortCost,0,',','.')?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <button type="submit" name="save" class="btn btn-success">Sačuvaj sve</button>
    <?php endif; ?>
  </form>
</div>
<?php require 'footer.php'; ?>