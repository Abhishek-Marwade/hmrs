<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$pageTitle    = 'Departments';
$pageSubtitle = 'Manage company departments';

$depts = $db->query("SELECT d.*, COUNT(e.id) as emp_count FROM departments d LEFT JOIN employees e ON e.department_id=d.id GROUP BY d.id,d.dept_name ORDER BY d.dept_name")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>
<div style="display:flex;justify-content:flex-end;margin-bottom:16px">
  <a href="/hrms/departments/add.php" class="btn btn-primary">➕ Add Department</a>
</div>

<div class="card fade-in">
  <div class="card-header">
    <div class="card-title">All Departments <span class="badge badge-blue" style="margin-left:8px"><?= count($depts) ?></span></div>
  </div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>#</th><th>Department Name</th><th>Employee Count</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($depts as $i => $d): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td style="font-weight:600;color:var(--text-primary)"><?= htmlspecialchars($d['dept_name']) ?></td>
          <td><span class="badge badge-blue"><?= $d['emp_count'] ?> employees</span></td>
          <td>
            <a href="/hrms/departments/add.php?edit=<?= $d['id'] ?>" class="btn btn-secondary btn-sm">✏️ Edit</a>
            <?php if($d['emp_count']==0): ?>
            <a href="/hrms/departments/delete.php?id=<?= $d['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this department?')">🗑</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
