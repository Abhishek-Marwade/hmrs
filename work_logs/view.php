<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('employee');

$db  = getDB();
$eid = currentEmployeeId();
$pageTitle    = 'My Work Logs';
$pageSubtitle = 'Daily task and work history';

$dateF = $_GET['date_from'] ?? date('Y-m-01');
$dateT = $_GET['date_to']   ?? date('Y-m-d');

$stmt = $db->prepare("SELECT * FROM work_logs WHERE employee_id=? AND work_date BETWEEN ? AND ? ORDER BY work_date DESC, id DESC");
$stmt->execute([$eid, $dateF, $dateT]);
$logs = $stmt->fetchAll();

$totalHours = array_sum(array_column($logs, 'hours_worked'));

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>
<div class="filter-bar fade-in">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap">
    <input type="date" name="date_from" class="form-control" value="<?= $dateF ?>">
    <input type="date" name="date_to"   class="form-control" value="<?= $dateT ?>">
    <button class="btn btn-primary" type="submit">Filter</button>
  </form>
  <a href="/hrms/work_logs/add.php" class="btn btn-primary" style="margin-left:auto"> Add Log</a>
</div>

<div class="stat-grid fade-in" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
  <div class="stat-card"><div class="stat-icon blue"></div><div><div class="stat-value"><?= count($logs) ?></div><div class="stat-label">Total Entries</div></div></div>
  <div class="stat-card"><div class="stat-icon cyan"></div><div><div class="stat-value"><?= round($totalHours,1) ?>h</div><div class="stat-label">Total Hours</div></div></div>
  <div class="stat-card"><div class="stat-icon green"></div><div><div class="stat-value"><?= count(array_filter($logs,fn($l)=>$l['status']==='completed')) ?></div><div class="stat-label">Completed</div></div></div>
</div>

<div class="card fade-in">
  <div class="card-header"><div class="card-title">Work Log Entries</div></div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Date</th><th>Task</th><th>Description</th><th>Hours</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach($logs as $l): ?>
        <tr>
          <td><?= $l['work_date'] ?></td>
          <td style="font-weight:600;color:var(--text-primary)"><?= htmlspecialchars($l['task_title']) ?></td>
          <td style="max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--text-muted)"><?= htmlspecialchars($l['description'] ?? '—') ?></td>
          <td><?= $l['hours_worked'] ?>h</td>
          <td><?php $bc = match($l['status']){'completed'=>'green','blocked'=>'red',default=>'orange'}; ?>
            <span class="badge badge-<?= $bc ?>"><?= ucfirst($l['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($logs)): ?><tr><td colspan="5" style="text-align:center;color:var(--text-muted)">No logs in this range</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
