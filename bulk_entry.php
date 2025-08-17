<?php
require 'header.php';
require 'functions.php';

$drivers = getDrivers();
$vehicles = getVehicles();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['date'];
    $fuel_price = floatval($_POST['fuel_price']);
    $rows = $_POST['rows']; // array of rows

    foreach ($rows as $row) {
        $driver_id = intval($row['driver']);
        $vehicle_id = intval($row['vehicle']);
        $km = floatval($row['km']);

        // find vehicle defaults
        foreach ($vehicles as $v) {
            if ($v['id'] == $vehicle_id) {
                $consumption = floatval($v['fuel_consumption']);
                $depr = floatval($v['depreciation_per_km']);
                break;
            }
        }
        $fuel_cost = $km * $consumption * $fuel_price;
        $amort = $km * $depr;
        $allowance = calculateAllowance($driver_id);

        $data = [
            ':date'       => $date,
            ':driver'     => $driver_id,
            ':vehicle'    => $vehicle_id,
            ':km'         => $km,
            ':fuel'       => $fuel_cost,
            ':amort'      => $amort,
            ':allowance'  => $allowance,
            ':load_time'  => $date . ' 00:00:00',
            ':load_loc'   => '',
            ':unload_loc' => '',
            ':route'      => '',
            ':note'       => ''
        ];
        addTour($data);
    }
    header('Location: tours.php');
    exit;
}
?>
<h3>Bulk unos tura</h3>
<form method="POST" id="bulkForm">
  <div class="row mb-3">
    <div class="col-md-4">
      <label class="form-label">Datum</label>
      <input type="date" name="date" class="form-control" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">Cena goriva (RSD/l)</label>
      <input type="number" step="0.01" name="fuel_price" class="form-control" required>
    </div>
  </div>
  <table class="table" id="bulkTable">
    <thead>
      <tr>
        <th>Vozač</th>
        <th>Vozilo</th>
        <th>Kilometraža (km)</th>
        <th><button type="button" class="btn btn-sm btn-success" onclick="addRow()">+</button></th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>
          <select name="rows[0][driver]" class="form-select" required>
            <option value="">Izaberite vozača</option>
            <?php foreach($drivers as $d): ?>
              <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </td>
        <td>
          <select name="rows[0][vehicle]" class="form-select" required>
            <option value="">Izaberite vozilo</option>
            <?php foreach($vehicles as $v): ?>
              <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['plate']) ?></option>
            <?php endforeach; ?>
          </select>
        </td>
        <td><input type="number" step="0.01" name="rows[0][km]" class="form-control" required></td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="removeRow(this)">-</button></td>
      </tr>
    </tbody>
  </table>
  <button class="btn btn-primary">Sačuvaj sve</button>
</form>

<script>
let rowIndex = 1;
function addRow() {
  const tbody = document.querySelector('#bulkTable tbody');
  const newRow = document.createElement('tr');
  newRow.innerHTML = `
    <td>
      <select name="rows[\${rowIndex}][driver]" class="form-select" required>
        <option value="">Izaberite vozača</option>
        <?php foreach($drivers as $d): ?>
          <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </td>
    <td>
      <select name="rows[\${rowIndex}][vehicle]" class="form-select" required>
        <option value="">Izaberite vozilo</option>
        <?php foreach($vehicles as $v): ?>
          <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['plate']) ?></option>
        <?php endforeach; ?>
      </select>
    </td>
    <td><input type="number" step="0.01" name="rows[\${rowIndex}][km]" class="form-control" required></td>
    <td><button type="button" class="btn btn-sm btn-danger" onclick="removeRow(this)">-</button></td>
  `;
  tbody.appendChild(newRow);
  rowIndex++;
}
function removeRow(btn) {
  const row = btn.closest('tr');
  row.parentNode.removeChild(row);
}
</script>

<?php require 'footer.php'; ?>
