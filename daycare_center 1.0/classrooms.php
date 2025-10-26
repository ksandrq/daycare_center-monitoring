<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}
include("connection.php");
$message = "";

// assign nga room delete
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    
    $sql = "DELETE FROM student_classroom WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);
    
    if (mysqli_stmt_execute($stmt)) {
        $message = "Assignment removed successfully.";
    } else {
        $message = "Error removing assignment: " . mysqli_error($conn);
    }
    
    mysqli_stmt_close($stmt);
}

// Load staff 
$staff = [];
$res = mysqli_query($conn, "SELECT staff_id, CONCAT(staff_first_name, ' ', staff_last_name) AS full_name FROM staff ORDER BY staff_first_name ASC");
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $staff[] = $r;
    }
}


$children = [];
$res = mysqli_query($conn, "SELECT child_id, CONCAT(child_first_name, ' ', child_last_name) AS full_name FROM child ORDER BY child_first_name ASC");
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $children[] = $r;
    }
}


$classrooms = [];
$res = mysqli_query($conn, "SELECT class_id, class_name FROM classroom ORDER BY class_name ASC");
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $classrooms[] = $r;
    }
}

// create ug room
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_classroom'])) {
    $class_name = trim($_POST['class_name'] ?? '');
    $staff_id = (int)($_POST['staff_id'] ?? 0);
    $sql = "INSERT INTO classroom (staff_id, class_name) VALUES (?,?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'is', $staff_id, $class_name);
    if (mysqli_stmt_execute($stmt)) {
        $message = "Classroom added.";
    } else {
        $message = "Error: " . mysqli_error($conn);
    }
}

// Assign student sa room
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_student'])) {
    $class_id = (int)($_POST['class_id'] ?? 0);
    $child_id = (int)($_POST['child_id'] ?? 0);
    // Check if already assigned
    $check = mysqli_query($conn, "SELECT * FROM student_classroom WHERE class_id = $class_id AND child_id = $child_id");
    if (mysqli_num_rows($check) == 0) {
        $sql = "INSERT INTO student_classroom (class_id, child_id) VALUES (?,?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ii', $class_id, $child_id);
        if (mysqli_stmt_execute($stmt)) {
            $message = "Student assigned to classroom.";
        } else {
            $message = "Error: " . mysqli_error($conn);
        }
    } else {
        $message = "Student already assigned to this classroom.";
    }
}

// Fetch classrooms staff
$classes = [];
$list = "SELECT cl.*, CONCAT(s.staff_first_name, ' ', s.staff_last_name) AS staff_name FROM classroom cl LEFT JOIN staff s ON s.staff_id = cl.staff_id ORDER BY cl.class_id DESC LIMIT 10";
$res = mysqli_query($conn, $list);
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $classes[] = $r;
    }
}

// Fetch student nga room 
$assignments = [];
$assign_query = "SELECT sc.*, cl.class_name, CONCAT(c.child_first_name, ' ', c.child_last_name) AS child_name FROM student_classroom sc LEFT JOIN classroom cl ON cl.class_id = sc.class_id LEFT JOIN child c ON c.child_id = sc.child_id ORDER BY sc.class_id DESC LIMIT 10";
$res = mysqli_query($conn, $assign_query);
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $assignments[] = $r;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classrooms</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background-color: #f1f5f9; display: flex; }
        .sidebar { width: 230px; background-color: #1e293b; color: #fff; height: 100vh; position: fixed; box-shadow: 2px 0 5px rgba(0,0,0,0.2); }
        .sidebar h2 { text-align: center; padding: 20px 0; font-size: 20px; border-bottom: 1px solid #334155; }
        .sidebar ul { list-style: none; padding: 0; }
        .sidebar ul li a { display: block; color: #f8fafc; padding: 12px 20px; text-decoration: none; font-size: 15px; transition: 0.3s; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background-color: #2563eb; padding-left: 25px; }
        /* Main Content */
        .main-content { margin-left: 230px; width: calc(100% - 230px); padding: 20px; }
        header { background-color: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 20px; }
        header h1 { margin: 0; font-size: 22px; color: #1e293b; }
        /* Cards Section */
        .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .card { background-color: #fff; padding: 20px; border-radius: 10px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); transition: transform 0.2s ease-in-out; }
        .card:hover { transform: scale(1.03); }
        .card h3 { margin: 0 0 10px; color: #475569; font-size: 16px; }
        .card p { font-size: 24px; color: #1e3a8a; font-weight: bold; }
        /* Table Section */
        .records { background-color: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .records h2 { margin-bottom: 15px; font-size: 20px; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; } /* Smaller font for tables */
        table th, table td { padding: 8px; text-align: left; border-bottom: 1px solid #e2e8f0; } /* Smaller padding */
        table th { background-color: #f8fafc; font-weight: bold; color: #475569; }
        table tr:hover { background-color: #f1f5f9; transition: 0.2s; }
        .form-card { background:#fff; border-radius:12px; padding:16px; box-shadow:0 4px 14px rgba(0,0,0,0.06); margin-bottom:20px; }
        .grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:12px; }
        .grid .input-group { margin-bottom:0; }
        .message { padding: 10px; margin-bottom: 10px; border-radius: 5px; color: #155724; background-color: #d4edda; border: 1px solid #c3e6cb; }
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
        <header><h1>Classrooms</h1></header>
        <?php if ($message): ?><div class="message"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>

        <div class="form-card">
            <div class="top-actions">
                <h3 style="margin:0; color:#111827;">Add New Classroom</h3>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="add_classroom" value="1">
                <div class="grid">
                    <div class="input-group">
                        <label>Class Name</label>
                        <input type="text" name="class_name" required>
                    </div>
                    <div class="input-group">
                        <label>Staff</label>
                        <select name="staff_id" required>
                            <option value="">Select Staff</option>
                            <?php foreach ($staff as $s): ?>
                                <option value="<?php echo (int)$s['staff_id']; ?>"><?php echo htmlspecialchars($s['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div style="margin-top:12px; display:flex; gap:8px;">
                    <button type="submit" class="btn">Add Classroom</button>
                </div>
            </form>
        </div>

        <div class="form-card">
            <div class="top-actions">
                <h3 style="margin:0; color:#111827;">Assign Student to Classroom</h3>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="assign_student" value="1">
                <div class="grid">
                    <div class="input-group">
                        <label>Classroom</label>
                        <select name="class_id" required>
                            <option value="">Select Classroom</option>
                            <?php foreach ($classrooms as $cl): ?>
                                <option value="<?php echo (int)$cl['class_id']; ?>"><?php echo htmlspecialchars($cl['class_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="input-group">
                        <label>Student</label>
                        <select name="child_id" required>
                            <option value="">Select Student</option>
                            <?php foreach ($children as $ch): ?>
                                <option value="<?php echo (int)$ch['child_id']; ?>"><?php echo htmlspecialchars($ch['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div style="margin-top:12px; display:flex; gap:8px;">
                    <button type="submit" class="btn">Assign Student</button>
                </div>
            </form>
        </div>

        <section class="records">
            <h2>All Classrooms</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Class Name</th>
                        <th>Staff</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($classes)): ?>
                        <tr><td colspan="4">No classrooms found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($classes as $c): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($c['class_id']); ?></td>
                                <td><?php echo htmlspecialchars($c['class_name']); ?></td>
                                <td><?php echo htmlspecialchars($c['staff_name'] ?? ''); ?></td>
                                <td class="actions">
                                    <a href="classroom_edit.php?id=<?php echo (int)$c['class_id']; ?>">Edit</a>
                                    <a href="classroom_delete.php?id=<?php echo (int)$c['class_id']; ?>" onclick="return confirm('Delete this classroom?');" style="color:#b91c1c;">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <section class="records">
            <h2>Student-Classroom Assignments</h2>
            <table>
                <thead>
                    <tr>
                        <th>Classroom</th>
                        <th>Student</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($assignments)): ?>
                        <tr><td colspan="3">No assignments found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($assignments as $a): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($a['class_name']); ?></td>
                                <td><?php echo htmlspecialchars($a['child_name']); ?></td>
                                <td class="actions">
                                    <a href="classrooms.php?action=delete&id=<?php echo (int)$a['id']; ?>" onclick="return confirm('Remove this assignment?');" style="color:#b91c1c;">Remove</a>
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
