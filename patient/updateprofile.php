<?php

require_once __DIR__ . '/../config/db.php';

startSecureSession();

if (
    !isset($_SESSION['logged_in']) ||
    $_SESSION['role'] !== 'patient'
) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: myprofile.php");
    exit;
}

$db = getDB();

$fullName =
    trim($_POST['full_name'] ?? '');

$icNumber =
    trim($_POST['ic_number'] ?? '');

$email =
    trim($_POST['email'] ?? '');

$phone =
    trim($_POST['phone'] ?? '');

$age =
    trim($_POST['age'] ?? '');

$address =
    trim($_POST['address'] ?? '');

if (
    !$fullName ||
    !$icNumber ||
    !$email
) {

    header("Location: myprofile.php");
    exit;
}

try {

    $stmt = $db->prepare("
        UPDATE patients
        SET
            full_name = ?,
            ic_number = ?,
            email = ?,
            phone = ?,
            age = ?,
            address = ?
        WHERE id = ?
    ");

    $stmt->execute([

        $fullName,
        $icNumber,
        $email,
        $phone,
        $age ?: null,
        $address,
        $_SESSION['user_id']
    ]);

    // Update session name
    $_SESSION['user_name'] = $fullName;

} catch (Exception $e) {

    // Optional debug
    // die($e->getMessage());
}

header("Location: myprofile.php?updated=1");
exit;
?>