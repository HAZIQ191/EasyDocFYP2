<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
startSecureSession();


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}


$full_name = trim($_POST['full_name'] ?? '');
$ic        = trim($_POST['ic_number'] ?? '');
$email     = trim($_POST['email'] ?? '');
$phone     = trim($_POST['phone'] ?? '');
$password  = $_POST['password'] ?? '';


if (!$full_name || !$email || !$password) {
    echo json_encode(['success' => false, 'message' => 'Please fill in required fields']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email']);
    exit;
}

if (strlen($password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
    exit;
}


try {
    $db = getDB();

    $check = $db->prepare("SELECT id FROM patients WHERE email = ?");
    $check->execute([$email]);

    if ($check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already exists']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $db->prepare("
        INSERT INTO patients (full_name, ic_number, email, phone, password_hash)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $full_name,
        $ic ?: null,
        $email,
        $phone ?: null,
        $hash
    ]);

} catch (Exception $e) {
    echo $e->getMessage(); 
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Account created successfully!'
]);