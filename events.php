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

$error = '';
$editing = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
    if ($action === 'delete' && $eventId) {
        $stmt = $pdo->prepare('DELETE FROM events WHERE event_id=? AND trip_id=?');
        $stmt->execute([$eventId, $tripId]);
        header('Location: events.php?trip_id=' . $tripId . '&deleted=1');
        exit;
    }
    if ($action === 'save') {
        $destinationId = filter_var($_POST['destination_id'] ?? '', FILTER_VALIDATE_INT);
        $activity = trim($_POST['activity'] ?? '');
        $eventDate = trim($_POST['event_date'] ?? '');
        $startTime = trim($_POST['start_time'] ?? '');
        $endTime = trim($_POST['end_time'] ?? '');
        $date = DateTime::createFromFormat('!Y-m-d', $eventDate);
        $validDate = $date && $date->format('Y-m-d') === $eventDate;
        $validStart = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $startTime);
        $validEnd = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $endTime);

        if (!$destinationId) {
            $error = 'Please choose a destination for this event.';
        } elseif ($activity === '' || mb_strlen($activity) > 150) {
            $error = 'Activity is required (maximum 150 characters).';
        } elseif (!$validDate || $eventDate < $trip['start_date'] || $eventDate > $trip['end_date']) {
            $error = 'Event date must be valid and fall within the trip dates (' . $trip['start_date'] . ' to ' . $trip['end_date'] . ').';
        } elseif (!$validStart || !$validEnd || $endTime <= $startTime) {
            $error = 'Enter valid times; the end time must be later than the start time.';
        } else {
            $check = $pdo->prepare('SELECT 1 FROM destinations WHERE destination_id=? AND trip_id=?');
            $check->execute([$destinationId, $tripId]);
            if (!$check->fetchColumn()) {
                $error = 'The selected destination does not belong to this trip.';
            } else {
                if ($eventId) {
                    $stmt = $pdo->prepare('UPDATE events SET destination_id=?, activity=?, event_date=?, start_time=?, end_time=? WHERE event_id=? AND trip_id=?');
                    $stmt->execute([$destinationId, $activity, $eventDate, $startTime, $endTime, $eventId, $tripId]);
                } else {
                    $stmt = $pdo->prepare('INSERT INTO events (trip_id, destination_id, activity, event_date, start_time, end_time) VALUES (?, ?, ?, ?, ?, ?)');
                    $stmt->execute([$tripId, $destinationId, $activity, $eventDate, $startTime, $endTime]);
                }
                header('Location: events.php?trip_id=' . $tripId . '&saved=1');
                exit;
            }
        }
        $editing = ['event_id'=>$eventId ?: '', 'destination_id'=>$destinationId ?: '', 'activity'=>$activity, 'event_date'=>$eventDate, 'start_time'=>$startTime, 'end_time'=>$endTime];
    }
}

$stmt = $pdo->prepare('SELECT destination_id, destination_name, district FROM destinations WHERE trip_id=? ORDER BY destination_name');
$stmt->execute([$tripId]);
$destinations = $stmt->fetchAll();

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM events WHERE event_id=? AND trip_id=?');
    $stmt->execute([(int)$_GET['edit'], $tripId]);
    $editing = $stmt->fetch();
}
$stmt = $pdo->prepare('SELECT e.*, d.destination_name FROM events e JOIN destinations d ON d.destination_id=e.destination_id AND d.trip_id=e.trip_id WHERE e.trip_id=? ORDER BY e.event_date, e.start_time');
$stmt->execute([$tripId]);
$events = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><h2 class="mb-1">Event Planning</h2><p class="text-muted mb-0"><?= h($trip['trip_name']) ?> · <?= h($trip['start_date']) ?> to <?= h($trip['end_date']) ?></p></div>
  <a class="btn btn-outline-secondary" href="trips.php">Back to Trips</a>
</div>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<?php if (isset($_GET['saved'])): ?><div class="alert alert-success">Event saved.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Event deleted.</div><?php endif; ?>
<?php if (!$destinations): ?><div class="alert alert-warning">Add a destination before planning an event. <a href="destinations.php?trip_id=<?= (int)$tripId ?>">Manage destinations</a></div><?php else: ?>
<div class="card mb-4"><div class="card-body"><h5><?= $editing ? 'Edit event' : 'Add an event' ?></h5>
<form method="post" class="row g-3">
<input type="hidden" name="trip_id" value="<?= (int)$tripId ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="event_id" value="<?= h($editing['event_id'] ?? '') ?>">
<div class="col-md-6"><label class="form-label">Activity</label><input class="form-control" name="activity" maxlength="150" required value="<?= h($editing['activity'] ?? '') ?>"></div>
<div class="col-md-6"><label class="form-label">Destination</label><select class="form-select" name="destination_id" required><option value="">Choose destination</option>
<?php foreach ($destinations as $destination): ?><option value="<?= (int)$destination['destination_id'] ?>" <?= ((string)($editing['destination_id'] ?? '') === (string)$destination['destination_id']) ? 'selected' : '' ?>><?= h($destination['destination_name'] . ' — ' . $destination['district']) ?></option><?php endforeach; ?>
</select></div>
<div class="col-md-4"><label class="form-label">Event date</label><input type="date" class="form-control" name="event_date" min="<?= h($trip['start_date']) ?>" max="<?= h($trip['end_date']) ?>" required value="<?= h($editing['event_date'] ?? '') ?>"></div>
<div class="col-md-4"><label class="form-label">Start time</label><input type="time" class="form-control" name="start_time" required value="<?= h(substr($editing['start_time'] ?? '',0,5)) ?>"></div>
<div class="col-md-4"><label class="form-label">End time</label><input type="time" class="form-control" name="end_time" required value="<?= h(substr($editing['end_time'] ?? '',0,5)) ?>"></div>
<div class="col-12"><button class="btn btn-success"><?= $editing ? 'Update event' : 'Add event' ?></button><?php if ($editing): ?> <a class="btn btn-outline-secondary" href="events.php?trip_id=<?= (int)$tripId ?>">Cancel</a><?php endif; ?></div>
</form></div></div><?php endif; ?>
<h5>Planned events</h5>
<?php if (!$events): ?><p class="text-muted">No events have been planned for this trip yet.</p><?php else: ?>
<div class="table-responsive"><table class="table table-striped align-middle"><thead><tr><th>Activity</th><th>Destination</th><th>Date</th><th>Time</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($events as $event): ?><tr><td><?= h($event['activity']) ?></td><td><?= h($event['destination_name']) ?></td><td><?= h($event['event_date']) ?></td><td><?= h(substr($event['start_time'],0,5)) ?>–<?= h(substr($event['end_time'],0,5)) ?></td><td>
<a class="btn btn-sm btn-outline-primary" href="events.php?trip_id=<?= (int)$tripId ?>&edit=<?= (int)$event['event_id'] ?>">Edit</a>
<form method="post" class="d-inline" onsubmit="return confirm('Delete this event?');"><input type="hidden" name="trip_id" value="<?= (int)$tripId ?>"><input type="hidden" name="event_id" value="<?= (int)$event['event_id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger">Delete</button></form>
</td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<?php require_once __DIR__ . '/footer.php'; ?>
