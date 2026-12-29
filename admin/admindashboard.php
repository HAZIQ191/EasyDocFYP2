<?php
require_once __DIR__ . '/../config/db.php';

startSecureSession();

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$adminName = htmlspecialchars($_SESSION['user_name'] ?? 'Admin');

$db = getDB();
$totalPatients = 0;
$totalClinics = 0;
$activeClinics = 0;
$disabledClinics = 0;
$totalDoctors = 0;
$activeDoctors = 0;
$totalAppointments = 0;
$pendingAppointments = 0;
$approvedAppointments = 0;
$completedAppointments = 0;
$rejectedCancelledAppointments = 0;
$recentAppointments = [];

try {
    $totalPatients = (int)$db->query("SELECT COUNT(*) FROM patients")->fetchColumn();

    $clinicStats = $db->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN COALESCE(is_active, 1) = 1 THEN 1 ELSE 0 END) AS active_count,
            SUM(CASE WHEN COALESCE(is_active, 1) = 0 THEN 1 ELSE 0 END) AS disabled_count
        FROM clinics
    ")->fetch(PDO::FETCH_ASSOC);
    if ($clinicStats) {
        $totalClinics = (int)($clinicStats['total'] ?? 0);
        $activeClinics = (int)($clinicStats['active_count'] ?? 0);
        $disabledClinics = (int)($clinicStats['disabled_count'] ?? 0);
    }

    $doctorStats = $db->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN COALESCE(is_active, 1) = 1 THEN 1 ELSE 0 END) AS active_count
        FROM doctors
    ")->fetch(PDO::FETCH_ASSOC);
    if ($doctorStats) {
        $totalDoctors = (int)($doctorStats['total'] ?? 0);
        $activeDoctors = (int)($doctorStats['active_count'] ?? 0);
    }

    $apptStats = $db->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN LOWER(status) = 'pending' THEN 1 ELSE 0 END) AS pending_count,
            SUM(CASE WHEN LOWER(status) = 'approved' THEN 1 ELSE 0 END) AS approved_count,
            SUM(CASE WHEN LOWER(status) = 'completed' THEN 1 ELSE 0 END) AS completed_count,
            SUM(CASE WHEN LOWER(status) IN ('rejected', 'cancelled') THEN 1 ELSE 0 END) AS rejected_cancelled_count
        FROM appointments
    ")->fetch(PDO::FETCH_ASSOC);
    if ($apptStats) {
        $totalAppointments = (int)($apptStats['total'] ?? 0);
        $pendingAppointments = (int)($apptStats['pending_count'] ?? 0);
        $approvedAppointments = (int)($apptStats['approved_count'] ?? 0);
        $completedAppointments = (int)($apptStats['completed_count'] ?? 0);
        $rejectedCancelledAppointments = (int)($apptStats['rejected_cancelled_count'] ?? 0);
    }

    $recentStmt = $db->query("
        SELECT
            a.id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            p.full_name AS patient_name,
            c.name AS clinic_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN clinics c ON a.clinic_id = c.id
        ORDER BY a.created_at DESC, a.id DESC
        LIMIT 5
    ");
    $recentAppointments = $recentStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Admin dashboard query error: " . $e->getMessage());
}

$currentPage = 'dashboard';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard - EasyDoc</title>
  <link rel="stylesheet" href="css/adminstyle.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .stat-card-link {
      text-decoration: none;
      color: inherit;
      display: block;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .stat-card-link:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 22px rgba(10, 123, 108, 0.12);
    }
    .stat-sub {
      margin-top: 8px;
      font-size: 12.5px;
      color: #64748b;
      font-weight: 500;
    }
    .stat-sub span.highlight-active {
      color: #16A34A;
      font-weight: 600;
    }
    .stat-sub span.highlight-disabled {
      color: #DC2626;
      font-weight: 600;
    }
    .stat-sub span.highlight-pending {
      color: #D97706;
      font-weight: 600;
    }
    .dashboard-middle-grid {
      display: grid;
      grid-template-columns: 1fr 1.6fr;
      gap: 24px;
      margin-bottom: 30px;
    }
    .panel-card {
      background: white;
      border-radius: 16px;
      padding: 24px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.06);
      display: flex;
      flex-direction: column;
    }
    .panel-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 18px;
    }
    .panel-header h3 {
      margin: 0;
      font-size: 18px;
      color: #0f172a;
    }
    .panel-link {
      font-size: 13px;
      font-weight: 600;
      color: #0A7B6C;
      text-decoration: none;
    }
    .panel-link:hover {
      text-decoration: underline;
    }
    .chart-wrapper {
      position: relative;
      height: 230px;
      width: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .chart-legend-summary {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px 16px;
      margin-top: 16px;
      padding-top: 14px;
      border-top: 1px solid #f1f5f9;
      font-size: 12.5px;
      color: #475569;
    }
    .legend-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .legend-label {
      display: flex;
      align-items: center;
      gap: 7px;
    }
    .legend-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      display: inline-block;
    }
    .compact-table-wrapper {
      overflow-x: auto;
    }
    .compact-table {
      width: 100%;
      border-collapse: collapse;
    }
    .compact-table th {
      padding: 10px 12px;
      font-size: 11.5px;
      background: #f8fafc;
      color: #475569;
      text-transform: uppercase;
      letter-spacing: 0.4px;
    }
    .compact-table td {
      padding: 12px;
      font-size: 13.5px;
      border-top: 1px solid #f1f5f9;
    }
    .action-card {
      display: flex;
      flex-direction: column;
      gap: 6px;
      border: 1px solid transparent;
      transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .action-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 10px 24px rgba(10, 123, 108, 0.12);
      border-color: rgba(10, 123, 108, 0.2);
    }
    .action-card-header {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 4px;
    }
    .action-icon {
      width: 36px;
      height: 36px;
      border-radius: 10px;
      background: rgba(10, 123, 108, 0.1);
      color: #0A7B6C;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }
    .action-card h4 {
      margin: 0;
    }
    .action-card p {
      font-size: 13.5px;
      color: #64748b;
      line-height: 1.45;
    }
    @media (max-width: 960px) {
      .dashboard-middle-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="container">

  <div class="welcome-card">
    <h2>System Overview</h2>
    <p>
      Monitor clinics, doctors, appointments, and overall EasyDoc system activity.
    </p>
  </div>

  <div class="stats-grid">

    <a href="patients.php" class="stat-card stat-card-link">
      <div class="stat-title">Total Patients</div>
      <div class="stat-value"><?php echo $totalPatients; ?></div>
      <div class="stat-sub">Registered patient accounts</div>
    </a>

    <a href="manageclinics.php" class="stat-card stat-card-link">
      <div class="stat-title">Total Clinics</div>
      <div class="stat-value"><?php echo $totalClinics; ?></div>
      <div class="stat-sub">
        <span class="highlight-active"><?php echo $activeClinics; ?> Active</span> &bull;
        <span class="highlight-disabled"><?php echo $disabledClinics; ?> Disabled</span>
      </div>
    </a>

    <a href="manageclinics.php" class="stat-card stat-card-link">
      <div class="stat-title">Total Doctors</div>
      <div class="stat-value"><?php echo $totalDoctors; ?></div>
      <div class="stat-sub">
        <span class="highlight-active"><?php echo $activeDoctors; ?> Active</span> across clinics
      </div>
    </a>

    <a href="patients.php" class="stat-card stat-card-link">
      <div class="stat-title">Appointments</div>
      <div class="stat-value"><?php echo $totalAppointments; ?></div>
      <div class="stat-sub">
        <span class="highlight-pending"><?php echo $pendingAppointments; ?> Pending</span> review
      </div>
    </a>

  </div>

  <!-- Middle Section: Chart & Recent Appointments -->
  <div class="dashboard-middle-grid">

    <!-- Left Column: Appointment Status Doughnut Chart -->
    <div class="panel-card">
      <div class="panel-header">
        <h3>Appointment Status</h3>
        <span style="font-size:12px; color:#64748b;">Total: <?php echo $totalAppointments; ?></span>
      </div>

      <div class="chart-wrapper">
        <canvas id="appointmentStatusChart"></canvas>
      </div>

      <div class="chart-legend-summary">
        <div class="legend-item">
          <span class="legend-label"><span class="legend-dot" style="background:#D97706;"></span> Pending</span>
          <strong><?php echo $pendingAppointments; ?></strong>
        </div>
        <div class="legend-item">
          <span class="legend-label"><span class="legend-dot" style="background:#0284C7;"></span> Approved</span>
          <strong><?php echo $approvedAppointments; ?></strong>
        </div>
        <div class="legend-item">
          <span class="legend-label"><span class="legend-dot" style="background:#16A34A;"></span> Completed</span>
          <strong><?php echo $completedAppointments; ?></strong>
        </div>
        <div class="legend-item">
          <span class="legend-label"><span class="legend-dot" style="background:#DC2626;"></span> Rejected / Cancelled</span>
          <strong><?php echo $rejectedCancelledAppointments; ?></strong>
        </div>
      </div>
    </div>

    <!-- Right Column: Recent Appointments -->
    <div class="panel-card">
      <div class="panel-header">
        <h3>Recent Appointments</h3>
        <a href="patients.php" class="panel-link">View All &rarr;</a>
      </div>

      <div class="compact-table-wrapper">
        <table class="compact-table">
          <thead>
            <tr>
              <th>Patient</th>
              <th>Clinic</th>
              <th>Date</th>
              <th>Time</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentAppointments)): ?>
              <tr>
                <td colspan="5" style="text-align:center; padding:30px; color:#64748b;">
                  No appointments recorded yet.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($recentAppointments as $appt): ?>
                <?php
                  $statusLower = strtolower(trim((string)$appt['status']));
                  $badgeClass = 'pending';
                  if ($statusLower === 'approved') $badgeClass = 'approved';
                  elseif ($statusLower === 'completed') $badgeClass = 'completed';
                  elseif ($statusLower === 'rejected' || $statusLower === 'cancelled') $badgeClass = 'rejected';
                ?>
                <tr>
                  <td style="font-weight:600; color:#0f172a;">
                    <?php echo htmlspecialchars($appt['patient_name']); ?>
                  </td>
                  <td style="color:#475569;">
                    <?php echo htmlspecialchars($appt['clinic_name']); ?>
                  </td>
                  <td style="white-space:nowrap;">
                    <?php echo date('d M Y', strtotime($appt['appointment_date'])); ?>
                  </td>
                  <td style="white-space:nowrap;">
                    <?php echo date('g:i A', strtotime($appt['appointment_time'])); ?>
                  </td>
                  <td>
                    <span class="status <?php echo $badgeClass; ?>">
                      <?php echo ucfirst($statusLower); ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>

  <div class="section">
    <h3>Quick Actions</h3>

    <div class="action-grid">

      <a href="patients.php" class="action-card">
        <div class="action-card-header">
          <div class="action-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
          <h4>Patients</h4>
        </div>
        <p>View patients' information across all clinics.</p>
      </a>

      <a href="manageclinics.php" class="action-card">
        <div class="action-card-header">
          <div class="action-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01"/><path d="M9 12v.01"/><path d="M9 15v.01"/><path d="M9 18v.01"/></svg>
          </div>
          <h4>Manage Clinics</h4>
        </div>
        <p>View, disable, or delete clinic accounts and details.</p>
      </a>

      <a href="managechatbotquestions.php" class="action-card">
        <div class="action-card-header">
          <div class="action-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          </div>
          <h4>Chatbot Questions</h4>
        </div>
        <p>Add, edit, toggle, or delete suggested questions for the AI chatbot.</p>
      </a>

    </div>
  </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const ctx = document.getElementById('appointmentStatusChart');
  if (!ctx) return;

  const dataValues = [
    <?php echo $pendingAppointments; ?>,
    <?php echo $approvedAppointments; ?>,
    <?php echo $completedAppointments; ?>,
    <?php echo $rejectedCancelledAppointments; ?>
  ];

  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: ['Pending', 'Approved', 'Completed', 'Rejected / Cancelled'],
      datasets: [{
        data: dataValues,
        backgroundColor: ['#D97706', '#0284C7', '#16A34A', '#DC2626'],
        borderColor: '#ffffff',
        borderWidth: 3,
        hoverOffset: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '66%',
      plugins: {
        legend: {
          display: false
        },
        tooltip: {
          backgroundColor: '#0f172a',
          padding: 10,
          cornerRadius: 8,
          callbacks: {
            label: function(context) {
              const label = context.label || '';
              const value = context.parsed || 0;
              return ' ' + label + ': ' + value;
            }
          }
        }
      }
    }
  });
});
</script>

</body>
</html>
