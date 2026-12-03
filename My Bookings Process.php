<?php
session_start();

if (!isset($_SESSION['CLIENTID'])) {
    header("Location: Login Page.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $SN = "Laptop-ni-Billy\SQLEXPRESS";
    $CN = ["Database" => "PICKLEPRO", "UID" => "", "PWD" => ""];
    $CON = sqlsrv_connect($SN, $CN);

    if (!$CON) {
        die(print_r(sqlsrv_errors(), true));
    }

    $clientId = (int)$_SESSION['CLIENTID'];
    $action = $_POST['action'];

    if ($action === 'cancel_court' && isset($_POST['bookingid'])) {
        $bookingId = (int)$_POST['bookingid'];
        $sql = "UPDATE COURT_BOOKINGS SET STATUS = 'Cancelled' WHERE BOOKINGID = $bookingId AND CLIENTID = $clientId";
        sqlsrv_query($CON, $sql);
        header("Location: My Bookings Page.php?msg=cancelled");
        exit();

    } elseif ($action === 'remove_court_receipt' && isset($_POST['bookingid'])) {
        $bookingId = (int)$_POST['bookingid'];
        $sql = "DELETE FROM COURT_BOOKINGS WHERE BOOKINGID = $bookingId AND CLIENTID = $clientId";
        sqlsrv_query($CON, $sql);
        header("Location: My Bookings Page.php?msg=removed");
        exit();

    } elseif ($action === 'leave_openplay' && isset($_POST['openplayid'])) {
        $opId = (int)$_POST['openplayid'];
        $sql = "DELETE FROM OPEN_PLAY_ROSTER WHERE OPENPLAYID = $opId AND CLIENTID = $clientId";
        sqlsrv_query($CON, $sql);
        header("Location: My Bookings Page.php?msg=left");
        exit();

    } elseif ($action === 'remove_openplay_receipt' && isset($_POST['rosterid'])) {
        $rosterId = (int)$_POST['rosterid'];
        $sql = "DELETE FROM OPEN_PLAY_ROSTER WHERE ROSTERID = $rosterId AND CLIENTID = $clientId";
        sqlsrv_query($CON, $sql);
        header("Location: My Bookings Page.php?msg=removed");
        exit();
    }
}
?>