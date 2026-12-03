<?php
session_start();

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $EMAIL = trim($_POST['emailInput'] ?? '');
    $PASSWORD = $_POST['passwordInput'] ?? '';
    $safeEmail = str_replace("'", "''", $EMAIL);

    $sql = "SELECT * FROM CLIENTACCOUNTS WHERE EMAIL = '$safeEmail'";
    $stmt = sqlsrv_query($CON, $sql);

    if ($stmt && $user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        if (password_verify($PASSWORD, $user['PASSWORD']) || $PASSWORD === $user['PASSWORD']) {
            $_SESSION['CLIENTID'] = $user['CLIENTID'];
            header("Location: Home Page.php");
            exit();
        }
    }

    header("Location: Login Page.php?error=invalid");
    exit();
}

$today = date('Y-m-d');
$safeToday = str_replace("'", "''", $today);

$courtsSql = "SELECT COURTID, COURT_NAME, DESCRIPTION, IMAGE_PATH
              FROM COURTS
              WHERE STATUS = 'Available'
              ORDER BY COURTID ASC";
$courtsStmt = sqlsrv_query($CON, $courtsSql);
$carouselCourts = [];
while ($courtsStmt && $row = sqlsrv_fetch_array($courtsStmt, SQLSRV_FETCH_ASSOC)) {
    $carouselCourts[] = $row;
}
$previewCourts = array_slice($carouselCourts, 0, 4);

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

$opSql = "SELECT op.OPENPLAYID, op.COURTID, op.SESSION_TITLE, op.PLAY_DATE, op.TIME_SLOT, op.SKILL_LEVEL,
                 op.MAX_SLOTS, op.PRICE_PER_SLOT, c.COURT_NAME, c.LOCATION,
                 ISNULL((SELECT SUM(SLOTS_RESERVED) FROM OPEN_PLAY_ROSTER r
                         WHERE r.OPENPLAYID = op.OPENPLAYID AND r.STATUS = 'Joined'), 0) AS TAKEN_SLOTS
          FROM OPEN_PLAYS op
          INNER JOIN COURTS c ON op.COURTID = c.COURTID
          WHERE op.PLAY_DATE >= CONVERT(DATE, '$safeToday')
            AND op.STATUS != 'Cancelled'
            AND c.STATUS = 'Available'
          ORDER BY op.PLAY_DATE ASC, op.TIME_SLOT ASC";
$opStmt = sqlsrv_query($CON, $opSql);
$previewOpenPlays = [];
while ($opStmt && $row = sqlsrv_fetch_array($opStmt, SQLSRV_FETCH_ASSOC)) {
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

    if (!$isBlocked && count($previewOpenPlays) < 3) {
        $previewOpenPlays[] = $row;
    }
}
?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login</title>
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
      class="navbar navbar-expand-lg navbar-dark"
      style="background-color: #3c91e6"
    >
      <div class="container-fluid justify-content-start">
        <a
          class="navbar-brand bg-white text-dark rounded px-3 fw-bold"
          href="Login Page.php"
          ><img
            src="Images/PicklePro Logo.png"
            alt="Logo"
            width="55"
            height="35"
            class="pe-2 me-2 border-end border-2"
          />PicklePro</a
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
        <div class="collapse navbar-collapse" id="navbarNavAltMarkup">
          <div class="navbar-nav w-100">
            <a class="nav-link" href="#Courts">Courts</a>
            <a class="nav-link" href="#OpenPlays">Open Plays</a>
          </div>
        </div>
        <a
          class="nav-link bg-white text-dark rounded px-2"
          href="Manager Registration.php"
          >Admin Login</a
        >
      </div>
    </nav>

    <?php if (!empty($carouselCourts)): ?>
      <div
        id="carouselExampleDark"
        class="carousel carousel-light slide"
        data-bs-ride="carousel"
      >
        <div class="carousel-indicators">
          <?php foreach ($carouselCourts as $index => $c): ?>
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
          <?php foreach ($carouselCourts as $index => $c): ?>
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

    <div class="container-fluid px-4 px-lg-5 mt-5 pt-4 mb-5">
      <div class="row align-items-stretch g-4">
        <div class="col-lg-6 text-center text-lg-start">
          <div class="card border-0 shadow rounded-4">
            <div class="d-inline-flex align-items-center bg-white rounded-3 px-3 py-2 mb-3">
              <img
                src="Images/PicklePro Logo.png"
                alt="PicklePro Logo"
                width="75"
                height="55"
                class="pe-3 me-3 border-end border-2"
              />
              <h1 class="fw-bold mb-0">PicklePro</h1>
            </div>
            <h2 class="fw-bold text-dark mb-3 mx-3">
              Book Courts & Join Open Plays Effortlessly
            </h2>
            <p class="lead text-muted mx-3">
              Your all-in-one pickleball reservation platform. Browse top local
              courts, schedule private sessions, join community open plays, and
              manage all your bookings in one place.
            </p>
            <img
              src="Images\picklebg.png"
              class="d-block w-100 mx-auto rounded"
              style="max-height: 185px; object-fit: cover; object-position: 100% 65%;"
            />
          </div>
        </div>

        <div class="col-lg-6 justify-content-center">
          <div id="Login" class="card border-0 shadow rounded-4 login-pop">
            <div class="card-body">
              <h3 class="fw-bold text-center mb-4">Welcome To PicklePro</h3>
              <div
                id="invalidAlert"
                class="alert alert-danger alert-dismissible fade show rounded-3 text-center py-2 d-none"
                role="alert"
              >
                Invalid email or password. Please try again.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>

              <form action="Login Page.php" method="POST">
                <div class="mb-3">
                  <label for="emailInput" class="form-label fw-semibold">Email address</label>
                  <input
                    type="email"
                    class="form-control form-control-lg"
                    id="emailInput"
                    name="emailInput"
                    placeholder="name@example.com"
                    required
                  />
                </div>
                <div class="mb-3">
                  <label for="passwordInput" class="form-label fw-semibold">Password</label>
                  <input
                    type="password"
                    class="form-control form-control-lg"
                    id="passwordInput"
                    name="passwordInput"
                    placeholder="Enter your password"
                    required
                  />
                </div>
                <div class="d-grid">
                  <button
                    type="submit"
                    class="btn btn-lg text-white fw-semibold"
                    style="background-color: #3f84e5"
                  >
                    Log In
                  </button>
                </div>
              </form>
              <hr class="my-4" />
              <p class="text-center text-muted mb-0">
                Don't have an account?
                <a
                  href="Registration Page.php"
                  class="fw-semibold text-decoration-none"
                  style="color: #3f84e5"
                  >Sign Up</a
                >
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <hr class="my-1 border-2 opacity-75" style="border-color: #3f84e5" />

    <div id="Courts">
      <div class="d-flex justify-content-center align-items-center">
        <div class="pb-2">
          <h2 class="fw-bold text-dark mb-1">Check Courts Here</h2>
        </div>
      </div>

      <div class="container-fluid px-4 px-lg-5 mb-5">
        <div class="position-relative">
          <div class="row g-4">
            <?php foreach ($previewCourts as $c): ?>
              <div class="col-md-6 col-lg-3 court-slide">
                <div class="card border-0 shadow-lg rounded-4 h-100 court-card">
                  <img
                    src="<?= htmlspecialchars($c['IMAGE_PATH']) ?>"
                    class="card-img-top"
                    style="height: 210px; object-fit: cover"
                    alt="<?= htmlspecialchars($c['COURT_NAME']) ?>"
                  />
                  <div class="card-body d-flex flex-column">
                    <h5 class="card-title fw-bold"><?= htmlspecialchars($c['COURT_NAME']) ?></h5>
                    <p class="card-text text-muted"><?= htmlspecialchars($c['DESCRIPTION']) ?></p>
                    <a
                      href="#Login"
                      class="btn btn-primary mt-auto align-self-start"
                      onclick="popLoginCard()"
                    >
                      Book Court
                    </a>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="courts-fade-overlay">
            <a
              href="#Login"
              class="btn btn-light shadow fw-semibold rounded-pill px-3 py-2 d-inline-flex align-items-center gap-2 more-btn"
              style="color: #3f84e5"
              onclick="popLoginCard()"
            >
              More <span class="more-arrow">&rarr;</span>
            </a>
          </div>
        </div>
      </div>
    </div>

    <hr class="my-1 pb-2 border-2 opacity-75" style="border-color: #3f84e5" />

    <div id="OpenPlays" class="container-fluid px-4 px-lg-5 mb-5">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h2 class="fw-bold text-dark mb-1">Upcoming Open Plays</h2>
          <p class="text-muted mb-0">Drop in, rotate games, and meet local players.</p>
        </div>
        <a
          href="#Login"
          class="fw-semibold text-decoration-none"
          style="color: #3f84e5"
          onclick="popLoginCard()"
        >
          View All Sessions &rarr;
        </a>
      </div>

      <?php if (empty($previewOpenPlays)): ?>
        <div class="alert alert-info rounded-4 text-center py-4">
          No upcoming Open Play sessions scheduled yet. Log in to check court availability!
        </div>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach ($previewOpenPlays as $op): ?>
            <?php
              $playDateStr = ($op['PLAY_DATE'] instanceof DateTime) ? $op['PLAY_DATE']->format('Y-m-d') : $op['PLAY_DATE'];
              $maxSlots = (int)$op['MAX_SLOTS'];
              $takenSlots = (int)$op['TAKEN_SLOTS'];
              $percentFull = ($maxSlots > 0) ? min(100, round(($takenSlots / $maxSlots) * 100)) : 0;
              $isFull = ($takenSlots >= $maxSlots);
            ?>
            <div class="col-md-6 col-lg-4">
              <div class="card border-0 shadow-lg rounded-4 h-100 court-card">
                <div class="card-body p-4 d-flex flex-column">
                  <div class="d-flex justify-content-between align-items-center mb-3">
                    <span
                      class="badge rounded-pill px-3 py-2"
                      style="background-color: #ebf2fa; color: #3f84e5"
                    >
                      <?= htmlspecialchars($op['SKILL_LEVEL']) ?>
                    </span>
                    <span class="text-muted small fw-semibold">
                      <?= date('M d, Y', strtotime($playDateStr)) ?> &bull; <?= htmlspecialchars($op['TIME_SLOT']) ?>
                    </span>
                  </div>

                  <h5 class="card-title fw-bold mb-1"><?= htmlspecialchars($op['SESSION_TITLE']) ?></h5>
                  <p class="text-muted small mb-3">
                    📍 <?= htmlspecialchars($op['COURT_NAME']) ?> &bull; <?= htmlspecialchars($op['LOCATION']) ?>
                  </p>

                  <div class="mb-3">
                    <div class="d-flex justify-content-between small fw-semibold mb-1">
                      <span>Players Joined</span>
                      <span style="color: #3f84e5"><?= $takenSlots ?> / <?= $maxSlots ?> Spots</span>
                    </div>
                    <div class="progress" style="height: 8px">
                      <div
                        class="progress-bar <?= $isFull ? 'bg-danger' : '' ?>"
                        style="width: <?= $percentFull ?>%; background-color: #3f84e5"
                      ></div>
                    </div>
                  </div>

                  <div class="d-flex justify-content-between align-items-center mt-auto pt-3 border-top">
                    <span class="fw-bold text-dark">
                      ₱<?= number_format($op['PRICE_PER_SLOT'], 0) ?>
                      <small class="text-muted fw-normal">/ player</small>
                    </span>
                    <a
                      href="#Login"
                      class="btn btn-primary px-4 rounded-3"
                      onclick="popLoginCard()"
                    >
                      <?= $isFull ? 'View Roster' : 'Join Play' ?>
                    </a>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <hr class="my-2 border-2 opacity-75" style="border-color: #3f84e5" />

    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4"
      crossorigin="anonymous"
    ></script>
    <script>
      function popLoginCard() {
        const c = document.getElementById('Login');
        c.style.animation = 'none';
        c.offsetHeight;
        c.style.animation = 'targetPop 0.7s ease-out';
      }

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

      const params = new URLSearchParams(window.location.search);
      if (params.get("error") === "invalid") {
        document.getElementById("invalidAlert").classList.remove("d-none");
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