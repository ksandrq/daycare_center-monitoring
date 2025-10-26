<?php
session_start();
if (!isset($_SESSION['username'])) { header("Location: index.php"); exit(); }
include("connection.php");

$message = "";
if ($_SERVER["REQUEST_METHOD"] === 'POST') {
    $parent_first_name = trim($_POST['parent_first_name'] ?? '');
    $parent_last_name = trim($_POST['parent_last_name'] ?? '');
    $parent_contact = trim($_POST['parent_contact'] ?? '');
    $parent_address = trim($_POST['parent_address'] ?? '');

    if (!empty($parent_first_name) && !empty($parent_last_name) && !empty($parent_contact)) {
        $sql = "INSERT INTO parent (parent_first_name, parent_last_name, contact_no, address) VALUES (?,?,?,?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ssss', $parent_first_name, $parent_last_name, $parent_contact, $parent_address);
        if (mysqli_stmt_execute($stmt)) {
            $message = "Parent added successfully.";
        } else {
            $message = "Error adding parent: " . mysqli_error($conn);
        }
    } else {
        $message = "Please fill in first name, last name, and contact.";
    }
}

$parents = [];
$res = mysqli_query($conn, "SELECT p.*, COUNT(c.child_id) AS child_count
FROM parent p
LEFT JOIN child c ON c.parent_id = p.parent_id
GROUP BY p.parent_id
ORDER BY p.parent_id DESC");
if ($res) { while ($r = mysqli_fetch_assoc($res)) { $parents[] = $r; } }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Parents</title>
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

    .form-card { background: #ffffff; border-radius: 12px; padding: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.06); margin-bottom: 20px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
    .grid .input-group { margin-bottom: 0; }
    .message { color: #065f46; font-size: 13px; }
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
    <header><h1>Parents</h1></header>

    
    <div class="form-card">
      <h3 style="margin:0 0 12px 0; color:#111827;">Add New Parent</h3>
      <?php if ($message): ?><div class="message"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
      <form method="POST" action="">
        <div class="grid">
          <div class="input-group">
            <label>First Name</label>
            <input type="text" name="parent_first_name" placeholder="e.g., Maria" required>
          </div>
          <div class="input-group">
            <label>Last Name</label>
            <input type="text" name="parent_last_name" placeholder="e.g., Dela Cruz" required>
          </div>
          <div class="input-group">
            <label>Contact Number</label>
            <input type="tel" name="parent_contact" placeholder="e.g., 09123456789" required>
          </div>
          <div class="input-group">
            <label>Address</label>
            <input type="text" name="parent_address" placeholder="Street, City">
          </div>
        </div>
        <div style="margin-top:12px;">
          <button type="submit" class="btn">Add Parent</button>
        </div>
      </form>
    </div>

    <section class="records">
      <h2>All Parents</h2>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Contact</th>
            <th>Address</th>
            <th>Children</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($parents)): ?>
            <tr><td colspan="6">No parents found.</td></tr>
          <?php else: ?>
            <?php foreach ($parents as $p): ?>
              <tr>
                <td><?php echo htmlspecialchars($p['parent_id']); ?></td>
                <td><?php echo htmlspecialchars($p['parent_first_name'] . ' ' . $p['parent_last_name']); ?></td>
                <td><?php echo htmlspecialchars($p['contact_no']); ?></td>
                <td><?php echo htmlspecialchars($p['address']); ?></td>
                <td>
                  <?php echo (int)$p['child_count']; ?>
                  <?php if ((int)$p['child_count'] > 0): ?>
                    &nbsp;·&nbsp;<a href="children.php?parent_id=<?php echo (int)$p['parent_id']; ?>">View Children</a>
                  <?php endif; ?>
                </td>
                <td class="actions">
                  <a href="parent_edit.php?id=<?php echo (int)$p['parent_id']; ?>">Edit</a>
                  <a href="parent_delete.php?id=<?php echo (int)$p['parent_id']; ?>" onclick="return confirm('Delete this parent?');" style="color:#b91c1c;">Delete</a>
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
