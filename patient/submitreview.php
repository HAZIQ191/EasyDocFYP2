<?php
require_once __DIR__ . '/../config/db.php';

startSecureSession();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request.'
    ]);
    exit;
}

/* =========================================================
   PATIENT LOGIN CHECK
   ========================================================= */

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'patient'
) {
    echo json_encode([
        'success' => false,
        'message' => 'You must be logged in as a patient.'
    ]);
    exit;
}

$patientId = (int)$_SESSION['user_id'];
$clinicId = (int)($_POST['clinic_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);
$reviewText = trim($_POST['review_text'] ?? '');

/* =========================================================
   PROCESS REVIEW
   ========================================================= */

try {

    /* CHECK CLINIC ID */
    if ($clinicId <= 0) {
        throw new Exception('Invalid clinic.');
    }

    /* CHECK RATING */
    if ($rating < 1 || $rating > 5) {
        throw new Exception(
            'Please select a rating from 1 to 5 stars.'
        );
    }

    /* CHECK REVIEW LENGTH */
    if (mb_strlen($reviewText) > 1000) {
        throw new Exception(
            'Review must be 1000 characters or less.'
        );
    }

    $db = getDB();

    /* =====================================================
       CHECK CLINIC EXISTS
       ===================================================== */

    $clinicStmt = $db->prepare("
        SELECT id
        FROM clinics
        WHERE id = ?
          AND COALESCE(is_active, 1) = 1
        LIMIT 1
    ");

    $clinicStmt->execute([
        $clinicId
    ]);

    if (!$clinicStmt->fetchColumn()) {
        throw new Exception('Clinic not found.');
    }

    /* =====================================================
       CHECK EXISTING REVIEW
       One patient = one review per clinic
       ===================================================== */

    $existingStmt = $db->prepare("
        SELECT id
        FROM clinic_reviews
        WHERE clinic_id = ?
          AND patient_id = ?
        LIMIT 1
    ");

    $existingStmt->execute([
        $clinicId,
        $patientId
    ]);

    $existingId = $existingStmt->fetchColumn();

    /* =====================================================
       UPDATE EXISTING REVIEW
       ===================================================== */

    if ($existingId) {

        $updateStmt = $db->prepare("
            UPDATE clinic_reviews
            SET
                rating = ?,
                review_text = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
              AND clinic_id = ?
              AND patient_id = ?
        ");

        $updateStmt->execute([
            $rating,
            $reviewText !== '' ? $reviewText : null,
            $existingId,
            $clinicId,
            $patientId
        ]);

        $message = 'Your review has been updated successfully.';

    } else {

        /* =================================================
           INSERT NEW REVIEW
           ================================================= */

        $insertStmt = $db->prepare("
            INSERT INTO clinic_reviews (
                clinic_id,
                patient_id,
                rating,
                review_text
            )
            VALUES (
                ?,
                ?,
                ?,
                ?
            )
        ");

        $insertStmt->execute([
            $clinicId,
            $patientId,
            $rating,
            $reviewText !== '' ? $reviewText : null
        ]);

        $message = 'Your review has been submitted successfully.';
    }

    /* =====================================================
       CALCULATE UPDATED CLINIC RATING
       ===================================================== */

    $ratingStmt = $db->prepare("
        SELECT
            ROUND(AVG(rating), 1) AS average_rating,
            COUNT(*) AS review_count
        FROM clinic_reviews
        WHERE clinic_id = ?
    ");

    $ratingStmt->execute([
        $clinicId
    ]);

    $ratingData = $ratingStmt->fetch(PDO::FETCH_ASSOC);

    $averageRating = (float)(
        $ratingData['average_rating'] ?? 0
    );

    $reviewCount = (int)(
        $ratingData['review_count'] ?? 0
    );

    /* =====================================================
       GET CURRENT PATIENT REVIEW
       ===================================================== */

    $myReviewStmt = $db->prepare("
        SELECT
            rating,
            review_text
        FROM clinic_reviews
        WHERE clinic_id = ?
          AND patient_id = ?
        LIMIT 1
    ");

    $myReviewStmt->execute([
        $clinicId,
        $patientId
    ]);

    $myReview = $myReviewStmt->fetch(
        PDO::FETCH_ASSOC
    );

    /* =====================================================
       RETURN RESPONSE
       ===================================================== */

    echo json_encode([
        'success' => true,
        'message' => $message,
        'rating' => $averageRating,
        'reviews' => $reviewCount,
        'my_review' => [
            'rating' => (int)(
                $myReview['rating'] ?? $rating
            ),
            'review_text' => $myReview['review_text'] ?? $reviewText
        ]
    ]);

} catch (Throwable $e) {

    error_log(
        'submitreview.php error: ' .
        $e->getMessage()
    );

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>