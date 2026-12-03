<?php
require_once 'check.php';
require_once 'connect.php';
require_role('manager');

$managerId = (int)$_SESSION['account_id'];
$flashMsg = '';
$flashType = 'info';

$myVenues = [];
$myCourts = [];
$myBlocks = [];
$myRentals = [];
$myOpenPlays = [];
$recentActivity = [];

function admin_upload_image($fieldName, $folder, $prefix, $fallback) {
    $fileErr = UPLOAD_ERR_NO_FILE;
    if (isset($_FILES[$fieldName]['error'])) {
        $fileErr = (int)$_FILES[$fieldName]['error'];
    }
    if (empty($_FILES[$fieldName]['name']) || $fileErr !== UPLOAD_ERR_OK) {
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
    $action = '';
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
    }

    if ($action === 'add_venue') {
        $venueName = '';
        if (isset($_POST['venue_name'])) {
            $venueName = trim($_POST['venue_name']);
        }
        $city = '';
        if (isset($_POST['city'])) {
            $city = trim($_POST['city']);
        }
        $province = '';
        if (isset($_POST['province'])) {
            $province = trim($_POST['province']);
        }
        $address = '';
        if (isset($_POST['address'])) {
            $address = trim($_POST['address']);
        }
        $contactNumber = '';
        if (isset($_POST['contact_number'])) {
            $contactNumber = trim($_POST['contact_number']);
        }
        $description = '';
        if (isset($_POST['description'])) {
            $description = trim($_POST['description']);
        }
        $venueImage = admin_upload_image('venue_image', 'uploads/venues', 'venue_', 'uploads/defaults/default_venue.jpg');

        if ($venueName === '' || $city === '') {
            $flashMsg = 'Venue Name and City are required.';
            $flashType = 'warning';
        } else {
            $sqlInsVenue = "INSERT INTO VENUES (ACCOUNT_ID, venue_name, address, city, province, contact_number, description, venue_path, is_active)
                            VALUES ($managerId, N'$venueName', N'$address', N'$city', N'$province', N'$contactNumber', N'$description', N'$venueImage', 1)";
            $resultInsVenue = sqlsrv_query($conn, $sqlInsVenue);
            if ($resultInsVenue === false) {
                $errs = sqlsrv_errors();
                $errText = 'Database error.';
                if ($errs && isset($errs[0]['message'])) {
                    $errText = $errs[0]['message'];
                }
                $flashMsg = 'Failed to add venue: ' . $errText;
                $flashType = 'danger';
            } else {
                $flashMsg = 'Venue added successfully.';
                $flashType = 'success';
            }
        }
    } elseif ($action === 'edit_venue') {
        $venueId = 0;
        if (isset($_POST['venue_id'])) {
            $venueId = (int)$_POST['venue_id'];
        }
        $venueName = '';
        if (isset($_POST['venue_name'])) {
            $venueName = trim($_POST['venue_name']);
        }
        $city = '';
        if (isset($_POST['city'])) {
            $city = trim($_POST['city']);
        }
        $province = '';
        if (isset($_POST['province'])) {
            $province = trim($_POST['province']);
        }
        $address = '';
        if (isset($_POST['address'])) {
            $address = trim($_POST['address']);
        }
        $contactNumber = '';
        if (isset($_POST['contact_number'])) {
            $contactNumber = trim($_POST['contact_number']);
        }
        $description = '';
        if (isset($_POST['description'])) {
            $description = trim($_POST['description']);
        }

        if ($venueId <= 0 || $venueName === '' || $city === '') {
            $flashMsg = 'Venue ID, Venue Name, and City are required.';
            $flashType = 'warning';
        } else {
            $venueErr = UPLOAD_ERR_NO_FILE;
            if (isset($_FILES['venue_image']['error'])) {
                $venueErr = (int)$_FILES['venue_image']['error'];
            }
            $hasNewPhoto = !empty($_FILES['venue_image']['name']) && $venueErr === UPLOAD_ERR_OK;
            if ($hasNewPhoto) {
                $newPath = admin_upload_image('venue_image', 'uploads/venues', 'venue_', 'uploads/defaults/default_venue.jpg');
                $sqlUpdVenue = "UPDATE VENUES
                                SET venue_name = N'$venueName',
                                    address = N'$address',
                                    city = N'$city',
                                    province = N'$province',
                                    contact_number = N'$contactNumber',
                                    description = N'$description',
                                    venue_path = N'$newPath'
                                WHERE VENUE_ID = $venueId AND ACCOUNT_ID = $managerId";
            } else {
                $sqlUpdVenue = "UPDATE VENUES
                                SET venue_name = N'$venueName',
                                    address = N'$address',
                                    city = N'$city',
                                    province = N'$province',
                                    contact_number = N'$contactNumber',
                                    description = N'$description'
                                WHERE VENUE_ID = $venueId AND ACCOUNT_ID = $managerId";
            }

            $resultUpdVenue = sqlsrv_query($conn, $sqlUpdVenue);
            if ($resultUpdVenue === false) {
                $errs = sqlsrv_errors();
                $errText = 'Database error.';
                if ($errs && isset($errs[0]['message'])) {
                    $errText = $errs[0]['message'];
                }
                $flashMsg = 'Failed to update venue: ' . $errText;
                $flashType = 'danger';
            } else {
                $flashMsg = 'Venue updated successfully.';
                $flashType = 'success';
            }
        }
    } elseif ($action === 'add_court') {
        $venueId = 0;
        if (isset($_POST['venue_id'])) {
            $venueId = (int)$_POST['venue_id'];
        }
        $courtName = '';
        if (isset($_POST['court_name'])) {
            $courtName = trim($_POST['court_name']);
        }
        $courtType = 'Outdoor';
        if (isset($_POST['court_type'])) {
            $courtType = trim($_POST['court_type']);
        }
        $surfaceType = 'Acrylic Hardcourt';
        if (isset($_POST['surface_type'])) {
            $surfaceType = trim($_POST['surface_type']);
        }
        $ratePerHour = 0.0;
        if (isset($_POST['rate_per_hour'])) {
            $ratePerHour = (float)$_POST['rate_per_hour'];
        }
        $courtImage = admin_upload_image('court_image', 'uploads/courts', 'court_', 'uploads/defaults/default_court.jpg');

        if ($venueId <= 0 || $courtName === '') {
            $flashMsg = 'Select a venue and enter a court name.';
            $flashType = 'warning';
        } else {
            $sqlInsCourt = "INSERT INTO COURTS (ACCOUNT_ID, VENUE_ID, court_name, court_type, surface_type, rate_per_hour, court_path, is_active)
                            VALUES ($managerId, $venueId, N'$courtName', N'$courtType', N'$surfaceType', $ratePerHour, N'$courtImage', 1)";
            $resultInsCourt = sqlsrv_query($conn, $sqlInsCourt);
            if ($resultInsCourt === false) {
                $errs = sqlsrv_errors();
                $errText = 'Database error.';
                if ($errs && isset($errs[0]['message'])) {
                    $errText = $errs[0]['message'];
                }
                $flashMsg = 'Failed to add court: ' . $errText;
                $flashType = 'danger';
            } else {
                $flashMsg = 'Court added successfully.';
                $flashType = 'success';
            }
        }
    } elseif ($action === 'edit_court') {
        $courtId = 0;
        if (isset($_POST['court_id'])) {
            $courtId = (int)$_POST['court_id'];
        }
        $venueId = 0;
        if (isset($_POST['venue_id'])) {
            $venueId = (int)$_POST['venue_id'];
        }
        $courtName = '';
        if (isset($_POST['court_name'])) {
            $courtName = trim($_POST['court_name']);
        }
        $courtType = 'Outdoor';
        if (isset($_POST['court_type'])) {
            $courtType = trim($_POST['court_type']);
        }
        $surfaceType = 'Acrylic Hardcourt';
        if (isset($_POST['surface_type'])) {
            $surfaceType = trim($_POST['surface_type']);
        }
        $ratePerHour = 0.0;
        if (isset($_POST['rate_per_hour'])) {
            $ratePerHour = (float)$_POST['rate_per_hour'];
        }

        if ($courtId <= 0 || $venueId <= 0 || $courtName === '') {
            $flashMsg = 'Select a valid court, venue, and court name.';
            $flashType = 'warning';
        } else {
            $courtErr = UPLOAD_ERR_NO_FILE;
            if (isset($_FILES['court_image']['error'])) {
                $courtErr = (int)$_FILES['court_image']['error'];
            }
            $hasNewPhoto = !empty($_FILES['court_image']['name']) && $courtErr === UPLOAD_ERR_OK;
            if ($hasNewPhoto) {
                $newPath = admin_upload_image('court_image', 'uploads/courts', 'court_', 'uploads/defaults/default_court.jpg');
                $sqlUpdCourt = "UPDATE COURTS
                                SET VENUE_ID = $venueId,
                                    court_name = N'$courtName',
                                    court_type = N'$courtType',
                                    surface_type = N'$surfaceType',
                                    rate_per_hour = $ratePerHour,
                                    court_path = N'$newPath'
                                WHERE COURT_ID = $courtId AND ACCOUNT_ID = $managerId";
            } else {
                $sqlUpdCourt = "UPDATE COURTS
                                SET VENUE_ID = $venueId,
                                    court_name = N'$courtName',
                                    court_type = N'$courtType',
                                    surface_type = N'$surfaceType',
                                    rate_per_hour = $ratePerHour
                                WHERE COURT_ID = $courtId AND ACCOUNT_ID = $managerId";
            }

            $resultUpdCourt = sqlsrv_query($conn, $sqlUpdCourt);
            if ($resultUpdCourt === false) {
                $errs = sqlsrv_errors();
                $errText = 'Database error.';
                if ($errs && isset($errs[0]['message'])) {
                    $errText = $errs[0]['message'];
                }
                $flashMsg = 'Failed to update court: ' . $errText;
                $flashType = 'danger';
            } else {
                $flashMsg = 'Court updated successfully.';
                $flashType = 'success';
            }
        }
    } elseif ($action === 'add_block') {
        $courtId = 0;
        if (isset($_POST['court_id'])) {
            $courtId = (int)$_POST['court_id'];
        }
        $blockDate = '';
        if (isset($_POST['block_date'])) {
            $blockDate = trim($_POST['block_date']);
        }
        $startHour = 8;
        if (isset($_POST['start_hour'])) {
            $startHour = (int)$_POST['start_hour'];
        }
        $endHour = 12;
        if (isset($_POST['end_hour'])) {
            $endHour = (int)$_POST['end_hour'];
        }
        $reason = 'Maintenance';
        if (isset($_POST['reason'])) {
            $reason = trim($_POST['reason']);
        }

        if ($courtId <= 0 || $blockDate === '' || $endHour <= $startHour) {
            $flashMsg = 'Select a valid court, date, and end hour after start hour.';
            $flashType = 'warning';
        } else {
            $sqlChkOwn = "SELECT COURT_ID FROM COURTS WHERE COURT_ID = $courtId AND ACCOUNT_ID = $managerId";
            $resultChkOwn = sqlsrv_query($conn, $sqlChkOwn);
            $owned = null;
            if ($resultChkOwn) {
                $owned = sqlsrv_fetch_array($resultChkOwn, SQLSRV_FETCH_ASSOC);
            }
            if (!$owned) {
                $flashMsg = 'Invalid court selection.';
                $flashType = 'danger';
            } else {
                $sqlInsBlk = "INSERT INTO COURT_BLOCKS (COURT_ID, block_date, start_hour, end_hour, reason)
                              VALUES ($courtId, N'$blockDate', $startHour, $endHour, N'$reason')";
                $resultInsBlk = sqlsrv_query($conn, $sqlInsBlk);
                if ($resultInsBlk === false) {
                    $errs = sqlsrv_errors();
                    $errText = 'Database error.';
                    if ($errs && isset($errs[0]['message'])) {
                        $errText = $errs[0]['message'];
                    }
                    $flashMsg = 'Failed to block hours: ' . $errText;
                    $flashType = 'danger';
                } else {
                    $flashMsg = 'Court hours blocked.';
                    $flashType = 'success';
                }
            }
        }
    } elseif ($action === 'walk_in_rent') {
        $courtId = 0;
        if (isset($_POST['court_id'])) {
            $courtId = (int)$_POST['court_id'];
        }
        $bookingDate = date('Y-m-d');
        if (isset($_POST['booking_date']) && $_POST['booking_date'] !== '') {
            $bookingDate = trim($_POST['booking_date']);
        }
        $startHour = 8;
        if (isset($_POST['start_hour'])) {
            $startHour = (int)$_POST['start_hour'];
        }
        $durationHours = 1;
        if (isset($_POST['duration_hours']) && (int)$_POST['duration_hours'] > 1) {
            $durationHours = (int)$_POST['duration_hours'];
        }

        $sqlRate = "SELECT rate_per_hour FROM COURTS WHERE COURT_ID = $courtId AND ACCOUNT_ID = $managerId";
        $resultRate = sqlsrv_query($conn, $sqlRate);
        $rateRow = null;
        if ($resultRate) {
            $rateRow = sqlsrv_fetch_array($resultRate, SQLSRV_FETCH_ASSOC);
        }
        $rate = 0.0;
        if ($rateRow && isset($rateRow['rate_per_hour'])) {
            $rate = (float)$rateRow['rate_per_hour'];
        }
        $total = $rate * $durationHours;

        $sqlInsRent = "INSERT INTO BOOKINGS (ACCOUNT_ID, COURT_ID, booking_date, start_hour, duration_hours, total_amount, status)
                       VALUES ($managerId, $courtId, N'$bookingDate', $startHour, $durationHours, $total, 'confirmed')";
        $resultInsRent = sqlsrv_query($conn, $sqlInsRent);
        if ($resultInsRent === false) {
            $errs = sqlsrv_errors();
            $errText = 'Database error.';
            if ($errs && isset($errs[0]['message'])) {
                $errText = $errs[0]['message'];
            }
            $flashMsg = 'Failed to log rental: ' . $errText;
            $flashType = 'danger';
        } else {
            $flashMsg = 'Walk-in rental logged.';
            $flashType = 'success';
        }
    } elseif ($action === 'add_open_play') {
        $courtId = 0;
        if (isset($_POST['court_id'])) {
            $courtId = (int)$_POST['court_id'];
        }
        $title = '';
        if (isset($_POST['title'])) {
            $title = trim($_POST['title']);
        }
        $playDate = '';
        if (isset($_POST['play_date'])) {
            $playDate = trim($_POST['play_date']);
        }
        $startHour = 8;
        if (isset($_POST['start_hour'])) {
            $startHour = (int)$_POST['start_hour'];
        }
        $endHour = 10;
        if (isset($_POST['end_hour'])) {
            $endHour = (int)$_POST['end_hour'];
        }
        $maxSlots = 8;
        if (isset($_POST['max_slots'])) {
            $maxSlots = (int)$_POST['max_slots'];
        }
        $feePerSlot = 150.0;
        if (isset($_POST['fee_per_slot'])) {
            $feePerSlot = (float)$_POST['fee_per_slot'];
        }
        $skillReq = 'All Levels';
        if (isset($_POST['skill_requirement'])) {
            $skillReq = trim($_POST['skill_requirement']);
        }

        $sqlInsOp = "INSERT INTO OPEN_PLAYS (COURT_ID, ACCOUNT_ID, title, play_date, start_hour, end_hour, max_slots, fee_per_slot, skill_requirement, status)
                     VALUES ($courtId, $managerId, N'$title', N'$playDate', $startHour, $endHour, $maxSlots, $feePerSlot, N'$skillReq', 'open')";
        $resultInsOp = sqlsrv_query($conn, $sqlInsOp);
        if ($resultInsOp === false) {
            $errs = sqlsrv_errors();
            $errText = 'Database error.';
            if ($errs && isset($errs[0]['message'])) {
                $errText = $errs[0]['message'];
            }
            $flashMsg = 'Failed to post Open Play: ' . $errText;
            $flashType = 'danger';
        } else {
            $flashMsg = 'Open Play session posted.';
            $flashType = 'success';
        }
    }
}

$calMonth = (int)date('n');
if (isset($_GET['month'])) {
    $calMonth = max(1, min(12, (int)$_GET['month']));
}
$calYear = (int)date('Y');
if (isset($_GET['year'])) {
    $calYear = max(2020, min(2035, (int)$_GET['year']));
}

$managerFullName = 'Venue Manager';
if (isset($_SESSION['username']) && $_SESSION['username'] !== '') {
    $managerFullName = (string)$_SESSION['username'];
}
$managerAvatarPath = 'uploads/defaults/default_avatar.png';

$sqlMgr = "SELECT A.username, P.first_name, P.last_name, P.profile_path
           FROM ACCOUNT A
           LEFT JOIN PROFILE P ON A.ACCOUNT_ID = P.ACCOUNT_ID
           WHERE A.ACCOUNT_ID = $managerId";
$resultMgr = sqlsrv_query($conn, $sqlMgr);
if ($resultMgr) {
    $mgrRow = sqlsrv_fetch_array($resultMgr, SQLSRV_FETCH_ASSOC);
    if ($mgrRow) {
        $fn = '';
        if (isset($mgrRow['first_name'])) {
            $fn = trim((string)$mgrRow['first_name']);
        }
        $ln = '';
        if (isset($mgrRow['last_name'])) {
            $ln = trim((string)$mgrRow['last_name']);
        }
        $fullName = trim($fn . ' ' . $ln);
        if ($fullName !== '') {
            $managerFullName = $fullName;
        } elseif (!empty($mgrRow['username'])) {
            $managerFullName = (string)$mgrRow['username'];
        }
        if (!empty($mgrRow['profile_path'])) {
            $managerAvatarPath = (string)$mgrRow['profile_path'];
        }
    }
}

$sqlMyVenues = "SELECT * FROM VENUES WHERE ACCOUNT_ID = $managerId ORDER BY VENUE_ID DESC";
$resultMyVenues = sqlsrv_query($conn, $sqlMyVenues);
if ($resultMyVenues) {
    while ($r = sqlsrv_fetch_array($resultMyVenues, SQLSRV_FETCH_ASSOC)) {
        $myVenues[] = $r;
    }
}

$sqlMyCourts = "SELECT C.*, V.venue_name
                FROM COURTS C
                JOIN VENUES V ON C.VENUE_ID = V.VENUE_ID
                WHERE C.ACCOUNT_ID = $managerId
                ORDER BY V.venue_name ASC, C.court_name ASC";
$resultMyCourts = sqlsrv_query($conn, $sqlMyCourts);
if ($resultMyCourts) {
    while ($r = sqlsrv_fetch_array($resultMyCourts, SQLSRV_FETCH_ASSOC)) {
        $myCourts[] = $r;
    }
}

$sqlMyBlocks = "SELECT CB.*, C.court_name
                FROM COURT_BLOCKS CB
                JOIN COURTS C ON CB.COURT_ID = C.COURT_ID
                WHERE C.ACCOUNT_ID = $managerId
                ORDER BY CB.block_date DESC, CB.start_hour ASC";
$resultMyBlocks = sqlsrv_query($conn, $sqlMyBlocks);
if ($resultMyBlocks) {
    while ($r = sqlsrv_fetch_array($resultMyBlocks, SQLSRV_FETCH_ASSOC)) {
        if ($r['block_date'] instanceof DateTime) {
            $r['block_date'] = $r['block_date']->format('Y-m-d');
        }
        $myBlocks[] = $r;
    }
}

$sqlMyRentals = "SELECT B.*, C.court_name, A.username
                 FROM BOOKINGS B
                 JOIN COURTS C ON B.COURT_ID = C.COURT_ID
                 JOIN ACCOUNT A ON B.ACCOUNT_ID = A.ACCOUNT_ID
                 WHERE C.ACCOUNT_ID = $managerId AND B.status <> 'cancelled'
                 ORDER BY B.booking_date DESC, B.start_hour ASC";
$resultMyRentals = sqlsrv_query($conn, $sqlMyRentals);
if ($resultMyRentals) {
    while ($r = sqlsrv_fetch_array($resultMyRentals, SQLSRV_FETCH_ASSOC)) {
        if ($r['booking_date'] instanceof DateTime) {
            $r['booking_date'] = $r['booking_date']->format('Y-m-d');
        }
        $myRentals[] = $r;
    }
}

$sqlMyOp = "SELECT OP.*, C.court_name,
            ISNULL((SELECT SUM(R.slots_reserved) FROM OPEN_PLAY_ROSTER R WHERE R.OPENPLAY_ID = OP.OPENPLAY_ID), 0) AS booked_slots
            FROM OPEN_PLAYS OP
            JOIN COURTS C ON OP.COURT_ID = C.COURT_ID
            WHERE C.ACCOUNT_ID = $managerId
            ORDER BY OP.play_date DESC, OP.start_hour ASC";
$resultMyOp = sqlsrv_query($conn, $sqlMyOp);
if ($resultMyOp) {
    while ($r = sqlsrv_fetch_array($resultMyOp, SQLSRV_FETCH_ASSOC)) {
        if ($r['play_date'] instanceof DateTime) {
            $r['play_date'] = $r['play_date']->format('Y-m-d');
        }
        $opId = (int)$r['OPENPLAY_ID'];
        $r['roster'] = [];

        $sqlRoster = "SELECT R.ACCOUNT_ID, R.slots_reserved, R.total_paid, A.username, P.first_name, P.last_name, P.skill_level
                      FROM OPEN_PLAY_ROSTER R
                      JOIN ACCOUNT A ON R.ACCOUNT_ID = A.ACCOUNT_ID
                      LEFT JOIN PROFILE P ON A.ACCOUNT_ID = P.ACCOUNT_ID
                      WHERE R.OPENPLAY_ID = $opId
                      ORDER BY R.ACCOUNT_ID ASC";
        $resultRoster = sqlsrv_query($conn, $sqlRoster);
        if ($resultRoster) {
            while ($mRow = sqlsrv_fetch_array($resultRoster, SQLSRV_FETCH_ASSOC)) {
                $playerLabel = (string)$mRow['username'];
                $fn = '';
                if (isset($mRow['first_name'])) {
                    $fn = trim((string)$mRow['first_name']);
                }
                $ln = '';
                if (isset($mRow['last_name'])) {
                    $ln = trim((string)$mRow['last_name']);
                }
                $fullName = trim($fn . ' ' . $ln);
                if ($fullName !== '') {
                    $playerLabel = $fullName . ' (@' . $mRow['username'] . ')';
                }
                $mRow['player_label'] = $playerLabel;
                $r['roster'][] = $mRow;
            }
        }

        $myOpenPlays[] = $r;
    }
}

$showAdminClock = true;
$pageTitle = 'Manager Dashboard';
include 'header.php';
include 'admin_main.php';
include 'footer.php';
?>