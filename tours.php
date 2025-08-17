<?php
require 'header.php';
require 'functions.php';

// Get selected date from query or default to today
$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Fetch all tours
$toursAll = getTours();

// Filter tours by selected date
$toursFiltered = array_filter($toursAll, function($t) use ($selectedDate) {
    // Assumes 'date' field is YYYY-MM-DD
    return ($t['date'] ?? '') === $selectedDate;
});

// Sort tours: date descending (not needed, single date) and time ascending
usort($toursFiltered, function($a, $b) {
    $timeA = $a['loading_time'] ?? '';
    $timeB = $b['loading_time'] ?? '';
    return strcmp($timeA, $timeB);
});

// Tours to display
$tours = $toursFiltered;
?>
<h3>Pregled Tura</h3>

<!-- Date filter form -->
<form method="get" class="row g-3 mb-4">
  <div class="col-auto">
    <label for="date" class="form-label">Datum tura</label>
    <input type="date" id="date" name="date" class="form-control" value="<?= htmlspecialchars($selectedDate) ?>">
  </div>
  <div class="col-auto align-self-end">
    <button type="submit" class="btn btn-primary">Prikaži</button>
  </div>
</form>

<table class="table table-striped">
  <thead>
    <tr>
      <th>ID</th>
      <th>Datum</th>
      <th>Vreme utovara</th>
      <th>Mesto utovara</th>
      <th>Istovar</th>
      <th>Tip isporuke</th>
      <th>Relacija</th>
      <th>Vozač</th>
      <th>Vozilo</th>
      <th>Akcije</th>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($tours)): ?>
      <tr><td colspan="10" class="text-center">Nema tura za izabrani datum.</td></tr>
    <?php else: ?>
      <?php foreach ($tours as $t): ?>
      <tr>
        <td><?= htmlspecialchars($t['id']) ?></td>
        <td><?= htmlspecialchars($t['date']) ?></td>
        <td><?= htmlspecialchars(date('H:i', strtotime($t['loading_time']))) ?></td>
        <td><?= htmlspecialchars($t['loading_loc']) ?></td>
        <td><?= nl2br(htmlspecialchars($t['unloading_loc'])) ?></td>
        <td><?= htmlspecialchars($t['delivery_type'] ?? '') ?></td>
        <td><?= htmlspecialchars($t['route'] ?? '') ?></td>
        <td><?= htmlspecialchars($t['driver'] ?? '<em>Nedefinisano</em>') ?></td>
        <td><?= htmlspecialchars($t['vehicle'] ?? '<em>Nedefinisano</em>') ?></td>
        <td>
          <a href="edit_tour.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-warning">Izmeni</a>
          <a href="delete_tour.php?id=<?= $t['id'] ?>" onclick="return confirm('Da li ste sigurni da želite da obrišete ovu turu?');" class="btn btn-sm btn-danger">Obriši</a>
          <a href="export_pdf.php?id=<?= $t['id'] ?>" target="_blank" class="btn btn-sm btn-primary">PDF</a>
        </td>
      </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </tbody>
</table>
<?php require 'footer.php'; ?>
