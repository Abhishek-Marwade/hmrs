<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('manager');

$db  = getDB();
$mid = currentEmployeeId();
$pageTitle    = 'Team Dashboard';
$pageSubtitle = 'Your team analytics & overview';

// Team members
$team = $db->prepare("SELECT e.*, d.dept_name FROM employees e LEFT JOIN departments d ON d.id=e.department_id WHERE e.reporting_manager_id=?");
$team->execute([$mid]);
$teamRows = $team->fetchAll();
$teamIds  = array_column($teamRows, 'id');

$teamCount = count($teamIds);
$placeholders = $teamIds ? implode(',', array_fill(0, count($teamIds), '?')) : '0';

// Total hours this week
$totalHours = 0;
$billableHours = 0;
if ($teamIds) {
    $stmt = $db->prepare("SELECT SUM(actual_hours) as ah, SUM(billable_hours) as bh FROM timesheets WHERE employee_id IN ($placeholders) AND work_date >= DATE_SUB(CURDATE(),INTERVAL 7 DAY)");
    $stmt->execute($teamIds);
    $hrs = $stmt->fetch();
    $totalHours    = round($hrs['ah'] ?? 0, 1);
    $billableHours = round($hrs['bh'] ?? 0, 1);
}

// Today attendance
$todayAtt = 0;
if ($teamIds) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM attendance WHERE employee_id IN ($placeholders) AND date=CURDATE()");
    $stmt->execute($teamIds);
    $todayAtt = $stmt->fetchColumn();
}

// Pending leaves
$pendingLeaves = 0;
if ($teamIds) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM leaves WHERE employee_id IN ($placeholders) AND status='pending'");
    $stmt->execute($teamIds);
    $pendingLeaves = $stmt->fetchColumn();
}

// Per-employee hours (bar chart)
$empHours = [];
if ($teamIds) {
    $stmt = $db->prepare("SELECT e.name, COALESCE(SUM(t.actual_hours),0) as ah, COALESCE(SUM(t.billable_hours),0) as bh FROM employees e LEFT JOIN timesheets t ON t.employee_id=e.id AND t.work_date>=DATE_SUB(CURDATE(),INTERVAL 7 DAY) WHERE e.id IN ($placeholders) GROUP BY e.id,e.name");
    $stmt->execute($teamIds);
    $empHours = $stmt->fetchAll();
}

// Billable trend last 7 days
$billableTrend = [];
if ($teamIds) {
    $stmt = $db->prepare("SELECT work_date, SUM(billable_hours) as bh, SUM(actual_hours) as ah FROM timesheets WHERE employee_id IN ($placeholders) AND work_date>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY work_date ORDER BY work_date");
    $stmt->execute($teamIds);
    $billableTrend = $stmt->fetchAll();
}

// Task completion ratio
$taskStats = ['completed'=>0,'in-progress'=>0,'blocked'=>0];
if ($teamIds) {
    $stmt = $db->prepare("SELECT status, COUNT(*) as cnt FROM work_logs WHERE employee_id IN ($placeholders) AND work_date>=DATE_SUB(CURDATE(),INTERVAL 7 DAY) GROUP BY status");
    $stmt->execute($teamIds);
    foreach ($stmt->fetchAll() as $r) $taskStats[$r['status']] = (int)$r['cnt'];
}

// Recent work logs
$recentLogs = [];
if ($teamIds) {
    $stmt = $db->prepare("SELECT wl.*, e.name as emp_name FROM work_logs wl JOIN employees e ON e.id=wl.employee_id WHERE wl.employee_id IN ($placeholders) ORDER BY wl.work_date DESC, wl.id DESC LIMIT 8");
    $stmt->execute($teamIds);
    $recentLogs = $stmt->fetchAll();
}

$utilPct = $totalHours > 0 ? round(($billableHours / $totalHours) * 100) : 0;

require_once __DIR__ . '/../includes/header.php';
?>

<?php renderFlash(); ?>

<!-- Stat Cards -->
<div class="stat-grid fade-in">
  <div class="stat-card">
    <div class="stat-icon blue"></div>
    <div><div class="stat-value"><?= $teamCount ?></div><div class="stat-label">Team Members</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon cyan"></div>
    <div><div class="stat-value"><?= $totalHours ?>h</div><div class="stat-label">Total Hours (7d)</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"></div>
    <div><div class="stat-value"><?= $billableHours ?>h</div><div class="stat-label">Billable Hours (7d)</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon purple"></div>
    <div><div class="stat-value"><?= $utilPct ?>%</div><div class="stat-label">Utilization Rate</div>
      <div class="progress-bar"><div class="progress-fill blue" style="width:<?= $utilPct ?>%"></div></div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"></div>
    <div><div class="stat-value"><?= $todayAtt ?></div><div class="stat-label">Present Today</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon orange"></div>
    <div><div class="stat-value"><?= $pendingLeaves ?></div><div class="stat-label">Pending Leaves</div></div>
  </div>
</div>

<!-- Leave Calendar & Balance Widget -->
<?php require_once __DIR__ . '/../includes/leave_calendar.php'; ?>

<!-- Charts -->
<div class="chart-grid fade-in fade-in-delay-1">
  <div class="card">
    <div class="card-header">
      <div><div class="card-title">Hours per Employee</div><div class="card-subtitle">Last 7 days — actual vs billable</div></div>
    </div>
    <div class="chart-container"><canvas id="empHoursChart"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header">
      <div><div class="card-title">Billable vs Actual Trend</div><div class="card-subtitle">Daily comparison</div></div>
    </div>
    <div class="chart-container"><canvas id="trendChart"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header">
      <div><div class="card-title">Task Completion</div><div class="card-subtitle">Status breakdown this week</div></div>
    </div>
    <div class="chart-container"><canvas id="taskChart"></canvas></div>
  </div>
</div>

<!-- Team Members -->
<div class="card mb-4 fade-in fade-in-delay-2">
  <div class="card-header">
    <div class="card-title">Your Team</div>
    <a href="/hrms/timesheets/manager_view.php" class="btn btn-secondary btn-sm">View Timesheets</a>
  </div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Name</th><th>Department</th><th>Role</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($teamRows as $m): ?>
        <tr>
          <td>
            <div class="emp-cell">
              <div class="emp-avatar"><?= initials($m['name']) ?></div>
              <div class="emp-info"><div class="emp-name"><?= htmlspecialchars($m['name']) ?></div><div class="emp-role"><?= htmlspecialchars($m['email']) ?></div></div>
            </div>
          </td>
          <td><?= htmlspecialchars($m['dept_name'] ?? '—') ?></td>
          <td><span class="badge badge-blue"><?= htmlspecialchars($m['role']) ?></span></td>
          <td>
            <a href="/hrms/work_logs/manager_view.php?emp=<?= $m['id'] ?>" class="btn btn-secondary btn-sm"> Logs</a>
            <a href="/hrms/timesheets/manager_view.php?emp=<?= $m['id'] ?>" class="btn btn-secondary btn-sm"> TS</a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($teamRows)): ?>
        <tr><td colspan="4" style="text-align:center;color:var(--text-muted)">No team members assigned</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Recent Work Logs -->
<div class="card fade-in fade-in-delay-3">
  <div class="card-header">
    <div class="card-title">Recent Work Logs</div>
    <a href="/hrms/work_logs/manager_view.php" class="btn btn-secondary btn-sm">View All</a>
  </div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Employee</th><th>Date</th><th>Task</th><th>Hours</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach($recentLogs as $log): ?>
        <tr>
          <td><?= htmlspecialchars($log['emp_name']) ?></td>
          <td><?= $log['work_date'] ?></td>
          <td><?= htmlspecialchars($log['task_title']) ?></td>
          <td><?= $log['hours_worked'] ?>h</td>
          <td>
            <?php $bc = match($log['status']){'completed'=>'green','blocked'=>'red',default=>'orange'}; ?>
            <span class="badge badge-<?= $bc ?>"><?= ucfirst($log['status']) ?></span>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($recentLogs)): ?>
        <tr><td colspan="5" style="text-align:center;color:var(--text-muted)">No work logs yet</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
const empNames    = <?= json_encode(array_column($empHours,'name')) ?>;
const actualHrs   = <?= json_encode(array_column($empHours,'ah')) ?>;
const billHrs     = <?= json_encode(array_column($empHours,'bh')) ?>;
const trendDates  = <?= json_encode(array_column($billableTrend,'work_date')) ?>;
const trendBill   = <?= json_encode(array_column($billableTrend,'bh')) ?>;
const trendActual = <?= json_encode(array_column($billableTrend,'ah')) ?>;
const taskLabels  = ['Completed','In Progress','Blocked'];
const taskData    = [<?= $taskStats['completed']?>,<?= $taskStats['in-progress']?>,<?= $taskStats['blocked']?>];

createBarChart(document.getElementById('empHoursChart').getContext('2d'), empNames, [
  { label:'Actual Hours',   data:actualHrs, backgroundColor:hexAlpha(PALETTE.cyan,.6),   borderRadius:6, borderSkipped:false },
  { label:'Billable Hours', data:billHrs,   backgroundColor:hexAlpha(PALETTE.green,.6),  borderRadius:6, borderSkipped:false }
]);

createLineChart(document.getElementById('trendChart').getContext('2d'), trendDates, [
  { label:'Billable', data:trendBill,   borderColor:PALETTE.green,  backgroundColor:hexAlpha(PALETTE.green,.1),  fill:true, tension:.4 },
  { label:'Actual',   data:trendActual, borderColor:PALETTE.blue,   backgroundColor:hexAlpha(PALETTE.blue,.1),   fill:true, tension:.4 }
]);

createDoughnutChart(document.getElementById('taskChart').getContext('2d'), taskLabels, taskData,
  [PALETTE.green, PALETTE.orange, PALETTE.red]
);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
