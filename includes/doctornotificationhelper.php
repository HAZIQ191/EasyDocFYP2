<?php

function createDoctorNotification(
    PDO $db,
    int $doctorId,
    ?int $appointmentId,
    string $type,
    string $title,
    string $message
): bool{
    $stmt=$db->prepare("
        INSERT INTO doctor_notifications(
            doctor_id,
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
        $doctorId,
        $appointmentId,
        $type,
        $title,
        $message
    ]);
}

?>