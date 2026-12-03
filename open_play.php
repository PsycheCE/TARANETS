<?php
require 'connect.php';
require 'CHECK.php';
require_login();

$accountId = (int)$_SESSION['account_id'];
$role = '';
if (isset($_SESSION['role'])) {
    $role = strtolower(trim((string)$_SESSION['role']));
}

$flashMsg = '';
$flashType = 'info';

$filterVenueId = 0;
if (isset($_GET['venue_id'])) {
    $filterVenueId = (int)$_GET['venue_id'];
}
$filterDate = '';
if (isset($_GET['date'])) {
    $filterDate = trim((string)$_GET['date']);
}
$groupBy = 'date';
if (isset($_GET['group_by']) && $_GET['group_by'] === 'venue') {
    $groupBy = 'venue';
}

$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'player') {
    $opAction = '';
    if (isset($_POST['op_action'])) {
        $opAction = trim((string)$_POST['op_action']);
    }
    $openPlayId = 0;
    if (isset($_POST['openplay_id'])) {
        $openPlayId = (int)$_POST['openplay_id'];
    }

    if ($openPlayId <= 0) {
        $flashMsg = 'Invalid Open Play session selected.';
        $flashType = 'warning';
    } elseif ($opAction === 'join_slots') {
        $slotsToReserve = 1;
        if (isset($_POST['slots_reserved']) && (int)$_POST['slots_reserved'] >= 1) {
            $slotsToReserve = (int)$_POST['slots_reserved'];
        }

        $sqlSession = "SELECT OP.OPENPLAY_ID, OP.max_slots, OP.fee_per_slot, OP.status,
                       ISNULL((SELECT SUM(R.slots_reserved) FROM OPEN_PLAY_ROSTER R WHERE R.OPENPLAY_ID = OP.OPENPLAY_ID), 0) AS booked_slots
                       FROM OPEN_PLAYS OP
                       WHERE OP.OPENPLAY_ID = $openPlayId";
        $resultSession = sqlsrv_query($conn, $sqlSession);
        $sessionRow = null;
        if ($resultSession) {
            $sessionRow = sqlsrv_fetch_array($resultSession, SQLSRV_FETCH_ASSOC);
        }

        if (!$sessionRow || strtolower(trim((string)$sessionRow['status'])) !== 'open') {
            $flashMsg = 'This Open Play session is not open for registration.';
            $flashType = 'warning';
        } else {
            $maxSlots = (int)$sessionRow['max_slots'];
            $bookedSlots = (int)$sessionRow['booked_slots'];
            $availableSlots = $maxSlots - $bookedSlots;
            $feePerSlot = 0.0;
            if (isset($sessionRow['fee_per_slot'])) {
                $feePerSlot = (float)$sessionRow['fee_per_slot'];
            }

            if ($slotsToReserve > $availableSlots || $availableSlots <= 0) {
                $flashMsg = 'Not enough slots available. Only ' . max(0, $availableSlots) . ' slot(s) left.';
                $flashType = 'warning';
            } else {
                $totalPaid = $feePerSlot * $slotsToReserve;
                $sqlExisting = "SELECT ACCOUNT_ID, slots_reserved FROM OPEN_PLAY_ROSTER WHERE OPENPLAY_ID = $openPlayId AND ACCOUNT_ID = $accountId";
                $resultExisting = sqlsrv_query($conn, $sqlExisting);
                $existingRow = null;
                if ($resultExisting) {
                    $existingRow = sqlsrv_fetch_array($resultExisting, SQLSRV_FETCH_ASSOC);
                }

                if ($existingRow) {
                    $newTotalSlots = (int)$existingRow['slots_reserved'] + $slotsToReserve;
                    $newTotalPaid = $feePerSlot * $newTotalSlots;
                    $sqlJoin = "UPDATE OPEN_PLAY_ROSTER SET slots_reserved = $newTotalSlots, total_paid = $newTotalPaid WHERE OPENPLAY_ID = $openPlayId AND ACCOUNT_ID = $accountId";
                } else {
                    $sqlJoin = "INSERT INTO OPEN_PLAY_ROSTER (OPENPLAY_ID, ACCOUNT_ID, slots_reserved, total_paid) VALUES ($openPlayId, $accountId, $slotsToReserve, $totalPaid)";
                }

                $resultJoin = sqlsrv_query($conn, $sqlJoin);
                if ($resultJoin === false) {
                    $errs = sqlsrv_errors();
                    $errText = 'Database error.';
                    if ($errs && isset($errs[0]['message'])) {
                        $errText = $errs[0]['message'];
                    }
                    $flashMsg = 'Could not reserve slot(s): ' . $errText;
                    $flashType = 'danger';
                } else {
                    $flashMsg = 'Reserved ' . $slotsToReserve . ' slot(s) successfully.';
                    $flashType = 'success';
                }
            }
        }
    } elseif ($opAction === 'leave_session') {
        $sqlLeave = "DELETE FROM OPEN_PLAY_ROSTER WHERE OPENPLAY_ID = $openPlayId AND ACCOUNT_ID = $accountId";
        $resultLeave = sqlsrv_query($conn, $sqlLeave);
        if ($resultLeave === false) {
            $errs = sqlsrv_errors();
            $errText = 'Database error.';
            if ($errs && isset($errs[0]['message'])) {
                $errText = $errs[0]['message'];
            }
            $flashMsg = 'Could not leave session: ' . $errText;
            $flashType = 'danger';
        } else {
            $flashMsg = 'You have left the Open Play session and released your slot(s).';
            $flashType = 'info';
        }
    }
}

$sqlVenues = "SELECT VENUE_ID, venue_name, city FROM VENUES WHERE is_active = 1 ORDER BY venue_name ASC";
$resultVenues = sqlsrv_query($conn, $sqlVenues);
$venues = [];
if ($resultVenues) {
    while ($vRow = sqlsrv_fetch_array($resultVenues, SQLSRV_FETCH_ASSOC)) {
        $venues[] = $vRow;
    }
}

$sqlOps = "SELECT OP.*, C.court_name, C.court_type, V.VENUE_ID, V.venue_name, V.city,
           ISNULL((SELECT SUM(R.slots_reserved) FROM OPEN_PLAY_ROSTER R WHERE R.OPENPLAY_ID = OP.OPENPLAY_ID), 0) AS booked_slots,
           ISNULL((SELECT SUM(R.slots_reserved) FROM OPEN_PLAY_ROSTER R WHERE R.OPENPLAY_ID = OP.OPENPLAY_ID AND R.ACCOUNT_ID = $accountId), 0) AS my_slots
           FROM OPEN_PLAYS OP
           JOIN COURTS C ON OP.COURT_ID = C.COURT_ID
           JOIN VENUES V ON C.VENUE_ID = V.VENUE_ID
           WHERE LOWER(OP.status) = N'open' AND OP.play_date >= N'$today'";

if ($filterVenueId > 0) {
    $sqlOps .= " AND V.VENUE_ID = $filterVenueId";
}
if ($filterDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDate)) {
    $sqlOps .= " AND OP.play_date = N'$filterDate'";
}

if ($groupBy === 'venue') {
    $sqlOps .= " ORDER BY V.venue_name ASC, OP.play_date ASC, OP.start_hour ASC";
} else {
    $sqlOps .= " ORDER BY OP.play_date ASC, OP.start_hour ASC, V.venue_name ASC";
}

$resultOps = sqlsrv_query($conn, $sqlOps);
$sessions = [];
if ($resultOps) {
    while ($opRow = sqlsrv_fetch_array($resultOps, SQLSRV_FETCH_ASSOC)) {
        if ($opRow['play_date'] instanceof DateTime) {
            $opRow['play_date'] = $opRow['play_date']->format('Y-m-d');
        }
        $opId = (int)$opRow['OPENPLAY_ID'];
        $opRow['roster'] = [];

        $sqlRoster = "SELECT R.ACCOUNT_ID, R.slots_reserved, A.username, P.first_name, P.last_name, P.skill_level
                      FROM OPEN_PLAY_ROSTER R
                      JOIN ACCOUNT A ON R.ACCOUNT_ID = A.ACCOUNT_ID
                      LEFT JOIN PROFILE P ON A.ACCOUNT_ID = P.ACCOUNT_ID
                      WHERE R.OPENPLAY_ID = $opId
                      ORDER BY R.ACCOUNT_ID ASC";
        $resultRoster = sqlsrv_query($conn, $sqlRoster);
        if ($resultRoster) {
            while ($rRow = sqlsrv_fetch_array($resultRoster, SQLSRV_FETCH_ASSOC)) {
                $displayName = (string)$rRow['username'];
                $fn = '';
                if (isset($rRow['first_name'])) {
                    $fn = trim((string)$rRow['first_name']);
                }
                $ln = '';
                if (isset($rRow['last_name'])) {
                    $ln = trim((string)$rRow['last_name']);
                }
                $full = trim($fn . ' ' . $ln);
                if ($full !== '') {
                    $displayName = $full . ' (@' . $rRow['username'] . ')';
                }
                $rRow['display_name'] = $displayName;
                $opRow['roster'][] = $rRow;
            }
        }

        $sessions[] = $opRow;
    }
}

$groupedSessions = [];
foreach ($sessions as $s) {
    $groupKey = (string)$s['play_date'];
    if ($groupBy === 'venue') {
        $groupKey = (string)$s['venue_name'];
    }
    if (!isset($groupedSessions[$groupKey])) {
        $groupedSessions[$groupKey] = [];
    }
    $groupedSessions[$groupKey][] = $s;
}

$pageTitle = 'Open Play Sessions';
include 'header.php';
?>

<main class="container py-5 flex-grow-1">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Open Play Sessions</h1>
            <p class="text-muted small mb-0">Browse upcoming Open Play games, check registered players, and reserve single or multiple slots.</p>
        </div>
        <?php if ($role === 'manager'): ?>
            <a href="admin.php#sec-openplay" class="btn btn-primary btn-sm">+ Host Open Play</a>
        <?php endif; ?>
    </div>

    <?php if ($flashMsg !== ''): ?>
        <div class="alert alert-<?php echo htmlspecialchars($flashType); ?>"><?php echo htmlspecialchars($flashMsg); ?></div>
    <?php endif; ?>

    <form method="GET" action="open_play.php" class="form-card p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Filter by Venue</label>
                <select name="venue_id" class="form-select">
                    <option value="0">All Venues</option>
                    <?php foreach ($venues as $v): ?>
                        <?php $vid = (int)$v['VENUE_ID']; ?>
                        <option value="<?php echo $vid; ?>" <?php if ($filterVenueId === $vid) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($v['venue_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Filter by Date</label>
                <input type="date" name="date" class="form-control" min="<?php echo $today; ?>" value="<?php echo htmlspecialchars($filterDate); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Group Listings By</label>
                <select name="group_by" class="form-select">
                    <option value="date" <?php if ($groupBy === 'date') echo 'selected'; ?>>Date</option>
                    <option value="venue" <?php if ($groupBy === 'venue') echo 'selected'; ?>>Venue</option>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </div>
    </form>

    <?php if (empty($groupedSessions)): ?>
        <div class="form-card p-4 text-center text-muted">
            No upcoming Open Play sessions found for your current filter.
        </div>
    <?php else: ?>
        <?php foreach ($groupedSessions as $groupTitle => $groupList): ?>
            <section class="mb-5">
                <h2 class="h5 fw-bold pb-2 mb-3 border-bottom"><?php echo htmlspecialchars($groupTitle); ?></h2>
                <div class="row g-3">
                    <?php foreach ($groupList as $op): ?>
                        <?php
                        $opId = (int)$op['OPENPLAY_ID'];
                        $maxSlots = (int)$op['max_slots'];
                        $bookedSlots = (int)$op['booked_slots'];
                        $availableSlots = max(0, $maxSlots - $bookedSlots);
                        $mySlots = (int)$op['my_slots'];
                        $skillReq = 'All Levels';
                        if (!empty($op['skill_requirement'])) {
                            $skillReq = (string)$op['skill_requirement'];
                        }
                        ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="form-card p-3 h-100 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <h3 class="h6 fw-bold mb-0"><?php echo htmlspecialchars($op['title']); ?></h3>
                                    <span class="badge bg-primary"><?php echo htmlspecialchars($skillReq); ?></span>
                                </div>
                                <div class="text-muted small mb-1">
                                    <?php echo htmlspecialchars($op['venue_name'] . ' • ' . $op['court_name']); ?>
                                </div>
                                <div class="small mb-2">
                                    <strong>Date:</strong> <?php echo htmlspecialchars($op['play_date']); ?> •
                                    <strong>Time:</strong> <?php echo format_hour($op['start_hour']) . ' - ' . format_hour($op['end_hour']); ?>
                                </div>
                                <div class="d-flex justify-content-between align-items-center py-2 px-2 rounded bg-light border small mb-3">
                                    <span>Fee: <strong>&#8369;<?php echo number_format((float)$op['fee_per_slot'], 2); ?></strong> / slot</span>
                                    <span class="fw-semibold <?php if ($availableSlots > 0) { echo 'text-success'; } else { echo 'text-danger'; } ?>">
                                        <?php echo $availableSlots; ?> / <?php echo $maxSlots; ?> slot(s) left
                                    </span>
                                </div>

                                <div class="mb-3">
                                    <div class="small fw-semibold mb-1">Registered Players:</div>
                                    <?php if (empty($op['roster'])): ?>
                                        <div class="text-muted small">No players registered yet.</div>
                                    <?php else: ?>
                                        <ul class="list-unstyled small mb-0">
                                            <?php foreach ($op['roster'] as $member): ?>
                                                <?php
                                                $mSlots = (int)$member['slots_reserved'];
                                                $slotWord = 'slot';
                                                if ($mSlots !== 1) {
                                                    $slotWord = 'slots';
                                                }
                                                ?>
                                                <li>
                                                    • <?php echo htmlspecialchars($member['display_name']); ?>
                                                    <span class="text-muted">(<?php echo $mSlots . ' ' . $slotWord; ?>)</span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>

                                <div class="mt-auto pt-2 border-top">
                                    <?php if ($role === 'player'): ?>
                                        <?php if ($availableSlots > 0): ?>
                                            <form method="POST" action="open_play.php" class="d-flex gap-2 mb-2">
                                                <input type="hidden" name="op_action" value="join_slots">
                                                <input type="hidden" name="openplay_id" value="<?php echo $opId; ?>">
                                                <select name="slots_reserved" class="form-select form-select-sm" style="max-width: 110px;">
                                                    <?php for ($sCnt = 1; $sCnt <= $availableSlots; $sCnt++): ?>
                                                        <?php
                                                        $optLabel = '1 slot';
                                                        if ($sCnt > 1) {
                                                            $optLabel = $sCnt . ' slots';
                                                        }
                                                        ?>
                                                        <option value="<?php echo $sCnt; ?>"><?php echo htmlspecialchars($optLabel); ?></option>
                                                    <?php endfor; ?>
                                                </select>
                                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Join Session</button>
                                            </form>
                                        <?php else: ?>
                                            <div class="text-muted small mb-2">Session is full.</div>
                                        <?php endif; ?>

                                        <?php if ($mySlots > 0): ?>
                                            <?php
                                            $leaveText = 'Leave Session (1 slot reserved)';
                                            if ($mySlots > 1) {
                                                $leaveText = 'Leave Session (' . $mySlots . ' slots reserved)';
                                            }
                                            ?>
                                            <form method="POST" action="open_play.php">
                                                <input type="hidden" name="op_action" value="leave_session">
                                                <input type="hidden" name="openplay_id" value="<?php echo $opId; ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                                    <?php echo htmlspecialchars($leaveText); ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>