<?php
session_start();

if (!isset($_SESSION['CLIENTID'])) {
    header("Location: Login Page.php");
    exit();
}

$SN = "Laptop-ni-Billy\SQLEXPRESS";
$CN = [
    "Database" => "PICKLEPRO",
    "UID" => "",
    "PWD" => ""
];
$CON = sqlsrv_connect($SN, $CN);

if (!$CON) {
    die(print_r(sqlsrv_errors(), true));
}

$searchName = isset($_GET['search']) ? trim($_GET['search']) : '';
$filterLocation = isset($_GET['location']) ? trim($_GET['location']) : '';
$selectedDate = isset($_GET['date']) && $_GET['date'] !== '' ? $_GET['date'] : date('Y-m-d');

$safeSearch = str_replace("'", "''", $searchName);
$safeLocation = str_replace("'", "''", $filterLocation);
$safeDate = str_replace("'", "''", $selectedDate);

$locStmt = sqlsrv_query($CON, "SELECT DISTINCT LOCATION FROM COURTS WHERE STATUS = 'Available'");
$locations = [];
while ($locStmt && $locRow = sqlsrv_fetch_array($locStmt, SQLSRV_FETCH_ASSOC)) {
    $locations[] = $locRow['LOCATION'];
}

$sql = "SELECT * FROM COURTS WHERE STATUS = 'Available'";

if ($safeSearch !== '') {
    $sql .= " AND (COURT_NAME LIKE '%$safeSearch%' OR LOCATION LIKE '%$safeSearch%')";
}
if ($safeLocation !== '') {
    $sql .= " AND LOCATION LIKE '%$safeLocation%'";
}
$sql .= " ORDER BY COURTID ASC";

$courtStmt = sqlsrv_query($CON, $sql);
if ($courtStmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

$courts = [];
while ($row = sqlsrv_fetch_array($courtStmt, SQLSRV_FETCH_ASSOC)) {
    $courts[] = $row;
}

$bookedSql = "SELECT COURTID, TIME_SLOT FROM COURT_BOOKINGS WHERE BOOKING_DATE = CONVERT(DATE, '$safeDate') AND STATUS != 'Cancelled'";
$bookedStmt = sqlsrv_query($CON, $bookedSql);

$bookedSlots = [];
while ($bookedStmt && $bRow = sqlsrv_fetch_array($bookedStmt, SQLSRV_FETCH_ASSOC)) {
    $bookedSlots[$bRow['COURTID']][] = trim($bRow['TIME_SLOT']);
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

$opSql = "SELECT COURTID, TIME_SLOT FROM OPEN_PLAYS WHERE PLAY_DATE = CONVERT(DATE, '$safeDate') AND STATUS != 'Cancelled'";
$opStmt = sqlsrv_query($CON, $opSql);

while ($opStmt && $opRow = sqlsrv_fetch_array($opStmt, SQLSRV_FETCH_ASSOC)) {
    $cid = $opRow['COURTID'];
    $opRange = trim($opRow['TIME_SLOT']);
    if (strpos($opRange, '-') !== false) {
        [$opStartStr, $opEndStr] = array_map('trim', explode('-', $opRange));
        $opStart = strtotime($opStartStr);
        $opEnd = strtotime($opEndStr);

        foreach ($allTimeSlots as $slot) {
            [$sStartStr, $sEndStr] = array_map('trim', explode('-', $slot));
            $sStart = strtotime($sStartStr);
            $sEnd = strtotime($sEndStr);
            if ($sStart < $opEnd && $sEnd > $opStart) {
                $bookedSlots[$cid][] = $slot;
            }
        }
    }
}
?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Book Court</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65"
      crossorigin="anonymous"
    />
  </head>
  <body class="pb-5 mb-5" style="background-color: #ebf2fa">
    <nav class="navbar navbar-expand-lg navbar-dark py-2" style="background-color: #3F84E5;">
      <div class="container-fluid">
        <a class="navbar-brand bg-white text-dark rounded px-3 fw-bold" href="Home Page.php">
          <img src="Images/PicklePro Logo.png" alt="Logo" width="45" height="35" class="pe-2 me-2 border-end border-2"> PicklePro
        </a>
        <button
          class="navbar-toggler"
          type="button"
          data-bs-toggle="collapse"
          data-bs-target="#navbarNavAltMarkup"
          aria-controls="navbarNavAltMarkup"
          aria-expanded="false"
          aria-label="Toggle navigation"
        >
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse align-text-center" id="navbarNavAltMarkup">
          <div class="navbar-nav flex-grow-1">
            <a class="nav-link" href="Home Page.php">Home</a>
            <a class="nav-link bg-white text-dark rounded px-3" aria-current="page" href="Book Court Page.php">Book Court</a>
            <a class="nav-link" href="Open Plays Page.php">Open Plays</a>
            <a class="nav-link" href="My Bookings Page.php">My Bookings</a>
            <div class="dropdown ms-lg-auto">
              <button class="btn btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                My Account
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="Account Page.php">Account Page</a></li>
                <li><a class="dropdown-item" href="Logout.php">Logout</a></li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </nav>

    <div class="container px-4 mt-4 mb-5">
      <h2 class="fw-bold text-dark mb-1">Book a Pickleball Court</h2>
      <p class="text-muted mb-4">Search by court name or location, pick a date, and reserve an available time slot.</p>

      <?php if (isset($_GET['error']) && $_GET['error'] === 'slot_taken'): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
          Sorry, that time slot was just booked or reserved for an Open Play. Please choose another slot.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
          <form method="GET" action="Book Court Page.php" class="row g-3 align-items-end">
            <div class="col-md-3">
              <label class="form-label fw-semibold">Court Name or Area</label>
              <input
                type="text"
                name="search"
                class="form-control"
                placeholder="e.g. Picklezone or Imus"
                value="<?= htmlspecialchars($searchName) ?>"
              />
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold">Location</label>
              <select name="location" class="form-select">
                <option value="">All Locations</option>
                <?php foreach ($locations as $loc): ?>
                  <option value="<?= htmlspecialchars($loc) ?>" <?= $filterLocation === $loc ? 'selected' : '' ?>>
                    <?= htmlspecialchars($loc) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold">Select Date</label>
              <input
                type="date"
                name="date"
                class="form-control"
                min="<?= date('Y-m-d') ?>"
                value="<?= htmlspecialchars($selectedDate) ?>"
              />
            </div>
            <div class="col-md-3 d-flex gap-2">
              <button type="submit" class="btn text-white fw-semibold flex-grow-1" style="background-color: #3F84E5;">
                Filter
              </button>
              <a href="Book Court Page.php" class="btn btn-outline-secondary">Reset</a>
            </div>
          </form>
        </div>
      </div>

      <?php if (empty($courts)): ?>
        <div class="alert alert-info rounded-4 text-center py-4">
          No courts matched your search criteria. <a href="Book Court Page.php" class="fw-bold">Reset filters</a>.
        </div>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach ($courts as $court): ?>
            <?php $courtBooked = $bookedSlots[$court['COURTID']] ?? []; ?>
            <div class="col-lg-6">
              <div class="card border-0 shadow rounded-4 h-100 overflow-hidden">
                <div class="row g-0 h-100">
                  <div class="col-md-5">
                    <img
                      src="<?= htmlspecialchars($court['IMAGE_PATH']) ?>"
                      class="img-fluid h-100 w-100"
                      style="object-fit: cover; min-height: 220px;"
                      alt="<?= htmlspecialchars($court['COURT_NAME']) ?>"
                    />
                  </div>
                  <div class="col-md-7">
                    <div class="card-body d-flex flex-column h-100">
                      <div class="d-flex justify-content-between align-items-start gap-2">
                        <h5 class="card-title fw-bold mb-1"><?= htmlspecialchars($court['COURT_NAME']) ?></h5>
                        <span class="badge bg-primary fs-6">₱<?= number_format($court['HOURLY_RATE'], 0) ?>/hr</span>
                      </div>
                      <p class="text-muted small mb-2">📍 <?= htmlspecialchars($court['LOCATION']) ?></p>
                      <p class="card-text small text-secondary mb-3"><?= htmlspecialchars($court['DESCRIPTION']) ?></p>

                      <div class="mt-auto">
                        <p class="small fw-semibold mb-2">
                          Available Slots on <?= date('M d, Y', strtotime($selectedDate)) ?>:
                        </p>
                        <div class="d-flex flex-wrap gap-1">
                          <?php foreach ($allTimeSlots as $slot): ?>
                            <?php $isTaken = in_array($slot, $courtBooked); ?>
                            <?php if ($isTaken): ?>
                              <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Unavailable / Reserved">
                                <?= $slot ?>
                              </button>
                            <?php else: ?>
                              <button
                                type="button"
                                class="btn btn-sm btn-outline-primary"
                                data-bs-toggle="modal"
                                data-bs-target="#confirmBookingModal"
                                onclick="openBookingModal(
                                  <?= $court['COURTID'] ?>,
                                  <?= htmlspecialchars(json_encode($court['COURT_NAME'])) ?>,
                                  <?= htmlspecialchars(json_encode($court['LOCATION'])) ?>,
                                  <?= htmlspecialchars(json_encode($selectedDate)) ?>,
                                  <?= htmlspecialchars(json_encode($slot)) ?>,
                                  <?= $court['HOURLY_RATE'] ?>
                                )"
                              >
                                <?= $slot ?>
                              </button>
                            <?php endif; ?>
                          <?php endforeach; ?>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="modal fade" id="confirmBookingModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
          <div class="modal-header text-white" style="background-color: #3F84E5;">
            <h5 class="modal-title fw-bold">Confirm Court Reservation</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <form action="Book Court Process.php" method="POST">
            <div class="modal-body p-4">
              <input type="hidden" name="courtid" id="modalCourtId" />
              <input type="hidden" name="booking_date" id="modalDate" />
              <input type="hidden" name="time_slot" id="modalSlot" />
              <input type="hidden" name="total_amount" id="modalAmount" />

              <ul class="list-group list-group-flush mb-3">
                <li class="list-group-item d-flex justify-content-between">
                  <span class="text-muted">Court:</span>
                  <strong id="displayCourtName"></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                  <span class="text-muted">Location:</span>
                  <span id="displayLocation"></span>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                  <span class="text-muted">Date:</span>
                  <strong id="displayDate"></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                  <span class="text-muted">Time Slot:</span>
                  <strong id="displaySlot"></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                  <span class="text-muted">Total Fee:</span>
                  <strong class="text-primary fs-5" id="displayAmount"></strong>
                </li>
              </ul>
            </div>
            <div class="modal-footer border-0">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn text-white fw-semibold px-4" style="background-color: #3F84E5;">
                Confirm Reservation
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4"
      crossorigin="anonymous"
    ></script>
    <script>
      function openBookingModal(courtId, courtName, location, dateStr, slot, rate) {
        document.getElementById('modalCourtId').value = courtId;
        document.getElementById('modalDate').value = dateStr;
        document.getElementById('modalSlot').value = slot;
        document.getElementById('modalAmount').value = rate;

        document.getElementById('displayCourtName').textContent = courtName;
        document.getElementById('displayLocation').textContent = location;
        document.getElementById('displayDate').textContent = dateStr;
        document.getElementById('displaySlot').textContent = slot;
        document.getElementById('displayAmount').textContent = '₱' + parseFloat(rate).toFixed(2);
      }
    </script>

    <footer class="fixed-bottom text-white py-3 shadow" style="background-color: #32373b">
      <div class="container d-flex flex-column flex-md-row justify-content-center align-items-center">
        <div class="d-flex align-items-center mb-2 mb-md-0">
          <img src="Images/PicklePro Logo.png" alt="PicklePro Logo" width="30" height="25" class="bg-white rounded p-1 me-2" />
          <span class="fw-bold">PicklePro</span>
          <span class="ms-2 small opacity-75">2026 All rights reserved.</span>
        </div>
      </div>
    </footer>
  </body>
</html>