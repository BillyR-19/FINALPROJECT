<?php
session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['ADMINID'])) {
    header("Location: Manager Registration.php");
    exit();
}

$SN = "Laptop-ni-Billy\SQLEXPRESS";
$CN = ["Database" => "PICKLEPRO", "UID" => "", "PWD" => ""];
$CON = sqlsrv_connect($SN, $CN);

if (!$CON) {
    die(print_r(sqlsrv_errors(), true));
}

$adminId = (int)$_SESSION['ADMINID'];

$adminStmt = sqlsrv_query($CON, "SELECT EMAIL FROM ADMINACCOUNTS WHERE ADMINID = $adminId");
$adminRow = $adminStmt ? sqlsrv_fetch_array($adminStmt, SQLSRV_FETCH_ASSOC) : null;
$adminEmail = $adminRow['EMAIL'] ?? 'Venue Manager';

$courtsStmt = sqlsrv_query($CON, "SELECT * FROM COURTS ORDER BY COURTID ASC");
$courts = [];
while ($courtsStmt && $row = sqlsrv_fetch_array($courtsStmt, SQLSRV_FETCH_ASSOC)) {
    $courts[] = $row;
}

$opSql = "SELECT op.*, c.COURT_NAME, c.LOCATION,
                 ISNULL((SELECT SUM(SLOTS_RESERVED) FROM OPEN_PLAY_ROSTER r WHERE r.OPENPLAYID = op.OPENPLAYID AND r.STATUS = 'Joined'), 0) AS TAKEN_SLOTS
          FROM OPEN_PLAYS op
          INNER JOIN COURTS c ON op.COURTID = c.COURTID
          ORDER BY op.PLAY_DATE DESC, op.OPENPLAYID DESC";
$opStmt = sqlsrv_query($CON, $opSql);
$openPlays = [];
while ($opStmt && $row = sqlsrv_fetch_array($opStmt, SQLSRV_FETCH_ASSOC)) {
    $openPlays[] = $row;
}

$bookSql = "SELECT b.*, c.COURT_NAME,
                   COALESCE(NULLIF(LTRIM(RTRIM(ca.FULLNAME)), ''), ca.EMAIL, 'Venue Block / Maintenance') AS BOOKED_BY
            FROM COURT_BOOKINGS b
            INNER JOIN COURTS c ON b.COURTID = c.COURTID
            LEFT JOIN CLIENTACCOUNTS ca ON b.CLIENTID = ca.CLIENTID
            ORDER BY b.BOOKING_DATE DESC, b.BOOKINGID DESC";
$bookStmt = sqlsrv_query($CON, $bookSql);
$bookings = [];
while ($bookStmt && $row = sqlsrv_fetch_array($bookStmt, SQLSRV_FETCH_ASSOC)) {
    $bookings[] = $row;
}

$allTimeSlots = [
    "08:00 AM - 09:00 AM",
    "09:00 AM - 10:00 AM",
    "10:00 AM - 11:00 AM",
    "01:00 PM - 02:00 PM",
    "02:00 PM - 03:00 PM",
    "03:00 PM - 04:00 PM",
    "05:00 PM - 06:00 PM",
    "06:00 PM - 07:00 PM",
    "07:00 PM - 08:00 PM"
];
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Manager Dashboard</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65"
      crossorigin="anonymous"
    />
  </head>
  <body class="pb-5 mb-5" style="background-color: #ebf2fa">
    <nav class="navbar navbar-expand-lg navbar-dark py-2" style="background-color: #3f84e5;">
      <div class="container-fluid">
        <a class="navbar-brand bg-white text-dark rounded px-3 fw-bold" href="Manager Dashboard Page.php">
          <img src="Images/PicklePro Logo.png" alt="Logo" width="45" height="35" class="pe-2 me-2 border-end border-2"> PicklePro Manager
        </a>
        <div class="ms-auto d-flex align-items-center gap-3">
          <span class="text-white small d-none d-md-inline">Signed in as <strong><?= htmlspecialchars($adminEmail) ?></strong></span>
          <a href="Logout.php" class="btn btn-sm btn-light text-dark fw-semibold">Logout</a>
        </div>
      </div>
    </nav>

    <div class="container px-4 mt-4 mb-5">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
          <h2 class="fw-bold text-dark mb-1">Venue Administration Dashboard</h2>
          <p class="text-muted mb-0">Add courts, schedule Open Play sessions, and manage court bookings or maintenance blocks.</p>
        </div>
      </div>

      <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
          <?= htmlspecialchars($_GET['msg']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <ul class="nav nav-pills mb-4 gap-2" role="tablist">
        <li class="nav-item">
          <button class="nav-link active fw-semibold" data-bs-toggle="pill" data-bs-target="#tabCourts" type="button">
            Manage Courts (<?= count($courts) ?>)
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#tabOpenPlays" type="button">
            Manage Open Plays (<?= count($openPlays) ?>)
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#tabBookings" type="button">
            Court Bookings & Blocked Hours (<?= count($bookings) ?>)
          </button>
        </li>
      </ul>

      <div class="tab-content">
        <div class="tab-pane fade show active" id="tabCourts">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Registered Courts & Venues</h5>
            <button class="btn text-white fw-semibold" style="background-color: #3F84E5;" data-bs-toggle="modal" data-bs-target="#addCourtModal">
              + Add New Court
            </button>
          </div>

          <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th class="ps-4">ID</th>
                    <th>Court</th>
                    <th>Location</th>
                    <th>Rate/Hr</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($courts as $c): ?>
                    <tr>
                      <td class="ps-4 fw-bold">#<?= $c['COURTID'] ?></td>
                      <td>
                        <div class="d-flex align-items-center gap-2">
                          <img src="<?= htmlspecialchars($c['IMAGE_PATH']) ?>" width="55" height="40" class="rounded" style="object-fit: cover;" />
                          <div>
                            <div class="fw-bold"><?= htmlspecialchars($c['COURT_NAME']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($c['DESCRIPTION']) ?></small>
                          </div>
                        </div>
                      </td>
                      <td><?= htmlspecialchars($c['LOCATION']) ?></td>
                      <td class="fw-semibold">₱<?= number_format($c['HOURLY_RATE'], 2) ?></td>
                      <td>
                        <span class="badge <?= $c['STATUS'] === 'Available' ? 'bg-success' : 'bg-warning text-dark' ?>">
                          <?= htmlspecialchars($c['STATUS']) ?>
                        </span>
                      </td>
                      <td class="text-end pe-4">
                        <form action="Manager Process.php" method="POST" class="d-inline">
                          <input type="hidden" name="action" value="toggle_court_status" />
                          <input type="hidden" name="courtid" value="<?= $c['COURTID'] ?>" />
                          <input type="hidden" name="current_status" value="<?= htmlspecialchars($c['STATUS']) ?>" />
                          <button type="submit" class="btn btn-sm btn-outline-secondary">
                            <?= $c['STATUS'] === 'Available' ? 'Set Maintenance' : 'Set Available' ?>
                          </button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="tab-pane fade" id="tabOpenPlays">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Open Play Sessions</h5>
            <button class="btn text-white fw-semibold" style="background-color: #3F84E5;" data-bs-toggle="modal" data-bs-target="#addOpenPlayModal">
              + Create Open Play
            </button>
          </div>

          <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th class="ps-4">Session Title</th>
                    <th>Venue</th>
                    <th>Date & Time</th>
                    <th>Skill</th>
                    <th>Roster</th>
                    <th>Fee</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($openPlays as $op): ?>
                    <?php
                      $pDate = ($op['PLAY_DATE'] instanceof DateTime) ? $op['PLAY_DATE']->format('Y-m-d') : $op['PLAY_DATE'];
                    ?>
                    <tr>
                      <td class="ps-4 fw-bold"><?= htmlspecialchars($op['SESSION_TITLE']) ?></td>
                      <td><?= htmlspecialchars($op['COURT_NAME']) ?></td>
                      <td>
                        <div><?= date('M d, Y', strtotime($pDate)) ?></div>
                        <small class="text-muted"><?= htmlspecialchars($op['TIME_SLOT']) ?></small>
                      </td>
                      <td><span class="badge bg-info text-dark"><?= htmlspecialchars($op['SKILL_LEVEL']) ?></span></td>
                      <td><?= $op['TAKEN_SLOTS'] ?> / <?= $op['MAX_SLOTS'] ?></td>
                      <td>₱<?= number_format($op['PRICE_PER_SLOT'], 0) ?></td>
                      <td>
                        <span class="badge <?= $op['STATUS'] === 'Open' ? 'bg-success' : 'bg-danger' ?>">
                          <?= htmlspecialchars($op['STATUS']) ?>
                        </span>
                      </td>
                      <td class="text-end pe-4">
                        <button
                          type="button"
                          class="btn btn-sm btn-outline-primary"
                          data-bs-toggle="modal"
                          data-bs-target="#editOpenPlayModal"
                          onclick="openEditOpModal(
                            <?= $op['OPENPLAYID'] ?>,
                            <?= $op['COURTID'] ?>,
                            <?= htmlspecialchars(json_encode($op['SESSION_TITLE'])) ?>,
                            <?= htmlspecialchars(json_encode($pDate)) ?>,
                            <?= htmlspecialchars(json_encode($op['TIME_SLOT'])) ?>,
                            <?= htmlspecialchars(json_encode($op['SKILL_LEVEL'])) ?>,
                            <?= $op['MAX_SLOTS'] ?>,
                            <?= $op['PRICE_PER_SLOT'] ?>,
                            <?= htmlspecialchars(json_encode($op['STATUS'])) ?>
                          )"
                        >
                          Edit
                        </button>
                        <form action="Manager Process.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this Open Play session permanently?');">
                          <input type="hidden" name="action" value="delete_open_play" />
                          <input type="hidden" name="openplayid" value="<?= $op['OPENPLAYID'] ?>" />
                          <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="tab-pane fade" id="tabBookings">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Court Reservations & Blocked Maintenance Slots</h5>
            <button class="btn btn-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#blockSlotModal">
              + Block Court / Maintenance Hours
            </button>
          </div>

          <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th class="ps-4">Ref #</th>
                    <th>Court</th>
                    <th>Booked By</th>
                    <th>Type</th>
                    <th>Date & Time</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($bookings as $b): ?>
                    <?php
                      $bDate = ($b['BOOKING_DATE'] instanceof DateTime) ? $b['BOOKING_DATE']->format('Y-m-d') : $b['BOOKING_DATE'];
                      $isBlocked = ($b['BOOKING_TYPE'] === 'Maintenance' || $b['BOOKING_TYPE'] === 'Blocked');
                    ?>
                    <tr>
                      <td class="ps-4 fw-bold">PP-<?= str_pad($b['BOOKINGID'], 5, '0', STR_PAD_LEFT) ?></td>
                      <td class="fw-semibold"><?= htmlspecialchars($b['COURT_NAME']) ?></td>
                      <td><?= htmlspecialchars($b['BOOKED_BY']) ?></td>
                      <td>
                        <span class="badge <?= $isBlocked ? 'bg-dark' : 'bg-primary' ?>">
                          <?= htmlspecialchars($b['BOOKING_TYPE']) ?>
                        </span>
                      </td>
                      <td>
                        <div><?= date('M d, Y', strtotime($bDate)) ?></div>
                        <small class="text-muted"><?= htmlspecialchars($b['TIME_SLOT']) ?></small>
                      </td>
                      <td>
                        <span class="badge <?= $b['STATUS'] === 'Cancelled' ? 'bg-danger' : 'bg-success' ?>">
                          <?= htmlspecialchars($b['STATUS']) ?>
                        </span>
                      </td>
                      <td class="text-end pe-4">
                        <?php if ($b['STATUS'] !== 'Cancelled'): ?>
                          <form action="Manager Process.php" method="POST" onsubmit="return confirm('Release/Cancel this slot?');">
                            <input type="hidden" name="action" value="cancel_booking" />
                            <input type="hidden" name="bookingid" value="<?= $b['BOOKINGID'] ?>" />
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                              <?= $isBlocked ? 'Unblock Slot' : 'Cancel Booking' ?>
                            </button>
                          </form>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="modal fade" id="addCourtModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
          <div class="modal-header text-white" style="background-color: #3F84E5;">
            <h5 class="modal-title fw-bold">Add New Court</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <form action="Manager Process.php" method="POST" enctype="multipart/form-data">
            <div class="modal-body p-4">
              <input type="hidden" name="action" value="add_court" />
              <div class="mb-3">
                <label class="form-label fw-semibold">Court / Venue Name</label>
                <input type="text" name="court_name" class="form-control" placeholder="e.g. The Pickle Park" required />
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Location</label>
                <input type="text" name="location" class="form-control" placeholder="e.g. Imus, Cavite" required />
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Hourly Rate (₱)</label>
                <input type="number" step="0.01" name="hourly_rate" class="form-control" placeholder="450.00" required />
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Description</label>
                <textarea name="description" class="form-control" rows="2" placeholder="Indoor/outdoor details, lighting, surface..." required></textarea>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Court Photo</label>
                <input type="file" name="court_image" class="form-control" accept="image/*" required />
              </div>
            </div>
            <div class="modal-footer border-0">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn text-white fw-semibold px-4" style="background-color: #3F84E5;">Save Court</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="modal fade" id="addOpenPlayModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
          <div class="modal-header text-white" style="background-color: #3F84E5;">
            <h5 class="modal-title fw-bold">Create Open Play Session</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <form action="Manager Process.php" method="POST">
            <div class="modal-body p-4">
              <input type="hidden" name="action" value="add_open_play" />
              <div class="mb-3">
                <label class="form-label fw-semibold">Session Title</label>
                <input type="text" name="session_title" class="form-control" placeholder="e.g. Saturday Morning Open Queue" required />
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Select Court / Venue</label>
                <select name="courtid" class="form-select" required>
                  <?php foreach ($courts as $c): ?>
                    <option value="<?= $c['COURTID'] ?>"><?= htmlspecialchars($c['COURT_NAME']) ?> (<?= htmlspecialchars($c['LOCATION']) ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="row g-2 mb-3">
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Play Date</label>
                  <input type="date" name="play_date" class="form-control" min="<?= date('Y-m-d') ?>" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Time Slot</label>
                  <input type="text" name="time_slot" class="form-control" placeholder="e.g. 8am to 10am" required />
                  <small class="text-muted">Auto-formats to 08:00 AM - 10:00 AM</small>
                </div>
              </div>
              <div class="row g-2 mb-3">
                <div class="col-md-4">
                  <label class="form-label fw-semibold">Skill Level</label>
                  <select name="skill_level" class="form-select">
                    <option value="All Levels">All Levels</option>
                    <option value="Beginner">Beginner</option>
                    <option value="Intermediate">Intermediate</option>
                    <option value="Advanced">Advanced</option>
                  </select>
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-semibold">Max Slots</label>
                  <input type="number" name="max_slots" class="form-control" min="2" value="16" required />
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-semibold">Fee / Player (₱)</label>
                  <input type="number" step="0.01" name="price_per_slot" class="form-control" value="200.00" required />
                </div>
              </div>
            </div>
            <div class="modal-footer border-0">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn text-white fw-semibold px-4" style="background-color: #3F84E5;">Publish Session</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="modal fade" id="editOpenPlayModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
          <div class="modal-header text-white" style="background-color: #3F84E5;">
            <h5 class="modal-title fw-bold">Edit Open Play Session</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <form action="Manager Process.php" method="POST">
            <div class="modal-body p-4">
              <input type="hidden" name="action" value="edit_open_play" />
              <input type="hidden" name="openplayid" id="editOpId" />
              <div class="mb-3">
                <label class="form-label fw-semibold">Session Title</label>
                <input type="text" name="session_title" id="editOpTitle" class="form-control" required />
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Select Court / Venue</label>
                <select name="courtid" id="editOpCourt" class="form-select" required>
                  <?php foreach ($courts as $c): ?>
                    <option value="<?= $c['COURTID'] ?>"><?= htmlspecialchars($c['COURT_NAME']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="row g-2 mb-3">
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Play Date</label>
                  <input type="date" name="play_date" id="editOpDate" class="form-control" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Time Slot</label>
                  <input type="text" name="time_slot" id="editOpSlot" class="form-control" placeholder="e.g. 8am to 10am" required />
                  <small class="text-muted">Auto-formats to 08:00 AM - 10:00 AM</small>
                </div>
              </div>
              <div class="row g-2 mb-3">
                <div class="col-md-4">
                  <label class="form-label fw-semibold">Skill Level</label>
                  <select name="skill_level" id="editOpSkill" class="form-select">
                    <option value="All Levels">All Levels</option>
                    <option value="Beginner">Beginner</option>
                    <option value="Intermediate">Intermediate</option>
                    <option value="Advanced">Advanced</option>
                  </select>
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-semibold">Max Slots</label>
                  <input type="number" name="max_slots" id="editOpMax" class="form-control" min="2" required />
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-semibold">Fee / Player (₱)</label>
                  <input type="number" step="0.01" name="price_per_slot" id="editOpPrice" class="form-control" required />
                </div>
              </div>
              <div class="mb-2">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" id="editOpStatus" class="form-select">
                  <option value="Open">Open</option>
                  <option value="Cancelled">Cancelled</option>
                </select>
              </div>
            </div>
            <div class="modal-footer border-0">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn text-white fw-semibold px-4" style="background-color: #3F84E5;">Save Changes</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="modal fade" id="blockSlotModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
          <div class="modal-header bg-dark text-white">
            <h5 class="modal-title fw-bold">Block Unavailable Court Slot</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <form action="Manager Process.php" method="POST">
            <div class="modal-body p-4">
              <input type="hidden" name="action" value="block_slot" />
              <div class="mb-3">
                <label class="form-label fw-semibold">Select Court</label>
                <select name="courtid" class="form-select" required>
                  <?php foreach ($courts as $c): ?>
                    <option value="<?= $c['COURTID'] ?>"><?= htmlspecialchars($c['COURT_NAME']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Date</label>
                <input type="date" name="booking_date" class="form-control" min="<?= date('Y-m-d') ?>" required />
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Time Slot to Block</label>
                <select name="time_slot" class="form-select" required>
                  <?php foreach ($allTimeSlots as $slot): ?>
                    <option value="<?= $slot ?>"><?= $slot ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="modal-footer border-0">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-dark fw-semibold px-4">Block Time Slot</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      function openEditOpModal(id, courtId, title, date, slot, skill, maxSlots, price, status) {
        document.getElementById('editOpId').value = id;
        document.getElementById('editOpCourt').value = courtId;
        document.getElementById('editOpTitle').value = title;
        document.getElementById('editOpDate').value = date;
        document.getElementById('editOpSlot').value = slot;
        document.getElementById('editOpSkill').value = skill;
        document.getElementById('editOpMax').value = maxSlots;
        document.getElementById('editOpPrice').value = price;
        document.getElementById('editOpStatus').value = status;
      }

      // Auto-format shorthand time inputs (e.g., "8am to 10am" -> "08:00 AM - 10:00 AM")
      function normalizeTimeSlot(raw) {
        if (!raw) return '';
        const parts = raw.trim().split(/\s*(?:-|–|—|\bto\b)\s*/i);
        if (parts.length !== 2) return raw.trim();

        const formatSingle = (t) => {
          const m = t.trim().match(/^(\d{1,2})(?::(\d{2}))?\s*(am|pm)?$/i);
          if (!m) return null;

          let hour = parseInt(m[1], 10);
          const min = (m[2] || '00').padStart(2, '0');
          let meridiem = m[3] ? m[3].toUpperCase() : null;

          if (parseInt(min, 10) > 59) return null;

          if (!meridiem) {
            if (hour >= 0 && hour <= 23) {
              meridiem = hour >= 12 ? 'PM' : 'AM';
              hour = hour % 12 || 12;
            } else {
              return null;
            }
          } else {
            if (hour < 1 || hour > 12) return null;
          }

          return `${String(hour).padStart(2, '0')}:${min} ${meridiem}`;
        };

        const start = formatSingle(parts[0]);
        const end = formatSingle(parts[1]);
        return (start && end) ? `${start} - ${end}` : raw.trim();
      }

      document.querySelectorAll('input[name="time_slot"]').forEach((input) => {
        input.addEventListener('blur', () => {
          input.value = normalizeTimeSlot(input.value);
        });
        if (input.form) {
          input.form.addEventListener('submit', () => {
            input.value = normalizeTimeSlot(input.value);
          });
        }
      });
    </script>

    <footer class="fixed-bottom text-white py-3 shadow" style="background-color: #32373b">
      <div class="container d-flex justify-content-center align-items-center">
        <img src="Images/PicklePro Logo.png" alt="PicklePro Logo" width="30" height="25" class="bg-white rounded p-1 me-2" />
        <span class="fw-bold">PicklePro Manager</span>
        <span class="ms-2 small opacity-75">2026 All rights reserved.</span>
      </div>
    </footer>
  </body>
</html>