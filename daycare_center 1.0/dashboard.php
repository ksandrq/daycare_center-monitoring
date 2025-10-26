<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}
include("connection.php");


$totalChildren = 0;
$totalStaff = 0;
$totalParents = 0;
$totalClasses = 0;

$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM child");
if ($res) { $row = mysqli_fetch_assoc($res); $totalChildren = (int)$row['c']; }

$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM staff");
if ($res) { $row = mysqli_fetch_assoc($res); $totalStaff = (int)$row['c']; }

$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM parent");
if ($res) { $row = mysqli_fetch_assoc($res); $totalParents = (int)$row['c']; }

$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM classroom");
if ($res) { $row = mysqli_fetch_assoc($res); $totalClasses = (int)$row['c']; }


 


$recentChildren = [];
$recentSql = "SELECT c.child_id, CONCAT(c.child_first_name, ' ', c.child_last_name) AS child_name, TIMESTAMPDIFF(YEAR, c.birth_date, CURDATE()) AS age,
                     CONCAT(p.parent_first_name, ' ', p.parent_last_name) AS parent_name, p.contact_no
              FROM child c
              LEFT JOIN parent p ON p.parent_id = c.parent_id
              ORDER BY c.child_id DESC
              LIMIT 5";
$recentRes = mysqli_query($conn, $recentSql);
if ($recentRes) {
    while ($r = mysqli_fetch_assoc($recentRes)) { $recentChildren[] = $r; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daycare Dashboard</title>
  <link rel="stylesheet" href="style.css">
  <style>
    /* General Layout */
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
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .records h2 {
      margin-bottom: 15px;
      font-size: 20px;
      color: #1e293b;
    }
    table {
      width: 100%;
      border-collapse: collapse;
    }
    table th, table td {
      padding: 10px;
      text-align: left;
      border-bottom: 1px solid #e2e8f0;
    }
    table th {
      background-color: #f8fafc;
      font-weight: bold;
      color: #475569;
    }
    table tr:hover { background-color: #f1f5f9; transition: 0.2s; }
  </style>
</head>
<body>
  <div class="sidebar">
    <h2>Daycare System</h2>
    <ul>
      <li><a href="#" class="active">Dashboard</a></li>
      <li><a href="children.php">Children Records</a></li>
      <li><a href="parents.php">Parents</a></li>
      <li><a href="staff.php">Staff</a></li>
      <li><a href="classrooms.php">Classrooms</a></li>
      <li><a href="attendance.php">Attendance</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <header>
      <h1>Welcome, <?php echo $_SESSION['username']; ?>!</h1>
    </header>

    <section class="cards">
      <div class="card">
        <h3>Total Children</h3>
        <p><?php echo $totalChildren; ?></p>
      </div>
      <div class="card">
        <h3>Total Staff</h3>
        <p><?php echo $totalStaff; ?></p>
      </div>
      <div class="card">
        <h3>Total Classrooms</h3>
        <p><?php echo $totalClasses; ?></p>
      </div>
      <div class="card">
        <h3>Total Parents</h3>
        <p><?php echo $totalParents; ?></p>
      </div>
    </section>

    <section class="records">
      <h2>Recent Child Records</h2>
      <table>
        <thead>
          <tr>
            <th>Child ID</th>
            <th>Name</th>
            <th>Age</th>
            <th>Parent</th>
            <th>Contact</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentChildren)): ?>
            <tr>
              <td colspan="5">No records found.</td>
            </tr>
          <?php else: foreach ($recentChildren as $rc): ?>
            <tr>
              <td><?php echo htmlspecialchars($rc['child_id']); ?></td>
              <td><?php echo htmlspecialchars($rc['child_name']); ?></td>
              <td><?php echo htmlspecialchars($rc['age']); ?></td>
              <td><?php echo htmlspecialchars($rc['parent_name'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($rc['contact_no'] ?? ''); ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </section>
  </div>
</body>
</html>

