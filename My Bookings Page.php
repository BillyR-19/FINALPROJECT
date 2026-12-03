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

$userStmt = sqlsrv_query($CON, "SELECT EMAIL, FULLNAME FROM CLIENTACCOUNTS WHERE CLIENTID = $clientId");
$userRow = $userStmt ? sqlsrv_fetch_array($userStmt, SQLSRV_FETCH_ASSOC) : null;
$playerDisplay = (!empty(trim($userRow['FULLNAME'] ?? ''))) ? trim($userRow['FULLNAME']) : ($userRow['EMAIL'] ?? 'Player');

$courtSql = "SELECT b.BOOKINGID, b.BOOKING_DATE, b.TIME_SLOT, b.TOTAL_AMOUNT, b.STATUS, b.CREATED_AT,
                    c.COURT_NAME, c.LOCATION, c.IMAGE_PATH
             FROM COURT_BOOKINGS b
             INNER JOIN COURTS c ON b.COURTID = c.COURTID
             WHERE b.CLIENTID = $clientId AND b.BOOKING_TYPE = 'Player'
             ORDER BY b.BOOKING_DATE DESC, b.BOOKINGID DESC";
$courtStmt = sqlsrv_query($CON, $courtSql);

$courtBookings = [];
while ($courtStmt && $row = sqlsrv_fetch_array($courtStmt, SQLSRV_FETCH_ASSOC)) {
    $courtBookings[] = $row;
}

$opSql = "SELECT r.ROSTERID, r.OPENPLAYID, r.SLOTS_RESERVED, r.STATUS AS ROSTER_STATUS, r.JOINED_AT,
                 op.SESSION_TITLE, op.PLAY_DATE, op.TIME_SLOT, op.SKILL_LEVEL, op.PRICE_PER_SLOT, op.STATUS AS SESSION_STATUS,
                 c.COURT_NAME, c.LOCATION, c.IMAGE_PATH
          FROM OPEN_PLAY_ROSTER r
          INNER JOIN OPEN_PLAYS op ON r.OPENPLAYID = op.OPENPLAYID
          INNER JOIN COURTS c ON op.COURTID = c.COURTID
          WHERE r.CLIENTID = $clientId
          ORDER BY op.PLAY_DATE DESC, r.ROSTERID DESC";
$opStmt = sqlsrv_query($CON, $opSql);

$openPlayBookings = [];
while ($opStmt && $row = sqlsrv_fetch_array($opStmt, SQLSRV_FETCH_ASSOC)) {
    $openPlayBookings[] = $row;
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>My Bookings - PicklePro</title>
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
            <a class="nav-link" href="Open Plays Page.php">Open Plays</a>
            <a class="nav-link bg-white text-dark rounded px-3" aria-current="page" href="My Bookings Page.php">My Bookings</a>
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
      <h2 class="fw-bold text-dark mb-1">My Bookings & Receipts</h2>
      <p class="text-muted mb-4">View your court reservations, Open Play entries, and official digital receipts.</p>

      <?php if (isset($_GET['booked']) && $_GET['booked'] === 'success'): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
          <strong>Booking Confirmed!</strong> Your court reservation has been added below.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'cancelled'): ?>
        <div class="alert alert-warning alert-dismissible fade show rounded-3 shadow-sm" role="alert">
          Your court reservation has been cancelled and the time slot is now open again.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'left'): ?>
        <div class="alert alert-warning alert-dismissible fade show rounded-3 shadow-sm" role="alert">
          You have left the Open Play session and your slots were released.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'removed'): ?>
        <div class="alert alert-secondary alert-dismissible fade show rounded-3 shadow-sm" role="alert">
          Receipt has been removed from your booking history.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <ul class="nav nav-pills mb-4 gap-2" role="tablist">
        <li class="nav-item">
          <button class="nav-link active fw-semibold" data-bs-toggle="pill" data-bs-target="#courtBookingsTab" type="button">
            Court Reservations (<?= count($courtBookings) ?>)
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#openPlayBookingsTab" type="button">
            Open Play Entries (<?= count($openPlayBookings) ?>)
          </button>
        </li>
      </ul>

      <div class="tab-content">
        <div class="tab-pane fade show active" id="courtBookingsTab">
          <?php if (empty($courtBookings)): ?>
            <div class="card border-0 shadow-sm rounded-4 text-center py-5">
              <div class="card-body">
                <h5 class="fw-bold text-muted">No Court Reservations Yet</h5>
                <p class="text-muted small mb-3">Ready to hit the court? Reserve a private slot now.</p>
                <a href="Book Court Page.php" class="btn text-white fw-semibold px-4" style="background-color: #3F84E5;">
                  Book a Court
                </a>
              </div>
            </div>
          <?php else: ?>
            <div class="row g-4">
              <?php foreach ($courtBookings as $b): ?>
                <?php
                  $bDateStr = ($b['BOOKING_DATE'] instanceof DateTime) ? $b['BOOKING_DATE']->format('Y-m-d') : $b['BOOKING_DATE'];
                  $isCancelled = ($b['STATUS'] === 'Cancelled');
                  $isUpcoming = (!$isCancelled && $bDateStr >= $today);
                  $refCode = 'PP-CRT-' . str_pad($b['BOOKINGID'], 5, '0', STR_PAD_LEFT);
                ?>
                <div class="col-lg-6">
                  <div class="card border-0 shadow rounded-4 h-100 overflow-hidden">
                    <div class="row g-0 h-100">
                      <div class="col-md-4">
                        <img
                          src="<?= htmlspecialchars($b['IMAGE_PATH']) ?>"
                          class="img-fluid h-100 w-100"
                          style="object-fit: cover; min-height: 200px;"
                          alt="<?= htmlspecialchars($b['COURT_NAME']) ?>"
                        />
                      </div>
                      <div class="col-md-8">
                        <div class="card-body d-flex flex-column h-100">
                          <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-bold"><?= $refCode ?></span>
                            <?php if ($isCancelled): ?>
                              <span class="badge bg-danger">Cancelled</span>
                            <?php elseif ($isUpcoming): ?>
                              <span class="badge bg-success">Upcoming</span>
                            <?php else: ?>
                              <span class="badge bg-secondary">Completed</span>
                            <?php endif; ?>
                          </div>

                          <h5 class="fw-bold mb-1"><?= htmlspecialchars($b['COURT_NAME']) ?></h5>
                          <p class="text-muted small mb-2">📍 <?= htmlspecialchars($b['LOCATION']) ?></p>

                          <div class="bg-light rounded-3 p-2 small mb-3">
                            <div><strong>Date:</strong> <?= date('l, M d, Y', strtotime($bDateStr)) ?></div>
                            <div><strong>Time:</strong> <?= htmlspecialchars($b['TIME_SLOT']) ?></div>
                            <div><strong>Total Paid:</strong> ₱<?= number_format($b['TOTAL_AMOUNT'], 2) ?></div>
                          </div>

                          <div class="d-flex flex-wrap gap-2 mt-auto">
                            <button
                              type="button"
                              class="btn btn-sm text-white fw-semibold"
                              style="background-color: #3F84E5;"
                              data-bs-toggle="modal"
                              data-bs-target="#receiptModal"
                              onclick="openReceiptModal(
                                'court',
                                <?= (int)$b['BOOKINGID'] ?>,
                                <?= htmlspecialchars(json_encode($refCode)) ?>,
                                'Private Court Reservation',
                                <?= htmlspecialchars(json_encode($b['COURT_NAME'])) ?>,
                                <?= htmlspecialchars(json_encode($b['LOCATION'])) ?>,
                                <?= htmlspecialchars(json_encode(date('F d, Y', strtotime($bDateStr)))) ?>,
                                <?= htmlspecialchars(json_encode($b['TIME_SLOT'])) ?>,
                                '1 Court (1 Hour)',
                                <?= (float)$b['TOTAL_AMOUNT'] ?>,
                                <?= htmlspecialchars(json_encode($b['STATUS'])) ?>
                              )"
                            >
                              View Receipt
                            </button>

                            <?php if ($isUpcoming): ?>
                              <form action="My Bookings Process.php" method="POST" class="d-inline" onsubmit="return confirm('Cancel this court reservation?');">
                                <input type="hidden" name="action" value="cancel_court" />
                                <input type="hidden" name="bookingid" value="<?= $b['BOOKINGID'] ?>" />
                                <button type="submit" class="btn btn-sm btn-outline-warning text-dark fw-semibold">
                                  Cancel
                                </button>
                              </form>
                            <?php endif; ?>

                            <form action="My Bookings Process.php" method="POST" class="d-inline ms-auto" onsubmit="return confirm('Remove this receipt permanently?');">
                              <input type="hidden" name="action" value="remove_court_receipt" />
                              <input type="hidden" name="bookingid" value="<?= $b['BOOKINGID'] ?>" />
                              <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold">
                                Remove Receipt
                              </button>
                            </form>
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

        <div class="tab-pane fade" id="openPlayBookingsTab">
          <?php if (empty($openPlayBookings)): ?>
            <div class="card border-0 shadow-sm rounded-4 text-center py-5">
              <div class="card-body">
                <h5 class="fw-bold text-muted">No Open Play Entries Yet</h5>
                <p class="text-muted small mb-3">Join a public Open Play session to meet fellow players.</p>
                <a href="Open Plays Page.php" class="btn text-white fw-semibold px-4" style="background-color: #3F84E5;">
                  Browse Open Plays
                </a>
              </div>
            </div>
          <?php else: ?>
            <div class="row g-4">
              <?php foreach ($openPlayBookings as $op): ?>
                <?php
                  $pDateStr = ($op['PLAY_DATE'] instanceof DateTime) ? $op['PLAY_DATE']->format('Y-m-d') : $op['PLAY_DATE'];
                  $slots = (int)$op['SLOTS_RESERVED'];
                  $totalFee = $slots * (float)$op['PRICE_PER_SLOT'];
                  $isCancelled = ($op['SESSION_STATUS'] === 'Cancelled' || $op['ROSTER_STATUS'] !== 'Joined');
                  $isUpcoming = (!$isCancelled && $pDateStr >= $today);
                  $opRefCode = 'PP-OP-' . str_pad($op['ROSTERID'], 5, '0', STR_PAD_LEFT);
                ?>
                <div class="col-lg-6">
                  <div class="card border-0 shadow rounded-4 h-100 overflow-hidden">
                    <div class="row g-0 h-100">
                      <div class="col-md-4">
                        <img
                          src="<?= htmlspecialchars($op['IMAGE_PATH']) ?>"
                          class="img-fluid h-100 w-100"
                          style="object-fit: cover; min-height: 200px;"
                          alt="<?= htmlspecialchars($op['COURT_NAME']) ?>"
                        />
                      </div>
                      <div class="col-md-8">
                        <div class="card-body d-flex flex-column h-100">
                          <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-bold"><?= $opRefCode ?></span>
                            <?php if ($isCancelled): ?>
                              <span class="badge bg-danger">Cancelled</span>
                            <?php elseif ($isUpcoming): ?>
                              <span class="badge bg-success">Joined (<?= $slots ?> <?= $slots > 1 ? 'slots' : 'slot' ?>)</span>
                            <?php else: ?>
                              <span class="badge bg-secondary">Completed</span>
                            <?php endif; ?>
                          </div>

                          <h5 class="fw-bold mb-1"><?= htmlspecialchars($op['SESSION_TITLE']) ?></h5>
                          <p class="text-muted small mb-2">📍 <?= htmlspecialchars($op['COURT_NAME']) ?> &bull; <?= htmlspecialchars($op['LOCATION']) ?></p>

                          <div class="bg-light rounded-3 p-2 small mb-3">
                            <div><strong>Date:</strong> <?= date('l, M d, Y', strtotime($pDateStr)) ?></div>
                            <div><strong>Time:</strong> <?= htmlspecialchars($op['TIME_SLOT']) ?></div>
                            <div><strong>Total Fee:</strong> ₱<?= number_format($totalFee, 2) ?> (<?= $slots ?> <?= $slots > 1 ? 'players' : 'player' ?>)</div>
                          </div>

                          <div class="d-flex flex-wrap gap-2 mt-auto">
                            <button
                              type="button"
                              class="btn btn-sm text-white fw-semibold"
                              style="background-color: #3F84E5;"
                              data-bs-toggle="modal"
                              data-bs-target="#receiptModal"
                              onclick="openReceiptModal(
                                'openplay',
                                <?= (int)$op['ROSTERID'] ?>,
                                <?= htmlspecialchars(json_encode($opRefCode)) ?>,
                                <?= htmlspecialchars(json_encode('Open Play: ' . $op['SESSION_TITLE'])) ?>,
                                <?= htmlspecialchars(json_encode($op['COURT_NAME'])) ?>,
                                <?= htmlspecialchars(json_encode($op['LOCATION'])) ?>,
                                <?= htmlspecialchars(json_encode(date('F d, Y', strtotime($pDateStr)))) ?>,
                                <?= htmlspecialchars(json_encode($op['TIME_SLOT'])) ?>,
                                <?= htmlspecialchars(json_encode($slots . ' Player Slot(s)')) ?>,
                                <?= $totalFee ?>,
                                <?= htmlspecialchars(json_encode($isCancelled ? 'Cancelled' : 'Confirmed')) ?>
                              )"
                            >
                              View Receipt
                            </button>

                            <?php if ($isUpcoming): ?>
                              <form action="My Bookings Process.php" method="POST" class="d-inline" onsubmit="return confirm('Leave this Open Play session?');">
                                <input type="hidden" name="action" value="leave_openplay" />
                                <input type="hidden" name="openplayid" value="<?= $op['OPENPLAYID'] ?>" />
                                <button type="submit" class="btn btn-sm btn-outline-warning text-dark fw-semibold">
                                  Leave
                                </button>
                              </form>
                            <?php endif; ?>

                            <form action="My Bookings Process.php" method="POST" class="d-inline ms-auto" onsubmit="return confirm('Remove this Open Play receipt permanently?');">
                              <input type="hidden" name="action" value="remove_openplay_receipt" />
                              <input type="hidden" name="rosterid" value="<?= $op['ROSTERID'] ?>" />
                              <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold">
                                Remove Receipt
                              </button>
                            </form>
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
      </div>
    </div>

    <div class="modal fade" id="receiptModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
          <div class="modal-header text-white" style="background-color: #3F84E5;">
            <h5 class="modal-title fw-bold">PicklePro Official Receipt</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body p-4">
            <div class="text-center border-bottom pb-3 mb-3">
              <img src="Images/PicklePro Logo.png" alt="PicklePro" width="45" height="35" class="mb-2" />
              <h5 class="fw-bold mb-0">PicklePro Reservation Receipt</h5>
              <small class="text-muted" id="recRefCode"></small>
            </div>

            <ul class="list-group list-group-flush small mb-3">
              <li class="list-group-item d-flex justify-content-between px-0">
                <span class="text-muted">Player:</span>
                <strong><?= htmlspecialchars($playerDisplay) ?></strong>
              </li>
              <li class="list-group-item d-flex justify-content-between px-0">
                <span class="text-muted">Booking Type:</span>
                <strong id="recType"></strong>
              </li>
              <li class="list-group-item d-flex justify-content-between px-0">
                <span class="text-muted">Venue / Court:</span>
                <strong id="recCourt"></strong>
              </li>
              <li class="list-group-item d-flex justify-content-between px-0">
                <span class="text-muted">Location:</span>
                <span id="recLocation"></span>
              </li>
              <li class="list-group-item d-flex justify-content-between px-0">
                <span class="text-muted">Date:</span>
                <strong id="recDate"></strong>
              </li>
              <li class="list-group-item d-flex justify-content-between px-0">
                <span class="text-muted">Time Slot:</span>
                <strong id="recSlot"></strong>
              </li>
              <li class="list-group-item d-flex justify-content-between px-0">
                <span class="text-muted">Quantity:</span>
                <span id="recQty"></span>
              </li>
              <li class="list-group-item d-flex justify-content-between px-0">
                <span class="text-muted">Status:</span>
                <span class="badge bg-success" id="recStatus"></span>
              </li>
            </ul>

            <div class="bg-light rounded-3 p-3 d-flex justify-content-between align-items-center">
              <span class="fw-bold">Total Amount:</span>
              <strong class="fs-4 text-primary" id="recTotal"></strong>
            </div>
          </div>
          <div class="modal-footer border-0 d-flex justify-content-between">
            <form action="My Bookings Process.php" method="POST" onsubmit="return confirm('Remove this receipt permanently?');">
              <input type="hidden" name="action" id="modalRemoveAction" />
              <input type="hidden" name="bookingid" id="modalRemoveBookingId" />
              <input type="hidden" name="rosterid" id="modalRemoveRosterId" />
              <button type="submit" class="btn btn-outline-danger fw-semibold">
                Remove Receipt
              </button>
            </form>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
              <button type="button" class="btn text-white fw-semibold" style="background-color: #3F84E5;" onclick="window.print()">
                Print Receipt
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4"
      crossorigin="anonymous"
    ></script>
    <script>
      function openReceiptModal(kind, recordId, refCode, type, court, location, dateStr, slot, qty, total, status) {
        document.getElementById('recRefCode').textContent = 'Reference #: ' + refCode;
        document.getElementById('recType').textContent = type;
        document.getElementById('recCourt').textContent = court;
        document.getElementById('recLocation').textContent = location;
        document.getElementById('recDate').textContent = dateStr;
        document.getElementById('recSlot').textContent = slot;
        document.getElementById('recQty').textContent = qty;
        document.getElementById('recTotal').textContent = '₱' + parseFloat(total).toFixed(2);

        const statusBadge = document.getElementById('recStatus');
        statusBadge.textContent = status;
        statusBadge.className = (status === 'Cancelled') ? 'badge bg-danger' : 'badge bg-success';

        // Configure the Remove Receipt form inside the modal
        if (kind === 'court') {
          document.getElementById('modalRemoveAction').value = 'remove_court_receipt';
          document.getElementById('modalRemoveBookingId').value = recordId;
          document.getElementById('modalRemoveRosterId').value = '';
        } else {
          document.getElementById('modalRemoveAction').value = 'remove_openplay_receipt';
          document.getElementById('modalRemoveBookingId').value = '';
          document.getElementById('modalRemoveRosterId').value = recordId;
        }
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