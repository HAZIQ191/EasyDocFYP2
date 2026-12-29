<?php

function createNotification(
    PDO $db,
    int $patientId,
    ?int $appointmentId,
    string $type,
    string $title,
    string $message
): bool {

    $stmt=$db->prepare("
        INSERT INTO notifications(
            patient_id,
            appointment_id,
            type,
            title,
            message,
            is_read,
            created_at
        )
        VALUES(?,?,?,?,?,0,NOW())
    ");

    return $stmt->execute([
        $patientId,
        $appointmentId,
        $type,
        $title,
        $message
    ]);
}
?>