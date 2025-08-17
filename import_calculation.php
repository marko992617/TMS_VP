<?php
// import_calculation.php - Uvoz kilometrage, prihoda, utovara i istovara sa čuvanjem mapiranja
session_start();
require 'header.php';
require 'config.php';
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

// proveri da li je korisnik prijavljen
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// odredi korak toka
$step = $_REQUEST['step'] ?? 'select_dates';

// učitaj sačuvano mapiranje iz settings
$savedMap = [];
$stmtMap = $pdo->prepare("SELECT `value` FROM settings WHERE `name` = 'import_mapping' LIMIT 1");
$stmtMap->execute();
if ($json = $stmtMap->fetchColumn()) {
    $savedMap = json_decode($json, true);
}

// funkcija za čitanje Excel fajla u niz
function readSpreadsheet($filePath) {
    $reader = IOFactory::createReaderForFile($filePath);
    $spreadsheet = $reader->load($filePath);
    $sheet = $spreadsheet->getActiveSheet();
    return array_slice($sheet->toArray(), 1); // preskoči header red
}

// Korak 1: upload fajla
if ($step === 'select_dates') {
    ?>
    <!DOCTYPE html>
    <html lang="sr">
    <head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Import obračuna ture</title>
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="p-3">
    <div class="container">
      <h4>Import obračuna ture</h4>
      <form method="post" enctype="multipart/form-data" class="row g-3">
        <input type="hidden" name="step" value="upload">
        <div class="col-md-4">
          <label class="form-label">Excel fajl (.xlsx)</label>
          <input type="file" name="file" class="form-control" accept=".xlsx" required>
        </div>
        <div class="col-12">
          <button class="btn btn-primary">Učitaj fajl</button>
        </div>
      </form>
    </div>
    </body>
    </html>
    <?php
    exit;
}

// Korak 2: čuvanje fajla
if ($step === 'upload') {
    if (!empty($_FILES['file']['tmp_name'])) {
        if (!is_dir('uploads')) mkdir('uploads', 0777, true);
        $path = 'uploads/import_calc_' . time() . '.xlsx';
        move_uploaded_file($_FILES['file']['tmp_name'], $path);
        $_SESSION['import_file'] = $path;
        header('Location: import_calculation.php?step=map_columns');
        exit;
    }
}

// Korak 3: mapiranje kolona
if ($step === 'map_columns') {
    $file = $_SESSION['import_file'] ?? '';
    $headers = [];
    if ($file && file_exists($file)) {
        $sheet = IOFactory::createReaderForFile($file)->load($file)->getActiveSheet();
        $headers = $sheet->rangeToArray('A1:Z1')[0];
    }
    ?>
    <!DOCTYPE html>
    <html lang="sr">
    <head><meta charset="UTF-8"><title>Mapiranje kolona</title>
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="p-3">
    <div class="container">
      <h4>Mapiranje kolona</h4>
      <form method="post" class="row g-3">
        <input type="hidden" name="step" value="preview">
        <?php foreach (['date'=>'Datum ture','km'=>'Kilometraža','turnover'=>'Prihod','loading'=>'Utovar','unloading'=>'Istovar'] as $field=>$label): ?>
          <div class="col-md-4">
            <label class="form-label"><?= $label ?></label>
            <select name="map[<?= $field ?>]" class="form-select" required>
              <option value="">– izaberite –</option>
              <?php foreach ($headers as $i=>$h): ?>
                <option value="<?= $i ?>" <?= isset($savedMap[$field]) && $savedMap[$field] == $i ? 'selected' : '' ?>>
                  <?= htmlspecialchars($h) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endforeach; ?>
        <div class="col-12 form-check">
          <input class="form-check-input" type="checkbox" name="save_map" id="save_map" <?= $savedMap ? 'checked' : '' ?>>
          <label class="form-check-label" for="save_map">Zapamti mapiranje</label>
        </div>
        <div class="col-12">
          <button class="btn btn-primary">Dalje</button>
        </div>
      </form>
    </div>
    </body>
    </html>
    <?php
    exit;
}

// Korak 4: preview i spajanje
if ($step === 'preview') {
    $map = $_POST['map'];
    // sačuvaj mapiranje ako je čekirano
    if (!empty($_POST['save_map'])) {
        $json = json_encode($map);
        $stmtUp = $pdo->prepare("INSERT INTO settings (`name`,`value`) VALUES ('import_mapping',?) ON DUPLICATE KEY UPDATE `value`=?");
        $stmtUp->execute([$json, $json]);
    }
    $_SESSION['import_map'] = $map;
    $rows = readSpreadsheet($_SESSION['import_file']);
    // grupisanje po datumu iz fajla
    $grouped = [];
    foreach ($rows as $r) {
        $dateExcel = date('Y-m-d', strtotime($r[$map['date']]));
        $grouped[$dateExcel][] = $r;
    }
    ?>
    <!DOCTYPE html>
    <html lang="sr">
    <head><meta charset="UTF-8"><title>Preview import</title>
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="p-3"><div class="container">
      <h4>Pregled i spajanje po danima</h4>
      <form method="post">
        <input type="hidden" name="step" value="import">
        <?php foreach ($grouped as $date=>$rows): ?>
          <h5 class="mt-4">Datum: <?= $date ?></h5>
          <div class="row mb-4">
            <div class="col-md-6">
              <strong>Sistemske ture</strong>
              <table class="table table-sm">
                <thead><tr><th>ID</th><th>Stara KM</th><th>Stari Prihod</th><th>Utovar</th><th>Istovar</th></tr></thead>
                <tbody>
                  <?php
                  $stmtTours = $pdo->prepare("SELECT id, km, turnover, loading_loc, unloading_loc FROM tours WHERE DATE(loading_time)=? ORDER BY loading_time");
                  $stmtTours->execute([$date]);
                  $sysTours = $stmtTours->fetchAll(PDO::FETCH_ASSOC);
                  foreach ($sysTours as $t): ?>
                    <tr>
                      <td><?= $t['id'] ?></td>
                      <td><?= htmlspecialchars($t['km']) ?></td>
                      <td><?= htmlspecialchars($t['turnover']) ?></td>
                      <td><?= htmlspecialchars($t['loading_loc']) ?></td>
                      <td><?= htmlspecialchars($t['unloading_loc']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div class="col-md-6">
              <strong>Excel redovi</strong>
              <table class="table table-sm">
                <thead><tr><th>Row</th><th>Datum</th><th>KM</th><th>Prihod</th><th>Utovar</th><th>Istovar</th><th>Spajanje</th></tr></thead>
                <tbody>
                  <?php foreach ($rows as $idx=>$r): ?>
                    <tr>
                      <td><?= $idx+2 ?></td>
                      <td><?= htmlspecialchars($r[$map['date']]) ?></td>
                      <td><?= htmlspecialchars($r[$map['km']]) ?></td>
                      <td><?= htmlspecialchars($r[$map['turnover']]) ?></td>
                      <td><?= htmlspecialchars($r[$map['loading']]) ?></td>
                      <td><?= htmlspecialchars($r[$map['unloading']]) ?></td>
                      <td>
                        <select name="match[<?= $date ?>][<?= $idx ?>]" class="form-select form-select-sm">
                          <option value="">– nijedna –</option>
                          <?php foreach ($sysTours as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= $t['id'] ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php endforeach; ?>
        <button class="btn btn-success">Uvezi i sačuvaj</button>
      </form>
    </div></body></html>
    <?php
    exit;
}

// Korak 5: import i update
if ($step === 'import') {
    $match = $_POST['match'];
    $map   = $_SESSION['import_map'];
    $rows  = readSpreadsheet($_SESSION['import_file']);
    foreach ($match as $date => $group) {
        foreach ($group as $idx => $tourId) {
            if (!$tourId) continue;
            $r = $rows[$idx];
            $km = intval($r[$map['km']]);
            $turn = floatval(str_replace(',', '.', $r[$map['turnover']]));
            $upd = $pdo->prepare("UPDATE tours SET km=?, turnover=?, loading_loc=?, unloading_loc=? WHERE id=?");
            $upd->execute([$km, $turn, $r[$map['loading']], $r[$map['unloading']], $tourId]);
        }
    }
    echo "<div class='alert alert-success p-3'>Import uspešno završen.</div>";
    exit;
}
?>