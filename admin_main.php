<?php
if (!isset($myVenues) || !is_array($myVenues)) {
    $myVenues = [];
}
if (!isset($myCourts) || !is_array($myCourts)) {
    $myCourts = [];
}
if (!isset($myBlocks) || !is_array($myBlocks)) {
    $myBlocks = [];
}
if (!isset($myRentals) || !is_array($myRentals)) {
    $myRentals = [];
}
if (!isset($myOpenPlays) || !is_array($myOpenPlays)) {
    $myOpenPlays = [];
}
if (!isset($recentActivity) || !is_array($recentActivity)) {
    $recentActivity = [];
}
if (!isset($flashMsg)) {
    $flashMsg = '';
} else {
    $flashMsg = (string)$flashMsg;
}
if (!isset($flashType)) {
    $flashType = 'info';
} else {
    $flashType = (string)$flashType;
}

$managerDisplay = 'Venue Manager';
if (isset($managerFullName) && $managerFullName !== '') {
    $managerDisplay = (string)$managerFullName;
} elseif (isset($_SESSION['username']) && $_SESSION['username'] !== '') {
    $managerDisplay = (string)$_SESSION['username'];
}

$avatarRaw = '';
if (isset($managerAvatarPath)) {
    $avatarRaw = $managerAvatarPath;
}
$managerAvatar = get_image($avatarRaw, 'uploads/defaults/default_avatar.png');

if (!isset($calMonth)) {
    $calMonth = (int)date('n');
} else {
    $calMonth = (int)$calMonth;
}
if (!isset($calYear)) {
    $calYear = (int)date('Y');
} else {
    $calYear = (int)$calYear;
}

$calFirstTs  = mktime(0, 0, 0, $calMonth, 1, $calYear);
$calDays     = (int)date('t', $calFirstTs);
$calStartDow = (int)date('w', $calFirstTs);

$prevCalMonth = $calMonth - 1;
$prevCalYear  = $calYear;
if ($calMonth === 1) {
    $prevCalMonth = 12;
    $prevCalYear  = $calYear - 1;
}

$nextCalMonth = $calMonth + 1;
$nextCalYear  = $calYear;
if ($calMonth === 12) {
    $nextCalMonth = 1;
    $nextCalYear  = $calYear + 1;
}

$rentalTotal    = 0.0;
$openPlayTotal  = 0.0;
$activeCourts   = 0;
$currentHour    = (int)date('G');
$todayDate      = date('Y-m-d');
$courtsInUseNow = 0;
$usedCourtIds   = [];

foreach ($myCourts as $c) {
    if (!empty($c['is_active'])) {
        $activeCourts++;
    }
}

$calEvents = [];
foreach ($myRentals as $r) {
    $rAmount = 0.0;
    if (isset($r['total_amount'])) {
        $rAmount = (float)$r['total_amount'];
    }
    $rentalTotal += $rAmount;

    $rDateRaw = '';
    if (isset($r['booking_date'])) {
        $rDateRaw = (string)$r['booking_date'];
    }
    $d = substr($rDateRaw, 0, 10);

    $sh = 0;
    if (isset($r['start_hour'])) {
        $sh = (int)$r['start_hour'];
    }
    $dur = 1;
    if (isset($r['duration_hours']) && (int)$r['duration_hours'] > 1) {
        $dur = (int)$r['duration_hours'];
    }
    $eh = $sh + $dur;

    if ($d === $todayDate && $currentHour >= $sh && $currentHour < $eh) {
        $cid = 0;
        if (isset($r['COURT_ID'])) {
            $cid = (int)$r['COURT_ID'];
        }
        if ($cid > 0 && !isset($usedCourtIds[$cid])) {
            $usedCourtIds[$cid] = true;
            $courtsInUseNow++;
        }
    }
    if ($d !== '') {
        $rCourt = 'Court';
        if (isset($r['court_name'])) {
            $rCourt = $r['court_name'];
        }
        $rUser = 'Player';
        if (isset($r['username'])) {
            $rUser = $r['username'];
        }
        $calEvents[$d][] = [
            'cls'  => 'bg-primary',
            'text' => format_hour($sh) . ' ' . $rCourt . ' (' . $rUser . ')'
        ];
    }
}

foreach ($myOpenPlays as $op) {
    $opFee = 0.0;
    if (isset($op['fee_per_slot'])) {
        $opFee = (float)$op['fee_per_slot'];
    }
    $opBooked = 0;
    if (isset($op['booked_slots'])) {
        $opBooked = (int)$op['booked_slots'];
    }
    $openPlayTotal += $opFee * $opBooked;

    $opDateRaw = '';
    if (isset($op['play_date'])) {
        $opDateRaw = (string)$op['play_date'];
    }
    $d = substr($opDateRaw, 0, 10);

    $sh = 0;
    if (isset($op['start_hour'])) {
        $sh = (int)$op['start_hour'];
    }
    if ($d !== '') {
        $opTitle = 'Session';
        if (isset($op['title'])) {
            $opTitle = $op['title'];
        }
        $calEvents[$d][] = [
            'cls'  => 'bg-success',
            'text' => format_hour($sh) . ' Open Play: ' . $opTitle
        ];
    }
}

foreach ($myBlocks as $blk) {
    $blkDateRaw = '';
    if (isset($blk['block_date'])) {
        $blkDateRaw = (string)$blk['block_date'];
    }
    $d = substr($blkDateRaw, 0, 10);

    if ($d !== '') {
        $blkLabel = 'Block';
        if (isset($blk['court_name']) && $blk['court_name'] !== '') {
            $blkLabel = $blk['court_name'];
        }
        if (isset($blk['reason']) && $blk['reason'] !== '') {
            $blkLabel = $blk['reason'];
        }
        $calEvents[$d][] = [
            'cls'  => 'bg-danger',
            'text' => 'Blocked: ' . $blkLabel
        ];
    }
}

$monthlyEarnings = $rentalTotal + $openPlayTotal;
$scheduledCount  = count($myRentals) + count($myOpenPlays);
?>
<div class="d-flex flex-grow-1 align-items-start admin-layout-wrap">
    <aside id="adminSidebar" class="p-3 flex-shrink-0">
        <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom border-secondary border-opacity-50">
            <img src="<?php echo htmlspecialchars($managerAvatar); ?>"
                 alt="<?php echo htmlspecialchars($managerDisplay); ?>"
                 class="rounded-circle object-fit-cover border border-2 border-info admin-sidebar-avatar">
            <div class="lh-sm min-w-0">
                <div class="fw-bold small text-white text-truncate" title="<?php echo htmlspecialchars($managerDisplay); ?>">
                    <?php echo htmlspecialchars($managerDisplay); ?>
                </div>
                <a href="profile.php" class="text-info text-decoration-none admin-profile-link">View / Edit Profile &rarr;</a>
            </div>
        </div>
        <div class="d-lg-none mb-3 pb-3 border-bottom border-secondary border-opacity-50">
            <div class="text-uppercase fw-semibold text-white-50 mb-2 admin-sidebar-section-label">Pages</div>
            <div class="d-grid gap-1">
                <a class="nav-link" href="index.php">Public Home</a>
                <a class="nav-link" href="admin.php">Manager Dashboard</a>
            </div>
        </div>
        <div class="text-uppercase fw-semibold text-white-50 mb-2 admin-sidebar-section-label">Navigation</div>
        <nav class="nav flex-column gap-1 mb-4">
            <a class="nav-link active d-flex justify-content-between align-items-center" href="#sec-overview">
                <span>Dashboard Overview</span>
                <span>&rsaquo;</span>
            </a>
            <a class="nav-link d-flex justify-content-between align-items-center" href="#sec-venues">
                <span>Venues &amp; Courts</span>
                <span>&rsaquo;</span>
            </a>
            <a class="nav-link d-flex justify-content-between align-items-center" href="#sec-blocks">
                <span>Facility Scheduling</span>
                <span>&rsaquo;</span>
            </a>
            <a class="nav-link d-flex justify-content-between align-items-center" href="#sec-openplay">
                <span>Open Plays</span>
                <span>&rsaquo;</span>
            </a>
            <a class="nav-link d-flex justify-content-between align-items-center" href="#sec-rentals">
                <span>Court Rentals</span>
                <span>&rsaquo;</span>
            </a>
        </nav>

        <div class="text-uppercase fw-semibold text-white-50 mb-2 admin-sidebar-section-label">Quick Actions</div>
        <div class="d-grid gap-2">
            <a href="#sec-venues" class="btn btn-primary btn-sm fw-semibold">+ Add Venue</a>
            <a href="#sec-courts" class="btn btn-outline-light btn-sm fw-semibold">+ Add Court</a>
            <a href="#sec-openplay" class="btn btn-outline-light btn-sm fw-semibold">+ New Open Play</a>
        </div>
    </aside>
    <div id="adminSidebarBackdrop" class="admin-sidebar-backdrop"></div>
    <main class="container-fluid p-4 flex-grow-1">
        <?php if ($flashMsg !== ''): ?>
            <div class="alert alert-<?php echo htmlspecialchars($flashType); ?>"><?php echo htmlspecialchars($flashMsg); ?></div>
        <?php endif; ?>

        <div id="sec-overview" class="mb-4">
            <h1 class="h3 fw-bold mb-0">Dashboard Overview</h1>
            <div class="text-muted small"><?php echo date('l, F j, Y'); ?></div>
        </div>

        <!-- Top 3 KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold text-primary">Monthly Earnings</span>
                        <span class="text-muted small"><?php echo date('F Y', $calFirstTs); ?></span>
                    </div>
                    <div class="h4 fw-bold mb-1">&#8369;<?php echo number_format($monthlyEarnings, 2); ?></div>
                    <div class="text-muted small">
                        Rentals: &#8369;<?php echo number_format($rentalTotal, 2); ?> | Open Play: &#8369;<?php echo number_format($openPlayTotal, 2); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold text-success">Courts In Use Right Now</span>
                        <span class="text-muted small"><?php echo format_hour($currentHour); ?></span>
                    </div>
                    <div class="h4 fw-bold mb-1">
                        <?php echo $courtsInUseNow; ?> <span class="text-muted fw-normal fs-6">/ <?php echo $activeCourts; ?> Active</span>
                    </div>
                    <div class="text-muted small"><?php echo count($myVenues); ?> Registered Venues</div>
                </div>
            </div>

            <div class="col-md-4">
                <a href="#sec-openplay" class="text-decoration-none text-reset d-block h-100" title="Jump to Open Sessions">
                    <div class="card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold text-info">Scheduled Activity</span>
                            <span class="text-muted small">All Time</span>
                        </div>
                        <div class="h4 fw-bold mb-1">
                            <?php echo $scheduledCount; ?> <span class="text-muted fw-normal fs-6">Sessions</span>
                        </div>
                        <div class="text-muted small">
                            <?php echo count($myRentals); ?> Rentals &bull; <?php echo count($myOpenPlays); ?> Open Plays
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Middle Row: Facility Schedule Calendar + Recent Bookings & Open Plays -->
        <div class="row g-4 mb-4">
            <div class="col-xl-8">
                <section id="sec-calendar" class="card p-3 p-md-4 h-100">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h2 class="h6 fw-bold mb-0 me-1">Facility Schedule Calendar</h2>
                            <span class="badge bg-primary">Rental</span>
                            <span class="badge bg-success">Open Play</span>
                            <span class="badge bg-danger">Blocked</span>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <a href="admin.php?month=<?php echo $prevCalMonth; ?>&year=<?php echo $prevCalYear; ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">&laquo; Prev</a>
                            <span class="small fw-semibold px-2"><?php echo date('F Y', $calFirstTs); ?></span>
                            <a href="admin.php?month=<?php echo $nextCalMonth; ?>&year=<?php echo $nextCalYear; ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">Next &raquo;</a>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered align-top mb-0 admin-calendar-table">
                            <thead class="table-light text-center small">
                                <tr>
                                    <th class="text-primary">Sun</th>
                                    <th>Mon</th>
                                    <th>Tue</th>
                                    <th>Wed</th>
                                    <th>Thu</th>
                                    <th>Fri</th>
                                    <th>Sat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $dayNum = 1;
                                for ($w = 0; $w < 6; $w++):
                                    if ($dayNum > $calDays) break;
                                ?>
                                    <tr>
                                        <?php for ($dIdx = 0; $dIdx < 7; $dIdx++): ?>
                                            <?php if (($w === 0 && $dIdx < $calStartDow) || $dayNum > $calDays): ?>
                                                <td class="p-1 opacity-50 admin-cal-cell"></td>
                                            <?php else: ?>
                                                <?php
                                                $cellDate = sprintf('%04d-%02d-%02d', $calYear, $calMonth, $dayNum);
                                                $isToday  = ($cellDate === $todayDate);
                                                $items    = [];
                                                if (isset($calEvents[$cellDate])) {
                                                    $items = $calEvents[$cellDate];
                                                }
                                                $todayCls = '';
                                                if ($isToday) {
                                                    $todayCls = 'border-primary border-2 bg-primary bg-opacity-10';
                                                }
                                                $dayCls = 'text-muted';
                                                if ($isToday) {
                                                    $dayCls = 'text-primary';
                                                }
                                                ?>
                                                <td class="p-1 admin-cal-cell <?php echo $todayCls; ?>">
                                                    <div class="small fw-semibold mb-1 <?php echo $dayCls; ?>"><?php echo $dayNum; ?></div>
                                                    <div class="d-flex flex-column gap-1">
                                                        <?php foreach ($items as $ev): ?>
                                                            <span class="badge <?php echo $ev['cls']; ?> text-start text-truncate fw-normal admin-cal-pill"
                                                                  title="<?php echo htmlspecialchars($ev['text']); ?>">
                                                                <?php echo htmlspecialchars($ev['text']); ?>
                                                            </span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </td>
                                                <?php $dayNum++; ?>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="col-xl-4">
                <section class="card p-3 p-md-4 h-100">
                    <h2 class="h6 fw-bold mb-3">Recent Bookings &amp; Open Plays</h2>
                    <?php if (empty($recentActivity) && empty($myRentals) && empty($myOpenPlays)): ?>
                        <p class="text-muted small mb-0">No recent bookings or Open Play activity yet.</p>
                    <?php elseif (!empty($recentActivity)): ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($recentActivity as $act): ?>
                                <?php
                                $actTitle = 'Activity';
                                if (isset($act['title'])) {
                                    $actTitle = $act['title'];
                                }
                                $actMeta = '';
                                if (isset($act['meta'])) {
                                    $actMeta = $act['meta'];
                                }
                                ?>
                                <div class="border rounded p-2 small">
                                    <div class="fw-semibold"><?php echo htmlspecialchars($actTitle); ?></div>
                                    <div class="text-muted"><?php echo htmlspecialchars($actMeta); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach (array_slice($myRentals, 0, 5) as $r): ?>
                                <?php
                                $rCourt = 'Court';
                                if (isset($r['court_name'])) {
                                    $rCourt = $r['court_name'];
                                }
                                $rDate = '';
                                if (isset($r['booking_date'])) {
                                    $rDate = $r['booking_date'];
                                }
                                $rUser = 'Player';
                                if (isset($r['username'])) {
                                    $rUser = $r['username'];
                                }
                                $rAmt = 0.0;
                                if (isset($r['total_amount'])) {
                                    $rAmt = (float)$r['total_amount'];
                                }
                                ?>
                                <div class="border rounded p-2 small d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($rCourt); ?></div>
                                        <div class="text-muted"><?php echo htmlspecialchars($rDate . ' &bull; ' . $rUser); ?></div>
                                    </div>
                                    <span class="badge bg-primary">&#8369;<?php echo number_format($rAmt, 2); ?></span>
                                </div>
                            <?php endforeach; ?>
                            <?php foreach (array_slice($myOpenPlays, 0, 5) as $op): ?>
                                <?php
                                $opTitle = 'Open Play';
                                if (isset($op['title'])) {
                                    $opTitle = $op['title'];
                                }
                                $opDate = '';
                                if (isset($op['play_date'])) {
                                    $opDate = $op['play_date'];
                                }
                                $opHour = 0;
                                if (isset($op['start_hour'])) {
                                    $opHour = $op['start_hour'];
                                }
                                ?>
                                <div class="border rounded p-2 small d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($opTitle); ?></div>
                                        <div class="text-muted"><?php echo htmlspecialchars($opDate . ' &bull; ' . format_hour($opHour)); ?></div>
                                    </div>
                                    <span class="badge bg-success">Open Play</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </div>

        <!--Venues -->
        <section id="sec-venues" class="card p-4 mb-4">
            <h2 class="h5 fw-bold mb-3">Manage Venues</h2>
            <form method="POST" action="admin.php" enctype="multipart/form-data" class="row g-2 mb-4">
                <input type="hidden" name="action" value="add_venue">
                <div class="col-md-3"><input type="text" name="venue_name" class="form-control" placeholder="Venue Name" required></div>
                <div class="col-md-2"><input type="text" name="city" class="form-control" placeholder="City" required></div>
                <div class="col-md-2"><input type="text" name="province" class="form-control" placeholder="Province"></div>
                <div class="col-md-3"><input type="text" name="address" class="form-control" placeholder="Full Address"></div>
                <div class="col-md-2"><input type="file" name="venue_image" class="form-control" accept="image/*"></div>
                <div class="col-md-3"><input type="text" name="contact_number" class="form-control" placeholder="Contact Number"></div>
                <div class="col-md-7"><input type="text" name="description" class="form-control" placeholder="Short Venue Description"></div>
                <div class="col-md-2 d-grid"><button type="submit" class="btn btn-primary">Add Venue</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Venue</th>
                            <th>Location</th>
                            <th>Contact</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myVenues as $v): ?>
                            <?php
                            $vid = (int)$v['VENUE_ID'];
                            $vProv = '';
                            if (!empty($v['province'])) {
                                $vProv = ', ' . $v['province'];
                            }
                            $vContact = '';
                            if (isset($v['contact_number'])) {
                                $vContact = (string)$v['contact_number'];
                            }
                            ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($v['venue_name']); ?></td>
                                <td><?php echo htmlspecialchars($v['city'] . $vProv); ?></td>
                                <td><?php echo htmlspecialchars($vContact); ?></td>
                                <td class="text-end">
                                    <button type="button"
                                            class="btn btn-outline-primary btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editVenueModal<?php echo $vid; ?>">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php foreach ($myVenues as $v): ?>
            <?php
            $vid = (int)$v['VENUE_ID'];
            $vContact = '';
            if (isset($v['contact_number'])) {
                $vContact = (string)$v['contact_number'];
            }
            $vProv = '';
            if (isset($v['province'])) {
                $vProv = (string)$v['province'];
            }
            $vAddr = '';
            if (isset($v['address'])) {
                $vAddr = (string)$v['address'];
            }
            $vDesc = '';
            if (isset($v['description'])) {
                $vDesc = (string)$v['description'];
            }
            ?>
            <div class="modal fade" id="editVenueModal<?php echo $vid; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <form method="POST" action="admin.php" enctype="multipart/form-data" class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">Edit Venue: <?php echo htmlspecialchars($v['venue_name']); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body row g-3">
                            <input type="hidden" name="action" value="edit_venue">
                            <input type="hidden" name="venue_id" value="<?php echo $vid; ?>">

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Venue Name</label>
                                <input type="text" name="venue_name" class="form-control" value="<?php echo htmlspecialchars($v['venue_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Contact Number</label>
                                <input type="text" name="contact_number" class="form-control" value="<?php echo htmlspecialchars($vContact); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">City</label>
                                <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($v['city']); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Province</label>
                                <input type="text" name="province" class="form-control" value="<?php echo htmlspecialchars($vProv); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Replace Banner (Optional)</label>
                                <input type="file" name="venue_image" class="form-control" accept="image/*">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Full Address</label>
                                <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($vAddr); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Description</label>
                                <input type="text" name="description" class="form-control" value="<?php echo htmlspecialchars($vDesc); ?>">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- Courts -->
        <section id="sec-courts" class="card p-4 mb-4">
            <h2 class="h5 fw-bold mb-3">Manage Courts</h2>
            <form method="POST" action="admin.php" enctype="multipart/form-data" class="row g-2 mb-4">
                <input type="hidden" name="action" value="add_court">
                <div class="col-md-3">
                    <select name="venue_id" class="form-select" required>
                        <option value="">Select Venue...</option>
                        <?php foreach ($myVenues as $v): ?>
                            <option value="<?php echo (int)$v['VENUE_ID']; ?>"><?php echo htmlspecialchars($v['venue_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><input type="text" name="court_name" class="form-control" placeholder="Court Name" required></div>
                <div class="col-md-2">
                    <select name="court_type" class="form-select">
                        <option value="Outdoor">Outdoor</option>
                        <option value="Indoor">Indoor</option>
                        <option value="Covered">Covered</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="surface_type" class="form-select">
                        <option value="Acrylic Hardcourt" selected>Acrylic Hardcourt</option>
                        <option value="Wood">Wood</option>
                        <option value="Concrete">Concrete</option>
                        <option value="Asphalt">Asphalt</option>
                        <option value="Sport Court / Modular">Sport Court / Modular</option>
                        <option value="Grass / Turf">Grass / Turf</option>
                    </select>
                </div>
                <div class="col-md-1"><input type="number" step="0.01" name="rate_per_hour" class="form-control" placeholder="Rate" required></div>
                <div class="col-md-2"><input type="file" name="court_image" class="form-control" accept="image/*"></div>
                <div class="col-12 d-flex justify-content-end"><button type="submit" class="btn btn-primary">Add Court</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Court</th>
                            <th>Venue</th>
                            <th>Type</th>
                            <th>Surface</th>
                            <th>Rate / Hr</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myCourts as $c): ?>
                            <?php
                            $cid = (int)$c['COURT_ID'];
                            $cSurf = 'Acrylic Hardcourt';
                            if (!empty($c['surface_type'])) {
                                $cSurf = $c['surface_type'];
                            }
                            $cType = 'Outdoor';
                            if (!empty($c['court_type'])) {
                                $cType = $c['court_type'];
                            }
                            ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($c['court_name']); ?></td>
                                <td><?php echo htmlspecialchars($c['venue_name']); ?></td>
                                <td><?php echo htmlspecialchars($cType); ?></td>
                                <td><?php echo htmlspecialchars($cSurf); ?></td>
                                <td>&#8369;<?php echo number_format((float)$c['rate_per_hour'], 2); ?></td>
                                <td class="text-end">
                                    <button type="button"
                                            class="btn btn-outline-primary btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editCourtModal<?php echo $cid; ?>">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php foreach ($myCourts as $c): ?>
            <?php
            $cid = (int)$c['COURT_ID'];
            $cVenueId = (int)$c['VENUE_ID'];
            $cSurf = 'Acrylic Hardcourt';
            if (!empty($c['surface_type'])) {
                $cSurf = $c['surface_type'];
            }
            $cType = 'Outdoor';
            if (!empty($c['court_type'])) {
                $cType = $c['court_type'];
            }
            ?>
            <div class="modal fade" id="editCourtModal<?php echo $cid; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <form method="POST" action="admin.php" enctype="multipart/form-data" class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">Edit Court: <?php echo htmlspecialchars($c['court_name']); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body row g-3">
                            <input type="hidden" name="action" value="edit_court">
                            <input type="hidden" name="court_id" value="<?php echo $cid; ?>">

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Venue</label>
                                <select name="venue_id" class="form-select" required>
                                    <?php foreach ($myVenues as $v): ?>
                                        <?php $vidOpt = (int)$v['VENUE_ID']; ?>
                                        <option value="<?php echo $vidOpt; ?>" <?php if ($vidOpt === $cVenueId) echo 'selected'; ?>>
                                            <?php echo htmlspecialchars($v['venue_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Court Name</label>
                                <input type="text" name="court_name" class="form-control" value="<?php echo htmlspecialchars($c['court_name']); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Court Type</label>
                                <select name="court_type" class="form-select">
                                    <option value="Outdoor" <?php if ($cType === 'Outdoor') echo 'selected'; ?>>Outdoor</option>
                                    <option value="Indoor" <?php if ($cType === 'Indoor') echo 'selected'; ?>>Indoor</option>
                                    <option value="Covered" <?php if ($cType === 'Covered') echo 'selected'; ?>>Covered</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Surface Type</label>
                                <select name="surface_type" class="form-select">
                                    <option value="Acrylic Hardcourt" <?php if ($cSurf === 'Acrylic Hardcourt') echo 'selected'; ?>>Acrylic Hardcourt</option>
                                    <option value="Wood" <?php if ($cSurf === 'Wood') echo 'selected'; ?>>Wood</option>
                                    <option value="Concrete" <?php if ($cSurf === 'Concrete') echo 'selected'; ?>>Concrete</option>
                                    <option value="Asphalt" <?php if ($cSurf === 'Asphalt') echo 'selected'; ?>>Asphalt</option>
                                    <option value="Sport Court / Modular" <?php if ($cSurf === 'Sport Court / Modular') echo 'selected'; ?>>Sport Court / Modular</option>
                                    <option value="Grass / Turf" <?php if ($cSurf === 'Grass / Turf') echo 'selected'; ?>>Grass / Turf</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Rate / Hr (&#8369;)</label>
                                <input type="number" step="0.01" name="rate_per_hour" class="form-control" value="<?php echo htmlspecialchars((string)$c['rate_per_hour']); ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Replace Court Photo (Optional)</label>
                                <input type="file" name="court_image" class="form-control" accept="image/*">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- Block -->
        <section id="sec-blocks" class="card p-4 mb-4">
            <h2 class="h5 fw-bold mb-3">Block Maintenance / Tournament Hours</h2>
            <form method="POST" action="admin.php" class="row g-2 mb-4">
                <input type="hidden" name="action" value="add_block">
                <div class="col-md-3">
                    <select name="court_id" class="form-select" required>
                        <option value="">Select Court...</option>
                        <?php foreach ($myCourts as $c): ?>
                            <option value="<?php echo (int)$c['COURT_ID']; ?>"><?php echo htmlspecialchars($c['court_name'] . ' (' . $c['venue_name'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><input type="date" name="block_date" class="form-control" required></div>
                <div class="col-md-2">
                    <select name="start_hour" class="form-select">
                        <?php for ($h = 6; $h <= 21; $h++): ?>
                            <option value="<?php echo $h; ?>"><?php echo format_hour($h); ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="end_hour" class="form-select">
                        <?php for ($h = 7; $h <= 22; $h++): ?>
                            <option value="<?php echo $h; ?>"><?php echo format_hour($h); ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2"><input type="text" name="reason" class="form-control" placeholder="Reason" required></div>
                <div class="col-md-1 d-grid"><button type="submit" class="btn btn-primary">Block</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Court</th><th>Date</th><th>Hours</th><th>Reason</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myBlocks as $blk): ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($blk['court_name']); ?></td>
                                <td><?php echo htmlspecialchars($blk['block_date']); ?></td>
                                <td><?php echo format_hour($blk['start_hour']) . ' - ' . format_hour($blk['end_hour']); ?></td>
                                <td><?php echo htmlspecialchars($blk['reason']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Court Rentals & Walk-In Receipt Log -->
        <section id="sec-rentals" class="card p-4 mb-4">
            <h2 class="h5 fw-bold mb-3">Court Rentals &amp; Walk-In Receipt Log</h2>
            <form method="POST" action="admin.php" class="row g-2 mb-4">
                <input type="hidden" name="action" value="walk_in_rent">
                <div class="col-md-4">
                    <select name="court_id" class="form-select" required>
                        <option value="">Walk-In Court...</option>
                        <?php foreach ($myCourts as $c): ?>
                            <option value="<?php echo (int)$c['COURT_ID']; ?>"><?php echo htmlspecialchars($c['court_name'] . ' (₱' . $c['rate_per_hour'] . '/hr)'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><input type="date" name="booking_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required></div>
                <div class="col-md-2">
                    <select name="start_hour" class="form-select">
                        <?php for ($h = 6; $h <= 21; $h++): ?>
                            <option value="<?php echo $h; ?>"><?php echo format_hour($h); ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-1"><input type="number" name="duration_hours" class="form-control" min="1" max="8" value="1" required></div>
                <div class="col-md-2 d-grid"><button type="submit" class="btn btn-primary">Log &amp; Print Receipt</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Receipt #</th><th>Court</th><th>Player</th><th>Date &amp; Time</th><th>Total</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myRentals as $r): ?>
                            <?php $endHr = (int)$r['start_hour'] + (int)$r['duration_hours']; ?>
                            <tr>
                                <td class="fw-bold">#TRN-<?php echo str_pad((int)$r['BOOKING_ID'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars($r['court_name']); ?></td>
                                <td><?php echo htmlspecialchars($r['username']); ?></td>
                                <td><?php echo htmlspecialchars($r['booking_date']) . ' (' . format_hour($r['start_hour']) . ' - ' . format_hour($endHr) . ')'; ?></td>
                                <td class="fw-bold text-primary">&#8369;<?php echo number_format((float)$r['total_amount'], 2); ?></td>
                                <td><a href="receipt.php?id=<?php echo (int)$r['BOOKING_ID']; ?>" class="btn btn-outline-primary btn-sm">Receipt</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Open Sessions & Host Open Play -->
        <section id="sec-openplay" class="card p-4">
            <h2 class="h5 fw-bold mb-3">Open Sessions &amp; Host Open Play</h2>
            <form method="POST" action="admin.php" class="row g-2 mb-4">
                <input type="hidden" name="action" value="add_open_play">
                <div class="col-md-3">
                    <select name="court_id" class="form-select" required>
                        <option value="">Select Court...</option>
                        <?php foreach ($myCourts as $c): ?>
                            <option value="<?php echo (int)$c['COURT_ID']; ?>"><?php echo htmlspecialchars($c['court_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><input type="text" name="title" class="form-control" placeholder="Session Title" required></div>
                <div class="col-md-2"><input type="date" name="play_date" class="form-control" required></div>
                <div class="col-md-2">
                    <select name="start_hour" class="form-select">
                        <?php for ($h = 6; $h <= 21; $h++): ?>
                            <option value="<?php echo $h; ?>"><?php echo format_hour($h); ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="end_hour" class="form-select">
                        <?php for ($h = 7; $h <= 22; $h++): ?>
                            <option value="<?php echo $h; ?>"><?php echo format_hour($h); ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2"><input type="number" name="max_slots" class="form-control" value="8" min="2" required></div>
                <div class="col-md-2"><input type="number" step="0.01" name="fee_per_slot" class="form-control" value="150.00" required></div>
                <div class="col-md-3">
                    <select name="skill_requirement" class="form-select">
                        <option value="All Levels">All Levels</option>
                        <option value="Beginner">Beginner</option>
                        <option value="Intermediate">Intermediate</option>
                        <option value="Advanced">Advanced</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid"><button type="submit" class="btn btn-primary">Post Session</button></div>
            </form>

<div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Title</th>
                            <th>Court</th>
                            <th>Date &amp; Time</th>
                            <th>Fee / Slot</th>
                            <th>Slots &amp; Roster</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myOpenPlays as $op): ?>
                            <?php
                            $booked = 0;
                            if (isset($op['booked_slots'])) {
                                $booked = (int)$op['booked_slots'];
                            }
                            $maxS = 0;
                            if (isset($op['max_slots'])) {
                                $maxS = (int)$op['max_slots'];
                            }
                            $rosterList = [];
                            if (isset($op['roster']) && is_array($op['roster'])) {
                                $rosterList = $op['roster'];
                            }
                            ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($op['title']); ?></td>
                                <td><?php echo htmlspecialchars($op['court_name']); ?></td>
                                <td><?php echo htmlspecialchars($op['play_date']) . ' (' . format_hour($op['start_hour']) . ' - ' . format_hour($op['end_hour']) . ')'; ?></td>
                                <td>&#8369;<?php echo number_format((float)$op['fee_per_slot'], 2); ?></td>
                                <td>
                                    <div class="small fw-semibold mb-1"><?php echo $booked . ' / ' . $maxS; ?> slot(s) booked</div>
                                    <?php if (empty($rosterList)): ?>
                                        <div class="text-muted small">No players joined yet.</div>
                                    <?php else: ?>
                                        <ul class="list-unstyled small mb-0">
                                            <?php foreach ($rosterList as $member): ?>
                                                <?php
                                                $mSlots = (int)$member['slots_reserved'];
                                                $slotWord = 'slot';
                                                if ($mSlots !== 1) {
                                                    $slotWord = 'slots';
                                                }
                                                ?>
                                                <li>
                                                    • <?php echo htmlspecialchars($member['player_label']); ?>
                                                    <span class="text-muted">(<?php echo $mSlots . ' ' . $slotWord; ?>)</span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>