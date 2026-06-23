<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('manager');

$db  = getDB();
$mid = currentEmployeeId();
$pageTitle    = 'Team Timesheets';
$pageSubtitle = 'Project hours for your team';

$teamStmt = $db->prepare("SELECT id,name FROM employees WHERE reporting_manager_id=?");
$teamStmt->execute([$mid]);
$teamMembers = $teamStmt->fetchAll();
$teamIds = array_column($teamMembers, 'id');
$ph = $teamIds ? implode(',', array_fill(0, count($teamIds), '?')) : '0';

$empFilter = (int)($_GET['emp']     ?? 0);
$projFilter = trim($_GET['project'] ?? '');
$dateF      = $_GET['date_from']    ?? date('Y-m-01');
$dateT      = $_GET['date_to']      ?? date('Y-m-d');

$entries = [];
if ($teamIds) {
    $sql = "SELECT t.*, e.name as emp_name FROM timesheets t JOIN employees e ON e.id=t.employee_id WHERE t.employee_id IN ($ph) AND t.work_date BETWEEN ? AND ?";
    $params = [...$teamIds, $dateF, $dateT];
    if ($empFilter)  { $sql .= " AND t.employee_id=?"; $params[] = $empFilter; }
    if ($projFilter) { $sql .= " AND t.project_code LIKE ?"; $params[] = "%$projFilter%"; }
    $sql .= " ORDER BY t.work_date DESC";
    $stmt = $db->prepare($sql); $stmt->execute($params);
    $entries = $stmt->fetchAll();
}

$totalActual   = array_sum(array_column($entries, 'actual_hours'));
$totalBillable = array_sum(array_column($entries, 'billable_hours'));
$utilPct = $totalActual > 0 ? round(($totalBillable / $totalActual) * 100) : 0;

require_once __DIR__ . '/../includes/header.php';
?>
<div class="stat-grid fade-in" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
  <div class="stat-card"><div class="stat-icon cyan"></div><div><div class="stat-value"><?= round($totalActual,1) ?>h</div><div class="stat-label">Actual Hours</div></div></div>
  <div class="stat-card"><div class="stat-icon green"></div><div><div class="stat-value"><?= round($totalBillable,1) ?>h</div><div class="stat-label">Billable Hours</div></div></div>
  <div class="stat-card"><div class="stat-icon purple"></div><div><div class="stat-value"><?= $utilPct ?>%</div><div class="stat-label">Team Utilization</div></div></div>
</div>

<div class="filter-bar fade-in">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap">
    <select name="emp" class="form-control" style="width:180px">
      <option value="">All Members</option>
      <?php foreach($teamMembers as $m): ?>
        <option value="<?= $m['id'] ?>" <?= $empFilter==$m['id']?'selected':'' ?>><?= htmlspecialchars($m['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="project"   class="form-control" style="width:130px" placeholder="Project…" value="<?= htmlspecialchars($projFilter) ?>">
    <input type="date" name="date_from" class="form-control" value="<?= $dateF ?>">
    <input type="date" name="date_to"   class="form-control" value="<?= $dateT ?>">
    <button class="btn btn-primary" type="submit">Filter</button>
  </form>
</div>

<div class="card fade-in">
  <div class="card-header"><div class="card-title">Team Timesheets <span class="badge badge-blue" style="margin-left:8px"><?= count($entries) ?></span></div></div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Employee</th><th>Date</th><th>Project</th><th>Task</th><th>Actual</th><th>Billable</th><th>Util%</th></tr></thead>
      <tbody>
        <?php foreach($entries as $e):
          $u = $e['actual_hours'] > 0 ? round(($e['billable_hours']/$e['actual_hours'])*100) : 0;
        ?>
        <tr>
          <td><?= htmlspecialchars($e['emp_name']) ?></td>
          <td><?= $e['work_date'] ?></td>
          <td><span class="badge badge-purple"><?= htmlspecialchars($e['project_code']) ?></span></td>
          <td><?= htmlspecialchars($e['task'] ?? '—') ?></td>
          <td><?= $e['actual_hours'] ?>h</td>
          <td><?= $e['billable_hours'] ?>h</td>
          <td><span class="badge <?= $u>=80?'badge-green':($u>=50?'badge-orange':'badge-red') ?>"><?= $u ?>%</span></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($entries)): ?><tr><td colspan="7" style="text-align:center;color:var(--text-muted)">No timesheet entries found</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
