<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('employee');

$db  = getDB();
$eid = currentEmployeeId();
$pageTitle    = 'Log Work';
$pageSubtitle = 'Record your daily tasks and progress';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $taskTitle   = trim($_POST['task_title'] ?? '');
    $desc        = trim($_POST['description'] ?? '');
    $hours       = (float)($_POST['hours_worked'] ?? 0);
    $status      = $_POST['status'] ?? 'in-progress';
    $workDate    = $_POST['work_date'] ?? date('Y-m-d');

    if (!$taskTitle)    $errors[] = 'Task title is required.';
    if ($hours <= 0)    $errors[] = 'Hours worked must be greater than 0.';
    if ($hours > 24)    $errors[] = 'Hours cannot exceed 24.';

    // Check if work_date is a company holiday (skip if emergency work)
    $isEmergency = isset($_POST['is_emergency']);
    if (empty($errors) && !$isEmergency) {
        $hol = $db->prepare("SELECT name FROM holidays WHERE holiday_date=?");
        $hol->execute([$workDate]);
        if ($hName = $hol->fetchColumn()) {
            $errors[] = "You cannot log work on a company holiday ($hName). If this is urgent, check the <strong>Emergency Work</strong> box.";
        }
    }

    if (empty($errors)) {
        $stmt = $db->prepare("INSERT INTO work_logs (employee_id, work_date, task_title, description, hours_worked, status) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$eid, $workDate, $taskTitle, $desc, $hours, $status]);
        flashSet('success', 'Work log added successfully!');
        header('Location: /hrms/work_logs/view.php'); exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>
<?php foreach($errors as $e): ?><div class="alert alert-error"><span></span> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<div class="card fade-in" style="max-width:640px">
  <div class="card-header">
    <div class="card-title"> Add Work Log</div>
    <a href="/hrms/work_logs/view.php" class="btn btn-secondary btn-sm">My Logs</a>
  </div>
  <form method="POST">
    <div class="form-grid">
      <div class="form-group">
        <label class="form-label">Task Title *</label>
        <input class="form-control" name="task_title" type="text" placeholder="e.g. Implemented login API" value="<?= htmlspecialchars($_POST['task_title'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Work Date *</label>
        <input class="form-control" name="work_date" type="date" value="<?= $_POST['work_date'] ?? date('Y-m-d') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Hours Worked *</label>
        <input class="form-control" name="hours_worked" type="number" step="0.5" min="0.5" max="24" placeholder="e.g. 6" value="<?= htmlspecialchars($_POST['hours_worked'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Status</label>
        <select class="form-control" name="status">
          <option value="in-progress"> In Progress</option>
          <option value="completed"> Completed</option>
          <option value="blocked"> Blocked</option>
        </select>
      </div>
    </div>
    <div class="form-group mt-4">
      <label class="form-label">Description</label>
      <textarea class="form-control" name="description" placeholder="Detailed description of what was done…"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
    </div>
    <div class="form-group mt-4" style="background:rgba(255,170,0,0.1);border:1px solid rgba(255,170,0,0.4);border-radius:10px;padding:14px 16px;display:flex;align-items:center;gap:10px;">
      <input type="checkbox" name="is_emergency" id="is_emergency" value="1" <?= isset($_POST['is_emergency']) ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:#f59e0b;cursor:pointer;">
      <label for="is_emergency" style="margin:0;font-size:.92rem;color:#f59e0b;cursor:pointer;font-weight:600;"> Emergency Work — Override holiday restriction for urgent project work</label>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"> Save Work Log</button>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
