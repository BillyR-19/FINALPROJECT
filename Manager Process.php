<?php
session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['ADMINID'])) {
    header("Location: Manager Registration.php");
    exit();
}

function formatTimeSlot(string $raw): string {
    $parts = preg_split('/\s*(?:-|–|—|\bto\b)\s*/i', trim($raw));
    if (count($parts) !== 2) {
        return trim($raw);
    }

    $startTs = strtotime($parts[0]);
    $endTs = strtotime($parts[1]);

    if ($startTs !== false && $endTs !== false) {
        return date('h:i A', $startTs) . ' - ' . date('h:i A', $endTs);
    }
    return trim($raw);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $SN = "Laptop-ni-Billy\SQLEXPRESS";
    $CN = ["Database" => "PICKLEPRO", "UID" => "", "PWD" => ""];
    $CON = sqlsrv_connect($SN, $CN);

    if (!$CON) {
        die(print_r(sqlsrv_errors(), true));
    }

    $action = $_POST['action'];

    if ($action === 'add_court') {
        $name = str_replace("'", "''", trim($_POST['court_name']));
        $location = str_replace("'", "''", trim($_POST['location']));
        $rate = (float)$_POST['hourly_rate'];
        $desc = str_replace("'", "''", trim($_POST['description']));
        $imagePath = 'Images/court1.jpg';

        if (isset($_FILES['court_image']) && $_FILES['court_image']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['court_image']['name'], PATHINFO_EXTENSION);
            $target = "Images/court_" . time() . "." . $ext;
            if (move_uploaded_file($_FILES['court_image']['tmp_name'], $target)) {
                $imagePath = $target;
            }
        }

        $safeImagePath = str_replace("'", "''", $imagePath);
        $sql = "INSERT INTO COURTS (COURT_NAME, LOCATION, DESCRIPTION, HOURLY_RATE, IMAGE_PATH, STATUS)
                VALUES ('$name', '$location', '$desc', $rate, '$safeImagePath', 'Available')";
        sqlsrv_query($CON, $sql);
        header("Location: Manager Dashboard Page.php?msg=" . urlencode("New court added successfully!"));
        exit();

    } elseif ($action === 'toggle_court_status') {
        $courtId = (int)$_POST['courtid'];
        $newStatus = ($_POST['current_status'] === 'Available') ? 'Maintenance' : 'Available';
        sqlsrv_query($CON, "UPDATE COURTS SET STATUS = '$newStatus' WHERE COURTID = $courtId");

        if ($newStatus === 'Maintenance') {
            sqlsrv_query($CON, "UPDATE OPEN_PLAYS SET STATUS = 'Cancelled' WHERE COURTID = $courtId AND STATUS = 'Open'");
        }

        header("Location: Manager Dashboard Page.php?msg=" . urlencode("Court status updated to $newStatus."));
        exit();

    } elseif ($action === 'add_open_play') {
        $courtId = (int)$_POST['courtid'];
        $title = str_replace("'", "''", trim($_POST['session_title']));
        $playDate = str_replace("'", "''", $_POST['play_date']);
        $timeSlot = formatTimeSlot($_POST['time_slot']);
        $safeTimeSlot = str_replace("'", "''", $timeSlot);
        $skill = str_replace("'", "''", trim($_POST['skill_level']));
        $maxSlots = (int)$_POST['max_slots'];
        $price = (float)$_POST['price_per_slot'];

        if (strpos($timeSlot, '-') !== false) {
            [$opStartStr, $opEndStr] = array_map('trim', explode('-', $timeSlot));
            $opStart = strtotime($opStartStr);
            $opEnd = strtotime($opEndStr);

            $bookCheck = sqlsrv_query(
                $CON,
                "SELECT TIME_SLOT FROM COURT_BOOKINGS WHERE COURTID = $courtId AND BOOKING_DATE = CONVERT(DATE, '$playDate') AND STATUS != 'Cancelled'"
            );
            while ($bookCheck && $bRow = sqlsrv_fetch_array($bookCheck, SQLSRV_FETCH_ASSOC)) {
                if (strpos($bRow['TIME_SLOT'], '-') !== false) {
                    [$bStartStr, $bEndStr] = array_map('trim', explode('-', $bRow['TIME_SLOT']));
                    if ($opStart < strtotime($bEndStr) && $opEnd > strtotime($bStartStr)) {
                        header("Location: Manager Dashboard Page.php?msg=" . urlencode("Cannot create Open Play: That court time slot is already booked or blocked."));
                        exit();
                    }
                }
            }
        }

        $sql = "INSERT INTO OPEN_PLAYS (COURTID, SESSION_TITLE, PLAY_DATE, TIME_SLOT, SKILL_LEVEL, MAX_SLOTS, PRICE_PER_SLOT, STATUS)
                VALUES ($courtId, '$title', CONVERT(DATE, '$playDate'), '$safeTimeSlot', '$skill', $maxSlots, $price, 'Open')";
        sqlsrv_query($CON, $sql);
        header("Location: Manager Dashboard Page.php?msg=" . urlencode("Open Play session published ($timeSlot)!"));
        exit();

    } elseif ($action === 'edit_open_play') {
        $opId = (int)$_POST['openplayid'];
        $courtId = (int)$_POST['courtid'];
        $title = str_replace("'", "''", trim($_POST['session_title']));
        $playDate = str_replace("'", "''", $_POST['play_date']);
        $timeSlot = str_replace("'", "''", formatTimeSlot($_POST['time_slot']));
        $skill = str_replace("'", "''", trim($_POST['skill_level']));
        $maxSlots = (int)$_POST['max_slots'];
        $price = (float)$_POST['price_per_slot'];
        $status = str_replace("'", "''", trim($_POST['status']));

        $sql = "UPDATE OPEN_PLAYS
                SET COURTID = $courtId, SESSION_TITLE = '$title', PLAY_DATE = CONVERT(DATE, '$playDate'), TIME_SLOT = '$timeSlot',
                    SKILL_LEVEL = '$skill', MAX_SLOTS = $maxSlots, PRICE_PER_SLOT = $price, STATUS = '$status'
                WHERE OPENPLAYID = $opId";
        sqlsrv_query($CON, $sql);
        header("Location: Manager Dashboard Page.php?msg=" . urlencode("Open Play session updated!"));
        exit();

    } elseif ($action === 'delete_open_play') {
        $opId = (int)$_POST['openplayid'];
        sqlsrv_query($CON, "DELETE FROM OPEN_PLAY_ROSTER WHERE OPENPLAYID = $opId");
        sqlsrv_query($CON, "DELETE FROM OPEN_PLAYS WHERE OPENPLAYID = $opId");
        header("Location: Manager Dashboard Page.php?msg=" . urlencode("Open Play session deleted."));
        exit();

    } elseif ($action === 'block_slot') {
        $courtId = (int)$_POST['courtid'];
        $date = str_replace("'", "''", $_POST['booking_date']);
        $slot = str_replace("'", "''", trim($_POST['time_slot']));

        $sql = "INSERT INTO COURT_BOOKINGS (CLIENTID, COURTID, BOOKING_DATE, TIME_SLOT, TOTAL_AMOUNT, BOOKING_TYPE, STATUS)
                VALUES ((SELECT TOP 1 CLIENTID FROM CLIENTACCOUNTS), $courtId, CONVERT(DATE, '$date'), '$slot', 0.00, 'Maintenance', 'Confirmed')";
        sqlsrv_query($CON, $sql);

        if (strpos($_POST['time_slot'], '-') !== false) {
            [$blkStartStr, $blkEndStr] = array_map('trim', explode('-', $_POST['time_slot']));
            $blkStart = strtotime($blkStartStr);
            $blkEnd = strtotime($blkEndStr);

            $opCheckStmt = sqlsrv_query(
                $CON,
                "SELECT OPENPLAYID, TIME_SLOT FROM OPEN_PLAYS WHERE COURTID = $courtId AND PLAY_DATE = CONVERT(DATE, '$date') AND STATUS != 'Cancelled'"
            );

            while ($opCheckStmt && $opRow = sqlsrv_fetch_array($opCheckStmt, SQLSRV_FETCH_ASSOC)) {
                if (strpos($opRow['TIME_SLOT'], '-') !== false) {
                    [$opStartStr, $opEndStr] = array_map('trim', explode('-', $opRow['TIME_SLOT']));
                    if ($blkStart < strtotime($opEndStr) && $blkEnd > strtotime($opStartStr)) {
                        $overlapOpId = (int)$opRow['OPENPLAYID'];
                        sqlsrv_query(
                            $CON,
                            "UPDATE OPEN_PLAYS SET STATUS = 'Cancelled' WHERE OPENPLAYID = $overlapOpId"
                        );
                    }
                }
            }
        }

        header("Location: Manager Dashboard Page.php?msg=" . urlencode("Time slot blocked on Book Court and overlapping Open Plays updated."));
        exit();

    } elseif ($action === 'cancel_booking') {
        $bookingId = (int)$_POST['bookingid'];
        sqlsrv_query($CON, "UPDATE COURT_BOOKINGS SET STATUS = 'Cancelled' WHERE BOOKINGID = $bookingId");
        header("Location: Manager Dashboard Page.php?msg=" . urlencode("Booking cancelled / slot unblocked."));
        exit();
    }
}
?>