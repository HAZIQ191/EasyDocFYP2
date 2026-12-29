<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='clinic'){
    header("Location: ../login.php");
    exit;
}

$db=getDB();

$clinicId=(int)$_SESSION['user_id'];
$clinicName=htmlspecialchars($_SESSION['user_name']??'Clinic');
$clinicInitial=strtoupper(substr($clinicName,0,1));

$currentPage='completed';
$pageHeading='Completed Appointments';


/* GET COMPLETED APPOINTMENTS */
$stmt=$db->prepare("
    SELECT
        a.id,
        a.patient_id,
        a.appointment_date,
        a.appointment_time,
        a.end_time,
        a.duration_minutes,
        a.service,
        a.status,
        a.patient_phone,
        a.notes,
        p.full_name AS patient_name,
        d.full_name AS doctor_name
    FROM appointments a
    JOIN patients p
        ON a.patient_id=p.id
    LEFT JOIN doctors d
        ON a.doctor_id=d.id
    WHERE a.clinic_id=?
    AND a.status='completed'
    ORDER BY
        a.appointment_date DESC,
        a.appointment_time DESC,
        a.id DESC
");

$stmt->execute([$clinicId]);

$appointments=$stmt->fetchAll(PDO::FETCH_ASSOC);


/* GET HEALTH RECORDS */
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
        p.full_name AS patient_name,
        c.name AS clinic_name
    FROM health_records hr
    JOIN patients p
        ON hr.patient_id=p.id
    LEFT JOIN clinics c
        ON hr.clinic_id=c.id
    WHERE hr.clinic_id=?
    ORDER BY hr.created_at DESC
");

$recordStmt->execute([$clinicId]);

$healthRecords=$recordStmt->fetchAll(PDO::FETCH_ASSOC);


/* MAP RECORD BY APPOINTMENT */
$recordsByAppointment=[];

foreach($healthRecords as $record){

    $recordsByAppointment[
        (int)$record['appointment_id']
    ]=$record;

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
Completed Appointments - EasyDoc
</title>

<link
rel="stylesheet"
href="../css/clinicdashboard.css"
>

<style>

.page-header{
    margin-bottom:28px
}

.page-title{
    font-size:36px;
    font-weight:800;
    margin:0 0 8px;
    color:#0f172a
}

.page-subtitle{
    margin:0;
    color:#64748b
}


/* SEARCH */

.filter-card{
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:16px;
    padding:16px 18px;
    margin-bottom:18px;
    box-shadow:0 2px 10px rgba(15,23,42,.05)
}

.toolbar{
    display:flex;
    gap:12px;
    align-items:center
}

.search-box{
    flex:1;
    position:relative
}

.search-box input{
    width:100%;
    box-sizing:border-box;
    padding:13px 15px 13px 42px;
    border:1px solid #dbe5e7;
    border-radius:10px;
    font-size:14px;
    background:#fff
}

.search-box input:focus{
    outline:none;
    border-color:#0a7b6c
}

.search-icon{
    position:absolute;
    left:14px;
    top:50%;
    transform:translateY(-50%);
    color:#64748b
}

.result-count{
    font-size:13px;
    color:#64748b;
    margin:0 0 12px
}


/* TABLE */

.table-card{
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:16px;
    overflow:hidden;
    box-shadow:0 2px 10px rgba(15,23,42,.05)
}

.table-wrap{
    overflow-x:auto
}

.table-card table{
    width:100%;
    min-width:1300px;
    border-collapse:collapse
}

.table-card thead{
    background:#f5faf9
}

.table-card th{
    padding:17px 16px;
    text-align:left;
    font-size:12px;
    color:#00695c;
    font-weight:700;
    text-transform:uppercase;
    white-space:nowrap
}

.table-card td{
    padding:18px 16px;
    border-top:1px solid #eef2f7;
    font-size:13px;
    color:#334155;
    vertical-align:middle
}

.table-card tbody tr:hover{
    background:#fafdfc
}

.patient-name{
    font-weight:700;
    color:#0f172a
}

.doctor-name{
    font-weight:600;
    color:#334155
}

.notes-cell{
    max-width:240px;
    line-height:18px;
    word-break:break-word
}

.read-more{
    border:none;
    background:none;
    color:#0a7b6c;
    font-size:12px;
    font-weight:700;
    padding:4px 0 0;
    cursor:pointer
}


/* STATUS */

.status{
    display:inline-block;
    padding:7px 12px;
    border-radius:999px;
    font-size:10px;
    font-weight:800;
    text-transform:uppercase;
    white-space:nowrap;
    background:#dbeafe;
    color:#1d4ed8
}


/* ACTION */

.action-wrap{
    display:flex;
    align-items:center;
    gap:7px
}

.action-btn{
    border:none;
    border-radius:8px;
    padding:9px 13px;
    font-size:11px;
    font-weight:700;
    cursor:pointer;
    white-space:nowrap;
    transition:.15s ease
}

.view-record-btn{
    background:#eff6ff;
    color:#1d4ed8
}

.view-record-btn:hover{
    background:#dbeafe
}


/* EMPTY */

.empty-state{
    text-align:center;
    padding:70px 20px;
    color:#64748b
}

.no-result{
    display:none;
    text-align:center;
    padding:40px;
    color:#64748b
}


/* MODAL */

.modal-overlay{
    position:fixed;
    inset:0;
    background:rgba(15,23,42,.45);
    display:none;
    align-items:center;
    justify-content:center;
    z-index:9999;
    padding:20px
}

.modal-overlay.open{
    display:flex
}

.modal{
    width:100%;
    max-width:620px;
    max-height:90vh;
    overflow-y:auto;
    background:#fff;
    border-radius:20px;
    padding:26px;
    box-shadow:0 20px 50px rgba(0,0,0,.18)
}

.modal-head{
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:20px
}

.modal-head h3{
    margin:0;
    font-size:22px;
    color:#0f172a
}

.close-btn{
    border:none;
    background:#f1f5f9;
    width:35px;
    height:35px;
    border-radius:50%;
    font-size:18px;
    cursor:pointer;
    color:#334155
}

.close-btn:hover{
    background:#e2e8f0
}


/* RECORD META */

.record-meta{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:12px;
    margin-bottom:21px
}

.meta-box{
    background:#f8fafc;
    border-radius:11px;
    padding:13px
}

.meta-label{
    font-size:10px;
    color:#64748b;
    text-transform:uppercase;
    font-weight:700;
    margin-bottom:6px
}

.meta-value{
    font-size:14px;
    color:#0f172a;
    font-weight:600;
    word-break:break-word
}


/* RECORD DETAILS */

.detail-section{
    margin-bottom:19px
}

.detail-label{
    font-size:11px;
    color:#64748b;
    text-transform:uppercase;
    font-weight:700;
    margin-bottom:7px
}

.detail-value{
    font-size:14px;
    line-height:1.7;
    color:#334155;
    white-space:pre-wrap;
    word-break:break-word
}


/* ATTACHMENT */

.attachment-btn{
    display:inline-flex;
    align-items:center;
    gap:7px;
    border:none;
    background:#0a7b6c;
    color:#fff;
    border-radius:9px;
    padding:10px 14px;
    font-size:12px;
    font-weight:700;
    cursor:pointer
}

.attachment-btn:hover{
    background:#08685d
}


/* ATTACHMENT MODAL */

.attachment-modal{
    max-width:900px;
    height:85vh;
    display:flex;
    flex-direction:column
}

.attachment-modal iframe{
    width:100%;
    height:100%;
    border:none;
    border-radius:12px;
    background:#f8fafc
}


/* NOTE MODAL */

.note-modal{
    max-width:520px
}


/* RESPONSIVE */

@media(max-width:700px){

    .toolbar{
        flex-direction:column
    }

    .search-box{
        width:100%
    }

    .record-meta{
        grid-template-columns:1fr
    }

    .modal{
        padding:20px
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


<!-- SEARCH -->

<div class="filter-card">

<div class="toolbar">

<div class="search-box">

<span class="search-icon">

<svg
width="18"
height="18"
viewBox="0 0 24 24"
fill="none"
stroke="currentColor"
stroke-width="2"
>

<circle
cx="11"
cy="11"
r="7"
></circle>

<path
d="m20 20-3.5-3.5"
></path>

</svg>

</span>


<input
type="text"
id="appointmentSearch"
placeholder="Search patient, phone, service or doctor..."
>

</div>

</div>

</div>


<div
class="result-count"
id="resultCount"
></div>


<!-- TABLE -->

<div class="table-card">

<div class="table-wrap">

<table id="appointmentTable">

<thead>

<tr>

<th>PATIENT</th>
<th>SERVICE</th>
<th>DOCTOR</th>
<th>DATE</th>
<th>START</th>
<th>END</th>
<th>DURATION</th>
<th>PHONE</th>
<th>NOTES</th>
<th>STATUS</th>
<th>ACTION</th>

</tr>

</thead>


<tbody>

<?php if(count($appointments)>0): ?>

<?php foreach($appointments as $a): ?>

<?php

$searchText=strtolower(
    ($a['patient_name']??'').' '.
    ($a['patient_phone']??'').' '.
    ($a['service']??'').' '.
    ($a['doctor_name']??'')
);

$record=
    $recordsByAppointment[
        (int)$a['id']
    ]??null;

?>

<tr
class="appointment-row"
data-search="<?php echo htmlspecialchars($searchText); ?>"
>


<!-- PATIENT -->

<td>

<div class="patient-name">

<?php
echo htmlspecialchars(
    $a['patient_name']
);
?>

</div>

</td>


<!-- SERVICE -->

<td>

<?php
echo htmlspecialchars(
    $a['service']??'-'
);
?>

</td>


<!-- DOCTOR -->

<td>

<div class="doctor-name">

<?php
echo htmlspecialchars(
    $a['doctor_name']??'Not assigned'
);
?>

</div>

</td>


<!-- DATE -->

<td>

<?php
echo htmlspecialchars(
    $a['appointment_date']
);
?>

</td>


<!-- START -->

<td>

<?php

echo !empty($a['appointment_time'])
    ?htmlspecialchars(
        date(
            'g:i A',
            strtotime(
                $a['appointment_time']
            )
        )
    )
    :'-';

?>

</td>


<!-- END -->

<td>

<?php

echo !empty($a['end_time'])
    ?htmlspecialchars(
        date(
            'g:i A',
            strtotime(
                $a['end_time']
            )
        )
    )
    :'-';

?>

</td>


<!-- DURATION -->

<td>

<?php
echo (int)$a['duration_minutes'];
?>
min

</td>


<!-- PHONE -->

<td>

<?php
echo htmlspecialchars(
    $a['patient_phone']??'-'
);
?>

</td>


<!-- NOTES -->

<td>

<?php if(!empty($a['notes'])): ?>

<div class="notes-cell">

<?php

echo htmlspecialchars(
    mb_strimwidth(
        $a['notes'],
        0,
        90,
        '...'
    )
);

?>

</div>


<?php if(mb_strlen($a['notes'])>90): ?>

<button
type="button"
class="read-more"
onclick='openNoteModal(<?php echo json_encode($a["notes"],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>)'
>

Read more

</button>

<?php endif; ?>


<?php else: ?>

<span style="color:#94a3b8">

No notes

</span>

<?php endif; ?>

</td>


<!-- STATUS -->

<td>

<span class="status">

COMPLETED

</span>

</td>


<!-- ACTION -->

<td>

<div class="action-wrap">

<?php if($record): ?>

<button
type="button"
class="action-btn view-record-btn"
onclick="openRecordModal(<?php echo (int)$a['id']; ?>)"
>

View Record

</button>

<?php else: ?>

<span
style="
color:#94a3b8;
font-size:12px;
font-weight:600;
"
>
No record
</span>

<?php endif; ?>

</div>

</td>


</tr>

<?php endforeach; ?>


<?php else: ?>

<tr>

<td colspan="11">

<div class="empty-state">

No completed appointments found.

</div>

</td>

</tr>

<?php endif; ?>

</tbody>

</table>


<div
class="no-result"
id="noResult"
>
No matching completed appointments found.
</div>


</div>

</div>


</div>


<?php include 'includes/footer.php'; ?>

</div>

</div>


<!-- HEALTH RECORD MODAL -->

<div
class="modal-overlay"
id="recordModal"
>

<div class="modal">


<div class="modal-head">

<h3>
Health Record
</h3>


<button
type="button"
class="close-btn"
onclick="closeRecordModal()"
>
×
</button>

</div>


<div class="record-meta">


<div class="meta-box">

<div class="meta-label">
Patient
</div>

<div
class="meta-value"
id="recordPatient"
>
-
</div>

</div>


<div class="meta-box">

<div class="meta-label">
Date
</div>

<div
class="meta-value"
id="recordDate"
>
-
</div>

</div>


<div class="meta-box">

<div class="meta-label">
Treatment
</div>

<div
class="meta-value"
id="recordTreatment"
>
-
</div>

</div>


<div class="meta-box">

<div class="meta-label">
Clinic
</div>

<div
class="meta-value"
id="recordClinic"
>
-
</div>

</div>


</div>


<div class="detail-section">

<div class="detail-label">
Diagnosis
</div>

<div
class="detail-value"
id="recordDiagnosis"
>
-
</div>

</div>


<div class="detail-section">

<div class="detail-label">
Prescription
</div>

<div
class="detail-value"
id="recordPrescription"
>
-
</div>

</div>


<div class="detail-section">

<div class="detail-label">
Notes
</div>

<div
class="detail-value"
id="recordNotes"
>
-
</div>

</div>


<div
class="detail-section"
id="recordAttachmentSection"
style="display:none"
>

<div class="detail-label">
Attachment
</div>


<button
type="button"
class="attachment-btn"
onclick="openAttachmentModal()"
>

View Attachment

</button>

</div>


</div>

</div>


<!-- ATTACHMENT MODAL -->

<div
class="modal-overlay"
id="attachmentModal"
>

<div class="modal attachment-modal">


<div class="modal-head">

<h3>
Attachment
</h3>


<button
type="button"
class="close-btn"
onclick="closeAttachmentModal()"
>
×
</button>

</div>


<iframe
id="attachmentFrame"
src=""
>
</iframe>


</div>

</div>


<!-- NOTE MODAL -->

<div
class="modal-overlay"
id="noteModal"
>

<div class="modal note-modal">


<div class="modal-head">

<h3>
Appointment Note
</h3>


<button
type="button"
class="close-btn"
onclick="closeNoteModal()"
>
×
</button>

</div>


<div
class="detail-value"
id="noteText"
></div>


</div>

</div>


<script>

const APPOINTMENTS=<?php
echo json_encode(
    $appointments,
    JSON_HEX_TAG|
    JSON_HEX_AMP|
    JSON_HEX_APOS|
    JSON_HEX_QUOT
);
?>;


const HEALTH_RECORDS=<?php
echo json_encode(
    $recordsByAppointment,
    JSON_HEX_TAG|
    JSON_HEX_AMP|
    JSON_HEX_APOS|
    JSON_HEX_QUOT
);
?>;


const searchInput=
    document.getElementById(
        'appointmentSearch'
    );

const rows=[
    ...document.querySelectorAll(
        '.appointment-row'
    )
];

const resultCount=
    document.getElementById(
        'resultCount'
    );

const noResult=
    document.getElementById(
        'noResult'
    );


let currentAttachment='';


/* SEARCH */

function filterAppointments(){

    const search=
        searchInput.value
        .trim()
        .toLowerCase();

    let visible=0;


    rows.forEach(row=>{

        const matches=
            !search||
            row.dataset.search.includes(
                search
            );


        if(matches){

            row.style.display='';
            visible++;

        }else{

            row.style.display='none';

        }

    });


    resultCount.textContent=
        visible===1
        ?'1 completed appointment found'
        :visible+
         ' completed appointments found';


    noResult.style.display=
        rows.length>0&&visible===0
        ?'block'
        :'none';

}


/* HEALTH RECORD */

function openRecordModal(id){

    const record=
        HEALTH_RECORDS[id];


    if(!record){
        return;
    }


    document.getElementById(
        'recordPatient'
    ).textContent=
        record.patient_name||
        'Patient';


    document.getElementById(
        'recordDate'
    ).textContent=
        formatDate(
            record.created_at
        );


    document.getElementById(
        'recordTreatment'
    ).textContent=
        record.treatment||
        'No treatment recorded.';


    document.getElementById(
        'recordClinic'
    ).textContent=
        record.clinic_name||
        'Clinic';


    document.getElementById(
        'recordDiagnosis'
    ).textContent=
        record.diagnosis||
        'No diagnosis recorded.';


    document.getElementById(
        'recordPrescription'
    ).textContent=
        record.prescription||
        'No prescription recorded.';


    document.getElementById(
        'recordNotes'
    ).textContent=
        record.notes||
        'No notes.';


    const attachmentSection=
        document.getElementById(
            'recordAttachmentSection'
        );


    if(record.attachment){

        currentAttachment=
            record.attachment;

        attachmentSection.style.display=
            'block';

    }else{

        currentAttachment='';

        attachmentSection.style.display=
            'none';

    }


    document.getElementById(
        'recordModal'
    ).classList.add('open');


    document.body.style.overflow=
        'hidden';

}


/* CLOSE RECORD */

function closeRecordModal(){

    document.getElementById(
        'recordModal'
    ).classList.remove('open');

    document.body.style.overflow='';

}


/* ATTACHMENT */

function openAttachmentModal(){

    if(!currentAttachment){
        return;
    }


    document.getElementById(
        'attachmentFrame'
    ).src=
        '../uploads/healthrecords/'+
        encodeURIComponent(
            currentAttachment
        );


    document.getElementById(
        'attachmentModal'
    ).classList.add('open');


    document.body.style.overflow=
        'hidden';

}


function closeAttachmentModal(){

    document.getElementById(
        'attachmentModal'
    ).classList.remove('open');


    document.getElementById(
        'attachmentFrame'
    ).src='';


    document.body.style.overflow='';

}


/* NOTE */

function openNoteModal(note){

    document.getElementById(
        'noteText'
    ).textContent=
        note;


    document.getElementById(
        'noteModal'
    ).classList.add('open');


    document.body.style.overflow=
        'hidden';

}


function closeNoteModal(){

    document.getElementById(
        'noteModal'
    ).classList.remove('open');


    document.body.style.overflow='';

}


/* DATE */

function formatDate(value){

    if(!value){
        return'-';
    }


    const d=
        new Date(
            value.replace(' ','T')
        );


    if(isNaN(d.getTime())){
        return value;
    }


    return d.toLocaleDateString(
        'en-MY',
        {
            day:'2-digit',
            month:'short',
            year:'numeric'
        }
    );

}


/* SEARCH EVENT */

searchInput.addEventListener(
    'input',
    filterAppointments
);


/* BACKDROP */

document
    .getElementById('recordModal')
    .addEventListener(
        'click',
        function(e){

            if(e.target===this){
                closeRecordModal();
            }

        }
    );


document
    .getElementById('attachmentModal')
    .addEventListener(
        'click',
        function(e){

            if(e.target===this){
                closeAttachmentModal();
            }

        }
    );


document
    .getElementById('noteModal')
    .addEventListener(
        'click',
        function(e){

            if(e.target===this){
                closeNoteModal();
            }

        }
    );


/* ESC */

document.addEventListener(
    'keydown',
    function(e){

        if(e.key==='Escape'){

            closeRecordModal();
            closeAttachmentModal();
            closeNoteModal();

        }

    }
);


/* INITIAL FILTER */

filterAppointments();

</script>

</body>
</html>