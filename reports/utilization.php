<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$pageTitle    = 'Resource Utilization';
$pageSubtitle = 'Company-wide billable vs non-billable metrics';

$month = (int)($_GET['month'] ?? date('m'));
$year  = (int)($_GET['year']  ?? date('Y'));

$sql = "SELECT
          e.name, d.dept_name,
          COALESCE(SUM(t.actual_hours),0) as ah,
          COALESCE(SUM(t.billable_hours),0) as bh
        FROM employees e
        LEFT JOIN departments d ON d.id=e.department_id
        LEFT JOIN timesheets t ON t.employee_id=e.id AND MONTH(t.work_date)=? AND YEAR(t.work_date)=?
        GROUP BY e.id, e.name, d.dept_name
        ORDER BY ah DESC, e.name";
$stmt = $db->prepare($sql);
$stmt->execute([$month, $year]);
$data = $stmt->fetchAll();

$totalAh = array_sum(array_column($data, 'ah'));
$totalBh = array_sum(array_column($data, 'bh'));
$avgUtil = $totalAh > 0 ? round(($totalBh / $totalAh) * 100) : 0;

require_once __DIR__ . '/../includes/header.php';
?>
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
</div>

<div class="stat-grid fade-in">
  <div class="stat-card"><div class="stat-icon purple"></div><div><div class="stat-value"><?= $avgUtil ?>%</div><div class="stat-label">Company Avg Utilization</div></div></div>
  <div class="stat-card"><div class="stat-icon cyan"></div><div><div class="stat-value"><?= round($totalAh,1) ?>h</div><div class="stat-label">Total Actual Hours</div></div></div>
  <div class="stat-card"><div class="stat-icon green"></div><div><div class="stat-value"><?= round($totalBh,1) ?>h</div><div class="stat-label">Total Billable Hours</div></div></div>
</div>

<div class="grid-2 fade-in fade-in-delay-1">
  <div class="card">
    <div class="card-header"><div class="card-title">Employee Utilization — <?= date('F Y', mktime(0,0,0,$month,1,$year)) ?></div></div>
    <div class="table-wrapper" style="max-height:500px;overflow-y:auto">
      <table class="data-table">
        <thead style="position:sticky;top:0;background:var(--glass-bg);z-index:10">
          <tr><th>Employee</th><th>Dept</th><th>Actual</th><th>Billable</th><th>Util %</th></tr>
        </thead>
        <tbody>
          <?php foreach($data as $r):
            if($r['ah']==0) continue;
            $u = round(($r['bh']/$r['ah'])*100);
          ?>
          <tr>
            <td style="font-weight:600;color:var(--text-primary)"><?= htmlspecialchars($r['name']) ?></td>
            <td style="font-size:12px"><?= htmlspecialchars($r['dept_name'] ?? '—') ?></td>
            <td><?= $r['ah'] ?>h</td>
            <td><?= $r['bh'] ?>h</td>
            <td><span class="badge <?= $u>=80?'badge-green':($u>=50?'badge-orange':'badge-red') ?>"><?= $u ?>%</span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><div class="card-title">Top Performers</div><div class="card-subtitle">Highest billable hours</div></div>
    <div class="chart-container"><canvas id="utilChart"></canvas></div>
  </div>
</div>

<script>
const topPerf = <?= json_encode(array_slice(array_filter($data, fn($x)=>$x['ah']>0), 0, 8)) ?>;
topPerf.sort((a,b) => b.bh - a.bh);
const labels = topPerf.map(x => x.name);
const billable = topPerf.map(x => x.bh);

createBarChart(document.getElementById('utilChart').getContext('2d'), labels, [
  { label:'Billable Hours', data:billable, backgroundColor:hexAlpha(PALETTE.green,.7), borderRadius:6, borderSkipped:false }
], { indexAxis: 'y' });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
