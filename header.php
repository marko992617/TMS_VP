<?php
// header.php - session guard and navigation menu
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TransportApp</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .navbar { padding: 1rem; }
    .nav-link { font-weight: 500; color: #333; }
    .nav-link.active, .nav-link:hover { color: #0d6efd; }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-light shadow-sm">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="index.php">TransportApp</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
            aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php 
          $cur = basename($_SERVER['PHP_SELF']);
          $items = [
            'index.php'          => 'Dashboard',
            'add_tour.php'       => 'Dodaj turu',
            'tours.php'          => 'Pregled tura',
            'import_tura.php'   => 'Import tura',
            'bulk_update2.php'   => 'Bulk obrada',
            'send_tours.php'     => 'Slanje tura',
            'maintenance.php'    => 'Održavanje vozila',
            'import_calculation.php' => 'Uvoz obračuna',
            'report_finance.php' => 'Fin. izveštaj',
            'plate.php' => 'Plate vozača',
            'admin_driver_reports.php' => 'Tovarni listovi',
            'settings.php'       => 'Podešavanja'
          ];
          foreach($items as $file => $label):
        ?>
        <li class="nav-item">
          <a class="nav-link <?= $cur == $file ? 'active' : '' ?>" href="<?= $file ?>">
            <?= $label ?>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link text-danger" href="logout.php">Log out</a>
        </li>
      </ul>
    </div>
  </div>
</nav>
<div class="container mt-4">
