<?php
// includes/leave_calendar.php
$db = getDB();
$eid = currentEmployeeId();
$year = date('Y');
$month = date('m');

// 1. Calculate casual leaves used this year (approved)
$clStmt = $db->prepare("
    SELECT COALESCE(SUM(DATEDIFF(to_date, from_date) + 1), 0) AS used
    FROM leaves
    WHERE employee_id = ? AND leave_type = 'casual' AND status = 'approved' AND YEAR(from_date) = ?
");
$clStmt->execute([$eid, $year]);
$casualUsed = (int) $clStmt->fetchColumn();
$casualRemaining = max(0, 2 - $casualUsed);

// 2. Calculate sick leaves used this year (approved)
$slStmt = $db->prepare("
    SELECT COALESCE(SUM(DATEDIFF(to_date, from_date) + 1), 0) AS used
    FROM leaves
    WHERE employee_id = ? AND leave_type = 'sick' AND status = 'approved' AND YEAR(from_date) = ?
");
$slStmt->execute([$eid, $year]);
$sickUsed = (int) $slStmt->fetchColumn();

// 3. Pending sick leaves
$pendStmt = $db->prepare("
    SELECT COUNT(*) FROM leaves
    WHERE employee_id = ? AND leave_type = 'sick' AND status = 'pending' AND YEAR(from_date) = ?
");
$pendStmt->execute([$eid, $year]);
$sickPending = (int) $pendStmt->fetchColumn();

// 4. Build the calendar for the current month
$firstDayOfMonth = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = date('t', $firstDayOfMonth);
$startDayOfWeek = date('w', $firstDayOfMonth); // 0 (Sun) to 6 (Sat)

// Get all leaves (approved or pending) that touch this month
$stmtMonth = $db->prepare("
    SELECT from_date, to_date, status, leave_type 
    FROM leaves 
    WHERE employee_id=? 
      AND status IN ('approved', 'pending')
      AND (
        (MONTH(from_date) = ? AND YEAR(from_date) = ?) OR 
        (MONTH(to_date) = ? AND YEAR(to_date) = ?)
      )
");
$stmtMonth->execute([$eid, $month, $year, $month, $year]);
$monthLeaves = $stmtMonth->fetchAll();

// Fetch company holidays for this month
$stmtHol = $db->prepare("SELECT holiday_date, name FROM holidays WHERE MONTH(holiday_date)=? AND YEAR(holiday_date)=?");
$stmtHol->execute([$month, $year]);
$holidaysList = $stmtHol->fetchAll();

function getLeaveStatusForDay($day, $month, $year, $leaves, $holidays) {
    $currentDate = sprintf('%04d-%02d-%02d', $year, $month, $day);
    
    // Check holidays first
    foreach ($holidays as $h) {
        if ($h['holiday_date'] === $currentDate) {
            return ['status' => 'holiday', 'name' => $h['name']];
        }
    }
    
    // Check leaves
    foreach ($leaves as $l) {
        if ($currentDate >= $l['from_date'] && $currentDate <= $l['to_date']) {
            return ['status' => $l['status'], 'name' => ucfirst($l['leave_type']) . ' — ' . ucfirst($l['status'])];
        }
    }
    return ['status' => false, 'name' => 'Work Day'];
}
?>

<div class="card fade-in mb-4">
  <div class="card-header">
    <div class="card-title">My Leaves & Calendar — <?= date('F Y') ?></div>
  </div>
  
  <div class="grid-2" style="gap:24px; align-items:start;">
    <!-- Leave Balances -->
    <div>
        <div class="stat-grid" style="grid-template-columns:1fr 1fr; margin-bottom:0">
          <div class="stat-card" style="margin-bottom:12px">
            <div class="stat-icon green"></div>
            <div><div class="stat-value"><?= $casualRemaining ?> / 2</div><div class="stat-label">Casual Remaining</div></div>
          </div>
          <div class="stat-card" style="margin-bottom:12px">
            <div class="stat-icon orange"></div>
            <div><div class="stat-value"><?= $casualUsed ?></div><div class="stat-label">Casual Used</div></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon purple"></div>
            <div><div class="stat-value"><?= $sickUsed ?></div><div class="stat-label">Sick Days (Approved)</div></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon" style="background:rgba(245,158,11,0.12);color:#f59e0b"></div>
            <div><div class="stat-value"><?= $sickPending ?></div><div class="stat-label">Sick (Pending)</div></div>
          </div>
        </div>
    </div>

    <!-- Mini Calendar -->
    <div>
        <div class="calendar-grid">
            <div class="cal-header">Sun</div>
            <div class="cal-header">Mon</div>
            <div class="cal-header">Tue</div>
            <div class="cal-header">Wed</div>
            <div class="cal-header">Thu</div>
            <div class="cal-header">Fri</div>
            <div class="cal-header">Sat</div>
            
            <?php 
            // Empty slots before the first day
            for ($i = 0; $i < $startDayOfWeek; $i++) {
                echo '<div class="cal-day empty"></div>';
            }
            
            // Days of the month
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $statusData = getLeaveStatusForDay($day, $month, $year, $monthLeaves, $holidaysList);
                $status = $statusData['status'];
                $title  = $statusData['name'];
                
                $classes = ['cal-day'];
                if ($day == date('j') && $month == date('m') && $year == date('Y')) {
                    $classes[] = 'today';
                }
                
                if ($status === 'holiday') {
                    $classes[] = 'holiday';
                } elseif ($status === 'approved') {
                    $classes[] = 'leave-approved';
                } elseif ($status === 'pending') {
                    $classes[] = 'leave-pending';
                }
                
                echo '<div class="'.implode(' ', $classes).'" title="'.htmlspecialchars($title).'">'.$day.'</div>';
            }
            
            // Fill remaining grid spaces (optional but keeps height consistent)
            $totalCells = $startDayOfWeek + $daysInMonth;
            $remainingCells = 42 - $totalCells; // 6 rows max
            if ($remainingCells >= 7 && $totalCells <= 35) { $remainingCells = 35 - $totalCells; }
            for ($i = 0; $i < $remainingCells; $i++) {
                echo '<div class="cal-day empty"></div>';
            }
            ?>
        </div>
        <div style="display:flex;gap:12px;margin-top:12px;font-size:12px;color:var(--text-secondary);justify-content:center;flex-wrap:wrap">
            <div style="display:flex;align-items:center;gap:4px"><div style="width:10px;height:10px;background:rgba(16,185,129,0.2);border:1px solid var(--accent-green);border-radius:2px"></div> Approved Leave</div>
            <div style="display:flex;align-items:center;gap:4px"><div style="width:10px;height:10px;background:rgba(245,158,11,0.2);border:1px solid var(--accent-orange);border-radius:2px"></div> Pending Leave</div>
            <div style="display:flex;align-items:center;gap:4px"><div style="width:10px;height:10px;background:rgba(139,92,246,0.2);border:1px solid var(--accent-purple);border-radius:2px"></div> Company Holiday</div>
        </div>
    </div>
  </div>
</div>

<style>
.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 4px;
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    padding: 12px;
    border-radius: 12px;
}
.cal-header {
    text-align: center;
    font-size: 11px;
    font-weight: 600;
    color: var(--text-muted);
    padding-bottom: 8px;
    text-transform: uppercase;
}
.cal-day {
    aspect-ratio: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 500;
    border-radius: 6px;
    background: rgba(255,255,255,0.02);
    border: 1px solid rgba(255,255,255,0.05);
    color: var(--text-secondary);
    transition: all 0.2s;
    cursor: default;
}
.cal-day:not(.empty):hover {
    background: rgba(255,255,255,0.06);
}
.cal-day.empty {
    background: transparent;
    border-color: transparent;
}
.cal-day.today {
    background: rgba(79,124,255,0.15);
    border-color: var(--accent-blue);
    color: var(--text-primary);
    font-weight: 700;
}
.cal-day.holiday {
    background: rgba(139,92,246,0.15);
    border-color: var(--accent-purple);
    color: var(--accent-purple);
    font-weight: 700;
}
.cal-day.leave-approved {
    background: rgba(16,185,129,0.15);
    border-color: var(--accent-green);
    color: var(--accent-green);
}
.cal-day.leave-pending {
    background: rgba(245,158,11,0.15);
    border-color: var(--accent-orange);
    color: var(--accent-orange);
}
</style>
