<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$pageTitle    = 'Leave Management';
$pageSubtitle = 'Approve or reject leave requests';

// Quick approve/reject via GET
$action = $_GET['action'] ?? '';
$lid    = (int)($_GET['id'] ?? 0);
if (in_array($action, ['approve','reject']) && $lid) {
    $newStatus = $action === 'approve' ? 'approved' : 'rejected';
    $db->prepare("UPDATE leaves SET status=?, reviewed_by=? WHERE id=?")->execute([$newStatus, currentEmployeeId(), $lid]);
    flashSet('success', "Leave request {$newStatus}.");
    header('Location: /hrms/leaves/hr_manage.php'); exit;
}

$statusF = $_GET['status'] ?? '';
$sql = "SELECT l.*, e.name as emp_name, d.dept_name FROM leaves l JOIN employees e ON e.id=l.employee_id LEFT JOIN departments d ON d.id=e.department_id WHERE 1=1";
$params = [];
if ($statusF) { $sql .= " AND l.status=?"; $params[] = $statusF; }
$sql .= " ORDER BY l.created_at DESC";
$stmt = $db->prepare($sql); $stmt->execute($params);
$leaves = $stmt->fetchAll();

$counts = $db->query("SELECT status, COUNT(*) as cnt FROM leaves GROUP BY status")->fetchAll();
$statusCounts = ['pending'=>0,'approved'=>0,'rejected'=>0];
foreach($counts as $c) $statusCounts[$c['status']] = $c['cnt'];

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>
<div class="stat-grid fade-in" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
  <div class="stat-card"><div class="stat-icon orange"></div><div><div class="stat-value"><?= $statusCounts['pending'] ?></div><div class="stat-label">Pending</div></div></div>
  <div class="stat-card"><div class="stat-icon green"></div><div><div class="stat-value"><?= $statusCounts['approved'] ?></div><div class="stat-label">Approved</div></div></div>
  <div class="stat-card"><div class="stat-icon red"></div><div><div class="stat-value"><?= $statusCounts['rejected'] ?></div><div class="stat-label">Rejected</div></div></div>
</div>

<div class="filter-bar fade-in">
  <form method="GET" style="display:flex;gap:12px">
    <select name="status" class="form-control" style="width:160px">
      <option value="">All Statuses</option>
      <option value="pending"  <?= $statusF==='pending'?'selected':'' ?>>Pending</option>
      <option value="approved" <?= $statusF==='approved'?'selected':'' ?>>Approved</option>
      <option value="rejected" <?= $statusF==='rejected'?'selected':'' ?>>Rejected</option>
    </select>
    <button class="btn btn-primary" type="submit">Filter</button>
    <a href="/hrms/leaves/hr_manage.php" class="btn btn-secondary">Reset</a>
  </form>
</div>

<div class="card fade-in">
  <div class="card-header"><div class="card-title">Leave Requests <span class="badge badge-blue" style="margin-left:8px"><?= count($leaves) ?></span></div></div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Employee</th><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($leaves as $l):
          $days = (strtotime($l['to_date']) - strtotime($l['from_date'])) / 86400 + 1;
        ?>
        <tr>
          <td>
            <div class="emp-cell">
              <div class="emp-avatar" style="width:30px;height:30px;font-size:11px"><?= initials($l['emp_name']) ?></div>
              <div class="emp-info">
                <div class="emp-name"><?= htmlspecialchars($l['emp_name']) ?></div>
                <div class="emp-role"><?= htmlspecialchars($l['dept_name'] ?? '') ?></div>
              </div>
            </div>
          </td>
          <td><?php $typeBadge = $l['leave_type'] === 'casual' ? 'green' : 'purple'; $typeIcon = $l['leave_type'] === 'casual' ? '' : ''; ?>
            <span class="badge badge-<?= $typeBadge ?>"><?= $typeIcon ?> <?= ucfirst($l['leave_type']) ?></span></td>
          <td><?= $l['from_date'] ?></td>
          <td><?= $l['to_date'] ?></td>
          <td><?= $days ?> day<?= $days>1?'s':'' ?></td>
          <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($l['reason']) ?></td>
          <td><?php $bc = match($l['status']){'approved'=>'green','rejected'=>'red',default=>'orange'}; ?>
            <span class="badge badge-<?= $bc ?>"><?= ucfirst($l['status']) ?></span></td>
          <td>
            <?php if($l['status']==='pending'): ?>
            <div style="display:flex;gap:6px">
              <a href="?action=approve&id=<?= $l['id'] ?>" class="btn btn-success btn-sm"> Approve</a>
              <a href="?action=reject&id=<?= $l['id'] ?>" class="btn btn-danger btn-sm"
                 onclick="return confirm('Reject this leave?')"> Reject</a>
            </div>
            <?php else: echo '<span style="color:var(--text-muted);font-size:12px">Reviewed</span>'; endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($leaves)): ?><tr><td colspan="8" style="text-align:center;color:var(--text-muted)">No leave requests</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
