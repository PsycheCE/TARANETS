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

    $safeEmail = str_replace("'", "''", $email);
    $safeUsername = str_replace("'", "''", $username);
    $safeFirstName = str_replace("'", "''", $firstName);
    $safeLastName = str_replace("'", "''", $lastName);
    $safeRole = str_replace("'", "''", $role);

    $sqlCheck = "SELECT A.ACCOUNT_ID FROM ACCOUNT A WHERE A.email = N'$safeEmail' OR A.username = N'$safeUsername'";
    $resultCheck = sqlsrv_query($conn, $sqlCheck);
    $exists = null;
    if ($resultCheck) {
        $exists = sqlsrv_fetch_array($resultCheck, SQLSRV_FETCH_ASSOC);
    }

    if ($exists) {
        $error = "That email or username is already registered.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $safeHash = str_replace("'", "''", $hash);
        $sqlReg = "INSERT INTO ACCOUNT (email, password, username, role) OUTPUT INSERTED.ACCOUNT_ID VALUES (N'$safeEmail', N'$safeHash', N'$safeUsername', N'$safeRole')";
        $resultReg = sqlsrv_query($conn, $sqlReg);
        if ($resultReg && $row = sqlsrv_fetch_array($resultReg, SQLSRV_FETCH_ASSOC)) {
            $newId = (int)$row['ACCOUNT_ID'];
            $skillSql = "NULL";
            if ($skillLevel !== null) {
                $safeSkill = str_replace("'", "''", $skillLevel);
                $skillSql = "N'$safeSkill'";
            }
            $sqlProf = "INSERT INTO PROFILE (ACCOUNT_ID, first_name, last_name, skill_level) VALUES ($newId, N'$safeFirstName', N'$safeLastName', $skillSql)";
            $resultProf = sqlsrv_query($conn, $sqlProf);
            if ($resultProf) {
                header("Location: login.php?registered=1");
                exit;
            }
        } else {
            $errs = sqlsrv_errors();
            $errText = "Please check your inputs.";
            if ($errs && isset($errs[0]['message'])) {
                $errText = $errs[0]['message'];
            }
            $error = "Registration failed: " . $errText;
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
