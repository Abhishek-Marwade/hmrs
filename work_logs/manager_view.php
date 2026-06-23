<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('manager');

$db  = getDB();
$mid = currentEmployeeId();
$pageTitle    = 'Team Work Logs';
$pageSubtitle = 'Work log entries from your team';

$teamStmt = $db->prepare("SELECT id,name FROM employees WHERE reporting_manager_id=?");
$teamStmt->execute([$mid]);
$teamMembers = $teamStmt->fetchAll();
$teamIds = array_column($teamMembers, 'id');
$ph = $teamIds ? implode(',', array_fill(0, count($teamIds), '?')) : '0';

$empFilter = (int)($_GET['emp'] ?? 0);
$dateF = $_GET['date_from'] ?? date('Y-m-01');
$dateT = $_GET['date_to']   ?? date('Y-m-d');

$logs = [];
if ($teamIds) {
    $sql = "SELECT wl.*, e.name as emp_name FROM work_logs wl JOIN employees e ON e.id=wl.employee_id WHERE wl.employee_id IN ($ph) AND wl.work_date BETWEEN ? AND ?";
    $params = [...$teamIds, $dateF, $dateT];
    if ($empFilter) { $sql .= " AND wl.employee_id=?"; $params[] = $empFilter; }
    $sql .= " ORDER BY wl.work_date DESC";
    $stmt = $db->prepare($sql); $stmt->execute($params);
    $logs = $stmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="filter-bar fade-in">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap">
    <select name="emp" class="form-control" style="width:200px">
      <option value="">All Team Members</option>
      <?php foreach($teamMembers as $m): ?>
        <option value="<?= $m['id'] ?>" <?= $empFilter==$m['id']?'selected':'' ?>><?= htmlspecialchars($m['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="date" name="date_from" class="form-control" value="<?= $dateF ?>">
    <input type="date" name="date_to"   class="form-control" value="<?= $dateT ?>">
    <button class="btn btn-primary" type="submit">Filter</button>
  </form>
</div>
<div class="card fade-in">
  <div class="card-header"><div class="card-title">Team Work Logs <span class="badge badge-blue" style="margin-left:8px"><?= count($logs) ?></span></div></div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Employee</th><th>Date</th><th>Task</th><th>Description</th><th>Hours</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach($logs as $l): ?>
        <tr>
          <td><?= htmlspecialchars($l['emp_name']) ?></td>
          <td><?= $l['work_date'] ?></td>
          <td style="font-weight:500;color:var(--text-primary)"><?= htmlspecialchars($l['task_title']) ?></td>
          <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--text-muted)"><?= htmlspecialchars($l['description'] ?? '—') ?></td>
          <td><?= $l['hours_worked'] ?>h</td>
          <td><?php $bc = match($l['status']){'completed'=>'green','blocked'=>'red',default=>'orange'}; ?>
            <span class="badge badge-<?= $bc ?>"><?= ucfirst($l['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($logs)): ?><tr><td colspan="6" style="text-align:center;color:var(--text-muted)">No logs in this range</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
