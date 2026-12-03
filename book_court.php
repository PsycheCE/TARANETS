<?php
require 'connect.php';
require 'CHECK.php';
require_role('player');

$accountId = (int)$_SESSION['account_id'];
$courtId = 0;
if (isset($_GET['court_id'])) {
    $courtId = (int)$_GET['court_id'];
}

$sqlCourt = "SELECT C.*, V.venue_name, V.city FROM COURTS C JOIN VENUES V ON C.VENUE_ID = V.VENUE_ID WHERE C.COURT_ID = $courtId";
$resultCourt = sqlsrv_query($conn, $sqlCourt);
$court = null;
if ($resultCourt) {
    $court = sqlsrv_fetch_array($resultCourt, SQLSRV_FETCH_ASSOC);
}

if (!$court) {
    header("Location: player_home.php");
    exit;
}

$selectedDate = date('Y-m-d');
if (isset($_GET['date']) && $_GET['date'] !== '') {
    $selectedDate = $_GET['date'];
}
if (isset($_POST['booking_date']) && $_POST['booking_date'] !== '') {
    $selectedDate = $_POST['booking_date'];
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $startHour = (int)$_POST['start_hour'];
    $duration = (int)$_POST['duration_hours'];
    $endHour = $startHour + $duration;
    $safeDate = str_replace("'", "''", $selectedDate);

    $sqlConf = "SELECT B.BOOKING_ID FROM BOOKINGS B
                WHERE B.COURT_ID = $courtId AND B.booking_date = N'$safeDate' AND B.status = N'Confirmed'
                AND B.start_hour < $endHour AND (B.start_hour + B.duration_hours) > $startHour";
    $resultConf = sqlsrv_query($conn, $sqlConf);
    $hasBooking = null;
    if ($resultConf) {
        $hasBooking = sqlsrv_fetch_array($resultConf, SQLSRV_FETCH_ASSOC);
    }

    $sqlBlkConf = "SELECT CB.BLOCK_ID FROM COURT_BLOCKS CB
                   WHERE CB.COURT_ID = $courtId AND CB.block_date = N'$safeDate'
                   AND CB.start_hour < $endHour AND CB.end_hour > $startHour";
    $resultBlkConf = sqlsrv_query($conn, $sqlBlkConf);
    $hasBlock = null;
    if ($resultBlkConf) {
        $hasBlock = sqlsrv_fetch_array($resultBlkConf, SQLSRV_FETCH_ASSOC);
    }

    if ($hasBooking || $hasBlock) {
        $error = "That time range overlaps with an existing rental or blocked hour.";
    } else {
        $totalAmount = (float)$court['rate_per_hour'] * $duration;
        $sqlBook = "INSERT INTO BOOKINGS (COURT_ID, ACCOUNT_ID, booking_date, start_hour, duration_hours, total_amount, status)
                    OUTPUT INSERTED.BOOKING_ID
                    VALUES ($courtId, $accountId, N'$safeDate', $startHour, $duration, $totalAmount, N'Confirmed')";
        $resultBook = sqlsrv_query($conn, $sqlBook);
        if ($resultBook && $bRow = sqlsrv_fetch_array($resultBook, SQLSRV_FETCH_ASSOC)) {
            $newBookingId = (int)$bRow['BOOKING_ID'];
            header("Location: receipt.php?id=" . $newBookingId);
            exit;
        }
    }
}

$pageTitle = "Rent " . $court['court_name'];
include 'header.php';
?>

<main class="container py-5 flex-grow-1">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="form-card p-4">
                <h1 class="h4 fw-bold mb-1"><?php echo htmlspecialchars($court['court_name']); ?></h1>
                <div class="text-muted small mb-3"><?php echo htmlspecialchars($court['venue_name'] . ' • ' . $court['city']); ?></div>
                <div class="p-3 rounded bg-light border mb-4 d-flex justify-content-between">
                    <span>Hourly Rate</span>
                    <strong class="text-primary">&#8369;<?php echo number_format((float)$court['rate_per_hour'], 2); ?> / hr</strong>
                </div>

                <form method="POST" action="book_court.php?court_id=<?php echo $courtId; ?>">
                    <div class="mb-3">
                        <label class="form-label">Play Date</label>
                        <input type="date" name="booking_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($selectedDate); ?>" required>
                    </div>
                    <div class="row g-2 mb-4">
                        <div class="col-6">
                            <label class="form-label">Start Time</label>
                            <select name="start_hour" class="form-select">
                                <?php for ($h = 6; $h <= 21; $h++): ?>
                                    <option value="<?php echo $h; ?>"><?php echo format_hour($h); ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Duration (Hours)</label>
                            <select name="duration_hours" class="form-select">
                                <?php for ($d = 1; $d <= 6; $d++): ?>
                                    <option value="<?php echo $d; ?>"><?php echo $d; ?> hour(s)</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 btn-lg">Confirm Rent &amp; Pay</button>
                </form>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
