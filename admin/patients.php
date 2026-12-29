<?php
require_once __DIR__ . '/../config/db.php';

startSecureSession();

if (
    !isset($_SESSION['logged_in']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

$db = getDB();

$statusFilter = $_GET['status'] ?? 'all';

$where = '';
$params = [];

if ($statusFilter !== 'all') {
    $where = "WHERE a.status = ?";
    $params[] = $statusFilter;
}

$stmt = $db->prepare("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.status,
        a.notes,
        p.full_name AS patient_name,
        p.phone,
        p.email,
        c.name AS clinic_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN clinics c ON a.clinic_id = c.id
    $where
    ORDER BY a.appointment_date DESC
");

$stmt->execute($params);
$appointments = $stmt->fetchAll();

// Overall database totals (independent of table filter)
$totalAppointments = 0;
$pendingCount = 0;
$approvedCount = 0;
$completedCount = 0;
$cancelledCount = 0;

try {
    $countsStmt = $db->query("
        SELECT 
            COUNT(*) AS total,
            SUM(CASE WHEN LOWER(status) = 'pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN LOWER(status) = 'approved' THEN 1 ELSE 0 END) AS approved,
            SUM(CASE WHEN LOWER(status) = 'completed' THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN LOWER(status) IN ('rejected', 'cancelled') THEN 1 ELSE 0 END) AS cancelled
        FROM appointments
    ");
    $statsRow = $countsStmt->fetch(PDO::FETCH_ASSOC);
    if ($statsRow) {
        $totalAppointments = (int)($statsRow['total'] ?? 0);
        $pendingCount = (int)($statsRow['pending'] ?? 0);
        $approvedCount = (int)($statsRow['approved'] ?? 0);
        $completedCount = (int)($statsRow['completed'] ?? 0);
        $cancelledCount = (int)($statsRow['cancelled'] ?? 0);
    }
} catch (Exception $e) {
    error_log("Failed to fetch appointment stats: " . $e->getMessage());
}

$currentPage = 'patients';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Patients - EasyDoc Admin</title>
<link rel="stylesheet" href="css/adminstyle.css">
</head>

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="container">

    <div class="welcome-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
        <div>
            <h2>Patient Management</h2>
            <p>View registered patient information and appointments across all clinics.</p>
        </div>
        <a href="admindashboard.php" class="btn-reset" style="padding:10px 18px;">
            &larr; Back to Dashboard
        </a>
    </div>

    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">

        <div class="stat-card">
            <div class="stat-title">Total Appointments</div>
            <div class="stat-value"><?php echo $totalAppointments; ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-title">Pending</div>
            <div class="stat-value" style="color:#D97706;"><?php echo $pendingCount; ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-title">Approved</div>
            <div class="stat-value" style="color:#0284C7;"><?php echo $approvedCount; ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-title">Completed</div>
            <div class="stat-value" style="color:#16A34A;"><?php echo $completedCount; ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-title">Cancelled / Rejected</div>
            <div class="stat-value" style="color:#DC2626;"><?php echo $cancelledCount; ?></div>
        </div>

    </div>

    <div class="top-actions">

        <form method="GET" class="filter-form">
            <label style="font-size:14px; font-weight:600; color:#475569;">Filter by Status:</label>
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="all" <?php if($statusFilter==='all') echo 'selected'; ?>>All Status</option>
                <option value="pending" <?php if($statusFilter==='pending') echo 'selected'; ?>>Pending</option>
                <option value="approved" <?php if($statusFilter==='approved') echo 'selected'; ?>>Approved</option>
                <option value="rejected" <?php if($statusFilter==='rejected') echo 'selected'; ?>>Rejected</option>
                <option value="completed" <?php if($statusFilter==='completed') echo 'selected'; ?>>Completed</option>
            </select>
            <?php if($statusFilter !== 'all'): ?>
                <a href="patients.php" class="btn-reset">Reset</a>
            <?php endif; ?>
        </form>

    </div>

    <div class="table-wrapper">

        <table>

            <thead>
                <tr>
                    <th>PATIENT</th>
                    <th>PHONE</th>
                    <th>EMAIL</th>
                    <th>CLINIC</th>
                    <th>NOTES</th>
                    <th>DATE</th>
                    <th>TIME</th>
                    <th>STATUS</th>
                </tr>
            </thead>

            <tbody>

            <?php if(count($appointments) > 0): ?>

                <?php foreach($appointments as $a): ?>

                    <?php
                    $status = strtolower($a['status']);

                    if (!in_array($status, ['pending','approved','rejected','completed','cancelled'])) {
                        $status = 'pending';
                    }
                    ?>

                    <tr>

                        <td>
                            <strong><?php echo htmlspecialchars($a['patient_name']); ?></strong>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($a['phone']); ?>
                        </td>

                        <td>
                            <a href="mailto:<?php echo htmlspecialchars($a['email']); ?>" style="color:#0A7B6C; text-decoration:none;">
                                <?php echo htmlspecialchars($a['email']); ?>
                            </a>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($a['clinic_name']); ?>
                        </td>

                        <td>
                            <?php
                            echo $a['notes']
                                ? htmlspecialchars($a['notes'])
                                : '<span style="color:#94a3b8;">No notes</span>';
                            ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($a['appointment_date']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($a['appointment_time']); ?>
                        </td>

                        <td>
                            <span class="status <?php echo $status; ?>">
                                <?php echo strtoupper($status); ?>
                            </span>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8">
                        <div class="empty-state">
                            No appointments found.
                        </div>
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
