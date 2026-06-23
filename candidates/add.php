<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$cand = null;
if ($id) {
    $stmt = $db->prepare("SELECT * FROM candidates WHERE id=?"); $stmt->execute([$id]); $cand = $stmt->fetch();
}

$pageTitle    = $cand ? 'Edit Candidate' : 'Add Candidate';
$pageSubtitle = $cand ? "Editing: {$cand['name']}" : 'Add a new candidate to the pipeline';
$statuses = ['applied','screening','interview','offer','hired','rejected'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'name'             => trim($_POST['name'] ?? ''),
        'email'            => trim($_POST['email'] ?? ''),
        'phone'            => trim($_POST['phone'] ?? ''),
        'position'         => trim($_POST['position'] ?? ''),
        'experience_years' => (int)($_POST['experience_years'] ?? 0),
        'status'           => $_POST['status'] ?? 'applied',
        'notes'            => trim($_POST['notes'] ?? ''),
        'applied_date'     => $_POST['applied_date'] ?? date('Y-m-d'),
    ];
    if (!$data['name'])     $errors[] = 'Name is required.';
    if (!$data['position']) $errors[] = 'Position is required.';

    if (empty($errors)) {
        if ($id) {
            $db->prepare("UPDATE candidates SET name=?,email=?,phone=?,position=?,experience_years=?,status=?,notes=?,applied_date=? WHERE id=?")
               ->execute([...$data, $id]);
            flashSet('success','Candidate updated.');
        } else {
            $db->prepare("INSERT INTO candidates (name,email,phone,position,experience_years,status,notes,applied_date) VALUES (?,?,?,?,?,?,?,?)")
               ->execute(array_values($data));
            flashSet('success',"Candidate '{$data['name']}' added.");
        }
        header('Location: /hrms/candidates/index.php'); exit;
    }
    $cand = array_merge($cand ?? [], $data);
}

require_once __DIR__ . '/../includes/header.php';
?>
<?php foreach($errors as $e): ?><div class="alert alert-error"><span></span> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
<div class="card fade-in">
  <div class="card-header">
    <div class="card-title"><?= $pageTitle ?></div>
    <a href="/hrms/candidates/index.php" class="btn btn-secondary btn-sm">← Back</a>
  </div>
  <form method="POST">
    <div class="form-grid">
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input class="form-control" name="name" type="text" placeholder="Candidate Name" value="<?= htmlspecialchars($cand['name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Email</label>
        <input class="form-control" name="email" type="email" value="<?= htmlspecialchars($cand['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Phone</label>
        <input class="form-control" name="phone" type="text" value="<?= htmlspecialchars($cand['phone'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Position Applied *</label>
        <input class="form-control" name="position" type="text" placeholder="e.g. Senior Developer" value="<?= htmlspecialchars($cand['position'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Experience (years)</label>
        <input class="form-control" name="experience_years" type="number" min="0" value="<?= $cand['experience_years'] ?? 0 ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Pipeline Status</label>
        <select class="form-control" name="status">
          <?php foreach($statuses as $s): ?>
          <option value="<?= $s ?>" <?= ($cand['status']??'applied')===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Applied Date</label>
        <input class="form-control" name="applied_date" type="date" value="<?= $cand['applied_date'] ?? date('Y-m-d') ?>">
      </div>
    </div>
    <div class="form-group mt-4">
      <label class="form-label">Notes</label>
      <textarea class="form-control" name="notes" placeholder="Interview notes, remarks…"><?= htmlspecialchars($cand['notes'] ?? '') ?></textarea>
    </div>
    <div class="form-actions">
      <a href="/hrms/candidates/index.php" class="btn btn-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary">💾 <?= $id ? 'Update' : 'Add Candidate' ?></button>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
