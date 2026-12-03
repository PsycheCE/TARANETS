<?php
require 'connect.php';
require 'CHECK.php';
require_login();

$accountId = (int)$_SESSION['account_id'];
$msg = '';

$sqlProfile = "SELECT A.username, A.email, A.role, P.first_name, P.last_name, P.phone, P.skill_level, P.profile_path
               FROM ACCOUNT A
               LEFT JOIN PROFILE P ON A.ACCOUNT_ID = P.ACCOUNT_ID
               WHERE A.ACCOUNT_ID = $accountId";
$resultProfile = sqlsrv_query($conn, $sqlProfile);
$profile = null;
if ($resultProfile) {
    $profile = sqlsrv_fetch_array($resultProfile, SQLSRV_FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $skillLevel = trim($_POST['skill_level']);

    $currentPhoto = 'uploads/defaults/default_avatar.png';
    if (!empty($profile['profile_path'])) {
        $currentPhoto = $profile['profile_path'];
    }
    $newPhoto = upload_photo('profile_image', 'uploads/profile_image', 'avatar_', $currentPhoto);

    $safeUsername = str_replace("'", "''", $username);
    $safeFirstName = str_replace("'", "''", $firstName);
    $safeLastName = str_replace("'", "''", $lastName);
    $safePhone = str_replace("'", "''", $phone);
    $safeSkillLevel = str_replace("'", "''", $skillLevel);
    $safeNewPhoto = str_replace("'", "''", $newPhoto);

    $sqlUpdAcc = "UPDATE ACCOUNT SET username = N'$safeUsername' WHERE ACCOUNT_ID = $accountId";
    $resultUpdAcc = sqlsrv_query($conn, $sqlUpdAcc);
    if ($resultUpdAcc) {
        $_SESSION['username'] = $username;
    }

    $sqlUpdProf = "UPDATE PROFILE SET first_name = N'$safeFirstName', last_name = N'$safeLastName', phone = N'$safePhone', skill_level = N'$safeSkillLevel', profile_path = N'$safeNewPhoto' WHERE ACCOUNT_ID = $accountId";
    $resultUpdProf = sqlsrv_query($conn, $sqlUpdProf);

    $msg = "Profile updated successfully.";
    $resultProfile = sqlsrv_query($conn, $sqlProfile);
    if ($resultProfile) {
        $profile = sqlsrv_fetch_array($resultProfile, SQLSRV_FETCH_ASSOC);
    }
}

$avatar = get_image($profile['profile_path'], 'uploads/defaults/default_avatar.png');
$pageTitle = "My Profile";
include 'header.php';
?>

<main class="container py-5 flex-grow-1">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <?php if ($msg !== ''): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
            <?php endif; ?>

            <div class="form-card p-4">
                <div class="text-center mb-4">
                    <img src="<?php echo htmlspecialchars($avatar); ?>" alt="Profile Picture" class="rounded-circle border mb-2" style="width: 100px; height: 100px; object-fit: cover;">
                    <h2 class="h4 fw-bold mb-0"><?php echo htmlspecialchars($profile['username']); ?></h2>
                    <div class="text-muted small"><?php echo htmlspecialchars($profile['email']); ?> (<?php echo strtoupper($profile['role']); ?>)</div>
                </div>

                <form method="POST" action="profile.php" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Profile Photo</label>
                        <input type="file" name="profile_image" class="form-control" accept="image/*">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($profile['username']); ?>" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars((string)$profile['first_name']); ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars((string)$profile['last_name']); ?>">
                        </div>
                    </div>
                    <div class="row g-2 mb-4">
                        <div class="col-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars((string)$profile['phone']); ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Skill Level</label>
                            <select name="skill_level" class="form-select">
                                <?php foreach (['Newbie', 'Beginner', 'Intermediate', 'Advanced'] as $lvl): ?>
                                    <option value="<?php echo $lvl; ?>" <?php if ($profile['skill_level'] === $lvl) echo 'selected'; ?>><?php echo $lvl; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Save Profile Changes</button>
                </form>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
