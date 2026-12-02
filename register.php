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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = 'player';
    if (isset($_POST['role']) && $_POST['role'] === 'manager') {
        $role = 'manager';
    }
    $skillLevel = null;
    if ($role === 'player') {
        $skillLevel = 'Newbie';
        if (isset($_POST['skill_level']) && trim($_POST['skill_level']) !== '') {
            $skillLevel = trim($_POST['skill_level']);
        }
    }

    $SQL_CHECK = "SELECT A.ACCOUNT_ID FROM ACCOUNT A WHERE A.email = ? OR A.username = ?";
    $stmtCheck = sqlsrv_query($conn, $SQL_CHECK, [$email, $username]);
    $exists = null;
    if ($stmtCheck) {
        $exists = sqlsrv_fetch_array($stmtCheck, SQLSRV_FETCH_ASSOC);
    }

    if ($exists) {
        $error = "That email or username is already registered.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $SQL_REG = "INSERT INTO ACCOUNT (email, password, username, role) OUTPUT INSERTED.ACCOUNT_ID VALUES (?, ?, ?, ?)";
        $stmtReg = sqlsrv_query($conn, $SQL_REG, [$email, $hash, $username, $role]);
        if ($stmtReg && $row = sqlsrv_fetch_array($stmtReg, SQLSRV_FETCH_ASSOC)) {
            $newId = (int)$row['ACCOUNT_ID'];
            $SQL_PROF = "INSERT INTO PROFILE (ACCOUNT_ID, first_name, last_name, skill_level) VALUES ($newId, ?, ?, ?)";
            sqlsrv_query($conn, $SQL_PROF, [$firstName, $lastName, $skillLevel]);
            header("Location: login.php?registered=1");
            exit;
        } else {
            $errs = sqlsrv_errors();
            $error = "Registration failed: " . ($errs ? $errs[0]['message'] : "Please check your inputs.");
        }
    }
}

$pageTitle = "Register";
include 'header.php';
?>

<main class="container py-5 flex-grow-1 d-flex align-items-center justify-content-center">
    <div class="form-card p-4 p-md-5 w-100" style="max-width: 480px;">
        <div class="text-center mb-4">
            <span class="badge bg-blue-soft rounded-pill px-3 py-2 mb-2">Join NOW!</span>
            <h1 class="h3 fw-bold mb-1">Create Account</h1>
            <p class="text-muted small mb-0">Register as a Player or Court Manager</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label small fw-semibold">First Name</label>
                    <input type="text" name="first_name" class="form-control" required>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Last Name</label>
                    <input type="text" name="last_name" class="form-control" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="row g-2 mb-4">
                <div class="col-6">
                    <label class="form-label small fw-semibold">Account Role</label>
                    <select name="role" class="form-select">
                        <option value="player">Player</option>
                        <option value="manager">Court Manager</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Skill Level (Players)</label>
                    <select name="skill_level" class="form-select">
                        <option value="Newbie">Newbie</option>
                        <option value="Beginner">Beginner</option>
                        <option value="Intermediate">Intermediate</option>
                        <option value="Advanced">Advanced</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 mb-3">Register</button>
            <div class="text-center small">
                <a href="login.php" class="text-decoration-none">Already have an account? Login</a>
            </div>
        </form>
    </div>
</main>

<?php include 'footer.php'; ?>
