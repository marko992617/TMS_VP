<?php
// admin_driver_reports.php - admin view of driver submissions with filters and ZIP export (fixed)

require 'header.php';
require 'config.php';
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }

// Date filters
$date_from = $_GET['date_from'] ?? '';
$date_to   = $_GET['date_to'] ?? '';

// Build query
$params = [];
$sql = "SELECT ds.*, d.name AS driver_name, t.ors_id, t.delivery_type, v.plate AS vehicle_plate
        FROM driver_submissions ds
        JOIN drivers d ON ds.driver_id=d.id
        JOIN tours t ON ds.tour_id=t.id
        LEFT JOIN vehicles v ON t.vehicle_id=v.id";
if ($date_from || $date_to) {
    $clauses = [];
    if ($date_from) {
        $clauses[] = "ds.submitted_at >= ?";
        $params[] = $date_from . ' 00:00:00';
    }
    if ($date_to) {
        $clauses[] = "ds.submitted_at <= ?";
        $params[] = $date_to . ' 23:59:59';
    }
    $sql .= " WHERE " . implode(" AND ", $clauses);
}
$sql .= " ORDER BY ds.submitted_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$subs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle ZIP export
if (isset($_GET['export_zip']) && $subs) {
    $zipFilename = 'tovarni_listovi_' . ($date_from ?: 'all') . '_' . ($date_to ?: 'all') . '.zip';
    $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('zip_') . '.zip';

    $zip = new ZipArchive();
    if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        foreach ($subs as $s) {
            $pdf = $s['image_path'];
            if ($pdf && is_file($pdf)) {
                $localName = "tour_{$s['tour_id']}_{$s['waybill_number']}.pdf";
                $zip->addFile($pdf, $localName);
            }
        }
        $zip->close();
        // Clean output buffer
        if (ob_get_length()) ob_end_clean();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($zipFilename) . '"');
        header('Content-Length: ' . filesize($tmpFile));
        readfile($tmpFile);
        unlink($tmpFile);
        exit;
    } else {
        echo "<div class='alert alert-danger'>Greška prilikom kreiranja ZIP fajla.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin - Driver Reports</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-3">
<div class="container">
  <h2>Pregled izveštaja vozača</h2>
  <form method="get" class="row g-3 align-items-end mb-4">
    <div class="col-auto">
      <label class="form-label">Od datuma</label>
      <input type="date" name="date_from" class="form-control" value="<?=htmlspecialchars($date_from)?>">
    </div>
    <div class="col-auto">
      <label class="form-label">Do datuma</label>
      <input type="date" name="date_to" class="form-control" value="<?=htmlspecialchars($date_to)?>">
    </div>
    <div class="col-auto">
      <button type="submit" class="btn btn-primary">Filtriraj</button>
      <button type="submit" name="export_zip" value="1" class="btn btn-success">Preuzmi ZIP</button>
    </div>
  </form>
  <?php if (empty($subs)): ?>
    <div class="alert alert-info">Nema izveštaja za odabrani period.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-striped table-bordered">
        <thead class="table-dark">
          <tr>
            <th>ID</th>
            <th>Vozač</th>
            <th>Tura</th>
            <th>ORS ID</th>
            <th>Tip</th>
            <th>Vozilo</th>
            <th>Podnet</th>
            <th>Waybill</th>
            <th>Start KM</th>
            <th>End KM</th>
            <th>Napomena</th>
            <th>PDF</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($subs as $s): ?>
          <tr>
            <td><?=$s['id']?></td>
            <td><?=htmlspecialchars($s['driver_name'])?></td>
            <td><?=$s['tour_id']?></td>
            <td><?=htmlspecialchars($s['ors_id'])?></td>
            <td><?=htmlspecialchars($s['delivery_type'])?></td>
            <td><?=htmlspecialchars($s['vehicle_plate'])?></td>
            <td><?=$s['submitted_at']?></td>
            <td><?=htmlspecialchars($s['waybill_number'] ?? '')?></td>
            <td><?=$s['start_km']?></td>
            <td><?=$s['end_km']?></td>
            <td><?=htmlspecialchars($s['note'])?></td>
            <td>
              <?php if ($s['image_path'] && is_file($s['image_path'])): ?>
                <a href="<?=htmlspecialchars($s['image_path'])?>" target="_blank" class="btn btn-sm btn-outline-primary">PDF</a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
