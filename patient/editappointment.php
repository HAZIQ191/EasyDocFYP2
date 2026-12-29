<?php
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
startSecureSession();

if(!isset($_SESSION['user_id'])||$_SESSION['role']!=='patient'){
    echo json_encode(['success'=>false,'message'=>'Unauthorized access.']);
    exit;
}

if($_SERVER['REQUEST_METHOD']!=='POST'){
    echo json_encode(['success'=>false,'message'=>'Invalid request method.']);
    exit;
}

$db=getDB();
$patientId=(int)$_SESSION['user_id'];
$appointmentId=(int)($_POST['appointment_id']??0);
$date=trim($_POST['appointment_date']??'');
$time=trim($_POST['appointment_time']??'');
$phone=trim($_POST['patient_phone']??'');
$notes=trim($_POST['notes']??'');
$services=$_POST['services']??[];

if(!is_array($services))$services=[$services];
$services=array_values(array_unique(array_map('intval',$services)));

if(!$appointmentId||!$date||!$time||!$services){
    echo json_encode(['success'=>false,'message'=>'Please complete all required fields.']);
    exit;
}

try{
    $db->beginTransaction();

    /* GET APPOINTMENT */
    $stmt=$db->prepare("
        SELECT a.*,c.operating_hours
        FROM appointments a
        JOIN clinics c ON a.clinic_id=c.id
        WHERE a.id=? AND a.patient_id=?
        LIMIT 1
    ");
    $stmt->execute([$appointmentId,$patientId]);
    $appointment=$stmt->fetch(PDO::FETCH_ASSOC);

    if(!$appointment)throw new Exception('Appointment not found.');

    /* ONLY REQUEST/PENDING CAN EDIT */
    if($appointment['status']!=='pending'){
        throw new Exception('Only appointment requests can be edited.');
    }

    /* DATE */
    $dateObj=DateTime::createFromFormat('Y-m-d',$date);

    if(!$dateObj||$dateObj->format('Y-m-d')!==$date){
        throw new Exception('Invalid appointment date.');
    }

    /* TIME */
    $timeObj=DateTime::createFromFormat('g:i A',strtoupper($time));

    if(!$timeObj)$timeObj=DateTime::createFromFormat('H:i',$time);
    if(!$timeObj)$timeObj=DateTime::createFromFormat('H:i:s',$time);
    if(!$timeObj)throw new Exception('Invalid appointment time.');

    $startTime=$timeObj->format('H:i:s');

    /* GET SELECTED SERVICES */
    $placeholders=implode(',',array_fill(0,count($services),'?'));
    $params=array_merge([(int)$appointment['clinic_id']],$services);

    $stmt=$db->prepare("
        SELECT id,service_name,duration_minutes
        FROM clinic_services
        WHERE clinic_id=? AND id IN($placeholders)
    ");
    $stmt->execute($params);
    $selectedServices=$stmt->fetchAll(PDO::FETCH_ASSOC);

    if(count($selectedServices)!==count($services)){
        throw new Exception('One or more selected services are not available at this clinic.');
    }

    /* TOTAL DURATION */
    $totalDuration=0;
    $serviceNames=[];

    foreach($selectedServices as $service){
        $totalDuration+=(int)$service['duration_minutes'];
        $serviceNames[]=$service['service_name'];
    }

    if($totalDuration<=0)throw new Exception('Invalid service duration.');

    /* END TIME */
    $startDateTime=new DateTime($date.' '.$startTime);
    $endDateTime=clone $startDateTime;
    $endDateTime->modify("+{$totalDuration} minutes");
    $endTime=$endDateTime->format('H:i:s');

    /* OPERATING HOURS */
    $hours=trim($appointment['operating_hours']??'');
    $parts=preg_split('/\s*-\s*/',$hours,2);

    if(count($parts)===2){
        $open=DateTime::createFromFormat('g:i A',strtoupper(trim($parts[0])));
        $close=DateTime::createFromFormat('g:i A',strtoupper(trim($parts[1])));

        if($open&&$close){
            if($startTime<$open->format('H:i:s')||$endTime>$close->format('H:i:s')){
                throw new Exception('The selected time is outside the clinic operating hours.');
            }
        }
    }

    /* FIND AVAILABLE DOCTOR */
    $doctorStmt=$db->prepare("
        SELECT id,full_name
        FROM doctors
        WHERE clinic_id=? AND COALESCE(is_active,1)=1
        ORDER BY id
    ");
    $doctorStmt->execute([(int)$appointment['clinic_id']]);
    $doctors=$doctorStmt->fetchAll(PDO::FETCH_ASSOC);

    $doctor=null;

    foreach($doctors as $candidate){
        $canDoAll=true;

        foreach($selectedServices as $service){
            $check=$db->prepare("
                SELECT id
                FROM doctor_services
                WHERE doctor_id=? AND clinic_service_id=?
                LIMIT 1
            ");
            $check->execute([
                (int)$candidate['id'],(int)$service['id']
                ]);

            if(!$check->fetchColumn()){
                $canDoAll=false;
                break;
            }
        }

        if(!$canDoAll)continue;

        /* CONFLICT - EXCLUDE CURRENT APPOINTMENT */
        $conflict=$db->prepare("
            SELECT id
            FROM appointments
            WHERE doctor_id=?
            AND appointment_date=?
            AND status IN('pending','approved')
            AND id<>?
            AND appointment_time<?
            AND end_time>?
            LIMIT 1
        ");
        $conflict->execute([
            (int)$candidate['id'],
            $date,
            $appointmentId,
            $endTime,
            $startTime
        ]);

        if(!$conflict->fetchColumn()){
            $doctor=$candidate;
            break;
        }
    }

    if(!$doctor){
        throw new Exception('No doctor is available for the selected service(s) and time.');
    }

    /* UPDATE APPOINTMENT */
    $serviceText=implode(', ',$serviceNames);

    $update=$db->prepare("
        UPDATE appointments
        SET doctor_id=?,
            appointment_date=?,
            appointment_time=?,
            end_time=?,
            duration_minutes=?,
            service=?,
            patient_phone=?,
            notes=?,
            status='pending'
        WHERE id=? AND patient_id=?
    ");

    $update->execute([
        (int)$doctor['id'],
        $date,
        $startTime,
        $endTime,
        $totalDuration,
        $serviceText,
        $phone,
        $notes,
        $appointmentId,
        $patientId
    ]);

    /* UPDATE APPOINTMENT SERVICES */
    $delete=$db->prepare("
        DELETE FROM appointment_services
        WHERE appointment_id=?
    ");
    $delete->execute([$appointmentId]);

    $insert=$db->prepare("
        INSERT INTO appointment_services(
            appointment_id,
            clinic_service_id
        )
        VALUES(?,?)
    ");

    foreach($selectedServices as $service){
        $insert->execute([
            $appointmentId,
            (int)$service['id']
        ]);
    }

    $db->commit();

    echo json_encode([
        'success'=>true,
        'message'=>'Appointment request updated successfully.',
        'appointment'=>[
            'id'=>$appointmentId,
            'doctor_id'=>(int)$doctor['id'],
            'doctor_name'=>$doctor['full_name'],
            'service'=>$serviceText,
            'appointment_date'=>$date,
            'appointment_time'=>$startTime,
            'patient_phone'=>$phone,
            'notes'=>$notes,
            'status'=>'pending'
        ]
    ]);

}catch(Throwable $e){
    if($db->inTransaction())$db->rollBack();

    error_log('editappointment error: '.$e->getMessage());

    echo json_encode([
        'success'=>false,
        'message'=>$e->getMessage()
    ]);
}
?>