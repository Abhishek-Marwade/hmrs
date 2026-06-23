<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('employee');

$db  = getDB();
$eid = currentEmployeeId();
$pageTitle    = 'Mark Attendance';
$pageSubtitle = 'Record your daily attendance';

// Check already marked today
$chk = $db->prepare("SELECT * FROM attendance WHERE employee_id=? AND date=CURDATE()");
$chk->execute([$eid]);
$todayRow = $chk->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$todayRow) {
    $status   = $_POST['status'] ?? 'present';
    $checkIn  = $_POST['check_in'] ?? null;
    $checkOut = $_POST['check_out'] ?? null;

    $stmt = $db->prepare("INSERT INTO attendance (employee_id, date, status, check_in, check_out) VALUES (?, CURDATE(), ?, ?, ?)");
    $stmt->execute([$eid, $status, $checkIn ?: null, $checkOut ?: null]);
    flashSet('success', "Attendance marked as '$status' for today!");
    header('Location: /hrms/attendance/view.php'); exit;
}

// Last 10 records
$history = $db->prepare("SELECT * FROM attendance WHERE employee_id=? ORDER BY date DESC LIMIT 10");
$history->execute([$eid]);
$records = $history->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>

<?php if ($todayRow): ?>
<div class="alert alert-success"><span></span>
  Today's attendance is already marked — <strong><?= ucfirst($todayRow['status']) ?></strong>
  (<?= $todayRow['check_in'] ?? '—' ?> → <?= $todayRow['check_out'] ?? '—' ?>)
</div>
<?php else: ?>
<div class="card fade-in" style="max-width:560px;margin-bottom:24px">
  <div class="card-header"><div class="card-title"> Mark Today's Attendance</div></div>
  <form method="POST">
    <div class="form-grid">
      <div class="form-group">
        <label class="form-label">Status *</label>
        <select class="form-control" name="status">
          <option value="present"> Present</option>
          <option value="remote"> Remote / WFH</option>
          <option value="half-day">🌗 Half Day</option>
          <option value="absent"> Absent</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Check-In Time</label>
        <input class="form-control" type="time" name="check_in" value="<?= date('H:i') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Check-Out Time (optional)</label>
        <input class="form-control" type="time" name="check_out">
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"> Mark Attendance</button>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="card fade-in fade-in-delay-1">
  <div class="card-header">
    <div class="card-title">Recent Attendance</div>
    <a href="/hrms/attendance/view.php" class="btn btn-secondary btn-sm">Full History</a>
  </div>
  <div class="table-wrapper">
    <table class="data-table">
      <thead><tr><th>Date</th><th>Status</th><th>Check-In</th><th>Check-Out</th></tr></thead>
      <tbody>
        <?php foreach($records as $r): ?>
        <tr>
          <td><?= $r['date'] ?></td>
          <td><?php $bc = match($r['status']){'present'=>'green','remote'=>'blue','half-day'=>'orange',default=>'red'}; ?>
            <span class="badge badge-<?= $bc ?>"><?= ucfirst($r['status']) ?></span></td>
          <td><?= $r['check_in'] ?? '—' ?></td>
          <td><?= $r['check_out'] ?? '—' ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($records)): ?><tr><td colspan="4" style="text-align:center;color:var(--text-muted)">No records</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
