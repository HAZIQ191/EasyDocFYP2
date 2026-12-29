<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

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
        SELECT id, name, password_hash, is_active
        FROM clinics
        WHERE email = ?
        LIMIT 1
    ");
    $stmt->execute([$email]);

    $clinic = $stmt->fetch();

} catch (Exception $e) {
    echo $e->getMessage();
    exit;
}

if (!$clinic) {
    echo json_encode(['success' => false, 'message' => 'Clinic not found']);
    exit;
}

if (!password_verify($password, $clinic['password_hash'])) {
    echo json_encode(['success' => false, 'message' => 'Wrong password']);
    exit;
}

if (!$clinic['is_active']) {
    echo json_encode(['success' => false, 'message' => 'Account disabled']);
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id']   = $clinic['id'];
$_SESSION['user_name'] = $clinic['name'];
$_SESSION['role']      = 'clinic';
$_SESSION['logged_in'] = true;

$stmt = $db->prepare("UPDATE clinics SET last_login = NOW() WHERE id = ?");
$stmt->execute([$clinic['id']]);

echo json_encode([
    'success'  => true,
    'role'     => 'clinic',
    'name'     => $clinic['name'],
    'redirect' => 'clinic/clinicdashboard.php'
]);