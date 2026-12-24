<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/layout.php';

if (!empty($_SESSION['staff_id'])) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo      = get_pdo();
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Use prepared statement to fetch by username only, then verify hash
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE Username = ?");
    $stmt->execute([$username]);
    $staff = $stmt->fetch();

    if ($staff && password_verify($password, $staff['Password'])) {
        session_regenerate_id(true);
        $_SESSION['staff_id'] = $staff['Staff_id'];
        // Keep only what the pages need, never the password hash
        $_SESSION['staff']    = [
            'Staff_id' => $staff['Staff_id'],
            'Username' => $staff['Username'],
            'Role'     => $staff['Role'],
        ];
        redirect('index.php');
    } else {
        $error = 'Invalid username or password.';
    }
}

layout_head('Login');
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white fw-bold">Staff Login</div>
            <div class="card-body">
                <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
                <form method="POST" action="login.php">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required autofocus
                               value="<?= e($_POST['username'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Login</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
layout_foot();
