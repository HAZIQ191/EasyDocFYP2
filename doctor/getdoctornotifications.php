<?php
require_once __DIR__.'/../config/db.php';

startSecureSession();
header('Content-Type: application/json; charset=utf-8');

if(!isset($_SESSION['logged_in'])||($_SESSION['role']??'')!=='doctor'){
    http_response_code(401);
    echo json_encode([
        'success'=>false,
        'message'=>'Unauthorized'
    ]);
    exit;
}

try{
    $db=getDB();
    $doctorId=(int)$_SESSION['user_id'];

    $stmt=$db->prepare("
        SELECT
            dn.id,
            dn.appointment_id,
            dn.type,
            dn.title,
            dn.message,
            dn.is_read,
            dn.created_at,
            a.appointment_date,
            a.appointment_time,
            a.status AS appointment_status,
            p.full_name AS patient_name
        FROM doctor_notifications dn
        LEFT JOIN appointments a
            ON dn.appointment_id=a.id
        LEFT JOIN patients p
            ON a.patient_id=p.id
        WHERE dn.doctor_id=?
        ORDER BY dn.created_at DESC,dn.id DESC
        LIMIT 30
    ");

    $stmt->execute([$doctorId]);
    $notifications=$stmt->fetchAll(PDO::FETCH_ASSOC);

    $unreadStmt=$db->prepare("
        SELECT COUNT(*)
        FROM doctor_notifications
        WHERE doctor_id=?
        AND is_read=0
    ");

    $unreadStmt->execute([$doctorId]);
    $unreadCount=(int)$unreadStmt->fetchColumn();

    echo json_encode([
        'success'=>true,
        'notifications'=>$notifications,
        'unread_count'=>$unreadCount
    ]);

}catch(Throwable $e){

    error_log(
        'doctor notifications error: '.
        $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'success'=>false,
        'message'=>'Unable to load notifications.'
    ]);
}
?>