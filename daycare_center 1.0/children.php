<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}
include("connection.php");

$message = "";
if ($_SERVER["REQUEST_METHOD"] === 'POST') {
    $child_first_name = trim($_POST['child_first_name'] ?? '');
    $child_last_name = trim($_POST['child_last_name'] ?? '');
    $birth_date = $_POST['birth_date'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $class_id = $_POST['class_id'] !== '' ? (int)$_POST['class_id'] : null;
    
    // check ang existing parents
    $selected_parent_id = $_POST['selected_parent_id'] !== '' ? (int)$_POST['selected_parent_id'] : null;
    
    // Parent form data 
    $parent_first_name = trim($_POST['parent_first_name'] ?? '');
    $parent_last_name = trim($_POST['parent_last_name'] ?? '');
    $parent_contact = trim($_POST['parent_contact'] ?? '');
    $parent_address = trim($_POST['parent_address'] ?? '');

    $parent_id = $selected_parent_id;  

    // insert new if no existing nga parent
    if (!$parent_id && !empty($parent_first_name) && !empty($parent_last_name) && !empty($parent_contact)) {
        $parentSql = "INSERT INTO parent (parent_first_name, parent_last_name, contact_no, address) VALUES (?,?,?,?)";
        $parentStmt = mysqli_prepare($conn, $parentSql);
        mysqli_stmt_bind_param($parentStmt, 'ssss', $parent_first_name, $parent_last_name, $parent_contact, $parent_address);
        if (mysqli_stmt_execute($parentStmt)) {
            $parent_id = mysqli_insert_id($conn);
        } else {
            $message = "Error adding parent: " . mysqli_error($conn);
        }
    }

    // Insert ug new child pag naa na parents id
    if ($parent_id) {
        $sql = "INSERT INTO child (parent_id, child_first_name, child_last_name, birth_date, gender) VALUES (?,?,?,?,?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'issss', $parent_id, $child_first_name, $child_last_name, $birth_date, $gender);
        if (mysqli_stmt_execute($stmt)) {
            $message = "Child added successfully.";
            
            header("Location: parents.php?message=" . urlencode($message));
            exit();
        } else {
            $message = "Error adding child: " . mysqli_error($conn);
        }
    } else {
        $message = "Please select an existing parent or provide new parent information (first name, last name, and contact are required).";
    }
}

$parents = [];
$res = mysqli_query($conn, "SELECT parent_id, CONCAT(parent_first_name, ' ', parent_last_name) AS full_name FROM parent ORDER BY parent_first_name ASC");
if ($res) { while ($r = mysqli_fetch_assoc($res)) { $parents[] = $r; } }

$classes = [];
$res = mysqli_query($conn, "SELECT class_id, class_name FROM classroom ORDER BY class_name ASC");
if ($res) { while ($r = mysqli_fetch_assoc($res)) { $classes[] = $r; } }

$children = [];
$parentFilter = isset($_GET['parent_id']) ? (int)$_GET['parent_id'] : 0;
$listSql = "SELECT child_id, CONCAT(child_first_name, ' ', child_last_name) AS full_name, birth_date, gender FROM child";
if ($parentFilter > 0) {
    $listSql .= " WHERE parent_id = $parentFilter";
}
$listSql .= " ORDER BY child_id DESC";
$res = mysqli_query($conn, $listSql);
if ($res) { while ($r = mysqli_fetch_assoc($res)) { $children[] = $r; } }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Children Records</title>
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
    .actions a { margin-right: 8px; color: #2563eb; }
    .top-actions { margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; }
    .message { color: #065f46; font-size: 13px; }
    .parent-section { margin-top: 20px; padding: 16px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0; display: none; }  /* Hidden by default */
  </style>
  <script>
    function toggleParentSection() {
      const select = document.getElementById('selected_parent_id');
      const section = document.getElementById('parent_section');
      section.style.display = select.value === '' ? 'block' : 'none';
    }
  </script>
</head>
<body>
  <div class="sidebar">
    <h2>Daycare System</h2>
    <ul>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="children.php" class="active">Children Records</a></li>
      <li><a href="parents.php">Parents</a></li>
      <li><a href="staff.php">Staff</a></li>
      <li><a href="classrooms.php">Classrooms</a></li>
      <li><a href="attendance.php">Attendance</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <header>
      <h1>Children Records</h1>
    </header>

    <div class="form-card">
      <div class="top-actions">
        <h3 style="margin:0; color:#111827;">Add New Child</h3>
        <?php if ($message): ?><div class="message"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
      </div>
      <form method="POST" action="">
        <div class="grid">
          <div class="input-group">
            <label>Child's First Name</label>
            <input type="text" name="child_first_name" placeholder="e.g., Juan" required>
          </div>
          <div class="input-group">
            <label>Child's Last Name</label>
            <input type="text" name="child_last_name" placeholder="e.g., Dela Cruz" required>
          </div>
          <div class="input-group">
            <label>Birth Date</label>
            <input type="date" name="birth_date" required>
          </div>
          <div class="input-group">
            <label>Gender</label>
            <select name="gender" required>
              <option value="">Select Gender</option>
              <option value="Male">Male</option>
              <option value="Female">Female</option>
            </select>
          </div>
          <div class="input-group">
            <label>Classroom</label>
            <select name="class_id">
              <option value="">-- None --</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?php echo (int)$c['class_id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="input-group">
            <label>Select Existing Parent (or leave blank to add new)</label>
            <select name="selected_parent_id" id="selected_parent_id" onchange="toggleParentSection()">
              <option value="">-- Add New Parent --</option>
              <?php foreach ($parents as $p): ?>
                <option value="<?php echo (int)$p['parent_id']; ?>"><?php echo htmlspecialchars($p['full_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- parents info pag no exisit nga parent-->
        <div id="parent_section" class="parent-section">
          <h4 style="margin:0 0 12px 0; color:#374151; font-size: 16px;">New Parent Information</h4>
          <div class="grid">
            <div class="input-group">
              <label>Parent's First Name</label>
              <input type="text" name="parent_first_name" placeholder="e.g., Maria">
            </div>
            <div class="input-group">
              <label>Parent's Last Name</label>
              <input type="text" name="parent_last_name" placeholder="e.g., Dela Cruz">
            </div>
            <div class="input-group">
              <label>Contact Number</label>
              <input type="tel" name="parent_contact" placeholder="e.g., 09123456789">
            </div>
            <div class="input-group">
              <label>Parent's Address</label>
              <input type="text" name="parent_address" placeholder="Street, City">
            </div>
          </div>
        </div>
        <div style="margin-top:12px; display:flex; gap:8px;">
          <button type="submit" class="btn">Add Child</button>
        </div>
      </form>
    </div>

    <section class="records">
      <h2>All Children</h2>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Age</th>
            <th>Gender</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($children)): ?>
            <tr><td colspan="5">No children found.</td></tr>
          <?php else: ?>
            <?php foreach ($children as $ch): ?>
              <tr>
                <td><?php echo htmlspecialchars($ch['child_id']); ?></td>
                <td><?php echo htmlspecialchars($ch['full_name']); ?></td>
                <td><?php echo htmlspecialchars((int)floor((time()-strtotime($ch['birth_date']))/(365*24*60*60))); ?></td>
                <td><?php echo htmlspecialchars($ch['gender']); ?></td>
                <td class="actions">
                  <a href="child_edit.php?id=<?php echo (int)$ch['child_id']; ?>">Edit</a>
                  <a href="child_delete.php?id=<?php echo (int)$ch['child_id']; ?>" onclick="return confirm('Delete permanently?');" style="color:#b91c1c;">Delete</a>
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
