
<?php
require_once 'header.php';
require_login();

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
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO trips
                (trip_name, start_date, end_date, estimated_budget, created_by)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $trip_name,
                $start_date,
                $end_date,
                $budget,
                $_SESSION['user_id']
            ]);

            $trip_id = $pdo->lastInsertId();

            $stmt = $pdo->prepare("
                INSERT INTO trip_members (trip_id, user_id)
                VALUES (?, ?)
            ");

            $stmt->execute([$trip_id, $_SESSION['user_id']]);

            $pdo->commit();

            header('Location: trips.php');
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Unable to create trip. Please try again.';
        }
    }
}
?>

<h2>Create New Trip</h2>

<?php if ($error): ?>
    <p style="color:red;"><?= h($error) ?></p>
<?php endif; ?>

<form method="POST">

    <label>Trip Name:</label><br>
    <input type="text" name="trip_name" required><br><br>

    <label>Start Date:</label><br>
    <input type="date" name="start_date" required><br><br>

    <label>End Date:</label><br>
    <input type="date" name="end_date" required><br><br>

    <label>Estimated Budget:</label><br>
    <input type="number" name="estimated_budget" min="0" step="0.01" required><br><br>

    <button type="submit">Create Trip</button>

</form>

<br>
<a href="trips.php">Back to My Trips</a>

<?php require_once 'footer.php'; ?>
