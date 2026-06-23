<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('employee');

$db  = getDB();
$eid = currentEmployeeId();
$pageTitle    = 'My Dashboard';
$pageSubtitle = 'Your personal workspace';

// Employee details
$emp = $db->prepare("SELECT e.*, d.dept_name, m.name as manager_name FROM employees e LEFT JOIN departments d ON d.id=e.department_id LEFT JOIN employees m ON m.id=e.reporting_manager_id WHERE e.id=?");
$emp->execute([$eid]);
$employee = $emp->fetch();

// This month attendance
$monthPresent = $db->prepare("SELECT COUNT(*) FROM attendance WHERE employee_id=? AND MONTH(date)=MONTH(CURDATE()) AND YEAR(date)=YEAR(CURDATE()) AND status='present'");
$monthPresent->execute([$eid]);
$presentCount = $monthPresent->fetchColumn();

// Pending leaves
$pendingLeaves = $db->prepare("SELECT COUNT(*) FROM leaves WHERE employee_id=? AND status='pending'");
$pendingLeaves->execute([$eid]);
$pendingLeavesCount = $pendingLeaves->fetchColumn();

// This week hours (timesheets)
$weekHours = $db->prepare("SELECT COALESCE(SUM(actual_hours),0) FROM timesheets WHERE employee_id=? AND work_date>=DATE_SUB(CURDATE(),INTERVAL 6 DAY)");
$weekHours->execute([$eid]);
$weekHoursCount = round($weekHours->fetchColumn(), 1);

// Today attendance marked?
$todayAtt = $db->prepare("SELECT * FROM attendance WHERE employee_id=? AND date=CURDATE()");
$todayAtt->execute([$eid]);
$todayAttRow = $todayAtt->fetch();

// Recent work logs
$recentLogs = $db->prepare("SELECT * FROM work_logs WHERE employee_id=? ORDER BY work_date DESC LIMIT 5");
$recentLogs->execute([$eid]);
$logs = $recentLogs->fetchAll();

// Recent leaves
$recentLeaves = $db->prepare("SELECT * FROM leaves WHERE employee_id=? ORDER BY created_at DESC LIMIT 5");
$recentLeaves->execute([$eid]);
$leaves = $recentLeaves->fetchAll();

// Attendance chart (last 7 days)
$attChart = $db->prepare("SELECT date, status FROM attendance WHERE employee_id=? AND date>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) ORDER BY date");
$attChart->execute([$eid]);
$attChartData = $attChart->fetchAll();

// Hours by day chart
$hoursChart = $db->prepare("SELECT work_date, SUM(actual_hours) as ah FROM timesheets WHERE employee_id=? AND work_date>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY work_date ORDER BY work_date");
$hoursChart->execute([$eid]);
$hoursChartData = $hoursChart->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<?php renderFlash(); ?>

<!-- Welcome Banner -->
<div class="card mb-4 fade-in" style="background:linear-gradient(135deg,rgba(79,124,255,0.12),rgba(139,92,246,0.08));border-color:rgba(79,124,255,0.2)">
  <div style="display:flex;align-items:center;gap:18px">
    <div style="width:56px;height:56px;border-radius:16px;background:linear-gradient(135deg,var(--accent-blue),var(--accent-purple));display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:800;color:#fff;flex-shrink:0">
      <?= initials($employee['name'] ?? 'U') ?>
    </div>
    <div>
      <div style="font-size:19px;font-weight:700;color:var(--text-primary)">Welcome back, <?= htmlspecialchars(explode(' ',$employee['name']??'User')[0]) ?> 👋</div>
      <div style="color:var(--text-secondary);font-size:13px;margin-top:3px">
        <?= htmlspecialchars($employee['role'] ?? '') ?> · <?= htmlspecialchars($employee['dept_name'] ?? '') ?>
        <?php if($employee['manager_name']): ?> · Manager: <?= htmlspecialchars($employee['manager_name']) ?><?php endif; ?>
      </div>
    </div>
    <div style="margin-left:auto">
      <?php if(!$todayAttRow): ?>
        <a href="/hrms/attendance/mark.php" class="btn btn-primary"> Mark Attendance</a>
      <?php else: ?>
        <span class="badge badge-green" style="padding:8px 16px"> Attendance Marked</span>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Stat Cards -->
<div class="stat-grid fade-in fade-in-delay-1">
  <div class="stat-card">
    <div class="stat-icon green"></div>
    <div><div class="stat-value"><?= $presentCount ?></div><div class="stat-label">Present This Month</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon orange"></div>
    <div><div class="stat-value"><?= $pendingLeavesCount ?></div><div class="stat-label">Pending Leaves</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon cyan"></div>
    <div><div class="stat-value"><?= $weekHoursCount ?>h</div><div class="stat-label">Hours This Week</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue"></div>
    <div><div class="stat-value">₹<?= number_format($employee['salary']/1000,0) ?>K</div><div class="stat-label">Monthly Salary</div></div>
  </div>
</div>

<!-- Quick Actions -->
<div class="card mb-4 fade-in fade-in-delay-2">
  <div class="card-header"><div class="card-title">Quick Actions</div></div>
  <div style="display:flex;gap:12px;flex-wrap:wrap">
    <a href="/hrms/attendance/mark.php"  class="btn btn-primary"> Mark Attendance</a>
    <a href="/hrms/leaves/apply.php"     class="btn btn-secondary"> Apply Leave</a>
    <a href="/hrms/work_logs/add.php"    class="btn btn-secondary"> Log Work</a>
    <a href="/hrms/timesheets/add.php"   class="btn btn-secondary"> Add Timesheet</a>
    <a href="/hrms/attendance/view.php"  class="btn btn-secondary"> View Attendance</a>
    <a href="/hrms/leaves/view.php"      class="btn btn-secondary"> My Leaves</a>
  </div>
</div>

<!-- Leave Calendar & Balance Widget -->
<?php require_once __DIR__ . '/../includes/leave_calendar.php'; ?>

<!-- Charts -->
<div class="chart-grid fade-in fade-in-delay-2">
  <div class="card">
    <div class="card-header"><div class="card-title">My Hours (7 Days)</div></div>
    <div class="chart-container"><canvas id="hoursChart"></canvas></div>
  </div>
</div>

<!-- Two columns -->
<div class="grid-2 fade-in fade-in-delay-3">
  <div class="card">
    <div class="card-header">
      <div class="card-title">Recent Work Logs</div>
      <a href="/hrms/work_logs/view.php" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Date</th><th>Task</th><th>Hours</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach($logs as $l): ?>
          <tr>
            <td><?= $l['work_date'] ?></td>
            <td><?= htmlspecialchars($l['task_title']) ?></td>
            <td><?= $l['hours_worked'] ?>h</td>
            <td>
              <?php $bc = match($l['status']){'completed'=>'green','blocked'=>'red',default=>'orange'}; ?>
              <span class="badge badge-<?= $bc ?>"><?= ucfirst($l['status']) ?></span>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($logs)): ?><tr><td colspan="4" style="text-align:center;color:var(--text-muted)">No logs yet</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title">My Leave Requests</div>
      <a href="/hrms/leaves/apply.php" class="btn btn-primary btn-sm">+ Apply</a>
    </div>
    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>From</th><th>To</th><th>Type</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach($leaves as $lv): ?>
          <tr>
            <td><?= $lv['from_date'] ?></td>
            <td><?= $lv['to_date'] ?></td>
            <td><span class="badge badge-blue"><?= ucfirst($lv['leave_type']) ?></span></td>
            <td>
              <?php $bc = match($lv['status']){'approved'=>'green','rejected'=>'red',default=>'orange'}; ?>
              <span class="badge badge-<?= $bc ?>"><?= ucfirst($lv['status']) ?></span>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($leaves)): ?><tr><td colspan="4" style="text-align:center;color:var(--text-muted)">No leave requests</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
const hoursDates = <?= json_encode(array_column($hoursChartData,'work_date')) ?>;
const hoursVals  = <?= json_encode(array_column($hoursChartData,'ah')) ?>;
createBarChart(document.getElementById('hoursChart').getContext('2d'), hoursDates, [
  { label:'Hours Worked', data:hoursVals, backgroundColor:hexAlpha(PALETTE.cyan,.65), borderRadius:6, borderSkipped:false }
]);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
