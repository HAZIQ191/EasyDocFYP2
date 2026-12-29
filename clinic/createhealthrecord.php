<?php
require_once __DIR__ . '/../config/db.php';
startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='clinic'){
    header("Location: ../login.php");
    exit;
}

$db=getDB();
$clinicId=(int)$_SESSION['user_id'];
$appointmentId=(int)($_GET['appointment_id']??$_POST['appointment_id']??0);
$clinicName=htmlspecialchars($_SESSION['user_name']??'Clinic');
$clinicInitial=strtoupper(substr($clinicName,0,1));
$currentPage='appointments';
$pageHeading='Create Health Record';

if(!$appointmentId){
    header("Location: clinicappointments.php");
    exit;
}

/* GET APPROVED APPOINTMENT */
$stmt=$db->prepare("
    SELECT
        a.id,
        a.patient_id,
        a.clinic_id,
        a.doctor_id,
        a.appointment_date,
        a.appointment_time,
        a.service,
        a.status,
        p.full_name AS patient_name,
        p.email AS patient_email,
        d.full_name AS doctor_name,
        c.name AS clinic_name
    FROM appointments a
    JOIN patients p ON a.patient_id=p.id
    LEFT JOIN doctors d ON a.doctor_id=d.id
    JOIN clinics c ON a.clinic_id=c.id
    WHERE a.id=? AND a.clinic_id=?
    LIMIT 1
");
$stmt->execute([$appointmentId,$clinicId]);
$appointment=$stmt->fetch(PDO::FETCH_ASSOC);

if(!$appointment){
    header("Location: clinicappointments.php");
    exit;
}

/* ONLY APPROVED CAN CREATE HEALTH RECORD */
if($appointment['status']!=='approved'){
    header("Location: clinicappointments.php");
    exit;
}

$error='';
$success='';

/* SAVE HEALTH RECORD */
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

            /* CHECK IF RECORD ALREADY EXISTS */
            $check=$db->prepare("
                SELECT id
                FROM health_records
                WHERE appointment_id=?
                LIMIT 1
            ");
            $check->execute([$appointmentId]);

            if($check->fetchColumn()){
                throw new Exception('A health record already exists for this appointment.');
            }

            /* ATTACHMENT */
            if(isset($_FILES['attachment'])&&$_FILES['attachment']['error']===UPLOAD_ERR_OK){

                $uploadDir=__DIR__.'/../uploads/healthrecords/';

                if(!is_dir($uploadDir)){
                    mkdir($uploadDir,0777,true);
                }

                $originalName=$_FILES['attachment']['name'];
                $extension=strtolower(pathinfo($originalName,PATHINFO_EXTENSION));

                $allowed=['pdf','jpg','jpeg','png'];

                if(!in_array($extension,$allowed,true)){
                    throw new Exception('Only PDF, JPG, JPEG and PNG files are allowed.');
                }

                if($_FILES['attachment']['size']>10*1024*1024){
                    throw new Exception('Attachment must be 10MB or smaller.');
                }

                $attachment=time().'_'.uniqid().'.'.$extension;

                if(!move_uploaded_file(
                    $_FILES['attachment']['tmp_name'],
                    $uploadDir.$attachment
                )){
                    throw new Exception('Failed to upload attachment.');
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
                (int)$appointment['patient_id'],
                $clinicId,
                $appointmentId,
                $treatment,
                $diagnosis,
                $prescription,
                $notes,
                $attachment
            ]);

            /* MARK APPOINTMENT COMPLETED */
            $update=$db->prepare("
                UPDATE appointments
                SET status='completed'
                WHERE id=? AND clinic_id=? AND status='approved'
            ");

            $update->execute([
                $appointmentId,
                $clinicId
            ]);

            $db->commit();

            header("Location: clinicappointments.php");
            exit;

        }catch(Throwable $e){

            if($db->inTransaction()){
                $db->rollBack();
            }

            if(!empty($attachment)){
                $file=__DIR__.'/../uploads/healthrecords/'.$attachment;
                if(file_exists($file)){
                    unlink($file);
                }
            }

            error_log('create health record error: '.$e->getMessage());
            $error=$e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Create Health Record - EasyDoc</title>
<link rel="stylesheet" href="../css/clinicdashboard.css">
<style>
.record-page{max-width:900px;margin:auto}
.record-card{background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:28px;box-shadow:0 4px 18px rgba(15,23,42,.05)}
.info-grid{display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-bottom:25px}
.info-box{background:#f8fafc;border-radius:12px;padding:14px}
.info-label{font-size:11px;text-transform:uppercase;color:#64748b;font-weight:700;margin-bottom:5px}
.info-value{font-size:14px;color:#0f172a;font-weight:600}
.form-group{margin-bottom:20px}
.form-label{display:block;margin-bottom:7px;font-size:14px;font-weight:600;color:#334155}
.form-input,.form-textarea{width:100%;box-sizing:border-box;padding:12px 14px;border:1px solid #dbe5e7;border-radius:10px;font-size:14px;color:#173b57;background:#fff}
.form-input:focus,.form-textarea:focus{outline:none;border-color:#0a7b6c}
.form-textarea{min-height:120px;resize:vertical}
.file-input{width:100%;padding:10px;border:1px dashed #cbd5e1;border-radius:10px;background:#f8fafc}
.alert{padding:12px 14px;border-radius:10px;margin-bottom:20px;font-size:14px}
.alert-error{background:#fee2e2;color:#991b1b}
.actions{display:flex;gap:10px;margin-top:25px}
.cancel-btn,.save-btn{border:none;border-radius:10px;padding:13px 20px;font-weight:600;cursor:pointer;text-decoration:none;text-align:center}
.cancel-btn{background:#f1f5f9;color:#334155}
.save-btn{background:#0a7b6c;color:#fff;flex:1}
@media(max-width:700px){.info-grid{grid-template-columns:1fr}.record-page{padding:0 5px}}
</style>
</head>
<body>

<div class="layout">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">

        <?php include 'includes/header.php'; ?>

        <div class="page-content">
            <div class="record-page">

                <h1 class="page-title">Create Health Record</h1>
                <p class="page-subtitle">Record the patient's completed treatment and clinical information.</p>

                <?php if($error): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div class="record-card">

                    <div class="info-grid">

                        <div class="info-box">
                            <div class="info-label">Patient</div>
                            <div class="info-value">
                                <?php echo htmlspecialchars($appointment['patient_name']); ?>
                            </div>
                        </div>

                        <div class="info-box">
                            <div class="info-label">Clinic</div>
                            <div class="info-value">
                                <?php echo htmlspecialchars($appointment['clinic_name']); ?>
                            </div>
                        </div>

                        <div class="info-box">
                            <div class="info-label">Doctor</div>
                            <div class="info-value">
                                <?php echo htmlspecialchars($appointment['doctor_name']??'Not assigned'); ?>
                            </div>
                        </div>

                        <div class="info-box">
                            <div class="info-label">Service</div>
                            <div class="info-value">
                                <?php echo htmlspecialchars($appointment['service']??'-'); ?>
                            </div>
                        </div>

                        <div class="info-box">
                            <div class="info-label">Appointment Date</div>
                            <div class="info-value">
                                <?php echo htmlspecialchars($appointment['appointment_date']); ?>
                            </div>
                        </div>

                        <div class="info-box">
                            <div class="info-label">Time</div>
                            <div class="info-value">
                                <?php echo htmlspecialchars(date('g:i A',strtotime($appointment['appointment_time']))); ?>
                            </div>
                        </div>

                    </div>

                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="appointment_id" value="<?php echo $appointmentId; ?>">

                        <div class="form-group">
                            <label class="form-label">Treatment *</label>
                            <input
                                type="text"
                                name="treatment"
                                class="form-input"
                                placeholder="Enter treatment provided..."
                                value="<?php echo htmlspecialchars($_POST['treatment']??''); ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label">Diagnosis</label>
                            <textarea
                                name="diagnosis"
                                class="form-textarea"
                                placeholder="Enter diagnosis..."><?php echo htmlspecialchars($_POST['diagnosis']??''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Prescription</label>
                            <textarea
                                name="prescription"
                                class="form-textarea"
                                placeholder="Enter prescription or medication details..."><?php echo htmlspecialchars($_POST['prescription']??''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Notes</label>
                            <textarea
                                name="notes"
                                class="form-textarea"
                                placeholder="Enter additional clinical notes..."><?php echo htmlspecialchars($_POST['notes']??''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Attachment</label>
                            <input
                                type="file"
                                name="attachment"
                                class="file-input"
                                accept=".pdf,.jpg,.jpeg,.png"
                            >
                            <small style="display:block;margin-top:6px;color:#64748b;">
                                PDF, JPG, JPEG or PNG. Maximum 10MB.
                            </small>
                        </div>

                        <div class="actions">
                            <a href="clinicappointments.php" class="cancel-btn">Cancel</a>
                            <button type="submit" class="save-btn">Save Health Record & Complete</button>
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