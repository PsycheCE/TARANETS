<?php
require_once 'check.php';
require_once 'connect.php';
require_role('manager');

$managerId = (int)$_SESSION['account_id'];
$flashMsg  = '';
$flashType = 'info';

$myVenues       = [];
$myCourts       = [];
$myBlocks       = [];
$myRentals      = [];
$myOpenPlays    = [];
$recentActivity = [];

function admin_upload_image(string $fieldName, string $folder, string $prefix, string $fallback): string {
    if (empty($_FILES[$fieldName]['name']) || (int)($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return $fallback;
    }
    if (function_exists('upload_photo')) {
        return upload_photo($fieldName, $folder, $prefix, $fallback);
    }
    if (!is_dir($folder)) {
        @mkdir($folder, 0777, true);
    }
    $ext = strtolower(pathinfo($_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        return $fallback;
    }
    $dest = rtrim($folder, '/') . '/' . $prefix . time() . '_' . rand(100, 999) . '.' . $ext;
    if (move_uploaded_file($_FILES[$fieldName]['tmp_name'], $dest)) {
        return $dest;
    }
    return $fallback;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_venue') {
        $venueName     = trim($_POST['venue_name'] ?? '');
        $city          = trim($_POST['city'] ?? '');
        $province      = trim($_POST['province'] ?? '');
        $address       = trim($_POST['address'] ?? '');
        $contactNumber = trim($_POST['contact_number'] ?? '');
        $description   = trim($_POST['description'] ?? '');
        $venueImage    = admin_upload_image('venue_image', 'uploads/venues', 'venue_', 'uploads/defaults/default_venue.jpg');

        if ($venueName === '' || $city === '') {
            $flashMsg  = 'Venue Name and City are required.';
            $flashType = 'warning';
        } else {
            $safeVenueName     = str_replace("'", "''", $venueName);
            $safeAddress       = str_replace("'", "''", $address);
            $safeCity          = str_replace("'", "''", $city);
            $safeProvince      = str_replace("'", "''", $province);
            $safeContactNumber = str_replace("'", "''", $contactNumber);
            $safeDescription   = str_replace("'", "''", $description);
            $safeVenueImage    = str_replace("'", "''", $venueImage);

            $SQL_INS_VENUE = "INSERT INTO VENUES (ACCOUNT_ID, venue_name, address, city, province, contact_number, description, venue_path, is_active)
                              VALUES ($managerId, N'$safeVenueName', N'$safeAddress', N'$safeCity', N'$safeProvince', N'$safeContactNumber', N'$safeDescription', N'$safeVenueImage', 1)";
            $stmtIns = sqlsrv_query($conn, $SQL_INS_VENUE);
            if ($stmtIns === false) {
                $errs = sqlsrv_errors();
                $flashMsg  = 'Failed to add venue: ' . ($errs[0]['message'] ?? 'Database error.');
                $flashType = 'danger';
            } else {
                $flashMsg  = 'Venue added successfully.';
                $flashType = 'success';
            }
        }
    } elseif ($action === 'edit_venue') {
        $venueId       = (int)($_POST['venue_id'] ?? 0);
        $venueName     = trim($_POST['venue_name'] ?? '');
        $city          = trim($_POST['city'] ?? '');
        $province      = trim($_POST['province'] ?? '');
        $address       = trim($_POST['address'] ?? '');
        $contactNumber = trim($_POST['contact_number'] ?? '');
        $description   = trim($_POST['description'] ?? '');

        if ($venueId <= 0 || $venueName === '' || $city === '') {
            $flashMsg  = 'Venue ID, Venue Name, and City are required.';
            $flashType = 'warning';
        } else {
            $safeVenueName     = str_replace("'", "''", $venueName);
            $safeAddress       = str_replace("'", "''", $address);
            $safeCity          = str_replace("'", "''", $city);
            $safeProvince      = str_replace("'", "''", $province);
            $safeContactNumber = str_replace("'", "''", $contactNumber);
            $safeDescription   = str_replace("'", "''", $description);

            $hasNewPhoto = !empty($_FILES['venue_image']['name']) && (int)($_FILES['venue_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
            if ($hasNewPhoto) {
                $newPath     = admin_upload_image('venue_image', 'uploads/venues', 'venue_', 'uploads/defaults/default_venue.jpg');
                $safeNewPath = str_replace("'", "''", $newPath);
                $SQL_UPD_VENUE = "UPDATE VENUES
                                  SET venue_name = N'$safeVenueName',
                                      address = N'$safeAddress',
                                      city = N'$safeCity',
                                      province = N'$safeProvince',
                                      contact_number = N'$safeContactNumber',
                                      description = N'$safeDescription',
                                      venue_path = N'$safeNewPath'
                                  WHERE VENUE_ID = $venueId AND ACCOUNT_ID = $managerId";
            } else {
                $SQL_UPD_VENUE = "UPDATE VENUES
                                  SET venue_name = N'$safeVenueName',
                                      address = N'$safeAddress',
                                      city = N'$safeCity',
                                      province = N'$safeProvince',
                                      contact_number = N'$safeContactNumber',
                                      description = N'$safeDescription'
                                  WHERE VENUE_ID = $venueId AND ACCOUNT_ID = $managerId";
            }

            $stmtUpd = sqlsrv_query($conn, $SQL_UPD_VENUE);
            if ($stmtUpd === false) {
                $errs = sqlsrv_errors();
                $flashMsg  = 'Failed to update venue: ' . ($errs[0]['message'] ?? 'Database error.');
                $flashType = 'danger';
            } else {
                $flashMsg  = 'Venue updated successfully.';
                $flashType = 'success';
            }
        }
    } elseif ($action === 'add_court') {
        $venueId     = (int)($_POST['venue_id'] ?? 0);
        $courtName   = trim($_POST['court_name'] ?? '');
        $courtType   = trim($_POST['court_type'] ?? 'Outdoor');
        $surfaceType = trim($_POST['surface_type'] ?? 'Acrylic Hardcourt');
        $ratePerHour = (float)($_POST['rate_per_hour'] ?? 0);
        $courtImage  = admin_upload_image('court_image', 'uploads/courts', 'court_', 'uploads/defaults/default_court.jpg');

        if ($venueId <= 0 || $courtName === '') {
            $flashMsg  = 'Select a venue and enter a court name.';
            $flashType = 'warning';
        } else {
            $safeCourtName   = str_replace("'", "''", $courtName);
            $safeCourtType   = str_replace("'", "''", $courtType);
            $safeSurfaceType = str_replace("'", "''", $surfaceType);
            $safeCourtImage  = str_replace("'", "''", $courtImage);

            $SQL_INS_COURT = "INSERT INTO COURTS (ACCOUNT_ID, VENUE_ID, court_name, court_type, surface_type, rate_per_hour, court_path, is_active)
                              VALUES ($managerId, $venueId, N'$safeCourtName', N'$safeCourtType', N'$safeSurfaceType', $ratePerHour, N'$safeCourtImage', 1)";
            $stmtC = sqlsrv_query($conn, $SQL_INS_COURT);
            if ($stmtC === false) {
                $errs = sqlsrv_errors();
                $flashMsg  = 'Failed to add court: ' . ($errs[0]['message'] ?? 'Database error.');
                $flashType = 'danger';
            } else {
                $flashMsg  = 'Court added successfully.';
                $flashType = 'success';
            }
        }
    } elseif ($action === 'edit_court') {
        $courtId     = (int)($_POST['court_id'] ?? 0);
        $venueId     = (int)($_POST['venue_id'] ?? 0);
        $courtName   = trim($_POST['court_name'] ?? '');
        $courtType   = trim($_POST['court_type'] ?? 'Outdoor');
        $surfaceType = trim($_POST['surface_type'] ?? 'Acrylic Hardcourt');
        $ratePerHour = (float)($_POST['rate_per_hour'] ?? 0);

        if ($courtId <= 0 || $venueId <= 0 || $courtName === '') {
            $flashMsg  = 'Select a valid court, venue, and court name.';
            $flashType = 'warning';
        } else {
            $safeCourtName   = str_replace("'", "''", $courtName);
            $safeCourtType   = str_replace("'", "''", $courtType);
            $safeSurfaceType = str_replace("'", "''", $surfaceType);

            $hasNewPhoto = !empty($_FILES['court_image']['name']) && (int)($_FILES['court_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
            if ($hasNewPhoto) {
                $newPath     = admin_upload_image('court_image', 'uploads/courts', 'court_', 'uploads/defaults/default_court.jpg');
                $safeNewPath = str_replace("'", "''", $newPath);
                $SQL_UPD_COURT = "UPDATE COURTS
                                  SET VENUE_ID = $venueId,
                                      court_name = N'$safeCourtName',
                                      court_type = N'$safeCourtType',
                                      surface_type = N'$safeSurfaceType',
                                      rate_per_hour = $ratePerHour,
                                      court_path = N'$safeNewPath'
                                  WHERE COURT_ID = $courtId AND ACCOUNT_ID = $managerId";
            } else {
                $SQL_UPD_COURT = "UPDATE COURTS
                                  SET VENUE_ID = $venueId,
                                      court_name = N'$safeCourtName',
                                      court_type = N'$safeCourtType',
                                      surface_type = N'$safeSurfaceType',
                                      rate_per_hour = $ratePerHour
                                  WHERE COURT_ID = $courtId AND ACCOUNT_ID = $managerId";
            }

            $stmtUpdC = sqlsrv_query($conn, $SQL_UPD_COURT);
            if ($stmtUpdC === false) {
                $errs = sqlsrv_errors();
                $flashMsg  = 'Failed to update court: ' . ($errs[0]['message'] ?? 'Database error.');
                $flashType = 'danger';
            } else {
                $flashMsg  = 'Court updated successfully.';
                $flashType = 'success';
            }
        }
    } elseif ($action === 'add_block') {
        $courtId   = (int)($_POST['court_id'] ?? 0);
        $blockDate = trim($_POST['block_date'] ?? '');
        $startHour = (int)($_POST['start_hour'] ?? 8);
        $endHour   = (int)($_POST['end_hour'] ?? 12);
        $reason    = trim($_POST['reason'] ?? 'Maintenance');

        if ($courtId <= 0 || $blockDate === '' || $endHour <= $startHour) {
            $flashMsg  = 'Select a valid court, date, and end hour after start hour.';
            $flashType = 'warning';
        } else {
            $chkOwn = sqlsrv_query($conn, "SELECT COURT_ID FROM COURTS WHERE COURT_ID = $courtId AND ACCOUNT_ID = $managerId");
            if (!$chkOwn || !sqlsrv_fetch_array($chkOwn, SQLSRV_FETCH_ASSOC)) {
                $flashMsg  = 'Invalid court selection.';
                $flashType = 'danger';
            } else {
                $safeBlockDate = str_replace("'", "''", $blockDate);
                $safeReason    = str_replace("'", "''", $reason);
                $SQL_INS_BLK = "INSERT INTO COURT_BLOCKS (COURT_ID, block_date, start_hour, end_hour, reason)
                                VALUES ($courtId, N'$safeBlockDate', $startHour, $endHour, N'$safeReason')";
                $stmtB = sqlsrv_query($conn, $SQL_INS_BLK);
                if ($stmtB === false) {
                    $errs = sqlsrv_errors();
                    $flashMsg  = 'Failed to block hours: ' . ($errs[0]['message'] ?? 'Database error.');
                    $flashType = 'danger';
                } else {
                    $flashMsg  = 'Court hours blocked.';
                    $flashType = 'success';
                }
            }
        }
    } elseif ($action === 'walk_in_rent') {
        $courtId       = (int)($_POST['court_id'] ?? 0);
        $bookingDate   = trim($_POST['booking_date'] ?? date('Y-m-d'));
        $startHour     = (int)($_POST['start_hour'] ?? 8);
        $durationHours = max(1, (int)($_POST['duration_hours'] ?? 1));

        $SQL_RATE = "SELECT rate_per_hour FROM COURTS WHERE COURT_ID = $courtId AND ACCOUNT_ID = $managerId";
        $stmtRate = sqlsrv_query($conn, $SQL_RATE);
        $rateRow  = $stmtRate ? sqlsrv_fetch_array($stmtRate, SQLSRV_FETCH_ASSOC) : null;
        $rate     = (float)($rateRow['rate_per_hour'] ?? 0);
        $total    = $rate * $durationHours;

        $safeBookingDate = str_replace("'", "''", $bookingDate);
        $SQL_INS_RENT = "INSERT INTO BOOKINGS (ACCOUNT_ID, COURT_ID, booking_date, start_hour, duration_hours, total_amount, status)
                         VALUES ($managerId, $courtId, N'$safeBookingDate', $startHour, $durationHours, $total, 'confirmed')";
        $stmtR = sqlsrv_query($conn, $SQL_INS_RENT);
        if ($stmtR === false) {
            $errs = sqlsrv_errors();
            $flashMsg  = 'Failed to log rental: ' . ($errs[0]['message'] ?? 'Database error.');
            $flashType = 'danger';
        } else {
            $flashMsg  = 'Walk-in rental logged.';
            $flashType = 'success';
        }
    } elseif ($action === 'add_open_play') {
        $courtId     = (int)($_POST['court_id'] ?? 0);
        $title       = trim($_POST['title'] ?? '');
        $playDate    = trim($_POST['play_date'] ?? '');
        $startHour   = (int)($_POST['start_hour'] ?? 8);
        $endHour     = (int)($_POST['end_hour'] ?? 10);
        $maxSlots    = (int)($_POST['max_slots'] ?? 8);
        $feePerSlot  = (float)($_POST['fee_per_slot'] ?? 150);
        $skillReq    = trim($_POST['skill_requirement'] ?? 'All Levels');

        $safeTitle    = str_replace("'", "''", $title);
        $safePlayDate = str_replace("'", "''", $playDate);
        $safeSkillReq = str_replace("'", "''", $skillReq);

        $SQL_INS_OP = "INSERT INTO OPEN_PLAYS (COURT_ID, ACCOUNT_ID, title, play_date, start_hour, end_hour, max_slots, fee_per_slot, skill_requirement, status)
                       VALUES ($courtId, $managerId, N'$safeTitle', N'$safePlayDate', $startHour, $endHour, $maxSlots, $feePerSlot, N'$safeSkillReq', 'open')";
        $stmtOp = sqlsrv_query($conn, $SQL_INS_OP);
        if ($stmtOp === false) {
            $errs = sqlsrv_errors();
            $flashMsg  = 'Failed to post Open Play: ' . ($errs[0]['message'] ?? 'Database error.');
            $flashType = 'danger';
        } else {
            $flashMsg  = 'Open Play session posted.';
            $flashType = 'success';
        }
    }
}

$calMonth = isset($_GET['month']) ? max(1, min(12, (int)$_GET['month'])) : (int)date('n');
$calYear  = isset($_GET['year'])  ? max(2020, min(2035, (int)$_GET['year'])) : (int)date('Y');

//Manager Profile
$managerFullName   = $_SESSION['username'] ?? 'Venue Manager';
$managerAvatarPath = 'uploads/defaults/default_avatar.png';
$SQL_MGR = "SELECT username, full_name, avatar_path FROM ACCOUNT WHERE ACCOUNT_ID = $managerId";
$stmtMgr = sqlsrv_query($conn, $SQL_MGR);
if ($stmtMgr && ($mgrRow = sqlsrv_fetch_array($stmtMgr, SQLSRV_FETCH_ASSOC))) {
    if (!empty($mgrRow['full_name'])) {
        $managerFullName = $mgrRow['full_name'];
    } elseif (!empty($mgrRow['username'])) {
        $managerFullName = $mgrRow['username'];
    }
    if (!empty($mgrRow['avatar_path'])) {
        $managerAvatarPath = $mgrRow['avatar_path'];
    }
}

//Venues
$SQL_MY_VENUES = "SELECT * FROM VENUES WHERE ACCOUNT_ID = $managerId ORDER BY VENUE_ID DESC";
$stmtVenues = sqlsrv_query($conn, $SQL_MY_VENUES);
if ($stmtVenues) {
    while ($r = sqlsrv_fetch_array($stmtVenues, SQLSRV_FETCH_ASSOC)) {
        $myVenues[] = $r;
    }
}

//Courts
$SQL_MY_COURTS = "SELECT C.*, V.venue_name
                  FROM COURTS C
                  JOIN VENUES V ON C.VENUE_ID = V.VENUE_ID
                  WHERE C.ACCOUNT_ID = $managerId
                  ORDER BY V.venue_name ASC, C.court_name ASC";
$stmtCourts = sqlsrv_query($conn, $SQL_MY_COURTS);
if ($stmtCourts) {
    while ($r = sqlsrv_fetch_array($stmtCourts, SQLSRV_FETCH_ASSOC)) {
        $myCourts[] = $r;
    }
}

//Court Blocks
$SQL_MY_BLOCKS = "SELECT CB.*, C.court_name
                  FROM COURT_BLOCKS CB
                  JOIN COURTS C ON CB.COURT_ID = C.COURT_ID
                  WHERE C.ACCOUNT_ID = $managerId
                  ORDER BY CB.block_date DESC, CB.start_hour ASC";
$stmtBlocks = sqlsrv_query($conn, $SQL_MY_BLOCKS);
if ($stmtBlocks) {
    while ($r = sqlsrv_fetch_array($stmtBlocks, SQLSRV_FETCH_ASSOC)) {
        if ($r['block_date'] instanceof DateTime) {
            $r['block_date'] = $r['block_date']->format('Y-m-d');
        }
        $myBlocks[] = $r;
    }
}

//Rentals
$SQL_MY_RENTALS = "SELECT B.*, C.court_name, A.username
                   FROM BOOKINGS B
                   JOIN COURTS C ON B.COURT_ID = C.COURT_ID
                   JOIN ACCOUNT A ON B.ACCOUNT_ID = A.ACCOUNT_ID
                   WHERE C.ACCOUNT_ID = $managerId AND B.status <> 'cancelled'
                   ORDER BY B.booking_date DESC, B.start_hour ASC";
$stmtRentals = sqlsrv_query($conn, $SQL_MY_RENTALS);
if ($stmtRentals) {
    while ($r = sqlsrv_fetch_array($stmtRentals, SQLSRV_FETCH_ASSOC)) {
        if ($r['booking_date'] instanceof DateTime) {
            $r['booking_date'] = $r['booking_date']->format('Y-m-d');
        }
        $myRentals[] = $r;
    }
}

//Open Plays
$SQL_MY_OP = "SELECT OP.*, C.court_name
              FROM OPEN_PLAYS OP
              JOIN COURTS C ON OP.COURT_ID = C.COURT_ID
              WHERE C.ACCOUNT_ID = $managerId
              ORDER BY OP.play_date DESC, OP.start_hour ASC";
$stmtOp = sqlsrv_query($conn, $SQL_MY_OP);
if ($stmtOp) {
    while ($r = sqlsrv_fetch_array($stmtOp, SQLSRV_FETCH_ASSOC)) {
        if ($r['play_date'] instanceof DateTime) {
            $r['play_date'] = $r['play_date']->format('Y-m-d');
        }
        $myOpenPlays[] = $r;
    }
}

$showAdminClock = true;
$pageTitle      = 'Manager Dashboard';
include 'header.php';
include 'admin_main.php';
include 'footer.php';
?>