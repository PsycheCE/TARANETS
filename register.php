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