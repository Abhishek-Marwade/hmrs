<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT e.*, u.role as user_role FROM employees e LEFT JOIN users u ON u.id=e.user_id WHERE e.id=?");
$stmt->execute([$id]);
$emp = $stmt->fetch();
if (!$emp) { flashSet('error','Employee not found'); header('Location: /hrms/employees/index.php'); exit; }

$pageTitle    = 'Edit Employee';
$pageSubtitle = 'Update employee record';
$depts    = $db->query("SELECT * FROM departments ORDER BY dept_name")->fetchAll();
$managers = $db->query("SELECT e.id, e.name FROM employees e JOIN users u ON u.id=e.user_id WHERE u.role IN ('manager','hr') ORDER BY e.name")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $deptId   = (int)($_POST['department_id'] ?? 0) ?: null;
    $role     = trim($_POST['role'] ?? '');
    $salary   = (float)($_POST['salary'] ?? 0);
    $joined   = $_POST['joining_date'] ?? '';
    $mgr      = (int)($_POST['reporting_manager_id'] ?? 0) ?: null;
    $userRole = $_POST['user_role'] ?? 'employee';

    if (!$name) $errors[] = 'Name is required.';

    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE employees SET name=?,phone=?,department_id=?,role=?,salary=?,joining_date=?,reporting_manager_id=? WHERE id=?");
        $stmt->execute([$name,$phone,$deptId,$role,$salary,$joined?:null,$mgr,$id]);

        if ($emp['user_id']) {
            $db->prepare("UPDATE users SET role=? WHERE id=?")->execute([$userRole,$emp['user_id']]);
        }

        // Optional password change
        $pw = $_POST['new_password'] ?? '';
        if (strlen($pw) >= 8 && $emp['user_id']) {
            $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($pw,PASSWORD_BCRYPT),$emp['user_id']]);
        }

        flashSet('success',"Employee updated successfully!");
        header('Location: /hrms/employees/index.php'); exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>
<?php foreach($errors as $e): ?>
  <div class="alert alert-error"><span></span> <?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<div class="card fade-in">
  <div class="card-header">
    <div class="card-title">Edit: <?= htmlspecialchars($emp['name']) ?></div>
    <a href="/hrms/employees/index.php" class="btn btn-secondary btn-sm">← Back</a>
  </div>
  <form method="POST">
    <div class="form-grid">
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input class="form-control" name="name" type="text" value="<?= htmlspecialchars($emp['name']) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Email (read-only)</label>
        <input class="form-control" type="email" value="<?= htmlspecialchars($emp['email']) ?>" disabled>
      </div>
      <div class="form-group">
        <label class="form-label">Phone</label>
        <input class="form-control" name="phone" type="text" value="<?= htmlspecialchars($emp['phone'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Department</label>
        <select class="form-control" name="department_id">
          <option value="">— None —</option>
          <?php foreach($depts as $d): ?>
            <option value="<?= $d['id'] ?>" <?= $emp['department_id']==$d['id']?'selected':'' ?>><?= htmlspecialchars($d['dept_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Job Title</label>
        <input class="form-control" name="role" type="text" value="<?= htmlspecialchars($emp['role'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Monthly Salary (₹)</label>
        <input class="form-control" name="salary" type="number" step="0.01" value="<?= $emp['salary'] ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Joining Date</label>
        <input class="form-control" name="joining_date" type="date" value="<?= $emp['joining_date'] ?? '' ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Reporting Manager</label>
        <select class="form-control" name="reporting_manager_id">
          <option value="">— None —</option>
          <?php foreach($managers as $m): if($m['id']==$id) continue; ?>
            <option value="<?= $m['id'] ?>" <?= $emp['reporting_manager_id']==$m['id']?'selected':'' ?>><?= htmlspecialchars($m['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">System Role</label>
        <select class="form-control" name="user_role">
          <option value="employee" <?= $emp['user_role']==='employee'?'selected':'' ?>>Employee</option>
          <option value="manager"  <?= $emp['user_role']==='manager'?'selected':'' ?>>Manager</option>
          <option value="hr"       <?= $emp['user_role']==='hr'?'selected':'' ?>>HR</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">New Password (leave blank to keep)</label>
        <input class="form-control" name="new_password" type="password" placeholder="Min. 8 chars">
      </div>
    </div>
    <div class="form-actions">
      <a href="/hrms/employees/index.php" class="btn btn-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary">💾 Save Changes</button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
