<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$pageTitle    = 'All Attendance';
$pageSubtitle = 'System-wide attendance records';

$search  = trim($_GET['search'] ?? '');
$dateF   = $_GET['date_from'] ?? '';
$dateT   = $_GET['date_to']   ?? '';
$statusF = $_GET['status']    ?? '';

$sql = "SELECT a.*, e.name as emp_name, d.dept_name FROM attendance a JOIN employees e ON e.id=a.employee_id LEFT JOIN departments d ON d.id=e.department_id WHERE 1=1";
$params = [];
if ($search)  { $sql .= " AND e.name LIKE ?"; $params[] = "%$search%"; }
if ($dateF)   { $sql .= " AND a.date >= ?";   $params[] = $dateF; }
if ($dateT)   { $sql .= " AND a.date <= ?";   $params[] = $dateT; }
if ($statusF) { $sql .= " AND a.status = ?";  $params[] = $statusF; }
$sql .= " ORDER BY a.date DESC, e.name LIMIT 200";

$stmt = $db->prepare($sql); $stmt->execute($params);
$records = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>
<div class="filter-bar fade-in">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;width:100%">
    <input type="text"   name="search"    class="search-input" placeholder="🔍 Employee name…" value="<?= htmlspecialchars($search) ?>">
    <input type="date"   name="date_from" class="form-control" style="width:160px" value="<?= htmlspecialchars($dateF) ?>">
    <input type="date"   name="date_to"   class="form-control" style="width:160px" value="<?= htmlspecialchars($dateT) ?>">
    <select name="status" class="form-control" style="width:140px">
      <option value="">All Statuses</option>
      <option value="present"  <?= $statusF==='present'?'selected':'' ?>>Present</option>
      <option value="remote"   <?= $statusF==='remote'?'selected':'' ?>>Remote</option>
      <option value="half-day" <?= $statusF==='half-day'?'selected':'' ?>>Half Day</option>
      <option value="absent"   <?= $statusF==='absent'?'selected':'' ?>>Absent</option>
    </select>
    <button class="btn btn-primary" type="submit">Filter</button>
    <a href="/hrms/attendance/hr_view.php" class="btn btn-secondary">Reset</a>
  </form>
</div>

<div class="card fade-in">
  <div class="card-header">
    <div class="card-title">Attendance Records <span class="badge badge-blue" style="margin-left:8px"><?= count($records) ?></span></div>
    <a href="/hrms/reports/export_csv.php?type=attendance" class="btn btn-secondary btn-sm"> Export CSV</a>
  </div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Employee</th><th>Department</th><th>Date</th><th>Status</th><th>Check-In</th><th>Check-Out</th></tr></thead>
      <tbody>
        <?php foreach($records as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['emp_name']) ?></td>
          <td><?= htmlspecialchars($r['dept_name'] ?? '—') ?></td>
          <td><?= $r['date'] ?></td>
          <td><?php $bc = match($r['status']){'present'=>'green','remote'=>'blue','half-day'=>'orange',default=>'red'}; ?>
            <span class="badge badge-<?= $bc ?>"><?= ucfirst($r['status']) ?></span></td>
          <td><?= $r['check_in'] ?? '—' ?></td>
          <td><?= $r['check_out'] ?? '—' ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($records)): ?><tr><td colspan="6" style="text-align:center;color:var(--text-muted)">No records found</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
