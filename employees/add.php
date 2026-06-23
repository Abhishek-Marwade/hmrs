<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$pageTitle = 'Add Employee';
$pageSubtitle = 'Create a new employee record';

$depts    = $db->query("SELECT * FROM departments ORDER BY dept_name")->fetchAll();
$managers = $db->query("SELECT e.id, e.name FROM employees e JOIN users u ON u.id=e.user_id WHERE u.role IN ('manager','hr') ORDER BY e.name")->fetchAll();

$errors = [];
$data   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'name'                 => trim($_POST['name'] ?? ''),
        'email'                => trim($_POST['email'] ?? ''),
        'phone'                => trim($_POST['phone'] ?? ''),
        'department_id'        => (int)($_POST['department_id'] ?? 0),
        'role'                 => trim($_POST['role'] ?? ''),
        'salary'               => (float)($_POST['salary'] ?? 0),
        'joining_date'         => $_POST['joining_date'] ?? '',
        'reporting_manager_id' => (int)($_POST['reporting_manager_id'] ?? 0) ?: null,
        'user_role'            => $_POST['user_role'] ?? 'employee',
        'password'             => $_POST['password'] ?? '',
    ];

    if (!$data['name'])  $errors[] = 'Name is required.';
    if (!$data['email']) $errors[] = 'Email is required.';
    if (!$data['password'] || strlen($data['password']) < 8) $errors[] = 'Password must be at least 8 characters.';

    if (empty($errors)) {
        // Create user account
        $hashed = password_hash($data['password'], PASSWORD_BCRYPT);
        $uStmt = $db->prepare("INSERT INTO users (email, password, role) VALUES (?, ?, ?)");
        $uStmt->execute([$data['email'], $hashed, $data['user_role']]);
        $userId = $db->lastInsertId();

        // Create employee record
        $eStmt = $db->prepare("INSERT INTO employees (user_id, name, email, phone, department_id, role, salary, joining_date, reporting_manager_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $eStmt->execute([
            $userId, $data['name'], $data['email'], $data['phone'],
            $data['department_id'] ?: null, $data['role'], $data['salary'],
            $data['joining_date'] ?: null, $data['reporting_manager_id']
        ]);

        flashSet('success', "Employee '{$data['name']}' added successfully!");
        header('Location: /hrms/employees/index.php');
        exit;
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
    <div class="card-title">New Employee</div>
    <a href="/hrms/employees/index.php" class="btn btn-secondary btn-sm">← Back</a>
  </div>
  <form method="POST">
    <div class="form-grid">
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input class="form-control" name="name" type="text" placeholder="John Doe" value="<?= htmlspecialchars($data['name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Email Address *</label>
        <input class="form-control" name="email" type="email" placeholder="john@company.com" value="<?= htmlspecialchars($data['email'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Phone Number</label>
        <input class="form-control" name="phone" type="text" placeholder="+91 9000000000" value="<?= htmlspecialchars($data['phone'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Department</label>
        <select class="form-control" name="department_id">
          <option value="">— Select Department —</option>
          <?php foreach($depts as $d): ?>
            <option value="<?= $d['id'] ?>" <?= ($data['department_id']??'')==$d['id']?'selected':'' ?>><?= htmlspecialchars($d['dept_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Job Title / Role</label>
        <input class="form-control" name="role" type="text" placeholder="Software Engineer" value="<?= htmlspecialchars($data['role'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Monthly Salary (₹)</label>
        <input class="form-control" name="salary" type="number" step="0.01" placeholder="50000" value="<?= htmlspecialchars($data['salary'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Joining Date</label>
        <input class="form-control" name="joining_date" type="date" value="<?= htmlspecialchars($data['joining_date'] ?? date('Y-m-d')) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Reporting Manager</label>
        <select class="form-control" name="reporting_manager_id">
          <option value="">— No Manager —</option>
          <?php foreach($managers as $m): ?>
            <option value="<?= $m['id'] ?>" <?= ($data['reporting_manager_id']??'')==$m['id']?'selected':'' ?>><?= htmlspecialchars($m['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">System Role *</label>
        <select class="form-control" name="user_role">
          <option value="employee" <?= ($data['user_role']??'employee')==='employee'?'selected':'' ?>>Employee</option>
          <option value="manager"  <?= ($data['user_role']??'')==='manager'?'selected':'' ?>>Manager</option>
          <option value="hr"       <?= ($data['user_role']??'')==='hr'?'selected':'' ?>>HR</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Initial Password *</label>
        <input class="form-control" name="password" type="password" placeholder="Min. 8 characters">
      </div>
    </div>
    <div class="form-actions">
      <a href="/hrms/employees/index.php" class="btn btn-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary">➕ Create Employee</button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
