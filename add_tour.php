<?php
require 'header.php';
require 'functions.php';

$drivers = getDrivers();
$vehicles = getVehicles();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        ':date'          => $_POST['date'],
        ':driver'        => $_POST['driver'] ?: null,
        ':vehicle'       => $_POST['vehicle'] ?: null,
        ':ors_id'        => $_POST['ors_id'] ?? null,
        ':delivery_type' => $_POST['delivery_type'] ?? null,
        ':km'            => $_POST['km'] ?: null,
        ':fuel'          => $_POST['fuel_cost'] ?: null,
        ':amort'         => calculateAmortization($_POST['vehicle'], $_POST['km'] ?? 0),
        ':allowance'     => calculateAllowance($_POST['driver']),
        ':load_time'     => $_POST['date'] . ' ' . $_POST['loading_time'],
        ':load_loc'      => $_POST['loading_loc'],
        ':unload_loc'    => $_POST['unloading_loc'],
        ':route'         => $_POST['route'] ?? '',
        ':note'          => $_POST['note'] ?? '',
    ];
    addTour($data);
    header('Location: tours.php');
    exit;
}
?>
<h3>Dodaj Novu Turu</h3>
<form method="POST" class="card p-4">
  <div class="mb-3">
    <label class="form-label">Datum ture</label>
    <input type="date" name="date" class="form-control" required>
  </div>
  <div class="mb-3">
    <label class="form-label">Vreme utovara</label>
    <input type="time" name="loading_time" class="form-control" required>
  </div>
  <div class="mb-3">
    <label class="form-label">Mesto utovara</label>
    <input type="text" name="loading_loc" class="form-control" required>
  </div>
  <div class="mb-3">
    <label class="form-label">Istovar</label>
    <textarea name="unloading_loc" class="form-control" rows="2" required></textarea>
  </div>
  <div class="mb-3">
    <label class="form-label">ORS ID</label>
    <input type="text" name="ors_id" class="form-control" placeholder="Opcionalno">
  </div>
  <div class="mb-3">
    <label class="form-label">Relacija</label>
    <input type="text" name="route" class="form-control" placeholder="Opcionalno">
  </div>
  <div class="mb-3">
    <label class="form-label">Vozač</label>
    <select name="driver" class="form-select">
      <option value="">— Nije dodeljeno —</option>
      <?php foreach ($drivers as $d): ?>
      <option value="<?= $d['id'] ?>"> <?= htmlspecialchars($d['name'], ENT_QUOTES, 'UTF-8') ?> </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="mb-3">
    <label class="form-label">Vozilo</label>
    <select name="vehicle" class="form-select">
      <option value="">— Nije dodeljeno —</option>
      <?php foreach ($vehicles as $v): ?>
      <option value="<?= $v['id'] ?>"> <?= htmlspecialchars($v['plate'], ENT_QUOTES, 'UTF-8') ?> </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="mb-3">
    <label class="form-label">Tip isporuke</label>
    <input type="text" name="delivery_type" class="form-control" placeholder="Opcionalno">
  </div>
  <div class="mb-3">
    <label class="form-label">Napomena</label>
    <textarea name="note" class="form-control" rows="2" placeholder="Opcionalno"></textarea>
  </div>
  <button class="btn btn-primary">Sačuvaj</button>
</form>
<?php require 'footer.php'; ?>
