<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$pageTitle    = 'Weekly Report';
$pageSubtitle = 'Employee weekly summary (Attendance & Hours)';

$weekStart = $_GET['week_start'] ?? date('Y-m-d', strtotime('monday this week'));
$weekEnd   = date('Y-m-d', strtotime($weekStart . ' + 6 days'));

$sql = "SELECT
          e.id, e.name, d.dept_name,
          (SELECT COUNT(*) FROM attendance WHERE employee_id=e.id AND status='present' AND date BETWEEN ?) as days_present,
          (SELECT COALESCE(SUM(actual_hours),0) FROM timesheets WHERE employee_id=e.id AND work_date BETWEEN ?) as total_hours,
          (SELECT COALESCE(SUM(billable_hours),0) FROM timesheets WHERE employee_id=e.id AND work_date BETWEEN ?) as billable_hours
        FROM employees e
        LEFT JOIN departments d ON d.id=e.department_id
        ORDER BY e.name";

$stmt = $db->prepare("SELECT
          e.id, e.name, d.dept_name,
          (SELECT COUNT(*) FROM attendance WHERE employee_id=e.id AND status='present' AND date BETWEEN ? AND ?) as days_present,
          (SELECT COALESCE(SUM(actual_hours),0) FROM timesheets WHERE employee_id=e.id AND work_date BETWEEN ? AND ?) as total_hours,
          (SELECT COALESCE(SUM(billable_hours),0) FROM timesheets WHERE employee_id=e.id AND work_date BETWEEN ? AND ?) as billable_hours
        FROM employees e
        LEFT JOIN departments d ON d.id=e.department_id
        ORDER BY e.name");

$stmt->execute([$weekStart, $weekEnd, $weekStart, $weekEnd, $weekStart, $weekEnd]);
$report = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="filter-bar fade-in">
  <form method="GET" style="display:flex;gap:12px;align-items:center">
    <label style="color:var(--text-secondary);font-size:13px;font-weight:600">Week Start (Monday):</label>
    <input type="date" name="week_start" class="form-control" value="<?= htmlspecialchars($weekStart) ?>">
    <button class="btn btn-primary" type="submit">Generate Report</button>
  </form>
</div>

<div class="card fade-in">
  <div class="card-header">
    <div class="card-title">Report: <?= $weekStart ?> to <?= $weekEnd ?></div>
    <a href="/hrms/reports/export_csv.php?type=weekly&week_start=<?= $weekStart ?>" class="btn btn-secondary btn-sm"> Export CSV</a>
  </div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Employee</th><th>Department</th><th>Days Present</th><th>Actual Hours</th><th>Billable Hours</th><th>Util %</th></tr></thead>
      <tbody>
        <?php foreach($report as $r):
          $u = $r['total_hours'] > 0 ? round(($r['billable_hours']/$r['total_hours'])*100) : 0;
        ?>
        <tr>
          <td><div style="font-weight:600;color:var(--text-primary)"><?= htmlspecialchars($r['name']) ?></div></td>
          <td><?= htmlspecialchars($r['dept_name'] ?? '—') ?></td>
          <td><?= $r['days_present'] ?> / 7</td>
          <td><?= $r['total_hours'] ?>h</td>
          <td><?= $r['billable_hours'] ?>h</td>
          <td><span class="badge <?= $u>=80?'badge-green':($u>=50?'badge-orange':'badge-red') ?>"><?= $u ?>%</span></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($report)): ?><tr><td colspan="6" style="text-align:center;color:var(--text-muted)">No data for this week</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
