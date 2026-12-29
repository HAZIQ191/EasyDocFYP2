<?php
require_once __DIR__ . '/../config/db.php';

startSecureSession();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request.'
    ]);
    exit;
}

/* PATIENT LOGIN CHECK */
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'patient'
) {
    echo json_encode([
        'success' => false,
        'message' => 'Please log in as a patient.'
    ]);
    exit;
}

$clinicId = (int)($_GET['clinic_id'] ?? 0);

try {

    if ($clinicId <= 0) {
        throw new Exception('Invalid clinic.');
    }

    $db = getDB();

    /* CHECK CLINIC EXISTS */
    $clinicStmt = $db->prepare("
        SELECT id, name
        FROM clinics
        WHERE id = ?
          AND COALESCE(is_active, 1) = 1
        LIMIT 1
    ");

    $clinicStmt->execute([
        $clinicId
    ]);

    $clinic = $clinicStmt->fetch(PDO::FETCH_ASSOC);

    if (!$clinic) {
        throw new Exception('Clinic not found.');
    }

    /* GET REVIEWS */
    $reviewStmt = $db->prepare("
        SELECT
            cr.id,
            cr.rating,
            cr.review_text,
            cr.created_at,
            cr.updated_at,
            p.full_name AS patient_name
        FROM clinic_reviews cr
        INNER JOIN patients p
            ON p.id = cr.patient_id
        WHERE cr.clinic_id = ?
        ORDER BY cr.created_at DESC
    ");

    $reviewStmt->execute([
        $clinicId
    ]);

    $reviews = [];

    foreach ($reviewStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {

        $patientName = trim($row['patient_name'] ?? 'Patient');

        /* Hide full patient name */
        $nameParts = preg_split('/\s+/', $patientName);

        if (count($nameParts) > 1) {
            $displayName =
                $nameParts[0] . ' ' .
                strtoupper(substr(end($nameParts), 0, 1)) . '.';
        } else {
            $displayName = $patientName;
        }

        $reviews[] = [
            'id' => (int)$row['id'],
            'rating' => (int)$row['rating'],
            'review_text' => $row['review_text'],
            'patient_name' => $displayName,
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at']
        ];
    }

    /* GET RATING SUMMARY */
    $summaryStmt = $db->prepare("
        SELECT
            ROUND(AVG(rating), 1) AS average_rating,
            COUNT(*) AS review_count
        FROM clinic_reviews
        WHERE clinic_id = ?
    ");

    $summaryStmt->execute([
        $clinicId
    ]);

    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'clinic' => [
            'id' => (int)$clinic['id'],
            'name' => $clinic['name']
        ],
        'rating' => (float)($summary['average_rating'] ?? 0),
        'reviews' => (int)($summary['review_count'] ?? 0),
        'data' => $reviews
    ]);

} catch (Throwable $e) {

    error_log(
        'getreviews.php error: ' .
        $e->getMessage()
    );

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>