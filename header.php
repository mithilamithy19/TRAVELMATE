<?php
session_start();
require_once 'db.php';

function require_login() {
    if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
}
// Returns the trip only if this user is a member of it (access rule)
function get_trip_for_user($pdo, $trip_id, $user_id) {
    $sql = "SELECT t.* FROM trips t JOIN trip_members tm ON t.trip_id = tm.trip_id
            WHERE t.trip_id = ? AND tm.user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$trip_id, $user_id]);
    return $stmt->fetch();
}
function h($s) { return htmlspecialchars((string)$s); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TRAVELMATE</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand" href="trips.php">TRAVELMATE</a>
    <?php if (!empty($_SESSION['user_id'])): ?>
      <span class="text-white">Hi, <?= h($_SESSION['name']) ?>
        <a class="btn btn-sm btn-outline-light ms-2" href="logout.php">Logout</a></span>
    <?php endif; ?>
  </div>
</nav>
<div class="container pb-5">
