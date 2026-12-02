<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle      = isset($pageTitle) ? (string)$pageTitle : 'TARANETS';
$showAdminClock = !empty($showAdminClock);
$isLoggedIn     = isset($_SESSION['account_id']);
$userRole       = isset($_SESSION['role']) ? strtolower(trim((string)$_SESSION['role'])) : '';
$username       = isset($_SESSION['username']) ? (string)$_SESSION['username'] : '';
$adminBanner    = isset($adminBannerName) && $adminBannerName !== ''
    ? (string)$adminBannerName
    : ($username !== '' ? 'ADMIN - ' . strtoupper($username) : 'ADMIN DASHBOARD');

$headerLogo = function_exists('get_image')
    ? get_image('sources/logo.png', 'uploads/defaults/default_avatar.png')
    : 'sources/logo.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - TARANETS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Syne:wght@400..800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script>
    (function() {
        var saved = localStorage.getItem('taranets_theme');
        if (saved === 'dark') {
            document.documentElement.classList.add('dark');
        }
    })();
    </script>
</head>
<body class="d-flex flex-column min-vh-100 <?php echo $showAdminClock ? 'admin-page' : ''; ?>">
    <header class="site-header sticky-top border-bottom">
        <div class="container-fluid px-3 px-lg-4 py-2 position-relative d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <?php if ($showAdminClock): ?>
                    <button type="button"
                            id="adminSidebarToggle"
                            class="btn btn-primary btn-sm px-2 py-1"
                            aria-label="Toggle Sidebar"
                            title="Toggle Sidebar">&#9776;</button>
                <?php endif; ?>
                <a href="index.php"
                   class="brand-mark text-decoration-none d-flex align-items-center gap-2 fw-bold">
                    <img src="<?php echo htmlspecialchars($headerLogo); ?>"
                         alt="TARANETS Logo"
                         class="rounded-circle object-fit-cover header-brand-logo">
                    <span>TARANETS</span>
                </a>
            </div>

            <nav class="nav-center d-none d-md-flex align-items-center gap-2">
                <?php if (!$isLoggedIn): ?>
                    <a href="index.php" class="nav-pill">Home</a>
                    <a href="login.php" class="nav-pill">Login</a>
                    <a href="register.php" class="nav-pill">Register</a>
                <?php elseif ($userRole === 'manager'): ?>
                    <span class="fw-bold text-primary small text-uppercase">
                        <?php echo htmlspecialchars($adminBanner); ?>
                    </span>
                <?php else: ?>
                    <a href="player_home.php" class="nav-pill">Courts</a>
                    <a href="open_play.php" class="nav-pill">Open Play</a>
                    <a href="my_bookings.php" class="nav-pill">My Bookings</a>
                    <a href="profile.php" class="nav-pill">Profile</a>
                <?php endif; ?>
            </nav>

            <div class="d-flex align-items-center gap-2">
                <?php if ($isLoggedIn && $userRole === 'manager'): ?>
                    <a href="index.php" class="nav-pill d-none d-md-inline-block">Home</a>
                    <a href="admin.php" class="nav-pill d-none d-md-inline-block">Dashboard</a>
                <?php endif; ?>

                <?php if ($showAdminClock): ?>
                    <div class="text-end lh-1 mx-1 d-none d-sm-block">
                        <div id="adminClockTime" class="fw-bold small font-monospace"></div>
                        <div id="adminClockDate" class="text-muted admin-clock-date"></div>
                    </div>
                <?php endif; ?>

                <button type="button"
                        id="themeToggleBtn"
                        class="theme-toggle-btn"
                        aria-label="Toggle Dark or Light Mode"
                        title="Toggle Dark / Light Mode">
                    <span id="themeToggleIcon">&#9790;</span>
                </button>

                <?php if ($isLoggedIn): ?>
                    <a href="logout.php" class="btn btn-outline-danger btn-sm px-3">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('adminSidebarToggle');
  var sb  = document.getElementById('adminSidebar');
  if (!btn || !sb) return;

  btn.addEventListener('click', function (e) {
    e.preventDefault();
    if (window.innerWidth < 992) {
      sb.classList.toggle('d-none');
    } else {
      sb.classList.remove('d-none');
      sb.classList.toggle('is-collapsed');
    }
  });
});
</script>
    <?php if ($showAdminClock): ?>
    <script>
    (function() {
        var timeEl = document.getElementById('adminClockTime');
        var dateEl = document.getElementById('adminClockDate');
        if (timeEl && dateEl) {
            function tick() {
                var now = new Date();
                timeEl.textContent = now.toLocaleTimeString([], {
                    hour: 'numeric',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true
                });
                dateEl.textContent = now.toLocaleDateString([], {
                    weekday: 'short',
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric'
                });
            }
            tick();
            setInterval(tick, 1000);
        }

document.addEventListener('DOMContentLoaded', function() {
    var toggleBtn  = document.getElementById('adminSidebarToggle');
    var sidebarEl  = document.getElementById('adminSidebar');
    var backdropEl = document.getElementById('adminSidebarBackdrop');
    var mqMobile   = window.matchMedia('(max-width: 991.98px)');

    function closeMobileDrawer() {
        if (sidebarEl) sidebarEl.classList.remove('is-open');
        if (backdropEl) backdropEl.classList.remove('active');
    }

    if (toggleBtn && sidebarEl) {
        toggleBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (mqMobile.matches) {
                sidebarEl.classList.toggle('is-open');
                if (backdropEl) backdropEl.classList.toggle('active');
            } else {
                sidebarEl.classList.toggle('is-collapsed');
            }
        });
    }

    if (backdropEl) {
        backdropEl.addEventListener('click', closeMobileDrawer);
    }

    if (sidebarEl) {
        sidebarEl.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', function() {
                if (mqMobile.matches) {
                    closeMobileDrawer();
                }
            });
        });
    }
    if (mqMobile.matches) {
        sidebarEl.classList.toggle('d-none');
         if (backdropEl) backdropEl.classList.remove('active');
        } else {
            sidebarEl.classList.remove('d-none');
            sidebarEl.classList.toggle('is-collapsed');
}
});();
    </script>
    <?php endif; ?>