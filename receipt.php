<?php
require 'connect.php';
require 'CHECK.php';
require_login();

$accountId = (int)$_SESSION['account_id'];
$role = '';
if (isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
}
$bookingId = 0;
if (isset($_GET['id'])) {
    $bookingId = (int)$_GET['id'];
}

$sqlReceipt = "SELECT B.*, C.court_name, C.court_type, C.surface_type, C.rate_per_hour,
               V.venue_name, V.city, V.address, V.contact_number,
               A.username, A.email, P.first_name, P.last_name
               FROM BOOKINGS B
               JOIN COURTS C ON B.COURT_ID = C.COURT_ID
               JOIN VENUES V ON C.VENUE_ID = V.VENUE_ID
               JOIN ACCOUNT A ON B.ACCOUNT_ID = A.ACCOUNT_ID
               LEFT JOIN PROFILE P ON A.ACCOUNT_ID = P.ACCOUNT_ID
               WHERE B.BOOKING_ID = $bookingId";
$resultReceipt = sqlsrv_query($conn, $sqlReceipt);
$rec = null;
if ($resultReceipt) {
    $rec = sqlsrv_fetch_array($resultReceipt, SQLSRV_FETCH_ASSOC);
}

if (!$rec) {
    header("Location: index.php");
    exit;
}

if ($role !== 'manager' && (int)$rec['ACCOUNT_ID'] !== $accountId) {
    header("Location: my_bookings.php");
    exit;
}

$endHour = (int)$rec['start_hour'] + (int)$rec['duration_hours'];
$fullName = trim($rec['first_name'] . ' ' . $rec['last_name']);
if ($fullName === '') {
    $fullName = $rec['username'];
}
$receiptNo = 'TRN-' . str_pad((int)$rec['BOOKING_ID'], 5, '0', STR_PAD_LEFT);
$backHref = 'my_bookings.php';
if ($role === 'manager') {
    $backHref = 'admin.php#sec-rentals';
}

$pageTitle = "Official Receipt #" . $receiptNo;
include 'header.php';
?>

<main class="container py-5 flex-grow-1">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <a href="<?php echo $backHref; ?>" class="btn btn-outline-secondary btn-sm">&larr; Back</a>
            </div>

            <article class="receipt-card p-4 p-md-5 shadow-sm">
                <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
                    <div>
                        <div class="site-title mb-1">TARANETS</div>
                        <div class="text-muted small">Court Rental Official Receipt</div>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-success mb-1">RENTED &amp; PAID</span>
                        <div class="fw-bold small">#<?php echo htmlspecialchars($receiptNo); ?></div>
                    </div>
                </div>

                <div class="row g-3 small mb-4">
                    <div class="col-6">
                        <div class="text-muted">Rented By</div>
                        <div class="fw-bold"><?php echo htmlspecialchars($fullName); ?></div>
                        <div class="text-muted">@<?php echo htmlspecialchars($rec['username']); ?></div>
                    </div>
                    <div class="col-6 text-end">
                        <div class="text-muted">Date Issued</div>
                        <div class="fw-bold"><?php echo htmlspecialchars(substr((string)$rec['created_at'], 0, 16)); ?></div>
                        <div class="text-muted">Status: <?php echo htmlspecialchars($rec['status']); ?></div>
                    </div>
                </div>

                <div class="p-3 rounded bg-light border mb-4 small">
                    <div class="fw-bold mb-1"><?php echo htmlspecialchars($rec['court_name']); ?></div>
                    <div class="text-muted mb-2"><?php echo htmlspecialchars($rec['venue_name'] . ' • ' . $rec['city']); ?></div>
                    <div><strong>Play Date:</strong> <?php echo htmlspecialchars($rec['booking_date']); ?></div>
                    <div><strong>Time Slot:</strong> <?php echo format_hour($rec['start_hour']) . ' – ' . format_hour($endHour); ?> (<?php echo (int)$rec['duration_hours']; ?> hr(s))</div>
                </div>

                <div class="border-top pt-3 small">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Hourly Rate</span>
                        <span>&#8369;<?php echo number_format((float)$rec['rate_per_hour'], 2); ?> / hr</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Duration</span>
                        <span><?php echo (int)$rec['duration_hours']; ?> hour(s)</span>
                    </div>
                    <div class="d-flex justify-content-between border-top pt-3 fs-5 fw-bold">
                        <span>Total Paid</span>
                        <span class="text-primary">&#8369;<?php echo number_format((float)$rec['total_amount'], 2); ?></span>
                    </div>
                </div>
            </article>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
