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

$clientId = (int)$_SESSION['CLIENTID'];
$today = date('Y-m-d');
$safeToday = str_replace("'", "''", $today);

$filterVenue = isset($_GET['venue']) ? trim($_GET['venue']) : '';
$filterDate = isset($_GET['date']) ? trim($_GET['date']) : '';
$safeFilterDate = str_replace("'", "''", $filterDate);

$venueStmt = sqlsrv_query(
    $CON,
    "SELECT DISTINCT c.COURTID, c.COURT_NAME, c.LOCATION
     FROM COURTS c
     INNER JOIN OPEN_PLAYS op ON c.COURTID = op.COURTID
     WHERE c.STATUS = 'Available' AND op.STATUS != 'Cancelled'"
);
$venues = [];
while ($venueStmt && $vRow = sqlsrv_fetch_array($venueStmt, SQLSRV_FETCH_ASSOC)) {
    $venues[] = $vRow;
}

$sql = "SELECT op.OPENPLAYID, op.COURTID, op.SESSION_TITLE, op.PLAY_DATE, op.TIME_SLOT, op.SKILL_LEVEL,
               op.MAX_SLOTS, op.PRICE_PER_SLOT, op.STATUS,
               c.COURT_NAME, c.LOCATION, c.IMAGE_PATH,
               ISNULL((SELECT SUM(SLOTS_RESERVED) FROM OPEN_PLAY_ROSTER r WHERE r.OPENPLAYID = op.OPENPLAYID AND r.STATUS = 'Joined'), 0) AS TAKEN_SLOTS
        FROM OPEN_PLAYS op
        INNER JOIN COURTS c ON op.COURTID = c.COURTID
        WHERE op.PLAY_DATE >= CONVERT(DATE, '$safeToday')
          AND op.STATUS != 'Cancelled'
          AND c.STATUS = 'Available'";

if ($filterVenue !== '') {
    $venueId = (int)$filterVenue;
    $sql .= " AND op.COURTID = $venueId";
}
if ($safeFilterDate !== '') {
    $sql .= " AND op.PLAY_DATE = CONVERT(DATE, '$safeFilterDate')";
}

$sql .= " ORDER BY op.PLAY_DATE ASC, op.TIME_SLOT ASC";

$opStmt = sqlsrv_query($CON, $sql);
if ($opStmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

$maintStmt = sqlsrv_query(
    $CON,
    "SELECT COURTID, BOOKING_DATE, TIME_SLOT FROM COURT_BOOKINGS WHERE BOOKING_TYPE = 'Maintenance' AND STATUS != 'Cancelled'"
);
$maintBlocks = [];
while ($maintStmt && $mRow = sqlsrv_fetch_array($maintStmt, SQLSRV_FETCH_ASSOC)) {
    $mDate = ($mRow['BOOKING_DATE'] instanceof DateTime) ? $mRow['BOOKING_DATE']->format('Y-m-d') : $mRow['BOOKING_DATE'];
    $maintBlocks[] = [
        'COURTID' => (int)$mRow['COURTID'],
        'DATE' => $mDate,
        'TIME_SLOT' => trim($mRow['TIME_SLOT'])
    ];
}

$sessions = [];
while ($row = sqlsrv_fetch_array($opStmt, SQLSRV_FETCH_ASSOC)) {
    $playDateStr = ($row['PLAY_DATE'] instanceof DateTime) ? $row['PLAY_DATE']->format('Y-m-d') : $row['PLAY_DATE'];
    $isBlocked = false;

    if (strpos($row['TIME_SLOT'], '-') !== false) {
        [$opStartStr, $opEndStr] = array_map('trim', explode('-', $row['TIME_SLOT']));
        $opStart = strtotime($opStartStr);
        $opEnd = strtotime($opEndStr);

        foreach ($maintBlocks as $mb) {
            if ($mb['COURTID'] === (int)$row['COURTID'] && $mb['DATE'] === $playDateStr && strpos($mb['TIME_SLOT'], '-') !== false) {
                [$mStartStr, $mEndStr] = array_map('trim', explode('-', $mb['TIME_SLOT']));
                if ($opStart < strtotime($mEndStr) && $opEnd > strtotime($mStartStr)) {
                    $isBlocked = true;
                    break;
                }
            }
        }
    }

    if (!$isBlocked) {
        $sessions[] = $row;
    }
}

$rosterSql = "SELECT r.OPENPLAYID, r.CLIENTID, r.SLOTS_RESERVED,
                     COALESCE(NULLIF(LTRIM(RTRIM(ca.FULLNAME)), ''), ca.EMAIL) AS DISPLAY_NAME,
                     ca.AVATAR_PATH,
                     ISNULL(ca.SKILL_LEVEL, 'Beginner') AS SKILL_LEVEL
              FROM OPEN_PLAY_ROSTER r
              INNER JOIN CLIENTACCOUNTS ca ON r.CLIENTID = ca.CLIENTID
              WHERE r.STATUS = 'Joined'
              ORDER BY r.JOINED_AT ASC";
$rosterStmt = sqlsrv_query($CON, $rosterSql);

$rostersBySession = [];
$userSlotsBySession = [];
while ($rosterStmt && $rRow = sqlsrv_fetch_array($rosterStmt, SQLSRV_FETCH_ASSOC)) {
    $opId = (int)$rRow['OPENPLAYID'];
    $rostersBySession[$opId][] = $rRow;
    if ((int)$rRow['CLIENTID'] === $clientId) {
        $userSlotsBySession[$opId] = (int)$rRow['SLOTS_RESERVED'];
    }
}
?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Open Plays</title>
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
            <a class="nav-link" href="Book Court Page.php">Book Court</a>
            <a class="nav-link bg-white text-dark rounded px-3" aria-current="page" href="Open Plays Page.php">Open Plays</a>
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
      <h2 class="fw-bold text-dark mb-1">Open Play Sessions</h2>
      <p class="text-muted mb-4">Join public pickleball games, check the player roster, and reserve one or multiple slots.</p>

      <?php if (isset($_GET['msg']) && $_GET['msg'] === 'joined'): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
          <strong>You're in!</strong> Your Open Play slot(s) have been reserved.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'left'): ?>
        <div class="alert alert-warning alert-dismissible fade show rounded-3 shadow-sm" role="alert">
          You have left the Open Play session and your slots were released.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php elseif (isset($_GET['error']) && $_GET['error'] === 'full'): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
          Not enough slots available for that request. Please check remaining slots.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
          <form method="GET" action="Open Plays Page.php" class="row g-3 align-items-end">
            <div class="col-md-5">
              <label class="form-label fw-semibold">Filter by Venue</label>
              <select name="venue" class="form-select">
                <option value="">All Venues</option>
                <?php foreach ($venues as $v): ?>
                  <option value="<?= $v['COURTID'] ?>" <?= $filterVenue == $v['COURTID'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($v['COURT_NAME']) ?> (<?= htmlspecialchars($v['LOCATION']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Filter by Date</label>
              <input
                type="date"
                name="date"
                class="form-control"
                min="<?= date('Y-m-d') ?>"
                value="<?= htmlspecialchars($filterDate) ?>"
              />
            </div>
            <div class="col-md-3 d-flex gap-2">
              <button type="submit" class="btn text-white fw-semibold flex-grow-1" style="background-color: #3F84E5;">
                Filter
              </button>
              <a href="Open Plays Page.php" class="btn btn-outline-secondary">Reset</a>
            </div>
          </form>
        </div>
      </div>

      <?php if (empty($sessions)): ?>
        <div class="alert alert-info rounded-4 text-center py-4">
          No upcoming Open Play sessions match your filter. <a href="Open Plays Page.php" class="fw-bold">Show all sessions</a>.
        </div>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach ($sessions as $op): ?>
            <?php
              $opId = (int)$op['OPENPLAYID'];
              $maxSlots = (int)$op['MAX_SLOTS'];
              $takenSlots = (int)$op['TAKEN_SLOTS'];
              $remainingSlots = max(0, $maxSlots - $takenSlots);
              $percentFull = ($maxSlots > 0) ? min(100, round(($takenSlots / $maxSlots) * 100)) : 0;
              $playDateStr = ($op['PLAY_DATE'] instanceof DateTime) ? $op['PLAY_DATE']->format('Y-m-d') : $op['PLAY_DATE'];
              $sessionRoster = $rostersBySession[$opId] ?? [];
              $myReservedSlots = $userSlotsBySession[$opId] ?? 0;
            ?>
            <div class="col-lg-6">
              <div class="card border-0 shadow rounded-4 h-100 overflow-hidden">
                <div class="row g-0 h-100">
                  <div class="col-md-4">
                    <img
                      src="<?= htmlspecialchars($op['IMAGE_PATH']) ?>"
                      class="img-fluid h-100 w-100"
                      style="object-fit: cover; min-height: 220px;"
                      alt="<?= htmlspecialchars($op['COURT_NAME']) ?>"
                    />
                  </div>
                  <div class="col-md-8">
                    <div class="card-body d-flex flex-column h-100">
                      <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <span class="badge bg-info text-dark"><?= htmlspecialchars($op['SKILL_LEVEL']) ?></span>
                        <span class="badge bg-primary fs-6">₱<?= number_format($op['PRICE_PER_SLOT'], 0) ?>/player</span>
                      </div>

                      <h5 class="fw-bold mb-1"><?= htmlspecialchars($op['SESSION_TITLE']) ?></h5>
                      <p class="text-muted small mb-2">
                        📍 <strong><?= htmlspecialchars($op['COURT_NAME']) ?></strong> &bull; <?= htmlspecialchars($op['LOCATION']) ?>
                      </p>

                      <div class="bg-light rounded-3 p-2 mb-3 small">
                        <div><strong>Date:</strong> <?= date('l, M d, Y', strtotime($playDateStr)) ?></div>
                        <div><strong>Time:</strong> <?= htmlspecialchars($op['TIME_SLOT']) ?></div>
                      </div>

                      <div class="mb-3">
                        <div class="d-flex justify-content-between small fw-semibold mb-1">
                          <span>Slots Filled: <?= $takenSlots ?> / <?= $maxSlots ?></span>
                          <span class="<?= $remainingSlots > 0 ? 'text-success' : 'text-danger' ?>">
                            <?= $remainingSlots > 0 ? $remainingSlots . ' slots left' : 'Full' ?>
                          </span>
                        </div>
                        <div class="progress" style="height: 8px;">
                          <div
                            class="progress-bar <?= $remainingSlots > 0 ? '' : 'bg-danger' ?>"
                            role="progressbar"
                            style="width: <?= $percentFull ?>%; background-color: #3F84E5;"
                          ></div>
                        </div>
                      </div>

                      <div class="d-flex flex-wrap gap-2 mt-auto">
                        <button
                          type="button"
                          class="btn btn-sm btn-outline-secondary fw-semibold"
                          data-bs-toggle="modal"
                          data-bs-target="#rosterModal<?= $opId ?>"
                        >
                          Players (<?= $takenSlots ?>)
                        </button>

                        <?php if ($myReservedSlots > 0): ?>
                          <span class="badge bg-success d-inline-flex align-items-center px-2">
                            Joined (<?= $myReservedSlots ?> <?= $myReservedSlots > 1 ? 'slots' : 'slot' ?>)
                          </span>
                          <form action="Open Play Process.php" method="POST" class="ms-auto" onsubmit="return confirm('Leave this Open Play session?');">
                            <input type="hidden" name="action" value="leave" />
                            <input type="hidden" name="openplayid" value="<?= $opId ?>" />
                            <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold">
                              Leave
                            </button>
                          </form>
                        <?php elseif ($remainingSlots > 0): ?>
                          <button
                            type="button"
                            class="btn btn-sm text-white fw-semibold ms-auto px-3"
                            style="background-color: #3F84E5;"
                            data-bs-toggle="modal"
                            data-bs-target="#joinModal"
                            onclick="openJoinModal(
                              <?= $opId ?>,
                              <?= htmlspecialchars(json_encode($op['SESSION_TITLE'])) ?>,
                              <?= htmlspecialchars(json_encode($op['COURT_NAME'])) ?>,
                              <?= htmlspecialchars(json_encode(date('M d, Y', strtotime($playDateStr)))) ?>,
                              <?= htmlspecialchars(json_encode($op['TIME_SLOT'])) ?>,
                              <?= $op['PRICE_PER_SLOT'] ?>,
                              <?= $remainingSlots ?>
                            )"
                          >
                            Join Session
                          </button>
                        <?php else: ?>
                          <button type="button" class="btn btn-sm btn-secondary ms-auto" disabled>
                            Session Full
                          </button>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="modal fade" id="rosterModal<?= $opId ?>" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                  <div class="modal-header text-white" style="background-color: #3F84E5;">
                    <h5 class="modal-title fw-bold">Registered Players Roster</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                  </div>
                  <div class="modal-body p-4">
                    <h6 class="fw-bold mb-1"><?= htmlspecialchars($op['SESSION_TITLE']) ?></h6>
                    <p class="text-muted small mb-3"><?= $takenSlots ?> of <?= $maxSlots ?> slots reserved</p>

                    <?php if (empty($sessionRoster)): ?>
                      <p class="text-muted text-center py-3 mb-0">No players registered yet. Be the first to join!</p>
                    <?php else: ?>
                      <ul class="list-group list-group-flush">
                        <?php foreach ($sessionRoster as $player): ?>
                          <?php
                            $pName = $player['DISPLAY_NAME'];
                            $pAvatar = $player['AVATAR_PATH'] ?? '';
                            $pSkill = $player['SKILL_LEVEL'] ?? 'Beginner';
                          ?>
                          <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                            <div class="d-flex align-items-center gap-2">
                              <?php if ($pAvatar !== '' && file_exists($pAvatar)): ?>
                                <img
                                  src="<?= htmlspecialchars($pAvatar) ?>"
                                  alt="Avatar"
                                  class="rounded-circle border"
                                  style="width: 38px; height: 38px; object-fit: cover;"
                                />
                              <?php else: ?>
                                <div
                                  class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold small"
                                  style="width: 38px; height: 38px; background-color: #3F84E5;"
                                >
                                  <?= strtoupper(substr($pName, 0, 1)) ?>
                                </div>
                              <?php endif; ?>

                              <div>
                                <div class="fw-semibold lh-sm">
                                  <?= htmlspecialchars($pName) ?>
                                  <?php if ((int)$player['CLIENTID'] === $clientId): ?>
                                    <span class="badge bg-primary ms-1">You</span>
                                  <?php endif; ?>
                                </div>
                                <small class="text-muted"><?= htmlspecialchars($pSkill) ?></small>
                              </div>
                            </div>

                            <span class="badge bg-light text-dark border">
                              <?= $player['SLOTS_RESERVED'] ?> <?= $player['SLOTS_RESERVED'] > 1 ? 'slots' : 'slot' ?>
                            </span>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    <?php endif; ?>
                  </div>
                  <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary w-100" data-bs-dismiss="modal">Close</button>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="modal fade" id="joinModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
          <div class="modal-header text-white" style="background-color: #3F84E5;">
            <h5 class="modal-title fw-bold">Reserve Open Play Slot(s)</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <form action="Open Play Process.php" method="POST">
            <div class="modal-body p-4">
              <input type="hidden" name="action" value="join" />
              <input type="hidden" name="openplayid" id="joinOpenPlayId" />

              <ul class="list-group list-group-flush mb-3">
                <li class="list-group-item d-flex justify-content-between">
                  <span class="text-muted">Session:</span>
                  <strong id="joinTitle"></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                  <span class="text-muted">Venue:</span>
                  <span id="joinVenue"></span>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                  <span class="text-muted">Schedule:</span>
                  <strong id="joinSchedule"></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                  <span class="text-muted">Price per Slot:</span>
                  <span id="joinRateText"></span>
                </li>
              </ul>

              <div class="mb-3">
                <label for="slotsCount" class="form-label fw-semibold">Number of Slots to Reserve (You + Guests)</label>
                <input
                  type="number"
                  class="form-control"
                  id="slotsCount"
                  name="slots_reserved"
                  min="1"
                  max="1"
                  value="1"
                  required
                  oninput="updateJoinTotal()"
                />
                <small class="text-muted" id="maxSlotsHint"></small>
              </div>

              <div class="d-flex justify-content-between align-items-center bg-light p-3 rounded-3">
                <span class="fw-bold">Total Amount:</span>
                <strong class="fs-5 text-primary" id="joinTotalAmount">₱0.00</strong>
              </div>
            </div>
            <div class="modal-footer border-0">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn text-white fw-semibold px-4" style="background-color: #3F84E5;">
                Confirm & Join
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
      let currentSlotRate = 0;

      function openJoinModal(opId, title, venue, dateStr, timeSlot, rate, remaining) {
        currentSlotRate = parseFloat(rate);
        document.getElementById('joinOpenPlayId').value = opId;
        document.getElementById('joinTitle').textContent = title;
        document.getElementById('joinVenue').textContent = venue;
        document.getElementById('joinSchedule').textContent = dateStr + ' (' + timeSlot + ')';
        document.getElementById('joinRateText').textContent = '₱' + currentSlotRate.toFixed(2);

        const slotsInput = document.getElementById('slotsCount');
        slotsInput.value = 1;
        slotsInput.max = remaining;
        document.getElementById('maxSlotsHint').textContent = 'Maximum ' + remaining + ' slot(s) available.';

        updateJoinTotal();
      }

      function updateJoinTotal() {
        const count = parseInt(document.getElementById('slotsCount').value) || 1;
        const total = count * currentSlotRate;
        document.getElementById('joinTotalAmount').textContent = '₱' + total.toFixed(2);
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