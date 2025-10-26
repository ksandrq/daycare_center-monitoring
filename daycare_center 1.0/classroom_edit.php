<?php
session_start();
if (!isset($_SESSION['username'])) { header("Location: index.php"); exit(); }
include("connection.php");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header("Location: classrooms.php"); exit(); }

$message = "";

// staff selector nga side
$staff = [];
$res = mysqli_query($conn, "SELECT staff_id, CONCAT(staff_first_name, ' ', staff_last_name) AS full_name FROM staff ORDER BY staff_first_name ASC");
if ($res) { while ($r = mysqli_fetch_assoc($res)) { $staff[] = $r; } }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_name = trim($_POST['class_name'] ?? '');
    $staff_id = (int)($_POST['staff_id'] ?? 0);

    $sql = "UPDATE classroom SET staff_id=?, class_name=? WHERE class_id=?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'isi', $staff_id, $class_name, $id);
    if (mysqli_stmt_execute($stmt)) { header("Location: classrooms.php"); exit(); }
    else { $message = "Error updating: " . mysqli_error($conn); }
}

$classroom = null;
$res = mysqli_query($conn, "SELECT * FROM classroom WHERE class_id = $id");
if ($res) { $classroom = mysqli_fetch_assoc($res); }
if (!$classroom) { header("Location: classrooms.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Classroom</title>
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
      <li><a href="staff.php">Staff</a></li>
      <li><a href="classrooms.php" class="active">Classrooms</a></li>
      <li><a href="attendance.php">Attendance</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>
  <div class="main-content">
    <header><h1>Edit Classroom</h1></header>
    <div class="form-card">
      <?php if ($message): ?><div class="message"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
      <form method="POST" action="">
        <div class="grid">
          <div class="input-group">
            <label>Class Name</label>
            <input type="text" name="class_name" value="<?php echo htmlspecialchars($classroom['class_name']); ?>" required>
          </div>
          <div class="input-group">
            <label>Staff</label>
            <select name="staff_id" required>
              <?php foreach ($staff as $s): ?>
                <option value="<?php echo (int)$s['staff_id']; ?>" <?php echo ($classroom['staff_id']==$s['staff_id']?'selected':''); ?>><?php echo htmlspecialchars($s['full_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div style="margin-top:12px">
          <button type="submit" class="btn">Update Classroom</button>
          <a href="classrooms.php" class="btn btn-secondary" style="display:inline-block; width:auto; margin-left:8px;">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>



