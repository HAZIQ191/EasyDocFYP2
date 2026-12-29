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

    header("Location: myappointments.php");
    exit;
}

$appointmentId =
    intval($_POST['appointment_id'] ?? 0);

if (!$appointmentId) {

    header("Location: myappointments.php");
    exit;
}

$db = getDB();

$stmt = $db->prepare("
    DELETE FROM appointments
    WHERE id = ?
    AND patient_id = ?
    AND status = 'pending'
");

$stmt->execute([

    $appointmentId,
    $_SESSION['user_id']
]);

header("Location: myappointments.php");
exit;