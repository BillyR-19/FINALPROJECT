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

$courtsSql = "SELECT COURTID, COURT_NAME, LOCATION, HOURLY_RATE, IMAGE_PATH, STATUS FROM COURTS ORDER BY COURTID ASC";
$courtsStmt = sqlsrv_query($CON, $courtsSql);
$courtsList = [];
while ($courtsStmt && $row = sqlsrv_fetch_array($courtsStmt, SQLSRV_FETCH_ASSOC)) {
    $courtsList[] = $row;
}

$takenTodayByCourt = [];
$bTodayStmt = sqlsrv_query(
    $CON,
    "SELECT COURTID, TIME_SLOT FROM COURT_BOOKINGS WHERE BOOKING_DATE = CONVERT(DATE, '$safeToday') AND STATUS != 'Cancelled'"
);
while ($bTodayStmt && $bRow = sqlsrv_fetch_array($bTodayStmt, SQLSRV_FETCH_ASSOC)) {
    $takenTodayByCourt[(int)$bRow['COURTID']][] = trim($bRow['TIME_SLOT']);
}

$opTodayStmt = sqlsrv_query(
    $CON,
    "SELECT COURTID, TIME_SLOT FROM OPEN_PLAYS WHERE PLAY_DATE = CONVERT(DATE, '$safeToday') AND STATUS != 'Cancelled'"
);
while ($opTodayStmt && $opRow = sqlsrv_fetch_array($opTodayStmt, SQLSRV_FETCH_ASSOC)) {
    $cid = (int)$opRow['COURTID'];
    $opRange = trim($opRow['TIME_SLOT']);
    if (strpos($opRange, '-') !== false) {
        [$opStartStr, $opEndStr] = array_map('trim', explode('-', $opRange));
        $opStart = strtotime($opStartStr);
        $opEnd = strtotime($opEndStr);
        foreach ($allTimeSlots as $slot) {
            [$sStartStr, $sEndStr] = array_map('trim', explode('-', $slot));
            if (strtotime($sStartStr) < $opEnd && strtotime($sEndStr) > $opStart) {
                $takenTodayByCourt[$cid][] = $slot;
            }
        }
    }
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

$openPlaysSql = "SELECT op.OPENPLAYID, op.COURTID, op.SESSION_TITLE, op.PLAY_DATE, op.TIME_SLOT, op.SKILL_LEVEL,
                        op.MAX_SLOTS, op.PRICE_PER_SLOT, c.COURT_NAME, c.LOCATION,
                        ISNULL((SELECT SUM(SLOTS_RESERVED) FROM OPEN_PLAY_ROSTER r 
                                WHERE r.OPENPLAYID = op.OPENPLAYID AND r.STATUS = 'Joined'), 0) AS TAKEN_SLOTS
                 FROM OPEN_PLAYS op
                 INNER JOIN COURTS c ON op.COURTID = c.COURTID
                 WHERE op.PLAY_DATE >= CONVERT(DATE, '$safeToday')
                   AND op.STATUS != 'Cancelled'
                   AND c.STATUS = 'Available'
                 ORDER BY op.PLAY_DATE ASC, op.TIME_SLOT ASC";
$openPlaysStmt = sqlsrv_query($CON, $openPlaysSql);
$openPlaysList = [];
while ($openPlaysStmt && $row = sqlsrv_fetch_array($openPlaysStmt, SQLSRV_FETCH_ASSOC)) {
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

    if (!$isBlocked && count($openPlaysList) < 3) {
        $openPlaysList[] = $row;
    }
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Home</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65"
      crossorigin="anonymous"
    />
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="pb-5 mb-4" style="background-color: #ebf2fa">
    <nav
      class="navbar navbar-expand-lg navbar-dark py-2"
      style="background-color: #3f84e5"
    >
      <div class="container-fluid">
        <a class="navbar-brand bg-white text-dark rounded px-3 fw-bold" href="Home Page.php"
          ><img
            src="Images/PicklePro Logo.png"
            alt="Logo"
            width="45"
            height="35"
            class="pe-2 me-2 border-end border-2"
          />
          PicklePro</a
        >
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
            <a class="nav-link bg-white text-dark rounded px-3" aria-current="page" href="Home Page.php">Home</a>
            <a class="nav-link" href="Book Court Page.php">Book Court</a>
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

    <?php if (!empty($courtsList)): ?>
      <div
        id="carouselExampleDark"
        class="carousel carousel-light slide"
        data-bs-ride="carousel"
      >
        <div class="carousel-indicators">
          <?php foreach ($courtsList as $index => $c): ?>
            <button
              type="button"
              data-bs-target="#carouselExampleDark"
              data-bs-slide-to="<?= $index ?>"
              class="<?= $index === 0 ? 'active' : '' ?>"
              aria-current="<?= $index === 0 ? 'true' : 'false' ?>"
              aria-label="Slide <?= $index + 1 ?>"
            ></button>
          <?php endforeach; ?>
        </div>

        <div class="carousel-inner">
          <?php foreach ($courtsList as $index => $c): ?>
            <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>" data-bs-interval="3000">
              <img
                src="<?= htmlspecialchars($c['IMAGE_PATH']) ?>"
                class="d-block w-100 mx-auto"
                style="object-fit: cover; object-position: 100% 65%"
                alt="<?= htmlspecialchars($c['COURT_NAME']) ?>"
              />
              <div class="carousel-caption d-none d-md-block">
                <h2><?= htmlspecialchars($c['COURT_NAME']) ?></h2>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <button class="carousel-control-prev" type="button" data-bs-target="#carouselExampleDark" data-bs-slide="prev">
          <span class="carousel-control-prev-icon" aria-hidden="true"></span>
          <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#carouselExampleDark" data-bs-slide="next">
          <span class="carousel-control-next-icon" aria-hidden="true"></span>
          <span class="visually-hidden">Next</span>
        </button>
      </div>
    <?php endif; ?>

    <div class="container px-4 my-5" id="Courts">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h3 class="fw-bold text-dark mb-0">Pickleball Courts</h3>
          <small class="text-muted">Live availability across our partner venues today (<?= date('M d, Y') ?>)</small>
        </div>
        <a href="Book Court Page.php" class="btn text-white fw-semibold btn-sm px-3" style="background-color: #3f84e5;">
          Book a Court
        </a>
      </div>

      <div class="row g-4 mb-5">
        <?php foreach ($courtsList as $c): ?>
          <?php
            $cid = (int)$c['COURTID'];
            $uniqueTaken = count(array_unique($takenTodayByCourt[$cid] ?? []));
            $totalDailySlots = count($allTimeSlots);
            $openToday = max(0, $totalDailySlots - $uniqueTaken);
            $isAvailable = ($c['STATUS'] === 'Available');
          ?>
          <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
              <img
                src="<?= htmlspecialchars($c['IMAGE_PATH']) ?>"
                class="card-img-top"
                style="height: 150px; object-fit: cover;"
                alt="<?= htmlspecialchars($c['COURT_NAME']) ?>"
              />
              <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <?php if ($isAvailable): ?>
                    <span class="badge bg-success">Available</span>
                  <?php else: ?>
                    <span class="badge bg-danger">Maintenance</span>
                  <?php endif; ?>
                  <span class="fw-bold text-primary small">₱<?= number_format($c['HOURLY_RATE'], 0) ?>/hr</span>
                </div>
                <h6 class="fw-bold mb-1"><?= htmlspecialchars($c['COURT_NAME']) ?></h6>
                <p class="text-muted small mb-2">📍 <?= htmlspecialchars($c['LOCATION']) ?></p>
                <p class="small mb-3 <?= $openToday > 0 ? 'text-success' : 'text-danger' ?>">
                  <?= $isAvailable ? "$openToday of $totalDailySlots slots open today" : "Closed for maintenance" ?>
                </p>
                <a
                  href="Book Court Page.php?search=<?= urlencode($c['COURT_NAME']) ?>"
                  class="btn btn-sm btn-outline-primary fw-semibold mt-auto <?= !$isAvailable ? 'disabled' : '' ?>"
                >
                  Select Slot
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h3 class="fw-bold text-dark mb-0">Join Open Plays!</h3>
          <small class="text-muted">Upcoming public sessions and remaining player slots</small>
        </div>
        <a href="Open Plays Page.php" class="btn btn-outline-primary fw-semibold btn-sm px-3">
          View All Open Plays
        </a>
      </div>

      <?php if (empty($openPlaysList)): ?>
        <div class="alert alert-info rounded-4 text-center py-4">
          No upcoming Open Play sessions scheduled right now.
        </div>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach ($openPlaysList as $op): ?>
            <?php
              $playDateStr = ($op['PLAY_DATE'] instanceof DateTime) ? $op['PLAY_DATE']->format('Y-m-d') : $op['PLAY_DATE'];
              $maxSlots = (int)$op['MAX_SLOTS'];
              $takenSlots = (int)$op['TAKEN_SLOTS'];
              $slotsLeft = max(0, $maxSlots - $takenSlots);
            ?>
            <div class="col-md-4">
              <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body d-flex flex-column p-4">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-info text-dark"><?= htmlspecialchars($op['SKILL_LEVEL']) ?></span>
                    <?php if ($slotsLeft > 0): ?>
                      <span class="badge bg-success"><?= $slotsLeft ?> slots left</span>
                    <?php else: ?>
                      <span class="badge bg-danger">Full</span>
                    <?php endif; ?>
                  </div>
                  <h5 class="fw-bold mb-1"><?= htmlspecialchars($op['SESSION_TITLE']) ?></h5>
                  <p class="text-muted small mb-3">📍 <?= htmlspecialchars($op['COURT_NAME']) ?> &bull; <?= htmlspecialchars($op['LOCATION']) ?></p>

                  <div class="bg-light rounded-3 p-2 small mb-3">
                    <div><strong>Date:</strong> <?= date('M d, Y', strtotime($playDateStr)) ?></div>
                    <div><strong>Time:</strong> <?= htmlspecialchars($op['TIME_SLOT']) ?></div>
                    <div><strong>Roster:</strong> <?= $takenSlots ?> / <?= $maxSlots ?> players joined &bull; ₱<?= number_format($op['PRICE_PER_SLOT'], 0) ?>/slot</div>
                  </div>

                  <a href="Open Plays Page.php" class="btn btn-sm text-white fw-semibold mt-auto" style="background-color: #3f84e5;">
                    <?= $slotsLeft > 0 ? 'Join Open Play' : 'View Roster' ?>
                  </a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4"
      crossorigin="anonymous"
    ></script>
    <script>
      const courtsSection = document.getElementById("Courts");
      const observer = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              courtsSection.classList.add("in-view");
            }
          });
        },
        { threshold: 0.2 },
      );
      if (courtsSection) {
        observer.observe(courtsSection);
      }
    </script>
    <footer
      class="fixed-bottom text-white py-3 shadow"
      style="background-color: #32373b"
    >
      <div
        class="container d-flex flex-column flex-md-row justify-content-center align-items-center"
      >
        <div class="d-flex align-items-center mb-2 mb-md-0">
          <img
            src="Images/PicklePro Logo.png"
            alt="PicklePro Logo"
            width="30"
            height="25"
            class="bg-white rounded p-1 me-2"
          />
          <span class="fw-bold">PicklePro</span>
          <span class="ms-2 small opacity-75">2026 All rights reserved.</span>
        </div>
      </div>
    </footer>
  </body>
</html>