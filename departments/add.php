<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db   = getDB();
$editId = (int)($_GET['edit'] ?? 0);
$dept = null;

if ($editId) {
    $stmt = $db->prepare("SELECT * FROM departments WHERE id=?");
    $stmt->execute([$editId]);
    $dept = $stmt->fetch();
}

$pageTitle    = $dept ? 'Edit Department' : 'Add Department';
$pageSubtitle = $dept ? "Editing: {$dept['dept_name']}" : 'Create a new department';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['dept_name'] ?? '');
    if (!$name) $errors[] = 'Department name is required.';

    if (empty($errors)) {
        if ($editId) {
            $db->prepare("UPDATE departments SET dept_name=? WHERE id=?")->execute([$name,$editId]);
            flashSet('success',"Department updated.");
        } else {
            $db->prepare("INSERT INTO departments (dept_name) VALUES (?)")->execute([$name]);
            flashSet('success',"Department '$name' created.");
        }
        header('Location: /hrms/departments/index.php'); exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<?php foreach($errors as $e): ?><div class="alert alert-error"><span></span> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
<div class="card fade-in" style="max-width:480px">
  <div class="card-header">
    <div class="card-title"><?= $pageTitle ?></div>
    <a href="/hrms/departments/index.php" class="btn btn-secondary btn-sm">← Back</a>
  </div>
  <form method="POST">
    <div class="form-group" style="margin-bottom:20px">
      <label class="form-label">Department Name *</label>
      <input class="form-control" name="dept_name" type="text" placeholder="e.g. Engineering"
             value="<?= htmlspecialchars($dept['dept_name'] ?? $_POST['dept_name'] ?? '') ?>" required>
    </div>
    <div class="form-actions">
      <a href="/hrms/departments/index.php" class="btn btn-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary">💾 <?= $editId ? 'Update' : 'Create' ?></button>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
