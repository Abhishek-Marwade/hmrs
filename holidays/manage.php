<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$pageTitle    = 'Company Holidays';
$pageSubtitle = 'Manage global off-days';

// Delete a holiday
if (isset($_GET['delete'])) {
    $stmt = $db->prepare("DELETE FROM holidays WHERE id=?");
    $stmt->execute([$_GET['delete']]);
    flashSet('success', 'Holiday removed.');
    header('Location: /hrms/holidays/manage.php');
    exit;
}

$errors = [];
// Add a holiday
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $date = trim($_POST['holiday_date'] ?? '');

    if (!$name || !$date) $errors[] = "Please provide both name and date.";
    
    // Check for duplicate date
    if (empty($errors)) {
        $stmt = $db->prepare("SELECT id FROM holidays WHERE holiday_date=?");
        $stmt->execute([$date]);
        if ($stmt->fetch()) $errors[] = "A holiday already exists for this date.";
    }

    if (empty($errors)) {
        $stmt = $db->prepare("INSERT INTO holidays (name, holiday_date) VALUES (?, ?)");
        $stmt->execute([$name, $date]);
        flashSet('success', 'Holiday added successfully!');
        header('Location: /hrms/holidays/manage.php');
        exit;
    }
}

// Fetch holidays
$stmt = $db->query("SELECT * FROM holidays ORDER BY holiday_date DESC");
$holidays = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<?php renderFlash(); ?>
<?php foreach($errors as $e): ?><div class="alert alert-error"><span></span> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<div class="grid-2 fade-in" style="align-items:start">
    <div class="card">
        <div class="card-header"><div class="card-title">Add Holiday</div></div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Holiday Name</label>
                <input class="form-control" type="text" name="name" placeholder="e.g. Independence Day" required>
            </div>
            <div class="form-group mt-3">
                <label class="form-label">Date</label>
                <input class="form-control" type="date" name="holiday_date" required>
            </div>
            <div class="form-actions mt-4">
                <button type="submit" class="btn btn-primary">➕ Add Holiday</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><div class="card-title">All Holidays</div></div>
        <div class="table-wrapper">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Name</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($holidays as $h): ?>
                    <tr>
                        <td style="white-space:nowrap"><?= $h['holiday_date'] ?></td>
                        <td style="font-weight:600;color:var(--text-primary)"><?= htmlspecialchars($h['name']) ?></td>
                        <td>
                            <a href="?delete=<?= $h['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove this holiday?')"></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($holidays)): ?>
                    <tr><td colspan="3" style="text-align:center;color:var(--text-muted)">No holidays scheduled</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
