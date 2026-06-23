<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$pageTitle = 'HR Dashboard';
$pageSubtitle = 'Full system overview';

// Stats
$totalEmployees = $db->query("SELECT COUNT(*) FROM employees")->fetchColumn();
$totalDepts     = $db->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$pendingLeaves  = $db->query("SELECT COUNT(*) FROM leaves WHERE status='pending'")->fetchColumn();
$openCandidates = $db->query("SELECT COUNT(*) FROM candidates WHERE status NOT IN ('hired','rejected')")->fetchColumn();
$todayPresent   = $db->query("SELECT COUNT(*) FROM attendance WHERE date=CURDATE() AND status='present'")->fetchColumn();
$totalPayroll   = $db->query("SELECT SUM(salary) FROM employees")->fetchColumn();

// Dept headcount for chart
$deptData = $db->query("SELECT d.dept_name, COUNT(e.id) as cnt FROM departments d LEFT JOIN employees e ON e.department_id=d.id GROUP BY d.id,d.dept_name")->fetchAll();

// Attendance last 7 days
$attData = $db->query("SELECT date, COUNT(*) as cnt FROM attendance WHERE date >= DATE_SUB(CURDATE(),INTERVAL 6 DAY) AND status='present' GROUP BY date ORDER BY date")->fetchAll();

// Leave status distribution
$leaveStatus = $db->query("SELECT status, COUNT(*) as cnt FROM leaves GROUP BY status")->fetchAll();

// Recent leaves
$recentLeaves = $db->query("SELECT l.*, e.name as emp_name FROM leaves l JOIN employees e ON e.id=l.employee_id ORDER BY l.created_at DESC LIMIT 8")->fetchAll();

// Recent employees
$recentEmps = $db->query("SELECT e.*, d.dept_name FROM employees e LEFT JOIN departments d ON d.id=e.department_id ORDER BY e.id DESC LIMIT 5")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<?php renderFlash(); ?>

<!-- Stat Cards -->
<div class="stat-grid fade-in">
  <div class="stat-card">
    <div class="stat-icon blue"></div>
    <div><div class="stat-value"><?= $totalEmployees ?></div><div class="stat-label">Total Employees</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon purple"></div>
    <div><div class="stat-value"><?= $totalDepts ?></div><div class="stat-label">Departments</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"></div>
    <div><div class="stat-value"><?= $todayPresent ?></div><div class="stat-label">Present Today</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon orange"></div>
    <div><div class="stat-value"><?= $pendingLeaves ?></div><div class="stat-label">Pending Leaves</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon cyan"></div>
    <div><div class="stat-value"><?= $openCandidates ?></div><div class="stat-label">Active Candidates</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"></div>
    <div><div class="stat-value">₹<?= number_format($totalPayroll/1000,0) ?>K</div><div class="stat-label">Monthly Payroll</div></div>
  </div>
</div>

<!-- Leave Calendar & Balance Widget -->
<?php require_once __DIR__ . '/../includes/leave_calendar.php'; ?>

<!-- Charts Row -->
<div class="chart-grid fade-in fade-in-delay-1">
  <div class="card">
    <div class="card-header">
      <div><div class="card-title">Department Headcount</div><div class="card-subtitle">Employees per department</div></div>
    </div>
    <div class="chart-container"><canvas id="deptChart"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header">
      <div><div class="card-title">Attendance — Last 7 Days</div><div class="card-subtitle">Daily present count</div></div>
    </div>
    <div class="chart-container"><canvas id="attChart"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header">
      <div><div class="card-title">Leave Status</div><div class="card-subtitle">Breakdown by approval status</div></div>
    </div>
    <div class="chart-container"><canvas id="leaveChart"></canvas></div>
  </div>
</div>

<!-- Quick Actions -->
<div class="card mb-4 fade-in fade-in-delay-2">
  <div class="card-header">
    <div class="card-title">Quick Actions</div>
  </div>
  <div style="display:flex;gap:12px;flex-wrap:wrap">
    <a href="/hrms/employees/add.php"    class="btn btn-primary">➕ Add Employee</a>
    <a href="/hrms/candidates/add.php"   class="btn btn-secondary"> Add Candidate</a>
    <a href="/hrms/departments/add.php"  class="btn btn-secondary"> Add Department</a>
    <a href="/hrms/leaves/hr_manage.php" class="btn btn-warning"> Manage Leaves</a>
    <a href="/hrms/reports/export_csv.php" class="btn btn-secondary"> Export CSV</a>
    <a href="/hrms/reports/weekly_report.php" class="btn btn-secondary"> Weekly Report</a>
  </div>
</div>

<!-- Two column: Recent Employees + Pending Leaves -->
<div class="grid-2 fade-in fade-in-delay-3">
  <div class="card">
    <div class="card-header">
      <div class="card-title">Recent Employees</div>
      <a href="/hrms/employees/index.php" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Name</th><th>Department</th><th>Role</th></tr></thead>
        <tbody>
          <?php foreach ($recentEmps as $emp): ?>
          <tr>
            <td>
              <div class="emp-cell">
                <div class="emp-avatar"><?= initials($emp['name']) ?></div>
                <div class="emp-info"><div class="emp-name"><?= htmlspecialchars($emp['name']) ?></div></div>
              </div>
            </td>
            <td><?= htmlspecialchars($emp['dept_name'] ?? '—') ?></td>
            <td><span class="badge badge-blue"><?= htmlspecialchars($emp['role'] ?? '') ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title">Pending Leaves</div>
      <a href="/hrms/leaves/hr_manage.php" class="btn btn-secondary btn-sm">Manage</a>
    </div>
    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Employee</th><th>Dates</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($recentLeaves as $l): ?>
          <tr>
            <td><?= htmlspecialchars($l['emp_name']) ?></td>
            <td style="font-size:12px"><?= $l['from_date'] ?> → <?= $l['to_date'] ?></td>
            <td>
              <?php $bc = match($l['status']){ 'approved'=>'green','rejected'=>'red', default=>'orange' }; ?>
              <span class="badge badge-<?= $bc ?>"><?= ucfirst($l['status']) ?></span>
            </td>
            <td>
              <?php if($l['status']==='pending'): ?>
                <a href="/hrms/leaves/hr_manage.php?action=approve&id=<?= $l['id'] ?>" class="btn btn-success btn-sm"></a>
                <a href="/hrms/leaves/hr_manage.php?action=reject&id=<?= $l['id'] ?>" class="btn btn-danger btn-sm"></a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($recentLeaves)): ?>
          <tr><td colspan="4" style="text-align:center;color:var(--text-muted)">No leave requests</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
const deptLabels = <?= json_encode(array_column($deptData,'dept_name')) ?>;
const deptCounts = <?= json_encode(array_column($deptData,'cnt')) ?>;
const attDates   = <?= json_encode(array_column($attData,'date')) ?>;
const attCounts  = <?= json_encode(array_column($attData,'cnt')) ?>;
const lsLabels   = <?= json_encode(array_column($leaveStatus,'status')) ?>;
const lsCounts   = <?= json_encode(array_column($leaveStatus,'cnt')) ?>;

createBarChart(
  document.getElementById('deptChart').getContext('2d'),
  deptLabels,
  [{ label:'Employees', data:deptCounts,
     backgroundColor:deptLabels.map((_,i)=>[hexAlpha(PALETTE.blue,.7),hexAlpha(PALETTE.purple,.7),hexAlpha(PALETTE.cyan,.7),hexAlpha(PALETTE.green,.7),hexAlpha(PALETTE.orange,.7)][i%5]),
     borderRadius:6, borderSkipped:false }]
);
createLineChart(
  document.getElementById('attChart').getContext('2d'),
  attDates,
  [{ label:'Present', data:attCounts, borderColor:PALETTE.cyan, backgroundColor:hexAlpha(PALETTE.cyan,.1), fill:true, tension:.4 }]
);
createDoughnutChart(
  document.getElementById('leaveChart').getContext('2d'),
  lsLabels.map(s=>s.charAt(0).toUpperCase()+s.slice(1)),
  lsCounts,
  [PALETTE.orange, PALETTE.green, PALETTE.red]
);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
