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
        SELECT d.id, d.full_name, d.password_hash, d.is_active, c.name AS clinic_name
        FROM doctors d
        JOIN clinics c ON c.id = d.clinic_id
        WHERE d.email = ?
        LIMIT 1
    ");
    $stmt->execute([$email]);

    $doctor = $stmt->fetch();

} catch (Exception $e) {
    error_log('doctorlogin error: ' . $e->getMessage());

echo json_encode([
        'success' => false,
        'message' => 'Server error. Please try again.'
    ]);
    exit;
}

if (!$doctor) {
    echo json_encode(['success' => false, 'message' => 'Doctor not found']);
    exit;
}

if (!password_verify($password, $doctor['password_hash'])) {
    echo json_encode(['success' => false, 'message' => 'Wrong password']);
    exit;
}

if (!$doctor['is_active']) {
    echo json_encode(['success' => false, 'message' => 'Account disabled']);
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id']   = $doctor['id'];
$_SESSION['user_name'] = $doctor['full_name'];
$_SESSION['role']      = 'doctor';
$_SESSION['logged_in'] = true;

$stmt = $db->prepare("UPDATE doctors SET last_login = NOW() WHERE id = ?");
$stmt->execute([$doctor['id']]);

echo json_encode([
    'success'  => true,
    'role'     => 'doctor',
    'name'     => $doctor['full_name'],
    'redirect' => 'doctor/doctordashboard.php'
]);