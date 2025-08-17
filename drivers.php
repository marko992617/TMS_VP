<?php
session_start();
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
require 'functions.php';
$drivers = getDrivers();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Vozači</title>
<link href="assets/css/style.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body><div class="container mt-4">
  <h3>Vozači <a href="add_driver.php" class="btn btn-sm btn-success">Dodaj</a></h3>
  <table class="table"><thead><tr><th>ID</th><th>Ime</th></tr></thead><tbody>
    <?php foreach ($drivers as $d): ?>
      <tr><td><?= $d['id'] ?></td><td><?= $d['name'] ?></td></tr>
    <?php endforeach; ?>
  </tbody></table>
</div></body></html>