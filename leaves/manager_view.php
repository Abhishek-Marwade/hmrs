<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('manager');

$db  = getDB();
$mid = currentEmployeeId();
$pageTitle    = 'Team Leaves';
$pageSubtitle = 'Review and manage leave requests from your team';

// Handle approve/reject actions
$action = $_GET['action'] ?? '';
$lid    = (int)($_GET['id'] ?? 0);
if (in_array($action, ['approve','reject']) && $lid) {
    // Verify leave belongs to a team member
    $verifyStmt = $db->prepare("
        SELECT l.id FROM leaves l 
        JOIN employees e ON e.id = l.employee_id 
        WHERE l.id = ? AND e.reporting_manager_id = ? AND l.status = 'pending'
    ");
    $verifyStmt->execute([$lid, $mid]);
    if ($verifyStmt->fetch()) {
        $newStatus = $action === 'approve' ? 'approved' : 'rejected';
        $db->prepare("UPDATE leaves SET status=?, reviewed_by=? WHERE id=?")->execute([$newStatus, $mid, $lid]);
        flashSet('success', "Leave request {$newStatus} successfully.");
    } else {
        flashSet('error', 'Unable to process this request.');
    }
    header('Location: /hrms/leaves/manager_view.php'); exit;
}

// Fetch team member IDs
$teamStmt = $db->prepare("SELECT id FROM employees WHERE reporting_manager_id=?");
$teamStmt->execute([$mid]);
$teamIds = array_column($teamStmt->fetchAll(), 'id');
$ph = $teamIds ? implode(',', array_fill(0, count($teamIds), '?')) : '0';

$leaves = [];
$pendingCount = 0;
if ($teamIds) {
    $stmt = $db->prepare("SELECT l.*, e.name as emp_name FROM leaves l JOIN employees e ON e.id=l.employee_id WHERE l.employee_id IN ($ph) ORDER BY l.created_at DESC");
    $stmt->execute($teamIds);
    $leaves = $stmt->fetchAll();
    foreach ($leaves as $l) {
        if ($l['status'] === 'pending') $pendingCount++;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>

<?php if ($pendingCount > 0): ?>
<div class="alert alert-warning fade-in" style="background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.3);color:#f59e0b;border-radius:12px;padding:14px 18px;margin-bottom:16px;font-weight:500;">
   You have <strong><?= $pendingCount ?></strong> pending leave request<?= $pendingCount > 1 ? 's' : '' ?> awaiting your review.
</div>
<?php endif; ?>

<div class="card fade-in">
  <div class="card-header">
    <div class="card-title">Team Leave Requests <span class="badge badge-blue" style="margin-left:8px"><?= count($leaves) ?></span></div>
  </div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Employee</th><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($leaves as $l):
          $days = (strtotime($l['to_date']) - strtotime($l['from_date'])) / 86400 + 1;
          $typeBadge = $l['leave_type'] === 'casual' ? 'green' : 'purple';
          $typeIcon  = $l['leave_type'] === 'casual' ? '' : '';
        ?>
        <tr>
          <td><?= htmlspecialchars($l['emp_name']) ?></td>
          <td><span class="badge badge-<?= $typeBadge ?>"><?= $typeIcon ?> <?= ucfirst($l['leave_type']) ?></span></td>
          <td><?= $l['from_date'] ?></td>
          <td><?= $l['to_date'] ?></td>
          <td><?= $days ?> day<?= $days > 1 ? 's' : '' ?></td>
          <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($l['reason']) ?></td>
          <td><?php $bc = match($l['status']){'approved'=>'green','rejected'=>'red',default=>'orange'}; ?>
            <span class="badge badge-<?= $bc ?>"><?= ucfirst($l['status']) ?></span></td>
          <td>
            <?php if($l['status']==='pending'): ?>
            <div style="display:flex;gap:6px">
              <a href="?action=approve&id=<?= $l['id'] ?>" class="btn btn-success btn-sm"> Approve</a>
              <a href="?action=reject&id=<?= $l['id'] ?>" class="btn btn-danger btn-sm"
                 onclick="return confirm('Reject this leave request?')"> Reject</a>
            </div>
            <?php elseif($l['status']==='approved'): ?>
              <span style="color:var(--text-muted);font-size:12px"> Approved</span>
            <?php else: ?>
              <span style="color:var(--text-muted);font-size:12px"> Rejected</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($leaves)): ?><tr><td colspan="8" style="text-align:center;color:var(--text-muted)">No team leaves</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
