<?php
session_start();

if (!isset($_SESSION['CLIENTID'])) {
    header("Location: Login Page.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bookingid'])) {
    $SN = "Laptop-ni-Billy\SQLEXPRESS";
    $CN = ["Database" => "PICKLEPRO", "UID" => "", "PWD" => ""];
    $CON = sqlsrv_connect($SN, $CN);

    if (!$CON) {
        die(print_r(sqlsrv_errors(), true));
    }

    $bookingId = (int)$_POST['bookingid'];
    $clientId = (int)$_SESSION['CLIENTID'];

    // Only allow cancelling the logged-in user's own booking (no ? parameters)
    $sql = "UPDATE COURT_BOOKINGS SET STATUS = 'Cancelled' WHERE BOOKINGID = $bookingId AND CLIENTID = $clientId";
    $stmt = sqlsrv_query($CON, $sql);

    if ($stmt) {
        header("Location: My Bookings Page.php?cancelled=success");
        exit();
    } else {
        die(print_r(sqlsrv_errors(), true));
    }
}
?>