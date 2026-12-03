<?php
require 'connect.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['account_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'manager') {
        header("Location: admin.php");
    } else {
        header("Location: player_home.php");
    }
    exit;
}

$error = '';
$success = '';
if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $success = "Account created successfully! Please sign in.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $safeEmail = str_replace("'", "''", $email);

    $sqlLogin = "SELECT A.* FROM ACCOUNT A WHERE A.email = N'$safeEmail'";
    $resultLogin = sqlsrv_query($conn, $sqlLogin);
    $user = null;
    if ($resultLogin) {
        $user = sqlsrv_fetch_array($resultLogin, SQLSRV_FETCH_ASSOC);
    }

    if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
        $_SESSION['account_id'] = (int)$user['ACCOUNT_ID'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = strtolower(trim($user['role']));

        if ($_SESSION['role'] === 'manager') {
            header("Location: admin.php");
        } else {
            header("Location: player_home.php");
        }
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}

$pageTitle = "Login";
include 'header.php';
?>

<main class="container py-5 flex-grow-1 d-flex align-items-center justify-content-center">
    <div class="form-card p-4 p-md-5 w-100" style="max-width: 420px;">
        <div class="text-center mb-4">
            <span class="badge bg-blue-soft rounded-pill px-3 py-2 mb-2">Welcome Back</span>
            <h1 class="h3 fw-bold mb-1">Login</h1>
            <p class="text-muted small mb-0">Sign in to your TARANETS account</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="alert alert-success py-2 small"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-4">
                <label class="form-label small fw-semibold">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 mb-3">Login</button>
            <div class="text-center small">
                <a href="register.php" class="text-decoration-none">No account yet? Register</a>
            </div>
        </form>
    </div>
</main>

<?php include 'footer.php'; ?>
