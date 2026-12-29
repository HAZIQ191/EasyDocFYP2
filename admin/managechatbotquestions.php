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

// Handle Add Question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $questionText = trim($_POST['question_text'] ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($questionText !== '') {
        try {
            $stmt = $db->prepare("INSERT INTO chatbot_prompts (question_text, category, is_active) VALUES (?, ?, ?)");
            $stmt->execute([$questionText, $category !== '' ? $category : 'General', $isActive]);
            $_SESSION['flash_success'] = 'Suggested question added successfully.';
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to add question: ' . $e->getMessage();
        }
    } else {
        $_SESSION['flash_error'] = 'Question text cannot be empty.';
    }
    header("Location: managechatbotquestions.php");
    exit;
}

// Handle Edit Question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $promptId = (int)($_POST['prompt_id'] ?? 0);
    $questionText = trim($_POST['question_text'] ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($promptId > 0 && $questionText !== '') {
        try {
            $stmt = $db->prepare("UPDATE chatbot_prompts SET question_text = ?, category = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$questionText, $category !== '' ? $category : 'General', $isActive, $promptId]);
            $_SESSION['flash_success'] = 'Suggested question updated successfully.';
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to update question: ' . $e->getMessage();
        }
    } else {
        $_SESSION['flash_error'] = 'Invalid question details.';
    }
    header("Location: managechatbotquestions.php");
    exit;
}

// Handle Toggle Active/Inactive Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    $promptId = (int)($_POST['prompt_id'] ?? 0);
    $newStatus = (int)($_POST['new_status'] ?? 1);

    if ($promptId > 0) {
        try {
            $stmt = $db->prepare("UPDATE chatbot_prompts SET is_active = ? WHERE id = ?");
            $stmt->execute([$newStatus, $promptId]);
            $_SESSION['flash_success'] = 'Question status updated to ' . ($newStatus ? 'active' : 'inactive') . '.';
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to toggle status: ' . $e->getMessage();
        }
    }
    header("Location: managechatbotquestions.php");
    exit;
}

// Handle Delete Question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $promptId = (int)($_POST['prompt_id'] ?? 0);

    if ($promptId > 0) {
        try {
            $stmt = $db->prepare("DELETE FROM chatbot_prompts WHERE id = ?");
            $stmt->execute([$promptId]);
            $_SESSION['flash_success'] = 'Suggested question deleted successfully.';
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to delete question: ' . $e->getMessage();
        }
    }
    header("Location: managechatbotquestions.php");
    exit;
}

// Filters & Search
$statusFilter = $_GET['status'] ?? 'all';
$categoryFilter = trim($_GET['category'] ?? '');
$searchQuery = trim($_GET['search'] ?? '');

$whereClauses = [];
$params = [];

if ($statusFilter === 'active') {
    $whereClauses[] = "is_active = 1";
} elseif ($statusFilter === 'inactive') {
    $whereClauses[] = "is_active = 0";
}

if ($categoryFilter !== '') {
    $whereClauses[] = "category = ?";
    $params[] = $categoryFilter;
}

if ($searchQuery !== '') {
    $whereClauses[] = "(question_text LIKE ? OR category LIKE ?)";
    $like = '%' . $searchQuery . '%';
    $params[] = $like;
    $params[] = $like;
}

$whereSql = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

$stmt = $db->prepare("SELECT * FROM chatbot_prompts $whereSql ORDER BY id DESC");
$stmt->execute($params);
$prompts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Overall Counts
$totalCount = (int)$db->query("SELECT COUNT(*) FROM chatbot_prompts")->fetchColumn();
$activeCount = (int)$db->query("SELECT COUNT(*) FROM chatbot_prompts WHERE is_active = 1")->fetchColumn();
$inactiveCount = (int)$db->query("SELECT COUNT(*) FROM chatbot_prompts WHERE is_active = 0")->fetchColumn();

// Unique categories for filter dropdown
$categoriesStmt = $db->query("SELECT DISTINCT category FROM chatbot_prompts WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
$allCategories = $categoriesStmt->fetchAll(PDO::FETCH_COLUMN);

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$currentPage = 'chatbot';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage AI Chatbot Questions - EasyDoc Admin</title>
  <link rel="stylesheet" href="css/adminstyle.css">
  <style>
    .prompt-text {
      font-weight: 600;
      color: #0f172a;
      font-size: 14.5px;
      line-height: 1.4;
    }
    .form-group {
      margin-bottom: 18px;
    }
    .form-group label {
      display: block;
      font-size: 13px;
      font-weight: 700;
      color: #334155;
      margin-bottom: 6px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .form-control {
      width: 100%;
      padding: 11px 14px;
      border: 1px solid #d1d5db;
      border-radius: 10px;
      font-size: 14px;
      outline: none;
      transition: border-color 0.2s;
    }
    .form-control:focus {
      border-color: #0A7B6C;
    }
    .form-check {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 14px;
      color: #334155;
      cursor: pointer;
    }
    .form-check input[type="checkbox"] {
      width: 18px;
      height: 18px;
      cursor: pointer;
      accent-color: #0A7B6C;
    }
  </style>
</head>
<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="container">

  <!-- Header Card -->
  <div class="welcome-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
    <div>
      <h2>Manage AI Chatbot Questions</h2>
      <p>Add, edit, activate/deactivate, and delete suggested quick-ask questions that patients see in the AI chatbot.</p>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <button type="button" class="btn-filter" onclick="openAddModal()" style="display:inline-flex; align-items:center; gap:6px;">
        + Add Question
      </button>
      <a href="admindashboard.php" class="btn-reset" style="padding:10px 18px;">
        &larr; Back to Dashboard
      </a>
    </div>
  </div>

  <!-- Flash Alerts -->
  <?php if ($flashSuccess): ?>
    <div class="alert alert-success">
      &#10004; <?php echo htmlspecialchars($flashSuccess); ?>
    </div>
  <?php endif; ?>

  <?php if ($flashError): ?>
    <div class="alert alert-error">
      &#9888; <?php echo htmlspecialchars($flashError); ?>
    </div>
  <?php endif; ?>

  <!-- Stats Grid -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-title">Total Questions</div>
      <div class="stat-value"><?php echo $totalCount; ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-title">Active (Shown to Patients)</div>
      <div class="stat-value" style="color:#16A34A;"><?php echo $activeCount; ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-title">Inactive (Hidden)</div>
      <div class="stat-value" style="color:#64748b;"><?php echo $inactiveCount; ?></div>
    </div>
  </div>

  <!-- Filter & Search Toolbar -->
  <div class="top-actions">
    <form method="GET" action="managechatbotquestions.php" class="filter-form">
      <input
        type="text"
        name="search"
        class="search-input"
        placeholder="Search questions or category..."
        value="<?php echo htmlspecialchars($searchQuery); ?>"
      >

      <select name="status" class="filter-select">
        <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Status</option>
        <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active Only</option>
        <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive Only</option>
      </select>

      <select name="category" class="filter-select">
        <option value="">All Categories</option>
        <?php foreach ($allCategories as $cat): ?>
          <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $categoryFilter === $cat ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($cat); ?>
          </option>
        <?php endforeach; ?>
      </select>

      <button type="submit" class="btn-filter">Filter</button>

      <?php if ($searchQuery !== '' || $statusFilter !== 'all' || $categoryFilter !== ''): ?>
        <a href="managechatbotquestions.php" class="btn-reset">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <!-- Questions Table -->
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th style="width: 70px;">ID</th>
          <th>Suggested Question</th>
          <th style="width: 160px;">Category</th>
          <th style="width: 120px;">Status</th>
          <th style="width: 160px;">Created Date</th>
          <th style="width: 200px; text-align: center;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($prompts)): ?>
          <tr>
            <td colspan="6" class="empty-state">
              No suggested chatbot questions found matching your filter criteria.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($prompts as $p): ?>
            <tr>
              <td>#<?php echo (int)$p['id']; ?></td>
              <td>
                <div class="prompt-text">
                  "<?php echo htmlspecialchars($p['question_text']); ?>"
                </div>
              </td>
              <td>
                <span class="badge-count">
                  <?php echo htmlspecialchars($p['category'] ?? 'General'); ?>
                </span>
              </td>
              <td>
                <?php if ((int)$p['is_active'] === 1): ?>
                  <span class="badge badge-active">Active</span>
                <?php else: ?>
                  <span class="badge badge-inactive">Inactive</span>
                <?php endif; ?>
              </td>
              <td style="color:#64748b; font-size:13px;">
                <?php echo date('d M Y, h:i A', strtotime($p['created_at'])); ?>
              </td>
              <td>
                <div class="action-group" style="justify-content: center;">
                  <!-- Edit Button -->
                  <button
                    type="button"
                    class="action-btn btn-view"
                    onclick='openEditModal(<?php echo json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'
                  >
                    Edit
                  </button>

                  <!-- Toggle Active/Inactive Status -->
                  <form method="POST" action="managechatbotquestions.php" style="display:inline;">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="prompt_id" value="<?php echo (int)$p['id']; ?>">
                    <input type="hidden" name="new_status" value="<?php echo (int)$p['is_active'] === 1 ? 0 : 1; ?>">
                    <button
                      type="submit"
                      class="action-btn btn-toggle"
                      title="<?php echo (int)$p['is_active'] === 1 ? 'Disable this question' : 'Enable this question'; ?>"
                    >
                      <?php echo (int)$p['is_active'] === 1 ? 'Disable' : 'Enable'; ?>
                    </button>
                  </form>

                  <!-- Delete Button -->
                  <button
                    type="button"
                    class="action-btn btn-delete"
                    onclick="openDeleteModal(<?php echo (int)$p['id']; ?>, <?php echo htmlspecialchars(json_encode($p['question_text']), ENT_QUOTES, 'UTF-8'); ?>)"
                  >
                    Delete
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

</div>

<!-- Modal: Add Question -->
<div class="modal-overlay" id="addModal">
  <div class="modal-content" style="max-width: 540px;">
    <div class="modal-header">
      <h3>Add Suggested Question</h3>
      <button type="button" class="modal-close" onclick="closeModal('addModal')">&times;</button>
    </div>
    <form method="POST" action="managechatbotquestions.php">
      <input type="hidden" name="action" value="add">
      <div class="modal-body">
        <div class="form-group">
          <label for="addQuestionText">Question Text</label>
          <input
            type="text"
            id="addQuestionText"
            name="question_text"
            class="form-control"
            placeholder="e.g. When is my next appointment?"
            required
            maxlength="255"
          >
          <small style="color:#64748b; font-size:12px; margin-top:4px; display:block;">
            This question will appear as a clickable quick-ask button in the patient chatbot widget.
          </small>
        </div>

        <div class="form-group">
          <label for="addCategory">Category</label>
          <input
            type="text"
            id="addCategory"
            name="category"
            class="form-control"
            placeholder="e.g. Appointments, Booking, Services, Clinics"
            value="General"
            required
          >
        </div>

        <div class="form-group" style="margin-bottom:0;">
          <label class="form-check">
            <input type="checkbox" name="is_active" value="1" checked>
            <span>Active (Make this question visible to patients immediately)</span>
          </label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-reset" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn-filter">+ Add Question</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Edit Question -->
<div class="modal-overlay" id="editModal">
  <div class="modal-content" style="max-width: 540px;">
    <div class="modal-header">
      <h3>Edit Suggested Question</h3>
      <button type="button" class="modal-close" onclick="closeModal('editModal')">&times;</button>
    </div>
    <form method="POST" action="managechatbotquestions.php">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="prompt_id" id="editPromptId" value="0">
      <div class="modal-body">
        <div class="form-group">
          <label for="editQuestionText">Question Text</label>
          <input
            type="text"
            id="editQuestionText"
            name="question_text"
            class="form-control"
            required
            maxlength="255"
          >
        </div>

        <div class="form-group">
          <label for="editCategory">Category</label>
          <input
            type="text"
            id="editCategory"
            name="category"
            class="form-control"
            required
          >
        </div>

        <div class="form-group" style="margin-bottom:0;">
          <label class="form-check">
            <input type="checkbox" name="is_active" id="editIsActive" value="1">
            <span>Active (Visible to patients)</span>
          </label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-reset" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn-filter">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Confirm Delete -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal-content" style="max-width: 480px;">
    <div class="modal-header" style="background:#DC2626;">
      <h3>Confirm Deletion</h3>
      <button type="button" class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
    </div>
    <form method="POST" action="managechatbotquestions.php">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="prompt_id" id="deletePromptId" value="0">
      <div class="modal-body">
        <p style="font-size:15px; line-height:1.5; color:#1e293b;">
          Are you sure you want to permanently delete this suggested chatbot question?
        </p>
        <div style="background:#fef2f2; border-left:4px solid #ef4444; padding:12px 16px; border-radius:6px; margin-top:14px;">
          <strong id="deleteQuestionTitle" style="color:#991B1B; font-size:14px;"></strong>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-reset" onclick="closeModal('deleteModal')">Cancel</button>
        <button type="submit" class="btn-delete" style="padding:10px 20px; border-radius:10px;">Yes, Delete Question</button>
      </div>
    </form>
  </div>
</div>

<footer>
  &copy; <?php echo date('Y'); ?> EasyDoc. All rights reserved.
</footer>

<script>
function openAddModal() {
  document.getElementById('addModal').classList.add('open');
  document.getElementById('addQuestionText').focus();
}

function openEditModal(prompt) {
  document.getElementById('editPromptId').value = prompt.id;
  document.getElementById('editQuestionText').value = prompt.question_text || '';
  document.getElementById('editCategory').value = prompt.category || 'General';
  document.getElementById('editIsActive').checked = parseInt(prompt.is_active, 10) === 1;
  document.getElementById('editModal').classList.add('open');
  document.getElementById('editQuestionText').focus();
}

function openDeleteModal(promptId, questionText) {
  document.getElementById('deletePromptId').value = promptId;
  document.getElementById('deleteQuestionTitle').textContent = '"' + questionText + '"';
  document.getElementById('deleteModal').classList.add('open');
}

function closeModal(modalId) {
  document.getElementById(modalId).classList.remove('open');
}

// Close on backdrop click
document.querySelectorAll('.modal-overlay').forEach(function(overlay) {
  overlay.addEventListener('click', function(e) {
    if (e.target === overlay) {
      overlay.classList.remove('open');
    }
  });
});

// Close on Escape key
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(function(modal) {
      modal.classList.remove('open');
    });
  }
});
</script>

</body>
</html>
