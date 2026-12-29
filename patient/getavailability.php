<?php
require_once __DIR__.'/../config/db.php';
header('Content-Type: application/json');
startSecureSession();

if(!isset($_SESSION['user_id'])||($_SESSION['role']??'')!=='patient'){
    echo json_encode(['success'=>false,'message'=>'Unauthorized access.']);
    exit;
}

if($_SERVER['REQUEST_METHOD']!=='GET'){
    echo json_encode(['success'=>false,'message'=>'Invalid request method.']);
    exit;
}

$clinicId=(int)($_GET['clinic_id']??0);
$date=trim($_GET['date']??'');
$service=trim($_GET['service']??'');
$servicesJson=trim($_GET['services_json']??'');
$excludeAppointmentId=(int)($_GET['appointment_id']??0);

if($clinicId<=0||$date===''){
    echo json_encode(['success'=>false,'message'=>'Clinic and date are required.']);
    exit;
}

try{
    $db=getDB();

    $dateObject=DateTime::createFromFormat('Y-m-d',$date);
    if(!$dateObject||$dateObject->format('Y-m-d')!==$date){
        echo json_encode(['success'=>false,'message'=>'Invalid date.']);
        exit;
    }

    $clinicStmt=$db->prepare("SELECT id,name,operating_hours FROM clinics WHERE id=? LIMIT 1");
    $clinicStmt->execute([$clinicId]);
    $clinic=$clinicStmt->fetch(PDO::FETCH_ASSOC);

    if(!$clinic){
        echo json_encode(['success'=>false,'message'=>'Clinic not found.']);
        exit;
    }

    /* GET CLINIC SERVICES */
    $serviceStmt=$db->prepare("SELECT id,service_name,duration_minutes FROM clinic_services WHERE clinic_id=? ORDER BY service_name ASC");
    $serviceStmt->execute([$clinicId]);
    $allServices=$serviceStmt->fetchAll(PDO::FETCH_ASSOC);

    /* SUPPORT SINGLE SERVICE + MULTIPLE SERVICES */
    $selectedServices=[];

    if($servicesJson!==''){
        $decoded=json_decode($servicesJson,true);

        if(is_array($decoded)){
            foreach($decoded as $item){
                $name=trim((string)($item['name']??''));
                $duration=(int)($item['duration']??0);

                if($name!==''){
                    foreach($allServices as $dbService){
                        if($dbService['service_name']===$name){
                            $selectedServices[]=[
                                'id'=>(int)$dbService['id'],
                                'name'=>$dbService['service_name'],
                                'duration'=>(int)$dbService['duration_minutes']
                            ];
                            break;
                        }
                    }
                }
            }
        }
    }elseif($service!==''){
        foreach($allServices as $dbService){
            if($dbService['service_name']===$service){
                $selectedServices[]=[
                    'id'=>(int)$dbService['id'],
                    'name'=>$dbService['service_name'],
                    'duration'=>(int)$dbService['duration_minutes']
                ];
                break;
            }
        }
    }

    if(empty($selectedServices)){
        echo json_encode([
            'success'=>true,
            'clinic'=>[
                'id'=>(int)$clinic['id'],
                'name'=>$clinic['name'],
                'operating_hours'=>$clinic['operating_hours']
            ],
            'services'=>$allServices,
            'slots'=>[],
            'available_slots'=>[]
        ]);
        exit;
    }

    $totalDuration=0;
    $serviceIds=[];

    foreach($selectedServices as $selected){
        $totalDuration+=(int)$selected['duration'];
        $serviceIds[]=(int)$selected['id'];
    }

    if($totalDuration<=0){
        echo json_encode(['success'=>false,'message'=>'Invalid service duration.']);
        exit;
    }

    /* CLINIC OPERATING HOURS */
    $operatingHours=trim($clinic['operating_hours']??'');

    if($operatingHours===''){
        echo json_encode([
            'success'=>true,
            'clinic'=>[
                'id'=>(int)$clinic['id'],
                'name'=>$clinic['name'],
                'operating_hours'=>null
            ],
            'services'=>$allServices,
            'slots'=>[],
            'available_slots'=>[],
            'message'=>'Operating hours are not available.'
        ]);
        exit;
    }

    $parts=preg_split('/\s*-\s*/',$operatingHours,2);

    if(count($parts)!==2){
        echo json_encode([
            'success'=>true,
            'clinic'=>[
                'id'=>(int)$clinic['id'],
                'name'=>$clinic['name'],
                'operating_hours'=>$operatingHours
            ],
            'services'=>$allServices,
            'slots'=>[],
            'available_slots'=>[],
            'message'=>'Operating hours format is invalid.'
        ]);
        exit;
    }

    $opening=DateTime::createFromFormat('g:i A',strtoupper(trim($parts[0])));
    $closing=DateTime::createFromFormat('g:i A',strtoupper(trim($parts[1])));

    if(!$opening||!$closing){
        echo json_encode([
            'success'=>true,
            'clinic'=>[
                'id'=>(int)$clinic['id'],
                'name'=>$clinic['name'],
                'operating_hours'=>$operatingHours
            ],
            'services'=>$allServices,
            'slots'=>[],
            'available_slots'=>[],
            'message'=>'Unable to read operating hours.'
        ]);
        exit;
    }

    $dayStart=new DateTime($date.' '.$opening->format('H:i:s'));
    $dayEnd=new DateTime($date.' '.$closing->format('H:i:s'));

    /* FIND DOCTORS WHO CAN PROVIDE ALL SELECTED SERVICES */
    $doctorStmt=$db->prepare("
        SELECT d.id,d.full_name
        FROM doctors d
        WHERE d.clinic_id=?
        AND d.is_active=1
        AND (
            SELECT COUNT(DISTINCT ds.clinic_service_id)
            FROM doctor_services ds
            WHERE ds.doctor_id=d.id
            AND ds.clinic_service_id IN (".implode(',',array_fill(0,count($serviceIds),'?')).")
        )=?
        ORDER BY d.id ASC
    ");

    $doctorParams=[$clinicId];

    foreach($serviceIds as $serviceId){
        $doctorParams[]=$serviceId;
    }

    $doctorParams[]=count($serviceIds);

    $doctorStmt->execute($doctorParams);
    $doctors=$doctorStmt->fetchAll(PDO::FETCH_ASSOC);

    if(empty($doctors)){
        echo json_encode([
            'success'=>true,
            'clinic'=>[
                'id'=>(int)$clinic['id'],
                'name'=>$clinic['name'],
                'operating_hours'=>$operatingHours
            ],
            'services'=>$allServices,
            'selected_services'=>$selectedServices,
            'slots'=>[],
            'available_slots'=>[],
            'message'=>'No doctor is available for all selected services at this clinic.'
        ]);
        exit;
    }

    /* EXISTING REQUEST/APPROVED APPOINTMENTS */
    $appointmentStmt=$db->prepare("
        SELECT id,doctor_id,appointment_time,end_time
        FROM appointments
        WHERE clinic_id=?
        AND appointment_date=?
        AND status IN('pending','approved')
    ");
    $appointmentStmt->execute([$clinicId,$date]);
    $appointments=$appointmentStmt->fetchAll(PDO::FETCH_ASSOC);

    /* DOCTOR LEAVES / MC */
    $leaveStmt=$db->prepare("
        SELECT doctor_id,leave_type,reason
        FROM doctor_leaves
        WHERE clinic_id=?
        AND leave_date=?
    ");
    $leaveStmt->execute([$clinicId,$date]);
    $leaves=$leaveStmt->fetchAll(PDO::FETCH_ASSOC);

    $leaveDoctors=[];

    foreach($leaves as $leave){
        $leaveDoctors[(int)$leave['doctor_id']]=$leave;
    }

    /* BUILD 30-MINUTE SLOTS */
    $slots=[];
    $slotMinutes=30;
    $slotStart=clone $dayStart;

    while(true){
        $slotEnd=clone $slotStart;
        $slotEnd->modify('+'.$totalDuration.' minutes');

        if($slotEnd>$dayEnd)break;

        $slotStartTime=$slotStart->format('H:i:s');
        $slotEndTime=$slotEnd->format('H:i:s');

        $available=false;

        foreach($doctors as $doctor){

            $doctorId=(int)$doctor['id'];

            /* DOCTOR ON MC / LEAVE */
            if(isset($leaveDoctors[$doctorId])){
                continue;
            }

            $doctorBusy=false;

            foreach($appointments as $appointment){

                if((int)$appointment['doctor_id']!==$doctorId){
                    continue;
                }

                /* WHEN EDITING, IGNORE THE CURRENT APPOINTMENT */
                if($excludeAppointmentId>0&&(int)$appointment['id']===$excludeAppointmentId){
                    continue;
                }

                $existingStart=$appointment['appointment_time'];
                $existingEnd=$appointment['end_time'];

                if(!$existingEnd){
                    $existingStartObj=new DateTime($date.' '.$existingStart);
                    $existingEndObj=clone $existingStartObj;
                    $existingEndObj->modify('+30 minutes');
                    $existingEnd=$existingEndObj->format('H:i:s');
                }

                /*
                 OVERLAP RULE:
                 existing start < new end
                 AND
                 existing end > new start
                */
                if($existingStart<$slotEndTime&&$existingEnd>$slotStartTime){
                    $doctorBusy=true;
                    break;
                }
            }

            if(!$doctorBusy){
                $available=true;
                break;
            }
        }

        $slot=[
            'time'=>$slotStart->format('g:i A'),
            'start'=>$slotStartTime,
            'end'=>$slotEndTime,
            'available'=>$available
        ];

        $slots[]=$slot;

        $slotStart->modify('+30 minutes');
    }

    echo json_encode([
        'success'=>true,
        'clinic'=>[
            'id'=>(int)$clinic['id'],
            'name'=>$clinic['name'],
            'operating_hours'=>$operatingHours
        ],
        'services'=>$allServices,
        'selected_services'=>$selectedServices,
        'total_duration_minutes'=>$totalDuration,
        'slots'=>$slots,
        'available_slots'=>array_values(array_filter($slots,fn($slot)=>$slot['available']))
    ]);

}catch(Throwable $e){

    error_log('getavailability error: '.$e->getMessage());

    echo json_encode([
        'success'=>false,
        'message'=>'Unable to load availability.'
    ]);
}
?>