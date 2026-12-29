<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
startSecureSession();

startSecureSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all fields']);
    exit;
}

try {
    $db = getDB();

    $stmt = $db->prepare("
        SELECT id, full_name, password_hash, is_active
        FROM patients
        WHERE email = ?
        LIMIT 1
    ");
    $stmt->execute([$email]);

    $user = $stmt->fetch();

} catch (Exception $e) {
    echo $e->getMessage(); // DEBUG
    exit;
}


if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

if (!password_verify($password, $user['password_hash'])) {
    echo json_encode(['success' => false, 'message' => 'Wrong password']);
    exit;
}

if (!$user['is_active']) {
    echo json_encode(['success' => false, 'message' => 'Account disabled']);
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id']   = $user['id'];
$_SESSION['user_name'] = $user['full_name'];
$_SESSION['role']      = 'patient';
$_SESSION['logged_in'] = true;

$stmt = $db->prepare("UPDATE patients SET last_login = NOW() WHERE id = ?");
$stmt->execute([$user['id']]);

echo json_encode([
    'success'  => true,
    'role'     => 'patient',
    'name'     => $user['full_name'],
    'redirect' => 'patient/patientdashboard.php'
]);