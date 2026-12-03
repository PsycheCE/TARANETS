<?php
require 'connect.php';
require 'CHECK.php';
require_role('player');

$accountId = (int)$_SESSION['account_id'];

$sqlMyBookings = "SELECT B.*, C.court_name, V.venue_name, V.city
                   FROM BOOKINGS B
                   JOIN COURTS C ON B.COURT_ID = C.COURT_ID
                   JOIN VENUES V ON C.VENUE_ID = V.VENUE_ID
                   WHERE B.ACCOUNT_ID = $accountId
                   ORDER BY B.BOOKING_ID DESC";
$resultMyBookings = sqlsrv_query($conn, $sqlMyBookings);
$bookings = [];
if ($resultMyBookings) {
    while ($r = sqlsrv_fetch_array($resultMyBookings, SQLSRV_FETCH_ASSOC)) {
        $bookings[] = $r;
    }
}

$pageTitle = "My Bookings & Receipts";
include 'header.php';
?>

<main class="container py-5 flex-grow-1">
    <h1 class="h3 fw-bold mb-4">My Court Rentals &amp; Official Receipts</h1>

    <?php if (empty($bookings)): ?>
        <div class="form-card p-4 text-center text-muted">
            You haven't rented any courts yet. <a href="player_home.php">Browse courts now</a>.
        </div>
    <?php else: ?>
        <div class="form-card p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Receipt #</th>
                            <th>Court &amp; Venue</th>
                            <th>Date &amp; Time</th>
                            <th>Total Paid</th>
                            <th>Status</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b): ?>
                            <?php $endHour = (int)$b['start_hour'] + (int)$b['duration_hours']; ?>
                            <tr>
                                <td class="fw-bold">#TRN-<?php echo str_pad((int)$b['BOOKING_ID'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <div class="fw-bold"><?php echo htmlspecialchars($b['court_name']); ?></div>
                                    <div class="text-muted small"><?php echo htmlspecialchars($b['venue_name'] . ' • ' . $b['city']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($b['booking_date']) . ' (' . format_hour($b['start_hour']) . ' - ' . format_hour($endHour) . ')'; ?></td>
                                <td class="fw-bold text-primary">&#8369;<?php echo number_format((float)$b['total_amount'], 2); ?></td>
                                <td><span class="badge bg-success"><?php echo htmlspecialchars($b['status']); ?></span></td>
                                <td>
                                    <a href="receipt.php?id=<?php echo (int)$b['BOOKING_ID']; ?>" class="btn btn-outline-primary btn-sm">View Receipt</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>
