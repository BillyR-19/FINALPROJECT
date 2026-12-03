<?php
session_start();

if (!isset($_SESSION['CLIENTID'])) {
    header("Location: Login Page.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['openplayid'])) {
    $SN = "Laptop-ni-Billy\SQLEXPRESS";
    $CN = ["Database" => "PICKLEPRO", "UID" => "", "PWD" => ""];
    $CON = sqlsrv_connect($SN, $CN);

    if (!$CON) {
        die(print_r(sqlsrv_errors(), true));
    }

    $clientId = (int)$_SESSION['CLIENTID'];
    $openPlayId = (int)$_POST['openplayid'];
    $action = $_POST['action'];

    if ($action === 'join') {
        $slotsRequested = max(1, (int)$_POST['slots_reserved']);

        $checkSql = "SELECT op.MAX_SLOTS, op.PRICE_PER_SLOT,
                            ISNULL((SELECT SUM(SLOTS_RESERVED) FROM OPEN_PLAY_ROSTER r WHERE r.OPENPLAYID = op.OPENPLAYID AND r.STATUS = 'Joined'), 0) AS TAKEN
                     FROM OPEN_PLAYS op
                     WHERE op.OPENPLAYID = $openPlayId AND op.STATUS = 'Open'";
        $checkStmt = sqlsrv_query($CON, $checkSql);
        $sessionData = sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC);

        if (!$sessionData || ($sessionData['TAKEN'] + $slotsRequested) > $sessionData['MAX_SLOTS']) {
            header("Location: Open Plays Page.php?error=full");
            exit();
        }

        $totalPaid = $slotsRequested * (float)$sessionData['PRICE_PER_SLOT'];

        $insertSql = "INSERT INTO OPEN_PLAY_ROSTER (OPENPLAYID, CLIENTID, SLOTS_RESERVED, TOTAL_PAID, STATUS)
                      VALUES ($openPlayId, $clientId, $slotsRequested, $totalPaid, 'Joined')";
        $insertStmt = sqlsrv_query($CON, $insertSql);

        if ($insertStmt) {
            header("Location: Open Plays Page.php?msg=joined");
            exit();
        } else {
            die(print_r(sqlsrv_errors(), true));
        }

    } elseif ($action === 'leave') {
        $leaveSql = "UPDATE OPEN_PLAY_ROSTER SET STATUS = 'Left' WHERE OPENPLAYID = $openPlayId AND CLIENTID = $clientId AND STATUS = 'Joined'";
        $leaveStmt = sqlsrv_query($CON, $leaveSql);

        if ($leaveStmt) {
            header("Location: Open Plays Page.php?msg=left");
            exit();
        } else {
            die(print_r(sqlsrv_errors(), true));
        }
    }
}
?>