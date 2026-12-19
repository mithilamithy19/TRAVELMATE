<?php
ob_start();
require_once __DIR__ . '/header.php';
require_login();

$userId = (int)$_SESSION['user_id'];
$tripId = filter_input(INPUT_GET, 'trip_id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tripId = filter_input(INPUT_POST, 'trip_id', FILTER_VALIDATE_INT);
}
$trip = $tripId ? get_trip_for_user($pdo, $tripId, $userId) : null;
if (!$trip) {
    http_response_code(404);
    echo '<div class="alert alert-danger">Trip not found or you do not have access to it.</div>';
    require_once __DIR__ . '/footer.php';
    exit;
}

$divisions = ['Barishal','Chattogram','Dhaka','Khulna','Mymensingh','Rajshahi','Rangpur','Sylhet'];
$error = '';
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $destinationId = filter_input(INPUT_POST, 'destination_id', FILTER_VALIDATE_INT);
    if ($action === 'delete' && $destinationId) {
        $stmt = $pdo->prepare('DELETE FROM destinations WHERE destination_id = ? AND trip_id = ?');
        $stmt->execute([$destinationId, $tripId]);
        header('Location: destinations.php?trip_id=' . $tripId . '&deleted=1');
        exit;
    }
    if ($action === 'save') {
        $name = trim($_POST['destination_name'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $division = $_POST['division'] ?? '';
        if ($name === '' || mb_strlen($name) > 120) {
            $error = 'Destination name is required (maximum 120 characters).';
        } elseif ($district === '' || mb_strlen($district) > 100) {
            $error = 'District is required (maximum 100 characters).';
        } elseif (!in_array($division, $divisions, true)) {
            $error = 'Please select a valid division.';
        } else {
            if ($destinationId) {
                $stmt = $pdo->prepare('UPDATE destinations SET destination_name=?, district=?, division=? WHERE destination_id=? AND trip_id=?');
                $stmt->execute([$name, $district, $division, $destinationId, $tripId]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO destinations (trip_id, destination_name, district, division) VALUES (?, ?, ?, ?)');
                $stmt->execute([$tripId, $name, $district, $division]);
            }
            header('Location: destinations.php?trip_id=' . $tripId . '&saved=1');
            exit;
        }
        $editing = ['destination_id'=>$destinationId ?: '', 'destination_name'=>$name, 'district'=>$district, 'division'=>$division];
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM destinations WHERE destination_id=? AND trip_id=?');
    $stmt->execute([(int)$_GET['edit'], $tripId]);
    $editing = $stmt->fetch();
}
$stmt = $pdo->prepare('SELECT * FROM destinations WHERE trip_id=? ORDER BY destination_name');
$stmt->execute([$tripId]);
$destinations = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><h2 class="mb-1">Destination Management</h2><p class="text-muted mb-0"><?= h($trip['trip_name']) ?></p></div>
  <a class="btn btn-outline-secondary" href="trips.php">Back to Trips</a>
</div>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<?php if (isset($_GET['saved'])): ?><div class="alert alert-success">Destination saved.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Destination deleted. Related events are also removed.</div><?php endif; ?>
<div class="card mb-4"><div class="card-body">
<h5><?= $editing ? 'Edit destination' : 'Add a destination' ?></h5>
<form method="post" class="row g-3">
<input type="hidden" name="trip_id" value="<?= (int)$tripId ?>">
<input type="hidden" name="action" value="save">
<input type="hidden" name="destination_id" value="<?= h($editing['destination_id'] ?? '') ?>">
<div class="col-md-4"><label class="form-label">Destination name</label><input class="form-control" name="destination_name" maxlength="120" required value="<?= h($editing['destination_name'] ?? '') ?>"></div>
<div class="col-md-4"><label class="form-label">District</label><input class="form-control" name="district" maxlength="100" required value="<?= h($editing['district'] ?? '') ?>"></div>
<div class="col-md-4"><label class="form-label">Division</label><select class="form-select" name="division" required><option value="">Choose division</option>
<?php foreach ($divisions as $division): ?><option value="<?= h($division) ?>" <?= (($editing['division'] ?? '') === $division) ? 'selected' : '' ?>><?= h($division) ?></option><?php endforeach; ?>
</select></div>
<div class="col-12"><button class="btn btn-primary"><?= $editing ? 'Update destination' : 'Add destination' ?></button>
<?php if ($editing): ?><a class="btn btn-outline-secondary" href="destinations.php?trip_id=<?= (int)$tripId ?>">Cancel</a><?php endif; ?></div>
</form></div></div>
<h5>Saved destinations</h5>
<?php if (!$destinations): ?><p class="text-muted">No destinations have been added to this trip yet.</p><?php else: ?>
<div class="table-responsive"><table class="table table-striped align-middle"><thead><tr><th>Destination</th><th>District</th><th>Division</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($destinations as $destination): ?><tr><td><?= h($destination['destination_name']) ?></td><td><?= h($destination['district']) ?></td><td><?= h($destination['division']) ?></td><td>
<a class="btn btn-sm btn-outline-primary" href="destinations.php?trip_id=<?= (int)$tripId ?>&edit=<?= (int)$destination['destination_id'] ?>">Edit</a>
<form method="post" class="d-inline" onsubmit="return confirm('Delete this destination and its events?');"><input type="hidden" name="trip_id" value="<?= (int)$tripId ?>"><input type="hidden" name="destination_id" value="<?= (int)$destination['destination_id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger">Delete</button></form>
</td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<?php require_once __DIR__ . '/footer.php'; ?>
