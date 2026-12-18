
<?php
require_once 'header.php';
require_login();

$user_id = $_SESSION['user_id'];
$trip_id = $_GET['id'] ?? 0;

$trip = get_trip_for_user($pdo, $trip_id, $user_id);

if (!$trip) {
    die('Trip not found or access denied.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $trip_name = trim($_POST['trip_name']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $budget = $_POST['estimated_budget'];

    if ($trip_name === '' || $start_date === '' || $end_date === '' || $budget === '') {
        $error = 'Please fill in all fields.';
    } elseif ($end_date < $start_date) {
        $error = 'End date cannot be before start date.';
    } elseif (!is_numeric($budget) || $budget < 0) {
        $error = 'Please enter a valid budget.';
    } else {

        $stmt = $pdo->prepare("
            UPDATE trips
            SET trip_name = ?, start_date = ?,
                end_date = ?, estimated_budget = ?
            WHERE trip_id = ? AND created_by = ?
        ");

        $stmt->execute([
            $trip_name,
            $start_date,
            $end_date,
            $budget,
            $trip_id,
            $user_id
        ]);

        header('Location: trips.php');
        exit;
    }
}
?>

<h2>Edit Trip</h2>

<?php if ($error): ?>
    <p style="color:red;"><?= h($error) ?></p>
<?php endif; ?>

<form method="POST">

    <label>Trip Name:</label><br>
    <input type="text" name="trip_name"
           value="<?= h($trip['trip_name']) ?>" required><br><br>

    <label>Start Date:</label><br>
    <input type="date" name="start_date"
           value="<?= h($trip['start_date']) ?>" required><br><br>

    <label>End Date:</label><br>
    <input type="date" name="end_date"
           value="<?= h($trip['end_date']) ?>" required><br><br>

    <label>Estimated Budget:</label><br>
    <input type="number" name="estimated_budget"
           value="<?= h($trip['estimated_budget']) ?>"
           min="0" step="0.01" required><br><br>

    <button type="submit">Update Trip</button>

</form>

<br>
<a href="trips.php">Back to My Trips</a>

<?php require_once 'footer.php'; ?>
