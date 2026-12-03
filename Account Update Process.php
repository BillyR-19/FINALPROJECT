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
    $fullName = str_replace("'", "''", trim($_POST['fullname'] ?? ''));
    $skillLevel = str_replace("'", "''", trim($_POST['skill_level'] ?? 'Beginner'));

    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if ($newPass !== '' && $newPass !== $confirmPass) {
        header("Location: Account Page.php?error=" . urlencode("New passwords do not match."));
        exit();
    }
    $avatarSqlPart = "";
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $fileType = $_FILES['avatar']['type'];
        $fileSize = $_FILES['avatar']['size'];

        if (!in_array($fileType, $allowedTypes) || $fileSize > 2 * 1024 * 1024) {
            header("Location: Account Page.php?error=" . urlencode("Invalid avatar file. Use JPG, PNG, or WEBP under 2MB."));
            exit();
        }

        $uploadDir = "Uploads/avatars/";
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
        $fileName = "player_" . $clientId . "_" . time() . "." . $ext;
        $targetPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
            $safeTargetPath = str_replace("'", "''", $targetPath);
            $avatarSqlPart = ", AVATAR_PATH = '$safeTargetPath'";
        }
    }
    $passSqlPart = "";
    if ($newPass !== '') {
        $hashedPass = str_replace("'", "''", password_hash($newPass, PASSWORD_DEFAULT));
        $passSqlPart = ", PASSWORD = '$hashedPass'";
    }

    $sql = "UPDATE CLIENTACCOUNTS
            SET FULLNAME = '$fullName', SKILL_LEVEL = '$skillLevel' $avatarSqlPart $passSqlPart
            WHERE CLIENTID = $clientId";
    $stmt = sqlsrv_query($CON, $sql);

    if ($stmt) {
        header("Location: Account Page.php?updated=success");
        exit();
    } else {
        die(print_r(sqlsrv_errors(), true));
    }
}
?>