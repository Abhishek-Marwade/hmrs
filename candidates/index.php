<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$pageTitle    = 'Candidate Pipeline';
$pageSubtitle = 'Hiring funnel & status tracking';

$stages = ['applied','screening','interview','offer','hired','rejected'];
$all = $db->query("SELECT * FROM candidates ORDER BY applied_date DESC")->fetchAll();
$byStage = [];
foreach($stages as $s) $byStage[$s] = [];
foreach($all as $c) $byStage[$c['status']][] = $c;

$stageColors = ['applied'=>'gray','screening'=>'blue','interview'=>'orange','offer'=>'purple','hired'=>'green','rejected'=>'red'];

require_once __DIR__ . '/../includes/header.php';
?>
<?php renderFlash(); ?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
  <div style="color:var(--text-secondary);font-size:13px">Total: <?= count($all) ?> candidates</div>
  <a href="/hrms/candidates/add.php" class="btn btn-primary">➕ Add Candidate</a>
</div>

<div class="kanban-board fade-in">
  <?php foreach($stages as $stage): ?>
  <div class="kanban-col">
    <div class="kanban-col-header">
      <span class="kanban-col-title"><?= ucfirst($stage) ?></span>
      <span class="kanban-count"><?= count($byStage[$stage]) ?></span>
    </div>
    <?php foreach($byStage[$stage] as $c): ?>
    <div class="kanban-card">
      <div class="kanban-card-name"><?= htmlspecialchars($c['name']) ?></div>
      <div class="kanban-card-pos"><?= htmlspecialchars($c['position']) ?></div>
      <div class="kanban-card-exp"> <?= $c['applied_date'] ?? '—' ?></div>
      <?php if($c['experience_years']): ?>
      <div class="kanban-card-exp"> <?= $c['experience_years'] ?> yrs experience</div>
      <?php endif; ?>
      <div style="display:flex;gap:6px;margin-top:10px">
        <a href="/hrms/candidates/edit.php?id=<?= $c['id'] ?>" class="btn btn-secondary btn-sm" style="font-size:11px;padding:4px 8px">✏️ Edit</a>
        <a href="/hrms/candidates/delete.php?id=<?= $c['id'] ?>" class="btn btn-danger btn-sm" style="font-size:11px;padding:4px 8px" onclick="return confirm('Delete?')">🗑</a>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if(empty($byStage[$stage])): ?>
    <div style="text-align:center;color:var(--text-muted);font-size:12px;padding:20px 0">Empty</div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
