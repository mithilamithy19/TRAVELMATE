<?php
session_start();
require_once "config.php";

/*
  DEMO USER:
  This project assumes your registration/login feature stores the logged-in
  user's ID in $_SESSION['user_id'].
  Until that feature is connected, the page uses demo user ID 1.
  After integrating login, remove the next line.
*/
if (!isset($_SESSION["user_id"])) {
    $_SESSION["user_id"] = 1;
}
$userId = (int) $_SESSION["user_id"];

$allowedCategories = ["food", "transport", "shopping", "accommodation"];
$errors = [];
$success = "";

// Confirm that this user is a member of the selected trip.
function userCanAccessTrip(PDO $pdo, int $userId, int $tripId): bool {
    $stmt = $pdo->prepare(
        "SELECT 1 FROM trip_members WHERE user_id = ? AND trip_id = ? LIMIT 1"
    );
    $stmt->execute([$userId, $tripId]);
    return (bool) $stmt->fetchColumn();
}

// Handle adding an expense.
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "add") {
    $tripId = filter_input(INPUT_POST, "trip_id", FILTER_VALIDATE_INT);
    $category = trim($_POST["category"] ?? "");
    $amountRaw = trim($_POST["amount"] ?? "");
    $expenseDate = trim($_POST["expense_date"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if (!$tripId || !userCanAccessTrip($pdo, $userId, $tripId)) {
        $errors[] = "Please select a trip you belong to.";
    }
    if (!in_array($category, $allowedCategories, true)) {
        $errors[] = "Please choose a valid expense category.";
    }
    if (!is_numeric($amountRaw) || (float)$amountRaw <= 0) {
        $errors[] = "Amount must be greater than zero.";
    }
    $dateObj = DateTime::createFromFormat("Y-m-d", $expenseDate);
    if (!$dateObj || $dateObj->format("Y-m-d") !== $expenseDate) {
        $errors[] = "Please enter a valid expense date.";
    }
    if (strlen($description) > 255) {
        $errors[] = "Description must be 255 characters or fewer.";
    }

    if (!$errors) {
        // Amount is stored as BDT with two decimal places.
        $stmt = $pdo->prepare(
            "INSERT INTO expenses (trip_id, paid_by_user_id, category, amount, expense_date, description)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$tripId, $userId, $category, number_format((float)$amountRaw, 2, ".", ""), $expenseDate, $description]);
        header("Location: index.php?trip_id=" . $tripId . "&added=1");
        exit;
    }
}

// Handle deleting an expense. Only the person who paid can delete it.
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "delete") {
    $expenseId = filter_input(INPUT_POST, "expense_id", FILTER_VALIDATE_INT);
    $tripId = filter_input(INPUT_POST, "trip_id", FILTER_VALIDATE_INT);

    if ($expenseId && $tripId && userCanAccessTrip($pdo, $userId, $tripId)) {
        $stmt = $pdo->prepare(
            "DELETE FROM expenses WHERE expense_id = ? AND trip_id = ? AND paid_by_user_id = ?"
        );
        $stmt->execute([$expenseId, $tripId, $userId]);
        header("Location: index.php?trip_id=" . $tripId . "&deleted=1");
        exit;
    } else {
        $errors[] = "You cannot delete this expense.";
    }
}

// Get trips shared with the current user.
$stmt = $pdo->prepare(
    "SELECT t.trip_id, t.trip_name, t.estimated_budget
     FROM trips t
     INNER JOIN trip_members tm ON tm.trip_id = t.trip_id
     WHERE tm.user_id = ?
     ORDER BY t.trip_name"
);
$stmt->execute([$userId]);
$trips = $stmt->fetchAll();

$selectedTripId = filter_input(INPUT_GET, "trip_id", FILTER_VALIDATE_INT);
if (!$selectedTripId && count($trips) > 0) {
    $selectedTripId = (int)$trips[0]["trip_id"];
}

$selectedTrip = null;
$expenses = [];
$totalSpent = 0.0;
$categoryTotals = [];

if ($selectedTripId && userCanAccessTrip($pdo, $userId, $selectedTripId)) {
    foreach ($trips as $trip) {
        if ((int)$trip["trip_id"] === (int)$selectedTripId) {
            $selectedTrip = $trip;
            break;
        }
    }

    if ($selectedTrip) {
        $stmt = $pdo->prepare(
            "SELECT e.expense_id, e.paid_by_user_id, e.category, e.amount, e.expense_date, e.description,
                    u.name AS payer_name
             FROM expenses e
             INNER JOIN users u ON u.user_id = e.paid_by_user_id
             WHERE e.trip_id = ?
             ORDER BY e.expense_date DESC, e.expense_id DESC"
        );
        $stmt->execute([$selectedTripId]);
        $expenses = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE trip_id = ?");
        $stmt->execute([$selectedTripId]);
        $totalSpent = (float)$stmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT category, SUM(amount) AS category_total
             FROM expenses WHERE trip_id = ?
             GROUP BY category ORDER BY category"
        );
        $stmt->execute([$selectedTripId]);
        $categoryTotals = $stmt->fetchAll();
    }
}

$remainingBudget = $selectedTrip ? (float)$selectedTrip["estimated_budget"] - $totalSpent : 0;
if (isset($_GET["added"])) $success = "Expense added successfully.";
if (isset($_GET["deleted"])) $success = "Expense deleted successfully.";

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TravelMATE | Expense Tracking</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <div>
        <h1>TravelMATE</h1>
        <p>Expense Tracking</p>
    </div>
    <span class="currency">All amounts in BDT (৳)</span>
</header>

<main class="container">
    <?php if ($success): ?><div class="alert success"><?= h($success) ?></div><?php endif; ?>
    <?php foreach ($errors as $error): ?><div class="alert error"><?= h($error) ?></div><?php endforeach; ?>

    <?php if (count($trips) === 0): ?>
        <section class="panel">
            <h2>No trips available</h2>
            <p>Your user account is not linked to any trip yet. Add a trip membership in the database or connect your group's Trip Management feature.</p>
        </section>
    <?php else: ?>
        <section class="panel trip-picker">
            <form method="GET">
                <label for="trip_id">Select trip</label>
                <select name="trip_id" id="trip_id" onchange="this.form.submit()">
                    <?php foreach ($trips as $trip): ?>
                        <option value="<?= (int)$trip["trip_id"] ?>" <?= ((int)$selectedTripId === (int)$trip["trip_id"]) ? "selected" : "" ?>>
                            <?= h($trip["trip_name"]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </section>

        <?php if ($selectedTrip): ?>
            <section class="summary-grid">
                <article class="summary-card">
                    <span>Estimated budget</span>
                    <strong>৳<?= number_format((float)$selectedTrip["estimated_budget"], 2) ?></strong>
                </article>
                <article class="summary-card">
                    <span>Total spent</span>
                    <strong>৳<?= number_format($totalSpent, 2) ?></strong>
                </article>
                <article class="summary-card">
                    <span>Remaining budget</span>
                    <strong class="<?= $remainingBudget < 0 ? "negative" : "positive" ?>">
                        ৳<?= number_format($remainingBudget, 2) ?>
                    </strong>
                </article>
            </section>

            <section class="content-grid">
                <section class="panel">
                    <h2>Add an expense</h2>
                    <form method="POST" class="expense-form">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="trip_id" value="<?= (int)$selectedTripId ?>">

                        <label for="category">Category</label>
                        <select name="category" id="category" required>
                            <option value="">Choose category</option>
                            <?php foreach ($allowedCategories as $category): ?>
                                <option value="<?= h($category) ?>"><?= ucfirst(h($category)) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <label for="amount">Amount (BDT ৳)</label>
                        <input type="number" name="amount" id="amount" min="0.01" step="0.01" placeholder="e.g. 500" required>

                        <label for="expense_date">Expense date</label>
                        <input type="date" name="expense_date" id="expense_date" max="<?= date("Y-m-d") ?>" required>

                        <label for="description">Description</label>
                        <input type="text" name="description" id="description" maxlength="255" placeholder="e.g. Lunch at Cox's Bazar">

                        <button type="submit">Save expense</button>
                    </form>
                    <p class="hint">The logged-in user is automatically recorded as the person who paid.</p>
                </section>

                <section class="panel">
                    <h2>Spending by category</h2>
                    <?php if (!$categoryTotals): ?>
                        <p class="muted">No expenses recorded yet.</p>
                    <?php else: ?>
                        <?php foreach ($categoryTotals as $row): ?>
                            <div class="category-row">
                                <span><?= ucfirst(h($row["category"])) ?></span>
                                <strong>৳<?= number_format((float)$row["category_total"], 2) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            </section>

            <section class="panel">
                <h2>Expense history</h2>
                <?php if (!$expenses): ?>
                    <p class="muted">No expenses for this trip yet. Add the first one using the form above.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Date</th><th>Category</th><th>Description</th>
                                <th>Paid by</th><th>Amount</th><th>Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($expenses as $expense): ?>
                                <tr>
                                    <td><?= h($expense["expense_date"]) ?></td>
                                    <td><span class="badge"><?= ucfirst(h($expense["category"])) ?></span></td>
                                    <td><?= h($expense["description"] ?: "—") ?></td>
                                    <td><?= h($expense["payer_name"]) ?></td>
                                    <td>৳<?= number_format((float)$expense["amount"], 2) ?></td>
                                    <td>
                                        <?php if ((int)$expense["paid_by_user_id"] === $userId): ?>
                                            <form method="POST" onsubmit="return confirm('Delete this expense?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="expense_id" value="<?= (int)$expense["expense_id"] ?>">
                                                <input type="hidden" name="trip_id" value="<?= (int)$selectedTripId ?>">
                                                <button class="delete-btn" type="submit">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    <?php endif; ?>
    <footer>TravelMATE · Plan together, spend smarter.</footer>
</main>
</body>
</html>
