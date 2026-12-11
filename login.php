<?php
require 'header.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([trim($_POST['email'] ?? '')]);
    $u = $stmt->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        $_SESSION['user_id'] = $u['user_id'];
        $_SESSION['name']    = $u['name'];
        header('Location: trips.php');
        exit;
    }
    $error = 'Wrong email or password.';
}
?>
<div class="row justify-content-center"><div class="col-md-5">
  <div class="card"><div class="card-body">
    <h4 class="mb-3">Login</h4>
    <?php if (isset($_GET['registered'])): ?><div class="alert alert-success">Account created. Please login.</div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
    <form method="post">
      <div class="mb-2"><label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" required></div>
      <div class="mb-3"><label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required></div>
      <button class="btn btn-primary w-100">Login</button>
    </form>
    <p class="mt-3 mb-0">New here? <a href="register.php">Register</a></p>
  </div></div>
</div></div>
<?php require 'footer.php'; ?>
