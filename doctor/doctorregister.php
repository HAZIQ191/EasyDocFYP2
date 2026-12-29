<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
startSecureSession();

startSecureSession();

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'clinic') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$name     = trim($_POST['full_name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!$name || !$email || !$password) {
    echo json_encode(['success' => false, 'message' => 'Please fill all fields']);
    exit;
}

try {
    $db = getDB();

    $clinic_id = $_SESSION['user_id'];

    $check = $db->prepare("SELECT id FROM doctors WHERE email = ?");
    $check->execute([$email]);

    if ($check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already exists']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $db->prepare("
        INSERT INTO doctors (clinic_id, full_name, email, password_hash)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([$clinic_id, $name, $email, $hash]);

} catch (Exception $e) {
    echo $e->getMessage();
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Doctor created successfully!'
]);