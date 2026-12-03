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
    $EMAIL = str_replace("'", "''", trim($_POST['emailInput'] ?? ''));
    $PASSWORD = str_replace("'", "''", $_POST['passwordInput'] ?? '');
    $USERNAME = str_replace("'", "''", trim($_POST['usernameInput'] ?? ''));

    $checkSql = "SELECT CLIENTID FROM CLIENTACCOUNTS WHERE EMAIL = '$EMAIL'";
    $checkStmt = sqlsrv_query($CON, $checkSql);

    if ($checkStmt && sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC)) {
        header("Location: Registration Page.php?error=exists");
        exit();
    } else {
        $insertSql = "INSERT INTO CLIENTACCOUNTS (EMAIL, PASSWORD, USERNAME) OUTPUT INSERTED.CLIENTID VALUES ('$EMAIL', '$PASSWORD', '$USERNAME')";
        $insertStmt = sqlsrv_query($CON, $insertSql);

        if ($insertStmt && $newUser = sqlsrv_fetch_array($insertStmt, SQLSRV_FETCH_ASSOC)) {
            $_SESSION['CLIENTID'] = $newUser['CLIENTID'];
            header("Location: Home Page.php");
            exit();
        } else {
            die(print_r(sqlsrv_errors(), true));
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
</head>
<body
    class="d-flex flex-column min-vh-100 overflow-hidden"
    style="background-color: #ebf2fa">
    <nav
      class="navbar py-3 px-4 position-relative"
      style="background-color: #3f84e5"
    >
      <div
        class="container-fluid d-flex align-items-center justify-content-between"
      >
        <a
          href="Login Page.php"
          class="btn btn-sm btn-outline-light fw-semibold rounded-pill px-3"
        >
          &larr; Go Back
        </a>
        <a
          class="navbar-brand bg-white rounded-3 px-3 py-1 d-inline-flex align-items-center gap-2 shadow-sm m-0 position-absolute top-50 start-50 translate-middle"
        >
          <img
            src="Images/PicklePro Logo.png"
            alt="PicklePro"
            style="height: 28px"
          />
          <span class="fw-bold text-dark fs-5 border-start ps-2"
            >PicklePro</span
          >
        </a>
      </div>
    </nav>
    
    <div
      class="container-fluid flex-grow-1 d-flex justify-content-center align-items-center px-3"
    >
    
      <div
        class="card border-0 shadow rounded-4 w-100 position-relative z-2 mb-5"
        style="max-width: 500px"
      >
      
        <div class="card-body">
          <h3 class="fw-bold text-center mb-4">Registration</h3>
          <div
                id="invalidAlert"
                class="alert alert-danger alert-dismissible fade show rounded-3 text-center py-2 d-none"
                role="alert"
              >
                Email already in use!
                <button
                  type="button"
                  class="btn-close"
                  data-bs-dismiss="alert"
                  aria-label="Close"
                ></button>
              </div>
          <form action="Registration Page.php" method="POST">
            <div class="mb-3">
                <label for="usernameInput" class="form-label fw-semibold" >
                    Username
                </label>
                <input type="text"
                class="form-control form-control-lg"
                id="usernameInput"
                name="usernameInput"
                placeholder="Max 20 Characters"
                required
                maxlength="20">
            </div>
            <div class="mb-3">
              <label for="emailInput" class="form-label fw-semibold"
                >Email address</label
              >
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
              <label for="passwordInput" class="form-label fw-semibold"
                >Password</label
              >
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
                Register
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
      const params = new URLSearchParams(window.location.search);
      if (params.get("error") === "exists") {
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