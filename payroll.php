<?php
// payroll.php – obračun plata sa izmenjivim dnevnica i višestrukim bonusima/odbitcima

require 'header.php';
require 'config.php';
require 'functions.php';
use Dompdf\Dompdf;

if (session_status() === PHP_SESSION_NONE) session_start();

// Handle save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_payroll'])) {
    $driverId = $_POST['driver'];
    $dateFrom = $_POST['date_from'];
    $dateTo   = $_POST['date_to'];

    // Update allowances per tour
    $totalKm = 0;
    $totalAllowance = 0;
    if (isset($_POST['allowance']) && is_array($_POST['allowance'])) {
        $upd = $pdo->prepare("UPDATE tours SET allowance = ? WHERE id = ?");
        foreach ($_POST['allowance'] as $tourId => $allow) {
            $upd->execute([$allow, $tourId]);
            $totalAllowance += floatval($allow);
        }
    }
    // Compute totalKm anew
    $stmtK = $pdo->prepare("SELECT SUM(km) FROM tours WHERE driver_id=? AND DATE(loading_time) BETWEEN ? AND ?");
    $stmtK->execute([$driverId,$dateFrom,$dateTo]);
    $totalKm = intval($stmtK->fetchColumn());

    // Insert payroll
    $ins = $pdo->prepare("INSERT INTO payrolls
        (driver_id,date_from,date_to,total_km,total_allowance,paid_amount)
        VALUES(?,?,?,?,?,?)");
    // paid_amount will be updated after items
    $ins->execute([$driverId, $dateFrom, $dateTo, $totalKm, $totalAllowance, 0]);
    $payrollId = $pdo->lastInsertId();

    // Insert bonus items
    if (!empty($_POST['bonus_reason']) && is_array($_POST['bonus_reason'])) {
        $it = $pdo->prepare("INSERT INTO payroll_items (payroll_id,type,reason,amount) VALUES (?,?,?,?)");
        foreach ($_POST['bonus_reason'] as $idx => $reason) {
            $amt = floatval($_POST['bonus_amount'][$idx] ?? 0);
            if ($reason !== '' && $amt) {
                $it->execute([$payrollId,'BONUS',$reason,$amt]);
                $totalAllowance += $amt;
            }
        }
    }
    // Insert deduction items
    if (!empty($_POST['deduction_reason']) && is_array($_POST['deduction_reason'])) {
        $it = $pdo->prepare("INSERT INTO payroll_items (payroll_id,type,reason,amount) VALUES (?,?,?,?)");
        foreach ($_POST['deduction_reason'] as $idx => $reason) {
            $amt = floatval($_POST['deduction_amount'][$idx] ?? 0);
            if ($reason !== '' && $amt) {
                $it->execute([$payrollId,'ODBITAK',$reason,$amt]);
                $totalAllowance -= $amt;
            }
        }
    }
    // Paid amount
    $paid = floatval($_POST['paid_amount'] ?? 0);
    // Update paid and final
    $updP = $pdo->prepare("UPDATE payrolls SET paid_amount = ? WHERE id = ?");
    $updP->execute([$paid, $payrollId]);

    // Redirect to view
    header("Location: payroll.php?view=$payrollId");
    exit;
}

// Fetch drivers
$drivers = $pdo->query("SELECT id,name FROM drivers ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Determine action: view or filter
$viewId = $_GET['view'] ?? null;
if ($viewId) {
    // View saved payroll
    $stmt = $pdo->prepare("SELECT p.*, d.name AS driver_name
        FROM payrolls p JOIN drivers d ON p.driver_id=d.id
        WHERE p.id = ?");
    $stmt->execute([$viewId]);
    $pay = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pay) {
        echo '<div class="alert alert-danger">Obračun ne postoji.</div>';
    } else {
        // Fetch tours
        $stmtT = $pdo->prepare("SELECT id, DATE(loading_time) AS date, delivery_type, km, allowance
            FROM tours
            WHERE driver_id=? AND DATE(loading_time) BETWEEN ? AND ?
            ORDER BY loading_time ASC");
        $stmtT->execute([$pay['driver_id'],$pay['date_from'],$pay['date_to']]);
        $tours = $stmtT->fetchAll(PDO::FETCH_ASSOC);
        // Fetch items
        $stmtI = $pdo->prepare("SELECT type,reason,amount FROM payroll_items WHERE payroll_id=?");
        $stmtI->execute([$viewId]);
        $items = $stmtI->fetchAll(PDO::FETCH_ASSOC);
        // Generate PDF or HTML view
        if (isset($_GET['export']) && $_GET['export']=='pdf') {
            $dompdf = new Dompdf();
            // build html...
            $dompdf->loadHtml('<p>PDF view</p>'); // omitted for brevity
            $dompdf->render(); $dompdf->stream("obracun_$viewId.pdf",['Attachment'=>false]); exit;
        } else {
            // HTML view code
            echo '<div class="container"><h3>Obračun za '.$pay['driver_name'].'</h3>';
            echo '<p>Period: '.$pay['date_from'].' - '.$pay['date_to'].'</p>';
            // Show table...
            echo '</div>';
        }
    }
    require 'footer.php';
    exit;
}

// Filter and editable payroll form
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo   = $_GET['date_to']   ?? date('Y-m-t');
$driverId = $_GET['driver'] ?? '';
?>
<div class="container">
  <h3>Obračun plata</h3>
  <form method="get" class="row g-3 mb-4">
    <div class="col-md-3">
      <label>Vozač</label>
      <select name="driver" class="form-select"><option></option>
        <?php foreach($drivers as $d): ?>
          <option value="<?= $d['id']?>" <?= $driverId==$d['id']?'selected':'' ?>><?=htmlspecialchars($d['name'])?></option>
        <?php endforeach;?>
      </select>
    </div>
    <div class="col-md-3"><label>Od</label><input type="date" name="date_from" class="form-control" value="<?=$dateFrom?>"></div>
    <div class="col-md-3"><label>Do</label><input type="date" name="date_to" class="form-control" value="<?=$dateTo?>"></div>
    <div class="col-md-3 align-self-end"><button class="btn btn-primary">Učitaj</button></div>
  </form>
<?php
if ($driverId) {
    // load tours
    $stmt = $pdo->prepare("SELECT id,DATE(loading_time) AS date,delivery_type,km,allowance FROM tours WHERE driver_id=? AND DATE(loading_time) BETWEEN ? AND ? ORDER BY loading_time");
    $stmt->execute([$driverId,$dateFrom,$dateTo]);
    $tours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo '<form method="post">';
    echo '<input type="hidden" name="driver" value="'.$driverId.'">';
    echo '<input type="hidden" name="date_from" value="'.$dateFrom.'">';
    echo '<input type="hidden" name="date_to" value="'.$dateTo.'">';
    echo '<table class="table"><thead><tr><th>Datum</th><th>Tip ture</th><th>Km</th><th>Dnevnica</th></tr></thead><tbody>';
    foreach($tours as $t){
       echo '<tr><td>'.$t['date'].'</td><td>'.$t['delivery_type'].'</td><td>'.$t['km'].'</td>';
       echo '<td><input type="number" step="0.01" name="allowance['.$t['id'].']" value="'.$t['allowance'].'" class="form-control"></td></tr>';
    }
    echo '</tbody></table>';
    echo '<button type="button" id="add_bonus" class="btn btn-secondary mb-2">Dodaj bonus</button> ';
    echo '<button type="button" id="add_deduction" class="btn btn-secondary mb-2">Dodaj odbitak</button>';
    echo '<div id="items"></div>';
    echo '<div class="mb-2"><label>Uplaćeno na račun</label><input name="paid_amount" type="number" step="0.01" class="form-control"></div>';
    echo '<button type="submit" name="save_payroll" class="btn btn-success">Sačuvaj obračun</button>';
    echo '</form>';
}
?>
</div>
<script>
// JS to add bonus/deduction items dynamically
document.getElementById('add_bonus').onclick = ()=>{
  let div=document.getElementById('items');
  div.insertAdjacentHTML('beforeend',
    '<div class="mb-2"><input name="bonus_reason[]" placeholder="Bonus - razlog" class="form-control">'+
    '<input name="bonus_amount[]" type="number" step="0.01" placeholder="Bonus - iznos" class="form-control mb-2"></div>');
};
document.getElementById('add_deduction').onclick = ()=>{
  let div=document.getElementById('items');
  div.insertAdjacentHTML('beforeend',
    '<div class="mb-2"><input name="deduction_reason[]" placeholder="Odbitak - razlog" class="form-control">'+
    '<input name="deduction_amount[]" type="number" step="0.01" placeholder="Odbitak - iznos" class="form-control mb-2"></div>');
};
</script>
<?php require 'footer.php'; ?>