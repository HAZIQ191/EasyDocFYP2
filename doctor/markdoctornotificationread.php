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
    $notificationId=(int)($_POST['notification_id']??0);

    if($notificationId<=0){
        http_response_code(400);
        echo json_encode([
            'success'=>false,
            'message'=>'Notification ID is required.'
        ]);
        exit;
    }

    $stmt=$db->prepare("
        UPDATE doctor_notifications
        SET is_read=1
        WHERE id=?
        AND doctor_id=?
    ");

    $stmt->execute([
        $notificationId,
        $doctorId
    ]);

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
        'unread_count'=>$unreadCount
    ]);

}catch(Throwable $e){

    error_log(
        'mark doctor notification read error: '.
        $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'success'=>false,
        'message'=>'Unable to mark notification as read.'
    ]);
}
?>