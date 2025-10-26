<?php
session_start();
include("connection.php");

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    
    $sql = "SELECT user_id, username, password FROM users WHERE username = ?";
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result && mysqli_num_rows($result) === 1) {
            $row = mysqli_fetch_assoc($result);
            $storedPassword = $row['password'];

          
            if (
                password_verify($password, $storedPassword) ||
                $storedPassword === md5($password) ||            
                $storedPassword === $password                    
            ) {
                $_SESSION['user_id'] = $row['user_id'];
                $_SESSION['username'] = $row['username'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid username or password.";
            }
        } else {
            $error = "Invalid username or password.";
        }
    } else {
        $error = "Database query failed.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daycare Login</title>
  
  <style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #74b9ff, #0984e3); margin: 0; padding: 0; display: flex; justify-content: center; align-items: center; min-height: 100vh; color: #333; }
    .login-container { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2); width: 100%; max-width: 450px; text-align: center; position: relative; overflow: hidden; }
    .login-container::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 5px; background: linear-gradient(90deg, #feca57, #48dbfb, #a29bfe); }
    h1 { margin-bottom: 10px; color: #0984e3; font-size: 28px; font-weight: 600; }
    .subtitle { margin-bottom: 30px; color: #666; font-size: 14px; }
    .input-group { margin-bottom: 20px; text-align: left; position: relative; }
    label { display: block; margin-bottom: 5px; font-weight: 500; color: #555; font-size: 16px; }
    input[type="text"], input[type="password"] { width: 100%; padding: 12px 15px; border: 2px solid #ddd; border-radius: 8px; font-size: 16px; box-sizing: border-box; transition: border-color 0.3s, box-shadow 0.3s; }
    input[type="text"]:focus, input[type="password"]:focus { border-color: #0984e3; outline: none; box-shadow: 0 0 8px rgba(9, 132, 227, 0.3); }
    .input-group i { position: absolute; right: 15px; top: 42px; color: #aaa; font-size: 16px; }
    .btn { width: 100%; padding: 14px; background: linear-gradient(135deg, #426581ff, #74b9ff); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: transform 0.2s, box-shadow 0.2s; margin-bottom: 20px; }
    .btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(9, 132, 227, 0.4); }
    #error-message { margin-top: 15px; font-weight: bold; padding: 10px; border-radius: 5px; background: #f0f0f0; border: 1px solid #ccc; color: #333; font-size: 14px; }
  </style>
</head>
<body>
  <div class="login-container">
    <h1>Daycare Child Record System</h1>
    <p class="subtitle">Secure access for authorized personnel only</p>
    <form method="POST">
      <div class="input-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" required>
      </div>
      <div class="input-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
      </div>
      <button type="submit" class="btn">Login</button>
      <?php if (!empty($error)): ?>
        <p id="error-message"><?php echo $error; ?></p>
      <?php endif; ?>
    </form>
  </div>
</body>
</html>
