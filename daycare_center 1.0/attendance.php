<?php
session_start();
if (!isset($_SESSION['username'])) { header("Location: index.php"); exit(); }
include("connection.php");
//databsae nakinss
$createAttendance = "CREATE TABLE IF NOT EXISTS attendance_table (
  attendance_id INT NOT NULL AUTO_INCREMENT,
  child_id INT NOT NULL,
  date DATE NOT NULL,
  status ENUM('Present','Absent','Late') NOT NULL DEFAULT 'Present',
  PRIMARY KEY (attendance_id),
  UNIQUE KEY uniq_child_date (child_id, date),
  KEY child_id (child_id),
  CONSTRAINT attendance_child_fk FOREIGN KEY (child_id) REFERENCES child(child_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
mysqli_query($conn, $createAttendance);

$today = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $today = $_POST['date'] ?? $today;
    $statuses = $_POST['status'] ?? [];
    foreach ($statuses as $cid => $st) {
        $cid = (int)$cid;
        $st = in_array($st, ['Present','Absent','Late']) ? $st : 'Present';
        $sql = "INSERT INTO attendance_table (child_id, date, status) VALUES (?,?,?)
                ON DUPLICATE KEY UPDATE status = VALUES(status)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'iss', $cid, $today, $st);
        mysqli_stmt_execute($stmt);
    }
    $message = "Attendance saved for $today.";
}

// kids krun nga attencdance
$children = [];
$listSql = "SELECT c.child_id, CONCAT(c.child_first_name, ' ', c.child_last_name) AS full_name,
                   a.status
            FROM child c
            LEFT JOIN attendance_table a
              ON a.child_id = c.child_id AND a.date = ?
            ORDER BY c.child_first_name ASC";
$stmt = mysqli_prepare($conn, $listSql);
mysqli_stmt_bind_param($stmt, 's', $today);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($res) { while ($r = mysqli_fetch_assoc($res)) { $children[] = $r; } }

// calendar sa selected month
$selectedDate = new DateTime($today);
$month = $selectedDate->format('m');
$year = $selectedDate->format('Y');
$firstDayOfMonth = new DateTime("$year-$month-01");
$lastDayOfMonth = new DateTime("$year-$month-" . $firstDayOfMonth->format('t'));
$startDate = clone $firstDayOfMonth;
$startDate->modify('last sunday');
$endDate = clone $lastDayOfMonth;
$endDate->modify('next saturday');

// Fetch attendance data for the month)
$attendanceData = [];
$monthSql = "SELECT DATE(date) as day, status, COUNT(*) as count FROM attendance_table WHERE MONTH(date) = ? AND YEAR(date) = ? GROUP BY DATE(date), status";
$stmt = mysqli_prepare($conn, $monthSql);
mysqli_stmt_bind_param($stmt, 'ii', $month, $year);
mysqli_stmt_execute($stmt);
$monthRes = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($monthRes)) {
    $attendanceData[$row['day']][$row['status']] = $row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Attendance</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background-color: #f1f5f9;
      display: flex;
    }

    .sidebar {
      width: 230px;
      background-color: #1e293b;
      color: #fff;
      height: 100vh;
      position: fixed;
      box-shadow: 2px 0 5px rgba(0,0,0,0.2);
    }
    .sidebar h2 {
      text-align: center;
      padding: 20px 0;
      font-size: 20px;
      border-bottom: 1px solid #334155;
    }
    .sidebar ul {
      list-style: none;
      padding: 0;
    }
    .sidebar ul li a {
      display: block;
      color: #f8fafc;
      padding: 12px 20px;
      text-decoration: none;
      font-size: 15px;
      transition: 0.3s;
    }
    .sidebar ul li a:hover,
    .sidebar ul li a.active {
      background-color: #2563eb;
      padding-left: 25px;
    }

    /* Main Content */
    .main-content {
      margin-left: 230px;
      width: calc(100% - 230px);
      padding: 20px;
    }

    header {
      background-color: #fff;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      margin-bottom: 20px;
    }
    header h1 { margin: 0; font-size: 22px; color: #1e293b; }

    /* Cards Section */
    .cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }
    .card {
      background-color: #fff;
      padding: 20px;
      border-radius: 10px;
      text-align: center;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      transition: transform 0.2s ease-in-out;
    }
    .card:hover { transform: scale(1.03); }
    .card h3 { margin: 0 0 10px; color: #475569; font-size: 16px; }
    .card p { font-size: 24px; color: #1e3a8a; font-weight: bold; }

    /* Table Section */
    .records {
      background-color: #fff;
      padding: 15px; /* Reduced padding */
      border-radius: 10px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .records h2 {
      margin-bottom: 10px; /* Reduced margin */
      font-size: 18px; /* Smaller font */
      color: #1e293b;
    }
    table {
      width: 100%;
      border-collapse: collapse;
    }
    table th, table td {
      padding: 8px; /* Reduced padding */
      text-align: left;
      border-bottom: 1px solid #e2e8f0;
      font-size: 14px; /* Smaller font */
    }
    table th {
      background-color: #f8fafc;
      font-weight: bold;
      color: #475569;
    }
    table tr:hover { background-color: #f1f5f9; transition: 0.2s; }

    /* Status Select Styling */
    .status-select {
      padding: 6px; 
      border: 1px solid #ddd;
      border-radius: 4px; 
      font-size: 12px; 
      background-color: #fff;
      transition: background-color 0.3s;
    }
    .status-present {
      background-color: #d4edda; 
      color: #155724;
    }
    .status-late {
      background-color: #fff3cd; 
      color: #856404;
    }
    .status-absent {
      background-color: #f8d7da; 
      color: #721c24;
    }

    .form-card { background:#fff; border-radius:12px; padding:16px; box-shadow:0 4px 14px rgba(0,0,0,0.06); margin-bottom:20px; }
    .message { color:#065f46; font-size:13px; }

    /*  Calendar Section */
    .calendar {
      background-color: #fff;
      padding: 20px; 
      border-radius: 10px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      margin-bottom: 20px;
      width: 100%;
      max-width: 400px; 
    }
    .calendar h3 {
      margin-bottom: 15px; 
      font-size: 20px;
      color: #1e293b;
      text-align: center;
    }
    .calendar-grid {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 5px; 
    }
    .calendar-day {
      padding: 10px; 
      text-align: center;
      border-radius: 6px; 
      font-size: 14px; 
      transition: background-color 0.2s;
      text-decoration: none;
      color: inherit;
      display: block;
    }
    .calendar-day.header {
      background-color: #f8fafc;
      color: #475569;
      font-weight: bold;
      font-size: 12px; 
      cursor: default;
    }
    .calendar-day.other-month {
      color: #94a3b8;
      background-color: #f1f5f9;
      cursor: pointer;
    }
    .calendar-day.current-month {
      background-color: #fff;
      border: 1px solid #e2e8f0;
      cursor: pointer;
    }
    .calendar-day.current-month:hover {
      background-color: #f1f5f9;
    }
    .calendar-day.has-attendance {
      background-color: #dbeafe;
      color: #1e40af;
    }
    .calendar-day.today {
      border: 2px solid #2563eb;
      font-weight: bold;
    }
    .calendar-day.selected {
      background-color: #fbbf24;
      color: #92400e;
    }

    @media (max-width: 768px) {
      .calendar {
        padding: 15px; 
        max-width: 100%;
      }
      .calendar-day {
        padding: 8px; 
        font-size: 12px;
      }
      .calendar h3 {
        font-size: 18px;
      }
      .records {
        padding: 10px;
      }
      table th, table td {
        padding: 6px;
        font-size: 12px;
      }
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <h2>Daycare System</h2>
    <ul>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="children.php">Children Records</a></li>
      <li><a href="parents.php">Parents</a></li>
      <li><a href="staff.php">Staff</a></li>
      <li><a href="classrooms.php">Classrooms</a></li>
      <li><a href="attendance.php" class="active">Attendance</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <header><h1>Attendance</h1></header>

   
    <section class="calendar">
      <h3><?php echo htmlspecialchars($selectedDate->format('F Y')); ?></h3>
      <div class="calendar-grid">
        <?php
        $daysOfWeek = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        foreach ($daysOfWeek as $day) {
          echo "<div class='calendar-day header'>$day</div>";
        }
        $current = clone $startDate;
        while ($current <= $endDate) {
          $day = $current->format('d');
          $fullDate = $current->format('Y-m-d');
          $isCurrentMonth = $current->format('m') == $month;
          $isToday = $fullDate == date('Y-m-d');
          $isSelected = $fullDate == $today;
          $hasAttendance = isset($attendanceData[$fullDate]);
          $class = 'calendar-day ' . ($isCurrentMonth ? 'current-month' : 'other-month');
          if ($hasAttendance) $class .= ' has-attendance';
          if ($isToday) $class .= ' today';
          if ($isSelected) $class .= ' selected';
          echo "<a href='attendance.php?date=$fullDate' class='$class'>$day</a>";
          $current->modify('+1 day');
        }
        ?>
      </div>
    </section>

    <div class="form-card">
      <?php if ($message): ?><div class="message"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    </div>

    <form method="POST" action="">
      <input type="hidden" name="date" value="<?php echo htmlspecialchars($today); ?>" />
      <section class="records">
        <h2>Mark Attendance for <?php echo htmlspecialchars($today); ?></h2>
        <table>
          <thead>
            <tr>
              <th>Child ID</th>
              <th>Name</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($children)): ?>
              <tr><td colspan="3">No children found.</td></tr>
            <?php else: ?>
              <?php foreach ($children as $ch): ?>
                <tr>
                  <td><?php echo htmlspecialchars($ch['child_id']); ?></td>
                  <td><?php echo htmlspecialchars($ch['full_name']); ?></td>
                  <td>
                    <?php
                    $st = $ch['status'] ?? 'Present';
                    $class = 'status-select status-' . strtolower($st);
                    ?>
                    <select name="status[<?php echo (int)$ch['child_id']; ?>]" class="<?php echo $class; ?>">
                      <option value="Present" <?php echo ($st==='Present'?'selected':''); ?>>Present</option>
                      <option value="Absent" <?php echo ($st==='Absent'?'selected':''); ?>>Absent</option>
                      <option value="Late" <?php echo ($st==='Late'?'selected':''); ?>>Late</option>
                    </select>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
        <div style="margin-top:12px;">
          <button type="submit" class="btn">Save Attendance</button>
        </div>
      </section>
      
    </form>
  </div>

  <script>
    
    document.querySelectorAll('.status-select').forEach(select => {
      select.addEventListener('change', function() {
        const value = this.value.toLowerCase();
        this.className = 'status-select status-' + value;
      });
    });
  </script>
</body>
</html>
