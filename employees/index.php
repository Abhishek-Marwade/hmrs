<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$pageTitle = 'Employees';
$pageSubtitle = 'Manage all employees';

$search = trim($_GET['search'] ?? '');
$deptFilter = $_GET['dept'] ?? '';

$sql = "SELECT e.*, d.dept_name, m.name as manager_name FROM employees e
        LEFT JOIN departments d ON d.id=e.department_id
        LEFT JOIN employees m ON m.id=e.reporting_manager_id
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (e.name LIKE ? OR e.email LIKE ? OR e.role LIKE ?)";
    $params = array_merge($params, ["%$search%","%$search%","%$search%"]);
}
if ($deptFilter) {
    $sql .= " AND e.department_id=?";
    $params[] = $deptFilter;
}
$sql .= " ORDER BY e.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$employees = $stmt->fetchAll();

$depts = $db->query("SELECT * FROM departments ORDER BY dept_name")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>

<div class="card-header mb-4" style="display:flex;align-items:center;justify-content:space-between">
  <div></div>
  <a href="/hrms/employees/add.php" class="btn btn-primary">➕ Add Employee</a>
</div>

<div class="filter-bar">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;width:100%">
    <input type="text" name="search" class="search-input" placeholder="🔍 Search by name, email, role…" value="<?= htmlspecialchars($search) ?>">
    <select name="dept" class="form-control" style="width:200px">
      <option value="">All Departments</option>
      <?php foreach($depts as $d): ?>
        <option value="<?= $d['id'] ?>" <?= $deptFilter==$d['id']?'selected':'' ?>><?= htmlspecialchars($d['dept_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-primary" type="submit">Filter</button>
    <a href="/hrms/employees/index.php" class="btn btn-secondary">Reset</a>
  </form>
</div>

<div class="card fade-in">
  <div class="card-header">
    <div class="card-title">All Employees <span class="badge badge-blue" style="margin-left:8px"><?= count($employees) ?></span></div>
  </div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead>
        <tr>
          <th>Employee</th><th>Department</th><th>Role</th>
          <th>Salary</th><th>Manager</th><th>Joined</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($employees as $e): ?>
        <tr>
          <td>
            <div class="emp-cell">
              <div class="emp-avatar"><?= initials($e['name']) ?></div>
              <div class="emp-info">
                <div class="emp-name"><?= htmlspecialchars($e['name']) ?></div>
                <div class="emp-role"><?= htmlspecialchars($e['email']) ?></div>
              </div>
            </div>
          </td>
          <td><?= htmlspecialchars($e['dept_name'] ?? '—') ?></td>
          <td><span class="badge badge-blue"><?= htmlspecialchars($e['role'] ?? '') ?></span></td>
          <td>₹<?= number_format($e['salary'],0) ?></td>
          <td><?= htmlspecialchars($e['manager_name'] ?? '—') ?></td>
          <td><?= $e['joining_date'] ?? '—' ?></td>
          <td>
            <div style="display:flex;gap:6px">
              <a href="/hrms/employees/view.php?id=<?= $e['id'] ?>"   class="btn btn-secondary btn-sm">👁</a>
              <a href="/hrms/employees/edit.php?id=<?= $e['id'] ?>"   class="btn btn-secondary btn-sm">✏️</a>
              <a href="/hrms/employees/delete.php?id=<?= $e['id'] ?>" class="btn btn-danger btn-sm"
                 onclick="return confirm('Delete this employee?')">🗑</a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($employees)): ?>
        <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:40px">No employees found</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
