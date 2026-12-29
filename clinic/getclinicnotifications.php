<?php
require_once __DIR__.'/../config/db.php';

startSecureSession();
header('Content-Type: application/json; charset=utf-8');

if(!isset($_SESSION['logged_in'])||($_SESSION['role']??'')!=='clinic'){
    http_response_code(401);
    echo json_encode([
        'success'=>false,
        'message'=>'Unauthorized'
    ]);
    exit;
}

try{
    $db=getDB();
    $clinicId=(int)$_SESSION['user_id'];

    $stmt=$db->prepare("
        SELECT
            cn.id,
            cn.appointment_id,
            cn.type,
            cn.title,
            cn.message,
            cn.is_read,
            cn.created_at,
            a.appointment_date,
            a.appointment_time,
            a.status AS appointment_status,
            p.full_name AS patient_name
        FROM clinic_notifications cn
        LEFT JOIN appointments a
            ON cn.appointment_id=a.id
        LEFT JOIN patients p
            ON a.patient_id=p.id
        WHERE cn.clinic_id=?
        ORDER BY cn.created_at DESC,cn.id DESC
        LIMIT 30
    ");

    $stmt->execute([$clinicId]);
    $notifications=$stmt->fetchAll(PDO::FETCH_ASSOC);

    $unreadStmt=$db->prepare("
        SELECT COUNT(*)
        FROM clinic_notifications
        WHERE clinic_id=?
        AND is_read=0
    ");
    $unreadStmt->execute([$clinicId]);
    $unreadCount=(int)$unreadStmt->fetchColumn();

    echo json_encode([
        'success'=>true,
        'notifications'=>$notifications,
        'unread_count'=>$unreadCount
    ]);

}catch(Throwable $e){
    error_log('clinic notifications error: '.$e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success'=>false,
        'message'=>'Unable to load notifications.'
    ]);
}
?>
