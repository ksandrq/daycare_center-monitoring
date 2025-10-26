<?php
session_start();
if (!isset($_SESSION['username'])) { header("Location: index.php"); exit(); }
include("connection.php");

$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_first_name = trim($_POST['staff_first_name'] ?? '');
    $staff_last_name = trim($_POST['staff_last_name'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $contact_no = trim($_POST['contact_no'] ?? '');

    $sql = "INSERT INTO staff (staff_first_name, staff_last_name, position, contact_no) VALUES (?,?,?,?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ssss', $staff_first_name, $staff_last_name, $position, $contact_no);
    if (mysqli_stmt_execute($stmt)) { $message = "Staff added."; }
    else { $message = "Error: " . mysqli_error($conn); }
}

$staff = [];
$res = mysqli_query($conn, "SELECT * FROM staff ORDER BY staff_id DESC");
if ($res) { while ($r = mysqli_fetch_assoc($res)) { $staff[] = $r; } }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Staff</title>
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

    .form-card { background:#fff; border-radius:12px; padding:16px; box-shadow:0 4px 14px rgba(0,0,0,0.06); margin-bottom:20px; }
    .grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:12px; }
    .grid .input-group { margin-bottom:0; }
  </style>
</head>
<body>
  <div class="sidebar">
    <h2>Daycare System</h2>
    <ul>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="children.php">Children Records</a></li>
      <li><a href="parents.php">Parents</a></li>
      <li><a href="staff.php" class="active">Staff</a></li>
      <li><a href="classrooms.php">Classrooms</a></li>
      <li><a href="attendance.php">Attendance</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>
  <div class="main-content">
    <header><h1>Staff</h1></header>

    <div class="form-card">
      <div class="top-actions">
        <h3 style="margin:0; color:#111827;">Add New Staff</h3>
        <?php if ($message): ?><div class="message"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
      </div>
      <form method="POST" action="">
        <div class="grid">
          <div class="input-group">
            <label>First Name</label>
            <input type="text" name="staff_first_name" required>
          </div>
          <div class="input-group">
            <label>Last Name</label>
            <input type="text" name="staff_last_name" required>
          </div>
          <div class="input-group">
            <label>Position</label>
            <input type="text" name="position" placeholder="e.g., Teacher" required>
          </div>
          <div class="input-group">
            <label>Contact Number</label>
            <input type="text" name="contact_no">
          </div>
        </div>
        <div style="margin-top:12px; display:flex; gap:8px;">
          <button type="submit" class="btn">Add Staff</button>
        </div>
      </form>
    </div>

    <section class="records">
      <h2>All Staff</h2>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Position</th>
            <th>Contact</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($staff)): ?>
            <tr><td colspan="5">No staff found.</td></tr>
          <?php else: ?>
            <?php foreach ($staff as $s): ?>
              <tr>
                <td><?php echo htmlspecialchars($s['staff_id']); ?></td>
                <td><?php echo htmlspecialchars($s['staff_first_name'] . ' ' . $s['staff_last_name']); ?></td>
                <td><?php echo htmlspecialchars($s['position']); ?></td>
                <td><?php echo htmlspecialchars($s['contact_no']); ?></td>
                <td class="actions">
                  <a href="staff_edit.php?id=<?php echo (int)$s['staff_id']; ?>">Edit</a>
                  <a href="staff_delete.php?id=<?php echo (int)$s['staff_id']; ?>" onclick="return confirm('Delete this staff?');" style="color:#b91c1c;">Delete</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </section>
  </div>
</body>
</html>



