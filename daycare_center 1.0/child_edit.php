<?php
session_start();
if (!isset($_SESSION['username'])) { header("Location: index.php"); exit(); }
include("connection.php");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header("Location: children.php"); exit(); }

$parents = [];
$res = mysqli_query($conn, "SELECT parent_id, CONCAT(parent_first_name, ' ', parent_last_name) AS full_name FROM parent ORDER BY parent_first_name ASC");
if ($res) { while ($r = mysqli_fetch_assoc($res)) { $parents[] = $r; } }
$classes = [];
$res = mysqli_query($conn, "SELECT class_id, class_name FROM classroom ORDER BY class_name ASC");
if ($res) { while ($r = mysqli_fetch_assoc($res)) { $classes[] = $r; } }


$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $child_first_name = trim($_POST['child_first_name'] ?? '');
    $child_last_name = trim($_POST['child_last_name'] ?? '');
    $birth_date = $_POST['birth_date'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $parent_id = $_POST['parent_id'] !== '' ? (int)$_POST['parent_id'] : null;

    $sql = "UPDATE child SET parent_id = ?, child_first_name = ?, child_last_name = ?, birth_date = ?, gender = ? WHERE child_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'issssi', $parent_id, $child_first_name, $child_last_name, $birth_date, $gender, $id);
    if (mysqli_stmt_execute($stmt)) {
        header("Location: children.php");
        exit();
    } else {
        $message = "Error updating child: " . mysqli_error($conn);
    }
}


$child = null;
$res = mysqli_query($conn, "SELECT * FROM child WHERE child_id = $id");
if ($res) { $child = mysqli_fetch_assoc($res); }
if (!$child) { header("Location: children.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Child</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .form-card { background: #ffffff; border-radius: 12px; padding: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.06); margin-bottom: 20px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
    .grid .input-group { margin-bottom: 0; }
    .message { color: #b91c1c; font-size: 13px; }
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
      <li><a href="attendance.php">Attendance</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>
  <div class="main-content">
    <header><h1>Edit Child</h1></header>
    <div class="form-card">
      <?php if ($message): ?><div class="message"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
      <form method="POST" action="">
        <div class="grid">
          <div class="input-group">
            <label>First Name</label>
            <input type="text" name="child_first_name" value="<?php echo htmlspecialchars($child['child_first_name']); ?>" required>
          </div>
          <div class="input-group">
            <label>Last Name</label>
            <input type="text" name="child_last_name" value="<?php echo htmlspecialchars($child['child_last_name']); ?>" required>
          </div>
          <div class="input-group">
            <label>Birth Date</label>
            <input type="date" name="birth_date" value="<?php echo htmlspecialchars($child['birth_date']); ?>" required>
          </div>
          <div class="input-group">
            <label>Gender</label>
            <select name="gender" required>
              <option value="Male" <?php echo $child['gender']==='Male'?'selected':''; ?>>Male</option>
              <option value="Female" <?php echo $child['gender']==='Female'?'selected':''; ?>>Female</option>
            </select>
          </div>
          <div class="input-group">
            <label>Parent</label>
            <select name="parent_id">
              <option value="">-- None --</option>
              <?php foreach ($parents as $p): ?>
                <option value="<?php echo (int)$p['parent_id']; ?>" <?php echo ($child['parent_id']==$p['parent_id']?'selected':''); ?>><?php echo htmlspecialchars($p['full_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div style="margin-top:12px">
          <button type="submit" class="btn">Update Child</button>
          <a href="children.php" class="btn" style="display:inline-block; width:auto; background:#6b7280; margin-left:8px;">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>


