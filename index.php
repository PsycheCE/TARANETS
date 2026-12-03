<?php
require 'connect.php';

$search = '';
if (isset($_GET['q'])) {
    $search = trim($_GET['q']);
}
$venueFilter = 0;
if (isset($_GET['venue_id'])) {
    $venueFilter = (int)$_GET['venue_id'];
}
$typeFilter = '';
if (isset($_GET['court_type'])) {
    $typeFilter = trim($_GET['court_type']);
}
$today = date('Y-m-d');
$dateFilter = $today;
if (isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($_GET['date']))) {
    $dateFilter = trim($_GET['date']);
}

$SQL_VENUES = "SELECT V.* FROM VENUES V WHERE V.is_active = 1 ORDER BY V.venue_name ASC";
$stmtVenues = sqlsrv_query($conn, $SQL_VENUES);
$venues = [];
if ($stmtVenues) {
    while ($row = sqlsrv_fetch_array($stmtVenues, SQLSRV_FETCH_ASSOC)) {
        $venues[] = $row;
    }
}

$SQL_COURTS = "SELECT C.*, V.venue_name, V.city, V.province
               FROM COURTS C
               JOIN VENUES V ON C.VENUE_ID = V.VENUE_ID
               WHERE C.is_active = 1 AND V.is_active = 1";

if ($search !== '') {
    $safeLike = str_replace("'", "''", '%' . $search . '%');
    $SQL_COURTS .= " AND (C.court_name LIKE N'$safeLike' OR V.venue_name LIKE N'$safeLike' OR V.city LIKE N'$safeLike')";
}
if ($venueFilter > 0) {
    $SQL_COURTS .= " AND C.VENUE_ID = $venueFilter";
}
if ($typeFilter !== '') {
    $safeType = str_replace("'", "''", $typeFilter);
    $SQL_COURTS .= " AND C.court_type = N'$safeType'";
}
$SQL_COURTS .= " ORDER BY V.venue_name ASC, C.court_name ASC";

$stmtCourts = sqlsrv_query($conn, $SQL_COURTS);
$courts = [];
if ($stmtCourts) {
    while ($row = sqlsrv_fetch_array($stmtCourts, SQLSRV_FETCH_ASSOC)) {
        $courts[] = $row;
    }
}

$safeToday = str_replace("'", "''", $today);
$SQL_OPEN = "SELECT OP.*, C.court_name, V.venue_name, V.city,
             (SELECT ISNULL(SUM(R.slots_reserved), 0) FROM OPEN_PLAY_ROSTER R WHERE R.OPENPLAY_ID = OP.OPENPLAY_ID) AS joined_slots
             FROM OPEN_PLAYS OP
             JOIN COURTS C ON OP.COURT_ID = C.COURT_ID
             JOIN VENUES V ON C.VENUE_ID = V.VENUE_ID
             WHERE OP.status = N'Open' AND OP.play_date >= N'$safeToday'
             ORDER BY OP.play_date ASC, OP.start_hour ASC";
$stmtOpen = sqlsrv_query($conn, $SQL_OPEN);
$openPlays = [];
if ($stmtOpen) {
    while ($row = sqlsrv_fetch_array($stmtOpen, SQLSRV_FETCH_ASSOC)) {
        $openPlays[] = $row;
    }
}

$pageTitle = "Browse Courts & Venues";
include 'header.php';
?>

<section id="heroVenueCarousel" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-indicators">
        <button type="button" data-bs-target="#heroVenueCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="TARANETS Hero"></button>
        <?php foreach ($venues as $idx => $v): ?>
            <button type="button" data-bs-target="#heroVenueCarousel" data-bs-slide-to="<?php echo $idx + 1; ?>" aria-label="<?php echo htmlspecialchars($v['venue_name']); ?>"></button>
        <?php endforeach; ?>
    </div>

    <div class="carousel-inner">
        <?php $heroImg = get_image('uploads/defaults/default_hero.jpg', 'uploads/defaults/default_hero.jpg'); ?>
        <div class="carousel-item active">
            <div class="hero-slide" style="background-image: url('<?php echo htmlspecialchars($heroImg); ?>');">
                <div class="hero-overlay">
                    <div class="container py-5 text-white">
                        <div class="col-lg-7">
                            <h1 class="display-4 fw-bold mb-2">TARANETS</h1>
                            <p class="lead mb-4">Play Pickleball Anytime.</p>
                            <?php if (!isset($_SESSION['account_id'])): ?>
                                <a href="register.php" class="btn btn-primary btn-lg px-4">Register Now to Play</a>
                            <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'manager'): ?>
                                <a href="admin.php" class="btn btn-primary btn-lg px-4">Open Manager Dashboard</a>
                            <?php else: ?>
                                <a href="#courts-section" class="btn btn-primary btn-lg px-4">Book a Court Now</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php foreach ($venues as $v): ?>
            <?php $vImg = get_image($v['venue_path'], 'uploads/defaults/default_venue.jpg'); ?>
            <div class="carousel-item">
                <div class="hero-slide" style="background-image: url('<?php echo htmlspecialchars($vImg); ?>');">
                    <div class="hero-overlay">
                        <div class="container py-5 text-white">
                            <div class="col-lg-7">
                                <h2 class="display-5 fw-bold mb-2"><?php echo htmlspecialchars($v['venue_name']); ?></h2>
                                <p class="lead mb-4"><?php echo htmlspecialchars($v['city'] . (!empty($v['province']) ? ', ' . $v['province'] : '')); ?></p>
                                <a href="index.php?venue_id=<?php echo (int)$v['VENUE_ID']; ?>&amp;date=<?php echo urlencode($dateFilter); ?>#courts-section" class="btn btn-light btn-lg px-4">View Venue Courts</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <button class="carousel-control-prev" type="button" data-bs-target="#heroVenueCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Previous</span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroVenueCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Next</span>
    </button>
</section>

<main class="container py-5 flex-grow-1">
    <section class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h4 fw-bold mb-0">All Active Venues</h2>
            <span class="text-muted small"><?php echo count($venues); ?> venue(s)</span>
        </div>

        <?php if (empty($venues)): ?>
            <div class="form-card p-4 text-center text-muted">No active venues available yet.</div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($venues as $v): ?>
                    <?php $vImg = get_image($v['venue_path'], 'uploads/defaults/default_venue.jpg'); ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="venue-card h-100 overflow-hidden d-flex flex-column">
                            <img src="<?php echo htmlspecialchars($vImg); ?>" alt="<?php echo htmlspecialchars($v['venue_name']); ?>" style="height: 165px; width: 100%; object-fit: cover;">
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <h3 class="h6 fw-bold mb-1"><?php echo htmlspecialchars($v['venue_name']); ?></h3>
                                <div class="text-muted small mb-2"><?php echo htmlspecialchars($v['city'] . (!empty($v['province']) ? ', ' . $v['province'] : '')); ?></div>
                                <?php if (!empty($v['description'])): ?>
                                    <p class="small text-muted mb-3"><?php echo htmlspecialchars($v['description']); ?></p>
                                <?php endif; ?>
                                <div class="mt-auto">
                                    <a href="index.php?venue_id=<?php echo (int)$v['VENUE_ID']; ?>&amp;date=<?php echo urlencode($dateFilter); ?>#courts-section" class="btn btn-outline-primary btn-sm w-100">Filter Courts Here</a>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <div class="row g-4" id="courts-section">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h4 fw-bold mb-0">All Pickleball Courts</h2>
                <span class="text-muted small"><?php echo count($courts); ?> court(s) • <?php echo htmlspecialchars($dateFilter); ?></span>
            </div>

            <form method="GET" action="index.php#courts-section" class="form-card p-3 mb-4">
                <div class="row g-2">
                    <div class="col-md-4">
                        <input type="text" name="q" class="form-control" placeholder="Search court, venue, or city..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <input type="date" name="date" class="form-control" min="<?php echo $today; ?>" value="<?php echo htmlspecialchars($dateFilter); ?>" title="Select Play Date">
                    </div>
                    <div class="col-md-3">
                        <select name="venue_id" class="form-select">
                            <option value="0">All Venues</option>
                            <?php foreach ($venues as $v): ?>
                                <option value="<?php echo (int)$v['VENUE_ID']; ?>" <?php if ($venueFilter === (int)$v['VENUE_ID']) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($v['venue_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="court_type" class="form-select">
                            <option value="">All Types</option>
                            <option value="Indoor" <?php if ($typeFilter === 'Indoor') echo 'selected'; ?>>Indoor</option>
                            <option value="Outdoor" <?php if ($typeFilter === 'Outdoor') echo 'selected'; ?>>Outdoor</option>
                            <option value="Covered" <?php if ($typeFilter === 'Covered') echo 'selected'; ?>>Covered</option>
                        </select>
                    </div>
                    <div class="col-12 d-flex justify-content-end gap-2 mt-2">
                        <?php if ($search !== '' || $venueFilter > 0 || $typeFilter !== '' || $dateFilter !== $today): ?>
                            <a href="index.php#courts-section" class="btn btn-outline-secondary btn-sm">Reset</a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary btn-sm px-4">Filter</button>
                    </div>
                </div>
            </form>

            <?php if (empty($courts)): ?>
                <div class="form-card p-4 text-center text-muted">
                    No pickleball courts matched your filter. <a href="index.php#courts-section">Reset filters</a>.
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($courts as $c): ?>
                        <?php
                        $cImg = get_image($c['court_path'], 'uploads/defaults/default_court.jpg');
                        $cId = (int)$c['COURT_ID'];

                        $SQL_BLK = "SELECT start_hour, end_hour, reason FROM COURT_BLOCKS WHERE COURT_ID = $cId AND block_date = ?";
                        $stmtBlk = sqlsrv_query($conn, $SQL_BLK, [$dateFilter]);
                        $blocksOnDate = [];
                        $busyHours = [];
                        if ($stmtBlk) {
                            while ($bRow = sqlsrv_fetch_array($stmtBlk, SQLSRV_FETCH_ASSOC)) {
                                $blocksOnDate[] = $bRow;
                                for ($h = (int)$bRow['start_hour']; $h < (int)$bRow['end_hour']; $h++) {
                                    $busyHours[$h] = true;
                                }
                            }
                        }

                        $SQL_BKG = "SELECT start_hour, duration_hours FROM BOOKINGS WHERE COURT_ID = $cId AND booking_date = ? AND status <> N'Cancelled'";
                        $stmtBkg = sqlsrv_query($conn, $SQL_BKG, [$dateFilter]);
                        if ($stmtBkg) {
                            while ($bkRow = sqlsrv_fetch_array($stmtBkg, SQLSRV_FETCH_ASSOC)) {
                                $sh = (int)$bkRow['start_hour'];
                                $eh = $sh + max(1, (int)$bkRow['duration_hours']);
                                for ($h = $sh; $h < $eh; $h++) {
                                    $busyHours[$h] = true;
                                }
                            }
                        }

                        $openHours = 0;
                        for ($h = 6; $h <= 21; $h++) {
                            if (!isset($busyHours[$h])) {
                                $openHours++;
                            }
                        }
                        ?>
                        <div class="col-md-6">
                            <article class="court-card h-100 overflow-hidden d-flex flex-column">
                                <img src="<?php echo htmlspecialchars($cImg); ?>" alt="<?php echo htmlspecialchars($c['court_name']); ?>" style="height: 170px; width: 100%; object-fit: cover;">
                                <div class="p-3 d-flex flex-column flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <h3 class="h6 fw-bold mb-0"><?php echo htmlspecialchars($c['court_name']); ?></h3>
                                        <span class="badge bg-blue-soft"><?php echo htmlspecialchars($c['court_type']); ?></span>
                                    </div>
                                    <div class="text-muted small mb-1"><?php echo htmlspecialchars($c['venue_name'] . ' • ' . $c['city']); ?></div>
                                    <div class="small text-muted mb-2">Surface: <?php echo htmlspecialchars($c['surface_type']); ?></div>

                                    <div class="small mb-2">
                                        <?php if ($openHours > 0): ?>
                                            <span class="text-success fw-semibold"><?php echo $openHours; ?> open slot(s) on <?php echo htmlspecialchars($dateFilter); ?></span>
                                        <?php else: ?>
                                            <span class="text-danger fw-semibold">Fully booked on <?php echo htmlspecialchars($dateFilter); ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (!empty($blocksOnDate)): ?>
                                        <div class="alert alert-warning py-1 px-2 small mb-2">
                                            <strong>Blocked (<?php echo htmlspecialchars($dateFilter); ?>):</strong>
                                            <?php foreach ($blocksOnDate as $blk): ?>
                                                <div><?php echo format_hour($blk['start_hour']) . ' - ' . format_hour($blk['end_hour']); ?> (<?php echo htmlspecialchars($blk['reason']); ?>)</div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-primary">&#8369;<?php echo number_format((float)$c['rate_per_hour'], 2); ?> / hr</span>
                                        <?php if (!isset($_SESSION['account_id'])): ?>
                                            <a href="login.php" class="btn btn-primary btn-sm">Login to Rent</a>
                                        <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'player'): ?>
                                            <a href="book_court.php?court_id=<?php echo $cId; ?>&amp;date=<?php echo urlencode($dateFilter); ?>" class="btn btn-primary btn-sm">Rent Court</a>
                                        <?php else: ?>
                                            <a href="admin.php" class="btn btn-outline-primary btn-sm">Manage</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="form-card p-3">
                <h2 class="h5 fw-bold mb-3">Open Play</h2>
                <?php if (empty($openPlays)): ?>
                    <p class="text-muted small mb-0">No Open Play sessions posted yet.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($openPlays as $op): ?>
                            <?php $slotsLeft = (int)$op['max_slots'] - (int)$op['joined_slots']; ?>
                            <div class="p-3 rounded border">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <div class="fw-bold small"><?php echo htmlspecialchars($op['title']); ?></div>
                                    <span class="badge bg-primary"><?php echo htmlspecialchars($op['skill_requirement']); ?></span>
                                </div>
                                <div class="text-muted small"><?php echo htmlspecialchars($op['court_name'] . ' • ' . $op['venue_name']); ?></div>
                                <div class="small mt-1"><?php echo htmlspecialchars($op['play_date']); ?> | <?php echo format_hour($op['start_hour']) . ' - ' . format_hour($op['end_hour']); ?></div>
                                <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small">
                                    <span>&#8369;<?php echo number_format((float)$op['fee_per_slot'], 2); ?> / slot</span>
                                    <span class="fw-semibold"><?php echo max(0, $slotsLeft); ?> slot(s) left</span>
                                </div>
                                <div class="mt-2">
                                    <?php if (!isset($_SESSION['account_id'])): ?>
                                        <a href="login.php" class="btn btn-outline-primary btn-sm w-100">Login to Join</a>
                                    <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'player'): ?>
                                        <a href="open_play.php" class="btn btn-outline-primary btn-sm w-100">Join Session</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>