<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/notificationhelper.php';
require_once __DIR__.'/../includes/doctornotificationhelper.php';

startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='clinic'){
    header("Location: ../login.php");
    exit;
}

if($_SERVER['REQUEST_METHOD']!=='POST'){
    header("Location: clinicappointments.php");
    exit;
}

$appointmentId=(int)($_POST['appointment_id']??0);
$status=trim($_POST['status']??'');
$rejectionReason=trim($_POST['rejection_reason']??'');

$allowedStatuses=[
    'approved',
    'rejected',
    'completed'
];

if(!$appointmentId||!in_array($status,$allowedStatuses,true)){
    header("Location: clinicappointments.php");
    exit;
}

try{
    $db=getDB();
    $clinicId=(int)$_SESSION['user_id'];

    /* GET APPOINTMENT */
    $check=$db->prepare("
        SELECT
            a.id,
            a.doctor_id,
            a.patient_id,
            a.appointment_date,
            a.appointment_time,
            a.end_time,
            a.status,
            a.service,
            c.name AS clinic_name,
            d.full_name AS doctor_name
        FROM appointments a
        LEFT JOIN clinics c
            ON a.clinic_id=c.id
        LEFT JOIN doctors d
            ON a.doctor_id=d.id
        WHERE a.id=?
        AND a.clinic_id=?
        LIMIT 1
    ");

    $check->execute([
        $appointmentId,
        $clinicId
    ]);

    $appointment=$check->fetch(PDO::FETCH_ASSOC);

    if(!$appointment){
        header("Location: clinicappointments.php");
        exit;
    }

    $currentStatus=strtolower($appointment['status']);

    /* VALID STATUS FLOW */
    $validFlow=false;

    if(
        $currentStatus==='pending'&&
        in_array($status,['approved','rejected'],true)
    ){
        $validFlow=true;
    }

    if(
        $currentStatus==='approved'&&
        $status==='completed'
    ){
        $validFlow=true;
    }

    if(!$validFlow){
        header("Location: clinicappointments.php");
        exit;
    }

    /* CHECK DOCTOR LEAVE / MC */
    $affectedByLeave=false;
    $leaveReason='';

    if(
        !empty($appointment['doctor_id'])&&
        !empty($appointment['appointment_date'])
    ){

        $leaveCheck=$db->prepare("
            SELECT
                id,
                leave_type,
                reason
            FROM doctor_leaves
            WHERE doctor_id=?
            AND clinic_id=?
            AND leave_date=?
            LIMIT 1
        ");

        $leaveCheck->execute([
            (int)$appointment['doctor_id'],
            $clinicId,
            $appointment['appointment_date']
        ]);

        $leave=$leaveCheck->fetch(PDO::FETCH_ASSOC);

        if($leave){
            $affectedByLeave=true;
            $leaveReason=trim($leave['reason']??'');
        }
    }

    /* BLOCK APPROVE / COMPLETE */
    if(
        $affectedByLeave&&
        in_array($status,['approved','completed'],true)
    ){

        if($currentStatus==='pending'){
            $_SESSION['appointment_status_error']=
                'This appointment cannot be approved because the doctor is not available on the appointment date.';
        }else{
            $_SESSION['appointment_status_error']=
                'This appointment cannot be completed because the doctor is not available on the appointment date.';
        }

        header("Location: clinicappointments.php");
        exit;
    }

    /* REJECTION REASON */
    if($status==='rejected'&&!$rejectionReason){
        $_SESSION['appointment_status_error']=
            'Please provide a reason before rejecting the appointment.';

        header("Location: clinicappointments.php");
        exit;
    }

    /* UPDATE */
    $stmt=$db->prepare("
        UPDATE appointments
        SET status=?
        WHERE id=?
        AND clinic_id=?
    ");

    $stmt->execute([
        $status,
        $appointmentId,
        $clinicId
    ]);

    /* APPROVED NOTIFICATION */
    if($status==='approved'){

        $doctorText=
            $appointment['doctor_name']
            ?' with Dr. '.$appointment['doctor_name']
            :'';

        $dateText=date(
            'd M Y',
            strtotime($appointment['appointment_date'])
        );

        $timeText=!empty($appointment['appointment_time'])
            ?date('g:i A',strtotime($appointment['appointment_time']))
            :'';

        /* PATIENT NOTIFICATION */
        $patientMessage=
            'Your appointment'.$doctorText.
            ' on '.$dateText.
            ' at '.$timeText.
            ' has been approved.';

        createNotification(
            $db,
            (int)$appointment['patient_id'],
            $appointmentId,
            'approved',
            'Appointment Approved',
            $patientMessage
        );


        /* DOCTOR NOTIFICATION */
        if(!empty($appointment['doctor_id'])){

            $doctorMessage=
                'You have a new approved appointment'.
                ' on '.$dateText;

            if($timeText!==''){
                $doctorMessage.=' at '.$timeText;
            }

            if($appointment['patient_id']){
                $doctorMessage.=' with '.$appointment['patient_name']??'';
            }

            $doctorMessage.='.';

            createDoctorNotification(
                $db,
                (int)$appointment['doctor_id'],
                $appointmentId,
                'appointment_approved',
                'New Approved Appointment',
                $doctorMessage
            );
        }

        $_SESSION['appointment_status_success']=
            'Appointment approved successfully.';
    }

    /* REJECTED NOTIFICATION */
    elseif($status==='rejected'){

        $doctorText=
            $appointment['doctor_name']
            ?' with Dr. '.$appointment['doctor_name']
            :'';

        $dateText=date(
            'd M Y',
            strtotime($appointment['appointment_date'])
        );

        $timeText=!empty($appointment['appointment_time'])
            ?date('g:i A',strtotime($appointment['appointment_time']))
            :'';

        $message=
            'Your appointment'.$doctorText.
            ' on '.$dateText.
            ' at '.$timeText.
            ' was rejected.';

        if($rejectionReason){
            $message.=
                ' Reason: '.$rejectionReason;
        }

        if($affectedByLeave){
            if($leaveReason){
                $message.=
                    ' Doctor leave reason: '.$leaveReason;
            }
        }

        createNotification(
            $db,
            (int)$appointment['patient_id'],
            $appointmentId,
            'rejected',
            'Appointment Rejected',
            $message
        );

        $_SESSION['appointment_status_success']=
            'Appointment rejected successfully.';
    }

    /* COMPLETED */
    elseif($status==='completed'){

        $_SESSION['appointment_status_success']=
            'Appointment marked as completed successfully.';
    }

}catch(Throwable $e){

    error_log(
        'update appointment status error: '.
        $e->getMessage()
    );

    $_SESSION['appointment_status_error']=
        'Unable to update appointment status.';
}

header("Location: clinicappointments.php");
exit;
?>