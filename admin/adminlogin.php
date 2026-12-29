<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

startSecureSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request'
    ]);
    exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    echo json_encode([
        'success' => false,
        'message' => 'Please fill in all fields'
    ]);
    exit;
}

try {

    $db = getDB();

    $stmt = $db->prepare("
        SELECT
            id,
            username,
            email,
            password_hash,
            is_active
        FROM admins
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->execute([$email]);

    $admin = $stmt->fetch();

} catch (Exception $e) {

    error_log('adminlogin error: ' . $e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => 'Server error. Please try again.'
    ]);

    exit;
}

if (!$admin) {
    echo json_encode([
        'success' => false,
        'message' => 'Admin not found'
    ]);
    exit;
}

if (!password_verify($password, $admin['password_hash'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Wrong password'
    ]);
    exit;
}

if (!$admin['is_active']) {
    echo json_encode([
        'success' => false,
        'message' => 'Account disabled'
    ]);
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id']     = $admin['id'];
$_SESSION['user_name']   = $admin['username'];
$_SESSION['user_email']  = $admin['email'];
$_SESSION['role']        = 'admin';
$_SESSION['logged_in']   = true;

$stmt = $db->prepare("
    UPDATE admins
    SET last_login = NOW()
    WHERE id = ?
");

$stmt->execute([$admin['id']]);

echo json_encode([
    'success'  => true,
    'role'     => 'admin',
    'name'     => $admin['username'],
    'redirect' => 'admin/admindashboard.php'
]);