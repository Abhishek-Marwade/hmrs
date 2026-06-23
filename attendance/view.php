<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('employee');

$db  = getDB();
$eid = currentEmployeeId();
$pageTitle    = 'My Attendance';
$pageSubtitle = 'Full attendance history';

$month = (int)($_GET['month'] ?? date('m'));
$year  = (int)($_GET['year']  ?? date('Y'));

$stmt = $db->prepare("SELECT * FROM attendance WHERE employee_id=? AND MONTH(date)=? AND YEAR(date)=? ORDER BY date DESC");
$stmt->execute([$eid, $month, $year]);
$records = $stmt->fetchAll();

$counts = ['present'=>0,'remote'=>0,'half-day'=>0,'absent'=>0];
foreach($records as $r) $counts[$r['status']] = ($counts[$r['status']] ?? 0) + 1;

require_once __DIR__ . '/../includes/header.php';
?>
<div class="stat-grid fade-in" style="margin-bottom:20px">
  <div class="stat-card"><div class="stat-icon green"></div><div><div class="stat-value"><?= $counts['present'] ?></div><div class="stat-label">Present</div></div></div>
  <div class="stat-card"><div class="stat-icon blue"></div><div><div class="stat-value"><?= $counts['remote'] ?></div><div class="stat-label">Remote</div></div></div>
  <div class="stat-card"><div class="stat-icon orange">🌗</div><div><div class="stat-value"><?= $counts['half-day'] ?></div><div class="stat-label">Half Day</div></div></div>
  <div class="stat-card"><div class="stat-icon red"></div><div><div class="stat-value"><?= $counts['absent'] ?></div><div class="stat-label">Absent</div></div></div>
</div>

<div class="filter-bar fade-in">
  <form method="GET" style="display:flex;gap:12px">
    <select name="month" class="form-control" style="width:160px">
      <?php for($m=1;$m<=12;$m++): ?>
        <option value="<?= $m ?>" <?= $m==$month?'selected':'' ?>><?= date('F',mktime(0,0,0,$m,1)) ?></option>
      <?php endfor; ?>
    </select>
    <select name="year" class="form-control" style="width:100px">
      <?php for($y=date('Y');$y>=date('Y')-3;$y--): ?>
        <option value="<?= $y ?>" <?= $y==$year?'selected':'' ?>><?= $y ?></option>
      <?php endfor; ?>
    </select>
    <button class="btn btn-primary" type="submit">Filter</button>
  </form>
  <a href="/hrms/attendance/mark.php" class="btn btn-primary" style="margin-left:auto"> Mark Today</a>
</div>

<div class="card fade-in fade-in-delay-1">
  <div class="card-header"><div class="card-title">Attendance — <?= date('F Y',mktime(0,0,0,$month,1,$year)) ?></div></div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Date</th><th>Day</th><th>Status</th><th>Check-In</th><th>Check-Out</th><th>Hours</th></tr></thead>
      <tbody>
        <?php foreach($records as $r):
          $hrs = '';
          if ($r['check_in'] && $r['check_out']) {
            $diff = strtotime($r['check_out']) - strtotime($r['check_in']);
            $hrs  = round($diff/3600, 1) . 'h';
          }
        ?>
        <tr>
          <td><?= $r['date'] ?></td>
          <td style="color:var(--text-muted)"><?= date('l',strtotime($r['date'])) ?></td>
          <td><?php $bc = match($r['status']){'present'=>'green','remote'=>'blue','half-day'=>'orange',default=>'red'}; ?>
            <span class="badge badge-<?= $bc ?>"><?= ucfirst($r['status']) ?></span></td>
          <td><?= $r['check_in'] ?? '—' ?></td>
          <td><?= $r['check_out'] ?? '—' ?></td>
          <td><?= $hrs ?: '—' ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($records)): ?><tr><td colspan="6" style="text-align:center;color:var(--text-muted)">No records this month</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
