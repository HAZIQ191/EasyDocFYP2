<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='doctor'){
    header("Location: ../login.php");
    exit;
}

$db=getDB();
$currentPage='profile';

$doctorId=(int)$_SESSION['user_id'];

$message='';
$error='';
$messageType='';


/* GET DOCTOR */
$doctorStmt=$db->prepare("
    SELECT
        d.id,
        d.clinic_id,
        d.full_name,
        d.email,
        d.password_hash,
        d.is_active,
        d.created_at,
        d.last_login,
        d.phone,
        d.specialization,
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


/* PROFILE UPDATE */
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['update_profile'])){

    $fullName=trim($_POST['full_name']??'');
    $email=trim($_POST['email']??'');
    $phone=trim($_POST['phone']??'');
    $specialization=trim($_POST['specialization']??'');


    if($fullName===''){

        $error='Please enter your full name.';

    }elseif($email===''){

        $error='Please enter your email address.';

    }elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)){

        $error='Please enter a valid email address.';

    }else{

        try{

            /* CHECK EMAIL */
            $emailCheck=$db->prepare("
                SELECT id
                FROM doctors
                WHERE email=?
                AND id<>?
                LIMIT 1
            ");

            $emailCheck->execute([
                $email,
                $doctorId
            ]);

            if($emailCheck->fetch()){

                $error='This email address is already being used by another doctor.';

            }else{

                /* UPDATE PROFILE */
                $update=$db->prepare("
                    UPDATE doctors
                    SET
                        full_name=?,
                        email=?,
                        phone=?,
                        specialization=?
                    WHERE id=?
                ");

                $update->execute([
                    $fullName,
                    $email,
                    $phone!==''?$phone:null,
                    $specialization!==''?$specialization:null,
                    $doctorId
                ]);


                /* UPDATE SESSION NAME IF USED */
                $_SESSION['full_name']=$fullName;
                $_SESSION['email']=$email;


                $message='Profile updated successfully.';
                $messageType='success';


                /* REFRESH DOCTOR DATA */
                $doctorStmt->execute([$doctorId]);
                $doctor=$doctorStmt->fetch(PDO::FETCH_ASSOC);

            }

        }catch(PDOException $e){

            if($e->getCode()==='23000'){

                $error='This email address is already being used.';

            }else{

                error_log(
                    'EasyDoc doctor profile update error: '.
                    $e->getMessage()
                );

                $error='Unable to update your profile. Please try again.';

            }

        }

    }
}


/* CHANGE PASSWORD */
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['change_password'])){

    $currentPassword=$_POST['current_password']??'';
    $newPassword=$_POST['new_password']??'';
    $confirmPassword=$_POST['confirm_password']??'';


    if($currentPassword===''){

        $error='Please enter your current password.';

    }elseif($newPassword===''){

        $error='Please enter your new password.';

    }elseif(strlen($newPassword)<8){

        $error='New password must be at least 8 characters.';

    }elseif($newPassword!==$confirmPassword){

        $error='New password and confirm password do not match.';

    }elseif(empty($doctor['password_hash'])){

        $error='Your account does not have a valid password. Please contact the administrator.';

    }elseif(!password_verify($currentPassword,$doctor['password_hash'])){

        $error='Current password is incorrect.';

    }else{

        try{

            $newPasswordHash=password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            $passwordUpdate=$db->prepare("
                UPDATE doctors
                SET password_hash=?
                WHERE id=?
            ");

            $passwordUpdate->execute([
                $newPasswordHash,
                $doctorId
            ]);


            $message='Password changed successfully.';
            $messageType='success';


            /* REFRESH PASSWORD HASH */
            $doctor['password_hash']=$newPasswordHash;

        }catch(PDOException $e){

            error_log(
                'EasyDoc doctor password update error: '.
                $e->getMessage()
            );

            $error='Unable to change your password. Please try again.';

        }

    }
}


/* DISPLAY VALUES */
$doctorName=$doctor['full_name']??'Doctor';
$doctorEmail=$doctor['email']??'-';
$doctorPhone=$doctor['phone']??'Not provided';
$doctorSpecialization=$doctor['specialization']??'Not provided';
$doctorClinic=$doctor['clinic_name']??'Not assigned';

$doctorInitial='D';

if(trim($doctorName)!==''){
    $doctorInitial=strtoupper(
        substr(trim($doctorName),0,1)
    );
}

$accountStatus=
    !empty($doctor['is_active'])
    ?'Active'
    :'Inactive';

$createdDate='-';

if(!empty($doctor['created_at'])){
    $createdDate=date(
        'd M Y',
        strtotime($doctor['created_at'])
    );
}

$lastLogin='Never';

if(!empty($doctor['last_login'])){
    $lastLogin=date(
        'd M Y, g:i A',
        strtotime($doctor['last_login'])
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Doctor Profile - EasyDoc</title>
<link rel="stylesheet" href="../css/clinicdashboard.css">

<style>
.profile-page{max-width:1100px;margin:0 auto}
.profile-title{font-size:32px;font-weight:800;color:#0f172a;margin:0 0 7px}
.profile-subtitle{font-size:14px;color:#64748b;margin:0 0 28px}

.alert{padding:13px 16px;border-radius:10px;margin-bottom:20px;font-size:13px;font-weight:600}
.alert-success{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
.alert-error{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}

.profile-grid{display:grid;grid-template-columns:330px 1fr;gap:22px}

.profile-card,.info-card{background:#fff;border:1px solid #e2e8f0;border-radius:18px;box-shadow:0 2px 10px rgba(15,23,42,.05)}

.profile-card{padding:28px;text-align:center}

.profile-avatar{width:100px;height:100px;border-radius:50%;background:#0a7b6c;color:#fff;display:flex;align-items:center;justify-content:center;font-size:38px;font-weight:800;margin:0 auto 18px}

.profile-name{font-size:21px;font-weight:800;color:#0f172a;margin-bottom:7px}
.profile-specialization{font-size:13px;color:#64748b;margin-bottom:20px}

.status-badge{display:inline-flex;align-items:center;gap:7px;padding:7px 13px;border-radius:999px;background:#dcfce7;color:#166534;font-size:11px;font-weight:800;text-transform:uppercase}

.status-dot{width:7px;height:7px;border-radius:50%;background:#16a34a}

.profile-divider{height:1px;background:#eef2f7;margin:23px 0}

.profile-mini{text-align:left;margin-bottom:17px}
.profile-mini:last-child{margin-bottom:0}
.profile-mini-label{font-size:10px;color:#94a3b8;font-weight:800;text-transform:uppercase;margin-bottom:5px}
.profile-mini-value{font-size:13px;color:#334155;font-weight:600;word-break:break-word}

.profile-buttons{display:flex;flex-direction:column;gap:9px;margin-top:23px}

.info-card{overflow:hidden}
.info-header{display:flex;justify-content:space-between;align-items:center;padding:21px 24px;border-bottom:1px solid #eef2f7}
.info-header h3{font-size:18px;color:#0f172a;margin:0}
.info-header p{font-size:12px;color:#64748b;margin:4px 0 0}

.info-body{padding:8px 24px 24px}

.info-row{display:grid;grid-template-columns:180px 1fr;gap:20px;padding:18px 0;border-bottom:1px solid #eef2f7}
.info-row:last-child{border-bottom:none}

.info-label{font-size:11px;font-weight:800;text-transform:uppercase;color:#64748b}
.info-value{font-size:14px;color:#0f172a;font-weight:600;word-break:break-word}

.action-btn{border:none;border-radius:9px;padding:11px 15px;font-size:12px;font-weight:700;cursor:pointer;display:inline-block;text-decoration:none}
.primary-btn{background:#0a7b6c;color:#fff}
.primary-btn:hover{background:#08685d}
.secondary-btn{background:#f1f5f9;color:#334155}
.secondary-btn:hover{background:#e2e8f0}
.password-btn{background:#eff6ff;color:#1d4ed8}
.password-btn:hover{background:#dbeafe}

.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;z-index:9999;padding:20px}
.modal-overlay.open{display:flex}
.modal{width:100%;max-width:560px;max-height:90vh;overflow-y:auto;background:#fff;border-radius:20px;padding:26px;box-shadow:0 20px 50px rgba(0,0,0,.18)}

.modal-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:21px}
.modal-head h3{margin:0;font-size:21px;color:#0f172a}
.close-btn{border:none;background:#f1f5f9;width:35px;height:35px;border-radius:50%;font-size:18px;cursor:pointer}
.close-btn:hover{background:#e2e8f0}

.modal-intro{font-size:13px;color:#64748b;line-height:1.6;margin:-8px 0 21px}

.form-group{margin-bottom:17px}
.form-label{display:block;font-size:12px;color:#334155;font-weight:800;margin-bottom:7px}
.form-input,.form-textarea{width:100%;box-sizing:border-box;border:1px solid #dbe5e7;border-radius:10px;padding:12px 13px;font-size:13px;font-family:inherit;color:#0f172a;background:#fff;outline:none}
.form-input:focus,.form-textarea:focus{border-color:#0a7b6c;box-shadow:0 0 0 3px rgba(10,123,108,.08)}
.form-textarea{min-height:95px;resize:vertical;line-height:1.5}

.readonly-field{background:#f8fafc;color:#64748b}
.field-help{display:block;font-size:10px;color:#94a3b8;margin-top:5px}

.modal-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:21px;padding-top:18px;border-top:1px solid #eef2f7}

.password-wrapper{position:relative}
.password-wrapper .form-input{padding-right:45px}
.password-toggle{position:absolute;right:9px;top:50%;transform:translateY(-50%);border:none;background:transparent;color:#64748b;cursor:pointer;padding:7px;font-size:17px}

.security-note{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 13px;font-size:11px;color:#64748b;line-height:1.6;margin-top:5px}

@media(max-width:850px){
    .profile-grid{grid-template-columns:1fr}
    .profile-card{max-width:none}
}

@media(max-width:600px){
    .profile-page{width:100%}
    .profile-title{font-size:27px}
    .info-row{grid-template-columns:1fr;gap:7px}
    .info-header{align-items:flex-start;gap:10px}
    .modal{padding:20px}
    .modal-actions{flex-direction:column-reverse}
    .modal-actions button{width:100%}
}
</style>
</head>

<body>

<div class="layout">

<?php include 'includes/sidebar.php'; ?>

<div class="main-content">

<?php include 'includes/header.php'; ?>

<div class="page-content">

<div class="profile-page">

<h1 class="profile-title">My Profile</h1>
<p class="profile-subtitle">Manage your doctor account and personal information.</p>


<?php if($message!==''): ?>

<div class="alert alert-success">
<?php echo htmlspecialchars($message); ?>
</div>

<?php endif; ?>


<?php if($error!==''): ?>

<div class="alert alert-error">
<?php echo htmlspecialchars($error); ?>
</div>

<?php endif; ?>


<div class="profile-grid">


<!-- PROFILE SUMMARY -->

<div class="profile-card">

<div class="profile-avatar">
<?php echo htmlspecialchars($doctorInitial); ?>
</div>

<div class="profile-name">
<?php echo htmlspecialchars($doctorName); ?>
</div>

<div class="profile-specialization">
<?php echo htmlspecialchars($doctorSpecialization); ?>
</div>

<div class="status-badge">

<span class="status-dot"></span>

<?php echo htmlspecialchars($accountStatus); ?>

</div>


<div class="profile-divider"></div>


<div class="profile-mini">

<div class="profile-mini-label">
Email
</div>

<div class="profile-mini-value">
<?php echo htmlspecialchars($doctorEmail); ?>
</div>

</div>


<div class="profile-mini">

<div class="profile-mini-label">
Clinic
</div>

<div class="profile-mini-value">
<?php echo htmlspecialchars($doctorClinic); ?>
</div>

</div>


<div class="profile-mini">

<div class="profile-mini-label">
Member Since
</div>

<div class="profile-mini-value">
<?php echo htmlspecialchars($createdDate); ?>
</div>

</div>


<div class="profile-buttons">

<button
type="button"
class="action-btn primary-btn"
onclick="openEditProfileModal()"
>
Edit Profile
</button>

<button
type="button"
class="action-btn password-btn"
onclick="openPasswordModal()"
>
Change Password
</button>

</div>

</div>


<!-- PROFILE INFORMATION -->

<div class="info-card">

<div class="info-header">

<div>
<h3>Profile Information</h3>
<p>Your account information registered in EasyDoc.</p>
</div>

</div>


<div class="info-body">


<div class="info-row">

<div class="info-label">
Full Name
</div>

<div class="info-value">
<?php echo htmlspecialchars($doctorName); ?>
</div>

</div>


<div class="info-row">

<div class="info-label">
Email Address
</div>

<div class="info-value">
<?php echo htmlspecialchars($doctorEmail); ?>
</div>

</div>


<div class="info-row">

<div class="info-label">
Phone Number
</div>

<div class="info-value">
<?php echo htmlspecialchars($doctorPhone); ?>
</div>

</div>


<div class="info-row">

<div class="info-label">
Specialization
</div>

<div class="info-value">
<?php echo nl2br(htmlspecialchars($doctorSpecialization)); ?>
</div>

</div>


<div class="info-row">

<div class="info-label">
Clinic
</div>

<div class="info-value">
<?php echo htmlspecialchars($doctorClinic); ?>
</div>

</div>


<div class="info-row">

<div class="info-label">
Account Status
</div>

<div class="info-value">
<?php echo htmlspecialchars($accountStatus); ?>
</div>

</div>


<div class="info-row">

<div class="info-label">
Last Login
</div>

<div class="info-value">
<?php echo htmlspecialchars($lastLogin); ?>
</div>

</div>


<div class="info-row">

<div class="info-label">
Account Created
</div>

<div class="info-value">
<?php echo htmlspecialchars($createdDate); ?>
</div>

</div>


</div>
</div>

</div>

</div>

<?php include 'includes/footer.php'; ?>

</div>
</div>


<!-- EDIT PROFILE MODAL -->

<div class="modal-overlay" id="editProfileModal">

<div class="modal">

<div class="modal-head">

<h3>Edit Profile</h3>

<button
type="button"
class="close-btn"
onclick="closeEditProfileModal()"
>
×
</button>

</div>


<p class="modal-intro">
Update your personal information. Your clinic assignment and account status are managed by the clinic administrator.
</p>


<form method="POST" action="doctorprofile.php">

<input
type="hidden"
name="update_profile"
value="1"
>


<div class="form-group">

<label class="form-label">
Full Name
</label>

<input
type="text"
name="full_name"
class="form-input"
value="<?php echo htmlspecialchars($doctor['full_name']??''); ?>"
maxlength="120"
required
>

</div>


<div class="form-group">

<label class="form-label">
Email Address
</label>

<input
type="email"
name="email"
class="form-input"
value="<?php echo htmlspecialchars($doctor['email']??''); ?>"
maxlength="120"
required
>

</div>


<div class="form-group">

<label class="form-label">
Phone Number
</label>

<input
type="text"
name="phone"
class="form-input"
value="<?php echo htmlspecialchars($doctor['phone']??''); ?>"
maxlength="30"
placeholder="Enter phone number"
>

</div>


<div class="form-group">

<label class="form-label">
Specialization
</label>

<textarea
name="specialization"
class="form-textarea"
placeholder="Enter your specialization..."
><?php echo htmlspecialchars($doctor['specialization']??''); ?></textarea>

</div>


<div class="modal-actions">

<button
type="button"
class="action-btn secondary-btn"
onclick="closeEditProfileModal()"
>
Cancel
</button>

<button
type="submit"
class="action-btn primary-btn"
>
Save Changes
</button>

</div>

</form>

</div>

</div>


<!-- CHANGE PASSWORD MODAL -->

<div class="modal-overlay" id="passwordModal">

<div class="modal">

<div class="modal-head">

<h3>Change Password</h3>

<button
type="button"
class="close-btn"
onclick="closePasswordModal()"
>
×
</button>

</div>


<p class="modal-intro">
Enter your current password and choose a new password for your EasyDoc account.
</p>


<form method="POST" action="doctorprofile.php">

<input
type="hidden"
name="change_password"
value="1"
>


<div class="form-group">

<label class="form-label">
Current Password
</label>

<div class="password-wrapper">

<input
type="password"
name="current_password"
id="currentPassword"
class="form-input"
placeholder="Enter current password"
required
>

<button
type="button"
class="password-toggle"
onclick="togglePassword('currentPassword',this)"
aria-label="Show password"
>
◉
</button>

</div>

</div>


<div class="form-group">

<label class="form-label">
New Password
</label>

<div class="password-wrapper">

<input
type="password"
name="new_password"
id="newPassword"
class="form-input"
placeholder="Enter new password"
minlength="8"
required
>

<button
type="button"
class="password-toggle"
onclick="togglePassword('newPassword',this)"
aria-label="Show password"
>
◉
</button>

</div>

<span class="field-help">
Password must contain at least 8 characters.
</span>

</div>


<div class="form-group">

<label class="form-label">
Confirm New Password
</label>

<div class="password-wrapper">

<input
type="password"
name="confirm_password"
id="confirmPassword"
class="form-input"
placeholder="Re-enter new password"
minlength="8"
required
>

<button
type="button"
class="password-toggle"
onclick="togglePassword('confirmPassword',this)"
aria-label="Show password"
>
◉
</button>

</div>

</div>


<div class="security-note">
For security, your current password must be verified before the new password can be saved.
</div>


<div class="modal-actions">

<button
type="button"
class="action-btn secondary-btn"
onclick="closePasswordModal()"
>
Cancel
</button>

<button
type="submit"
class="action-btn primary-btn"
>
Change Password
</button>

</div>

</form>

</div>

</div>


<script>

/* EDIT PROFILE */
function openEditProfileModal(){

    document
        .getElementById('editProfileModal')
        .classList.add('open');

    document.body.style.overflow='hidden';

}


function closeEditProfileModal(){

    document
        .getElementById('editProfileModal')
        .classList.remove('open');

    document.body.style.overflow='';

}


/* PASSWORD */
function openPasswordModal(){

    document
        .getElementById('passwordModal')
        .classList.add('open');

    document.body.style.overflow='hidden';

}


function closePasswordModal(){

    document
        .getElementById('passwordModal')
        .classList.remove('open');

    document.body.style.overflow='';

}


/* PASSWORD TOGGLE */
function togglePassword(inputId,button){

    const input=document.getElementById(inputId);

    if(input.type==='password'){

        input.type='text';

        button.textContent='◉';

    }else{

        input.type='password';

        button.textContent='◉';

    }

}


/* BACKDROP */
document
    .getElementById('editProfileModal')
    .addEventListener('click',function(e){

        if(e.target===this){
            closeEditProfileModal();
        }

    });


document
    .getElementById('passwordModal')
    .addEventListener('click',function(e){

        if(e.target===this){
            closePasswordModal();
        }

    });


/* ESC */
document.addEventListener('keydown',function(e){

    if(e.key!=='Escape')return;

    if(
        document
        .getElementById('editProfileModal')
        .classList.contains('open')
    ){

        closeEditProfileModal();

        return;
    }


    if(
        document
        .getElementById('passwordModal')
        .classList.contains('open')
    ){

        closePasswordModal();

    }

});

</script>

</body>
</html>