<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$pageTitle    = 'All Timesheets';
$pageSubtitle = 'System-wide timesheet records';

$search  = trim($_GET['search'] ?? '');
$dateF   = $_GET['date_from'] ?? '';
$dateT   = $_GET['date_to']   ?? '';
$projF   = trim($_GET['project'] ?? '');

$sql = "SELECT t.*, e.name as emp_name, d.dept_name FROM timesheets t JOIN employees e ON e.id=t.employee_id LEFT JOIN departments d ON d.id=e.department_id WHERE 1=1";
$params = [];
if ($search) { $sql .= " AND e.name LIKE ?"; $params[] = "%$search%"; }
if ($dateF)  { $sql .= " AND t.work_date >= ?"; $params[] = $dateF; }
if ($dateT)  { $sql .= " AND t.work_date <= ?"; $params[] = $dateT; }
if ($projF)  { $sql .= " AND t.project_code LIKE ?"; $params[] = "%$projF%"; }
$sql .= " ORDER BY t.work_date DESC LIMIT 300";

$stmt = $db->prepare($sql); $stmt->execute($params);
$entries = $stmt->fetchAll();

$totalActual   = array_sum(array_column($entries, 'actual_hours'));
$totalBillable = array_sum(array_column($entries, 'billable_hours'));

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>
<div class="filter-bar fade-in">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;width:100%">
    <input type="text" name="search"    class="search-input" placeholder="🔍 Employee name…" value="<?= htmlspecialchars($search) ?>">
    <input type="text" name="project"   class="form-control" style="width:140px" placeholder="Project code" value="<?= htmlspecialchars($projF) ?>">
    <input type="date" name="date_from" class="form-control" style="width:160px" value="<?= $dateF ?>">
    <input type="date" name="date_to"   class="form-control" style="width:160px" value="<?= $dateT ?>">
    <button class="btn btn-primary" type="submit">Filter</button>
    <a href="/hrms/timesheets/hr_view.php" class="btn btn-secondary">Reset</a>
  </form>
</div>

<div class="stat-grid fade-in" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
  <div class="stat-card"><div class="stat-icon cyan"></div><div><div class="stat-value"><?= round($totalActual,1) ?>h</div><div class="stat-label">Total Actual Hours</div></div></div>
  <div class="stat-card"><div class="stat-icon green"></div><div><div class="stat-value"><?= round($totalBillable,1) ?>h</div><div class="stat-label">Total Billable Hours</div></div></div>
  <div class="stat-card"><div class="stat-icon blue"></div><div><div class="stat-value"><?= count($entries) ?></div><div class="stat-label">Entries</div></div></div>
</div>

<div class="card fade-in">
  <div class="card-header">
    <div class="card-title">Timesheet Records</div>
    <a href="/hrms/reports/export_csv.php?type=timesheets" class="btn btn-secondary btn-sm"> Export CSV</a>
  </div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Employee</th><th>Date</th><th>Project</th><th>Task</th><th>Tool</th><th>Actual</th><th>Billable</th></tr></thead>
      <tbody>
        <?php foreach($entries as $e): ?>
        <tr>
          <td>
            <div class="emp-cell">
              <div class="emp-avatar" style="width:28px;height:28px;font-size:10px"><?= initials($e['emp_name']) ?></div>
              <div class="emp-info"><div class="emp-name"><?= htmlspecialchars($e['emp_name']) ?></div></div>
            </div>
          </td>
          <td><?= $e['work_date'] ?></td>
          <td><span class="badge badge-purple"><?= htmlspecialchars($e['project_code']) ?></span></td>
          <td><?= htmlspecialchars($e['task'] ?? '—') ?></td>
          <td style="color:var(--text-muted)"><?= htmlspecialchars($e['tool'] ?? '—') ?></td>
          <td><?= $e['actual_hours'] ?>h</td>
          <td><?= $e['billable_hours'] ?>h</td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($entries)): ?><tr><td colspan="7" style="text-align:center;color:var(--text-muted)">No entries found</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
