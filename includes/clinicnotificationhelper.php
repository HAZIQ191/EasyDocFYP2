<?php

function createClinicNotification(
    PDO $db,
    int $clinicId,
    ?int $appointmentId,
    string $type,
    string $title,
    string $message
): bool {
    $stmt=$db->prepare("
        INSERT INTO clinic_notifications(
            clinic_id,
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
        $clinicId,
        $appointmentId,
        $type,
        $title,
        $message
    ]);
}
?>
