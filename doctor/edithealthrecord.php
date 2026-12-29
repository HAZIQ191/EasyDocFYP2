<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='doctor'){
    header("Location: ../login.php");
    exit;
}

$db=getDB();
$doctorId=(int)$_SESSION['user_id'];
$currentPage='appointments';


/* GET DOCTOR */
$doctorStmt=$db->prepare("
    SELECT
        d.id,
        d.full_name,
        d.clinic_id,
        c.name AS clinic_name
    FROM doctors d
    LEFT JOIN clinics c ON d.clinic_id=c.id
    WHERE d.id=?
    LIMIT 1
");
$doctorStmt->execute([$doctorId]);
$doctor=$doctorStmt->fetch(PDO::FETCH_ASSOC);

if(!$doctor){
    die('Doctor not found.');
}

$clinicId=(int)$doctor['clinic_id'];


/* GET RECORD ID */
$recordId=(int)($_POST['record_id']??$_GET['record_id']??0);

if(!$recordId){
    header("Location: doctorappointments.php");
    exit;
}


$error='';


/* GET HEALTH RECORD */
$recordStmt=$db->prepare("
    SELECT
        hr.id,
        hr.patient_id,
        hr.clinic_id,
        hr.appointment_id,
        hr.treatment,
        hr.diagnosis,
        hr.prescription,
        hr.notes,
        hr.attachment,
        hr.created_at,
        a.doctor_id,
        a.status,
        p.full_name AS patient_name
    FROM health_records hr
    INNER JOIN appointments a
        ON hr.appointment_id=a.id
    INNER JOIN patients p
        ON hr.patient_id=p.id
    WHERE hr.id=?
    AND a.doctor_id=?
    AND a.clinic_id=?
    LIMIT 1
");

$recordStmt->execute([
    $recordId,
    $doctorId,
    $clinicId
]);

$record=$recordStmt->fetch(PDO::FETCH_ASSOC);

if(!$record){
    header("Location: doctorappointments.php");
    exit;
}


/* ONLY COMPLETED APPOINTMENT */
if($record['status']!=='completed'){
    header("Location: doctorappointments.php");
    exit;
}


/* UPDATE */
if($_SERVER['REQUEST_METHOD']==='POST'){

    $treatment=trim($_POST['treatment']??'');
    $diagnosis=trim($_POST['diagnosis']??'');
    $prescription=trim($_POST['prescription']??'');
    $notes=trim($_POST['notes']??'');

    $newAttachment=null;
    $oldAttachment=$record['attachment']??null;


    if($treatment===''){

        $error='Please enter the treatment.';

    }else{

        try{

            $db->beginTransaction();


            /* VERIFY RECORD AGAIN */
            $check=$db->prepare("
                SELECT
                    hr.id,
                    hr.patient_id,
                    hr.clinic_id,
                    hr.appointment_id,
                    hr.attachment,
                    a.doctor_id,
                    a.status
                FROM health_records hr
                INNER JOIN appointments a
                    ON hr.appointment_id=a.id
                WHERE hr.id=?
                AND a.doctor_id=?
                AND a.clinic_id=?
                LIMIT 1
            ");

            $check->execute([
                $recordId,
                $doctorId,
                $clinicId
            ]);

            $currentRecord=$check->fetch(PDO::FETCH_ASSOC);


            if(!$currentRecord){
                throw new Exception('Health record not found.');
            }


            if($currentRecord['status']!=='completed'){
                throw new Exception('Only completed appointments can have their health records edited.');
            }


            /* ATTACHMENT */
            if(
                isset($_FILES['attachment'])&&
                $_FILES['attachment']['error']!==UPLOAD_ERR_NO_FILE
            ){

                if($_FILES['attachment']['error']!==UPLOAD_ERR_OK){
                    throw new Exception('Failed to upload attachment.');
                }


                $uploadDir=__DIR__.'/../uploads/healthrecords/';


                if(!is_dir($uploadDir)){

                    if(!mkdir($uploadDir,0777,true)){
                        throw new Exception('Unable to create upload directory.');
                    }

                }


                $originalName=$_FILES['attachment']['name'];
                $extension=strtolower(
                    pathinfo($originalName,PATHINFO_EXTENSION)
                );

                $allowed=[
                    'pdf',
                    'jpg',
                    'jpeg',
                    'png'
                ];


                if(!in_array($extension,$allowed,true)){
                    throw new Exception(
                        'Only PDF, JPG, JPEG and PNG files are allowed.'
                    );
                }


                if($_FILES['attachment']['size']>10*1024*1024){
                    throw new Exception(
                        'Attachment must be 10MB or smaller.'
                    );
                }


                $newAttachment=
                    time().'_'.uniqid().'.'.$extension;


                if(!move_uploaded_file(
                    $_FILES['attachment']['tmp_name'],
                    $uploadDir.$newAttachment
                )){
                    throw new Exception(
                        'Failed to upload attachment.'
                    );
                }

            }else{

                /* KEEP OLD ATTACHMENT */
                $newAttachment=$currentRecord['attachment'];

            }


            /* UPDATE HEALTH RECORD */
            $update=$db->prepare("
                UPDATE health_records
                SET
                    treatment=?,
                    diagnosis=?,
                    prescription=?,
                    notes=?,
                    attachment=?
                WHERE id=?
                AND clinic_id=?
            ");

            $update->execute([
                $treatment,
                $diagnosis,
                $prescription,
                $notes,
                $newAttachment,
                $recordId,
                $clinicId
            ]);


            if($update->rowCount()===0){

                /*
                 * rowCount can be 0 when the submitted
                 * values are exactly the same.
                 * That is still a successful update.
                 */

                $verify=$db->prepare("
                    SELECT id
                    FROM health_records
                    WHERE id=?
                    AND clinic_id=?
                    LIMIT 1
                ");

                $verify->execute([
                    $recordId,
                    $clinicId
                ]);

                if(!$verify->fetchColumn()){
                    throw new Exception(
                        'Unable to update health record.'
                    );
                }

            }


            $db->commit();


            /* DELETE OLD FILE AFTER SUCCESSFUL UPDATE */
            if(
                !empty($oldAttachment)&&
                !empty($newAttachment)&&
                $oldAttachment!==$newAttachment
            ){

                $oldFile=
                    __DIR__.
                    '/../uploads/healthrecords/'.
                    $oldAttachment;

                if(file_exists($oldFile)){
                    unlink($oldFile);
                }

            }


            header("Location: doctorappointments.php?updated=1");
            exit;


        }catch(Throwable $e){

            if($db->inTransaction()){
                $db->rollBack();
            }


            /* DELETE NEW FILE IF DATABASE UPDATE FAILED */
            if(
                !empty($newAttachment)&&
                $newAttachment!==$oldAttachment
            ){

                $newFile=
                    __DIR__.
                    '/../uploads/healthrecords/'.
                    $newAttachment;

                if(file_exists($newFile)){
                    unlink($newFile);
                }

            }


            error_log(
                'edit health record error: '.
                $e->getMessage()
            );

            $error=$e->getMessage();

        }

    }

}
?>