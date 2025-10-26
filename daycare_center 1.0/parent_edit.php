<?php
session_start();
if (!isset($_SESSION['username'])) { header("Location: index.php"); exit(); }
include("connection.php");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header("Location: parents.php"); exit(); }

$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $parent_first_name = trim($_POST['parent_first_name'] ?? '');
    $parent_last_name = trim($_POST['parent_last_name'] ?? '');
    $contact_no = trim($_POST['contact_no'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $sql = "UPDATE parent SET parent_first_name=?, parent_last_name=?, contact_no=?, address=? WHERE parent_id=?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ssssi', $parent_first_name, $parent_last_name, $contact_no, $address, $id);
    if (mysqli_stmt_execute($stmt)) { header("Location: parents.php"); exit(); }
    else { $message = "Error updating: " . mysqli_error($conn); }
}

$parent = null;
$res = mysqli_query($conn, "SELECT * FROM parent WHERE parent_id = $id");
if ($res) { $parent = mysqli_fetch_assoc($res); }
if (!$parent) { header("Location: parents.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Parent</title>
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
      <li><a href="parents.php" class="active">Parents</a></li>
      <li><a href="staff.php">Staff</a></li>
      <li><a href="classrooms.php">Classrooms</a></li>
      <li><a href="attendance.php">Attendance</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>
  <div class="main-content">
    <header><h1>Edit Parent</h1></header>
    <div class="form-card">
      <?php if ($message): ?><div class="message"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
      <form method="POST" action="">
        <div class="grid">
          <div class="input-group">
            <label>First Name</label>
            <input type="text" name="parent_first_name" value="<?php echo htmlspecialchars($parent['parent_first_name']); ?>" required>
          </div>
          <div class="input-group">
            <label>Last Name</label>
            <input type="text" name="parent_last_name" value="<?php echo htmlspecialchars($parent['parent_last_name']); ?>" required>
          </div>
          <div class="input-group">
            <label>Contact Number</label>
            <input type="text" name="contact_no" value="<?php echo htmlspecialchars($parent['contact_no']); ?>" required>
          </div>
          <div class="input-group">
            <label>Address</label>
            <input type="text" name="address" value="<?php echo htmlspecialchars($parent['address']); ?>">
          </div>
        </div>
        <div style="margin-top:12px">
          <button type="submit" class="btn">Update Parent</button>
          <a href="parents.php" class="btn btn-secondary" style="display:inline-block; width:auto; margin-left:8px;">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>


