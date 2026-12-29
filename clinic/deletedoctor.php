<?php

require_once __DIR__ . '/../config/db.php';

startSecureSession();

if (
    !isset($_SESSION['logged_in']) ||
    $_SESSION['role'] !== 'clinic'
) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: clinicadddoctor.php");
    exit;
}

$doctorId = intval($_POST['doctor_id'] ?? 0);

if (!$doctorId) {
    header("Location: clinicadddoctor.php");
    exit;
}

try {

    $db = getDB();

    $stmt = $db->prepare("
        DELETE FROM doctors
        WHERE id = ?
        AND clinic_id = ?
    ");

    $stmt->execute([

        $doctorId,
        $_SESSION['user_id']
    ]);

} catch (Exception $e) {

    // Optional:
    // error_log($e->getMessage());
}

header("Location: clinicadddoctor.php");
exit;