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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: myprofile.php");
    exit;
}

$db = getDB();

$currentPassword =
    (string)($_POST['current_password'] ?? '');

$newPassword =
    (string)($_POST['new_password'] ?? '');

$confirmPassword =
    (string)($_POST['confirm_password'] ?? '');

/**
 * Send the patient back to the profile page with an error message
 * (shown in the Change Password modal) and stop execution.
 */
function redirectWithPasswordError(string $message): void {

    header(
        "Location: myprofile.php?pwd_error=" .
        urlencode($message)
    );

    exit;
}

/* =========================
   BASIC VALIDATION
========================= */

if (
    $currentPassword === '' ||
    $newPassword === '' ||
    $confirmPassword === ''
) {
    redirectWithPasswordError(
        'Please fill in all password fields.'
    );
}

if (strlen($newPassword) < 8) {
    redirectWithPasswordError(
        'New password must be at least 8 characters long.'
    );
}

if ($newPassword !== $confirmPassword) {
    redirectWithPasswordError(
        'New password and confirmation do not match.'
    );
}

if ($newPassword === $currentPassword) {
    redirectWithPasswordError(
        'New password must be different from your current password.'
    );
}

try {

    /* =========================
       VERIFY CURRENT PASSWORD
    ========================= */

    $stmt = $db->prepare("
        SELECT password_hash
        FROM patients
        WHERE id = ?
    ");

    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$row ||
        !password_verify($currentPassword, $row['password_hash'])
    ) {
        redirectWithPasswordError(
            'Your current password is incorrect.'
        );
    }

    /* =========================
       SAVE NEW PASSWORD
    ========================= */

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

    $update = $db->prepare("
        UPDATE patients
        SET password_hash = ?
        WHERE id = ?
    ");

    $update->execute([
        $newHash,
        $_SESSION['user_id']
    ]);

    header("Location: myprofile.php?pwd_success=1");
    exit;

} catch (Exception $e) {

    // Optional debug
    // die($e->getMessage());

    redirectWithPasswordError(
        'Something went wrong. Please try again.'
    );
}
?>