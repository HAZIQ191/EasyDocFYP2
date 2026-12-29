<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='doctor'){
    header("Location: ../login.php");
    exit;
}

$db=getDB();
$doctorId=(int)$_SESSION['user_id'];
$currentPage='myleave';
$pageHeading='My Leave';
$message='';
$messageType='';

$doctorStmt=$db->prepare("
    SELECT id,clinic_id,full_name
    FROM doctors
    WHERE id=? AND is_active=1
    LIMIT 1
");
$doctorStmt->execute([$doctorId]);
$doctor=$doctorStmt->fetch(PDO::FETCH_ASSOC);

if(!$doctor){
    session_destroy();
    header("Location: ../login.php");
    exit;
}

$clinicId=(int)$doctor['clinic_id'];
$doctorName=$doctor['full_name'];

$uploadDir=__DIR__.'/../uploads/doctor_leave/';
$uploadUrl='../uploads/doctor_leave/';

if(!is_dir($uploadDir)){
    @mkdir($uploadDir,0777,true);
}

/* =========================
   ADD LEAVE
========================= */

if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['add_leave'])){

    $leaveDate=trim($_POST['leave_date']??'');
    $leaveType=trim($_POST['leave_type']??'');
    $reason=trim($_POST['reason']??'');
    $attachmentName=null;

    $allowedTypes=[
        'MC',
        'Leave',
        'Emergency Leave',
        'Annual Leave',
        'Unpaid Leave',
        'Maternity Leave',
        'Paternity Leave',
        'Other'
    ];

    if(!$leaveDate||!in_array($leaveType,$allowedTypes,true)){

        $message='Please complete all required information.';
        $messageType='error';

    }else{

        try{

            $dateObj=DateTime::createFromFormat('Y-m-d',$leaveDate);

            if(!$dateObj||$dateObj->format('Y-m-d')!==$leaveDate){
                throw new Exception('Invalid leave date.');
            }

            $duplicate=$db->prepare("
                SELECT id
                FROM doctor_leaves
                WHERE doctor_id=?
                AND clinic_id=?
                AND leave_date=?
                LIMIT 1
            ");
            $duplicate->execute([
                $doctorId,
                $clinicId,
                $leaveDate
            ]);

            if($duplicate->fetchColumn()){
                throw new Exception(
                    'You already have leave on the selected date.'
                );
            }

            /* ATTACHMENT */

            if(
                isset($_FILES['attachment'])&&
                $_FILES['attachment']['error']!==UPLOAD_ERR_NO_FILE
            ){

                if($_FILES['attachment']['error']!==UPLOAD_ERR_OK){
                    throw new Exception(
                        'Unable to upload the attachment.'
                    );
                }

                if($_FILES['attachment']['size']>5*1024*1024){
                    throw new Exception(
                        'Attachment must be 5MB or smaller.'
                    );
                }

                $allowedExtensions=[
                    'pdf',
                    'jpg',
                    'jpeg',
                    'png',
                    'webp'
                ];

                $originalName=$_FILES['attachment']['name'];
                $extension=strtolower(
                    pathinfo(
                        $originalName,
                        PATHINFO_EXTENSION
                    )
                );

                if(!in_array($extension,$allowedExtensions,true)){
                    throw new Exception(
                        'Only PDF, JPG, JPEG, PNG or WEBP files are allowed.'
                    );
                }

                $attachmentName=
                    'leave_'.$doctorId.'_'.
                    time().'_'.
                    bin2hex(random_bytes(4)).
                    '.'.$extension;

                $targetFile=$uploadDir.$attachmentName;

                if(!move_uploaded_file(
                    $_FILES['attachment']['tmp_name'],
                    $targetFile
                )){
                    throw new Exception(
                        'Unable to save the attachment.'
                    );
                }
            }

            $insert=$db->prepare("
                INSERT INTO doctor_leaves(
                    doctor_id,
                    clinic_id,
                    leave_date,
                    leave_type,
                    reason,
                    attachment
                )
                VALUES(?,?,?,?,?,?)
            ");

            $insert->execute([
                $doctorId,
                $clinicId,
                $leaveDate,
                $leaveType,
                $reason,
                $attachmentName
            ]);

            header("Location: doctormyleave.php?success=added");
            exit;

        }catch(Throwable $e){

            if($attachmentName&&file_exists($uploadDir.$attachmentName)){
                @unlink($uploadDir.$attachmentName);
            }

            error_log(
                'doctor my leave error: '.$e->getMessage()
            );

            $message=$e->getMessage();
            $messageType='error';
        }
    }
}

/* =========================
   DELETE LEAVE
========================= */

if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['delete_leave'])){

    $leaveId=(int)($_POST['leave_id']??0);

    if($leaveId>0){

        try{

            $fileStmt=$db->prepare("
                SELECT attachment
                FROM doctor_leaves
                WHERE id=?
                AND doctor_id=?
                AND clinic_id=?
                LIMIT 1
            ");
            $fileStmt->execute([
                $leaveId,
                $doctorId,
                $clinicId
            ]);

            $fileName=$fileStmt->fetchColumn();

            $delete=$db->prepare("
                DELETE FROM doctor_leaves
                WHERE id=?
                AND doctor_id=?
                AND clinic_id=?
            ");
            $delete->execute([
                $leaveId,
                $doctorId,
                $clinicId
            ]);

            if(
                $fileName&&
                file_exists($uploadDir.$fileName)
            ){
                @unlink($uploadDir.$fileName);
            }

            header("Location: doctormyleave.php?success=deleted");
            exit;

        }catch(Throwable $e){

            error_log(
                'delete doctor my leave error: '.$e->getMessage()
            );

            $message='Unable to delete the leave record.';
            $messageType='error';
        }
    }
}

/* =========================
   SUCCESS MESSAGE
========================= */

if(isset($_GET['success'])){

    if($_GET['success']==='added'){
        $message='Leave added successfully.';
        $messageType='success';
    }

    if($_GET['success']==='deleted'){
        $message='Leave deleted successfully.';
        $messageType='success';
    }
}

/* =========================
   GET MY LEAVES
========================= */

$leaveStmt=$db->prepare("
    SELECT
        id,
        leave_date,
        leave_type,
        reason,
        attachment,
        created_at
    FROM doctor_leaves
    WHERE doctor_id=?
    AND clinic_id=?
    ORDER BY leave_date DESC,id DESC
");
$leaveStmt->execute([
    $doctorId,
    $clinicId
]);
$leaves=$leaveStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Leave - EasyDoc</title>
<link rel="stylesheet" href="../css/clinicdashboard.css">

<style>
.leave-page{max-width:1400px;margin:0 auto}
.alert{padding:13px 16px;border-radius:10px;font-size:13px;margin-bottom:18px}
.alert-success{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
.alert-error{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
.table-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 2px 10px rgba(15,23,42,.05);overflow:hidden}
.table-head{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:18px 20px;border-bottom:1px solid #eef2f4}
.table-title-wrap h2{margin:0;color:#17332f;font-size:18px;font-weight:800}
.table-title-wrap p{margin:4px 0 0;color:#64748b;font-size:12px}
.table-tools{display:flex;align-items:center;gap:10px}
.search-box{width:225px;padding:10px 12px;border:1px solid #dbe5e7;border-radius:10px;font-size:12px;color:#334155}
.filter-select{padding:10px 12px;border:1px solid #dbe5e7;border-radius:10px;background:#fff;color:#334155;font-size:12px}
.search-box:focus,.filter-select:focus{outline:none;border-color:#0a7b6c}
.add-btn{border:0;border-radius:10px;padding:10px 16px;background:#0a8b7b;color:#fff;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;min-width:105px;height:40px}
.add-btn:hover{background:#087568}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:900px}
thead{background:#f8fafc}
th{padding:13px 18px;text-align:left;border-bottom:1px solid #e2e8f0;color:#64748b;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.3px}
td{padding:15px 18px;border-bottom:1px solid #eef2f4;color:#1e293b;font-size:13px;vertical-align:middle}
tbody tr:last-child td{border-bottom:0}
tbody tr:hover{background:#fbfdfd}
.date-main{font-weight:700;color:#334155}
.date-day{margin-top:3px;color:#94a3b8;font-size:11px}
.type-badge{display:inline-flex;padding:6px 10px;border-radius:8px;font-size:10px;font-weight:800;white-space:nowrap}
.type-badge.mc{background:#eff6ff;color:#2563eb}
.type-badge.leave{background:#f1f5f9;color:#475569}
.type-badge.annual{background:#ecfdf5;color:#047857}
.type-badge.emergency{background:#fff7ed;color:#c2410c}
.type-badge.unpaid{background:#fef2f2;color:#b91c1c}
.type-badge.maternity{background:#fdf2f8;color:#be185d}
.type-badge.paternity{background:#f0f9ff;color:#0369a1}
.type-badge.other{background:#f8fafc;color:#475569}
.reason-cell{max-width:280px;color:#64748b}
.no-reason{font-style:italic;color:#94a3b8}
.attachment-btn{display:inline-flex;align-items:center;padding:6px 10px;border:1px solid #dbe5e7;border-radius:8px;background:#f8fafc;color:#0a7b6c;text-decoration:none;font-size:10px;font-weight:700;white-space:nowrap}
.attachment-btn:hover{background:#eefaf8}
.no-attachment{color:#94a3b8;font-size:11px}
.delete-btn{border:1px solid #fecaca;border-radius:8px;padding:7px 11px;background:#fff5f5;color:#dc2626;font-size:11px;font-weight:700;cursor:pointer}
.delete-btn:hover{background:#fee2e2;border-color:#fca5a5;color:#b91c1c}
.table-footer{display:flex;align-items:center;justify-content:space-between;padding:12px 20px;border-top:1px solid #eef2f4;color:#64748b;font-size:11px}
.empty-state{padding:55px 20px;text-align:center;color:#94a3b8}
.empty-icon{width:42px;height:42px;margin:0 auto 10px;display:flex;align-items:center;justify-content:center;border-radius:12px;background:#f1f5f9;color:#0a8b7b;font-size:20px}
.leave-modal{display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center}
.leave-modal.show{display:flex}
.leave-modal-overlay{position:absolute;inset:0;background:rgba(15,23,42,.42);backdrop-filter:blur(2px)}
.leave-modal-box{position:relative;width:min(480px,calc(100% - 30px));background:#fff;border-radius:18px;box-shadow:0 24px 70px rgba(15,23,42,.22);overflow:hidden;z-index:1}
.modal-header{display:flex;align-items:flex-start;justify-content:space-between;padding:20px;border-bottom:1px solid #eef2f4}
.modal-title{margin:0;color:#172033;font-size:18px;font-weight:800}
.modal-subtitle{margin:4px 0 0;color:#94a3b8;font-size:11px}
.modal-close{width:34px;height:34px;border:0;border-radius:9px;background:#f6f8fa;color:#64748b;font-size:20px;line-height:1;cursor:pointer}
.modal-close:hover{background:#eef2f4;color:#334155}
.modal-body{padding:18px 20px 5px}
.form-group{margin-bottom:15px}
.form-label{display:block;margin-bottom:7px;color:#172033;font-size:12px;font-weight:700}
.form-label span{color:#ef4444}
.form-input,.form-select{width:100%;box-sizing:border-box;padding:11px 13px;border:1px solid #d9e2e6;border-radius:10px;background:#fff;color:#334155;font-size:13px;font-family:inherit}
.form-input:focus,.form-select:focus{outline:none;border-color:#0a8b7b;box-shadow:0 0 0 3px rgba(10,139,123,.09)}
.form-input[readonly]{background:#f8fafc;color:#64748b}
.reason-input{min-height:80px;resize:vertical}
.file-input{padding:9px 11px}
.modal-help{margin-top:6px;color:#94a3b8;font-size:10px}
.modal-footer{display:flex;justify-content:flex-end;gap:9px;padding:15px 20px;border-top:1px solid #eef2f4}
.cancel-btn{border:1px solid #dbe3e7;border-radius:9px;padding:10px 16px;background:#fff;color:#64748b;font-size:12px;font-weight:700;cursor:pointer}
.cancel-btn:hover{background:#f8fafc}
.modal-submit{border:0;border-radius:9px;padding:10px 17px;background:#0a8b7b;color:#fff;font-size:12px;font-weight:700;cursor:pointer}
.modal-submit:hover{background:#087568}

@media(max-width:850px){
    .table-head{align-items:flex-start;flex-direction:column}
    .table-tools{width:100%}
    .search-box{flex:1;width:auto}
}

@media(max-width:600px){
    .table-tools{display:grid;grid-template-columns:1fr 1fr}
    .search-box{grid-column:1/-1;width:100%;box-sizing:border-box}
    .filter-select,.add-btn{width:100%;box-sizing:border-box}
    .modal-footer{padding:13px 17px}
    .modal-body{padding:16px 17px 3px}
}
</style>
</head>

<body>

<div class="layout">

<?php include 'includes/sidebar.php'; ?>

<div class="main-content">

<?php include 'includes/header.php'; ?>

<div class="page-content">

<div class="leave-page">

<?php if($message): ?>

<div class="alert <?php echo $messageType==='success'?'alert-success':'alert-error'; ?>">
<?php echo htmlspecialchars($message); ?>
</div>

<?php endif; ?>

<div class="table-card">

<div class="table-head">

<div class="table-title-wrap">
<h2>My Leave Records</h2>
<p>Manage your MC and leave records</p>
</div>

<div class="table-tools">

<input
type="text"
id="leaveSearch"
class="search-box"
placeholder="Search leave or reason..."
>

<select
id="leaveFilter"
class="filter-select"
>

<option value="all">All Types</option>
<option value="mc">MC</option>
<option value="leave">General Leave</option>
<option value="annual leave">Annual Leave</option>
<option value="emergency leave">Emergency Leave</option>
<option value="unpaid leave">Unpaid Leave</option>
<option value="maternity leave">Maternity Leave</option>
<option value="paternity leave">Paternity Leave</option>
<option value="other">Other</option>

</select>

<button
type="button"
class="add-btn"
id="openLeaveModal"
>
+ Add Leave
</button>

</div>

</div>

<div class="table-wrap">

<table id="leaveTable">

<thead>

<tr>
<th>Date</th>
<th>Type</th>
<th>Reason</th>
<th>Attachment</th>
<th>Added On</th>
<th>Action</th>
</tr>

</thead>

<tbody>

<?php if(count($leaves)>0): ?>

<?php foreach($leaves as $leave): ?>

<?php
$typeClass=strtolower($leave['leave_type']);
$typeClass=str_replace(' ','-',$typeClass);
?>

<tr
data-search="<?php echo htmlspecialchars(strtolower(($leave['leave_type']??'').' '.($leave['reason']??''))); ?>"
data-type="<?php echo htmlspecialchars(strtolower($leave['leave_type'])); ?>"
>

<td>

<div class="date-main">

<?php
echo htmlspecialchars(
    date(
        'd M Y',
        strtotime($leave['leave_date'])
    )
);
?>

</div>

<div class="date-day">

<?php
echo htmlspecialchars(
    date(
        'l',
        strtotime($leave['leave_date'])
    )
);
?>

</div>

</td>

<td>

<span class="type-badge <?php echo htmlspecialchars($typeClass); ?>">

<?php
echo htmlspecialchars(
    $leave['leave_type']==='Leave'
    ?'GENERAL LEAVE'
    :strtoupper($leave['leave_type'])
);
?>

</span>

</td>

<td class="reason-cell">

<?php if(!empty($leave['reason'])): ?>

<?php echo htmlspecialchars($leave['reason']); ?>

<?php else: ?>

<span class="no-reason">
No reason provided
</span>

<?php endif; ?>

</td>

<td>

<?php if(!empty($leave['attachment'])): ?>

<a
href="<?php echo $uploadUrl.rawurlencode($leave['attachment']); ?>"
target="_blank"
class="attachment-btn"
>
View Attachment
</a>

<?php else: ?>

<span class="no-attachment">
No attachment
</span>

<?php endif; ?>

</td>

<td>

<?php
echo htmlspecialchars(
    date(
        'd M Y',
        strtotime($leave['created_at'])
    )
);
?>

<div class="date-day">

<?php
echo htmlspecialchars(
    date(
        'h:i A',
        strtotime($leave['created_at'])
    )
);
?>

</div>

</td>

<td>

<form
method="POST"
onsubmit="return confirm('Delete this leave record?');"
>

<input
type="hidden"
name="delete_leave"
value="1"
>

<input
type="hidden"
name="leave_id"
value="<?php echo (int)$leave['id']; ?>"
>

<button
type="submit"
class="delete-btn"
>
Delete
</button>

</form>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="6">

<div class="empty-state">

<div class="empty-icon">
✓
</div>

No leave records found.

</div>

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>

<div class="table-footer">

<span id="recordCount">
Showing <?php echo count($leaves); ?>
record<?php echo count($leaves)!==1?'s':''; ?>
</span>

<span>
<?php echo htmlspecialchars($doctorName); ?>
</span>

</div>

</div>

</div>

</div>

<?php include 'includes/footer.php'; ?>

</div>

</div>


<!-- ADD LEAVE MODAL -->

<div
class="leave-modal"
id="leaveModal"
aria-hidden="true"
>

<div
class="leave-modal-overlay"
id="leaveModalOverlay"
></div>

<div
class="leave-modal-box"
role="dialog"
aria-modal="true"
>

<div class="modal-header">

<div>

<h2 class="modal-title">
Add Doctor Leave
</h2>

<p class="modal-subtitle">
Record your MC or leave.
</p>

</div>

<button
type="button"
class="modal-close"
id="closeLeaveModal"
>
×
</button>

</div>

<form
method="POST"
enctype="multipart/form-data"
>

<input
type="hidden"
name="add_leave"
value="1"
>

<div class="modal-body">

<div class="form-group">

<label class="form-label">
Doctor
</label>

<input
type="text"
class="form-input"
value="<?php echo htmlspecialchars($doctorName); ?>"
readonly
>

</div>

<div class="form-group">

<label class="form-label">
Leave Type <span>*</span>
</label>

<select
name="leave_type"
class="form-select"
required
>

<option value="">
Select Type
</option>

<option value="MC">
Medical Certificate (MC)
</option>

<option value="Leave">
General Leave
</option>

<option value="Annual Leave">
Annual Leave
</option>

<option value="Emergency Leave">
Emergency Leave
</option>

<option value="Unpaid Leave">
Unpaid Leave
</option>

<option value="Maternity Leave">
Maternity Leave
</option>

<option value="Paternity Leave">
Paternity Leave
</option>

<option value="Other">
Other
</option>

</select>

</div>

<div class="form-group">

<label class="form-label">
Date <span>*</span>
</label>

<input
type="date"
name="leave_date"
class="form-input"
min="<?php echo date('Y-m-d'); ?>"
required
>

</div>

<div class="form-group">

<label class="form-label">
Reason
</label>

<textarea
name="reason"
class="form-input reason-input"
placeholder="e.g. Fever, personal leave..."
maxlength="255"
></textarea>

<div class="modal-help">
Optional. Add a short reason for your leave.
</div>

</div>

<div class="form-group">

<label class="form-label">
Attachment
</label>

<input
type="file"
name="attachment"
class="form-input file-input"
accept=".pdf,.jpg,.jpeg,.png,.webp"
>

<div class="modal-help">
Optional. Upload your MC or supporting document. Maximum 5MB.
</div>

</div>

</div>

<div class="modal-footer">

<button
type="button"
class="cancel-btn"
id="cancelLeaveModal"
>
Cancel
</button>

<button
type="submit"
class="modal-submit"
>
Add Leave
</button>

</div>

</form>

</div>

</div>


<script>

const leaveModal=document.getElementById('leaveModal');
const openLeaveModal=document.getElementById('openLeaveModal');
const closeLeaveModal=document.getElementById('closeLeaveModal');
const cancelLeaveModal=document.getElementById('cancelLeaveModal');
const leaveModalOverlay=document.getElementById('leaveModalOverlay');

function showLeaveModal(){
    leaveModal.classList.add('show');
    leaveModal.setAttribute('aria-hidden','false');
    document.body.style.overflow='hidden';
}

function hideLeaveModal(){
    leaveModal.classList.remove('show');
    leaveModal.setAttribute('aria-hidden','true');
    document.body.style.overflow='';
}

openLeaveModal.addEventListener('click',showLeaveModal);
closeLeaveModal.addEventListener('click',hideLeaveModal);
cancelLeaveModal.addEventListener('click',hideLeaveModal);
leaveModalOverlay.addEventListener('click',hideLeaveModal);

document.addEventListener('keydown',function(e){
    if(e.key==='Escape'&&leaveModal.classList.contains('show')){
        hideLeaveModal();
    }
});


/* SEARCH + FILTER */

const searchInput=document.getElementById('leaveSearch');
const filterInput=document.getElementById('leaveFilter');
const rows=document.querySelectorAll('#leaveTable tbody tr[data-search]');
const recordCount=document.getElementById('recordCount');

function filterLeaves(){

    const search=
        searchInput.value
        .toLowerCase()
        .trim();

    const filter=
        filterInput.value
        .toLowerCase();

    let visible=0;

    rows.forEach(function(row){

        const text=
            row.dataset.search||'';

        const type=
            row.dataset.type||'';

        const matchesSearch=
            text.includes(search);

        const matchesType=
            filter==='all'||
            type===filter;

        if(matchesSearch&&matchesType){

            row.style.display='';
            visible++;

        }else{

            row.style.display='none';

        }

    });

    recordCount.textContent=
        'Showing '+
        visible+
        ' record'+
        (visible!==1?'s':'');
}

searchInput.addEventListener(
    'input',
    filterLeaves
);

filterInput.addEventListener(
    'change',
    filterLeaves
);

</script>

</body>
</html>