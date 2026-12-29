<?php

require_once __DIR__ . '/../config/db.php';

startSecureSession();

if (
    !isset($_SESSION['logged_in']) ||
    $_SESSION['role'] !== 'clinic'
) {
    header("Location: ../login.php");
    exit;
}

$db = getDB();

$clinicName = htmlspecialchars(
    $_SESSION['user_name'] ?? 'Clinic'
);

$clinicInitial = strtoupper(
    substr($clinicName, 0, 1)
);

$currentPage = 'doctors';
$pageHeading = 'Doctors';

$message = '';
$messageType = '';

/*
|--------------------------------------------------------------------------
| ADD DOCTOR
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $specializations = $_POST['specialization'] ?? [];

    if (!is_array($specializations)) {
        $specializations = [];
    }

    $specializations = array_filter(
        array_map('trim', $specializations)
    );

    /*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */

    if (
        $fullName === '' ||
        $email === '' ||
        $phone === '' ||
        $password === '' ||
        $confirmPassword === '' ||
        empty($specializations)
    ) {

        $message = 'Please fill in all required fields.';
        $messageType = 'error';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = 'Please enter a valid email address.';
        $messageType = 'error';

    } elseif (strlen($password) < 8) {

        $message = 'Password must be at least 8 characters.';
        $messageType = 'error';

    } elseif ($password !== $confirmPassword) {

        $message = 'Passwords do not match.';
        $messageType = 'error';

    } else {

        try {

            /*
            |--------------------------------------------------------------------------
            | CHECK EXISTING EMAIL
            |--------------------------------------------------------------------------
            */

            $check = $db->prepare("
                SELECT id
                FROM doctors
                WHERE email = ?
                LIMIT 1
            ");

            $check->execute([
                $email
            ]);

            if ($check->fetch()) {

                $message = 'Doctor email already exists.';
                $messageType = 'error';

            } else {

                /*
                |--------------------------------------------------------------------------
                | SAVE MULTIPLE SPECIALIZATIONS
                |--------------------------------------------------------------------------
                */

                $specializationText =
                    implode(', ', $specializations);

                /*
                |--------------------------------------------------------------------------
                | HASH PASSWORD
                |--------------------------------------------------------------------------
                */

                $passwordHash =
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                /*
                |--------------------------------------------------------------------------
                | CREATE ACTIVE DOCTOR ACCOUNT
                |--------------------------------------------------------------------------
                */

                $stmt = $db->prepare("
                    INSERT INTO doctors (
                        clinic_id,
                        full_name,
                        email,
                        phone,
                        specialization,
                        password_hash,
                        is_active
                    )
                    VALUES (
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        1
                    )
                ");

                $stmt->execute([
                    $_SESSION['user_id'],
                    $fullName,
                    $email,
                    $phone,
                    $specializationText,
                    $passwordHash
                ]);

                $message =
                    'Doctor account created successfully.';

                $messageType = 'success';
            }

        } catch (Exception $e) {

            error_log(
                'clinicadddoctor error: ' .
                $e->getMessage()
            );

            $message =
                'Server error. Please try again.';

            $messageType = 'error';
        }
    }
}


/*
|--------------------------------------------------------------------------
| LOAD DOCTORS
|--------------------------------------------------------------------------
*/

$doctorStmt = $db->prepare("
    SELECT
        id,
        full_name,
        email,
        phone,
        specialization,
        is_active,
        created_at
    FROM doctors
    WHERE clinic_id = ?
    ORDER BY id DESC
");

$doctorStmt->execute([
    $_SESSION['user_id']
]);

$doctors = $doctorStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Clinic Doctors - EasyDoc</title>

<link
    rel="stylesheet"
    href="../css/clinicdashboard.css"
>

<style>

.doctor-page{
    width:100%;
}

.doctor-page-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:18px;
    margin-bottom:20px;
}

.page-title{
    margin:0 0 5px;
    color:#172033;
    font-size:25px;
    font-weight:800;
}

.page-subtitle{
    margin:0;
    color:#64748b;
    font-size:12px;
}

.add-doctor-btn{
    display:inline-flex;
    align-items:center;
    gap:7px;
    border:0;
    border-radius:10px;
    padding:10px 16px;
    background:#0a8b7b;
    color:#fff;
    font-size:12px;
    font-weight:700;
    cursor:pointer;
    transition:.15s;
}

.add-doctor-btn:hover{
    background:#087568;
}

.doctor-message{
    padding:12px 15px;
    border-radius:10px;
    margin-bottom:16px;
    font-size:12px;
    font-weight:600;
}

.doctor-message.success{
    background:#ecfdf3;
    color:#166534;
    border:1px solid #bbf7d0;
}

.doctor-message.error{
    background:#fff1f2;
    color:#b91c1c;
    border:1px solid #fecdd3;
}

.section{
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:16px;
    box-shadow:0 2px 10px rgba(15,23,42,.05);
    overflow:hidden;
}

.section-title{
    margin:0;
    padding:18px 20px;
    border-bottom:1px solid #eef2f4;
    color:#172033;
    font-size:17px;
    font-weight:800;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:15px;
}

.table-wrap{
    width:100%;
    overflow-x:auto;
}

.section table{
    width:100%;
    min-width:900px;
    border-collapse:collapse;
}

.section thead{
    background:#f8fafc;
}

.section th{
    padding:12px 18px;
    text-align:left;
    border-bottom:1px solid #e2e8f0;
    color:#64748b;
    font-size:10px;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:.3px;
}

.section td{
    padding:14px 18px;
    border-bottom:1px solid #eef2f4;
    color:#334155;
    font-size:12px;
    vertical-align:middle;
}

.section tbody tr:hover{
    background:#fbfdfd;
}

.section tbody tr:last-child td{
    border-bottom:0;
}

.cell-strong{
    font-weight:700;
    color:#172033!important;
}

.cell-muted{
    color:#94a3b8!important;
}

.badge{
    display:inline-flex;
    align-items:center;
    padding:5px 9px;
    border-radius:8px;
    background:#ecfdf3;
    color:#15803d;
    font-size:10px;
    font-weight:800;
}

.doctor-name-cell{
    display:flex;
    align-items:center;
    gap:9px;
}

.doctor-avatar{
    width:30px;
    height:30px;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:9px;
    background:#e8f6f3;
    color:#0a8b7b;
    font-size:11px;
    font-weight:800;
    flex:none;
}

.delete-btn{
    border:1px solid #fecaca;
    border-radius:8px;
    padding:7px 11px;
    background:#fff5f5;
    color:#dc2626;
    font-size:10px;
    font-weight:700;
    cursor:pointer;
    transition:.15s;
}

.delete-btn:hover{
    background:#fee2e2;
    border-color:#fca5a5;
    color:#b91c1c;
}

.empty-state{
    text-align:center;
    padding:45px 20px;
    color:#94a3b8;
}

.empty-state h2{
    margin:0 0 6px;
    color:#334155;
    font-size:15px;
}

.empty-state p{
    margin:0;
    font-size:12px;
}

.add-doctor-modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(15,23,42,.42);
    backdrop-filter:blur(2px);
    z-index:9999;
    align-items:center;
    justify-content:center;
    padding:18px;
}

.add-doctor-modal-box{
    position:relative;
    width:100%;
    max-width:480px;
    max-height:90vh;
    overflow-y:auto;
    background:#fff;
    border-radius:18px;
    box-shadow:0 24px 70px rgba(15,23,42,.22);
    padding:0;
}

.modal-header{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    padding:20px;
    border-bottom:1px solid #eef2f4;
}

.modal-title-area{
    display:flex;
    align-items:center;
    gap:12px;
}

.modal-icon{
    width:40px;
    height:40px;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:10px;
    background:#e8f6f3;
    color:#0a8b7b;
    font-size:18px;
}

.modal-title{
    margin:0;
    color:#172033;
    font-size:18px;
    font-weight:800;
}

.modal-subtitle{
    margin:4px 0 0;
    color:#94a3b8;
    font-size:11px;
}

.close-modal-btn{
    width:34px;
    height:34px;
    border:0;
    border-radius:9px;
    background:#f6f8fa;
    color:#64748b;
    font-size:20px;
    line-height:1;
    cursor:pointer;
}

.close-modal-btn:hover{
    background:#eef2f4;
    color:#334155;
}

.add-doctor-modal-box form{
    padding:18px 20px 20px;
}

.doctor-form-group{
    margin-bottom:15px;
}

.doctor-form-group label{
    display:block;
    margin-bottom:7px;
    color:#172033;
    font-size:12px;
    font-weight:700;
}

.doctor-form-group input{
    width:100%;
    box-sizing:border-box;
    padding:11px 13px;
    border:1px solid #d9e2e6;
    border-radius:10px;
    background:#fff;
    color:#334155;
    font-size:13px;
    outline:none;
}

.doctor-form-group input:focus{
    border-color:#0a8b7b;
    box-shadow:0 0 0 3px rgba(10,139,123,.09);
}

.specialization-label-row{
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:7px;
}

.specialization-hint{
    font-size:10px;
    color:#94a3b8;
}

.specialization-box{
    border:1px solid #d9e2e6;
    border-radius:10px;
    overflow:hidden;
}

.selected-specializations{
    min-height:44px;
    padding:7px 9px;
    display:flex;
    flex-wrap:wrap;
    gap:6px;
    align-items:center;
    cursor:pointer;
}

.selected-placeholder{
    color:#94a3b8;
    font-size:13px;
}

.specialization-tag{
    display:inline-flex;
    align-items:center;
    gap:6px;
    padding:5px 8px;
    background:#eef7f5;
    border-radius:7px;
    font-size:11px;
    color:#17665d;
}

.specialization-tag button{
    border:0;
    background:transparent;
    color:#64748b;
    cursor:pointer;
    font-size:13px;
    padding:0;
}

.specialization-options{
    display:none;
    border-top:1px solid #eef2f4;
    max-height:170px;
    overflow-y:auto;
    padding:5px;
}

.specialization-options.show{
    display:block;
}

.specialization-option{
    display:flex;
    align-items:center;
    gap:9px;
    padding:9px;
    border-radius:8px;
    cursor:pointer;
    font-size:12px;
    color:#334155;
}

.specialization-option:hover{
    background:#f8fafc;
}

.specialization-option input{
    width:16px;
    height:16px;
    accent-color:#0a8b7b;
}

.password-input-wrap{
    position:relative;
    width:100%;
}

.password-input-wrap input{
    padding-right:45px;
}

.password-eye{
    position:absolute;
    right:10px;
    top:50%;
    transform:translateY(-50%);
    width:24px;
    height:24px;
    padding:0;
    border:0;
    background:transparent;
    color:#64748b;
    cursor:pointer;
    display:flex;
    align-items:center;
    justify-content:center;
}

.password-eye svg{
    width:19px;
    height:19px;
}

.password-eye .eye-slash{
    display:none;
}

.password-eye.showing .eye-normal{
    display:none;
}

.password-eye.showing .eye-slash{
    display:block;
}

.create-doctor-btn{
    width:100%;
    padding:11px;
    border:0;
    border-radius:10px;
    background:#0a8b7b;
    color:#fff;
    font-size:12px;
    font-weight:700;
    cursor:pointer;
}

.create-doctor-btn:hover{
    background:#087568;
}

.modal-overlay{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(15,23,42,.42);
    backdrop-filter:blur(2px);
    z-index:10000;
    align-items:center;
    justify-content:center;
    padding:18px;
}

.modal-box{
    width:min(400px,calc(100% - 30px));
    background:#fff;
    border-radius:16px;
    padding:20px;
    box-shadow:0 24px 70px rgba(15,23,42,.22);
}

.modal-box h3{
    margin:0 0 7px;
    color:#172033;
    font-size:17px;
}

.modal-box p{
    margin:0;
    color:#64748b;
    font-size:12px;
    line-height:1.5;
}

.modal-actions{
    display:flex;
    justify-content:flex-end;
    gap:9px;
    margin-top:20px;
}

.cancel-btn{
    border:1px solid #dbe3e7;
    border-radius:9px;
    padding:9px 15px;
    background:#fff;
    color:#64748b;
    font-size:12px;
    font-weight:700;
    cursor:pointer;
}

.confirm-delete-btn{
    border:0;
    border-radius:9px;
    padding:9px 15px;
    background:#dc2626;
    color:#fff;
    font-size:12px;
    font-weight:700;
    cursor:pointer;
}

@media(max-width:700px){

    .section-title{
        padding:16px;
    }

    .add-doctor-btn{
        width:auto;
        justify-content:center;
        padding:9px 12px;
    }

    .section table{
        min-width:820px;
    }

    .add-doctor-modal-box{
        max-width:calc(100% - 10px);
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

            <!-- =====================================================
                 MESSAGE
            ====================================================== -->

            <?php if ($message): ?>

                <div
                    class="doctor-message <?php echo htmlspecialchars($messageType); ?>"
                >

                    <?php
                    echo htmlspecialchars($message);
                    ?>

                </div>

            <?php endif; ?>


            <!-- =====================================================
                 DOCTOR TABLE
            ====================================================== -->

            <div class="section">

                <div class="section-title">

                    <span>
                        Doctor List
                    </span>

                    <button
                        type="button"
                        class="add-doctor-btn"
                        onclick="openAddDoctorModal()"
                    >

                        <span style="font-size:16px;">
                            +
                        </span>

                        Add Doctor

                    </button>

                </div>


                <div class="table-wrap">

                    <table>

                        <thead>

                            <tr>

                                <th>
                                    Name
                                </th>

                                <th>
                                    Email
                                </th>

                                <th>
                                    Phone
                                </th>

                                <th>
                                    Specialization
                                </th>

                                <th>
                                    Status
                                </th>

                                <th>
                                    Created
                                </th>

                                <th>
                                    Action
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php if (count($doctors) > 0): ?>

                            <?php foreach ($doctors as $doctor): ?>

                                <?php

                                $isActive =
                                    (int)$doctor['is_active'] === 1;

                                ?>

                                <tr>

                                    <td class="cell-strong">

                                        <div class="doctor-name-cell">

                                            <span class="doctor-avatar">

                                                <?php

                                                echo htmlspecialchars(
                                                    strtoupper(
                                                        substr(
                                                            trim(
                                                                $doctor['full_name']
                                                            ),
                                                            0,
                                                            1
                                                        )
                                                    )
                                                );

                                                ?>

                                            </span>

                                            <span>

                                                <?php

                                                echo htmlspecialchars(
                                                    $doctor['full_name']
                                                );

                                                ?>

                                            </span>

                                        </div>

                                    </td>


                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $doctor['email']
                                        );

                                        ?>

                                    </td>


                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $doctor['phone'] ?? '-'
                                        );

                                        ?>

                                    </td>


                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $doctor['specialization'] ?? '-'
                                        );

                                        ?>

                                    </td>


                                    <td>

                                        <?php if ($isActive): ?>

                                            <span class="badge">

                                                Active

                                            </span>

                                        <?php else: ?>

                                            <span
                                                class="badge"
                                                style="
                                                    background:#FEF3C7;
                                                    color:#92400E;
                                                "
                                            >

                                                Pending

                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td class="cell-muted">

                                        <?php

                                        echo htmlspecialchars(
                                            $doctor['created_at']
                                        );

                                        ?>

                                    </td>


                                    <td>

                                        <button
                                            type="button"
                                            class="delete-btn"
                                            onclick="openDeleteModal(
                                                <?php
                                                echo (int)$doctor['id'];
                                                ?>,
                                                '<?php
                                                echo htmlspecialchars(
                                                    $doctor['full_name'],
                                                    ENT_QUOTES
                                                );
                                                ?>'
                                            )"
                                        >

                                            Delete

                                        </button>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="7">

                                    <div class="empty-state">

                                        <h2>
                                            No doctors found
                                        </h2>

                                        <p>
                                            Add your first doctor using the Add Doctor button.
                                        </p>

                                    </div>

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>


        <?php include 'includes/footer.php'; ?>

    </div>

</div>



<!-- =========================================================
     ADD DOCTOR MODAL
========================================================= -->

<div
    id="addDoctorModal"
    class="add-doctor-modal"
>

    <div class="add-doctor-modal-box">


        <div class="modal-header">

            <div class="modal-title-area">

                <div class="modal-icon">

                    👨‍⚕️

                </div>

                <div>

                    <h2 class="modal-title">

                        Add Doctor

                    </h2>

                    <p class="modal-subtitle">

                        Add a new doctor to your clinic

                    </p>

                </div>

            </div>


            <button
                type="button"
                class="close-modal-btn"
                onclick="closeAddDoctorModal()"
            >

                ×

            </button>

        </div>



        <!-- =====================================================
             FORM
        ====================================================== -->

        <form
            method="POST"
            id="addDoctorForm"
        >


            <!-- FULL NAME -->

            <div class="doctor-form-group">

                <label>

                    Full Name

                </label>

                <input
                    type="text"
                    name="full_name"
                    placeholder="Enter full name"
                    required
                >

            </div>


            <!-- EMAIL -->

            <div class="doctor-form-group">

                <label>

                    Email

                </label>

                <input
                    type="email"
                    name="email"
                    placeholder="Enter email address"
                    required
                >

            </div>


            <!-- PHONE -->

            <div class="doctor-form-group">

                <label>

                    Phone Number

                </label>

                <input
                    type="text"
                    name="phone"
                    placeholder="Enter phone number"
                    required
                >

            </div>


            <!-- SPECIALIZATION -->

            <div class="doctor-form-group">

                <div class="specialization-label-row">

                    <label style="margin:0;">

                        Specialization

                    </label>

                    <span class="specialization-hint">

                        You can select multiple

                    </span>

                </div>


                <div class="specialization-box">


                    <!-- SELECTED -->

                    <div
                        class="selected-specializations"
                        onclick="toggleSpecializationOptions()"
                        id="selectedSpecializations"
                    >

                        <span
                            class="selected-placeholder"
                            id="specializationPlaceholder"
                        >

                            Select specialization

                        </span>

                    </div>


                    <!-- OPTIONS -->

                    <div
                        class="specialization-options"
                        id="specializationOptions"
                    >

                        <label class="specialization-option">

                            <input
                                type="checkbox"
                                name="specialization[]"
                                value="General Dentist"
                                onchange="updateSelectedSpecializations()"
                            >

                            General Dentist

                        </label>


                        <label class="specialization-option">

                            <input
                                type="checkbox"
                                name="specialization[]"
                                value="Orthodontist"
                                onchange="updateSelectedSpecializations()"
                            >

                            Orthodontist

                        </label>


                        <label class="specialization-option">

                            <input
                                type="checkbox"
                                name="specialization[]"
                                value="Pediatric Dentist"
                                onchange="updateSelectedSpecializations()"
                            >

                            Pediatric Dentist

                        </label>


                        <label class="specialization-option">

                            <input
                                type="checkbox"
                                name="specialization[]"
                                value="Endodontist"
                                onchange="updateSelectedSpecializations()"
                            >

                            Endodontist

                        </label>


                        <label class="specialization-option">

                            <input
                                type="checkbox"
                                name="specialization[]"
                                value="Periodontist"
                                onchange="updateSelectedSpecializations()"
                            >

                            Periodontist

                        </label>


                        <label class="specialization-option">

                            <input
                                type="checkbox"
                                name="specialization[]"
                                value="Oral Surgeon"
                                onchange="updateSelectedSpecializations()"
                            >

                            Oral Surgeon

                        </label>


                        <label class="specialization-option">

                            <input
                                type="checkbox"
                                name="specialization[]"
                                value="Prosthodontist"
                                onchange="updateSelectedSpecializations()"
                            >

                            Prosthodontist

                        </label>

                    </div>

                </div>

            </div>


            <!-- PASSWORD -->

            <div class="doctor-form-group">

                <label>

                    Password

                </label>

                <div class="password-input-wrap">

                    <input
                        type="password"
                        name="password"
                        id="doctorPassword"
                        placeholder="Enter password"
                        required
                    >

                    <button
                        type="button"
                        class="password-eye"
                        onclick="togglePassword('doctorPassword', this)"
                        aria-label="Show password"
                    >

                        <!-- Normal Eye -->

                        <svg
                            class="eye-normal"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >

                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>

                            <circle
                                cx="12"
                                cy="12"
                                r="3"
                            ></circle>

                        </svg>


                        <!-- Eye Slash -->

                        <svg
                            class="eye-slash"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >

                            <path d="M3 3l18 18"></path>

                            <path d="M10.6 10.6a3 3 0 0 0 4.2 4.2"></path>

                            <path d="M9.9 4.2A10.7 10.7 0 0 1 12 4c7 0 10 8 10 8a18.5 18.5 0 0 1-3.1 4.7"></path>

                            <path d="M6.2 6.2C3.7 8.1 2 12 2 12s3.5 8 10 8c1.4 0 2.7-.3 3.8-.8"></path>

                        </svg>

                    </button>

                </div>

            </div>


            <!-- CONFIRM PASSWORD -->

            <div class="doctor-form-group">

                <label>

                    Confirm Password

                </label>

                <div class="password-input-wrap">

                    <input
                        type="password"
                        name="confirm_password"
                        id="doctorConfirmPassword"
                        placeholder="Confirm password"
                        required
                    >

                    <button
                        type="button"
                        class="password-eye"
                        onclick="togglePassword('doctorConfirmPassword', this)"
                        aria-label="Show password"
                    >

                        <!-- Normal Eye -->

                        <svg
                            class="eye-normal"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >

                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>

                            <circle
                                cx="12"
                                cy="12"
                                r="3"
                            ></circle>

                        </svg>


                        <!-- Eye Slash -->

                        <svg
                            class="eye-slash"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >

                            <path d="M3 3l18 18"></path>

                            <path d="M10.6 10.6a3 3 0 0 0 4.2 4.2"></path>

                            <path d="M9.9 4.2A10.7 10.7 0 0 1 12 4c7 0 10 8 10 8a18.5 18.5 0 0 1-3.1 4.7"></path>

                            <path d="M6.2 6.2C3.7 6.2 2 12 2 12s3.5 8 10 8c1.4 0 2.7-.3 3.8-.8"></path>

                        </svg>

                    </button>

                </div>

            </div>


            <!-- SUBMIT -->

            <button
                type="submit"
                class="create-doctor-btn"
            >

                👨‍⚕️ &nbsp; Add Doctor

            </button>


        </form>

    </div>

</div>



<!-- =========================================================
     DELETE MODAL
========================================================= -->

<div
    id="deleteModal"
    class="modal-overlay"
>

    <div class="modal-box">

        <h3>

            Delete Doctor

        </h3>

        <p id="deleteModalText">

            Are you sure you want to continue?

        </p>


        <form
            action="deletedoctor.php"
            method="POST"
        >

            <input
                type="hidden"
                name="doctor_id"
                id="deleteDoctorId"
            >


            <div class="modal-actions">

                <button
                    type="button"
                    class="cancel-btn"
                    onclick="closeDeleteModal()"
                >

                    Cancel

                </button>


                <button
                    type="submit"
                    class="confirm-delete-btn"
                >

                    Delete

                </button>

            </div>

        </form>

    </div>

</div>



<script>

/*
|--------------------------------------------------------------------------
| ADD DOCTOR MODAL
|--------------------------------------------------------------------------
*/

function openAddDoctorModal(){

    document.getElementById(
        'addDoctorModal'
    ).style.display = 'flex';

}


function closeAddDoctorModal(){

    document.getElementById(
        'addDoctorModal'
    ).style.display = 'none';

}


/*
|--------------------------------------------------------------------------
| SPECIALIZATION DROPDOWN
|--------------------------------------------------------------------------
*/

function toggleSpecializationOptions(){

    const options =
        document.getElementById(
            'specializationOptions'
        );

    options.classList.toggle('show');

}


/*
|--------------------------------------------------------------------------
| UPDATE SELECTED SPECIALIZATIONS
|--------------------------------------------------------------------------
*/

function updateSelectedSpecializations(){

    const container =
        document.getElementById(
            'selectedSpecializations'
        );

    const placeholder =
        document.getElementById(
            'specializationPlaceholder'
        );

    const checkboxes =
        document.querySelectorAll(
            'input[name="specialization[]"]'
        );


    container
        .querySelectorAll('.specialization-tag')
        .forEach(
            tag => tag.remove()
        );


    let selected = [];


    checkboxes.forEach(
        checkbox => {

            if (checkbox.checked) {

                selected.push(
                    checkbox.value
                );

            }

        }
    );


    if (selected.length === 0) {

        placeholder.style.display = 'inline';

        return;

    }


    placeholder.style.display = 'none';


    selected.forEach(
        value => {

            const tag =
                document.createElement(
                    'span'
                );

            tag.className =
                'specialization-tag';


            const text =
                document.createTextNode(
                    value
                );

            tag.appendChild(text);


            const removeButton =
                document.createElement(
                    'button'
                );

            removeButton.type = 'button';

            removeButton.innerHTML = '×';


            removeButton.onclick =
                function(event){

                    event.stopPropagation();


                    const checkbox =
                        document.querySelector(
                            'input[name="specialization[]"][value="' +
                            CSS.escape(value) +
                            '"]'
                        );


                    if (checkbox) {

                        checkbox.checked = false;

                    }


                    updateSelectedSpecializations();

                };


            tag.appendChild(
                removeButton
            );

            container.appendChild(
                tag
            );

        }
    );

}


/*
|--------------------------------------------------------------------------
| CLOSE ADD DOCTOR MODAL WHEN CLICKING OUTSIDE
|--------------------------------------------------------------------------
*/

document
    .getElementById('addDoctorModal')
    .addEventListener(
        'click',
        function(event){

            if (event.target === this){

                closeAddDoctorModal();

            }

        }
    );


/*
|--------------------------------------------------------------------------
| PASSWORD VISIBILITY
|--------------------------------------------------------------------------
*/

function togglePassword(
    inputId,
    button
){

    const input =
        document.getElementById(
            inputId
        );


    if (input.type === 'password'){

        input.type = 'text';

        button.classList.add(
            'showing'
        );

        button.setAttribute(
            'aria-label',
            'Hide password'
        );

    }else{

        input.type = 'password';

        button.classList.remove(
            'showing'
        );

        button.setAttribute(
            'aria-label',
            'Show password'
        );

    }

}


/*
|--------------------------------------------------------------------------
| DELETE DOCTOR MODAL
|--------------------------------------------------------------------------
*/

function openDeleteModal(
    id,
    name
){

    document.getElementById(
        'deleteModal'
    ).style.display = 'flex';


    document.getElementById(
        'deleteDoctorId'
    ).value = id;


    if (name){

        document.getElementById(
            'deleteModalText'
        ).innerText =
            'Are you sure you want to remove Dr. ' +
            name +
            '? This cannot be undone.';

    }

}


function closeDeleteModal(){

    document.getElementById(
        'deleteModal'
    ).style.display = 'none';

}

</script>


</body>

</html>