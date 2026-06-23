<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT e.*, d.dept_name, m.name as manager_name, u.email as login_email, u.role as user_role FROM employees e LEFT JOIN departments d ON d.id=e.department_id LEFT JOIN employees m ON m.id=e.reporting_manager_id LEFT JOIN users u ON u.id=e.user_id WHERE e.id=?");
$stmt->execute([$id]);
$emp = $stmt->fetch();
if (!$emp) { flashSet('error','Employee not found'); header('Location: /hrms/employees/index.php'); exit; }

$pageTitle    = $emp['name'];
$pageSubtitle = 'Employee Profile';

// Stats
$totalPresent = $db->prepare("SELECT COUNT(*) FROM attendance WHERE employee_id=? AND status='present'")->execute([$id]) ? $db->prepare("SELECT COUNT(*) FROM attendance WHERE employee_id=? AND status='present'")->execute([$id]) : 0;
$attStmt = $db->prepare("SELECT COUNT(*) FROM attendance WHERE employee_id=? AND status='present'"); $attStmt->execute([$id]); $totalPresent = $attStmt->fetchColumn();
$leaveStmt = $db->prepare("SELECT COUNT(*) FROM leaves WHERE employee_id=? AND status='approved'"); $leaveStmt->execute([$id]); $totalLeaves = $leaveStmt->fetchColumn();
$logStmt = $db->prepare("SELECT COUNT(*), COALESCE(SUM(hours_worked),0) FROM work_logs WHERE employee_id=?"); $logStmt->execute([$id]); [$totalLogs,$totalLogHours] = $logStmt->fetch(PDO::FETCH_NUM);
$tsStmt = $db->prepare("SELECT COALESCE(SUM(actual_hours),0), COALESCE(SUM(billable_hours),0) FROM timesheets WHERE employee_id=?"); $tsStmt->execute([$id]); [$totalActual,$totalBillable] = $tsStmt->fetch(PDO::FETCH_NUM);

// Recent logs
$recentLogs = $db->prepare("SELECT * FROM work_logs WHERE employee_id=? ORDER BY work_date DESC LIMIT 5"); $recentLogs->execute([$id]); $logs = $recentLogs->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="grid-2 fade-in" style="margin-bottom:20px">
  <div class="card">
    <div style="display:flex;align-items:center;gap:20px;margin-bottom:20px">
      <div style="width:72px;height:72px;border-radius:20px;background:linear-gradient(135deg,var(--accent-blue),var(--accent-purple));display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:800;color:#fff">
        <?= initials($emp['name']) ?>
      </div>
      <div>
        <div style="font-size:20px;font-weight:700;color:var(--text-primary)"><?= htmlspecialchars($emp['name']) ?></div>
        <div style="color:var(--text-secondary);margin-top:4px"><?= htmlspecialchars($emp['role'] ?? '') ?></div>
        <div style="margin-top:8px"><span class="badge badge-blue"><?= ucfirst($emp['user_role'] ?? 'employee') ?></span></div>
      </div>
    </div>
    <div style="display:grid;gap:12px">
      <div style="display:flex;justify-content:space-between;padding:10px;background:var(--glass-bg);border-radius:8px">
        <span style="color:var(--text-muted);font-size:12px">Email</span>
        <span style="color:var(--text-primary);font-size:13px"><?= htmlspecialchars($emp['email']) ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:10px;background:var(--glass-bg);border-radius:8px">
        <span style="color:var(--text-muted);font-size:12px">Phone</span>
        <span style="color:var(--text-primary);font-size:13px"><?= htmlspecialchars($emp['phone'] ?? '—') ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:10px;background:var(--glass-bg);border-radius:8px">
        <span style="color:var(--text-muted);font-size:12px">Department</span>
        <span style="color:var(--text-primary);font-size:13px"><?= htmlspecialchars($emp['dept_name'] ?? '—') ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:10px;background:var(--glass-bg);border-radius:8px">
        <span style="color:var(--text-muted);font-size:12px">Manager</span>
        <span style="color:var(--text-primary);font-size:13px"><?= htmlspecialchars($emp['manager_name'] ?? '—') ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:10px;background:var(--glass-bg);border-radius:8px">
        <span style="color:var(--text-muted);font-size:12px">Joining Date</span>
        <span style="color:var(--text-primary);font-size:13px"><?= $emp['joining_date'] ?? '—' ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:10px;background:var(--glass-bg);border-radius:8px">
        <span style="color:var(--text-muted);font-size:12px">Salary</span>
        <span style="color:var(--accent-green);font-size:13px;font-weight:700">₹<?= number_format($emp['salary'],0) ?>/mo</span>
      </div>
    </div>
    <div style="margin-top:18px;display:flex;gap:10px">
      <a href="/hrms/employees/edit.php?id=<?= $id ?>" class="btn btn-primary btn-sm">✏️ Edit</a>
      <a href="/hrms/employees/index.php" class="btn btn-secondary btn-sm">← Back</a>
    </div>
  </div>

  <div style="display:flex;flex-direction:column;gap:16px">
    <div class="stat-card"><div class="stat-icon green"></div><div><div class="stat-value"><?= $totalPresent ?></div><div class="stat-label">Days Present</div></div></div>
    <div class="stat-card"><div class="stat-icon orange"></div><div><div class="stat-value"><?= $totalLeaves ?></div><div class="stat-label">Leaves Taken</div></div></div>
    <div class="stat-card"><div class="stat-icon blue"></div><div><div class="stat-value"><?= round($totalActual,1) ?>h</div><div class="stat-label">Total Hours Logged</div></div></div>
    <div class="stat-card"><div class="stat-icon purple"></div><div><div class="stat-value"><?= round($totalBillable,1) ?>h</div><div class="stat-label">Billable Hours</div></div></div>
  </div>
</div>

<div class="card fade-in fade-in-delay-1">
  <div class="card-header"><div class="card-title">Recent Work Logs</div></div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Date</th><th>Task</th><th>Hours</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach($logs as $l): ?>
        <tr>
          <td><?= $l['work_date'] ?></td>
          <td><?= htmlspecialchars($l['task_title']) ?></td>
          <td><?= $l['hours_worked'] ?>h</td>
          <td><?php $bc = match($l['status']){'completed'=>'green','blocked'=>'red',default=>'orange'}; ?><span class="badge badge-<?= $bc ?>"><?= ucfirst($l['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($logs)): ?><tr><td colspan="4" style="text-align:center;color:var(--text-muted)">No logs yet</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
