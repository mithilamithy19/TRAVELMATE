
<?php
require_once 'header.php';
require_login();

$user_id = $_SESSION['user_id'];
$trip_id = $_GET['id'] ?? 0;

$trip = get_trip_for_user($pdo, $trip_id, $user_id);

if (!$trip) {
    die('Trip not found or access denied.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $stmt = $pdo->prepare("
        DELETE FROM trips
        WHERE trip_id = ? AND created_by = ?
    ");

    $stmt->execute([$trip_id, $user_id]);

    header('Location: trips.php');
    exit;
}
?>

<h2>Delete Trip</h2>

<p>Are you sure you want to delete
<strong><?= h($trip['trip_name']) ?></strong>?
</p>

<form method="POST">
    <button type="submit"
            onclick="return confirm('Are you sure you want to delete this trip?')">
        Yes, Delete Trip
    </button>
</form>

<br>
<a href="trips.php">Cancel</a>

<?php require_once 'footer.php'; ?>
