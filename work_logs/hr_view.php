<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$pageTitle    = 'All Work Logs';
$pageSubtitle = 'System-wide work log records';

$search = trim($_GET['search'] ?? '');
$dateF  = $_GET['date_from'] ?? '';
$dateT  = $_GET['date_to']   ?? '';
$statusF= $_GET['status']    ?? '';

$sql = "SELECT wl.*, e.name as emp_name, d.dept_name FROM work_logs wl JOIN employees e ON e.id=wl.employee_id LEFT JOIN departments d ON d.id=e.department_id WHERE 1=1";
$params = [];
if ($search)  { $sql .= " AND (e.name LIKE ? OR wl.task_title LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($dateF)   { $sql .= " AND wl.work_date >= ?"; $params[] = $dateF; }
if ($dateT)   { $sql .= " AND wl.work_date <= ?"; $params[] = $dateT; }
if ($statusF) { $sql .= " AND wl.status=?"; $params[] = $statusF; }
$sql .= " ORDER BY wl.work_date DESC LIMIT 300";

$stmt = $db->prepare($sql); $stmt->execute($params);
$logs = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>
<div class="filter-bar fade-in">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;width:100%">
    <input type="text" name="search"    class="search-input" placeholder="🔍 Employee or task…" value="<?= htmlspecialchars($search) ?>">
    <input type="date" name="date_from" class="form-control" style="width:160px" value="<?= $dateF ?>">
    <input type="date" name="date_to"   class="form-control" style="width:160px" value="<?= $dateT ?>">
    <select name="status" class="form-control" style="width:150px">
      <option value="">All Statuses</option>
      <option value="in-progress" <?= $statusF==='in-progress'?'selected':'' ?>>In Progress</option>
      <option value="completed"   <?= $statusF==='completed'?'selected':'' ?>>Completed</option>
      <option value="blocked"     <?= $statusF==='blocked'?'selected':'' ?>>Blocked</option>
    </select>
    <button class="btn btn-primary" type="submit">Filter</button>
    <a href="/hrms/work_logs/hr_view.php" class="btn btn-secondary">Reset</a>
  </form>
</div>
<div class="card fade-in">
  <div class="card-header">
    <div class="card-title">Work Logs <span class="badge badge-blue" style="margin-left:8px"><?= count($logs) ?></span></div>
    <a href="/hrms/reports/export_csv.php?type=worklogs" class="btn btn-secondary btn-sm"> Export CSV</a>
  </div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Employee</th><th>Date</th><th>Task</th><th>Hours</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach($logs as $l): ?>
        <tr>
          <td>
            <div class="emp-cell">
              <div class="emp-avatar" style="width:28px;height:28px;font-size:10px"><?= initials($l['emp_name']) ?></div>
              <div class="emp-info"><div class="emp-name"><?= htmlspecialchars($l['emp_name']) ?></div><div class="emp-role"><?= htmlspecialchars($l['dept_name'] ?? '') ?></div></div>
            </div>
          </td>
          <td><?= $l['work_date'] ?></td>
          <td style="font-weight:500;color:var(--text-primary)"><?= htmlspecialchars($l['task_title']) ?></td>
          <td><?= $l['hours_worked'] ?>h</td>
          <td><?php $bc = match($l['status']){'completed'=>'green','blocked'=>'red',default=>'orange'}; ?>
            <span class="badge badge-<?= $bc ?>"><?= ucfirst($l['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($logs)): ?><tr><td colspan="5" style="text-align:center;color:var(--text-muted)">No logs found</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
