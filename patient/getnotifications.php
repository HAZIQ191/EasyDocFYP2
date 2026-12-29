<?php
require_once __DIR__.'/../config/db.php';

startSecureSession();

header('Content-Type: application/json; charset=utf-8');

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='patient'){
    http_response_code(401);

    echo json_encode([
        'success'=>false,
        'message'=>'Unauthorized'
    ]);

    exit;
}

try{

    $db=getDB();
    $patientId=(int)$_SESSION['user_id'];

    $stmt=$db->prepare("
        SELECT
            n.id,
            n.appointment_id,
            n.type,
            n.title,
            n.message,
            n.is_read,
            n.created_at,
            a.appointment_date,
            a.appointment_time,
            a.status AS appointment_status
        FROM notifications n
        LEFT JOIN appointments a
            ON n.appointment_id=a.id
        WHERE n.patient_id=?
        ORDER BY n.created_at DESC,n.id DESC
        LIMIT 30
    ");

    $stmt->execute([$patientId]);

    $notifications=$stmt->fetchAll(PDO::FETCH_ASSOC);


    $unreadStmt=$db->prepare("
        SELECT COUNT(*)
        FROM notifications
        WHERE patient_id=?
        AND is_read=0
    ");

    $unreadStmt->execute([$patientId]);

    $unreadCount=(int)$unreadStmt->fetchColumn();


    echo json_encode([
        'success'=>true,
        'notifications'=>$notifications,
        'unread_count'=>$unreadCount
    ]);

}catch(Throwable $e){

    error_log(
        'patient notifications error: '.
        $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'success'=>false,
        'message'=>'Unable to load notifications.'
    ]);
}
?>