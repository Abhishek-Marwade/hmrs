<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('employee');

$db  = getDB();
$eid = currentEmployeeId();
$pageTitle    = 'Add Timesheet';
$pageSubtitle = 'Log billable and actual hours by project';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $projectCode  = trim($_POST['project_code']  ?? '');
    $workDate     = $_POST['work_date']           ?? date('Y-m-d');
    $billable     = (float)($_POST['billable_hours'] ?? 0);
    $actual       = (float)($_POST['actual_hours']   ?? 0);
    $desc         = trim($_POST['description']    ?? '');
    $tool         = trim($_POST['tool']           ?? '');
    $task         = trim($_POST['task']           ?? '');

    if (!$projectCode)  $errors[] = 'Project code is required.';
    if ($actual <= 0)   $errors[] = 'Actual hours must be greater than 0.';
    if ($billable < 0)  $errors[] = 'Billable hours cannot be negative.';
    if ($billable > $actual) $errors[] = 'Billable hours cannot exceed actual hours.';

    // Check if work_date is a company holiday (skip if emergency work)
    $isEmergency = isset($_POST['is_emergency']);
    if (empty($errors) && !$isEmergency) {
        $hol = $db->prepare("SELECT name FROM holidays WHERE holiday_date=?");
        $hol->execute([$workDate]);
        if ($hName = $hol->fetchColumn()) {
            $errors[] = "You cannot add a timesheet on a company holiday ($hName). If this is urgent, check the <strong>Emergency Work</strong> box.";
        }
    }

    if (empty($errors)) {
        $stmt = $db->prepare("INSERT INTO timesheets (employee_id, project_code, work_date, billable_hours, actual_hours, description, tool, task) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([$eid, $projectCode, $workDate, $billable, $actual, $desc, $tool, $task]);
        flashSet('success', 'Timesheet entry saved!');
        header('Location: /hrms/timesheets/view.php'); exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>
<?php foreach($errors as $e): ?><div class="alert alert-error"><span></span> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<div class="card fade-in" style="max-width:700px">
  <div class="card-header">
    <div class="card-title"> New Timesheet Entry</div>
    <a href="/hrms/timesheets/view.php" class="btn btn-secondary btn-sm">My Timesheets</a>
  </div>
  <form method="POST">
    <div class="form-grid">
      <div class="form-group">
        <label class="form-label">Project Code *</label>
        <input class="form-control" name="project_code" type="text" placeholder="e.g. PRJ-001" value="<?= htmlspecialchars($_POST['project_code'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Work Date *</label>
        <input class="form-control" name="work_date" type="date" value="<?= $_POST['work_date'] ?? date('Y-m-d') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Actual Hours *</label>
        <input class="form-control" name="actual_hours" type="number" step="0.5" min="0.5" max="24" placeholder="8.0" value="<?= htmlspecialchars($_POST['actual_hours'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Billable Hours</label>
        <input class="form-control" name="billable_hours" type="number" step="0.5" min="0" max="24" placeholder="6.0" value="<?= htmlspecialchars($_POST['billable_hours'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Task / Activity</label>
        <input class="form-control" name="task" type="text" placeholder="e.g. Backend Development" value="<?= htmlspecialchars($_POST['task'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Tool / Technology</label>
        <input class="form-control" name="tool" type="text" placeholder="e.g. VS Code, Jira, Postman" value="<?= htmlspecialchars($_POST['tool'] ?? '') ?>">
      </div>
    </div>
    <div class="form-group mt-4">
      <label class="form-label">Description</label>
      <textarea class="form-control" name="description" placeholder="What did you work on? Be specific…"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
    </div>
    <div class="form-group mt-4" style="background:rgba(255,170,0,0.1);border:1px solid rgba(255,170,0,0.4);border-radius:10px;padding:14px 16px;display:flex;align-items:center;gap:10px;">
      <input type="checkbox" name="is_emergency" id="is_emergency_ts" value="1" <?= isset($_POST['is_emergency']) ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:#f59e0b;cursor:pointer;">
      <label for="is_emergency_ts" style="margin:0;font-size:.92rem;color:#f59e0b;cursor:pointer;font-weight:600;"> Emergency Work — Override holiday restriction for urgent project work</label>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"> Save Timesheet</button>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
