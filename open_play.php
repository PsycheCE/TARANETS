<?php
require 'connect.php';
require 'CHECK.php';
require_role('player');

$accountId = (int)$_SESSION['account_id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['openplay_id'])) {
    $opId = (int)$_POST['openplay_id'];
    $slots = (int)$_POST['slots_reserved'];

    $sqlFee = "SELECT OP.fee_per_slot FROM OPEN_PLAYS OP WHERE OP.OPENPLAY_ID = $opId";
    $resultFee = sqlsrv_query($conn, $sqlFee);
    $opRow = null;
    if ($resultFee) {
        $opRow = sqlsrv_fetch_array($resultFee, SQLSRV_FETCH_ASSOC);
    }
    $fee = 0.0;
    if ($opRow && isset($opRow['fee_per_slot'])) {
        $fee = (float)$opRow['fee_per_slot'];
    }
    $paid = $fee * $slots;

    $sqlJoin = "INSERT INTO OPEN_PLAY_ROSTER (OPENPLAY_ID, ACCOUNT_ID, slots_reserved, total_paid)
                VALUES ($opId, $accountId, $slots, $paid)";
    $resultJoin = sqlsrv_query($conn, $sqlJoin);
    if ($resultJoin) {
        $msg = "You have joined the Open Play session!";
    }
}

$sqlOpen = "SELECT OP.*, C.court_name, V.venue_name, V.city,
            (SELECT ISNULL(SUM(R.slots_reserved), 0) FROM OPEN_PLAY_ROSTER R WHERE R.OPENPLAY_ID = OP.OPENPLAY_ID) AS joined_slots
            FROM OPEN_PLAYS OP
            JOIN COURTS C ON OP.COURT_ID = C.COURT_ID
            JOIN VENUES V ON C.VENUE_ID = V.VENUE_ID
            WHERE OP.status = N'Open'
            ORDER BY OP.play_date ASC, OP.start_hour ASC";
$resultOpen = sqlsrv_query($conn, $sqlOpen);
$sessions = [];
if ($resultOpen) {
    while ($r = sqlsrv_fetch_array($resultOpen, SQLSRV_FETCH_ASSOC)) {
        $sessions[] = $r;
    }
}

$pageTitle = "Open Play Sessions";
include 'header.php';
?>

<main class="container py-5 flex-grow-1">
    <h1 class="h3 fw-bold mb-4">Community Open Play</h1>
    <?php if ($msg !== ''): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <?php foreach ($sessions as $op): ?>
            <?php $slotsLeft = (int)$op['max_slots'] - (int)$op['joined_slots']; ?>
            <div class="col-md-6 col-lg-4">
                <article class="openplay-card p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h2 class="h5 fw-bold mb-0"><?php echo htmlspecialchars($op['title']); ?></h2>
                        <span class="badge bg-primary"><?php echo htmlspecialchars($op['skill_requirement']); ?></span>
                    </div>
                    <div class="text-muted small mb-2"><?php echo htmlspecialchars($op['court_name'] . ' • ' . $op['venue_name']); ?></div>
                    <div class="small mb-3">
                        <div><strong>Date:</strong> <?php echo htmlspecialchars($op['play_date']); ?></div>
                        <div><strong>Time:</strong> <?php echo format_hour($op['start_hour']) . ' - ' . format_hour($op['end_hour']); ?></div>
                        <div><strong>Fee:</strong> &#8369;<?php echo number_format((float)$op['fee_per_slot'], 2); ?> / slot</div>
                    </div>
                    <div class="mt-auto pt-3 border-top">
                        <?php if ($slotsLeft > 0): ?>
                            <form method="POST" action="open_play.php" class="d-flex gap-2">
                                <input type="hidden" name="openplay_id" value="<?php echo (int)$op['OPENPLAY_ID']; ?>">
                                <input type="number" name="slots_reserved" class="form-control form-control-sm" min="1" max="<?php echo $slotsLeft; ?>" value="1" style="width: 75px;">
                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Join (<?php echo $slotsLeft; ?> left)</button>
                            </form>
                        <?php else: ?>
                            <button class="btn btn-secondary btn-sm w-100" disabled>Session Full</button>
                        <?php endif; ?>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</main>

<?php include 'footer.php'; ?>
