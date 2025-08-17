<?php
// maintenance.php - Vehicle maintenance records with edit, delete, reporting, and chart
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

require 'header.php';
require 'config.php';
require 'functions.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Dompdf\Dompdf;

// Handle delete intervention
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare('DELETE FROM maintenance WHERE id = ?')->execute([$id]);
    header('Location: maintenance.php'); exit;
}

// Handle edit initiation
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $stmt = $pdo->prepare('SELECT * FROM maintenance WHERE id = ?');
    $stmt->execute([$editId]);
    $editRecord = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle update intervention
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_maint'])) {
    $id = intval($_POST['id']);
    $vehicle_id = intval($_POST['vehicle_id']);
    $service_date = $_POST['service_date'];
    $mileage = intval($_POST['mileage']);
    $labor_cost = floatval(str_replace(',', '.', $_POST['labor_cost']));
    $parts_cost = floatval(str_replace(',', '.', $_POST['parts_cost']));
    $payment_method = $_POST['payment_method'];
    $pdo->prepare('UPDATE maintenance SET vehicle_id=?, service_date=?, mileage=?, labor_cost=?, parts_cost=?, payment_method=? WHERE id=?')
        ->execute([$vehicle_id, $service_date, $mileage, $labor_cost, $parts_cost, $payment_method, $id]);
    header('Location: maintenance.php'); exit;
}

// Handle new intervention
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_maint'])) {
    $vehicle_id = intval($_POST['vehicle_id']);
    $service_date = $_POST['service_date'];
    $mileage = intval($_POST['mileage']);
    $labor_cost = floatval(str_replace(',', '.', $_POST['labor_cost']));
    $parts_cost = floatval(str_replace(',', '.', $_POST['parts_cost']));
    $payment_method = $_POST['payment_method'];
    $pdo->prepare('INSERT INTO maintenance (vehicle_id, service_date, mileage, labor_cost, parts_cost, payment_method) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$vehicle_id, $service_date, $mileage, $labor_cost, $parts_cost, $payment_method]);
    header('Location: maintenance.php'); exit;
}

// Fetch vehicles
$vehicles = $pdo->query('SELECT id, plate FROM vehicles')->fetchAll(PDO::FETCH_ASSOC);

// Reporting filters
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';
$filterVehicle = $_GET['vehicle'] ?? 'all';

// Build query for report
$sql = 'SELECT m.*, v.plate FROM maintenance m JOIN vehicles v ON m.vehicle_id=v.id WHERE 1';
$params = [];
if ($from) { $sql .= ' AND service_date>=?'; $params[] = $from; }
if ($to)   { $sql .= ' AND service_date<=?'; $params[] = $to; }
if ($filterVehicle !== 'all') { $sql .= ' AND vehicle_id=?'; $params[] = intval($filterVehicle); }
$sql .= ' ORDER BY service_date DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Export to Excel
if (isset($_GET['export']) && $_GET['export']=='excel') {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray(['ID','Vozilo','Datum','Km','Radovi','Delovi','Plaćanje'], NULL, 'A1');
    $row = 2;
    foreach ($history as $h) {
        $sheet->fromArray([$h['id'],$h['plate'],$h['service_date'],$h['mileage'],$h['labor_cost'],$h['parts_cost'],$h['payment_method']], NULL, "A$row");
        $row++;
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="report.xlsx"');
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output'); exit;
}

// Export to PDF
if (isset($_GET['export']) && $_GET['export']=='pdf') {
    ob_start();
    require 'maintenance_print.php';
    $html = ob_get_clean();
    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4','portrait');
    $dompdf->render();
    $dompdf->stream('maintenance_report.pdf', ['Attachment'=>false]); exit;
}

?>
<div class="container">
  <h3>Održavanje vozila</h3>
  <!-- Filters -->
  <form method="GET" class="row g-3 mb-4">
    <div class="col-md-3"><input type="date" name="from" value="<?=htmlspecialchars($from)?>" class="form-control"></div>
    <div class="col-md-3"><input type="date" name="to"   value="<?=htmlspecialchars($to)?>"   class="form-control"></div>
    <div class="col-md-3">
      <select name="vehicle" class="form-select">
        <option value="all">Sva vozila</option>
        <?php foreach($vehicles as $v): ?>
        <option value="<?=$v['id']?>" <?=($filterVehicle==$v['id'])?'selected':''?>><?=htmlspecialchars($v['plate'])?></option>
        <?php endforeach;?>
      </select>
    </div>
    <div class="col-md-3 d-flex">
      <button class="btn btn-primary me-2" type="submit">Prikaži</button>
      <a href="?<?=http_build_query(array_merge($_GET,['export'=>'excel']))?>" class="btn btn-outline-success me-2">Excel</a>
      <a href="?<?=http_build_query(array_merge($_GET,['export'=>'pdf']))?>" class="btn btn-outline-danger">PDF</a>
    </div>
  </form>

  <!-- Add/Edit Form -->
  <div class="card mb-4">
    <div class="card-body">
      <h5 class="card-title"><?=isset($editRecord)?'Izmeni':'Dodaj'?> intervenciju</h5>
      <form method="POST" class="row g-3">
        <?php if(isset($editRecord)): ?>
        <input type="hidden" name="update_maint" value="1">
        <input type="hidden" name="id" value="<?=$editRecord['id']?>">
        <?php else: ?>
        <input type="hidden" name="add_maint" value="1">
        <?php endif; ?>
        <div class="col-md-3">
          <label class="form-label">Vozilo</label>
          <select name="vehicle_id" class="form-select">
            <?php foreach($vehicles as $v): ?>
            <option value="<?=$v['id']?>" <?=isset($editRecord)&&$editRecord['vehicle_id']==$v['id']?'selected':''?>><?=htmlspecialchars($v['plate'])?></option>
            <?php endforeach;?>
          </select>
        </div>
        <div class="col-md-2"><input name="service_date" type="date" class="form-control" value="<?=$editRecord['service_date']??''?>"></div>
        <div class="col-md-2"><input name="mileage" type="number" class="form-control" value="<?=$editRecord['mileage']??''?>"></div>
        <div class="col-md-2"><input name="labor_cost" type="text" class="form-control" placeholder="0.00" value="<?=$editRecord['labor_cost']??''?>"></div>
        <div class="col-md-2"><input name="parts_cost" type="text" class="form-control" placeholder="0.00" value="<?=$editRecord['parts_cost']??''?>"></div>
        <div class="col-md-2">
          <select name="payment_method" class="form-select">
            <?php foreach(['Virman','Keš'] as $m): ?>
            <option value="<?=$m?>" <?=isset($editRecord)&&$editRecord['payment_method']==$m?'selected':''?>><?=$m?></option>
            <?php endforeach;?>
          </select>
        </div>
        <div class="col-12">
          <button class="btn btn-<?=isset($editRecord)?'warning':'success'?>"><?=isset($editRecord)?'Sačuvaj':'Dodaj'?></button>
          <?php if(isset($editRecord)): ?><a href="maintenance.php" class="btn btn-secondary ms-2">Odustani</a><?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- History Table -->
  <table class="table table-striped mb-4">
    <thead><tr><th>Vozilo</th><th>Datum</th><th>Km</th><th>Radovi</th><th>Delovi</th><th>Plaćanje</th><th>Akcije</th></tr></thead>
    <tbody>
      <?php foreach($history as $h): ?>
      <tr>
        <td><?=htmlspecialchars($h['plate'])?></td>
        <td><?=htmlspecialchars($h['service_date'])?></td>
        <td><?=htmlspecialchars($h['mileage'])?></td>
        <td><?=number_format($h['labor_cost'],2,',','')?></td>
        <td><?=number_format($h['parts_cost'],2,',','')?></td>
        <td><?=htmlspecialchars($h['payment_method'])?></td>
        <td>
          <a href="?edit=<?=$h['id']?>" class="btn btn-sm btn-primary">Izmeni</a>
          <a href="?delete=<?=$h['id']?>" class="btn btn-sm btn-danger" onclick="return confirm('Obrisati?');">Obriši</a>
        </td>
      </tr>
      <?php endforeach;?>
    </tbody>
  </table>

  <!-- Chart Placeholder -->
  <h5>Ukupni troškovi održavanja po vozilu</h5>
  <canvas id="chartMaintenance" width="400" height="200"></canvas>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  const ctx = document.getElementById('chartMaintenance').getContext('2d');
  const data = {
    labels: <?=json_encode(array_column($vehicles,'plate'))?>,
    datasets: [{
      label: 'Ukupno (RSD)',
      data: <?=json_encode(array_map(function($v){ global $pdo; $stmt=$pdo->prepare('SELECT SUM(labor_cost+parts_cost) FROM maintenance WHERE vehicle_id=?'); $stmt->execute([$v['id']]); return floatval($stmt->fetchColumn()); }, $vehicles))?>,
      backgroundColor: 'rgba(54, 162, 235, 0.5)'
    }]
  };
  new Chart(ctx, { type: 'bar', data });
</script>

<?php require 'footer.php'; ?>
