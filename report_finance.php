<?php
// report_finance.php - Finance report including fuel, depreciation, allowance, and net earnings corrected

require 'header.php';
require 'config.php';
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }

// Fetch date range filters
$date_from = $_GET['date_from'] ?? '';
$date_to   = $_GET['date_to']   ?? '';

// Fetch fuel price from settings
$stmtSetting = $pdo->prepare("SELECT `value` FROM settings WHERE `name` = ? LIMIT 1");
$stmtSetting->execute(['fuel_price']);
$rowSetting = $stmtSetting->fetch(PDO::FETCH_ASSOC);
$fuelPrice = $rowSetting['value'] ?? 0;

// Build query for tours, include allowance column
$params = [];
$sql = "SELECT t.id, t.loading_time,
               DATE(t.loading_time) AS date,
               TIME(t.loading_time) AS time,
               t.ors_id, t.delivery_type, t.turnover, t.km,
               t.allowance,
               d.name AS driver_name,
               v.plate AS vehicle_plate,
               v.fuel_consumption, v.depreciation_per_km
        FROM tours t
        LEFT JOIN drivers d ON t.driver_id=d.id
        LEFT JOIN vehicles v ON t.vehicle_id=v.id
        WHERE 1=1";
if ($date_from) {
    $sql .= " AND DATE(t.loading_time) >= ?";
    $params[] = $date_from;
}
if ($date_to) {
    $sql .= " AND DATE(t.loading_time) <= ?";
    $params[] = $date_to;
}
$sql .= " ORDER BY t.loading_time";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tours = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Totals
$totalKm         = 0;
$totalTurnover   = 0;
$totalFuel       = 0;
$totalAmort      = 0;
$totalAllowance  = 0;
$totalNet        = 0;
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Financial Report</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-3">
<div class="container">
  <h2>Financial Report</h2>
  <form method="get" class="row g-3 mb-4">
    <div class="col-auto"><label>Od datuma</label><input type="date" name="date_from" class="form-control" value="<?=htmlspecialchars($date_from)?>"></div>
    <div class="col-auto"><label>Do datuma</label><input type="date" name="date_to" class="form-control" value="<?=htmlspecialchars($date_to)?>"></div>
    <div class="col-auto align-self-end"><button type="submit" class="btn btn-primary">Filtriraj</button></div>
  </form>
  <?php if (empty($tours)): ?>
    <div class="alert alert-info">Nema podataka za odabrani period.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-striped table-bordered">
        <thead class="table-dark">
          <tr>
            <th>Datum</th><th>Vreme</th><th>Vozač</th><th>Vozilo</th>
            <th>ORS ID</th><th>Tip</th><th>KM</th>
            <th>Prihodi (RSD)</th><th>Dnevnica (RSD)</th>
            <th>Gorivo (RSD)</th><th>Amortizacija (RSD)</th><th>Netto (RSD)</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($tours as $t): 
            $km          = floatval($t['km']);
            $turnover    = floatval($t['turnover']);
            $allowance   = floatval($t['allowance']);
            $fuelCost    = round($km * (float)$t['fuel_consumption'] / 100 * $fuelPrice);
            $amortCost   = round($km * (float)$t['depreciation_per_km']);
            // Corrected net calculation: turnover - allowance - fuel - amortization
            $net         = $turnover - $allowance - $fuelCost - $amortCost;
            $totalKm         += $km;
            $totalTurnover   += $turnover;
            $totalAllowance  += $allowance;
            $totalFuel       += $fuelCost;
            $totalAmort      += $amortCost;
            $totalNet        += $net;
        ?>
          <tr>
            <td><?=htmlspecialchars($t['date'])?></td>
            <td><?=htmlspecialchars($t['time'])?></td>
            <td><?=htmlspecialchars($t['driver_name'])?></td>
            <td><?=htmlspecialchars($t['vehicle_plate'])?></td>
            <td><?=htmlspecialchars($t['ors_id'])?></td>
            <td><?=htmlspecialchars($t['delivery_type'])?></td>
            <td class="text-end"><?=number_format($km,0,',','.')?></td>
            <td class="text-end"><?=number_format($turnover,2,',','.')?></td>
            <td class="text-end"><?=number_format($allowance,2,',','.')?></td>
            <td class="text-end"><?=number_format($fuelCost,0,',','.')?></td>
            <td class="text-end"><?=number_format($amortCost,0,',','.')?></td>
            <td class="text-end"><?=number_format($net,2,',','.')?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot class="table-secondary">
          <tr>
            <th colspan="6" class="text-end">Ukupno:</th>
            <th class="text-end"><?=number_format($totalKm,0,',','.')?></th>
            <th class="text-end"><?=number_format($totalTurnover,2,',','.')?></th>
            <th class="text-end"><?=number_format($totalAllowance,2,',','.')?></th>
            <th class="text-end"><?=number_format($totalFuel,0,',','.')?></th>
            <th class="text-end"><?=number_format($totalAmort,0,',','.')?></th>
            <th class="text-end"><?=number_format($totalNet,2,',','.')?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php require 'footer.php'; ?>