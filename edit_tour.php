<?php
require 'header.php';
require 'functions.php';

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM tours WHERE id = ?");
$stmt->execute([$id]);
$tour = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        ':date'       => $_POST['date'],
        ':driver'     => $_POST['driver'],
        ':vehicle'    => $_POST['vehicle'],
        ':km'         => $_POST['km'],
        ':fuel'       => $_POST['fuel_cost'],
        ':amort'      => calculateAmortization($_POST['vehicle'], $_POST['km']),
        ':allowance'  => calculateAllowance($_POST['driver']),
        ':load_time'  => $_POST['date'] . ' ' . $_POST['loading_time'],
        ':load_loc'   => $_POST['loading_loc'],
        ':unload_loc' => $_POST['unloading_loc'],
        ':route'      => $_POST['route'] ?? '',
        ':note'       => $_POST['note'] ?? '',
        ':id'         => $id
    ];
    $sql = "UPDATE tours SET date=:date, driver_id=:driver, vehicle_id=:vehicle, km=:km, fuel_cost=:fuel, amortization=:amort,
            allowance=:allowance, loading_time=:load_time, loading_loc=:load_loc, unloading_loc=:unload_loc, route=:route, note=:note
            WHERE id=:id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($data);
    header('Location: tours.php');
    exit;
}

$drivers = getDrivers();
$vehicles = getVehicles();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><title>Izmeni Turu</title>
  <link href="assets/css/style.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
  <h3>Izmeni Turu #<?= $tour['id'] ?></h3>
  <form method="POST" class="card p-4">
    <div class="mb-3">
      <label class="form-label">Datum ture</label>
      <input type="date" name="date" class="form-control" value="<?= $tour['date'] ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Vreme utovara</label>
      <input type="time" name="loading_time" class="form-control" value="<?= date('H:i', strtotime($tour['loading_time'])) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Mesto utovara</label>
      <input type="text" name="loading_loc" class="form-control" value="<?= $tour['loading_loc'] ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Istovar</label>
      <textarea name="unloading_loc" class="form-control" rows="2" required><?= $tour['unloading_loc'] ?></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Relacija (opciono)</label>
      <input type="text" name="route" class="form-control" value="<?= $tour['route'] ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Vozač</label>
      <select name="driver" class="form-select" required>
        <?php foreach ($drivers as $d): ?>
          <option value="<?= $d['id'] ?>" <?= $d['id']==$tour['driver_id']?'selected':'' ?>><?= $d['name'] ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Vozilo</label>
      <select name="vehicle" class="form-select" required>
        <?php foreach ($vehicles as $v): ?>
          <option value="<?= $v['id'] ?>" <?= $v['id']==$tour['vehicle_id']?'selected':'' ?>><?= $v['plate'] ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn-primary">Sačuvaj izmene</button>
  </form>
</div>
</body>
</html>
