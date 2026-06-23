<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!empty($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'hr':      header('Location: /hrms/dashboard/hr_dashboard.php'); break;
        case 'manager': header('Location: /hrms/dashboard/manager_dashboard.php'); break;
        default:        header('Location: /hrms/dashboard/employee_dashboard.php');
    }
    exit;
}
header('Location: /hrms/auth/login.php');
exit;
