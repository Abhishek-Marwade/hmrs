<?php
require_once __DIR__ . '/../auth/auth_check.php';
requireRole('hr');

$db = getDB();
$type = $_GET['type'] ?? '';

// If no type is specified, show a UI to select what to export
if (empty($type)) {
    $pageTitle = 'Export Data (CSV)';
    $pageSubtitle = 'Download system records as CSV files';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <?php renderFlash(); ?>
    <div class="card fade-in" style="max-width:600px">
      <div class="card-header">
        <div class="card-title"> Select Data to Export</div>
      </div>
      <div style="padding: 24px;">
        <div style="display:flex; flex-direction:column; gap:16px;">
          <a href="?type=attendance" class="btn btn-secondary" style="justify-content:flex-start; padding: 12px 16px;">
            <span style="font-size:1.4rem; margin-right:16px"></span> 
            <div style="text-align:left">
              <div style="font-weight:600; color:var(--text-primary)">Export Attendance</div>
              <div style="font-size:0.85rem; color:var(--text-muted); margin-top:2px">Download all employee check-in and check-out records</div>
            </div>
          </a>
          <a href="?type=worklogs" class="btn btn-secondary" style="justify-content:flex-start; padding: 12px 16px;">
            <span style="font-size:1.4rem; margin-right:16px"></span> 
            <div style="text-align:left">
              <div style="font-weight:600; color:var(--text-primary)">Export Work Logs</div>
              <div style="font-size:0.85rem; color:var(--text-muted); margin-top:2px">Download daily task updates and hours worked</div>
            </div>
          </a>
          <a href="?type=timesheets" class="btn btn-secondary" style="justify-content:flex-start; padding: 12px 16px;">
            <span style="font-size:1.4rem; margin-right:16px"></span> 
            <div style="text-align:left">
              <div style="font-weight:600; color:var(--text-primary)">Export Timesheets</div>
              <div style="font-size:0.85rem; color:var(--text-muted); margin-top:2px">Download project timesheets (billable/actual hours)</div>
            </div>
          </a>
          <a href="?type=weekly" class="btn btn-secondary" style="justify-content:flex-start; padding: 12px 16px;">
            <span style="font-size:1.4rem; margin-right:16px"></span> 
            <div style="text-align:left">
              <div style="font-weight:600; color:var(--text-primary)">Export Weekly Report</div>
              <div style="font-size:0.85rem; color:var(--text-muted); margin-top:2px">Download aggregated attendance and hours for the week</div>
            </div>
          </a>
        </div>
      </div>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

if (!in_array($type, ['attendance', 'worklogs', 'timesheets', 'weekly'])) {
    flashSet('error', 'Invalid export type.');
    header('Location: /hrms/reports/export_csv.php');
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=hrms_{$type}_export_" . date('Ymd_His') . ".csv");
$out = fopen('php://output', 'w');

if ($type === 'attendance') {
    fputcsv($out, ['ID', 'Employee', 'Date', 'Status', 'Check-In', 'Check-Out']);
    $stmt = $db->query("SELECT a.id, e.name, a.date, a.status, a.check_in, a.check_out FROM attendance a JOIN employees e ON e.id=a.employee_id ORDER BY a.date DESC");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) fputcsv($out, $row);
}
elseif ($type === 'worklogs') {
    fputcsv($out, ['ID', 'Employee', 'Date', 'Task', 'Description', 'Hours', 'Status']);
    $stmt = $db->query("SELECT w.id, e.name, w.work_date, w.task_title, w.description, w.hours_worked, w.status FROM work_logs w JOIN employees e ON e.id=w.employee_id ORDER BY w.work_date DESC");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) fputcsv($out, $row);
}
elseif ($type === 'timesheets') {
    fputcsv($out, ['ID', 'Employee', 'Date', 'Project', 'Task', 'Tool', 'Actual Hrs', 'Billable Hrs']);
    $stmt = $db->query("SELECT t.id, e.name, t.work_date, t.project_code, t.task, t.tool, t.actual_hours, t.billable_hours FROM timesheets t JOIN employees e ON e.id=t.employee_id ORDER BY t.work_date DESC");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) fputcsv($out, $row);
}
elseif ($type === 'weekly') {
    $weekStart = $_GET['week_start'] ?? date('Y-m-d', strtotime('monday this week'));
    $weekEnd   = date('Y-m-d', strtotime($weekStart . ' + 6 days'));
    fputcsv($out, ["Weekly Report: $weekStart to $weekEnd"]);
    fputcsv($out, ['Employee', 'Department', 'Days Present', 'Actual Hours', 'Billable Hours']);

    $stmt = $db->prepare("SELECT
          e.name, d.dept_name,
          (SELECT COUNT(*) FROM attendance WHERE employee_id=e.id AND status='present' AND date BETWEEN ? AND ?) as days_present,
          (SELECT COALESCE(SUM(actual_hours),0) FROM timesheets WHERE employee_id=e.id AND work_date BETWEEN ? AND ?) as total_hours,
          (SELECT COALESCE(SUM(billable_hours),0) FROM timesheets WHERE employee_id=e.id AND work_date BETWEEN ? AND ?) as billable_hours
        FROM employees e LEFT JOIN departments d ON d.id=e.department_id ORDER BY e.name");
    $stmt->execute([$weekStart, $weekEnd, $weekStart, $weekEnd, $weekStart, $weekEnd]);
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) fputcsv($out, $row);
}

fclose($out);
exit;
