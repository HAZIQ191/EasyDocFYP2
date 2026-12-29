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
    $notificationId=(int)($_POST['notification_id']??0);

    if(!$notificationId){
        http_response_code(400);

        echo json_encode([
            'success'=>false,
            'message'=>'Notification ID is required.'
        ]);

        exit;
    }


    $stmt=$db->prepare("
        UPDATE notifications
        SET is_read=1
        WHERE id=?
        AND patient_id=?
    ");

    $stmt->execute([
        $notificationId,
        $patientId
    ]);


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
        'unread_count'=>$unreadCount
    ]);

}catch(Throwable $e){

    error_log(
        'mark notification read error: '.
        $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'success'=>false,
        'message'=>'Unable to mark notification as read.'
    ]);
}
?>