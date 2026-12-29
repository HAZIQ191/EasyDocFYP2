<?php
require_once __DIR__.'/../config/db.php';
header('Content-Type: application/json; charset=utf-8');
startSecureSession();

if(!isset($_SESSION['logged_in'])||($_SESSION['role']??'')!=='patient'){
    http_response_code(401);
    echo json_encode([
        'success'=>false,
        'message'=>'Unauthorized access.'
    ]);
    exit;
}

if($_SERVER['REQUEST_METHOD']!=='POST'){
    http_response_code(405);
    echo json_encode([
        'success'=>false,
        'message'=>'Invalid request method.'
    ]);
    exit;
}

$patientId=(int)($_SESSION['user_id']??0);
$appointmentId=(int)($_POST['appointment_id']??0);
$reason=trim($_POST['cancellation_reason']??'');

if($patientId<=0){
    echo json_encode([
        'success'=>false,
        'message'=>'Invalid patient session.'
    ]);
    exit;
}

if($appointmentId<=0){
    echo json_encode([
        'success'=>false,
        'message'=>'Invalid appointment.'
    ]);
    exit;
}

if($reason===''){
    echo json_encode([
        'success'=>false,
        'message'=>'Please provide a reason for cancellation.'
    ]);
    exit;
}

if(mb_strlen($reason)>1000){
    echo json_encode([
        'success'=>false,
        'message'=>'Cancellation reason must be 1000 characters or less.'
    ]);
    exit;
}

try{
    $db=getDB();
    $db->beginTransaction();

    $stmt=$db->prepare("
        SELECT
            a.id,
            a.patient_id,
            a.clinic_id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            p.full_name AS patient_name,
            c.name AS clinic_name
        FROM appointments a
        INNER JOIN patients p ON a.patient_id=p.id
        INNER JOIN clinics c ON a.clinic_id=c.id
        WHERE a.id=?
        AND a.patient_id=?
        LIMIT 1
    ");

    $stmt->execute([
        $appointmentId,
        $patientId
    ]);

    $appointment=$stmt->fetch(PDO::FETCH_ASSOC);

    if(!$appointment){
        throw new Exception('Appointment not found.');
    }

    if(strtolower($appointment['status'])!=='approved'){
        throw new Exception('Only approved appointments can be cancelled.');
    }

    $update=$db->prepare("
        UPDATE appointments
        SET
            status='cancelled',
            cancellation_reason=?
        WHERE id=?
        AND patient_id=?
        AND status='approved'
    ");

    $update->execute([
        $reason,
        $appointmentId,
        $patientId
    ]);

    if($update->rowCount()!==1){
        throw new Exception('Unable to cancel appointment. Please try again.');
    }

    $dateText=!empty($appointment['appointment_date'])
        ?date('d M Y',strtotime($appointment['appointment_date']))
        :'';

    $timeText=!empty($appointment['appointment_time'])
        ?date('g:i A',strtotime($appointment['appointment_time']))
        :'';

    $patientName=$appointment['patient_name']??'A patient';

    $notificationTitle='Appointment Cancelled';

    $notificationMessage=
        $patientName.
        ' has cancelled an appointment on '.
        $dateText;

    if($timeText!==''){
        $notificationMessage.=' at '.$timeText;
    }

    $notificationMessage.='. Reason: '.$reason;

    $notification=$db->prepare("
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

    $notification->execute([
        (int)$appointment['clinic_id'],
        $appointmentId,
        'appointment_cancelled',
        $notificationTitle,
        $notificationMessage
    ]);

    if($notification->rowCount()!==1){
        throw new Exception('Clinic notification was not created.');
    }

    $db->commit();

    echo json_encode([
        'success'=>true,
        'message'=>'Appointment cancelled successfully.'
    ]);

}catch(Throwable $e){
    if(isset($db)&&$db instanceof PDO&&$db->inTransaction()){
        $db->rollBack();
    }

    error_log(
        'cancelappointment.php error: '.
        $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'success'=>false,
        'message'=>$e->getMessage()
    ]);
}
?>