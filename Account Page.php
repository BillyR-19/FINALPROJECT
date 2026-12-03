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

$sql = "SELECT CLIENTID, EMAIL, FULLNAME, AVATAR_PATH, SKILL_LEVEL
        FROM CLIENTACCOUNTS
        WHERE CLIENTID = $clientId";
$stmt = sqlsrv_query($CON, $sql);
$user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$user) {
    die("Account not found.");
}

$fullName = $user['FULLNAME'] ?? '';
$email = $user['EMAIL'] ?? '';
$avatarPath = !empty($user['AVATAR_PATH']) ? $user['AVATAR_PATH'] : '';
$skillLevel = $user['SKILL_LEVEL'] ?? 'Beginner';

$skillOptions = ['Beginner', 'Intermediate', 'Advanced', 'Competitive / Pro'];
?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>My Account - PicklePro</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65"
      crossorigin="anonymous"
    />
  </head>
  <body class="pb-5 mb-5" style="background-color: #ebf2fa">
    <!-- Navbar -->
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
            <a class="nav-link" href="My Bookings Page.php">My Bookings</a>
            <div class="dropdown ms-lg-auto">
              <button class="btn btn-light text-dark fw-semibold dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                My Account
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item active" href="Account Page.php">Account Page</a></li>
                <li><a class="dropdown-item" href="Logout.php">Logout</a></li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </nav>

    <div class="container px-4 mt-4 mb-5">
      <h2 class="fw-bold text-dark mb-1">Player Profile & Account Settings</h2>
      <p class="text-muted mb-4">Customize your player avatar, display name, and skill level.</p>
      <?php if (isset($_GET['updated']) && $_GET['updated'] === 'success'): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
          <strong>Profile Saved!</strong> Your player profile has been updated.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php elseif (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
          <?= htmlspecialchars($_GET['error']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <form action="Account Update Process.php" method="POST" enctype="multipart/form-data">
        <div class="row g-4">
          <div class="col-lg-4">
            <div class="card border-0 shadow rounded-4 text-center p-4 h-100">
              <div class="card-body d-flex flex-column align-items-center">
                <div class="position-relative mb-3">
                  <?php if ($avatarPath !== '' && file_exists($avatarPath)): ?>
                    <img
                      id="avatarPreview"
                      src="<?= htmlspecialchars($avatarPath) ?>"
                      alt="Player Avatar"
                      class="rounded-circle border border-4 border-primary shadow-sm"
                      style="width: 130px; height: 130px; object-fit: cover;"
                    />
                  <?php else: ?>
                    <div
                      id="avatarFallback"
                      class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold fs-1 shadow-sm"
                      style="width: 130px; height: 130px; background-color: #3F84E5;"
                    >
                      <?= strtoupper(substr($fullName !== '' ? $fullName : $email, 0, 1)) ?>
                    </div>
                    <img
                      id="avatarPreview"
                      src=""
                      alt="Player Avatar"
                      class="rounded-circle border border-4 border-primary shadow-sm d-none"
                      style="width: 130px; height: 130px; object-fit: cover;"
                    />
                  <?php endif; ?>
                </div>

                <h5 class="fw-bold mb-1"><?= htmlspecialchars($fullName !== '' ? $fullName : 'PicklePro Player') ?></h5>
                <p class="text-muted small mb-2"><?= htmlspecialchars($email) ?></p>
                <span class="badge bg-info text-dark mb-4 px-3 py-2"><?= htmlspecialchars($skillLevel) ?></span>

                <div class="w-100 text-start mt-auto">
                  <label for="avatarInput" class="form-label fw-semibold small">Upload New Avatar</label>
                  <input
                    type="file"
                    class="form-control form-control-sm"
                    id="avatarInput"
                    name="avatar"
                    accept="image/png, image/jpeg, image/webp"
                    onchange="previewImage(event)"
                  />
                  <small class="text-muted d-block mt-1">JPG, PNG, or WEBP (Max 2MB)</small>
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-8">
            <div class="card border-0 shadow rounded-4 p-4">
              <div class="card-body">
                <h5 class="fw-bold border-bottom pb-2 mb-4">Player Information</h5>

                <div class="row g-3 mb-4">
                  <div class="col-md-6">
                    <label for="fullname" class="form-label fw-semibold">Display / Full Name</label>
                    <input
                      type="text"
                      class="form-control"
                      id="fullname"
                      name="fullname"
                      placeholder="Enter your name"
                      value="<?= htmlspecialchars($fullName) ?>"
                      required
                    />
                    <small class="text-muted">Shown to other players in Open Play rosters.</small>
                  </div>

                  <div class="col-md-6">
                    <label class="form-label fw-semibold">Email Address</label>
                    <input
                      type="email"
                      class="form-control bg-light"
                      value="<?= htmlspecialchars($email) ?>"
                      readonly
                    />
                    <small class="text-muted">Player ID: #<?= str_pad($clientId, 4, '0', STR_PAD_LEFT) ?></small>
                  </div>
                </div>
                <div class="mb-4">
                  <label for="skill_level" class="form-label fw-semibold">Skill Level</label>
                  <select class="form-select" id="skill_level" name="skill_level">
                    <?php foreach ($skillOptions as $lvl): ?>
                      <option value="<?= htmlspecialchars($lvl) ?>" <?= $skillLevel === $lvl ? 'selected' : '' ?>>
                        <?= htmlspecialchars($lvl) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <h6 class="fw-bold border-bottom pb-2 mt-4 mb-3">Change Password (Optional)</h6>
                <div class="row g-3 mb-4">
                  <div class="col-md-6">
                    <label for="new_password" class="form-label small fw-semibold">New Password</label>
                    <input
                      type="password"
                      class="form-control"
                      id="new_password"
                      name="new_password"
                      placeholder="Leave blank to keep current"
                    />
                  </div>
                  <div class="col-md-6">
                    <label for="confirm_password" class="form-label small fw-semibold">Confirm New Password</label>
                    <input
                      type="password"
                      class="form-control"
                      id="confirm_password"
                      name="confirm_password"
                      placeholder="Re-enter new password"
                    />
                  </div>
                </div>

                <div class="d-flex justify-content-end">
                  <button type="submit" class="btn text-white fw-semibold px-5 py-2" style="background-color: #3F84E5;">
                    Save Profile Changes
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>

    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4"
      crossorigin="anonymous"
    ></script>
    <script>
      function previewImage(event) {
        const file = event.target.files[0];
        if (!file) return;
        const preview = document.getElementById('avatarPreview');
        const fallback = document.getElementById('avatarFallback');
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');
        if (fallback) fallback.classList.add('d-none');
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