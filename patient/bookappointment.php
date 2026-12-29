<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/clinicnotificationhelper.php';

header('Content-Type: application/json');

startSecureSession();

if(
    !isset($_SESSION['user_id'])||
    $_SESSION['role']!=='patient'
){
    echo json_encode([
        'success'=>false,
        'message'=>'Unauthorized access.'
    ]);
    exit;
}

if($_SERVER['REQUEST_METHOD']!=='POST'){

    echo json_encode([
        'success'=>false,
        'message'=>'Invalid request method.'
    ]);

    exit;
}


$patientId=(int)$_SESSION['user_id'];
$clinicId=(int)($_POST['clinic_id']??0);
$date=trim($_POST['appointment_date']??'');
$time=trim($_POST['appointment_time']??'');
$phone=trim($_POST['patient_phone']??'');
$notes=trim($_POST['notes']??'');
$servicesJson=$_POST['services_json']??'[]';


$services=json_decode(
    $servicesJson,
    true
);


if(
    !$clinicId||
    !$date||
    !$time||
    !is_array($services)||
    !count($services)
){

    echo json_encode([
        'success'=>false,
        'message'=>'Please select at least one service.'
    ]);

    exit;
}


try{

    $db=getDB();

    $db->beginTransaction();


    /* CLINIC */

    $stmt=$db->prepare("
        SELECT
            id,
            name,
            operating_hours
        FROM clinics
        WHERE id=?
        AND COALESCE(is_active,1)=1
        LIMIT 1
    ");

    $stmt->execute([
        $clinicId
    ]);

    $clinic=$stmt->fetch(
        PDO::FETCH_ASSOC
    );


    if(!$clinic){
        throw new Exception(
            'Clinic not found.'
        );
    }


    /* DATE */

    $dateObj=
        DateTime::createFromFormat(
            'Y-m-d',
            $date
        );


    if(
        !$dateObj||
        $dateObj->format('Y-m-d')!==$date
    ){

        throw new Exception(
            'Invalid appointment date.'
        );

    }


    /* TIME */

    $timeObj=
        DateTime::createFromFormat(
            'g:i A',
            strtoupper($time)
        );


    if(!$timeObj){

        $timeObj=
            DateTime::createFromFormat(
                'H:i',
                $time
            );

    }


    if(!$timeObj){

        $timeObj=
            DateTime::createFromFormat(
                'H:i:s',
                $time
            );

    }


    if(!$timeObj){

        throw new Exception(
            'Invalid appointment time.'
        );

    }


    $startTime=
        $timeObj->format('H:i:s');


    /* GET SERVICES FROM THIS CLINIC */

    $stmt=$db->prepare("
        SELECT
            id,
            service_name,
            duration_minutes
        FROM clinic_services
        WHERE clinic_id=?
    ");

    $stmt->execute([
        $clinicId
    ]);

    $rows=$stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


    $serviceMap=[];


    foreach($rows as $row){

        $serviceMap[
            $row['service_name']
        ]=[

            'id'=>(int)$row['id'],

            'duration'=>
                (int)$row['duration_minutes']

        ];

    }


    /* VALIDATE SELECTED SERVICES */

    $selected=[];


    foreach($services as $service){

        $name=
            trim(
                $service['name']??''
            );


        if(
            $name===''||
            !isset(
                $serviceMap[$name]
            )
        ){

            throw new Exception(
                "Service \"$name\" is not available at this clinic."
            );

        }


        if(!isset($selected[$name])){

            $selected[$name]=[

                'id'=>
                    $serviceMap[$name]['id'],

                'name'=>
                    $name,

                'duration'=>
                    $serviceMap[$name]['duration']

            ];

        }

    }


    $selected=
        array_values($selected);


    if(!count($selected)){

        throw new Exception(
            'Please select at least one service.'
        );

    }


    /* TOTAL DURATION */

    $totalDuration=0;


    foreach($selected as $service){

        $totalDuration+=
            (int)$service['duration'];

    }


    if($totalDuration<=0){

        throw new Exception(
            'Invalid service duration.'
        );

    }


    /* END TIME */

    $startDateTime=
        new DateTime(
            $date.' '.$startTime
        );


    $endDateTime=
        clone $startDateTime;


    $endDateTime->modify(
        "+{$totalDuration} minutes"
    );


    $endTime=
        $endDateTime->format('H:i:s');


    /* CHECK CLINIC OPERATING HOURS */

    $hours=
        trim(
            $clinic['operating_hours']??''
        );


    if($hours!==''){

        $parts=
            preg_split(
                '/\s*-\s*/',
                $hours,
                2
            );


        if(count($parts)===2){

            $open=
                DateTime::createFromFormat(
                    'g:i A',
                    strtoupper(
                        trim($parts[0])
                    )
                );


            $close=
                DateTime::createFromFormat(
                    'g:i A',
                    strtoupper(
                        trim($parts[1])
                    )
                );


            if($open&&$close){

                if(
                    $startTime<
                    $open->format('H:i:s')||
                    $endTime>
                    $close->format('H:i:s')
                ){

                    throw new Exception(
                        'This appointment is outside the clinic operating hours.'
                    );

                }

            }

        }

    }


    /* FIND DOCTOR */

    $doctorStmt=$db->prepare("
        SELECT
            id,
            full_name
        FROM doctors
        WHERE clinic_id=?
        AND COALESCE(is_active,1)=1
        ORDER BY id
    ");


    $doctorStmt->execute([
        $clinicId
    ]);


    $doctors=
        $doctorStmt->fetchAll(
            PDO::FETCH_ASSOC
        );


    $doctor=null;


    foreach($doctors as $candidate){

        $doctorId=
            (int)$candidate['id'];


        $canDoAll=true;


        /* CHECK DOCTOR SERVICES */

        foreach($selected as $service){

            $check=$db->prepare("
                SELECT id
                FROM doctor_services
                WHERE doctor_id=?
                AND clinic_service_id=?
                LIMIT 1
            ");


            $check->execute([
                $doctorId,
                $service['id']
            ]);


            if(!$check->fetchColumn()){

                $canDoAll=false;

                break;

            }

        }


        if(!$canDoAll){
            continue;
        }


        /* CHECK DOCTOR LEAVE */

        $leaveCheck=$db->prepare("
            SELECT id
            FROM doctor_leaves
            WHERE doctor_id=?
            AND clinic_id=?
            AND leave_date=?
            LIMIT 1
        ");


        $leaveCheck->execute([
            $doctorId,
            $clinicId,
            $date
        ]);


        if($leaveCheck->fetchColumn()){
            continue;
        }


        /* CHECK DOCTOR TIME CONFLICT */

        $conflict=$db->prepare("
            SELECT id
            FROM appointments
            WHERE doctor_id=?
            AND appointment_date=?
            AND status IN('pending','approved')
            AND appointment_time<?
            AND end_time>?
            LIMIT 1
        ");


        $conflict->execute([
            $doctorId,
            $date,
            $endTime,
            $startTime
        ]);


        if($conflict->fetchColumn()){
            continue;
        }


        $doctor=$candidate;

        break;

    }


    if(!$doctor){

        throw new Exception(
            'No doctor is available for all selected services at this time.'
        );

    }


    /* SERVICE SUMMARY */

    $serviceText=
        implode(
            ', ',
            array_column(
                $selected,
                'name'
            )
        );


    /* SAVE APPOINTMENT */

    $insert=$db->prepare("
        INSERT INTO appointments(
            patient_id,
            clinic_id,
            doctor_id,
            appointment_date,
            appointment_time,
            end_time,
            duration_minutes,
            service,
            notes,
            status,
            patient_phone
        )
        VALUES(
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            'pending',
            ?
        )
    ");


    $insert->execute([
        $patientId,
        $clinicId,
        (int)$doctor['id'],
        $date,
        $startTime,
        $endTime,
        $totalDuration,
        $serviceText,
        $notes,
        $phone
    ]);


    $appointmentId=
        (int)$db->lastInsertId();


    /* SAVE MULTIPLE SERVICES */

    $serviceInsert=$db->prepare("
        INSERT INTO appointment_services(
            appointment_id,
            clinic_service_id
        )
        VALUES(
            ?,
            ?
        )
    ");


    foreach($selected as $service){

        $serviceInsert->execute([
            $appointmentId,
            $service['id']
        ]);

    }


    /* =====================================================
       CLINIC NOTIFICATION
       ===================================================== */

    $patientStmt=$db->prepare("
        SELECT
            full_name
        FROM patients
        WHERE id=?
        LIMIT 1
    ");


    $patientStmt->execute([
        $patientId
    ]);


    $patient=
        $patientStmt->fetchColumn();


    $formattedDate=
        date(
            'd M Y',
            strtotime($date)
        );


    $formattedTime=
        date(
            'g:i A',
            strtotime($startTime)
        );


    $clinicNotificationMessage=
        ($patient?:'A patient').
        ' has submitted a new appointment request for '.
        $formattedDate.
        ' at '.
        $formattedTime.
        '.';


    $notificationCreated=
        createClinicNotification(
            $db,
            $clinicId,
            $appointmentId,
            'appointment_request',
            'New Appointment Request',
            $clinicNotificationMessage
        );


    if(!$notificationCreated){

        throw new Exception(
            'Unable to create clinic notification.'
        );

    }


    /* COMMIT */

    $db->commit();


    echo json_encode([
        'success'=>true,
        'message'=>'Appointment booked successfully.',
        'appointment_id'=>$appointmentId,
        'doctor_id'=>(int)$doctor['id'],
        'doctor_name'=>$doctor['full_name'],
        'service'=>$serviceText,
        'duration_minutes'=>$totalDuration,
        'appointment_time'=>$startTime,
        'end_time'=>$endTime
    ]);


}catch(Throwable $e){

    if(
        isset($db) &&
        $db->inTransaction()
    ){

        $db->rollBack();

    }


    error_log(
        'bookappointment error: '.
        $e->getMessage()
    );


    echo json_encode([
        'success'=>false,
        'message'=>$e->getMessage()
    ]);

}
?>