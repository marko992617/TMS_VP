<?php
// settings.php - settings for drivers including user/pass management
require 'header.php';
require 'config.php';
require 'functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Handle add/edit driver
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_driver'])) {
        $name = $_POST['name'] ?? '';
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        if ($name && $username && $password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO drivers (name, username, password_hash) VALUES (?, ?, ?)");
            $stmt->execute([$name, $username, $hash]);
            header('Location: settings.php?msg=added');
            exit;
        }
    } elseif (isset($_POST['edit_driver'])) {
        $id = intval($_POST['id']);
        $name = $_POST['name'] ?? '';
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        if ($id && $name && $username) {
            if ($password) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE drivers SET name=?, username=?, password_hash=? WHERE id=?");
                $stmt->execute([$name, $username, $hash, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE drivers SET name=?, username=? WHERE id=?");
                $stmt->execute([$name, $username, $id]);
            }
            header('Location: settings.php?msg=updated');
            exit;
        }
    } elseif (isset($_POST['delete_driver'])) {
        $id = intval($_POST['delete_id']);
        $pdo->prepare("DELETE FROM drivers WHERE id = ?")->execute([$id]);
        header('Location: settings.php?msg=deleted');
        exit;
    }
}

// Fetch drivers
$drivers = $pdo->query("SELECT id, name, username FROM drivers ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Flash messages
$msg = '';
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'added': $msg = 'Vozač dodat.'; break;
        case 'updated': $msg = 'Vozač ažuriran.'; break;
        case 'deleted': $msg = 'Vozač obrisan.'; break;
    }
}
?>

<div class="container">
  <h3>Upravljanje vozačima</h3>
  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <table class="table">
    <thead><tr><th>ID</th><th>Ime</th><th>Korisničko ime</th><th>Akcije</th></tr></thead>
    <tbody>
      <?php foreach ($drivers as $d): ?>
      <tr>
        <td><?= $d['id'] ?></td>
        <td><?= htmlspecialchars($d['name'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars($d['username'], ENT_QUOTES, 'UTF-8') ?></td>
        <td>
          <button class="btn btn-sm btn-primary" onclick="editDriver(<?= $d['id'] ?>,'<?= addslashes($d['name']) ?>','<?= addslashes($d['username']) ?>')">Izmeni</button>
          <form method="post" style="display:inline;" onsubmit="return confirm('Da li ste sigurni?');">
            <input type="hidden" name="delete_id" value="<?= $d['id'] ?>">
            <button type="submit" name="delete_driver" class="btn btn-sm btn-danger">Obriši</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <h4 id="form-title">Dodaj vozača</h4>
  <form method="post" id="driver-form">
    <input type="hidden" name="id" id="driver-id" value="">
    <div class="mb-3">
      <label class="form-label">Ime i prezime</label>
      <input type="text" name="name" id="driver-name" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Korisničko ime</label>
      <input type="text" name="username" id="driver-username" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Lozinka <?php echo '(ostaviti prazno za nepromenu)'; ?></label>
      <input type="password" name="password" id="driver-password" class="form-control" <?php echo 'required'; ?>>
    </div>
    <button type="submit" name="add_driver" id="add-btn" class="btn btn-success">Dodaj</button>
    <button type="submit" name="edit_driver" id="edit-btn" class="btn btn-primary" style="display:none;">Sačuvaj izmene</button>
    <button type="button" id="cancel-btn" class="btn btn-secondary" style="display:none;">Odustani</button>
  </form>
</div>

<script>
function editDriver(id, name, username) {
  document.getElementById('form-title').innerText = 'Izmeni vozača';
  document.getElementById('driver-id').value = id;
  document.getElementById('driver-name').value = name;
  document.getElementById('driver-username').value = username;
  document.getElementById('driver-password').removeAttribute('required');
  document.getElementById('add-btn').style.display = 'none';
  document.getElementById('edit-btn').style.display = 'inline-block';
  document.getElementById('cancel-btn').style.display = 'inline-block';
}

document.getElementById('cancel-btn').onclick = function() {
  document.getElementById('form-title').innerText = 'Dodaj vozača';
  document.getElementById('driver-id').value = '';
  document.getElementById('driver-name').value = '';
  document.getElementById('driver-username').value = '';
  document.getElementById('driver-password').value = '';
  document.getElementById('driver-password').setAttribute('required','required');
  document.getElementById('add-btn').style.display = 'inline-block';
  document.getElementById('edit-btn').style.display = 'none';
  this.style.display = 'none';
};
</script>

<?php require 'footer.php'; ?>