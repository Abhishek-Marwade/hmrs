<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('employee');

$db  = getDB();
$eid = currentEmployeeId();
$pageTitle    = 'My Leaves';
$pageSubtitle = 'All leave applications and their status';
$year = date('Y');

// Calculate balances
$clStmt = $db->prepare("
    SELECT COALESCE(SUM(DATEDIFF(to_date, from_date) + 1), 0) AS used
    FROM leaves WHERE employee_id=? AND leave_type='casual' AND status='approved' AND YEAR(from_date)=?
");
$clStmt->execute([$eid, $year]);
$casualUsed = (int)$clStmt->fetchColumn();
$casualRemaining = max(0, 2 - $casualUsed);

$slStmt = $db->prepare("
    SELECT COALESCE(SUM(DATEDIFF(to_date, from_date) + 1), 0) AS used
    FROM leaves WHERE employee_id=? AND leave_type='sick' AND status='approved' AND YEAR(from_date)=?
");
$slStmt->execute([$eid, $year]);
$sickUsed = (int)$slStmt->fetchColumn();

$leaves = $db->prepare("SELECT * FROM leaves WHERE employee_id=? ORDER BY created_at DESC");
$leaves->execute([$eid]);
$records = $leaves->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>

<!-- Leave Balance Summary -->
<div class="stat-grid fade-in" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
  <div class="stat-card">
    <div class="stat-icon green"></div>
    <div><div class="stat-value"><?= $casualRemaining ?> / 2</div><div class="stat-label">Casual Remaining</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon orange"></div>
    <div><div class="stat-value"><?= $casualUsed ?></div><div class="stat-label">Casual Used</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon purple"></div>
    <div><div class="stat-value"><?= $sickUsed ?></div><div class="stat-label">Sick Days (Approved)</div></div>
  </div>
</div>

<div style="display:flex;justify-content:flex-end;margin-bottom:16px">
  <a href="/hrms/leaves/apply.php" class="btn btn-primary"> Apply Leave</a>
</div>

<div class="card fade-in">
  <div class="card-header"><div class="card-title">My Leave Applications</div></div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Status</th><th>Applied On</th></tr></thead>
      <tbody>
        <?php foreach($records as $l):
          $days = (strtotime($l['to_date']) - strtotime($l['from_date'])) / 86400 + 1;
          $typeBadge = $l['leave_type'] === 'casual' ? 'green' : 'purple';
          $typeIcon  = $l['leave_type'] === 'casual' ? '' : '';
        ?>
        <tr>
          <td><span class="badge badge-<?= $typeBadge ?>"><?= $typeIcon ?> <?= ucfirst($l['leave_type']) ?></span></td>
          <td><?= $l['from_date'] ?></td>
          <td><?= $l['to_date'] ?></td>
          <td><?= $days ?></td>
          <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($l['reason']) ?></td>
          <td><?php $bc = match($l['status']){'approved'=>'green','rejected'=>'red',default=>'orange'}; ?>
            <span class="badge badge-<?= $bc ?>"><?= ucfirst($l['status']) ?></span></td>
          <td><?= date('M d, Y', strtotime($l['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($records)): ?><tr><td colspan="7" style="text-align:center;color:var(--text-muted)">No leave applications yet</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
