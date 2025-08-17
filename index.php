<?php
require 'header.php';
require 'functions.php';

$today = date('Y-m-d');
$tours = getTours(['from' => $today, 'to' => $today]);

// Aggregate by vehicle and driver
$byVehicle = [];
$byDriver = [];
$totalDistance = 0;
foreach($tours as $t) {
    $byVehicle[$t['vehicle']] = ($byVehicle[$t['vehicle']] ?? 0) + 1;
    $byDriver[$t['driver']] = ($byDriver[$t['driver']] ?? 0) + 1;
    $totalDistance += $t['km'];
}

?>
<h3>Dashboard - Dnevni pregled (<?php echo $today; ?>)</h3>

<div class="row mb-4">
  <div class="col-md-3">
    <div class="card text-center p-3">
      <h5>Ukupno tura danas</h5>
      <h2><?php echo count($tours); ?></h2>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card text-center p-3">
      <h5>Ukupna km danas</h5>
      <h2><?php echo number_format($totalDistance,2); ?></h2>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card text-center p-3">
      <h5>Vozila aktivna</h5>
      <h2><?php echo count($byVehicle); ?></h2>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card text-center p-3">
      <h5>Vozači aktivni</h5>
      <h2><?php echo count($byDriver); ?></h2>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-6">
    <h5>Ture po vozilima</h5>
    <table class="table table-sm">
      <thead><tr><th>Vozilo</th><th># Tura</th></tr></thead>
      <tbody>
      <?php foreach($byVehicle as $veh => $cnt): ?>
        <tr><td><?php echo htmlspecialchars($veh); ?></td><td><?php echo $cnt; ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="col-md-6">
    <h5>Ture po vozačima</h5>
    <table class="table table-sm">
      <thead><tr><th>Vozač</th><th># Tura</th></tr></thead>
      <tbody>
      <?php foreach($byDriver as $drv => $cnt): ?>
        <tr><td><?php echo htmlspecialchars($drv); ?></td><td><?php echo $cnt; ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<h5 class="mt-4">Statistika tura po vozilima</h5>
<canvas id="chartTours" height="100"></canvas>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('chartTours').getContext('2d');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: <?php echo json_encode(array_keys($byVehicle)); ?>,
    datasets: [{ label: 'Broj tura', data: <?php echo json_encode(array_values($byVehicle)); ?> }]
  },
  options: { responsive: true }
});
</script>

<?php require 'footer.php'; ?>