<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

if(!isset($_SESSION['logged_in'])||($_SESSION['role']??'')!=='clinic'){
    header('Location: ../login.php');
    exit;
}

$db=getDB();
$currentPage='profile';
$pageHeading='Clinic Profile';
$clinicId=(int)$_SESSION['user_id'];
$message='';
$error='';

$serviceDurations=[
    'Dental Crown(s) & Bridge(s)'=>120,
    'Acrylic & Flexible Denture(s)'=>120,
    'Composite Filling & Direct Veneers'=>90,
    'Braces'=>60,
    'Clear Aligner & Invisalign'=>60,
    'Consultation & Check-up'=>30,
    'Root Canal Treatment'=>120,
    'Dental Teeth Whitening'=>90,
    'Wisdom Tooth Removal'=>90,
    'Dental Implant'=>180,
    '3D Digital X-Rays'=>30,
    'Bruxism & Sport Mouth Guards'=>60
];

function parseOperatingHours(string $value):array{
    $value=trim($value);

    if($value===''){
        return ['',''];
    }

    $pattern='/^\s*(\d{1,2})[:.](\d{2})\s*([AaPp][Mm])\s*-\s*(\d{1,2})[:.](\d{2})\s*([AaPp][Mm])\s*$/';

    if(!preg_match($pattern,$value,$m)){
        return ['',''];
    }

    $openHour=(int)$m[1];
    $openMinute=(int)$m[2];
    $openAmpm=strtoupper($m[3]);
    $closeHour=(int)$m[4];
    $closeMinute=(int)$m[5];
    $closeAmpm=strtoupper($m[6]);

    if(
        $openHour<1||$openHour>12||
        $closeHour<1||$closeHour>12||
        $openMinute>59||$closeMinute>59
    ){
        return ['',''];
    }

    $open=strtotime(sprintf('%d:%02d %s',$openHour,$openMinute,$openAmpm));
    $close=strtotime(sprintf('%d:%02d %s',$closeHour,$closeMinute,$closeAmpm));

    if($open===false||$close===false){
        return ['',''];
    }

    return [date('H:i',$open),date('H:i',$close)];
}

function formatOperatingHours(string $openTime,string $closeTime):?string{
    $openTime=trim($openTime);
    $closeTime=trim($closeTime);

    if($openTime===''||$closeTime===''){
        return null;
    }

    $open=DateTime::createFromFormat('H:i',$openTime);
    $close=DateTime::createFromFormat('H:i',$closeTime);

    if(!$open||!$close){
        return null;
    }

    if($close->getTimestamp()<=$open->getTimestamp()){
        return null;
    }

    return $open->format('g:i A').' - '.$close->format('g:i A');
}

$clinicStmt=$db->prepare('SELECT * FROM clinics WHERE id=? LIMIT 1');
$clinicStmt->execute([$clinicId]);
$clinic=$clinicStmt->fetch(PDO::FETCH_ASSOC);

if(!$clinic){
    die('Clinic not found.');
}

if($_SERVER['REQUEST_METHOD']==='POST'){

    $name=trim($_POST['name']??'');
    $email=trim($_POST['email']??'');
    $phone=trim($_POST['phone']??'');
    $openTime=trim($_POST['open_time']??'');
    $closeTime=trim($_POST['close_time']??'');
    $selectedServices=$_POST['services']??[];

    if(!is_array($selectedServices)){
        $selectedServices=[];
    }

    $selectedServices=array_values(
        array_intersect(
            $selectedServices,
            array_keys($serviceDurations)
        )
    );

    $operatingHours=formatOperatingHours($openTime,$closeTime);

    if($name===''||$email===''){
        $error='Clinic name and email are required.';
    }elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)){
        $error='Please enter a valid email address.';
    }elseif($operatingHours===null){
        $error='Please select a valid opening and closing time. Closing time must be later than opening time.';
    }

    if($error===''){

        $transactionStarted=false;
        $newUploadedFiles=[];

        try{

            $db->beginTransaction();
            $transactionStarted=true;

            $emailCheck=$db->prepare(
                'SELECT id FROM clinics WHERE email=? AND id<>? LIMIT 1'
            );
            $emailCheck->execute([$email,$clinicId]);

            if($emailCheck->fetch()){
                throw new Exception('Email already exists.');
            }

            $uploadDir=__DIR__.'/../uploads/clinics/';

            if(
                !is_dir($uploadDir)&&
                !mkdir($uploadDir,0777,true)&&
                !is_dir($uploadDir)
            ){
                throw new Exception('Clinic image folder could not be created.');
            }

            $allowedExtensions=['jpg','jpeg','png','webp'];

            $existingImagesStmt=$db->prepare(
                'SELECT id,image,sort_order
                 FROM clinic_images
                 WHERE clinic_id=?
                 ORDER BY sort_order ASC,id ASC'
            );
            $existingImagesStmt->execute([$clinicId]);
            $existingImages=$existingImagesStmt->fetchAll(PDO::FETCH_ASSOC);

            $removeIds=
                isset($_POST['remove_images'])&&
                is_array($_POST['remove_images'])
                ?array_values(
                    array_unique(
                        array_map('intval',$_POST['remove_images'])
                    )
                )
                :[];

            $replacementFiles=[];

            foreach($existingImages as $imageRow){

                $imageId=(int)$imageRow['id'];
                $fileKey='image_'.$imageId;
                $file=$_FILES[$fileKey]??null;

                if(
                    !$file||
                    ($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE
                ){
                    continue;
                }

                if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK){
                    throw new Exception('One of the replacement photos failed to upload.');
                }

                $extension=strtolower(
                    pathinfo(
                        $file['name'],
                        PATHINFO_EXTENSION
                    )
                );

                if(!in_array($extension,$allowedExtensions,true)){
                    throw new Exception('Please upload JPG, PNG or WEBP images only.');
                }

                $newName=time().'_'.uniqid('',true).'.'.$extension;
                $targetPath=$uploadDir.$newName;

                if(!move_uploaded_file($file['tmp_name'],$targetPath)){
                    throw new Exception('One of the replacement photos could not be saved.');
                }

                $newUploadedFiles[]=$targetPath;

                $replacementFiles[$imageId]=[
                    'new_name'=>$newName,
                    'old_name'=>$imageRow['image']
                ];
            }

            foreach($replacementFiles as $imageId=>$replacement){

                $updateImage=$db->prepare(
                    'UPDATE clinic_images
                     SET image=?
                     WHERE id=? AND clinic_id=?'
                );

                $updateImage->execute([
                    $replacement['new_name'],
                    $imageId,
                    $clinicId
                ]);
            }

            foreach($removeIds as $removeId){

                foreach($existingImages as $imageRow){

                    if((int)$imageRow['id']!==$removeId){
                        continue;
                    }

                    if(isset($replacementFiles[$removeId])){
                        throw new Exception(
                            'Please either replace or remove a photo, not both.'
                        );
                    }

                    $deleteImage=$db->prepare(
                        'DELETE FROM clinic_images
                         WHERE id=? AND clinic_id=?'
                    );

                    $deleteImage->execute([
                        $removeId,
                        $clinicId
                    ]);

                    break;
                }
            }

            $newFiles=$_FILES['new_images']??null;

            if(
                $newFiles&&
                isset($newFiles['name'])&&
                is_array($newFiles['name'])
            ){

                foreach($newFiles['name'] as $index=>$originalName){

                    $errorCode=
                        $newFiles['error'][$index]
                        ??UPLOAD_ERR_NO_FILE;

                    if($errorCode===UPLOAD_ERR_NO_FILE){
                        continue;
                    }

                    if($errorCode!==UPLOAD_ERR_OK){
                        throw new Exception(
                            'One of the new clinic photos failed to upload.'
                        );
                    }

                    $extension=strtolower(
                        pathinfo(
                            $originalName,
                            PATHINFO_EXTENSION
                        )
                    );

                    if(!in_array($extension,$allowedExtensions,true)){
                        throw new Exception(
                            'Please upload JPG, PNG or WEBP images only.'
                        );
                    }

                    $newName=
                        time().
                        '_'.
                        uniqid('',true).
                        '.'.
                        $extension;

                    $targetPath=$uploadDir.$newName;

                    if(
                        !move_uploaded_file(
                            $newFiles['tmp_name'][$index],
                            $targetPath
                        )
                    ){
                        throw new Exception(
                            'One of the new clinic photos could not be saved.'
                        );
                    }

                    $newUploadedFiles[]=$targetPath;

                    $insertNewImage=$db->prepare(
                        'INSERT INTO clinic_images
                         (clinic_id,image,sort_order)
                         VALUES(?,?,?)'
                    );

                    $insertNewImage->execute([
                        $clinicId,
                        $newName,
                        999
                    ]);
                }
            }

            $currentImagesStmt=$db->prepare(
                'SELECT id,image,sort_order
                 FROM clinic_images
                 WHERE clinic_id=?
                 ORDER BY sort_order ASC,id ASC'
            );

            $currentImagesStmt->execute([$clinicId]);
            $currentImages=$currentImagesStmt->fetchAll(PDO::FETCH_ASSOC);

            if(count($currentImages)<1){
                throw new Exception(
                    'A clinic must keep at least one clinic photo.'
                );
            }

            if(count($currentImages)>3){
                throw new Exception(
                    'A clinic can have a maximum of 3 clinic photos.'
                );
            }

            foreach($currentImages as $sortOrder=>$imageRow){

                $sortStmt=$db->prepare(
                    'UPDATE clinic_images
                     SET sort_order=?
                     WHERE id=? AND clinic_id=?'
                );

                $sortStmt->execute([
                    $sortOrder,
                    (int)$imageRow['id'],
                    $clinicId
                ]);
            }

            $coverImage=$currentImages[0]['image'];
            $specialty=implode(', ',$selectedServices);

            $updateStmt=$db->prepare(
                'UPDATE clinics
                 SET
                    name=?,
                    email=?,
                    phone=?,
                    operating_hours=?,
                    specialty=?,
                    image=?
                 WHERE id=?'
            );

            $updateStmt->execute([
                $name,
                $email,
                $phone!==''?$phone:null,
                $operatingHours,
                $specialty,
                $coverImage,
                $clinicId
            ]);

            $existingServicesStmt=$db->prepare(
                'SELECT id,service_name
                 FROM clinic_services
                 WHERE clinic_id=?'
            );

            $existingServicesStmt->execute([$clinicId]);
            $existingServices=$existingServicesStmt->fetchAll(PDO::FETCH_ASSOC);

            $existingNames=[];

            foreach($existingServices as $existingService){
                $existingNames[$existingService['service_name']]=
                    (int)$existingService['id'];
            }

            $insertServiceStmt=$db->prepare(
                'INSERT INTO clinic_services
                 (clinic_id,service_name,duration_minutes)
                 VALUES(?,?,?)'
            );

            foreach($selectedServices as $serviceName){

                if(isset($existingNames[$serviceName])){
                    continue;
                }

                $insertServiceStmt->execute([
                    $clinicId,
                    $serviceName,
                    $serviceDurations[$serviceName]
                ]);
            }

            $db->commit();
            $transactionStarted=false;

            $_SESSION['user_name']=$name;
            $message='Clinic profile updated successfully.';

            $clinicStmt->execute([$clinicId]);
            $clinic=$clinicStmt->fetch(PDO::FETCH_ASSOC);

        }catch(Throwable $e){

            if(
                $transactionStarted&&
                $db->inTransaction()
            ){
                $db->rollBack();
            }

            foreach($newUploadedFiles as $uploadedPath){
                if(is_file($uploadedPath)){
                    @unlink($uploadedPath);
                }
            }

            error_log(
                'clinicprofile error: '.
                $e->getMessage()
            );

            $error=$e->getMessage();
        }
    }
}

$imagesStmt=$db->prepare(
    'SELECT id,image,sort_order
     FROM clinic_images
     WHERE clinic_id=?
     ORDER BY sort_order ASC,id ASC'
);

$imagesStmt->execute([$clinicId]);
$clinicImages=$imagesStmt->fetchAll(PDO::FETCH_ASSOC);

if(
    empty($clinicImages)&&
    !empty($clinic['image'])
){
    $clinicImages=[[
        'id'=>0,
        'image'=>$clinic['image'],
        'sort_order'=>0
    ]];
}

$currentServices=[];

if(!empty($clinic['specialty'])){

    $currentServices=array_values(
        array_filter(
            array_map(
                'trim',
                explode(',',$clinic['specialty'])
            )
        )
    );
}

[$openTime,$closeTime]=
    parseOperatingHours(
        $clinic['operating_hours']??''
    );

$clinicName=htmlspecialchars(
    $clinic['name']??'Clinic'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Clinic Profile - EasyDoc</title>
<link rel="stylesheet" href="../css/clinicdashboard.css">

<style>

.alert{padding:14px 18px;border-radius:var(--radius-md);margin-bottom:22px;font-size:13.5px;font-weight:700}
.success-alert{background:var(--ok-bg);color:var(--ok-text)}
.error-alert{background:var(--bad-bg);color:var(--bad-text)}

/* ---------- profile hero ---------- */
.profile-hero{
    display:flex;align-items:center;gap:20px;
    background:linear-gradient(135deg,var(--teal-dark),var(--teal-mid));
    border-radius:var(--radius-lg);
    padding:26px 30px;
    color:#fff;
    margin-bottom:24px;
    flex-wrap:wrap;
}
.profile-hero-avatar{
    width:74px;height:74px;border-radius:20px;flex-shrink:0;
    background:rgba(255,255,255,.18);
    border:2px solid rgba(255,255,255,.35);
    overflow:hidden;
    display:flex;align-items:center;justify-content:center;
    font-size:28px;font-weight:800;
}
.profile-hero-avatar img{width:100%;height:100%;object-fit:cover;display:block}
.profile-hero-info{flex:1;min-width:200px}
.profile-hero-name{font-size:22px;font-weight:800;letter-spacing:-0.01em;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.profile-hero-badge{
    display:inline-flex;align-items:center;gap:5px;
    background:rgba(255,255,255,.18);
    padding:5px 11px;border-radius:999px;
    font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.03em;
}
.profile-hero-meta{display:flex;gap:18px;margin-top:8px;flex-wrap:wrap}
.profile-hero-meta-item{display:flex;align-items:center;gap:6px;font-size:13px;color:rgba(255,255,255,.9)}
.profile-hero-meta-item svg{width:15px;height:15px;flex-shrink:0;opacity:.85}

/* ---------- section cards ---------- */
.profile-section{
    background:var(--white);
    border-radius:var(--radius-lg);
    box-shadow:var(--shadow);
    padding:26px 28px;
    margin-bottom:20px;
}
.section-head{display:flex;align-items:flex-start;gap:14px;margin-bottom:22px}
.section-icon{
    width:42px;height:42px;border-radius:13px;flex-shrink:0;
    background:var(--teal-light);color:var(--teal-dark);
    display:flex;align-items:center;justify-content:center;
}
.section-icon svg{width:20px;height:20px}
.section-head-text{padding-top:2px}
.section-title{font-size:16.5px;font-weight:800;color:var(--ink);margin:0}
.section-sub{margin:3px 0 0;font-size:13px;color:var(--muted);line-height:1.5}

.two-col{display:grid;grid-template-columns:1fr 1fr;gap:18px}
.three-col{display:grid;grid-template-columns:1.2fr 1fr 1fr;gap:14px}

.form-input[readonly]{background:var(--border-soft);color:var(--ink-soft);cursor:default}

/* ---------- read-only location card ---------- */
.location-card{
    background:var(--teal-lighter);
    border:1px solid var(--teal-light);
    border-radius:var(--radius-md);
    padding:18px 20px;
}
.location-verified{
    display:inline-flex;align-items:center;gap:7px;
    background:var(--ok-bg);color:var(--ok-text);
    padding:6px 12px;border-radius:999px;
    font-size:11.5px;font-weight:800;
    margin-bottom:16px;
}
.location-verified svg{width:13px;height:13px}
.location-row{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:16px}
.location-field-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);margin-bottom:5px}
.location-field-value{font-size:14px;font-weight:600;color:var(--ink)}
.location-address{margin-bottom:16px}
.location-address .location-field-value{font-weight:500;line-height:1.5}
.location-help{
    display:flex;gap:8px;align-items:flex-start;
    font-size:12px;line-height:1.6;color:var(--ink-soft);
    background:rgba(255,255,255,.6);
    border-radius:var(--radius-sm);
    padding:11px 13px;
}
.location-help svg{width:15px;height:15px;flex-shrink:0;margin-top:1px;color:var(--teal-dark)}

/* ---------- operating hours ---------- */
.hours-card{
    background:var(--teal-lighter);
    border:1px solid var(--teal-light);
    border-radius:var(--radius-md);
    padding:20px;
}
.hours-row{display:grid;grid-template-columns:1fr auto 1fr;gap:14px;align-items:end}
.hours-arrow{
    height:48px;width:36px;display:flex;align-items:center;justify-content:center;
    color:var(--teal-dark);
}
.hours-arrow svg{width:18px;height:18px}
.time-input{height:48px;cursor:pointer}
.hours-preview{
    margin-top:14px;padding:12px 15px;border-radius:var(--radius-sm);
    background:var(--white);border:1px solid var(--teal-light);
    font-size:13px;color:var(--ink-soft);
    display:flex;align-items:center;gap:8px;
}
.hours-preview svg{width:15px;height:15px;color:var(--teal-dark);flex-shrink:0}
.hours-preview strong{color:var(--teal-dark)}
.hours-note{margin-top:11px;font-size:11.5px;color:var(--muted);display:flex;gap:6px;align-items:flex-start}
.hours-note svg{width:13px;height:13px;flex-shrink:0;margin-top:2px}

/* ---------- photos ---------- */
.photo-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
.photo-card{
    border:1px solid var(--border);border-radius:var(--radius-md);
    overflow:hidden;background:var(--white);
    transition:box-shadow .15s ease;
}
.photo-card:hover{box-shadow:var(--shadow-hover)}
.photo-preview{position:relative;height:160px;background:var(--border-soft)}
.photo-preview img{display:block;width:100%;height:100%;object-fit:cover}
.photo-selected-badge{
    display:none;position:absolute;right:8px;bottom:8px;
    padding:5px 9px;border-radius:999px;background:var(--white);
    color:var(--teal-dark);font-size:10px;font-weight:800;
    box-shadow:0 2px 8px rgba(15,23,42,.15);
}
.photo-selected-badge.show{display:flex;align-items:center;gap:4px}
.photo-cover{
    position:absolute;top:8px;left:8px;padding:5px 9px;border-radius:999px;
    background:rgba(10,123,108,.94);color:#fff;font-size:10px;font-weight:800;
    letter-spacing:.02em;
}
.photo-meta{padding:12px 13px 14px}
.photo-meta-title{font-size:11px;font-weight:800;color:var(--ink-soft);margin-bottom:9px;text-transform:uppercase;letter-spacing:.03em}
.photo-actions-row{display:flex;align-items:center;justify-content:space-between;gap:8px}
.photo-input{display:none}
.photo-replace-btn{
    display:inline-flex;align-items:center;gap:5px;
    font-size:11.5px;font-weight:700;color:var(--teal-dark);
    background:var(--teal-lighter);border:1px solid var(--teal-light);
    padding:7px 11px;border-radius:999px;cursor:pointer;
    transition:background .15s ease;
}
.photo-replace-btn:hover{background:var(--teal-light)}
.photo-replace-btn svg{width:12px;height:12px}
.remove-photo{display:flex;align-items:center;gap:6px;font-size:11.5px;color:var(--muted);cursor:pointer}
.remove-photo input{accent-color:var(--bad)}

.add-photo-card{
    border:2px dashed var(--teal-light);border-radius:var(--radius-md);
    background:var(--teal-lighter);min-height:222px;
    display:flex;align-items:center;justify-content:center;text-align:center;
    padding:18px;cursor:pointer;transition:.15s ease;
}
.add-photo-card:hover{border-color:var(--teal);background:var(--teal-light)}
.add-photo-icon{
    width:40px;height:40px;border-radius:12px;margin:0 auto 10px;
    background:var(--white);color:var(--teal-dark);
    display:flex;align-items:center;justify-content:center;
}
.add-photo-icon svg{width:19px;height:19px}
.add-photo-card strong{display:block;color:var(--teal-dark);font-size:13.5px}
.add-photo-card span{display:block;margin-top:5px;color:var(--muted);font-size:11.5px;line-height:1.5}

.new-photo-list{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-top:16px}
.new-photo-card{border:1px solid var(--teal-light);border-radius:var(--radius-md);padding:10px;background:var(--teal-lighter)}
.new-photo-preview{position:relative;height:150px;border-radius:var(--radius-sm);overflow:hidden;background:var(--white);border:1px solid var(--teal-light)}
.new-photo-preview img{display:block;width:100%;height:100%;object-fit:cover}
.new-photo-name{margin-top:8px;font-size:10.5px;color:var(--ink-soft);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.photo-note{
    margin-top:14px;color:var(--muted);font-size:12px;
    display:flex;align-items:center;gap:6px;
}
.photo-note svg{width:13px;height:13px;flex-shrink:0}

/* ---------- services ---------- */
.service-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
.service-option{position:relative}
.service-option input{position:absolute;opacity:0;pointer-events:none}
.service-option label{
    display:flex;align-items:center;gap:10px;
    min-height:50px;padding:12px 14px;
    border:1.5px solid var(--border);border-radius:var(--radius-sm);
    background:var(--white);color:var(--ink-soft);
    font-size:13px;font-weight:600;cursor:pointer;
    transition:.15s ease;
}
.service-option label:hover{border-color:var(--teal-mid);background:var(--teal-lighter)}
.service-option input:checked+label{
    border-color:var(--teal);background:var(--teal-light);color:var(--teal-dark);
}
.service-check{
    width:21px;height:21px;flex-shrink:0;border-radius:50%;
    border:1.5px solid #cbd5e1;background:var(--white);
    display:flex;align-items:center;justify-content:center;
    color:transparent;transition:.15s ease;
}
.service-check svg{width:12px;height:12px}
.service-option input:checked+label .service-check{
    background:var(--teal);border-color:var(--teal);color:#fff;
}

/* ---------- save row ---------- */
.save-row{
    display:flex;justify-content:flex-end;gap:10px;
    margin-top:8px;padding-top:22px;border-top:1px solid var(--border-soft);
}
.save-row .cancel-btn,.save-row .submit-btn{width:auto;padding:13px 26px}

@media(max-width:900px){
    .two-col,.three-col,.location-row{grid-template-columns:1fr}
    .photo-grid,.new-photo-list{grid-template-columns:1fr 1fr}
}

@media(max-width:600px){
    .profile-section{padding:20px}
    .photo-grid,.new-photo-list,.service-grid{grid-template-columns:1fr}
    .hours-row{grid-template-columns:1fr}
    .hours-arrow{display:none}
    .save-row{flex-direction:column-reverse}
    .save-row .cancel-btn,.save-row .submit-btn{width:100%}
    .profile-hero{flex-direction:column;text-align:center}
    .profile-hero-meta{justify-content:center}
}
</style>
</head>

<body>

<div class="layout">

<?php include 'includes/sidebar.php'; ?>

<div class="main-content">

<?php include 'includes/header.php'; ?>

<div class="page-content">

<?php if($message!==''): ?>
<div class="alert success-alert">
<?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<?php if($error!==''): ?>
<div class="alert error-alert">
<?php echo htmlspecialchars($error); ?>
</div>
<?php endif; ?>

<!-- HERO SUMMARY (read-only, cosmetic) -->
<div class="profile-hero">
  <div class="profile-hero-avatar">
    <?php if(!empty($clinicImages)): ?>
      <img src="../uploads/clinics/<?php echo htmlspecialchars($clinicImages[0]['image']); ?>" alt="Clinic cover photo">
    <?php else: ?>
      <?php echo htmlspecialchars(strtoupper(substr($clinic['name']??'C',0,1))); ?>
    <?php endif; ?>
  </div>
  <div class="profile-hero-info">
    <div class="profile-hero-name">
      <?php echo $clinicName; ?>
      <span class="profile-hero-badge">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:12px;height:12px"><path d="M20 6 9 17l-5-5"/></svg>
        Verified Clinic
      </span>
    </div>
    <div class="profile-hero-meta">
      <div class="profile-hero-meta-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16v16H4z" opacity="0"/><path d="M22 6 12 13 2 6"/><path d="M2 6h20v12H2z"/></svg>
        <?php echo htmlspecialchars($clinic['email']??''); ?>
      </div>
      <?php if(!empty($clinic['phone'])): ?>
      <div class="profile-hero-meta-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
        <?php echo htmlspecialchars($clinic['phone']); ?>
      </div>
      <?php endif; ?>
      <?php if(!empty($clinic['city'])||!empty($clinic['state'])): ?>
      <div class="profile-hero-meta-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
        <?php echo htmlspecialchars(trim(($clinic['city']??'').(!empty($clinic['city'])&&!empty($clinic['state'])?', ':'').($clinic['state']??''))); ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<form method="POST" enctype="multipart/form-data">

<!-- CLINIC INFORMATION -->
<section class="profile-section">

<div class="section-head">
  <div class="section-icon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>
  </div>
  <div class="section-head-text">
    <h2 class="section-title">Clinic Information</h2>
    <p class="section-sub">Update the basic information shown to patients.</p>
  </div>
</div>

<div class="two-col">

<div class="form-group">
<label class="form-label">Clinic Name</label>
<input type="text" name="name" class="form-input" value="<?php echo htmlspecialchars($clinic['name']??''); ?>" required>
</div>

<div class="form-group">
<label class="form-label">Email</label>
<input type="email" name="email" class="form-input" value="<?php echo htmlspecialchars($clinic['email']??''); ?>" required>
</div>

</div>

<div class="two-col">

<div class="form-group">
<label class="form-label">Phone Number</label>
<input type="text" name="phone" class="form-input" value="<?php echo htmlspecialchars($clinic['phone']??''); ?>" placeholder="e.g. 03-1234 5678">
</div>

<div class="form-group">
<label class="form-label">Clinic Type</label>
<input type="text" class="form-input" value="Dental Clinic" readonly>
</div>

</div>

</section>

<!-- CLINIC LOCATION (read-only) -->
<section class="profile-section">

<div class="section-head">
  <div class="section-icon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
  </div>
  <div class="section-head-text">
    <h2 class="section-title">Clinic Location</h2>
    <p class="section-sub">This is the verified location used by EasyDoc for the clinic map and patient location features.</p>
  </div>
</div>

<div class="location-card">

<div class="location-verified">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
  Verified clinic location
</div>

<div class="location-address">
  <div class="location-field-label">Clinic Address</div>
  <div class="location-field-value"><?php echo nl2br(htmlspecialchars($clinic['address']??'')); ?></div>
</div>

<div class="location-row">

<div>
<div class="location-field-label">City</div>
<div class="location-field-value"><?php echo htmlspecialchars($clinic['city']??'—'); ?></div>
</div>

<div>
<div class="location-field-label">State</div>
<div class="location-field-value"><?php echo htmlspecialchars($clinic['state']??'—'); ?></div>
</div>

<div>
<div class="location-field-label">Map Coordinates</div>
<div class="location-field-value"><?php echo htmlspecialchars(($clinic['lat']??'').', '.($clinic['lng']??'')); ?></div>
</div>

</div>

<div class="location-help">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
  <span>Address, city, state and map coordinates are locked here so the verified clinic location cannot be changed accidentally.</span>
</div>

</div>

</section>

<!-- OPERATING HOURS -->
<section class="profile-section">

<div class="section-head">
  <div class="section-icon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
  </div>
  <div class="section-head-text">
    <h2 class="section-title">Operating Hours</h2>
    <p class="section-sub">Choose the opening and closing time. The system saves the time in a fixed format.</p>
  </div>
</div>

<div class="hours-card">

<div class="hours-row">

<div class="form-group" style="margin-bottom:0">

<label class="form-label">
Opening Time
</label>

<select name="open_time" class="form-select time-input" required>

<option value="">
Select opening time
</option>

<?php
for($minutes=0;$minutes<1440;$minutes+=30){
    $value=sprintf(
        '%02d:%02d',
        intdiv($minutes,60),
        $minutes%60
    );

    $label=date(
        'g:i A',
        strtotime($value)
    );

    echo '<option value="'.
        htmlspecialchars($value).
        '"'.
        ($openTime===$value?' selected':'').
        '>'.
        htmlspecialchars($label).
        '</option>';
}
?>

</select>

</div>

<div class="hours-arrow">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
</div>

<div class="form-group" style="margin-bottom:0">

<label class="form-label">
Closing Time
</label>

<select name="close_time" class="form-select time-input" required>

<option value="">
Select closing time
</option>

<?php
for($minutes=0;$minutes<1440;$minutes+=30){
    $value=sprintf(
        '%02d:%02d',
        intdiv($minutes,60),
        $minutes%60
    );

    $label=date(
        'g:i A',
        strtotime($value)
    );

    echo '<option value="'.
        htmlspecialchars($value).
        '"'.
        ($closeTime===$value?' selected':'').
        '>'.
        htmlspecialchars($label).
        '</option>';
}
?>

</select>

</div>

</div>

<div class="hours-preview" id="hoursPreview">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
<strong>Saved format:</strong>

<span>
<?php
echo
    ($openTime&&$closeTime)
    ?htmlspecialchars(
        formatOperatingHours(
            $openTime,
            $closeTime
        )
    )
    :'Choose both times';
?>
</span>

</div>

<div class="hours-note">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
<span>Daily Monday–Sunday business hours will be managed separately in Clinic Schedule.</span>
</div>

</div>

</section>

<!-- CLINIC PHOTOS -->
<section class="profile-section">

<div class="section-head">
  <div class="section-icon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2Z"/><circle cx="12" cy="13" r="4"/></svg>
  </div>
  <div class="section-head-text">
    <h2 class="section-title">Clinic Photos</h2>
    <p class="section-sub">Keep 1 to 3 photos. Select new photos to preview them first, then press Save Changes.</p>
  </div>
</div>

<div class="photo-grid">

<?php foreach($clinicImages as $index=>$image): ?>

<div class="photo-card">

<div class="photo-preview">

<img
id="photoPreview_<?php echo (int)$image['id']; ?>"
src="../uploads/clinics/<?php echo htmlspecialchars($image['image']); ?>"
alt="Clinic photo <?php echo $index+1; ?>"
>

<?php if($index===0): ?>

<span class="photo-cover">
Cover Photo
</span>

<?php endif; ?>

<span
class="photo-selected-badge"
id="selectedBadge_<?php echo (int)$image['id']; ?>"
>
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" style="width:10px;height:10px"><path d="M20 6 9 17l-5-5"/></svg>
New photo selected
</span>

</div>

<div class="photo-meta">

<div class="photo-meta-title">
Photo <?php echo $index+1; ?>
</div>

<div class="photo-actions-row">

<label class="photo-replace-btn" for="image_<?php echo (int)$image['id']; ?>">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>
Replace
</label>

<input
type="file"
name="image_<?php echo (int)$image['id']; ?>"
id="image_<?php echo (int)$image['id']; ?>"
class="photo-input replacement-input"
data-preview="photoPreview_<?php echo (int)$image['id']; ?>"
data-badge="selectedBadge_<?php echo (int)$image['id']; ?>"
accept="image/jpeg,image/png,image/webp"
>

<label class="remove-photo">

<input
type="checkbox"
name="remove_images[]"
value="<?php echo (int)$image['id']; ?>"
>

Remove

</label>

</div>

</div>

</div>

<?php endforeach; ?>

<?php if(count($clinicImages)<3): ?>

<label class="add-photo-card" for="newImages">

<div>

<div class="add-photo-icon">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
</div>

<strong>
Add Photos
</strong>

<span>
Click to choose photo(s)<br>
JPG, PNG or WEBP · Maximum 3 total
</span>

</div>

</label>

<?php endif; ?>

</div>

<?php if(count($clinicImages)<3): ?>

<input
type="file"
id="newImages"
name="new_images[]"
accept="image/jpeg,image/png,image/webp"
multiple
hidden
>

<div
id="newPhotoPreview"
class="new-photo-list"
>
</div>

<div class="photo-note">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
<span>Selected new photos are only saved when you press Save Changes.</span>
</div>

<?php endif; ?>

</section>

<!-- CLINIC SERVICES -->
<section class="profile-section">

<div class="section-head">
  <div class="section-icon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
  </div>
  <div class="section-head-text">
    <h2 class="section-title">Clinic Services</h2>
    <p class="section-sub">Choose the services currently available at your clinic. Treatment prices are managed separately in Treatment &amp; Price.</p>
  </div>
</div>

<div class="service-grid">

<?php foreach($serviceDurations as $serviceName=>$duration): ?>

<?php
$isChecked=in_array(
    $serviceName,
    $currentServices,
    true
);
?>

<div class="service-option">

<input
type="checkbox"
id="service_<?php echo md5($serviceName); ?>"
name="services[]"
value="<?php echo htmlspecialchars($serviceName); ?>"
<?php echo $isChecked?'checked':''; ?>
>

<label for="service_<?php echo md5($serviceName); ?>">
<span class="service-check">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
</span>
<?php echo htmlspecialchars($serviceName); ?>
</label>

</div>

<?php endforeach; ?>

</div>

</section>

<div class="save-row">

<button
type="button"
class="cancel-btn"
onclick="window.location.reload()"
>
Cancel
</button>

<button
type="submit"
class="submit-btn"
>
Save Changes
</button>

</div>

</form>

</div>

<?php include 'includes/footer.php'; ?>

</div>

</div>

<script>
function isAllowedImage(file){
    return [
        'image/jpeg',
        'image/png',
        'image/webp'
    ].includes(file.type);
}

const newImagesInput=document.getElementById('newImages');
const newPhotoPreview=document.getElementById('newPhotoPreview');

if(newImagesInput&&newPhotoPreview){

    newImagesInput.addEventListener(
        'change',
        function(){

            const files=Array.from(
                this.files||[]
            );

            const maxAdditional=
                <?php echo max(0,3-count($clinicImages)); ?>;

            if(files.length>maxAdditional){

                alert(
                    'You can select up to '+
                    maxAdditional+
                    ' more photo'+
                    (maxAdditional===1?'':'s')+
                    '.'
                );

                this.value='';
                newPhotoPreview.innerHTML='';

                return;
            }

            newPhotoPreview.innerHTML='';

            files.forEach(function(file){

                if(!isAllowedImage(file)){
                    return;
                }

                const card=
                    document.createElement('div');

                card.className=
                    'new-photo-card';

                const preview=
                    document.createElement('div');

                preview.className=
                    'new-photo-preview';

                const img=
                    document.createElement('img');

                img.alt=
                    'Selected clinic photo';

                const badge=
                    document.createElement('span');

                badge.className=
                    'photo-cover';

                badge.textContent=
                    'Selected';

                preview.appendChild(img);
                preview.appendChild(badge);

                card.appendChild(preview);

                const name=
                    document.createElement('div');

                name.className=
                    'new-photo-name';

                name.textContent=
                    file.name;

                card.appendChild(name);

                newPhotoPreview.appendChild(card);

                const reader=
                    new FileReader();

                reader.onload=function(e){
                    img.src=e.target.result;
                };

                reader.readAsDataURL(file);

            });
        }
    );
}

document
.querySelectorAll('.replacement-input')
.forEach(function(input){

    input.addEventListener(
        'change',
        function(){

            const file=
                this.files&&this.files[0];

            const preview=
                document.getElementById(
                    this.dataset.preview
                );

            const badge=
                document.getElementById(
                    this.dataset.badge
                );

            if(!file||!isAllowedImage(file)){

                this.value='';

                if(badge){
                    badge.classList.remove('show');
                }

                return;
            }

            const reader=
                new FileReader();

            reader.onload=function(e){

                if(preview){
                    preview.src=e.target.result;
                }

                if(badge){
                    badge.classList.add('show');
                }
            };

            reader.readAsDataURL(file);
        }
    );
});

document
.querySelectorAll('.time-input')
.forEach(function(select){

    select.addEventListener(
        'change',
        function(){

            const openSelect=
                document.querySelector(
                    '[name="open_time"]'
                );

            const closeSelect=
                document.querySelector(
                    '[name="close_time"]'
                );

            const preview=
                document.getElementById(
                    'hoursPreview'
                );

            if(
                !openSelect||
                !closeSelect||
                !preview
            ){
                return;
            }

            let text=
                '<strong>Saved format:</strong> ';

            if(
                openSelect.value&&
                closeSelect.value
            ){

                const openText=
                    openSelect.options[
                        openSelect.selectedIndex
                    ].text;

                const closeText=
                    closeSelect.options[
                        closeSelect.selectedIndex
                    ].text;

                text+=
                    openText+
                    ' - '+
                    closeText;

            }else{

                text+=
                    'Choose both times';
            }

            preview.innerHTML=text;
        }
    );
});

document
.querySelectorAll('input[name="remove_images[]"]')
.forEach(function(removeBox){

    removeBox.addEventListener(
        'change',
        function(){

            const card=
                this.closest('.photo-card');

            if(!card){
                return;
            }

            card.style.opacity=
                this.checked
                ?'0.55'
                :'1';

        }
    );
});
</script>

</body>
</html>