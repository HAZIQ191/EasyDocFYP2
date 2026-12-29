<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/clinicnotificationhelper.php';
require_once __DIR__.'/../includes/notificationhelper.php';

startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='doctor'){
    header("Location: ../login.php");
    exit;
}

$db=getDB();
$doctorId=(int)$_SESSION['user_id'];
$currentPage='appointments';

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

$doctorName=htmlspecialchars($doctor['full_name']);
$doctorInitial=strtoupper(substr($doctor['full_name'],0,1));
$clinicId=(int)$doctor['clinic_id'];
$clinicName=htmlspecialchars($doctor['clinic_name']??'Clinic');

$appointmentId=(int)(
    $_GET['appointment_id']??
    $_POST['appointment_id']??
    0
);

if(!$appointmentId){
    header("Location: doctorappointments.php");
    exit;
}


/* GET APPOINTMENT */

$stmt=$db->prepare("
    SELECT
        a.id,
        a.patient_id,
        a.clinic_id,
        a.doctor_id,
        a.appointment_date,
        a.appointment_time,
        a.end_time,
        a.duration_minutes,
        a.service,
        a.status,
        a.notes,
        p.full_name AS patient_name,
        p.email AS patient_email,
        p.phone AS patient_phone,
        c.name AS clinic_name
    FROM appointments a
    JOIN patients p
        ON a.patient_id=p.id
    LEFT JOIN clinics c
        ON a.clinic_id=c.id
    WHERE a.id=?
    AND a.doctor_id=?
    AND a.clinic_id=?
    LIMIT 1
");

$stmt->execute([
    $appointmentId,
    $doctorId,
    $clinicId
]);

$appointment=$stmt->fetch(PDO::FETCH_ASSOC);

if(!$appointment){
    header("Location: doctorappointments.php");
    exit;
}


/* ONLY APPROVED */

if($appointment['status']!=='approved'){
    header("Location: doctorappointments.php");
    exit;
}

$error='';


/* SAVE */

if($_SERVER['REQUEST_METHOD']==='POST'){

    $treatment=trim($_POST['treatment']??'');
    $diagnosis=trim($_POST['diagnosis']??'');
    $prescription=trim($_POST['prescription']??'');
    $notes=trim($_POST['notes']??'');
    $attachment=null;

    if($treatment===''){

        $error='Please enter the treatment.';

    }else{

        try{

            $db->beginTransaction();


            /* CHECK APPOINTMENT AGAIN */

            $check=$db->prepare("
                SELECT
                    id,
                    patient_id,
                    clinic_id,
                    doctor_id,
                    status
                FROM appointments
                WHERE id=?
                AND doctor_id=?
                AND clinic_id=?
                LIMIT 1
            ");

            $check->execute([
                $appointmentId,
                $doctorId,
                $clinicId
            ]);

            $currentAppointment=$check->fetch(PDO::FETCH_ASSOC);

            if(!$currentAppointment){
                throw new Exception('Appointment not found.');
            }

            if($currentAppointment['status']!=='approved'){
                throw new Exception(
                    'Only approved appointments can be completed.'
                );
            }


            /* CHECK DUPLICATE HEALTH RECORD */

            $recordCheck=$db->prepare("
                SELECT id
                FROM health_records
                WHERE appointment_id=?
                LIMIT 1
            ");

            $recordCheck->execute([
                $appointmentId
            ]);

            if($recordCheck->fetchColumn()){
                throw new Exception(
                    'A health record already exists for this appointment.'
                );
            }


            /* ATTACHMENT */

            if(
                isset($_FILES['attachment'])&&
                $_FILES['attachment']['error']!==UPLOAD_ERR_NO_FILE
            ){

                if(
                    $_FILES['attachment']['error']!==
                    UPLOAD_ERR_OK
                ){
                    throw new Exception(
                        'Failed to upload attachment.'
                    );
                }

                $uploadDir=
                    __DIR__.
                    '/../uploads/healthrecords/';

                if(!is_dir($uploadDir)){
                    mkdir(
                        $uploadDir,
                        0777,
                        true
                    );
                }

                $originalName=
                    $_FILES['attachment']['name'];

                $extension=
                    strtolower(
                        pathinfo(
                            $originalName,
                            PATHINFO_EXTENSION
                        )
                    );

                $allowed=[
                    'pdf',
                    'jpg',
                    'jpeg',
                    'png'
                ];

                if(!in_array(
                    $extension,
                    $allowed,
                    true
                )){
                    throw new Exception(
                        'Only PDF, JPG, JPEG and PNG files are allowed.'
                    );
                }

                if(
                    $_FILES['attachment']['size']>
                    10*1024*1024
                ){
                    throw new Exception(
                        'Attachment must be 10MB or smaller.'
                    );
                }

                $attachment=
                    time().
                    '_'.
                    uniqid().
                    '.'.
                    $extension;

                if(!move_uploaded_file(
                    $_FILES['attachment']['tmp_name'],
                    $uploadDir.$attachment
                )){
                    throw new Exception(
                        'Failed to upload attachment.'
                    );
                }
            }


            /* INSERT HEALTH RECORD */

            $insert=$db->prepare("
                INSERT INTO health_records(
                    patient_id,
                    clinic_id,
                    appointment_id,
                    treatment,
                    diagnosis,
                    prescription,
                    notes,
                    attachment
                )
                VALUES(?,?,?,?,?,?,?,?)
            ");

            $insert->execute([
                (int)$currentAppointment['patient_id'],
                $clinicId,
                $appointmentId,
                $treatment,
                $diagnosis,
                $prescription,
                $notes,
                $attachment
            ]);


            /* COMPLETE APPOINTMENT */

            $update=$db->prepare("
                UPDATE appointments
                SET status='completed'
                WHERE id=?
                AND doctor_id=?
                AND clinic_id=?
                AND status='approved'
            ");

            $update->execute([
                $appointmentId,
                $doctorId,
                $clinicId
            ]);

            if($update->rowCount()!==1){
                throw new Exception(
                    'Unable to complete appointment.'
                );
            }


            /* DATE + TIME */

            $appointmentDate=!empty(
                $appointment['appointment_date']
            )
                ?date(
                    'd M Y',
                    strtotime(
                        $appointment['appointment_date']
                    )
                )
                :'';


            $appointmentTime=!empty(
                $appointment['appointment_time']
            )
                ?date(
                    'g:i A',
                    strtotime(
                        $appointment['appointment_time']
                    )
                )
                :'';


            /* CLINIC NOTIFICATION */

            $clinicNotificationMessage=
                'Dr. '.
                $doctor['full_name'].
                ' has completed the appointment with '.
                ($appointment['patient_name']??'the patient').
                ' on '.
                $appointmentDate;


            if($appointmentTime!==''){

                $clinicNotificationMessage.=
                    ' at '.
                    $appointmentTime;

            }


            $clinicNotificationMessage.='.';


            $clinicNotificationCreated=
                createClinicNotification(
                    $db,
                    $clinicId,
                    $appointmentId,
                    'appointment_completed',
                    'Appointment Completed',
                    $clinicNotificationMessage
                );


            if(!$clinicNotificationCreated){

                throw new Exception(
                    'Unable to create clinic notification.'
                );

            }


            /* PATIENT NOTIFICATION */

            $patientNotificationMessage=
                'Your appointment with Dr. '.
                $doctor['full_name'].
                ' at '.
                ($appointment['clinic_name']??$clinicName).
                ' has been completed.';


            if($appointmentDate!==''){

                $patientNotificationMessage.=
                    ' Appointment date: '.
                    $appointmentDate;

            }


            if($appointmentTime!==''){

                $patientNotificationMessage.=
                    ' at '.
                    $appointmentTime;

            }


            $patientNotificationMessage.=
                ' Your health record is now available.';


            $patientNotificationCreated=
                createNotification(
                    $db,
                    (int)$currentAppointment['patient_id'],
                    $appointmentId,
                    'completed',
                    'Appointment Completed',
                    $patientNotificationMessage
                );


            if(!$patientNotificationCreated){

                throw new Exception(
                    'Unable to create patient notification.'
                );

            }


            /* COMMIT */

            $db->commit();


            header(
                "Location: doctorappointments.php?success=1"
            );

            exit;


        }catch(Throwable $e){

            if($db->inTransaction()){
                $db->rollBack();
            }


            if(!empty($attachment)){

                $file=
                    __DIR__.
                    '/../uploads/healthrecords/'.
                    $attachment;

                if(file_exists($file)){
                    unlink($file);
                }

            }


            error_log(
                'doctor complete appointment error: '.
                $e->getMessage()
            );

            $error=$e->getMessage();
        }

    }

}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width,initial-scale=1.0"
>

<title>
Complete Appointment - EasyDoc
</title>

<link
    rel="stylesheet"
    href="../css/clinicdashboard.css"
>

<style>

.complete-page{
    max-width:850px;
    margin:auto
}

.alert{
    background:#fee2e2;
    color:#991b1b;
    border:1px solid #fecaca;
    padding:13px 15px;
    border-radius:10px;
    margin-bottom:18px;
    font-size:13px;
    font-weight:600
}

.card{
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:18px;
    padding:25px;
    box-shadow:0 4px 16px rgba(15,23,42,.05);
    margin-bottom:18px
}

.card-title{
    font-size:18px;
    font-weight:800;
    color:#0f172a;
    margin:0 0 18px
}

.info-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:13px
}

.info-box{
    background:#f8fafc;
    border-radius:12px;
    padding:13px
}

.info-label{
    font-size:10px;
    text-transform:uppercase;
    color:#64748b;
    font-weight:700;
    margin-bottom:5px
}

.info-value{
    font-size:14px;
    font-weight:600;
    color:#0f172a
}

.patient-name{
    font-size:20px;
    font-weight:800;
    color:#0f172a;
    margin-bottom:5px
}

.patient-meta{
    font-size:13px;
    color:#64748b;
    margin-bottom:4px
}

.notes-box{
    margin-top:15px;
    background:#f8fafc;
    border-radius:12px;
    padding:15px
}

.notes-label{
    font-size:10px;
    text-transform:uppercase;
    color:#64748b;
    font-weight:700;
    margin-bottom:6px
}

.notes-text{
    font-size:13px;
    line-height:1.6;
    color:#475569;
    white-space:pre-wrap
}

.form-group{
    margin-bottom:18px
}

.form-label{
    display:block;
    font-size:13px;
    font-weight:700;
    color:#334155;
    margin-bottom:7px
}

.form-input,
.form-textarea{
    width:100%;
    box-sizing:border-box;
    border:1px solid #dbe5e7;
    border-radius:10px;
    padding:12px 14px;
    font-size:14px;
    color:#173b57;
    background:#fff
}

.form-input:focus,
.form-textarea:focus{
    outline:none;
    border-color:#0a7b6c
}

.form-textarea{
    min-height:120px;
    resize:vertical
}

.file-input{
    width:100%;
    box-sizing:border-box;
    padding:10px;
    border:1px dashed #cbd5e1;
    border-radius:10px;
    background:#f8fafc
}

.file-help{
    display:block;
    margin-top:6px;
    font-size:11px;
    color:#64748b
}

.actions{
    display:flex;
    gap:10px;
    margin-top:22px
}

.cancel-btn,
.complete-btn{
    border:none;
    border-radius:10px;
    padding:13px 20px;
    font-weight:700;
    text-decoration:none;
    text-align:center;
    cursor:pointer
}

.cancel-btn{
    background:#f1f5f9;
    color:#334155
}

.complete-btn{
    background:#0a7b6c;
    color:#fff;
    flex:1
}

.complete-btn:hover{
    background:#0f8b7b
}

@media(max-width:700px){

    .info-grid{
        grid-template-columns:1fr
    }

    .actions{
        flex-direction:column
    }

}

</style>

</head>


<body>

<div class="layout">

<?php include 'includes/sidebar.php'; ?>

<div class="main-content">

<?php include 'includes/header.php'; ?>

<div class="page-content">

<div class="complete-page">


<?php if($error!==''): ?>

<div class="alert">

<?php echo htmlspecialchars($error); ?>

</div>

<?php endif; ?>


<!-- APPOINTMENT INFORMATION -->

<div class="card">

<h2 class="card-title">
Appointment Information
</h2>


<div class="patient-name">

<?php
echo htmlspecialchars(
    $appointment['patient_name']
);
?>

</div>


<div class="patient-meta">

<?php
echo htmlspecialchars(
    $appointment['patient_email']??'-'
);
?>

</div>


<div class="patient-meta">

<?php
echo htmlspecialchars(
    $appointment['patient_phone']??'-'
);
?>

</div>


<div
    class="info-grid"
    style="margin-top:18px"
>


<div class="info-box">

<div class="info-label">
Service
</div>

<div class="info-value">

<?php
echo htmlspecialchars(
    $appointment['service']??'-'
);
?>

</div>

</div>


<div class="info-box">

<div class="info-label">
Clinic
</div>

<div class="info-value">

<?php
echo htmlspecialchars(
    $appointment['clinic_name']??$clinicName
);
?>

</div>

</div>


<div class="info-box">

<div class="info-label">
Date
</div>

<div class="info-value">

<?php
echo htmlspecialchars(
    $appointment['appointment_date']
);
?>

</div>

</div>


<div class="info-box">

<div class="info-label">
Time
</div>

<div class="info-value">

<?php

$start=!empty(
    $appointment['appointment_time']
)
    ?date(
        'g:i A',
        strtotime(
            $appointment['appointment_time']
        )
    )
    :'-';

$end=!empty(
    $appointment['end_time']
)
    ?date(
        'g:i A',
        strtotime(
            $appointment['end_time']
        )
    )
    :'-';

echo htmlspecialchars(
    $start.' - '.$end
);

?>

</div>

</div>


<div class="info-box">

<div class="info-label">
Duration
</div>

<div class="info-value">

<?php
echo (int)$appointment['duration_minutes'];
?>
minutes

</div>

</div>


<div class="info-box">

<div class="info-label">
Doctor
</div>

<div class="info-value">

Dr.
<?php
echo htmlspecialchars(
    $doctor['full_name']
);
?>

</div>

</div>


</div>


<div class="notes-box">

<div class="notes-label">
Patient Notes
</div>

<div class="notes-text">

<?php

echo !empty($appointment['notes'])
    ?htmlspecialchars(
        $appointment['notes']
    )
    :'No notes provided.';

?>

</div>

</div>

</div>


<!-- HEALTH RECORD -->

<div class="card">

<h2 class="card-title">
Health Record
</h2>


<form
    method="POST"
    enctype="multipart/form-data"
>


<input
    type="hidden"
    name="appointment_id"
    value="<?php echo $appointmentId; ?>"
>


<div class="form-group">

<label class="form-label">
Treatment *
</label>

<input
    type="text"
    name="treatment"
    class="form-input"
    placeholder="Enter treatment provided..."
    value="<?php
        echo htmlspecialchars(
            $_POST['treatment']??''
        );
    ?>"
    required
>

</div>


<div class="form-group">

<label class="form-label">
Diagnosis
</label>

<textarea
    name="diagnosis"
    class="form-textarea"
    placeholder="Enter diagnosis..."
><?php
echo htmlspecialchars(
    $_POST['diagnosis']??''
);
?></textarea>

</div>


<div class="form-group">

<label class="form-label">
Prescription
</label>

<textarea
    name="prescription"
    class="form-textarea"
    placeholder="Enter prescription or medication details..."
><?php
echo htmlspecialchars(
    $_POST['prescription']??''
);
?></textarea>

</div>


<div class="form-group">

<label class="form-label">
Notes
</label>

<textarea
    name="notes"
    class="form-textarea"
    placeholder="Enter additional clinical notes..."
><?php
echo htmlspecialchars(
    $_POST['notes']??''
);
?></textarea>

</div>


<div class="form-group">

<label class="form-label">
Attachment
</label>

<input
    type="file"
    name="attachment"
    class="file-input"
    accept=".pdf,.jpg,.jpeg,.png"
>

<span class="file-help">
PDF, JPG, JPEG or PNG. Maximum 10MB.
</span>

</div>


<div class="actions">

<a
    href="doctorappointments.php"
    class="cancel-btn"
>
Cancel
</a>


<button
    type="submit"
    name="save_health_record"
    class="complete-btn"
>
Save Health Record & Complete
</button>

</div>

</form>

</div>

</div>

</div>

<?php include 'includes/footer.php'; ?>

</div>

</div>

</body>

</html>