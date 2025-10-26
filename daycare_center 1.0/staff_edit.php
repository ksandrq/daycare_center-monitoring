<?php
session_start();
if (!isset($_SESSION['username'])) { header("Location: index.php"); exit(); }
include("connection.php");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header("Location: staff.php"); exit(); }

$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_first_name = trim($_POST['staff_first_name'] ?? '');
    $staff_last_name = trim($_POST['staff_last_name'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $contact_no = trim($_POST['contact_no'] ?? '');

    $sql = "UPDATE staff SET staff_first_name=?, staff_last_name=?, position=?, contact_no=? WHERE staff_id=?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ssssi', $staff_first_name, $staff_last_name, $position, $contact_no, $id);
    if (mysqli_stmt_execute($stmt)) { header("Location: staff.php"); exit(); }
    else { $message = "Error updating: " . mysqli_error($conn); }
}

$staff = null;
$res = mysqli_query($conn, "SELECT * FROM staff WHERE staff_id = $id");
if ($res) { $staff = mysqli_fetch_assoc($res); }
if (!$staff) { header("Location: staff.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Staff</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .form-card { background:#fff; border-radius:12px; padding:16px; box-shadow:0 4px 14px rgba(0,0,0,0.06); margin-bottom:20px; }
    .grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:12px; }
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
      <li><a href="attendance.php">Attendance</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>
  <div class="main-content">
    <header><h1>Edit Staff</h1></header>
    <div class="form-card">
      <?php if ($message): ?><div class="message"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
      <form method="POST" action="">
        <div class="grid">
          <div class="input-group">
            <label>First Name</label>
            <input type="text" name="staff_first_name" value="<?php echo htmlspecialchars($staff['staff_first_name']); ?>" required>
          </div>
          <div class="input-group">
            <label>Last Name</label>
            <input type="text" name="staff_last_name" value="<?php echo htmlspecialchars($staff['staff_last_name']); ?>" required>
          </div>
          <div class="input-group">
            <label>Position</label>
            <input type="text" name="position" value="<?php echo htmlspecialchars($staff['position']); ?>" required>
          </div>
          <div class="input-group">
            <label>Contact Number</label>
            <input type="text" name="contact_no" value="<?php echo htmlspecialchars($staff['contact_no']); ?>">
          </div>
        </div>
        <div style="margin-top:12px">
          <button type="submit" class="btn">Update Staff</button>
          <a href="staff.php" class="btn btn-secondary" style="display:inline-block; width:auto; margin-left:8px;">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>



