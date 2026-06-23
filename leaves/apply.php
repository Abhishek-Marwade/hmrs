<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('employee');

$db  = getDB();
$eid = currentEmployeeId();
$pageTitle    = 'Apply for Leave';
$pageSubtitle = 'Submit a leave request';

$errors = [];
$year = date('Y');

// Count casual leaves already used this year (approved only)
$clStmt = $db->prepare("
    SELECT COALESCE(SUM(DATEDIFF(to_date, from_date) + 1), 0) AS used
    FROM leaves
    WHERE employee_id = ? AND leave_type = 'casual' AND status = 'approved' AND YEAR(from_date) = ?
");
$clStmt->execute([$eid, $year]);
$casualUsed = (int) $clStmt->fetchColumn();
$casualRemaining = max(0, 2 - $casualUsed);

// Count sick leaves taken this year (for display)
$slStmt = $db->prepare("
    SELECT COALESCE(SUM(DATEDIFF(to_date, from_date) + 1), 0) AS used
    FROM leaves
    WHERE employee_id = ? AND leave_type = 'sick' AND status = 'approved' AND YEAR(from_date) = ?
");
$slStmt->execute([$eid, $year]);
$sickUsed = (int) $slStmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type    = $_POST['leave_type']  ?? 'casual';
    $from    = $_POST['from_date']   ?? '';
    $to      = $_POST['to_date']     ?? '';
    $reason  = trim($_POST['reason'] ?? '');

    if (!$from || !$to)        $errors[] = 'Please select both from and to dates.';
    if ($from > $to)           $errors[] = 'From date must be before or equal to to date.';
    if (!$reason)              $errors[] = 'Please provide a reason.';

    // Calculate requested days
    $requestedDays = 0;
    if ($from && $to && $from <= $to) {
        $requestedDays = (strtotime($to) - strtotime($from)) / 86400 + 1;
    }

    // Casual leave: check the 2-day annual limit
    if (empty($errors) && $type === 'casual') {
        if (($casualUsed + $requestedDays) > 2) {
            $errors[] = "You have used <strong>$casualUsed of 2</strong> casual leaves this year. You cannot take <strong>$requestedDays</strong> more day(s).";
        }
    }

    if (empty($errors)) {
        if ($type === 'casual') {
            // Auto-approve casual leaves
            $stmt = $db->prepare("INSERT INTO leaves (employee_id, leave_type, from_date, to_date, reason, status) VALUES (?,?,?,?,?,'approved')");
            $stmt->execute([$eid, $type, $from, $to, $reason]);
            flashSet('success', ' Casual leave auto-approved! (' . $requestedDays . ' day' . ($requestedDays > 1 ? 's' : '') . ')');
        } else {
            // Sick leave: pending — requires manager approval
            $stmt = $db->prepare("INSERT INTO leaves (employee_id, leave_type, from_date, to_date, reason, status) VALUES (?,?,?,?,?,'pending')");
            $stmt->execute([$eid, $type, $from, $to, $reason]);
            flashSet('success', ' Sick leave application submitted! Awaiting manager approval.');
        }
        header('Location: /hrms/leaves/view.php'); exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>
<?php foreach($errors as $e): ?><div class="alert alert-error"><span></span> <?= $e ?></div><?php endforeach; ?>

<!-- Leave Balance Cards -->
<div class="stat-grid fade-in" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
  <div class="stat-card">
    <div class="stat-icon green"></div>
    <div><div class="stat-value"><?= $casualRemaining ?> / 2</div><div class="stat-label">Casual Leaves Remaining</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon orange"></div>
    <div><div class="stat-value"><?= $casualUsed ?></div><div class="stat-label">Casual Used This Year</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon purple"></div>
    <div><div class="stat-value"><?= $sickUsed ?></div><div class="stat-label">Sick Leave Days (Approved)</div></div>
  </div>
</div>

<div class="card fade-in" style="max-width:560px">
  <div class="card-header">
    <div class="card-title"> New Leave Application</div>
    <a href="/hrms/leaves/view.php" class="btn btn-secondary btn-sm">My Leaves</a>
  </div>
  <form method="POST">
    <div class="form-grid">
      <div class="form-group">
        <label class="form-label">Leave Type *</label>
        <select class="form-control" name="leave_type" id="leave_type_select">
          <option value="casual" <?= ($_POST['leave_type'] ?? '') === 'casual' ? 'selected' : '' ?>> Casual Leave (<?= $casualRemaining ?> remaining)</option>
          <option value="sick" <?= ($_POST['leave_type'] ?? '') === 'sick' ? 'selected' : '' ?>> Sick Leave (Manager Approval)</option>
        </select>
      </div>
      <div class="form-group" style="visibility:hidden"></div>
      <div class="form-group">
        <label class="form-label">From Date *</label>
        <input class="form-control" type="date" name="from_date" value="<?= $_POST['from_date'] ?? '' ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">To Date *</label>
        <input class="form-control" type="date" name="to_date" value="<?= $_POST['to_date'] ?? '' ?>" required>
      </div>
    </div>

    <!-- Info banners -->
    <div id="casual-info" class="form-group mt-4" style="background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.4);border-radius:10px;padding:14px 16px;font-size:.92rem;color:#10b981;font-weight:500;">
       Casual leaves are <strong>auto-approved</strong> instantly. You have <strong><?= $casualRemaining ?></strong> of 2 remaining this year.
    </div>
    <div id="sick-info" class="form-group mt-4" style="background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.4);border-radius:10px;padding:14px 16px;font-size:.92rem;color:#f59e0b;font-weight:500;display:none;">
       Sick leave requires <strong>manager approval</strong>. Your request will remain pending until your reporting manager reviews it.
    </div>

    <div class="form-group mt-4">
      <label class="form-label">Reason *</label>
      <textarea class="form-control" name="reason" placeholder="Briefly explain the reason for leave…" required><?= htmlspecialchars($_POST['reason'] ?? '') ?></textarea>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"> Submit Application</button>
    </div>
  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sel = document.getElementById('leave_type_select');
    const casualInfo = document.getElementById('casual-info');
    const sickInfo = document.getElementById('sick-info');
    function toggle() {
        if (sel.value === 'casual') {
            casualInfo.style.display = '';
            sickInfo.style.display = 'none';
        } else {
            casualInfo.style.display = 'none';
            sickInfo.style.display = '';
        }
    }
    sel.addEventListener('change', toggle);
    // Set initial state based on POST or default
    <?php if (($_POST['leave_type'] ?? '') === 'sick'): ?>
    sickInfo.style.display = '';
    casualInfo.style.display = 'none';
    <?php endif; ?>
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
