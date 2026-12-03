<?php
session_start();

if (!isset($_SESSION['CLIENTID'])) {
    header("Location: Login Page.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $SN = "Laptop-ni-Billy\SQLEXPRESS";
    $CN = ["Database" => "PICKLEPRO", "UID" => "", "PWD" => ""];
    $CON = sqlsrv_connect($SN, $CN);

    if (!$CON) {
        die(print_r(sqlsrv_errors(), true));
    }

    $clientId = (int)$_SESSION['CLIENTID'];
    $courtId = (int)$_POST['courtid'];
    $bookingDate = $_POST['booking_date'];
    $timeSlot = trim($_POST['time_slot']);
    $totalAmount = (float)$_POST['total_amount'];

    $safeBookingDate = str_replace("'", "''", $bookingDate);
    $safeTimeSlot = str_replace("'", "''", $timeSlot);

    $checkSql = "SELECT BOOKINGID FROM COURT_BOOKINGS 
                 WHERE COURTID = $courtId AND BOOKING_DATE = CONVERT(DATE, '$safeBookingDate') AND TIME_SLOT = '$safeTimeSlot' AND STATUS != 'Cancelled'";
    $checkStmt = sqlsrv_query($CON, $checkSql);

    if ($checkStmt && sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC)) {
        header("Location: Book Court Page.php?date=" . urlencode($bookingDate) . "&error=taken");
        exit();
    }

    $opCheckSql = "SELECT TIME_SLOT FROM OPEN_PLAYS WHERE COURTID = $courtId AND PLAY_DATE = CONVERT(DATE, '$safeBookingDate') AND STATUS != 'Cancelled'";
    $opCheckStmt = sqlsrv_query($CON, $opCheckSql);

    [$reqStartStr, $reqEndStr] = array_map('trim', explode('-', $timeSlot));
    $reqStart = strtotime($reqStartStr);
    $reqEnd = strtotime($reqEndStr);

    while ($opCheckStmt && $opRow = sqlsrv_fetch_array($opCheckStmt, SQLSRV_FETCH_ASSOC)) {
        if (strpos($opRow['TIME_SLOT'], '-') !== false) {
            [$opStartStr, $opEndStr] = array_map('trim', explode('-', $opRow['TIME_SLOT']));
            if ($reqStart < strtotime($opEndStr) && $reqEnd > strtotime($opStartStr)) {
                header("Location: Book Court Page.php?date=" . urlencode($bookingDate) . "&error=taken");
                exit();
            }
        }
    }

    $insertSql = "INSERT INTO COURT_BOOKINGS (CLIENTID, COURTID, BOOKING_DATE, TIME_SLOT, TOTAL_AMOUNT, BOOKING_TYPE, STATUS)
                  VALUES ($clientId, $courtId, CONVERT(DATE, '$safeBookingDate'), '$safeTimeSlot', $totalAmount, 'Player', 'Confirmed')";
    $insertStmt = sqlsrv_query($CON, $insertSql);

    if ($insertStmt) {
        header("Location: My Bookings Page.php?booked=success");
        exit();
    } else {
        die(print_r(sqlsrv_errors(), true));
    }
}
?>