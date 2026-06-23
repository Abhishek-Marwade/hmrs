<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('employee');

$db  = getDB();
$eid = currentEmployeeId();
$pageTitle    = 'My Timesheets';
$pageSubtitle = 'Billable and actual hours by project';

$dateF = $_GET['date_from'] ?? date('Y-m-01');
$dateT = $_GET['date_to']   ?? date('Y-m-d');
$projF = trim($_GET['project'] ?? '');

$sql = "SELECT * FROM timesheets WHERE employee_id=? AND work_date BETWEEN ? AND ?";
$params = [$eid, $dateF, $dateT];
if ($projF) { $sql .= " AND project_code LIKE ?"; $params[] = "%$projF%"; }
$sql .= " ORDER BY work_date DESC";

$stmt = $db->prepare($sql); $stmt->execute($params);
$entries = $stmt->fetchAll();

$totalActual   = array_sum(array_column($entries, 'actual_hours'));
$totalBillable = array_sum(array_column($entries, 'billable_hours'));
$utilPct = $totalActual > 0 ? round(($totalBillable / $totalActual) * 100) : 0;

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>
<div class="filter-bar fade-in">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap">
    <input type="text" name="project"   class="search-input" placeholder="🔍 Project code…" value="<?= htmlspecialchars($projF) ?>" style="min-width:160px">
    <input type="date" name="date_from" class="form-control" value="<?= $dateF ?>">
    <input type="date" name="date_to"   class="form-control" value="<?= $dateT ?>">
    <button class="btn btn-primary" type="submit">Filter</button>
  </form>
  <a href="/hrms/timesheets/add.php" class="btn btn-primary" style="margin-left:auto"> Add Entry</a>
</div>

<div class="stat-grid fade-in" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
  <div class="stat-card"><div class="stat-icon cyan"></div><div><div class="stat-value"><?= round($totalActual,1) ?>h</div><div class="stat-label">Actual Hours</div></div></div>
  <div class="stat-card"><div class="stat-icon green"></div><div><div class="stat-value"><?= round($totalBillable,1) ?>h</div><div class="stat-label">Billable Hours</div></div></div>
  <div class="stat-card"><div class="stat-icon purple"></div><div>
    <div class="stat-value"><?= $utilPct ?>%</div>
    <div class="stat-label">Utilization</div>
    <div class="progress-bar"><div class="progress-fill blue" style="width:<?= $utilPct ?>%"></div></div>
  </div></div>
</div>

<div class="card fade-in">
  <div class="card-header"><div class="card-title">Timesheet Entries</div></div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Date</th><th>Project</th><th>Task</th><th>Tool</th><th>Actual</th><th>Billable</th><th>Util%</th></tr></thead>
      <tbody>
        <?php foreach($entries as $e):
          $u = $e['actual_hours'] > 0 ? round(($e['billable_hours']/$e['actual_hours'])*100) : 0;
        ?>
        <tr>
          <td><?= $e['work_date'] ?></td>
          <td><span class="badge badge-purple"><?= htmlspecialchars($e['project_code']) ?></span></td>
          <td><?= htmlspecialchars($e['task'] ?? '—') ?></td>
          <td style="color:var(--text-muted)"><?= htmlspecialchars($e['tool'] ?? '—') ?></td>
          <td><?= $e['actual_hours'] ?>h</td>
          <td><?= $e['billable_hours'] ?>h</td>
          <td>
            <span class="badge <?= $u>=80?'badge-green':($u>=50?'badge-orange':'badge-red') ?>"><?= $u ?>%</span>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($entries)): ?><tr><td colspan="7" style="text-align:center;color:var(--text-muted)">No entries found</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
