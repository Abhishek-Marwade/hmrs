<?php
// includes/header.php
// Usage: require_once __DIR__.'/../includes/header.php';
// Before including, set $pageTitle and $pageSubtitle

global $currentUser;
$name = $currentUser['name'] ?? $currentUser['email'] ?? 'User';
$role = $currentUser['role'] ?? 'employee';
$init = initials($name);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= htmlspecialchars($pageTitle ?? 'HRMS') ?> — HRMS</title>
  <meta name="description" content="<?= htmlspecialchars($pageSubtitle ?? 'HR Management System') ?>">
  <link rel="stylesheet" href="/hrms/assets/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <script src="/hrms/assets/js/charts.js"></script>
</head>
<body>
<div class="layout">
<!-- ── SIDEBAR ──────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">HR</div>
    <div class="brand-text">
      <span class="brand-name">HRMS Portal</span>
      <span class="brand-role"><?= ucfirst($role) ?> Panel</span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <?php if ($role === 'hr'): ?>
      <div class="nav-section-label">Overview</div>
      <a href="/hrms/dashboard/hr_dashboard.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'hr_dashboard')?'active':'' ?>">
        <span class="nav-icon"></span> Dashboard
      </a>

      <div class="nav-section-label">People</div>
      <a href="/hrms/employees/index.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/employees/')?'active':'' ?>">
        <span class="nav-icon"></span> Employees
      </a>
      <a href="/hrms/departments/index.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/departments/')?'active':'' ?>">
        <span class="nav-icon"></span> Departments
      </a>
      <a href="/hrms/candidates/index.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/candidates/')?'active':'' ?>">
        <span class="nav-icon"></span> Candidates
      </a>

      <div class="nav-section-label">Records</div>
      <a href="/hrms/attendance/hr_view.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/attendance/')?'active':'' ?>">
        <span class="nav-icon"></span> Attendance
      </a>
      <a href="/hrms/leaves/hr_manage.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/leaves/')?'active':'' ?>">
        <span class="nav-icon"></span> Leave Requests
      </a>
      <a href="/hrms/work_logs/hr_view.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/work_logs/')?'active':'' ?>">
        <span class="nav-icon"></span> Work Logs
      </a>
      <a href="/hrms/timesheets/hr_view.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/timesheets/')?'active':'' ?>">
        <span class="nav-icon"></span> Timesheets
      </a>
      <a href="/hrms/holidays/manage.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/holidays/')?'active':'' ?>">
        <span class="nav-icon"></span> Company Holidays
      </a>

      <div class="nav-section-label">Reports</div>
      <a href="/hrms/reports/weekly_report.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'weekly')?'active':'' ?>">
        <span class="nav-icon"></span> Weekly Report
      </a>
      <a href="/hrms/reports/utilization.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'utilization')?'active':'' ?>">
        <span class="nav-icon"></span> Utilization
      </a>
      <a href="/hrms/reports/export_csv.php" class="nav-item">
        <span class="nav-icon"></span> Export CSV
      </a>

    <?php elseif ($role === 'manager'): ?>
      <div class="nav-section-label">Overview</div>
      <a href="/hrms/dashboard/manager_dashboard.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'manager_dashboard')?'active':'' ?>">
        <span class="nav-icon"></span> Team Dashboard
      </a>

      <div class="nav-section-label">Team</div>
      <a href="/hrms/attendance/manager_view.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/attendance/')?'active':'' ?>">
        <span class="nav-icon"></span> Team Attendance
      </a>
      <a href="/hrms/leaves/manager_view.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/leaves/')?'active':'' ?>">
        <span class="nav-icon"></span> Team Leaves
      </a>
      <a href="/hrms/work_logs/manager_view.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/work_logs/')?'active':'' ?>">
        <span class="nav-icon"></span> Team Work Logs
      </a>
      <a href="/hrms/timesheets/manager_view.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/timesheets/')?'active':'' ?>">
        <span class="nav-icon"></span> Team Timesheets
      </a>

    <?php else: ?>
      <div class="nav-section-label">My Workspace</div>
      <a href="/hrms/dashboard/employee_dashboard.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'employee_dashboard')?'active':'' ?>">
        <span class="nav-icon"></span> Dashboard
      </a>

      <div class="nav-section-label">Daily</div>
      <a href="/hrms/attendance/mark.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/attendance/')?'active':'' ?>">
        <span class="nav-icon"></span> Attendance
      </a>
      <a href="/hrms/leaves/apply.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/leaves/')?'active':'' ?>">
        <span class="nav-icon"></span> Leave
      </a>
      <a href="/hrms/work_logs/add.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/work_logs/')?'active':'' ?>">
        <span class="nav-icon"></span> Work Log
      </a>
      <a href="/hrms/timesheets/add.php" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/timesheets/')?'active':'' ?>">
        <span class="nav-icon"></span> Timesheet
      </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar"><?= $init ?></div>
      <div class="user-info">
        <div class="user-name"><?= htmlspecialchars(explode(' ', $name)[0]) ?></div>
        <div class="user-role"><?= ucfirst($role) ?></div>
      </div>
      <a href="/hrms/auth/logout.php" class="btn-icon" style="margin-left:auto" data-tooltip="Logout"></a>
    </div>
  </div>
</aside>

<!-- ── MAIN ──────────────────────────────────────────── -->
<main class="main-content">
  <header class="top-header">
    <div>
      <div class="page-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></div>
      <?php if (!empty($pageSubtitle)): ?>
        <div class="page-subtitle"><?= htmlspecialchars($pageSubtitle) ?></div>
      <?php endif; ?>
    </div>
    <div class="header-actions">
      <span class="badge badge-blue"><?= ucfirst($role) ?></span>
      <a href="/hrms/auth/logout.php" class="btn btn-secondary btn-sm">Logout</a>
    </div>
  </header>
  <div class="page-body">
