
<?php
require_once 'header.php';
require_login();

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT t.*
    FROM trips t
    JOIN trip_members tm ON t.trip_id = tm.trip_id
    WHERE tm.user_id = ?
    ORDER BY t.start_date DESC
");

$stmt->execute([$user_id]);
$trips = $stmt->fetchAll();
?>

<h2>My Trips</h2>

<a href="create_trip.php">+ Create New Trip</a>

<?php if (count($trips) > 0): ?>

    <?php foreach ($trips as $trip): ?>

        <div style="border:1px solid #ccc; padding:15px; margin:15px 0;">

            <h3><?= h($trip['trip_name']) ?></h3>

            <p>Start Date: <?= h($trip['start_date']) ?></p>

            <p>End Date: <?= h($trip['end_date']) ?></p>

            <p>Estimated Budget: <?= h($trip['estimated_budget']) ?></p>
            <p class="mt-3">
                <a class="btn btn-sm btn-outline-primary" href="destinations.php?trip_id=<?= (int)$trip['trip_id'] ?>">Manage Destinations</a>
                <a class="btn btn-sm btn-outline-success" href="events.php?trip_id=<?= (int)$trip['trip_id'] ?>">Plan Events</a>
            </p>
            <a href="edit_trip.php?id=<?= h($trip['trip_id']) ?>">Edit Trip</a>
            <a href="delete_trip.php?id=<?= h($trip['trip_id']) ?>"
   style="color:red; margin-left:10px;">
   Delete Trip
</a>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <p>You have not created any trips yet.</p>

<?php endif; ?>

<?php require_once 'footer.php'; ?>
