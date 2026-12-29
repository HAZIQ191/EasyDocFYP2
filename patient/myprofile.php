<?php

require_once __DIR__ . '/../config/db.php';

startSecureSession();

if (
    !isset($_SESSION['logged_in']) ||
    $_SESSION['role'] !== 'patient'
) {
    header("Location: ../login.php");
    exit;
}

$db = getDB();

$stmt = $db->prepare("
    SELECT
        full_name,
        ic_number,
        email,
        phone,
        age,
        address,
        created_at,
        last_login
    FROM patients
    WHERE id = ?
");

$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$patient) {
    die("Patient not found.");
}

$patientName    = htmlspecialchars($patient['full_name']);
$initials       = strtoupper(substr($patient['full_name'], 0, 1));
$memberSince    = date('d M Y', strtotime($patient['created_at']));
$lastLogin      = $patient['last_login']
                    ? date('d M Y, h:i A', strtotime($patient['last_login']))
                    : 'No record';

$alertMessage = '';
$alertType    = '';

if (isset($_GET['pwd_success'])) {
    $alertMessage = 'Your password has been updated successfully.';
    $alertType    = 'success';
} elseif (isset($_GET['pwd_error'])) {
    $alertMessage = $_GET['pwd_error'];
    $alertType    = 'error';
} elseif (isset($_GET['updated'])) {
    $alertMessage = 'Your profile has been updated successfully.';
    $alertType    = 'success';
}

$openPasswordModalOnLoad = isset($_GET['pwd_error']);

?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile — EasyDoc</title>

<link rel="stylesheet" href="../css/patientdashboard.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,300&family=DM+Serif+Display&display=swap" rel="stylesheet">

<style>

*, *::before, *::after {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'DM Sans', sans-serif;
    background: #F0F4F8;
    color: #0D1B2A;
}

/* ─── page chrome ─── */
.page-content {
    max-width: 1100px;
    margin: 0 auto;
    padding: 40px 24px 80px;
}

.page-header {
    margin-bottom: 36px;
}

.page-eyebrow {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1.8px;
    text-transform: uppercase;
    color: #0F766E;
    margin-bottom: 6px;
}

.page-title {
    font-family: 'DM Serif Display', serif;
    font-size: 38px;
    font-weight: 400;
    color: #0D1B2A;
    line-height: 1.1;
}

/* ─── layout ─── */
.profile-wrapper {
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: 20px;
    align-items: start;
}

/* ─── sidebar card ─── */
.sidebar-card {
    background: #fff;
    border-radius: 20px;
    border: 1px solid #E2EBF3;
    overflow: hidden;
    position: sticky;
    top: 24px;
}

.sidebar-top {
    background: linear-gradient(160deg, #0F766E 0%, #0D9488 100%);
    padding: 36px 28px 28px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 14px;
}

.avatar {
    width: 88px;
    height: 88px;
    border-radius: 50%;
    background: rgba(255,255,255,0.15);
    border: 2.5px solid rgba(255,255,255,0.4);
    color: #fff;
    font-size: 34px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    letter-spacing: -1px;
}

.sidebar-name {
    font-size: 17px;
    font-weight: 600;
    color: #fff;
    text-align: center;
    line-height: 1.3;
}

.sidebar-email {
    font-size: 12.5px;
    color: rgba(255,255,255,0.72);
    text-align: center;
    word-break: break-all;
}

.sidebar-badge {
    background: rgba(255,255,255,0.18);
    border: 1px solid rgba(255,255,255,0.3);
    color: #fff;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.6px;
    padding: 5px 14px;
    border-radius: 999px;
}

.sidebar-bottom {
    padding: 20px 24px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.sidebar-stat {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #F0F4F8;
}

.sidebar-stat:last-child {
    border-bottom: none;
}

.stat-label {
    font-size: 12px;
    color: #64748B;
    font-weight: 500;
}

.stat-value {
    font-size: 12.5px;
    font-weight: 600;
    color: #0D1B2A;
    text-align: right;
}

/* ─── main info card ─── */
.info-card {
    background: #fff;
    border-radius: 20px;
    border: 1px solid #E2EBF3;
    padding: 36px 40px;
}

.section-label {
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 1.6px;
    text-transform: uppercase;
    color: #94A3B8;
    margin-bottom: 24px;
}

.info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px 32px;
    margin-bottom: 40px;
}


.info-label {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
    color: #94A3B8;
    margin-bottom: 8px;
}

.info-value {
    font-size: 15px;
    color: #0D1B2A;
    font-weight: 400;
    padding: 14px 18px;
    background: #F8FAFC;
    border: 1px solid #E8EEF5;
    border-radius: 12px;
    transition: border-color 0.15s;
}

.info-value:hover {
    border-color: #C7D8E8;
}

/* divider */
.divider {
    height: 1px;
    background: #F0F4F8;
    margin: 0 0 32px;
}

/* ─── actions ─── */
.actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 13px 24px;
    border-radius: 12px;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    transition: transform 0.12s, box-shadow 0.12s, background 0.15s;
}

.btn:active {
    transform: scale(0.97);
}

.btn-primary {
    background: #0F766E;
    color: #fff;
    box-shadow: 0 4px 16px rgba(15,118,110,0.28);
}

.btn-primary:hover {
    background: #0D6B64;
    box-shadow: 0 6px 20px rgba(15,118,110,0.35);
}

.btn-secondary {
    background: #F0F4F8;
    color: #334155;
}

.btn-secondary:hover {
    background: #E2EBF3;
}

/* ─── responsive ─── */
@media (max-width: 860px) {
    .profile-wrapper {
        grid-template-columns: 1fr;
    }

    .sidebar-card {
        position: static;
    }

    .info-card {
        padding: 28px 24px;
    }

    .info-grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .page-title {
        font-size: 30px;
    }
}

.modal-overlay{
    position:fixed;
    inset:0;
    background:rgba(0,0,0,0.45);
    display:none;
    align-items:center;
    justify-content:center;
    z-index:9999;
    padding:20px;
}

.modal-overlay.open{
    display:flex;
}

.edit-modal{
    width:100%;
    max-width:480px;
    background:white;
    border-radius:24px;
    padding:32px;
    animation:popup 0.2s ease;
}

@keyframes popup{
    from{
        transform:scale(0.95);
        opacity:0;
    }
    to{
        transform:scale(1);
        opacity:1;
    }
}

.edit-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:28px;
}

.edit-header h2{
    font-size:28px;
}

.close-btn{
    border:none;
    background:none;
    font-size:28px;
    cursor:pointer;
}

.edit-form .form-group{
    margin-bottom:20px;
}

.edit-form label{
    display:block;
    margin-bottom:8px;
    font-size:14px;
    font-weight:600;
}

.edit-form input{
    width:100%;
    padding:14px;
    border:1px solid #CBD5E1;
    border-radius:14px;
    font-size:15px;
}

.save-btn{
    width:100%;
    border:none;
    background:#0F766E;
    color:white;
    padding:15px;
    border-radius:14px;
    font-size:15px;
    font-weight:600;
    cursor:pointer;
}
.edit-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:28px;
    margin-bottom:24px;
}

.edit-column{
    display:flex;
    flex-direction:column;
    gap:1px;
}

.address-textarea{
    width:100%;
    padding:14px;
    border:1px solid #CBD5E1;
    border-radius:14px;
    font-size:15px;
    font-family:inherit;
    resize:none;
    min-height:132px;
}

@media(max-width:768px){

    .edit-grid{
        grid-template-columns:1fr;
    }
}

/* ─── alert banner ─── */
.alert-banner{
    display:flex;
    align-items:center;
    gap:10px;
    padding:14px 18px;
    border-radius:14px;
    font-size:13.5px;
    font-weight:600;
    margin-bottom:24px;
}

.alert-banner svg{
    flex-shrink:0;
}

.alert-success{
    background:#ECFDF5;
    color:#0F766E;
    border:1px solid #A7E8DD;
}

.alert-error{
    background:#FEF2F2;
    color:#B91C1C;
    border:1px solid #FCC9C9;
}

/* ─── password field with show/hide toggle ─── */
.password-field{
    position:relative;
}

.password-field input{
    width:100%;
    padding:14px 46px 14px 14px;
    border:1px solid #CBD5E1;
    border-radius:14px;
    font-size:15px;
    font-family:inherit;
}

.password-toggle{
    position:absolute;
    right:12px;
    top:50%;
    transform:translateY(-50%);
    border:none;
    background:none;
    cursor:pointer;
    color:#64748B;
    display:flex;
    align-items:center;
    padding:4px;
}

.password-toggle:hover{
    color:#0F766E;
}

.field-hint{
    font-size:11.5px;
    color:#94A3B8;
    margin-top:6px;
}

.field-error{
    font-size:12px;
    color:#DC2626;
    font-weight:600;
    margin-top:6px;
    display:none;
}

.field-error.show{
    display:block;
}

</style>
</head>
<body>

    <?php include 'includes/header.php'; ?>

    <div class="page-content">

        <div class="page-header">
            <p class="page-eyebrow">EasyDoc Patient Portal</p>
            <h1 class="page-title">My Profile</h1>
        </div>

        <?php if ($alertMessage): ?>
        <div class="alert-banner alert-<?php echo $alertType; ?>">
            <?php if ($alertType === 'success'): ?>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <?php else: ?>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
            <?php endif; ?>
            <span><?php echo htmlspecialchars($alertMessage); ?></span>
        </div>
        <?php endif; ?>

        <div class="profile-wrapper">

            <!-- ── Sidebar ── -->
            <aside class="sidebar-card">

                <div class="sidebar-top">
                    <div class="avatar"><?php echo $initials; ?></div>
                    <div class="sidebar-name"><?php echo $patientName; ?></div>
                    <div class="sidebar-email"><?php echo htmlspecialchars($patient['email']); ?></div>
                    <span class="sidebar-badge">Patient Member</span>
                </div>

                <div class="sidebar-bottom">
                    <div class="sidebar-stat">
                        <span class="stat-label">Member since</span>
                        <span class="stat-value"><?php echo $memberSince; ?></span>
                    </div>
                    <div class="sidebar-stat">
                        <span class="stat-label">Last login</span>
                        <span class="stat-value"><?php echo $lastLogin; ?></span>
                    </div>
                    <div class="sidebar-stat">
                        <span class="stat-label">Account status</span>
                        <span class="stat-value" style="color:#0F766E;">Active</span>
                    </div>
                </div>

            </aside>

            <!-- ── Main card ── -->
            <main class="info-card">

                <p class="section-label">Account Information</p>

                <div class="info-grid">

            <div class="info-group">
                <div class="info-label">Full Name</div>
                <div class="info-value">
                    <?php echo htmlspecialchars($patient['full_name']); ?>
                </div>
            </div>
        
            <div class="info-group">
                <div class="info-label">IC Number</div>
                <div class="info-value">
                    <?php echo htmlspecialchars($patient['ic_number']); ?>
                </div>
            </div>
        
            <div class="info-group">
                <div class="info-label">Email Address</div>
                <div class="info-value">
                    <?php echo htmlspecialchars($patient['email']); ?>
                </div>
            </div>
        
            <div class="info-group">
                <div class="info-label">Phone Number</div>
                <div class="info-value">
                    <?php echo htmlspecialchars($patient['phone'] ?? '—'); ?>
                </div>
            </div>
        
            <div class="info-group">
                <div class="info-label">Age</div>
                <div class="info-value">
                    <?php echo htmlspecialchars($patient['age'] ?? '—'); ?>
                </div>
            </div>
        
            <div class="info-group">
                <div class="info-label">Home Address</div>
                <div class="info-value">
                    <?php echo htmlspecialchars($patient['address'] ?? '—'); ?>
                </div>
            </div>
        </div>

                <div class="divider"></div>

                <div class="actions">

                    <button class="btn btn-primary"onclick="openEditModal()">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Edit Profile
                    </button>

                    <button class="btn btn-secondary"onclick="openPasswordModal()">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        Change Password
                    </button>

                </div>

            </main>

        </div>

    </div>

    <!-- EDIT PROFILE MODAL -->

<div class="modal-overlay" id="editModal">

    <div class="edit-modal">

        <div class="edit-header">

            <h2>Edit Profile</h2>

            <button
                class="close-btn"
                onclick="closeEditModal()"
            >
            </button>

        </div>

        <form
    action="updateprofile.php"
    method="POST"
    class="edit-form"
>

    <div class="edit-grid">

        <!-- LEFT SIDE -->

        <div class="edit-column">

            <div class="form-group">

                <label>Full Name</label>

                <input
                    type="text"
                    name="full_name"
                    value="<?php echo htmlspecialchars($patient['full_name']); ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Age</label>

                <input
                    type="number"
                    name="age"
                    min="1"
                    max="120"
                    value="<?php echo htmlspecialchars($patient['age'] ?? ''); ?>"
                >

            </div>

            <div class="form-group">

                <label>IC Number</label>

                <input
                    type="text"
                    name="ic_number"
                    value="<?php echo htmlspecialchars($patient['ic_number']); ?>"
                    required
                >

            </div>

        </div>

        <!-- RIGHT SIDE -->

        <div class="edit-column">

            <div class="form-group">

                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    value="<?php echo htmlspecialchars($patient['email']); ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Phone Number</label>

                <input
                    type="text"
                    name="phone"
                    value="<?php echo htmlspecialchars($patient['phone'] ?? ''); ?>"
                >

            </div>

            <div class="form-group">

                <label>Home Address</label>

                <textarea
                    name="address"
                    rows="5"
                    class="address-textarea"
                ><?php echo htmlspecialchars($patient['address'] ?? ''); ?></textarea>

            </div>

        </div>

    </div>

    <button
        type="submit"
        class="save-btn"
    >
        Save Changes
    </button>

</form>

    </div>

</div>

    <!-- CHANGE PASSWORD MODAL -->

<div class="modal-overlay" id="passwordModal">

    <div class="edit-modal">

        <div class="edit-header">

            <h2>Change Password</h2>

            <button
                class="close-btn"
                onclick="closePasswordModal()"
            >
                &times;
            </button>

        </div>

        <form
            action="changepassword.php"
            method="POST"
            class="edit-form"
            id="passwordForm"
        >

            <div class="form-group">

                <label>Current Password</label>

                <div class="password-field">
                    <input
                        type="password"
                        name="current_password"
                        id="currentPassword"
                        autocomplete="current-password"
                        required
                    >
                    <button type="button" class="password-toggle" onclick="togglePasswordField('currentPassword', this)">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>

            </div>

            <div class="form-group">

                <label>New Password</label>

                <div class="password-field">
                    <input
                        type="password"
                        name="new_password"
                        id="newPassword"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                    <button type="button" class="password-toggle" onclick="togglePasswordField('newPassword', this)">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>

                <div class="field-hint">At least 8 characters.</div>

            </div>

            <div class="form-group">

                <label>Confirm New Password</label>

                <div class="password-field">
                    <input
                        type="password"
                        name="confirm_password"
                        id="confirmPassword"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                    <button type="button" class="password-toggle" onclick="togglePasswordField('confirmPassword', this)">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>

                <div class="field-error" id="passwordMismatchError">New password and confirmation do not match.</div>

            </div>

            <button
                type="submit"
                class="save-btn"
            >
                Update Password
            </button>

        </form>

    </div>

</div>

    <?php include 'includes/footer.php'; ?>
<script>

function openEditModal(){

    document
        .getElementById('editModal')
        .classList
        .add('open');
}

function closeEditModal(){

    document
        .getElementById('editModal')
        .classList
        .remove('open');
}

/* ── Change Password modal ── */

function openPasswordModal(){

    document
        .getElementById('passwordModal')
        .classList
        .add('open');
}

function closePasswordModal(){

    document
        .getElementById('passwordModal')
        .classList
        .remove('open');

    document
        .getElementById('passwordForm')
        .reset();

    document
        .getElementById('passwordMismatchError')
        .classList
        .remove('show');
}

function togglePasswordField(inputId, btn){

    const input = document.getElementById(inputId);

    if (input.type === 'password') {
        input.type = 'text';
        btn.style.color = '#0F766E';
    } else {
        input.type = 'password';
        btn.style.color = '';
    }
}

/* close modals when clicking the backdrop */

[document.getElementById('editModal'), document.getElementById('passwordModal')].forEach(function(overlay){

    overlay.addEventListener('click', function(event){

        if (event.target === overlay) {

            overlay.classList.remove('open');
        }
    });
});

/* client-side check: new password must match confirmation */

document
    .getElementById('passwordForm')
    .addEventListener('submit', function(event){

        const newPassword     = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        const mismatchError   = document.getElementById('passwordMismatchError');

        if (newPassword !== confirmPassword) {

            event.preventDefault();
            mismatchError.classList.add('show');
            return;
        }

        mismatchError.classList.remove('show');
    });

<?php if ($openPasswordModalOnLoad): ?>
openPasswordModal();
<?php endif; ?>

</script>
</body>
</html>