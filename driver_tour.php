<?php
// driver_tour.php - driver input page fully functional

session_start();
if (empty($_SESSION['driver_id'])) {
    header('Location: drivers_login.php');
    exit;
}
require 'config.php';
require 'vendor/autoload.php';
use Dompdf\Dompdf;

$driverId = $_SESSION['driver_id'];
$tourId = intval($_GET['tour_id'] ?? 0);
$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Fetch tour details including vehicle
$stmtTour = $pdo->prepare("
    SELECT t.id, t.loading_time, t.loading_loc, t.unloading_loc, t.km, t.ors_id, t.delivery_type,
           v.plate AS vehicle_plate
    FROM tours t
    LEFT JOIN vehicles v ON t.vehicle_id=v.id
    WHERE t.id=? AND t.driver_id=?
");
$stmtTour->execute([$tourId, $driverId]);
$tour = $stmtTour->fetch(PDO::FETCH_ASSOC);

if (!$tour) {
    echo '<p class="alert alert-danger">Tura nije dostupna.</p>';
    exit;
}

// Check existing submission
$stmtSub = $pdo->prepare("SELECT * FROM driver_submissions WHERE tour_id=? AND driver_id=?");
$stmtSub->execute([$tourId, $driverId]);
$submission = $stmtSub->fetch(PDO::FETCH_ASSOC);

// Handle POST submission
if ($_SERVER['REQUEST_METHOD']==='POST' && !$submission) {
    $waybill = trim($_POST['waybill_number']);
    $start = intval($_POST['start_km']);
    $end = intval($_POST['end_km']);
    $note = trim($_POST['note']);
    $diff = max($end - $start, 0);

    // Save images
    $uploaded = [];
    if (!empty($_FILES['images']['tmp_name'])) {
        foreach ($_FILES['images']['tmp_name'] as $tmp) {
            if (is_uploaded_file($tmp)) {
                $dest = 'uploads/tour_'.$tourId.'_'.uniqid().'.jpg';
                move_uploaded_file($tmp, $dest);
                $uploaded[] = $dest;
            }
        }
    }
    $imagesJson = json_encode($uploaded);

    // Generate PDF of images
    $pdfPath = null;
    if (!empty($uploaded)) {
        $html = '<h2>Tura '.$tourId.' - Tovarni list</h2>';
        foreach ($uploaded as $img) {
            $data = base64_encode(file_get_contents($img));
            $ext = pathinfo($img, PATHINFO_EXTENSION);
            $html .= '<div><img src="data:image/'.$ext.';base64,'.$data.'" style="width:100%;margin-bottom:10px;"></div>';
        }
        $dompdf = new Dompdf();
        $dompdf->set_option('isRemoteEnabled', true);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4','portrait');
        $dompdf->render();
        $pdfPath = 'uploads/tour_'.$tourId.'_'.uniqid().'.pdf';
        file_put_contents($pdfPath, $dompdf->output());
    }

    // Update tour km
    $updateKm = $pdo->prepare("UPDATE tours SET km=? WHERE id=?");
    $updateKm->execute([$diff, $tourId]);

    // Insert submission
    $ins = $pdo->prepare("INSERT INTO driver_submissions
        (driver_id,tour_id,waybill_number,start_km,end_km,note,images_json,image_path,submitted_at)
        VALUES (?,?,?,?,?,?,?,?,NOW())");
    $ins->execute([$driverId,$tourId,$waybill,$start,$end,$note,$imagesJson,$pdfPath]);

    // Redirect back for preview
    header('Location: driver_tour.php?tour_id='.$tourId.'&date='.$selectedDate.'&submitted=1');
    exit;
}

// Display locked view if submitted
if ($submission) {
    $submittedNow = isset($_GET['submitted']);
    ?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pregled unosa ture <?=$tourId?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="p-3">
<div class="container">
  <?php if ($submittedNow): ?>
    <div class="alert alert-success">Podaci su uspešno sačuvani.</div>
  <?php endif; ?>
  <h4>Pregled ture <?=$tourId?></h4>
  <p><strong>Vozilo:</strong> <?=htmlspecialchars($tour['vehicle_plate'] ?? 'N/A')?></p>
  <ul class="list-group mb-3">
    <li class="list-group-item"><strong>Waybill:</strong> <?=htmlspecialchars($submission['waybill_number'])?></li>
    <li class="list-group-item"><strong>Start KM:</strong> <?=$submission['start_km']?></li>
    <li class="list-group-item"><strong>End KM:</strong> <?=$submission['end_km']?></li>
    <li class="list-group-item"><strong>Razlika:</strong> <?=($submission['end_km']-$submission['start_km'])?></li>
    <li class="list-group-item"><strong>Napomena:</strong> <?=htmlspecialchars($submission['note'])?></li>
  </ul>
  <?php
    $imgs = json_decode($submission['images_json'], true);
    if (!empty($imgs)):
  ?>
    <h5>Slike:</h5>
    <div class="d-flex flex-wrap mb-3">
      <?php foreach ($imgs as $img): ?>
        <img src="<?=htmlspecialchars($img)?>" class="img-thumbnail m-1" style="max-width:120px;">
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if (!empty($submission['image_path'])): ?>
    <p><a href="<?=htmlspecialchars($submission['image_path'])?>" class="btn btn-outline-primary" target="_blank">Pregled PDF</a></p>
  <?php endif; ?>
  <p><a href="driver_dashboard.php?date=<?=$selectedDate?>" class="btn btn-secondary">&larr; Nazad</a></p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
    <?php
    exit;
}

// Initial form view
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Unos ture <?=$tourId?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="p-3 d-flex flex-column min-vh-100">
<div class="container flex-grow-1">
  <h4>Unos ture <?=$tourId?></h4>
  <p><strong>Vozilo:</strong> <?=htmlspecialchars($tour['vehicle_plate'] ?? 'N/A')?></p>
  <form method="post" enctype="multipart/form-data" class="row g-3">
    <div class="col-12"><label class="form-label">Broj tovarnog lista</label><input type="text" name="waybill_number" class="form-control" required></div>
    <div class="col-6"><label class="form-label">Start KM</label><input type="number" name="start_km" id="start_km" class="form-control" required></div>
    <div class="col-6"><label class="form-label">End KM</label><input type="number" name="end_km" id="end_km" class="form-control" required></div>
    <div class="col-12">Razlika: <span id="diff">0</span> KM</div>
    <div class="col-12"><label class="form-label">Napomena</label><textarea name="note" class="form-control"></textarea></div>
    <div class="col-12">
      <button type="button" id="btnCamera" class="btn btn-outline-secondary w-100">📷 Fotografija</button>
      <input type="file" name="images[]" id="images" accept="image/*" capture="environment" multiple style="display:none;">
    </div>
    <div class="col-12 d-flex flex-wrap" id="preview"></div>
    <div class="col-12"><button type="submit" class="btn btn-primary w-100">Sačuvaj</button></div>
  </form>
</div>
<footer class="bg-light text-center py-2 mt-auto">
  <small>&copy; <?=date('Y')?> TransportAPP - Kreirao i implementirao - Copyright Marko Mladenović</small>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const startInput = document.getElementById('start_km');
const endInput = document.getElementById('end_km');
const diffEl = document.getElementById('diff');
[startInput, endInput].forEach(el=>el.addEventListener('input', ()=>{
  const s=parseInt(startInput.value)||0;
  const e=parseInt(endInput.value)||0;
  diffEl.textContent=Math.max(e-s,0);
}));
const imagesInput = document.getElementById('images');
const preview = document.getElementById('preview');
let filesArr = [];
document.getElementById('btnCamera').addEventListener('click', ()=> imagesInput.click());
imagesInput.addEventListener('change', ()=>{
  const newF=Array.from(imagesInput.files);
  newF.forEach(f=>{
    filesArr.push(f);
    const reader=new FileReader();
    reader.onload=e=>{
      const img=document.createElement('img');
      img.src=e.target.result;
      img.className='img-thumbnail m-1';
      img.style.maxWidth='120px';
      preview.appendChild(img);
    };
    reader.readAsDataURL(f);
  });
  const dt=new DataTransfer();
  filesArr.forEach(f=>dt.items.add(f));
  imagesInput.files=dt.files;
});
</script>
</body></html>
