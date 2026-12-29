<?php
$currentPage = $currentPage ?? 'dashboard';
$adminName = htmlspecialchars($_SESSION['user_name'] ?? 'Admin');
?>
<header>
  <div>
    <h1>Administrator Dashboard</h1>
    <p>Welcome back, <?php echo $adminName; ?> !</p>
  </div>

  <nav>
    <a href="admindashboard.php" class="<?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
    <a href="patients.php" class="<?php echo $currentPage === 'patients' ? 'active' : ''; ?>">Patients</a>
    <a href="manageclinics.php" class="<?php echo $currentPage === 'clinics' ? 'active' : ''; ?>">Clinics</a>
    <a href="managechatbotquestions.php" class="<?php echo $currentPage === 'chatbot' ? 'active' : ''; ?>">AI Chatbot Questions</a>
    <a href="../logout.php">Logout</a>
  </nav>
</header>
