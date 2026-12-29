<?php

require_once __DIR__ . '/../config/db.php';

startSecureSession();

header('Content-Type: application/json');

try {

    if (
        !isset($_SESSION['logged_in']) ||
        $_SESSION['role'] !== 'patient'
    ) {

        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized'
        ]);

        exit;
    }

    $clinicId = $_POST['clinic_id'] ?? null;

    if (!$clinicId) {

        echo json_encode([
            'success' => false,
            'message' => 'Missing clinic ID'
        ]);

        exit;
    }

    $db = getDB();

    // CHECK IF FAVORITE EXISTS
    $check = $db->prepare("
        SELECT id
        FROM favorite_clinics
        WHERE patient_id = ?
        AND clinic_id = ?
    ");

    $check->execute([
        $_SESSION['user_id'],
        $clinicId
    ]);

    $exists = $check->fetch();

    // REMOVE FAVORITE
    if ($exists) {

        $delete = $db->prepare("
            DELETE FROM favorite_clinics
            WHERE patient_id = ?
            AND clinic_id = ?
        ");

        $delete->execute([
            $_SESSION['user_id'],
            $clinicId
        ]);

    } else {

        // ADD FAVORITE
        $insert = $db->prepare("
            INSERT INTO favorite_clinics (
                patient_id,
                clinic_id
            )
            VALUES (?, ?)
        ");

        $insert->execute([
            $_SESSION['user_id'],
            $clinicId
        ]);
    }

    echo json_encode([
        'success' => true
    ]);

} catch (Exception $e) {

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}